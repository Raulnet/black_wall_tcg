<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Deck\Analysis\Kpi;

use App\Core\Math\Hypergeometric;

/**
 * The exact law of the printed costs among the cards seen — cyberpunk E5/2.5, the multivariate hypergeometric law
 * walked one COST CLASS at a time.
 *
 * The main deck splits into disjoint classes, one per printed cost from 1 to the highest ceiling, plus one class of
 * the cards that cannot help to fill a ceiling (no cost, a cost of 0, a cost above every ceiling). Drawing n cards
 * takes k₁, k₂… of each class with a weight C(K₁, k₁)·C(K₂, k₂)…, the whole divided by C(N, n): the walk adds the
 * classes one by one and keeps, for each partial draw, only what the readings need — the cards drawn so far, the
 * sums a subset of them can reach (a bit mask up to the highest ceiling) and the costs present (another). Copies of
 * cost c beyond ⌊ceiling / c⌋ reach no new sum, so they merge into the same state: the states stay few, and no
 * enumeration of the joint draws is needed. Every n from 0 to `$maxDrawn` comes out of the same walk.
 */
final readonly class CyberpunkCostWalk
{
    public function __construct(private Hypergeometric $hypergeometric = new Hypergeometric())
    {
    }

    /**
     * @param array<int, int> $copiesByCost printed cost (1 to `$maxCost`) => copies in the main deck
     * @param int             $population   the main deck's size, the other copies forming the inert class
     * @param int             $maxDrawn     the most cards seen a reading will ask about
     * @param int             $maxCost      the highest ceiling a reading will ask about
     */
    public function walk(array $copiesByCost, int $population, int $maxDrawn, int $maxCost): CyberpunkSeenCosts
    {
        $width = $maxCost + 1;
        $maxDrawn = max(0, min($maxDrawn, $population));
        $inert = $population - array_sum($copiesByCost);
        if ($inert < 0) {
            throw new \InvalidArgumentException('The copies by cost exceed the population.');
        }
        $states = [1 << $width => 1.0];
        foreach ($copiesByCost as $cost => $copies) {
            if ($cost < 1 || $cost > $maxCost) {
                throw new \InvalidArgumentException(\sprintf('A cost class is 1 to %d, %d given.', $maxCost, $cost));
            }
            $states = $this->addClass($states, $copies, $cost, $maxDrawn, $width);
        }
        $states = $this->addClass($states, $inert, 0, $maxDrawn, $width);

        return new CyberpunkSeenCosts($this->normalise($states, $population, $width), $width, $population);
    }

    /**
     * The states after drawing any number of copies of one more class.
     *
     * @param array<int, float> $states (drawn << 2·width | sums << width | costs) => ways
     *
     * @return array<int, float>
     */
    private function addClass(array $states, int $copies, int $cost, int $maxDrawn, int $width): array
    {
        $full = (1 << $width) - 1;
        $useful = $cost > 0 ? intdiv($width - 1, $cost) : 0;
        $next = [];
        foreach ($states as $key => $ways) {
            $drawn = $key >> (2 * $width);
            $sums = ($key >> $width) & $full;
            $costs = $key & $full;
            for ($taken = 0; $taken <= min($copies, $maxDrawn - $drawn); ++$taken) {
                if ($taken > 0 && $cost > 0) {
                    $costs |= 1 << $cost;
                    $sums = $taken <= $useful ? ($sums | ($sums << $cost)) & $full : $sums;
                }
                $state = (($drawn + $taken) << (2 * $width)) | ($sums << $width) | $costs;
                $next[$state] = ($next[$state] ?? 0.0) + $ways * $this->hypergeometric->binomial($copies, $taken);
            }
        }

        return $next;
    }

    /**
     * @param array<int, float> $states
     *
     * @return array<int, array<int, float>> cards seen => (sums << width | costs) => probability
     */
    private function normalise(array $states, int $population, int $width): array
    {
        $byDrawn = [];
        $low = (1 << (2 * $width)) - 1;
        foreach ($states as $key => $ways) {
            $drawn = $key >> (2 * $width);
            $byDrawn[$drawn][$key & $low] = $ways / $this->hypergeometric->binomial($population, $drawn);
        }

        return $byDrawn;
    }
}
