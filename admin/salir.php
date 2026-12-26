<?php

// Permitir exclusivamente solicitudes POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    http_response_code(405);
    exit('Metodo no permitido');
}

// Comprobar autenticacion y cargar sesion segura
require_once __DIR__ . '/../app/auth.php';

// Cargar proteccion CSRF
require_once __DIR__ . '/../app/csrf.php';

// Validar el token
verificarCSRF();

// Destruir la sesion y eliminar la cookie
cerrarSesion();

// Redirigir al formulario de acceso
header('Location: login.php', true, 303);
exit;
