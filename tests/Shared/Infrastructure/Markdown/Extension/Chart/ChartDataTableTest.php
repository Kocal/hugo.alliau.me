<?php

declare(strict_types=1);

namespace App\Tests\Shared\Infrastructure\Markdown\Extension\Chart;

use App\Shared\Infrastructure\Markdown\Extension\Chart\ChartDataTable;
use App\Shared\Infrastructure\Markdown\Extension\Chart\ChartText;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(ChartDataTable::class)]
#[UsesClass(ChartText::class)]
final class ChartDataTableTest extends TestCase
{
    public function testOneRowPerLabelAndOneColumnPerDataset(): void
    {
        $data = [
            'labels' => ['Dashboard', ['Table', 'search']],
            'datasets' => [
                [
                    'label' => '3.6.0',
                    'data' => [61, 86],
                ],
                [
                    'label' => '3.7.2',
                    'data' => [78.6, null],
                ],
            ],
        ];

        $table = ChartDataTable::fromData($data);

        $this->assertInstanceOf(ChartDataTable::class, $table);
        $this->assertSame(['3.6.0', '3.7.2'], $table->columns);
        $this->assertSame([
            [
                'label' => 'Dashboard',
                'values' => ['61', '78.6'],
            ],
            [
                'label' => 'Table search',
                'values' => ['86', ''],
            ],
        ], $table->rows);
    }

    public function testDatasetWithoutLabelHasAnEmptyColumnName(): void
    {
        $data = [
            'labels' => ['Yes', 'No'],
            'datasets' => [
                [
                    'data' => [3, 1],
                ],
            ],
        ];

        $table = ChartDataTable::fromData($data);

        $this->assertInstanceOf(ChartDataTable::class, $table);
        $this->assertSame([''], $table->columns);
    }

    /**
     * @param array<mixed> $data
     */
    #[DataProvider('provideDataThatDoesNotFitATable')]
    public function testDataThatDoesNotFitATableHasNoTable(array $data): void
    {
        $table = ChartDataTable::fromData($data);

        $this->assertNull($table);
    }

    /**
     * @return iterable<string, array{array<mixed>}>
     */
    public static function provideDataThatDoesNotFitATable(): iterable
    {
        yield 'no labels' => [[
            'datasets' => [[
                'data' => [1, 2],
            ]],
        ]];

        yield 'points instead of numbers' => [[
            'labels' => ['a'],
            'datasets' => [[
                'data' => [[
                    'x' => 1,
                    'y' => 2,
                ]],
            ]],
        ]];

        yield 'dataset without data' => [[
            'labels' => ['a'],
            'datasets' => [[
                'label' => 'A',
            ]],
        ]];

        yield 'label that is an object' => [[
            'labels' => [[
                'text' => 'a',
            ]],
            'datasets' => [[
                'data' => [1],
            ]],
        ]];
    }
}
