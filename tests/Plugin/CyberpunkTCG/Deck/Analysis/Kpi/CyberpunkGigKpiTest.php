<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Deck\Analysis\Kpi;

use App\Plugin\CyberpunkTCG\Deck\Analysis\CyberpunkDeckPopulation;
use App\Plugin\CyberpunkTCG\Deck\Analysis\Kpi\CyberpunkGigKpi;
use App\Plugin\CyberpunkTCG\Deck\Analysis\Kpi\CyberpunkKpiTable;
use PHPUnit\Framework\TestCase;

/**
 * The Gigs and Street Cred family on a deck written by hand — cyberpunk E5/2.8. Twenty cards: one reading of each
 * shape the CardAst gives (a Street Cred threshold, a Street Cred against a Rival's, a Gig of 8+, a value-pair, a
 * Gig designated by « it », a roll on a min or max value) and two changes; a Legend that adjusts.
 */
final class CyberpunkGigKpiTest extends TestCase
{
    public function testTheExpectedStreetCredIsTheSurveyUnderBothOrders(): void
    {
        $payload = (new CyberpunkGigKpi())->streetCredByTurn();

        self::assertSame(
            [2.5, 6.0, 10.5, 16.0, 22.5, 33.0, 33.0, 33.0, 33.0, 33.0],
            array_values(array_map(floatval(...), $payload['by_order']['ascending']['by_turn'])),
        );
        self::assertSame(
            [6.5, 12.0, 16.5, 20.0, 22.5, 33.0, 33.0, 33.0, 33.0, 33.0],
            array_values(array_map(floatval(...), $payload['by_order']['descending']['by_turn'])),
        );
        self::assertSame(['d12', 'd10', 'd8', 'd6', 'd4', 'd20'], $payload['by_order']['descending']['dice']);
        self::assertTrue($payload['dice_only']);
        self::assertTrue($payload['seat_independent']);
        self::assertSame('not_modelled', $payload['steals']);
        self::assertSame(['adr-0587', 'adr-0588', 'adr-0589'], $payload['assumptions']);
    }

    public function testAStreetCredThresholdIsExactOnTheSumOfTheDice(): void
    {
        $readings = (new CyberpunkGigKpi())->streetCredConditions(self::deck())['readings'];
        $threshold = $readings[0];

        self::assertSame('threshold', $threshold['form']);
        self::assertSame(['comparison' => 'lt', 'value' => 20], $threshold['params']);
        self::assertSame(2, $threshold['copies']);
        foreach (['ascending' => [4, 6, 8, 10, 12], 'descending' => [12, 10, 8, 6, 4]] as $order => $dice) {
            foreach (range(1, 5) as $turn) {
                $below = self::enumerate(\array_slice($dice, 0, $turn), static fn (int $sum): bool => $sum < 20);
                $got = $threshold['dice_probability'][$order]['by_turn'][$turn];
                self::assertSame(CyberpunkKpiTable::round($below), $got, $order.' '.$turn);
                self::assertEqualsWithDelta(1.0, $got + $threshold['at_least'][$order]['by_turn'][$turn], 2e-6);
            }
            self::assertSame(
                $threshold['dice_probability'][$order]['by_turn'][6],
                $threshold['dice_probability'][$order]['by_turn'][10],
                'no die enters after the sixth turn',
            );
        }
    }

    public function testAStreetCredAgainstARivalHasNoProbabilityAndSaysWhy(): void
    {
        $rival = (new CyberpunkGigKpi())->streetCredConditions(self::deck())['readings'][1];

        self::assertSame('versus_rival', $rival['form']);
        self::assertNull($rival['dice_probability']);
        self::assertSame('depends_on_the_rival_gigs', $rival['reason']);
    }

    public function testTheGigReadingsAreRankedAndComputedOnTheDice(): void
    {
        $readings = (new CyberpunkGigKpi())->gigConditions(self::deck())['readings'];
        $forms = array_column($readings, 'form');
        self::assertSame(['value_threshold', 'value_pair', 'rolled_min_max', 'referenced_gig'], $forms);

        [$eight, $pair, $rolled, $referenced] = $readings;
        self::assertSame(CyberpunkKpiTable::round(5 / 12), $eight['dice_probability']['descending']['by_turn'][1]);
        self::assertSame(0.0, $eight['dice_probability']['ascending']['by_turn'][2], 'a d4 and a d6 never show 8');
        self::assertSame(CyberpunkKpiTable::round(4 / 24), $pair['dice_probability']['ascending']['by_turn'][2]);
        self::assertSame(0.5, $rolled['dice_probability']['ascending']['by_turn'][1]);
        self::assertSame(0.1, $rolled['dice_probability']['ascending']['by_turn'][6]);
        self::assertSame(0.0, $rolled['dice_probability']['ascending']['by_turn'][7]);
        self::assertSame([], $rolled['cards']);
        self::assertSame('legend', $rolled['legends'][0]['card_id']);
        self::assertNull($referenced['dice_probability']);
        self::assertSame('reads_a_gig_designated_by_reference', $referenced['reason']);
    }

