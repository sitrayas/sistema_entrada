<?php
header("Content-Type: application/json; charset=UTF-8");
require_once "conexion.php";

$cedula = trim($_GET["cedula"] ?? "");

if ($cedula == "") {
    echo json_encode([
        "estado" => "error",
        "mensaje" => "Ingrese una cédula"
    ]);
    exit;
}

$sql = "SELECT 
            codigo,
            nombre,
            cedula,
            cantidad,
            total,
            estado_pago,
            comprobante
        FROM entradas
        WHERE cedula = ?
        ORDER BY fecha_registro DESC
        LIMIT 1";

$stmt = $conexion->prepare($sql);
$stmt->bind_param("s", $cedula);
$stmt->execute();

$resultado = $stmt->get_result();

if ($resultado->num_rows == 0) {
    echo json_encode([
        "estado" => "error",
        "mensaje" => "No existe una compra registrada con esta cédula"
    ]);
    exit;
}

$compra = $resultado->fetch_assoc();

if (!empty($compra["comprobante"])) {
    echo json_encode([
        "estado" => "error",
        "mensaje" => "Esta compra ya tiene un comprobante subido"
    ]);
    exit;
}

echo json_encode([
    "estado" => "ok",
    "codigo" => $compra["codigo"],
    "nombre" => $compra["nombre"],
    "cedula" => $compra["cedula"],
    "cantidad" => $compra["cantidad"],
    "total" => $compra["total"],
    "estado_pago" => $compra["estado_pago"]
]);

$stmt->close();
$conexion->close();
?>