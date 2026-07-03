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
$precioEntrada = 10;

$sql = "SELECT COALESCE(SUM(cantidad), 0) AS vendidos
        FROM entradas
        WHERE estado_pago != 'rechazado'";

$resultado = $conexion->query($sql);
$fila = $resultado->fetch_assoc();

$vendidos = intval($fila["vendidos"]);
$disponibles = $totalTickets - $vendidos;

if ($disponibles < 0) {
    $disponibles = 0;
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Venta Física Administrador</title>

<link rel="stylesheet" href="style.css">

<style>
.resumen-stock{
    display:grid;
    grid-template-columns:repeat(3, 1fr);
    gap:12px;
    margin:20px 0;
}

.stock-card{
    padding:16px;
    border-radius:14px;
    text-align:center;
    background:#f8fafc;
    border:1px solid #d8e0ea;
}

.stock-card strong{
    display:block;
    color:#12386b;
    font-size:26px;
    margin-bottom:5px;
}

.cantidad-admin{
    width:100%;
    text-align:center;
    font-size:22px;
    font-weight:bold;
}

.alerta-stock{
    background:#fff7e6;
    border-left:5px solid #d88900;
    padding:14px;
    border-radius:12px;
    margin:15px 0;
}

.venta-exitosa{
    display:none;
    margin-top:20px;
}

.codigo-generado{
    font-size:20px;
    color:#c62828;
    font-weight:bold;
    word-break:break-word;
}

.acciones-finales{
    display:grid;
    grid-template-columns:1fr;
    gap:10px;
    margin-top:20px;
}

.btn-ver-ticket{
    background:linear-gradient(135deg,#0f766e,#115e59);
}

.btn-otra-venta{
    background:linear-gradient(135deg,#c89b3c,#a87921);
}

.btn-panel{
    background:#eef3f9;
    color:#12386b;
}

@media(max-width:650px){
    .resumen-stock{
        grid-template-columns:1fr;
    }
}
</style>
</head>

<body>

<div class="contenedor">

    <section class="hero">
        <img src="imagenes/logo.png"
             class="logo-portada"
             alt="Logo institucional">

        <h1>Venta física</h1>
        <h2>Panel administrador</h2>

        <p class="subtitulo">
            Registre manualmente ventas pagadas en efectivo.
        </p>
    </section>

    <div class="resumen-stock">

       

        <div class="stock-card">
            <strong><?php echo $vendidos; ?></strong>
            Vendidos o reservados
        </div>

        <div class="stock-card">
            <strong id="stockDisponible">
                <?php echo $disponibles; ?>
            </strong>
            Disponibles
        </div>

    </div>

    <section class="seccion" id="formularioVenta">

        <h3>Datos del comprador</h3>

        <?php if ($disponibles <= 0): ?>

            <div class="alerta-stock">
                No existen entradas disponibles para realizar una nueva venta.
            </div>

            <button class="btn-secundario"
                    onclick="location.href='admin.php'">
                Regresar al panel administrador
            </button>

        <?php else: ?>

            <label>Nombres y apellidos</label>
            <input
                type="text"
                id="nombre"
                maxlength="150"
                placeholder="Nombres y apellidos completos"
            >

            <label>Cédula o pasaporte</label>
            <input
                type="text"
                id="cedula"
                maxlength="20"
                placeholder="Cédula o pasaporte"
            >

            <label>Teléfono</label>
            <input
                type="tel"
                id="telefono"
                maxlength="13"
                placeholder="Número telefónico"
            >

          <div class="alerta-stock">
    Como administrador puede ingresar manualmente cualquier cantidad de entradas.
</div>

            <input
                type="number"
                id="cantidad"
                class="cantidad-admin"
                value="1"
                min="1"
                max="<?php echo $disponibles; ?>"
                oninput="calcularTotal()"
            >

            <div class="alerta-stock">
                Puede registrar desde 1 hasta
                <strong><?php echo $disponibles; ?></strong>
                entrada(s), según la disponibilidad actual.
            </div>

            <label>Total a pagar</label>

            <input
                type="text"
                id="totalMostrar"
                value="$10.00"
                readonly
            >

            <button
                id="btnGuardar"
                class="btn-dorado"
                onclick="guardarVentaAdmin()"
            >
                💵 Finalizar venta física
            </button>

            <button
                class="btn-secundario"
                onclick="location.href='admin.php'"
            >
                ⬅️ Regresar al panel administrador
            </button>

        <?php endif; ?>

    </section>

    <section id="ventaExitosa" class="card venta-exitosa">

        <h2>Venta registrada correctamente</h2>

        <p class="estado-badge validado">
            ✅ Pago en efectivo validado
        </p>

        <div class="datos-card">

            <div class="dato-linea">
                <strong>Comprador</strong>
                <span id="resultadoNombre"></span>
            </div>

            <div class="dato-linea">
                <strong>Cantidad vendida</strong>
                <span id="resultadoCantidad"></span>
            </div>

            <div class="dato-linea">
                <strong>Total pagado</strong>
                $<span id="resultadoTotal"></span>
            </div>

            <div class="dato-linea">
                <strong>Código generado</strong>
                <span id="resultadoCodigo"
                      class="codigo-generado"></span>
            </div>

        </div>

        <div class="acciones-finales">

            <button
                id="btnVerTicket"
                class="btn-ver-ticket"
            >
                🎟️ Ver / Descargar Ticket
            </button>

            <button
                class="btn-otra-venta"
                onclick="location.href='venta_fisica_admin.php'"
            >
                💵 Registrar otra venta
            </button>

            <button
                class="btn-panel"
                onclick="location.href='admin.php'"
            >
                ⬅️ Regresar al panel administrador
            </button>

        </div>

    </section>

</div>

<div id="modalMensaje"
     class="modal-mensaje"
     style="display:none;">

    <div class="modal-mensaje-contenido">

        <h2 id="modalTitulo">Mensaje</h2>

        <p id="modalTexto"></p>

        <button onclick="cerrarModalMensaje()">
            Entendido
        </button>

    </div>

</div>

<script>
const PRECIO_ENTRADA = <?php echo $precioEntrada; ?>;

function calcularTotal() {
    const campoCantidad = document.getElementById("cantidad");

    if (!campoCantidad) {
        return;
    }

    let cantidad = parseInt(campoCantidad.value);

    if (isNaN(cantidad) || cantidad < 1) {
        document.getElementById("totalMostrar").value = "$0.00";
        return;
    }

    const total = cantidad * PRECIO_ENTRADA;

    document.getElementById("totalMostrar").value =
        "$" + total.toFixed(2);
}

function mostrarModalMensaje(titulo, mensaje) {
    document.getElementById("modalTitulo").innerText = titulo;
    document.getElementById("modalTexto").innerText = mensaje;
    document.getElementById("modalMensaje").style.display = "flex";
}

function cerrarModalMensaje() {
    document.getElementById("modalMensaje").style.display = "none";
}

function habilitarBoton() {
    const boton = document.getElementById("btnGuardar");

    boton.disabled = false;
    boton.innerText = "💵 Finalizar venta física";
}

async function guardarVentaAdmin() {
    const boton = document.getElementById("btnGuardar");

    boton.disabled = true;
    boton.innerText = "Procesando venta...";

    const nombre = document.getElementById("nombre").value.trim();
    const cedula = document.getElementById("cedula").value.trim();
    const telefono = document.getElementById("telefono").value.trim();
    const cantidad = parseInt(
        document.getElementById("cantidad").value
    );

    const regexNombre =
        /^[A-Za-zÁÉÍÓÚÜáéíóúüÑñ ]+$/;

    const regexDocumento =
        /^[A-Za-z0-9]{5,20}$/;

    const regexTelefono =
        /^[0-9]{7,13}$/;

    if (!nombre || !cedula || !telefono) {
        mostrarModalMensaje(
            "Datos incompletos",
            "Complete todos los datos del comprador."
        );

        habilitarBoton();
        return;
    }

    if (!regexNombre.test(nombre)) {
        mostrarModalMensaje(
            "Nombre no válido",
            "El nombre debe contener únicamente letras y espacios."
        );

        habilitarBoton();
        return;
    }

    if (!regexDocumento.test(cedula)) {
        mostrarModalMensaje(
            "Documento no válido",
            "Ingrese una cédula o pasaporte válido."
        );

        habilitarBoton();
        return;
    }

    if (!regexTelefono.test(telefono)) {
        mostrarModalMensaje(
            "Teléfono no válido",
            "Ingrese un teléfono válido de 7 a 13 números."
        );

        habilitarBoton();
        return;
    }

 if (isNaN(cantidad) || cantidad < 1) {
    mostrarModalMensaje(
        "Cantidad no permitida",
        "Ingrese una cantidad válida mayor a cero."
    );

    habilitarBoton();
    return;
}

    const datos = new FormData();

    datos.append("nombre", nombre);
    datos.append("cedula", cedula);
    datos.append("telefono", telefono);
    datos.append("cantidad", cantidad);

    try {
        const respuesta = await fetch(
            "guardar_venta_fisica_admin.php",
            {
                method: "POST",
                body: datos
            }
        );

        const texto = await respuesta.text();

        let resultado;

        try {
            resultado = JSON.parse(texto);
        } catch (error) {
            console.error(texto);

            mostrarModalMensaje(
                "Error inesperado",
                "El servidor no devolvió una respuesta válida."
            );

            habilitarBoton();
            return;
        }

        if (resultado.estado !== "ok") {
            mostrarModalMensaje(
                "No se pudo registrar la venta",
                resultado.mensaje
            );

            habilitarBoton();
            return;
        }

        document.getElementById("formularioVenta").style.display =
            "none";

        document.getElementById("ventaExitosa").style.display =
            "block";

        document.getElementById("resultadoNombre").innerText =
            resultado.nombre;

        document.getElementById("resultadoCantidad").innerText =
            resultado.cantidad + " entrada(s)";

        document.getElementById("resultadoTotal").innerText =
            parseFloat(resultado.total).toFixed(2);

        document.getElementById("resultadoCodigo").innerText =
            resultado.codigo;

        document.getElementById("btnVerTicket").onclick = function() {
            window.open(
                "ver_ticket.php?codigo=" +
                encodeURIComponent(resultado.codigo),
                "_blank"
            );
        };

        window.scrollTo({
            top: 0,
            behavior: "smooth"
        });

    } catch (error) {
        console.error(error);

        mostrarModalMensaje(
            "Error de conexión",
            "No se pudo registrar la venta. Intente nuevamente."
        );

        habilitarBoton();
    }
}

calcularTotal();
</script>

</body>
</html>