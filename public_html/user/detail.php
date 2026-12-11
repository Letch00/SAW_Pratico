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

// O id do utilizador vem SEMPRE da sessão, nunca do formulário
$idUtilizador = (int) $_SESSION["user_id"];

// O id do veículo vem do URL (detail.php?id=3) e é validado
$idVeiculo = lerInteiro(INPUT_GET, "id", 1, 2147483647);

if ($idVeiculo === null) {
    header("Location: vehicles.php");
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
$sucesso = $_SESSION["sucesso_reserva"] ?? "";
unset($_SESSION["sucesso_reserva"]);

$veiculo = null;

try {

    // Ler o veículo
    $stmt = $ligacao->prepare("SELECT * FROM vehicles WHERE id = ?");
    $stmt->bind_param("i", $idVeiculo);
    $stmt->execute();
    $veiculo = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$veiculo) {
        header("Location: vehicles.php");
        exit;
    }

    /* ---------- Requisitar test drive ---------- */
    if ($_SERVER["REQUEST_METHOD"] == "POST") {

        $data = lerTexto(INPUT_POST, "data");
        $hora = lerTexto(INPUT_POST, "hora");

        $dataObj = DateTime::createFromFormat("Y-m-d", $data);
        $dataValida = $dataObj !== false && $dataObj->format("Y-m-d") === $data;

        if (!$dataValida) {

            $erro = "Escolha uma data válida.";

        } elseif (!in_array($hora, $horas, true)) {

            $erro = "Escolha uma hora válida.";

        } elseif (new DateTime($data . " " . $hora) <= new DateTime()) {

            $erro = "Escolha uma data e hora futuras.";

        } elseif ($veiculo["status"] !== "available") {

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
                header("Location: detail.php?id=" . $idVeiculo);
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

} catch (Exception $e) {
    error_log("Erro detail.php: " . $e->getMessage());
    $erro = "Não foi possível carregar o veículo. Tente novamente mais tarde.";
}

$ligacao->close();

// Dados para mostrar (se a BD falhou, volta à lista)
if (!$veiculo) {
    header("Location: vehicles.php");
    exit;
}

$nomeVeiculo = $veiculo["brand"] . " " . $veiculo["model"];
$foto = !empty($veiculo["image"]) ? "../assets/images/" . basename($veiculo["image"]) : "";
$disponivel = $veiculo["status"] === "available";

?>
<!DOCTYPE html>
<html lang="pt-PT">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?php echo htmlspecialchars($nomeVeiculo, ENT_QUOTES, "UTF-8"); ?> - Stand Automóvel</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@400;500;600;700&family=Inter:wght@400;500;600;700&display=swap"
        rel="stylesheet">
    <link rel="stylesheet" href="../assets/bootstrap.min.css">
    <link rel="stylesheet" href="../assets/style.css">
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
                    <span class="ah-eyebrow">Detalhes do veículo</span>
                    <h1 class="ah-section-title"><?php echo htmlspecialchars($nomeVeiculo, ENT_QUOTES, "UTF-8"); ?></h1>
                    <p class="ah-section-sub"><a href="vehicles.php">&larr; Voltar aos veículos</a></p>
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
                            </table>
                        </div>
                    </div>

                    <!-- Reservar test drive -->
                    <div class="col-lg-5">
                        <div class="ah-booking">
                            <h2 class="ah-section-title" style="font-size:1.4rem">Reservar test drive</h2>

                            <?php if (!$disponivel): ?>
                                <p style="color:var(--ah-muted)">Este veículo não está disponível para test drive.</p>
                            <?php endif; ?>

                            <form method="POST" action="detail.php?id=<?php echo (int) $idVeiculo; ?>" class="row g-3 mt-1" novalidate>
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
                        </div>
                    </div>

                </div>

            </div>
        </section>
    </main>

</body>

</html>