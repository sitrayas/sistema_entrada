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

$codigo = trim($_GET["codigo"] ?? $_POST["codigo"] ?? "");
$mensaje = "";
$error = "";

if ($codigo == "") {
    die("Código no recibido.");
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $nombre = trim($_POST["nombre"] ?? "");
    $cedula = trim($_POST["cedula"] ?? "");
    $telefono = trim($_POST["telefono"] ?? "");
    $correo = trim($_POST["correo"] ?? "");
    $cantidad = intval($_POST["cantidad"] ?? 1);

    $precio = 10;
    $maxCantidad = 50;
    $totalTickets = 400;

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
        $error = "La cantidad permitida es de 1 a $maxCantidad entradas.";
    } else {

        if ($correo == "") {
            $correo = "sin-correo@uepsantisimoscorazones.com";
        }

        $sqlActual = "SELECT id, cantidad FROM entradas WHERE codigo = ? LIMIT 1";
        $stmtActual = $conexion->prepare($sqlActual);
        $stmtActual->bind_param("s", $codigo);
        $stmtActual->execute();
        $resActual = $stmtActual->get_result();

        if ($resActual->num_rows == 0) {
            die("Compra no encontrada.");
        }

        $compraActual = $resActual->fetch_assoc();
        $idActual = intval($compraActual["id"]);
        $cantidadActual = intval($compraActual["cantidad"]);
        $stmtActual->close();

        $sqlDuplicado = "SELECT id 
                         FROM entradas 
                         WHERE cedula = ?
                         AND id != ?
                         AND estado_pago != 'rechazado'
                         LIMIT 1";

        $stmtDuplicado = $conexion->prepare($sqlDuplicado);
        $stmtDuplicado->bind_param("si", $cedula, $idActual);
        $stmtDuplicado->execute();
        $resDuplicado = $stmtDuplicado->get_result();

        if ($resDuplicado->num_rows > 0) {
            $error = "Ya existe otra compra activa con este documento.";
        }

        $stmtDuplicado->close();

        if ($error == "") {

            $sqlVendidos = "SELECT COALESCE(SUM(cantidad),0) AS vendidos
                            FROM entradas
                            WHERE estado_pago != 'rechazado'
                            AND id != ?";

            $stmtVendidos = $conexion->prepare($sqlVendidos);
            $stmtVendidos->bind_param("i", $idActual);
            $stmtVendidos->execute();
            $resVendidos = $stmtVendidos->get_result();
            $filaVendidos = $resVendidos->fetch_assoc();
            $vendidosSinActual = intval($filaVendidos["vendidos"]);
            $stmtVendidos->close();

            $disponiblesReales = $totalTickets - $vendidosSinActual;

            if ($cantidad > $disponiblesReales) {
                $error = "No hay suficientes tickets disponibles. Solo puede colocar hasta $disponiblesReales entrada(s).";
            } else {

                $total = $cantidad * $precio;

                $sqlUpdate = "UPDATE entradas
                              SET nombre = ?,
                                  cedula = ?,
                                  telefono = ?,
                                  correo = ?,
                                  cantidad = ?,
                                  total = ?
                              WHERE codigo = ?";

                $stmtUpdate = $conexion->prepare($sqlUpdate);
                $stmtUpdate->bind_param(
                    "ssssdss",
                    $nombre,
                    $cedula,
                    $telefono,
                    $correo,
                    $cantidad,
                    $total,
                    $codigo
                );

                if ($stmtUpdate->execute()) {
                    header("Location: admin.php");
                    exit;
                } else {
                    $error = "No se pudo actualizar la compra: " . $stmtUpdate->error;
                }

                $stmtUpdate->close();
            }
        }
    }
}

$sql = "SELECT 
            codigo,
            nombre,
            cedula,
            telefono,
            correo,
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
    die("Compra no encontrada.");
}

$entrada = $resultado->fetch_assoc();

$stmt->close();
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Editar compra</title>
<link rel="stylesheet" href="style.css">

<style>
.alerta-error{
    background:#fdecec;
    color:#c62828;
    padding:14px;
    border-radius:12px;
    margin:15px 0;
    font-weight:bold;
    text-align:center;
}

.info-edicion{
    background:#f8fafc;
    border:1px solid #d8e0ea;
    border-radius:14px;
    padding:14px;
    margin-bottom:15px;
}

.info-edicion strong{
    color:#12386b;
}

.estado-actual{
    display:inline-block;
    padding:8px 12px;
    border-radius:999px;
    background:#eef3f9;
    color:#12386b;
    font-weight:bold;
}
</style>
</head>

<body>

<div class="contenedor">

    <section class="hero">
        <img src="imagenes/logo.png" class="logo-portada" alt="Logo institucional">
        <h1>Editar compra</h1>
        <h2>Bodas de Roble - 80 años</h2>
        <p class="subtitulo">
            Actualice los datos del comprador en caso de error de digitación.
        </p>
    </section>

    <section class="seccion">

        <?php if ($error): ?>
            <div class="alerta-error">
                <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>

        <div class="info-edicion">
            <p><strong>Código:</strong> <?php echo htmlspecialchars($entrada["codigo"]); ?></p>
            <p><strong>Estado:</strong> 
                <span class="estado-actual">
                    <?php echo htmlspecialchars($entrada["estado_pago"]); ?>
                </span>
            </p>
            <p><strong>Fecha de registro:</strong> <?php echo htmlspecialchars($entrada["fecha_registro"]); ?></p>
        </div>

        <form method="POST">

            <input type="hidden" name="codigo" value="<?php echo htmlspecialchars($entrada["codigo"]); ?>">

            <label>Nombres y apellidos</label>
            <input type="text" name="nombre" maxlength="150" required
                   value="<?php echo htmlspecialchars($entrada["nombre"]); ?>">

            <label>Cédula o pasaporte</label>
            <input type="text" name="cedula" maxlength="20" required
                   value="<?php echo htmlspecialchars($entrada["cedula"]); ?>">

            <label>Teléfono</label>
            <input type="text" name="telefono" maxlength="13" required
                   value="<?php echo htmlspecialchars($entrada["telefono"]); ?>">

            <label>Correo electrónico</label>
            <input type="email" name="correo"
                   value="<?php echo htmlspecialchars($entrada["correo"]); ?>">

            <label>Cantidad de entradas</label>
            <input type="number" name="cantidad" min="1" max="50" required
                   value="<?php echo intval($entrada["cantidad"]); ?>">

            <label>Total actual</label>
            <input type="text" readonly
                   value="$<?php echo number_format((float)$entrada["total"], 2); ?>">

            <button class="btn-dorado" type="submit"
                    onclick="return confirm('¿Guardar los cambios de esta compra?');">
                💾 Guardar cambios
            </button>

            <button type="button" class="btn-secundario" onclick="location.href='admin.php'">
                Regresar al panel
            </button>

        </form>

    </section>

</div>

</body>
</html>