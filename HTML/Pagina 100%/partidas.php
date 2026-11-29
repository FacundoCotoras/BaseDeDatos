<?php
session_start();
if (!isset($_SESSION['usuario_id'])) {
    header("Location: IniciarSesion.php");
    exit();
}
ob_start();            // conexion.php trae un HTML al final; esto lo descarta
include 'php/conexion.php';
ob_end_clean();
$conn->set_charset("utf8mb4");

$idusuario = (int) $_SESSION['usuario_id'];
$res = $conn->query("CALL ListarPartidas($idusuario)");
if (!$res) {
    die("Falta crear los procedimientos: importa de nuevo Codigo_PP.sql");
}
$partidas = $res->fetch_all(MYSQLI_ASSOC);

include 'php/funciones.php';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="./css/estilo.css">
    <title>Mis partidas · Mi Pokédex</title>
</head>
<body>
    <?php include 'navbar.php'; ?>

    <!--PARTIDAS-->
    <main class="container-xl py-5">
        <header class="mb-4">
            <p class="etiqueta mb-2">Cuaderno de aventura / Kanto</p>
            <h1 class="titulo-pagina">Bienvenido de nuevo, <?php echo htmlspecialchars($_SESSION['nombre_usuario']); ?>.</h1>
            <p class="text-secondary">Elige una partida para continuar tu aventura o crea una nueva.</p>
        </header>

        <div class="d-flex justify-content-between align-items-center mb-1">
            <h2 class="h4 fw-bold mb-0">Mis partidas <span class="contador"><?php echo count($partidas); ?></span></h2>
            <form action="php/logica_nueva_partida.php" method="POST">
                <button type="submit" class="btn boton-rojo btn-sm">+ Nueva partida</button>
            </form>
        </div>
        <p class="small text-secondary mb-4">Cada aventura tiene su propio progreso.</p>

        <?php if (count($partidas) == 0) { ?>
            <div class="tarjeta p-4 text-center text-secondary">
                Todavía no tienes partidas. Crea la primera con el botón «Nueva partida».
            </div>
        <?php } else { ?>
        <div class="row row-cols-1 row-cols-md-2 row-cols-lg-3 g-4">
            <?php foreach ($partidas as $i => $p) {
                $ultima = ($i == 0);
                $numero = $p['numero'];
            ?>
            <div class="col">
                <article class="partida <?php echo $ultima ? 'partida-ultima' : ''; ?>">
                    <div class="d-flex justify-content-between align-items-center">
                        <span class="etiqueta">Rojo Fuego</span>
                        <?php if ($ultima) { ?>
                            <span class="insignia">Última partida</span>
                        <?php } else { ?>
                            <span class="small text-secondary"><?php echo hace($p['fechaguardado']); ?></span>
                        <?php } ?>
                    </div>
                    <h3 class="h5 fw-bold mt-3">Partida <?php echo $numero; ?></h3>
                    <p class="small text-secondary mb-3"><?php echo htmlspecialchars($p['puntoguardado']); ?></p>

                    <div class="dato"><span>Tiempo de juego</span><strong><?php echo htmlspecialchars($p['tiempodejuego']); ?></strong></div>
                    <div class="dato mb-3"><span>Último guardado</span><strong><?php echo hace($p['fechaguardado']); ?></strong></div>

                    <?php if ($ultima) { ?>
                        <a href="php/elegir_partida.php?id=<?php echo $p['idpartida']; ?>" class="btn boton-rojo w-100">Continuar partida →</a>
                    <?php } else { ?>
                        <a href="php/elegir_partida.php?id=<?php echo $p['idpartida']; ?>" class="btn boton-borde w-100">Abrir partida →</a>
                    <?php } ?>
                </article>
            </div>
            <?php } ?>
        </div>
        <?php } ?>
    </main>
    <!--PARTIDAS-->

    <?php include 'pie.php'; ?>
</body>
</html>
