<?php

// Permitir exclusivamente solicitudes POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    http_response_code(405);
    exit('Metodo no permitido');
}

// Recuperar y comprobar la sesion
require_once __DIR__ . '/../app/auth.php';

// Cargar proteccion CSRF
require_once __DIR__ . '/../app/csrf.php';

// Validar el token
verificarCSRF();

// Eliminar las variables de sesion
$_SESSION = [];

// Eliminar la cookie de sesion
if (ini_get('session.use_cookies')) {

    $params = session_get_cookie_params();

    setcookie(
        session_name(),
        '',
        time() - 42000,
        $params['path'],
        $params['domain'],
        $params['secure'],
        $params['httponly']
    );
}

// Destruir la sesion del servidor
session_destroy();

// Redirigir al formulario de acceso
header('Location: login.php', true, 303);
exit;
