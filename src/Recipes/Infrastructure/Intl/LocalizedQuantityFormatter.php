<?php

declare(strict_types=1);

namespace App\Recipes\Infrastructure\Intl;

use App\Recipes\Application\QuantityFormatter;
use Symfony\Component\Translation\LocaleSwitcher;

final readonly class LocalizedQuantityFormatter
{
    public function __construct(
        private QuantityFormatter $quantityFormatter,
        private LocaleSwitcher $localeSwitcher,
    ) {
    }

    public function format(float $value): string
    {
        return $this->quantityFormatter->format($value, $this->getDecimalSeparator());
    }

    /**
     * Le même caractère que celui que le navigateur choisira via Intl.NumberFormat pour la
     * même locale, les deux s'appuyant sur les données CLDR.
     */
    private function getDecimalSeparator(): string
    {
        $symbol = new \NumberFormatter($this->localeSwitcher->getLocale(), \NumberFormatter::DECIMAL)
            ->getSymbol(\NumberFormatter::DECIMAL_SEPARATOR_SYMBOL);

        return $symbol !== false ? $symbol : ',';
    }
}
