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

$id = (int) $_GET['id'];
$idusuario = (int) $_SESSION['usuario_id'];

// Solo se puede abrir una partida que sea del usuario
$res = $conn->query("SELECT idpartida FROM partidas WHERE idpartida = $id AND idusuario = $idusuario");

if ($res->num_rows == 1) {
$_SESSION['partida_id'] = $id;
header("Location: ../juego.php");
} else {
header("Location: ../partidas.php");
}
?>
