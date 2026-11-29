<?php
session_start();
ob_start();            // conexion.php trae un HTML al final; esto lo descarta
include 'conexion.php';
ob_end_clean();
$conn->set_charset("utf8mb4");
include 'datos.php';
include 'funciones.php';

if (!isset($_SESSION['usuario_id']) || !isset($_SESSION['juego'])) {
header("Location: ../partidas.php");
exit();
}

$j = $_SESSION['juego'];
$idusuario = (int) $_SESSION['usuario_id'];
$idpartida = (int) $j['id'];

// Ciudad donde estás y tiempo de juego (HH:MM)
$ubicacion = '';
foreach ($NODOS as $nodo) {
if ($nodo[0] == $j['loc']) {
$ubicacion = $nodo[1];
}
}
$ubicacion = $conn->real_escape_string($ubicacion);
$minutos = $j['base'] + intdiv(time() - $j['inicio'], 60);
$tiempo = sprintf("%02d:%02d", intdiv($minutos, 60), $minutos % 60);

// 1) Actualiza la partida y crea el guardado nuevo (devuelve el id del guardado)
$res = $conn->query("CALL GuardarPartida($idpartida, $idusuario, '$ubicacion', '$tiempo')");
$fila = $res->fetch_assoc();
$res->free();
while ($conn->more_results()) {
$conn->next_result();
}
$idguardado = (int) $fila['id'];

// 2) Guarda los Pokémon capturados en el PC de ese guardado
if ($idguardado > 0) {
foreach ($j['estado'] as $n => $e) {
if ($e == 'c') {
$nombre = $conn->real_escape_string(limpio($NOMBRES[$n - 1]));
$conn->query("CALL GuardarCapturado($idguardado, '$nombre')");
}
}
$_SESSION['juego']['base'] = $minutos;
$_SESSION['juego']['inicio'] = time();
}

header("Location: ../juego.php?guardado=1");
?>
