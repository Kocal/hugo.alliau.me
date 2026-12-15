<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Markdown;

use App\Shared\Domain\Markdown\MarkdownConverter;
use App\Shared\Domain\Markdown\MarkdownDocument;
use App\Shared\Domain\Markdown\MarkdownHeading;
use App\Shared\Infrastructure\Markdown\Extension\Chart\Renderer\ChartBlockRenderer;
use App\Shared\Infrastructure\Markdown\Extension\CodeBlockHighlight\Renderer\CodeBlockRenderer;
use App\Shared\Infrastructure\Markdown\Extension\CustomContainer\CustomContainerExtension;
use App\Shared\Infrastructure\Markdown\Extension\GitHubEmojis\GitHubEmojisExtension;
use App\Shared\Infrastructure\Markdown\Extension\Image\Renderer\ObjectKeyImageRenderer;
use App\Shared\Infrastructure\Markdown\Normalizer\SymfonySluggerNormalizer;
use League\CommonMark\Environment\Environment;
use League\CommonMark\Extension\Attributes\AttributesExtension;
use League\CommonMark\Extension\CommonMark\CommonMarkCoreExtension;
use League\CommonMark\Extension\CommonMark\Node\Block\FencedCode;
use League\CommonMark\Extension\CommonMark\Node\Block\Heading;
use League\CommonMark\Extension\CommonMark\Node\Inline\Image;
use League\CommonMark\Extension\GithubFlavoredMarkdownExtension;
use League\CommonMark\Extension\HeadingPermalink\HeadingPermalinkExtension;
use League\CommonMark\Node\Block\Document;
use League\CommonMark\Node\Node;
use League\CommonMark\Node\Query;
use League\CommonMark\Node\RawMarkupContainerInterface;
use League\CommonMark\Node\StringContainerHelper;
use League\CommonMark\Parser\MarkdownParser;
use League\CommonMark\Renderer\HtmlRenderer;
use Psr\Link\LinkInterface;
use Symfony\Component\WebLink\Link;
use Symfony\UX\Chartjs\Builder\ChartBuilderInterface;
use Symfony\UX\Image\Renderer\ImageRendererInterface;

final readonly class LeagueCommonMarkMarkdownConverter implements MarkdownConverter
{
    private Environment $environment;

    private MarkdownParser $parser;

    private ObjectKeyImageRenderer $objectKeyImageRenderer;

    public function __construct(
        private \Twig\Environment $twig,
        ImageRendererInterface $imageRenderer,
        ChartBuilderInterface $chartBuilder,
    ) {
        $this->objectKeyImageRenderer = new ObjectKeyImageRenderer($imageRenderer, $this->twig);
        $this->environment = new Environment([
            'heading_permalink' => [
                'apply_id_to_heading' => true,
                'symbol' => '​',
                'aria_hidden' => false,
            ],
            'slug_normalizer' => [
                'instance' => new SymfonySluggerNormalizer(),
            ],
        ]);
        $this->environment->addExtension(new CommonMarkCoreExtension());
        $this->environment->addExtension(new GithubFlavoredMarkdownExtension());
        $this->environment->addExtension(new HeadingPermalinkExtension());
        $this->environment->addExtension(new CustomContainerExtension($this->twig));
        $this->environment->addExtension(new GitHubEmojisExtension());
        $this->environment->addExtension(new AttributesExtension());
        $this->environment->addRenderer(FencedCode::class, new CodeBlockRenderer());
        $this->environment->addRenderer(FencedCode::class, new ChartBlockRenderer($chartBuilder, $this->twig), 10);
        $this->environment->addRenderer(Image::class, $this->objectKeyImageRenderer, 10);

        $this->parser = new MarkdownParser($this->environment);
    }

    #[\Override]
    public function __invoke(string $input): MarkdownDocument
    {
        $this->objectKeyImageRenderer->drainPriorityImages();

        $document = $this->parser->parse($input);

        $htmlRenderer = new HtmlRenderer($this->environment);

        $renderedContent = $htmlRenderer->renderNodes([$document]);

        return new MarkdownDocument(
            renderedContent: $renderedContent,
            webLinks: $this->getWebLinks($document),
            headings: $this->getHeadings($document),
        );
    }

    /**
     * @return list<MarkdownHeading>
     */
    private function getHeadings(Document $document): array
    {
        $headings = [];

        foreach (new Query()->where(Query::type(Heading::class))->findAll($document) as $heading) {
            if (! $heading instanceof Heading || ! \in_array($heading->getLevel(), [2, 3], true)) {
                continue;
            }

            $id = $heading->data->get('attributes/id', null);
            if (! \is_string($id)) {
                continue;
            }

            $headings[] = new MarkdownHeading(
                level: $heading->getLevel(),
                id: $id,
                text: trim(StringContainerHelper::getChildText($heading, [RawMarkupContainerInterface::class])),
            );
        }

        return $headings;
    }

    /**
     * @return list<LinkInterface>
     */
    private function getWebLinks(Document $document): array
    {
        $webLinks = [];

        $imagesWithHighPriority = new Query()
            ->where(fn (Node $node): bool => $node instanceof Image && $node->data->get('attributes.fetchpriority', '') === 'high')
            ->findAll($document);

        foreach ($imagesWithHighPriority as $image) {
            if (! $image instanceof Image || ObjectKeyImageRenderer::isObjectKey($image->getUrl())) {
                continue;
            }

            $webLinks[] = new Link()
                ->withHref($image->getUrl())
                ->withAttribute('as', 'image')
                ->withAttribute('fetchpriority', 'high');
        }

        foreach ($this->objectKeyImageRenderer->drainPriorityImages() as $img) {
            if (! \is_string($img['src'] ?? null)) {
                continue;
            }

            $link = new Link()
                ->withHref($img['src'])
                ->withAttribute('as', 'image')
                ->withAttribute('fetchpriority', 'high');

            if (\is_string($img['srcset'] ?? null)) {
                $link = $link
                    ->withAttribute('imagesrcset', $img['srcset'])
                    ->withAttribute('imagesizes', \is_string($img['sizes'] ?? null) ? $img['sizes'] : '100vw');
            }

            $webLinks[] = $link;
        }

        return $webLinks;
    }
}
