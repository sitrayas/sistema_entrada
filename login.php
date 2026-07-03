<?php
session_start();
require_once "conexion.php";

$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $usuario = trim($_POST["usuario"] ?? "");
    $clave = $_POST["clave"] ?? "";

    $sql = "SELECT id, usuario, password_hash, rol FROM administradores WHERE usuario = ? LIMIT 1";
    $stmt = $conexion->prepare($sql);
    $stmt->bind_param("s", $usuario);
    $stmt->execute();

    $resultado = $stmt->get_result();

    if ($resultado->num_rows === 1) {
        $admin = $resultado->fetch_assoc();

      if (password_verify($clave, $admin["password_hash"])) {
    $_SESSION["admin"] = true;
    $_SESSION["admin_usuario"] = $admin["usuario"];
    $_SESSION["rol"] = $admin["rol"];

    header("Location: admin.php");
    exit;
}
    }

    $error = "Usuario o contraseña incorrectos";
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<title>Acceso Administrador</title>
<link rel="stylesheet" href="style.css">
</head>
<body>

<div class="contenedor">
    <h1>Acceso Administrador</h1>

    <?php if ($error): ?>
        <p style="color:red; text-align:center;"><?php echo $error; ?></p>
    <?php endif; ?>

    <form method="POST">
        <input type="text" name="usuario" placeholder="Usuario" required>
        <input type="password" name="clave" placeholder="Contraseña" required>
        <button type="submit">Ingresar</button>
    </form>

    <button onclick="location.href='index.html'">Volver</button>
</div>

</body>
</html>