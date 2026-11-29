<?php
session_start();
if (!isset($_SESSION['usuario_id']) || !isset($_SESSION['partida_id'])) {
    header("Location: partidas.php");
    exit();
}
ob_start();            // conexion.php trae un HTML al final; esto lo descarta
include 'php/conexion.php';
ob_end_clean();
$conn->set_charset("utf8mb4");
include 'php/datos.php';
include 'php/funciones.php';

$idusuario = (int) $_SESSION['usuario_id'];
$idpartida = (int) $_SESSION['partida_id'];

// Datos de la partida y su último guardado
$res = $conn->query("CALL CargarPartida($idpartida, $idusuario)");
$partida = $res->fetch_assoc();
$res->free();
while ($conn->more_results()) {
    $conn->next_result();
}
if (!$partida) {
    header("Location: partidas.php");
    exit();
}

// Pokémon capturados en ese último guardado
$capturados = [];
$res = $conn->query("CALL CapturadosPartida(" . (int) $partida['idguardado'] . ")");
while ($fila = $res->fetch_assoc()) {
    $capturados[] = $fila['nombre'];
}
$res->free();
while ($conn->more_results()) {
    $conn->next_result();
}

// Estado de la partida mientras juegas (se guarda en la sesión; "Guardar" lo manda a la base)
if (!isset($_SESSION['juego']) || $_SESSION['juego']['id'] != $idpartida) {
    $estado = [];
    $limpios = array_map('limpio', $NOMBRES);
    foreach ($capturados as $nom) {
        $i = array_search($nom, $limpios);
        if ($i !== false) {
            $estado[$i + 1] = 'c';
        }
    }
    $loc = $NODOS[0][0];
    foreach ($NODOS as $nd) {
        if ($nd[1] == $partida['puntoguardado']) {
            $loc = $nd[0];
        }
    }
    $partes = array_pad(explode(":", $partida['tiempodejuego']), 2, 0);
    $_SESSION['juego'] = [
        'id' => $idpartida, 'estado' => $estado, 'equipo' => [], 'loc' => $loc,
        'medallas' => [], 'base' => (int) $partes[0] * 60 + (int) $partes[1], 'inicio' => time()
    ];
}
$j = $_SESSION['juego'];
$loc = $j['loc'];

// Búsqueda, filtro y Pokémon abierto en el panel (vienen por la dirección)
$f = $_GET['f'] ?? 'all';
if (!in_array($f, ['all', 'c', 'v', 'u'])) {
    $f = 'all';
}
$q = trim($_GET['q'] ?? '');
$ver = (int) ($_GET['ver'] ?? 0);
if ($ver < 1 || $ver > 151) {
    $ver = 0;
}
$qs = http_build_query(['f' => $f, 'q' => $q]);
$volver = htmlspecialchars($qs . ($ver ? "&ver=$ver" : ""));

// Conteos y Pokémon visibles según búsqueda y filtro
$cuenta = ['c' => 0, 'v' => 0, 'u' => 0];
$visible = [];
$hayVisibles = false;
for ($n = 1; $n <= 151; $n++) {
    $e = $j['estado'][$n] ?? 'u';
    $cuenta[$e]++;
    $texto = sprintf("%03d ", $n) . strtolower($NOMBRES[$n - 1]);
    $visible[$n] = ($f == 'all' || $f == $e) && ($q == '' || strpos($texto, strtolower(ltrim($q, '#'))) !== false);
    if ($visible[$n]) {
        $hayVisibles = true;
    }
}
$pct = number_format($cuenta['c'] / 151 * 100, 1, ',', '');
$minutos = $j['base'] + intdiv(time() - $j['inicio'], 60);
$tiempo = sprintf("%02d:%02d", intdiv($minutos, 60), $minutos % 60);
$ETIQ = ['c' => 'Capturado', 'v' => 'Visto', 'u' => 'No visto'];
$PILLS = ['all' => "Todos · 151", 'c' => "Capturados · " . $cuenta['c'], 'v' => "Vistos sin capturar · " . $cuenta['v'], 'u' => "No vistos · " . $cuenta['u']];

// Información del Pokémon abierto (panel)
$info = null;
$lado = 'der';
if ($ver) {
    if (!isset($_SESSION['cache'][$ver])) {
        $_SESSION['cache'][$ver] = infoPokemon($ver);
    }
    $info = $_SESSION['cache'][$ver];
    foreach ($GRUPOS as [$ga, $gb]) {
        if ($ver >= $ga && $ver <= $gb && (($ver - $ga) % 6) >= 3) {
            $lado = 'izq';   // si está en la mitad derecha, el panel va a la izquierda
        }
    }
}

