<?php
declare(strict_types=1);

// Taller Moreno. Guardar en scripts/, fuera del directorio web.
// php scripts/crear_admin.php --comprobar   Solo consulta el esquema y el estado.
// php scripts/crear_admin.php --crear       Solo para una instalación nueva.
// El esquema de personal no incluye roles. Se crea la primera cuenta de acceso.
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
ini_set('display_errors', '0');
ini_set('zend.exception_ignore_args', '1');

function tmAbortar(string $mensaje): never
{
    fwrite(STDERR, $mensaje . PHP_EOL);
    exit(1);
}

function tmLeer(string $mensaje): string
{
    fwrite(STDERR, $mensaje);
    $linea = fgets(STDIN);
    if ($linea === false) {
        tmAbortar('Entrada interrumpida.');
    }
    return trim($linea);
}

// Bash lee sin eco del terminal. La clave viaja por una tubería privada,
// nunca como argumento, variable de entorno o archivo temporal.
function tmClave(string $mensaje): string
{
    fwrite(STDERR, $mensaje);
    $proceso = proc_open(
        ['/bin/bash', '--noprofile', '--norc', '-c',
         'IFS= read -r -s clave || exit 1; printf "%s" "$clave"'],
        [0 => STDIN, 1 => ['pipe', 'w'], 2 => STDERR],
        $tubos, null, ['PATH' => '/usr/bin:/bin']
    );
    if (!is_resource($proceso)) {
        tmAbortar('No se pudo iniciar la lectura oculta.');
    }
    $valor = stream_get_contents($tubos[1]);
    fclose($tubos[1]);
    fwrite(STDERR, PHP_EOL);
    if (proc_close($proceso) !== 0 || $valor === false) {
        tmAbortar('Lectura cancelada.');
    }
    return $valor;
}

function tmHayPersonal(mysqli $db): bool
{
    return $db->query('SELECT id, nombre, email FROM personal LIMIT 1')->num_rows > 0;
}

$modo = $argv[1] ?? '--comprobar';
if ($argc > 2 || !in_array($modo, ['--comprobar', '--crear'], true)) {
    tmAbortar('Uso: php scripts/crear_admin.php [--comprobar|--crear]');
}
if (!extension_loaded('mysqli') || !extension_loaded('mbstring')
    || !in_array('argon2id', password_algos(), true)) {
    tmAbortar('Se necesitan mysqli, mbstring y Argon2id en PHP CLI.');
}

try {
    $ruta = dirname(__DIR__) . '/app/db.php';
    if (!is_readable($ruta)) {
        tmAbortar('No se encuentra app/db.php. Revisa la ubicación y los permisos.');
    }
    require $ruta;
    if (!(($conn ?? null) instanceof mysqli)) {
        tmAbortar('Se esperaba una conexión mysqli en $conn desde app/db.php.');
    }
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    $conn->set_charset('utf8mb4');
    $base = $conn->query('SELECT DATABASE()')->fetch_row()[0];
    if ($base !== 'tallermoreno') {
        tmAbortar('La base seleccionada no es tallermoreno. Operación cancelada.');
    }
    $campo = $conn->query("SHOW COLUMNS FROM personal LIKE 'password'")->fetch_assoc();
    if (!$campo || !preg_match('/^varchar\(([0-9]+)\)$/i', $campo['Type'], $m)
        || (int)$m[1] < 255 || $campo['Null'] !== 'NO') {
        tmAbortar('Revisa personal.password. Se espera VARCHAR(255) NOT NULL o mayor.');
    }
    $ocupada = tmHayPersonal($conn);
    echo "Base tallermoreno y columna password comprobadas.\n";
    if ($modo === '--comprobar') {
        echo $ocupada ? "Ya hay personal. Alta inicial bloqueada.\n"
                      : "Tabla personal vacía. Alta inicial pendiente.\n";
        echo "Comprobación finalizada sin cambios.\n";
        exit(0);
    }
    if ($ocupada) {
        tmAbortar('Ya existe personal. No se creará otra cuenta.');
    }
    if (!stream_isatty(STDIN) || !function_exists('proc_open') || !is_executable('/bin/bash')) {
        tmAbortar('El alta requiere un terminal interactivo, Bash y proc_open.');
    }
    $nombre = tmLeer('Nombre completo: ');
    $correo = tmLeer('Correo electrónico: ');
    if ($nombre === '' || !mb_check_encoding($nombre, 'UTF-8')
        || mb_strlen($nombre, 'UTF-8') > 80 || preg_match('/\p{C}/u', $nombre)) {
        tmAbortar('Nombre no válido. Usa de 1 a 80 caracteres visibles.');
    }
    if (strlen($correo) > 120 || !filter_var($correo, FILTER_VALIDATE_EMAIL)) {
        tmAbortar('Correo no válido o de más de 120 caracteres.');
    }
    $clave = tmClave('Contraseña nueva (15 a 128 caracteres): ');
    if (!mb_check_encoding($clave, 'UTF-8') || trim($clave) === ''
        || mb_strlen($clave, 'UTF-8') < 15 || mb_strlen($clave, 'UTF-8') > 128) {
        tmAbortar('La contraseña no cumple los requisitos.');
    }
    if (!hash_equals($clave, tmClave('Repite la contraseña: '))) {
        tmAbortar('Las contraseñas no coinciden.');
    }
    $hash = password_hash($clave, PASSWORD_ARGON2ID);
    unset($clave);
    if (tmLeer('Escribe CREAR para confirmar la primera cuenta en tallermoreno: ') !== 'CREAR') {
        tmAbortar('Alta cancelada.');
    }

    // Serializar altas concurrentes de este script y volver a verificar la tabla.
    $bloqueo = $conn->query("SELECT GET_LOCK('tallermoreno.alta_inicial', 5)")->fetch_row()[0];
    if ((int)$bloqueo !== 1) {
        tmAbortar('No se pudo reservar el alta inicial.');
    }
    try {
        if (tmHayPersonal($conn)) {
            throw new LogicException();
        }
        $stmt = $conn->prepare('INSERT INTO personal (nombre, email, password) VALUES (?, ?, ?)');
        $stmt->bind_param('sss', $nombre, $correo, $hash);
        $stmt->execute();
        if ($stmt->affected_rows !== 1) {
            throw new RuntimeException();
        }
        $conn->commit();
        echo "Primera cuenta creada.\n";
    } finally {
        $conn->query("SELECT RELEASE_LOCK('tallermoreno.alta_inicial')");
    }
} catch (Throwable $e) {
    tmAbortar('Operación interrumpida. Revisa la configuración de PHP CLI, la conexión y los permisos. Comprueba el estado con --comprobar antes de reintentar.');
}
