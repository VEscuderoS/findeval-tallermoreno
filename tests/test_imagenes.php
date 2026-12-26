<?php

// Pruebas automatizadas de validacion de imagenes

if (PHP_SAPI !== 'cli') {
    exit;
}

require_once __DIR__ . '/../app/imagenes.php';

$pruebas = [
    ['PNG valido', 100, 100, 'foto.png', null],

    ['Extension no permitida', 100, 100, 'foto.txt',
        'Formato de archivo no permitido'],

    ['MIME incompatible', 100, 100, 'foto.jpg',
        'El contenido no coincide con la extension'],

    ['Anchura excesiva', 5000, 100, 'foto.png',
        'Dimensiones de imagen no permitidas'],

    ['Altura excesiva', 100, 5000, 'foto.png',
        'Dimensiones de imagen no permitidas'],

    ['Resolucion excesiva', 4000, 3500, 'foto.png',
        'Dimensiones de imagen no permitidas']
];

$correctas = 0;
$errores = 0;

foreach ($pruebas as $prueba) {

    [$nombre, $ancho, $alto, $archivo, $esperado] = $prueba;

    $ruta = tempnam(sys_get_temp_dir(), 'test_foto_');

    if ($ruta === false) {
        exit(1);
    }

    try {

        // Generar imagen temporal PNG
        $imagen = imagecreatetruecolor($ancho, $alto);
        imagepng($imagen, $ruta);
        unset($imagen);

        $resultado = null;

        try {

            validarImagen($ruta, $archivo);

        } catch (InvalidArgumentException $e) {

            $resultado = $e->getMessage();
        }

        // Comparar resultado real y esperado
        if ($resultado === $esperado) {

            echo "[OK] " . $nombre . PHP_EOL;
            $correctas++;

        } else {

            echo "[ERROR] " . $nombre . PHP_EOL;
            $errores++;
        }

    } catch (Throwable $e) {

        echo "[ERROR] " . $nombre . ": "
            . $e->getMessage() . PHP_EOL;

        $errores++;

    } finally {

        // Eliminar archivos temporales
        unlink($ruta);
    }
}

echo "--------------------------" . PHP_EOL;
echo "Pruebas correctas: " . $correctas . PHP_EOL;
echo "Pruebas fallidas: " . $errores . PHP_EOL;

exit($errores > 0 ? 1 : 0);

