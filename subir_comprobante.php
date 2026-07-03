<?php
header("Content-Type: application/json; charset=UTF-8");
require_once "conexion.php";

$codigo = trim($_POST["codigo"] ?? "");
$numero_transaccion = trim($_POST["numero_transaccion"] ?? "");

if ($codigo == "" || $numero_transaccion == "") {
    echo json_encode([
        "estado" => "error",
        "mensaje" => "Datos incompletos"
    ]);
    exit;
}

if (!isset($_FILES["comprobante"]) || $_FILES["comprobante"]["error"] !== UPLOAD_ERR_OK) {
    echo json_encode([
        "estado" => "error",
        "mensaje" => "Debe subir la foto del comprobante"
    ]);
    exit;
}

$carpeta = "comprobantes/";

if (!is_dir($carpeta)) {
    mkdir($carpeta, 0755, true);
}

$nombreOriginal = $_FILES["comprobante"]["name"];
$extension = strtolower(pathinfo($nombreOriginal, PATHINFO_EXTENSION));

$permitidas = ["jpg", "jpeg", "png", "webp"];

$finfo = finfo_open(FILEINFO_MIME_TYPE);
$mime = finfo_file($finfo, $_FILES["comprobante"]["tmp_name"]);
finfo_close($finfo);

$mimesPermitidos = [
    "image/jpeg",
    "image/png",
    "image/webp"
];

if (!in_array($extension, $permitidas) || !in_array($mime, $mimesPermitidos)) {
    echo json_encode([
        "estado" => "error",
        "mensaje" => "Solo se permiten imágenes JPG, PNG o WEBP válidas"
    ]);
    exit;
}

$nombreArchivo = $codigo . "_" . time() . "." . $extension;
$rutaDestino = $carpeta . $nombreArchivo;

if (!move_uploaded_file($_FILES["comprobante"]["tmp_name"], $rutaDestino)) {
    echo json_encode([
        "estado" => "error",
        "mensaje" => "No se pudo guardar el comprobante"
    ]);
    exit;
}

$sql = "UPDATE entradas
        SET numero_transaccion = ?,
            comprobante = ?,
            estado_pago = 'pendiente'
        WHERE codigo = ?";

$stmt = $conexion->prepare($sql);
$stmt->bind_param("sss", $numero_transaccion, $rutaDestino, $codigo);

if ($stmt->execute()) {
    echo json_encode([
        "estado" => "ok",
        "mensaje" => "Comprobante subido correctamente"
    ]);
} else {
    echo json_encode([
        "estado" => "error",
        "mensaje" => "No se pudo actualizar: " . $stmt->error
    ]);
}

$stmt->close();
$conexion->close();
?>