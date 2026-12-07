<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Deck\Analysis\Drawing;

use App\Plugin\CyberpunkTCG\Deck\Analysis\Drawing\CyberpunkFigures;
use App\Plugin\CyberpunkTCG\Deck\Analysis\Drawing\CyberpunkGauges;
use App\Plugin\CyberpunkTCG\Deck\Analysis\Drawing\CyberpunkServedAnalysis;
use PHPUnit\Framework\TestCase;

/**
 * The corpus gauge of cyberpunk E6/3.2: no served position, no gauge (ADR 0642); a flat corpus is « all N » before
 * anything else (ADR 0640); the two marks are placed in percent of the served range, « outside » is the served flag.
 */
final class CyberpunkGaugesTest extends TestCase
{
    public function test_no_position_no_value_no_denominator_draw_no_gauge(): void
    {
        $gauges = new CyberpunkGauges();

        self::assertNull($gauges->fromPosition(null));
        self::assertNull($gauges->fromPosition(self::position(['value' => null])));
        self::assertNull($gauges->fromPosition(self::position(['of' => 0])));
    }

    public function test_a_flat_corpus_is_all_n_even_when_the_value_is_served_outside(): void
    {
        $gauge = (new CyberpunkGauges())->fromPosition(self::position([
            'value' => 6.5, 'atOrBelow' => 0, 'outsideRange' => true,
            'min' => 6.500000000000001, 'median' => 6.500000000000001, 'max' => 6.500000000000001,
        ]));

        self::assertNotNull($gauge);
        self::assertTrue($gauge['flat']);
        self::assertFalse($gauge['outside']);
        self::assertSame('all 8', $gauge['text']);
    }

    public function test_a_value_is_placed_between_the_served_bounds(): void
    {
        $gauge = (new CyberpunkGauges())->fromPosition(self::position([
            'value' => 15.0, 'atOrBelow' => 3, 'min' => 14.0, 'median' => 16.0, 'max' => 23.0,
        ]));

        self::assertNotNull($gauge);
        self::assertSame('3/8', $gauge['text']);
        self::assertSame(11.1, $gauge['at']);
        self::assertSame(22.2, $gauge['median']);
        self::assertSame('3 of 8 lists at or below · min 14 · median 16 · max 23', $gauge['title']);
    }

    public function test_outside_is_the_served_flag_and_sets_the_diamond_beyond_the_end(): void
    {
        $gauge = (new CyberpunkGauges())->fromPosition(self::position([
            'value' => 5.0, 'atOrBelow' => 0, 'outsideRange' => true, 'min' => 5.4, 'median' => 5.5, 'max' => 5.9,
        ]));

        self::assertNotNull($gauge);
        self::assertTrue($gauge['outside']);
        self::assertSame('outside', $gauge['text']);
        self::assertSame(-8.0, $gauge['at']);
    }

    public function test_a_probability_is_written_as_a_percentage_in_the_title(): void
    {
        $served = new CyberpunkServedAnalysis(['kpis' => [[
            'id' => 'opening_hand',
            'payload' => [],
            'positions' => [['keys' => ['by_type', 'Unit', 'probability']] + self::position([
                'value' => 0.876245, 'atOrBelow' => 1, 'min' => 0.876245, 'median' => 0.953861, 'max' => 0.974912,
            ])],
        ]]]);

        $keys = ['by_type', 'Unit', 'probability'];
        $gauge = (new CyberpunkGauges())->of($served, 'opening_hand', $keys, CyberpunkFigures::PERCENT);

        self::assertNotNull($gauge);
        self::assertSame('1 of 8 lists at or below · min 87.6% · median 95.4% · max 97.5%', $gauge['title']);
    }

    /**
     * @param array<string, mixed> $override
     *
     * @return array<string, mixed>
     */
    private static function position(array $override): array
    {
        return $override + [
            'value' => 1.0, 'atOrBelow' => 8, 'of' => 8, 'undefined' => 0, 'outsideRange' => false,
            'min' => 0.0, 'median' => 1.0, 'max' => 2.0,
        ];
    }
}
