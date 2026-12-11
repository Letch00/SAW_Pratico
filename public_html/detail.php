<?php
require __DIR__ . "/../config/database.php";
require __DIR__ . "/../config/validate.php";

session_set_cookie_params([
    "lifetime" => 0,
    "path" => "/",
    "httponly" => true,
    "samesite" => "Lax"
]);
session_start();

$autenticado = isset($_SESSION["user_id"]);

// Session hijacking: IP e browser têm de ser os do login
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

// O id do veículo vem do URL (detail.php?id=3) e é validado
$idVeiculo = lerInteiro(INPUT_GET, "id", 1, 2147483647);

if ($idVeiculo === null) {
    header("Location: index.php#inventory");
    exit;
}

// Horas de test drive (só há uma pessoa para acompanhar)
$horas = ["09:00", "10:00", "11:00", "12:00", "14:00", "15:00", "16:00", "17:00"];

// Textos mostrados (valor na BD => texto)
$estados = [
    "available" => "Disponível",
    "unavailable" => "Indisponível",
    "soon" => "Brevemente",
    "sold" => "Vendido"
];

$condicoes = [
    "excellent" => "Excelente",
    "good" => "Boa",
    "fair" => "Razoável",
    "poor" => "Má"
];

$caixas = [
    "manual" => "Manual",
    "automatic" => "Automática"
];

$erro = "";
$sucesso = "";
$veiculo = null;
$favorito = false;
$ocupados = []; // horários já reservados: data => [horas]

if ($autenticado) {
    // Token CSRF dos formulários (reservar e favoritos)
    if (empty($_SESSION["csrf"])) {
        $_SESSION["csrf"] = bin2hex(random_bytes(32));
    }

    $sucesso = $_SESSION["sucesso_reserva"] ?? "";
    $erro = $_SESSION["erro_reserva"] ?? "";
    unset($_SESSION["sucesso_reserva"], $_SESSION["erro_reserva"]);
}

