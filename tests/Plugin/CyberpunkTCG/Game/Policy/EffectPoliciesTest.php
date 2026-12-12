<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Game\Policy;

use App\Plugin\CyberpunkTCG\Game\Ability\Abilities;
use App\Plugin\CyberpunkTCG\Game\Policy\CpuBehaviour;
use App\Plugin\CyberpunkTCG\Game\Policy\FirstServed;
use App\Plugin\CyberpunkTCG\Game\Policy\HighestNumber;
use App\Plugin\CyberpunkTCG\Game\Policy\PolicyName;
use App\Plugin\CyberpunkTCG\Game\Request\Effect\EffectOffer;
use App\Plugin\CyberpunkTCG\Game\Request\LegalAction;
use App\Plugin\CyberpunkTCG\Game\Request\Offer;
use App\Plugin\CyberpunkTCG\Game\Request\PendingRequest;
use App\Plugin\CyberpunkTCG\Game\Request\RequestKind;
use App\Plugin\CyberpunkTCG\Game\State\DieIdentity;
use App\Plugin\CyberpunkTCG\Game\State\DieShape;
use App\Plugin\CyberpunkTCG\Game\State\Effect\Binding;
use App\Plugin\CyberpunkTCG\Game\State\GameState;
use App\Tests\Plugin\CyberpunkTCG\Game\Request\EffectStates;
use App\Tests\Plugin\CyberpunkTCG\Game\Request\SlugCharacteristics;
use PHPUnit\Framework\TestCase;

/**
 * `baseline` answers the five requests of the effects (cyberpunk E8/3.3, ADR 0698): it applies every optional effect,
 * takes the first selection and the first option served, the highest number, and its pending effects in their order
 * of arrival — on the offers the engine builds (E8/1.8) and on offers written by hand.
 */
final class EffectPoliciesTest extends TestCase
{
    public function test_it_applies_every_optional_effect(): void
    {
        $profile = CpuBehaviour::Baseline->profile();
        foreach ([['apply_effect', 'decline_effect'], ['decline_effect', 'apply_effect']] as $ids) {
            $answer = $profile->answer($this->offer(RequestKind::OptionalEffect, $ids));
            self::assertSame('apply_effect', $answer->actionId);
            self::assertSame('apply_effect', $answer->decidedBy);
        }
    }

    /** « up to 2 » among three Units: the largest selection of the first two, never `choose_no_target`. */
    public function test_it_takes_the_first_targets_the_engine_serves(): void
    {
        $abilities = EffectStates::abilities([EffectStates::instruction('defeat', ['target' => [
            'quantifier' => 'up_to', 'count' => 2, 'allegiance' => 'friendly', 'types' => ['unit'], 'text' => 'Units',
        ]])]);
        $answer = CpuBehaviour::Baseline->profile()->answer(
            $this->engineOffer(EffectStates::resolving(RequestKind::ChooseTargets), $abilities),
        );

        self::assertSame('choose_targets:s0-m5,s0-m6', $answer->actionId);
        self::assertSame('first_targets', $answer->decidedBy);
    }

    /** The order served is the order: a hand-written offer served `s1-m9` first is answered `s1-m9`. */
    public function test_the_first_served_is_the_place_in_the_offer_not_the_identifier(): void
    {
        $profile = CpuBehaviour::Baseline->profile();
        $cases = [
            [RequestKind::ChooseTargets, ['choose_targets:s1-m9', 'choose_targets:s1-m1', 'choose_no_target']],
            [RequestKind::ChooseOption, ['choose_option:o1', 'choose_option:o0']],
            [RequestKind::OrderEffects, ['resolve_effect:e7', 'resolve_effect:e2']],
            [RequestKind::OrderReplacements, ['apply_replacement:r1', 'apply_replacement:r0']],
        ];
        foreach ($cases as [$kind, $ids]) {
            self::assertSame($ids[0], $profile->answer($this->offer($kind, $ids))->actionId, $kind->value);
        }
    }

