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

$nombre = $conn->real_escape_string(trim($_POST['nombre']));
$altura = number_format((float) $_POST['altura'], 2, '.', '');
$peso = number_format((float) $_POST['peso'], 2, '.', '');

if ($nombre == '' || $altura <= 0 || $peso <= 0) {
header("Location: ../agregar.php?error=vacio");
exit();
}

// La foto tiene que ser un .png de verdad
$foto = $_FILES['foto'];
$extension = strtolower(pathinfo($foto['name'], PATHINFO_EXTENSION));
$datos = ($foto['error'] == 0) ? @getimagesize($foto['tmp_name']) : false;

if ($extension != 'png' || !$datos || $datos['mime'] != 'image/png') {
header("Location: ../agregar.php?error=foto");
exit();
}

// Se guarda la foto en la carpeta img/pokemones y su nombre en la base de datos
$carpeta = '../img/pokemones/';
if (!is_dir($carpeta)) {
mkdir($carpeta, 0777, true);
}
$archivo = uniqid('pk_') . '.png';

if (!move_uploaded_file($foto['tmp_name'], $carpeta . $archivo)) {
header("Location: ../agregar.php?error=subida");
exit();
}

$conn->query("CALL NuevoPokemon('$nombre', $altura, $peso, '$archivo')");
header("Location: ../juego.php?agregado=1");
?>
