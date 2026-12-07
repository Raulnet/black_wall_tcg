<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Deck\Analysis\Drawing;

/**
 * « Playability » (`playability`) — cyberpunk E6/3.2: two curves side by side, « Spends all its €$ » and « Dearest
 * playable card », each with the gauges of turns 1 and 3 under it, then the table of numbers behind them.
 */
final readonly class CyberpunkPlayabilityBlock
{
    private const string KPI = 'playability';

    /** The turns whose gauge is written under a curve; every turn's gauge is in the folded table. */
    private const array MARKED_TURNS = [1, 3];

    public function __construct(
        private CyberpunkBlockParts $parts = new CyberpunkBlockParts(),
        private CyberpunkLineChart $chart = new CyberpunkLineChart(),
        private CyberpunkFigures $figures = new CyberpunkFigures(),
        private CyberpunkAnalysisWords $words = new CyberpunkAnalysisWords(),
    ) {
    }

    /** @return array<string, mixed> */
    public function block(CyberpunkServedAnalysis $served, string $seat): array
    {
        $payload = $served->payload(self::KPI) ?? [];
        $spend = $this->parts->turns($served, self::KPI, ['spend_all', 'by_seat', $seat], CyberpunkFigures::PERCENT);
        $top = $this->parts->turns($served, self::KPI, ['curve_top', 'by_seat', $seat], CyberpunkFigures::NUMBER);
        $reading = [$this->words->label($payload['reading'] ?? '')];
        if (false === ($payload['modified_costs_applied'] ?? null)) {
            $reading[] = 'printed costs: the cost changes are counted, not applied';
        }

        return $this->parts->block(
            $served,
            'Playability',
            [self::KPI],
            'Among the cards seen, can the deck spend all its €$ — and what is the dearest card it can play?',
            [
                ['kind' => 'pair', 'items' => [
                    ['title' => 'Spends all its €$', 'parts' => [
                        ['kind' => 'lines', 'chart' => $this->chart->percent(
                            [$spend['values']],
                            'Odds of spending all the €$ of the turn',
                        )],
                        $this->marks($spend, CyberpunkFigures::PERCENT),
                    ]],
                    ['title' => 'Dearest playable card (cost)', 'parts' => [
                        ['kind' => 'lines', 'chart' => $this->chart->amount(
                            [$top['values']],
                            'Expected cost of the dearest playable card',
                            2.0,
                        )],
                        $this->marks($top, CyberpunkFigures::NUMBER),
                    ]],
                ]],
                CyberpunkBlockParts::note(ucfirst(implode(' · ', array_filter($reading))) . '.'),
                $this->parts->numbers('Reading', [
                    ['label' => 'Spends all', 'turns' => $spend, 'kind' => CyberpunkFigures::PERCENT],
                    ['label' => 'Dearest playable', 'turns' => $top, 'kind' => CyberpunkFigures::NUMBER],
                ]),
            ],
            true,
        );
    }

    /**
     * @param array{values: list<float>, gauges: list<array<string, mixed>|null>} $turns
     *
     * @return array<string, mixed>
     */
    private function marks(array $turns, string $kind): array
    {
        $items = [];
        foreach (self::MARKED_TURNS as $turn) {
            if (isset($turns['values'][$turn - 1])) {
                $items[] = [
                    'text' => 'T' . $turn . ' ' . $this->figures->write($turns['values'][$turn - 1], $kind),
                    'gauge' => $turns['gauges'][$turn - 1] ?? null,
                ];
            }
        }

        return ['kind' => 'marks', 'items' => $items];
    }
}
