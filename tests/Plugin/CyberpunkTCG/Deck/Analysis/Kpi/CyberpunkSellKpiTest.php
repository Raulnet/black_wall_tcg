<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Deck\Analysis\Kpi;

use App\Core\Math\Hypergeometric;
use App\Plugin\CyberpunkTCG\Deck\Analysis\CyberpunkDeckPopulation;
use App\Plugin\CyberpunkTCG\Deck\Analysis\CyberpunkSeat;
use App\Plugin\CyberpunkTCG\Deck\Analysis\CyberpunkTurnModel;
use App\Plugin\CyberpunkTCG\Deck\Analysis\Kpi\CyberpunkKpiTable;
use App\Plugin\CyberpunkTCG\Deck\Analysis\Kpi\CyberpunkSellCurve;
use App\Plugin\CyberpunkTCG\Deck\Analysis\Kpi\CyberpunkSellKpi;
use App\Tests\Plugin\CyberpunkTCG\Deck\TrackedCorpus;
use PHPUnit\Framework\TestCase;

/**
 * The Sell family on main decks built by hand — cyberpunk E5/2.4. On turn T, 6 + T cards are seen and T sales are
 * made; selling on every turn 1 to T needs, at each t ≤ T, at least t Sell Tag cards among the 6 + t seen.
 */
final class CyberpunkSellKpiTest extends TestCase
{
    public function testThePayloadsAreTheTwoKpisInAStableOrder(): void
    {
        $payloads = (new CyberpunkSellKpi())->payloads(self::deck(20, 8));

        self::assertSame(['sell_supply', 'eddies_on_curve'], array_keys($payloads));
        self::assertSame(
            ['rules', 'assumptions', 'population', 'sell_tag_copies', 'opening', 'by_seat'],
            array_keys($payloads['sell_supply']),
        );
        self::assertSame(
            ['rules', 'assumptions', 'population', 'sell_tag_copies', 'by_seat'],
            array_keys($payloads['eddies_on_curve']),
        );
        self::assertSame(['3.12.1', '7.9.1', '8.6.4'], $payloads['sell_supply']['rules']);
        self::assertSame(['adr-0593'], $payloads['sell_supply']['assumptions']);
        self::assertSame(['3.12.1', '8.11.1', '11.12.1.1'], $payloads['eddies_on_curve']['rules']);
        self::assertSame(['adr-0580', 'adr-0593'], $payloads['eddies_on_curve']['assumptions']);
        foreach ($payloads as $payload) {
            self::assertSame(['first', 'second'], array_keys($payload['by_seat']));
            self::assertSame(range(1, 10), array_keys($payload['by_seat']['first']['by_turn']));
            self::assertSame($payload['by_seat']['first'], $payload['by_seat']['second'], '6 + T cards for both');
        }
        self::assertSame(
            json_encode($payloads, \JSON_THROW_ON_ERROR),
            json_encode((new CyberpunkSellKpi())->payloads(self::deck(20, 8)), \JSON_THROW_ON_ERROR),
        );
    }

    public function testTwentyCardsWithEightSellTags(): void
    {
        $payloads = (new CyberpunkSellKpi())->payloads(self::deck(20, 8));
        $curve = $payloads['eddies_on_curve']['by_seat']['first']['by_turn'];

        self::assertSame(20, $payloads['eddies_on_curve']['population']);
        self::assertSame(8, $payloads['eddies_on_curve']['sell_tag_copies']);
        // turn 1: 1 − C(12, 7) / C(20, 7) = 1 − 792 / 77 520; it is also sell_supply on turn 1
        self::assertSame(0.989783, $curve[1]);
        self::assertSame(0.989783, $payloads['sell_supply']['by_seat']['first']['by_turn'][1]);
        self::assertSame(0.945773, $curve[2]);
        self::assertSame(0.259609, $curve[6]);
        // turn 9 asks a ninth sale of eight Sell Tag cards
        self::assertSame(0.0, $curve[9]);
        self::assertSame(0.0, $curve[10]);
        // the opening hand: 1 − C(12, 6) / C(20, 6) = 1 − 924 / 38 760
        self::assertSame(0.976161, $payloads['sell_supply']['opening']);
    }

