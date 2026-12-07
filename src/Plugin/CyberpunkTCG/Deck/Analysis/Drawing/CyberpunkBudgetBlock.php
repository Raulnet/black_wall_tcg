<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Deck\Analysis\Drawing;

/**
 * « €$ by turn » (`budget_by_turn`) — cyberpunk E6/3.2: the ceiling of each turn as a stacked column, Eddies below,
 * Legends above. « Legends kept » always; « A Legend gone to the field » beside it when the analysis serves one,
 * otherwise the sentence the drawer already writes (ADR 0582). The scale is the highest served ceiling of the seat.
 *
 * @phpstan-import-type Turns from CyberpunkBlockParts
 */
final readonly class CyberpunkBudgetBlock
{
    private const string KPI = 'budget_by_turn';

    public function __construct(
        private CyberpunkBlockParts $parts = new CyberpunkBlockParts(),
        private CyberpunkFigures $figures = new CyberpunkFigures(),
    ) {
    }

    /** @return array<string, mixed> */
    public function block(CyberpunkServedAnalysis $served, string $seat): array
    {
        $payload = $served->payload(self::KPI) ?? [];
        $kept = $this->table($served, ['legends_kept', 'by_seat', $seat]);
        $gone = \is_array($payload['legend_gone'] ?? null) ? $payload['legend_gone'] : null;
        $lost = null === $gone ? null : $this->table($served, ['legend_gone', 'by_seat', $seat]);
        $scale = max([1.0, ...$kept['ceiling']['values'], ...($lost['ceiling']['values'] ?? [])]);
        $key = ['kind' => 'key', 'items' => [
            ['swatch' => 'seg', 'text' => 'Eddies (one card sold a turn)'],
            ['swatch' => 'seg2', 'text' => 'Legends'],
        ]];
        $parts = null === $lost
            ? [$this->stack('Legends kept', $kept, $scale), $key, CyberpunkBlockParts::note(
                'No « Legend gone to the field » table: no Legend of this deck has a cost, so none can join the field.',
            )]
            : [['kind' => 'pair', 'items' => [
                ['title' => 'Legends kept', 'parts' => [$this->stack('Legends kept', $kept, $scale)]],
                ['title' => 'A Legend gone to the field', 'parts' => [
                    $this->stack('A Legend gone to the field', $lost, $scale),
                    CyberpunkBlockParts::note($this->goneSentence($gone, $seat)),
                ]],
            ]], $key];
        $rows = $this->rows('Legends kept', $kept);
        $rows = null === $lost ? $rows : [...$rows, ...$this->rows('Legend gone', $lost)];
        $parts[] = $this->parts->numbers('€$', $rows);

        return $this->parts->block(
            $served,
            '€$ by turn',
            [self::KPI],
            'What is the most the deck can spend on turn N?',
            $parts,
        );
    }

    /**
     * @param list<string> $keys
     *
     * @return array<string, array{values: list<float>, gauges: list<array<string, mixed>|null>}>
     */
    private function table(CyberpunkServedAnalysis $served, array $keys): array
    {
        $table = [];
        foreach (['ceiling', 'legends', 'eddies'] as $field) {
            $table[$field] = $this->parts->turns($served, self::KPI, $keys, CyberpunkFigures::NUMBER, $field);
        }

        return $table;
    }

    /**
     * @param array<string, array{values: list<float>, gauges: list<array<string, mixed>|null>}> $table
     *
     * @return array<string, mixed>
     */
    private function stack(string $label, array $table, float $scale): array
    {
        $columns = [];
        foreach ($table['ceiling']['values'] as $i => $ceiling) {
            $legends = $table['legends']['values'][$i] ?? 0.0;
            $eddies = $table['eddies']['values'][$i] ?? 0.0;
            $columns[] = [
                'turn' => 'T' . ($i + 1),
                'value' => $this->figures->number($ceiling),
                'height' => round($ceiling / $scale * 100, 1),
                'eddies' => $this->figures->number($eddies),
                'legends' => $this->figures->number($legends),
                'title' => sprintf(
                    'T%d: %s Legend(s) + %s Eddies = %s €$',
                    $i + 1,
                    $this->figures->number($legends),
                    $this->figures->number($eddies),
                    $this->figures->number($ceiling),
                ),
            ];
        }

        return ['kind' => 'stack', 'label' => $label . ': €$ ceiling by turn', 'columns' => $columns];
    }

    /**
     * @param array<string, array{values: list<float>, gauges: list<array<string, mixed>|null>}> $table
     *
     * @return list<array{label: string, turns: Turns, kind: string}>
     */
    private function rows(string $prefix, array $table): array
    {
        $rows = [];
        foreach (['ceiling' => 'Ceiling', 'legends' => 'Legends', 'eddies' => 'Eddies'] as $field => $label) {
            $rows[] = [
                'label' => $prefix . ' · ' . $label,
                'turns' => $table[$field],
                'kind' => CyberpunkFigures::NUMBER,
            ];
        }

        return $rows;
    }

    /**
     * @param array<mixed> $gone
     */
    private function goneSentence(array $gone, string $seat): string
    {
        $legend = \is_array($gone['legend'] ?? null) ? $gone['legend'] : [];

        return sprintf(
            '%s (cost %s) goes to the field on turn %s.',
            (string) ($legend['name'] ?? 'A Legend'),
            $this->figures->write($legend['cost'] ?? null),
            $this->figures->write($gone['by_seat'][$seat]['gone_on'] ?? null),
        );
    }
}
