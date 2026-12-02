<?php
session_start();
if (!isset($_SESSION['usuario_id']) || !isset($_SESSION['partida_id'])) {
    header("Location: partidas.php");
    exit();
}
$errores = [
    'vacio' => 'Completa todos los campos con valores válidos.',
    'foto' => 'La foto tiene que ser un archivo .png.',
    'subida' => 'No se pudo guardar la foto. Inténtalo de nuevo.'
];
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="./css/estilo.css">
    <title>Agregar Pokémon · Mi Pokédex</title>
</head>
<body>
    <?php include 'navbar.php'; ?>

    <!--FORM DE AGREGAR POKÉMON-->
    <main class="container-xl py-5">
        <div class="row justify-content-center">
            <div class="col-md-8 col-lg-5">
                <div class="tarjeta p-4">
                    <h2 class="h3 fw-bold">Agregar Pokémon</h2>
                    <p class="small text-secondary">Completa los datos y quedará guardado en tu Pokédex.</p>
                    <?php if (isset($_GET['error']) && isset($errores[$_GET['error']])) { ?>
                    <div class="alert alert-danger py-2 small" role="alert"><?php echo $errores[$_GET['error']]; ?></div>
                    <?php } ?>
                    <form action="php/logica_agregar.php" method="POST" enctype="multipart/form-data">
                        <div class="mb-3">
                            <label for="nombre" class="form-label">Nombre</label>
                            <input type="text" class="form-control" id="nombre" name="nombre" placeholder="Example: Pikachu" maxlength="100" required>
                        </div>
                        <div class="row">
                            <div class="col-6 mb-3">
                                <label for="altura" class="form-label">Altura (m)</label>
                                <input type="number" class="form-control" id="altura" name="altura" placeholder="Example: 0.4" step="0.01" min="0.01" max="999.99" required>
                            </div>
                            <div class="col-6 mb-3">
                                <label for="peso" class="form-label">Peso (kg)</label>
                                <input type="number" class="form-control" id="peso" name="peso" placeholder="Example: 6" step="0.01" min="0.01" max="999.99" required>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label for="foto" class="form-label">Foto (.png)</label>
                            <input type="file" class="form-control" id="foto" name="foto" accept=".png,image/png" required>
                        </div>
                        <button type="submit" class="btn boton-rojo w-100 mt-1">Guardar Pokémon</button>
                        <a href="juego.php" class="btn boton-borde w-100 mt-2">Cancelar</a>
                    </form>
                </div>
            </div>
        </div>
    </main>
    <!--FORM DE AGREGAR POKÉMON-->

    <?php include 'pie.php'; ?>
</body>
</html>
