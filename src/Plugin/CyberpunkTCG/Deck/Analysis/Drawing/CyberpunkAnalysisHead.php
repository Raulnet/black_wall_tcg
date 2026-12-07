<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Deck\Analysis\Drawing;

/**
 * The head of the analysis — cyberpunk E6/3.2, the design's `ANHEAD` without its button nor its seat switch (the
 * screens' tasks): the parameters said once (main, hand, horizon, corpus, sideboard), when and by which algorithm it
 * was computed, how to read a gauge, and where the corpus comes from.
 *
 * The legend's example gauge is a real one — the average cost of this deck, or the first value the baseline places on
 * a track — never a drawn sample. The provenance is written from the served `deckCount`: the served sentence of the
 * baseline is French and stays the baseline's.
 */
final readonly class CyberpunkAnalysisHead
{
    /** The values tried, in order, for the example gauge of the legend. */
    private const array EXAMPLES = [
        ['cost_curve', ['average_cost']],
        ['redundancy', ['cards']],
        ['attackers', ['units']],
    ];

    public function __construct(
        private CyberpunkGauges $gauges = new CyberpunkGauges(),
        private CyberpunkFigures $figures = new CyberpunkFigures(),
    ) {
    }

    /** @return array<string, mixed> */
    public function head(CyberpunkServedAnalysis $served): array
    {
        $baseline = $served->baseline();
        $deckCount = \is_int($baseline['deckCount'] ?? null) ? $baseline['deckCount'] : null;
        $meta = $served->meta();

        return [
            'params' => $this->params($served, $deckCount),
            'when' => sprintf(
                'analysed %s · algorithm %s',
                (string) ($meta['computedAt'] ?? '—'),
                (string) ($meta['algorithmVersion'] ?? '—'),
            ),
            'stale' => true === ($meta['stale'] ?? null) ? self::stale($meta) : null,
            'example' => $this->example($served),
            'provenance' => self::provenance($deckCount, true === ($baseline['algorithmDrift'] ?? null)),
        ];
    }

    /**
     * @return list<array{key: string, value: string}>
     */
    private function params(CyberpunkServedAnalysis $served, ?int $deckCount): array
    {
        $hand = $served->payload('opening_hand') ?? [];
        $horizon = $served->parameters()['horizon'] ?? null;
        $params = [
            ['key' => 'main', 'value' => $this->figures->write($hand['population'] ?? null)],
            ['key' => 'hand', 'value' => $this->figures->write($hand['drawn'] ?? null)],
            ['key' => 'horizon', 'value' => is_numeric($horizon) ? 'T' . $horizon : '—'],
            ['key' => 'corpus', 'value' => null === $deckCount ? 'none' : $deckCount . ' lists'],
        ];
        if (\in_array('adr-0592', (array) ($served->payload('cost_curve')['assumptions'] ?? []), true)) {
            $params[] = ['key' => 'sideboard', 'value' => 'outside'];
        }

        return $params;
    }

    /** @return array<string, mixed>|null */
    private function example(CyberpunkServedAnalysis $served): ?array
    {
        foreach (self::EXAMPLES as [$kpi, $keys]) {
            $gauge = $this->gauges->of($served, $kpi, $keys);
            if (null !== $gauge && false === $gauge['flat'] && false === $gauge['outside']) {
                return $gauge;
            }
        }

        return null;
    }

    /**
     * @param array<string, mixed> $meta
     */
    private static function stale(array $meta): string
    {
        $causes = array_map(static fn (mixed $cause): string => match ($cause) {
            'deck' => 'the deck changed since it was analysed',
            'algorithm' => 'the analysis code changed since',
            default => (string) $cause,
        }, \is_array($meta['staleBecause'] ?? null) ? $meta['staleBecause'] : []);

        return 'Outdated analysis — ' . implode('; ', $causes) . '.';
    }

    private static function provenance(?int $deckCount, bool $drift): string
    {
        if (null === $deckCount) {
            return 'No corpus baseline is tracked: no value is situated.';
        }
        $text = sprintf('Corpus: %d lists measured. A construction sample, not a meta sample — the gauge '
            . 'situates a value among these lists, it does not judge it.', $deckCount);

        return $drift ? $text . ' The baseline was measured with another version of the analysis.' : $text;
    }
}
