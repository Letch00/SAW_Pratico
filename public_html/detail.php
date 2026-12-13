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

$authenticated = isset($_SESSION["user_id"]);

// Session hijacking: IP e browser têm de ser os do login
if (
    $authenticated &&
    isset($_SESSION["ip"]) &&
    (
        $_SESSION["ip"] !== $_SERVER["REMOTE_ADDR"] ||
        ($_SESSION["agent"] ?? "") !== ($_SERVER["HTTP_USER_AGENT"] ?? "")
    )
) {
    session_unset();
    session_destroy();
    $authenticated = false;
}

$isAdmin = $authenticated && ($_SESSION["role"] ?? "") == "admin";

// O id do veículo vem do URL (detail.php?id=3) e é validado
$idVehicle = readInteger(INPUT_GET, "id", 1, 2147483647);

if ($idVehicle === null) {
    header("Location: index.php#inventory");
    exit;
}

// Horas de test drive (só há uma pessoa para acompanhar)
$hours = ["09:00", "10:00", "11:00", "12:00", "14:00", "15:00", "16:00", "17:00"];

$transmissions = [
    "manual" => "Manual",
    "automatic" => "Automática"
];

$error = "";
$success = "";
$vehicle = null;
$favorite = false;
$unavailable = []; // horários já reservados: data => [horas]

if ($authenticated) {
    // Token CSRF dos formulários (reservar e favoritos)
    if (empty($_SESSION["csrf"])) {
        $_SESSION["csrf"] = bin2hex(random_bytes(32));
    }

    $success = $_SESSION["sucesso_reserva"] ?? "";
    $error = $_SESSION["erro_reserva"] ?? "";
    unset($_SESSION["sucesso_reserva"], $_SESSION["erro_reserva"]);
}

