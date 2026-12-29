<?php
declare(strict_types=1);

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class BackendTest extends TestCase
{
    // Cada script tiene su propia sesión CLI. Un exit() no detiene PHPUnit.
    private function ejecutar(string $script, string ...$argumentos): string
    {
        $raiz = dirname(__DIR__, 2);
        $tmp = sys_get_temp_dir() . '/tm-' . bin2hex(random_bytes(12));
        self::assertTrue(mkdir($tmp, 0700));
        try {
            $cmd = [
                PHP_BINARY, '-d', 'session.save_handler=files',
                '-d', 'session.save_path=' . $tmp, '-d', 'sys_temp_dir=' . $tmp,
                '-d', 'display_errors=stderr', '-d', 'zend.exception_ignore_args=1',
                $raiz . '/tests/' . $script, ...$argumentos,
            ];
            $p = proc_open($cmd, [0 => ['file', '/dev/null', 'r'],
                1 => ['pipe', 'w'], 2 => ['redirect', 1]], $pipes, $raiz);
            self::assertIsResource($p);
            $texto = stream_get_contents($pipes[1]);
            fclose($pipes[1]);
            $codigo = proc_close($p);
            self::assertIsString($texto);
            self::assertSame(0, $codigo, $texto);
            self::assertDoesNotMatchRegularExpression('/\[(?:FAIL|ERROR|KO)\]|(?:Warning|Fatal error|Deprecated|Notice):/i', $texto);
            return trim($texto);
        } finally {
            foreach (glob($tmp . '/sess_*') ?: [] as $f) {
                unlink($f);
            }
            rmdir($tmp);
        }
    }

    public static function sesiones(): array
    {
        return [
            'actividad reciente' => ['activa', 'ACTIVA'],
            '901 segundos sin actividad' => ['inactividad', 'CERRADA'],
            '28801 segundos de duración' => ['duracion', 'CERRADA'],
        ];
    }

    #[DataProvider('sesiones')]
    public function testCaducidad(string $caso, string $estado): void
    {
        $salida = $this->ejecutar('test_sesion.php', $caso);
        self::assertMatchesRegularExpression('/Sesion:\s*' . $estado . '\b/', $salida);
        self::assertMatchesRegularExpression('/Resultado:\s*CORRECTO\b/', $salida);
    }

    public static function baterias(): array
    {
        return [
            'imágenes' => ['test_imagenes.php', 6],
            'presupuestos' => ['test_presupuestos.php', 9],
        ];
    }

    #[DataProvider('baterias')]
    public function testValidacionesConArchivos(string $script, int $esperadas): void
    {
        $salida = $this->ejecutar($script);
        self::assertSame($esperadas, substr_count($salida, '[OK]'), $salida);
        self::assertMatchesRegularExpression('/Pruebas correctas:\s*' . $esperadas . '\b/', $salida);
        self::assertMatchesRegularExpression('/Pruebas fallidas:\s*0\b/', $salida);
    }

    public static function escenarios(): array
    {
        return [
            'sin sesión' => ['sin-sesion', 'EXCEPCION'],
            'token de sesión y formulario' => ['formulario', 'FORMULARIO'],
            'POST válido' => ['valido', 'ACEPTADO'],
            'POST sin token' => ['ausente', 'RECHAZADO'],
            'POST con token distinto' => ['distinto', 'RECHAZADO'],
            'POST con tipo incorrecto' => ['array', 'RECHAZADO'],
        ];
    }

    #[DataProvider('escenarios')]
    public function testCsrf(string $caso, string $esperado): void
    {
        $salida = $this->ejecutar('Support/csrf_cli.php', $caso);
        if ($esperado === 'RECHAZADO') {
            self::assertStringEndsWith('RECHAZADO', $salida);
            self::assertStringNotContainsString('ACEPTADO', $salida);
        } else {
            self::assertSame($esperado, $salida);
        }
    }
}
