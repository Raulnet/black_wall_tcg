<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Deck\Analysis\Drawing;

/**
 * « Attack and reaction » — cyberpunk E6/3.2: Attackers, Steal power, Reactions.
 */
final readonly class CyberpunkAttackFamily implements CyberpunkAnalysisFamily
{
    private const string P = CyberpunkFigures::PERCENT;

    /** The turn whose odds are written as a fact; every turn's is in the curve and the folded table. */
    private const int FACT_TURN = 3;

    /** The reactions in the order the design draws them; the stroke of a curve is its rank here. */
    private const array REACTIONS = ['quick' => 'Quick', 'blocker' => 'Blocker'];

    public function __construct(
        private CyberpunkBlockParts $parts = new CyberpunkBlockParts(),
        private CyberpunkGauges $gauges = new CyberpunkGauges(),
        private CyberpunkLineChart $chart = new CyberpunkLineChart(),
        private CyberpunkFigures $figures = new CyberpunkFigures(),
        private CyberpunkAnalysisWords $words = new CyberpunkAnalysisWords(),
    ) {
    }

    public function id(): string
    {
        return 'attack';
    }

    public function name(): string
    {
        return 'Attack and reaction';
    }

    public function question(): string
    {
        return 'Can the deck attack, how much does it steal, what can it answer with?';
    }

    public function kpis(): array
    {
        return ['attackers', 'steal_power', 'reactions'];
    }

    public function blocks(CyberpunkServedAnalysis $served, string $seat): array
    {
        return [$this->attackers($served, $seat), $this->steal($served), $this->reactions($served, $seat)];
    }

    /** @return array<string, mixed> */
    private function attackers(CyberpunkServedAnalysis $served, string $seat): array
    {
        $turns = $this->parts->turns($served, 'attackers', ['by_seat', $seat], self::P);
        $chart = $this->chart->percent([$turns['values']], 'Odds of having a Unit able to attack by turn', false, true);

        return $this->parts->block(
            $served,
            'Attackers',
            ['attackers'],
            'By turn N, is there a Unit on the field that can attack?',
            [
                ['kind' => 'split', 'left' => [['kind' => 'lines', 'chart' => $chart]],
                    'right' => $this->attackersFacts($served, $seat, $turns)],
                $this->parts->numbers('Seat', [
                    ['label' => $this->words->seat($seat), 'turns' => $turns, 'kind' => self::P],
                ]),
            ],
            true,
        );
    }

    /**
     * @param array{values: list<float>, gauges: list<array<string, mixed>|null>} $turns
     *
     * @return list<array<string, mixed>>
     */
    private function attackersFacts(CyberpunkServedAnalysis $served, string $seat, array $turns): array
    {
        $payload = $served->payload('attackers') ?? [];
        $byTurn = $this->figures->write($turns['values'][self::FACT_TURN - 1] ?? null, self::P);
        $parts = [['kind' => 'facts', 'facts' => [
            $this->parts->fact(
                'Units',
                $this->figures->write($payload['units'] ?? null),
                null,
                $this->gauges->of($served, 'attackers', ['units']),
            ),
            $this->parts->fact('By T' . self::FACT_TURN, $byTurn, null, $turns['gauges'][self::FACT_TURN - 1] ?? null),
        ]], CyberpunkBlockParts::note(ucfirst($this->words->label($payload['reading'] ?? '')) . '.')];
        $adrenaline = $this->parts->chips($served, ['cards' => $payload['adrenaline_units'] ?? []]);
        if ([] !== $adrenaline) {
            $parts[] = ['kind' => 'chips', 'label' => 'Adrenaline Units', 'chips' => $adrenaline];
        }
        foreach (\is_array($payload['go_solo_legends'] ?? null) ? $payload['go_solo_legends'] : [] as $legend) {
            $from = $this->figures->write(\is_array($legend) ? ($legend['first_turn'][$seat] ?? null) : null);
            $parts[] = ['kind' => 'chips', 'label' => 'Go Solo Legend · from T' . $from,
                'chips' => $this->parts->chips($served, ['legends' => [$legend]])];
        }

        return $parts;
    }

    /** @return array<string, mixed> */
    private function steal(CyberpunkServedAnalysis $served): array
    {
        $payload = $served->payload('steal_power') ?? [];
        $facts = [];
        foreach (\is_array($payload['by_steals'] ?? null) ? $payload['by_steals'] : [] as $steals => $units) {
            $n = str_replace('steals:', '', (string) $steals);
            $label = '0' === $n ? 'Steal no Gig' : 'Steal ' . $n . ('1' === $n ? ' Gig' : ' Gigs');
            $facts[] = $this->parts->fact(
                $label,
                $this->figures->write($units),
                'Units',
                $this->gauges->of($served, 'steal_power', ['by_steals', (string) $steals]),
            );
        }
        $twoOrMore = \is_array($payload['two_or_more'] ?? null) ? $payload['two_or_more'] : [];
        $facts[] = $this->parts->fact(
            'Steal 2 or more',
            $this->figures->write($twoOrMore['copies'] ?? null),
            'copies',
            $this->gauges->of($served, 'steal_power', ['two_or_more', 'copies']),
        );
        $facts[] = $this->parts->fact(
            'Without power',
            $this->figures->write($payload['no_power'] ?? null),
            null,
            $this->gauges->of($served, 'steal_power', ['no_power']),
        );
        $parts = [['kind' => 'facts', 'facts' => $facts]];
        $chips = $this->parts->chips($served, $twoOrMore);
        if ([] !== $chips) {
            $parts[] = ['kind' => 'chips', 'label' => 'Steal 2 or more', 'chips' => $chips];
        }
        if (true === ($payload['printed_power_only'] ?? null)) {
            $parts[] = CyberpunkBlockParts::note('Printed power only.');
        }

        return $this->parts->block(
            $served,
            'Steal power',
            ['steal_power'],
            'How many Gigs does a Unit steal when it attacks, on its printed power?',
            $parts,
        );
    }

    /** @return array<string, mixed> */
    private function reactions(CyberpunkServedAnalysis $served, string $seat): array
    {
        $payload = $served->payload('reactions') ?? [];
        $series = [];
        $rows = [];
        $numbers = [];
        foreach (self::REACTIONS as $id => $keyword) {
            $node = \is_array($payload[$id] ?? null) ? $payload[$id] : [];
            $turns = $this->parts->turns($served, 'reactions', [$id, 'probability', $seat], self::P);
            $series[] = $turns['values'];
            $rows[] = [
                'swatch' => \count($rows) + 1,
                'keyword' => $keyword,
                'copies' => $this->figures->write($node['copies'] ?? null),
                'gauge' => $this->gauges->of($served, 'reactions', [$id, 'copies']),
                'chips' => $this->parts->chips($served, $node),
            ];
            $numbers[] = ['label' => $keyword, 'turns' => $turns, 'kind' => self::P];
        }

        return $this->parts->block(
            $served,
            'Reactions',
            ['reactions'],
            'What can answer on the rival\'s turn — and is it in hand in time?',
            [
                ['kind' => 'lines', 'chart' => $this->chart->percent($series, 'Odds of having seen a Quick card, '
                    . 'a Blocker')],
                ['kind' => 'reactions', 'rows' => $rows],
                $this->parts->numbers('Keyword', $numbers),
            ],
        );
    }
}
