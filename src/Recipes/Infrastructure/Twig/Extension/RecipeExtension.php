<?php

declare(strict_types=1);

namespace App\Recipes\Infrastructure\Twig\Extension;

use App\Recipes\Domain\Data\Ingredient;
use App\Recipes\Infrastructure\Intl\LocalizedQuantityFormatter;
use Symfony\Contracts\Translation\TranslatorInterface;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

final class RecipeExtension extends AbstractExtension
{
    public function __construct(
        private readonly LocalizedQuantityFormatter $quantityFormatter,
        private readonly TranslatorInterface $translator,
    ) {
    }

    #[\Override]
    public function getFunctions(): iterable
    {
        yield new TwigFunction('ingredient_text', $this->ingredientText(...));
    }

    public function ingredientText(Ingredient $ingredient): string
    {
        if ($ingredient->min === null) {
            return $ingredient->label;
        }

        $quantity = $this->quantityFormatter->format($ingredient->min);
        if ($ingredient->max !== null) {
            $quantity = $this->translator->trans('quantity.range', [
                'min' => $quantity,
                'max' => $this->quantityFormatter->format($ingredient->max),
            ]);
        }

        return implode(' ', array_filter([
            $quantity,
            $ingredient->unit?->toTranslatable($ingredient->max ?? $ingredient->min)->trans($this->translator),
            $ingredient->label,
        ]));
    }
}
