<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Game\Request;

use App\Plugin\CyberpunkTCG\Game\Request\ActionKind;
use App\Plugin\CyberpunkTCG\Game\Request\Designation;
use App\Plugin\CyberpunkTCG\Game\Request\LegalAction;
use App\Plugin\CyberpunkTCG\Game\Request\LegalActions;
use App\Plugin\CyberpunkTCG\Game\Request\Offer;
use App\Plugin\CyberpunkTCG\Game\State\DieIdentity;
use App\Plugin\CyberpunkTCG\Game\State\DieShape;
use App\Plugin\CyberpunkTCG\Game\State\GameState;
use App\Plugin\CyberpunkTCG\Game\State\Readiness;
use App\Plugin\CyberpunkTCG\Game\State\ZoneKind;
use PHPUnit\Framework\TestCase;

/**
 * The three other requests of the turn (cyberpunk E8/1.5) — the roll in (8.6.5.1), the React Step (9.7) and the Gig
 * stolen one at a time (11.5.1.4) — each condition offered and refused, and the request with one legal action.
 */
final class TurnRequestsTest extends TestCase
{
    public function test_the_roll_in_offers_every_gig_of_the_fixer_area_but_the_d20(): void
    {
        $offer = $this->offer(TurnStates::rollIn(...array_reverse(DieShape::cases())));

        self::assertSame(
            ['roll_gig:s0-d10', 'roll_gig:s0-d12', 'roll_gig:s0-d4', 'roll_gig:s0-d6', 'roll_gig:s0-d8'],
            $this->ids($offer),
        );
        $this->assertRefused($offer, 'roll_gig:s0-d20', '8.6.5.1.1');
        $this->assertRefused($offer, 'roll_gig:s1-d6', '8.6.5.1');
        $this->assertRefused($offer, 'roll_gig:s0-gig', '8.6.5.1');
    }

    public function test_the_d20_alone_in_the_fixer_area_is_the_one_legal_action(): void
    {
        $offer = $this->offer(TurnStates::rollIn(DieShape::D20));

        self::assertSame('roll_gig:s0-d20', $offer->single()?->id);
        $this->assertRefused($offer, 'roll_gig:s0-d4', '8.6.5.1');
        $twoLeft = $this->offer(TurnStates::rollIn(DieShape::D20, DieShape::D4));
        self::assertSame('roll_gig:s0-d4', $twoLeft->single()?->id);
        self::assertNull($this->offer(TurnStates::rollIn(DieShape::D4, DieShape::D6))->single());
    }

    public function test_the_react_step_offers_call_a_legend_and_its_closing_and_no_keyword(): void
    {
        $offer = $this->offer(TurnStates::react());

        // s1-m2 is a ready Unit of the defender: no {BLOCKER} opens at palier B (ADR 0692).
        self::assertSame([
            'end_react_step',
            'react_call_legend:s1-l1',
            'react_call_legend:s1-l2',
            'react_call_legend:s1-l3',
        ], $this->ids($offer));
        $this->assertRefused($offer, 'react_call_legend:s0-l1', '11.14.1.1', 1);
        $this->assertRefused($offer, 'call_legend:s1-l1', '9.7', 1);
        $this->assertRefused($offer, 'end_react_step', '9.7', 0);
    }

    public function test_a_defender_that_called_or_cannot_pay_only_closes_the_react_step(): void
    {
        $state = TurnStates::react();
        $called = $state->withSeat($state->seat(1)->withTurnActions(null, 's1-l3'));
        $offer = $this->offer($called);
        self::assertSame('end_react_step', $offer->single()?->id);
        $this->assertRefused($offer, 'react_call_legend:s1-l1', '11.14.2', 1);

        $legends = array_map(
            static fn ($card) => $card->withReadiness(Readiness::Spent),
            $state->seat(1)->cards(ZoneKind::Legends),
        );
        $broke = $this->offer($state->withSeat($state->seat(1)->withCards(ZoneKind::Legends, $legends)));
        self::assertSame('end_react_step', $broke->single()?->id);
        $this->assertRefused($broke, 'react_call_legend:s1-l1', '11.1.2', 1);
    }

    public function test_the_steal_offers_the_next_gig_never_one_chosen_whoever_owns_it(): void
    {
        $offer = $this->offer(TurnStates::steal());

        self::assertSame('steal_gig:s0-d6', $offer->single()?->id);
        $this->assertRefused($offer, 'steal_gig:s1-d4', '11.5.1.4.2');
        $this->assertRefused($offer, 'steal_gig:s1-d6', '11.5.1.4');
        $this->assertRefused($offer, 'steal_gig:s0-d6', '11.5.1.4', 1);
    }

    public function test_a_die_and_a_gig_area_are_named_apart_from_any_card(): void
    {
        self::assertSame('s1-d12', Designation::die(new DieIdentity(1, DieShape::D12)));
        self::assertEquals(new DieIdentity(0, DieShape::D20), Designation::dieOf('s0-d20'));
        self::assertNull(Designation::dieOf('s0-d7'));
        self::assertNull(Designation::dieOf('s0-m01'));
        self::assertSame(1, Designation::gigAreaOf(Designation::gigArea(1)));
        self::assertNull(Designation::gigAreaOf('s1-l1'));
    }

    public function test_an_identifier_reads_back_into_its_action_or_into_nothing(): void
    {
        self::assertEquals(new LegalAction(ActionKind::PlayGear, ['s0-m3', 's0-m5']), LegalAction::parse(
            'play_gear:s0-m3,s0-m5',
        ));
        self::assertEquals(new LegalAction(ActionKind::PassTurn), LegalAction::parse('pass_turn'));
        self::assertNull(LegalAction::parse('blocker:s0-m5'));
        self::assertNull(LegalAction::parse('attack:s0-m5,'));
    }

    /** The keywords open four actions (E8/2.22), each under its rule and its request — and no other action does. */
    public function test_the_keywords_open_four_actions_under_their_rules(): void
    {
        $opened = [];
        foreach (ActionKind::cases() as $kind) {
            if (1 === preg_match('/block|quick|solo|react_play|react_activate/i', $kind->value)) {
                $opened[$kind->value] = [$kind->rule(), $kind->request()->value];
            }
        }

        self::assertSame([
            'go_solo' => ['11.29.1', 'main_phase'],
            'block' => ['9.9', 'react'],
            'react_play_program' => ['9.10.1', 'react'],
            'react_activate' => ['9.10', 'react'],
        ], $opened);
    }

    private function offer(GameState $state): Offer
    {
        $offer = LegalActions::offer($state, new SlugCharacteristics());
        self::assertNotNull($offer);

        return $offer;
    }

    /** @return list<string> */
    private function ids(Offer $offer): array
    {
        return array_map(static fn (LegalAction $action): string => $action->id, $offer->actions);
    }

    private function assertRefused(Offer $offer, string $id, string $rule, int $seat = 0): void
    {
        $verdict = $offer->judge($seat, $id);
        self::assertFalse($verdict->isAccepted(), $id);
        self::assertSame($rule, $verdict->rule, $id . ': ' . $verdict->reason);
    }
}
