
<?php
session_start();

if (
    !isset($_SESSION["user_id"]) ||
    ($_SESSION["role"] ?? "") !== "admin"
) {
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

$idAdmin = (int) $_SESSION["user_id"];

$idReserva = filter_var(
    $_POST["reservation_id"] ?? null,
    FILTER_VALIDATE_INT
);

if (!$idReserva || $idReserva < 1) {
    die("Reserva inválida.");
}

try {

    $query = $ligacao->prepare("
        UPDATE reservations
        SET status = 'cancelled'
        WHERE id = ?
        AND status != 'cancelled'
    ");

    $query->bind_param("i", $idReserva);
    $query->execute();

    $alteradas = $query->affected_rows;
    $query->close();

    if ($alteradas > 0) {

        registarLog(
            $ligacao,
            $idAdmin,
            "admin_reservation_cancelled",
            "O administrador cancelou a reserva ID " . $idReserva
        );

        $_SESSION["mensagem_admin"] =
            "Reserva cancelada com sucesso.";

    } else {

        $_SESSION["mensagem_admin"] =
            "A reserva já estava cancelada ou não existe.";

    }

} catch (Exception $e) {

    error_log("Erro admin cancelar reserva: " . $e->getMessage());

    $_SESSION["mensagem_admin"] =
        "Não foi possível cancelar a reserva.";

}

$ligacao->close();

header("Location: reservations.php");
exit;
