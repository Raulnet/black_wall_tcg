<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Game\Turn;

use App\Plugin\CyberpunkTCG\Game\Engine\Answer;
use App\Plugin\CyberpunkTCG\Game\Engine\Referee;
use App\Plugin\CyberpunkTCG\Game\Fact\FactLog;
use App\Plugin\CyberpunkTCG\Game\Request\Turn\Payment;
use App\Plugin\CyberpunkTCG\Game\State\CardInstance;
use App\Plugin\CyberpunkTCG\Game\State\GameState;
use App\Plugin\CyberpunkTCG\Game\State\GameStateInvariants;
use App\Plugin\CyberpunkTCG\Game\State\Readiness;
use App\Plugin\CyberpunkTCG\Game\State\ZoneKind;
use App\Plugin\CyberpunkTCG\Game\Turn\Pay;
use App\Plugin\CyberpunkTCG\Game\Turn\TurnAnswers;
use App\Tests\Plugin\CyberpunkTCG\Game\Request\SlugCharacteristics;
use App\Tests\Plugin\CyberpunkTCG\Game\Request\TurnStates;
use PHPUnit\Framework\TestCase;

/**
 * Pay, Sell for Turn and Call a Legend — cyberpunk E8/2.7, on the Main Phase declared by hand (`TurnStates::main()`:
 * Eddies `s0-m8` ready and `s0-m9` spent; Legends `s0-l1` face down, `s0-l2` face up with a Sell Tag, `s0-l3` face up
 * without one, all ready; `s0-m3` and `s0-m4` in hand, each with a Sell Tag).
 */
final class MainPhaseSellAndCallTest extends TestCase
{
    public function test_a_card_sold_enters_the_eddies_face_up_and_ready_and_pays_the_call_of_the_same_turn(): void
    {
        $main = self::with(TurnStates::main(), ZoneKind::Eddies, 's0-m8', Readiness::Spent);
        $referee = self::referee($main);

        $sold = $referee->answer($main, 0, 'sell_for_turn:s0-m3');
        self::assertTrue($sold->isAccepted());
        $card = self::card($sold->state, ZoneKind::Eddies, 's0-m3');
        self::assertSame([true, Readiness::Ready], [$card->faceUp, $card->readiness], '11.12.1.1, ADR 0667');
        self::assertSame(['s0-m3', null], [$sold->state->seat(0)->soldThisTurn, $sold->state->seat(0)->calledThisTurn]);
        self::assertNotContains('s0-m3', self::ids($sold->state, ZoneKind::Hand));
        self::assertSame(['seat' => 0, 'kind' => 'main_phase'], $sold->state->request?->toArray(), 'asked again');
        self::assertSame([[], []], [$sold->paid, $sold->skipped], 'a sale costs nothing');
        self::assertNull($referee->advance($sold->state));

        $called = $referee->answer($sold->state, 0, 'call_legend:s0-l1');
        self::assertTrue($called->isAccepted());
        self::assertSame(['s0-m3'], $called->paid, 'ADR 0689: the card sold pays from the turn of its sale');
        $paid = self::card($called->state, ZoneKind::Eddies, 's0-m3');
        self::assertSame([true, Readiness::Spent], [$paid->faceUp, $paid->readiness], 'spent, still face up');
        $legend = self::card($called->state, ZoneKind::Legends, 's0-l1');
        self::assertSame([true, Readiness::Ready], [$legend->faceUp, $legend->readiness], '11.14.1.3');
        self::assertSame(['s0-m3', 's0-l1'], [
            $called->state->seat(0)->soldThisTurn,
            $called->state->seat(0)->calledThisTurn,
        ]);
        self::assertSame(['seat' => 0, 'kind' => 'main_phase'], $called->state->request?->toArray());
        self::assertSame([], GameStateInvariants::violations($called->state));
        self::assertSame([], GameStateInvariants::conservation($main, $called->state));
    }

    public function test_the_second_sale_of_the_turn_is_refused_and_the_offer_no_longer_holds_one(): void
    {
        $main = TurnStates::main();
        $referee = self::referee($main);
        $sold = $referee->answer($main, 0, 'sell_for_turn:s0-m3')->state;

        $again = $referee->answer($sold, 0, 'sell_for_turn:s0-m4');

        self::assertSame([false, '8.11.1'], [$again->isAccepted(), $again->verdict->rule]);
        self::assertSame($sold, $again->state);
        $kinds = array_map(static fn ($action): string => $action->kind->value, $referee->offer($sold)->actions ?? []);
        self::assertNotContains('sell_for_turn', $kinds);
        self::assertContains('call_legend', $kinds);
    }

    public function test_a_payment_spends_the_eddies_then_the_legends_never_a_face_up_one_without_sell_tag(): void
    {
        $seat = TurnStates::main()->seat(0);
        $payment = new Payment(new SlugCharacteristics());

        [$after, $paid] = (new Pay($payment))->spend($seat, 3);

        self::assertSame(['s0-m8', 's0-l1', 's0-l2'], $paid, 'Eddies first, then the Legends left to right');
        self::assertSame(
            ['s0-l1:spent', 's0-l2:spent', 's0-l3:ready'],
            array_map(
                static fn (CardInstance $card): string => $card->id . ':' . $card->readiness?->value,
                $after->cards(ZoneKind::Legends),
            ),
            '5.7.2.2: the face-up Legend without a Sell Tag does not pay',
        );
        self::assertSame(0, $payment->payable($after));
    }

