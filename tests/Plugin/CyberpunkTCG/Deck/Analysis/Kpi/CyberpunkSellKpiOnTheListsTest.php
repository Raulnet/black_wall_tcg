<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Deck\Analysis\Kpi;

use App\Plugin\CyberpunkTCG\Deck\Analysis\Kpi\CyberpunkSellKpi;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * The Sell family on three imported lists — cyberpunk E5/2.4. The values to find are those the survey measured by its
 * exact recurrence (`0.1-…md#familles-de-kpi`, its `## Mesures`): P(selling on every turn 1 to T), T = 1 to 6, with
 * its four decimals, for both seats.
 */
final class CyberpunkSellKpiOnTheListsTest extends KernelTestCase
{
    /** @return iterable<string, array{string, int, int, list<float>}> */
    public static function lists(): iterable
    {
        yield 'relic_smasher_yyy' => ['Relic Smasher YYY', 42, 24, [0.9988, 0.9932, 0.9778, 0.9472, 0.8969, 0.8256]];
        yield 'gig_control_ggy' => ['gig control GGY', 40, 25, [0.9997, 0.9978, 0.9923, 0.9801, 0.9577, 0.9220]];
        yield 'hanako_control_bbg' => ['Hanako Control BBG', 40, 29, [1.0, 0.9999, 0.9995, 0.9985, 0.9963, 0.9922]];
    }

    /** @param list<float> $curve */
    #[DataProvider('lists')]
    public function testTheSurveyCurveIsFound(string $name, int $size, int $sellTag, array $curve): void
    {
        self::bootKernel();
        $population = PopulationOf::imported(static::getContainer(), $name);
        if (null === $population) {
            self::markTestSkipped(\sprintf('The deck « %s » is not in the test database (make db-test).', $name));
        }

        $payload = (new CyberpunkSellKpi())->payloads($population)['eddies_on_curve'];

        self::assertSame($size, $payload['population']);
        self::assertSame($sellTag, $payload['sell_tag_copies']);
        foreach (['first', 'second'] as $seat) {
            foreach ($curve as $index => $expected) {
                self::assertEqualsWithDelta(
                    $expected,
                    $payload['by_seat'][$seat]['by_turn'][$index + 1],
                    0.00005,
                    \sprintf('%s, %s, turn %d', $name, $seat, $index + 1),
                );
            }
        }
    }

    /**
     * gig control GGY prints 25 Sell Tag copies in its 40 cards (its Gears and Programs).
     *
     * - `sell_supply`: P(a Sell Tag card among the cards seen) = 1 − C(15, n) / C(40, n): the opening hand (n = 6)
     *   1 − 5 005 / 3 838 380 = 0.998696, turn 1 (n = 7) 1 − 6 435 / 18 643 560 = 0.999655;
     * - `eddies_on_curve`, turns 7 to 10: P(at least t Sell Tag cards among the 6 + t seen, for every t ≤ T). Counted
     *   over the positions of the 25 Sell Tag copies in the shuffle — the paths of the first 6 + T cards that keep at
     *   least t of them at each 6 + t, each weighted by the C(34 − T, 25 − k) ways to place the k it leaves after —
     *   over C(40, 25): 3 940 245 / 4 523 768 = 0.871010, 2 729 065 / 3 392 826 = 0.804363, 2 310 695 / 3 193 248 =
     *   0.723619, 126 155 / 199 578 = 0.632109 (fractions reduced). Both seats see 6 + T cards on turn T.
     */
    public function testGigControlSellSupplyAndTheEndOfItsCurve(): void
    {
        self::bootKernel();
        $population = PopulationOf::imported(static::getContainer(), 'gig control GGY');
        if (null === $population) {
            self::markTestSkipped('The deck « gig control GGY » is not in the test database (make db-test).');
        }
        $payloads = (new CyberpunkSellKpi())->payloads($population);
        $supply = $payloads['sell_supply'];

        self::assertSame(25, $supply['sell_tag_copies']);
        self::assertEqualsWithDelta(1 - 5005 / 3838380, $supply['opening'], 0.000001);
        self::assertEqualsWithDelta(1 - 6435 / 18643560, $supply['by_seat']['first']['by_turn'][1], 0.000001);
        $curve = [7 => 3940245 / 4523768, 8 => 2729065 / 3392826, 9 => 2310695 / 3193248, 10 => 126155 / 199578];
        foreach (['first', 'second'] as $seat) {
            foreach ($curve as $turn => $expected) {
                self::assertEqualsWithDelta(
                    $expected,
                    $payloads['eddies_on_curve']['by_seat'][$seat]['by_turn'][$turn],
                    0.000001,
                    \sprintf('%s, turn %d', $seat, $turn),
                );
            }
        }
    }
}
