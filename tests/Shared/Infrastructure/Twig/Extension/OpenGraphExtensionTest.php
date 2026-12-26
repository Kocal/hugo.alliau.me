<?php

declare(strict_types=1);

namespace App\Tests\Shared\Infrastructure\Twig\Extension;

use App\Shared\Infrastructure\Twig\Extension\OpenGraphExtension;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(OpenGraphExtension::class)]
final class OpenGraphExtensionTest extends TestCase
{
    public function testImageUrlCarriesTheEncodedPageUrlAndAShortVersion(): void
    {
        $extension = new OpenGraphExtension('https://img.test/og');

        $url = $extension->imageUrl('https://example.test/blog?a=1', 'MinIO is gone', 'How I replaced it.');

        $this->assertMatchesRegularExpression('{^https://img\.test/og\?url=https%3A%2F%2Fexample\.test%2Fblog%3Fa%3D1&v=[0-9a-f]{8}$}', $url);
    }

    public function testVersionChangesWithTheTitleOrTheDescription(): void
    {
        $extension = new OpenGraphExtension('https://img.test/og');

        $urls = [
            $extension->imageUrl('https://example.test/', 'Title', 'Description'),
            $extension->imageUrl('https://example.test/', 'Other title', 'Description'),
            $extension->imageUrl('https://example.test/', 'Title', 'Other description'),
        ];

        $this->assertCount(3, array_unique($urls));
    }
}
