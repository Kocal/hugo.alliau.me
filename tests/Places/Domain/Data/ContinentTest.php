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
     * @return iterable<string, array{string|null, Continent}>
     */
    public static function provideCountries(): iterable
    {
        yield 'Africa' => ['MA', Continent::AFRICA];
        yield 'North America' => ['US', Continent::NORTH_AMERICA];
        yield 'South America' => ['BR', Continent::SOUTH_AMERICA];
        yield 'Antarctica' => ['AQ', Continent::ANTARCTICA];
        yield 'Asia' => ['KR', Continent::ASIA];
        yield 'Europe' => ['CZ', Continent::EUROPE];
        yield 'Oceania' => ['AU', Continent::OCEANIA];
        yield 'an unknown code' => ['ZZ', Continent::OTHER];
        yield 'no code' => [null, Continent::OTHER];
    }

    #[DataProvider('provideCountries')]
    public function testFromCountryCode(?string $countryCode, Continent $expected): void
    {
        $continent = Continent::fromCountryCode($countryCode);

        $this->assertSame($expected, $continent);
    }

    public function testToTranslatable(): void
    {
        $message = Continent::ASIA->toTranslatable();

        $this->assertEquals(t('continent.asia'), $message);
    }
}
