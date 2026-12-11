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
            $form["year"] = lerTexto(INPUT_POST, "year");
            $form["km"] = lerTexto(INPUT_POST, "km");
            $form["doors"] = lerTexto(INPUT_POST, "doors");
            $form["seats"] = lerTexto(INPUT_POST, "seats");
            $form["status"] = lerTexto(INPUT_POST, "status");
            $form["condition_status"] = lerTexto(INPUT_POST, "condition_status");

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

            } else {

                $imagem = "";
                $temImagemNova = isset($_FILES["image"]) && $_FILES["image"]["error"] !== UPLOAD_ERR_NO_FILE;

                if ($acao == "editar") {

                    // Imagem atual (fica igual se não for enviada outra)
                    $stmt = $ligacao->prepare("SELECT image FROM vehicles WHERE id = ?");
                    $stmt->bind_param("i", $form["id"]);
                    $stmt->execute();
                    $atual = $stmt->get_result()->fetch_assoc();
                    $stmt->close();

                    if (!$atual) {
                        $erro = "Veículo não encontrado.";
                    } else {
                        $imagem = (string) $atual["image"];
                    }
                }

                if ($erro == "" && $temImagemNova) {

                    $imagemAntiga = $imagem;
                    $nomeNovo = guardarImagem($_FILES["image"], $erro);

                    if ($nomeNovo !== "") {
                        $imagem = $nomeNovo;
                    }
                }

                if ($erro == "") {

                    if ($acao == "criar") {

                        $stmt = $ligacao->prepare("
                            INSERT INTO vehicles (brand, model, color, fuel, year, km, doors, seats, status, condition_status, image)
                            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                        ");
                        $stmt->bind_param(
                            "ssssiiiisss",
                            $form["brand"],
                            $form["model"],
                            $form["color"],
                            $form["fuel"],
                            $ano,
                            $km,
                            $portas,
                            $lugares,
                            $form["status"],
                            $form["condition_status"],
                            $imagem
                        );
                        $stmt->execute();
                        $novoId = $ligacao->insert_id;
                        $stmt->close();

                        registarLog(
                            $ligacao,
                            $idAdmin,
                            "vehicle_created",
                            "Criou o veículo ID " . $novoId . " (" . $form["brand"] . " " . $form["model"] . ")"
                        );

                        $_SESSION["sucesso_admin"] = "Veículo adicionado com sucesso.";

                    } else {

                        $stmt = $ligacao->prepare("
                            UPDATE vehicles
                            SET brand = ?, model = ?, color = ?, fuel = ?, year = ?, km = ?,
                                doors = ?, seats = ?, status = ?, condition_status = ?, image = ?
                            WHERE id = ?
                        ");
                        $stmt->bind_param(
                            "ssssiiiisssi",
                            $form["brand"],
                            $form["model"],
                            $form["color"],
                            $form["fuel"],
                            $ano,
                            $km,
                            $portas,
                            $lugares,
                            $form["status"],
                            $form["condition_status"],
                            $imagem,
                            $form["id"]
                        );
                        $stmt->execute();
                        $stmt->close();

                        // Se foi enviada outra imagem, apaga a antiga
                        if ($temImagemNova && $imagemAntiga !== $imagem) {
                            apagarImagem($imagemAntiga);
                        }

                        registarLog(
                            $ligacao,
                            $idAdmin,
                            "vehicle_updated",
                            "Alterou o veículo ID " . $form["id"] . " (" . $form["brand"] . " " . $form["model"] . ")"
                        );

                        $_SESSION["sucesso_admin"] = "Veículo atualizado com sucesso.";
                    }

                    // Redireciona para evitar reenviar o formulário ao atualizar a página
                    header("Location: vehicles.php");
                    exit;
                }
            }
        }

    } else {

        /* ---------- Carregar um veículo para editar (GET ?edit=ID) ---------- */
        $idEditar = lerInteiro(INPUT_GET, "edit", 1, 2147483647);

        if ($idEditar !== null) {

            $stmt = $ligacao->prepare("SELECT * FROM vehicles WHERE id = ?");
            $stmt->bind_param("i", $idEditar);
            $stmt->execute();
            $linha = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if ($linha) {
                foreach ($form as $campo => $valor) {
                    $form[$campo] = $linha[$campo] ?? "";
                }
            } else {
                $erro = "Veículo não encontrado.";
            }
        }
    }

    /* ---------- Listar veículos ---------- */
    $res = $ligacao->query("SELECT * FROM vehicles ORDER BY brand, model");
    while ($linha = $res->fetch_assoc()) {
        $veiculos[] = $linha;
    }

} catch (Exception $e) {
    error_log("Erro admin/vehicles.php: " . $e->getMessage());
    $erro = "Não foi possível concluir a operação. Tente novamente mais tarde.";
}

$ligacao->close();

$aEditar = (int) $form["id"] > 0;