    public function test_it_takes_the_option_printed_first(): void
    {
        $draw = EffectStates::instruction('draw', ['amount' => ['value' => 1]]);
        $choice = ['kind' => 'choice', 'mode' => 'one', 'text' => 'Choose one effect', 'options' => [
            ['text' => 'a', 'effects' => [$draw]], ['text' => 'b', 'effects' => [$draw]],
        ]];
        $answer = CpuBehaviour::Baseline->profile()->answer($this->engineOffer(
            EffectStates::resolving(RequestKind::ChooseOption),
            EffectStates::abilities([$choice]),
        ));

        self::assertSame('choose_option:o0', $answer->actionId);
        self::assertSame('first_option', $answer->decidedBy);
    }

    /** « by up to 4 » is chosen at 4, and an adjustment « by up to 1 » at +1 — the highest, also served first. */
    public function test_it_chooses_up_to_n_at_n(): void
    {
        $increase = EffectStates::instruction('increase', [
            'target' => ['quantifier' => 'a', 'types' => ['gig'], 'text' => 'a Gig'],
            'amount' => ['value' => 4, 'upTo' => true],
        ]);
        $done = [new Binding('effects.0.target', [], [new DieIdentity(1, DieShape::D4)])];
        $state = EffectStates::resolving(RequestKind::ChooseNumber, done: $done);
        $profile = CpuBehaviour::Baseline->profile();

        $number = $profile->answer($this->engineOffer($state, EffectStates::abilities([$increase])));
        self::assertSame('choose_number:n1', $number->actionId); // the d4 shows 3: the highest its faces allow (6.3.3)
        self::assertSame('highest_number', $number->decidedBy);

        $adjust = [...$increase, 'verb' => 'adjust', 'amount' => ['value' => 1, 'upTo' => true]];
        $signed = $profile->answer($this->engineOffer($state, EffectStates::abilities([$adjust])));
        self::assertSame('choose_number:n1', $signed->actionId);
    }

    /** The number is read, never its place: a hand-written offer that serves 0 first is still answered N. */
    public function test_the_highest_number_whatever_the_order_served(): void
    {
        $ids = ['choose_number:n0', 'choose_number:n-3', 'choose_number:n2', 'choose_number:n3', 'choose_number:n1'];
        $answer = CpuBehaviour::Baseline->profile()->answer($this->offer(RequestKind::ChooseNumber, $ids));

        self::assertSame('choose_number:n3', $answer->actionId);
    }

    public function test_it_resolves_its_pending_effects_in_their_order_of_arrival(): void
    {
        $abilities = EffectStates::abilities([EffectStates::instruction('draw')]);
        $answer = CpuBehaviour::Baseline->profile()->answer($this->engineOffer(EffectStates::pending(3), $abilities));

        self::assertSame('resolve_effect:e1', $answer->actionId);
        self::assertSame('first_arrived_effect', $answer->decidedBy);
    }

    /** E8/2.23.4, 10.28.1: among the replacements of one action, the first met — the order of the areas. */
    public function test_it_applies_the_first_replacement_met(): void
    {
        $offer = $this->offer(RequestKind::OrderReplacements, ['apply_replacement:r0', 'apply_replacement:r1']);
        $answer = CpuBehaviour::Baseline->profile()->answer($offer);

        self::assertSame('apply_replacement:r0', $answer->actionId);
        self::assertSame('first_met_replacement', $answer->decidedBy);
    }

    public function test_a_policy_of_the_effects_refuses_the_offer_of_another_request(): void
    {
        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage(
            'The policy `highest_number` answers a `choose_number` request, not `choose_option`.',
        );

        $options = ['choose_option:o0', 'choose_option:o1'];
        (new HighestNumber())->choose($this->offer(RequestKind::ChooseOption, $options));
    }

    public function test_the_first_served_is_only_the_policy_of_a_served_request(): void
    {
        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage('The policy `highest_number` does not take the first served.');

        new FirstServed(PolicyName::HighestNumber);
    }

    private function engineOffer(GameState $state, Abilities $abilities): Offer
    {
        $request = $state->request;
        self::assertNotNull($request);
        $offer = (new EffectOffer(new SlugCharacteristics(), $abilities))->offer($state, $request);
        self::assertNotNull($offer);
        self::assertTrue($offer->served);

        return $offer;
    }

    /** @param list<string> $ids */
    private function offer(RequestKind $kind, array $ids): Offer
    {
        return new Offer(new PendingRequest(0, $kind), array_map(
            static fn (string $id): LegalAction => LegalAction::parse($id) ?? throw new \LogicException($id),
            $ids,
        ));
    }
}
