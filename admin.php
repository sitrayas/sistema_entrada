<?php
session_start();

if (!isset($_SESSION["admin"]) || $_SESSION["admin"] !== true) {
    header("Location: login.php");
    exit;
}

require_once "conexion.php";

$rol = $_SESSION["rol"] ?? "admin";


if ($rol === "vendedor") {
    ?>
    <!DOCTYPE html>
    <html lang="es">
    <head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel de Venta Física</title>
    <link rel="stylesheet" href="style.css">
    </head>

    <body>

    <div class="contenedor">
        <section class="hero">
            <img src="imagenes/logo.png" class="logo-portada" alt="Logo institucional">
            <h1>Panel de Venta Física</h1>
            <h2>Bodas de Roble - 80 años</h2>
            <p class="subtitulo">Acceso autorizado para registro de ventas en efectivo.</p>
        </section>

        <div class="acciones">
            <button class="btn-dorado" onclick="location.href='venta_fisica.php'">
                💵 Registrar venta física
            </button>

            <button onclick="location.href='logout.php'">
                Cerrar sesión
            </button>
        </div>
    </div>

    </body>
    </html>
    <?php
    exit;
}






if ($rol === "control") {

    $sqlControl = "SELECT codigo, nombre, cedula, cantidad
                   FROM entradas
                   WHERE estado_pago = 'validado'
                   ORDER BY fecha_registro DESC";

    $resultadoControl = $conexion->query($sqlControl);
    ?>

    <!DOCTYPE html>
    <html lang="es">
    <head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel de Control de Ingreso</title>

    <style>
    body{
        font-family: Arial, sans-serif;
        background:#f1f1f1;
        padding:20px;
    }

    h1{
        text-align:center;
        color:#1b3c73;
    }

    .barra-superior{
        display:flex;
        justify-content:flex-end;
        gap:10px;
        margin-bottom:20px;
    }

    .btn{
        padding:12px 22px;
        color:white;
        text-decoration:none;
        border-radius:8px;
        font-weight:bold;
        display:inline-block;
        text-align:center;
    }

    .btn-qr{
        background:green;
        font-size:18px;
        margin-bottom:20px;
    }

    .btn-cerrar{
        background:#c40000;
    }

    table{
        width:100%;
        border-collapse:collapse;
        background:white;
    }

    th, td{
        border:1px solid #ccc;
        padding:10px;
        text-align:center;
        font-size:14px;
    }

    th{
        background:#1b3c73;
        color:white;
    }




    .btn-fisica{
    background:#12386b;
    padding:14px 35px;
    font-size:18px;
    font-weight:bold;
    border-radius:10px;
}

.btn-digital{
    background:#7c3aed;
    padding:14px 35px;
    font-size:18px;
    font-weight:bold;
    border-radius:10px;
}
.btn-fisica{
    background:#12386b;
    padding:14px 35px;
    font-size:18px;
    font-weight:bold;
    border-radius:10px;
}

.btn-digital{
    background:#7c3aed;
    padding:14px 35px;
    font-size:18px;
    font-weight:bold;
    border-radius:10px;
}

    @media(max-width:768px){
        .barra-superior{
            flex-direction:column;
        }

        .btn{
            width:100%;
        }

        table{
            display:block;
            overflow-x:auto;
            white-space:nowrap;
        }
        .btn-fisica,
.btn-digital{
    width:100%;
    text-align:center;
    padding:16px;
    font-size:17px;
    margin:15px 0;
}


.btn-fisica,
.btn-digital{
    width:100%;
    text-align:center;
    padding:16px;
    font-size:17px;
    margin:15px 0;
}
    }
    </style>
    </head>

    <body>

    <div class="barra-superior">
        <a href="logout.php" class="btn btn-cerrar">Cerrar sesión</a>
    </div>

    <h1>Panel de Control de Ingreso</h1>

   

<br><br>








    <table>
        <tr>
            <th>Código</th>
            <th>Documento</th>
            <th>Nombres</th>
            <th>Cantidad de tickets</th>
        </tr>

        <?php while($fila = $resultadoControl->fetch_assoc()): ?>
        <tr>
            <td><?php echo htmlspecialchars($fila["codigo"]); ?></td>
            <td><?php echo htmlspecialchars($fila["cedula"]); ?></td>
            <td><?php echo htmlspecialchars($fila["nombre"]); ?></td>
            <td><?php echo intval($fila["cantidad"]); ?></td>
        </tr>
        <?php endwhile; ?>
    </table>

    </body>
    </html>

    <?php
    exit;
}


