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
 *
 * **Not `final`, and only for one reason:** the population a caller samples is the single
 * assumption that decides whether every probability above it is right, and it is invisible
 * in the result — 3 copies out of 39 and out of 40 both return a plausible number. Leaving
 * this class open lets a test observe the populations a whole analysis actually sampled
 * instead of re-deriving them (`RiftboundDrawablePopulationTest`). Nothing in `src/` extends
 * it, and nothing should: it is stateless, and a subclass that changed a result would make
 * two callers disagree on the same law.
 */
class Hypergeometric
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
     * Every way `drawn` items can split across mutually exclusive groups, with the
     * probability of each split — the multivariate hypergeometric law.
     *
     * `atLeast()` answers "how many of *this* group did I draw" one group at a time, which
     * is enough while a question concerns a single group. It stops being enough as soon as
     * one outcome has to be scored against several groups at once: the groups are not
     * independent (drawing one of A is one fewer slot for B), so multiplying separate
     * marginals is wrong. Enumerating the joint outcomes is exact and cheap here — the
     * populations this is called on are decks, not urns of thousands.
     *
     * @param list<int> $groups sizes of the disjoint groups the population is made of
     *
     * @return list<array{counts: list<int>, probability: float}> one entry per reachable
     *                                                           split, probabilities summing to 1
     */
    public function multivariateOutcomes(array $groups, int $drawn): array
    {
        $population = array_sum($groups);
        $drawn = $this->clampDrawn($population, $drawn);

        $total = $this->binomial($population, $drawn);
        if ($total <= 0.0 || $groups === []) {
            return [];
        }

        $outcomes = [];
        $this->walkGroups($groups, $this->remainingCapacity($groups), $drawn, 0, [], 1.0, $outcomes);

        return array_map(
            static fn (array $outcome): array => [
                'counts' => $outcome['counts'],
                'probability' => $outcome['ways'] / $total,
            ],
            $outcomes,
        );
    }

    /**
     * Depth-first walk over the count vectors. `$capacity[$index]` is how many items the
     * groups from `$index` on can still absorb, which prunes the branches that could never
     * place the remaining draws instead of exploring them to a dead end.
     *
     * @param list<int>                                          $groups
     * @param list<int>                                          $capacity
     * @param list<int>                                          $counts
     * @param list<array{counts: list<int>, ways: float}> $outcomes
     */
    private function walkGroups(
        array $groups,
        array $capacity,
        int $remaining,
        int $index,
        array $counts,
        float $ways,
        array &$outcomes,
    ): void {
        if ($index === count($groups)) {
            if ($remaining === 0) {
                $outcomes[] = ['counts' => $counts, 'ways' => $ways];
            }

            return;
        }

        $lowest = max(0, $remaining - $capacity[$index + 1]);
        for ($taken = $lowest; $taken <= min($groups[$index], $remaining); ++$taken) {
            $this->walkGroups(
                $groups,
                $capacity,
                $remaining - $taken,
                $index + 1,
                [...$counts, $taken],
                $ways * $this->binomial($groups[$index], $taken),
                $outcomes,
            );
        }
    }

    /**
     * @param list<int> $groups
     *
     * @return list<int> suffix sums: how much the groups from each index on can hold
     */
    private function remainingCapacity(array $groups): array
    {
        $capacity = array_fill(0, count($groups) + 1, 0);
        for ($index = count($groups) - 1; $index >= 0; --$index) {
            $capacity[$index] = $capacity[$index + 1] + $groups[$index];
        }

        return $capacity;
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
