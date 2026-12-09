<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Game\Request;

use App\Plugin\CyberpunkTCG\Game\Request\LegalActions;
use App\Plugin\CyberpunkTCG\Game\Request\Offer;
use App\Plugin\CyberpunkTCG\Game\State\CardInstance;
use App\Plugin\CyberpunkTCG\Game\State\DieShape;
use App\Plugin\CyberpunkTCG\Game\State\GameState;
use App\Plugin\CyberpunkTCG\Game\State\GameStateInvariants;
use App\Plugin\CyberpunkTCG\Game\State\Readiness;
use App\Plugin\CyberpunkTCG\Game\State\ZoneKind;
use PHPUnit\Framework\TestCase;

/**
 * The open Main Phase (8.10), cyberpunk E8/1.5: the offer read from a declared state, and for each condition its
 * offered case and its refused one, the refusal naming its rule ({@see TurnStates::main()}).
 */
final class MainPhaseOfferTest extends TestCase
{
    public function test_the_states_of_the_turn_hold_every_invariant(): void
    {
        $states = [TurnStates::main(), TurnStates::react(), TurnStates::steal(), TurnStates::rollIn(DieShape::D20)];
        foreach ($states as $state) {
            self::assertSame([], GameStateInvariants::violations($state));
        }
    }

    public function test_the_open_main_phase_offers_exactly_the_legal_actions(): void
    {
        self::assertSame([
            'attack:s0-m5,s1-gig',
            'attack:s0-m5,s1-m1',
            'call_legend:s0-l1',
            'pass_turn',
            'play_gear:s0-m3,s0-l2',
            'play_gear:s0-m3,s0-l3',
            'play_gear:s0-m3,s0-m5',
            'play_gear:s0-m3,s0-m6',
            'play_gear:s0-m3,s0-m7',
            'play_legend:s0-l3',
            'play_program:s0-m4',
            'play_unit:s0-m1',
            'sell_for_turn:s0-m3',
            'sell_for_turn:s0-m4',
        ], $this->ids(TurnStates::main()));
    }

    public function test_sell_for_turn_needs_a_sell_tag_a_card_of_the_hand_and_once_per_turn(): void
    {
        $offer = $this->offer(TurnStates::main());
        $this->assertRefused($offer, 'sell_for_turn:s0-m1', '3.12.1');
        $this->assertRefused($offer, 'sell_for_turn:s0-m8', '11.12.2');

        $sold = $this->withSold(TurnStates::main());
        self::assertSame([], GameStateInvariants::violations($sold));
        self::assertNotContains('sell_for_turn:s0-m4', $this->ids($sold));
        $this->assertRefused($this->offer($sold), 'sell_for_turn:s0-m4', '8.11.1');
    }

    public function test_the_card_sold_this_turn_pays_from_the_turn_of_its_sale(): void
    {
        $sold = $this->withSold(TurnStates::main());

        // s0-m3, face up and ready, pays beside s0-m8, s0-l1 and s0-l2: 4 €$, 3 without s0-l2 itself.
        self::assertContains('play_program:s0-m4', $this->ids($sold));
        self::assertNotContains('play_legend:s0-l2', $this->ids($sold));
        self::assertContains('play_legend:s0-l2', $this->ids($this->withEddie($sold, 's0-m20')));
    }

    public function test_call_a_legend_needs_a_face_down_legend_one_euro_and_once_per_turn(): void
    {
        $offer = $this->offer(TurnStates::main());
        $this->assertRefused($offer, 'call_legend:s0-l2', '11.14.1.1');
        $this->assertRefused($offer, 'call_legend:s1-l1', '11.14.1.1');

        $called = TurnStates::main()->withSeat(TurnStates::main()->seat(0)->withTurnActions(null, 's0-l2'));
        self::assertNotContains('call_legend:s0-l1', $this->ids($called));
        $this->assertRefused($this->offer($called), 'call_legend:s0-l1', '11.14.2');

        $broke = $this->spentPayers(TurnStates::main());
        self::assertNotContains('call_legend:s0-l1', $this->ids($broke));
        $this->assertRefused($this->offer($broke), 'call_legend:s0-l1', '11.1.2');
    }

