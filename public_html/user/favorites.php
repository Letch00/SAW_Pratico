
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
    $query = $ligacao->prepare("
        SELECT v.*
        FROM favorites f
        INNER JOIN vehicles v ON v.id = f.vehicle_id
        WHERE f.user_id = ?
        ORDER BY f.id DESC
    ");

    $query->bind_param("i", $userId);
    $query->execute();

    $resultado = $query->get_result();

    while ($linha = $resultado->fetch_assoc()) {
        $favoritos[] = $linha;
    }

    $query->close();

} catch (Exception $e) {
    error_log("Erro favoritos: " . $e->getMessage());
    $erro = "Não foi possível carregar os favoritos.";
}

// Buscar foto e nome do utilizador para o avatar da navbar
$navFotoUrl = "";
$navInicial = strtoupper(mb_substr($_SESSION["name"] ?? "C", 0, 1));

$queryNav = $ligacao->prepare("SELECT name, photo FROM users WHERE id = ?");
$queryNav->bind_param("i", $userId); // Nota: em favorites.php a variável chama-se $userId
$queryNav->execute();
$navUser = $queryNav->get_result()->fetch_assoc();
$queryNav->close();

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
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@400;500;600;700&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/bootstrap.min.css">
    <link rel="stylesheet" href="../assets/style.css">
</head>

<body>
    <?php require __DIR__ . "../../navbar.php"; ?>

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
                        <a href="../vehicles.php" class="btn btn-ah">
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
