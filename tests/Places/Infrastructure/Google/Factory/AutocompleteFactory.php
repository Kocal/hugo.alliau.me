<?php

declare(strict_types=1);

namespace App\Tests\Places\Infrastructure\Google\Factory;

use App\Places\Infrastructure\Google\Place\AddressComponent;
use App\Places\Infrastructure\Google\Place\Autocomplete;
use App\Places\Infrastructure\Google\Place\Location;

final readonly class AutocompleteFactory
{
    public static function seoulTower(): Autocomplete
    {
        return new Autocomplete(
            displayName: 'N Seoul Tower',
            googleMapsURI: 'https://maps.google.com/?cid=6699200636580889253',
            formattedAddress: '105 Namsangongwon-gil, Yongsan District, Seoul, Corée du Sud',
            location: new Location(lat: 37.5511694, lng: 126.9882266),
            addressComponents: [
                new AddressComponent(longText: '105', shortText: '105', types: ['premise']),
                new AddressComponent(longText: 'Namsangongwon-gil', shortText: 'Namsangongwon-gil', types: ['sublocality_level_4', 'sublocality', 'political']),
                new AddressComponent(longText: 'Yongsan District', shortText: 'Yongsan District', types: ['sublocality_level_1', 'sublocality', 'political']),
                new AddressComponent(longText: 'Seoul', shortText: 'Seoul', types: ['administrative_area_level_1', 'political']),
                new AddressComponent(longText: 'Corée du Sud', shortText: 'KR', types: ['country', 'political']),
            ],
            svgIconMaskURI: 'https://maps.gstatic.com/mapfiles/place_api/icons/v2/generic_pinlet.svg',
            types: [
                'observation_deck',
                'tourist_attraction',
                'point_of_interest',
                'establishment',
            ]
        );
    }
}
