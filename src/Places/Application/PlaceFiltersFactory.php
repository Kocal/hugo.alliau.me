<?php

declare(strict_types=1);

namespace App\Places\Application;

use App\Places\Domain\Data\Address;
use App\Places\Domain\Data\Continent;
use App\Places\Domain\Data\Place;
use App\Places\Domain\Data\PlaceCategory;

final readonly class PlaceFiltersFactory
{
    /**
     * @param iterable<Place> $places
     *
     * @return list<ContinentFilter> Countries are sorted by name (locale fr_FR)
     */
    public function continents(iterable $places): array
    {
        $countries = [];
        $countryCodes = [];
        foreach ($places as $place) {
            $address = $place->getAddress();
            $country = $address?->getCountry();
            if ($country === null) {
                continue;
            }

            $countries[$country] = ($countries[$country] ?? 0) + 1;
            $countryCodes[$country] ??= $address->getCountryCode();
        }

        $collator = new \Collator('fr_FR');
        uksort($countries, static fn (string $a, string $b): int => (int) $collator->compare($a, $b));

        $countriesByContinent = [];
        foreach ($countries as $country => $placesCount) {
            $countriesByContinent[Continent::fromCountryCode($countryCodes[$country])->value][$country] = $placesCount;
        }

        $filters = [];
        foreach (Continent::cases() as $continent) {
            if (isset($countriesByContinent[$continent->value])) {
                $filters[] = new ContinentFilter($continent, $countriesByContinent[$continent->value]);
            }
        }

        return $filters;
    }

    /**
     * @param iterable<Place> $places
     *
     * @return list<CategoryFilter>
     */
    public function categories(iterable $places): array
    {
        $placesCounts = [];
        foreach ($places as $place) {
            if (! $place->getAddress() instanceof Address) {
                continue;
            }

            $category = $place->getCategory()->value;
            $placesCounts[$category] = ($placesCounts[$category] ?? 0) + 1;
        }

        $filters = [];
        foreach (PlaceCategory::cases() as $category) {
            if (isset($placesCounts[$category->value])) {
                $filters[] = new CategoryFilter($category, $placesCounts[$category->value]);
            }
        }

        return $filters;
    }
}
