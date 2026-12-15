<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Markdown\Extension\Chart;

final readonly class ChartText
{
    public static function fromLines(mixed $text): ?string
    {
        if (\is_scalar($text)) {
            return (string) $text;
        }

        if (\is_array($text) && array_is_list($text) && array_filter($text, is_scalar(...)) === $text) {
            return implode(' ', array_map(strval(...), $text));
        }

        return null;
    }
}
