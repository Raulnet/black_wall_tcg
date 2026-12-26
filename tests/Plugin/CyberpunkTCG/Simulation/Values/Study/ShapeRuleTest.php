<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Simulation\Values\Study;

use App\Plugin\CyberpunkTCG\Simulation\Values\Study\ShapeRule;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Cyberpunk E16/5.2 — the proposed rule, on curves worked out by hand: four turns, two for the start, two for the end.
 */
final class ShapeRuleTest extends TestCase
{
    private const array TURNS = [1, 2, 3, 4];

    /** @param list<int> $means */
    #[DataProvider('shapes')]
    public function test_a_shape_is_named_only_once_out_of_its_margin(array $means, float $margin, string $name): void
    {
        $shape = ShapeRule::read(['deck' => self::curve($means, $margin)], 'deck', self::TURNS, false);

        self::assertSame($name, $shape['name']);
    }

    /** @return iterable<string, array{list<int>, float, string}> */
    public static function shapes(): iterable
    {
        // Start 120, end 100: −20, against twice the margin of a point.
        yield 'falls out of its margin' => [[120, 120, 100, 100], 9.9, ShapeRule::AGGRO];
        yield 'rises out of its margin' => [[100, 100, 120, 120], 9.9, ShapeRule::LATE];
        // The same fall, exactly at its margin: nothing is said, and the level, +10, does not leave 10 either.
        yield 'falls by its margin' => [[120, 120, 100, 100], 10.0, ShapeRule::MIDRANGE];
        yield 'flat and high' => [[120, 120, 120, 120], 10.0, ShapeRule::CONTROL];
        yield 'flat and low' => [[80, 80, 80, 80], 10.0, ShapeRule::BELOW];
        yield 'flat and at the reference' => [[100, 100, 100, 100], 10.0, ShapeRule::MIDRANGE];
    }

    /**
     * Class of two. Turn by turn the class is worth 100, 110, 120, 130 and « deck » stands at +10, +10, 0, 0: the rise
     * of both is gone, a fall of 10 is left. Margin of a gap: own 2 × ½ + other 4 × ½ = 3, so 6 for the change.
     */
    public function test_against_the_class_the_common_rise_disappears_and_both_margins_count(): void
    {
        $curves = [
            'deck' => self::curve([110, 120, 120, 130], 2.0),
            'other' => self::curve([90, 100, 120, 130], 4.0),
        ];

        $shape = ShapeRule::read($curves, 'deck', self::TURNS, true);

        self::assertEqualsWithDelta([10, 0, -10, 6, 5, 3], [
            $shape['start'], $shape['end'], $shape['change'], $shape['changeMargin'], $shape['level'],
            $shape['levelMargin'],
        ], 1e-9);
        self::assertSame(ShapeRule::AGGRO, $shape['name']);
        self::assertSame(ShapeRule::LATE, ShapeRule::read($curves, 'deck', self::TURNS, false)['name']);
    }

    /** A change of 5 in a margin of 10 needs the margin halved: four times the seeds. */
    public function test_the_seeds_a_change_would_need(): void
    {
        $shape = ShapeRule::read(['deck' => self::curve([100, 100, 105, 105], 5.0)], 'deck', self::TURNS, false);

        self::assertSame(1200, ShapeRule::seedsNeeded($shape, 300));

        $out = ShapeRule::read(['deck' => self::curve([100, 100, 120, 120], 5.0)], 'deck', self::TURNS, false);

        self::assertNull(ShapeRule::seedsNeeded($out, 300));
    }

    /**
     * @param list<int> $means
     *
     * @return array<int, array{mean: float, margin: float}>
     */
    private static function curve(array $means, float $margin): array
    {
        return array_combine(self::TURNS, array_map(
            static fn (int $mean): array => ['mean' => (float) $mean, 'margin' => $margin],
            $means,
        ));
    }
}