$totalTickets = 400;

// Disponibles
$sql = "SELECT COALESCE(SUM(cantidad),0) total 
        FROM entradas
        WHERE estado_pago != 'rechazado'";
$res = $conexion->query($sql);
$vendidos = $res->fetch_assoc()['total'];

$disponibles = $totalTickets - $vendidos;

if ($disponibles < 0) {
    $disponibles = 0;
}

// Validados
$sql = "SELECT COALESCE(SUM(cantidad),0) total
        FROM entradas
        WHERE estado_pago='validado'";
$validados = $conexion->query($sql)->fetch_assoc()['total'];

// Pendientes SOLO si tienen número de transacción y comprobante
$sql = "SELECT COALESCE(SUM(cantidad),0) total
        FROM entradas
        WHERE estado_pago='pendiente'
        AND numero_transaccion IS NOT NULL
        AND numero_transaccion != ''
        AND comprobante IS NOT NULL
        AND comprobante != ''";
$pendientes = $conexion->query($sql)->fetch_assoc()['total'];

// Rechazados
$sql = "SELECT COALESCE(SUM(cantidad),0) total
        FROM entradas
        WHERE estado_pago='rechazado'";
$rechazados = $conexion->query($sql)->fetch_assoc()['total'];

$sql = "SELECT 
            codigo,
            nombre,
            cedula,
            telefono,
            cantidad,
            total,
            numero_transaccion,
            comprobante,
            estado_pago,
            fecha_registro
        FROM entradas
        ORDER BY fecha_registro DESC";

$resultado = $conexion->query($sql);
?>

<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Panel Administrador</title>

<style>

body{
    font-family: Arial, sans-serif;
    background:#f1f1f1;
    padding:20px;
}

h1{
    text-align:center;
    color:#1b3c73;
}

table{
    width:100%;
    border-collapse:collapse;
    background:white;
}

th, td{
    border:1px solid #ccc;
    padding:10px;
    text-align:center;
    font-size:14px;
}

th{
    background:#1b3c73;
    color:white;
}

img{
    max-width:120px;
    border-radius:8px;
}

.btn{
    padding:8px 12px;
    color:white;
    text-decoration:none;
    border-radius:6px;
    display:inline-block;
    margin:3px;
}

.barra-superior{
    display:flex;
    justify-content:flex-end;
    gap:10px;
    margin-bottom:20px;
}

.btn-cerrar{
    background:#c40000;
    padding:12px 22px;
    font-size:15px;
    font-weight:bold;
}

.btn-excel{
    background:#15803d;
    padding:12px 22px;
    font-size:15px;
    font-weight:bold;
}

.btn-qr{
    background:green;
    padding:14px 35px;
    font-size:18px;
    font-weight:bold;
    border-radius:10px;
}

.btn-fisica{
    background:#12386b;
    padding:14px 35px;
    font-size:18px;
    font-weight:bold;
    border-radius:10px;
}

.btn-digital{
    background:#7c3aed;
    padding:14px 35px;
    font-size:18px;
    font-weight:bold;
    border-radius:10px;
}

.aprobar{
    background:green;
}

.rechazar{
    background:#c40000;
}

.editar{
    background:#2563eb;
}

.imprimir{
    background:#0f766e;
}

.imprimir-deshabilitado{
    background:#9ca3af;
    cursor:not-allowed;
    opacity:.8;
}

.eliminar{
    background:#7f1d1d;
}

.estado-pendiente{
    color:#d88900;
    font-weight:bold;
}

.estado-validado{
    color:green;
    font-weight:bold;
}

.estado-rechazado{
    color:#c40000;
    font-weight:bold;
}

.estado-sin-comprobante{
    color:#6b7280;
    font-weight:bold;
}

