<?php
// Panel de citas y presupuestos del taller

// Comprobar autenticacion del usuario
require_once __DIR__ . '/../app/auth.php';

// Conexion a la base de datos
require_once __DIR__ . '/../app/db.php';

// Cargar tarifas
require_once __DIR__ . '/../app/tarifas.php';

// Funciones comunes de seguridad
require_once __DIR__ . '/../app/funciones.php';

// Proteccion frente a CSRF
require_once __DIR__ . '/../app/csrf.php';

// Procesar modificaciones de citas
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Verificar el token CSRF
    verificarCSRF();

    $cambioEstado = isset($_POST['cita_id'], $_POST['estado']);
    $nuevaNota = isset($_POST['nota_id'], $_POST['nota']);

    // Rechazar solicitudes incompletas o ambiguas
    if ($cambioEstado === $nuevaNota) {
        http_response_code(400);
        exit('Solicitud incorrecta');
    }

    // Validar el identificador de la cita
    $id = filter_var(
        $cambioEstado ? $_POST['cita_id'] : $_POST['nota_id'],
        FILTER_VALIDATE_INT,
        ['options' => ['min_range' => 1, 'max_range' => 2147483647]]
    );

    if ($id === false) {
        http_response_code(400);
        exit('Identificador de cita incorrecto');
    }

    // Cambio de estado de una cita
    if ($cambioEstado) {

        $estado = $_POST['estado'];

        $estadosPermitidos = [
            'pendiente',
            'en_taller',
            'listo',
            'entregado'
        ];

        if (!in_array($estado, $estadosPermitidos, true)) {
            http_response_code(400);
            exit('Estado no permitido');
        }

        $stmt = mysqli_prepare(
            $conn,
            "UPDATE citas SET estado = ? WHERE id = ?"
        );

        mysqli_stmt_bind_param($stmt, 'si', $estado, $id);

    } else {

        // Añadir una observacion a una cita
        $nota = $_POST['nota'];

        if (!is_string($nota)
            || trim($nota) === ''
            || strlen($nota) > 1000) {

            http_response_code(400);
            exit('Observacion incorrecta');
        }

        $nota = trim($nota);

        $stmt = mysqli_prepare(
            $conn,
            "UPDATE citas
             SET observaciones = CONCAT_WS(' ', observaciones, ?)
             WHERE id = ?"
        );

        mysqli_stmt_bind_param($stmt, 'si', $nota, $id);
    }

    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);

    // Evitar repetir la operacion al actualizar la pagina
    header('Location: panel.php', true, 303);
    exit;
}
$res = mysqli_query($conn, 'SELECT c.id, c.fecha, c.matricula, c.tipo, c.estado, c.observaciones, cl.nombre AS cliente
                            FROM citas c JOIN clientes cl ON cl.id = c.cliente_id
                            ORDER BY c.fecha');
?>
<!DOCTYPE html>
<html lang="es">
<head><meta charset="utf-8"><title>Panel de citas — Taller Moreno</title></head>
<body>
<h2>Citas de la semana - bienvenido,
    <?php echo escapar($_SESSION['usuario']); ?>
</h2>

<table border="1" cellpadding="6">
    <tr>
        <th>Fecha</th>
        <th>Cliente</th>
        <th>Matricula</th>
        <th>Tipo</th>
        <th>Precio</th>
        <th>Estado</th>
        <th>Observaciones</th>
    </tr>

    <?php while ($fila = mysqli_fetch_assoc($res)) { ?>
    <tr>
        <td><?php echo escapar($fila['fecha']); ?></td>
        <td><?php echo escapar($fila['cliente']); ?></td>
        <td><?php echo escapar($fila['matricula']); ?></td>
        <td><?php echo escapar($fila['tipo']); ?></td>
        <td><?php echo escapar(calcular_precio($fila['tipo'], 60, 2)); ?> EUR</td>
        <td><?php echo escapar($fila['estado']); ?></td>
        <td><?php echo escapar($fila['observaciones']); ?></td>
    </tr>
    <?php } ?>
</table>
  <h3>Cambiar estado de una cita</h3>
  <form method="post" action="panel.php">

<?php echo campoCSRF(); ?>

    Cita nº: <input name="cita_id" size="4">
    Estado: <select name="estado"><option>pendiente</option><option>en_taller</option><option>listo</option><option>entregado</option></select>
    <button type="submit">Actualizar</button>
  </form>

  <h3>Añadir nota a una cita</h3>
  <form method="post" action="panel.php">
<?php echo campoCSRF(); ?>
    Cita nº: <input name="nota_id" size="4">
    Nota: <input name="nota" size="40">
    <button type="submit">Añadir nota</button>
  </form>

<p>
    <a href="subir.php">Subir foto del coche</a> ·
    <a href="presupuesto.php">Ver presupuesto</a> ·
<a href="presupuesto.php?descargar=1">Descargar presupuesto</a> ·
    <a href="info.php">Estado del servidor</a>
</p>

<form method="post" action="salir.php">
    <?php echo campoCSRF(); ?>
    <button type="submit">Salir</button>
</form>

</body>
</html>
