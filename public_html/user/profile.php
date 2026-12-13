<?php

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

session_set_cookie_params([
    "lifetime" => 0,
    "path"     => "/",
    "httponly" => true,
    "samesite" => "Lax"
]);
session_start();

if (!isset($_SESSION["user_id"])) {
    header("Location: ../login.php");
    exit;
}

// Session hijacking: IP e browser têm de ser os do login
if (
    isset($_SESSION["ip"]) &&
    (
        $_SESSION["ip"] !== $_SERVER["REMOTE_ADDR"] ||
        ($_SESSION["agent"] ?? "") !== ($_SERVER["HTTP_USER_AGENT"] ?? "")
    )
) {
    session_unset();
    session_destroy();
    header("Location: ../login.php");
    exit;
}

require __DIR__ . '/../../vendor/autoload.php';
require __DIR__ . '/../../config/database.php';
require __DIR__ . '/../../config/validate.php';
require __DIR__ . '/../../config/logs.php';

if (empty($_SESSION["csrf"])) {
    $_SESSION["csrf"] = bin2hex(random_bytes(32));
}

$idUtilizador = (int) $_SESSION["user_id"];

$erroDados = "";
$sucessoDados = "";
$erroPassword = "";
$sucessoPassword = "";
$erroFoto = "";
$sucessoFoto = "";
$erroConta = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $csrf = lerBruto(INPUT_POST, "csrf");
    $acao = lerTexto(INPUT_POST, "acao");

    if (!hash_equals($_SESSION["csrf"], $csrf)) {

        $erroDados = "Pedido inválido. Atualize a página e tente novamente.";

    } elseif (in_array($acao, ["dados", "reset_email", "foto", "remover_foto", "desativar_conta"], true)) {

        /* ---------- Alterar nome ---------- */
        if ($acao == "dados") {

            $nome = lerTexto(INPUT_POST, "name");

            if (!nomeValido($nome)) {
                $erroDados = "O nome só pode ter letras e espaços (2 a 100 caracteres).";
            } else {
                $query = $ligacao->prepare("UPDATE users SET name = ? WHERE id = ?");
                $query->bind_param("si", $nome, $idUtilizador);

                if ($query->execute()) {
                    $_SESSION["name"] = $nome;
                    $sucessoDados = "Nome atualizado com sucesso.";
                    registarLog($ligacao, $idUtilizador, "profile_updated", "Atualizou o nome de perfil");
                } else {
                    $erroDados = "Não foi possível atualizar o nome.";
                }

                $query->close();
            }
        }

        /* ---------- Enviar email para repor a password ---------- */
        if ($acao == "reset_email") {

            $query = $ligacao->prepare("SELECT name, email FROM users WHERE id = ?");
            $query->bind_param("i", $idUtilizador);
            $query->execute();
            $conta = $query->get_result()->fetch_assoc();
            $query->close();

            if ($conta) {

                $token = bin2hex(random_bytes(32));
                $tokenHash = hash("sha256", $token);
                $minutos = 60;
                $dataExpiracao = date("Y-m-d H:i:s", time() + $minutos * 60);

                $query = $ligacao->prepare("UPDATE users SET reset_link_token = ?, expiry_date = ? WHERE id = ?");
                $query->bind_param("ssi", $tokenHash, $dataExpiracao, $idUtilizador);
                $guardado = $query->execute();
                $query->close();

                $urlSite = "http://tpratico.pt";
                $link = $urlSite . "/resetPassword.php?email="
                    . urlencode($conta["email"]) . "&token=" . $token;

                $emailEnviado = false;

                if ($guardado) {
                    $mail = new PHPMailer(true);

                    try {
                        $mail->isSMTP();
                        $mail->Host = 'smtp.gmail.com';
                        $mail->SMTPAuth = true;
                        $mail->Username = 'xxxjorgex@gmail.com';
                        $mail->Password = 'uwvv jjwr nobt wreu';
                        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
                        $mail->Port = 587;
                        $mail->CharSet = 'UTF-8';

                        $mail->setFrom('xxxjorgex@gmail.com', 'Stand Automóvel');
                        $mail->addAddress($conta["email"], $conta["name"]);

                        $mail->isHTML(true);
                        $mail->Subject = 'Repor a password';
                        $mail->Body = 'Olá, ' . htmlspecialchars($conta["name"]) . '.<br><br>'
                            . 'Clique no link para repor a sua password:<br>'
                            . '<a href="' . htmlspecialchars($link) . '">Clique para repor a password</a><br><br>'
                            . 'O link é válido durante ' . $minutos . ' minutos.<br>'
                            . 'Se não foi você, ignore este email.';
                        $mail->AltBody = 'Para repor a sua password abra este link: ' . $link;

                        $mail->send();
                        $emailEnviado = true;
                    } catch (Exception $e) {
                        error_log("Erro ao enviar email: " . $mail->ErrorInfo);
                    }
                }

                if ($emailEnviado) {
                    $sucessoPassword = "Enviámos um email para " . $conta["email"] . " com o link para repor a password.";
                    registarLog($ligacao, $idUtilizador, "password_reset_requested", "Solicitou email de reposição de password");
                } else {
                    $erroPassword = "Não foi possível enviar o email. Tente novamente mais tarde.";
                }
            }
        }

        /* ---------- Remover foto de perfil ---------- */
        if ($acao == "remover_foto") {

            $query = $ligacao->prepare("SELECT photo FROM users WHERE id = ?");
            $query->bind_param("i", $idUtilizador);
            $query->execute();
            $antigo = $query->get_result()->fetch_assoc();
            $query->close();

            if (!empty($antigo["photo"]) && strpos($antigo["photo"], "assets/profile/") === 0) {
                $antigoAbs = __DIR__ . "/../" . $antigo["photo"];
                if (is_file($antigoAbs)) {
                    @unlink($antigoAbs);
                }
            }

            $query = $ligacao->prepare("UPDATE users SET photo = NULL WHERE id = ?");
            $query->bind_param("i", $idUtilizador);

            if ($query->execute()) {
                $sucessoFoto = "Foto de perfil removida.";
                registarLog($ligacao, $idUtilizador, "photo_removed", "Removeu a foto de perfil");
            } else {
                $erroFoto = "Não foi possível remover a foto.";
            }

            $query->close();
        }

        /* ---------- Carregar nova foto de perfil ---------- */
        if ($acao == "foto") {

            if (!isset($_FILES["foto"]) || $_FILES["foto"]["error"] === UPLOAD_ERR_NO_FILE) {

                $erroFoto = "Escolha uma imagem para carregar.";

            } elseif ($_FILES["foto"]["error"] === UPLOAD_ERR_INI_SIZE || $_FILES["foto"]["error"] === UPLOAD_ERR_FORM_SIZE) {

                $erroFoto = "A imagem não pode ultrapassar 2 MB.";

            } elseif ($_FILES["foto"]["error"] !== UPLOAD_ERR_OK || !is_uploaded_file($_FILES["foto"]["tmp_name"])) {

                $erroFoto = "Ocorreu um erro no upload. Tente novamente.";

            } else {

                $ficheiro = $_FILES["foto"];
                $tamanhoMax = 2 * 1024 * 1024; // 2 MB

                if ($ficheiro["size"] > $tamanhoMax) {

                    $erroFoto = "A imagem não pode ultrapassar 2 MB.";

                } else {

                    $info = @getimagesize($ficheiro["tmp_name"]);
                    $tiposPermitidos = [
                        IMAGETYPE_JPEG => "jpg",
                        IMAGETYPE_PNG  => "png",
                        IMAGETYPE_WEBP => "webp",
                    ];

                    if ($info === false || !isset($tiposPermitidos[$info[2]])) {

                        $erroFoto = "Só são aceites imagens JPG, PNG ou WEBP.";

                    } else {

                        $ext = $tiposPermitidos[$info[2]];
                        $pasta = __DIR__ . "/../assets/profile";

                        if (!is_dir($pasta)) {
                            mkdir($pasta, 0755, true);
                        }

                        $nomeFicheiro = "user_" . $idUtilizador . "_" . bin2hex(random_bytes(8)) . "." . $ext;
                        $caminhoAbsoluto = $pasta . "/" . $nomeFicheiro;
                        $caminhoBd = "assets/profile/" . $nomeFicheiro;

                        if (!move_uploaded_file($ficheiro["tmp_name"], $caminhoAbsoluto)) {

                            $erroFoto = "Não foi possível guardar a imagem no servidor.";

                        } else {

                            $query = $ligacao->prepare("SELECT photo FROM users WHERE id = ?");
                            $query->bind_param("i", $idUtilizador);
                            $query->execute();
                            $antigo = $query->get_result()->fetch_assoc();
                            $query->close();

                            if (!empty($antigo["photo"]) && strpos($antigo["photo"], "assets/profile/") === 0) {
                                $antigoAbs = __DIR__ . "/../" . $antigo["photo"];
                                if (is_file($antigoAbs)) {
                                    @unlink($antigoAbs);
                                }
                            }

                            $query = $ligacao->prepare("UPDATE users SET photo = ? WHERE id = ?");
                            $query->bind_param("si", $caminhoBd, $idUtilizador);

                            if ($query->execute()) {
                                $sucessoFoto = "Foto de perfil atualizada com sucesso.";
                                registarLog($ligacao, $idUtilizador, "photo_updated", "Atualizou a foto de perfil");
                            } else {
                                $erroFoto = "A imagem foi guardada, mas não foi possível atualizar a base de dados.";
                            }

                            $query->close();
                        }
                    }
                }
            }
        }

        /* ---------- Desativar conta ---------- */
        if ($acao == "desativar_conta") {

            $query = $ligacao->prepare("UPDATE users SET is_active = 0 WHERE id = ?");
            $query->bind_param("i", $idUtilizador);

            if ($query->execute()) {
                registarLog($ligacao, $idUtilizador, "account_deactivated", "Desativou a própria conta");
                $query->close();
                $ligacao->close();

                session_unset();
                session_destroy();
                header("Location: ../login.php");
                exit;
            } else {
                $erroConta = "Não foi possível desativar a conta. Tente novamente.";
                $query->close();
            }
        }
    }
}

