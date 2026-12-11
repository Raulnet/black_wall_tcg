<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Game\Policy;

use App\Plugin\CyberpunkTCG\Game\Policy\CpuBehaviour;
use App\Plugin\CyberpunkTCG\Game\Policy\FirstDie;
use App\Plugin\CyberpunkTCG\Game\Policy\GivesAnswer;
use App\Plugin\CyberpunkTCG\Game\Policy\PolicyAnswer;
use App\Plugin\CyberpunkTCG\Game\Policy\PolicyName;
use App\Plugin\CyberpunkTCG\Game\Policy\SellCallPlayActivateAttackPass;
use App\Plugin\CyberpunkTCG\Game\Request\ActionKind;
use App\Plugin\CyberpunkTCG\Game\Request\LegalAction;
use App\Plugin\CyberpunkTCG\Game\Request\LegalActions;
use App\Plugin\CyberpunkTCG\Game\Request\Offer;
use App\Plugin\CyberpunkTCG\Game\Request\PendingRequest;
use App\Plugin\CyberpunkTCG\Game\Request\RequestKind;
use App\Plugin\CyberpunkTCG\Game\State\DieShape;
use App\Plugin\CyberpunkTCG\Game\State\GameState;
use App\Plugin\CyberpunkTCG\Game\State\Readiness;
use App\Plugin\CyberpunkTCG\Game\State\ZoneKind;
use App\Tests\Plugin\CyberpunkTCG\Game\Request\SlugCharacteristics;
use App\Tests\Plugin\CyberpunkTCG\Game\Request\TurnStates;
use PHPUnit\Framework\TestCase;

/**
 * `baseline` answers the four requests of the turn (cyberpunk E8/3.2, ADR 0693): the first legal action in an order
 * written in each policy, on the offers the engine makes and on offers built by hand in two orders.
 */
final class TurnPoliciesTest extends TestCase
{
    public function test_it_rolls_in_the_smallest_gig_not_the_first_identifier(): void
    {
        // The offer, sorted by identifier, starts with `roll_gig:s0-d10`; the d20 is not offered (8.6.5.1.1).
        $offer = $this->engineOffer(TurnStates::rollIn(DieShape::D10, DieShape::D20, DieShape::D4, DieShape::D12));
        self::assertSame('roll_gig:s0-d10', $offer->actions[0]->id);

        $answer = CpuBehaviour::Baseline->profile()->answer($offer);
        self::assertSame('roll_gig:s0-d4', $answer->actionId);
        self::assertSame('roll_smallest_gig', $answer->decidedBy);
    }

    public function test_it_rolls_the_d20_when_it_is_the_only_gig_left_without_deciding(): void
    {
        $answer = CpuBehaviour::Baseline->profile()->answer($this->engineOffer(TurnStates::rollIn(DieShape::D20)));

        self::assertSame('roll_gig:s0-d20', $answer->actionId);
        self::assertFalse($answer->isDecision());
    }

    public function test_it_sells_first_in_the_main_phase_the_engine_offers(): void
    {
        // The offer also holds two attacks, a Legend to call, four plays and `pass_turn` (MainPhaseOfferTest).
        $answer = CpuBehaviour::Baseline->profile()->answer($this->engineOffer(TurnStates::main()));

        self::assertSame('sell_for_turn:s0-m3', $answer->actionId);
        self::assertSame('sell_call_play_activate_attack_pass', $answer->decidedBy);
    }

    /** E8/3.3, ADR 0699: once the sale of the turn is made, `baseline` calls a Legend before it plays a card. */
    public function test_it_calls_a_legend_once_it_has_sold(): void
    {
        $main = TurnStates::main();
        $sold = $main->withSeat($main->seat(0)->withTurnActions('s0-m9', null));
        $answer = CpuBehaviour::Baseline->profile()->answer($this->engineOffer($sold));

        self::assertSame('call_legend:s0-l1', $answer->actionId);
        self::assertSame('sell_call_play_activate_attack_pass', $answer->decidedBy);
    }

