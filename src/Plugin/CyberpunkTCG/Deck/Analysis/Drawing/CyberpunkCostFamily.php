<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Deck\Analysis\Drawing;

/**
 * « €$ and cost » — cyberpunk E6/3.2: Cost curve, €$ by turn ({@see CyberpunkBudgetBlock}), Selling on curve (two
 * KPI, one block), Playability ({@see CyberpunkPlayabilityBlock}), Cost changes.
 */
final readonly class CyberpunkCostFamily implements CyberpunkAnalysisFamily
{
    private const string P = CyberpunkFigures::PERCENT;

    /** The turn whose odds are written as a fact; every turn's is in the curve or the table. */
    private const int FACT_TURN = 3;

    public function __construct(
        private CyberpunkBlockParts $parts = new CyberpunkBlockParts(),
        private CyberpunkGauges $gauges = new CyberpunkGauges(),
        private CyberpunkLineChart $chart = new CyberpunkLineChart(),
        private CyberpunkFigures $figures = new CyberpunkFigures(),
        private CyberpunkAnalysisWords $words = new CyberpunkAnalysisWords(),
        private CyberpunkBudgetBlock $budget = new CyberpunkBudgetBlock(),
        private CyberpunkPlayabilityBlock $playability = new CyberpunkPlayabilityBlock(),
    ) {
    }

    public function id(): string
    {
        return 'cost';
    }

    public function name(): string
    {
        return '€$ and cost';
    }

    public function question(): string
    {
        return 'Can the deck pay for what it draws? The curve, the €$ of each turn, what is sold, what is playable.';
    }

    public function kpis(): array
    {
        return ['cost_curve', 'budget_by_turn', 'sell_supply', 'eddies_on_curve', 'playability', 'cost_changes'];
    }

    public function blocks(CyberpunkServedAnalysis $served, string $seat): array
    {
        return [
            $this->curve($served),
            $this->budget->block($served, $seat),
            $this->selling($served, $seat),
            $this->playability->block($served, $seat),
            $this->changes($served, $seat),
        ];
    }

    /** @return array<string, mixed> */
    private function curve(CyberpunkServedAnalysis $served): array
    {
        $payload = $served->payload('cost_curve') ?? [];
        $columns = $this->columns($served, \is_array($payload['by_cost'] ?? null) ? $payload['by_cost'] : []);

        return $this->parts->block(
            $served,
            'Cost curve',
            ['cost_curve'],
            'Where does the main deck put its costs, against the corpus?',
            [
                ['kind' => 'curve', 'label' => 'Cost curve of the main deck', 'columns' => $columns],
                ['kind' => 'key', 'items' => [
                    ['swatch' => 'seg', 'text' => 'this deck'],
                    ['swatch' => 'medline', 'text' => 'corpus median'],
                ]],
                ['kind' => 'facts', 'facts' => [
                    $this->parts->fact(
                        'Average cost',
                        $this->figures->write($payload['average_cost'] ?? null),
                        '€$',
                        $this->gauges->of($served, 'cost_curve', ['average_cost']),
                    ),
                    $this->parts->fact(
                        'Without cost',
                        $this->figures->write($payload['without_cost'] ?? null),
                        null,
                        $this->gauges->of($served, 'cost_curve', ['without_cost']),
                    ),
                ]],
            ],
        );
    }

    /**
     * The columns of the cost curve: each count and the corpus median of its cost on one scale, the highest of both.
     *
     * @param array<mixed> $byCost
     *
     * @return list<array<string, mixed>>
     */
    private function columns(CyberpunkServedAnalysis $served, array $byCost): array
    {
        $positions = [];
        foreach ($byCost as $cost => $count) {
            $positions[$cost] = $served->position('cost_curve', ['by_cost', (string) $cost]);
        }
        $medians = array_map(
            static fn (?array $p): float => is_numeric($p['median'] ?? null) ? (float) $p['median'] : 0.0,
            $positions,
        );
        $counts = array_map(static fn (mixed $n): float => (float) $n, $byCost);
        $scale = max([1.0, ...array_values($counts), ...array_values($medians)]);
        $peak = max([0.0, ...array_values($counts)]);
        $columns = [];
        foreach ($counts as $cost => $count) {
            $axis = str_replace('cost:', '', (string) $cost);
            $gauge = $this->gauges->fromPosition($positions[$cost]);
            $median = $positions[$cost]['median'] ?? null;
            $columns[] = [
                'axis' => $axis,
                'value' => $this->figures->number($count),
                'height' => round($count / $scale * 100, 1),
                'median' => is_numeric($median) && null !== $gauge ? round((float) $median / $scale * 100, 1) : null,
                'peak' => $count === $peak && $peak > 0,
                'gauge' => $gauge,
                'title' => sprintf('%s cards at cost %s', $this->figures->number($count), $axis)
                    . (null === $gauge ? '' : ' · ' . $gauge['title']),
            ];
        }

        return $columns;
    }

    /** @return array<string, mixed> */
    private function selling(CyberpunkServedAnalysis $served, string $seat): array
    {
        $supply = $served->payload('sell_supply') ?? [];
        $toSell = $this->parts->turns($served, 'sell_supply', ['by_seat', $seat], self::P);
        $sold = $this->parts->turns($served, 'eddies_on_curve', ['by_seat', $seat], self::P);

        return $this->parts->block(
            $served,
            'Selling on curve',
            ['sell_supply', 'eddies_on_curve'],
            'Is there a card to sell every turn, so that the Eddies follow the curve?',
            [
                ['kind' => 'lines', 'chart' => $this->chart->percent(
                    [$sold['values']],
                    'Odds of having sold one card on every turn so far',
                    false,
                    true,
                )],
                ['kind' => 'facts', 'facts' => [
                    $this->parts->fact(
                        'Sell Tag copies',
                        $this->figures->write($supply['sell_tag_copies'] ?? null),
                        '/ ' . $this->figures->write($supply['population'] ?? null),
                        $this->gauges->of($served, 'sell_supply', ['sell_tag_copies']),
                    ),
                    $this->parts->fact(
                        'In the opening hand',
                        $this->figures->write($supply['opening'] ?? null, self::P),
                        null,
                        $this->gauges->of($served, 'sell_supply', ['opening'], self::P),
                    ),
                ]],
                $this->parts->numbers('Reading', [
                    ['label' => 'A card to sell', 'turns' => $toSell, 'kind' => self::P],
                    ['label' => 'One sold every turn', 'turns' => $sold, 'kind' => self::P],
                ]),
            ],
        );
    }

    /** @return array<string, mixed> */
    private function changes(CyberpunkServedAnalysis $served, string $seat): array
    {
        $payload = $served->payload('cost_changes') ?? [];
        $any = $this->parts->turns($served, 'cost_changes', ['any', 'probability', $seat], self::P);
        $copies = $this->figures->write($payload['any']['copies'] ?? null);
        $seen = $this->figures->write($any['values'][self::FACT_TURN - 1] ?? null, self::P);
        $parts = [
            ['kind' => 'facts', 'facts' => [
                $this->parts->fact(
                    'Any cost change',
                    $copies,
                    'copies',
                    $this->gauges->of($served, 'cost_changes', ['any', 'copies']),
                ),
                $this->parts->fact(
                    'Seen by T' . self::FACT_TURN,
                    $seen,
                    null,
                    $any['gauges'][self::FACT_TURN - 1] ?? null,
                ),
                $this->parts->fact('Applied to the curve', true === ($payload['applied'] ?? null) ? 'yes' : 'no'),
            ]],
            ['kind' => 'kinds', 'rows' => $this->kinds($served, $payload, $seat)],
        ];
        $unread = \is_array($payload['unread'] ?? null) ? $payload['unread'] : [];
        if ([] !== $unread) {
            $parts[] = ['kind' => 'chips', 'label' => 'Not read',
                'chips' => $this->parts->chips($served, ['cards' => $unread])];
        }

        return $this->parts->block(
            $served,
            'Cost changes',
            ['cost_changes'],
            'Which cards change a cost — theirs or another one — and when are they seen?',
            $parts,
            true,
        );
    }

    /**
     * @param array<mixed> $payload
     *
     * @return list<array<string, mixed>>
     */
    private function kinds(CyberpunkServedAnalysis $served, array $payload, string $seat): array
    {
        $rows = [];
        foreach (\is_array($payload['by_kind'] ?? null) ? $payload['by_kind'] : [] as $kind => $node) {
            $keys = ['by_kind', (string) $kind, 'probability', $seat];
            $turns = $this->parts->turns($served, 'cost_changes', $keys, self::P);
            $rows[] = [
                'label' => $this->words->label($kind),
                'copies' => $this->figures->write($node['copies'] ?? null),
                'gauge' => $this->gauges->of($served, 'cost_changes', ['by_kind', (string) $kind, 'copies']),
                'seen' => self::seen($turns['values'], $this->figures),
                'chips' => $this->parts->chips($served, \is_array($node) ? $node : []),
            ];
        }

        return $rows;
    }

    /**
     * @param list<float> $values
     */
    private static function seen(array $values, CyberpunkFigures $figures): string
    {
        if ([] === $values) {
            return '';
        }

        $last = \count($values) - 1;

        return sprintf(
            'seen T1 %s → T%d %s',
            $figures->percent($values[0]),
            $last + 1,
            $figures->percent($values[$last]),
        );
    }
}
