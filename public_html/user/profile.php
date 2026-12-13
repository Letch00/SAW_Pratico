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

$idUser = (int) $_SESSION["user_id"];

$errorData = "";
$successData = "";
$errorPassword = "";
$successPassword = "";
$errorPhoto = "";
$successPhoto = "";
$errorAccount = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $csrf = ReadRaw(INPUT_POST, "csrf");
    $action = ReadText(INPUT_POST, "acao");

    if (!hash_equals($_SESSION["csrf"], $csrf)) {

        $errorData = "Pedido inválido. Atualize a página e tente novamente.";

    } elseif (in_array($action, ["dados", "reset_email", "foto", "remover_foto", "desativar_conta"], true)) {

        /* ---------- Alterar nome ---------- */
        if ($action == "dados") {

            $name = ReadText(INPUT_POST, "name");

            if (!validName($name)) {
                $errorData = "O nome só pode ter letras e espaços (2 a 100 caracteres).";
            } else {
                $query = $ligacao->prepare("UPDATE users SET name = ? WHERE id = ?");
                $query->bind_param("si", $name, $idUser);

                if ($query->execute()) {
                    $_SESSION["name"] = $name;
                    $successData = "Nome atualizado com sucesso.";
                    registarLog($ligacao, $idUser, "profile_updated", "Atualizou o nome de perfil");
                } else {
                    $errorData = "Não foi possível atualizar o nome.";
                }

                $query->close();
            }
        }

        /* ---------- Enviar email para repor a password ---------- */
        if ($action == "reset_email") {

            $query = $ligacao->prepare("SELECT name, email FROM users WHERE id = ?");
            $query->bind_param("i", $idUser);
            $query->execute();
            $account = $query->get_result()->fetch_assoc();
            $query->close();

            if ($account) {

                $token = bin2hex(random_bytes(32));
                $tokenHash = hash("sha256", $token);
                $minutes = 60;
                $expiryDate = date("Y-m-d H:i:s", time() + $minutes * 60);

                $query = $ligacao->prepare("UPDATE users SET reset_link_token = ?, expiry_date = ? WHERE id = ?");
                $query->bind_param("ssi", $tokenHash, $expiryDate, $idUser);
                $saved = $query->execute();
                $query->close();

                $siteUrl = "http://tpratico.pt";
                $link = $siteUrl . "/resetPassword.php?email="
                    . urlencode($account["email"]) . "&token=" . $token;

                $emailSent = false;

                if ($saved) {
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
                        $mail->addAddress($account["email"], $account["name"]);

                        $mail->isHTML(true);
                        $mail->Subject = 'Repor a password';
                        $mail->Body = 'Olá, ' . htmlspecialchars($account["name"]) . '.<br><br>'
                            . 'Clique no link para repor a sua password:<br>'
                            . '<a href="' . htmlspecialchars($link) . '">Clique para repor a password</a><br><br>'
                            . 'O link é válido durante ' . $minutes . ' minutos.<br>'
                            . 'Se não foi você, ignore este email.';
                        $mail->AltBody = 'Para repor a sua password abra este link: ' . $link;

                        $mail->send();
                        $emailSent = true;
                    } catch (Exception $e) {
                        error_log("Erro ao enviar email: " . $mail->ErrorInfo);
                    }
                }

                if ($emailSent) {
                    $successPassword = "Enviámos um email para " . $account["email"] . " com o link para repor a password.";
                    registarLog($ligacao, $idUser, "password_reset_requested", "Solicitou email de reposição de password");
                } else {
                    $errorPassword = "Não foi possível enviar o email. Tente novamente mais tarde.";
                }
            }
        }

        /* ---------- Remover foto de perfil ---------- */
        if ($action == "remover_foto") {

            $query = $ligacao->prepare("SELECT photo FROM users WHERE id = ?");
            $query->bind_param("i", $idUser);
            $query->execute();
            $oldPhoto = $query->get_result()->fetch_assoc();
            $query->close();

            if (!empty($oldPhoto["photo"]) && strpos($oldPhoto["photo"], "assets/profile/") === 0) {
                $oldAbsPath = __DIR__ . "/../" . $oldPhoto["photo"];
                if (is_file($oldAbsPath)) {
                    @unlink($oldAbsPath);
                }
            }

            $query = $ligacao->prepare("UPDATE users SET photo = NULL WHERE id = ?");
            $query->bind_param("i", $idUser);

            if ($query->execute()) {
                $successPhoto = "Foto de perfil removida.";
                registarLog($ligacao, $idUser, "photo_removed", "Removeu a foto de perfil");
            } else {
                $errorPhoto = "Não foi possível remover a foto.";
            }

            $query->close();
        }

        /* ---------- Carregar nova foto de perfil ---------- */
        if ($action == "foto") {

            if (!isset($_FILES["foto"]) || $_FILES["foto"]["error"] === UPLOAD_ERR_NO_FILE) {

                $errorPhoto = "Escolha uma imagem para carregar.";

            } elseif ($_FILES["foto"]["error"] === UPLOAD_ERR_INI_SIZE || $_FILES["foto"]["error"] === UPLOAD_ERR_FORM_SIZE) {

                $errorPhoto = "A imagem não pode ultrapassar 2 MB.";

            } elseif ($_FILES["foto"]["error"] !== UPLOAD_ERR_OK || !is_uploaded_file($_FILES["foto"]["tmp_name"])) {

                $errorPhoto = "Ocorreu um erro no upload. Tente novamente.";

            } else {

                $file = $_FILES["foto"];
                $maxSize = 2 * 1024 * 1024; // 2 MB

                if ($file["size"] > $maxSize) {

                    $errorPhoto = "A imagem não pode ultrapassar 2 MB.";

                } else {

                    $info = @getimagesize($file["tmp_name"]);
                    $allowedTypes = [
                        IMAGETYPE_JPEG => "jpg",
                        IMAGETYPE_PNG  => "png",
                        IMAGETYPE_WEBP => "webp",
                    ];

                    if ($info === false || !isset($allowedTypes[$info[2]])) {

                        $errorPhoto = "Só são aceites imagens JPG, PNG ou WEBP.";

                    } else {

                        $ext = $allowedTypes[$info[2]];
                        $folder = __DIR__ . "/../assets/profile";

                        if (!is_dir($folder)) {
                            mkdir($folder, 0755, true);
                        }

                        $fileName = "user_" . $idUser . "_" . bin2hex(random_bytes(8)) . "." . $ext;
                        $absolutePath = $folder . "/" . $fileName;
                        $dbPath = "assets/profile/" . $fileName;

                        if (!move_uploaded_file($file["tmp_name"], $absolutePath)) {

                            $errorPhoto = "Não foi possível guardar a imagem no servidor.";

                        } else {

                            $query = $ligacao->prepare("SELECT photo FROM users WHERE id = ?");
                            $query->bind_param("i", $idUser);
                            $query->execute();
                            $oldPhoto = $query->get_result()->fetch_assoc();
                            $query->close();

                            if (!empty($oldPhoto["photo"]) && strpos($oldPhoto["photo"], "assets/profile/") === 0) {
                                $oldAbsPath = __DIR__ . "/../" . $oldPhoto["photo"];
                                if (is_file($oldAbsPath)) {
                                    @unlink($oldAbsPath);
                                }
                            }

                            $query = $ligacao->prepare("UPDATE users SET photo = ? WHERE id = ?");
                            $query->bind_param("si", $dbPath, $idUser);

                            if ($query->execute()) {
                                $successPhoto = "Foto de perfil atualizada com sucesso.";
                                registarLog($ligacao, $idUser, "photo_updated", "Atualizou a foto de perfil");
                            } else {
                                $errorPhoto = "A imagem foi guardada, mas não foi possível atualizar a base de dados.";
                            }

                            $query->close();
                        }
                    }
                }
            }
        }

        /* ---------- Desativar conta ---------- */
        if ($action == "desativar_conta") {

            $query = $ligacao->prepare("UPDATE users SET is_active = 0 WHERE id = ?");
            $query->bind_param("i", $idUser);

            if ($query->execute()) {
                registarLog($ligacao, $idUser, "account_deactivated", "Desativou a própria conta");
                $query->close();
                $ligacao->close();

                session_unset();
                session_destroy();
                header("Location: ../login.php");
                exit;
            } else {
                $errorAccount = "Não foi possível desativar a conta. Tente novamente.";
                $query->close();
            }
        }
    }
}

