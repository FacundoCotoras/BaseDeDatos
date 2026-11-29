<?php
session_start();
ob_start();            // conexion.php trae un HTML al final; esto lo descarta
include 'conexion.php';
ob_end_clean();
$conn->set_charset("utf8mb4");

$nombre = $conn->real_escape_string($_POST['nombre']);
$apellido = $conn->real_escape_string($_POST['apellido']);
$correo = $conn->real_escape_string($_POST['correo']);
$contrasena = $conn->real_escape_string($_POST['contrasena']);
$confirmar = $conn->real_escape_string($_POST['confirmar']);

if ($contrasena != $confirmar) {
echo "<script>
alert('Las contraseñas no coinciden.');
window.location.href = '../Registrarse.php';
</script>";
exit();
}

$sql = "CALL NuevoUsuario('$correo', '$nombre', '$apellido', '$contrasena')";
$res = $conn->query($sql);
$fila = $res->fetch_assoc();

if ($fila['resultado'] == '3') {
$_SESSION['usuario_id'] = $fila['id'];
$_SESSION['correo_usuario'] = $correo;
$_SESSION['nombre_usuario'] = $nombre;
header("Location: ../partidas.php");
} else {
echo "<script>
alert('Ese correo ya está registrado. Inicia sesión o usa otro.');
window.location.href = '../Registrarse.php';
</script>";
}
?>