    public function testTheChangesAreCountedByGenreWithTheirPrintedAmount(): void
    {
        $payload = (new CyberpunkGigKpi())->gigChanges(self::deck());
        $increase = $payload['by_genre']['increase'];

        self::assertFalse($payload['applied']);
        self::assertSame(2, $increase['copies']);
        self::assertSame(12, $increase['amount_total']);
        self::assertTrue($increase['amount_is_maximum']);
        $amount = array_intersect_key($increase['cards'][0], ['amount' => 0, 'up_to' => 0]);
        self::assertSame(['amount' => 6, 'up_to' => true], $amount);
        self::assertSame(1, $payload['by_genre']['set']['copies']);
        self::assertNull($payload['by_genre']['set']['amount_total']);
        self::assertSame(
            ['card_id' => 'legend', 'name' => 'legend', 'amount' => 1, 'up_to' => false],
            $payload['by_genre']['adjust']['legends'][0],
        );
        self::assertSame(3, $payload['any']['copies']);
    }

    /**
     * @param list<int>             $faces
     * @param callable(int): bool   $holds
     */
    private static function enumerate(array $faces, callable $holds): float
    {
        $sums = [0 => 1.0];
        foreach ($faces as $n) {
            $next = [];
            foreach ($sums as $sum => $mass) {
                foreach (range(1, $n) as $value) {
                    $next[$sum + $value] = ($next[$sum + $value] ?? 0.0) + $mass / $n;
                }
            }
            $sums = $next;
        }

        return array_sum(array_filter($sums, $holds, \ARRAY_FILTER_USE_KEY));
    }

    private static function deck(): CyberpunkDeckPopulation
    {
        $you = ['ref' => 'you', 'text' => 'you'];
        $mine = ['property' => 'street_cred', 'of' => $you, 'text' => 'your ☆'];
        $gig = ['quantifier' => 'a', 'types' => ['gig'], 'text' => 'a Gig'];
        $condition = static fn (array $fields): array => ['kind' => 'condition', 'text' => 'if'] + $fields;
        $draw = AstCardOf::instruction('draw');
        $cards = [
            'threshold' => [$condition(['test' => 'compare', 'left' => $mine, 'comparison' => 'lt', 'value' => 20])],
            'rival' => [$condition(['test' => 'compare', 'left' => $mine, 'comparison' => 'gt', 'right' => [
                'property' => 'street_cred', 'of' => ['players' => ['rival'], 'text' => 'a Rival'], 'text' => 'r',
            ]])],
            'eight' => [$condition(['test' => 'control', 'subject' => $you, 'object' => $gig + ['filters' => [
                ['property' => 'value', 'comparison' => 'ge', 'value' => 8, 'text' => '8+ value'],
            ]]])],
            'pair' => [$condition(['test' => 'control', 'subject' => $you, 'object' => [
                'quantifier' => 'a', 'types' => ['value_pair'], 'text' => 'a value-pair',
            ]])],
            'it' => [$condition(['test' => 'becomes', 'subject' => ['ref' => 'it', 'text' => 'it'], 'object' => $gig + [
                'states' => ['min'],
            ]])],
        ];
        $main = [];
        foreach ($cards as $id => [$test]) {
            $ast = AstCardOf::effects([$draw + ['condition' => $test]]);
            $main[] = AstCardOf::card($id, 'threshold' === $id ? 2 : 1, $ast);
        }
        $main[] = AstCardOf::card('increase', 2, AstCardOf::effects([AstCardOf::instruction('increase', [
            'target' => $gig, 'amount' => ['value' => 6, 'upTo' => true],
        ])]));
        $main[] = AstCardOf::card('set', 1, AstCardOf::effects([AstCardOf::instruction('set', ['target' => $gig])]));
        $main[] = AstCardOf::filler(11);
        $roll = ['triggers' => [['kind' => 'trigger', 'event' => [
            'kind' => 'event', 'verbs' => ['roll'], 'actor' => $you, 'target' => $gig + ['states' => ['min', 'max']],
            'text' => 'you roll a min or max value on a Gig',
        ]]]];
        $legend = AstCardOf::effects([AstCardOf::instruction('adjust', [
            'target' => $gig, 'amount' => ['value' => 1],
        ])], $roll);

        return AstCardOf::population($main, [AstCardOf::card('legend', 1, $legend, 'Legend', null)]);
    }
}