try {

    // Quem não tem sessão só recebe da BD marca, modelo, ano e imagem
    if ($autenticado) {
        $stmt = $ligacao->prepare("SELECT * FROM vehicles WHERE id = ?");
    } else {
        $stmt = $ligacao->prepare("SELECT id, brand, model, year, image FROM vehicles WHERE id = ?");
    }

    $stmt->bind_param("i", $idVeiculo);
    $stmt->execute();
    $veiculo = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($veiculo && $autenticado) {
        $idUtilizador = (int) $_SESSION["user_id"];

        $stmt = $ligacao->prepare("SELECT id FROM favorites WHERE user_id = ? AND vehicle_id = ?");
        $stmt->bind_param("ii", $idUtilizador, $idVeiculo);
        $stmt->execute();
        $favorito = $stmt->get_result()->fetch_assoc() !== null;
        $stmt->close();

        // Horários de test drive já ocupados (só data e hora)
        $res = $ligacao->query("
            SELECT reservation_date, reservation_time
            FROM reservations
            WHERE status = 'active' AND reservation_date >= CURDATE()
        ");
        while ($linha = $res->fetch_assoc()) {
            $ocupados[$linha["reservation_date"]][] = substr($linha["reservation_time"], 0, 5);
        }

        // Buscar foto e inicial para o avatar da navbar
        $navFotoUrl = "";
        $navInicial = strtoupper(mb_substr($_SESSION["name"] ?? "C", 0, 1));

        $stmtNav = $ligacao->prepare("SELECT name, photo FROM users WHERE id = ?");
        $stmtNav->bind_param("i", $idUtilizador);
        $stmtNav->execute();
        $navUser = $stmtNav->get_result()->fetch_assoc();
        $stmtNav->close();

        if ($navUser) {
            $navInicial = strtoupper(mb_substr($navUser["name"], 0, 1));
            if (!empty($navUser["photo"]) && is_file(__DIR__ . "/" . $navUser["photo"])) {
                $navFotoUrl = $navUser["photo"];
            }
        }
    }


} catch (Exception $e) {
    error_log("Erro detail.php: " . $e->getMessage());
    $erro = "Não foi possível carregar o veículo. Tente novamente mais tarde.";
}

$ligacao->close();

if (!$veiculo && $erro == "") {
    header("Location: index.php#inventory");
    exit;
}

$nomeVeiculo = $veiculo ? $veiculo["brand"] . " " . $veiculo["model"] : "Veículo";
$foto = ($veiculo && !empty($veiculo["image"])) ? "assets/images/" . basename($veiculo["image"]) : "";
$disponivel = $veiculo && $autenticado && $veiculo["status"] === "available";

?>
<!DOCTYPE html>
<html lang="pt-PT">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?php echo htmlspecialchars($nomeVeiculo, ENT_QUOTES, "UTF-8"); ?> - StandAutomobel</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@400;500;600;700&family=Inter:wght@400;500;600;700&display=swap"
        rel="stylesheet">
    <link rel="stylesheet" href="assets/bootstrap.min.css">
    <link rel="stylesheet" href="assets/style.css">
    <style>
        .ah-spec-table { width: 100%; border-collapse: collapse; }
        .ah-spec-table th, .ah-spec-table td {
            padding: .8rem 0;
            border-bottom: 1px solid var(--ah-line);
            text-align: left;
        }
        .ah-spec-table th { color: var(--ah-muted); font-weight: 500; width: 45%; }
        .ah-spec-table td { color: var(--ah-white); font-weight: 600; }
    </style>
    <style>
        /* Navbar sempre com fundo (senão os links ficam por cima da imagem) */
        .ah-nav { background: rgba(10, 12, 15, 0.88); backdrop-filter: blur(14px); -webkit-backdrop-filter: blur(14px); border-bottom-color: var(--ah-line-soft); }

        /* Especificações: azulejos organizados, texto maior, distribuídos pela largura toda */
        .ah-spec-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 1rem; margin-top: 1.4rem; padding-top: 0; border-top: 0; }
        @media (max-width: 991px) { .ah-spec-grid { grid-template-columns: repeat(2, 1fr); } }
        @media (max-width: 575px) { .ah-spec-grid { grid-template-columns: 1fr; } }
        .ah-spec-grid .ah-spec-item { display: flex; align-items: center; gap: 1rem; padding: 1.1rem 1.3rem; background: var(--ah-surface); border: 1px solid var(--ah-line); border-radius: var(--ah-radius-sm); }
        .ah-spec-grid .ah-spec-item svg { width: 30px; height: 30px; flex-shrink: 0; color: var(--ah-blue-bright); }
        .ah-spec-grid .ah-spec-item small { display: block; margin-bottom: .2rem; font-size: .75rem; text-transform: uppercase; letter-spacing: .07em; color: var(--ah-muted); }
        .ah-spec-grid .ah-spec-item strong { display: block; font-size: 1.2rem; font-weight: 600; color: var(--ah-white); }
    </style>
</head>

<body>

    <header>
        <nav class="ah-nav" aria-label="Principal">
            <div class="container">
                <a class="ah-brand" href="index.php" aria-label="Início">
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
                    <li><a href="index.php">Início</a></li>
                    <?php if ($autenticado && !$eAdmin): ?>
                        <li><a href="vehicles.php" class="active">Veículos</a></li>
                        <li><a href="user/reservations.php">As minhas reservas</a></li>
                        <li><a href="user/favorites.php">Favoritos</a></li>
                    <?php else: ?>
                        <li><a href="index.php#inventory" class="active">Veículos</a></li>
                    <?php endif; ?>
                </ul>