// Mapa: ciudad actual y ruta de gimnasios
$ciudad = $NODOS[0];
foreach ($NODOS as $nd) {
    if ($nd[0] == $loc) {
        $ciudad = $nd;
    }
}
$g = -1;
foreach ($GIM as $i => $gi) {
    if ($gi[2] == $loc) {
        $g = $i;
    }
}
$descCiudad = $g >= 0 ? $ORD[$g] . " parada de gimnasio. Líder: " . $GIM[$g][1] . "." : $ciudad[6];
$proxima = -1;
for ($i = 7; $i >= 0; $i--) {
    if (!in_array($i, $j['medallas'])) {
        $proxima = $i;
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Partida <?= $partida['numero'] ?> · Mi Pokédex</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="./css/estilo.css" rel="stylesheet">
<link href="./css/pokedex.css" rel="stylesheet">
</head>
<body>
<?php include 'navbar.php'; ?>

<?php if ($ver) { ?>
<!--PANEL DE INFORMACIÓN-->
<aside class="panel-info panel-<?= $lado ?>">
  <div class="d-flex justify-content-end">
    <a class="btn btn-danger rounded-circle cerrar" href="juego.php?<?= $qs ?>#pk<?= $ver ?>" aria-label="Cerrar"><svg viewBox="0 0 24 24"><path d="M5 5l14 14M19 5L5 19"/></svg></a>
  </div>
  <img class="grande" src="https://raw.githubusercontent.com/PokeAPI/sprites/master/sprites/pokemon/<?= $ver ?>.png" alt="<?= $NOMBRES[$ver - 1] ?>">
  <h3 class="text-center my-2">#<?= sprintf('%03d', $ver) ?> <?= $NOMBRES[$ver - 1] ?></h3>
  <?php
    $dentro = in_array($ver, $j['equipo']);
    $puede = $dentro || (($j['estado'][$ver] ?? '') == 'c' && count($j['equipo']) < 6);
  ?>
  <form method="post" action="php/logica_juego.php" class="text-center mb-3">
    <input type="hidden" name="accion" value="equipo">
    <input type="hidden" name="n" value="<?= $ver ?>">
    <input type="hidden" name="volver" value="<?= $volver ?>">
    <button type="submit" class="btn btn-sm <?= $dentro ? 'btn-outline-danger' : 'boton-rojo' ?>" <?= $puede ? '' : 'disabled' ?>
      title="<?= $puede ? '' : 'Marca este Pokémon como capturado (y el equipo admite hasta 6)' ?>"><?= $dentro ? 'Quitar del equipo' : 'Agregar al equipo' ?></button>
  </form>
  <?php if ($info) { ?>
  <dl>
    <dt>Altura</dt><dd><?= $info['altura'] ?></dd>
    <dt>Peso</dt><dd><?= $info['peso'] ?></dd>
    <dt>Dónde aparece</dt><dd><?= htmlspecialchars($info['lugares']) ?></dd>
    <dt>Evolución</dt><dd><?= implode("<br>", array_map('htmlspecialchars', $info['evo'])) ?></dd>
  </dl>
  <?php } else { ?>
  <p>No se pudo cargar la información. Revisa tu conexión e inténtalo de nuevo.</p>
  <?php } ?>
</aside>
<?php } ?>

<main class="container-xl py-4">
  <?php if (isset($_GET['guardado'])) { ?>
    <div class="alert alert-success py-2 small" role="alert">Partida guardada.</div>
  <?php } ?>

  <header class="mb-4 d-flex flex-wrap justify-content-between align-items-start gap-3">
    <div>
      <p class="eyebrow mb-2">Cuaderno de aventura / Kanto</p>
      <h1>Partida <?= $partida['numero'] ?> · Rojo Fuego</h1>
      <p class="text-secondary mb-0">Lleva el registro de tus capturas y consulta el mapa de Pokémon Rojo Fuego.</p>
    </div>
    <form action="php/logica_guardar.php" method="POST" class="text-md-end">
      <button type="submit" class="btn boton-rojo px-4">Guardar</button>
      <div class="small text-secondary mt-2">Último guardado: <strong><?= hace($partida['fechaguardado']) . ' · ' . date('H:i', strtotime($partida['fechaguardado'])) ?></strong></div>
      <div class="small text-secondary">Tiempo de juego: <strong><?= $tiempo ?></strong></div>
    </form>
  </header>

  <section class="caja row g-0 mb-3">
    <div class="col-md-8 p-4 border-end">
      <p class="eyebrow mb-3">Pokédex completada</p>
      <div class="d-flex align-items-baseline gap-3"><span class="big"><?= $pct ?> %</span><span class="small text-secondary"><?= $cuenta['c'] ?> de 151 capturados</span></div>
      <div class="progress mt-3"><div class="progress-bar" style="width:<?= $cuenta['c'] / 151 * 100 ?>%"></div></div>
    </div>
    <div class="col-md-4 p-4">
      <p class="eyebrow mb-3">Capturados</p>
      <div class="big"><?= $cuenta['c'] ?></div>
      <div class="small text-secondary mt-2">En tu colección</div>
    </div>
  </section>

  <div class="d-flex flex-wrap align-items-center gap-2 mb-5">
    <span class="eyebrow me-2">Equipo actual</span>
    <div class="d-flex flex-wrap gap-2">
      <?php if (count($j['equipo']) == 0) { ?>
        <span class="small text-secondary">Aún sin equipo. Captura un Pokémon y agrégalo desde su lupa.</span>
      <?php } ?>
      <?php foreach ($j['equipo'] as $n) { ?>
        <a class="chip text-decoration-none text-dark" href="juego.php?<?= $qs ?>&ver=<?= $n ?>#pk<?= $n ?>">
          <img src="https://raw.githubusercontent.com/PokeAPI/sprites/master/sprites/pokemon/<?= $n ?>.png" alt=""> <?= $NOMBRES[$n - 1] ?>
        </a>
      <?php } ?>
    </div>
  </div>

  <!--POKÉDEX-->
  <section class="mb-5">
    <h2>Pokédex de Kanto · 151 Pokémon</h2>
    <p class="text-secondary">Pokédex regional de Rojo Fuego. Cada casilla representa una especie, no una evolución pendiente.</p>
    <div class="caja p-3 mb-3">
      <form method="get" action="juego.php" class="input-group mb-3">
        <input type="hidden" name="f" value="<?= $f ?>">
        <span class="input-group-text bg-white border-end-0"><svg viewBox="0 0 24 24"><circle cx="10" cy="10" r="6"/><path d="M15 15l6 6"/></svg></span>
        <input type="search" name="q" value="<?= htmlspecialchars($q) ?>" class="form-control border-start-0" placeholder="Buscar por nombre o número de Pokédex…" aria-label="Buscar">
        <button type="submit" class="btn boton-rojo">Buscar</button>
      </form>
      <div class="d-flex flex-wrap gap-2">
        <?php foreach ($PILLS as $k => $texto) { ?>
          <a class="pill text-decoration-none <?= $f == $k ? 'on' : '' ?>" href="juego.php?f=<?= $k ?>&q=<?= urlencode($q) ?>"><?= $texto ?></a>
        <?php } ?>
      </div>
    </div>
    <div class="leyenda mb-4">
      <span class="eyebrow">Estados</span>
      <span class="ok"><span class="chk"></span> Capturado</span>
      <span><span class="dot"></span> Visto sin capturar</span>
      <span><span class="dot vacio"></span> No visto</span>
    </div>

    <?php if (!$hayVisibles) { ?>
      <p class="text-secondary">Ningún Pokémon coincide con la búsqueda.</p>
    <?php } ?>

    <?php foreach ($GRUPOS as [$ga, $gb]) {
        $hay = false;
        for ($n = $ga; $n <= $gb; $n++) {
            if ($visible[$n]) {
                $hay = true;
            }
        }
        if (!$hay) {
            continue;
        } ?>
    <div class="mb-4">
      <p class="eyebrow mb-3" style="font-size:13px">#<?= sprintf('%03d', $ga) ?> — #<?= sprintf('%03d', $gb) ?></p>
      <div class="grid">
        <?php for ($n = $ga; $n <= $gb; $n++) {
            if (!$visible[$n]) {
                continue;
            }
            $e = $j['estado'][$n] ?? 'u';
            $nombre = $NOMBRES[$n - 1]; ?>
        <form id="pk<?= $n ?>" class="pk <?= $e == 'c' ? 'c' : '' ?>" method="post" action="php/logica_juego.php">
          <input type="hidden" name="n" value="<?= $n ?>">
          <input type="hidden" name="volver" value="<?= $volver ?>">
          <div class="d-flex justify-content-between">
            <span class="num">#<?= sprintf('%03d', $n) ?></span>
            <button type="submit" name="accion" value="visto" class="et" title="Cambiar entre visto y no visto"><?= $ETIQ[$e] ?></button>
          </div>
          <div class="thumb"><img src="https://raw.githubusercontent.com/PokeAPI/sprites/master/sprites/pokemon/<?= $n ?>.png" alt="<?= $nombre ?>" loading="lazy"></div>
          <h3 class="nombre"><?= $nombre ?></h3>
          <div class="d-flex align-items-center gap-2">
            <a class="btn rounded-circle lupa" href="juego.php?<?= $qs ?>&ver=<?= $n ?>#pk<?= $n ?>" aria-label="Ver información de <?= $nombre ?>"><svg viewBox="0 0 24 24"><circle cx="10" cy="10" r="6"/><path d="M15 15l6 6"/></svg></a>
            <button type="submit" name="accion" value="capturar" class="marcar-btn"><span class="caja-marca"><?= $e == 'c' ? '✓' : '' ?></span><?= $e == 'c' ? 'Capturado' : 'Marcar captura' ?></button>
          </div>
        </form>
        <?php } ?>
      </div>
    </div>
    <?php } ?>
  </section>

  <!--MAPA-->
  <section id="mapa">
    <h2 class="mb-3">Mapa de Kanto</h2>
    <div class="row g-3">
      <div class="col-lg-8">
        <div class="caja mapa">
          <div class="d-flex justify-content-between mb-2"><p class="eyebrow">Kanto / Rojo Fuego</p><p class="eyebrow">N ↑</p></div>
          <svg viewBox="0 0 980 595" role="img" aria-label="Mapa esquemático de Kanto">
            <path d="M12,320 L150,332 L300,385 L420,455 L552,420 L560,365 L610,368 L670,432 L860,428 L946,382 L972,380 L972,595 L12,595Z" fill="#eaf0f5"/>
            <?php foreach ($TIERRA as $p) { ?><polyline class="tierra" points="<?= $p ?>"/><?php } ?>
            <?php foreach ($MAR as $p) { ?><polyline class="mar" points="<?= $p ?>"/><?php } ?>
            <?php foreach ($RUTAS as $r) { ?><text class="rt" x="<?= $r[0] ?>" y="<?= $r[1] ?>"><?= $r[2] ?></text><?php } ?>
            <?php foreach ($NODOS as $nd) {
                $x = $nd[2]; $y = $nd[3]; $actual = ($nd[0] == $loc); ?>
            <a class="nodo <?= $actual ? 'actual' : '' ?>" href="php/logica_juego.php?accion=ubicacion&amp;id=<?= $nd[0] ?>&amp;volver=<?= urlencode($qs) ?>" aria-label="<?= $nd[1] ?>">
              <rect class="hit" x="<?= $x - 16 ?>" y="<?= $y - 16 ?>" width="32" height="32"/>
              <?php if ($actual) { ?><circle class="aro" cx="<?= $x ?>" cy="<?= $y ?>" r="14"/><?php } ?>
              <rect class="sq" x="<?= $x - 6 ?>" y="<?= $y - 6 ?>" width="12" height="12" rx="2"/>
              <text x="<?= $x + $nd[4] ?>" y="<?= $y + $nd[5] ?>"><?= $nd[1] ?></text>
            </a>
            <?php } ?>
          </svg>
          <div class="leyenda mt-2" style="font-size:11px"><span>☐ Ciudad / lugar</span><span>Ruta terrestre</span><span>Ruta marítima</span><span class="ok">● Ubicación actual</span></div>
        </div>
        <p class="small text-secondary mt-3">Mapa esquemático, no a escala. Conexiones simplificadas de Kanto; no incluye interiores, todas las rutas ni las Islas Sete.</p>
      </div>
      <div class="col-lg-4">
        <div class="caja p-4">
          <p class="eyebrow mb-2">Ubicación actual</p>
          <h2 id="ciudad"><?= $ciudad[1] ?></h2>
          <p class="text-secondary"><?= $descCiudad ?></p>
          <hr>
          <h3 class="h6 fw-bold mb-3">Ruta de gimnasios · <?= count($j['medallas']) ?> de 8</h3>
          <form method="post" action="php/logica_juego.php">
            <input type="hidden" name="accion" value="medalla">
            <input type="hidden" name="volver" value="<?= $volver ?>">
            <ul class="gim">
              <?php foreach ($GIM as $i => $gi) { ?>
              <li><button type="submit" name="i" value="<?= $i ?>">
                <?php if (in_array($i, $j['medallas'])) { ?><span class="m">✓</span><?php } else { ?><span class="m vacio"></span><?php } ?>
                <span><?= $gi[0] ?> · <?= $gi[1] ?></span><?php if ($i == $proxima) { ?><span class="prox">Próxima</span><?php } ?>
              </button></li>
              <?php } ?>
            </ul>
          </form>
        </div>
      </div>
    </div>
  </section>
</main>
</body>
</html>
