<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Markdown\Extension\Chart;

final readonly class ChartDataTable
{
    /**
     * @param list<string>                                     $columns
     * @param list<array{label: string, values: list<string>}> $rows
     */
    private function __construct(
        public array $columns,
        public array $rows,
    ) {
    }

    /**
     * @param array<mixed> $data
     */
    public static function fromData(array $data): ?self
    {
        $labels = $data['labels'] ?? null;
        $datasets = $data['datasets'] ?? null;
        if (! \is_array($labels) || ! array_is_list($labels) || ! \is_array($datasets) || ! array_is_list($datasets)) {
            return null;
        }

        $columns = [];
        $series = [];
        foreach ($datasets as $dataset) {
            if (! \is_array($dataset) || ! \is_array($dataset['data'] ?? null) || ! array_is_list($dataset['data'])) {
                return null;
            }

            $label = $dataset['label'] ?? '';
            $columns[] = \is_scalar($label) ? (string) $label : '';
            $series[] = $dataset['data'];
        }

        $rows = [];
        foreach ($labels as $index => $label) {
            $label = ChartText::fromLines($label);
            if ($label === null) {
                return null;
            }

            $values = [];
            foreach ($series as $points) {
                $value = $points[$index] ?? null;
                if ($value !== null && ! \is_int($value) && ! \is_float($value)) {
                    return null;
                }

                $values[] = $value === null ? '' : (string) $value;
            }

            $rows[] = [
                'label' => $label,
                'values' => $values,
            ];
        }

        return new self($columns, $rows);
    }
}
