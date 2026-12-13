<?php
require __DIR__ . "/../config/database.php";
require __DIR__ . "/../config/validate.php";

session_set_cookie_params([
    "lifetime" => 0,
    "path"     => "/",
    "httponly" => true,
    "samesite" => "Lax"
]);
session_start();

$autenticado = isset($_SESSION["user_id"]);

if (
    $autenticado &&
    isset($_SESSION["ip"]) &&
    (
        $_SESSION["ip"] !== $_SERVER["REMOTE_ADDR"] ||
        ($_SESSION["agent"] ?? "") !== ($_SERVER["HTTP_USER_AGENT"] ?? "")
    )
) {
    session_unset();
    session_destroy();
    $autenticado = false;
}

$eAdmin = $autenticado && ($_SESSION["role"] ?? "") == "admin";
$nome = $_SESSION["name"] ?? "Visitante";

$erro = "";
$erroFiltro = "";
$sucesso = $_SESSION["sucesso_reserva"] ?? "";
unset($_SESSION["sucesso_reserva"]);

$marcas = [];
$anos = [];
$veiculos = [];
$filtroMarca = "";
$filtroAno = "";

try {

    // Listas para os filtros
    $res = $ligacao->query("SELECT DISTINCT brand FROM vehicles ORDER BY brand");
    while ($linha = $res->fetch_assoc()) {
        $marcas[] = $linha["brand"];
    }

    $res = $ligacao->query("SELECT DISTINCT year FROM vehicles ORDER BY year DESC");
    while ($linha = $res->fetch_assoc()) {
        $anos[] = (int) $linha["year"];
    }

    /* ---------- Filtros (GET) - acessíveis a todos ---------- */
    $marcaPedida = readText(INPUT_GET, "marca");
    if ($marcaPedida !== "") {
        if (in_array($marcaPedida, $marcas, true)) {
            $filtroMarca = $marcaPedida;
        } else {
            $erroFiltro = "Marca inválida.";
        }
    }

    if (readText(INPUT_GET, "ano") !== "") {
        $anoPedido = readInteger(INPUT_GET, "ano", 1950, (int) date("Y") + 1);
        if ($anoPedido !== null && in_array($anoPedido, $anos, true)) {
            $filtroAno = $anoPedido;
        } else {
            $erroFiltro = "Ano inválido.";
        }
    }

    $sql = "SELECT id, brand, model, year, fuel, km, image FROM vehicles WHERE 1 = 1";
    $tipos = "";
    $valores = [];

    if ($filtroMarca !== "") {
        $sql .= " AND brand = ?";
        $tipos .= "s";
        $valores[] = $filtroMarca;
    }

    if ($filtroAno !== "") {
        $sql .= " AND year = ?";
        $tipos .= "i";
        $valores[] = $filtroAno;
    }

    $sql .= " ORDER BY brand, model";

    $query = $ligacao->prepare($sql);

    if ($tipos != "") {
        $query->bind_param($tipos, ...$valores);
    }

    $query->execute();
    $resultado = $query->get_result();

    while ($linha = $resultado->fetch_assoc()) {
        $veiculos[] = $linha;
    }

    $query->close();

} catch (Exception $e) {
    error_log("Erro vehicles.php: " . $e->getMessage());
    $erro = "Não foi possível carregar os veículos. Tente novamente mais tarde.";
}

// Dados do utilizador para o avatar circular da navbar
$navFotoUrl = "";
$navInicial = strtoupper(mb_substr($_SESSION["name"] ?? "C", 0, 1));

if ($autenticado && !$eAdmin) {
    $idNav = (int) $_SESSION["user_id"];
    $queryNav = $ligacao->prepare("SELECT name, photo FROM users WHERE id = ?");
    $queryNav->bind_param("i", $idNav);
    $queryNav->execute();
    $navUser = $queryNav->get_result()->fetch_assoc();
    $queryNav->close();

    if ($navUser) {
        $navInicial = strtoupper(mb_substr($navUser["name"], 0, 1));
        if (!empty($navUser["photo"]) && is_file(__DIR__ . "/" . $navUser["photo"])) {
            $navFotoUrl = $navUser["photo"];
        }
    }
}

