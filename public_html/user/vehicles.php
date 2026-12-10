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

    /* ---------- Requisitar test drive ---------- */
    if ($_SERVER["REQUEST_METHOD"] == "POST") {

        $idVeiculo = lerInteiro(INPUT_POST, "vehicle_id", 1, 2147483647);
        $data = lerTexto(INPUT_POST, "data");
        $hora = lerTexto(INPUT_POST, "hora");

        $dataObj = DateTime::createFromFormat("Y-m-d", $data);
        $dataValida = $dataObj !== false && $dataObj->format("Y-m-d") === $data;

        if ($idVeiculo === null) {

            $erro = "Veículo inválido.";

        } elseif (!$dataValida) {

            $erro = "Escolha uma data válida.";

        } elseif (!in_array($hora, $horas, true)) {

            $erro = "Escolha uma hora válida.";

        } elseif (new DateTime($data . " " . $hora) <= new DateTime()) {

            $erro = "Escolha uma data e hora futuras.";

        } else {

            // O veículo tem de existir e estar disponível
            $stmt = $ligacao->prepare("SELECT * FROM vehicles WHERE id = ?");
            $stmt->bind_param("i", $idVeiculo);
            $stmt->execute();
            $veiculo = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if (!$veiculo) {

                $erro = "Veículo inválido.";

            } elseif (($veiculo["status"] ?? "available") !== "available") {

                $erro = "Este veículo não está disponível para test drive.";

            } else {

                $horaBd = $hora . ":00";
                $gravado = false;
                $codigoErro = 0;
                $mensagemErro = "";

                try {
                    $stmt = $ligacao->prepare("
                        INSERT INTO reservations (user_id, vehicle_id, reservation_date, reservation_time)
                        VALUES (?, ?, ?, ?)
                    ");
                    $stmt->bind_param("iiss", $idUtilizador, $idVeiculo, $data, $horaBd);
                    $gravado = $stmt->execute();
                    $codigoErro = $stmt->errno;
                    $mensagemErro = $stmt->error;
                    $stmt->close();
                } catch (mysqli_sql_exception $e) {
                    $gravado = false;
                    $codigoErro = $e->getCode();
                    $mensagemErro = $e->getMessage();
                }

                if ($gravado) {
                    registarLog(
                        $ligacao,
                        $idUtilizador,
                        "reservation_created",
                        "Criou uma reserva para o veículo ID " . $idVeiculo .
                        " no dia " . $data . " às " . $hora
                    );
                    // Redireciona para evitar reenviar o formulário ao atualizar a página
                    $_SESSION["sucesso_reserva"] = "Test drive marcado para "
                        . date("d/m/Y", strtotime($data)) . " às " . $hora . ".";
                    header("Location: vehicles.php");
                    exit;

                } elseif ($codigoErro == 1062) {

                    // Chave única (dia + hora): já existe uma reserva nesse horário
                    $erro = "Esse dia e hora já estão ocupados. Escolha outro horário.";

                } else {

                    error_log("Erro ao reservar: " . $mensagemErro);
                    $erro = "Não foi possível marcar o test drive. Tente novamente mais tarde.";
                }
            }
        }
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

$ligacao->close();

?>
<!DOCTYPE html>
<html lang="pt-PT">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Veículos - Stand Automóvel</title>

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
                        $foto = "../assets/images/car-" . str_pad((($idV - 1) % 12) + 1, 2, "0", STR_PAD_LEFT) . ".jpg";
                        ?>
                        <article class="ah-card">
                            <div class="ah-card-media">
                                <img src="<?php echo htmlspecialchars($foto); ?>"
                                    alt="<?php echo htmlspecialchars($nomeVeiculo); ?>" width="400" height="300"
                                    loading="lazy">
                                <?php if ($estado === "brevemente"): ?>
                                    <span class="ah-badge new">Brevemente</span>
                                <?php elseif ($estado === "indisponivel"): ?>
                                    <span class="ah-badge" style="background:#6b7280">Indisponível</span>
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

                                <div class="ah-card-actions" style="flex-direction:column;align-items:stretch;gap:.75rem">
                                    <form method="POST" action="vehicles.php" class="row g-2" novalidate>
                                        <input type="hidden" name="vehicle_id" value="<?php echo $idV; ?>">
                                        <div class="col-6">
                                            <label class="visually-hidden" for="data-<?php echo $idV; ?>">Data</label>
                                            <input class="ah-form-control" type="date" id="data-<?php echo $idV; ?>"
                                                name="data">
                                        </div>
                                        <div class="col-6">
                                            <label class="visually-hidden" for="hora-<?php echo $idV; ?>">Hora</label>
                                            <select class="ah-form-control" id="hora-<?php echo $idV; ?>" name="hora">
                                                <option value="">Hora</option>
                                                <?php foreach ($horas as $h): ?>
                                                    <option value="<?php echo $h; ?>"><?php echo $h; ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                        <div class="col-12">
                                            <button type="submit" class="btn btn-ah btn-sm w-100" <?php echo $estado !== "disponivel" ? "disabled" : ""; ?>>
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