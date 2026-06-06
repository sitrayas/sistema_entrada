<?php
session_start();

if (!isset($_SESSION["admin"]) || $_SESSION["admin"] !== true) {
    header("Location: login.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<title>Escanear QR</title>
<link rel="stylesheet" href="style.css">

<script src="https://unpkg.com/html5-qrcode"></script>

<style>
#reader {
    width: 100%;
    max-width: 400px;
    margin: 20px auto;
}

.mensaje {
    text-align: center;
    font-weight: bold;
    margin-top: 15px;
}
</style>
</head>

<body>

<div class="contenedor">
    <h1>Escanear QR</h1>
    <p style="text-align:center;">
        Apunte la cámara al código QR de la entrada.
    </p>

    <div id="reader"></div>

    <p id="mensaje" class="mensaje"></p>

    <button onclick="location.href='admin.php'">
        Volver al panel
    </button>
</div>

<script>
function obtenerCodigoDesdeQR(textoQR) {
    try {
        const url = new URL(textoQR);
        return url.searchParams.get("codigo");
    } catch (e) {
        return null;
    }
}

function iniciarEscaner() {
    const html5QrCode = new Html5Qrcode("reader");

    Html5Qrcode.getCameras().then(cameras => {
        if (!cameras || cameras.length === 0) {
            document.getElementById("mensaje").innerText = "No se encontró cámara.";
            return;
        }

        const cameraId = cameras[cameras.length - 1].id;

        html5QrCode.start(
            cameraId,
            {
                fps: 10,
                qrbox: 250
            },
            qrCodeMessage => {
                const codigo = obtenerCodigoDesdeQR(qrCodeMessage);

                if (!codigo) {
                    document.getElementById("mensaje").innerText =
                        "QR no válido.";
                    return;
                }

                html5QrCode.stop().then(() => {
                    window.location.href =
                        "verificar.php?codigo=" + encodeURIComponent(codigo);
                });
            },
            errorMessage => {
                // No mostrar errores constantes de lectura
            }
        );

    }).catch(err => {
        document.getElementById("mensaje").innerText =
            "No se pudo acceder a la cámara.";
        console.error(err);
    });
}

iniciarEscaner();
</script>

</body>
</html>