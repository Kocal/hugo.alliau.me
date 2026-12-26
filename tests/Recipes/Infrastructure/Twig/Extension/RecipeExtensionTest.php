<?php

declare(strict_types=1);

namespace App\Tests\Recipes\Infrastructure\Twig\Extension;

use App\Recipes\Domain\Data\Ingredient;
use App\Recipes\Domain\Data\Unit;
use App\Recipes\Infrastructure\Intl\LocalizedQuantityFormatter;
use App\Recipes\Infrastructure\Twig\Extension\RecipeExtension;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Translation\LocaleSwitcher;

#[CoversClass(RecipeExtension::class)]
#[CoversClass(LocalizedQuantityFormatter::class)]
final class RecipeExtensionTest extends KernelTestCase
{
    #[\Override]
    protected function tearDown(): void
    {
        self::ensureKernelShutdown();
    }

    /**
     * @return iterable<string, array{Ingredient, string}>
     */
    public static function ingredients(): iterable
    {
        yield 'label only' => [new Ingredient('i', 'sel'), 'sel'];
        yield 'quantity without unit' => [new Ingredient('i', 'concombre', 0.5), '½ concombre'];
        yield 'quantity with unit' => [new Ingredient('i', 'de farine', 1.4, null, Unit::KG), '1,4 kg de farine'];
        yield 'range' => [new Ingredient('i', 'oignons', 2.0, 3.0), '2 à 3 oignons'];
    }

    #[DataProvider('ingredients')]
    public function testIngredientText(Ingredient $ingredient, string $expected): void
    {
        self::bootKernel();
        $extension = self::getContainer()->get(RecipeExtension::class);
        $localeSwitcher = self::getContainer()->get(LocaleSwitcher::class);

        $text = $localeSwitcher->runWithLocale('fr', static fn (): string => $extension->ingredientText($ingredient));

        $this->assertSame($expected, $text);
    }
}