<div class="ah-nav-cta ah-nav-desktop" style="min-width: 160px; display: flex; justify-content: flex-end;">
    <?php if ($autenticado): ?>
        <?php if ($eAdmin): ?>
            <a href="admin/index.php" class="btn btn-ghost btn-sm">A minha área</a>
            <a href="logout.php" class="btn btn-ah btn-sm">Sair</a>
        <?php else: ?>
            <a href="user/profile.php" aria-label="O meu perfil" title="O meu perfil" style="text-decoration:none;display:inline-flex;align-items:center">
                <?php if (!empty($navFotoUrl)): ?>
                    <img
                        src="<?php echo htmlspecialchars($navFotoUrl); ?>"
                        alt="O meu perfil"
                        width="40"
                        height="40"
                        style="width:40px;height:40px;border-radius:50%;object-fit:cover;border:2px solid var(--ah-line);display:block"
                    >
                <?php else: ?>
                    <span class="ah-brand-mark" style="width:40px;height:40px;border-radius:50%;font:700 1.1rem var(--ah-font-display);color:#fff;display:grid;place-items:center">
                        <?php echo htmlspecialchars($navInicial ?? "C"); ?>
                    </span>
                <?php endif; ?>
            </a>
        <?php endif; ?>
    <?php endif; ?>
</div>

            </div>
        </nav>
    </header>

    <main>
        <section class="ah-section">
            <div class="container">

                <div class="ah-section-head mb-4">
                    <span class="ah-eyebrow">Detalhes do veículo</span>
                    <h1 class="ah-section-title"><?php echo htmlspecialchars($nomeVeiculo, ENT_QUOTES, "UTF-8"); ?></h1>
                    <p class="ah-section-sub">
                        <a href="<?php echo $autenticado && !$eAdmin ? "vehicles.php" : "index.php#inventory"; ?>">&larr; Voltar aos veículos</a>
                    </p>
                </div>

                <?php if ($sucesso != ""): ?>
                    <div class="ah-form-success show mb-4" role="status">
                        <?php echo htmlspecialchars($sucesso, ENT_QUOTES, "UTF-8"); ?>
                    </div>
                <?php endif; ?>

                <?php if ($erro != ""): ?>
                    <div class="ah-error show mb-4" role="alert">
                        <?php echo htmlspecialchars($erro, ENT_QUOTES, "UTF-8"); ?>
                    </div>
                <?php endif; ?>

                <?php if ($veiculo): ?>
                    <div class="row g-4 align-items-start">

    <!-- Coluna Esquerda: Apenas a Imagem -->
    <div class="col-lg-7">
        <div class="ah-booking" style="padding:0;overflow:hidden">
            <?php if ($foto !== ""): ?>
                <img src="<?php echo htmlspecialchars($foto, ENT_QUOTES, "UTF-8"); ?>"
                    alt="<?php echo htmlspecialchars($nomeVeiculo, ENT_QUOTES, "UTF-8"); ?>"
                    style="width:100%;aspect-ratio:4/3;object-fit:cover;display:block">
            <?php else: ?>
                <div style="width:100%;aspect-ratio:4/3;display:flex;align-items:center;justify-content:center;background:var(--ah-surface-2);color:var(--ah-muted)">Sem imagem</div>
            <?php endif; ?>
        </div>

    </div>

    <!-- Coluna Direita: Quer ver mais / Reservar -->
    <div class="col-lg-5">

        <?php if (!$autenticado): ?>
            <div class="ah-booking mb-4">
                <h2 class="ah-section-title" style="font-size:1.4rem">Quer ver mais?</h2>
                <p style="color:var(--ah-muted)">
                    Inicie sessão para ver as especificações completas, guardar nos favoritos e reservar um test drive.
                </p>
                <div class="d-flex gap-2 mt-2">
                    <a href="login.php" class="btn btn-ah">Iniciar sessão</a>
                    <a href="register.php" class="btn btn-ghost">Registar</a>
                </div>
            </div>
        <?php elseif (!$eAdmin): ?>
            <div class="ah-booking mb-4">
                <h2 class="ah-section-title" style="font-size:1.4rem">Reservar test drive</h2>

                <?php if (!$disponivel): ?>
                    <p style="color:var(--ah-muted)">Este veículo não está disponível para test drive.</p>
                <?php endif; ?>

                <div id="mensagemReserva" role="alert"></div>

                <form id="formReserva" method="POST" action="user/reserve.php" class="row g-3 mt-1" novalidate>
                    <input type="hidden" name="csrf"
                        value="<?php echo htmlspecialchars($_SESSION["csrf"], ENT_QUOTES, "UTF-8"); ?>">
                    <input type="hidden" name="vehicle_id" value="<?php echo (int) $idVeiculo; ?>">

                    <div class="col-12">
                        <div class="ah-form-group mb-0">
                            <label for="data">Data</label>
                            <input class="ah-form-control" type="date" id="data" name="data"
                                min="<?php echo date("Y-m-d"); ?>" <?php echo $disponivel ? "" : "disabled"; ?>>
                        </div>
                    </div>
                    <div class="col-12">
                        <div class="ah-form-group mb-0">
                            <label for="hora">Hora</label>
                            <select class="ah-form-control" id="hora" name="hora" <?php echo $disponivel ? "" : "disabled"; ?>>
                                <option value="">Escolha a hora</option>
                                <?php foreach ($horas as $h): ?>
                                    <option value="<?php echo $h; ?>"><?php echo $h; ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="col-12">
                        <button type="submit" class="btn btn-ah w-100" <?php echo $disponivel ? "" : "disabled"; ?>>
                            Reservar test drive
                        </button>
                    </div>
                </form>

                <form method="POST" action="user/favorite.php" class="mt-2">
                    <input type="hidden" name="csrf"
                        value="<?php echo htmlspecialchars($_SESSION["csrf"], ENT_QUOTES, "UTF-8"); ?>">
                    <input type="hidden" name="vehicle_id" value="<?php echo (int) $idVeiculo; ?>">
                    <input type="hidden" name="voltar" value="detail">
                    <button type="submit" class="btn btn-ghost w-100">
                        <?php echo $favorito ? "Remover dos favoritos" : "Adicionar aos favoritos"; ?>
                    </button>
                </form>
            </div>
        <?php endif; ?>


    </div>

