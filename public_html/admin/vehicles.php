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

// O id do admin vem SEMPRE da sessão
$idAdmin = (int) $_SESSION["user_id"];

// Token CSRF (um por sessão, vai escondido em todos os formulários)
if (empty($_SESSION["csrf"])) {
    $_SESSION["csrf"] = bin2hex(random_bytes(32));
}

// Estados permitidos (valor na BD => texto mostrado)
$estados = [
    "available" => "Disponível",
    "unavailable" => "Indisponível",
    "soon" => "Brevemente",
    "sold" => "Vendido"
];

// Condições permitidas (valor na BD => texto mostrado)
$condicoes = [
    "excellent" => "Excelente",
    "good" => "Boa",
    "fair" => "Razoável",
    "poor" => "Má"
];

// Caixas permitidas (valor na BD => texto mostrado)
$caixas = [
    "manual" => "Manual",
    "automatic" => "Automática"
];

// Texto curto: letras, números, espaço e . - / +
function textoValido($texto, $max)
{
    return $texto !== "" && mb_strlen($texto) <= $max
        && preg_match("/^[\p{L}\p{N} .\-\/+]+$/u", $texto) === 1;
}

// Guarda a imagem em assets/images e devolve o nome do ficheiro
// Se der erro, devolve "" e escreve a mensagem em $erroImagem
function guardarImagem($ficheiro, &$erroImagem)
{
    if ($ficheiro["error"] === UPLOAD_ERR_INI_SIZE || $ficheiro["error"] === UPLOAD_ERR_FORM_SIZE) {
        $erroImagem = "A imagem não pode ultrapassar 2 MB.";
        return "";
    }

    if ($ficheiro["error"] !== UPLOAD_ERR_OK || !is_uploaded_file($ficheiro["tmp_name"])) {
        $erroImagem = "Ocorreu um erro no upload da imagem.";
        return "";
    }

    if ($ficheiro["size"] > 2 * 1024 * 1024) {
        $erroImagem = "A imagem não pode ultrapassar 2 MB.";
        return "";
    }

    // Verifica o tipo REAL do ficheiro (não a extensão enviada)
    $info = @getimagesize($ficheiro["tmp_name"]);
    $tiposPermitidos = [
        IMAGETYPE_JPEG => "jpg",
        IMAGETYPE_PNG => "png",
        IMAGETYPE_WEBP => "webp",
    ];

    if ($info === false || !isset($tiposPermitidos[$info[2]])) {
        $erroImagem = "Só são aceites imagens JPG, PNG ou WEBP.";
        return "";
    }

    // Nome gerado pelo servidor
    $nome = "vehicle_" . bin2hex(random_bytes(8)) . "." . $tiposPermitidos[$info[2]];

    if (!move_uploaded_file($ficheiro["tmp_name"], __DIR__ . "/../assets/images/" . $nome)) {
        $erroImagem = "Não foi possível guardar a imagem no servidor.";
        return "";
    }

    return $nome;
}

// Só apaga imagens carregadas por esta página (nunca as car-01.jpg, etc.)
function apagarImagem($nome)
{
    if (strpos($nome, "vehicle_") === 0 && basename($nome) === $nome) {
        $caminho = __DIR__ . "/../assets/images/" . $nome;
        if (is_file($caminho)) {
            @unlink($caminho);
        }
    }
}

$erro = "";
$sucesso = $_SESSION["sucesso_admin"] ?? "";
unset($_SESSION["sucesso_admin"]);

// Valores do formulário (vazio = novo veículo)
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
    "doors" => "",
    "seats" => "",
    "status" => "available",
    "condition_status" => "good",
    "image" => ""
];

$veiculos = [];

