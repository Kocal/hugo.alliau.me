<?php

declare(strict_types=1);

namespace App\Places\Domain\Data;

use Symfony\Component\Translation\TranslatableMessage;
use function Symfony\Component\Translation\t;

enum Continent: string
{
    case AFRICA = 'africa';

    case NORTH_AMERICA = 'north_america';

    case SOUTH_AMERICA = 'south_america';

    case ANTARCTICA = 'antarctica';

    case ASIA = 'asia';

    case EUROPE = 'europe';

    case OCEANIA = 'oceania';

    case OTHER = 'other';

    /**
     * @param string $countryName In French, as imported from Google Places
     */
    public static function fromCountryName(string $countryName): self
    {
        // Google's short name, where ICU says "État de la Cité du Vatican"
        if ($countryName === 'Vatican') {
            return self::EUROPE;
        }

        foreach (self::cases() as $continent) {
            foreach ($continent->countryCodes() as $countryCode) {
                if (\Locale::getDisplayRegion('-' . $countryCode, 'fr') === $countryName) {
                    return $continent;
                }
            }
        }

        return self::OTHER;
    }

    public function toTranslatable(): TranslatableMessage
    {
        return match ($this) {
            self::AFRICA => t('continent.africa'),
            self::NORTH_AMERICA => t('continent.north_america'),
            self::SOUTH_AMERICA => t('continent.south_america'),
            self::ANTARCTICA => t('continent.antarctica'),
            self::ASIA => t('continent.asia'),
            self::EUROPE => t('continent.europe'),
            self::OCEANIA => t('continent.oceania'),
            self::OTHER => t('continent.other'),
        };
    }

    /**
     * @return list<string> ISO 3166-1 alpha-2 codes
     */
    private function countryCodes(): array
    {
        return match ($this) {
            self::AFRICA => [
                'AO', 'BF', 'BI', 'BJ', 'BW', 'CD', 'CF', 'CG', 'CI', 'CM', 'CV', 'DJ', 'DZ', 'EG', 'EH', 'ER', 'ET', 'GA', 'GH', 'GM',
                'GN', 'GQ', 'GW', 'KE', 'KM', 'LR', 'LS', 'LY', 'MA', 'MG', 'ML', 'MR', 'MU', 'MW', 'MZ', 'NA', 'NE', 'NG', 'RE', 'RW',
                'SC', 'SD', 'SH', 'SL', 'SN', 'SO', 'SS', 'ST', 'SZ', 'TD', 'TG', 'TN', 'TZ', 'UG', 'YT', 'ZA', 'ZM', 'ZW',
            ],
            self::NORTH_AMERICA => [
                'AG', 'AI', 'AW', 'BB', 'BL', 'BM', 'BQ', 'BS', 'BZ', 'CA', 'CR', 'CU', 'CW', 'DM', 'DO', 'GD', 'GL', 'GP', 'GT', 'HN',
                'HT', 'JM', 'KN', 'KY', 'LC', 'MF', 'MQ', 'MS', 'MX', 'NI', 'PA', 'PM', 'PR', 'SV', 'SX', 'TC', 'TT', 'US', 'VC', 'VG',
                'VI',
            ],
            self::SOUTH_AMERICA => [
                'AR', 'BO', 'BR', 'CL', 'CO', 'EC', 'FK', 'GF', 'GY', 'PE', 'PY', 'SR', 'UY', 'VE',
            ],
            self::ANTARCTICA => ['AQ', 'BV', 'GS', 'HM', 'TF'],
            self::ASIA => [
                'AE', 'AF', 'AM', 'AZ', 'BD', 'BH', 'BN', 'BT', 'CN', 'GE', 'HK', 'ID', 'IL', 'IN', 'IO', 'IQ', 'IR', 'JO', 'JP', 'KG',
                'KH', 'KP', 'KR', 'KW', 'KZ', 'LA', 'LB', 'LK', 'MM', 'MN', 'MO', 'MV', 'MY', 'NP', 'OM', 'PH', 'PK', 'PS', 'QA', 'SA',
                'SG', 'SY', 'TH', 'TJ', 'TL', 'TM', 'TR', 'TW', 'UZ', 'VN', 'YE',
            ],
            self::EUROPE => [
                'AD', 'AL', 'AT', 'AX', 'BA', 'BE', 'BG', 'BY', 'CH', 'CY', 'CZ', 'DE', 'DK', 'EE', 'ES', 'FI', 'FO', 'FR', 'GB', 'GG',
                'GI', 'GR', 'HR', 'HU', 'IE', 'IM', 'IS', 'IT', 'JE', 'LI', 'LT', 'LU', 'LV', 'MC', 'MD', 'ME', 'MK', 'MT', 'NL', 'NO',
                'PL', 'PT', 'RO', 'RS', 'RU', 'SE', 'SI', 'SJ', 'SK', 'SM', 'UA', 'VA',
            ],
            self::OCEANIA => [
                'AS', 'AU', 'CC', 'CK', 'CX', 'FJ', 'FM', 'GU', 'KI', 'MH', 'MP', 'NC', 'NF', 'NR', 'NU', 'NZ', 'PF', 'PG', 'PN', 'PW',
                'SB', 'TK', 'TO', 'TV', 'UM', 'VU', 'WF', 'WS',
            ],
            self::OTHER => [],
        };
    }
}
