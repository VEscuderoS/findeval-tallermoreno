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
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Panel de citas · Taller Moreno</title>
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
        <div><p class="kicker">Agenda del taller</p><h1>Gestión de citas</h1></div>
        <nav class="actions" aria-label="Fotografías y presupuestos">
            <a class="btn primary" href="subir.php"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 7h5l2-3h6l2 3h5v13H2zM16 13a4 4 0 1 1-8 0 4 4 0 1 1 8 0"/></svg>Subir foto</a>
            <a class="btn" href="presupuesto.php"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 2h10l4 4v16H5zM14 2v6h5M9 12h6M9 16h6"/></svg>Ver presupuesto</a>
            <a class="btn" href="presupuesto.php?descargar=1" aria-label="Descargar presupuesto"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3v12m-5-5 5 5 5-5M3 16v5h18v-5"/></svg>Descargar</a>
        </nav>
    </div>
    <?php
    $tmEstados = ['pendiente' => 'Pendiente', 'en_taller' => 'En taller',
                  'listo' => 'Listo', 'entregado' => 'Entregado'];
    $tmHayCitas = mysqli_num_rows($res) > 0;
    ?>
    <div class="card scroll" tabindex="0" role="region" aria-label="Listado de citas">
        <table aria-label="Gestión de citas">
            <thead>
                <tr>
                    <th scope="col">N.º</th><th scope="col">Fecha</th>
                    <th scope="col">Cliente</th><th scope="col">Matrícula</th>
                    <th scope="col">Tipo</th><th scope="col">Precio</th>
                    <th scope="col">Estado</th><th scope="col">Observaciones</th>
                </tr>
            </thead>
            <tbody>
            <?php while ($fila = mysqli_fetch_assoc($res)) {
                $tmEstado = (string) $fila['estado'];
                $tmFecha = (string) $fila['fecha'];
                if (preg_match('/^\d{4}-\d{2}-\d{2}$/D', $tmFecha)) {
                    $tmFecha = implode('/', array_reverse(explode('-', $tmFecha)));
                }
            ?>
                <tr>
                    <td><span class="num">#<?= (int) $fila['id'] ?></span></td>
                    <td><?= escapar($tmFecha) ?></td>
                    <td><?= escapar($fila['cliente']) ?></td>
                    <td><span class="plate"><?= escapar($fila['matricula']) ?></span></td>
                    <td><?= escapar(strtr(ucfirst((string) $fila['tipo']), ['Revision' => 'Revisión', 'Emision' => 'Emisión'])) ?></td>
                    <td><?= escapar(calcular_precio($fila['tipo'], 60, 2)) ?> €</td>
                    <td><span class="badge" data-estado="<?= escapar($tmEstado) ?>"><?= escapar($tmEstados[$tmEstado] ?? $tmEstado) ?></span></td>
                    <td><?= escapar($fila['observaciones'] ?? '') ?></td>
                </tr>
            <?php } ?>
            </tbody>
        </table>
        <?php if (!$tmHayCitas) { ?><p class="empty">No hay citas registradas.</p><?php } ?>
    </div>
    <div class="grid">
        <section class="card editor">
            <h2><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 6h4m4 0h10M3 18h10m4 0h4M7 3v6h4V3zM13 15v6h4v-6z"/></svg>Cambiar estado</h2>
            <form class="fields" method="post" action="panel.php">
                <?= campoCSRF() ?>
                <label>N.º de cita<input name="cita_id" type="number" min="1" required></label>
                <label>Estado
                    <select name="estado" required>
                        <?php foreach ($tmEstados as $tmValor => $tmEtiqueta) { ?>
                        <option value="<?= escapar($tmValor) ?>"><?= escapar($tmEtiqueta) ?></option>
                        <?php } ?>
                    </select>
                </label>
                <button type="submit" class="primary">Actualizar</button>
            </form>
        </section>
        <section class="card editor">
            <h2><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 3H4v18h16V11M10 11l9-9 3 3-9 9-4 1z"/></svg>Añadir nota</h2>
            <form class="fields" method="post" action="panel.php">
                <?= campoCSRF() ?>
                <label>N.º de cita<input name="nota_id" type="number" min="1" required></label>
                <label>Nota<input name="nota" maxlength="1000" placeholder="Escribe una observación" required></label>
                <button type="submit" class="primary">Añadir nota</button>
            </form>
        </section>
    </div>
    <?php if (is_file(__DIR__ . '/info.php')) { ?>
        <p class="foot"><a href="info.php">Estado del servidor</a></p>
    <?php } ?>
</main>
</body>
</html>
