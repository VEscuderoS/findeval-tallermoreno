<?php

// Configuración segura de Taller Moreno

$rutaConfig = '/etc/tallermoreno/credenciales.json';

// Comprobar que el archivo existe y es accesible
if (!is_readable($rutaConfig)) {
    error_log('Archivo de configuración no accesible');
    http_response_code(500);
    exit('Error interno del servidor');
}

// Leer y validar el archivo JSON
try {
    $contenido = file_get_contents($rutaConfig);

    if ($contenido === false) {
        throw new RuntimeException();
    }

    $config = json_decode(
        $contenido,
        true,
        512,
        JSON_THROW_ON_ERROR
    );

    $claves = [
        'DB_HOST',
        'DB_USER',
        'DB_PASS',
        'DB_NAME',
        'APP_SECRET'
    ];

    foreach ($claves as $clave) {
        if (!isset($config[$clave]) ||
            !is_string($config[$clave]) ||
            $config[$clave] === '') {
            throw new RuntimeException();
        }
    }

    foreach ($claves as $clave) {
        define($clave, $config[$clave]);
    }

} catch (Throwable $e) {
    error_log('Error al procesar la configuración');
    http_response_code(500);
    exit('Error interno del servidor');
}

// Eliminar variables temporales
unset($config, $contenido, $claves, $clave);

// Rutas de la aplicación
define('RUTA_PRESUPUESTOS', '/var/lib/tallermoreno/presupuestos');
define('RUTA_UPLOADS', '/var/lib/tallermoreno/uploads');