</div>

        <?php
        // Ícones (mesmo estilo do template)
        $icones = [
            "car" => '<path d="M5 13l1.5-4A2 2 0 0 1 8.4 8h7.2a2 2 0 0 1 1.9 1.3L19 13v4h-2v-1H7v1H5z"/>',
            "calendar" => '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 3v4M16 3v4"/>',
            "gauge" => '<path d="M12 20a8 8 0 1 0-8-8"/><path d="M12 12l4-2"/>',
            "bolt" => '<path d="M13 2L4 14h6l-1 8 9-12h-6z"/>',
            "gear" => '<circle cx="7" cy="7" r="3"/><circle cx="17" cy="17" r="3"/><path d="M7 10v4a3 3 0 0 0 3 3h4"/>',
            "engine" => '<circle cx="12" cy="12" r="8"/><circle cx="12" cy="12" r="3"/>',
            "color" => '<circle cx="12" cy="12" r="9"/><path d="M12 3v18"/>',
            "door" => '<path d="M6 21V4a1 1 0 0 1 1-1h8l3 3v15z"/><path d="M14 12h2"/>',
            "seat" => '<circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/>',
            "check" => '<circle cx="12" cy="12" r="9"/><path d="M8 12l3 3 5-6"/>',
            "info" => '<circle cx="12" cy="12" r="9"/><path d="M12 8v4M12 16h.01"/>'
        ];

        // Visitante: só marca, modelo e ano. Cliente/admin: tudo.
        $specs = [
            ["car", "Marca", $veiculo["brand"]],
            ["car", "Modelo", $veiculo["model"]],
            ["calendar", "Ano", (string) (int) $veiculo["year"]]
        ];

        if ($autenticado) {
            $specs[] = ["gauge", "Quilómetros", number_format((int) $veiculo["km"], 0, ",", ".") . " km"];
            $specs[] = ["bolt", "Combustível", $veiculo["fuel"]];
            $specs[] = ["bolt", "Potência", (int) $veiculo["horsepower"] . " cv"];
            $specs[] = ["engine", "Cilindrada", number_format((int) $veiculo["engine_cc"], 0, ",", ".") . " cm³"];
            $specs[] = ["gear", "Caixa", $caixas[$veiculo["transmission"]] ?? (string) $veiculo["transmission"]];
            $specs[] = ["color", "Cor", $veiculo["color"]];
            $specs[] = ["door", "Portas", (string) (int) $veiculo["doors"]];
            $specs[] = ["seat", "Lugares", (string) (int) $veiculo["seats"]];
            $specs[] = ["check", "Condição", $condicoes[$veiculo["condition_status"]] ?? (string) $veiculo["condition_status"]];
            $specs[] = ["info", "Estado", $estados[$veiculo["status"]] ?? (string) $veiculo["status"]];
        }
        ?>

        <div class="ah-booking mt-4">
            <h2 class="ah-section-title" style="font-size:1.4rem">Especificações</h2>
            <div class="ah-spec-grid">
                <?php foreach ($specs as $spec): ?>
                    <div class="ah-spec ah-spec-item">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><?php echo $icones[$spec[0]]; ?></svg>
                        <span>
                            <small><?php echo htmlspecialchars($spec[1], ENT_QUOTES, "UTF-8"); ?></small>
                            <strong><?php echo htmlspecialchars((string) $spec[2], ENT_QUOTES, "UTF-8"); ?></strong>
                        </span>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

                <?php endif; ?>

            </div>
        </section>
    </main>

    <script>
