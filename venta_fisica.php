<?php
session_start();

if (
    !isset($_SESSION["admin"]) ||
    $_SESSION["admin"] !== true ||
    !in_array(($_SESSION["rol"] ?? ""), ["admin", "vendedor"])
) {
    header("Location: login.php");
    exit;
}

$rolUsuario = $_SESSION["rol"] ?? "";

// Admin puede vender hasta 400.
// Vendedor físico se mantiene en 50.
$maxFisico = ($rolUsuario === "admin") ? 400 : 50;
?>

<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Venta Física de Entradas</title>
<link rel="stylesheet" href="style.css">
</head>

<body>

<div class="contenedor">

  <section class="hero">
    <img src="imagenes/logo.png" class="logo-portada" alt="Logo institucional">
    <h1>Venta física</h1>
    <h2>Bodas de Roble - 80 años</h2>
    <p class="subtitulo">
      Registro interno de entradas pagadas en efectivo.
    </p>
  </section>

  <section class="seccion">
    <h3>Datos del comprador</h3>

    <input type="text" id="nombre" placeholder="Nombres y apellidos completos" maxlength="150">

    <input type="text" id="cedula" placeholder="Cédula o pasaporte" maxlength="20">

    <input type="tel" id="telefono" placeholder="Teléfono" maxlength="13">

    <label>Cantidad de entradas</label>

   <div class="cantidad-control">
  <button type="button" class="btn-cantidad" onclick="cambiarCantidad(-1)">−</button>

  <input 
    type="number" 
    id="cantidad" 
    value="1" 
    min="1"
    max="<?php echo intval($maxFisico); ?>"
    oninput="calcularTotal()"
    onblur="calcularTotal()"
  >

  <button type="button" class="btn-cantidad" onclick="cambiarCantidad(1)">+</button>
</div>

    <label>Total a pagar</label>
    <input type="text" id="totalMostrar" value="$10.00" readonly>

    <button id="btnGuardar" class="btn-dorado" onclick="guardarVentaFisica()">
      Finalizar venta física
    </button>

    <button class="btn-secundario" onclick="location.href='admin.php'">
      Regresar al panel
    </button>
  </section>

</div>

<div id="modalMensaje" class="modal-mensaje" style="display:none;">
  <div class="modal-mensaje-contenido">
    <h2 id="modalTitulo">Mensaje</h2>
    <p id="modalTexto"></p>
    <button onclick="cerrarModalMensaje()">Entendido</button>
  </div>
</div>

<script>
const PRECIO_PREVENTA = 10;
const MAX_FISICO = <?php echo intval($maxFisico); ?>;

function calcularTotal() {
  let cantidad = parseInt(document.getElementById("cantidad").value);

  if (isNaN(cantidad) || cantidad < 1) cantidad = 1;
  if (cantidad > MAX_FISICO) cantidad = MAX_FISICO;

  document.getElementById("cantidad").value = cantidad;

  const total = cantidad * PRECIO_PREVENTA;
  document.getElementById("totalMostrar").value = "$" + total.toFixed(2);
}

function cambiarCantidad(valor) {
  let cantidad = parseInt(document.getElementById("cantidad").value);

  if (isNaN(cantidad)) cantidad = 1;

  cantidad += valor;

  if (cantidad < 1) cantidad = 1;
  if (cantidad > MAX_FISICO) cantidad = MAX_FISICO;

  document.getElementById("cantidad").value = cantidad;
  calcularTotal();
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
  const btn = document.getElementById("btnGuardar");
  btn.disabled = false;
  btn.innerText = "Finalizar venta física";
}

async function guardarVentaFisica() {
  const btn = document.getElementById("btnGuardar");

  btn.disabled = true;
  btn.innerText = "Procesando...";

  const nombre = document.getElementById("nombre").value.trim();
  const cedula = document.getElementById("cedula").value.trim();
  const telefono = document.getElementById("telefono").value.trim();
  const cantidad = parseInt(document.getElementById("cantidad").value);
  const total = cantidad * PRECIO_PREVENTA;

  const regexNombre = /^[A-Za-zÁÉÍÓÚÜáéíóúüÑñ ]+$/;
  const regexDocumento = /^[A-Za-z0-9]{5,20}$/;
  const regexTelefono = /^[0-9]{7,13}$/;

  if (!nombre || !cedula || !telefono) {
    mostrarModalMensaje(
      "Datos incompletos",
      "Complete los datos del comprador para continuar."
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
      "Ingrese un número telefónico válido."
    );
    habilitarBoton();
    return;
  }

  if (cantidad < 1 || cantidad > MAX_FISICO) {
    mostrarModalMensaje(
      "Cantidad no permitida",
      "La cantidad seleccionada no es válida."
    );
    habilitarBoton();
    return;
  }

  const datos = new FormData();
  datos.append("nombre", nombre);
  datos.append("cedula", cedula);
  datos.append("telefono", telefono);
  datos.append("cantidad", cantidad);
  datos.append("total", total);

  try {
    const respuesta = await fetch("guardar_venta_fisica.php", {
      method: "POST",
      body: datos
    });

    const texto = await respuesta.text();
    let resultado;

    try {
      resultado = JSON.parse(texto);
    } catch (e) {
      mostrarModalMensaje(
        "Error inesperado",
        "El sistema no devolvió una respuesta válida."
      );
      console.error(texto);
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

    location.href = "buscar.html?codigo=" + encodeURIComponent(resultado.codigo);

  } catch (error) {
    mostrarModalMensaje(
      "Error de conexión",
      "No se pudo registrar la venta física. Intente nuevamente."
    );
    console.error(error);
    habilitarBoton();
  }
}

calcularTotal();
</script>

</body>
</html>