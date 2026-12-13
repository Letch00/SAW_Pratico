
<?php
session_start();

if (!isset($_SESSION["user_id"])) {
    header("Location: ../login.php");
    exit;
}

require __DIR__ . "/../../config/database.php";
require __DIR__ . "/../../config/logs.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: reservations.php");
    exit;
}

$csrf = $_POST["csrf"] ?? "";

if (
    !is_string($csrf) ||
    empty($_SESSION["csrf"]) ||
    !hash_equals($_SESSION["csrf"], $csrf)
) {
    die("Pedido inválido.");
}

$userId = (int) $_SESSION["user_id"];

$reservaId = filter_var(
    $_POST["reservation_id"] ?? null,
    FILTER_VALIDATE_INT
);

if (!$reservaId || $reservaId < 1) {
    die("Reserva inválida.");
}

try {

    $query = $ligacao->prepare("
        UPDATE reservations
        SET status = 'cancelled'
        WHERE id = ?
        AND user_id = ?
        AND status = 'active'
        AND TIMESTAMP(reservation_date, reservation_time) > NOW()
    ");

    $query->bind_param("ii", $reservaId, $userId);
    $query->execute();

    $alteradas = $query->affected_rows;
    $query->close();

    if ($alteradas > 0) {

        registarLog(
            $ligacao,
            $userId,
            "reservation_cancelled",
            "Cancelou a reserva ID " . $reservaId
        );

        $_SESSION["mensagem_reserva"] =
            "Reserva cancelada com sucesso.";

    } else {

        $_SESSION["mensagem_reserva"] =
            "Não foi possível cancelar esta reserva. Pode já estar concluída ou cancelada.";

    }

} catch (Exception $e) {

    error_log("Erro cancelamento reserva: " . $e->getMessage());

    $_SESSION["mensagem_reserva"] =
        "Ocorreu um erro ao cancelar a reserva.";

}

$ligacao->close();

header("Location: reservations.php");
exit;
