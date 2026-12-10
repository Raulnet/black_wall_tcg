<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Game\Policy;

use App\Plugin\CyberpunkTCG\Game\Policy\CpuBehaviour;
use App\Plugin\CyberpunkTCG\Game\Policy\GivesAnswer;
use App\Plugin\CyberpunkTCG\Game\Policy\NoPolicyForRequest;
use App\Plugin\CyberpunkTCG\Game\Policy\PolicyAnswer;
use App\Plugin\CyberpunkTCG\Game\Policy\PolicyName;
use App\Plugin\CyberpunkTCG\Game\Policy\SeatProfile;
use App\Plugin\CyberpunkTCG\Game\Policy\UnknownCpuBehaviour;
use App\Plugin\CyberpunkTCG\Game\Request\ActionKind;
use App\Plugin\CyberpunkTCG\Game\Request\LegalAction;
use App\Plugin\CyberpunkTCG\Game\Request\LegalActions;
use App\Plugin\CyberpunkTCG\Game\Request\Offer;
use App\Plugin\CyberpunkTCG\Game\Request\PendingRequest;
use App\Plugin\CyberpunkTCG\Game\Request\RequestKind;
use App\Tests\Plugin\CyberpunkTCG\Game\State\States;
use PHPUnit\Framework\TestCase;

/**
 * The default CPU behaviour `baseline` answers the two requests of the setup (cyberpunk E8/3.1, ADR 0663): it goes
 * first (7.5.2) and keeps its hand (7.9.2), choosing by the kind of the action, never by its place. Its policies of
 * the turn (E8/3.2) are tested in {@see TurnPoliciesTest}; here, only that every request kind has one.
 */
final class BaselineTest extends TestCase
{
    public function test_baseline_goes_first_to_the_offer_the_engine_makes(): void
    {
        $answer = CpuBehaviour::Baseline->profile()->answer($this->engineOffer(1, RequestKind::FirstOrSecond));

        self::assertSame('go_first', $answer->actionId);
        self::assertSame('go_first', $answer->decidedBy);
        self::assertTrue($answer->isDecision());
    }

    public function test_baseline_keeps_its_hand_to_the_offer_the_engine_makes(): void
    {
        foreach ([0, 1] as $seat) {
            $answer = CpuBehaviour::Baseline->profile()->answer($this->engineOffer($seat, RequestKind::Mulligan));

            self::assertSame('keep_hand', $answer->actionId);
            self::assertSame('keep_hand', $answer->decidedBy);
        }
    }

    public function test_the_answer_does_not_depend_on_the_order_the_offer_was_built_in(): void
    {
        $profile = CpuBehaviour::Baseline->profile();
        $who = [[ActionKind::GoFirst, ActionKind::GoSecond], [ActionKind::GoSecond, ActionKind::GoFirst]];
        foreach ($who as $kinds) {
            $answer = $profile->answer($this->offer(0, RequestKind::FirstOrSecond, $kinds));
            self::assertSame('go_first', $answer->actionId);
        }
        $mulligan = [[ActionKind::KeepHand, ActionKind::UseMulligan], [ActionKind::UseMulligan, ActionKind::KeepHand]];
        foreach ($mulligan as $kinds) {
            self::assertSame('keep_hand', $profile->answer($this->offer(0, RequestKind::Mulligan, $kinds))->actionId);
        }
    }

    /** A policy that took the first action would answer `go_second` here; the admission reads the kind and raises. */
    public function test_a_policy_never_falls_back_on_the_action_in_first_place(): void
    {
        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage(
            'The policy `go_first` finds no `go_first` action in the `first_or_second` offer.',
        );

        $policy = new GivesAnswer(PolicyName::GoFirst);
        $policy->choose($this->offer(0, RequestKind::FirstOrSecond, [ActionKind::GoSecond]));
    }

    public function test_a_policy_refuses_the_offer_of_another_request(): void
    {
        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage('The policy `keep_hand` answers a `mulligan` request, not `first_or_second`.');

        (new GivesAnswer(PolicyName::KeepHand))->choose($this->engineOffer(0, RequestKind::FirstOrSecond));
    }

