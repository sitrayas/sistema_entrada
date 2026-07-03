<?php
session_start();

if (
    !isset($_SESSION["admin"]) ||
    $_SESSION["admin"] !== true ||
    ($_SESSION["rol"] ?? "") !== "admin"
) {
    header("Location: login.php");
    exit;
}

require_once "conexion.php";

$totalTickets = 400;

/* RESUMEN GENERAL */

// Vendidos o reservados, sin contar rechazados
$sql = "SELECT COALESCE(SUM(cantidad),0) total
        FROM entradas
        WHERE estado_pago != 'rechazado'";
$vendidos = intval($conexion->query($sql)->fetch_assoc()["total"]);

$disponibles = $totalTickets - $vendidos;
if ($disponibles < 0) {
    $disponibles = 0;
}

// Validados
$sql = "SELECT COALESCE(SUM(cantidad),0) total
        FROM entradas
        WHERE estado_pago = 'validado'";
$validados = intval($conexion->query($sql)->fetch_assoc()["total"]);

// Pendientes con comprobante
$sql = "SELECT COALESCE(SUM(cantidad),0) total
        FROM entradas
        WHERE estado_pago = 'pendiente'
        AND numero_transaccion IS NOT NULL
        AND numero_transaccion != ''
        AND comprobante IS NOT NULL
        AND comprobante != ''";
$pendientes = intval($conexion->query($sql)->fetch_assoc()["total"]);

// Rechazados
$sql = "SELECT COALESCE(SUM(cantidad),0) total
        FROM entradas
        WHERE estado_pago = 'rechazado'";
$rechazados = intval($conexion->query($sql)->fetch_assoc()["total"]);

// Ganancia validada
$sql = "SELECT COALESCE(SUM(total),0) total
        FROM entradas
        WHERE estado_pago = 'validado'";
$gananciaValidada = floatval($conexion->query($sql)->fetch_assoc()["total"]);

// Ganancia estimada: todo lo que no está rechazado
$sql = "SELECT COALESCE(SUM(total),0) total
        FROM entradas
        WHERE estado_pago != 'rechazado'";
$gananciaEstimada = floatval($conexion->query($sql)->fetch_assoc()["total"]);

/* DETALLE DE COMPRAS */

$sql = "SELECT 
            codigo,
            nombre,
            cedula,
            telefono,
            correo,
            cantidad,
            total,
            numero_transaccion,
            estado_pago,
            fecha_registro
        FROM entradas
        ORDER BY fecha_registro DESC";

$resultado = $conexion->query($sql);

$nombreArchivo = "reporte_entradas_bodas_roble_" . date("Y-m-d_H-i-s") . ".xls";

header("Content-Type: application/vnd.ms-excel; charset=UTF-8");
header("Content-Disposition: attachment; filename=\"$nombreArchivo\"");
header("Pragma: no-cache");
header("Expires: 0");

// BOM para que Excel respete tildes y ñ
echo "\xEF\xBB\xBF";
?>

<table border="1">
    <tr>
        <th colspan="2" style="background:#12386b; color:white; font-size:18px;">
            REPORTE GENERAL DE ENTRADAS - BODAS DE ROBLE 80 AÑOS
        </th>
    </tr>

    <tr>
        <td><strong>Fecha de generación</strong></td>
        <td><?php echo date("d/m/Y H:i:s"); ?></td>
    </tr>

    <tr>
        <td><strong>Total de tickets disponibles para el evento</strong></td>
        <td><?php echo $totalTickets; ?></td>
    </tr>

    <tr>
        <td><strong>Tickets vendidos / reservados</strong></td>
        <td><?php echo $vendidos; ?></td>
    </tr>

    <tr>
        <td><strong>Tickets disponibles</strong></td>
        <td><?php echo $disponibles; ?></td>
    </tr>

    <tr>
        <td><strong>Tickets validados</strong></td>
        <td><?php echo $validados; ?></td>
    </tr>

    <tr>
        <td><strong>Tickets pendientes con comprobante</strong></td>
        <td><?php echo $pendientes; ?></td>
    </tr>

    <tr>
        <td><strong>Tickets rechazados</strong></td>
        <td><?php echo $rechazados; ?></td>
    </tr>

    <tr>
        <td><strong>Ganancia validada</strong></td>
        <td>$<?php echo number_format($gananciaValidada, 2); ?></td>
    </tr>

    <tr>
        <td><strong>Ganancia estimada</strong></td>
        <td>$<?php echo number_format($gananciaEstimada, 2); ?></td>
    </tr>
</table>

<br><br>

<table border="1">
    <tr style="background:#12386b; color:white;">
        <th>Código</th>
        <th>Nombre</th>
        <th>Documento</th>
        <th>Teléfono</th>
        <th>Correo</th>
        <th>Cantidad</th>
        <th>Total</th>
        <th>N° Transacción</th>
        <th>Estado</th>
        <th>Fecha de registro</th>
    </tr>

    <?php while ($fila = $resultado->fetch_assoc()): ?>
    <tr>
        <td><?php echo htmlspecialchars($fila["codigo"]); ?></td>
        <td><?php echo htmlspecialchars($fila["nombre"]); ?></td>
        <td><?php echo htmlspecialchars($fila["cedula"]); ?></td>
        <td><?php echo htmlspecialchars($fila["telefono"]); ?></td>
        <td><?php echo htmlspecialchars($fila["correo"]); ?></td>
        <td><?php echo intval($fila["cantidad"]); ?></td>
        <td>$<?php echo number_format((float)$fila["total"], 2); ?></td>
        <td>
            <?php 
            echo !empty($fila["numero_transaccion"])
                ? htmlspecialchars($fila["numero_transaccion"])
                : "Sin registrar";
            ?>
        </td>
        <td><?php echo htmlspecialchars($fila["estado_pago"]); ?></td>
        <td><?php echo htmlspecialchars($fila["fecha_registro"]); ?></td>
    </tr>
    <?php endwhile; ?>
</table>