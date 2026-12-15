<?php

declare(strict_types=1);

namespace App\Tests\Shared\Infrastructure\Markdown\Extension\Chart\Renderer;

use App\Shared\Domain\Markdown\MarkdownConverter;
use App\Shared\Infrastructure\Markdown\Extension\Chart\ChartDataTable;
use App\Shared\Infrastructure\Markdown\Extension\Chart\ChartText;
use App\Shared\Infrastructure\Markdown\Extension\Chart\Exception\InvalidChartException;
use App\Shared\Infrastructure\Markdown\Extension\Chart\Renderer\ChartBlockRenderer;
use App\Shared\Infrastructure\Markdown\LeagueCommonMarkMarkdownConverter;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\UsesClass;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\DomCrawler\Crawler;
use Symfony\Component\Translation\LocaleSwitcher;

#[CoversClass(ChartBlockRenderer::class)]
#[CoversClass(InvalidChartException::class)]
#[UsesClass(ChartDataTable::class)]
#[UsesClass(ChartText::class)]
#[UsesClass(LeagueCommonMarkMarkdownConverter::class)]
final class ChartBlockRendererTest extends KernelTestCase
{
    private const string BAR_CHART = <<<'MARKDOWN'
        ```chart
        {
            "type": "bar",
            "data": {
                "labels": ["Dashboard", "Table search"],
                "datasets": [
                    { "label": "3.6.0", "data": [61, 86] },
                    { "label": "3.8.0", "data": [97, 183] }
                ]
            },
            "options": {
                "indexAxis": "y",
                "plugins": { "title": { "display": true, "text": ["Requests per second", "(worker mode)"] } }
            }
        }
        ```
        MARKDOWN;

    #[\Override]
    protected function tearDown(): void
    {
        self::ensureKernelShutdown();
    }

    public function testChartBlockRendersATitledCanvasDeferredUntilVisible(): void
    {
        $converter = $this->converter();

        $document = $converter(self::BAR_CHART);

        $crawler = new Crawler($document->renderedContent);
        $this->assertSame('Requests per second (worker mode)', $crawler->filter('[data-testid="markdown-chart"] figcaption')->text());
        $canvas = $crawler->filter('[data-testid="markdown-chart"] template[data-markdown-chart-target="chart"] canvas');
        $this->assertSame('symfony--ux-chartjs--chart', $canvas->attr('data-controller'));
        $this->assertSame('img', $canvas->attr('role'));
        $this->assertSame('Requests per second (worker mode)', $canvas->attr('aria-label'));
        $view = json_decode((string) $canvas->attr('data-symfony--ux-chartjs--chart-view-value'), true, flags: \JSON_THROW_ON_ERROR);
        $this->assertIsArray($view);
        $this->assertSame('bar', $view['type']);
        $this->assertSame([
            'indexAxis' => 'y',
            'plugins' => [
                'title' => [
                    'display' => false,
                    'text' => ['Requests per second', '(worker mode)'],
                ],
                'legend' => [
                    'display' => true,
                ],
            ],
            'maintainAspectRatio' => false,
        ], $view['options']);
        $this->assertStringContainsString('aspect-ratio: 2', (string) $crawler->filter('[data-testid="markdown-chart-frame"]')->attr('style'));
        $this->assertStringNotContainsString('<pre', $document->renderedContent);
    }

    public function testChartBlockRendersItsDataAsATranslatedTable(): void
    {
        $converter = $this->converter();
        /** @var LocaleSwitcher $localeSwitcher */
        $localeSwitcher = self::getContainer()->get(LocaleSwitcher::class);

        $html = $localeSwitcher->runWithLocale('fr', static fn (): string => $converter(self::BAR_CHART)->renderedContent);

        $crawler = new Crawler($html);
        $this->assertSame('Voir les données', $crawler->filter('[data-testid="markdown-chart"] summary')->text());
        $table = $crawler->filter('[data-testid="markdown-chart-table"]');
        $this->assertSame('Requests per second (worker mode)', $table->filter('caption')->text());
        $this->assertSame(['3.6.0', '3.8.0'], $table->filter('thead th')->each(static fn (Crawler $cell): string => $cell->text()));
        $this->assertSame(['Dashboard', 'Table search'], $table->filter('tbody th')->each(static fn (Crawler $cell): string => $cell->text()));
        $this->assertSame(['61', '97', '86', '183'], $table->filter('tbody td')->each(static fn (Crawler $cell): string => $cell->text()));
    }