try {

    // Quem não tem sessão só recebe da BD marca, modelo, estado, ano e imagem
    if ($authenticated) {
        $query = $ligacao->prepare("SELECT * FROM vehicles WHERE id = ?");
    } else {
        $query = $ligacao->prepare("SELECT id, brand, model, year, image FROM vehicles WHERE id = ?");
    }

    $query->bind_param("i", $idVehicle);
    $query->execute();
    $vehicle = $query->get_result()->fetch_assoc();
    $query->close();

    if ($vehicle && $authenticated) {
        $idUser = (int) $_SESSION["user_id"];

        $query = $ligacao->prepare("SELECT id FROM favorites WHERE user_id = ? AND vehicle_id = ?");
        $query->bind_param("ii", $idUser, $idVehicle);
        $query->execute();
        $favorite = $query->get_result()->fetch_assoc() !== null;
        $query->close();

        // Horários de test drive já ocupados (só data e hora)
        $res = $ligacao->query("
            SELECT reservation_date, reservation_time
            FROM reservations
            WHERE status = 'active' AND reservation_date >= CURDATE()
        ");
        while ($row = $res->fetch_assoc()) {
            $unavailable[$row["reservation_date"]][] = substr($row["reservation_time"], 0, 5);
        }

        // Buscar foto e inicial para o avatar da navbar
        $navFotoUrl = "";
        $navInicial = strtoupper(mb_substr($_SESSION["name"] ?? "C", 0, 1));

        $queryNav = $ligacao->prepare("SELECT name, photo FROM users WHERE id = ?");
        $queryNav->bind_param("i", $idUser);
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


} catch (Exception $e) {
    error_log("Erro detail.php: " . $e->getMessage());
    $error = "Não foi possível carregar o veículo. Tente novamente mais tarde.";
}

$ligacao->close();

if (!$vehicle && $error == "") {
    header("Location: index.php#inventory");
    exit;
}

$vehicleName = $vehicle ? $vehicle["brand"] . " " . $vehicle["model"] : "Veículo";
$photo = ($vehicle && !empty($vehicle["image"])) ? "assets/images/" . basename($vehicle["image"]) : "";
$available = $vehicle && $authenticated && $vehicle["status"] === "disponível";

?>
<!DOCTYPE html>
<html lang="pt-PT">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?php echo htmlspecialchars($vehicleName, ENT_QUOTES, "UTF-8"); ?> - StandAutomobel</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@400;500;600;700&family=Inter:wght@400;500;600;700&display=swap"
        rel="stylesheet">
    <link rel="stylesheet" href="assets/bootstrap.min.css">
    <link rel="stylesheet" href="assets/style.css">
    
</head>

<body>

<?php require __DIR__ . "/navbar.php"; ?>
    
    <main>
        <section class="ah-section">
            <div class="container">
                <div class="ah-section-head mb-4">
                    <span class="ah-eyebrow">Detalhes do veículo</span>
                    <h1 class="ah-section-title"><?php echo htmlspecialchars($vehicleName, ENT_QUOTES, "UTF-8"); ?></h1>
                    <p class="ah-section-sub">
                        <a href="<?php echo $authenticated && !$isAdmin ? "vehicles.php" : "index.php#inventory"; ?>">&larr;
                            Voltar aos veículos</a>
                    </p>
                </div>

                <?php if ($success != ""): ?>
                    <div class="ah-form-success show mb-4" role="status">
                        <?php echo htmlspecialchars($success, ENT_QUOTES, "UTF-8"); ?>
                    </div>
                <?php endif; ?>

                <?php if ($error != ""): ?>
                    <div class="ah-error show mb-4" role="alert">
                        <?php echo htmlspecialchars($error, ENT_QUOTES, "UTF-8"); ?>
                    </div>
                <?php endif; ?>

                <?php if ($vehicle): ?>
                    <div class="row g-4 align-items-start">

                        <!-- imagem a esquerda -->
                        <div class="col-lg-7">
                            <div class="ah-booking" style="padding:0;overflow:hidden">
                                <?php if ($photo !== ""): ?>
                                    <img src="<?php echo htmlspecialchars($photo, ENT_QUOTES, "UTF-8"); ?>"
                                        alt="<?php echo htmlspecialchars($vehicleName, ENT_QUOTES, "UTF-8"); ?>"
                                        style="width:100%;aspect-ratio:4/3;object-fit:cover;display:block">
                                <?php else: ?>
                                    <div
                                        style="width:100%;aspect-ratio:4/3;display:flex;align-items:center;justify-content:center;background:var(--ah-surface-2);color:var(--ah-muted)">
                                        Sem imagem</div>
                                <?php endif; ?>
                            </div>
                        </div>
                        <!--  Reservar -->
                        <div class="col-lg-5">

                            <?php if (!$authenticated): ?>
                                <div class="ah-booking mb-4">
                                    <h2 class="ah-section-title" style="font-size:1.4rem">Quer ver mais?</h2>
                                    <p style="color:var(--ah-muted)">
                                        Inicie sessão para ver as especificações completas, guardar nos favoritos e reservar um
                                        test drive.
                                    </p>
                                    <div class="d-flex gap-2 mt-2">
                                        <a href="login.php" class="btn btn-ah">Iniciar sessão</a>
                                        <a href="register.php" class="btn btn-ghost">Registar</a>
                                    </div>
                                </div>
                            <?php elseif (!$isAdmin): ?>
                                <div class="ah-booking mb-4">
                                    <h2 class="ah-section-title" style="font-size:1.4rem">Reservar test drive</h2>

                                    <?php if (!$available): ?>
                                        <p style="color:var(--ah-muted)">Este veículo não está disponível para test drive.</p>
                                    <?php endif; ?>

                                    <div id="mensagemReserva" role="alert"></div>

                                    <form id="formReserva" method="POST" action="user/reserve.php" class="row g-3 mt-1"
                                        novalidate>
                                        <input type="hidden" name="csrf"
                                            value="<?php echo htmlspecialchars($_SESSION["csrf"], ENT_QUOTES, "UTF-8"); ?>">
                                        <input type="hidden" name="vehicle_id" value="<?php echo (int) $idVehicle; ?>">

                                        <div class="col-12">
                                            <div class="ah-form-group mb-0">
                                                <label for="data">Data</label>
                                                <input class="ah-form-control" type="date" id="data" name="data"
                                                    min="<?php echo date("Y-m-d"); ?>" <?php echo $available ? "" : "disabled"; ?>>
                                            </div>
                                        </div>
                                        <div class="col-12">
                                            <div class="ah-form-group mb-0">
                                                <label for="hora">Hora</label>
                                                <select class="ah-form-control" id="hora" name="hora" <?php echo $available ? "" : "disabled"; ?>>
                                                    <option value="">Escolha a hora</option>
                                                    <?php foreach ($hours as $h): ?>
                                                        <option value="<?php echo $h; ?>"><?php echo $h; ?></option>
                                                    <?php endforeach; ?>
                                                </select>
                                            </div>
                                        </div>
                                        <div class="col-12">
                                            <button type="submit" class="btn btn-ah w-100" <?php echo $available ? "" : "disabled"; ?>>
                                                Reservar test drive
                                            </button>
                                        </div>
                                    </form>

                                    <form method="POST" action="user/favorite.php" class="mt-2">
                                        <input type="hidden" name="csrf"
                                            value="<?php echo htmlspecialchars($_SESSION["csrf"], ENT_QUOTES, "UTF-8"); ?>">
                                        <input type="hidden" name="vehicle_id" value="<?php echo (int) $idVehicle; ?>">
                                        <input type="hidden" name="voltar" value="detail">
                                        <button type="submit" class="btn btn-ghost w-100">
                                            <?php echo $favorite ? "Remover dos favoritos" : "Adicionar aos favoritos"; ?>
                                        </button>
                                    </form>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <?php

                    // Ícones para as specs do veículo
                    $icons = [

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
                        "euro-sign" => '<circle cx="12" cy="12" r="10"/><path d="M16 8.5a4 4 0 0 0-3-1.5c-2.2 0-4 2.2-4 5s1.8 5 4 5a4 4 0 0 0 3-1.5M7 11h7M7 14h7"/>',
                        "info" => '<circle cx="12" cy="12" r="9"/><path d="M12 8v4M12 16h.01"/>'
                    ];

                    // Visitante  só marca, modelo e ano. Cliente/admin: tudo.
                    $specs = [
                        ["car", "Marca", $vehicle["brand"]],
                        ["car", "Modelo", $vehicle["model"]],
                        ["calendar", "Ano", (string) (int) $vehicle["year"]],
                    ];

                    if ($authenticated) {
                        $specs[] = ["info", "Estado", $vehicle["status"]];
                        $specs[] = ["gauge", "Quilómetros", number_format((int) $vehicle["km"], 0, ",", ".") . " km"];
                        $specs[] = ["bolt", "Combustível", $vehicle["fuel"]];
                        $specs[] = ["bolt", "Potência", (int) $vehicle["horsepower"] . " cv"];
                        $specs[] = ["engine", "Cilindrada", number_format((int) $vehicle["engine_cc"], 0, ",", ".") . " cm³"];
                        $specs[] = ["gear", "Caixa", $transmissions[$vehicle["transmission"]] ?? (string) $vehicle["transmission"]];
                        $specs[] = ["color", "Cor", $vehicle["color"]];
                        $specs[] = ["door", "Portas", (string) (int) $vehicle["doors"]];
                        $specs[] = ["seat", "Lugares", (string) (int) $vehicle["seats"]];
                        $specs[] = ["check", "Condição", $vehicle["condition_status"]];
                        $specs[] = ["euro-sign", "Preço", number_format((float) $vehicle["price"], 2, ",", ".") . " €"];
                    }
                    ?>

                    <div class="ah-booking mt-4">
                        <h2 class="ah-section-title" style="font-size:1.4rem">Especificações</h2>
                        <div class="ah-spec-grid">
                            <?php foreach ($specs as $spec): ?>
                                <div class="ah-spec-item">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                        stroke-width="2"><?php echo $icons[$spec[0]]; ?></svg>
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
        const UNAVAILABLE = <?php echo json_encode($unavailable, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;
        const HOURS = <?php echo json_encode($hours); ?>;

        // Mostra só as horas livres para o dia escolhido
        function updateHours() {
            const dateField = document.getElementById("data");
            const hourField = document.getElementById("hora");
            if (!dateField || !hourField) return;

            const date = dateField.value;
            const booked = UNAVAILABLE[date] || [];
            const now = new Date();
            const selected = hourField.value;

            hourField.innerHTML = "";
            const firstOption = document.createElement("option");
            firstOption.value = "";
            firstOption.textContent = date ? "Escolha a hora" : "Escolha primeiro a data";
            hourField.appendChild(firstOption);

            HOURS.forEach(function (hour) {
                const option = document.createElement("option");
                option.value = hour;
                const isPast = date && new Date(date + "T" + hour + ":00") <= now;
                const isBooked = booked.indexOf(hour) !== -1;
                option.textContent = isBooked ? hour + " (ocupado)" : (isPast ? hour + " (já passou)" : hour);
                option.disabled = isBooked || isPast;
                hourField.appendChild(option);
            });

            if (selected && !booked.includes(selected)) hourField.value = selected;
        }

        document.getElementById("data")?.addEventListener("change", updateHours);
        updateHours();

        document.getElementById("formReserva")?.addEventListener("submit", async function (e) {

            e.preventDefault();

            const form = this;
            const message = document.getElementById("mensagemReserva");
            const button = form.querySelector('button[type="submit"]');

            const date = form.querySelector('[name="data"]').value;
            const hour = form.querySelector('[name="hora"]').value;

            message.textContent = "";
            message.className = "";

            if (!date || !hour) {
                message.textContent = "Preenche a data e a hora.";
                message.className = "ah-error show";
                return;
            }

            const chosenDate = new Date(date + "T" + hour + ":00");

            if (Number.isNaN(chosenDate.getTime()) || chosenDate <= new Date()) {
                message.textContent = "Escolhe uma data e hora futuras.";
                message.className = "ah-error show";
                return;
            }

            button.disabled = true;
            button.textContent = "A processar...";

            try {
                const response = await fetch(form.action, {
                    method: "POST",
                    body: new FormData(form)
                });

                const result = await response.json();

                message.textContent = result.message;
                message.className = result.success
                    ? "ah-form-success show"
                    : "ah-error show";

                if (result.success) {
                    (UNAVAILABLE[date] = UNAVAILABLE[date] || []).push(hour);
                    form.reset();
                    updateHours();
                }

            } catch (err) {
                message.textContent = "Erro de comunicação com o servidor.";
                message.className = "ah-error show";
            } finally {
                button.disabled = false;
                button.textContent = "Reservar test drive";
            }
        });
    </script>
</body>

</html>