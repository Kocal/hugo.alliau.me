<?php

declare(strict_types=1);

namespace App\Tests\Shared\Infrastructure\Symfony\Controller;

use App\Blog\Domain\Data\PostStatus;
use App\Blog\Infrastructure\Foundry\Factory\PostFactory;
use App\Places\Domain\Data\Place;
use App\Places\Domain\Repository\PlaceRepository;
use App\Recipes\Domain\Data\Ingredient;
use App\Recipes\Domain\Data\Recipe;
use App\Recipes\Domain\Data\RecipeContent;
use App\Recipes\Domain\Data\Step;
use App\Recipes\Domain\Data\Unit;
use App\Recipes\Domain\Repository\RecipeRepository;
use App\Shared\Domain\Data\Locale;
use App\Tests\Places\Infrastructure\Double\Repository\FakePlaceRepository;
use App\Tests\Recipes\Infrastructure\Double\Repository\FakeRecipeRepository;
use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\DomCrawler\Crawler;
use Symfony\Component\HttpFoundation\Request;
use Zenstruck\Foundry\Test\Factories;
use Zenstruck\Foundry\Test\ResetDatabase;

#[CoversNothing]
final class SeoMetadataTest extends WebTestCase
{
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
    public static function pages(): iterable
    {
        yield 'home' => ['/'];
        yield 'blog' => ['/blog'];
        yield 'post' => ['/blog/posts/some-post'];
        yield 'tag list' => ['/blog/tags'];
        yield 'tag' => ['/blog/tags/php'];
        yield 'cv' => ['/fr/cv'];
        yield 'places' => ['/places'];
        yield 'recipes' => ['/fr/recettes'];
    }

    #[DataProvider('pages')]
    public function testEveryPageHasADescriptionAndASocialCard(string $url): void
    {
        $placeRepository = new FakePlaceRepository();
        $placeRepository->add(new Place());

        $client = self::createClient();
        $client->getContainer()
            ->set(PlaceRepository::class, $placeRepository);
        PostFactory::createOne([
            'slug' => 'some-post',
            'status' => PostStatus::PUBLISHED,
            'publishedAt' => new \DateTimeImmutable('-1 day'),
            'tags' => ['php'],
        ]);

        $crawler = $client->request(Request::METHOD_GET, $url);

        $this->assertResponseIsSuccessful();
        $this->assertCount(1, $crawler->filter('meta[name="description"]:not([content=""])'));
        $this->assertCount(1, $crawler->filter('meta[property="og:title"]:not([content=""])'));
        $this->assertCount(1, $crawler->filter('meta[property="og:description"]:not([content=""])'));
        $this->assertCount(1, $crawler->filter(\sprintf('meta[property="og:url"][content="http://localhost%s"]', $url)));
        $this->assertStringContainsString(rawurlencode('http://localhost' . $url), (string) $crawler->filter('meta[property="og:image"]')->attr('content'));
    }

    public function testPostExposesItsPublicationAndModificationDates(): void
    {
        $client = self::createClient();
        $post = PostFactory::createOne([
            'slug' => 'some-post',
            'status' => PostStatus::PUBLISHED,
            'publishedAt' => new \DateTimeImmutable('2020-01-02 13:37:00 UTC'),
        ]);

        $crawler = $client->request(Request::METHOD_GET, '/blog/posts/some-post');

        $article = $this->jsonLd($crawler, 'TechArticle');
        $this->assertSame('2020-01-02T13:37:00+00:00', $article['datePublished']);
        $this->assertSame($post->getLastModifiedAt()->format('c'), $article['dateModified']);
        $this->assertSelectorExists('meta[property="og:type"][content="article"]');
    }

    public function testRecipeExposesItsStructuredData(): void
    {
        $repository = new FakeRecipeRepository();
        $repository->add(new Recipe()
            ->setName('Nouilles udon')
            ->setSlug('udon')
            ->setVisible(true)
            ->setLocale(Locale::FR)
            ->setServings(2)
            ->setContent(new RecipeContent([
                new Step('s2', 'Servir </script>', [
                    new Step('s1', 'Cuire', [new Ingredient('i1', 'de nouilles', 300.0, null, Unit::G)]),
                    new Ingredient('i2', 'sésame'),
                ]),
            ])));
        $client = self::createClient();
        $client->getContainer()
            ->set(RecipeRepository::class, $repository);

        $crawler = $client->request(Request::METHOD_GET, '/fr/recettes/udon');

        $recipe = $this->jsonLd($crawler, 'Recipe');
        $this->assertSame('Nouilles udon', $recipe['name']);
        $this->assertSame('2', $recipe['recipeYield']);
        $this->assertSame(['300 g de nouilles', 'sésame'], $recipe['recipeIngredient']);
        $this->assertSame([
            [
                '@type' => 'HowToStep',
                'text' => 'Cuire',
            ],
            [
                '@type' => 'HowToStep',
                'text' => 'Servir </script>',
            ],
        ], $recipe['recipeInstructions']);
    }

    /**
     * @return array<string, mixed>
     */
    private function jsonLd(Crawler $crawler, string $type): array
    {
        foreach ($crawler->filter('script[type="application/ld+json"]') as $node) {
            $data = json_decode($node->textContent, true, flags: \JSON_THROW_ON_ERROR);
            if (\is_array($data) && ($data['@type'] ?? null) === $type) {
                return $data;
            }
        }

        $this->fail(\sprintf('No "%s" JSON-LD found.', $type));
    }
}
