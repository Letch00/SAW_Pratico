<?php
// config/remember.php
require_once __DIR__ . "/database.php";

if (!isset($_SESSION["user_id"]) && isset($_COOKIE["remember_me"]) && is_string($_COOKIE["remember_me"])) {
    $parts = explode(":", $_COOKIE["remember_me"], 2);

    if (count($parts) === 2 && ctype_digit($parts[0]) && strlen($parts[1]) === 64) {
        $cookieUserId = (int) $parts[0];
        $cookieTokenHash = hash("sha256", $parts[1]);

        $stmt = $ligacao->prepare("
            SELECT id, name, role, photo, remember_token, remember_expiry
            FROM users
            WHERE id = ? AND is_active = 1
        ");
        $stmt->bind_param("i", $cookieUserId);
        $stmt->execute();
        $rememberUser = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (
            $rememberUser &&
            !empty($rememberUser["remember_token"]) &&
            hash_equals($rememberUser["remember_token"], $cookieTokenHash) &&
            strtotime($rememberUser["remember_expiry"]) > time()
        ) {
            session_regenerate_id(true);
            $_SESSION["user_id"] = (int) $rememberUser["id"];
            $_SESSION["name"] = $rememberUser["name"];
            $_SESSION["role"] = $rememberUser["role"];
            $_SESSION["photo_url"] = !empty($rememberUser["photo"])
                ? "/" . $rememberUser["photo"]
                : "";
            $_SESSION["ip"] = $_SERVER["REMOTE_ADDR"];
            $_SESSION["agent"] = $_SERVER["HTTP_USER_AGENT"] ?? "";
        } else {
            setcookie("remember_me", "", [
                "expires" => time() - 3600,
                "path" => "/",
                "httponly" => true,
                "samesite" => "Lax"
            ]);
        }
    }
}
