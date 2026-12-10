<?php

require __DIR__ . "/../config/database.php";
require __DIR__ . "/../config/validate.php";

$erro = "";
$sucesso = "";
$nome = "";
$email = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $nome = lerTexto(INPUT_POST, "name");
    $email = lerEmail(INPUT_POST, "email");
    $password = lerBruto(INPUT_POST, "password");
    $passwordConfirm = lerBruto(INPUT_POST, "password_confirm");

    if ($nome == "" || $email == "" || $password == "" || $passwordConfirm == "") {

        $erro = "Preencha todos os campos.";

    } elseif (!nomeValido($nome)) {

        $erro = "O nome só pode ter letras e espaços (2 a 100 caracteres).";

    } elseif (!emailValido($email)) {

        $erro = "O email introduzido não é válido.";

    } elseif ($password !== $passwordConfirm) {

        $erro = "As passwords não coincidem.";

    } elseif (validarPassword($password) != "") {

        $erro = validarPassword($password);

    } else {

        $stmt = $ligacao->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();

        $existe = $stmt->get_result()->num_rows > 0;
        $stmt->close();

        if ($existe) {

            $erro = "Já existe uma conta com esse email.";

        } else {

            $passwordHash = password_hash($password, PASSWORD_DEFAULT);

            $stmt = $ligacao->prepare("
                INSERT INTO users (name, email, password)
                VALUES (?, ?, ?)
            ");

            $stmt->bind_param("sss", $nome, $email, $passwordHash);

            if ($stmt->execute()) {
                $sucesso = "Conta criada com sucesso.";
            } else {
                $erro = "Não foi possível criar a conta.";
            }

            $stmt->close();
        }
    }
}

$ligacao->close();

?>

<!DOCTYPE html>
<html lang="pt-PT">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>Registar - Stand Automóvel</title>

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
                    <a href="index.php" class="btn btn-ghost btn-sm">
                        Voltar ao início
                    </a>
                </div>

            </div>
        </nav>
    </header>

 
        <section class="ah-hero">

            <div class="container">

                <div class="row justify-content-center">

                    <div class="col-md-8 col-lg-5">

                        <div class="ah-booking">

                            <span class="ah-eyebrow">Área de cliente</span>

                            <h1 class="ah-section-title mb-4">
                                Criar conta
                            </h1>

                            <?php if ($erro != ""): ?>

                                <div class="ah-error show mb-3" role="alert">
                                    <?php echo htmlspecialchars($erro); ?>
                                </div>

                            <?php endif; ?>

                            <?php if ($sucesso != ""): ?>

                                <div class="alert alert-success" role="alert">
                                    <?php echo htmlspecialchars($sucesso); ?>
                                </div>

                                <a href="login.php" class="btn btn-ah btn-lg w-100">
                                    Iniciar sessão
                                </a>

                            <?php else: ?>

                                <form method="POST" action="register.php" novalidate>

                                    <div class="ah-form-group">
                                        <label for="name">Nome completo</label>

                                        <input class="ah-form-control" type="text" id="name" name="name"
                                            value="<?php echo htmlspecialchars($nome); ?>" placeholder="O seu nome"
                                            autocomplete="name">
                                    </div>

                                    <div class="ah-form-group">
                                        <label for="email">Email</label>

                                        <input class="ah-form-control" type="email" id="email" name="email"
                                            value="<?php echo htmlspecialchars($email); ?>" placeholder="o.seu@email.com"
                                            autocomplete="email">
                                    </div>

                                    <div class="ah-form-group">
                                        <label for="password">Password</label>

                                        <input class="ah-form-control" type="password" id="password" name="password"
                                            placeholder="••••••••" autocomplete="new-password">
                                    </div>

                                    <div class="ah-form-group">
                                        <label for="password_confirm">
                                            Confirmar password
                                        </label>

                                        <input class="ah-form-control" type="password" id="password_confirm"
                                            name="password_confirm" placeholder="Repita a password"
                                            autocomplete="new-password">
                                    </div>

                                    <button type="submit" class="btn btn-ah btn-lg w-100">
                                        Criar conta
                                    </button>

                                </form>

                                <hr class="my-4">

                                <a href="login.php" class="btn btn-ghost w-100">
                                    Já tem conta? Inicie sessão
                                </a>

                            <?php endif; ?>

                        </div>
                    </div>
                </div>
            </div>
        </section>

</body>

</html>