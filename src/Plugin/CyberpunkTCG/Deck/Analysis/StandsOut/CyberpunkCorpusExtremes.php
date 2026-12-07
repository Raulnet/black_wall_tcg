<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Deck\Analysis\StandsOut;

/**
 * The first two lines of « What stands out » — cyberpunk E6/2.1 (ADR 0636): the four designated counters at the
 * highest, then at the lowest, of the lists of the corpus.
 *
 * It reads the positions the analysis already serves (`CyberpunkBuildAnalysisView`: each KPI's `positions`, a value
 * with the baseline's `min`, `median`, `max` and `of`) and computes none: a counter is at the top when its value EQUALS
 * the served maximum, at the bottom when it equals the served minimum, and neither when the corpus is flat on it
 * (`min = max`) — a bound every list touches singles nothing out. A counter without a served position, or whose
 * position is undefined, gives no line: it is never recomputed here.
 *
 * The counters at the top share one line, those at the bottom another, as in the design; a line leads to the family
 * of its first counter.
 */
final readonly class CyberpunkCorpusExtremes
{
    /**
     * The four counters (ADR 0636), in this order: their label, the KPI that serves them, the keys down to the value,
     * the family a line leads to.
     *
     * @var list<array{string, string, list<string>, CyberpunkStandOutFamily}>
     */
    private const array COUNTERS = [
        ['Units', 'composition', ['by_type', 'Unit'], CyberpunkStandOutFamily::Attack],
        ['Programs', 'composition', ['by_type', 'Program'], CyberpunkStandOutFamily::Cost],
        ['Gears', 'composition', ['by_type', 'Gear'], CyberpunkStandOutFamily::Attack],
        ['Sell Tag', 'sell_supply', ['sell_tag_copies'], CyberpunkStandOutFamily::Cost],
    ];

    /**
     * @param list<array<string, mixed>> $kpis the served KPI: `id`, `payload`, `positions`
     *
     * @return list<CyberpunkStandOutLine> the top line, then the low line, each only when it has a counter
     */
    public function lines(array $kpis): array
    {
        $top = [];
        $low = [];
        foreach (self::COUNTERS as [$label, $kpi, $keys, $family]) {
            $position = self::position($kpis, $kpi, $keys);
            if (null === $position || (float) $position['min'] === (float) $position['max']) {
                continue;
            }
            $counter = ['counter' => $label, 'family' => $family] + $position;
            if ((float) $position['value'] === (float) $position['max']) {
                $top[] = $counter;
            } elseif ((float) $position['value'] === (float) $position['min']) {
                $low[] = $counter;
            }
        }

        return array_values(array_filter([
            self::line(CyberpunkStandOutKind::Top, 'highest', $top),
            self::line(CyberpunkStandOutKind::Low, 'lowest', $low),
        ]));
    }

    /**
     * @phpstan-param list<array{
     *     counter: string, family: CyberpunkStandOutFamily, value: int|float, min: int|float,
     *     median: int|float, max: int|float, of: int
     * }> $counters
     */
    private static function line(CyberpunkStandOutKind $kind, string $bound, array $counters): ?CyberpunkStandOutLine
    {
        if ([] === $counters) {
            return null;
        }
        $titles = array_map(
            static fn (array $c): string => $c['counter'].' '.CyberpunkStandOutLine::number($c['value']),
            $counters,
        );
        $medians = array_map(static fn (array $c): string => CyberpunkStandOutLine::number($c['median']), $counters);

        return new CyberpunkStandOutLine(
            $kind,
            implode(' · ', $titles),
            \sprintf(
                '%s of the %d lists (%s %s)',
                $bound,
                $counters[0]['of'],
                1 === \count($medians) ? 'median' : 'medians',
                CyberpunkStandOutLine::enumerate($medians),
            ),
            $counters[0]['family'],
            [
                'of' => $counters[0]['of'],
                'counters' => array_map(static fn (array $c): array => [
                    'counter' => $c['counter'],
                    'value' => $c['value'],
                    'min' => $c['min'],
                    'median' => $c['median'],
                    'max' => $c['max'],
                ], $counters),
            ],
        );
    }

    /**
     * The served position of one counter, or null when the analysis serves none (or an undefined one).
     *
     * @param list<array<string, mixed>> $kpis
     * @param list<string>               $keys
     *
     * @return array{value: int|float, min: int|float, median: int|float, max: int|float, of: int}|null
     */
    private static function position(array $kpis, string $kpi, array $keys): ?array
    {
        foreach ($kpis as $entry) {
            if (($entry['id'] ?? null) !== $kpi || !\is_array($entry['positions'] ?? null)) {
                continue;
            }
            foreach ($entry['positions'] as $position) {
                if (\is_array($position) && ($position['keys'] ?? null) === $keys && self::situated($position)) {
                    /**
                     * @var array{
                     *     value: int|float, min: int|float, median: int|float, max: int|float, of: int
                     * } $position
                     */
                    return $position;
                }
            }
        }

        return null;
    }

    /** @param array<mixed> $position */
    private static function situated(array $position): bool
    {
        foreach (['value', 'min', 'median', 'max'] as $field) {
            if (!\is_int($position[$field] ?? null) && !\is_float($position[$field] ?? null)) {
                return false;
            }
        }

        return true !== ($position['undefined'] ?? false) && \is_int($position['of'] ?? null);
    }
}
