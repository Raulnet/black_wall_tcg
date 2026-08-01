<?php

declare(strict_types=1);

namespace App\Core\Math;

/**
 * Stateless primitives of the hypergeometric law — drawing without replacement, which is
 * exactly what a deck of cards is.
 *
 * It knows nothing about decks, cards or games on purpose: every game-specific analyser
 * calls into it rather than re-deriving a binomial coefficient of its own. Probabilities
 * are returned as fractions in `[0, 1]`, never as percentages.
 *
 * The vocabulary below is the generic one: a `population` of items among which `wanted`
 * are the ones we care about, and `drawn` items taken out of it.
 */
final class Hypergeometric
{
    /**
     * Binomial coefficient C(n, k), computed multiplicatively rather than through
     * factorials: `40!` overflows a float long before C(40, 4) does.
     */
    public function binomial(int $n, int $k): float
    {
        if ($k < 0 || $n < 0 || $k > $n) {
            return 0.0;
        }

        $k = min($k, $n - $k);
        $result = 1.0;
        for ($i = 0; $i < $k; ++$i) {
            $result *= ($n - $i) / ($i + 1);
        }

        return $result;
    }

    /**
     * Probability of drawing none of the `wanted` items — the building block every other
     * method here is expressed with, and the one the inclusion-exclusion of a two-card
     * combo needs directly.
     */
    public function none(int $population, int $wanted, int $drawn): float
    {
        $drawn = $this->clampDrawn($population, $drawn);
        if ($wanted <= 0 || $drawn <= 0) {
            return 1.0;
        }

        $total = $this->binomial($population, $drawn);
        if ($total <= 0.0) {
            return 1.0;
        }

        return $this->binomial($population - $wanted, $drawn) / $total;
    }

    /** Probability of drawing at least one of the `wanted` items. */
    public function atLeastOne(int $population, int $wanted, int $drawn): float
    {
        return 1.0 - $this->none($population, $wanted, $drawn);
    }

    /**
     * Probability of drawing exactly `observed` of the `wanted` items — the probability
     * mass function itself.
     */
    public function exactly(int $population, int $wanted, int $drawn, int $observed): float
    {
        $drawn = $this->clampDrawn($population, $drawn);
        if ($observed < 0 || $observed > $wanted || $observed > $drawn) {
            return 0.0;
        }

        $total = $this->binomial($population, $drawn);
        if ($total <= 0.0) {
            return 0.0;
        }

        $favourable = $this->binomial($wanted, $observed)
            * $this->binomial($population - $wanted, $drawn - $observed);

        return $favourable / $total;
    }

    /**
     * Probability of drawing at least `observed` of the `wanted` items, summed over the
     * tail. The tail is short here (a deck holds at most a handful of copies of a card),
     * so summing the pmf is cheaper and more readable than a complement.
     */
    public function atLeast(int $population, int $wanted, int $drawn, int $observed): float
    {
        if ($observed <= 0) {
            return 1.0;
        }

        $drawn = $this->clampDrawn($population, $drawn);
        $probability = 0.0;
        for ($k = $observed; $k <= min($wanted, $drawn); ++$k) {
            $probability += $this->exactly($population, $wanted, $drawn, $k);
        }

        return min(1.0, $probability);
    }

    /**
     * A deck cannot be dug deeper than its own size: turn 6 of a 40-card deck is a
     * legal question, turn 6 of a 3-card rune deck is not, and the caller should not
     * have to guard every call.
     */
    private function clampDrawn(int $population, int $drawn): int
    {
        return max(0, min($drawn, $population));
    }
}