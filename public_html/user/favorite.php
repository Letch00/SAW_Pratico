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
    $stmt = $ligacao->prepare("
        SELECT id FROM favorites
        WHERE user_id = ? AND vehicle_id = ?
    ");

    $stmt->bind_param("ii", $userId, $vehicleId);
    $stmt->execute();

    $existe = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($existe) {

        // Remover dos favoritos
        $stmt = $ligacao->prepare("
            DELETE FROM favorites
            WHERE user_id = ? AND vehicle_id = ?
        ");

        $stmt->bind_param("ii", $userId, $vehicleId);
        $stmt->execute();
        $stmt->close();

    } else {

        // Adicionar aos favoritos
        $stmt = $ligacao->prepare("
            INSERT INTO favorites (user_id, vehicle_id)
            VALUES (?, ?)
        ");

        $stmt->bind_param("ii", $userId, $vehicleId);
        $stmt->execute();
        $stmt->close();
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