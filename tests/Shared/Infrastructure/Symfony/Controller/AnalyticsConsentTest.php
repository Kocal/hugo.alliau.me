<?php

declare(strict_types=1);

namespace App\Tests\Shared\Infrastructure\Symfony\Controller;

use App\Places\Domain\Data\Place;
use App\Places\Domain\Repository\PlaceRepository;
use App\Tests\Places\Infrastructure\Double\Repository\FakePlaceRepository;
use PHPUnit\Framework\Attributes\CoversNothing;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpFoundation\Request;

#[CoversNothing]
final class AnalyticsConsentTest extends WebTestCase
{
    #[\Override]
    protected function tearDown(): void
    {
        self::ensureKernelShutdown();
    }

    public function testNothingIsRequestedFromGoogleBeforeTheVisitorAccepts(): void
    {
        $client = self::createClient();

        $client->request(Request::METHOD_GET, '/fr');

        $response = $client->getResponse();
        $this->assertResponseIsSuccessful();
        $this->assertStringNotContainsString('googletagmanager.com', (string) $response->getContent());
        $this->assertStringNotContainsString('googletagmanager.com', (string) $response->headers->get('Link'));
    }

    public function testTheBannerIsHiddenByDefaultAndCanBeReopenedFromTheFooter(): void
    {
        $client = self::createClient();

        $crawler = $client->request(Request::METHOD_GET, '/fr');

        $this->assertCount(1, $crawler->filter('[data-controller="analytics-consent"] [data-analytics-consent-target="banner"][hidden]'));
        $this->assertSelectorTextSame('footer button[data-action="analytics-consent#open"]', 'Gérer les cookies');
    }

    public function testTheBannerCanBeReopenedFromThePlacesPageWhichHasNoFooter(): void
    {
        $placeRepository = new FakePlaceRepository();
        $placeRepository->add(new Place());

        $client = self::createClient();
        $client->getContainer()
            ->set(PlaceRepository::class, $placeRepository);

        $client->request(Request::METHOD_GET, '/places');

        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextSame('button[data-action="analytics-consent#open"]', 'Manage cookies');
    }
}