    public function test_a_card_is_played_from_the_hand_by_its_type_and_paid_in_full(): void
    {
        $offer = $this->offer(TurnStates::main());
        $refusal = $offer->judge(0, 'play_unit:s0-m2');
        self::assertSame('11.1.2', $refusal->rule);
        self::assertSame(
            'Missing 6 €$: s0-m2 costs 9, seat 0 has 3 €$ payable. A cost is paid in full.',
            $refusal->reason,
        );
        $this->assertRefused($offer, 'play_unit:s0-m3', '4.6');
        $this->assertRefused($offer, 'play_program:s0-m1', '4.14');
        $this->assertRefused($offer, 'play_unit:s0-m5', '11.7.2');
        $this->assertRefused($offer, 'play_unit:s1-m1', '11.7.2');
        self::assertSame([
            'attack:s0-m5,s1-gig',
            'attack:s0-m5,s1-m1',
            'pass_turn',
            'sell_for_turn:s0-m3',
            'sell_for_turn:s0-m4',
        ], $this->ids($this->spentPayers(TurnStates::main())), 'nothing payable: only what costs nothing');
    }

    public function test_a_gear_is_equipped_to_a_friendly_unit_or_face_up_legend_of_the_field_or_legends_area(): void
    {
        $offer = $this->offer(TurnStates::main());
        $this->assertRefused($offer, 'play_gear:s0-m3,s0-l1', '4.10.1');
        $this->assertRefused($offer, 'play_gear:s0-m3,s1-m1', '4.10.1');
        $this->assertRefused($offer, 'play_gear:s0-m3,s0-m10', '4.10.1');
        $this->assertRefused($offer, 'play_gear:s0-m3,s0-m8', '4.10.2');
        $this->assertRefused($offer, 'play_gear:s0-m3', '4.10');
    }

    public function test_a_legend_is_played_to_the_field_by_a_cost_it_does_not_pay_itself(): void
    {
        $offer = $this->offer(TurnStates::main());
        $this->assertRefused($offer, 'play_legend:s0-l1', '5.7.4.1');
        $faceUp = $this->withFace(TurnStates::main(), 's0-l1', true);
        $this->assertRefused($this->offer($faceUp), 'play_legend:s0-l1', '4.5.3');
        $refusal = $offer->judge(0, 'play_legend:s0-l2');
        self::assertSame('11.1.2', $refusal->rule);
        self::assertStringContainsString('seat 0 has 2 €$ payable', (string) $refusal->reason);
        $this->assertRefused($offer, 'play_legend:s0-m1', '4.5');

        $spent = $this->withLegend(TurnStates::main(), 's0-l3', Readiness::Spent);
        self::assertContains('play_legend:s0-l3', $this->ids($spent), '4.5.1: a spent Legend enters spent');
    }

    public function test_a_face_down_legend_is_never_offered_to_the_field_and_its_refusal_tells_no_cost(): void
    {
        $state = TurnStates::main();
        $zero = $state->seat(0);
        $legends = $zero->cards(ZoneKind::Legends);
        $legends[0] = TurnStates::card('s0-l1', 'legend-1-sell', 0, false, Readiness::Ready);
        $hidden = $state->withSeat($zero->withCards(ZoneKind::Legends, $legends));

        self::assertNotContains('play_legend:s0-l1', $this->ids($hidden), 'ADR 0694');
        $refusal = $this->offer($hidden)->judge(0, 'play_legend:s0-l1');
        self::assertSame('5.7.4.1', $refusal->rule);
        self::assertStringNotContainsString('€$', (string) $refusal->reason, 'nothing of what it costs');
        self::assertStringNotContainsString('cost', (string) $refusal->reason);
        self::assertContains('play_legend:s0-l1', $this->ids($this->withFace($hidden, 's0-l1', true)), 'face up');
    }

    public function test_an_attack_needs_a_ready_unit_without_lag_and_a_valid_target(): void
    {
        $offer = $this->offer(TurnStates::main());
        $this->assertRefused($offer, 'attack:s0-m6,s1-gig', '9.3.1.1');
        $this->assertRefused($offer, 'attack:s0-m7,s1-gig', '9.3.1');
        $this->assertRefused($offer, 'attack:s0-m10,s1-gig', '9.3.1');
        $this->assertRefused($offer, 'attack:s0-m5,s1-m2', '9.3.2.1');
        $this->assertRefused($offer, 'attack:s0-m5,s0-gig', '9.3.2');
        $this->assertRefused($offer, 'attack:s0-m5', '9.3');

        $state = TurnStates::main();
        $empty = $state->withSeat($state->seat(1)->withDice(ZoneKind::Gig, []));
        $this->assertRefused($this->offer($empty), 'attack:s0-m5,s1-gig', '9.3.2.2');
    }