?>
<!DOCTYPE html>
<html lang="pt-PT">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Veículos - Administração</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@400;500;600;700&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/bootstrap.min.css">
    <link rel="stylesheet" href="../assets/style.css">
    <style>
        .ah-table { width: 100%; border-collapse: collapse; }
        .ah-table th, .ah-table td {
            padding: .9rem 1rem;
            border-bottom: 1px solid var(--ah-line);
            text-align: left;
            vertical-align: middle;
        }
        .ah-table th {
            color: var(--ah-muted);
            font-size: .8rem;
            text-transform: uppercase;
            letter-spacing: .06em;
            font-weight: 600;
        }
        .ah-table td { color: var(--ah-silver); }
        .ah-table tr:hover td { background: var(--ah-surface-2); }
        .ah-thumb { width: 72px; height: 54px; object-fit: cover; border-radius: 6px; }
    </style>
</head>

<body>

    <header>
        <nav class="ah-nav" aria-label="Administração">
            <div class="container">
                <a class="ah-brand" href="index.php" aria-label="Admin">
                    <span class="ah-brand-mark" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none"><path d="M3 13l2-5.5A2 2 0 0 1 6.9 6h10.2a2 2 0 0 1 1.9 1.5L21 13v5a1 1 0 0 1-1 1h-1a1 1 0 0 1-1-1v-1H6v1a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1v-5z" fill="#fff"/><circle cx="7" cy="15" r="1.3" fill="#2f6bff"/><circle cx="17" cy="15" r="1.3" fill="#2f6bff"/></svg>
                    </span>
                    <span>Admininstração</span>
                </a>

                <ul class="ah-nav-links ah-nav-desktop" role="list">
                    <li><a href="index.php">Painel</a></li>
                    <li><a href="users.php">Utilizadores</a></li>
                    <li><a href="vehicles.php" class="active">Veículos</a></li>
                    <li><a href="reservations.php">Test drives</a></li>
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
                    <span class="ah-eyebrow">Administração</span>
                    <h1 class="ah-section-title">Veículos</h1>
                    <p class="ah-section-sub">Inserir, alterar e eliminar veículos do stock.</p>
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

                <!-- Formulário: adicionar / editar -->
                <div class="ah-booking mb-5">
                    <h2 class="ah-section-title" style="font-size:1.4rem">
                        <?php echo $aEditar ? "Editar veículo #" . (int) $form["id"] : "Adicionar veículo"; ?>
                    </h2>

                    <form method="POST" action="vehicles.php" enctype="multipart/form-data" class="row g-3 mt-1" novalidate>
                        <input type="hidden" name="csrf" value="<?php echo htmlspecialchars($_SESSION["csrf"], ENT_QUOTES, "UTF-8"); ?>">
                        <input type="hidden" name="acao" value="<?php echo $aEditar ? "editar" : "criar"; ?>">
                        <input type="hidden" name="id" value="<?php echo (int) $form["id"]; ?>">

                        <div class="col-md-4">
                            <div class="ah-form-group mb-0">
                                <label for="brand">Marca</label>
                                <input class="ah-form-control" type="text" id="brand" name="brand" maxlength="50" required
                                    value="<?php echo htmlspecialchars((string) $form["brand"], ENT_QUOTES, "UTF-8"); ?>">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="ah-form-group mb-0">
                                <label for="model">Modelo</label>
                                <input class="ah-form-control" type="text" id="model" name="model" maxlength="100" required
                                    value="<?php echo htmlspecialchars((string) $form["model"], ENT_QUOTES, "UTF-8"); ?>">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="ah-form-group mb-0">
                                <label for="color">Cor</label>
                                <input class="ah-form-control" type="text" id="color" name="color" maxlength="50" required
                                    value="<?php echo htmlspecialchars((string) $form["color"], ENT_QUOTES, "UTF-8"); ?>">
                            </div>
                        </div>

                        <div class="col-md-4">
                            <div class="ah-form-group mb-0">
                                <label for="fuel">Combustível</label>
                                <input class="ah-form-control" type="text" id="fuel" name="fuel" maxlength="30" required
                                    value="<?php echo htmlspecialchars((string) $form["fuel"], ENT_QUOTES, "UTF-8"); ?>">
                            </div>
                        </div>
                        <div class="col-md-2 col-6">
                            <div class="ah-form-group mb-0">
                                <label for="year">Ano</label>
                                <input class="ah-form-control" type="number" id="year" name="year" min="1950" max="<?php echo (int) date("Y") + 1; ?>" required
                                    value="<?php echo htmlspecialchars((string) $form["year"], ENT_QUOTES, "UTF-8"); ?>">
                            </div>
                        </div>
                        <div class="col-md-2 col-6">
                            <div class="ah-form-group mb-0">
                                <label for="km">Km</label>
                                <input class="ah-form-control" type="number" id="km" name="km" min="0" max="2000000" required
                                    value="<?php echo htmlspecialchars((string) $form["km"], ENT_QUOTES, "UTF-8"); ?>">
                            </div>
                        </div>
                        <div class="col-md-2 col-6">
                            <div class="ah-form-group mb-0">
                                <label for="doors">Portas</label>
                                <input class="ah-form-control" type="number" id="doors" name="doors" min="2" max="5" required
                                    value="<?php echo htmlspecialchars((string) $form["doors"], ENT_QUOTES, "UTF-8"); ?>">
                            </div>
                        </div>
                        <div class="col-md-2 col-6">
                            <div class="ah-form-group mb-0">
                                <label for="seats">Lugares</label>
                                <input class="ah-form-control" type="number" id="seats" name="seats" min="1" max="9" required
                                    value="<?php echo htmlspecialchars((string) $form["seats"], ENT_QUOTES, "UTF-8"); ?>">
                            </div>
                        </div>

                        <div class="col-md-4">
                            <div class="ah-form-group mb-0">
                                <label for="status">Estado</label>
                                <select class="ah-form-control" id="status" name="status">
                                    <?php foreach ($estados as $valor => $texto): ?>
                                        <option value="<?php echo $valor; ?>" <?php echo $form["status"] === $valor ? "selected" : ""; ?>>
                                            <?php echo $texto; ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="ah-form-group mb-0">
                                <label for="condition_status">Condição</label>
                                <select class="ah-form-control" id="condition_status" name="condition_status">
                                    <?php foreach ($condicoes as $valor => $texto): ?>
                                        <option value="<?php echo $valor; ?>" <?php echo $form["condition_status"] === $valor ? "selected" : ""; ?>>
                                            <?php echo $texto; ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="ah-form-group mb-0">
                                <label for="image">Imagem (JPG, PNG ou WEBP, até 2 MB)</label>
                                <input class="ah-form-control" type="file" id="image" name="image" accept="image/jpeg,image/png,image/webp">
                            </div>
                        </div>

                        <div class="col-12 d-flex gap-2">
                            <button type="submit" class="btn btn-ah">
                                <?php echo $aEditar ? "Guardar alterações" : "Adicionar veículo"; ?>
                            </button>
                            <?php if ($aEditar): ?>
                                <a href="vehicles.php" class="btn btn-ghost">Cancelar</a>
                            <?php endif; ?>
                        </div>
                    </form>
                </div>

                <!-- Lista de veículos -->
                <div class="ah-booking" style="padding:0;overflow:hidden">
                    <div class="table-responsive">
                        <table class="ah-table">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Foto</th>
                                    <th>Veículo</th>
                                    <th>Ano</th>
                                    <th>Km</th>
                                    <th>Combustível</th>
                                    <th>Estado</th>
                                    <th>Ações</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (count($veiculos) === 0): ?>
                                    <tr>
                                        <td colspan="8">Ainda não há veículos.</td>
                                    </tr>
                                <?php endif; ?>

                                <?php foreach ($veiculos as $v): ?>
                                    <?php
                                    $idV = (int) $v["id"];
                                    $nomeVeiculo = $v["brand"] . " " . $v["model"];
                                    // Só mostra a imagem que o admin escolheu (se não houver, não mostra nenhuma)
                                    $foto = !empty($v["image"]) ? "../assets/images/" . basename($v["image"]) : "";
                                    ?>
                                    <tr>
                                        <td>#<?php echo $idV; ?></td>
                                        <td>
                                            <?php if ($foto !== ""): ?>
                                                <img class="ah-thumb" src="<?php echo htmlspecialchars($foto, ENT_QUOTES, "UTF-8"); ?>" alt="<?php echo htmlspecialchars($nomeVeiculo, ENT_QUOTES, "UTF-8"); ?>" loading="lazy">
                                            <?php else: ?>
                                                <span style="color:var(--ah-muted)">Sem imagem</span>
                                            <?php endif; ?>
                                        </td>
                                        <td style="color:var(--ah-white);font-weight:600"><?php echo htmlspecialchars($nomeVeiculo, ENT_QUOTES, "UTF-8"); ?></td>
                                        <td><?php echo (int) $v["year"]; ?></td>
                                        <td><?php echo number_format((int) $v["km"], 0, ",", "."); ?></td>
                                        <td><?php echo htmlspecialchars($v["fuel"], ENT_QUOTES, "UTF-8"); ?></td>
                                        <td><?php echo htmlspecialchars($estados[$v["status"]] ?? (string) $v["status"], ENT_QUOTES, "UTF-8"); ?></td>
                                        <td>
                                            <div class="d-flex gap-2">
                                                <a href="vehicles.php?edit=<?php echo $idV; ?>" class="btn btn-ghost btn-sm">Editar</a>
                                                <form method="POST" action="vehicles.php" onsubmit="return confirm('Eliminar este veículo?');">
                                                    <input type="hidden" name="csrf" value="<?php echo htmlspecialchars($_SESSION["csrf"], ENT_QUOTES, "UTF-8"); ?>">
                                                    <input type="hidden" name="acao" value="apagar">
                                                    <input type="hidden" name="id" value="<?php echo $idV; ?>">
                                                    <button type="submit" class="btn btn-ah btn-sm">Eliminar</button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

            </div>
        </section>
    </main>

</body>

</html>