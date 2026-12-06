<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Deck\Analysis\Kpi;

/**
 * The law of what the printed costs of the cards seen can pay — cyberpunk E5/2.5, built by {@see CyberpunkCostWalk}.
 *
 * For each number of cards seen, the probability of each pair (sums reachable by a subset of the cards seen, costs
 * present among them), both as bit masks up to the highest ceiling of the analysis: bit `s` of the first is set when
 * some cards seen sum to exactly `s` €$, bit `c` of the second when a card of cost `c` is among them. Two readings
 * come out of it, each under a ceiling:
 *
 * - {@see self::spendAll()} — P(some cards seen sum to exactly the ceiling): the whole €$ of the turn can be spent;
 * - {@see self::curveTop()} — E(the highest cost at most the ceiling among the cards seen), 0 when there is none.
 *
 * A STATIC reading: the cards seen, not the hand after the earlier turns — a card sold or already played is not
 * withdrawn.
 */
final readonly class CyberpunkSeenCosts
{
    /**
     * @param array<int, array<int, float>> $byDrawn cards seen => (sums mask << width | costs mask) => probability
     * @param int                           $width   the bits of a mask: the highest ceiling + 1
     */
    public function __construct(private array $byDrawn, private int $width, private int $population)
    {
    }

    /** P(a subset of the `$cardsSeen` cards seen has printed costs summing to exactly `$ceiling`). */
    public function spendAll(int $cardsSeen, int $ceiling): float
    {
        $this->guard($ceiling);
        $probability = 0.0;
        foreach ($this->states($cardsSeen) as $key => $chance) {
            if (0 !== (($key >> $this->width) >> $ceiling & 1)) {
                $probability += $chance;
            }
        }

        return min(1.0, $probability);
    }

    /** E(the highest printed cost at most `$ceiling` among the `$cardsSeen` cards seen), 0 when none is. */
    public function curveTop(int $cardsSeen, int $ceiling): float
    {
        $this->guard($ceiling);
        $expectation = 0.0;
        $under = (1 << ($ceiling + 1)) - 1;
        foreach ($this->states($cardsSeen) as $key => $chance) {
            $expectation += $chance * self::highestBit($key & $under);
        }

        return $expectation;
    }

    /** @return array<int, float> */
    private function states(int $cardsSeen): array
    {
        return $this->byDrawn[max(0, min($cardsSeen, $this->population))] ?? [];
    }

    private function guard(int $ceiling): void
    {
        if ($ceiling < 0 || $ceiling >= $this->width) {
            throw new \InvalidArgumentException(\sprintf(
                'The ceiling must be between 0 and %d, %d given.',
                $this->width - 1,
                $ceiling,
            ));
        }
    }

    private static function highestBit(int $mask): int
    {
        $bit = 0;
        while ($mask > 1) {
            $mask >>= 1;
            ++$bit;
        }

        return $bit;
    }
}
