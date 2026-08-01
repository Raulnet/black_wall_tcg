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
}
