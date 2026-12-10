<?php
function registarLog($ligacao, $userId, $acao, $descricao)
{
    $stmt = $ligacao->prepare("
        INSERT INTO logs (user_id, action, description)
        VALUES (?, ?, ?)
    ");

    $stmt->bind_param("iss", $userId, $acao, $descricao);

    $stmt->execute();
    $stmt->close();
}
