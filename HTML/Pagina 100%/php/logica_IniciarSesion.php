<?php
session_start();
ob_start();            // conexion.php trae un HTML al final; esto lo descarta
include 'conexion.php';
ob_end_clean();
$conn->set_charset("utf8mb4");

$u = $conn->real_escape_string($_POST['user']);
$p = $conn->real_escape_string($_POST['pass']);

$sql = "CALL ValidarSesion('$u', '$p')";
$res = $conn->query($sql);

if ($fila = $res->fetch_assoc()) {
$_SESSION['usuario_id'] = $fila['idusuario'];
$_SESSION['correo_usuario'] = $fila['correo'];
$_SESSION['nombre_usuario'] = $fila['nombre'];
header("Location: ../partidas.php");
} else {
echo "<script>
alert('Ese usuario no existe o los datos son incorrectos. Si no tienes cuenta, crea una nueva.');
window.location.href = '../IniciarSesion.php';
</script>";
}
?>
