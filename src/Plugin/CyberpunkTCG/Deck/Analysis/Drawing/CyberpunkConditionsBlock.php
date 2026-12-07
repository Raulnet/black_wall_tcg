<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Deck\Analysis\Drawing;

/**
 * « Conditions on Gigs and Street Cred » (`street_cred_conditions` · `gig_conditions`) — cyberpunk E6/3.2: one small
 * multiple per reading, its printed condition, its cards, three curves (the card seen, the condition true with the
 * dice ascending, descending) and its form; a reading without a probability shows its served reason instead.
 */
final readonly class CyberpunkConditionsBlock
{
    private const array KPIS = ['street_cred_conditions', 'gig_conditions'];

    public function __construct(
        private CyberpunkBlockParts $parts = new CyberpunkBlockParts(),
        private CyberpunkLineChart $chart = new CyberpunkLineChart(),
        private CyberpunkAnalysisWords $words = new CyberpunkAnalysisWords(),
    ) {
    }

    /** @return array<string, mixed> */
    public function block(CyberpunkServedAnalysis $served, string $seat): array
    {
        $items = [];
        foreach (self::KPIS as $kpi) {
            $payload = $served->payload($kpi) ?? [];
            foreach (\is_array($payload['readings'] ?? null) ? $payload['readings'] : [] as $index => $reading) {
                $items[] = $this->reading($served, $kpi, (int) $index, \is_array($reading) ? $reading : [], $seat);
            }
        }
        $parts = [] === $items
            ? [CyberpunkBlockParts::note('No card of this deck prints such a condition.')]
            : [['kind' => 'key', 'items' => [
                ['swatch' => 1, 'text' => 'the card is seen'],
                ['swatch' => 2, 'text' => 'condition true · dice ascending'],
                ['swatch' => 3, 'text' => 'condition true · dice descending'],
            ]], ['kind' => 'mults', 'items' => $items]];
        $parts[] = CyberpunkBlockParts::note($this->flags($served->payload('gig_conditions') ?? []));

        return $this->parts->block(
            $served,
            'Conditions on Gigs and Street Cred',
            self::KPIS,
            'A card that asks for a state of the Gigs: is the card seen, and is its condition true by then?',
            $parts,
            true,
        );
    }

    /**
     * What a Gig KPI says it leaves out, in words: dice only, steals not modelled, changes counted and not applied.
     *
     * @param array<mixed> $payload
     */
    public function flags(array $payload): string
    {
        $flags = [];
        if (true === ($payload['dice_only'] ?? null)) {
            $flags[] = 'dice only';
        }
        if (isset($payload['steals'])) {
            $flags[] = 'steals: ' . lcfirst($this->words->label($payload['steals']));
        }
        if (true === ($payload['seat_independent'] ?? null)) {
            $flags[] = 'the same for both seats';
        }
        if (false === ($payload['changes_applied'] ?? null) || false === ($payload['applied'] ?? null)) {
            $flags[] = 'the cards that change a Gig are counted, not applied';
        }

        return [] === $flags ? '' : ucfirst(implode(' · ', $flags)) . '.';
    }

    /**
     * @param array<mixed> $reading
     *
     * @return array<string, mixed>
     */
    private function reading(
        CyberpunkServedAnalysis $served,
        string $kpi,
        int $index,
        array $reading,
        string $seat,
    ): array {
        $item = [
            'text' => (string) ($reading['printed'] ?? $this->words->label($reading['form'] ?? '')),
            'chips' => $this->parts->chips($served, $reading),
            'form' => $this->words->label($reading['form'] ?? ''),
            'chart' => null,
            'none' => null,
        ];
        $dice = $reading['dice_probability'] ?? null;
        if (!\is_array($dice)) {
            $item['none'] = lcfirst($this->words->label($reading['reason'] ?? ''));

            return $item;
        }
        $keys = ['readings', (string) $index];
        $p = CyberpunkFigures::PERCENT;
        $series = [$this->parts->turns($served, $kpi, [...$keys, 'probability', $seat], $p)['values']];
        foreach (array_keys($dice) as $order) {
            $at = [...$keys, 'dice_probability', (string) $order];
            $series[] = $this->parts->turns($served, $kpi, $at, $p)['values'];
        }
        $label = $item['text'] . ': card seen, condition true by order of the dice';
        $item['chart'] = $this->chart->percent($series, $label, true);

        return $item;
    }
}
