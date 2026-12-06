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
        yield 'relic_smasher' => ['Relic Smasher', 42, 24, [0.9988, 0.9932, 0.9778, 0.9472, 0.8969, 0.8256]];
        yield 'gig_control' => ['gig control', 40, 25, [0.9997, 0.9978, 0.9923, 0.9801, 0.9577, 0.9220]];
        yield 'hanako_control' => ['Hanako Control', 40, 29, [1.0, 0.9999, 0.9995, 0.9985, 0.9963, 0.9922]];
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
}
