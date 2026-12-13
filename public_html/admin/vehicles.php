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

// Só administradores
if (!isset($_SESSION["user_id"]) || ($_SESSION["role"] ?? "") !== "admin") {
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

$adminId = (int) $_SESSION["user_id"];

if (empty($_SESSION["csrf"])) {
    $_SESSION["csrf"] = bin2hex(random_bytes(32));
}

$transmissions = [
    "manual" => "Manual",
    "automatic" => "Automática"
];

$statuses = ["disponível", "indisponível", "brevemente"];
$conditions = ["excelente", "bom", "razoável", "mau"];

function isValidText($text, $max)
{
    return $text !== ""
        && mb_strlen($text) <= $max
        && preg_match("/^[\p{L}\p{N} .\-\/+]+$/u", $text) === 1;
}

function saveImage($file, &$imageError)
{
    if ($file["error"] === UPLOAD_ERR_INI_SIZE || $file["error"] === UPLOAD_ERR_FORM_SIZE) {
        $imageError = "A imagem não pode ultrapassar 2 MB.";
        return "";
    }

    if ($file["error"] !== UPLOAD_ERR_OK || !is_uploaded_file($file["tmp_name"])) {
        $imageError = "Ocorreu um erro no upload da imagem.";
        return "";
    }

    if ($file["size"] > 2 * 1024 * 1024) {
        $imageError = "A imagem não pode ultrapassar 2 MB.";
        return "";
    }

    $info = @getimagesize($file["tmp_name"]);
    $allowedTypes = [
        IMAGETYPE_JPEG => "jpg",
        IMAGETYPE_PNG => "png",
        IMAGETYPE_WEBP => "webp",
    ];

    if ($info === false || !isset($allowedTypes[$info[2]])) {
        $imageError = "Só são aceites imagens JPG, PNG ou WEBP.";
        return "";
    }

    $filename = "vehicle_" . bin2hex(random_bytes(8)) . "." . $allowedTypes[$info[2]];

    if (!move_uploaded_file($file["tmp_name"], __DIR__ . "/../assets/images/" . $filename)) {
        $imageError = "Não foi possível guardar a imagem no servidor.";
        return "";
    }

    return $filename;
}

function deleteImage($filename)
{
    if (strpos($filename, "vehicle_") === 0 && basename($filename) === $filename) {
        $path = __DIR__ . "/../assets/images/" . $filename;
        if (is_file($path)) {
            @unlink($path);
        }
    }
}

$error = "";
$success = $_SESSION["sucesso_admin"] ?? "";
unset($_SESSION["sucesso_admin"]);

$form = [
    "id" => 0,
    "brand" => "",
    "model" => "",
    "color" => "",
    "fuel" => "",
    "horsepower" => "",
    "engine_cc" => "",
    "transmission" => "manual",
    "year" => "",
    "km" => "",
    "price" => "",
    "doors" => "",
    "seats" => "",
    "status" => "disponível",
    "condition_status" => "bom",
    "image" => ""
];

$vehicles = [];

try {
    if ($_SERVER["REQUEST_METHOD"] == "POST") {
        $action = readText(INPUT_POST, "acao");
        $csrf = readRaw(INPUT_POST, "csrf");

        if (!hash_equals($_SESSION["csrf"], $csrf)) {
            $error = "Pedido inválido. Atualize a página e tente novamente.";
        } elseif (!in_array($action, ["criar", "editar", "apagar", "estado"], true)) {
            $error = "Ação inválida.";
        } elseif ($action == "apagar") {
            $id = readInteger(INPUT_POST, "id", 1, 2147483647);

            if ($id === null) {
                $error = "Veículo inválido.";
            } else {
                $query = $ligacao->prepare("SELECT COUNT(*) AS total FROM reservations WHERE vehicle_id = ?");
                $query->bind_param("i", $id);
                $query->execute();
                $total = (int) $query->get_result()->fetch_assoc()["total"];
                $query->close();

                $query = $ligacao->prepare("SELECT brand, model, image FROM vehicles WHERE id = ?");
                $query->bind_param("i", $id);
                $query->execute();
                $vehicle = $query->get_result()->fetch_assoc();
                $query->close();

                if (!$vehicle) {
                    $error = "Veículo não encontrado.";
                } elseif ($total > 0) {
                    $error = "Este veículo tem reservas associadas. Marque-o como Indisponível em vez de o eliminar.";
                } else {
                    $query = $ligacao->prepare("DELETE FROM vehicles WHERE id = ?");
                    $query->bind_param("i", $id);
                    $query->execute();
                    $query->close();

                    deleteImage((string) $vehicle["image"]);

                    registarLog(
                        $ligacao,
                        $adminId,
                        "vehicle_deleted",
                        "Eliminou o veículo ID " . $id . " (" . $vehicle["brand"] . " " . $vehicle["model"] . ")"
                    );

                    $_SESSION["sucesso_admin"] = "Veículo eliminado com sucesso.";
                    header("Location: vehicles.php");
                    exit;
                }
            }
        } elseif ($action === "estado") {
            $vehicleId = (int) (readInteger(INPUT_POST, "id", 1, 2147483647) ?? 0);
            $newStatus = readText(INPUT_POST, "status");

            if ($vehicleId === 0) {
                $error = "Veículo inválido.";
            } elseif (!in_array($newStatus, $statuses, true)) {
                $error = "Estado inválido.";
            } else {
                $query = $ligacao->prepare("UPDATE vehicles SET status = ? WHERE id = ?");
                $query->bind_param("si", $newStatus, $vehicleId);

                if ($query->execute() && $query->affected_rows >= 0) {
                    registarLog($ligacao, $adminId, "vehicle_status", "Estado do veículo #$vehicleId → $newStatus");
                    $_SESSION["sucesso_admin"] = "Estado atualizado: " . $newStatus;
                    header("Location: vehicles.php");
                    exit;
                } else {
                    $error = "Não foi possível atualizar o estado.";
                }
                $query->close();
            }
        } else {
            $form["id"] = (int) (readInteger(INPUT_POST, "id", 1, 2147483647) ?? 0);
            $form["brand"] = readText(INPUT_POST, "brand");
            $form["model"] = readText(INPUT_POST, "model");
            $form["color"] = readText(INPUT_POST, "color");
            $form["fuel"] = readText(INPUT_POST, "fuel");
            $form["horsepower"] = readText(INPUT_POST, "horsepower");
            $form["engine_cc"] = readText(INPUT_POST, "engine_cc");
            $form["transmission"] = readText(INPUT_POST, "transmission");
            $form["year"] = readText(INPUT_POST, "year");
            $form["km"] = readText(INPUT_POST, "km");
            $form["price"] = str_replace([",", " "], [".", ""], readText(INPUT_POST, "price"));
            $form["doors"] = readText(INPUT_POST, "doors");
            $form["seats"] = readText(INPUT_POST, "seats");
            $form["status"] = readText(INPUT_POST, "status");
            $form["condition_status"] = readText(INPUT_POST, "condition_status");

            $horsepower = readInteger(INPUT_POST, "horsepower", 1, 2000);
            $engineCc = readInteger(INPUT_POST, "engine_cc", 0, 10000);
            $year = readInteger(INPUT_POST, "year", 1950, (int) date("Y") + 1);
            $km = readInteger(INPUT_POST, "km", 0, 2000000);

            // Aceita 24900 ou 24900.00 e grava sempre como inteiro
            $priceRaw = $form["price"];
            $price = is_numeric($priceRaw) ? (int) round((float) $priceRaw) : false;
            $doors = readInteger(INPUT_POST, "doors", 2, 5);
            $seats = readInteger(INPUT_POST, "seats", 2, 9);

            if ($action == "editar" && $form["id"] === 0) {
                $error = "Veículo inválido.";
            } elseif (!isValidText($form["brand"], 50)) {
                $error = "Marca inválida (só letras, números e espaços, até 50 caracteres).";
            } elseif (!isValidText($form["model"], 100)) {
                $error = "Modelo inválido (só letras, números e espaços, até 100 caracteres).";
            } elseif (!isValidText($form["color"], 50)) {
                $error = "Cor inválida (só letras e espaços, até 50 caracteres).";
            } elseif (!isValidText($form["fuel"], 30)) {
                $error = "Combustível inválido (até 30 caracteres).";
            } elseif ($horsepower === null) {
                $error = "Potência inválida (1 a 2000 cv).";
            } elseif ($engineCc === null) {
                $error = "Cilindrada inválida (0 a 10000 cm³).";
            } elseif (!array_key_exists($form["transmission"], $transmissions)) {
                $error = "Caixa de velocidades inválida.";
            } elseif ($year === null) {
                $error = "Ano inválido.";
            } elseif ($km === null) {
                $error = "Quilómetros inválidos.";
            } elseif ($doors === null) {
                $error = "Número de portas inválido (2 a 5).";
            } elseif ($seats === null) {
                $error = "Número de lugares inválido (2 a 9).";
            } elseif ($price === false || $price < 0) {
                $error = "Preço inválido. Introduza um número inteiro.";
            } elseif (!in_array($form["status"], $statuses, true)) {
                $error = "Estado inválido.";
            } elseif (!in_array($form["condition_status"], $conditions, true)) {
                $error = "Condição inválida.";
            } elseif ($action == "criar") {
                $newImage = "";
                if (isset($_FILES["image"]) && $_FILES["image"]["error"] !== UPLOAD_ERR_NO_FILE) {
                    $newImage = saveImage($_FILES["image"], $error);
                }

                if ($error == "") {
                    $query = $ligacao->prepare("
                        INSERT INTO vehicles (
                            brand, model, color, fuel, horsepower, engine_cc, transmission,
                            year, km, price, doors, seats, image, status, condition_status
                        )
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                    ");
                    $query->bind_param(
                        "ssssiisiiiissss",
                        $form["brand"],
                        $form["model"],
                        $form["color"],
                        $form["fuel"],
                        $horsepower,
                        $engineCc,
                        $form["transmission"],
                        $year,
                        $km,
                        $price,
                        $doors,
                        $seats,
                        $newImage,
                        $form["status"],
                        $form["condition_status"]
                    );
                    $query->execute();
                    $newId = (int) $ligacao->insert_id;
                    $query->close();

                    registarLog(
                        $ligacao,
                        $adminId,
                        "vehicle_created",
                        "Criou o veículo ID " . $newId . " (" . $form["brand"] . " " . $form["model"] . ")"
                    );

                    $_SESSION["sucesso_admin"] = "Veículo adicionado com sucesso.";
                    header("Location: vehicles.php");
                    exit;
                }
            } else {
                $query = $ligacao->prepare("SELECT image FROM vehicles WHERE id = ?");
                $query->bind_param("i", $form["id"]);
                $query->execute();
                $current = $query->get_result()->fetch_assoc();
                $query->close();

                if (!$current) {
                    $error = "Veículo não encontrado.";
                } else {
                    $finalImage = (string) $current["image"];
                    $form["image"] = $finalImage;

                    if (isset($_FILES["image"]) && $_FILES["image"]["error"] !== UPLOAD_ERR_NO_FILE) {
                        $uploaded = saveImage($_FILES["image"], $error);
                        if ($error == "") {
                            deleteImage($finalImage);
                            $finalImage = $uploaded;
                        }
                    }

                    if ($error == "") {
                        $query = $ligacao->prepare("
                            UPDATE vehicles
                            SET brand = ?, model = ?, color = ?, fuel = ?, horsepower = ?, engine_cc = ?,
                                transmission = ?, year = ?, km = ?, price = ?, doors = ?, seats = ?, image = ?,
                                status = ?, condition_status = ?
                            WHERE id = ?
                        ");
                        $query->bind_param(
                            "ssssiisiiiissssi",
                            $form["brand"],
                            $form["model"],
                            $form["color"],
                            $form["fuel"],
                            $horsepower,
                            $engineCc,
                            $form["transmission"],
                            $year,
                            $km,
                            $price,
                            $doors,
                            $seats,
                            $finalImage,
                            $form["status"],
                            $form["condition_status"],
                            $form["id"]
                        );
                        $query->execute();
                        $query->close();

                        registarLog(
                            $ligacao,
                            $adminId,
                            "vehicle_updated",
                            "Alterou o veículo ID " . $form["id"] . " (" . $form["brand"] . " " . $form["model"] . ")"
                        );

                        $_SESSION["sucesso_admin"] = "Veículo atualizado com sucesso.";
                        header("Location: vehicles.php");
                        exit;
                    }
                }
            }
        }
    }

    if ($_SERVER["REQUEST_METHOD"] == "GET" && readText(INPUT_GET, "editar") !== "") {
        $editId = readInteger(INPUT_GET, "editar", 1, 2147483647);

        if ($editId !== null) {
            $query = $ligacao->prepare("SELECT * FROM vehicles WHERE id = ?");
            $query->bind_param("i", $editId);
            $query->execute();
            $found = $query->get_result()->fetch_assoc();
            $query->close();

            if ($found) {
                $form = $found;
                // Preço sem casas decimais no formulário
                $form["price"] = (int) round((float) $form["price"]);
            } else {
                $error = "Veículo não encontrado.";
            }
        }
    }

    $result = $ligacao->query("SELECT * FROM vehicles ORDER BY brand, model");
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $vehicles[] = $row;
        }
    }
} catch (Exception $e) {
    error_log("Erro admin/vehicles.php: " . $e->getMessage());
    $error = "Ocorreu um erro ao processar o pedido. Tente novamente.";
}

$ligacao->close();

$isEditing = (int) $form["id"] > 0;
?>
<!DOCTYPE html>
<html lang="pt-PT">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Gerir veículos - StandAutomobel</title>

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
                <a class="ah-brand" href="index.php" aria-label="Administração">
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
                    <span class="ah-eyebrow">Administração</span>
                    <h1 class="ah-section-title">Gerir veículos</h1>
                    <p class="ah-section-sub">Adicione, edite ou elimine viaturas do inventário do stand.</p>
                </div>

                <?php if ($success != ""): ?>
                    <div class="ah-form-success show mb-4" role="status">
                        <?php echo htmlspecialchars($success); ?>
                    </div>
                <?php endif; ?>

                <?php if ($error != ""): ?>
                    <div class="ah-error show mb-4" role="alert">
                        <?php echo htmlspecialchars($error); ?>
                    </div>
                <?php endif; ?>

                <div class="ah-booking mb-5">
                    <h2 class="ah-section-title mb-4" style="font-size:1.5rem">
                        <?php echo $isEditing ? "Editar veículo #" . (int) $form["id"] : "Adicionar novo veículo"; ?>
                    </h2>

                    <form method="POST" action="vehicles.php" enctype="multipart/form-data" novalidate>
                        <input type="hidden" name="csrf" value="<?php echo htmlspecialchars($_SESSION["csrf"]); ?>">
                        <input type="hidden" name="acao" value="<?php echo $isEditing ? "editar" : "criar"; ?>">
                        <?php if ($isEditing): ?>
                            <input type="hidden" name="id" value="<?php echo (int) $form["id"]; ?>">
                        <?php endif; ?>

                        <div class="row g-3">
                            <div class="col-md-4">
                                <div class="ah-form-group mb-0">
                                    <label for="brand">Marca</label>
                                    <input class="ah-form-control" type="text" id="brand" name="brand"
                                        value="<?php echo htmlspecialchars((string) $form["brand"]); ?>"
                                        placeholder="Ex: BMW">
                                </div>
                            </div>

                            <div class="col-md-4">
                                <div class="ah-form-group mb-0">
                                    <label for="model">Modelo</label>
                                    <input class="ah-form-control" type="text" id="model" name="model"
                                        value="<?php echo htmlspecialchars((string) $form["model"]); ?>"
                                        placeholder="Ex: 320d">
                                </div>
                            </div>

                            <div class="col-md-4">
                                <div class="ah-form-group mb-0">
                                    <label for="color">Cor</label>
                                    <input class="ah-form-control" type="text" id="color" name="color"
                                        value="<?php echo htmlspecialchars((string) $form["color"]); ?>"
                                        placeholder="Ex: Preto">
                                </div>
                            </div>

                            <div class="col-md-3">
                                <div class="ah-form-group mb-0">
                                    <label for="fuel">Combustível</label>
                                    <input class="ah-form-control" type="text" id="fuel" name="fuel"
                                        value="<?php echo htmlspecialchars((string) $form["fuel"]); ?>"
                                        placeholder="Ex: Diesel">
                                </div>
                            </div>

                            <div class="col-md-3">
                                <div class="ah-form-group mb-0">
                                    <label for="horsepower">Potência (cv)</label>
                                    <input class="ah-form-control" type="number" id="horsepower" name="horsepower"
                                        min="1" max="2000"
                                        value="<?php echo htmlspecialchars((string) $form["horsepower"]); ?>"
                                        placeholder="Ex: 190">
                                </div>
                            </div>

                            <div class="col-md-3">
                                <div class="ah-form-group mb-0">
                                    <label for="engine_cc">Cilindrada (cm³)</label>
                                    <input class="ah-form-control" type="number" id="engine_cc" name="engine_cc" min="0"
                                        max="10000" value="<?php echo htmlspecialchars((string) $form["engine_cc"]); ?>"
                                        placeholder="Ex: 1995 (0 se elétrico)">
                                </div>
                            </div>

                            <div class="col-md-3">
                                <div class="ah-form-group mb-0">
                                    <label for="price">Preço (€)</label>
                                    <input class="ah-form-control" type="number" id="price" name="price" min="0"
                                        step="1" value="<?php echo htmlspecialchars((string) (int) $form["price"]); ?>"
                                        placeholder="Ex: 24900" required>
                                </div>
                            </div>

                            <div class="col-md-3">
                                <div class="ah-form-group mb-0">
                                    <label for="transmission">Caixa</label>
                                    <select class="ah-form-control" id="transmission" name="transmission">
                                        <?php foreach ($transmissions as $val => $label): ?>
                                            <option value="<?php echo $val; ?>" <?php echo $form["transmission"] === $val ? "selected" : ""; ?>>
                                                <?php echo htmlspecialchars($label); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>

                            <div class="col-md-3">
                                <div class="ah-form-group mb-0">
                                    <label for="year">Ano</label>
                                    <input class="ah-form-control" type="number" id="year" name="year" min="1950"
                                        max="<?php echo (int) date("Y") + 1; ?>"
                                        value="<?php echo htmlspecialchars((string) $form["year"]); ?>"
                                        placeholder="Ex: 2022">
                                </div>
                            </div>

                            <div class="col-md-3">
                                <div class="ah-form-group mb-0">
                                    <label for="km">Quilómetros</label>
                                    <input class="ah-form-control" type="number" id="km" name="km" min="0" max="2000000"
                                        value="<?php echo htmlspecialchars((string) $form["km"]); ?>"
                                        placeholder="Ex: 45000">
                                </div>
                            </div>

                            <div class="col-md-3">
                                <div class="ah-form-group mb-0">
                                    <label for="doors">Portas</label>
                                    <input class="ah-form-control" type="number" id="doors" name="doors" min="2" max="5"
                                        value="<?php echo htmlspecialchars((string) $form["doors"]); ?>"
                                        placeholder="Ex: 5">
                                </div>
                            </div>

                            <div class="col-md-3">
                                <div class="ah-form-group mb-0">
                                    <label for="seats">Lugares</label>
                                    <input class="ah-form-control" type="number" id="seats" name="seats" min="2" max="9"
                                        value="<?php echo htmlspecialchars((string) $form["seats"]); ?>"
                                        placeholder="Ex: 5">
                                </div>
                            </div>

                            <div class="col-md-3">
                                <div class="ah-form-group mb-0">
                                    <label for="status">Estado</label>
                                    <select class="ah-form-control" id="status" name="status">
                                        <?php foreach ($statuses as $status): ?>
                                            <option value="<?php echo htmlspecialchars($status); ?>" <?php echo $form["status"] === $status ? "selected" : ""; ?>>
                                                <?php echo htmlspecialchars(ucfirst($status)); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>

                            <div class="col-md-3">
                                <div class="ah-form-group mb-0">
                                    <label for="condition_status">Condição</label>
                                    <select class="ah-form-control" id="condition_status" name="condition_status">
                                        <?php foreach ($conditions as $condition): ?>
                                            <option value="<?php echo htmlspecialchars($condition); ?>" <?php echo $form["condition_status"] === $condition ? "selected" : ""; ?>>
                                                <?php echo htmlspecialchars(ucfirst($condition)); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>

                            <div class="col-md-3">
                                <div class="ah-form-group mb-0">
                                    <label for="image">Imagem (JPG, PNG, WEBP 2MB max)</label>
                                    <input class="ah-form-control" type="file" id="image" name="image"
                                        accept="image/jpeg,image/png,image/webp">
                                </div>
                            </div>
                        </div>

                        <div class="d-flex gap-2 mt-4">
                            <button type="submit" class="btn btn-ah">
                                <?php echo $isEditing ? "Guardar alterações" : "Adicionar veículo"; ?>
                            </button>
                            <?php if ($isEditing): ?>
                                <a href="vehicles.php" class="btn btn-ghost">Cancelar edição</a>
                            <?php endif; ?>
                        </div>
                    </form>
                </div>

                <div class="ah-booking">
                    <h2 class="ah-section-title mb-4" style="font-size:1.5rem">
                        Inventário (<?php echo count($vehicles); ?>)
                    </h2>

                    <?php if (empty($vehicles)): ?>
                        <p class="mb-0" style="color:var(--ah-muted)">Ainda não existem veículos registados.</p>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="ah-table">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Foto</th>
                                        <th>Veículo</th>
                                        <th>Motor / Caixa</th>
                                        <th>Ano / Km</th>
                                        <th>Estado</th>
                                        <th class="text-end">Ações</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($vehicles as $v): ?>
                                        <?php $photo = !empty($v["image"]) ? "../assets/images/" . basename($v["image"]) : ""; ?>
                                        <tr>
                                            <td>#<?php echo (int) $v["id"]; ?></td>
                                            <td>
                                                <?php if ($photo !== ""): ?>
                                                    <img src="<?php echo htmlspecialchars($photo); ?>" alt="" width="64" height="48"
                                                        style="object-fit:cover;border-radius:8px">
                                                <?php else: ?>
                                                    <span style="color:var(--ah-muted);font-size:.85rem">Sem foto</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <strong><?php echo htmlspecialchars($v["brand"] . " " . $v["model"]); ?></strong><br>
                                                <small style="color:var(--ah-muted)">
                                                    <?php echo htmlspecialchars($v["color"]); ?> ·
                                                    <?php echo (int) $v["doors"]; ?>p / <?php echo (int) $v["seats"]; ?>l
                                                </small>
                                            </td>
                                            <td>
                                                <?php echo htmlspecialchars($v["fuel"]); ?> ·
                                                <?php echo (int) $v["horsepower"]; ?> cv<br>
                                                <small style="color:var(--ah-muted)">
                                                    <?php echo number_format((int) $v["engine_cc"], 0, ",", "."); ?> cm³ ·
                                                    <?php echo htmlspecialchars($transmissions[$v["transmission"]] ?? $v["transmission"]); ?>
                                                </small>
                                            </td>
                                            <td>
                                                <?php echo (int) $v["year"]; ?><br>
                                                <small style="color:var(--ah-muted)">
                                                    <?php echo number_format((int) $v["km"], 0, ",", "."); ?> km
                                                </small><br>
                                                <strong>
                                                    <?php echo number_format((int) $v["price"], 0, ",", "."); ?> €
                                                </strong>
                                            </td>
                                            <td>
                                                <form method="POST" action="vehicles.php" class="d-inline">
                                                    <input type="hidden" name="csrf"
                                                        value="<?php echo htmlspecialchars($_SESSION["csrf"]); ?>">
                                                    <input type="hidden" name="acao" value="estado">
                                                    <input type="hidden" name="id" value="<?php echo (int) $v["id"]; ?>">
                                                    <select name="status" class="ah-form-control"
                                                        style="min-width:140px;padding:.4rem .6rem;font-size:.85rem"
                                                        onchange="this.form.submit()">
                                                        <?php foreach ($statuses as $status): ?>
                                                            <option value="<?php echo htmlspecialchars($status); ?>" <?php echo $v["status"] === $status ? "selected" : ""; ?>>
                                                                <?php echo htmlspecialchars(ucfirst($status)); ?>
                                                            </option>
                                                        <?php endforeach; ?>
                                                    </select>
                                                </form>
                                            </td>
                                            <td class="text-end">
                                                <div class="d-inline-flex gap-2">
                                                    <a href="vehicles.php?editar=<?php echo (int) $v["id"]; ?>"
                                                        class="btn btn-ghost btn-sm">Editar</a>
                                                    <form method="POST" action="vehicles.php" class="d-inline">
                                                        <input type="hidden" name="csrf"
                                                            value="<?php echo htmlspecialchars($_SESSION["csrf"]); ?>">
                                                        <input type="hidden" name="acao" value="apagar">
                                                        <input type="hidden" name="id" value="<?php echo (int) $v["id"]; ?>">
                                                        <button type="submit" class="btn btn-ah btn-sm"
                                                            onclick="return confirm('Eliminar este veículo?')">Eliminar</button>
                                                    </form>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>

            </div>
        </section>
    </main>

</body>

</html>