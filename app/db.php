<?php

// Cargar configuracion de la aplicacion
require_once __DIR__ . '/config.php';

// Gestionar los errores de MySQL mediante excepciones
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {

    // Establecer conexion con la base de datos
    $conn = mysqli_connect(
        DB_HOST,
        DB_USER,
        DB_PASS,
        DB_NAME
    );

    // Establecer codificacion segura
    mysqli_set_charset($conn, 'utf8mb4');

} catch (mysqli_sql_exception $e) {

    // Registrar el error sin exponer credenciales
    error_log(
        'Error de conexion o configuracion MySQL. Codigo: '
        . $e->getCode()
    );

    // Devolver un mensaje generico al usuario
    http_response_code(500);

    exit('Error interno del servidor');
}