    public function testTheCurveIsTheLawOfTheSequenceNotAProductOfTurns(): void
    {
        // Seeing at least t Sell Tag cards among 6 + t implies at least t − 1 among 5 + t (one card fewer, one hit
        // fewer at most): the condition of turn T carries every earlier one, so the walk must land exactly on
        // P(at least T among 6 + T) — and never on the product of the per-turn marginals, which is smaller.
        $hypergeometric = new Hypergeometric();
        $turns = (new CyberpunkTurnModel())->table(CyberpunkSeat::Second);
        $curve = (new CyberpunkSellCurve())->onCurve(42, 24, $turns);
        $product = 1.0;
        foreach ($turns as $index => $turn) {
            $marginal = $hypergeometric->atLeast(42, 24, $turn->cardsSeen, $turn->turn);
            self::assertEqualsWithDelta($marginal, $curve[$index], 1e-12, 'turn '.$turn->turn);
            $product *= $marginal;
        }
        self::assertLessThan($curve[9] - 0.1, $product);
    }

    public function testASmallDeckIsSeenWholeAndRunsOutOfSales(): void
    {
        // ten cards, four Sell Tags: seven seen on turn 1 hold at least one, …, all ten on turn 4 hold all four;
        // from turn 5 the deck is empty, the cards seen stay ten and a fifth sale has nothing to sell
        $curve = (new CyberpunkSellKpi())->eddiesOnCurve(self::deck(10, 4))['by_seat']['first']['by_turn'];

        self::assertSame([1 => 1.0, 2 => 1.0, 3 => 1.0, 4 => 1.0, 5 => 0.0], \array_slice($curve, 0, 5, true));
    }

    public function testOneSellTagCardSellsOnceAtMost(): void
    {
        $payloads = (new CyberpunkSellKpi())->payloads(self::deck(40, 1));

        // (6 + T) / 40
        self::assertSame(0.175, $payloads['eddies_on_curve']['by_seat']['second']['by_turn'][1]);
        self::assertSame(0.0, $payloads['eddies_on_curve']['by_seat']['second']['by_turn'][2]);
        self::assertSame(0.4, $payloads['sell_supply']['by_seat']['second']['by_turn'][10]);
    }

    public function testADeckWithoutSellTagNeverSells(): void
    {
        $payloads = (new CyberpunkSellKpi())->payloads(self::deck(40, 0));

        self::assertSame(0, $payloads['sell_supply']['sell_tag_copies']);
        self::assertSame(0.0, $payloads['sell_supply']['opening']);
        self::assertSame(array_fill(1, 10, 0.0), $payloads['sell_supply']['by_seat']['first']['by_turn']);
        self::assertSame(array_fill(1, 10, 0.0), $payloads['eddies_on_curve']['by_seat']['first']['by_turn']);
    }

    public function testAProbabilityIsRoundedToSixDecimals(): void
    {
        self::assertSame(0.333333, CyberpunkKpiTable::round(1 / 3));
    }

    /**
     * Every rule the Sell payloads cite is read in the rulebook; 3.12.1 is the family's own, 7.9.1, 8.6.4, 8.11.1 and
     * 11.12.1.1 are the turn model's, read by `CyberpunkTurnModelTest`.
     */
    public function testEveryCitedRuleIsInTheRulebook(): void
    {
        $corpus = new TrackedCorpus();

        foreach ((new CyberpunkSellKpi())->payloads(self::deck(20, 8)) as $id => $payload) {
            foreach ($payload['rules'] as $number) {
                self::assertNotNull($corpus->rule($number), \sprintf('%s cites %s', $id, $number));
            }
        }
        self::assertStringContainsString('you may sell it as an action', (string) $corpus->rule('3.12.1'));
    }

    /** A main deck of `$size` cards, `$sellTag` of them printing a Sell Tag, in lines of one copy. */
    private static function deck(int $size, int $sellTag): CyberpunkDeckPopulation
    {
        return PopulationOf::lines([
            ...array_fill(0, $sellTag, [1, 'Program', true]),
            ...array_fill(0, $size - $sellTag, [1, 'Unit', false]),
        ]);
    }
}
