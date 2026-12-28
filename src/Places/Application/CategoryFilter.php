<?php

declare(strict_types=1);

namespace App\Places\Application;

use App\Places\Domain\Data\PlaceCategory;

final readonly class CategoryFilter
{
    public function __construct(
        public PlaceCategory $category,
        public int $placesCount,
    ) {
    }
}
