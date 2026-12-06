<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Deck\Analysis\Kpi;

use App\Core\Math\Hypergeometric;
use App\Plugin\CyberpunkTCG\Deck\Analysis\CyberpunkDeckPopulation;
use App\Plugin\CyberpunkTCG\Deck\Analysis\CyberpunkPopulationCard;
use App\Plugin\CyberpunkTCG\Deck\Analysis\Kpi\CyberpunkCostKpi;
use App\Plugin\CyberpunkTCG\Deck\Analysis\Kpi\CyberpunkKpiTable;
use App\Tests\Plugin\CyberpunkTCG\Deck\TrackedCorpus;
use PHPUnit\Framework\TestCase;

/**
 * The €$ and cost family on decks built by hand — cyberpunk E5/2.5. The ceilings are those of `game-model.md#budget`:
 * first seat 2, 5, 6… 13, second seat 4, 5, 6… 13; 6 + T cards are seen on turn T.
 */
final class CyberpunkCostKpiTest extends TestCase
{
    private const array FIRST = [1 => 2, 2 => 5, 3 => 6, 4 => 7, 5 => 8, 6 => 9, 7 => 10, 8 => 11, 9 => 12, 10 => 13];
    private const array SECOND = [1 => 4, 2 => 5, 3 => 6, 4 => 7, 5 => 8, 6 => 9, 7 => 10, 8 => 11, 9 => 12, 10 => 13];

    public function testThePayloadsAndTheirKeysAreStable(): void
    {
        $payloads = (new CyberpunkCostKpi())->payloads(self::deck([null, 5, 9], [[40, 2]]));

        self::assertSame(['budget_by_turn', 'cost_curve', 'playability'], array_keys($payloads));
        self::assertSame(
            ['rules', 'assumptions', 'legends_kept', 'legend_gone'],
            array_keys($payloads['budget_by_turn']),
        );
        self::assertSame(['adr-0580', 'adr-0581', 'adr-0582', 'adr-0583'], $payloads['budget_by_turn']['assumptions']);
        self::assertContains('4.5.3', $payloads['budget_by_turn']['rules']);
        self::assertSame(
            ['rules', 'assumptions', 'modified_costs_applied', 'main_size', 'by_cost', 'without_cost', 'average_cost'],
            array_keys($payloads['cost_curve']),
        );
        self::assertSame(
            ['rules', 'assumptions', 'reading', 'modified_costs_applied', 'population', 'spend_all', 'curve_top'],
            array_keys($payloads['playability']),
        );
        self::assertSame('cards_seen', $payloads['playability']['reading']);
        self::assertFalse($payloads['playability']['modified_costs_applied']);
        self::assertFalse($payloads['cost_curve']['modified_costs_applied']);
        $json = (string) json_encode($payloads, \JSON_PRESERVE_ZERO_FRACTION);
        self::assertSame($payloads, json_decode($json, true));
    }

    public function testTheLegendsKeptTableIsTheGameModels(): void
    {
        $kept = (new CyberpunkCostKpi())->budgetByTurn(self::deck([null, null, null], [[40, 1]]));

        self::assertNull($kept['legend_gone']);
        self::assertSame(self::FIRST, self::ceilings($kept['legends_kept']['by_seat']['first']['by_turn']));
        self::assertSame(self::SECOND, self::ceilings($kept['legends_kept']['by_seat']['second']['by_turn']));
        self::assertSame(
            ['legends' => 1, 'eddies' => 1, 'ceiling' => 2],
            $kept['legends_kept']['by_seat']['first']['by_turn'][1],
        );
        self::assertSame(
            ['legends' => 3, 'eddies' => 10, 'ceiling' => 13],
            $kept['legends_kept']['by_seat']['second']['by_turn'][10],
        );
    }

