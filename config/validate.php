<?php

// Lê e sanitiza campos de texto
function readText($type, $field)
{
    $text = filter_input($type, $field, FILTER_UNSAFE_RAW);

    if (!is_string($text)) {
        return "";
    }

    // Remove etiquetas HTML e caracteres de controlo
    $value = strip_tags($text);
    $value = preg_replace('/[\x00-\x1F\x7F]/u', '', $value);

    return trim($value);
}

// Lê emails e remove caracteres que não pertencem ao formato de email
function readEmail($type, $field)
{
    $value = filter_input($type, $field, FILTER_SANITIZE_EMAIL);

    return is_string($value) ? trim($value) : "";
}

// Lê valores sem os alterar
// Utilizado para passwords, tokens e CSRF
function readRaw($type, $field)
{
    $value = filter_input($type, $field, FILTER_UNSAFE_RAW);

    return is_string($value) ? $value : "";
}

// Valida um número inteiro dentro de um intervalo
function readInteger($type, $field, $min, $max)
{
    $value = filter_input($type, $field, FILTER_VALIDATE_INT, [
        "options" => [
            "min_range" => $min,
            "max_range" => $max
        ]
    ]);

    return ($value === false || $value === null) ? null : $value;
}

// Valida o email
function validEmail($email)
{
    return $email !== "" && strlen($email) <= 100
        && filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

// Valida o nome
function validName($name)
{
    return preg_match("/^[\p{L} '\-]{2,100}$/u", $name) === 1;
}

// Valida o token
function validToken($token)
{
    return preg_match('/^[a-f0-9]{64}$/', $token) === 1;
}

// Valida a password
function validPassword($password)
{
    if (strlen($password) < 8 || strlen($password) > 72) {
        return "A password deve ter entre 8 e 72 caracteres.";
    }

    if (
        !preg_match("/[a-z]/", $password) ||
        !preg_match("/[A-Z]/", $password) ||
        !preg_match("/[0-9]/", $password)
    ) {
        return "A password deve ter letras maiúsculas, minúsculas e números.";
    }

    return "";
}
