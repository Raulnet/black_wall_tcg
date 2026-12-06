<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Deck\Analysis\Kpi;

use App\Plugin\CyberpunkTCG\Deck\Analysis\CyberpunkDeckPopulation;
use App\Plugin\CyberpunkTCG\Deck\Analysis\Kpi\CyberpunkDrawKpi;
use App\Tests\Plugin\CyberpunkTCG\Deck\TrackedCorpus;
use PHPUnit\Framework\TestCase;

/**
 * The Draw family on a main deck built by hand — cyberpunk E5/2.3. The deck: 40 cards, 15 lines.
 *
 * | lines | copies each | type |
 * |---|---|---|
 * | 1 | 1 | Unit |
 * | 1 | 3 | Unit |
 * | 11 | 3 | Program |
 * | 1 | 2 | Gear |
 * | 1 | 1 | Gear |
 *
 * Units 4, Programs 33, Gears 3. Every value below is 1 − C(40 − K, n) / C(40, n), worked out beside it.
 */
final class CyberpunkDrawKpiTest extends TestCase
{
    public function testThePayloadsAreTheFiveKpisInAStableOrder(): void
    {
        $payloads = (new CyberpunkDrawKpi())->payloads(self::deck());

        self::assertSame(
            ['opening_hand', 'mulligan_gain', 'seen_by_turn', 'redundancy', 'deck_exhaustion'],
            array_keys($payloads),
        );
        self::assertSame(['rules', 'population', 'drawn', 'by_type'], array_keys($payloads['opening_hand']));
        self::assertSame(['rules', 'population', 'drawn', 'by_type'], array_keys($payloads['mulligan_gain']));
        self::assertSame(['rules', 'assumptions', 'population', 'by_copies'], array_keys($payloads['seen_by_turn']));
        self::assertSame(['rules', 'cards', 'copies', 'by_copies'], array_keys($payloads['redundancy']));
        self::assertSame(
            ['rules', 'assumptions', 'population', 'last_draw_turn', 'losing_turn'],
            array_keys($payloads['deck_exhaustion']),
        );
        self::assertSame($payloads, (new CyberpunkDrawKpi())->payloads(self::deck()), 'pure and deterministic');
        self::assertSame(
            json_encode($payloads, \JSON_THROW_ON_ERROR),
            json_encode((new CyberpunkDrawKpi())->payloads(self::deck()), \JSON_THROW_ON_ERROR),
        );
    }

    public function testTheOpeningHandIsPerTypeInTheOrderOfTheTypeNames(): void
    {
        $opening = (new CyberpunkDrawKpi())->openingHand(self::deck());

        self::assertSame(['7.9.1'], $opening['rules']);
        self::assertSame(40, $opening['population']);
        self::assertSame(6, $opening['drawn']);
        self::assertSame([
            // 1 − C(37, 6) / C(40, 6) = 1 − 2 324 784 / 3 838 380
            'Gear' => ['copies' => 3, 'probability' => 0.394332],
            // 1 − C(7, 6) / C(40, 6) = 1 − 7 / 3 838 380
            'Program' => ['copies' => 33, 'probability' => 0.999998],
            // 1 − C(36, 6) / C(40, 6) = 1 − 1 947 792 / 3 838 380
            'Unit' => ['copies' => 4, 'probability' => 0.492548],
        ], $opening['by_type']);
    }

    public function testTheMulliganIsASecondIndependentDrawOfSix(): void
    {
        $mulligan = (new CyberpunkDrawKpi())->mulliganGain(self::deck());

        self::assertSame(['7.9.1', '7.9.2', '7.9.3', '7.9.3.3'], $mulligan['rules']);
        // p = 0.4925483…, 1 − (1 − p)² = 0.7424925…, the gain is the difference before rounding
        self::assertSame(
            ['copies' => 4, 'opening' => 0.492548, 'with_mulligan' => 0.742493, 'gain' => 0.249944],
            $mulligan['by_type']['Unit'],
        );
        self::assertSame(1.0, $mulligan['by_type']['Program']['with_mulligan']);
    }

    public function testSeenByTurnCountsSixPlusTCardsForBothSeats(): void
    {
        $seen = (new CyberpunkDrawKpi())->seenByTurn(self::deck());

        self::assertSame(['7.9.1', '8.6.4'], $seen['rules']);
        self::assertSame(['adr-0593'], $seen['assumptions']);
        self::assertSame([1, 2, 3], array_keys($seen['by_copies']));
        foreach (['first', 'second'] as $seat) {
            $one = $seen['by_copies'][1]['by_seat'][$seat]['by_turn'];
            self::assertSame(range(1, 10), array_keys($one));
            // one copy among 6 + T of 40: (6 + T) / 40
            self::assertSame(0.175, $one[1]);
            self::assertSame(0.4, $one[10]);
            // two copies, turn 1: 1 − C(38, 7) / C(40, 7) = 1 − (33 × 32) / (40 × 39)
            self::assertSame(0.323077, $seen['by_copies'][2]['by_seat'][$seat]['by_turn'][1]);
            self::assertSame(0.646154, $seen['by_copies'][2]['by_seat'][$seat]['by_turn'][10]);
            self::assertSame(0.447773, $seen['by_copies'][3]['by_seat'][$seat]['by_turn'][1]);
            self::assertSame(0.795142, $seen['by_copies'][3]['by_seat'][$seat]['by_turn'][10]);
        }
    }

