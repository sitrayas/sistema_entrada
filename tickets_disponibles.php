<?php
header("Content-Type: application/json; charset=UTF-8");
require_once "conexion.php";

$totalTickets = 400;

$sql = "SELECT COALESCE(SUM(cantidad), 0) AS vendidos
        FROM entradas
        WHERE estado_pago != 'rechazado'";

$resultado = $conexion->query($sql);
$fila = $resultado->fetch_assoc();

$vendidos = intval($fila["vendidos"]);
$disponibles = $totalTickets - $vendidos;

if ($disponibles < 0) {
    $disponibles = 0;
}

echo json_encode([
    "estado" => "ok",
    "total" => $totalTickets,
    "vendidos" => $vendidos,
    "disponibles" => $disponibles
]);

$conexion->close();
?>