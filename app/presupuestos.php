<?php

// Documentos autorizados por la aplicacion
const PRESUPUESTOS_PERMITIDOS = [
    'PRES-2026-001.txt' => 'text/plain; charset=UTF-8'
];

// Validar el presupuesto solicitado
function validarPresupuesto($archivo, string $directorio): array
{
    // Comprobar el tipo de dato recibido
    if (!is_string($archivo) || $archivo === '') {
        throw new InvalidArgumentException(
            'Solicitud de presupuesto incorrecta'
        );
    }

    // Comprobar la lista de documentos autorizados
    if (!array_key_exists($archivo, PRESUPUESTOS_PERMITIDOS)) {
        throw new InvalidArgumentException(
            'Presupuesto no autorizado'
        );
    }

    // Obtener la ruta real del directorio
    $base = realpath($directorio);

    if ($base === false || !is_dir($base)) {
        throw new RuntimeException(
            'Directorio de presupuestos no disponible'
        );
    }

    // Construir la ruta del documento
    $ruta = $base . DIRECTORY_SEPARATOR . $archivo;

    // Rechazar enlaces simbolicos
    if (is_link($ruta)) {
        throw new InvalidArgumentException(
            'Presupuesto no autorizado'
        );
    }

    // Obtener la ruta real del archivo
    $rutaReal = realpath($ruta);

    // Comprobar existencia y ubicacion
    if ($rutaReal === false ||
        dirname($rutaReal) !== $base ||
        !is_file($rutaReal) ||
        !is_readable($rutaReal)) {

        throw new RuntimeException(
            'Presupuesto no disponible'
        );
    }

    return [
        'ruta' => $rutaReal,
        'nombre' => $archivo,
        'mime' => PRESUPUESTOS_PERMITIDOS[$archivo]
    ];
}
