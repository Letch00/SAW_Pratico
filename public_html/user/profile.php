<?php

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

session_start();

// Só utilizadores com sessão iniciada
if (!isset($_SESSION["user_id"])) {
    header("Location: ../login.php");
    exit;
}

require __DIR__ . '/../../vendor/autoload.php';

$ligacao = new mysqli(
    "localhost",
    "root",
    "",
    "stand_automovel"
);

if ($ligacao->connect_error) {
    die("Erro na ligação à base de dados.");
}

// O id vem SEMPRE da sessão, nunca do URL
$idUtilizador = (int) $_SESSION["user_id"];

$erroDados = "";
$sucessoDados = "";
$erroPassword = "";
$sucessoPassword = "";
$erroFoto = "";
$sucessoFoto = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $acao = $_POST["acao"] ?? "";

    /* ---------- Alterar nome ---------- */
    if ($acao == "dados") {

        $nome = trim($_POST["name"] ?? "");

        if ($nome == "") {
            $erroDados = "Preencha o nome.";
        } else {
            $stmt = $ligacao->prepare("UPDATE users SET name = ? WHERE id = ?");
            $stmt->bind_param("si", $nome, $idUtilizador);

            if ($stmt->execute()) {
                $_SESSION["name"] = $nome;
                $sucessoDados = "Nome atualizado com sucesso.";
            } else {
                $erroDados = "Não foi possível atualizar o nome.";
            }

            $stmt->close();
        }
    }

    /* ---------- Enviar email para repor a password ---------- */
    if ($acao == "reset_email") {

        $stmt = $ligacao->prepare("SELECT name, email FROM users WHERE id = ?");
        $stmt->bind_param("i", $idUtilizador);
        $stmt->execute();
        $conta = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if ($conta) {

            $token = bin2hex(random_bytes(32));
            $tokenHash = hash("sha256", $token);
            $minutos = 60;
            $dataExpiracao = date("Y-m-d H:i:s", time() + $minutos * 60);

            $stmt = $ligacao->prepare("UPDATE users SET reset_link_token = ?, expiry_date = ? WHERE id = ?");
            $stmt->bind_param("ssi", $tokenHash, $dataExpiracao, $idUtilizador);
            $guardado = $stmt->execute();
            $stmt->close();

            $link = "http://localhost/TPRATICO/public_html/resetPassword.php?email="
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
            } else {
                $erroPassword = "Não foi possível enviar o email. Tente novamente mais tarde.";
            }
        }
    }

    /* ---------- Foto de perfil ---------- */
    // Na BD guarda-se o caminho (ex: assets/profile/memento2.png)
    // A página lê esse caminho e mostra a imagem do disco
    if ($acao == "foto") {

        if (!isset($_FILES["foto"]) || $_FILES["foto"]["error"] === UPLOAD_ERR_NO_FILE) {
            $erroFoto = "Escolha uma imagem para carregar.";
        } elseif ($_FILES["foto"]["error"] !== UPLOAD_ERR_OK) {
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
                    // Pasta que criaste: assets/profile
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

                        // Apagar foto antiga (só se estiver em assets/profile/)
                        $stmt = $ligacao->prepare("SELECT photo FROM users WHERE id = ?");
                        $stmt->bind_param("i", $idUtilizador);
                        $stmt->execute();
                        $antigo = $stmt->get_result()->fetch_assoc();
                        $stmt->close();

                        if (!empty($antigo["photo"]) && str_starts_with($antigo["photo"], "assets/profile/")) {
                            $antigoAbs = __DIR__ . "/../" . $antigo["photo"];
                            if (is_file($antigoAbs)) {
                                @unlink($antigoAbs);
                            }
                        }

                        $stmt = $ligacao->prepare("UPDATE users SET photo = ? WHERE id = ?");
                        $stmt->bind_param("si", $caminhoBd, $idUtilizador);

                        if ($stmt->execute()) {
                            $sucessoFoto = "Foto de perfil atualizada com sucesso.";
                        } else {
                            $erroFoto = "A imagem foi guardada, mas não foi possível atualizar a base de dados.";
                        }

                        $stmt->close();
                    }
                }
            }
        }
    }
}

// Ler dados DEPOIS das alterações (inclui photo)
$stmt = $ligacao->prepare("SELECT name, email, role, photo FROM users WHERE id = ?");
$stmt->bind_param("i", $idUtilizador);
$stmt->execute();
$utilizador = $stmt->get_result()->fetch_assoc();
$stmt->close();

$ligacao->close();

if (!$utilizador) {
    session_unset();
    session_destroy();
    header("Location: ../login.php");
    exit;
}

$inicial = mb_strtoupper(mb_substr($utilizador["name"], 0, 1));

// Caminho na BD -> URL a partir de /user/
$fotoUrl = "";
if (!empty($utilizador["photo"])) {
    $caminhoDisco = __DIR__ . "/../" . $utilizador["photo"];
    if (is_file($caminhoDisco)) {
        $fotoUrl = "../" . $utilizador["photo"];
    }
}

?>
<!DOCTYPE html>
<html lang="pt-PT">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>O meu perfil - Stand Automóvel</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@400;500;600;700&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/bootstrap.min.css">
    <link rel="stylesheet" href="../assets/style.css">
</head>

