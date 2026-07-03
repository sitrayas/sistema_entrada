<?php
header("Content-Type: application/json; charset=UTF-8");
require_once "conexion.php";

$nombre = trim($_POST["nombre"] ?? "");
$cedula = trim($_POST["cedula"] ?? "");
$telefono = trim($_POST["telefono"] ?? "");
$correo = trim($_POST["correo"] ?? "");
$cantidad = intval($_POST["cantidad"] ?? 1);
$total = floatval($_POST["total"] ?? 10);

if ($nombre == "" || $cedula == "" || $telefono == "" || $correo == "") {
    echo json_encode([
        "estado" => "error",
        "mensaje" => "Todos los campos son obligatorios"
    ]);
    exit;
}

if (!preg_match("/^[A-Za-zÁÉÍÓÚÜáéíóúüÑñ ]+$/u", $nombre)) {
    echo json_encode([
        "estado" => "error",
        "mensaje" => "Datos ingresados incorrectamente. El nombre debe contener únicamente letras y espacios."
    ]);
    exit;
}

if (!preg_match("/^[A-Za-z0-9]{5,20}$/", $cedula)) {
    echo json_encode([
        "estado" => "error",
        "mensaje" => "Documento ingresado incorrectamente. Ingrese una cédula ecuatoriana válida o un pasaporte válido."
    ]);
    exit;
}

if (!preg_match("/^[0-9]{10,13}$/", $telefono)) {
    echo json_encode([
        "estado" => "error",
        "mensaje" => "Número telefónico ingresado incorrectamente. Debe contener únicamente números, entre 10 y 13 dígitos."
    ]);
    exit;
}

if (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
    echo json_encode([
        "estado" => "error",
        "mensaje" => "Correo electrónico ingresado incorrectamente. Verifique el formato antes de continuar."
    ]);
    exit;
}

if ($cantidad < 1 || $cantidad > 10) {
    echo json_encode([
        "estado" => "error",
        "mensaje" => "Cantidad no permitida. Puede seleccionar entre 1 y 10 entradas por compra."
    ]);
    exit;
}

$total_correcto = $cantidad * 10;

if ($total != $total_correcto) {
    $total = $total_correcto;
}

$codigo = "ENT-" . time() . rand(100, 999);
$tipo = "Entrada Bodas de Roble";

$sqlExiste = "SELECT id, estado_pago 
              FROM entradas 
              WHERE cedula = ? 
              AND estado_pago != 'rechazado'
              LIMIT 1";

$stmtExiste = $conexion->prepare($sqlExiste);
$stmtExiste->bind_param("s", $cedula);
$stmtExiste->execute();
$resExiste = $stmtExiste->get_result();

if ($resExiste->num_rows > 0) {
    echo json_encode([
        "estado" => "error",
        "mensaje" => "Ya existe una compra registrada con esta cédula. Solo se permite una compra por persona."
    ]);
    exit;
}

$stmtExiste->close();

$sqlDisponibles = "SELECT COALESCE(SUM(cantidad), 0) AS vendidos
                   FROM entradas
                   WHERE estado_pago != 'rechazado'";

$resultadoDisponibles = $conexion->query($sqlDisponibles);
$filaDisponibles = $resultadoDisponibles->fetch_assoc();

$ticketsVendidos = intval($filaDisponibles["vendidos"]);
$ticketsDisponibles = 400 - $ticketsVendidos;

if ($cantidad > $ticketsDisponibles) {
    echo json_encode([
        "estado" => "error",
        "mensaje" => "No hay suficientes tickets disponibles. Solo quedan " . $ticketsDisponibles . " ticket(s)."
    ]);
    exit;
}

$sql = "INSERT INTO entradas
(codigo, nombre, cedula, telefono, correo, tipo_entrada, cantidad, total, estado_pago)
VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'pendiente')";

$stmt = $conexion->prepare($sql);

$stmt->bind_param(
    "ssssssid",
    $codigo,
    $nombre,
    $cedula,
    $telefono,
    $correo,
    $tipo,
    $cantidad,
    $total
);

if ($stmt->execute()) {
    echo json_encode([
        "estado" => "ok",
        "mensaje" => "Pre venta registrada correctamente",
        "codigo" => $codigo
    ]);
} else {
    echo json_encode([
        "estado" => "error",
        "mensaje" => "No se pudo registrar: " . $stmt->error
    ]);
}

$stmt->close();
$conexion->close();
?>