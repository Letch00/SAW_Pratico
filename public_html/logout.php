<?php
session_start();
require_once __DIR__ . "/../config/database.php";

if (isset($_SESSION["user_id"])) {
    $idUser = (int) $_SESSION["user_id"];
    $stmt = $ligacao->prepare("UPDATE users SET remember_token = NULL, remember_expiry = NULL WHERE id = ?");
    $stmt->bind_param("i", $idUser);
    $stmt->execute();
    $stmt->close();
}

// Apagar o cookie remember_me
if (isset($_COOKIE["remember_me"])) {
    setcookie("remember_me", "", [
        "expires"  => time() - 3600,
        "path"     => "/",
        "httponly" => true,
        "samesite" => "Lax"
    ]);
    unset($_COOKIE["remember_me"]);
}

session_unset();
session_destroy();

header("Location: login.php");
exit;
