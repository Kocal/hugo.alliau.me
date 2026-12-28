<?php

declare(strict_types=1);

namespace App\Tests\Places\Infrastructure\Symfony\Controller;

use App\Places\Application\CategoryFilter;
use App\Places\Application\ContinentFilter;
use App\Places\Application\PlaceFiltersFactory;
use App\Places\Domain\Data\Address;
use App\Places\Domain\Data\Continent;
use App\Places\Domain\Data\Place;
use App\Places\Domain\Data\PlaceCategory;
use App\Places\Domain\Data\PlaceType;
use App\Places\Domain\Repository\PlaceRepository;
use App\Places\Infrastructure\Symfony\Controller\ViewPlacesController;
use App\Shared\Domain\HttpCache\CacheItem;
use App\Shared\Infrastructure\Twig\Extension\JsonLdExtension;
use App\Tests\Places\Infrastructure\Double\Repository\FakePlaceRepository;
use App\User\Infrastructure\Symfony\Security\Authenticator\LoginFormAuthenticator;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\UsesClass;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpFoundation\Request;

#[CoversClass(ViewPlacesController::class)]
#[UsesClass(Address::class)]
#[UsesClass(CategoryFilter::class)]
#[UsesClass(Continent::class)]
#[UsesClass(ContinentFilter::class)]
#[UsesClass(Place::class)]
#[UsesClass(PlaceCategory::class)]
#[UsesClass(PlaceFiltersFactory::class)]
#[UsesClass(CacheItem::class)]
#[UsesClass(JsonLdExtension::class)]
#[UsesClass(LoginFormAuthenticator::class)]
final class ViewPlacesControllerTest extends WebTestCase
{
    #[\Override]
    protected function tearDown(): void
    {
        self::ensureKernelShutdown();
    }

    public function testItShowsPlaces(): void
    {
        $placeRepository = new FakePlaceRepository();
        $placeRepository->add(new Place());

        $client = self::createClient();
        $client->getContainer()
            ->set(PlaceRepository::class, $placeRepository);

        $client->request(Request::METHOD_GET, '/places');

        $this->assertResponseIsSuccessful();
        $this->assertResponseHasHeader('cache-control', 'public, max-age=1200');
    }

    public function testItShowsTheFilters(): void
    {
        $placeRepository = new FakePlaceRepository();
        $placeRepository->add(
            new Place()
                ->setTypes([PlaceType::MUSEUM])
                ->setAddress(Address::create('Musée national de Corée', [37.52, 126.98], null, 'Corée du Sud', 'KR', 'Séoul'))
        );

        $client = self::createClient();
        $client->getContainer()
            ->set(PlaceRepository::class, $placeRepository);

        $crawler = $client->request(Request::METHOD_GET, '/fr/lieux');

        $countries = $crawler->filter('[data-testid="places-country-filter"]');
        $categories = $crawler->filter('[data-testid="places-category-filter"]');
        $this->assertSame('Asie', $countries->filter('optgroup')->attr('label'));
        $this->assertSame(['Tous les pays', 'Corée du Sud (1)'], $countries->filter('option')->extract(['_text']));
        $this->assertSame(['Tous les types', 'Musées (1)'], $categories->filter('option')->extract(['_text']));
    }
}
