<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Deck\Analysis\Kpi;

use App\Plugin\CyberpunkTCG\Deck\Analysis\Kpi\CyberpunkDiceLaw;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The exact dice laws of the Gig family — cyberpunk E5/2.8. Every value is checked against a brute-force enumeration
 * of every outcome of the dice, written here without the law's dynamic programming.
 */
final class CyberpunkDiceLawTest extends TestCase
{
    /** @return iterable<string, array{list<int>}> */
    public static function dice(): iterable
    {
        yield 'd4' => [[4]];
        yield 'd4 d6' => [[4, 6]];
        yield 'd12 d10 d8' => [[12, 10, 8]];
        yield 'd4 d6 d8 d10' => [[4, 6, 8, 10]];
    }

    /** @param list<int> $faces */
    #[DataProvider('dice')]
    public function testTheSumIsTheEnumeration(array $faces): void
    {
        $expected = [];
        foreach (self::outcomes($faces) as $outcome) {
            $expected[array_sum($outcome)] = ($expected[array_sum($outcome)] ?? 0.0) + 1.0 / self::outcomeCount($faces);
        }
        ksort($expected);

        $law = (new CyberpunkDiceLaw())->sum($faces);
        self::assertSame(array_keys($expected), array_keys($law));
        foreach ($expected as $sum => $probability) {
            self::assertEqualsWithDelta($probability, $law[$sum], 1e-12);
        }
    }

    /** @param list<int> $faces */
    #[DataProvider('dice')]
    public function testPairsAndDistinctValuesAreTheEnumeration(array $faces): void
    {
        $pair = 0.0;
        $atLeastThree = 0.0;
        foreach (self::outcomes($faces) as $outcome) {
            $distinct = \count(array_unique($outcome));
            $pair += $distinct < \count($outcome) ? 1.0 / self::outcomeCount($faces) : 0.0;
            $atLeastThree += $distinct >= 3 ? 1.0 / self::outcomeCount($faces) : 0.0;
        }

        $law = (new CyberpunkDiceLaw())->pairs($faces);
        self::assertEqualsWithDelta($pair, $law['pair'], 1e-12);
        $three = array_sum(array_filter($law['distinct'], static fn (int $d): bool => $d >= 3, \ARRAY_FILTER_USE_KEY));
        self::assertEqualsWithDelta($atLeastThree, $three, 1e-12);
    }

    /** @param list<int> $faces */
    #[DataProvider('dice')]
    public function testJointRequirementsAreTheEnumeration(array $faces): void
    {
        $requirements = [
            ['at_least' => 1, 'comparison' => 'even'],
            ['at_least' => 1, 'states' => ['min']],
            ['at_least' => 2, 'comparison' => 'ge', 'value' => 3],
        ];
        $expected = 0.0;
        foreach (self::outcomes($faces) as $outcome) {
            $met = true;
            foreach ($requirements as $requirement) {
                $hits = 0;
                foreach ($outcome as $index => $value) {
                    $hits += CyberpunkDiceLaw::meets($requirement, $faces[$index], $value) ? 1 : 0;
                }
                $met = $met && $hits >= $requirement['at_least'];
            }
            $expected += $met ? 1.0 / self::outcomeCount($faces) : 0.0;
        }

        self::assertEqualsWithDelta($expected, (new CyberpunkDiceLaw())->atLeast($faces, $requirements), 1e-12);
    }

    public function testARequirementReadsTheDieMinMaxAndItsKind(): void
    {
        self::assertTrue(CyberpunkDiceLaw::meets(['states' => ['min']], 20, 1));
        self::assertTrue(CyberpunkDiceLaw::meets(['states' => ['max']], 12, 12));
        self::assertFalse(CyberpunkDiceLaw::meets(['states' => ['max']], 12, 11));
        self::assertTrue(CyberpunkDiceLaw::meets(['dice' => ['d4'], 'states' => ['min']], 4, 1));
        self::assertFalse(CyberpunkDiceLaw::meets(['dice' => ['d4'], 'states' => ['min']], 6, 1));
        self::assertTrue(CyberpunkDiceLaw::meets(['comparison' => 'ge', 'value' => 8], 10, 8));
        self::assertFalse(CyberpunkDiceLaw::meets(['comparison' => 'odd'], 10, 8));
        self::assertTrue(CyberpunkDiceLaw::compares('lt', 19, 20));
        self::assertFalse(CyberpunkDiceLaw::compares('lt', 20, 20));
    }

    /**
     * @param list<int> $faces
     *
     * @return list<list<int>>
     */
    private static function outcomes(array $faces): array
    {
        $outcomes = [[]];
        foreach ($faces as $n) {
            $next = [];
            foreach ($outcomes as $outcome) {
                foreach (range(1, $n) as $value) {
                    $next[] = [...$outcome, $value];
                }
            }
            $outcomes = $next;
        }

        return $outcomes;
    }

    /** @param list<int> $faces */
    private static function outcomeCount(array $faces): int
    {
        return (int) array_product($faces);
    }
}
