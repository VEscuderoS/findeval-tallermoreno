<?php
declare(strict_types=1);

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

require_once dirname(__DIR__, 2) . '/app/tarifas.php';

final class TarifasTest extends TestCase
{
    public static function bases(): array
    {
        return [
            'revisión' => ['revision', 45.0],
            'frenos' => ['frenos', 90.0],
            'emisión' => ['emision', 35.0],
            'diagnóstico' => ['diagnostico', 55.0],
            'tipo desconocido' => ['otro', 0.0],
        ];
    }

    #[DataProvider('bases')]
    public function testTarifaBase(string $tipo, float $euros): void
    {
        self::assertSame($euros, tarifa_por_tipo($tipo));
    }

    public static function importes(): array
    {
        return [
            'una hora sin descuento' => ['frenos', 60, 2, 118.0],
            'descuento desde el tercer año' => ['frenos', 60, 3, 106.2],
            'descuento en años posteriores' => ['revision', 60, 4, 65.7],
            'media hora' => ['emision', 30, 0, 49.0],
            'sin mano de obra' => ['diagnostico', 0, 0, 55.0],
            'minutos negativos' => ['revision', -15, 0, 45.0],
            'redondeo a céntimos' => ['revision', 1, 0, 45.47],
        ];
    }

    #[DataProvider('importes')]
    public function testPrecioFinal(string $tipo, int $minutos, int $anios, float $euros): void
    {
        self::assertEqualsWithDelta($euros, calcular_precio($tipo, $minutos, $anios), 0.00001);
    }
}
