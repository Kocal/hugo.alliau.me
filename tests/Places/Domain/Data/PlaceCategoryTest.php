<?php

declare(strict_types=1);

namespace App\Tests\Places\Domain\Data;

use App\Places\Domain\Data\PlaceCategory;
use App\Places\Domain\Data\PlaceType;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use function Symfony\Component\Translation\t;

#[CoversClass(PlaceCategory::class)]
final class PlaceCategoryTest extends TestCase
{
    /**
     * @return iterable<string, array{list<PlaceType>, PlaceCategory}>
     */
    public static function provideTypes(): iterable
    {
        yield 'a restaurant' => [
            [PlaceType::POINT_OF_INTEREST, PlaceType::FOOD, PlaceType::RESTAURANT, PlaceType::ESTABLISHMENT],
            PlaceCategory::RESTAURANT,
        ];
        yield 'a hotel with a restaurant' => [[PlaceType::RESTAURANT, PlaceType::LODGING], PlaceCategory::LODGING];
        yield 'a museum that is also a tourist attraction' => [
            [PlaceType::TOURIST_ATTRACTION, PlaceType::MUSEUM],
            PlaceCategory::MUSEUM,
        ];
        yield 'a bakery tagged as a store' => [
            [PlaceType::STORE, PlaceType::BAKERY, PlaceType::FOOD],
            PlaceCategory::CAFE,
        ];
        yield 'a store without a more precise type' => [
            [PlaceType::STORE, PlaceType::ESTABLISHMENT],
            PlaceCategory::SHOPPING,
        ];
        yield 'only generic types' => [
            [PlaceType::POINT_OF_INTEREST, PlaceType::ESTABLISHMENT],
            PlaceCategory::OTHER,
        ];
        yield 'no type' => [[], PlaceCategory::OTHER];
    }

    /**
     * @param list<PlaceType> $types
     */
    #[DataProvider('provideTypes')]
    public function testFromTypes(array $types, PlaceCategory $expected): void
    {
        $category = PlaceCategory::fromTypes($types);

        $this->assertSame($expected, $category);
    }

    public function testToTranslatable(): void
    {
        $message = PlaceCategory::MUSEUM->toTranslatable();

        $this->assertEquals(t('place_category.museum'), $message);
    }
}
