<?php

// Comprobar que el usuario esta autenticado
require_once __DIR__ . '/../app/auth.php';

// Cargar configuracion y validacion de presupuestos
require_once __DIR__ . '/../app/config.php';
require_once __DIR__ . '/../app/presupuestos.php';

// Cabeceras de seguridad
header('Cache-Control: no-store');

// Permitir exclusivamente consultas GET y HEAD
if (!in_array($_SERVER['REQUEST_METHOD'], ['GET', 'HEAD'], true)) {
    header('Allow: GET, HEAD');
    http_response_code(405);
    exit('Metodo no permitido');
}

// Obtener el presupuesto solicitado
$archivo = $_GET['f'] ?? 'PRES-2026-001.txt';

// Determinar si se solicita visualizar o descargar
$descargar = $_GET['descargar'] ?? '0';

if (!in_array($descargar, ['0', '1'], true)) {
    http_response_code(400);
    exit('Solicitud no valida');
}

try {
    // Comprobar que el documento esta autorizado
    if (!is_string($archivo)) {
        throw new InvalidArgumentException();
    }

    $documento = validarPresupuesto(
        $archivo,
        RUTA_PRESUPUESTOS
    );

    // Leer exclusivamente el archivo validado
    $contenido = @file_get_contents($documento['ruta']);

    if ($contenido === false) {
        throw new RuntimeException();
    }

} catch (InvalidArgumentException $e) {

    http_response_code(404);
    exit('Presupuesto no disponible');

} catch (RuntimeException $e) {

    error_log('Error al acceder al presupuesto autorizado');

    http_response_code(500);
    exit('No se pudo obtener el presupuesto');
}

// Configurar visualizacion o descarga
$disposicion = $descargar === '1' ? 'attachment' : 'inline';

header('Content-Type: ' . $documento['mime']);

header(
    'Content-Disposition: ' . $disposicion .
    '; filename="' . $documento['nombre'] . '"'
);

header('Content-Length: ' . strlen($contenido));

// Entregar el contenido original
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    echo $contenido;
}

exit;