<body>

    <header>
        <nav class="ah-nav" aria-label="Principal">
            <div class="container">
                <a class="ah-brand" href="../index.php" aria-label="Início">
                    <span class="ah-brand-mark" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none"><path d="M3 13l2-5.5A2 2 0 0 1 6.9 6h10.2a2 2 0 0 1 1.9 1.5L21 13v5a1 1 0 0 1-1 1h-1a1 1 0 0 1-1-1v-1H6v1a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1v-5z" fill="#fff"/><circle cx="7" cy="15" r="1.3" fill="#2f6bff"/><circle cx="17" cy="15" r="1.3" fill="#2f6bff"/></svg>
                    </span>
                    <span>Stand<b>Auto</b></span>
                </a>

                <ul class="ah-nav-links ah-nav-desktop" role="list">
                    <li><a href="../index.php">Início</a></li>
                    <li><a href="vehicles.php">Veículos</a></li>
                    <li><a href="reservations.php">As minhas reservas</a></li>
                    <li><a href="profile.php" class="active">Perfil</a></li>
                </ul>

                <div class="ah-nav-cta ah-nav-desktop">
                    <a href="../logout.php" class="btn btn-ah btn-sm">Sair</a>
                </div>
            </div>
        </nav>
    </header>

    <main>
        <section class="ah-hero">
            <div class="container">

                <div class="ah-section-head">
                    <span class="ah-eyebrow">Área de cliente</span>
                    <h1 class="ah-section-title" style="font-size:2.2rem">O meu perfil</h1>
                </div>

                <div class="row g-4">

                    <div class="col-lg-4">
                        <div class="ah-booking text-center">
                            <?php if ($fotoUrl != ""): ?>
                                <img
                                    src="<?php echo htmlspecialchars($fotoUrl); ?>"
                                    alt="Foto de perfil"
                                    width="84"
                                    height="84"
                                    class="mx-auto mb-3"
                                    style="width:84px;height:84px;border-radius:50%;object-fit:cover;display:block;border:2px solid var(--ah-line)"
                                >
                            <?php else: ?>
                                <div class="ah-brand-mark mx-auto mb-3" style="width:84px;height:84px;border-radius:50%;font:700 2.2rem var(--ah-font-display);color:#fff;display:grid;place-items:center">
                                    <?php echo htmlspecialchars($inicial); ?>
                                </div>
                            <?php endif; ?>
                            <h2 style="font-size:1.4rem"><?php echo htmlspecialchars($utilizador["name"]); ?></h2>
                            <p class="mb-2"><?php echo htmlspecialchars($utilizador["email"]); ?></p>
                            <span class="ah-badge new" style="position:static;display:inline-block">
                                <?php echo $utilizador["role"] == "admin" ? "Administrador" : "Cliente"; ?>
                            </span>
                        </div>
                    </div>

                    <div class="col-lg-8">

                        <div class="ah-booking mb-4">
                            <h2 class="ah-section-title mb-3" style="font-size:1.5rem">Foto de perfil</h2>
                            <p class="mb-3" style="color: var(--ah-muted);">
                                JPG, PNG ou WEBP, máx. 2&nbsp;MB. Na BD guarda-se o caminho do ficheiro.
                            </p>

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

                            <?php if (!empty($utilizador["photo"])): ?>
                                <p class="mb-3" style="color:var(--ah-muted);font-size:.9rem">
                                    Caminho na BD:
                                    <code style="color:var(--ah-blue-bright)"><?php echo htmlspecialchars($utilizador["photo"]); ?></code>
                                </p>
                            <?php endif; ?>

                            <form method="POST" action="profile.php" enctype="multipart/form-data">
                                <input type="hidden" name="acao" value="foto">
                                <div class="ah-form-group">
                                    <label for="foto">Escolher imagem</label>
                                    <input class="ah-form-control" type="file" id="foto" name="foto" accept="image/jpeg,image/png,image/webp">
                                </div>
                                <button type="submit" class="btn btn-ah">Carregar foto</button>
                            </form>
                        </div>

                        <div class="ah-booking mb-4">
                            <h2 class="ah-section-title mb-4" style="font-size:1.5rem">Os meus dados</h2>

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

                            <form method="POST" action="profile.php">
                                <input type="hidden" name="acao" value="dados">

                                <div class="ah-form-group">
                                    <label for="name">Nome</label>
                                    <input class="ah-form-control" type="text" id="name" name="name"
                                        value="<?php echo htmlspecialchars($utilizador["name"]); ?>"
                                        autocomplete="name" required>
                                </div>

                                <div class="ah-form-group">
                                    <label for="email">Email (não pode ser alterado)</label>
                                    <input class="ah-form-control" type="email" id="email"
                                        value="<?php echo htmlspecialchars($utilizador["email"]); ?>"
                                        disabled>
                                </div>

                                <button type="submit" class="btn btn-ah">Guardar nome</button>
                            </form>
                        </div>

                        <div class="ah-booking">
                            <h2 class="ah-section-title mb-3" style="font-size:1.5rem">Alterar password</h2>
                            <p class="mb-4">
                                Ao clicar em "Alterar password" enviamos um link para o email da sua conta
                                (<?php echo htmlspecialchars($utilizador["email"]); ?>)
                                onde pode escolher uma nova password.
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

                            <form method="POST" action="profile.php">
                                <input type="hidden" name="acao" value="reset_email">
                                <button type="submit" class="btn btn-ah">Alterar password</button>
                            </form>
                        </div>

                    </div>
                </div>

            </div>
        </section>
    </main>

</body>

</html>