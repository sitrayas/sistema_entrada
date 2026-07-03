<?php

require_once "config.php";

$conexion = new mysqli(
    $db_host,
    $db_user,
    $db_pass,
    $db_name
);

if ($conexion->connect_error) {
    die("Error de conexión");
}

$conexion->set_charset("utf8mb4");