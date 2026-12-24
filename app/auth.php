<?php

// Recuperar la sesion del usuario
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Verificar que el usuario esta autenticado
if (empty($_SESSION['usuario']) ||
    empty($_SESSION['usuario_id'])) {

    header('Location: login.php');
    exit;
}
