<?php

declare(strict_types=1);

namespace App\Tests\Places\Infrastructure\EasyAdmin\Controller;

use App\Places\Application\Command\CreatePlace;
use App\Places\Application\Command\CreatePlaceHandler;
use App\Places\Domain\Data\Address;
use App\Places\Domain\Data\Place;
use App\Places\Domain\Data\PlaceType;
use App\Places\Domain\Repository\PlaceRepository;
use App\Places\Infrastructure\EasyAdmin\Controller\PlaceCrudController;
use App\Places\Infrastructure\Google\Place\AddressComponent;
use App\Places\Infrastructure\Google\Place\Autocomplete;
use App\Tests\Places\Infrastructure\Google\Factory\AutocompleteFactory;
use App\User\Infrastructure\Foundry\Factory\UserFactory;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\UsesClass;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpFoundation\Request;
use Zenstruck\Foundry\Test\Factories;
use Zenstruck\Foundry\Test\ResetDatabase;

#[CoversClass(PlaceCrudController::class)]
#[UsesClass(Autocomplete::class)]
#[UsesClass(CreatePlace::class)]
#[UsesClass(CreatePlaceHandler::class)]
#[UsesClass(Address::class)]
#[UsesClass(Place::class)]
final class PlaceCrudControllerTest extends WebTestCase
{
    use Factories;
    use ResetDatabase;

    #[\Override]
    protected function tearDown(): void
    {
        self::ensureKernelShutdown();
    }

    public function testItImportsAPlaceFromGooglePlacesAutocomplete(): void
    {
        $client = self::createClient();
        $client->loginUser(UserFactory::createOne([
            'roles' => ['ROLE_ADMIN'],
        ]));

        $crawler = $client->request(Request::METHOD_GET, '/admin/place');
        self::assertResponseIsSuccessful();

        $form = $crawler->filter('[data-testid="import-from-google-places"]')
            ->form();
        $client->submit($form, [
            'place_autocomplete' => $this->toGoogleJson(AutocompleteFactory::seoulTower()),
        ]);

        self::assertResponseRedirects();

        $places = self::getContainer()->get(PlaceRepository::class)->findAll();
        $this->assertCount(1, $places);
        $address = $places[0]->getAddress();
        $this->assertNotNull($address);
        $this->assertSame('N Seoul Tower', $address->getName());
        $this->assertSame('Seoul', $address->getCity());
        $this->assertSame('Corée du Sud', $address->getCountry());
        $this->assertSame('KR', $address->getCountryCode());
        $this->assertSame('https://maps.gstatic.com/mapfiles/place_api/icons/v2/generic_pinlet.svg', $places[0]->getIconMaskUri());
        $this->assertSame([
            PlaceType::TOURIST_ATTRACTION,
            PlaceType::POINT_OF_INTEREST,
            PlaceType::ESTABLISHMENT,
        ], $places[0]->getTypes());
    }

    public function testItImportsAPlaceWhoseAddressComponentsHaveNoText(): void
    {
        $client = self::createClient();
        $client->loginUser(UserFactory::createOne([
            'roles' => ['ROLE_ADMIN'],
        ]));
        $crawler = $client->request(Request::METHOD_GET, '/admin/place');
        $form = $crawler->filter('[data-testid="import-from-google-places"]')
            ->form();
        $googleJson = json_encode([
            'displayName' => 'N Seoul Tower',
            'googleMapsURI' => 'https://maps.google.com/?cid=6699200636580889253',
            'formattedAddress' => null,
            'location' => [
                'lat' => 37.5511694,
                'lng' => 126.9882266,
            ],
            'addressComponents' => [
                [
                    'longText' => null,
                    'shortText' => null,
                    'types' => ['premise'],
                ],
                [
                    'longText' => 'Seoul',
                    'shortText' => null,
                    'types' => ['administrative_area_level_1', 'political'],
                ],
                [
                    'longText' => 'Corée du Sud',
                    'shortText' => null,
                    'types' => ['country', 'political'],
                ],
            ],
            'svgIconMaskURI' => 'https://maps.gstatic.com/mapfiles/place_api/icons/v2/generic_pinlet.svg',
            'types' => ['tourist_attraction'],
        ], \JSON_THROW_ON_ERROR);

        $client->submit($form, [
            'place_autocomplete' => $googleJson,
        ]);

        self::assertResponseRedirects();
        $places = self::getContainer()->get(PlaceRepository::class)->findAll();
        $this->assertCount(1, $places);
        $address = $places[0]->getAddress();
        $this->assertNotNull($address);
        $this->assertSame('Seoul', $address->getCity());
        $this->assertSame('Corée du Sud', $address->getCountry());
        $this->assertNull($address->getCountryCode());
    }

    private function toGoogleJson(Autocomplete $autocomplete): string
    {
        return json_encode([
            'displayName' => $autocomplete->displayName,
            'googleMapsURI' => $autocomplete->googleMapsURI,
            'formattedAddress' => $autocomplete->formattedAddress,
            'location' => [
                'lat' => $autocomplete->location->lat,
                'lng' => $autocomplete->location->lng,
            ],
            'addressComponents' => array_map(static fn (AddressComponent $component): array => [
                'longText' => $component->longText,
                'shortText' => $component->shortText,
                'types' => $component->types,
            ], $autocomplete->addressComponents),
            'svgIconMaskURI' => $autocomplete->svgIconMaskURI,
            'types' => $autocomplete->types,
        ], \JSON_THROW_ON_ERROR);
    }
}
