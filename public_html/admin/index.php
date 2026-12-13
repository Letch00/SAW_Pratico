<?php
require __DIR__ . "/../../config/database.php";
require __DIR__ . "/../../config/validate.php";

session_set_cookie_params([
    "lifetime" => 0,
    "path" => "/",
    "httponly" => true,
    "samesite" => "Lax"
]);
session_start();

// Só administradores
if (!isset($_SESSION["user_id"]) || ($_SESSION["role"] ?? "") !== "admin") {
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

$name = $_SESSION["name"] ?? "Administrador";

$stats = [
    "users" => 0,
    "vehicles" => 0,
    "reservations_today" => 0,
    "available" => 0,
];

try {
    $stats["users"] = (int) $ligacao->query("SELECT COUNT(*) FROM users")->fetch_row()[0];
    $stats["vehicles"] = (int) $ligacao->query("SELECT COUNT(*) FROM vehicles")->fetch_row()[0];
    $stats["reservations_today"] = (int) $ligacao->query("SELECT COUNT(*) FROM reservations WHERE reservation_date = CURDATE()")->fetch_row()[0];
    $stats["available"] = (int) $ligacao->query("SELECT COUNT(*) FROM vehicles WHERE status = 'disponível'")->fetch_row()[0];
} catch (Exception $e) {
    error_log("Erro admin/index.php: " . $e->getMessage());
}

$ligacao->close();

?>
<!DOCTYPE html>
<html lang="pt-PT">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Painel - Administração</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@400;500;600;700&family=Inter:wght@400;500;600;700&display=swap"
        rel="stylesheet">
    <link rel="stylesheet" href="../assets/bootstrap.min.css">
    <link rel="stylesheet" href="../assets/style.css">
</head>

<body>

    <header>
        <nav class="ah-nav" aria-label="Administração">
            <div class="container">
                <a class="ah-brand" href="index.php" aria-label="Admin">
                    <span class="ah-brand-mark" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none">
                            <path
                                d="M3 13l2-5.5A2 2 0 0 1 6.9 6h10.2a2 2 0 0 1 1.9 1.5L21 13v5a1 1 0 0 1-1 1h-1a1 1 0 0 1-1-1v-1H6v1a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1v-5z"
                                fill="#fff" />
                            <circle cx="7" cy="15" r="1.3" fill="#2f6bff" />
                            <circle cx="17" cy="15" r="1.3" fill="#2f6bff" />
                        </svg>
                    </span>
                    <span>Stand<b>Automobel</b></span>
                </a>


                <div class="ah-nav-cta ah-nav-desktop">
                    <a href="../logout.php" class="btn btn-ah btn-sm">Sair</a>
                </div>
            </div>
        </nav>
    </header>

    <main>
        <section class="ah-section">
            <div class="container">

                <div class="ah-section-head mb-4">
                    <span class="ah-eyebrow">Administração</span>
                    <h1 class="ah-section-title">Painel</h1>
                    <p class="ah-section-sub">Bem-vindo, <?php echo htmlspecialchars($name, ENT_QUOTES, "UTF-8"); ?>.
                    </p>
                </div>

                <div class="row g-4 mb-5">
                    <div class="col-6 col-lg-3">
                        <div class="ah-booking text-center h-100">
                            <div style="font:700 2rem var(--ah-font-display);color:var(--ah-white)">
                                <?php echo (int) $stats["users"]; ?></div>
                            <p class="mb-0" style="color:var(--ah-muted)">Utilizadores</p>
                        </div>
                    </div>
                    <div class="col-6 col-lg-3">
                        <div class="ah-booking text-center h-100">
                            <div style="font:700 2rem var(--ah-font-display);color:var(--ah-white)">
                                <?php echo (int) $stats["vehicles"]; ?></div>
                            <p class="mb-0" style="color:var(--ah-muted)">Veículos</p>
                        </div>
                    </div>
                    <div class="col-6 col-lg-3">
                        <div class="ah-booking text-center h-100">
                            <div style="font:700 2rem var(--ah-font-display);color:var(--ah-white)">
                                <?php echo (int) $stats["reservations_today"]; ?></div>
                            <p class="mb-0" style="color:var(--ah-muted)">Test drives hoje</p>
                        </div>
                    </div>
                    <div class="col-6 col-lg-3">
                        <div class="ah-booking text-center h-100">
                            <div style="font:700 2rem var(--ah-font-display);color:var(--ah-white)">
                                <?php echo (int) $stats["available"]; ?></div>
                            <p class="mb-0" style="color:var(--ah-muted)">Veículos Disponíveis</p>
                        </div>
                    </div>
                </div>

                <div class="row g-4">
                    <div class="col-md-4">
                        <a href="users.php" class="ah-booking d-block h-100" style="color:inherit;text-decoration:none">
                            <span class="ah-eyebrow">Gestão</span>
                            <h2 class="ah-section-title" style="font-size:1.4rem">Utilizadores</h2>
                            <p style="color:var(--ah-muted);margin:0">Listar contas registadas e papéis.</p>
                        </a>
                    </div>
                    <div class="col-md-4">
                        <a href="vehicles.php" class="ah-booking d-block h-100"
                            style="color:inherit;text-decoration:none">
                            <span class="ah-eyebrow">Stock</span>
                            <h2 class="ah-section-title" style="font-size:1.4rem">Veículos</h2>
                            <p style="color:var(--ah-muted);margin:0">Inserir, alterar e eliminar veículos.</p>
                        </a>
                    </div>
                    <div class="col-md-4">
                        <a href="reservations.php" class="ah-booking d-block h-100"
                            style="color:inherit;text-decoration:none">
                            <span class="ah-eyebrow">Agenda</span>
                            <h2 class="ah-section-title" style="font-size:1.4rem">Test drives</h2>
                            <p style="color:var(--ah-muted);margin:0">Marcações por dia e veículo.</p>
                        </a>
                    </div>
                </div>

            </div>
        </section>
    </main>

</body>

</html>