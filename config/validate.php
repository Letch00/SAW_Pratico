<?php

// Lê um campo como texto (sem espaços nas pontas).
// Devolve "" se o campo não existir ou não for texto (ex.: email[]=x)
function lerTexto($tipo, $campo)
{
    $valor = filter_input($tipo, $campo, FILTER_UNSAFE_RAW);
    return is_string($valor) ? trim($valor) : "";
}

// Igual, mas sem trim: para passwords e tokens
function lerBruto($tipo, $campo)
{
    $valor = filter_input($tipo, $campo, FILTER_UNSAFE_RAW);
    return is_string($valor) ? $valor : "";
}

// Sanitiza o email (remove caracteres que não podem existir num email)
function lerEmail($tipo, $campo)
{
    $valor = filter_input($tipo, $campo, FILTER_SANITIZE_EMAIL);
    return is_string($valor) ? trim($valor) : "";
}

// Inteiro dentro de um intervalo. Devolve null se for inválido
function lerInteiro($tipo, $campo, $min, $max)
{
    $valor = filter_input($tipo, $campo, FILTER_VALIDATE_INT, [
        "options" => ["min_range" => $min, "max_range" => $max]
    ]);
    return ($valor === false || $valor === null) ? null : $valor;
}

function emailValido($email)
{
    return $email !== "" && strlen($email) <= 100
        && filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

function nomeValido($nome)
{
    return preg_match("/^[\p{L} '\-]{2,100}$/u", $nome) === 1;
}

function tokenValido($token)
{
    return preg_match('/^[a-f0-9]{64}$/', $token) === 1;
}

function validarPassword($password)
{
    if (strlen($password) < 8 || strlen($password) > 72) {
        return "A password deve ter entre 8 e 72 caracteres.";
    }
    if (!preg_match("/[a-z]/", $password) || !preg_match("/[A-Z]/", $password) || !preg_match("/[0-9]/", $password)) {
        return "A password deve ter letras maiúsculas, minúsculas e números.";
    }
    return "";
}