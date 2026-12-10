<?php

session_start();

$ligacao = new mysqli(
    "localhost",
    "root",
    "",
    "stand_automovel"
);

if ($ligacao->connect_error) {
    die("Erro na ligação à base de dados.");
}

$erro = "";
$email = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $email = trim($_POST["email"] ?? "");
    $password = $_POST["password"] ?? "";

    if ($email == "" || $password == "") {

        $erro = "Preencha todos os campos.";

    } else {

        $sql = "
            SELECT id, name, email, password, role
            FROM users
            WHERE email = ?
        ";

        $stmt = $ligacao->prepare($sql);
        $stmt->bind_param("s", $email);
        $stmt->execute();

        $resultado = $stmt->get_result();

        if ($resultado->num_rows == 1) {

            $utilizador = $resultado->fetch_assoc();

            if (password_verify(
                $password,
                $utilizador["password"]
            )) {

                session_regenerate_id(true);

                $_SESSION["user_id"] = $utilizador["id"];
                $_SESSION["name"] = $utilizador["name"];
                $_SESSION["role"] = $utilizador["role"];

                if ($utilizador["role"] == "admin") {

                    header("Location: admin/index.php");

                } else {

                    header("Location: user/profile.php");

                }

                exit;

            } else {

                $erro = "Email ou password incorretos.";

            }

        } else {

            $erro = "Email ou password incorretos.";

        }

        $stmt->close();
    }
}

$ligacao->close();

?>
<!DOCTYPE html>
<html lang="pt-PT">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Iniciar sessão - Stand Automóvel</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@400;500;600;700&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/bootstrap.min.css">
    <link rel="stylesheet" href="assets/style.css">
</head>

<body>

    <!-- ============ NAVBAR ============ -->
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

    <!-- ============ LOGIN ============ -->
    <main>
        <section class="ah-hero">
            <div class="container">
                <div class="row justify-content-center">
                    <div class="col-md-8 col-lg-5">

                        <div class="ah-booking">

                            <span class="ah-eyebrow">Área de cliente</span>
                            <h1 class="ah-section-title mb-4" style="font-size:2.2rem">Iniciar sessão</h1>

                            <?php if ($erro != ""): ?>
                                <div class="ah-error show mb-3" role="alert">
                                    <?php echo htmlspecialchars($erro); ?>
                                </div>
                            <?php endif; ?>

                            <form method="POST" action="login.php">

                                <div class="ah-form-group">
                                    <label for="email">Email</label>
                                    <input
                                        class="ah-form-control<?php echo $erro != "" ? " invalid" : ""; ?>"
                                        type="email"
                                        id="email"
                                        name="email"
                                        value="<?php echo htmlspecialchars($email); ?>"
                                        placeholder="o.seu@email.com"
                                        autocomplete="email"
                                        required
                                    >
                                </div>

                                                                <div class="ah-form-group">
                                    <label for="password">Password</label>
                                    <input
                                        class="ah-form-control<?php echo $erro != "" ? " invalid" : ""; ?>"
                                        type="password"
                                        id="password"
                                        name="password"
                                        placeholder="Password"
                                        autocomplete="current-password"
                                        required
                                    >
                                </div>

                                <div class="d-flex justify-content-between align-items-center mb-4" style="gap:1rem;flex-wrap:wrap">
                                    <label style="display:flex;align-items:center;gap:.5rem;margin:0;cursor:pointer;color:var(--ah-silver);font-size:.95rem">
                                        <input type="checkbox" name="remember" value="1" style="width:1.05rem;height:1.05rem;accent-color:var(--ah-blue)">
                                        Lembrar-me
                                    </label>
                                    <a href="forgotPassword.php" style="font-size:.95rem">Esqueceu a password?</a>
                                </div>

                                <button type="submit" class="btn btn-ah btn-lg w-100">Entrar</button>
                            </form>

                            <hr class="my-4" style="border-color: var(--ah-line); opacity: 1;">

                            <a href="register.php" class="btn btn-ghost w-100">Não tem conta? Registe-se</a>

                        </div>

                    </div>
                </div>
            </div>
        </section>
    </main>

</body>

</html>