    public function testPieChartKeepsTheWideDefaultAspectRatioAndNamesUnlabeledValues(): void
    {
        $converter = $this->converter();

        $document = $converter(<<<'MARKDOWN'
            ```chart
            {"type": "pie", "data": {"labels": ["Yes", "No"], "datasets": [{"data": [3, 1]}]}, "options": {"plugins": {"title": {"text": "Answers"}}}}
            ```
            MARKDOWN);

        $crawler = new Crawler($document->renderedContent);
        $this->assertStringContainsString('aspect-ratio: 2', (string) $crawler->filter('[data-testid="markdown-chart-frame"]')->attr('style'));
        $this->assertSame(['Value'], $crawler->filter('[data-testid="markdown-chart-table"] thead th')->each(static fn (Crawler $cell): string => $cell->text()));
    }

    public function testAspectRatioOptionSizesTheChart(): void
    {
        $converter = $this->converter();

        $document = $converter(<<<'MARKDOWN'
            ```chart
            {"type": "line", "data": {"datasets": [{"data": [{"x": 1, "y": 2}]}]}, "options": {"aspectRatio": 1.5, "plugins": {"title": {"text": "Points"}}}}
            ```
            MARKDOWN);

        $crawler = new Crawler($document->renderedContent);
        $this->assertStringContainsString('aspect-ratio: 1.5', (string) $crawler->filter('[data-testid="markdown-chart-frame"]')->attr('style'));
        $this->assertCount(0, $crawler->filter('[data-testid="markdown-chart-table"]'));
    }

    /**
     * @param array<string, mixed>|null $legend
     */
    #[DataProvider('provideLegends')]
    public function testLegendIsShownOnlyWhenColorsNeedNaming(string $type, int $datasetCount, ?array $legend, bool $expectedDisplay): void
    {
        $converter = $this->converter();
        $plugins = [
            'title' => [
                'text' => 'Chart',
            ],
        ];
        if ($legend !== null) {
            $plugins['legend'] = $legend;
        }

        $config = [
            'type' => $type,
            'data' => [
                'datasets' => array_fill(0, $datasetCount, [
                    'data' => [1],
                ]),
            ],
            'options' => [
                'plugins' => $plugins,
            ],
        ];
        $document = $converter(\sprintf("```chart\n%s\n```", json_encode($config, \JSON_THROW_ON_ERROR)));

        $crawler = new Crawler($document->renderedContent);
        $view = json_decode((string) $crawler->filter('canvas')->attr('data-symfony--ux-chartjs--chart-view-value'), true, flags: \JSON_THROW_ON_ERROR);
        $this->assertIsArray($view);
        $this->assertIsArray($view['options']);
        $this->assertIsArray($view['options']['plugins']);
        $this->assertIsArray($view['options']['plugins']['legend']);
        $this->assertSame($expectedDisplay, $view['options']['plugins']['legend']['display']);
    }

    /**
     * @return iterable<string, array{string, int, array<string, mixed>|null, bool}>
     */
    public static function provideLegends(): iterable
    {
        yield 'one bar series' => ['bar', 1, null, false];
        yield 'two line series' => ['line', 2, null, true];
        yield 'pie slices' => ['pie', 1, null, true];
        yield 'explicit display wins' => ['bar', 1, [
            'display' => true,
            'position' => 'bottom',
        ], true];
    }

    public function testOtherFencedCodeIsLeftToTheCodeBlockRenderer(): void
    {
        $converter = $this->converter();

        $document = $converter("```json\n{\"type\": \"bar\"}\n```");

        $this->assertStringContainsString('data-code-highlight-lang-value="json"', $document->renderedContent);
        $this->assertStringNotContainsString('canvas', $document->renderedContent);
    }

    #[DataProvider('provideInvalidCharts')]
    public function testInvalidChartThrowsAnExplicitMessage(string $json, string $message): void
    {
        $converter = $this->converter();

        $this->expectException(InvalidChartException::class);
        $this->expectExceptionMessage($message);
        $converter(\sprintf("```chart\n%s\n```", $json));
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function provideInvalidCharts(): iterable
    {
        yield 'invalid JSON' => ['{"type": "bar",}', 'The chart block is not valid JSON: Syntax error.'];
        yield 'list instead of object' => ['[1, 2]', 'The chart block must be a JSON object'];
        yield 'missing type' => ['{"data": {"datasets": []}}', 'The chart block needs a "type"'];
        yield 'missing datasets' => ['{"type": "bar", "data": {}}', 'The chart block needs a "data.datasets" list.'];
        yield 'missing title' => ['{"type": "bar", "data": {"datasets": []}}', 'The chart block needs a title in "options.plugins.title.text"'];
        yield 'blank title' => ['{"type": "bar", "data": {"datasets": []}, "options": {"plugins": {"title": {"text": " "}}}}', 'The chart block needs a title'];
    }

    private function converter(): MarkdownConverter
    {
        self::bootKernel();

        /** @var MarkdownConverter $converter */
        $converter = self::getContainer()->get(MarkdownConverter::class);

        return $converter;
    }
}
