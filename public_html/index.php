<?php

session_set_cookie_params([
    "lifetime" => 0,
    "path" => "/",
    "httponly" => true,
    "samesite" => "Lax"
]);
session_start();
require __DIR__ . "/../config/remember.php"; // ajusta o caminho conforme a pasta
require __DIR__ . "/../config/database.php";

$isAuthenticated = isset($_SESSION["user_id"]);

if (
    $isAuthenticated &&
    isset($_SESSION["ip"]) &&
    (
        $_SESSION["ip"] !== $_SERVER["REMOTE_ADDR"] ||
        ($_SESSION["agent"] ?? "") !== ($_SERVER["HTTP_USER_AGENT"] ?? "")
    )
) {
    session_unset();
    session_destroy();
    $isAuthenticated = false;
}

if (isset($_SESSION["role"]) && $_SESSION["role"] === "admin") {
    header("Location: admin/index.php");
    exit;
}

$isAdmin = $isAuthenticated && ($_SESSION["role"] ?? "") == "admin";

$error = "";
$vehicles = [];

try {
    // Mostra apenas os 6 veículos mais recentes sem revelar estado interno
    $sql = "SELECT id, brand, model, year, fuel, km, image FROM vehicles ORDER BY id DESC LIMIT 6";
    $result = $ligacao->query($sql);

    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $vehicles[] = $row;
        }
    }
} catch (Exception $e) {
    error_log("Erro index.php: " . $e->getMessage());
    $error = "Não foi possível carregar os veículos. Tente novamente mais tarde.";
}

// Dados do utilizador para o avatar circular da navbar (mantidos iguais ao original)
$navFotoUrl = "";
$navInicial = strtoupper(mb_substr($_SESSION["name"] ?? "C", 0, 1));

if ($isAuthenticated && !$isAdmin) {
    $navUserId = (int) $_SESSION["user_id"];
    $navQuery = $ligacao->prepare("SELECT name, photo FROM users WHERE id = ?");
    $navQuery->bind_param("i", $navUserId);
    $navQuery->execute();
    $navUser = $navQuery->get_result()->fetch_assoc();
    $navQuery->close();

    if ($navUser) {
        $navInicial = strtoupper(mb_substr($navUser["name"], 0, 1));
        if (!empty($navUser["photo"]) && is_file(__DIR__ . "/" . $navUser["photo"])) {
            $navFotoUrl = $navUser["photo"];
        }
    }
}

$ligacao->close();

$transmissions = [
    "manual" => "Manual",
    "automatic" => "Automática"
];

?>
<!DOCTYPE html>
<html lang="pt-PT">

<head>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@400;500;600;700&family=Inter:wght@400;500;600;700&display=swap"
        rel="stylesheet">
    <link rel="stylesheet" href="assets/bootstrap.min.css">
    <link rel="stylesheet" href="assets/style.css">
</head>

<body>

    <?php require __DIR__ . "/navbar.php"; ?>

    <section class="ah-hero">
        <div class="container">
            <div class="row align-items-center g-5">
                <div class="col-lg-6">
                    <h1>Conduza como o <span class="text-blue">Verstappen</span></h1>
                    <p class="ah-hero-lead">
                        Veículos novos e usados, com preços claros e acompanhamento de princípio ao fim.
                        Encontre o seu próximo carro no nosso stand.
                    </p>
                </div>

                <div class="col-lg-6">
                    <figure class="ah-hero-figure m-0">
                        <img src="assets/images/Logo.jpg" alt="Automóvel de alta performance no stand" width="880"
                            height="605" fetchpriority="high">
                    </figure>
                </div>
            </div>
        </div>
    </section>

    <!-- ============ VEÍCULOS ============ -->
    <section class="ah-section" id="inventory">
        <div class="container">

            <div class="ah-section-head mb-4">
                <span class="ah-eyebrow">O nosso stock</span>
                <h2 class="ah-section-title">Veículos em destaque</h2>
            </div>

            <div class="ah-inv-grid">

                <?php if ($error != ""): ?>

                    <p class="ah-empty"><?php echo htmlspecialchars($error); ?></p>

                <?php elseif (empty($vehicles)): ?>

                    <p class="ah-empty">Não existem veículos para mostrar.</p>

                <?php else: ?>

                    <?php foreach ($vehicles as $vehicle): ?>
                        <?php
                        $photo = !empty($vehicle["image"]) ? "assets/images/" . basename($vehicle["image"]) : "";
                        $vehicleName = $vehicle["brand"] . " " . $vehicle["model"];
                        ?>
                        <article class="ah-card">
                            <div class="ah-card-media">
                                <?php if ($photo !== ""): ?>
                                    <img src="<?php echo htmlspecialchars($photo); ?>"
                                        alt="<?php echo htmlspecialchars($vehicleName); ?>" width="400" height="300" loading="lazy">
                                <?php else: ?>
                                    <div
                                        style="width:100%;aspect-ratio:4/3;display:flex;align-items:center;justify-content:center;background:var(--ah-surface-2);color:var(--ah-muted)">
                                        Sem imagem</div>
                                <?php endif; ?>
                            </div>

                            <div class="ah-card-body">
                                <span class="ah-card-year"><?php echo (int) $vehicle["year"]; ?></span>
                                <h3 class="ah-card-title"><?php echo htmlspecialchars($vehicleName); ?></h3>

                                <div class="ah-spec-row">
                                    <span class="ah-spec"><?php echo number_format((int) $vehicle["km"], 0, ",", "."); ?>
                                        km</span>
                                    <span class="ah-spec"><?php echo htmlspecialchars($vehicle["fuel"]); ?></span>
                                </div>

                                <div class="ah-card-actions">
                                    <a href="detail.php?id=<?php echo (int) $vehicle["id"]; ?>" class="btn btn-ah btn-sm">
                                        Ver detalhes
                                    </a>
                                </div>
                            </div>
                        </article>
                    <?php endforeach; ?>

                <?php endif; ?>

            </div>

            <div class="text-center mt-5">
                <a href="vehicles.php" class="btn btn-ah btn-lg">
                    Ver todos os veículos
                </a>
            </div>

        </div>
    </section>

    <!-- ============ RODAPÉ ============ -->
    <footer class="ah-footer">
        <div class="container">
            <div class="ah-footer-bottom">
                <p class="m-0">&copy; <?php echo date("Y"); ?> Stand Automóvel · Trabalho prático de Segurança em
                    Aplicações Web</p>
            </div>
        </div>
    </footer>

</body>

</html>