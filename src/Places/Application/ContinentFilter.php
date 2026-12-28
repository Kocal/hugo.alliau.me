<?php

declare(strict_types=1);

namespace App\Places\Application;

use App\Places\Domain\Data\Continent;

final readonly class ContinentFilter
{
    /**
     * @param non-empty-array<string, int> $countries Number of places by country name
     */
    public function __construct(
        public Continent $continent,
        public array $countries,
    ) {
    }
}
