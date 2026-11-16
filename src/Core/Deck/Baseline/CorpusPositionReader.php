<?php

declare(strict_types=1);

namespace App\Core\Deck\Baseline;

use App\Core\Deck\Analysis\DeckAnalyseResult;

/**
 * Reads one analysis against a baseline, at **read time**, and stores nothing.
 *
 * That is the single design decision of this class, and it was taken against the shape the
 * step was first written in — positions computed during the analysis and persisted beside the
 * KPI. Persisting them would have created a second copy of the baseline inside every stored
 * row, and a second copy drifts: regenerate the baseline and every position written before it
 * becomes a claim about a corpus that no longer exists, with nothing to say so. It is the same
 * failure the remeasure command of step 0.2 exists to catch, re-created one layer down. Read
 * time has one source of truth, and regenerating the baseline moves every position at once.
 *
 * The consequence to accept: a position is never in `deck_analyse`, so nothing can be queried
 * by percentile in SQL. On twenty decks that is not a query anyone needs; if it ever becomes
 * one, the baseline is a file that can be joined in, not a reason to duplicate it.
 *
 * Two mismatches are reported rather than smoothed over:
 * - `algorithmDrift` — the analysis and the baseline come from different KPI code, so their
 *   numbers may answer different questions;
 * - `unknownPaths` — the analysis carries fields the baseline never saw, i.e. the baseline
 *   predates a KPI. Both mean "regenerate", and both are silent unless said out loud.
 */
final class CorpusPositionReader
{
    public function __construct(private readonly CorpusValueWalker $walker)
    {
    }

    /**
     * Every field of the analysis that the baseline can situate, keyed by dotted path.
     *
     * Paths the baseline does not know are **left out** rather than given an empty position:
     * an unmeasured field has no position, and an entry saying "0 out of 0" reads like one.
     * They are counted in `report()` instead.
     *
     * **The value is rounded to the precision the file stores** (`method.precision`) before it
     * is ranked. The baseline keeps its observations rounded; a game whose analyser publishes
     * more decimals than that would otherwise rank a deck of the corpus below its own stored
     * value — `0.99999999999893` is below the `1` it was stored as. A value already at that
     * precision is unchanged by the rounding.
     *
     * @return array<string, CorpusPosition>
     */
    public function positions(DeckAnalyseResult $analysis, CorpusBaseline $baseline): array
    {
        $positions = [];
        foreach ($this->walker->values($analysis) as $path => $raw) {
            $distribution = $baseline->distribution($path);
            if ($distribution === null) {
                continue;
            }

            $value = $raw === null ? null : round($raw, $baseline->precision);

            $positions[$path] = new CorpusPosition(
                path: $path,
                value: $value,
                atOrBelow: $value === null ? 0 : $distribution->atOrBelow($value),
                of: $distribution->count(),
                undefined: $distribution->undefined,
                outsideRange: $value !== null && $distribution->outsideRange($value),
                distribution: $distribution,
            );
        }

        return $positions;
    }

    /**
     * One path, for a caller that wants a single number situated rather than all of them.
     */
    public function position(DeckAnalyseResult $analysis, CorpusBaseline $baseline, string $path): ?CorpusPosition
    {
        return $this->positions($analysis, $baseline)[$path] ?? null;
    }

    /**
     * The positions plus what the reader could **not** situate, in the shape a payload or a
     * console table can consume directly.
     *
     * @param string $algorithmVersion the version that produced `$analysis`
     *
     * @return array<string, mixed>
     */
    public function report(
        DeckAnalyseResult $analysis,
        CorpusBaseline $baseline,
        string $algorithmVersion,
    ): array {
        $positions = $this->positions($analysis, $baseline);
        $measured = array_keys($this->walker->values($analysis));

        return [
            'baseline' => [
                'game' => $baseline->game,
                'schemaVersion' => $baseline->schemaVersion,
                'algorithmVersion' => $baseline->algorithmVersion,
                'generatedAt' => $baseline->generatedAt->format(\DATE_ATOM),
                'deckCount' => $baseline->deckCount(),
                'provenance' => $baseline->provenance,
            ],
            'algorithmDrift' => $baseline->algorithmVersion !== $algorithmVersion,
            'unknownPaths' => array_values(array_diff($measured, array_keys($positions))),
            'positions' => array_map(
                static fn (CorpusPosition $position): array => $position->toArray(),
                $positions,
            ),
        ];
    }
}
