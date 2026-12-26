<?php

declare(strict_types=1);

namespace App\Tests\Blog\Infrastructure\Symfony\Controller\Post;

use App\Blog\Domain\Data\PostStatus;
use App\Blog\Infrastructure\Foundry\Factory\PostFactory;
use App\Blog\Infrastructure\Symfony\Controller\Post\ViewController;
use App\User\Infrastructure\Foundry\Factory\UserFactory;
use PHPUnit\Framework\Attributes\CoversClass;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpFoundation\Request;
use Zenstruck\Foundry\Test\Factories;
use Zenstruck\Foundry\Test\ResetDatabase;

#[CoversClass(ViewController::class)]
final class ViewControllerTest extends WebTestCase
{
    use Factories;
    use ResetDatabase;

    #[\Override]
    protected function tearDown(): void
    {
        self::ensureKernelShutdown();
    }

    public function testPublishedPostIsPubliclyCached(): void
    {
        $client = self::createClient();

        PostFactory::createOne([
            'slug' => 'published-post',
            'status' => PostStatus::PUBLISHED,
            'publishedAt' => new \DateTimeImmutable('-1 day'),
        ]);

        $client->request(Request::METHOD_GET, '/blog/posts/published-post');

        $this->assertResponseIsSuccessful();
        $this->assertResponseHeaderSame('Cache-Control', 'max-age=0, public, s-maxage=2592000');
    }

    public function testScheduledPostIsNotFound(): void
    {
        $client = self::createClient();

        PostFactory::createOne([
            'slug' => 'scheduled-post',
            'status' => PostStatus::PUBLISHED,
            'publishedAt' => new \DateTimeImmutable('+1 day'),
        ]);

        $client->request(Request::METHOD_GET, '/blog/posts/scheduled-post');

        $this->assertResponseStatusCodeSame(404);
    }

    public function testDraftPreviewIsNotFoundForAnonymousVisitors(): void
    {
        $client = self::createClient();

        PostFactory::createOne([
            'slug' => 'draft-post',
            'status' => PostStatus::DRAFT,
        ]);

        $client->request(Request::METHOD_GET, '/blog/posts/draft-post?preview=true');

        $this->assertResponseStatusCodeSame(404);
    }

    public function testDraftPreviewIsServedPrivatelyToAdmins(): void
    {
        $client = self::createClient();

        PostFactory::createOne([
            'slug' => 'draft-post',
            'status' => PostStatus::DRAFT,
        ]);

        $client->loginUser(UserFactory::createOne([
            'roles' => ['ROLE_ADMIN'],
        ]));

        $client->request(Request::METHOD_GET, '/blog/posts/draft-post?preview=true');

        $this->assertResponseIsSuccessful();
        $this->assertResponseHeaderSame('X-Robots-Tag', 'noindex, nofollow');
        $this->assertStringContainsString('private', (string) $client->getResponse()->headers->get('Cache-Control'));
        $this->assertStringNotContainsString('s-maxage', (string) $client->getResponse()->headers->get('Cache-Control'));
    }

    public function testOpenGraphImageComesFromTheImageService(): void
    {
        $client = self::createClient();

        PostFactory::createOne([
            'slug' => 'og-post',
            'title' => 'MinIO is gone',
            'description' => 'How I replaced it with RustFS.',
            'status' => PostStatus::PUBLISHED,
            'publishedAt' => new \DateTimeImmutable('-1 day'),
        ]);
        $expected = 'https://image.kocal.fr/og?url=http%3A%2F%2Flocalhost%2Fblog%2Fposts%2Fog-post&v=' . substr(hash('xxh128', "MinIO is gone\0How I replaced it with RustFS."), 0, 8);

        $client->request(Request::METHOD_GET, '/blog/posts/og-post');

        $this->assertResponseIsSuccessful();
        $this->assertSelectorExists(sprintf('meta[property="og:image"][content="%s"]', $expected));
        $this->assertStringContainsString(sprintf('"url":"%s"', $expected), (string) $client->getResponse()->getContent());
    }

    public function testPostWithSeveralHeadingsShowsATableOfContents(): void
    {
        $client = self::createClient();
        PostFactory::createOne([
            'slug' => 'post-with-headings',
            'status' => PostStatus::PUBLISHED,
            'publishedAt' => new \DateTimeImmutable('-1 day'),
            'content' => "## One\n\nText\n\n## Two\n\n### Three",
        ]);

        $crawler = $client->request(Request::METHOD_GET, '/blog/posts/post-with-headings');

        $this->assertResponseIsSuccessful();
        $links = $crawler->filter('[data-testid="toc-aside"] [data-testid="toc-link"]');
        $this->assertCount(3, $links);
        $this->assertSame('#content-One', $links->first()->attr('href'));
        $this->assertSame('Three', trim($links->last()->text()));
    }

    public function testPostWithASingleHeadingHasNoTableOfContents(): void
    {
        $client = self::createClient();
        PostFactory::createOne([
            'slug' => 'post-with-one-heading',
            'status' => PostStatus::PUBLISHED,
            'publishedAt' => new \DateTimeImmutable('-1 day'),
            'content' => "## Only\n\nText",
        ]);

        $crawler = $client->request(Request::METHOD_GET, '/blog/posts/post-with-one-heading');

        $this->assertResponseIsSuccessful();
        $this->assertCount(0, $crawler->filter('[data-testid="toc-link"]'));
    }
}
