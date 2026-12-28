<?php

declare(strict_types=1);

namespace App\Places\Infrastructure\Google\Place;

use App\Places\Application\Command\CreatePlace;
use App\Places\Domain\Data\PlaceType;

final class Autocomplete
{
    /**
     * @param array<AddressComponent> $addressComponents
     * @param array<string> $types
     */
    public function __construct(
        public string $displayName,
        public string $googleMapsURI,
        public string|null $formattedAddress,
        public Location $location,
        public array $addressComponents,
        public string $svgIconMaskURI,
        public array $types,
    ) {
    }

    public function toCreatePlace(): CreatePlace
    {
        $country = null;
        $countryCode = null;
        foreach ($this->addressComponents as $addressComponent) {
            if (in_array('country', $addressComponent->types, true)) {
                $country = $addressComponent->longText;
                $countryCode = $addressComponent->shortText;
                break;
            }
        }

        $city = null;
        foreach ($this->addressComponents as $addressComponent) {
            if (in_array('locality', $addressComponent->types, true)) {
                $city = $addressComponent->longText;
                break;
            }
        }

        if ($city === null) {
            foreach ($this->addressComponents as $addressComponent) {
                if (in_array('administrative_area_level_1', $addressComponent->types, true)) {
                    $city = $addressComponent->longText;
                    break;
                }
            }
        }

        return new CreatePlace(
            name: $this->displayName,
            coordinates: [
                $this->location->lat,
                $this->location->lng,
            ],
            formattedAddress: $this->formattedAddress,
            country: $country,
            countryCode: $countryCode,
            city: $city,
            googleMapsUrl: $this->googleMapsURI,
            iconMaskUri: $this->svgIconMaskURI,
            types: array_values(array_filter(array_map(PlaceType::tryFrom(...), $this->types))),
        );
    }
}
