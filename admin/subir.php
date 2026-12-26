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
    <title>Subir foto - Taller Moreno</title>
</head>
<body>

<h2>Foto del vehiculo</h2>

<?php if ($mensaje !== '') { ?>
    <p><?php echo escapar($mensaje); ?></p>
<?php } ?>

<p>Formatos permitidos: JPEG y PNG.</p>
<p>Tamano maximo: 2 MB.</p>

<form method="post" action="subir.php"
      enctype="multipart/form-data">

    <?php echo campoCSRF(); ?>

    <input type="file"
           name="foto"
           accept="image/jpeg,image/png"
           required>

    <button type="submit">Guardar</button>

</form>

<p><a href="panel.php">Volver al panel</a></p>

</body>
</html>
