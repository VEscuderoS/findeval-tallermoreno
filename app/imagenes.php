<?php

// Configuracion de seguridad para fotografias

const MAX_FOTO_BYTES = 2 * 1024 * 1024;
const MAX_ANCHO = 4096;
const MAX_ALTO = 4096;
const MAX_PIXELES = 12000000;

// Validar el contenido de una imagen
function validarImagen(string $ruta, string $nombre): array
{
    // Extensiones y tipos MIME permitidos
    $permitidos = [
        'jpg'  => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'png'  => 'image/png'
    ];

    // Validar extension
    $extension = strtolower(
        pathinfo($nombre, PATHINFO_EXTENSION)
    );

    if (!isset($permitidos[$extension])) {
        throw new InvalidArgumentException(
            'Formato de archivo no permitido'
        );
    }

    // Comprobar existencia del archivo
    if (!is_file($ruta) || !is_readable($ruta)) {
        throw new RuntimeException(
            'No se pudo leer el archivo'
        );
    }

    // Validar el tamano real
    $tamano = filesize($ruta);

    if ($tamano === false || $tamano <= 0 ||
        $tamano > MAX_FOTO_BYTES) {

        throw new InvalidArgumentException(
            'Archivo vacio o superior a 2 MB'
        );
    }

    // Comprobar el tipo MIME real
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($ruta);

    if ($mime !== $permitidos[$extension]) {
        throw new InvalidArgumentException(
            'El contenido no coincide con la extension'
        );
    }

    // Comprobar dimensiones antes de decodificar
    $datos = @getimagesize($ruta);

    if ($datos === false) {
        throw new InvalidArgumentException(
            'Imagen no valida'
        );
    }

    $ancho = $datos[0];
    $alto = $datos[1];

    if ($ancho < 1 || $alto < 1 ||
        $ancho > MAX_ANCHO ||
        $alto > MAX_ALTO ||
        ($ancho * $alto) > MAX_PIXELES) {

        throw new InvalidArgumentException(
            'Dimensiones de imagen no permitidas'
        );
    }

    // Decodificar la imagen mediante GD
    if ($mime === 'image/jpeg') {
        $imagen = @imagecreatefromjpeg($ruta);
        $formato = 'jpg';
    } else {
        $imagen = @imagecreatefrompng($ruta);
        $formato = 'png';
    }

    if ($imagen === false) {
        throw new InvalidArgumentException(
            'No se pudo decodificar la imagen'
        );
    }

    // Comprobar las dimensiones decodificadas
    if (imagesx($imagen) !== $ancho ||
        imagesy($imagen) !== $alto) {

        throw new InvalidArgumentException(
            'Dimensiones inconsistentes'
        );
    }

    return [
        'imagen' => $imagen,
        'formato' => $formato,
        'mime' => $mime,
        'ancho' => $ancho,
        'alto' => $alto
    ];
}

// Almacenar una fotografia de forma segura
function guardarImagen(array $archivo): string
{
    // Comprobar errores durante la subida
    if (($archivo['error'] ?? null) !== UPLOAD_ERR_OK) {
        throw new InvalidArgumentException(
            'Error durante la subida del archivo'
        );
    }

    // Comprobar los datos recibidos
    if (!isset($archivo['tmp_name'], $archivo['name']) ||
        !is_string($archivo['tmp_name']) ||
        !is_string($archivo['name'])) {

        throw new InvalidArgumentException(
            'Datos de subida incorrectos'
        );
    }

    // Verificar que procede de una subida HTTP
    if (!is_uploaded_file($archivo['tmp_name'])) {
        throw new InvalidArgumentException(
            'Origen del archivo no permitido'
        );
    }

    // Validar el contenido de la imagen
    $datos = validarImagen(
        $archivo['tmp_name'],
        $archivo['name']
    );

    // Generar un nombre aleatorio de 128 bits
    $nombre = bin2hex(random_bytes(16))
        . '.' . $datos['formato'];

    $destino = RUTA_UPLOADS . '/' . $nombre;

    // Comprobar el directorio de almacenamiento
    if (!is_dir(RUTA_UPLOADS) ||
        !is_writable(RUTA_UPLOADS)) {

        throw new RuntimeException(
            'Almacenamiento no disponible'
        );
    }

    // Crear archivo temporal privado
    $temporal = @tempnam(RUTA_UPLOADS, '.foto_');

    if ($temporal === false) {
        throw new RuntimeException(
            'No se pudo crear el archivo temporal'
        );
    }

    try {

        // Comprobar que se ha creado en la ruta prevista
        if (dirname($temporal) !== realpath(RUTA_UPLOADS)) {
            throw new RuntimeException(
                'Directorio temporal incorrecto'
            );
        }

        // Restringir permisos al propietario
        if (!@chmod($temporal, 0600)) {
            throw new RuntimeException(
                'Error al establecer permisos'
            );
        }

        // Recodificar la imagen mediante GD
        if ($datos['formato'] === 'jpg') {

            $guardado = @imagejpeg(
                $datos['imagen'],
                $temporal,
                90
            );

        } else {

            imagesavealpha($datos['imagen'], true);

            $guardado = @imagepng(
                $datos['imagen'],
                $temporal,
                6
            );
        }

        // Verificar el archivo generado
        clearstatcache(true, $temporal);

        if (!$guardado || !is_file($temporal) ||
            filesize($temporal) <= 0) {

            throw new RuntimeException(
                'Error al guardar la imagen'
            );
        }

        // Publicar el archivo sin sobrescribir otro
        if (!@link($temporal, $destino)) {
            throw new RuntimeException(
                'Error al almacenar la imagen'
            );
        }

        return $nombre;

    } finally {

        // Eliminar el archivo temporal
        if (is_file($temporal)) {
            @unlink($temporal);
        }
    }
}