// Ler dados atualizados do utilizador
$query = $ligacao->prepare("SELECT name, email, role, photo FROM users WHERE id = ?");
$query->bind_param("i", $idUser);
$query->execute();
$user = $query->get_result()->fetch_assoc();
$query->close();

// Próximo test drive agendado
$nextReservation = null;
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
$query->bind_param("i", $idUser);
$query->execute();
$nextReservation = $query->get_result()->fetch_assoc();
$query->close();

// Última atividade da conta
$lastActivity = null;
$query = $ligacao->prepare("SELECT description, created_at FROM logs WHERE user_id = ? ORDER BY created_at DESC LIMIT 1");
$query->bind_param("i", $idUser);
$query->execute();
$lastActivity = $query->get_result()->fetch_assoc();
$query->close();

$ligacao->close();

if (!$user) {
    session_unset();
    session_destroy();
    header("Location: ../login.php");
    exit;
}

$initial = mb_strtoupper(mb_substr($user["name"], 0, 1));

$photoUrl = "";
if (!empty($user["photo"])) {
    $diskPath = __DIR__ . "/../" . $user["photo"];
    if (is_file($diskPath)) {
        $photoUrl = "../" . $user["photo"];
    }
}
$navPhotoUrl = "";
if (!empty($user["photo"])) {
    $diskPath = __DIR__ . "/../" . $user["photo"];
    if (is_file($diskPath)) {
        $navPhotoUrl = "../" . $user["photo"];  // estás em /user/
        $photoUrl = $navPhotoUrl;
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
$navPhotoUrl = $photoUrl; // para a navbar mostrar a foto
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

                            <?php if ($photoUrl != ""): ?>
                                <img
                                    src="<?php echo htmlspecialchars($photoUrl); ?>"
                                    alt="Foto de perfil"
                                    width="96"
                                    height="96"
                                    class="mx-auto mb-3"
                                    style="width:96px;height:96px;border-radius:50%;object-fit:cover;display:block;border:2px solid var(--ah-line)"
                                >
                            <?php else: ?>
                                <div class="ah-brand-mark mx-auto mb-3" style="width:96px;height:96px;border-radius:50%;font:700 2.4rem var(--ah-font-display);color:#fff;display:grid;place-items:center">
                                    <?php echo htmlspecialchars($initial); ?>
                                </div>
                            <?php endif; ?>

                            <h2 style="font-size:1.45rem;margin-bottom:.2rem">
                                <?php echo htmlspecialchars($user["name"]); ?>
                            </h2>

                            <p class="mb-3" style="color:var(--ah-muted);font-size:.92rem">
                                <?php echo htmlspecialchars($user["email"]); ?>
                            </p>

                            <div class="d-flex justify-content-center gap-2 mb-4">
                                <span class="ah-badge new" style="position:static;display:inline-block">
                                    <?php echo $user["role"] == "admin" ? "Administrador" : "Cliente"; ?>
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

                                <?php if ($nextReservation): ?>
                                    <div style="color:var(--ah-white);font-weight:600;font-size:.95rem">
                                        <?php echo htmlspecialchars($nextReservation["brand"] . " " . $nextReservation["model"]); ?>
                                    </div>

                                    <div style="color:var(--ah-blue-bright);font-size:.88rem;margin-top:.15rem">
                                        <?php echo htmlspecialchars(date("d/m/Y", strtotime($nextReservation["reservation_date"]))); ?>
                                        às
                                        <?php echo htmlspecialchars(substr($nextReservation["reservation_time"], 0, 5)); ?>
                                    </div>
                                <?php else: ?>
                                    <div style="color:var(--ah-muted);font-size:.9rem">
                                        Sem test drives agendados.
                                    </div>
                                <?php endif; ?>
                            </div>

                            <!-- ÚLTIMA ATIVIDADE -->
                            <?php if ($lastActivity): ?>
                                <div class="text-start p-3 mb-4" style="border:1px solid var(--ah-line);border-radius:12px;background:var(--ah-surface-2)">
                                    <div style="font-size:.78rem;text-transform:uppercase;letter-spacing:.06em;color:var(--ah-muted);margin-bottom:.35rem">
                                        Última atividade
                                    </div>

                                    <div style="color:var(--ah-white);font-size:.88rem">
                                        <?php echo htmlspecialchars($lastActivity["description"]); ?>
                                    </div>

                                    <div style="color:var(--ah-muted);font-size:.8rem;margin-top:.2rem">
                                        <?php echo htmlspecialchars(date("d/m/Y H:i", strtotime($lastActivity["created_at"]))); ?>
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
                                    Ao desativar a conta perdeá o acesso à sua conta.
                                </p><br>

                                <?php if ($errorAccount != ""): ?>
                                    <div class="ah-error show mb-3" role="alert">
                                        <?php echo htmlspecialchars($errorAccount); ?>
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


                    <!-- DEFINIÇÕES -->
                    <div class="col-lg-8">

                        <!-- FOTO E DADOS PESSOAIS -->
                        <div class="ah-booking mb-4">
                            <h2 class="ah-section-title mb-2" style="font-size:1.45rem">
                                Foto de perfil
                            </h2>

                            <?php if ($successPhoto != ""): ?>
                                <div class="ah-form-success show mb-3" role="status">
                                    <?php echo htmlspecialchars($successPhoto); ?>
                                </div>
                            <?php endif; ?>

                            <?php if ($errorPhoto != ""): ?>
                                <div class="ah-error show mb-3" role="alert">
                                    <?php echo htmlspecialchars($errorPhoto); ?>
                                </div>
                            <?php endif; ?>

                            <!-- PRÉ-VISUALIZAÇÃO DA FOTO -->
                            <div class="d-flex align-items-center gap-3 mb-3">

                                <?php if ($photoUrl != ""): ?>
                                    <img
                                        id="previewFoto"
                                        src="<?php echo htmlspecialchars($photoUrl); ?>"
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
                                        <?php echo htmlspecialchars($initial); ?>
                                    </div>
                                <?php endif; ?>

                                <div style="font-size:.9rem;color:var(--ah-muted)">
                                    A foto escolhida aparece também no canto superior direito da barra de navegação.
                                </div>

                            </div>

                            <!-- ALTERAR FOTO -->
                            <form id="formUploadFoto" method="POST" action="profile.php" enctype="multipart/form-data" novalidate>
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
                            </form>

                            <!-- FORMULÁRIO DE REMOVER  -->
                            <?php if ($photoUrl != ""): ?>
                                <form id="formRemoverFoto" method="POST" action="profile.php" novalidate>
                                    <input type="hidden" name="csrf" value="<?php echo htmlspecialchars($_SESSION["csrf"]); ?>">
                                    <input type="hidden" name="acao" value="remover_foto">
                                </form>
                            <?php endif; ?>
                            
                            <!-- BOTÕES LADO A LADO -->
                            <div class="d-flex flex-wrap gap-2 align-items-center">
                                <button type="submit" form="formUploadFoto" class="btn btn-ah">
                                    Guardar foto
                                </button>
                            
                                <?php if ($photoUrl != ""): ?>
                                    <button
                                        type="submit"
                                        form="formRemoverFoto"
                                        class="btn btn-ghost"
                                        onclick="return confirm('Tens a certeza de que queres remover a foto de perfil?')"
                                    >
                                        Remover foto atual
                                    </button>
                                <?php endif; ?>
                            </div>


                            <hr style="border-color:var(--ah-line);margin:1.5rem 0">
                            <h2 class="ah-section-title mb-3" style="font-size:1.2rem">
                                Dados pessoais
                            </h2>

                            <?php if ($successData != ""): ?>
                                <div class="ah-form-success show mb-3" role="status">
                                    <?php echo htmlspecialchars($successData); ?>
                                </div>
                            <?php endif; ?>

                            <?php if ($errorData != ""): ?>
                                <div class="ah-error show mb-3" role="alert">
                                    <?php echo htmlspecialchars($errorData); ?>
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
                                                value="<?php echo htmlspecialchars($user["name"]); ?>"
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
                                                value="<?php echo htmlspecialchars($user["email"]); ?>"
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
                                    <?php echo htmlspecialchars($user["email"]); ?>
                                </strong>.
                            </p>

                            <?php if ($successPassword != ""): ?>
                                <div class="ah-form-success show mb-3" role="status">
                                    <?php echo htmlspecialchars($successPassword); ?>
                                </div>
                            <?php endif; ?>

                            <?php if ($errorPassword != ""): ?>
                                <div class="ah-error show mb-3" role="alert">
                                    <?php echo htmlspecialchars($errorPassword); ?>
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