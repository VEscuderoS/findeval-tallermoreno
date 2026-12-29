<?php
declare(strict_types=1);

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

require_once dirname(__DIR__, 2) . '/app/funciones.php';

final class TextoHtmlTest extends TestCase
{
    public static function textos(): array
    {
        return [
            'texto de una cita' => ['Revisión <completa> & "filtros"', 'Revisión &lt;completa&gt; &amp; &quot;filtros&quot;'],
            'apóstrofo' => ["O'Neil", 'O&#039;Neil'],
            'nulo' => [null, ''],
            'cero' => [0, '0'],
            'UTF-8 incompleto' => ["A\xC3", "A\u{FFFD}"],
        ];
    }

    #[DataProvider('textos')]
    public function testEscapar(mixed $entrada, string $esperado): void
    {
        self::assertSame($esperado, escapar($entrada));
    }
}
