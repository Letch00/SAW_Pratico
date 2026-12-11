
<?php
session_start();

header("Content-Type: application/json; charset=UTF-8");

function responder($sucesso, $mensagem, $codigo = 200) {
    http_response_code($codigo);
    echo json_encode([
        "success" => $sucesso,
        "message" => $mensagem
    ]);
    exit;
}

if (!isset($_SESSION["user_id"])) {
    responder(false, "Tens de iniciar sessão.", 401);
}

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    responder(false, "Pedido inválido.", 405);
}

require __DIR__ . "/../../config/database.php";
require __DIR__ . "/../../config/logs.php";

$csrf = $_POST["csrf"] ?? "";

if (
    !is_string($csrf) ||
    empty($_SESSION["csrf"]) ||
    !hash_equals($_SESSION["csrf"], $csrf)
) {
    responder(false, "Sessão inválida. Atualiza a página.", 403);
}

$idUtilizador = (int) $_SESSION["user_id"];
$idVeiculo = filter_var($_POST["vehicle_id"] ?? null, FILTER_VALIDATE_INT);
$data = $_POST["data"] ?? "";
$hora = $_POST["hora"] ?? "";

$horas = [
    "09:00", "10:00", "11:00", "12:00",
    "14:00", "15:00", "16:00", "17:00"
];

if (!$idVeiculo || !is_string($data) || !is_string($hora)) {
    responder(false, "Dados inválidos.", 400);
}

$dataObj = DateTime::createFromFormat("!Y-m-d", $data);

if (!$dataObj || $dataObj->format("Y-m-d") !== $data) {
    responder(false, "Escolhe uma data válida.", 400);
}

if (!in_array($hora, $horas, true)) {
    responder(false, "Escolhe uma hora válida.", 400);
}

$dataHora = DateTime::createFromFormat("!Y-m-d H:i", $data . " " . $hora);

if (!$dataHora || $dataHora <= new DateTime()) {
    responder(false, "A data e hora têm de ser futuras.", 400);
}

try {
    $stmt = $ligacao->prepare(
        "SELECT id, status FROM vehicles WHERE id = ?"
    );
    $stmt->bind_param("i", $idVeiculo);
    $stmt->execute();

    $veiculo = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$veiculo) {
        responder(false, "Veículo inexistente.", 404);
    }

    if ($veiculo["status"] !== "available") {
        responder(false, "Este veículo não está disponível.", 400);
    }

    $horaBd = $hora . ":00";

    $stmt = $ligacao->prepare("
        INSERT INTO reservations
        (user_id, vehicle_id, reservation_date, reservation_time)
        VALUES (?, ?, ?, ?)
    ");

    $stmt->bind_param(
        "iiss",
        $idUtilizador,
        $idVeiculo,
        $data,
        $horaBd
    );

    $stmt->execute();
    $idReserva = $ligacao->insert_id;
    $stmt->close();

    registarLog(
        $ligacao,
        $idUtilizador,
        "reservation_created",
        "Criou a reserva ID " . $idReserva .
        " para o veículo ID " . $idVeiculo .
        " no dia " . $data . " às " . $hora
    );

    $ligacao->close();

    responder(true, "Test drive marcado com sucesso!");

} catch (mysqli_sql_exception $e) {

    error_log("Erro reserva: " . $e->getMessage());

    if ($e->getCode() == 1062) {
        responder(
            false,
            "Este horário já está ocupado. Escolhe outro.",
            409
        );
    }

    responder(false, "Não foi possível realizar a reserva.", 500);

}
