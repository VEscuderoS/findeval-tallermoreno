<?php

// Pruebas de caducidad de sesiones desde terminal

if (PHP_SAPI !== 'cli') {
    exit;
}

$caso = $argv[1] ?? '';

$pruebas = [
    'activa' => [300, 30, false],
    'inactividad' => [1200, 901, true],
    'duracion' => [28801, 10, true]
];

if (!isset($pruebas[$caso])) {
    exit("Caso de prueba incorrecto\n");
}

[$duracion, $inactividad, $debeCaducar] = $pruebas[$caso];

// Crear una sesion independiente de prueba
if (!session_start()) {
    exit("Error al iniciar la sesion\n");
}

$_SESSION['usuario'] = 'Usuario de prueba';
$_SESSION['usuario_id'] = 1;
$_SESSION['inicio_sesion'] = time() - $duracion;
$_SESSION['ultima_actividad'] = time() - $inactividad;

// Comprobar el resultado incluso si se ejecuta exit
register_shutdown_function(function () use ($caso, $debeCaducar) {

    $activa = session_status() === PHP_SESSION_ACTIVE;
    $codigo = http_response_code();

    $correcto = $debeCaducar
        ? (!$activa && $codigo === 303 && empty($_SESSION))
        : ($activa && isset($_SESSION['usuario_id'])
           && $_SESSION['ultima_actividad'] >= time() - 2
           && $codigo !== 303);

    if ($activa) {
        session_destroy();
    }

    echo "Prueba: " . $caso . PHP_EOL;
    echo "Sesion: " . ($activa ? "ACTIVA" : "CERRADA") . PHP_EOL;
    echo "Resultado: " . ($correcto ? "CORRECTO" : "ERROR") . PHP_EOL;

    if (!$correcto) {
        exit(1);
    }
});

// Ejecutar el mecanismo real de caducidad
require __DIR__ . '/../app/sesion.php';

