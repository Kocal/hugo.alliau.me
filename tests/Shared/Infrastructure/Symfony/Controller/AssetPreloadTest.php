<?php

declare(strict_types=1);

namespace App\Tests\Shared\Infrastructure\Symfony\Controller;

use PHPUnit\Framework\Attributes\CoversNothing;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpFoundation\Request;

#[CoversNothing]
final class AssetPreloadTest extends WebTestCase
{
    #[\Override]
    protected function tearDown(): void
    {
        self::ensureKernelShutdown();
    }

    public function testTheUprightInterFontIsPreloadedThroughTheLinkHeader(): void
    {
        $client = self::createClient();

        $client->request(Request::METHOD_GET, '/fr');

        $this->assertResponseIsSuccessful();
        $this->assertMatchesRegularExpression(
            '~</build/InterVariable\.subset-[\w-]+\.woff2>; rel="preload"; as="font"; type="font/woff2"; crossorigin="anonymous"~',
            (string) $client->getResponse()
                ->headers->get('Link'),
        );
    }
}