    public function test_pass_is_always_offered_and_designates_nothing(): void
    {
        $offer = $this->offer($this->spentPayers(TurnStates::main()));
        self::assertContains('pass_turn', array_map(static fn ($action): string => $action->id, $offer->actions));
        $this->assertRefused($offer, 'pass_turn:s0-m1', '8.9');
    }

    public function test_another_seat_or_an_unknown_gesture_is_refused_with_the_rule_of_the_request(): void
    {
        $offer = $this->offer(TurnStates::main());
        $this->assertRefused($offer, 'pass_turn', '8.10', 1);
        $this->assertRefused($offer, 'blocker:s0-m5', '8.10');
        $this->assertRefused($offer, 'end_react_step', '8.10');
    }

    public function test_the_offer_of_the_turn_needs_a_reader(): void
    {
        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage('The offer of the `main_phase` request reads the cards');

        LegalActions::offer(TurnStates::main());
    }

    private function offer(GameState $state): Offer
    {
        $offer = LegalActions::offer($state, new SlugCharacteristics());
        self::assertNotNull($offer);

        return $offer;
    }

    /** @return list<string> */
    private function ids(GameState $state): array
    {
        return array_map(static fn ($action): string => $action->id, $this->offer($state)->actions);
    }

    private function assertRefused(Offer $offer, string $id, string $rule, int $seat = 0): void
    {
        $verdict = $offer->judge($seat, $id);
        self::assertFalse($verdict->isAccepted(), $id);
        self::assertSame($rule, $verdict->rule, $id . ': ' . $verdict->reason);
    }

    /** Seat 0 sold `s0-m3` this turn: face up and ready in its Eddies area (ADR 0667, ADR 0689). */
    private function withSold(GameState $state): GameState
    {
        $zero = $state->seat(0);
        [$m1, $m2, $m3, $m4] = $zero->cards(ZoneKind::Hand);
        $zero = $zero->withCards(ZoneKind::Hand, [$m1, $m2, $m4])
            ->withCards(ZoneKind::Eddies, [
                ...$zero->cards(ZoneKind::Eddies),
                $m3->withFaceUp(true)->withReadiness(Readiness::Ready),
            ])
            ->withTurnActions($m3->id, null);

        return $state->withSeat($zero);
    }

    private function withEddie(GameState $state, string $id): GameState
    {
        $zero = $state->seat(0);

        return $state->withSeat($zero->withCards(ZoneKind::Eddies, [
            ...$zero->cards(ZoneKind::Eddies),
            TurnStates::card($id, 'unit-1-d', 0, false, Readiness::Ready),
        ]));
    }

    private function withFace(GameState $state, string $id, bool $faceUp): GameState
    {
        $zero = $state->seat(0);
        $legends = array_map(
            static fn ($card) => $card->id === $id ? $card->withFaceUp($faceUp) : $card,
            $zero->cards(ZoneKind::Legends),
        );

        return $state->withSeat($zero->withCards(ZoneKind::Legends, $legends));
    }

    private function withLegend(GameState $state, string $id, Readiness $readiness): GameState
    {
        $zero = $state->seat(0);
        $legends = array_map(
            static fn ($card) => $card->id === $id ? $card->withReadiness($readiness) : $card,
            $zero->cards(ZoneKind::Legends),
        );

        return $state->withSeat($zero->withCards(ZoneKind::Legends, $legends));
    }

    /** Every card that could pay is spent: nothing costing 1 €$ or more is offered. */
    private function spentPayers(GameState $state): GameState
    {
        $zero = $state->seat(0);

        return $state->withSeat($zero
            ->withCards(ZoneKind::Eddies, self::spent($zero->cards(ZoneKind::Eddies)))
            ->withCards(ZoneKind::Legends, self::spent($zero->cards(ZoneKind::Legends))));
    }

    /**
     * @param list<CardInstance> $cards
     *
     * @return list<CardInstance>
     */
    private static function spent(array $cards): array
    {
        return array_map(
            static fn (CardInstance $card): CardInstance => null === $card->readiness
                ? $card
                : $card->withReadiness(Readiness::Spent),
            $cards,
        );
    }
}
