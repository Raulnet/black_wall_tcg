<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Deck\Analysis\Kpi;

/**
 * The probability of each computable Gig reading, as a function of the dice entered — cyberpunk E5/2.8. Each law
 * takes the faces of the Gigs entered by a turn and the face of the Gig rolled in that turn (`null` when none is left,
 * after the sixth), and is exact through {@see CyberpunkDiceLaw}.
 */
final readonly class CyberpunkGigLaws
{
    public function __construct(private CyberpunkDiceLaw $dice = new CyberpunkDiceLaw())
    {
    }

    /** P(Street Cred, the sum of the Gigs (11.2.1), meets the comparison against `$value`). */
    public function streetCred(string $comparison, ?int $value): \Closure
    {
        return function (array $entered) use ($comparison, $value): float {
            /** @var list<int> $entered */
            $probability = 0.0;
            foreach ($this->dice->sum($entered) as $sum => $mass) {
                $probability += CyberpunkDiceLaw::compares($comparison, $sum, $value) ? $mass : 0.0;
            }

            return $probability;
        };
    }

    /**
     * P(for each requirement, at least `at_least` friendly Gigs meet it), jointly.
     *
     * @param list<array<string, mixed>> $requirements
     */
    public function requirements(array $requirements): \Closure
    {
        return function (array $entered) use ($requirements): float {
            /** @var list<int> $entered */
            return $this->dice->atLeast($entered, $requirements);
        };
    }

    /** P(two friendly Gigs share a value: a value-pair, 6.6). */
    public function valuePair(): \Closure
    {
        return function (array $entered): float {
            /** @var list<int> $entered */
            return $this->dice->pairs($entered)['pair'];
        };
    }

    /** P(at least `$count` friendly Gigs with different values). */
    public function differentValues(int $count): \Closure
    {
        return function (array $entered) use ($count): float {
            /** @var list<int> $entered */
            $probability = 0.0;
            foreach ($this->dice->pairs($entered)['distinct'] as $distinct => $mass) {
                $probability += $distinct >= $count ? $mass : 0.0;
            }

            return $probability;
        };
    }

    /**
     * P(the Gig rolled in this turn meets the requirement — its die, its state, its value), 0 when none is rolled in:
     * the Gig a pronoun designates after « When you roll … a Gig » (cyberpunk E2/2.8).
     *
     * @param array<string, mixed> $requirement
     */
    public function rolledInMeets(array $requirement): \Closure
    {
        return static function (array $entered, ?int $rolledIn) use ($requirement): float {
            if (null === $rolledIn) {
                return 0.0;
            }
            $hits = array_filter(
                range(1, $rolledIn),
                static fn (int $value): bool => CyberpunkDiceLaw::meets($requirement, $rolledIn, $value),
            );

            return \count($hits) / $rolledIn;
        };
    }

    /**
     * P(the Gig rolled in this turn shows its min or its max, 6.3.1, 6.3.2): 2 / N, 0 when none is rolled in.
     *
     * @param list<string> $states
     */
    public function rolledIn(array $states): \Closure
    {
        return static function (array $entered, ?int $rolledIn) use ($states): float {
            if (null === $rolledIn) {
                return 0.0;
            }
            $hits = array_filter(
                range(1, $rolledIn),
                static fn (int $value): bool => \in_array('min', $states, true) && 1 === $value
                    || \in_array('max', $states, true) && $rolledIn === $value,
            );

            return \count($hits) / $rolledIn;
        };
    }
}
