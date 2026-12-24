<?php
// Descarga de presupuestos (PDF/texto) generados por el taller
require_once __DIR__ . '/../app/auth.php';
require_once __DIR__ . '/../app/config.php';

$archivo = $_GET['f'] ?? 'PRES-2026-001.txt';
readfile(RUTA_PRESUPUESTOS . '/' . $archivo);