.dashboard{
    display:grid;
    grid-template-columns:repeat(auto-fit,minmax(180px,1fr));
    gap:15px;
    margin-bottom:25px;
}

.card-dashboard{
    color:white;
    padding:20px;
    border-radius:15px;
    text-align:center;
    box-shadow:0 5px 15px rgba(0,0,0,.15);
}

.card-dashboard h2{
    margin:0;
    font-size:40px;
}

.card-dashboard p{
    margin-top:8px;
    font-size:15px;
}

.disponibles{
    background:linear-gradient(135deg,#12386b,#0a2344);
}

.validados{
    background:linear-gradient(135deg,#16a34a,#15803d);
}

.pendientes{
    background:linear-gradient(135deg,#d97706,#b45309);
}

.rechazados{
    background:linear-gradient(135deg,#dc2626,#991b1b);
}

.acciones-admin{
    display:grid;
    grid-template-columns:1fr 1fr;
    gap:6px;
    min-width:180px;
}

.btn-accion{
    padding:8px 6px;
    color:white;
    text-decoration:none;
    border-radius:8px;
    font-size:13px;
    font-weight:bold;
    display:block;
    text-align:center;
}

@media (max-width: 768px){

    body{
        padding:10px;
    }

    .barra-superior{
        justify-content:center;
        flex-direction:column;
    }

    .btn-cerrar,
    .btn-excel{
        width:100%;
        text-align:center;
        padding:14px;
    }

    h1{
        font-size:20px;
        margin:15px 0;
    }

    .dashboard{
        grid-template-columns:1fr !important;
        gap:12px;
    }

    .card-dashboard{
        padding:22px;
        border-radius:14px;
    }

    .card-dashboard h2{
        font-size:34px;
    }

    .btn-qr{
        width:100%;
        text-align:center;
        padding:16px;
        font-size:17px;
        margin:15px 0;
    }

    .btn-fisica,
.btn-digital{
    width:100%;
    text-align:center;
    padding:16px;
    font-size:17px;
    margin:15px 0;
}

    table{
        display:block;
        overflow-x:auto;
        white-space:nowrap;
        -webkit-overflow-scrolling:touch;
    }

    th, td{
        font-size:11px;
        padding:6px;
    }

    img{
        max-width:70px;
    }

    .acciones-admin{
        grid-template-columns:1fr;
        min-width:120px;
    }

    .btn-accion{
        font-size:11px;
        padding:7px;
    }


}
</style>
</head>

<body>

<div class="barra-superior">
    <a href="exportar_excel.php" class="btn btn-excel">
        📥 Descargar Excel
    </a>

    <a href="logout.php" class="btn btn-cerrar">
        Cerrar sesión
    </a>
</div>

<h1>Panel Administrador - Entradas</h1>

<div class="dashboard">

    <div class="card-dashboard disponibles">
        <h2><?= $disponibles ?></h2>
        <p>Tickets Disponibles</p>
    </div>

    <div class="card-dashboard validados">
        <h2><?= $validados ?></h2>
        <p>Validados</p>
    </div>

    <div class="card-dashboard pendientes">
        <h2><?= $pendientes ?></h2>
        <p>Pendientes con comprobante</p>
    </div>

    <div class="card-dashboard rechazados">
        <h2><?= $rechazados ?></h2>
        <p>Rechazados</p>
    </div>

</div>

<a href="escanear_qr.php" class="btn btn-qr">
    📷 Escanear QR
</a>

<a href="venta_fisica_admin.php" class="btn btn-fisica">
    💵 Venta física administrador
</a>

<a href="preventa_admin.php" class="btn btn-digital">
    🧾 Preventa digital manualx
</a>

<br><br>

<table>
<tr>
    <th>Nombre</th>
    <th>Cédula</th>
    <th>Teléfono</th>
    <th>Cantidad</th>
    <th>Total</th>
    <th>N° Transacción</th>
    <th>Comprobante</th>
    <th>Estado</th>
    <th>Fecha</th>
    <th>Acciones</th>
</tr>

<?php while($fila = $resultado->fetch_assoc()): ?>
<tr>
    <td><?php echo htmlspecialchars($fila["nombre"]); ?></td>
    <td><?php echo htmlspecialchars($fila["cedula"]); ?></td>
    <td><?php echo htmlspecialchars($fila["telefono"]); ?></td>

    <td><?php echo intval($fila["cantidad"]); ?></td>

    <td>$<?php echo number_format((float)$fila["total"], 2); ?></td>

    <td>
        <?php 
        echo !empty($fila["numero_transaccion"])
            ? htmlspecialchars($fila["numero_transaccion"])
            : "Sin registrar";
        ?>
    </td>

    <td>
        <?php if (!empty($fila["comprobante"])): ?>
            <a href="<?php echo htmlspecialchars($fila["comprobante"]); ?>" target="_blank">
                <img src="<?php echo htmlspecialchars($fila["comprobante"]); ?>">
            </a>
        <?php else: ?>
            Sin comprobante
        <?php endif; ?>
    </td>

    <td>
        <?php
        $estado = $fila["estado_pago"];

        if ($estado == "validado") {

            echo '<span class="estado-validado">Validado</span>';

        } elseif ($estado == "rechazado") {

            echo '<span class="estado-rechazado">Rechazado</span>';

        } elseif (
            !empty(trim($fila["numero_transaccion"])) &&
            !empty(trim($fila["comprobante"]))
        ) {

            echo '<span class="estado-pendiente">Pendiente revisión</span>';

        } else {

            echo '<span class="estado-sin-comprobante">Sin comprobante</span>';

        }
        ?>
    </td>

    <td><?php echo htmlspecialchars($fila["fecha_registro"]); ?></td>

    <td>
        <div class="acciones-admin">

            <a class="btn-accion aprobar"
               href="actualizar_estado.php?codigo=<?php echo urlencode($fila["codigo"]); ?>&estado=validado"
               onclick="return confirm(
'¿Aprobar esta compra?\n\n' +
'Nombre: <?php echo addslashes($fila["nombre"]); ?>\n' +
'Cédula: <?php echo addslashes($fila["cedula"]); ?>\n' +
'Cantidad: <?php echo intval($fila["cantidad"]); ?> ticket(s)\n\n' +
'El pago será marcado como VALIDADO.'
);">
               ✅ Aprobar
            </a>

            <a class="btn-accion rechazar"
               href="actualizar_estado.php?codigo=<?php echo urlencode($fila["codigo"]); ?>&estado=rechazado"
               onclick="return confirm(
'¿Rechazar esta compra?\n\n' +
'Nombre: <?php echo addslashes($fila["nombre"]); ?>\n' +
'Cédula: <?php echo addslashes($fila["cedula"]); ?>\n' +
'Cantidad: <?php echo intval($fila["cantidad"]); ?> ticket(s)\n\n' +
'El pago será marcado como RECHAZADO.'
);">
               ❌ Rechazar
            </a>

            

           
            <?php if ($fila["estado_pago"] === "validado"): ?>

  <a class="btn-accion imprimir"
   href="ver_ticket.php?codigo=<?php echo urlencode($fila["codigo"]); ?>"
   target="_blank">
   🎟️ Ver / Descargar Ticket
</a>

<a class="btn-accion editar"
   href="editar_compra.php?codigo=<?php echo urlencode($fila["codigo"]); ?>">
   ✏️ Editar datos
</a>


<?php else: ?>

    <span class="btn-accion imprimir-deshabilitado">
        🖨️ Solo validado
    </span>

<?php endif; ?>

        <!--    <a class="btn-accion eliminar"
               href="eliminar_compra.php?codigo=<?php echo urlencode($fila["codigo"]); ?>"
               onclick="return confirm(
'¿Eliminar esta compra?\n\n' +
'Nombre: <?php echo addslashes($fila["nombre"]); ?>\n' +
'Cédula: <?php echo addslashes($fila["cedula"]); ?>\n' +
'Cantidad: <?php echo intval($fila["cantidad"]); ?> ticket(s)\n' +
'Total: $<?php echo number_format($fila["total"],2); ?>\n\n' +
'Esta acción no se puede deshacer.'
);">
               🗑️ Eliminar
            </a> -->

        </div>
    </td>

</tr>
<?php endwhile; ?>

</table>

</body>
</html>