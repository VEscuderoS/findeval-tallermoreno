<?php

require_once __DIR__ . '/../app/presupuestos.php';

$correctas = 0;
$fallidas = 0;

// Crear directorio temporal de pruebas
$directorio = sys_get_temp_dir() . '/presupuestos_' .
              bin2hex(random_bytes(8));

if (!mkdir($directorio, 0700)) {
    exit("Error creando directorio temporal\n");
}

$nombre = 'PRES-2026-001.txt';
$ruta = $directorio . '/' . $nombre;

// Registrar resultados
function comprobar(string $prueba, bool $resultado): void
{
    global $correctas, $fallidas;

    if ($resultado) {
        echo "[OK] $prueba\n";
        $correctas++;
    } else {
        echo "[ERROR] $prueba\n";
        $fallidas++;
    }
}

try {
    // Crear presupuesto ficticio
    if (file_put_contents($ruta, "Presupuesto de prueba\n") === false) {
        throw new RuntimeException("Error creando archivo");
    }

    // Prueba 1. Presupuesto autorizado
    $resultado = validarPresupuesto($nombre, $directorio);

    comprobar(
        'Presupuesto autorizado',
        $resultado['nombre'] === $nombre
    );

    // Prueba 2. Ruta correcta
    comprobar(
        'Ruta del documento correcta',
        $resultado['ruta'] === realpath($ruta)
    );

    // Prueba 3. Tipo de contenido
    comprobar(
        'Tipo MIME correcto',
        str_starts_with($resultado['mime'], 'text/plain')
    );

    // Pruebas de rechazo
    $pruebas = [
        'Presupuesto no autorizado' => 'PRES-2026-999.txt',
        'Nombre vacio' => '',
        'Extension no permitida' => 'PRES-2026-001.jpg',
        'Nombre incorrecto' => 'documento.txt',
        'Extension duplicada' => 'PRES-2026-001.txt.txt'
    ];

    foreach ($pruebas as $descripcion => $archivo) {
        try {
            validarPresupuesto($archivo, $directorio);

            comprobar($descripcion, false);

        } catch (InvalidArgumentException $e) {

            comprobar($descripcion, true);
        }
    }

    // Prueba 9. Documento autorizado inexistente
    unlink($ruta);

    try {
        validarPresupuesto($nombre, $directorio);

        comprobar('Documento inexistente', false);

    } catch (InvalidArgumentException | RuntimeException $e) {

        comprobar('Documento inexistente', true);
    }

} finally {
    // Eliminar archivos temporales
    if (is_file($ruta)) {
        unlink($ruta);
    }

    rmdir($directorio);
}

echo "--------------------------\n";
echo "Pruebas correctas: $correctas\n";
echo "Pruebas fallidas: $fallidas\n";

exit($fallidas === 0 ? 0 : 1);
