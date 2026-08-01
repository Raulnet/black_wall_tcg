<?php

declare(strict_types=1);

namespace App\Tests\Core\Math;

use App\Core\Math\Hypergeometric;
use PHPUnit\Framework\TestCase;

/**
 * Every KPI of the deck analysis reduces to these four primitives, so an error here is
 * silent everywhere else: the numbers would still look plausible. The assertions below
 * are therefore pinned on values that can be checked by hand.
 */
final class HypergeometricTest extends TestCase
{
    private Hypergeometric $hypergeometric;

    protected function setUp(): void
    {
        $this->hypergeometric = new Hypergeometric();
    }

    public function test_it_computes_a_binomial_coefficient(): void
    {
        self::assertSame(1.0, $this->hypergeometric->binomial(40, 0));
        self::assertSame(40.0, $this->hypergeometric->binomial(40, 1));
        self::assertEqualsWithDelta(91390.0, $this->hypergeometric->binomial(40, 4), 1e-6);
        self::assertSame(0.0, $this->hypergeometric->binomial(4, 5));
    }

    /**
     * The reference case: a 40-card Riftbound main deck, 3 copies of a card, the 4-card
     * opening hand of rule 116. C(37, 4) / C(40, 4) = 66045 / 91390, so ~27.73 %.
     */
    public function test_it_computes_the_reference_opening_hand_probability(): void
    {
        self::assertEqualsWithDelta(0.2773, $this->hypergeometric->atLeastOne(40, 3, 4), 0.0001);
    }

    public function test_none_and_at_least_one_are_complements(): void
    {
        $none = $this->hypergeometric->none(40, 3, 4);
        $atLeastOne = $this->hypergeometric->atLeastOne(40, 3, 4);

        self::assertEqualsWithDelta(1.0, $none + $atLeastOne, 1e-9);
    }

    public function test_a_card_absent_from_the_deck_is_never_drawn(): void
    {
        self::assertSame(1.0, $this->hypergeometric->none(40, 0, 4));
        self::assertSame(0.0, $this->hypergeometric->atLeastOne(40, 0, 4));
    }

    public function test_the_whole_deck_in_hand_always_holds_every_copy(): void
    {
        self::assertEqualsWithDelta(1.0, $this->hypergeometric->atLeastOne(40, 3, 40), 1e-9);
        self::assertEqualsWithDelta(1.0, $this->hypergeometric->atLeast(40, 3, 40, 3), 1e-9);
    }

    /**
     * Drawing more cards than the deck holds is a legal question to ask (turn 6 of a
     * 3-rune pile), and must clamp rather than return a negative binomial.
     */
    public function test_it_clamps_a_draw_larger_than_the_population(): void
    {
        self::assertEqualsWithDelta(1.0, $this->hypergeometric->atLeastOne(12, 6, 20), 1e-9);
    }

    public function test_the_probability_mass_function_sums_to_one(): void
    {
        $total = 0.0;
        for ($observed = 0; $observed <= 3; ++$observed) {
            $total += $this->hypergeometric->exactly(40, 3, 4, $observed);
        }

        self::assertEqualsWithDelta(1.0, $total, 1e-9);
    }

    public function test_exactly_matches_a_hand_computation(): void
    {
        // C(3,1) * C(37,3) / C(40,4) = 3 * 7770 / 91390.
        self::assertEqualsWithDelta(0.255061, $this->hypergeometric->exactly(40, 3, 4, 1), 1e-6);
        self::assertSame(0.0, $this->hypergeometric->exactly(40, 3, 4, 4));
    }

    public function test_at_least_is_the_tail_of_the_mass_function(): void
    {
        $tail = $this->hypergeometric->exactly(40, 3, 4, 2) + $this->hypergeometric->exactly(40, 3, 4, 3);

        self::assertEqualsWithDelta($tail, $this->hypergeometric->atLeast(40, 3, 4, 2), 1e-9);
        self::assertSame(1.0, $this->hypergeometric->atLeast(40, 3, 4, 0));
    }

    /**
     * The reference rune case: a 12-card rune deck split 6 fury / 6 chaos, 2 runes
     * channelled on turn 1 (rule 315.3.b). Three splits are reachable, and each is a
     * product of binomials over C(12, 2) = 66:
     *   (2, 0) → C(6,2)·C(6,0)/66 = 15/66
     *   (1, 1) → C(6,1)·C(6,1)/66 = 36/66
     *   (0, 2) → C(6,0)·C(6,2)/66 = 15/66
     */
    public function test_it_enumerates_the_joint_splits_of_a_two_group_population(): void
    {
        $outcomes = $this->hypergeometric->multivariateOutcomes([6, 6], 2);

        self::assertCount(3, $outcomes);
        self::assertSame([0, 2], $outcomes[0]['counts']);
        self::assertEqualsWithDelta(15 / 66, $outcomes[0]['probability'], 1e-9);
        self::assertSame([1, 1], $outcomes[1]['counts']);
        self::assertEqualsWithDelta(36 / 66, $outcomes[1]['probability'], 1e-9);
        self::assertSame([2, 0], $outcomes[2]['counts']);
        self::assertEqualsWithDelta(15 / 66, $outcomes[2]['probability'], 1e-9);
    }

    /**
     * The joint law must agree with the one-group law it generalises: summing the splits
     * where the first group contributes at least one is `atLeast(..., 1)` on that group.
     * If these ever disagree, the joint enumeration is what the playability KPI is wrong
     * about, not the marginal.
     */
    public function test_the_joint_law_agrees_with_the_marginal_it_generalises(): void
    {
        $total = 0.0;
        $withFury = 0.0;
        foreach ($this->hypergeometric->multivariateOutcomes([6, 6], 4) as $outcome) {
            $total += $outcome['probability'];
            if ($outcome['counts'][0] >= 1) {
                $withFury += $outcome['probability'];
            }
        }

        self::assertEqualsWithDelta(1.0, $total, 1e-9);
        self::assertEqualsWithDelta($this->hypergeometric->atLeast(12, 6, 4, 1), $withFury, 1e-9);
    }

    /**
     * Three groups, and a draw that cannot be absorbed by the last one alone: the walk
     * must not emit a split asking a group for more than it holds, nor miss one.
     */
    public function test_it_enumerates_three_groups_without_exceeding_their_sizes(): void
    {
        $outcomes = $this->hypergeometric->multivariateOutcomes([2, 2, 2], 5);

        self::assertCount(3, $outcomes, 'Only the splits with one group short of a full pair fit.');

        $total = 0.0;
        foreach ($outcomes as $outcome) {
            self::assertSame(5, array_sum($outcome['counts']));
            foreach ($outcome['counts'] as $index => $count) {
                self::assertLessThanOrEqual([2, 2, 2][$index], $count);
            }
            $total += $outcome['probability'];
        }

        self::assertEqualsWithDelta(1.0, $total, 1e-9);
    }

    /** Drawing the whole population leaves exactly one split: every group, entirely. */
    public function test_drawing_everything_leaves_a_single_split(): void
    {
        $outcomes = $this->hypergeometric->multivariateOutcomes([6, 6], 12);

        self::assertCount(1, $outcomes);
        self::assertSame([6, 6], $outcomes[0]['counts']);
        self::assertEqualsWithDelta(1.0, $outcomes[0]['probability'], 1e-9);
    }
}
