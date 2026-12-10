<?php

session_start();

if (!isset($_SESSION["user_id"])) {
    header("Location: ../login.php");
    exit;
}

// Dados de exemplo (substituir pela query real depois)
$veiculos = [
    [
        "id" => 1,
        "brand" => "Tesla",
        "model" => "Model 3 Long Range",
        "year" => 2024,
        "fuel" => "Elétrico",
        "km" => 8120,
        "color" => "Branco pérola",
        "doors" => 4,
        "seats" => 5,
        "photo" => "../assets/images/car-01.jpg",
        "status" => "disponivel",
    ],
    [
        "id" => 2,
        "brand" => "BMW",
        "model" => "X5 xDrive40i",
        "year" => 2023,
        "fuel" => "Gasolina",
        "km" => 24500,
        "color" => "Preto",
        "doors" => 5,
        "seats" => 5,
        "photo" => "../assets/images/car-02.jpg",
        "status" => "disponivel",
    ],
    [
        "id" => 3,
        "brand" => "Audi",
        "model" => "Q4 e-tron",
        "year" => 2025,
        "fuel" => "Elétrico",
        "km" => 1200,
        "color" => "Cinza",
        "doors" => 5,
        "seats" => 5,
        "photo" => "../assets/images/car-03.jpg",
        "status" => "brevemente",
    ],
    [
        "id" => 4,
        "brand" => "Mercedes-Benz",
        "model" => "C 300",
        "year" => 2022,
        "fuel" => "Híbrido",
        "km" => 38200,
        "color" => "Prata",
        "doors" => 4,
        "seats" => 5,
        "photo" => "../assets/images/car-04.jpg",
        "status" => "disponivel",
    ],
];

$marcas = array_unique(array_column($veiculos, "brand"));
sort($marcas);
$anos = array_unique(array_column($veiculos, "year"));
rsort($anos);

$filtroMarca = $_GET["marca"] ?? "";
$filtroAno = $_GET["ano"] ?? "";

$filtrados = array_filter($veiculos, function ($v) use ($filtroMarca, $filtroAno) {
    if ($filtroMarca != "" && $v["brand"] !== $filtroMarca) {
        return false;
    }
    if ($filtroAno != "" && (string) $v["year"] !== (string) $filtroAno) {
        return false;
    }
    return true;
});

$nome = $_SESSION["name"] ?? "Cliente";

?>
<!DOCTYPE html>
<html lang="pt-PT">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Veículos - Stand Automóvel</title>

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
                    <li><a href="vehicles.php" class="active">Veículos</a></li>
                    <li><a href="reservations.php">As minhas reservas</a></li>
                    <li><a href="profile.php">Perfil</a></li>
                </ul>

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
                    <span class="ah-eyebrow">Área de cliente</span>
                    <h1 class="ah-section-title">Consultar veículos</h1>
                    <p class="ah-section-sub">Olá, <?php echo htmlspecialchars($nome); ?>. Filtre por marca ou ano e marque um test drive.</p>
                </div>

                <div class="ah-booking mb-5">
                    <form method="GET" action="vehicles.php" class="row g-3 align-items-end">
                        <div class="col-md-4">
                            <div class="ah-form-group mb-0">
                                <label for="marca">Marca</label>
                                <select class="ah-form-control" id="marca" name="marca">
                                    <option value="">Todas</option>
                                    <?php foreach ($marcas as $m): ?>
                                        <option value="<?php echo htmlspecialchars($m); ?>" <?php echo $filtroMarca === $m ? "selected" : ""; ?>>
                                            <?php echo htmlspecialchars($m); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="ah-form-group mb-0">
                                <label for="ano">Ano de fabrico</label>
                                <select class="ah-form-control" id="ano" name="ano">
                                    <option value="">Todos</option>
                                    <?php foreach ($anos as $a): ?>
                                        <option value="<?php echo (int) $a; ?>" <?php echo (string) $filtroAno === (string) $a ? "selected" : ""; ?>>
                                            <?php echo (int) $a; ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-4 d-flex gap-2">
                            <button type="submit" class="btn btn-ah flex-grow-1">Filtrar</button>
                            <a href="vehicles.php" class="btn btn-ghost">Limpar</a>
                        </div>
                    </form>
                </div>

                <div class="ah-inv-grid">

                    <?php if (count($filtrados) === 0): ?>
                        <p style="color: var(--ah-muted);">Nenhum veículo corresponde aos filtros escolhidos.</p>
                    <?php endif; ?>

                    <?php foreach ($filtrados as $v): ?>
                        <article class="ah-card">
                            <div class="ah-card-media">
                                <img
                                    src="<?php echo htmlspecialchars($v["photo"]); ?>"
                                    alt="<?php echo htmlspecialchars($v["brand"] . " " . $v["model"]); ?>"
                                    width="400"
                                    height="300"
                                    loading="lazy"
                                >
                                <?php if ($v["status"] === "brevemente"): ?>
                                    <span class="ah-badge new">Brevemente</span>
                                <?php elseif ($v["status"] === "indisponivel"): ?>
                                    <span class="ah-badge" style="background:#6b7280">Indisponível</span>
                                <?php else: ?>
                                    <span class="ah-badge electric">Disponível</span>
                                <?php endif; ?>
                            </div>
                            <div class="ah-card-body">
                                <span class="ah-card-year"><?php echo (int) $v["year"]; ?></span>
                                <h3 class="ah-card-title"><?php echo htmlspecialchars($v["brand"] . " " . $v["model"]); ?></h3>
                                <div class="ah-spec-row">
                                    <span class="ah-spec"><?php echo number_format((int) $v["km"], 0, ",", "."); ?> km</span>
                                    <span class="ah-spec"><?php echo htmlspecialchars($v["fuel"]); ?></span>
                                    <span class="ah-spec"><?php echo htmlspecialchars($v["color"]); ?></span>
                                    <span class="ah-spec"><?php echo (int) $v["doors"]; ?> portas · <?php echo (int) $v["seats"]; ?> lugares</span>
                                </div>

                                <div class="ah-card-actions" style="flex-direction:column;align-items:stretch;gap:.75rem">
                                    <form method="POST" action="vehicles.php" class="row g-2">
                                        <input type="hidden" name="vehicle_id" value="<?php echo (int) $v["id"]; ?>">
                                        <div class="col-6">
                                            <label class="visually-hidden" for="data-<?php echo (int) $v["id"]; ?>">Data</label>
                                            <input class="ah-form-control" type="date" id="data-<?php echo (int) $v["id"]; ?>" name="data" required>
                                        </div>
                                        <div class="col-6">
                                            <label class="visually-hidden" for="hora-<?php echo (int) $v["id"]; ?>">Hora</label>
                                            <select class="ah-form-control" id="hora-<?php echo (int) $v["id"]; ?>" name="hora" required>
                                                <option value="">Hora</option>
                                                <option value="09:00">09:00</option>
                                                <option value="10:00">10:00</option>
                                                <option value="11:00">11:00</option>
                                                <option value="12:00">12:00</option>
                                                <option value="14:00">14:00</option>
                                                <option value="15:00">15:00</option>
                                                <option value="16:00">16:00</option>
                                                <option value="17:00">17:00</option>
                                            </select>
                                        </div>
                                        <div class="col-12">
                                            <button type="submit" class="btn btn-ah btn-sm w-100" <?php echo $v["status"] !== "disponivel" ? "disabled" : ""; ?>>
                                                Requisitar test drive
                                            </button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </article>
                    <?php endforeach; ?>

                </div>

            </div>
        </section>
    </main>

</body>

</html>