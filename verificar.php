<?php
require_once "conexion.php";

$codigo = trim($_GET["codigo"] ?? "");

if ($codigo == "") {
    die("Código no recibido.");
}

$sql = "SELECT nombre, cedula, cantidad, estado_pago
        FROM entradas
        WHERE codigo = ?
        LIMIT 1";

$stmt = $conexion->prepare($sql);
$stmt->bind_param("s", $codigo);
$stmt->execute();

$resultado = $stmt->get_result();

if ($resultado->num_rows == 0) {
    die("Entrada no encontrada.");
}

$entrada = $resultado->fetch_assoc();

$estado = $entrada["estado_pago"] ?? "pendiente";

switch ($estado) {

    case "validado":
        $titulo = "Entrada Válida";
        $mensaje = "✓ Pago verificado correctamente";
        $clase = "validado";
        break;

    case "rechazado":
        $titulo = "Entrada Rechazada";
        $mensaje = "✗ Pago rechazado";
        $clase = "rechazado";
        break;

    default:
        $titulo = "Pago Pendiente";
        $mensaje = "⏳ Pendiente de revisión";
        $clase = "pendiente";
        break;
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<title>Verificación de Entrada</title>

<style>

body{
    font-family: Arial, sans-serif;
    background:#f1f1f1;
    padding:30px;
}

.card{
    max-width:500px;
    margin:auto;
    background:white;
    padding:30px;
    border-radius:15px;
    box-shadow:0 0 15px rgba(0,0,0,.15);
    text-align:center;
}

h1{
    margin-bottom:15px;
}

.validado{
    color:#0a8a0a;
    font-size:22px;
    font-weight:bold;
}

.pendiente{
    color:#d98c00;
    font-size:22px;
    font-weight:bold;
}

.rechazado{
    color:#c40000;
    font-size:22px;
    font-weight:bold;
}

.dato{
    margin-top:20px;
    font-size:18px;
}

.codigo{
    margin-top:20px;
    color:#555;
    font-size:14px;
}

</style>

</head>
<body>

<div class="card">

    <h1><?php echo $titulo; ?></h1>

    <p class="<?php echo $clase; ?>">
        <?php echo $mensaje; ?>
    </p>

    <div class="dato">
        <strong>Nombre:</strong><br>
        <?php echo htmlspecialchars($entrada["nombre"]); ?>
    </div>

    <div class="dato">
    <strong>Documento:</strong><br>
    <?php echo htmlspecialchars($entrada["cedula"]); ?>
</div>



<div class="dato">
    <strong>Cantidad de tickets adquiridos:</strong><br>
    <?php echo intval($entrada["cantidad"]); ?> ticket(s)
</div>


    <div class="codigo">
        Código: <?php echo htmlspecialchars($codigo); ?>
    </div>
   
    <div style="margin-top:25px;">

    <a href="index.html"
       style="
       background:#1b3c73;
       color:white;
       padding:12px 25px;
       text-decoration:none;
       border-radius:8px;
       margin-right:10px;
       display:inline-block;">
       Registrar otra entrada
    </a>

    <a href="admin.php"
   style="
   background:#c40000;
   color:white;
   padding:12px 25px;
   text-decoration:none;
   border-radius:8px;
   display:inline-block;">
   Salir
</a>

</div>

</div>

</body>
</html>