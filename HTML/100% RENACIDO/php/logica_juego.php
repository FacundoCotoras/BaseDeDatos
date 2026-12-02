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
$idguardado = (int) $j['idguardado'];
$accion = $_REQUEST['accion'] ?? '';
$n = (int) ($_REQUEST['n'] ?? 0);
$ancla = '';

if ($accion == 'capturar' && $n > 0) {
// Capturar / soltar: agrega o borra el registro en la tabla pcs
$conn->query("CALL CapturarPokemon($idpartida, $idusuario, $n)");
if (!estaCapturado($conn, $idguardado, $n)) {
$j['equipo'] = array_values(array_diff($j['equipo'], [$n]));
}
$ancla = "#pk$n";

} elseif ($accion == 'visto' && $n > 0) {
// Cambiar entre visto y no visto (si está capturado no se cambia)
if (!estaCapturado($conn, $idguardado, $n)) {
if (in_array($n, $j['visto'])) {
$j['visto'] = array_values(array_diff($j['visto'], [$n]));
} else {
$j['visto'][] = $n;
}
}
$ancla = "#pk$n";

} elseif ($accion == 'equipo' && $n > 0) {
// Agregar / quitar del equipo (máximo 6 y solo capturados)
if (in_array($n, $j['equipo'])) {
$j['equipo'] = array_values(array_diff($j['equipo'], [$n]));
} elseif (estaCapturado($conn, $idguardado, $n) && count($j['equipo']) < 6) {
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
