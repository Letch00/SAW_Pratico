<?php
require __DIR__ . "/../../config/logs.php";
require __DIR__ . "/../../config/database.php";
require __DIR__ . "/../../config/validate.php";

session_set_cookie_params([
    "lifetime" => 0,
    "path" => "/",
    "httponly" => true,
    "samesite" => "Lax"
]);
session_start();

if (!isset($_SESSION["user_id"])) {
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


// O id vem SEMPRE da sessão, nunca do formulário
$idUtilizador = (int) $_SESSION["user_id"];
$nome = $_SESSION["name"] ?? "Cliente";

// Horas de test drive (só há uma pessoa para acompanhar)
$horas = ["09:00", "10:00", "11:00", "12:00", "14:00", "15:00", "16:00", "17:00"];

$erro = "";
$sucesso = $_SESSION["sucesso_reserva"] ?? "";
unset($_SESSION["sucesso_reserva"]);

$marcas = [];
$anos = [];
$veiculos = [];
$filtroMarca = "";
$filtroAno = "";

try {

    // Listas para os filtros (também servem de lista permitida)
    $res = $ligacao->query("SELECT DISTINCT brand FROM vehicles ORDER BY brand");
    while ($linha = $res->fetch_assoc()) {
        $marcas[] = $linha["brand"];
    }

    $res = $ligacao->query("SELECT DISTINCT year FROM vehicles ORDER BY year DESC");
    while ($linha = $res->fetch_assoc()) {
        $anos[] = (int) $linha["year"];
    }



    /* ---------- Filtros (GET) ---------- */
    $marcaPedida = lerTexto(INPUT_GET, "marca");
    if ($marcaPedida !== "" && in_array($marcaPedida, $marcas, true)) {
        $filtroMarca = $marcaPedida;
    }

    $anoPedido = lerInteiro(INPUT_GET, "ano", 1950, (int) date("Y") + 1);
    if ($anoPedido !== null && in_array($anoPedido, $anos, true)) {
        $filtroAno = $anoPedido;
    }

    $sql = "SELECT * FROM vehicles WHERE 1 = 1";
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
    error_log("Erro vehicles.php: " . $e->getMessage());
    $erro = "Não foi possível carregar os veículos. Tente novamente mais tarde.";
}

// Buscar foto e nome do utilizador para o avatar
$navFotoUrl = "";
$navInicial = strtoupper(mb_substr($_SESSION["name"] ?? "C", 0, 1));

$stmtNav = $ligacao->prepare("SELECT name, photo FROM users WHERE id = ?");
$stmtNav->bind_param("i", $idUtilizador); // Nota: em favorites.php a variável chama-se $userId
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

<head>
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


    <main>
        <section class="ah-section">
            <div class="container">

                <div class="ah-section-head mb-4">
                    <h1 class="ah-section-title">Consultar veículos</h1>
                    <p class="ah-section-sub">Olá, <?php echo htmlspecialchars($nome); ?>. Filtre por marca ou ano e
                        marque um test drive.</p>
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
                        $idV = (int) $v["id"];
                        $estado = $v["status"] ?? "available";
                        $nomeVeiculo = $v["brand"] . " " . $v["model"];
                        $foto = !empty($v["image"]) ? "../assets/images/" . basename($v["image"]) : "";
                        ?>
                        <article class="ah-card">
                            <div class="ah-card-media">
                                <?php if ($foto !== ""): ?>
                                    <img src="<?php echo htmlspecialchars($foto); ?>"
                                        alt="<?php echo htmlspecialchars($nomeVeiculo); ?>" width="400" height="300"
                                        loading="lazy">
                                <?php else: ?>
                                    <div style="width:100%;aspect-ratio:4/3;display:flex;align-items:center;justify-content:center;background:var(--ah-surface-2);color:var(--ah-muted)">Sem imagem</div>
                                <?php endif; ?>
                                <?php if ($estado === "soon"): ?>
                                    <span class="ah-badge new">Brevemente</span>
                                <?php elseif ($estado === "unavailable"): ?>
                                    <span class="ah-badge" style="background:#6b7280">Indisponível</span>
                                <?php elseif ($estado === "sold"): ?>
                                    <span class="ah-badge" style="background:#6b7280">Vendido</span>
                                <?php else: ?>
                                    <span class="ah-badge electric">Disponível</span>
                                <?php endif; ?>
                            </div>
                            <div class="ah-card-body">
                                <span class="ah-card-year"><?php echo (int) $v["year"]; ?></span>
                                <h3 class="ah-card-title"><?php echo htmlspecialchars($nomeVeiculo); ?></h3>
                                <div class="ah-spec-row">
                                    <span class="ah-spec"><?php echo number_format((int) $v["km"], 0, ",", "."); ?>
                                        km</span>
                                    <span class="ah-spec"><?php echo htmlspecialchars($v["fuel"]); ?></span>
                                    <?php if (!empty($v["color"])): ?>
                                        <span class="ah-spec"><?php echo htmlspecialchars($v["color"]); ?></span>
                                    <?php endif; ?>
                                    <?php if (!empty($v["doors"]) && !empty($v["seats"])): ?>
                                        <span class="ah-spec"><?php echo (int) $v["doors"]; ?> portas ·
                                            <?php echo (int) $v["seats"]; ?> lugares</span>
                                    <?php endif; ?>
                                </div>

                                <div class="ah-card-actions">
                                    <a href="../detail.php?id=<?php echo $idV; ?>"
                                       class="btn btn-ah btn-sm w-100">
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

</body>

</html>