$ligacao->close();

?>
<!DOCTYPE html>
<html lang="pt-PT">

<head>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@400;500;600;700&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/bootstrap.min.css">
    <link rel="stylesheet" href="assets/style.css">
</head>

<body>
    <?php require __DIR__ . "/navbar.php"; ?>

    <main>
        <section class="ah-section">
            <div class="container">

                <div class="ah-section-head mb-4">
                    <span class="ah-eyebrow">Catálogo</span>
                    <h1 class="ah-section-title">Todos os veículos</h1>
                    <p class="ah-section-sub">
                        <?php if ($autenticado): ?>
                            Olá, <?php echo htmlspecialchars($nome); ?>. Filtre por marca ou ano e consulte os detalhes completos de cada viatura.
                        <?php else: ?>
                            Explore o nosso stock e filtre por marca ou ano.
                        <?php endif; ?>
                    </p>
                </div>

                <?php if ($sucesso != ""): ?>
                    <div class="ah-form-success show mb-4" role="status">
                        <?php echo htmlspecialchars($sucesso); ?>
                    </div>
                <?php endif; ?>

                <?php if ($erro != ""): ?>
                    <div class="ah-error show mb-4" role="alert">
                        <?php echo htmlspecialchars($erro); ?>
                    </div>
                <?php endif; ?>

                <?php if ($erroFiltro != ""): ?>
                    <div class="ah-error show mb-4" role="alert">
                        <?php echo htmlspecialchars($erroFiltro); ?>
                    </div>
                <?php endif; ?>

                <div class="ah-booking mb-5">
                    <form method="GET" action="vehicles.php" class="row g-3 align-items-end" novalidate>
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
                                        <option value="<?php echo $a; ?>" <?php echo $filtroAno === $a ? "selected" : ""; ?>>
                                            <?php echo $a; ?>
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

                    <?php if (count($veiculos) === 0): ?>
                        <p style="color: var(--ah-muted);">Nenhum veículo corresponde aos filtros escolhidos.</p>
                    <?php endif; ?>

                    <?php foreach ($veiculos as $v): ?>
                        <?php
                        $foto = !empty($v["image"]) ? "assets/images/" . basename($v["image"]) : "";
                        $nomeVeiculo = $v["brand"] . " " . $v["model"];
                        ?>
                        <article class="ah-card">
                            <div class="ah-card-media">
                                <?php if ($foto !== ""): ?>
                                    <img src="<?php echo htmlspecialchars($foto); ?>"
                                        alt="<?php echo htmlspecialchars($nomeVeiculo); ?>"
                                        width="400" height="300" loading="lazy">
                                <?php else: ?>
                                    <div style="width:100%;aspect-ratio:4/3;display:flex;align-items:center;justify-content:center;background:var(--ah-surface-2);color:var(--ah-muted)">Sem imagem</div>
                                <?php endif; ?>
                            </div>

                            <div class="ah-card-body">
                                <span class="ah-card-year"><?php echo (int) $v["year"]; ?></span>
                                <h3 class="ah-card-title"><?php echo htmlspecialchars($nomeVeiculo); ?></h3>

                                <div class="ah-spec-row">
                                    <span class="ah-spec"><?php echo number_format((int) $v["km"], 0, ",", "."); ?> km</span>
                                    <span class="ah-spec"><?php echo htmlspecialchars($v["fuel"]); ?></span>
                                </div>

                                <div class="ah-card-actions">
                                    <a href="detail.php?id=<?php echo (int) $v["id"]; ?>" class="btn btn-ah btn-sm">
                                        Ver detalhes
                                    </a>
                                </div>
                            </div>
                        </article>
                    <?php endforeach; ?>

                </div>

            </div>
        </section>
    </main>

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
