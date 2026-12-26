<?php

// Configuracion centralizada de sesiones seguras

// Tiempo maximo de inactividad: 15 minutos
const TIEMPO_INACTIVIDAD = 900;

// Duracion maxima de la sesion: 8 horas
const DURACION_MAXIMA = 28800;

// Iniciar la sesion con parametros seguros
if (session_status() === PHP_SESSION_NONE) {

    $iniciada = session_start([
        'use_strict_mode' => 1,
        'use_cookies' => 1,
        'use_only_cookies' => 1,
        'cookie_secure' => 1,
        'cookie_httponly' => 1,
        'cookie_samesite' => 'Strict',
        'cookie_lifetime' => 0,
        'cookie_path' => '/'
    ]);

    if (!$iniciada) {
        http_response_code(500);
        exit('No se pudo iniciar la sesion');
    }
}

// Funcion para cerrar completamente la sesion
function cerrarSesion(): void
{
    $_SESSION = [];

    if (ini_get('session.use_cookies')) {

        $params = session_get_cookie_params();

        setcookie(session_name(), '', [
            'expires' => time() - 42000,
            'path' => $params['path'],
            'domain' => $params['domain'],
            'secure' => $params['secure'],
            'httponly' => $params['httponly'],
            'samesite' => $params['samesite']
        ]);
    }

    session_destroy();
}

// Comprobar caducidad de sesiones autenticadas
if (isset($_SESSION['usuario_id'])) {

    $ahora = time();

    if (
        !isset($_SESSION['inicio_sesion']) ||
        !isset($_SESSION['ultima_actividad']) ||
        ($ahora - $_SESSION['ultima_actividad']) >= TIEMPO_INACTIVIDAD ||
        ($ahora - $_SESSION['inicio_sesion']) >= DURACION_MAXIMA
    ) {
        cerrarSesion();

        header('Location: login.php', true, 303);
        exit;
    }

    // Actualizar la ultima actividad
    $_SESSION['ultima_actividad'] = $ahora;
}
