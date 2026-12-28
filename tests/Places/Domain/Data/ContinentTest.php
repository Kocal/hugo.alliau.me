<?php

declare(strict_types=1);

namespace App\Tests\Places\Domain\Data;

use App\Places\Domain\Data\Continent;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use function Symfony\Component\Translation\t;

#[CoversClass(Continent::class)]
final class ContinentTest extends TestCase
{
    /**
     * @return iterable<string, array{string, Continent}>
     */
    public static function provideCountries(): iterable
    {
        yield 'Africa' => ['Maroc', Continent::AFRICA];
        yield 'North America' => ['États-Unis', Continent::NORTH_AMERICA];
        yield 'South America' => ['Brésil', Continent::SOUTH_AMERICA];
        yield 'Antarctica' => ['Antarctique', Continent::ANTARCTICA];
        yield 'Asia' => ['Corée du Sud', Continent::ASIA];
        yield 'Europe' => ['Tchéquie', Continent::EUROPE];
        yield 'Oceania' => ['Australie', Continent::OCEANIA];
        yield 'a short name that ICU does not use' => ['Vatican', Continent::EUROPE];
        yield 'an unknown country' => ['Atlantide', Continent::OTHER];
    }

    #[DataProvider('provideCountries')]
    public function testFromCountryName(string $countryName, Continent $expected): void
    {
        $continent = Continent::fromCountryName($countryName);

        $this->assertSame($expected, $continent);
    }

    public function testToTranslatable(): void
    {
        $message = Continent::ASIA->toTranslatable();

        $this->assertEquals(t('continent.asia'), $message);
    }
}