    public function testTheCheapestLegendWithACostLeavesOnTheFirstTurnItIsPayable(): void
    {
        $gone = (new CyberpunkCostKpi())->budgetByTurn(self::deck([9, null, 5], [[40, 1]]))['legend_gone'];

        self::assertSame(['card_id' => 'legend-2', 'name' => 'legend-2', 'cost' => 5], $gone['legend']);
        foreach (['first', 'second'] as $seat) {
            self::assertSame(2, $gone['by_seat'][$seat]['gone_on'], $seat);
            // its €$ still counts on turn 2, one Legend fewer pays from turn 3
            self::assertSame(['legends' => 3, 'eddies' => 2, 'ceiling' => 5], $gone['by_seat'][$seat]['by_turn'][2]);
            self::assertSame(['legends' => 2, 'eddies' => 3, 'ceiling' => 5], $gone['by_seat'][$seat]['by_turn'][3]);
            self::assertSame(12, $gone['by_seat'][$seat]['by_turn'][10]['ceiling']);
        }
        self::assertSame(2, $gone['by_seat']['first']['by_turn'][1]['ceiling']);
        self::assertSame(4, $gone['by_seat']['second']['by_turn'][1]['ceiling']);
    }

    public function testATieKeepsTheFirstLegendAndACheapLegendLeavesOnTurnOne(): void
    {
        $gone = (new CyberpunkCostKpi())->budgetByTurn(self::deck([3, 3, null], [[40, 1]]))['legend_gone'];

        self::assertSame('legend-0', $gone['legend']['card_id']);
        self::assertSame(2, $gone['by_seat']['first']['gone_on'], 'a ceiling of 2 on the first turn');
        self::assertSame(1, $gone['by_seat']['second']['gone_on']);
        self::assertSame(3, $gone['by_seat']['second']['by_turn'][1]['legends']);
        self::assertSame(2, $gone['by_seat']['second']['by_turn'][2]['legends']);
    }

    public function testALegendNoTurnCanPayHasNoTurnAndNoTable(): void
    {
        $gone = (new CyberpunkCostKpi())->budgetByTurn(self::deck([14, null, null], [[40, 1]]))['legend_gone'];

        self::assertSame(14, $gone['legend']['cost']);
        self::assertSame(['gone_on' => null, 'by_turn' => null], $gone['by_seat']['first']);
        self::assertSame(['gone_on' => null, 'by_turn' => null], $gone['by_seat']['second']);
    }

    public function testTheCostCurveCountsTheCardsWithoutACostApart(): void
    {
        $noLegendCost = [null, null, null];
        $curve = (new CyberpunkCostKpi())->costCurve(self::deck($noLegendCost, [[3, 4], [10, 1], [2, null], [5, 2]]));

        self::assertSame(20, $curve['main_size']);
        self::assertSame(
            ['cost:1' => 10, 'cost:2' => 5, 'cost:4' => 3],
            $curve['by_cost'],
        );
        self::assertSame(2, $curve['without_cost']);
        // (10·1 + 5·2 + 3·4) / 18
        self::assertSame(CyberpunkKpiTable::round(32 / 18), $curve['average_cost']);
        self::assertNull((new CyberpunkCostKpi())->costCurve(self::deck($noLegendCost, [[40, null]]))['average_cost']);
    }

    public function testAllOnesSpendEverythingAndAllTwosNeverAnOddCeiling(): void
    {
        $kpi = new CyberpunkCostKpi();
        $ones = $kpi->playability(self::deck([null, null, null], [[40, 1]]));
        $twos = $kpi->playability(self::deck([null, null, null], [[40, 2]]));

        self::assertSame(array_fill(1, 10, 1.0), $ones['spend_all']['by_seat']['first']['by_turn']);
        self::assertSame(array_fill(1, 10, 1.0), $ones['curve_top']['by_seat']['second']['by_turn']);
        foreach (['first' => self::FIRST, 'second' => self::SECOND] as $seat => $ceilings) {
            foreach ($ceilings as $turn => $ceiling) {
                $expected = 0 === $ceiling % 2 ? 1.0 : 0.0;
                self::assertSame($expected, $twos['spend_all']['by_seat'][$seat]['by_turn'][$turn], "$seat $turn");
                self::assertSame(2.0, $twos['curve_top']['by_seat'][$seat]['by_turn'][$turn]);
            }
        }
    }

