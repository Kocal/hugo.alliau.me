<?php

declare(strict_types=1);

namespace App\Tests\Places\Application;

use App\Places\Application\CategoryFilter;
use App\Places\Application\ContinentFilter;
use App\Places\Application\PlaceFiltersFactory;
use App\Places\Domain\Data\Address;
use App\Places\Domain\Data\Continent;
use App\Places\Domain\Data\Place;
use App\Places\Domain\Data\PlaceCategory;
use App\Places\Domain\Data\PlaceId;
use App\Places\Domain\Data\PlaceType;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(PlaceFiltersFactory::class)]
#[CoversClass(ContinentFilter::class)]
#[CoversClass(CategoryFilter::class)]
#[UsesClass(Address::class)]
#[UsesClass(Continent::class)]
#[UsesClass(Place::class)]
#[UsesClass(PlaceCategory::class)]
#[UsesClass(PlaceId::class)]
final class PlaceFiltersFactoryTest extends TestCase
{
    public function testContinentsGroupTheCountriesSortedByName(): void
    {
        $factory = new PlaceFiltersFactory();
        $places = [
            $this->place('Japon', 'JP', PlaceType::MUSEUM),
            $this->place('Irlande', null, PlaceType::MUSEUM),
            $this->place('Espagne', 'ES', PlaceType::MUSEUM),
            $this->place('Irlande', 'IE', PlaceType::MUSEUM),
            $this->place(null, null, PlaceType::MUSEUM),
        ];

        $filters = $factory->continents($places);

        $this->assertEquals([
            new ContinentFilter(Continent::ASIA, [
                'Japon' => 1,
            ]),
            new ContinentFilter(Continent::EUROPE, [
                'Espagne' => 1,
                'Irlande' => 2,
            ]),
        ], $filters);
        $this->assertSame(['Espagne', 'Irlande'], array_keys($filters[1]->countries));
    }

    public function testCategoriesCountThePlacesShownOnTheMap(): void
    {
        $factory = new PlaceFiltersFactory();
        $places = [
            $this->place('Japon', 'JP', PlaceType::RESTAURANT),
            $this->place('Irlande', 'IE', PlaceType::MUSEUM),
            $this->place('Espagne', 'ES', PlaceType::RESTAURANT),
            $this->place('Espagne', 'ES', PlaceType::RESTAURANT)->setAddress(null),
        ];

        $filters = $factory->categories($places);

        $this->assertEquals([
            new CategoryFilter(PlaceCategory::MUSEUM, 1),
            new CategoryFilter(PlaceCategory::RESTAURANT, 2),
        ], $filters);
    }

    private function place(?string $country, ?string $countryCode, PlaceType $type): Place
    {
        return new Place()
            ->setTypes([$type])
            ->setAddress(Address::create(
                name: 'A place',
                coordinates: [0.0, 0.0],
                formattedAddress: null,
                country: $country,
                countryCode: $countryCode,
                city: null,
            ));
    }
}
