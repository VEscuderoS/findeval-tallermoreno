<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    exit(1);
}
require_once dirname(__DIR__, 2) . '/app/csrf.php';
$caso = $argv[1] ?? '';
if ($caso === 'sin-sesion') {
    try {
        generarTokenCSRF();
    } catch (RuntimeException $e) {
        echo 'EXCEPCION';
        exit(0);
    }
    exit(1);
}
if (!session_start()) {
    exit(1);
}
$token = generarTokenCSRF();
if (!preg_match('/^[0-9a-f]{64}$/D', $token) || $token !== generarTokenCSRF()) {
    exit(1);
}
if ($caso === 'formulario') {
    $campo = campoCSRF();
    foreach (['type="hidden"', 'name="csrf_token"', 'value="' . $token . '"'] as $parte) {
        if (!str_contains($campo, $parte)) {
            exit(1);
        }
    }
    echo 'FORMULARIO';
    exit(0);
}
$_SERVER['REQUEST_METHOD'] = 'POST';
$_POST = match ($caso) {
    'valido' => ['csrf_token' => $token],
    'ausente' => [],
    'distinto' => ['csrf_token' => ($token[0] === 'a' ? 'b' : 'a') . substr($token, 1)],
    'array' => ['csrf_token' => [$token]],
};
register_shutdown_function(static function (): void {
    if (http_response_code() === 403) {
        echo PHP_EOL . 'RECHAZADO';
    }
});
verificarCSRF();
echo 'ACEPTADO';
