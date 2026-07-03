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

$mensaje = "";
$error = "";
$codigoGenerado = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $nombre = trim($_POST["nombre"] ?? "");
    $cedula = trim($_POST["cedula"] ?? "");
    $telefono = trim($_POST["telefono"] ?? "");
    $correo = trim($_POST["correo"] ?? "");
    $cantidad = intval($_POST["cantidad"] ?? 1);
    $numeroTransaccion = trim($_POST["numero_transaccion"] ?? "");

    $precio = 10;
$totalTickets = 400;

// Solo el administrador puede registrar más de 10 entradas manualmente.
// El límite real será la disponibilidad total.
$maxCantidad = $totalTickets;

    if ($nombre == "" || $cedula == "" || $telefono == "") {
        $error = "Nombre, documento y teléfono son obligatorios.";
    } elseif (!preg_match("/^[A-Za-zÁÉÍÓÚÜáéíóúüÑñ ]+$/u", $nombre)) {
        $error = "El nombre debe contener únicamente letras y espacios.";
    } elseif (!preg_match("/^[A-Za-z0-9]{5,20}$/", $cedula)) {
        $error = "Ingrese una cédula o pasaporte válido.";
    } elseif (!preg_match("/^[0-9]{7,13}$/", $telefono)) {
        $error = "Ingrese un número telefónico válido.";
    } elseif ($correo != "" && !filter_var($correo, FILTER_VALIDATE_EMAIL)) {
        $error = "El correo electrónico no tiene un formato válido.";
    } elseif ($cantidad < 1 || $cantidad > $maxCantidad) {
        $error = "La preventa digital permite de 1 a $maxCantidad entradas.";
    } else {

        if ($correo == "") {
            $correo = "sin-correo@uepsantisimoscorazones.com";
        }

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
            $error = "Ya existe una compra activa con este documento.";
        }

        $stmtExiste->close();

        if ($error == "") {

            $sqlDisponibles = "SELECT COALESCE(SUM(cantidad),0) AS vendidos
                               FROM entradas
                               WHERE estado_pago != 'rechazado'";

            $resultadoDisponibles = $conexion->query($sqlDisponibles);
            $filaDisponibles = $resultadoDisponibles->fetch_assoc();

            $ticketsVendidos = intval($filaDisponibles["vendidos"]);
            $ticketsDisponibles = $totalTickets - $ticketsVendidos;

            if ($cantidad > $ticketsDisponibles) {
                $error = "No hay suficientes entradas disponibles. Solo quedan $ticketsDisponibles entrada(s).";
            } else {

                $codigo = "ENT-" . time() . rand(100, 999);
                $tipo = "Entrada Bodas de Roble";
                $total = $cantidad * $precio;

                $sql = "INSERT INTO entradas
                        (codigo, nombre, cedula, telefono, correo, tipo_entrada, cantidad, total, numero_transaccion, comprobante, estado_pago)
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NULL, 'pendiente')";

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
                    $mensaje = "Preventa digital registrada correctamente.";
                    $codigoGenerado = $codigo;
                } else {
                    $error = "No se pudo registrar la preventa: " . $stmt->error;
                }

                $stmt->close();
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Preventa Digital Manual</title>
<link rel="stylesheet" href="style.css">

<style>
.alerta-ok{
    background:#eaf8ef;
    color:#16803c;
    padding:16px;
    border-radius:14px;
    margin:15px 0;
    font-weight:bold;
    text-align:center;
}

.alerta-error{
    background:#fdecec;
    color:#c62828;
    padding:16px;
    border-radius:14px;
    margin:15px 0;
    font-weight:bold;
    text-align:center;
}

.info-admin{
    background:#f8fafc;
    border:1px solid #d8e0ea;
    border-radius:14px;
    padding:14px;
    margin-bottom:15px;
    color:#12386b;
}
</style>
</head>

<body>

<div class="contenedor">

    <section class="hero">
        <img src="imagenes/logo.png" class="logo-portada" alt="Logo institucional">
        <h1>Preventa digital manual</h1>
        <h2>Bodas de Roble - 80 años</h2>
        <p class="subtitulo">
            Registro interno realizado por administrador para compras digitales.
        </p>
    </section>

    <section class="seccion">

        <div class="info-admin">
            Esta opción registra una preventa digital manual. 
            La compra queda como <strong>pendiente</strong> hasta validar el pago.
        </div>

        <?php if ($error): ?>
            <div class="alerta-error">
                <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>

        <?php if ($mensaje): ?>
            <div class="alerta-ok">
                <?php echo htmlspecialchars($mensaje); ?><br>
                Código generado: <strong><?php echo htmlspecialchars($codigoGenerado); ?></strong>
            </div>

            <button class="btn-dorado" onclick="location.href='admin.php'">
                Volver al panel
            </button>

            <button onclick="location.href='preventa_admin.php'">
                Registrar otra preventa
            </button>

            <button class="btn-secundario" onclick="location.href='registrar.html'">
                Subir comprobante
            </button>

        <?php else: ?>

        <form method="POST">

            <label>Nombres y apellidos completos</label>
            <input type="text" name="nombre" maxlength="150" required>

            <label>Cédula o pasaporte</label>
            <input type="text" name="cedula" maxlength="20" required>

            <label>Teléfono</label>
            <input type="text" name="telefono" maxlength="13" required>

            <label>Correo electrónico, opcional</label>
            <input type="email" name="correo">

            <label>Número de transacción, opcional</label>
            <input type="text" name="numero_transaccion" maxlength="100"
                   placeholder="Puede dejar vacío si aún no paga">

            <label>Cantidad de entradas</label>
          <input type="number" name="cantidad" min="1" max="<?php echo $maxCantidad; ?>" value="1" required>

            <button class="btn-dorado" type="submit"
                    onclick="return confirm('¿Registrar esta preventa digital manual?');">
                🧾 Registrar preventa digital
            </button>

            <button type="button" class="btn-secundario" onclick="location.href='admin.php'">
                Regresar al panel
            </button>

        </form>

        <?php endif; ?>

    </section>

</div>

</body>
</html>