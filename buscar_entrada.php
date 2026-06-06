<?php
header("Content-Type: application/json; charset=UTF-8");

require_once "conexion.php";

$buscar = trim($_GET["buscar"] ?? "");

if ($buscar == "") {
    echo json_encode([
        "estado" => "error",
        "mensaje" => "No se recibió dato de búsqueda"
    ]);
    exit;
}
$sql = "SELECT 
            codigo,
            nombre,
            cedula,
            tipo_entrada,
            cantidad,
            total,
            estado_pago
        FROM entradas
        WHERE codigo = ?
           OR cedula = ?
        ORDER BY fecha_registro DESC
        LIMIT 1";

$stmt = $conexion->prepare($sql);
$stmt->bind_param("ss", $buscar, $buscar);
$stmt->execute();

$resultado = $stmt->get_result();

if ($resultado->num_rows == 0) {
    echo json_encode([
        "estado" => "error",
        "mensaje" => "Entrada no encontrada"
    ]);
    exit;
}

$entrada = $resultado->fetch_assoc();

echo json_encode([
    "estado" => "ok",
    "codigo" => $entrada["codigo"],
    "nombre" => $entrada["nombre"],
    "cedula" => $entrada["cedula"],
    "tipo_entrada" => $entrada["tipo_entrada"],
    "cantidad" => $entrada["cantidad"],
    "total" => $entrada["total"],
    "estado_pago" => $entrada["estado_pago"]
]);

$stmt->close();
$conexion->close();
?>