    /**
     * E8/2.8, ADR 0694: the engine no longer offers a face-down Legend to the field, and `baseline` has nothing to
     * change — it reads the offer. A face-down Legend of numeric cost would come first by identity (`s0-l1`); the
     * first card it plays is the face-up `s0-l3`.
     */
    public function test_it_never_plays_a_face_down_legend_the_engine_no_longer_offers(): void
    {
        $main = TurnStates::main();
        $zero = $main->seat(0);
        $legends = $zero->cards(ZoneKind::Legends);
        $legends[0] = TurnStates::card('s0-l1', 'legend-1-sell', 0, false, Readiness::Ready);
        $sold = $main->withSeat($zero->withCards(ZoneKind::Legends, $legends)->withTurnActions('s0-m9', 's0-l2'));

        $answer = CpuBehaviour::Baseline->profile()->answer($this->engineOffer($sold));

        self::assertSame('play_legend:s0-l3', $answer->actionId);
        self::assertSame('sell_call_play_activate_attack_pass', $answer->decidedBy);
    }

    public function test_it_does_not_react(): void
    {
        $answer = CpuBehaviour::Baseline->profile()->answer($this->engineOffer(TurnStates::react()));

        self::assertSame('end_react_step', $answer->actionId);
        self::assertSame('end_react_step', $answer->decidedBy);
    }

    public function test_a_steal_of_one_die_left_is_not_a_decision(): void
    {
        $answer = CpuBehaviour::Baseline->profile()->answer($this->engineOffer(TurnStates::steal()));

        self::assertSame('steal_gig:s0-d6', $answer->actionId);
        self::assertSame(PolicyAnswer::ONLY_LEGAL_ACTION, $answer->decidedBy);
    }

    public function test_the_main_phase_order_whatever_the_order_the_offer_was_built_in(): void
    {
        $cases = [
            'sell before play' => [['play_unit:s0-m1', 'sell_for_turn:s0-m9', 'sell_for_turn:s0-m4', 'pass_turn'],
                'sell_for_turn:s0-m4'],
            'play the first card' => [['play_unit:s0-m2', 'play_gear:s0-m3,s0-m2', 'play_legend:s0-l3',
                'attack:s0-m2,s1-gig', 'pass_turn'], 'play_legend:s0-l3'],
            'a Gear on its first holder' => [['play_gear:s0-m3,s0-m5', 'play_gear:s0-m3,s0-l2', 'pass_turn'],
                'play_gear:s0-m3,s0-l2'],
            'the Gig area first' => [['attack:s0-m2,s1-m1', 'attack:s0-m5,s1-gig', 'attack:s0-m2,s1-gig',
                'pass_turn'], 'attack:s0-m2,s1-gig'],
            'a spent Unit else' => [['attack:s0-m5,s1-m1', 'attack:s0-m2,s1-m4', 'pass_turn'], 'attack:s0-m2,s1-m4'],
            'call before play' => [['play_unit:s0-m1', 'call_legend:s0-l2', 'call_legend:s0-l1', 'pass_turn'],
                'call_legend:s0-l1'],
            'sell before call' => [['call_legend:s0-l1', 'sell_for_turn:s0-m9', 'pass_turn'], 'sell_for_turn:s0-m9'],
            'activate after play' => [['activate:s0-m2,l0', 'play_program:s0-m7', 'pass_turn'], 'play_program:s0-m7'],
            'activate before attack' => [['attack:s0-m2,s1-gig', 'activate:s0-m4,l1', 'pass_turn'],
                'activate:s0-m4,l1'],
            'the first line by index' => [['activate:s0-m4,l10', 'activate:s0-m4,l2', 'activate:s0-m5,l0',
                'pass_turn'], 'activate:s0-m4,l2'],
        ];
        $profile = CpuBehaviour::Baseline->profile();
        foreach ($cases as $case => [$ids, $expected]) {
            foreach ([$ids, array_reverse($ids)] as $built) {
                $answer = $profile->answer($this->offer(0, RequestKind::MainPhase, $built));
                self::assertSame($expected, $answer->actionId, $case);
                self::assertTrue($answer->isDecision(), $case);
            }
        }
    }