const OCUPADOS = <?php echo json_encode($ocupados, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;
const HORAS = <?php echo json_encode($horas); ?>;

// Mostra só as horas livres para o dia escolhido
function atualizarHoras() {
    const campoData = document.getElementById("data");
    const campoHora = document.getElementById("hora");
    if (!campoData || !campoHora) return;

    const data = campoData.value;
    const ocupadas = OCUPADOS[data] || [];
    const agora = new Date();
    const escolhida = campoHora.value;

    campoHora.innerHTML = "";
    const primeira = document.createElement("option");
    primeira.value = "";
    primeira.textContent = data ? "Escolha a hora" : "Escolha primeiro a data";
    campoHora.appendChild(primeira);

    HORAS.forEach(function (h) {
        const opcao = document.createElement("option");
        opcao.value = h;
        const passou = data && new Date(data + "T" + h + ":00") <= agora;
        const ocupada = ocupadas.indexOf(h) !== -1;
        opcao.textContent = ocupada ? h + " (ocupado)" : (passou ? h + " (já passou)" : h);
        opcao.disabled = ocupada || passou;
        campoHora.appendChild(opcao);
    });

    if (escolhida && !ocupadas.includes(escolhida)) campoHora.value = escolhida;
}

document.getElementById("data")?.addEventListener("change", atualizarHoras);
atualizarHoras();

document.getElementById("formReserva")?.addEventListener("submit", async function(e) {

    e.preventDefault();

    const form = this;
    const mensagem = document.getElementById("mensagemReserva");
    const botao = form.querySelector('button[type="submit"]');

    const data = form.querySelector('[name="data"]').value;
    const hora = form.querySelector('[name="hora"]').value;

    mensagem.textContent = "";
    mensagem.className = "";

    if (!data || !hora) {
        mensagem.textContent = "Preenche a data e a hora.";
        mensagem.className = "ah-error show";
        return;
    }

    const dataEscolhida = new Date(data + "T" + hora + ":00");

    if (Number.isNaN(dataEscolhida.getTime()) || dataEscolhida <= new Date()) {
        mensagem.textContent = "Escolhe uma data e hora futuras.";
        mensagem.className = "ah-error show";
        return;
    }

    botao.disabled = true;
    botao.textContent = "A processar...";

    try {
        const resposta = await fetch(form.action, {
            method: "POST",
            body: new FormData(form)
        });

        const resultado = await resposta.json();

        mensagem.textContent = resultado.message;
        mensagem.className = resultado.success
            ? "ah-form-success show"
            : "ah-error show";

        if (resultado.success) {
            (OCUPADOS[data] = OCUPADOS[data] || []).push(hora);
            form.reset();
            atualizarHoras();
        }

    } catch (erro) {
        mensagem.textContent = "Erro de comunicação com o servidor.";
        mensagem.className = "ah-error show";
    } finally {
        botao.disabled = false;
        botao.textContent = "Reservar test drive";
    }
});
</script>
</body>

</html>