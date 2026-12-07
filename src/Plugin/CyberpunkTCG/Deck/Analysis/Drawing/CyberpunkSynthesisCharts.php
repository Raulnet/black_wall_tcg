<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Deck\Analysis\Drawing;

/**
 * The three small charts of the synthesis — cyberpunk E6/3.4, the design's `mini_curve` and `stackbars` (ADR 0639): the
 * cost curve of the main deck, and the Types and Colours bars with the corpus median of each value. Every count is
 * served (`cost_curve.by_cost`, `composition.by_type`, `composition.by_color`), every median is the served position's;
 * only the height of a bar and the share of a segment, in percent, are a layout computed here (ADR 0633).
 *
 * - **A segment is drawn for a value above zero**, largest first; a value at zero is named under the bar.
 * - **A colour is drawn by its class** (`cp-color--{colour}` with `.rb-cp-colorseg`), never by a written colour.
 */
final readonly class CyberpunkSynthesisCharts
{
    /** The theme classes of the three types of a main deck; a Legend is never in it. */
    private const array TYPES = ['Unit' => 'bg-primary', 'Program' => 'bg-info', 'Gear' => 'bg-secondary'];

    public function __construct(private CyberpunkFigures $figures = new CyberpunkFigures())
    {
    }

    /** @return array<string, mixed>|null */
    public function curve(CyberpunkServedAnalysis $served): ?array
    {
        $byCost = $served->payload('cost_curve')['by_cost'] ?? null;
        if (!\is_array($byCost) || [] === $byCost) {
            return null;
        }
        $counts = array_map(static fn (mixed $n): float => is_numeric($n) ? (float) $n : 0.0, $byCost);
        $peak = max([1.0, ...array_values($counts)]);
        $bars = [];
        foreach ($counts as $cost => $n) {
            $label = str_replace('cost:', '', (string) $cost);
            $bars[] = [
                'cost' => $label,
                'height' => round($n / $peak * 100, 1),
                'peak' => $n === $peak,
                'value' => $this->figures->number($n),
                'title' => sprintf('%s cards at cost %s', $this->figures->number($n), $label),
            ];
        }

        return ['title' => 'Cost curve — main deck', 'bars' => $bars];
    }

    /** @return array<string, mixed>|null */
    public function types(CyberpunkServedAnalysis $served): ?array
    {
        $composition = $served->payload('composition');
        $byType = $composition['by_type'] ?? null;
        if (!\is_array($byType)) {
            return null;
        }
        $size = $composition['main_size'] ?? null;
        $values = array_intersect_key($byType, self::TYPES);
        $classes = array_map(static fn (string $class): string => 'rb-stackbar__seg ' . $class, self::TYPES);

        return $this->bar(
            $served,
            'Types' . (is_numeric($size) ? ' — ' . $this->figures->write($size) . ' cards' : ''),
            'by_type',
            $values,
            $classes,
        );
    }

    /** @return array<string, mixed>|null */
    public function colours(CyberpunkServedAnalysis $served): ?array
    {
        $byColor = $served->payload('composition')['by_color'] ?? null;
        if (!\is_array($byColor)) {
            return null;
        }
        $classes = [];
        foreach (array_keys($byColor) as $colour) {
            $classes[$colour] = 'rb-stackbar__seg rb-cp-colorseg cp-color--' . strtolower((string) $colour);
        }

        return $this->bar($served, 'Colours', 'by_color', $byColor, $classes);
    }

    /**
     * @param array<mixed>          $values  the served count of each value, in the served order
     * @param array<string, string> $classes the classes of each value's segment
     *
     * @return array<string, mixed>
     */
    private function bar(
        CyberpunkServedAnalysis $served,
        string $title,
        string $node,
        array $values,
        array $classes,
    ): array {
        $counts = [];
        foreach ($values as $name => $n) {
            $counts[(string) $name] = is_numeric($n) ? (float) $n : 0.0;
        }
        $total = array_sum($counts);
        $drawn = array_filter($counts, static fn (float $n): bool => $n > 0.0);
        arsort($drawn);
        $segments = [];
        foreach ($drawn as $name => $n) {
            $segments[] = [
                'class' => $classes[$name] ?? 'rb-stackbar__seg bg-secondary',
                'share' => round($n / $total * 100, 2),
                'text' => strtoupper($name) . ' ' . $this->figures->number($n),
            ];
        }
        $zero = array_keys(array_diff_key($counts, $drawn));
        $medians = [];
        foreach (array_keys($counts) as $name) {
            $median = $served->position('composition', [$node, $name])['median'] ?? null;
            if (is_numeric($median)) {
                $medians[] = $name . ' ' . $this->figures->write($median);
            }
        }

        return [
            'title' => $title,
            'label' => $title . ': ' . implode(' · ', array_map(
                fn (string $name, float $n): string => $name . ' ' . $this->figures->number($n),
                array_keys($counts),
                $counts,
            )),
            'segments' => $segments,
            'zero' => array_map(static fn (string $name): string => $name . ' 0', $zero),
            'medians' => [] === $medians ? null : 'median of the corpus: ' . implode(' · ', $medians),
        ];
    }
}