try {

    /* ---------- Criar, editar e eliminar (POST) ---------- */
    if ($_SERVER["REQUEST_METHOD"] == "POST") {

        $acao = lerTexto(INPUT_POST, "acao");
        $csrf = lerBruto(INPUT_POST, "csrf");

        if (!hash_equals($_SESSION["csrf"], $csrf)) {

            $erro = "Pedido inválido. Atualize a página e tente novamente.";

        } elseif (!in_array($acao, ["criar", "editar", "apagar"], true)) {

            $erro = "Ação inválida.";

        } elseif ($acao == "apagar") {

            $id = lerInteiro(INPUT_POST, "id", 1, 2147483647);

            if ($id === null) {

                $erro = "Veículo inválido.";

            } else {

                // Não se apaga um veículo que tenha reservas
                $stmt = $ligacao->prepare("SELECT COUNT(*) AS total FROM reservations WHERE vehicle_id = ?");
                $stmt->bind_param("i", $id);
                $stmt->execute();
                $total = (int) $stmt->get_result()->fetch_assoc()["total"];
                $stmt->close();

                $stmt = $ligacao->prepare("SELECT brand, model, image FROM vehicles WHERE id = ?");
                $stmt->bind_param("i", $id);
                $stmt->execute();
                $veiculo = $stmt->get_result()->fetch_assoc();
                $stmt->close();

                if (!$veiculo) {

                    $erro = "Veículo não encontrado.";

                } elseif ($total > 0) {

                    $erro = "Este veículo tem reservas associadas. Marque-o como Indisponível ou Vendido em vez de o eliminar.";

                } else {

                    $stmt = $ligacao->prepare("DELETE FROM vehicles WHERE id = ?");
                    $stmt->bind_param("i", $id);
                    $stmt->execute();
                    $stmt->close();

                    apagarImagem((string) $veiculo["image"]);

                    registarLog(
                        $ligacao,
                        $idAdmin,
                        "vehicle_deleted",
                        "Eliminou o veículo ID " . $id . " (" . $veiculo["brand"] . " " . $veiculo["model"] . ")"
                    );

                    $_SESSION["sucesso_admin"] = "Veículo eliminado com sucesso.";
                    header("Location: vehicles.php");
                    exit;
                }
            }

        } else {

            /* ---------- Criar / Editar ---------- */
            $form["id"] = (int) (lerInteiro(INPUT_POST, "id", 1, 2147483647) ?? 0);
            $form["brand"] = lerTexto(INPUT_POST, "brand");
            $form["model"] = lerTexto(INPUT_POST, "model");
            $form["color"] = lerTexto(INPUT_POST, "color");
            $form["fuel"] = lerTexto(INPUT_POST, "fuel");
            $form["horsepower"] = lerTexto(INPUT_POST, "horsepower");
            $form["engine_cc"] = lerTexto(INPUT_POST, "engine_cc");
            $form["transmission"] = lerTexto(INPUT_POST, "transmission");
            $form["year"] = lerTexto(INPUT_POST, "year");
            $form["km"] = lerTexto(INPUT_POST, "km");
            $form["doors"] = lerTexto(INPUT_POST, "doors");
            $form["seats"] = lerTexto(INPUT_POST, "seats");
            $form["status"] = lerTexto(INPUT_POST, "status");
            $form["condition_status"] = lerTexto(INPUT_POST, "condition_status");

            $potencia = lerInteiro(INPUT_POST, "horsepower", 1, 2000);
            $cilindrada = lerInteiro(INPUT_POST, "engine_cc", 0, 10000);
            $ano = lerInteiro(INPUT_POST, "year", 1950, (int) date("Y") + 1);
            $km = lerInteiro(INPUT_POST, "km", 0, 2000000);
            $portas = lerInteiro(INPUT_POST, "doors", 2, 5);
            $lugares = lerInteiro(INPUT_POST, "seats", 2, 9);

            if ($acao == "editar" && $form["id"] === 0) {

                $erro = "Veículo inválido.";

            } elseif (!textoValido($form["brand"], 50)) {

                $erro = "Marca inválida (só letras, números e espaços, até 50 caracteres).";

            } elseif (!textoValido($form["model"], 100)) {

                $erro = "Modelo inválido (só letras, números e espaços, até 100 caracteres).";

            } elseif (!textoValido($form["color"], 50)) {

                $erro = "Cor inválida (só letras e espaços, até 50 caracteres).";

            } elseif (!textoValido($form["fuel"], 30)) {

                $erro = "Combustível inválido (até 30 caracteres).";

            } elseif ($potencia === null) {

                $erro = "Potência inválida (1 a 2000 cv).";

            } elseif ($cilindrada === null) {

                $erro = "Cilindrada inválida (0 a 10000 cm³).";

            } elseif (!array_key_exists($form["transmission"], $caixas)) {

                $erro = "Caixa de velocidades inválida.";

            } elseif ($ano === null) {

                $erro = "Ano inválido.";

            } elseif ($km === null) {

                $erro = "Quilómetros inválidos.";

            } elseif ($portas === null) {

                $erro = "Número de portas inválido (2 a 5).";

            } elseif ($lugares === null) {

                $erro = "Número de lugares inválido (2 a 9).";

            } elseif (!array_key_exists($form["status"], $estados)) {

                $erro = "Estado inválido.";

            } elseif (!array_key_exists($form["condition_status"], $condicoes)) {

                $erro = "Condição inválida.";

            } elseif ($acao == "criar") {

                // Imagem opcional
                $novaImagem = "";
                if (isset($_FILES["image"]) && $_FILES["image"]["error"] !== UPLOAD_ERR_NO_FILE) {
                    $novaImagem = guardarImagem($_FILES["image"], $erro);
                }

                if ($erro == "") {

                    $stmt = $ligacao->prepare("
                        INSERT INTO vehicles (
                            brand, model, color, fuel, horsepower, engine_cc, transmission,
                            year, km, doors, seats, image, status, condition_status
                        )
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                    ");
                    $stmt->bind_param(
                        "ssssiisiiiisss",
                        $form["brand"],
                        $form["model"],
                        $form["color"],
                        $form["fuel"],
                        $potencia,
                        $cilindrada,
                        $form["transmission"],
                        $ano,
                        $km,
                        $portas,
                        $lugares,
                        $novaImagem,
                        $form["status"],
                        $form["condition_status"]
                    );
                    $stmt->execute();
                    $novoId = (int) $ligacao->insert_id;
                    $stmt->close();

                    registarLog(
                        $ligacao,
                        $idAdmin,
                        "vehicle_created",
                        "Criou o veículo ID " . $novoId . " (" . $form["brand"] . " " . $form["model"] . ")"
                    );

                    $_SESSION["sucesso_admin"] = "Veículo adicionado com sucesso.";
                    header("Location: vehicles.php");
                    exit;
                }

            } else {

                /* ---------- Editar ---------- */
                $stmt = $ligacao->prepare("SELECT image FROM vehicles WHERE id = ?");
                $stmt->bind_param("i", $form["id"]);
                $stmt->execute();
                $atual = $stmt->get_result()->fetch_assoc();
                $stmt->close();

                if (!$atual) {

                    $erro = "Veículo não encontrado.";

                } else {

                    $imagemFinal = (string) $atual["image"];
                    $form["image"] = $imagemFinal;

                    if (isset($_FILES["image"]) && $_FILES["image"]["error"] !== UPLOAD_ERR_NO_FILE) {
                        $carregada = guardarImagem($_FILES["image"], $erro);
                        if ($erro == "") {
                            apagarImagem($imagemFinal);
                            $imagemFinal = $carregada;
                        }
                    }

                    if ($erro == "") {

                        $stmt = $ligacao->prepare("
                            UPDATE vehicles
                            SET brand = ?, model = ?, color = ?, fuel = ?, horsepower = ?, engine_cc = ?,
                                transmission = ?, year = ?, km = ?, doors = ?, seats = ?, image = ?,
                                status = ?, condition_status = ?
                            WHERE id = ?
                        ");
                        $stmt->bind_param(
                            "ssssiisiiiisssi",
                            $form["brand"],
                            $form["model"],
                            $form["color"],
                            $form["fuel"],
                            $potencia,
                            $cilindrada,
                            $form["transmission"],
                            $ano,
                            $km,
                            $portas,
                            $lugares,
                            $imagemFinal,
                            $form["status"],
                            $form["condition_status"],
                            $form["id"]
                        );
                        $stmt->execute();
                        $stmt->close();

                        registarLog(
                            $ligacao,
                            $idAdmin,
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

    /* ---------- Carregar veículo para edição (GET ?editar=ID) ---------- */
    if ($_SERVER["REQUEST_METHOD"] == "GET" && lerTexto(INPUT_GET, "editar") !== "") {

        $idEditar = lerInteiro(INPUT_GET, "editar", 1, 2147483647);

        if ($idEditar !== null) {
            $stmt = $ligacao->prepare("SELECT * FROM vehicles WHERE id = ?");
            $stmt->bind_param("i", $idEditar);
            $stmt->execute();
            $encontrado = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if ($encontrado) {
                $form = $encontrado;
            } else {
                $erro = "Veículo não encontrado.";
            }
        }
    }

    /* ---------- Lista de veículos ---------- */
    $res = $ligacao->query("SELECT * FROM vehicles ORDER BY brand, model");
    if ($res) {
        while ($linha = $res->fetch_assoc()) {
            $veiculos[] = $linha;
        }
    }

} catch (Exception $e) {
    error_log("Erro admin/vehicles.php: " . $e->getMessage());
    $erro = "Ocorreu um erro ao processar o pedido. Tente novamente.";
}

$ligacao->close();

$aEditar = (int) $form["id"] > 0;

?>
<!DOCTYPE html>
<html lang="pt-PT">

<head>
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

                <!-- Formulário Criar / Editar -->
                <div class="ah-booking mb-5">
                    <h2 class="ah-section-title mb-4" style="font-size:1.5rem">
                        <?php echo $aEditar ? "Editar veículo #" . (int) $form["id"] : "Adicionar novo veículo"; ?>
                    </h2>

                    <form method="POST" action="vehicles.php" enctype="multipart/form-data" novalidate>
                        <input type="hidden" name="csrf" value="<?php echo htmlspecialchars($_SESSION["csrf"]); ?>">
                        <input type="hidden" name="acao" value="<?php echo $aEditar ? "editar" : "criar"; ?>">
                        <?php if ($aEditar): ?>
                            <input type="hidden" name="id" value="<?php echo (int) $form["id"]; ?>">
                        <?php endif; ?>

                        <div class="row g-3">
                            <div class="col-md-4">
                                <div class="ah-form-group mb-0">
                                    <label for="brand">Marca</label>
                                    <input class="ah-form-control" type="text" id="brand" name="brand"
                                        value="<?php echo htmlspecialchars((string) $form["brand"]); ?>" placeholder="Ex: BMW">
                                </div>
                            </div>

                            <div class="col-md-4">
                                <div class="ah-form-group mb-0">
                                    <label for="model">Modelo</label>
                                    <input class="ah-form-control" type="text" id="model" name="model"
                                        value="<?php echo htmlspecialchars((string) $form["model"]); ?>" placeholder="Ex: 320d">
                                </div>
                            </div>

                            <div class="col-md-4">
                                <div class="ah-form-group mb-0">
                                    <label for="color">Cor</label>
                                    <input class="ah-form-control" type="text" id="color" name="color"
                                        value="<?php echo htmlspecialchars((string) $form["color"]); ?>" placeholder="Ex: Preto">
                                </div>
                            </div>

                            <div class="col-md-3">
                                <div class="ah-form-group mb-0">
                                    <label for="fuel">Combustível</label>
                                    <input class="ah-form-control" type="text" id="fuel" name="fuel"
                                        value="<?php echo htmlspecialchars((string) $form["fuel"]); ?>" placeholder="Ex: Diesel">
                                </div>
                            </div>

                            <div class="col-md-3">
                                <div class="ah-form-group mb-0">
                                    <label for="horsepower">Potência (cv)</label>
                                    <input class="ah-form-control" type="number" id="horsepower" name="horsepower" min="1" max="2000"
                                        value="<?php echo htmlspecialchars((string) $form["horsepower"]); ?>" placeholder="Ex: 190">
                                </div>
                            </div>

                            <div class="col-md-3">
                                <div class="ah-form-group mb-0">
                                    <label for="engine_cc">Cilindrada (cm³)</label>
                                    <input class="ah-form-control" type="number" id="engine_cc" name="engine_cc" min="0" max="10000"
                                        value="<?php echo htmlspecialchars((string) $form["engine_cc"]); ?>" placeholder="Ex: 1995 (0 se elétrico)">
                                </div>
                            </div>

                            <div class="col-md-3">
                                <div class="ah-form-group mb-0">
                                    <label for="transmission">Caixa</label>
                                    <select class="ah-form-control" id="transmission" name="transmission">
                                        <?php foreach ($caixas as $val => $label): ?>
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
                                    <input class="ah-form-control" type="number" id="year" name="year" min="1950" max="<?php echo (int) date("Y") + 1; ?>"
                                        value="<?php echo htmlspecialchars((string) $form["year"]); ?>" placeholder="Ex: 2022">
                                </div>
                            </div>

                            <div class="col-md-3">
                                <div class="ah-form-group mb-0">
                                    <label for="km">Quilómetros</label>
                                    <input class="ah-form-control" type="number" id="km" name="km" min="0" max="2000000"
                                        value="<?php echo htmlspecialchars((string) $form["km"]); ?>" placeholder="Ex: 45000">
                                </div>
                            </div>

                            <div class="col-md-3">
                                <div class="ah-form-group mb-0">
                                    <label for="doors">Portas</label>
                                    <input class="ah-form-control" type="number" id="doors" name="doors" min="2" max="5"
                                        value="<?php echo htmlspecialchars((string) $form["doors"]); ?>" placeholder="Ex: 5">
                                </div>
                            </div>

                            <div class="col-md-3">
                                <div class="ah-form-group mb-0">
                                    <label for="seats">Lugares</label>
                                    <input class="ah-form-control" type="number" id="seats" name="seats" min="2" max="9"
                                        value="<?php echo htmlspecialchars((string) $form["seats"]); ?>" placeholder="Ex: 5">
                                </div>
                            </div>

                            <div class="col-md-4">
                                <div class="ah-form-group mb-0">
                                    <label for="status">Estado</label>
                                    <select class="ah-form-control" id="status" name="status">
                                        <?php foreach ($estados as $val => $label): ?>
                                            <option value="<?php echo $val; ?>" <?php echo $form["status"] === $val ? "selected" : ""; ?>>
                                                <?php echo htmlspecialchars($label); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>

                            <div class="col-md-4">
                                <div class="ah-form-group mb-0">
                                    <label for="condition_status">Condição</label>
                                    <select class="ah-form-control" id="condition_status" name="condition_status">
                                        <?php foreach ($condicoes as $val => $label): ?>
                                            <option value="<?php echo $val; ?>" <?php echo $form["condition_status"] === $val ? "selected" : ""; ?>>
                                                <?php echo htmlspecialchars($label); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>

                            <div class="col-md-4">
                                <div class="ah-form-group mb-0">
                                    <label for="image">Imagem (JPG, PNG, WEBP · máx. 2 MB)</label>
                                    <input class="ah-form-control" type="file" id="image" name="image" accept="image/jpeg,image/png,image/webp">
                                </div>
                            </div>
                        </div>

                        <div class="d-flex gap-2 mt-4">
                            <button type="submit" class="btn btn-ah">
                                <?php echo $aEditar ? "Guardar alterações" : "Adicionar veículo"; ?>
                            </button>
                            <?php if ($aEditar): ?>
                                <a href="vehicles.php" class="btn btn-ghost">Cancelar edição</a>
                            <?php endif; ?>
                        </div>
                    </form>
                </div>

                <!-- Tabela de Veículos -->
                <div class="ah-booking">
                    <h2 class="ah-section-title mb-4" style="font-size:1.5rem">
                        Inventário (<?php echo count($veiculos); ?>)
                    </h2>

                    <?php if (empty($veiculos)): ?>
                        <p class="mb-0" style="color:var(--ah-muted)">Ainda não existem veículos registados.</p>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-dark table-hover align-middle mb-0" style="--bs-table-bg:transparent">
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
                                    <?php foreach ($veiculos as $v): ?>
                                        <?php $foto = !empty($v["image"]) ? "../assets/images/" . basename($v["image"]) : ""; ?>
                                        <tr>
                                            <td>#<?php echo (int) $v["id"]; ?></td>
                                            <td>
                                                <?php if ($foto !== ""): ?>
                                                    <img src="<?php echo htmlspecialchars($foto); ?>" alt="" width="64" height="48" style="object-fit:cover;border-radius:8px">
                                                <?php else: ?>
                                                    <span style="color:var(--ah-muted);font-size:.85rem">Sem foto</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <strong><?php echo htmlspecialchars($v["brand"] . " " . $v["model"]); ?></strong><br>
                                                <small style="color:var(--ah-muted)"><?php echo htmlspecialchars($v["color"]); ?> · <?php echo (int) $v["doors"]; ?>p / <?php echo (int) $v["seats"]; ?>l</small>
                                            </td>
                                            <td>
                                                <?php echo htmlspecialchars($v["fuel"]); ?> · <?php echo (int) $v["horsepower"]; ?> cv<br>
                                                <small style="color:var(--ah-muted)">
                                                    <?php echo number_format((int) $v["engine_cc"], 0, ",", "."); ?> cm³ · <?php echo htmlspecialchars($caixas[$v["transmission"]] ?? $v["transmission"]); ?>
                                                </small>
                                            </td>
                                            <td>
                                                <?php echo (int) $v["year"]; ?><br>
                                                <small style="color:var(--ah-muted)"><?php echo number_format((int) $v["km"], 0, ",", "."); ?> km</small>
                                            </td>
                                            <td>
                                                <span class="ah-badge <?php echo $v["status"] === "available" ? "new" : ""; ?>" style="position:static;display:inline-block">
                                                    <?php echo htmlspecialchars($estados[$v["status"]] ?? $v["status"]); ?>
                                                </span>
                                            </td>
                                            <td class="text-end">
                                                <div class="d-inline-flex gap-2">
                                                    <a href="vehicles.php?editar=<?php echo (int) $v["id"]; ?>" class="btn btn-ghost btn-sm">Editar</a>
                                                    <form method="POST" action="vehicles.php" class="d-inline">
                                                        <input type="hidden" name="csrf" value="<?php echo htmlspecialchars($_SESSION["csrf"]); ?>">
                                                        <input type="hidden" name="acao" value="apagar">
                                                        <input type="hidden" name="id" value="<?php echo (int) $v["id"]; ?>">
                                                        <button type="submit" class="btn btn-ah btn-sm" onclick="return confirm('Eliminar este veículo?')">Eliminar</button>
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
