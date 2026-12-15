<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Markdown\Extension\Chart\Exception;

use App\Shared\Domain\Markdown\InvalidMarkdownException;

final class InvalidChartException extends \InvalidArgumentException implements InvalidMarkdownException
{
    public static function invalidJson(\JsonException $previous): self
    {
        return new self(\sprintf('The chart block is not valid JSON: %s.', $previous->getMessage()), previous: $previous);
    }

    public static function notAnObject(): self
    {
        return new self('The chart block must be a JSON object, e.g. {"type": "bar", "data": {...}, "options": {...}}.');
    }

    public static function missingType(): self
    {
        return new self('The chart block needs a "type", e.g. "bar" or "line".');
    }

    public static function missingDatasets(): self
    {
        return new self('The chart block needs a "data.datasets" list.');
    }

    public static function missingTitle(): self
    {
        return new self('The chart block needs a title in "options.plugins.title.text", used as its accessible name.');
    }
}
