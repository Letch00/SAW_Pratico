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

// O id vem SEMPRE da sessão, nunca do URL: ninguém vê o perfil de outro utente
$idUtilizador = (int) $_SESSION["user_id"];

$erroDados = "";
$sucessoDados = "";
$erroPassword = "";
$sucessoPassword = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $acao = $_POST["acao"] ?? "";

    /* ---------- Alterar nome  ---------- */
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

            // Token aleatório. (O tutorial usa md5($email), que é previsível: qualquer
            // pessoa o conseguiria calcular.) Na BD guarda-se só o hash do token.
            $token = bin2hex(random_bytes(32));
            $tokenHash = hash("sha256", $token);
            $minutos = 60; // validade do link, em minutos
            $dataExpiracao = date("Y-m-d H:i:s", time() + $minutos * 60);

            // Atualiza a tabela users com o token e a data de expiração
            $stmt = $ligacao->prepare("UPDATE users SET reset_link_token = ?, expiry_date = ? WHERE id = ?");
            $stmt->bind_param("ssi", $tokenHash, $dataExpiracao, $idUtilizador);
            $guardado = $stmt->execute();
            $stmt->close();

            $link = "http://localhost/TPRATICO/public_html/reset-password.php?email="
                . urlencode($conta["email"]) . "&token=" . $token;

            $emailEnviado = false;

            if ($guardado) {

                $mail = new PHPMailer(true);

                try {

                    // Configuração SMTP
                    $mail->isSMTP();
                    $mail->Host = 'smtp.gmail.com';
                    $mail->SMTPAuth = true;

                    $mail->Username = 'xxxjorgex@gmail.com';
                    $mail->Password = 'uwvv jjwr nobt wreu'; // <- colar aqui a password de aplicação do Gmail

                    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
                    $mail->Port = 587;
                    $mail->CharSet = 'UTF-8';

                    // Remetente
                    $mail->setFrom('xxxjorgex@gmail.com', 'Stand Automóvel');

                    // Destinatário: o email usado no registo
                    $mail->addAddress($conta["email"], $conta["name"]);

                    // Conteúdo do email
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
}

// Ler os dados DEPOIS das alterações, para mostrar sempre o valor atual
$stmt = $ligacao->prepare("SELECT name, email, role FROM users WHERE id = ?");
$stmt->bind_param("i", $idUtilizador);
$stmt->execute();
$utilizador = $stmt->get_result()->fetch_assoc();
$stmt->close();

$ligacao->close();

// Sessão aponta para um utilizador que já não existe
if (!$utilizador) {
    session_unset();
    session_destroy();
    header("Location: ../login.php");
    exit;
}

$inicial = mb_strtoupper(mb_substr($utilizador["name"], 0, 1));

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

    <!-- ============ NAVBAR ============ -->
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

    <!-- ============ PERFIL ============ -->
    <main>
        <section class="ah-hero">
            <div class="container">

                <div class="ah-section-head">
                    <span class="ah-eyebrow">Área de cliente</span>
                    <h1 class="ah-section-title" style="font-size:2.2rem">O meu perfil</h1>
                </div>

                <div class="row g-4">

                    <!-- Resumo -->
                    <div class="col-lg-4">
                        <div class="ah-booking text-center">
                            <div class="ah-brand-mark mx-auto mb-3" style="width:84px;height:84px;border-radius:50%;font:700 2.2rem var(--ah-font-display);color:#fff;display:grid;place-items:center">
                                <?php echo htmlspecialchars($inicial); ?>
                            </div>
                            <h2 style="font-size:1.4rem"><?php echo htmlspecialchars($utilizador["name"]); ?></h2>
                            <p class="mb-2"><?php echo htmlspecialchars($utilizador["email"]); ?></p>
                            <span class="ah-badge new" style="position:static;display:inline-block">
                                <?php echo $utilizador["role"] == "admin" ? "Administrador" : "Cliente"; ?>
                            </span>
                        </div>
                    </div>

                    <!-- Formulários -->
                    <div class="col-lg-8">

                        <!-- Dados -->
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

                        <!-- Password -->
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