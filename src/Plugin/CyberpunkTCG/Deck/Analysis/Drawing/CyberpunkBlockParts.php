<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Deck\Analysis\Drawing;

/**
 * The pieces every block of the analysis is made of — cyberpunk E6/3.2: the block itself, a fact and its gauge, the
 * cards a figure names, the grounds (rules and assumptions) folded at its foot, a T1→T10 row and the table of numbers
 * behind a curve. Each piece is an array the templates under `templates/deck/cyberpunk_tcg/analysis/` write as it is;
 * a part's `kind` names the macro of `_parts.html.twig` that draws it.
 *
 * @phpstan-type Turns array{values: list<float>, gauges: list<array<string, mixed>|null>}
 */
final readonly class CyberpunkBlockParts
{
    public function __construct(
        private CyberpunkGauges $gauges = new CyberpunkGauges(),
        private CyberpunkFigures $figures = new CyberpunkFigures(),
        private CyberpunkAnalysisWords $words = new CyberpunkAnalysisWords(),
    ) {
    }

    /**
     * A block: its title, the KPI it reads (shown at the right of its title), its question, its parts and its grounds.
     * A block whose KPI the analysis does not carry says so instead of drawing anything.
     *
     * @param list<string>               $kpis
     * @param list<array<string, mixed>> $parts
     *
     * @return array<string, mixed>
     */
    public function block(
        CyberpunkServedAnalysis $served,
        string $title,
        array $kpis,
        string $question,
        array $parts,
        bool $wide = false,
    ): array {
        $missing = array_filter($kpis, static fn (string $kpi): bool => null === $served->payload($kpi));

        return [
            'title' => $title,
            'key' => implode(' · ', $kpis),
            'question' => $question,
            'wide' => $wide,
            'parts' => [] === $missing ? $parts : [self::note('Not in this analysis.')],
            'grounds' => $this->grounds($served, $kpis),
        ];
    }

    /**
     * @param array<string, mixed>|null $gauge
     *
     * @return array<string, mixed>
     */
    public function fact(string $label, string $value, ?string $unit = null, ?array $gauge = null): array
    {
        return ['label' => $label, 'value' => $value, 'unit' => $unit, 'gauge' => $gauge];
    }

    /**
     * The cards a figure names, each linked to the page of its default printing when the deck still holds it; a
     * Legend (out of the main deck, never drawn) is marked.
     *
     * @param array<mixed> $node a payload node carrying `cards` and `legends`
     *
     * @return list<array<string, mixed>>
     */
    public function chips(CyberpunkServedAnalysis $served, array $node): array
    {
        $chips = [];
        foreach (['cards' => false, 'legends' => true] as $field => $legend) {
            foreach (\is_array($node[$field] ?? null) ? $node[$field] : [] as $card) {
                if (!\is_array($card)) {
                    continue;
                }
                $id = (string) ($card['card_id'] ?? '');
                $known = $served->card($id);
                $chips[] = [
                    'id' => $id,
                    'name' => (string) ($card['name'] ?? $known['name'] ?? $id),
                    'path' => $known['path'] ?? null,
                    'preview' => $known['preview'] ?? null,
                    'copies' => \is_int($card['copies'] ?? null) && !$legend ? $card['copies'] : null,
                    'legend' => $legend,
                ];
            }
        }

        return $chips;
    }

    /**
     * The values of a `by_turn` node in their turn order, each with its gauge; `$field` reads one field of a turn
     * that is an object (`ceiling` of `budget_by_turn`).
     *
     * @param list<string> $keys the keys from the KPI's payload down to the `by_turn` node
     *
     * @return Turns
     */
    public function turns(
        CyberpunkServedAnalysis $served,
        string $kpi,
        array $keys,
        string $kind,
        ?string $field = null,
    ): array {
        $node = $served->payload($kpi) ?? [];
        foreach ([...$keys, 'by_turn'] as $key) {
            $node = \is_array($node[$key] ?? null) ? $node[$key] : [];
        }
        $values = [];
        $gauges = [];
        foreach ($node as $turn => $value) {
            $value = null === $field ? $value : (\is_array($value) ? ($value[$field] ?? null) : null);
            $at = [...$keys, 'by_turn', (string) $turn, ...(null === $field ? [] : [$field])];
            $values[] = is_numeric($value) ? (float) $value : 0.0;
            $gauges[] = $this->gauges->of($served, $kpi, $at, $kind);
        }

        return ['values' => $values, 'gauges' => $gauges];
    }

    /**
     * The table of numbers behind a curve, folded: one row per series, one column per turn, each cell its gauge.
     *
     * @param list<array{label: string, turns: Turns, kind: string}> $rows
     *
     * @return array<string, mixed>
     */
    public function numbers(string $head, array $rows): array
    {
        $columns = [];
        $body = [];
        foreach ($rows as $row) {
            $cells = [];
            foreach ($row['turns']['values'] as $i => $value) {
                $columns[$i] = 'T' . ($i + 1);
                $cells[] = [
                    'text' => $this->figures->write($value, $row['kind']),
                    'gauge' => $row['turns']['gauges'][$i] ?? null,
                ];
            }
            $body[] = ['label' => $row['label'], 'cells' => $cells];
        }

        return ['kind' => 'numbers', 'head' => $head, 'columns' => array_values($columns), 'rows' => $body];
    }

    /** @return array<string, mixed> */
    public static function note(string $text): array
    {
        return ['kind' => 'note', 'text' => $text];
    }

    /**
     * The grounds of a block: the rules and the assumptions its KPI cite, in their order, each once.
     *
     * @param list<string> $kpis
     *
     * @return array{rules: list<string>, assumptions: list<array{id: string, label: string}>, summary: string}
     */
    private function grounds(CyberpunkServedAnalysis $served, array $kpis): array
    {
        $rules = [];
        $assumptions = [];
        foreach ($kpis as $kpi) {
            $payload = $served->payload($kpi) ?? [];
            foreach (\is_array($payload['rules'] ?? null) ? $payload['rules'] : [] as $rule) {
                $rules[(string) $rule] = (string) $rule;
            }
            foreach (\is_array($payload['assumptions'] ?? null) ? $payload['assumptions'] : [] as $id) {
                $assumptions[(string) $id] = [
                    'id' => (string) $id,
                    'label' => $this->words->assumption((string) $id),
                ];
            }
        }
        $summary = array_filter([self::count(\count($rules), 'rule'), self::count(\count($assumptions), 'assumption')]);

        return [
            'rules' => array_values($rules),
            'assumptions' => array_values($assumptions),
            'summary' => implode(' · ', $summary),
        ];
    }

    private static function count(int $n, string $word): string
    {
        return 0 === $n ? '' : $n . ' ' . $word . (1 === $n ? '' : 's');
    }
}
