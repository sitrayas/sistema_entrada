<?php
session_start();

if (!isset($_SESSION["admin"]) || $_SESSION["admin"] !== true) {
    header("Location: login.php");
    exit;
}

require_once "conexion.php";

$codigo = trim($_GET["codigo"] ?? "");

$titulo = "";
$mensaje = "";
$clase = "";
$entrada = null;

if ($codigo == "") {
    $titulo = "Código no recibido";
    $mensaje = "No se recibió un código válido para validar el ingreso.";
    $clase = "rechazado";
} else {

    $conexion->begin_transaction();

    try {
        $sql = "SELECT 
                    codigo,
                    nombre,
                    cedula,
                    cantidad,
                    estado_pago,
                    ingreso_registrado,
                    fecha_ingreso
                FROM entradas
                WHERE codigo = ?
                LIMIT 1
                FOR UPDATE";

        $stmt = $conexion->prepare($sql);
        $stmt->bind_param("s", $codigo);
        $stmt->execute();

        $resultado = $stmt->get_result();

        if ($resultado->num_rows == 0) {
            $titulo = "Entrada no encontrada";
            $mensaje = "El código escaneado no corresponde a una entrada registrada en el sistema.";
            $clase = "rechazado";
            $conexion->rollback();

        } else {
            $entrada = $resultado->fetch_assoc();

            if ($entrada["estado_pago"] !== "validado") {
                $titulo = "Ingreso no autorizado";
                $mensaje = "Esta entrada no puede ser utilizada porque el pago no se encuentra validado.";
                $clase = "pendiente";
                $conexion->rollback();

            } elseif (intval($entrada["ingreso_registrado"]) === 1) {
                $titulo = "Ticket ya utilizado";
                $mensaje = "Este código ya fue escaneado y registrado como ingreso al evento. No se debe permitir un nuevo ingreso con este mismo QR.";
                $clase = "rechazado";
                $conexion->rollback();

            } else {
                $usuarioAdmin = $_SESSION["admin_usuario"] ?? "Administrador";

                $sqlUpdate = "UPDATE entradas
                              SET ingreso_registrado = 1,
                                  fecha_ingreso = NOW(),
                                  usuario_ingreso = ?
                              WHERE codigo = ?";

                $stmtUpdate = $conexion->prepare($sqlUpdate);
                $stmtUpdate->bind_param("ss", $usuarioAdmin, $codigo);
                $stmtUpdate->execute();

                $conexion->commit();

                $titulo = "Ingreso autorizado";
                $mensaje = "Entrada validada correctamente. Permitir el ingreso de la cantidad de personas indicadas.";
                $clase = "validado";

                $entrada["ingreso_registrado"] = 1;
                $entrada["fecha_ingreso"] = date("Y-m-d H:i:s");
            }
        }

    } catch (Exception $e) {
        $conexion->rollback();

        $titulo = "Error del sistema";
        $mensaje = "No se pudo validar el ingreso. Intente nuevamente.";
        $clase = "rechazado";
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Validación de Ingreso</title>

<style>
:root{
    --azul:#12386b;
    --azul-oscuro:#0a2344;
    --dorado:#c89b3c;
    --verde:#16803c;
    --rojo:#c62828;
    --naranja:#d88900;
    --fondo:#eef3f9;
    --texto:#1f2937;
}

*{
    box-sizing:border-box;
}

body{
    margin:0;
    font-family:Arial, Helvetica, sans-serif;
    background:
        radial-gradient(circle at top left, rgba(200,155,60,.20), transparent 32%),
        linear-gradient(135deg, #f7f9fc 0%, var(--fondo) 100%);
    min-height:100vh;
    display:flex;
    align-items:center;
    justify-content:center;
    padding:24px;
    color:var(--texto);
}

.card{
    width:100%;
    max-width:540px;
    background:white;
    padding:32px;
    border-radius:24px;
    box-shadow:0 20px 60px rgba(18,56,107,.18);
    text-align:center;
    border:1px solid #d8e0ea;
}

.logo{
    width:95px;
    height:95px;
    object-fit:contain;
    background:white;
    border-radius:50%;
    padding:10px;
    box-shadow:0 8px 25px rgba(0,0,0,.15);
    margin-bottom:15px;
}

h1{
    color:var(--azul);
    margin:10px 0 15px;
    font-size:30px;
}

.estado{
    display:inline-block;
    padding:12px 18px;
    border-radius:999px;
    font-size:20px;
    font-weight:bold;
    margin:10px 0 22px;
}

.validado{
    color:var(--verde);
    background:#eaf8ef;
}

.pendiente{
    color:var(--naranja);
    background:#fff7e6;
}

.rechazado{
    color:var(--rojo);
    background:#fdecec;
}

.dato{
    background:#f8fafc;
    border:1px solid #edf1f6;
    border-radius:16px;
    padding:14px;
    margin-top:12px;
    text-align:left;
    font-size:17px;
}

.dato strong{
    color:var(--azul);
    display:block;
    margin-bottom:4px;
}

.cantidad{
    margin-top:18px;
    padding:20px;
    border-radius:18px;
    background:#fff8e8;
    border-left:5px solid var(--dorado);
    font-size:24px;
    font-weight:bold;
    color:#7a520e;
}

.codigo{
    margin-top:18px;
    color:#555;
    font-size:14px;
    word-break:break-word;
}

.acciones{
    display:grid;
    grid-template-columns:1fr 1fr;
    gap:12px;
    margin-top:26px;
}

.btn{
    display:block;
    padding:13px 18px;
    border-radius:12px;
    text-decoration:none;
    color:white;
    font-weight:bold;
    text-align:center;
}

.btn-azul{
    background:linear-gradient(135deg, var(--azul), var(--azul-oscuro));
}

.btn-rojo{
    background:#c40000;
}

@media(max-width:520px){
    .card{
        padding:24px 18px;
    }

    h1{
        font-size:25px;
    }

    .estado{
        font-size:17px;
    }

    .acciones{
        grid-template-columns:1fr;
    }
}
</style>

</head>
<body>

<div class="card">

    <img src="/entrada/imagenes/logo.png" class="logo" alt="Logo institucional">

    <h1><?php echo htmlspecialchars($titulo); ?></h1>

    <p class="estado <?php echo htmlspecialchars($clase); ?>">
        <?php echo htmlspecialchars($mensaje); ?>
    </p>

    <?php if ($entrada): ?>

        <div class="dato">
            <strong>Nombre</strong>
            <?php echo htmlspecialchars($entrada["nombre"]); ?>
        </div>

        <div class="dato">
            <strong>Documento</strong>
            <?php echo htmlspecialchars($entrada["cedula"]); ?>
        </div>

        <div class="cantidad">
            Tickets adquiridos: <?php echo intval($entrada["cantidad"]); ?>
        </div>

        <?php if (!empty($entrada["fecha_ingreso"])): ?>
            <div class="dato">
                <strong>Fecha de ingreso registrada</strong>
                <?php echo htmlspecialchars($entrada["fecha_ingreso"]); ?>
            </div>
        <?php endif; ?>

    <?php endif; ?>

    <?php if ($codigo != ""): ?>
        <div class="codigo">
            Código: <?php echo htmlspecialchars($codigo); ?>
        </div>
    <?php endif; ?>

    <div class="acciones">
        <a href="escanear_qr.php" class="btn btn-azul">
            Escanear otro QR
        </a>

        <a href="admin.php" class="btn btn-rojo">
            Volver al panel
        </a>
    </div>

</div>

</body>
</html>