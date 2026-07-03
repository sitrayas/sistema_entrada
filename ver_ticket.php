<?php
session_start();

if (!isset($_SESSION["admin"]) || $_SESSION["admin"] !== true) {
    header("Location: login.php");
    exit;
}

require_once "conexion.php";

$codigo = trim($_GET["codigo"] ?? "");

if ($codigo == "") {
    die("Código no recibido.");
}

$sql = "SELECT 
            codigo,
            nombre,
            cedula,
            telefono,
            tipo_entrada,
            cantidad,
            total,
            estado_pago,
            fecha_registro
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

if ($entrada["estado_pago"] !== "validado") {
    die("Esta entrada aún no está validada. No se puede generar el ticket.");
}

$protocolo = (!empty($_SERVER["HTTPS"]) && $_SERVER["HTTPS"] !== "off") ? "https://" : "http://";
$dominio = $_SERVER["HTTP_HOST"];

$urlQR = $protocolo . $dominio . "/verificar.php?codigo=" . urlencode($entrada["codigo"]);
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<title>Ver Ticket</title>

<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/html2canvas@1.4.1/dist/html2canvas.min.js"></script>

<style>
:root{
    --azul:#12386b;
    --azul-oscuro:#0a2344;
    --dorado:#c89b3c;
    --rojo:#c62828;
}

body{
    margin:0;
    font-family:Arial, Helvetica, sans-serif;
    background:#eef3f9;
    padding:20px;
}

.ticket-oficial{
    max-width:430px;
    margin:0 auto;
    background:white;
    border-radius:26px;
    overflow:hidden;
    text-align:center;
    border:1px solid #e4d2a3;
    box-shadow:0 20px 50px rgba(0,0,0,.14);
}

.ticket-header{
    background:linear-gradient(135deg, var(--azul-oscuro), var(--azul));
    color:white;
    padding:24px 20px 18px;
}

.ticket-logo{
    width:96px;
    height:96px;
    object-fit:contain;
    background:white;
    border-radius:50%;
    padding:9px;
    margin-bottom:10px;
}

.ticket-header h1{
    margin:6px 0 0;
    font-size:28px;
    letter-spacing:1px;
}

.ticket-header h2{
    margin:3px 0 0;
    color:#f7d98b;
    font-size:20px;
}

.ticket-header p{
    margin:8px 0 0;
}

.ticket-body{
    padding:22px;
    background:white;
}

.ticket-sub{
    color:var(--azul);
    font-weight:bold;
    margin:0 0 10px;
}

.ticket-meta{
    background:#f8fafc;
    border:1px solid #edf1f6;
    border-radius:16px;
    padding:12px;
    margin:14px 0;
    text-align:left;
    font-size:15px;
}

.ticket-datos{
    display:grid;
    gap:10px;
    text-align:left;
    margin:16px 0;
}

.ticket-datos div{
    border-bottom:1px dashed #cfd8e3;
    padding-bottom:8px;
}

.ticket-datos strong{
    color:var(--azul);
}

.codigo{
    color:var(--rojo);
    font-weight:bold;
    font-size:19px;
    letter-spacing:.5px;
}

#qr{
    margin:16px auto;
    width:fit-content;
    padding:10px;
    background:white;
    border:1px solid #e5e7eb;
    border-radius:16px;
}

.ticket-footer{
    background:#f7f1e3;
    padding:14px 22px;
    font-size:13px;
    color:#4b5563;
}

.botones{
    max-width:430px;
    margin:20px auto;
    display:flex;
    gap:10px;
}

button{
    width:100%;
    padding:14px;
    border:none;
    border-radius:12px;
    background:#12386b;
    color:white;
    font-weight:bold;
    cursor:pointer;
}

.btn-cerrar{
    background:#6b7280;
}

@media(max-width:600px){
    body{
        padding:10px;
    }

    .botones{
        flex-direction:column;
    }
}
</style>
</head>

<body>

<div id="ticket" class="ticket-oficial">

    <div class="ticket-header">
        <img src="imagenes/logo.png" class="ticket-logo" crossorigin="anonymous" alt="Logo institucional">

        <h1>BODAS DE ROBLE</h1>
        <h2>80 AÑOS</h2>

        <p>
            Unidad Educativa Particular<br>
            Santísimos Corazones
        </p>
    </div>

    <div class="ticket-body">

        <p class="ticket-sub">Entrada Oficial Conmemorativa</p>

        <div class="ticket-meta">
            📅 <strong>Fecha:</strong> Sábado 4 de Julio de 2026<br>
            📍 <strong>Lugar:</strong> Bolívar y Ochoa León. Patios de la institución.
        </div>

        <div class="ticket-datos">

            <div>
                <strong>Nombre:</strong><br>
                <?php echo htmlspecialchars($entrada["nombre"]); ?>
            </div>

            <div>
                <strong>Documento:</strong><br>
                <?php echo htmlspecialchars($entrada["cedula"]); ?>
            </div>

            <div>
                <strong>Teléfono:</strong><br>
                <?php echo htmlspecialchars($entrada["telefono"]); ?>
            </div>

            <div>
                <strong>Tipo de entrada:</strong><br>
                <?php echo htmlspecialchars($entrada["tipo_entrada"]); ?>
            </div>

            <div>
                <strong>Cantidad:</strong><br>
                <?php echo intval($entrada["cantidad"]); ?> entrada(s)
            </div>

            <div>
                <strong>Total pagado:</strong><br>
                $<?php echo number_format((float)$entrada["total"], 2); ?>
            </div>

        </div>

        <p><strong>Código Único</strong></p>
        <p class="codigo"><?php echo htmlspecialchars($entrada["codigo"]); ?></p>

        <div id="qr"></div>

    </div>

    <div class="ticket-footer">
        Presente esta entrada junto con su documento de identidad. El QR será verificado al ingreso.
    </div>

</div>

<div class="botones">
    <button onclick="descargarTicket()">⬇️ Descargar imagen</button>
    <button class="btn-cerrar" onclick="window.close()">Cerrar</button>
</div>

<script>
new QRCode(document.getElementById("qr"), {
    text: "<?php echo $urlQR; ?>",
    width: 150,
    height: 150
});

function descargarTicket() {
    const ticket = document.getElementById("ticket");

    html2canvas(ticket, {
        scale: 3,
        useCORS: true,
        backgroundColor: "#ffffff"
    }).then(canvas => {
        const enlace = document.createElement("a");
        enlace.download = "ticket_<?php echo htmlspecialchars($entrada["codigo"]); ?>.png";
        enlace.href = canvas.toDataURL("image/png");
        enlace.click();
    });
}
</script>

</body>
</html>