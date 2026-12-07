<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Deck\Analysis\Drawing;

/**
 * The four figures at the top of the synthesis — cyberpunk E6/3.4, the design's `STATS` (ADR 0630, ADR 0642): the odds
 * of a Unit in the opening hand, the average cost, the €$ ceiling on T3 and the odds of an attacker by T3. Each is a
 * served value with the gauge the view served for it; none is computed here.
 *
 * - **The two seat-dependent figures** (the ceiling, the attacker) read the FIRST seat the analysis publishes, the one
 *   the analysis shows first; the seat is said in the figure's title.
 * - **A figure the analysis does not carry** is written « — », without a gauge: an analysis stored before a KPI
 *   existed is drawn as it is.
 * - **« none before T2 »** is the first turn whose served odds are above zero, read in the served `by_turn`.
 */
final readonly class CyberpunkSynthesisStats
{
    private const string P = CyberpunkFigures::PERCENT;

    /** The turn of the two figures by turn, the design's T3, the same turn the families' facts use. */
    private const int TURN = 3;

    public function __construct(
        private CyberpunkGauges $gauges = new CyberpunkGauges(),
        private CyberpunkFigures $figures = new CyberpunkFigures(),
        private CyberpunkAnalysisWords $words = new CyberpunkAnalysisWords(),
    ) {
    }

    /**
     * Each figure carries `label`, `value`, `unit`, `ctx`, `title` (the seat, or null) and `gauge`.
     *
     * @return list<array<string, mixed>>
     */
    public function stats(CyberpunkServedAnalysis $served): array
    {
        $seat = $served->seats()[0] ?? 'first';

        return [$this->opening($served), $this->cost($served), $this->ceiling($served, $seat),
            $this->attacker($served, $seat)];
    }

    /** @return array<string, mixed> */
    private function opening(CyberpunkServedAnalysis $served): array
    {
        $unit = $served->payload('opening_hand')['by_type']['Unit'] ?? [];
        $mulligan = $served->payload('mulligan_gain')['by_type']['Unit']['with_mulligan'] ?? null;

        return $this->stat(
            'Unit in opening hand',
            $unit['probability'] ?? null,
            self::P,
            is_numeric($mulligan) ? $this->figures->write($mulligan, self::P) . ' with the mulligan' : '',
            $this->gauges->of($served, 'opening_hand', ['by_type', 'Unit', 'probability'], self::P),
        );
    }

    /** @return array<string, mixed> */
    private function cost(CyberpunkServedAnalysis $served): array
    {
        $payload = $served->payload('cost_curve');
        $costs = true === ($payload['modified_costs_applied'] ?? null) ? 'modified costs applied' : 'printed costs';

        return $this->stat(
            'Average cost',
            $payload['average_cost'] ?? null,
            CyberpunkFigures::NUMBER,
            null === $payload ? '' : 'main deck · ' . $costs,
            $this->gauges->of($served, 'cost_curve', ['average_cost']),
            '€$',
        );
    }

    /** @return array<string, mixed> */
    private function ceiling(CyberpunkServedAnalysis $served, string $seat): array
    {
        $payload = $served->payload('budget_by_turn');
        $at = ['legends_kept', 'by_seat', $seat, 'by_turn', (string) self::TURN];
        $turn = $payload['legends_kept']['by_seat'][$seat]['by_turn'][(string) self::TURN] ?? [];
        $ctx = is_numeric($turn['legends'] ?? null) && is_numeric($turn['eddies'] ?? null)
            ? sprintf(
                '%s Legends + %s Eddies',
                $this->figures->write($turn['legends']),
                $this->figures->write($turn['eddies']),
            )
            : '';
        if (null !== $payload && \array_key_exists('legend_gone', $payload)) {
            $ctx .= null === $payload['legend_gone'] ? ' · no Legend leaves' : ' · Legends kept';
        }
        $stat = $this->stat(
            '€$ ceiling on T' . self::TURN,
            $turn['ceiling'] ?? null,
            CyberpunkFigures::NUMBER,
            $ctx,
            $this->gauges->of($served, 'budget_by_turn', [...$at, 'ceiling']),
            '€$',
        );

        return ['title' => $this->words->seat($seat)] + $stat;
    }

    /** @return array<string, mixed> */
    private function attacker(CyberpunkServedAnalysis $served, string $seat): array
    {
        $payload = $served->payload('attackers');
        $turns = $payload['by_seat'][$seat]['by_turn'] ?? [];
        $turns = \is_array($turns) ? $turns : [];
        $ctx = is_numeric($payload['units'] ?? null) ? $this->figures->write($payload['units']) . ' Units' : '';
        foreach ($turns as $turn => $odds) {
            if (is_numeric($odds) && (float) $odds > 0.0) {
                $ctx .= 1 === (int) $turn ? '' : ' · none before T' . $turn;
                break;
            }
        }
        $stat = $this->stat(
            'Attacker by T' . self::TURN,
            $turns[(string) self::TURN] ?? null,
            self::P,
            $ctx,
            $this->gauges->of($served, 'attackers', ['by_seat', $seat, 'by_turn', (string) self::TURN], self::P),
        );

        return ['title' => $this->words->seat($seat)] + $stat;
    }

    /**
     * @param array<string, mixed>|null $gauge
     *
     * @return array<string, mixed>
     */
    private function stat(
        string $label,
        mixed $value,
        string $kind,
        string $ctx,
        ?array $gauge,
        ?string $unit = null,
    ): array {
        $written = $this->figures->write($value, $kind);
        if (self::P === $kind && str_ends_with($written, '%')) {
            [$written, $unit] = [substr($written, 0, -1), '%'];
        }

        return [
            'label' => $label,
            'value' => $written,
            'unit' => '—' === $written ? null : $unit,
            'ctx' => $ctx,
            'title' => null,
            'gauge' => $gauge,
        ];
    }
}
