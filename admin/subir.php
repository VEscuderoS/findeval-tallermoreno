<?php

// Subida segura de fotografias del taller

// Comprobar autenticacion
require_once __DIR__ . '/../app/auth.php';

// Cargar configuracion
require_once __DIR__ . '/../app/config.php';

// Funciones de codificacion HTML
require_once __DIR__ . '/../app/funciones.php';

// Proteccion CSRF
require_once __DIR__ . '/../app/csrf.php';

// Validacion y almacenamiento seguro de imagenes
require_once __DIR__ . '/../app/imagenes.php';

$mensaje = '';

// Procesar la subida de fotografias
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Comprobar token CSRF
    verificarCSRF();

    try {

        // Comprobar que se ha recibido un archivo
        if (!isset($_FILES['foto']) ||
            !is_array($_FILES['foto'])) {

            throw new InvalidArgumentException(
                'Debe seleccionar una fotografia'
            );
        }

        // Comprobar el limite de subida de PHP
        if (in_array(
            $_FILES['foto']['error'] ?? null,
            [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE],
            true
        )) {
            http_response_code(413);
            $mensaje = 'La fotografia supera el limite de 2 MB';

        } else {

            // Validar y almacenar la imagen
            $nombre = guardarImagen($_FILES['foto']);

            $mensaje = 'Fotografia guardada correctamente: '
                . $nombre;
        }

    } catch (InvalidArgumentException $e) {

        // Error de validacion
        http_response_code(400);
        $mensaje = $e->getMessage();

    } catch (Throwable $e) {

        // Registrar el error sin mostrar detalles internos
        error_log('Error en subida de imagen: '
            . $e->getMessage());

        http_response_code(500);
        $mensaje = 'No se pudo guardar la fotografia';
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Subir fotografía · Taller Moreno</title>
    <link rel="stylesheet" href="panel.css?v=<?= filemtime(__DIR__ . '/panel.css') ?>">
</head>
<body class="tm">
<header class="bar">
    <div class="wrap">
        <div class="brand"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 5a6 6 0 0 1-7.5 7.5L5 21a2 2 0 0 1-3-3l8.5-8.5A6 6 0 0 1 18 2l-4 4 4 3z"/></svg> TALLER MORENO</div>
        <div class="account">
            <?php
            $tmNombre = trim((string) $_SESSION['usuario']);
            preg_match_all('/(?:^|\s)(\p{L})/u', $tmNombre, $tmIniciales);
            ?>
            <span class="avatar" aria-hidden="true"><?= escapar(implode('', array_slice($tmIniciales[1] ?? [], 0, 2))) ?></span>
            <?= escapar($tmNombre) ?>
            <form method="post" action="salir.php">
                <?= campoCSRF() ?>
                <button type="submit"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 3H3v18h6M10 12h11m-5-5 5 5-5 5"/></svg>Salir</button>
            </form>
        </div>
    </div>
</header>
<main class="wrap">
    <div class="tools">
        <div><p class="kicker">Archivo del taller</p><h1>Fotografía del vehículo</h1></div>
        <a class="btn" href="panel.php">← Volver al panel</a>
    </div>
    <section class="card editor upload">
        <h2><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 7h5l2-3h6l2 3h5v13H2zM16 13a4 4 0 1 1-8 0 4 4 0 1 1 8 0"/></svg>Subir foto</h2>
        <?php if ($mensaje !== '') { ?>
            <p class="notice <?= http_response_code() >= 400 ? 'bad' : 'good' ?>" role="status"><?= escapar($mensaje) ?></p>
        <?php } ?>
        <form method="post" action="subir.php" enctype="multipart/form-data">
            <?= campoCSRF() ?>
            <label for="foto">Selecciona una fotografía</label>
            <p class="help" id="limites">JPEG o PNG de hasta 2 MB. Máximo 4096 px por lado y 12 megapíxeles.</p>
            <input id="foto" type="file" name="foto" accept="image/jpeg,image/png" aria-describedby="limites" required>
            <button type="submit" class="primary">Guardar fotografía</button>
        </form>
    </section>
</main>
</body>
</html>
