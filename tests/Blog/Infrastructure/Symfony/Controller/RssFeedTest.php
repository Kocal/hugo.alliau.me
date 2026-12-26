<?php

declare(strict_types=1);

namespace App\Tests\Blog\Infrastructure\Symfony\Controller;

use App\Blog\Domain\Data\PostStatus;
use App\Blog\Infrastructure\Foundry\Factory\PostFactory;
use PHPUnit\Framework\Attributes\CoversNothing;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpFoundation\Request;
use Zenstruck\Foundry\Test\Factories;
use Zenstruck\Foundry\Test\ResetDatabase;

#[CoversNothing]
final class RssFeedTest extends WebTestCase
{
    use Factories;
    use ResetDatabase;

    #[\Override]
    protected function tearDown(): void
    {
        self::ensureKernelShutdown();
    }

    public function testDatesFollowRfc822(): void
    {
        $client = self::createClient();
        PostFactory::createOne([
            'slug' => 'dated-post',
            'status' => PostStatus::PUBLISHED,
            'publishedAt' => new \DateTimeImmutable('2020-01-02 13:37:00 UTC'),
        ]);

        $client->request(Request::METHOD_GET, '/blog/rss.xml');

        $channel = new \SimpleXMLElement((string) $client->getResponse()->getContent())->channel;
        $this->assertResponseIsSuccessful();
        $this->assertSame('Thu, 02 Jan 2020 13:37:00 +0000', (string) $channel->item->pubDate);
        $this->assertNotFalse(\DateTimeImmutable::createFromFormat(\DATE_RSS, (string) $channel->lastBuildDate));
    }
}
