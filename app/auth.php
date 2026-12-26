<?php

// Cargar configuracion segura de sesiones
require_once __DIR__ . '/sesion.php';

// Verificar que el usuario esta autenticado
if (empty($_SESSION['usuario']) ||
    empty($_SESSION['usuario_id'])) {

    header('Location: login.php');
    exit;
}
