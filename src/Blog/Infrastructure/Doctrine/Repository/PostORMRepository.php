<?php

declare(strict_types=1);

namespace App\Blog\Infrastructure\Doctrine\Repository;

use App\Blog\Domain\Data\Post;
use App\Blog\Domain\Data\PostStatus;
use App\Blog\Domain\Repository\PostRepository;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Query\ResultSetMapping;
use Doctrine\ORM\QueryBuilder;
use Doctrine\Persistence\ManagerRegistry;
use function Symfony\Component\Clock\now;

/**
 * @extends ServiceEntityRepository<Post>
 */
final class PostORMRepository extends ServiceEntityRepository implements PostRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Post::class);
    }

    #[\Override]
    public function getOneLatestPublished(): Post
    {
        return $this->getLatestPublishedQueryBuilder()
            ->setMaxResults(1)
            ->getQuery()
            ->getSingleResult();
    }

    #[\Override]
    public function findNextScheduledPublicationDate(): ?\DateTimeImmutable
    {
        $post = $this->createQueryBuilder('post')
            ->where('post.status = :status')
            ->andWhere('post.publishedAt > :now')
            ->orderBy('post.publishedAt', 'ASC')
            ->setParameter('status', PostStatus::PUBLISHED)
            ->setParameter('now', now(), Types::DATETIME_IMMUTABLE)
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult();

        return $post instanceof Post ? $post->getPublishedAt() : null;
    }

    /**
     * @param list<string> $tags
     * @return list<Post>
     */
    #[\Override]
    public function findLatestPublished(array $tags = []): array
    {
        /** @var list<Post> $posts */
        $posts = $this->getLatestPublishedQueryBuilder()
            ->getQuery()
            ->getResult();

        return array_values(array_filter(
            $posts,
            static fn (Post $post): bool => array_diff($tags, $post->getTags()) === [],
        ));
    }

    /**
     * @return array<string>
     */
    #[\Override]
    public function findTags(): array
    {
        $rsm = new ResultSetMapping();
        $rsm->addScalarResult('tag', 'tag');

        $nativeQuery = $this->getEntityManager()
            ->createNativeQuery(<<<SQL
            SELECT DISTINCT post_tag.value AS tag
            FROM {$this->getEntityManager()->getClassMetadata(Post::class)->getTableName()} AS post, JSON_EACH(post.tags) AS post_tag
            WHERE post.status = :status AND post.published_at <= :now
SQL
                , $rsm)
            ->setParameter('status', PostStatus::PUBLISHED)
            ->setParameter('now', now(), Types::DATETIME_IMMUTABLE);

        return $nativeQuery->getSingleColumnResult();
    }

    /**
     * @return list<array{ tag: string, occurrences: int }>
     */
    #[\Override]
    public function findTagsAndOccurrences(): array
    {
        $rsm = new ResultSetMapping();
        $rsm->addScalarResult('tag', 'tag');
        $rsm->addScalarResult('occurrences', 'occurrences');

        $nativeQuery = $this->getEntityManager()
            ->createNativeQuery(<<<SQL
            SELECT post_tag.value AS tag, COUNT(*) AS occurrences
            FROM {$this->getEntityManager()->getClassMetadata(Post::class)->getTableName()} AS post, JSON_EACH(post.tags) AS post_tag
            WHERE post.status = :status AND post.published_at <= :now
            GROUP BY post_tag.value
            ORDER BY occurrences DESC, tag ASC
SQL
                , $rsm)
            ->setParameter('status', PostStatus::PUBLISHED)
            ->setParameter('now', now(), Types::DATETIME_IMMUTABLE);

        return $nativeQuery->execute();
    }

    private function getLatestPublishedQueryBuilder(): QueryBuilder
    {
        return $this->createQueryBuilder('post')
            ->where('post.status = :status')
            ->andWhere('post.publishedAt IS NOT NULL')
            ->andWhere('post.publishedAt <= :now')
            ->orderBy('post.publishedAt', 'DESC')
            ->setParameter('status', PostStatus::PUBLISHED)
            ->setParameter('now', now(), Types::DATETIME_IMMUTABLE);
    }
}
