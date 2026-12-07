<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Deck\Analysis\Drawing;

/**
 * « Draw » — cyberpunk E6/3.2: Seen by turn, Opening hand & mulligan (two KPI, one block), Redundancy, Deck
 * exhaustion. Every figure is a served value; its gauge is the served position.
 */
final readonly class CyberpunkDrawFamily implements CyberpunkAnalysisFamily
{
    private const string P = CyberpunkFigures::PERCENT;

    /** The segments of the redundancy bar, by their order (most copies first): Bootstrap's background classes. */
    private const array SEGMENTS = ['bg-info', 'bg-primary', 'bg-secondary'];

    public function __construct(
        private CyberpunkBlockParts $parts = new CyberpunkBlockParts(),
        private CyberpunkGauges $gauges = new CyberpunkGauges(),
        private CyberpunkLineChart $chart = new CyberpunkLineChart(),
        private CyberpunkFigures $figures = new CyberpunkFigures(),
    ) {
    }

    public function id(): string
    {
        return 'draw';
    }

    public function name(): string
    {
        return 'Draw';
    }

    public function question(): string
    {
        return 'Will the cards come? Opening hand, mulligan, the odds of seeing a card, how fast the deck empties.';
    }

    public function kpis(): array
    {
        return ['seen_by_turn', 'opening_hand', 'mulligan_gain', 'redundancy', 'deck_exhaustion'];
    }

    public function blocks(CyberpunkServedAnalysis $served, string $seat): array
    {
        return [
            $this->seen($served, $seat),
            $this->hand($served),
            $this->redundancy($served),
            $this->exhaustion($served),
        ];
    }

    /** @return array<string, mixed> */
    private function seen(CyberpunkServedAnalysis $served, string $seat): array
    {
        $payload = $served->payload('seen_by_turn') ?? [];
        $copies = array_keys(\is_array($payload['by_copies'] ?? null) ? $payload['by_copies'] : []);
        rsort($copies);
        $series = [];
        $items = [];
        $rows = [];
        foreach ($copies as $n) {
            $keys = ['by_copies', (string) $n, 'by_seat', $seat];
            $turns = $this->parts->turns($served, 'seen_by_turn', $keys, self::P);
            $label = $n . (1 === (int) $n ? ' copy' : ' copies');
            $series[] = $turns['values'];
            $cards = $served->payload('redundancy')['by_copies'][(string) $n]['cards'] ?? null;
            $items[] = ['swatch' => \count($items) + 1, 'text' => $label . ' · ' . self::cards($cards)];
            $rows[] = ['label' => $label, 'turns' => $turns, 'kind' => self::P];
        }
        $population = $payload['population'] ?? null;

        return $this->parts->block(
            $served,
            'Seen by turn',
            ['seen_by_turn'],
            'By turn N, what are the odds of having seen at least one copy of a card?',
            [
                ['kind' => 'split', 'left' => [
                    ['kind' => 'lines', 'chart' => $this->chart->percent(
                        $series,
                        'Odds of having seen a card by turn',
                    )],
                    ['kind' => 'key', 'items' => $items],
                ], 'right' => [['kind' => 'facts', 'facts' => [$this->parts->fact(
                    'Main deck',
                    $this->figures->write($population),
                    'cards',
                    $this->gauges->of($served, 'seen_by_turn', ['population']),
                )]]]],
                $this->parts->numbers('Copies', $rows),
            ],
            true,
        );
    }

    /** @return array<string, mixed> */
    private function hand(CyberpunkServedAnalysis $served): array
    {
        $opening = $served->payload('opening_hand') ?? [];
        $rows = [];
        foreach (\is_array($opening['by_type'] ?? null) ? $opening['by_type'] : [] as $type => $node) {
            $rows[] = $this->range($served, (string) $type, \is_array($node) ? $node : []);
        }

        return $this->parts->block($served, 'Opening hand & mulligan', ['opening_hand', 'mulligan_gain'], sprintf(
            'Does the opening hand of %s hold at least one card of each type — and what does the mulligan add?',
            $this->figures->write($opening['drawn'] ?? null),
        ), [
            ['kind' => 'ranges', 'rows' => $rows],
            ['kind' => 'key', 'items' => [
                ['swatch' => 'at', 'text' => 'this deck'],
                ['swatch' => 'med', 'text' => 'corpus median'],
            ]],
        ]);
    }

    /**
     * @param array<mixed> $node
     *
     * @return array<string, mixed>
     */
    private function range(CyberpunkServedAnalysis $served, string $type, array $node): array
    {
        $mulligan = $served->payload('mulligan_gain')['by_type'][$type] ?? [];
        $open = (float) ($node['probability'] ?? 0);
        $with = (float) (\is_array($mulligan) ? ($mulligan['with_mulligan'] ?? $open) : $open);
        $gain = \is_array($mulligan) && is_numeric($mulligan['gain'] ?? null) ? (float) $mulligan['gain'] : null;
        $at = ['mulligan_gain', ['by_type', $type]];

        return [
            'type' => $type,
            'copies' => $this->figures->write($node['copies'] ?? null),
            'copiesGauge' => $this->gauges->of($served, 'opening_hand', ['by_type', $type, 'copies']),
            'opening' => $this->figures->percent($open),
            'openingGauge' => $this->gauges->of($served, 'opening_hand', ['by_type', $type, 'probability'], self::P),
            'withMulligan' => $this->figures->percent($with),
            'withGauge' => $this->gauges->of($served, $at[0], [...$at[1], 'with_mulligan'], self::P),
            'gain' => null === $gain || 0.0 === $gain ? null : self::points($gain),
            'gainGauge' => $this->gauges->of($served, $at[0], [...$at[1], 'gain'], self::P),
            'left' => round($open * 100, 1),
            'width' => round(max(0.0, $with - $open) * 100, 1),
            'right' => round($with * 100, 1),
        ];
    }

    /** @return array<string, mixed> */
    private function redundancy(CyberpunkServedAnalysis $served): array
    {
        $payload = $served->payload('redundancy') ?? [];
        $total = (float) ($payload['copies'] ?? 0);
        $byCopies = \is_array($payload['by_copies'] ?? null) ? $payload['by_copies'] : [];
        krsort($byCopies);
        $segments = [];
        foreach ($byCopies as $n => $node) {
            $copies = (float) ($node['copies'] ?? 0);
            if ($copies > 0 && $total > 0) {
                $segments[] = [
                    'class' => self::SEGMENTS[\count($segments)] ?? 'bg-secondary',
                    'share' => round($copies / $total * 100, 2),
                    'text' => '×' . $n . ' · ' . self::cards($node['cards'] ?? null),
                ];
            }
        }

        return $this->parts->block(
            $served,
            'Redundancy',
            ['redundancy'],
            'How many different cards, and in how many copies?',
            [
                ['kind' => 'facts', 'facts' => [
                    $this->parts->fact(
                        'Different cards',
                        $this->figures->write($payload['cards'] ?? null),
                        null,
                        $this->gauges->of($served, 'redundancy', ['cards']),
                    ),
                    $this->parts->fact(
                        'Copies',
                        $this->figures->write($payload['copies'] ?? null),
                        null,
                        $this->gauges->of($served, 'redundancy', ['copies']),
                    ),
                ]],
                ['kind' => 'stackbar', 'label' => 'Copies by number of copies of a card', 'segments' => $segments],
                ['kind' => 'facts', 'facts' => $this->byCopies($served, $byCopies)],
            ],
        );
    }

    /**
     * @param array<mixed> $byCopies
     *
     * @return list<array<string, mixed>>
     */
    private function byCopies(CyberpunkServedAnalysis $served, array $byCopies): array
    {
        $facts = [];
        foreach ($byCopies as $n => $node) {
            $facts[] = $this->parts->fact(
                '×' . $n,
                $this->figures->write($node['cards'] ?? null),
                'cards',
                $this->gauges->of($served, 'redundancy', ['by_copies', (string) $n, 'cards']),
            );
        }

        return $facts;
    }

    /** @return array<string, mixed> */
    private function exhaustion(CyberpunkServedAnalysis $served): array
    {
        $payload = $served->payload('deck_exhaustion') ?? [];
        $facts = [];
        foreach (['last_draw_turn' => 'Last draw', 'losing_turn' => 'Losing turn'] as $field => $label) {
            $facts[] = $this->parts->fact(
                $label,
                'T' . $this->figures->write($payload[$field] ?? null),
                null,
                $this->gauges->of($served, 'deck_exhaustion', [$field]),
            );
        }

        return $this->parts->block(
            $served,
            'Deck exhaustion',
            ['deck_exhaustion'],
            'When does the deck run out — and lose?',
            [
            ['kind' => 'facts', 'facts' => $facts],
        ],
        );
    }

    /** A gain in percentage points, one decimal, two when one would write a served non-zero gain as 0.0. */
    private static function points(float $gain): string
    {
        $text = number_format($gain * 100, 1, '.', '');

        return '0.0' === $text ? number_format($gain * 100, 2, '.', '') : $text;
    }

    private static function cards(mixed $count): string
    {
        if (!is_numeric($count)) {
            return '—';
        }

        return 0 === (int) $count ? 'no card' : $count . (1 === (int) $count ? ' card' : ' cards');
    }
}
