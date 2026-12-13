<?php
session_start();

if (!isset($_SESSION["user_id"])) {
    header("Location: ../login.php");
    exit;
}

require __DIR__ . "/../../config/database.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: ../vehicles.php");
    exit;
}

// Validar CSRF
if (
    empty($_SESSION["csrf"]) ||
    !isset($_POST["csrf"]) ||
    !hash_equals($_SESSION["csrf"], $_POST["csrf"])
) {
    die("Pedido inválido. Atualiza a página.");
}

$userId = (int) $_SESSION["user_id"];
$vehicleId = (int) ($_POST["vehicle_id"] ?? 0);

if ($vehicleId <= 0) {
    die("Veículo inválido.");
}

try {

    // Verificar se já está nos favoritos
    $query = $ligacao->prepare("
        SELECT id FROM favorites
        WHERE user_id = ? AND vehicle_id = ?
    ");

    $query->bind_param("ii", $userId, $vehicleId);
    $query->execute();

    $exists = $query->get_result()->fetch_assoc();
    $query->close();

    if ($exists) {

        // Remover dos favoritos
        $query = $ligacao->prepare("
            DELETE FROM favorites
            WHERE user_id = ? AND vehicle_id = ?
        ");

        $query->bind_param("ii", $userId, $vehicleId);
        $query->execute();
        $query->close();

    } else {

        // Adicionar aos favoritos
        $query = $ligacao->prepare("
            INSERT INTO favorites (user_id, vehicle_id)
            VALUES (?, ?)
        ");

        $query->bind_param("ii", $userId, $vehicleId);
        $query->execute();
        $query->close();
    }

    $ligacao->close();

    // Voltar à página de onde veio o pedido (só valores fixos, nunca um URL vindo do utilizador)
    if (($_POST["voltar"] ?? "") === "favorites") {
        header("Location: favorites.php");
    } else {
        header("Location: ../detail.php?id=" . $vehicleId);
    }
    exit;

} catch (mysqli_sql_exception $e) {

    error_log("Erro favoritos: " . $e->getMessage());

    die("Não foi possível atualizar os favoritos.");
}