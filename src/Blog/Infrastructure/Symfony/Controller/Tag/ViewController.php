<?php

declare(strict_types=1);

namespace App\Blog\Infrastructure\Symfony\Controller\Tag;

use App\Blog\Domain\Data\Route as RouteBlog;
use App\Blog\Domain\Repository\PostRepository;
use App\Shared\Infrastructure\Symfony\HttpCache\CacheableResponseTrait;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class ViewController extends AbstractController
{
    use CacheableResponseTrait;

    #[Route(path: [
        'en' => '/blog/tags/{tag}',
        'fr' => '/fr/blog/tags/{tag}',
    ], name: RouteBlog::TAG_VIEW->value, methods: ['GET'])]
    public function __invoke(
        Request $request,
        string $tag,
        PostRepository $postRepository
    ): Response {
        $posts = $postRepository->findLatestPublished(
            tags: [$tag]
        );

        if ($posts === []) {
            throw $this->createNotFoundException();
        }

        $response = $this->createCacheableResponse(
            etag: ['tags:view:' . $tag, ...$posts],
            lastModified: current($posts)
                ->getPublishedAt(),
            sharedMaxAge: 60 * 60 * 24 * 30,
            freshUntil: $postRepository->findNextScheduledPublicationDate(),
        );

        if ($response->isNotModified($request)) {
            return $response;
        }

        return $this->render('blog/tags/view/index.html.twig', [
            'tag' => $tag,
            'tags' => $postRepository->findTagsAndOccurrences(),
            'posts' => $posts,
        ], $response);
    }
}
