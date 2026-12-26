<?php

declare(strict_types=1);

namespace App\Tests\Blog\Infrastructure\Symfony\Controller;

use App\Blog\Domain\Data\Post;
use App\Blog\Domain\Data\PostStatus;
use App\Blog\Infrastructure\Foundry\Factory\PostFactory;
use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Clock\Test\ClockSensitiveTrait;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Zenstruck\Foundry\Test\Factories;
use Zenstruck\Foundry\Test\ResetDatabase;
use function Zenstruck\Foundry\Persistence\save;

#[CoversNothing]
final class PublicationFreshnessTest extends WebTestCase
{
    use ClockSensitiveTrait;
    use Factories;
    use ResetDatabase;

    #[\Override]
    protected function tearDown(): void
    {
        self::ensureKernelShutdown();
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function listingUrls(): iterable
    {
        yield 'blog' => ['/blog'];
        yield 'rss' => ['/blog/rss.xml'];
        yield 'tag list' => ['/blog/tags'];
        yield 'tag' => ['/blog/tags/php'];
    }

    #[DataProvider('listingUrls')]
    public function testSharedCacheExpiresWhenTheNextScheduledPostGoesLive(string $url): void
    {
        self::mockTime('2026-01-01 12:00:00 UTC');
        $client = self::createClient();
        $this->createPost('live-post', '2025-12-01 12:00:00 UTC');
        $this->createPost('later-post', '2026-01-03 12:00:00 UTC');
        $this->createPost('next-post', '2026-01-01 13:00:00 UTC');

        $response = $this->request($client, $url);

        $this->assertResponseIsSuccessful();
        $this->assertSame('3600', $response->headers->getCacheControlDirective('s-maxage'));
    }

    #[DataProvider('listingUrls')]
    public function testSharedCacheKeepsItsLongLifetimeWithoutScheduledPost(string $url): void
    {
        self::mockTime('2026-01-01 12:00:00 UTC');
        $client = self::createClient();
        $this->createPost('live-post', '2025-12-01 12:00:00 UTC');

        $response = $this->request($client, $url);

        $this->assertResponseIsSuccessful();
        $this->assertGreaterThanOrEqual(60 * 60 * 24 * 14, (int) $response->headers->getCacheControlDirective('s-maxage'));
    }

    #[DataProvider('listingUrls')]
    public function testValidatorChangesWhenAnOlderPostIsEdited(string $url): void
    {
        $clock = self::mockTime('2026-01-01 12:00:00 UTC');
        $client = self::createClient();
        $olderPost = $this->createPost('older-post', '2025-11-01 12:00:00 UTC');
        $this->createPost('live-post', '2025-12-01 12:00:00 UTC');
        $etag = (string) $this->request($client, $url)
            ->getEtag();
        $clock->sleep(60);
        $olderPost->setTitle('A brand new title');
        $olderPost->setTags(['php', 'new-tag']);
        save($olderPost);

        $client->request(Request::METHOD_GET, $url, server: [
            'HTTP_IF_NONE_MATCH' => $etag,
        ]);

        $this->assertResponseStatusCodeSame(Response::HTTP_OK);
    }

    public function testSitemapListsAPostPublishedSinceTheDeployment(): void
    {
        self::mockTime('2026-01-01 12:00:00 UTC');
        $client = self::createClient();
        $this->createPost('live-post', '2025-12-01 12:00:00 UTC');
        $this->createPost('next-post', '2026-01-01 13:00:00 UTC');

        $content = (string) $this->request($client, '/sitemap.blog.xml')
            ->getContent();

        $this->assertResponseIsSuccessful();
        $this->assertStringContainsString('/blog/posts/live-post</loc>', $content);
        $this->assertStringNotContainsString('next-post', $content);
    }

    public function testSitemapIndexListsTheBlogSection(): void
    {
        $client = self::createClient();
        $this->createPost('live-post', '2025-12-01 12:00:00 UTC');

        $content = (string) $this->request($client, '/sitemap.xml')
            ->getContent();

        $this->assertResponseIsSuccessful();
        $this->assertStringContainsString('/sitemap.blog.xml</loc>', $content);
    }

    private function request(KernelBrowser $client, string $url): Response
    {
        $client->request(Request::METHOD_GET, $url);

        return $client->getResponse();
    }

    private function createPost(string $slug, string $publishedAt): Post
    {
        return PostFactory::createOne([
            'slug' => $slug,
            'status' => PostStatus::PUBLISHED,
            'publishedAt' => new \DateTimeImmutable($publishedAt),
            'tags' => ['php'],
        ]);
    }
}