    public function testOnesAndThreesRecomputedByHand(): void
    {
        $playability = (new CyberpunkCostKpi())->playability(self::deck([null, null, null], [[20, 1], [20, 3]]));
        $hypergeometric = new Hypergeometric();
        $anyOne = $hypergeometric->atLeastOne(40, 20, 7);

        // first seat, turn 1: 7 seen, a ceiling of 2 — two cards of cost 1
        self::assertSame(
            CyberpunkKpiTable::round($hypergeometric->atLeast(40, 20, 7, 2)),
            $playability['spend_all']['by_seat']['first']['by_turn'][1],
        );
        $rounded = CyberpunkKpiTable::round($anyOne);
        self::assertSame($rounded, $playability['curve_top']['by_seat']['first']['by_turn'][1]);
        // second seat, turn 1: a ceiling of 4 — 1 + 3, or 1 + 1 + 1 + 1; without a cost-1 card, seven 3s reach 3, 6…
        self::assertSame($rounded, $playability['spend_all']['by_seat']['second']['by_turn'][1]);
        // the highest cost at most 4 is 3 when a 3 is seen, else 1 (seven 1s)
        self::assertSame(
            CyberpunkKpiTable::round(3 * $anyOne + (1 - $anyOne)),
            $playability['curve_top']['by_seat']['second']['by_turn'][1],
        );
    }

    public function testACardOfCostZeroOrAboveEveryCeilingFillsNothing(): void
    {
        $playability = (new CyberpunkCostKpi())->playability(self::deck([null, null, null], [[20, 0], [20, 20]]));

        self::assertSame(array_fill(1, 10, 0.0), $playability['spend_all']['by_seat']['first']['by_turn']);
        self::assertSame(array_fill(1, 10, 0.0), $playability['curve_top']['by_seat']['second']['by_turn']);
    }

    /**
     * Every rule the €$ and cost payloads cite is read in the rulebook, the family's own with a fragment of its text;
     * 5.7.2, 7.7.4, 7.9.1, 8.6.3, 8.6.4, 8.11.1 and 11.12.1.1 are the turn model's, read by `CyberpunkTurnModelTest`.
     */
    public function testEveryCitedRuleIsInTheRulebook(): void
    {
        $corpus = new TrackedCorpus();

        foreach ((new CyberpunkCostKpi())->payloads(self::deck([5, null, null], [[40, 1]])) as $id => $payload) {
            foreach ($payload['rules'] as $number) {
                self::assertNotNull($corpus->rule($number), \sprintf('%s cites %s', $id, $number));
            }
        }
        self::assertStringContainsString('number of (€$) you must pay', (string) $corpus->rule('3.11.1'));
        self::assertStringContainsString('do not alter cost value', (string) $corpus->rule('3.11.1.2'));
        self::assertStringContainsString('cost, represented by', (string) $corpus->rule('3.11.2'));
        self::assertStringContainsString('by paying its cost', (string) $corpus->rule('4.5'));
        self::assertStringContainsString('cannot be played to the field', (string) $corpus->rule('4.5.3'));
        self::assertStringContainsString('equal to a cost', (string) $corpus->rule('11.11.1'));
    }

    /**
     * @param array<int, int|float|array<string, mixed>> $rows
     *
     * @return array<int, int>
     */
    private static function ceilings(array $rows): array
    {
        $ceilings = [];
        foreach ($rows as $turn => $row) {
            \assert(\is_array($row));
            $ceilings[$turn] = (int) $row['ceiling'];
        }

        return $ceilings;
    }

    /**
     * Three Legends of the given costs (`null` for a null cost) and a main deck in lines `[copies, cost]`.
     *
     * @param list<int|null>              $legendCosts
     * @param list<array{int, int|null}> $lines
     */
    private static function deck(array $legendCosts, array $lines): CyberpunkDeckPopulation
    {
        $legends = [];
        foreach ($legendCosts as $index => $cost) {
            $legends[] = self::card('legend-'.$index, 1, 'Legend', $cost);
        }
        $main = [];
        foreach ($lines as $index => [$copies, $cost]) {
            $main[] = self::card('card-'.$index, $copies, 'Program', $cost);
        }

        return new CyberpunkDeckPopulation($legends, $main);
    }

    private static function card(string $id, int $copies, string $type, ?int $cost): CyberpunkPopulationCard
    {
        return new CyberpunkPopulationCard($id, $id, $copies, $type, null, $cost, null, null, true, []);
    }
}
