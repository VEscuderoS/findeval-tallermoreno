<?php

// Funciones comunes de seguridad de la aplicacion

// Codificar datos antes de mostrarlos como texto HTML
function escapar($valor): string
{
    return htmlspecialchars(
        (string) ($valor ?? ''),
        ENT_QUOTES | ENT_SUBSTITUTE,
        'UTF-8'
    );
}
