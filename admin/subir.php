<?php
// Subida de fotografías del vehículo que trae el cliente
require_once __DIR__ . '/../app/auth.php';
require_once __DIR__ . '/../app/config.php';
require_once __DIR__ . '/../app/funciones.php';

// Proteccion frente a CSRF
require_once __DIR__ . '/../app/csrf.php';

$mensaje = '';

// Validar token antes de procesar la subida
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verificarCSRF();
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['foto'])) {
    $destino = RUTA_UPLOADS . '/' . $_FILES['foto']['name'];
    if (move_uploaded_file($_FILES['foto']['tmp_name'], $destino)) {
$mensaje = 'Foto guardada: ' . $_FILES['foto']['name'];
    } else {
        $mensaje = 'No se pudo guardar la foto';
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head><meta charset="utf-8"><title>Subir foto — Taller Moreno</title></head>
<body>
  <h2>Foto del vehiculo</h2>
<?php if ($mensaje) { ?>
    <p><?php echo escapar($mensaje); ?></p>
<?php } ?>
  <form method="post" action="subir.php" enctype="multipart/form-data">
<?php echo campoCSRF(); ?>
    <input type="file" name="foto" accept="image/*">
    <button type="submit">Guardar</button>
  </form>
  <p><a href="panel.php">Volver al panel</a></p>
</body>
</html>
