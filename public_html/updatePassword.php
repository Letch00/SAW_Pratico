<?php
require __DIR__ . "/../config/logs.php";
require __DIR__ . "/../config/database.php";
require __DIR__ . "/../config/validate.php";

// Só aceita o formulário enviado pela página resetPassword.php
if ($_SERVER["REQUEST_METHOD"] != "POST") {
    header("Location: login.php");
    exit;
}

$email = lerEmail(INPUT_POST, "email");
$token = lerBruto(INPUT_POST, "reset_link_token");
$password = lerBruto(INPUT_POST, "password");
$confirmar = lerBruto(INPUT_POST, "confirm_password");

$erro = "";
$sucesso = false;
$linkValido = false;
$idUtilizador = 0;

// Voltar a validar o link (existência e expiração)
if (emailValido($email) && tokenValido($token)) {

    $tokenHash = hash("sha256", $token);

    $stmt = $ligacao->prepare("
        SELECT id, expiry_date
        FROM users
        WHERE reset_link_token = ? AND email = ?
    ");
    $stmt->bind_param("ss", $tokenHash, $email);
    $stmt->execute();
    $linha = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($linha && $linha["expiry_date"] >= date("Y-m-d H:i:s")) {
        $linkValido = true;
        $idUtilizador = (int) $linha["id"];
    }
}

if ($linkValido) {

    if ($password == "" || $confirmar == "") {

        $erro = "Preencha todos os campos.";

    } elseif ($password !== $confirmar) {

        $erro = "As passwords não coincidem.";

    } elseif (validarPassword($password) != "") {

        $erro = validarPassword($password);

    } else {

        $passwordHash = password_hash($password, PASSWORD_DEFAULT);

        // Atualiza a password, limpa o token (link de uso único) e desbloqueia a conta
        $stmt = $ligacao->prepare("
            UPDATE users
            SET password = ?, reset_link_token = NULL, expiry_date = NULL,
                login_attempts = 0, locked_until = NULL
            WHERE id = ?
        ");
        $stmt->bind_param("si", $passwordHash, $idUtilizador);

        if ($stmt->execute()) {

            registarLog(
                $ligacao,
                $idUtilizador,
                "password_changed",
                "O utilizador alterou a sua palavra-passe."
            );

            $sucesso = true;
        } else {
            $erro = "Não foi possível alterar a password.";
        }

        $stmt->close();
    }
}

$ligacao->close();

// Link para voltar ao formulário em caso de erro
$linkVoltar = "resetPassword.php?email=" . urlencode($email) . "&token=" . urlencode($token);

?>
<!DOCTYPE html>
<html lang="pt-PT">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>Repor password - Stand Automóvel</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@400;500;600;700&family=Inter:wght@400;500;600;700&display=swap"
        rel="stylesheet">
    <link rel="stylesheet" href="assets/bootstrap.min.css">
    <link rel="stylesheet" href="assets/style.css">
</head>

<body>

    <header>
        <nav class="ah-nav" aria-label="Principal">
            <div class="container">
                <a class="ah-brand" href="index.php" aria-label="Início">
                    <span class="ah-brand-mark" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none">
                            <path
                                d="M3 13l2-5.5A2 2 0 0 1 6.9 6h10.2a2 2 0 0 1 1.9 1.5L21 13v5a1 1 0 0 1-1 1h-1a1 1 0 0 1-1-1v-1H6v1a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1v-5z"
                                fill="#fff" />
                            <circle cx="7" cy="15" r="1.3" fill="#2f6bff" />
                            <circle cx="17" cy="15" r="1.3" fill="#2f6bff" />
                        </svg>
                    </span>
                    <span>Stand<b>Auto</b></span>
                </a>

                <div class="ah-nav-cta">
                    <a href="index.php" class="btn btn-ghost btn-sm">Voltar ao início</a>
                </div>
            </div>
        </nav>
    </header>

    <main>
        <section class="ah-hero">
            <div class="container">
                <div class="row justify-content-center">
                    <div class="col-md-8 col-lg-5">

                        <div class="ah-booking">

                            <span class="ah-eyebrow">Segurança</span>
                            <h1 class="ah-section-title mb-4" style="font-size:2.2rem">Repor password</h1>

                            <?php if ($sucesso): ?>

                                <div class="ah-form-success show mb-4" role="status">
                                    A sua password foi alterada com sucesso.
                                </div>
                                <a href="login.php" class="btn btn-ah w-100">Iniciar sessão</a>

                            <?php elseif (!$linkValido): ?>

                                <div class="ah-error show mb-4" role="alert">
                                    Este link é inválido ou já expirou.
                                </div>
                                <a href="login.php" class="btn btn-ghost w-100">Ir para o login</a>

                            <?php else: ?>

                                <div class="ah-error show mb-4" role="alert">
                                    <?php echo htmlspecialchars($erro); ?>
                                </div>
                                <a href="<?php echo htmlspecialchars($linkVoltar); ?>"
                                    class="btn btn-ghost w-100">Voltar</a>

                            <?php endif; ?>

                        </div>

                    </div>
                </div>
            </div>
        </section>
    </main>

</body>

</html>