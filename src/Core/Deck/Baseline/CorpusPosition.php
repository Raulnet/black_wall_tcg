<?php

declare(strict_types=1);

namespace App\Core\Deck\Baseline;

/**
 * Where one value of one deck sits in the corpus — **a position, never a verdict**.
 *
 * This class carries no `severity`, no `status`, no colour and no adjective, and the omission
 * is the point. "18ᵉ sur 20" is a fact; "mauvais" is a judgement, and nothing in the rules
 * supplies the scale that would turn the first into the second (`PROJECT_GUIDELINES.md`, and
 * KPI 16: « aucune règle ne fournit d'échelle sur laquelle 0,7 voudrait dire quelque chose »).
 * A reader may decide that being last on `curveClearedTurn` is bad. The analysis may not.
 *
 * Every position ships with `of` and `undefined` — the sample it is a position in — because a
 * rank out of twenty preconstructed lists is a different claim from a rank out of a metagame,
 * and a payload that hides its denominator invites the second reading.
 *
 * `outsideRange` is the one flag worth having: it says the deck is beyond everything the
 * corpus produced, which is not "extreme" but "the baseline has stopped covering this
 * question". It is a statement about the corpus, not about the deck.
 */
final readonly class CorpusPosition
{
    /**
     * @param string     $path         dotted path into the analysis, e.g. `runeEconomy.curveClearedTurn`
     * @param float|null $value        what this deck answered; `null` when the deck has no answer
     * @param int        $atOrBelow    decks of the corpus at or below `$value`
     * @param int        $of           decks of the corpus that answered this path at all
     * @param int        $undefined    decks that carry the path but answered `null`
     * @param bool       $outsideRange the value falls outside `[min, max]` of the corpus
     */
    public function __construct(
        public string $path,
        public ?float $value,
        public int $atOrBelow,
        public int $of,
        public int $undefined,
        public bool $outsideRange,
        public CorpusDistribution $distribution,
    ) {
    }

    /**
     * The share of the corpus at or below this deck, in `[0, 1]`; `null` when there is nothing
     * to be a share of — no corpus value, or no value on this deck.
     *
     * It is deliberately **not** stored as a field: a share of 0,95 printed beside a
     * denominator of 20 tempts a reader to believe in the second decimal. The count and the
     * denominator are the primary form; this is the derived convenience.
     */
    public function share(): ?float
    {
        return $this->value === null || $this->of === 0 ? null : $this->atOrBelow / $this->of;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'path' => $this->path,
            'value' => $this->value,
            'atOrBelow' => $this->atOrBelow,
            'of' => $this->of,
            'undefined' => $this->undefined,
            'share' => $this->share(),
            'outsideRange' => $this->outsideRange,
            'min' => $this->distribution->min,
            'q1' => $this->distribution->q1,
            'median' => $this->distribution->median,
            'q3' => $this->distribution->q3,
            'max' => $this->distribution->max,
        ];
    }
}
