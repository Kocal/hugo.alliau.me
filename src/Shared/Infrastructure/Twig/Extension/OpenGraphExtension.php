<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Twig\Extension;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

final class OpenGraphExtension extends AbstractExtension
{
    public function __construct(
        #[Autowire(env: 'OG_IMAGE_URL')]
        private readonly string $imageGeneratorUrl,
    ) {
    }

    #[\Override]
    public function getFunctions(): iterable
    {
        yield new TwigFunction('open_graph_image_url', $this->imageUrl(...));
    }

    /**
     * The version changes only when the card (title, description) changes, so the generated image gets a new URL
     * and every cache in between, including the social networks', picks it up without a purge.
     */
    public function imageUrl(string $pageUrl, string $title, string $description): string
    {
        return \sprintf(
            '%s?url=%s&v=%s',
            $this->imageGeneratorUrl,
            rawurlencode($pageUrl),
            substr(hash('xxh128', $title . "\0" . $description), 0, 8),
        );
    }
}
