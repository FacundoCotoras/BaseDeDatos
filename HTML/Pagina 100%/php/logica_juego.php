<?php
session_start();
include 'datos.php';

if (!isset($_SESSION['juego'])) {
header("Location: ../partidas.php");
exit();
}

$j = $_SESSION['juego'];
$accion = $_REQUEST['accion'] ?? '';
$n = (int) ($_REQUEST['n'] ?? 0);
$ancla = '';

if ($accion == 'capturar' && $n >= 1 && $n <= 151) {
// Marcar / desmarcar captura
if (($j['estado'][$n] ?? '') == 'c') {
$j['estado'][$n] = 'v';
$j['equipo'] = array_values(array_diff($j['equipo'], [$n]));
} else {
$j['estado'][$n] = 'c';
}
$ancla = "#pk$n";

} elseif ($accion == 'visto' && $n >= 1 && $n <= 151) {
// Cambiar entre visto y no visto (si está capturado no se cambia)
$e = $j['estado'][$n] ?? 'u';
if ($e == 'v') {
unset($j['estado'][$n]);
} elseif ($e == 'u') {
$j['estado'][$n] = 'v';
}
$ancla = "#pk$n";

} elseif ($accion == 'equipo' && $n >= 1 && $n <= 151) {
// Agregar / quitar del equipo (máximo 6 y solo capturados)
if (in_array($n, $j['equipo'])) {
$j['equipo'] = array_values(array_diff($j['equipo'], [$n]));
} elseif (($j['estado'][$n] ?? '') == 'c' && count($j['equipo']) < 6) {
$j['equipo'][] = $n;
}
$ancla = "#pk$n";

} elseif ($accion == 'ubicacion') {
// Ubicación actual en el mapa
$id = $_GET['id'] ?? '';
if (in_array($id, array_column($NODOS, 0))) {
$j['loc'] = $id;
}
$ancla = '#mapa';

} elseif ($accion == 'medalla') {
// Marcar / desmarcar medalla de gimnasio
$i = (int) ($_POST['i'] ?? -1);
if ($i >= 0 && $i < 8) {
if (in_array($i, $j['medallas'])) {
$j['medallas'] = array_values(array_diff($j['medallas'], [$i]));
} else {
$j['medallas'][] = $i;
}
}
$ancla = '#mapa';
}

$_SESSION['juego'] = $j;

$volver = str_replace(["\r", "\n"], '', $_REQUEST['volver'] ?? '');
header("Location: ../juego.php" . ($volver != '' ? "?$volver" : "") . $ancla);
?>
