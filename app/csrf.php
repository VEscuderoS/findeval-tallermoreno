<?php

// Proteccion frente a ataques CSRF

// Generar un token asociado a la sesion
function generarTokenCSRF(): string
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        throw new RuntimeException('Sesion no iniciada');
    }

    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

// Generar el campo oculto de los formularios
function campoCSRF(): string
{
    return '<input type="hidden" name="csrf_token" value="'
        . generarTokenCSRF() . '">';
}

// Comprobar la validez del token recibido
function tokenCSRFValido($token): bool
{
    return session_status() === PHP_SESSION_ACTIVE
        && isset($_SESSION['csrf_token'])
        && is_string($_SESSION['csrf_token'])
        && strlen($_SESSION['csrf_token']) === 64
        && is_string($token)
        && hash_equals($_SESSION['csrf_token'], $token);
}

// Rechazar solicitudes sin un token valido
function verificarCSRF(): void
{
    $token = $_POST['csrf_token'] ?? null;

    if (!tokenCSRFValido($token)) {
        http_response_code(403);
        exit('Solicitud rechazada: token CSRF no valido');
    }
}
