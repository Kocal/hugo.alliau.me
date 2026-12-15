<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Markdown\Extension\Chart\Renderer;

use App\Shared\Infrastructure\Markdown\Extension\Chart\ChartDataTable;
use App\Shared\Infrastructure\Markdown\Extension\Chart\ChartText;
use App\Shared\Infrastructure\Markdown\Extension\Chart\Exception\InvalidChartException;
use League\CommonMark\Extension\CommonMark\Node\Block\FencedCode;
use League\CommonMark\Node\Node;
use League\CommonMark\Renderer\ChildNodeRendererInterface;
use League\CommonMark\Renderer\NodeRendererInterface;
use Symfony\UX\Chartjs\Builder\ChartBuilderInterface;
use Twig\Environment;

final readonly class ChartBlockRenderer implements NodeRendererInterface
{
    private const string LANGUAGE = 'chart';

    private const array PER_DATA_TYPES = ['pie', 'doughnut', 'polarArea'];

    public function __construct(
        private ChartBuilderInterface $chartBuilder,
        private Environment $twig,
    ) {
    }

    #[\Override]
    public function render(Node $node, ChildNodeRendererInterface $childRenderer): ?string
    {
        if (! $node instanceof FencedCode) {
            throw new \InvalidArgumentException(\sprintf('Expected an instance of "%s", got "%s".', FencedCode::class, $node::class));
        }

        if (self::LANGUAGE !== ($node->getInfoWords()[0] ?? null)) {
            return null;
        }

        $config = $this->decode($node->getLiteral());

        $type = $config['type'] ?? null;
        if (! \is_string($type) || $type === '') {
            throw InvalidChartException::missingType();
        }

        $data = $config['data'] ?? null;
        if (! \is_array($data) || ! \is_array($data['datasets'] ?? null) || ! array_is_list($data['datasets'])) {
            throw InvalidChartException::missingDatasets();
        }

        $options = $config['options'] ?? [];
        if (! \is_array($options)) {
            $options = [];
        }

        $title = $this->title($options);
        $options = $this->withDefaultLegend($options, $type, \count($data['datasets']));

        $chart = $this->chartBuilder->createChart($type);
        $chart->setData($data);
        $chart->setOptions([
            ...$options,
            'maintainAspectRatio' => false,
        ]);

        return $this->twig->render('markdown/_chart.html.twig', [
            'chart' => $chart,
            'title' => $title,
            'aspect_ratio' => $this->aspectRatio($options),
            'table' => ChartDataTable::fromData($data),
        ]);
    }

    /**
     * @return array<mixed>
     */
    private function decode(string $json): array
    {
        try {
            $config = json_decode($json, true, flags: \JSON_THROW_ON_ERROR);
        } catch (\JsonException $jsonException) {
            throw InvalidChartException::invalidJson($jsonException);
        }

        if (! \is_array($config) || array_is_list($config)) {
            throw InvalidChartException::notAnObject();
        }

        return $config;
    }

    /**
     * @param array<mixed> $options
     */
    private function title(array $options): string
    {
        $plugins = $options['plugins'] ?? null;
        $title = \is_array($plugins) && \is_array($plugins['title'] ?? null) ? ChartText::fromLines($plugins['title']['text'] ?? null) : null;

        if (! \is_string($title) || trim($title) === '') {
            throw InvalidChartException::missingTitle();
        }

        return $title;
    }

    /**
     * @param array<mixed> $options
     *
     * @return array<mixed>
     */
    private function withDefaultLegend(array $options, string $type, int $datasetCount): array
    {
        $plugins = $options['plugins'] ?? [];
        $legend = \is_array($plugins) ? $plugins['legend'] ?? [] : null;
        if (! \is_array($plugins) || ! \is_array($legend) || \array_key_exists('display', $legend)) {
            return $options;
        }

        $plugins['legend'] = [
            ...$legend,
            'display' => \in_array($type, self::PER_DATA_TYPES, true) || $datasetCount > 1,
        ];
        $options['plugins'] = $plugins;

        return $options;
    }

    /**
     * @param array<mixed> $options
     */
    private function aspectRatio(array $options): float
    {
        $aspectRatio = $options['aspectRatio'] ?? null;
        if ((\is_int($aspectRatio) || \is_float($aspectRatio)) && $aspectRatio > 0) {
            return (float) $aspectRatio;
        }

        return 2.0;
    }
}
