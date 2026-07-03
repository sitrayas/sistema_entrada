<?php
session_start();

header("Content-Type: application/json; charset=UTF-8");

if (
    !isset($_SESSION["admin"]) ||
    $_SESSION["admin"] !== true ||
    !in_array(($_SESSION["rol"] ?? ""), ["admin", "vendedor"])
) {
    echo json_encode([
        "estado" => "error",
        "mensaje" => "Acceso no autorizado."
    ]);
    exit;
}

require_once "conexion.php";

$nombre = trim($_POST["nombre"] ?? "");
$cedula = trim($_POST["cedula"] ?? "");
$telefono = trim($_POST["telefono"] ?? "");
$cantidad = intval($_POST["cantidad"] ?? 1);
$total = floatval($_POST["total"] ?? 10);

$precio = 10;
$totalTickets = 400;

$rolUsuario = $_SESSION["rol"] ?? "";

// Admin puede vender hasta 400.
// Vendedor físico se mantiene limitado a 50.
$maxFisico = ($rolUsuario === "admin") ? $totalTickets : 50;

if ($nombre == "" || $cedula == "" || $telefono == "") {
    echo json_encode([
        "estado" => "error",
        "mensaje" => "Complete todos los datos del comprador."
    ]);
    exit;
}

if (!preg_match("/^[A-Za-zÁÉÍÓÚÜáéíóúüÑñ ]+$/u", $nombre)) {
    echo json_encode([
        "estado" => "error",
        "mensaje" => "El nombre debe contener únicamente letras y espacios."
    ]);
    exit;
}

if (!preg_match("/^[A-Za-z0-9]{5,20}$/", $cedula)) {
    echo json_encode([
        "estado" => "error",
        "mensaje" => "Ingrese una cédula o pasaporte válido."
    ]);
    exit;
}

if (!preg_match("/^[0-9]{7,13}$/", $telefono)) {
    echo json_encode([
        "estado" => "error",
        "mensaje" => "Ingrese un número telefónico válido."
    ]);
    exit;
}

if ($cantidad < 1 || $cantidad > $maxFisico) {
    echo json_encode([
        "estado" => "error",
        "mensaje" => "La cantidad permitida para venta física es de 1 a " . $maxFisico . " entradas."
    ]);
    exit;
}

$totalCorrecto = $cantidad * $precio;

if ($total != $totalCorrecto) {
    $total = $totalCorrecto;
}

/*
  Validar que no exista otra compra activa con el mismo documento.
  Si deseas permitir varias compras físicas con la misma cédula,
  elimina este bloque.
*/
$sqlExiste = "SELECT id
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
        "mensaje" => "Ya existe una compra registrada con este documento."
    ]);
    exit;
}

$stmtExiste->close();

/* Verificar disponibilidad */

$sqlDisponibles = "SELECT COALESCE(SUM(cantidad), 0) AS vendidos
                   FROM entradas
                   WHERE estado_pago != 'rechazado'";

$resultadoDisponibles = $conexion->query($sqlDisponibles);
$filaDisponibles = $resultadoDisponibles->fetch_assoc();

$ticketsVendidos = intval($filaDisponibles["vendidos"]);
$ticketsDisponibles = $totalTickets - $ticketsVendidos;

if ($cantidad > $ticketsDisponibles) {
    echo json_encode([
        "estado" => "error",
        "mensaje" => "No hay suficientes entradas disponibles. Solo quedan " . $ticketsDisponibles . " entrada(s)."
    ]);
    exit;
}

/* Registrar venta física */

$codigo = "ENT-" . time() . rand(100, 999);
$tipo = "Entrada Bodas de Roble";
$correo = "venta-fisica@uepsantisimoscorazones.com";
$vendedor = $_SESSION["admin_usuario"] ?? "vendedor";
$numeroTransaccion = "EFECTIVO-" . date("Ymd-His") . "-" . $vendedor;

$sql = "INSERT INTO entradas
(codigo, nombre, cedula, telefono, correo, tipo_entrada, cantidad, total, numero_transaccion, comprobante, estado_pago)
VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NULL, 'validado')";

$stmt = $conexion->prepare($sql);

$stmt->bind_param(
    "ssssssids",
    $codigo,
    $nombre,
    $cedula,
    $telefono,
    $correo,
    $tipo,
    $cantidad,
    $total,
    $numeroTransaccion
);

if ($stmt->execute()) {
    echo json_encode([
        "estado" => "ok",
        "mensaje" => "Venta física registrada correctamente.",
        "codigo" => $codigo
    ]);
} else {
    echo json_encode([
        "estado" => "error",
        "mensaje" => "No se pudo registrar la venta física: " . $stmt->error
    ]);
}

$stmt->close();
$conexion->close();
?>