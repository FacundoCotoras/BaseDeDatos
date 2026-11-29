<?php
session_start();
ob_start();            // conexion.php trae un HTML al final; esto lo descarta
include 'conexion.php';
ob_end_clean();
$conn->set_charset("utf8mb4");

if (!isset($_SESSION['usuario_id'])) {
header("Location: ../IniciarSesion.php");
exit();
}

$idusuario = (int) $_SESSION['usuario_id'];

// Un solo CALL crea la partida y su primer guardado (2 tablas) y devuelve el id
$res = $conn->query("CALL NuevaPartida($idusuario)");
$fila = $res->fetch_assoc();

$_SESSION['partida_id'] = $fila['id'];
header("Location: ../juego.php");
?>
