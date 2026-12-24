<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Deck\Analysis\Kpi;

use App\Plugin\CyberpunkTCG\Deck\Analysis\CyberpunkDeckPopulation;
use App\Plugin\CyberpunkTCG\Deck\Analysis\Kpi\CyberpunkDrawKpi;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * The Draw family on two imported lists — cyberpunk E5/2.3. The values to find are those the survey measured
 * (`0.1-…md#familles-de-kpi`, its `## Mesures`), with its four decimals: P(at least one Unit in the 6), alone and
 * with the mulligan, and the turn the deck runs out.
 */
final class CyberpunkDrawKpiOnTheListsTest extends KernelTestCase
{
    /** @return iterable<string, array{string, int, int, float, float, int}> */
    public static function lists(): iterable
    {
        // name, main deck, Units, P(≥ 1 Unit in the 6), with the mulligan, the losing turn
        yield 'gig_control_ggy' => ['gig control GGY', 40, 15, 0.9539, 0.9979, 35];
        yield 'ideal_blue_mono_bbb' => ['IDEAL BLUE MONO BBB', 44, 19, 0.9749, 0.9994, 39];
    }

    #[DataProvider('lists')]
    public function testTheSurveyValuesAreFound(
        string $name,
        int $size,
        int $units,
        float $opening,
        float $withMulligan,
        int $losingTurn,
    ): void {
        $payloads = (new CyberpunkDrawKpi())->payloads($this->population($name));

        self::assertSame($size, $payloads['opening_hand']['population']);
        self::assertSame($units, $payloads['opening_hand']['by_type']['Unit']['copies']);
        self::assertEqualsWithDelta($opening, $payloads['opening_hand']['by_type']['Unit']['probability'], 0.00005);
        self::assertEqualsWithDelta(
            $withMulligan,
            $payloads['mulligan_gain']['by_type']['Unit']['with_mulligan'],
            0.00005,
        );
        self::assertSame($losingTurn, $payloads['deck_exhaustion']['losing_turn']);
        self::assertSame($size, array_sum(array_column($payloads['redundancy']['by_copies'], 'copies')));
    }

    public function testThePayloadsEncodeAsJson(): void
    {
        $payloads = (new CyberpunkDrawKpi())->payloads($this->population('gig control GGY'));
        $decoded = json_decode(json_encode($payloads, \JSON_THROW_ON_ERROR), true, 512, \JSON_THROW_ON_ERROR);

        self::assertIsArray($decoded);
        self::assertSame(array_keys($payloads), array_keys($decoded));
        self::assertSame(['Gear', 'Program', 'Unit'], array_keys($payloads['opening_hand']['by_type']));
    }

    /**
     * `seen_by_turn` of gig control GGY (40 cards) on turn 5, the middle of the horizon: 6 + 5 = 11 cards seen by
     * either seat. One copy: 11 / 40 = 0.275; two: 1 − C(38, 11) / C(40, 11) = 1 − (29 · 28) / (40 · 39) = 1 − 812 / 1
     * 560; three: 1 − (29 · 28 · 27) / (40 · 39 · 38) = 1 − 21 924 / 59 280.
     */
    public function testGigControlSeenByTurnFive(): void
    {
        $seen = (new CyberpunkDrawKpi())->seenByTurn($this->population('gig control GGY'))['by_copies'];

        foreach (['first', 'second'] as $seat) {
            self::assertEqualsWithDelta(11 / 40, $seen[1]['by_seat'][$seat]['by_turn'][5], 0.000001);
            self::assertEqualsWithDelta(1 - 812 / 1560, $seen[2]['by_seat'][$seat]['by_turn'][5], 0.000001);
            self::assertEqualsWithDelta(1 - 21924 / 59280, $seen[3]['by_seat'][$seat]['by_turn'][5], 0.000001);
        }
    }

    private function population(string $name): CyberpunkDeckPopulation
    {
        self::bootKernel();
        $population = PopulationOf::imported(static::getContainer(), $name);
        if (null === $population) {
            self::markTestSkipped(\sprintf('The deck « %s » is not in the test database (make db-test).', $name));
        }

        return $population;
    }
}
