<?php
$host = "localhost";
$usuario = "root";
$password = "0706033370!";
$base_datos = "entrada_boda";

$conexion = new mysqli($host, $usuario, $password, $base_datos);

if ($conexion->connect_error) {
    echo json_encode([
        "estado" => "error",
        "mensaje" => "Error de conexión: " . $conexion->connect_error
    ]);
    exit;
}

$conexion->set_charset("utf8mb4");
?>