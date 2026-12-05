<?php

declare(strict_types=1);

namespace App\Places\Infrastructure\Google\Place;

final readonly class AddressComponent
{
    /**
     * @param array<string> $types
     */
    public function __construct(
        public string|null $longText,
        public string|null $shortText,
        public array $types,
    ) {
    }
}
