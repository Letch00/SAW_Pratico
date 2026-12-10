<?php

session_set_cookie_params([
    "lifetime" => 0,
    "path"     => "/",
    "httponly" => true,
    "samesite" => "Lax"
]);
session_start();

require __DIR__ . "/../config/database.php";
require __DIR__ . "/../config/validate.php";

$autenticado = isset($_SESSION["user_id"]);
$eAdmin = $autenticado && ($_SESSION["role"] ?? "") == "admin";

$marca = "";
$ano = "";
$erroFiltro = "";
$erro = "";
$veiculos = [];
$marcas = [];

try {
    // Marcas existentes: também servem de lista permitida para o filtro
    $resMarcas = $ligacao->query("SELECT DISTINCT brand FROM vehicles ORDER BY brand");
    while ($linha = $resMarcas->fetch_assoc()) {
        $marcas[] = $linha["brand"];
    }

    // Filtros: só para utilizadores registados
    if ($autenticado) {

        $marcaPedida = lerTexto(INPUT_GET, "marca");

        if ($marcaPedida !== "") {
            if (in_array($marcaPedida, $marcas, true)) {
                $marca = $marcaPedida;
            } else {
                $erroFiltro = "Marca inválida.";
            }
        }

        if (lerTexto(INPUT_GET, "ano") !== "") {
            $anoPedido = lerInteiro(INPUT_GET, "ano", 1950, (int) date("Y") + 1);

            if ($anoPedido === null) {
                $erroFiltro = "Ano inválido.";
            } else {
                $ano = $anoPedido;
            }
        }
    }

    // Nunca se lê a coluna de estado: a área pública não a pode mostrar
    $sql = "SELECT id, brand, model, year, fuel, km FROM vehicles WHERE 1 = 1";
    $tipos = "";
    $valores = [];

    if ($marca !== "") {
        $sql .= " AND brand = ?";
        $tipos .= "s";
        $valores[] = $marca;
    }

    if ($ano !== "") {
        $sql .= " AND year = ?";
        $tipos .= "i";
        $valores[] = $ano;
    }

    $sql .= " ORDER BY brand, model";

    $stmt = $ligacao->prepare($sql);

    if ($tipos != "") {
        $stmt->bind_param($tipos, ...$valores);
    }

    $stmt->execute();
    $resultado = $stmt->get_result();

    while ($linha = $resultado->fetch_assoc()) {
        $veiculos[] = $linha;
    }

    $stmt->close();

} catch (Exception $e) {
    error_log("Erro index.php: " . $e->getMessage());
    $erro = "Não foi possível carregar os veículos. Tente novamente mais tarde.";
}

$ligacao->close();

