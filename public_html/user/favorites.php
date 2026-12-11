
<?php
session_start();

if (!isset($_SESSION["user_id"])) {
    header("Location: ../login.php");
    exit;
}

require __DIR__ . "/../../config/database.php";

$userId = (int) $_SESSION["user_id"];

if (empty($_SESSION["csrf"])) {
    $_SESSION["csrf"] = bin2hex(random_bytes(32));
}

$favoritos = [];

try {
    $stmt = $ligacao->prepare("
        SELECT v.*
        FROM favorites f
        INNER JOIN vehicles v ON v.id = f.vehicle_id
        WHERE f.user_id = ?
        ORDER BY f.id DESC
    ");

    $stmt->bind_param("i", $userId);
    $stmt->execute();

    $resultado = $stmt->get_result();

    while ($linha = $resultado->fetch_assoc()) {
        $favoritos[] = $linha;
    }

    $stmt->close();

} catch (Exception $e) {
    error_log("Erro favoritos: " . $e->getMessage());
    $erro = "Não foi possível carregar os favoritos.";
}

// Buscar foto e nome do utilizador para o avatar da navbar
$navFotoUrl = "";
$navInicial = strtoupper(mb_substr($_SESSION["name"] ?? "C", 0, 1));

$stmtNav = $ligacao->prepare("SELECT name, photo FROM users WHERE id = ?");
$stmtNav->bind_param("i", $userId); // Nota: em favorites.php a variável chama-se $userId
$stmtNav->execute();
$navUser = $stmtNav->get_result()->fetch_assoc();
$stmtNav->close();

if ($navUser) {
    $navInicial = strtoupper(mb_substr($navUser["name"], 0, 1));
    if (!empty($navUser["photo"]) && is_file(__DIR__ . "/../" . $navUser["photo"])) {
        $navFotoUrl = "../" . $navUser["photo"];
    }
}

$ligacao->close();
?>

<!DOCTYPE html>
<html lang="pt-PT">
<main style="min-height: 105vh;">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Os meus favoritos - StandAutomobel</title>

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

            <ul class="ah-nav-links ah-nav-desktop" role="list">
                <li><a href="../index.php">Início</a></li>
                <li><a href="vehicles.php">Veículos</a></li>
                <li><a href="reservations.php">As minhas reservas</a></li>
                <li><a href="favorites.php">Favoritos</a></li>
            </ul>

            <div class="ah-nav-cta ah-nav-desktop">
                <a href="profile.php" aria-label="O meu perfil" title="O meu perfil" style="text-decoration:none;display:inline-flex;align-items:center">
                    <?php if ($navFotoUrl !== ""): ?>
                        <img
                            src="<?php echo htmlspecialchars($navFotoUrl); ?>"
                            alt="O meu perfil"
                            width="40"
                            height="40"
                            style="width:40px;height:40px;border-radius:50%;object-fit:cover;border:2px solid var(--ah-line);display:block"
                        >
                    <?php else: ?>
                        <span class="ah-brand-mark" style="width:40px;height:40px;border-radius:50%;font:700 1.1rem var(--ah-font-display);color:#fff;display:grid;place-items:center">
                            <?php echo htmlspecialchars($navInicial); ?>
                        </span>
                    <?php endif; ?>
                </a>
            </div>
        </div>
    </nav>
</header>


        <section class="ah-section">
            <div class="container">

                <div class="ah-section-head mb-4">
                    <h1 class="ah-section-title">Os meus favoritos</h1>
                    <p class="ah-section-sub">
                        Veículos que guardaste para consultar mais tarde.
                    </p>
                </div>

                <?php if (!empty($erro)): ?>

                    <div class="ah-error show">
                        <?php echo htmlspecialchars($erro); ?>
                    </div>

                <?php elseif (empty($favoritos)): ?>

                    <div class="ah-booking">
                        <p>Ainda não adicionaste veículos aos favoritos.</p>
                        <a href="vehicles.php" class="btn btn-ah">
                            Consultar veículos
                        </a>
                    </div>

                <?php else: ?>

                    <div class="ah-inv-grid">

                        <?php foreach ($favoritos as $v): ?>

                            <?php
                            $foto = !empty($v["image"])
                                ? "../assets/images/" . basename($v["image"])
                                : "";

                            $nome = $v["brand"] . " " . $v["model"];
                            ?>

                            <article class="ah-card">

                                <div class="ah-card-media">

                                    <?php if ($foto): ?>

                                        <img
                                            src="<?php echo htmlspecialchars($foto); ?>"
                                            alt="<?php echo htmlspecialchars($nome); ?>"
                                            loading="lazy"
                                        >

                                    <?php else: ?>

                                        <div style="width:100%;aspect-ratio:4/3;display:flex;align-items:center;justify-content:center;background:var(--ah-surface-2);color:var(--ah-muted)">
                                            Sem imagem
                                        </div>

                                    <?php endif; ?>

                                </div>

                                <div class="ah-card-body">

                                    <span class="ah-card-year">
                                        <?php echo (int) $v["year"]; ?>
                                    </span>

                                    <h3 class="ah-card-title">
                                        <?php echo htmlspecialchars($nome); ?>
                                    </h3>

                                    <div class="ah-spec-row">
                                        <span class="ah-spec">
                                            <?php echo number_format((int) $v["km"], 0, ",", "."); ?> km
                                        </span>

                                        <span class="ah-spec">
                                            <?php echo htmlspecialchars($v["fuel"]); ?>
                                        </span>
                                    </div>

                                    <div class="ah-card-actions"
                                         style="flex-direction:column;align-items:stretch;gap:.7rem">

                                        <a
                                            href="../detail.php?id=<?php echo (int) $v["id"]; ?>"
                                            class="btn btn-ah btn-sm">
                                            Ver detalhes
                                        </a>

                                        <form method="POST" action="favorite.php">

                                            <input type="hidden" name="csrf"
                                                value="<?php echo htmlspecialchars($_SESSION["csrf"]); ?>">

                                            <input type="hidden" name="vehicle_id"
                                                value="<?php echo (int) $v["id"]; ?>">

                                            <input type="hidden" name="voltar"
                                                value="favorites">

                                            <button type="submit"
                                                class="btn btn-ghost btn-sm w-100">
                                                Remover dos favoritos
                                            </button>

                                        </form>

                                    </div>

                                </div>

                            </article>

                        <?php endforeach; ?>

                    </div>

                <?php endif; ?>

            </div>
        </section>
    </main>

</body>
</html>