    public function test_a_cost_not_paid_in_full_spends_nothing(): void
    {
        $main = TurnStates::main();
        $broke = self::with(self::with(
            self::with($main, ZoneKind::Eddies, 's0-m8', Readiness::Spent),
            ZoneKind::Legends,
            's0-l1',
            Readiness::Spent,
        ), ZoneKind::Legends, 's0-l2', Readiness::Spent);

        $refused = self::referee($broke)->answer($broke, 0, 'call_legend:s0-l1');

        self::assertSame([false, '11.1.2'], [$refused->isAccepted(), $refused->verdict->rule]);
        self::assertSame($broke, $refused->state);
        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage('11.1.2');
        (new Pay(new Payment(new SlugCharacteristics())))->spend($main->seat(0), 4);
    }

    public function test_a_spent_legend_called_stays_spent_and_a_legend_may_pay_for_its_own_call(): void
    {
        $main = TurnStates::main();
        $spent = self::with($main, ZoneKind::Legends, 's0-l1', Readiness::Spent);
        $called = self::referee($spent)->answer($spent, 0, 'call_legend:s0-l1');
        $legend = self::card($called->state, ZoneKind::Legends, 's0-l1');

        self::assertSame(['s0-m8'], $called->paid);
        self::assertSame([true, Readiness::Spent], [$legend->faceUp, $legend->readiness], '11.14.1.3');

        $itself = self::with(
            self::with($main, ZoneKind::Eddies, 's0-m8', Readiness::Spent),
            ZoneKind::Legends,
            's0-l2',
            Readiness::Spent,
        );
        $own = self::referee($itself)->answer($itself, 0, 'call_legend:s0-l1');
        $legend = self::card($own->state, ZoneKind::Legends, 's0-l1');

        self::assertSame(['s0-l1'], $own->paid, 'ADR 0695');
        self::assertSame([true, Readiness::Spent], [$legend->faceUp, $legend->readiness]);
        self::assertSame([], GameStateInvariants::violations($own->state));
    }

    public function test_the_call_effect_of_a_legend_is_skipped_and_named_never_resolved(): void
    {
        $main = TurnStates::main();
        $legends = $main->seat(0)->cards(ZoneKind::Legends);
        $legends[0] = TurnStates::card('s0-l1', 'legend-x-sell-call', 0, false, Readiness::Ready);
        $calling = $main->withSeat($main->seat(0)->withCards(ZoneKind::Legends, $legends));

        $with = self::referee($calling)->answer($calling, 0, 'call_legend:s0-l1');
        $without = self::referee($main)->answer($main, 0, 'call_legend:s0-l1');

        self::assertSame([[
            'card' => 's0-l1',
            'printed' => 'legend-x-sell-call',
            'genre' => 'call',
            'rule' => '11.14.1.4',
        ]], array_map(static fn ($effect): array => $effect->toArray(), $with->skipped));
        self::assertSame([], $without->skipped, 'a Legend that prints no {CALL} skips nothing');
        self::assertSame(
            self::ids($with->state, ZoneKind::Hand),
            self::ids($calling, ZoneKind::Hand),
            'nothing of the effect is played (ADR 0692)',
        );
    }

    public function test_the_other_actions_of_the_main_phase_are_still_refused_and_a_sale_replays(): void
    {
        $main = TurnStates::main();
        $referee = self::referee($main);

        $pass = $referee->answer($main, 0, 'pass_turn');
        self::assertSame([false, '8.10', TurnAnswers::notPlayedYet('pass_turn')], [
            $pass->isAccepted(),
            $pass->verdict->rule,
            $pass->verdict->reason,
        ]);
        self::assertFalse($referee->plays($main), 'a CPU is not asked the Main Phase');
        self::assertTrue($referee->playsAny($main), 'a seat that names its answer is');

        $sold = self::answered($referee->answer($main, 0, 'sell_for_turn:s0-m4'));
        $log = (new FactLog($main))->append($sold[0]);
        self::assertSame($sold[1]->toArray(), $log->replay($referee)->toArray());
    }

    /** @return array{0: \App\Plugin\CyberpunkTCG\Game\Fact\Fact, 1: GameState} */
    private static function answered(Answer $answer): array
    {
        self::assertNotNull($answer->fact);

        return [$answer->fact, $answer->state];
    }

    private static function referee(GameState $state): Referee
    {
        return Referee::for($state, null, new SlugCharacteristics());
    }

    private static function with(GameState $state, ZoneKind $zone, string $id, Readiness $readiness): GameState
    {
        $seat = $state->seat(0);

        return $state->withSeat($seat->withCards($zone, array_map(
            static fn (CardInstance $card): CardInstance => $card->id === $id ? $card->withReadiness($readiness) : $card,
            $seat->cards($zone),
        )));
    }

    private static function card(GameState $state, ZoneKind $zone, string $id): CardInstance
    {
        foreach ($state->seat(0)->cards($zone) as $card) {
            if ($card->id === $id) {
                return $card;
            }
        }
        self::fail(sprintf('%s is not in the %s area.', $id, $zone->value));
    }

    /** @return list<string> */
    private static function ids(GameState $state, ZoneKind $zone): array
    {
        return array_map(static fn (CardInstance $card): string => $card->id, $state->seat(0)->cards($zone));
    }
}
