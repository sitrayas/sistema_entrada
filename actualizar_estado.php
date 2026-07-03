<?php

session_start();

if (
    !isset($_SESSION["admin"]) ||
    $_SESSION["admin"] !== true ||
    ($_SESSION["rol"] ?? "") !== "admin"
) {
    die("Acceso no autorizado.");
}

require_once "conexion.php";

$codigo = trim($_GET["codigo"] ?? "");
$estado = trim($_GET["estado"] ?? "");

if ($codigo == "" || !in_array($estado, ["validado", "rechazado"])) {
    die("Datos inválidos.");
}

$sql = "UPDATE entradas SET estado_pago = ? WHERE codigo = ?";
$stmt = $conexion->prepare($sql);
$stmt->bind_param("ss", $estado, $codigo);

if ($stmt->execute()) {
    header("Location: admin.php");
    exit;
} else {
    echo "Error al actualizar: " . $stmt->error;
}
?>