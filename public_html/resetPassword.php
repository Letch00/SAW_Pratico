<?php

$ligacao = new mysqli(
    "localhost",
    "root",
    "",
    "stand_automovel"
);

if ($ligacao->connect_error) {
    die("Erro na ligação à base de dados.");
}

$email = $_GET["email"] ?? "";
$token = $_GET["token"] ?? "";

$linkValido = false;

// O token tem sempre 64 caracteres hexadecimais
if ($email != "" && preg_match('/^[a-f0-9]{64}$/', $token)) {

    $tokenHash = hash("sha256", $token);

    $stmt = $ligacao->prepare("
        SELECT expiry_date
        FROM users
        WHERE reset_link_token = ? AND email = ?
    ");
    $stmt->bind_param("ss", $tokenHash, $email);
    $stmt->execute();
    $linha = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    // O link só é válido se existir e ainda não tiver expirado
    if ($linha && $linha["expiry_date"] >= date("Y-m-d H:i:s")) {
        $linkValido = true;
    }
}

$ligacao->close();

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
    <link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@400;500;600;700&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/bootstrap.min.css">
    <link rel="stylesheet" href="assets/style.css">
</head>

<body>

    <header>
        <nav class="ah-nav" aria-label="Principal">
            <div class="container">
                <a class="ah-brand" href="index.php" aria-label="Início">
                    <span class="ah-brand-mark" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none"><path d="M3 13l2-5.5A2 2 0 0 1 6.9 6h10.2a2 2 0 0 1 1.9 1.5L21 13v5a1 1 0 0 1-1 1h-1a1 1 0 0 1-1-1v-1H6v1a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1v-5z" fill="#fff"/><circle cx="7" cy="15" r="1.3" fill="#2f6bff"/><circle cx="17" cy="15" r="1.3" fill="#2f6bff"/></svg>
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


                            <?php if ($linkValido): ?>

                                <form action="update-password.php" method="POST">
                                    <input type="hidden" name="email" value="<?php echo htmlspecialchars($email); ?>">
                                    <input type="hidden" name="reset_link_token" value="<?php echo htmlspecialchars($token); ?>">

                                    <div class="ah-form-group">
                                        <label for="new-password">Nova password</label>
                                        <input class="ah-form-control" type="password" id="new-password"
                                            name="password" autocomplete="new-password" required>
                                    </div>

                                    <div class="ah-form-group">
                                        <label for="confirm-password">Confirmar password</label>
                                        <input class="ah-form-control" type="password" id="confirm-password"
                                            name="confirm_password" autocomplete="new-password" required>
                                    </div>

                                    <button type="submit" class="btn btn-ah btn-lg w-100">Guardar nova password</button>
                                </form>

                            <?php else: ?>

                                <div class="ah-error show mb-4" role="alert">
                                    Este link é inválido ou já expirou.
                                </div>
                                <a href="login.php" class="btn btn-ghost w-100">Ir para o login</a>

                            <?php endif; ?>

                        </div>

                    </div>
                </div>
            </div>
        </section>
    </main>

</body>

</html>