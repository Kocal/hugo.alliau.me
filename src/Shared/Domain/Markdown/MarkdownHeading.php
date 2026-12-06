<?php

declare(strict_types=1);

namespace App\Shared\Domain\Markdown;

final readonly class MarkdownHeading
{
    public function __construct(
        public int $level,
        public string $id,
        public string $text,
    ) {
    }
}
