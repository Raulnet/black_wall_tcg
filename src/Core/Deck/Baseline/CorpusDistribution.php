<?php

declare(strict_types=1);

namespace App\Core\Deck\Baseline;

/**
 * What one field of one KPI does across a corpus of decks: the observed values, sorted, and
 * the five order statistics that summarise them.
 *
 * **The values are kept, not only the summary**, and that is the whole reason this class can
 * answer a position honestly. From five numbers, "this deck is 18th out of 20" is not
 * derivable — only "somewhere between Q3 and max" is, and turning that into a percentile
 * would mean interpolating a value no deck produced. With twenty decks the raw list costs
 * twenty numbers and buys an exact rank, so there is nothing to trade.
 *
 * **Nearest-rank quantiles, never interpolated.** `q1`, `median` and `q3` are order
 * statistics: each is a value some deck actually produced. The usual linear interpolation
 * would publish a median of 0,4715 for a corpus in which no deck is at 0,4715, and the
 * project forbids exactly that kind of number (`PROJECT_GUIDELINES.md` — dériver, jamais
 * inventer). The cost is the well-known one: with `rank = ceil(p × n)`, an even corpus takes
 * the **lower** of the two middle values as its median rather than their mean — on twenty
 * decks, the tenth.
 *
 * `undefined` is not a gap in the data, it is data. A field that is `null` on every deck of
 * the corpus — `deckExhaustion.exhaustionTurn` is, on all twenty — says that the question it
 * asks has no answer inside the analysis window, which is a stronger statement than any
 * quartile would have been.
 */
final readonly class CorpusDistribution
{
    /**
     * @param list<float> $values the observed values, ascending, `null`s excluded
     * @param int         $undefined how many decks answered `null` on this path
     */
    private function __construct(
        public array $values,
        public int $undefined,
        public ?float $min,
        public ?float $q1,
        public ?float $median,
        public ?float $q3,
        public ?float $max,
    ) {
    }

    /**
     * @param list<float|null> $observations one entry per deck that carries the path, in any
     *                                       order — sorting happens here so no caller has to
     *                                       remember to
     */
    public static function of(array $observations, int $precision): self
    {
        $values = [];
        $undefined = 0;
        foreach ($observations as $observation) {
            if ($observation === null) {
                ++$undefined;

                continue;
            }

            $values[] = round($observation, $precision);
        }

        sort($values);

        return new self(
            values: $values,
            undefined: $undefined,
            min: $values === [] ? null : $values[0],
            q1: self::quantile($values, 0.25),
            median: self::quantile($values, 0.5),
            q3: self::quantile($values, 0.75),
            max: $values === [] ? null : $values[\count($values) - 1],
        );
    }

    /**
     * @param array{values: list<float>, undefined: int} $row
     */
    public static function fromArray(array $row): self
    {
        return self::of([...$row['values'], ...array_fill(0, $row['undefined'], null)], \PHP_FLOAT_DIG);
    }

    public function count(): int
    {
        return \count($this->values);
    }

    /**
     * How many decks of the corpus sit at or below `$value` — a count, deliberately, rather
     * than a share: with twenty decks a share reads as a precision the corpus does not have.
     * The share is one division away for a caller who wants it.
     */
    public function atOrBelow(float $value): int
    {
        $rank = 0;
        foreach ($this->values as $observed) {
            if ($observed <= $value) {
                ++$rank;
            }
        }

        return $rank;
    }

    /**
     * `true` when the deck sits outside everything the corpus has produced. Worth its own
     * answer because a percentile of 1,0 says "highest of twenty", while this says "beyond
     * all twenty" — the second is the one that means the baseline has stopped covering the
     * question.
     */
    public function outsideRange(float $value): bool
    {
        return $this->min === null || $value < $this->min || $value > $this->max;
    }

    /**
     * @return array{values: list<float>, undefined: int, count: int, min: float|null, q1: float|null, median: float|null, q3: float|null, max: float|null}
     */
    public function toArray(): array
    {
        return [
            'count' => $this->count(),
            'undefined' => $this->undefined,
            'min' => $this->min,
            'q1' => $this->q1,
            'median' => $this->median,
            'q3' => $this->q3,
            'max' => $this->max,
            'values' => $this->values,
        ];
    }

    /**
     * Nearest-rank: the value at position `ceil(p × n)`, 1-indexed. No interpolation, so the
     * answer is always an observation.
     *
     * @param list<float> $values ascending
     */
    private static function quantile(array $values, float $p): ?float
    {
        $count = \count($values);
        if ($count === 0) {
            return null;
        }

        $rank = (int) ceil($p * $count);

        return $values[max(1, min($count, $rank)) - 1];
    }
}
