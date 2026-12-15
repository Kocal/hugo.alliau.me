<?php

declare(strict_types=1);

namespace App\Tests\Shared\Infrastructure\Markdown\Extension\Chart;

use App\Shared\Infrastructure\Markdown\Extension\Chart\ChartText;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass(ChartText::class)]
final class ChartTextTest extends TestCase
{
    #[DataProvider('provideTexts')]
    public function testChartJsTextBecomesOneLine(mixed $text, ?string $expected): void
    {
        $line = ChartText::fromLines($text);

        $this->assertSame($expected, $line);
    }

    /**
     * @return iterable<string, array{mixed, string|null}>
     */
    public static function provideTexts(): iterable
    {
        yield 'string' => ['Dashboard', 'Dashboard'];
        yield 'number' => [2026, '2026'];
        yield 'lines' => [['LiveComponent', 'table search'], 'LiveComponent table search'];
        yield 'nested list' => [['a', ['b']], null];
        yield 'object' => [[
            'text' => 'a',
        ], null];
        yield 'missing' => [null, null];
    }
}
