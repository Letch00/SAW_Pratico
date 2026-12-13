<?php
function registarLog($ligacao, $userId, $acao, $descricao)
{
    $query = $ligacao->prepare("
        INSERT INTO logs (user_id, action, description)
        VALUES (?, ?, ?)
    ");

    $query->bind_param("iss", $userId, $acao, $descricao);

    $query->execute();
    $query->close();
}
