<?php

declare(strict_types=1);

namespace App\Tests\Blog\Infrastructure\Doctrine\Repository;

use App\Blog\Domain\Data\PostStatus;
use App\Blog\Domain\Repository\PostRepository;
use App\Blog\Infrastructure\Doctrine\Repository\PostORMRepository;
use App\Blog\Infrastructure\Foundry\Factory\PostFactory;
use PHPUnit\Framework\Attributes\CoversClass;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Zenstruck\Foundry\Test\Factories;
use Zenstruck\Foundry\Test\ResetDatabase;

#[CoversClass(PostORMRepository::class)]
final class PostORMRepositoryTest extends KernelTestCase
{
    use Factories;
    use ResetDatabase;

    public function testFindTagsIgnoresPostsThatAreNotPubliclyVisible(): void
    {
        $this->createPosts();
        $repository = self::getContainer()->get(PostRepository::class);

        $tags = $repository->findTags();

        $this->assertEqualsCanonicalizing(['php', 'symfony'], $tags);
    }

    public function testFindTagsAndOccurrencesIgnoresPostsThatAreNotPubliclyVisible(): void
    {
        $this->createPosts();
        $repository = self::getContainer()->get(PostRepository::class);

        $tags = $repository->findTagsAndOccurrences();

        $this->assertSame([
            'php' => 2,
            'symfony' => 1,
        ], array_column($tags, 'occurrences', 'tag'));
    }

    private function createPosts(): void
    {
        PostFactory::createOne([
            'slug' => 'published-post',
            'status' => PostStatus::PUBLISHED,
            'publishedAt' => new \DateTimeImmutable('2020-01-01'),
            'tags' => ['php', 'symfony'],
        ]);
        PostFactory::createOne([
            'slug' => 'other-published-post',
            'status' => PostStatus::PUBLISHED,
            'publishedAt' => new \DateTimeImmutable('2020-01-02'),
            'tags' => ['php'],
        ]);
        PostFactory::createOne([
            'slug' => 'draft-post',
            'status' => PostStatus::DRAFT,
            'publishedAt' => new \DateTimeImmutable('2020-01-03'),
            'tags' => ['php', 'draft-only'],
        ]);
        PostFactory::createOne([
            'slug' => 'scheduled-post',
            'status' => PostStatus::PUBLISHED,
            'publishedAt' => new \DateTimeImmutable('+1 year'),
            'tags' => ['php', 'scheduled-only'],
        ]);
    }
}