    public function test_the_first_die_whatever_the_order_the_offer_was_built_in(): void
    {
        $profile = CpuBehaviour::Baseline->profile();
        $steal = ['steal_gig:s1-d10', 'steal_gig:s1-d4', 'steal_gig:s0-d4', 'steal_gig:s0-d20'];
        $roll = ['roll_gig:s0-d12', 'roll_gig:s0-d6', 'roll_gig:s0-d8'];
        foreach ([$steal, array_reverse($steal)] as $built) {
            $answer = $profile->answer($this->offer(0, RequestKind::Steal, $built));
            self::assertSame('steal_gig:s0-d4', $answer->actionId);
            self::assertSame('steal_first_gig', $answer->decidedBy);
        }
        foreach ([$roll, array_reverse($roll)] as $built) {
            self::assertSame('roll_gig:s0-d6', $profile->answer($this->offer(1, RequestKind::RollIn, $built))->actionId);
        }
    }

    public function test_an_ordered_policy_refuses_the_offer_of_another_request(): void
    {
        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage(
            'The policy `sell_call_play_activate_attack_pass` answers a `main_phase` request, not `react`.',
        );

        (new SellCallPlayActivateAttackPass())->choose($this->engineOffer(TurnStates::react()));
    }

    /**
     * Every answer of `main_phase` has its step, but `go_solo`: an offer of the engine always holds one, `pass_turn` at
     * least. `go_solo` (E8/2.22) came after the order was written (E8/3.3), whose code the fiche 2.22 does not change:
     * the policy leaves it, and answers what follows — `pass_turn` here.
     */
    public function test_every_answer_of_the_main_phase_has_a_step_of_the_order(): void
    {
        $policy = new SellCallPlayActivateAttackPass();
        $left = $policy->choose($this->offer(0, RequestKind::MainPhase, ['go_solo:s0-l1', 'pass_turn']));
        self::assertSame('pass_turn', $left->actionId, 'go_solo has no step of the order');
        $ordered = array_filter(
            RequestKind::MainPhase->answers(),
            static fn ($kind): bool => ActionKind::GoSolo !== $kind,
        );
        foreach ($ordered as $kind) {
            $id = match ($kind) {
                ActionKind::PassTurn => 'pass_turn',
                ActionKind::PlayGear, ActionKind::Attack => $kind->value . ':s0-m1,s1-gig',
                ActionKind::Activate => 'activate:s0-m1,l0',
                default => $kind->value . ':s0-m1',
            };
            $ids = array_values(array_unique([$id, 'pass_turn']));
            $answer = $policy->choose($this->offer(0, RequestKind::MainPhase, $ids));
            self::assertSame($id, $answer->actionId, $kind->value);
        }
    }

    public function test_a_policy_that_follows_an_order_is_not_an_admission_of_one_answer(): void
    {
        $ordered = [
            PolicyName::RollSmallestGig, PolicyName::SellCallPlayActivateAttackPass, PolicyName::StealFirstGig,
            PolicyName::FirstTargets, PolicyName::FirstOption, PolicyName::HighestNumber,
            PolicyName::FirstArrivedEffect,
        ];
        foreach ($ordered as $name) {
            try {
                new GivesAnswer($name);
                self::fail(sprintf('`%s` gives one answer.', $name->value));
            } catch (\LogicException $refused) {
                self::assertStringContainsString('follows an order', $refused->getMessage());
            }
        }

        $this->expectExceptionMessage('The policy `end_react_step` does not choose a die.');
        new FirstDie(PolicyName::EndReactStep);
    }

    private function engineOffer(GameState $state): Offer
    {
        $offer = LegalActions::offer($state, new SlugCharacteristics());
        self::assertNotNull($offer);

        return $offer;
    }

    /** @param list<string> $ids */
    private function offer(int $seat, RequestKind $kind, array $ids): Offer
    {
        return new Offer(new PendingRequest($seat, $kind), array_map(
            static fn (string $id): LegalAction => LegalAction::parse($id) ?? throw new \LogicException($id),
            $ids,
        ));
    }
}