    public function test_an_offer_of_one_action_is_not_a_decision(): void
    {
        $answer = CpuBehaviour::Baseline->profile()->answer(
            $this->offer(1, RequestKind::FirstOrSecond, [ActionKind::GoSecond]),
        );

        self::assertSame('go_second', $answer->actionId);
        self::assertSame(PolicyAnswer::ONLY_LEGAL_ACTION, $answer->decidedBy);
        self::assertFalse($answer->isDecision());
    }

    public function test_a_request_without_a_policy_raises_with_its_name(): void
    {
        $profile = new SeatProfile(CpuBehaviour::Baseline, new GivesAnswer(PolicyName::GoFirst));

        $this->expectException(NoPolicyForRequest::class);
        $this->expectExceptionMessage('The behaviour `baseline` has no policy for the `mulligan` request (7.9.2).');

        $profile->answer($this->offer(0, RequestKind::Mulligan, [ActionKind::KeepHand]));
    }

    public function test_a_profile_refuses_two_policies_for_one_request(): void
    {
        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage('The behaviour `baseline` has two policies for the `mulligan` request.');

        $keep = new GivesAnswer(PolicyName::KeepHand);
        new SeatProfile(CpuBehaviour::Baseline, $keep, $keep);
    }

    public function test_baseline_has_a_policy_for_every_request_kind(): void
    {
        $profile = CpuBehaviour::Baseline->profile();

        self::assertSame(PolicyName::GoFirst, $profile->policyFor(RequestKind::FirstOrSecond)->name());
        self::assertSame(PolicyName::KeepHand, $profile->policyFor(RequestKind::Mulligan)->name());
        foreach (RequestKind::cases() as $kind) {
            if (!$kind->isEffect()) {
                self::assertSame($kind, $profile->policyFor($kind)->name()->answers());
            }
        }
    }

    /** The requests of the effects (E8/1.8) have their policies by fiche 3.3: until then, asking one names it. */
    public function test_baseline_has_no_policy_for_the_requests_of_the_effects_yet(): void
    {
        $profile = CpuBehaviour::Baseline->profile();
        foreach (RequestKind::cases() as $kind) {
            if (!$kind->isEffect()) {
                continue;
            }
            try {
                $profile->policyFor($kind);
                self::fail($kind->value);
            } catch (NoPolicyForRequest $refusal) {
                self::assertStringContainsString($kind->value, $refusal->getMessage());
            }
        }
    }

    public function test_the_closed_list_of_behaviours_and_its_default(): void
    {
        // The list (`cases()`), the default and `fromName('baseline')` are typed so precisely that PHPStan proves them:
        // only what it cannot prove is asserted.
        self::assertSame('Baseline', CpuBehaviour::Baseline->label());
        self::assertStringContainsString('garde sa main', CpuBehaviour::Baseline->description());
    }

    public function test_an_unknown_behaviour_is_refused(): void
    {
        $this->expectException(UnknownCpuBehaviour::class);
        $this->expectExceptionMessage('Unknown CPU behaviour "keep": expected baseline.');

        CpuBehaviour::fromName('keep');
    }

    public function test_each_policy_is_named_after_the_answer_it_gives(): void
    {
        $admissions = 0;
        foreach (PolicyName::cases() as $policy) {
            $gives = $policy->gives();
            if (null !== $gives) {
                self::assertSame($policy->value, $gives->value);
                self::assertSame($policy->answers(), $gives->request());
                ++$admissions;
            }
        }
        self::assertSame(3, $admissions);
    }

    private function engineOffer(int $seat, RequestKind $kind): Offer
    {
        $state = States::placed();
        if (RequestKind::Mulligan === $kind) {
            $state = $state->withFirstPlayer($seat);
        }
        $offer = LegalActions::offer($state->withRequest(new PendingRequest($seat, $kind)));
        self::assertNotNull($offer);

        return $offer;
    }

    /** @param list<ActionKind> $kinds */
    private function offer(int $seat, RequestKind $kind, array $kinds): Offer
    {
        return new Offer(
            new PendingRequest($seat, $kind),
            array_map(static fn (ActionKind $action): LegalAction => new LegalAction($action), $kinds),
        );
    }
}