    public function testRedundancyCountsTheCardsByTheirCopies(): void
    {
        $redundancy = (new CyberpunkDrawKpi())->redundancy(self::deck());

        self::assertSame(['7.3.3'], $redundancy['rules']);
        self::assertSame(15, $redundancy['cards']);
        self::assertSame(40, $redundancy['copies']);
        self::assertSame([
            1 => ['cards' => 2, 'copies' => 2],
            2 => ['cards' => 1, 'copies' => 2],
            3 => ['cards' => 12, 'copies' => 36],
        ], $redundancy['by_copies']);
    }

    public function testAnIllegalCountOfCopiesHasItsOwnKeyAndAMissingCountIsZero(): void
    {
        $redundancy = (new CyberpunkDrawKpi())->redundancy(PopulationOf::lines([[4, 'Unit', false], [1, 'Gear', true]]));

        self::assertSame([
            1 => ['cards' => 1, 'copies' => 1],
            2 => ['cards' => 0, 'copies' => 0],
            3 => ['cards' => 0, 'copies' => 0],
            4 => ['cards' => 1, 'copies' => 4],
        ], $redundancy['by_copies']);
    }

    public function testTheDeckRunsOutOnTurnNMinusFive(): void
    {
        $kpi = new CyberpunkDrawKpi();
        $forty = $kpi->deckExhaustion(self::deck());

        self::assertSame(['1.14', '1.14.1', '7.9.1', '8.6.4', '8.6.4.1'], $forty['rules']);
        self::assertSame(40, $forty['population']);
        self::assertSame(34, $forty['last_draw_turn']);
        self::assertSame(35, $forty['losing_turn']);

        $six = $kpi->deckExhaustion(PopulationOf::lines([[3, 'Unit', false], [3, 'Gear', true]]));
        self::assertSame([0, 1], [$six['last_draw_turn'], $six['losing_turn']], 'six cards: the turn-1 draw loses');

        $five = $kpi->deckExhaustion(PopulationOf::lines([[3, 'Unit', false], [2, 'Gear', true]]));
        self::assertSame([0, 0], [$five['last_draw_turn'], $five['losing_turn']], 'the opening hand already fails');
    }

    public function testASmallDeckIsDrawnWhole(): void
    {
        $seen = (new CyberpunkDrawKpi())->seenByTurn(PopulationOf::lines([[3, 'Unit', false], [2, 'Gear', true]]));

        self::assertSame(1.0, $seen['by_copies'][1]['by_seat']['first']['by_turn'][1], 'five cards, all of them seen');
    }

    /**
     * Every rule the Draw payloads cite is read in the rulebook, the family's own with a fragment of its text; 7.9.1 and
     * 8.6.4 are the turn model's, read by `CyberpunkTurnModelTest`.
     */
    public function testEveryCitedRuleIsInTheRulebook(): void
    {
        $corpus = new TrackedCorpus();

        foreach ((new CyberpunkDrawKpi())->payloads(self::deck()) as $id => $payload) {
            foreach ($payload['rules'] as $number) {
                self::assertNotNull($corpus->rule($number), \sprintf('%s cites %s', $id, $number));
            }
        }
        self::assertStringContainsString('draw a card from an empty deck', (string) $corpus->rule('1.14'));
        self::assertStringContainsString('more cards than remain', (string) $corpus->rule('1.14.1'));
        self::assertStringContainsString('three (3) copies', (string) $corpus->rule('7.3.3'));
        self::assertStringContainsString('one (1) opportunity to mulligan', (string) $corpus->rule('7.9.2'));
        self::assertStringContainsString('use your mulligan', (string) $corpus->rule('7.9.3'));
        self::assertStringContainsString('new opening hand', (string) $corpus->rule('7.9.3.3'));
        self::assertStringContainsString('you lose immediately', (string) $corpus->rule('8.6.4.1'));
    }

    private static function deck(): CyberpunkDeckPopulation
    {
        return PopulationOf::lines([
            [1, 'Unit', false],
            [3, 'Unit', false],
            ...array_fill(0, 11, [3, 'Program', true]),
            [2, 'Gear', true],
            [1, 'Gear', true],
        ]);
    }
}
