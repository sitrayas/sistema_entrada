<?php
session_start();

header("Content-Type: application/json; charset=UTF-8");

if (
    !isset($_SESSION["admin"]) ||
    $_SESSION["admin"] !== true ||
    ($_SESSION["rol"] ?? "") !== "admin"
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
$cantidad = intval($_POST["cantidad"] ?? 0);

$precio = 10;
$totalTickets = 400;

if (
    $nombre === "" ||
    $cedula === "" ||
    $telefono === ""
) {
    echo json_encode([
        "estado" => "error",
        "mensaje" => "Complete todos los datos del comprador."
    ]);
    exit;
}

if (
    !preg_match(
        "/^[A-Za-zÁÉÍÓÚÜáéíóúüÑñ ]+$/u",
        $nombre
    )
) {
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

if ($cantidad < 1) {
    echo json_encode([
        "estado" => "error",
        "mensaje" => "Ingrese una cantidad válida mayor a cero."
    ]);
    exit;
}

/*
 * Impedir que exista otra compra activa con el mismo documento.
 */
$sqlExiste = "SELECT id
              FROM entradas
              WHERE cedula = ?
              AND estado_pago != 'rechazado'
              LIMIT 1";

$stmtExiste = $conexion->prepare($sqlExiste);
$stmtExiste->bind_param("s", $cedula);
$stmtExiste->execute();

$resultadoExiste = $stmtExiste->get_result();

if ($resultadoExiste->num_rows > 0) {
    echo json_encode([
        "estado" => "error",
        "mensaje" => "Ya existe una compra activa registrada con este documento."
    ]);

    $stmtExiste->close();
    $conexion->close();
    exit;
}

$stmtExiste->close();

/*
 * Verificar la cantidad disponible nuevamente.
 */


$total = $cantidad * $precio;

$codigo =
    "ENT-" .
    date("YmdHis") .
    "-" .
    strtoupper(bin2hex(random_bytes(2)));

$tipoEntrada = "Entrada Bodas de Roble";
$correo = "venta-fisica@uepsantisimoscorazones.com";

$usuarioAdmin =
    $_SESSION["admin_usuario"] ?? "administrador";

$numeroTransaccion =
    "EFECTIVO-ADMIN-" .
    date("Ymd-His") .
    "-" .
    $usuarioAdmin;

$sqlInsertar = "INSERT INTO entradas
(
    codigo,
    nombre,
    cedula,
    telefono,
    correo,
    tipo_entrada,
    cantidad,
    total,
    numero_transaccion,
    comprobante,
    estado_pago
)
VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NULL, 'validado')";

$stmtInsertar = $conexion->prepare($sqlInsertar);

$stmtInsertar->bind_param(
    "ssssssids",
    $codigo,
    $nombre,
    $cedula,
    $telefono,
    $correo,
    $tipoEntrada,
    $cantidad,
    $total,
    $numeroTransaccion
);

if ($stmtInsertar->execute()) {
    echo json_encode([
        "estado" => "ok",
        "mensaje" => "Venta física registrada correctamente.",
        "codigo" => $codigo,
        "nombre" => $nombre,
        "cantidad" => $cantidad,
        "total" => $total,
     "disponibles_restantes" => null
    ]);
} else {
    echo json_encode([
        "estado" => "error",
        "mensaje" =>
            "No se pudo registrar la venta: " .
            $stmtInsertar->error
    ]);
}

$stmtInsertar->close();
$conexion->close();
?>