// Ler dados atualizados do utilizador
$query = $ligacao->prepare("SELECT name, email, role, photo FROM users WHERE id = ?");
$query->bind_param("i", $idUtilizador);
$query->execute();
$utilizador = $query->get_result()->fetch_assoc();
$query->close();

// Próximo test drive agendado
$proximaReserva = null;
$query = $ligacao->prepare("
    SELECT r.reservation_date, r.reservation_time, v.brand, v.model
    FROM reservations r
    JOIN vehicles v ON v.id = r.vehicle_id
    WHERE r.user_id = ?
      AND r.status = 'active'
      AND CONCAT(r.reservation_date, ' ', r.reservation_time) >= NOW()
    ORDER BY r.reservation_date ASC, r.reservation_time ASC
    LIMIT 1
");
$query->bind_param("i", $idUtilizador);
$query->execute();
$proximaReserva = $query->get_result()->fetch_assoc();
$query->close();

// Última atividade da conta
$ultimaAtividade = null;
$query = $ligacao->prepare("SELECT description, created_at FROM logs WHERE user_id = ? ORDER BY created_at DESC LIMIT 1");
$query->bind_param("i", $idUtilizador);
$query->execute();
$ultimaAtividade = $query->get_result()->fetch_assoc();
$query->close();

$ligacao->close();

if (!$utilizador) {
    session_unset();
    session_destroy();
    header("Location: ../login.php");
    exit;
}

$inicial = mb_strtoupper(mb_substr($utilizador["name"], 0, 1));

$fotoUrl = "";
if (!empty($utilizador["photo"])) {
    $caminhoDisco = __DIR__ . "/../" . $utilizador["photo"];
    if (is_file($caminhoDisco)) {
        $fotoUrl = "../" . $utilizador["photo"];
    }
}
$navFotoUrl = "";
if (!empty($utilizador["photo"])) {
    $caminhoDisco = __DIR__ . "/../" . $utilizador["photo"];
    if (is_file($caminhoDisco)) {
        $navFotoUrl = "../" . $utilizador["photo"];  // estás em /user/
        $fotoUrl = $navFotoUrl;
    }
}
?>
<!DOCTYPE html>
<html lang="pt-PT">

<head>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@400;500;600;700&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/bootstrap.min.css">
    <link rel="stylesheet" href="../assets/style.css">
</head>

<body>

    <!-- ============ NAVBAR ============ -->
    <?php
$navFotoUrl = $fotoUrl; // para a navbar mostrar a foto
require __DIR__ . "/../navbar.php";
?>


    <!-- ============ PERFIL ============ -->
    <main>
        <section class="ah-section">
            <div class="container">

                <div class="ah-section-head mb-4">
                    <h1 class="ah-section-title">O meu perfil</h1>
                    <p class="ah-section-sub">Atualiza a tua foto, os teus dados pessoais e a segurança da conta.</p>
                </div>

                <div class="row g-4 align-items-start">
                    <!-- Coluna Direita: Definições da Conta -->
                    
                <div class="row g-4 align-items-start">

                    <!-- COLUNA ESQUERDA: PERFIL -->
                    <div class="col-lg-4">
                        <div class="ah-booking text-center">

                            <?php if ($fotoUrl != ""): ?>
                                <img
                                    src="<?php echo htmlspecialchars($fotoUrl); ?>"
                                    alt="Foto de perfil"
                                    width="96"
                                    height="96"
                                    class="mx-auto mb-3"
                                    style="width:96px;height:96px;border-radius:50%;object-fit:cover;display:block;border:2px solid var(--ah-line)"
                                >
                            <?php else: ?>
                                <div class="ah-brand-mark mx-auto mb-3" style="width:96px;height:96px;border-radius:50%;font:700 2.4rem var(--ah-font-display);color:#fff;display:grid;place-items:center">
                                    <?php echo htmlspecialchars($inicial); ?>
                                </div>
                            <?php endif; ?>

                            <h2 style="font-size:1.45rem;margin-bottom:.2rem">
                                <?php echo htmlspecialchars($utilizador["name"]); ?>
                            </h2>

                            <p class="mb-3" style="color:var(--ah-muted);font-size:.92rem">
                                <?php echo htmlspecialchars($utilizador["email"]); ?>
                            </p>

                            <div class="d-flex justify-content-center gap-2 mb-4">
                                <span class="ah-badge new" style="position:static;display:inline-block">
                                    <?php echo $utilizador["role"] == "admin" ? "Administrador" : "Cliente"; ?>
                                </span>

                                <span class="ah-badge" style="position:static;display:inline-block">
                                    Verificado
                                </span>
                            </div>

                            <!-- PRÓXIMO TEST DRIVE -->
                            <div class="text-start p-3 mb-3" style="border:1px solid var(--ah-line);border-radius:12px;background:var(--ah-surface-2)">
                                <div style="font-size:.78rem;text-transform:uppercase;letter-spacing:.06em;color:var(--ah-muted);margin-bottom:.35rem">
                                    Próximo test drive
                                </div>

                                <?php if ($proximaReserva): ?>
                                    <div style="color:var(--ah-white);font-weight:600;font-size:.95rem">
                                        <?php echo htmlspecialchars($proximaReserva["brand"] . " " . $proximaReserva["model"]); ?>
                                    </div>

                                    <div style="color:var(--ah-blue-bright);font-size:.88rem;margin-top:.15rem">
                                        <?php echo htmlspecialchars(date("d/m/Y", strtotime($proximaReserva["reservation_date"]))); ?>
                                        às
                                        <?php echo htmlspecialchars(substr($proximaReserva["reservation_time"], 0, 5)); ?>
                                    </div>
                                <?php else: ?>
                                    <div style="color:var(--ah-muted);font-size:.9rem">
                                        Sem test drives agendados.
                                    </div>
                                <?php endif; ?>
                            </div>

                            <!-- ÚLTIMA ATIVIDADE -->
                            <?php if ($ultimaAtividade): ?>
                                <div class="text-start p-3 mb-4" style="border:1px solid var(--ah-line);border-radius:12px;background:var(--ah-surface-2)">
                                    <div style="font-size:.78rem;text-transform:uppercase;letter-spacing:.06em;color:var(--ah-muted);margin-bottom:.35rem">
                                        Última atividade
                                    </div>

                                    <div style="color:var(--ah-white);font-size:.88rem">
                                        <?php echo htmlspecialchars($ultimaAtividade["description"]); ?>
                                    </div>

                                    <div style="color:var(--ah-muted);font-size:.8rem;margin-top:.2rem">
                                        <?php echo htmlspecialchars(date("d/m/Y H:i", strtotime($ultimaAtividade["created_at"]))); ?>
                                    </div>
                                </div>
                            <?php endif; ?>

                            <!-- TERMINAR SESSÃO -->
                            <a href="../logout.php" class="btn btn-ah w-100">
                                Terminar sessão
                            </a>

                            <hr style="border-color:var(--ah-line);margin:1.5rem 0">

                            <!-- DESATIVAR CONTA -->
                            <div class="text-start">
                                <h2 class="ah-section-title mb-2" style="font-size:1.2rem">
                                    Desativar conta
                                </h2>

                                <p class="mb-3" style="color:var(--ah-muted);font-size:.9rem">
                                    Ao desativar a conta, deixas de conseguir iniciar sessão até que um administrador a volte a ativar.
                                </p><br>

                                <?php if ($erroConta != ""): ?>
                                    <div class="ah-error show mb-3" role="alert">
                                        <?php echo htmlspecialchars($erroConta); ?>
                                    </div>
                                <?php endif; ?>

                                <form method="POST" action="profile.php" novalidate>
                                    <input type="hidden" name="csrf" value="<?php echo htmlspecialchars($_SESSION["csrf"]); ?>">
                                    <input type="hidden" name="acao" value="desativar_conta">

                                    <button
                                        type="submit"
                                        class="btn btn-ghost btn-sm w-100"
                                        onclick="return confirm('Tem a certeza de que quer desativar a tua conta? Terá de criar outra para ter acesso novamente.')"
                                    >
                                        Desativar a minha conta
                                    </button>
                                </form>
                            </div>

                        </div>
                    </div>


                    <!-- COLUNA DIREITA: DEFINIÇÕES -->
                    <div class="col-lg-8">

                        <!-- FOTO E DADOS PESSOAIS -->
                        <div class="ah-booking mb-4">
                            <h2 class="ah-section-title mb-2" style="font-size:1.45rem">
                                Foto de perfil
                            </h2>

                            <?php if ($sucessoFoto != ""): ?>
                                <div class="ah-form-success show mb-3" role="status">
                                    <?php echo htmlspecialchars($sucessoFoto); ?>
                                </div>
                            <?php endif; ?>

                            <?php if ($erroFoto != ""): ?>
                                <div class="ah-error show mb-3" role="alert">
                                    <?php echo htmlspecialchars($erroFoto); ?>
                                </div>
                            <?php endif; ?>

                            <!-- PRÉ-VISUALIZAÇÃO DA FOTO -->
                            <div class="d-flex align-items-center gap-3 mb-3">

                                <?php if ($fotoUrl != ""): ?>
                                    <img
                                        id="previewFoto"
                                        src="<?php echo htmlspecialchars($fotoUrl); ?>"
                                        alt="Pré-visualização"
                                        width="64"
                                        height="64"
                                        style="width:64px;height:64px;border-radius:50%;object-fit:cover;border:2px solid var(--ah-line);flex-shrink:0"
                                    >
                                <?php else: ?>
                                    <img
                                        id="previewFoto"
                                        src=""
                                        alt="Pré-visualização"
                                        width="64"
                                        height="64"
                                        style="width:64px;height:64px;border-radius:50%;object-fit:cover;border:2px solid var(--ah-line);flex-shrink:0;display:none"
                                    >

                                    <div
                                        id="previewInicial"
                                        class="ah-brand-mark"
                                        style="width:64px;height:64px;border-radius:50%;font:700 1.6rem var(--ah-font-display);color:#fff;display:grid;place-items:center;flex-shrink:0"
                                    >
                                        <?php echo htmlspecialchars($inicial); ?>
                                    </div>
                                <?php endif; ?>

                                <div style="font-size:.9rem;color:var(--ah-muted)">
                                    A foto escolhida aparece também no canto superior direito da barra de navegação.
                                </div>

                            </div>

                            <!-- ALTERAR FOTO -->
                                                        <!-- ALTERAR FOTO -->
                            <form method="POST" action="profile.php" enctype="multipart/form-data" novalidate>
                                <input type="hidden" name="csrf" value="<?php echo htmlspecialchars($_SESSION["csrf"]); ?>">
                                <input type="hidden" name="acao" value="foto">

                                <div class="ah-form-group">
                                    <label for="foto">Selecionar nova imagem</label>
                                    <input
                                        class="ah-form-control"
                                        type="file"
                                        id="foto"
                                        name="foto"
                                        accept="image/jpeg,image/png,image/webp"
                                    >
                                </div>

                                <button type="submit" class="btn btn-ah">
                                    Guardar foto
                                </button>
                                                            <?php if ($fotoUrl != ""): ?>
                                <form method="POST" action="profile.php" class="mt-2" novalidate>
                                    <input type="hidden" name="csrf" value="<?php echo htmlspecialchars($_SESSION["csrf"]); ?>">
                                    <input type="hidden" name="acao" value="remover_foto">

                                    <button
                                        type="submit"
                                        class="btn btn-ghost btn-sm"
                                        onclick="return confirm('Tens a certeza de que queres remover a foto de perfil?')"
                                    >
                                        Remover foto atual
                                    </button>
                                </form>
                            <?php endif; ?>
                            </form>


                            

                            <hr style="border-color:var(--ah-line);margin:1.5rem 0">
                            <h2 class="ah-section-title mb-3" style="font-size:1.2rem">
                                Dados pessoais
                            </h2>

                            <?php if ($sucessoDados != ""): ?>
                                <div class="ah-form-success show mb-3" role="status">
                                    <?php echo htmlspecialchars($sucessoDados); ?>
                                </div>
                            <?php endif; ?>

                            <?php if ($erroDados != ""): ?>
                                <div class="ah-error show mb-3" role="alert">
                                    <?php echo htmlspecialchars($erroDados); ?>
                                </div>
                            <?php endif; ?>

                            <form method="POST" action="profile.php" novalidate>
                                <input type="hidden" name="csrf" value="<?php echo htmlspecialchars($_SESSION["csrf"]); ?>">
                                <input type="hidden" name="acao" value="dados">

                                <div class="row g-3 mb-3">

                                    <div class="col-md-6">
                                        <div class="ah-form-group mb-0">
                                            <label for="name">Nome completo</label>

                                            <input
                                                class="ah-form-control"
                                                type="text"
                                                id="name"
                                                name="name"
                                                value="<?php echo htmlspecialchars($utilizador["name"]); ?>"
                                                autocomplete="name"
                                            >
                                        </div>
                                    </div>

                                    <div class="col-md-6">
                                        <div class="ah-form-group mb-0">
                                            <label for="email">Email da conta</label>

                                            <input
                                                class="ah-form-control"
                                                type="email"
                                                id="email"
                                                value="<?php echo htmlspecialchars($utilizador["email"]); ?>"
                                                disabled
                                            >
                                        </div>
                                    </div>

                                </div>

                                <button type="submit" class="btn btn-ah">
                                    Guardar alterações
                                </button>
                            </form>

                        </div>


                        <!-- SEGURANÇA / PASSWORD -->
                        <div class="ah-booking mb-4">
                            <h2 class="ah-section-title mb-2" style="font-size:1.45rem">
                                Alterar password
                            </h2>

                            <p class="mb-4" style="color:var(--ah-muted)">
                                Por segurança, a alteração de password é confirmada por email.
                                Enviaremos uma ligação válida durante 60 minutos para
                                <strong style="color:var(--ah-white)">
                                    <?php echo htmlspecialchars($utilizador["email"]); ?>
                                </strong>.
                            </p>

                            <?php if ($sucessoPassword != ""): ?>
                                <div class="ah-form-success show mb-3" role="status">
                                    <?php echo htmlspecialchars($sucessoPassword); ?>
                                </div>
                            <?php endif; ?>

                            <?php if ($erroPassword != ""): ?>
                                <div class="ah-error show mb-3" role="alert">
                                    <?php echo htmlspecialchars($erroPassword); ?>
                                </div>
                            <?php endif; ?>

                            <form method="POST" action="profile.php" novalidate>
                                <input type="hidden" name="csrf" value="<?php echo htmlspecialchars($_SESSION["csrf"]); ?>">
                                <input type="hidden" name="acao" value="reset_email">

                                <button type="submit" class="btn btn-ah">
                                    Enviar link para repor password
                                </button>
                            </form>

                        </div>

                    </div>
                </div>

                </div>

            </div>
        </section>
    </main>
</body>
</html>
