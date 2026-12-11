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

$erro = "";
$sucesso = "";
$veiculo = null;
$favorito = false;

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
                        <li><a href="user/vehicles.php" class="active">Veículos</a></li>
                        <li><a href="user/reservations.php">As minhas reservas</a></li>
                        <li><a href="user/favorites.php">Favoritos</a></li>
                        <li><a href="user/profile.php">Perfil</a></li>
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
                        <a href="<?php echo $autenticado && !$eAdmin ? "user/vehicles.php" : "index.php#inventory"; ?>">&larr; Voltar aos veículos</a>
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
                    <div class="row g-4">

                        <!-- Imagem e especificações -->
                        <div class="col-lg-7">
                            <div class="ah-booking mb-4" style="padding:0;overflow:hidden">
                                <?php if ($foto !== ""): ?>
                                    <img src="<?php echo htmlspecialchars($foto, ENT_QUOTES, "UTF-8"); ?>"
                                        alt="<?php echo htmlspecialchars($nomeVeiculo, ENT_QUOTES, "UTF-8"); ?>"
                                        style="width:100%;display:block">
                                <?php else: ?>
                                    <div style="width:100%;aspect-ratio:4/3;display:flex;align-items:center;justify-content:center;background:var(--ah-surface-2);color:var(--ah-muted)">Sem imagem</div>
                                <?php endif; ?>
                            </div>

                            <div class="ah-booking">
                                <h2 class="ah-section-title" style="font-size:1.4rem">Especificações</h2>
                                <table class="ah-spec-table">
                                    <tr>
                                        <th>Marca</th>
                                        <td><?php echo htmlspecialchars($veiculo["brand"], ENT_QUOTES, "UTF-8"); ?></td>
                                    </tr>
                                    <tr>
                                        <th>Modelo</th>
                                        <td><?php echo htmlspecialchars($veiculo["model"], ENT_QUOTES, "UTF-8"); ?></td>
                                    </tr>
                                    <tr>
                                        <th>Ano</th>
                                        <td><?php echo (int) $veiculo["year"]; ?></td>
                                    </tr>
                                    <?php if ($autenticado): ?>
                                        <tr>
                                            <th>Quilómetros</th>
                                            <td><?php echo number_format((int) $veiculo["km"], 0, ",", "."); ?> km</td>
                                        </tr>
                                        <tr>
                                            <th>Combustível</th>
                                            <td><?php echo htmlspecialchars($veiculo["fuel"], ENT_QUOTES, "UTF-8"); ?></td>
                                        </tr>
                                        <tr>
                                            <th>Cor</th>
                                            <td><?php echo htmlspecialchars($veiculo["color"], ENT_QUOTES, "UTF-8"); ?></td>
                                        </tr>
                                        <tr>
                                            <th>Portas</th>
                                            <td><?php echo (int) $veiculo["doors"]; ?></td>
                                        </tr>
                                        <tr>
                                            <th>Lugares</th>
                                            <td><?php echo (int) $veiculo["seats"]; ?></td>
                                        </tr>
                                        <tr>
                                            <th>Condição</th>
                                            <td><?php echo htmlspecialchars($condicoes[$veiculo["condition_status"]] ?? (string) $veiculo["condition_status"], ENT_QUOTES, "UTF-8"); ?></td>
                                        </tr>
                                        <tr>
                                            <th>Estado</th>
                                            <td><?php echo htmlspecialchars($estados[$veiculo["status"]] ?? (string) $veiculo["status"], ENT_QUOTES, "UTF-8"); ?></td>
                                        </tr>
                                    <?php endif; ?>
                                </table>

                                <?php if (!$autenticado): ?>
                                    <p class="mt-3 mb-0" style="color:var(--ah-muted)">
                                        Quilómetros, combustível, cor, portas, lugares, condição e estado só estão
                                        disponíveis para quem tem sessão iniciada.
                                    </p>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- Favoritos e reservar test drive -->
                        <div class="col-lg-5">

                            <?php if (!$autenticado): ?>

                                <div class="ah-booking">
                                    <h2 class="ah-section-title" style="font-size:1.4rem">Quer ver mais?</h2>
                                    <p style="color:var(--ah-muted)">
                                        Inicie sessão para ver as especificações completas, guardar nos favoritos e
                                        reservar um test drive.
                                    </p>
                                    <div class="d-flex gap-2">
                                        <a href="login.php" class="btn btn-ah">Iniciar sessão</a>
                                        <a href="register.php" class="btn btn-ghost">Registar</a>
                                    </div>
                                </div>

                            <?php else: ?>

                                <div class="ah-booking mb-4">
                                    <form method="POST" action="user/favorite.php" class="form-favorito">
                                                                
                                        <input type="hidden" name="csrf"
                                            value="<?php echo htmlspecialchars($_SESSION["csrf"], ENT_QUOTES, "UTF-8"); ?>">
                                                                
                                        <input type="hidden" name="vehicle_id"
                                            value="<?php echo (int) $idVeiculo; ?>">
                                                                
                                        <button type="submit" class="btn btn-ghost w-100">
                                            <?php echo $favorito ? "♥ Favorito" : "♡ Favoritar"; ?>
                                        </button>
                                                                
                                    </form>
                                </div>

                                <div class="ah-booking">
                                    <h2 class="ah-section-title" style="font-size:1.4rem">Reservar test drive</h2>

                                    <?php if (!$disponivel): ?>
                                        <p style="color:var(--ah-muted)">Este veículo não está disponível para test drive.</p>
                                    <?php endif; ?>

                                    <form method="POST" action="user/reserve.php" id="formReserva" class="row g-3 mt-1" novalidate>
                                        <input type="hidden" name="csrf" value="<?php echo htmlspecialchars($_SESSION["csrf"], ENT_QUOTES, "UTF-8"); ?>">
                                        <input type="hidden" name="vehicle_id" value="<?php echo (int) $idVeiculo; ?>">
                                        <input type="hidden" name="voltar" value="detail">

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
                                            <div id="mensagemReserva" role="alert"></div>
                                        </div>
                                        <div class="col-12">
                                            <button type="submit" class="btn btn-ah w-100" <?php echo $disponivel ? "" : "disabled"; ?>>
                                                Reservar test drive
                                            </button>
                                            <div class="aviso-reserva" role="alert"></div>
                                        </div>
                                    </form>
                                </div>

                            <?php endif; ?>

                        </div>

                    </div>
                <?php endif; ?>

            </div>
        </section>
    </main>

    <script>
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
            form.reset();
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