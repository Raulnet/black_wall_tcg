<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Deck\Analysis\Kpi;

use App\Core\Math\Hypergeometric;
use App\Plugin\CyberpunkTCG\Deck\Analysis\Kpi\CyberpunkCostWalk;
use PHPUnit\Framework\TestCase;

/**
 * The walk by cost class against the plain enumeration of every joint draw (`Hypergeometric::multivariateOutcomes()`),
 * each outcome scored by a subset sum written out — cyberpunk E5/2.5.
 */
final class CyberpunkCostWalkTest extends TestCase
{
    /** Cost 1: 3 copies, cost 2: 4, cost 5: 2, and 6 copies that fill nothing — 15 cards. */
    private const array CLASSES = [1 => 3, 2 => 4, 5 => 2];
    private const int INERT = 6;
    private const int MAX_COST = 13;

    public function testTheWalkIsTheEnumerationOfEveryJointDraw(): void
    {
        $population = array_sum(self::CLASSES) + self::INERT;
        $seen = (new CyberpunkCostWalk())->walk(self::CLASSES, $population, 12, self::MAX_COST);
        $groups = [...array_values(self::CLASSES), self::INERT];
        $costs = array_keys(self::CLASSES);
        $hypergeometric = new Hypergeometric();

        for ($drawn = 0; $drawn <= 12; ++$drawn) {
            $outcomes = $hypergeometric->multivariateOutcomes($groups, $drawn);
            for ($ceiling = 0; $ceiling <= self::MAX_COST; ++$ceiling) {
                $spend = 0.0;
                $top = 0.0;
                foreach ($outcomes as $outcome) {
                    $hand = [];
                    foreach ($costs as $index => $cost) {
                        array_push($hand, ...array_fill(0, $outcome['counts'][$index], $cost));
                    }
                    $spend += self::reaches($hand, $ceiling) ? $outcome['probability'] : 0.0;
                    $under = array_filter($hand, static fn (int $cost): bool => $cost <= $ceiling);
                    $top += $outcome['probability'] * ([] === $under ? 0 : max($under));
                }
                $label = \sprintf('%d seen, ceiling %d', $drawn, $ceiling);
                self::assertEqualsWithDelta($spend, $seen->spendAll($drawn, $ceiling), 1e-12, $label);
                self::assertEqualsWithDelta($top, $seen->curveTop($drawn, $ceiling), 1e-12, $label);
            }
        }
    }

    public function testMoreCardsSeenThanTheDeckHoldsReadTheWholeDeck(): void
    {
        $seen = (new CyberpunkCostWalk())->walk([2 => 3], 3, 16, self::MAX_COST);

        self::assertSame(1.0, $seen->spendAll(16, 6));
        self::assertSame(0.0, $seen->spendAll(16, 8));
        self::assertSame(2.0, $seen->curveTop(16, 13));
    }

    public function testACostClassOutsideTheCeilingsIsRefused(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        (new CyberpunkCostWalk())->walk([14 => 3], 40, 16, self::MAX_COST);
    }

    public function testACeilingAboveTheWalkIsRefused(): void
    {
        $seen = (new CyberpunkCostWalk())->walk([1 => 3], 40, 16, self::MAX_COST);

        $this->expectException(\InvalidArgumentException::class);
        $seen->spendAll(10, 14);
    }

    /** @param list<int> $hand */
    private static function reaches(array $hand, int $target): bool
    {
        $sums = [0 => true];
        foreach ($hand as $cost) {
            foreach (array_keys($sums) as $sum) {
                $sums[$sum + $cost] = true;
            }
        }

        return isset($sums[$target]);
    }
}