?>
<!DOCTYPE html>
<html lang="pt-PT">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Stand Automóvel</title>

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
                    <span>Stand<b>Automobel</b></span>
                </a>

                <ul class="ah-nav-links ah-nav-desktop" role="list">
                    <li><a href="index.php" class="active">Início</a></li>
                    <li><a href="#inventory">Veículos</a></li>
                </ul>

                <div class="ah-nav-cta ah-nav-desktop">
                    <?php if ($autenticado): ?>
                        <a href="<?php echo $eAdmin ? "admin/index.php" : "user/profile.php"; ?>" class="btn btn-ghost btn-sm">A minha área</a>
                        <a href="logout.php" class="btn btn-ah btn-sm">Sair</a>
                    <?php else: ?>
                        <a href="register.php" class="btn btn-ghost btn-sm">Registar</a>
                        <a href="login.php" class="btn btn-ah btn-sm">Iniciar sessão</a>
                    <?php endif; ?>
                </div>
            </div>
        </nav>
    </header>

    <!-- ============ HERO ============ -->
    <section class="ah-hero">
        <div class="container">
            <div class="row align-items-center g-5">
                <div class="col-lg-6">
                    <h1>Conduza como o <span class="text-blue">Verstappen</span></h1>
                    <p class="ah-hero-lead">
                        Veículos novos e usados, com preços claros e acompanhamento de principio ao fim.
                        Encontre o seu próximo carro no nosso stand.
                    </p>
                </div>

                <div class="col-lg-6">
                    <figure class="ah-hero-figure m-0">
                        <img src="assets/images/hero-car.jpg" alt="Automóvel de alta performance no stand"
                            width="880" height="605" fetchpriority="high">
                    </figure>
                </div>
            </div>
        </div>
    </section>

    <!-- ============ VEÍCULOS ============ -->
    <section class="ah-section" id="inventory">
        <div class="container">

            <div class="ah-section-head">
                <span class="ah-eyebrow">O nosso stock</span>
                <h2 class="ah-section-title">Veículos em stock</h2>
            </div>

            <?php if ($autenticado): ?>
                <form method="GET" action="index.php#inventory" class="row g-3 my-4" novalidate>
                    <div class="col-md-5">
                        <label for="marca">Marca</label>
                        <select class="ah-form-control" id="marca" name="marca">
                            <option value="">Todas</option>
                            <?php foreach ($marcas as $m): ?>
                                <option value="<?php echo htmlspecialchars($m); ?>" <?php echo $m === $marca ? "selected" : ""; ?>>
                                    <?php echo htmlspecialchars($m); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="col-md-4">
                        <label for="ano">Ano de fabrico</label>
                        <input class="ah-form-control" type="text" id="ano" name="ano"
                            value="<?php echo htmlspecialchars((string) $ano); ?>">
                    </div>

                    <div class="col-md-3 d-flex align-items-end gap-2">
                        <button type="submit" class="btn btn-ah">Filtrar</button>
                        <a href="index.php#inventory" class="btn btn-ghost">Limpar</a>
                    </div>
                </form>
            <?php endif; ?>

            <?php if ($erroFiltro != ""): ?>
                <div class="ah-error show mb-3" role="alert">
                    <?php echo htmlspecialchars($erroFiltro); ?>
                </div>
            <?php endif; ?>

            <div class="ah-inv-grid">

                <?php if ($erro != ""): ?>

                    <p class="ah-empty"><?php echo htmlspecialchars($erro); ?></p>

                <?php elseif (empty($veiculos)): ?>

                    <p class="ah-empty">Não existem veículos para mostrar.</p>

                <?php else: ?>

                    <?php foreach ($veiculos as $v): ?>
                        <?php
                        $foto = "assets/images/car-" . str_pad((($v["id"] - 1) % 12) + 1, 2, "0", STR_PAD_LEFT) . ".jpg";
                        $nomeVeiculo = $v["brand"] . " " . $v["model"];
                        ?>
                        <article class="ah-card">
                            <div class="ah-card-media">
                                <img src="<?php echo htmlspecialchars($foto); ?>"
                                    alt="<?php echo htmlspecialchars($nomeVeiculo); ?>"
                                    width="400" height="300" loading="lazy">
                            </div>

                            <div class="ah-card-body">
                                <span class="ah-card-year"><?php echo (int) $v["year"]; ?></span>
                                <h3 class="ah-card-title"><?php echo htmlspecialchars($nomeVeiculo); ?></h3>

                                <div class="ah-spec-row">
                                    <span class="ah-spec"><?php echo number_format((int) $v["km"], 0, ",", "."); ?> km</span>
                                    <span class="ah-spec"><?php echo htmlspecialchars($v["fuel"]); ?></span>
                                </div>

                                <div class="ah-card-actions">
                                    <?php if ($autenticado): ?>
                                        <a href="user/vehicles.php?id=<?php echo (int) $v["id"]; ?>" class="btn btn-ah btn-sm">Test drive</a>
                                    <?php else: ?>
                                        <a href="login.php" class="btn btn-ghost btn-sm">Entre para marcar test drive</a>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </article>
                    <?php endforeach; ?>

                <?php endif; ?>

            </div>
        </div>
    </section>

    <!-- ============ RODAPÉ ============ -->
    <footer class="ah-footer">
        <div class="container">
            <div class="ah-footer-bottom">
                <p class="m-0">&copy; <?php echo date("Y"); ?> Stand Automóvel · Trabalho prático de Segurança em Aplicações Web</p>
            </div>
        </div>
    </footer>

</body>

</html>