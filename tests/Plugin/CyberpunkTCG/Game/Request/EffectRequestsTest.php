<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Game\Request;

use App\Plugin\CyberpunkTCG\Game\Ability\Abilities;
use App\Plugin\CyberpunkTCG\Game\Ability\LineGenre;
use App\Plugin\CyberpunkTCG\Game\Request\Effect\EffectOffer;
use App\Plugin\CyberpunkTCG\Game\Request\Effect\UnreadTarget;
use App\Plugin\CyberpunkTCG\Game\Request\LegalAction;
use App\Plugin\CyberpunkTCG\Game\Request\LegalActions;
use App\Plugin\CyberpunkTCG\Game\Request\Offer;
use App\Plugin\CyberpunkTCG\Game\Request\RequestKind;
use App\Plugin\CyberpunkTCG\Game\State\CardInstance;
use App\Plugin\CyberpunkTCG\Game\State\DieIdentity;
use App\Plugin\CyberpunkTCG\Game\State\DieShape;
use App\Plugin\CyberpunkTCG\Game\State\Effect\Binding;
use App\Plugin\CyberpunkTCG\Game\State\GameState;
use App\Plugin\CyberpunkTCG\Game\State\GameStateInvariants;
use App\Plugin\CyberpunkTCG\Game\State\ZoneKind;
use PHPUnit\Framework\TestCase;

/**
 * The requests an effect asks a seat (cyberpunk E8/1.8), each offered on a state written by hand with its answers in
 * the order served, and refused with the rule of its choice; 10.7 — no legal option, no request.
 */
final class EffectRequestsTest extends TestCase
{
    private const array DEFEAT_RIVAL_UNIT = ['target' => [
        'quantifier' => 'a', 'allegiance' => 'rival', 'types' => ['unit'], 'text' => 'a rival Unit',
        'filters' => [['property' => 'power', 'comparison' => 'le', 'value' => 4, 'text' => 'power 4 or less']],
    ]];

    public function test_a_may_offers_to_apply_then_to_decline_and_says_what_it_is_about(): void
    {
        $abilities = EffectStates::abilities([EffectStates::instruction('defeat', [
            'modality' => 'may',
            'target' => ['quantifier' => 'a', 'allegiance' => 'friendly', 'types' => ['gear'], 'text' => 'a Gear'],
        ])]);
        $offer = $this->offer(EffectStates::resolving(RequestKind::OptionalEffect), $abilities);

        self::assertSame(['apply_effect', 'decline_effect'], self::ids($offer));
        self::assertTrue($offer->served);
        self::assertSame([
            'effect' => 1, 'source' => 's0-m5', 'card' => 'unit-3', 'line' => 0, 'at' => 'effects.0.modality',
            'text' => 'defeat it', 'rule' => '2.1.1', 'min' => null, 'max' => null,
        ], $offer->toArray()['request']['effect']);
        self::assertSame('2.1.1', $offer->judge(0, 'choose_number:n1')->rule);
        self::assertSame('2.1.1', $offer->judge(1, 'apply_effect')->rule, 'seat 1 is not asked');
    }

    public function test_an_optional_cost_and_an_optional_replacement_cite_their_own_rule(): void
    {
        $pay = [EffectStates::instruction('pay', ['modality' => 'may', 'amount' => ['value' => 2]])];
        $offer = $this->offer(EffectStates::resolving(RequestKind::OptionalEffect), EffectStates::abilities($pay));
        self::assertSame('2.7', $offer->ask?->rule);

        $may = [EffectStates::instruction('defeat', ['modality' => 'may'])];
        $replace = EffectStates::abilities($may, LineGenre::Replacement);
        $state = EffectStates::resolving(RequestKind::OptionalEffect);
        self::assertSame('10.26', $this->offer($state, $replace)->ask?->rule);
    }

    /** 10.6.1, 10.27: a « may » that cannot happen at all is not asked — 3 €$ payable, 5 asked; no rival Gear. */
    public function test_a_may_that_cannot_happen_is_not_asked(): void
    {
        $state = EffectStates::resolving(RequestKind::OptionalEffect);
        $pay = [EffectStates::instruction('pay', ['modality' => 'may', 'amount' => ['value' => 5]])];
        $gear = [EffectStates::instruction('defeat', ['modality' => 'may', 'target' => [
            'quantifier' => 'a', 'allegiance' => 'rival', 'types' => ['gear'], 'text' => 'a rival Gear',
        ]])];

        self::assertNull($this->offerOrNull($state, EffectStates::abilities($pay)));
        self::assertNull($this->offerOrNull($state, EffectStates::abilities($gear)));
    }

    public function test_one_target_among_the_rival_units_the_number_asked_and_nothing_less(): void
    {
        $abilities = EffectStates::abilities([EffectStates::instruction('defeat', self::DEFEAT_RIVAL_UNIT)]);
        $offer = $this->offer(EffectStates::resolving(RequestKind::ChooseTargets), $abilities);

        self::assertSame(['choose_targets:s1-m1', 'choose_targets:s1-m2'], self::ids($offer));
        self::assertSame(['effects.0.target', 1, 1], [$offer->ask?->at, $offer->ask?->min, $offer->ask?->max]);
        self::assertSame('10.31.2', $offer->judge(0, 'choose_no_target')->rule);
        self::assertSame('10.31.2', $offer->judge(0, 'choose_targets:s0-m5')->rule);
        self::assertSame('10.31.2', $offer->judge(0, 'choose_targets:s1-m1,s1-m2')->rule);
    }

    /** 10.31.2, 2.8, ADR 0698: « up to 2 » serves the largest selections first, in the written order, none last. */
    public function test_up_to_two_serves_the_largest_selections_first_and_none_last(): void
    {
        $abilities = EffectStates::abilities([EffectStates::instruction('defeat', ['target' => [
            'quantifier' => 'up_to', 'count' => 2, 'allegiance' => 'friendly', 'types' => ['unit'], 'text' => 'Units',
        ]])]);
        $offer = $this->offer(EffectStates::resolving(RequestKind::ChooseTargets), $abilities);

        self::assertSame([
            'choose_targets:s0-m5,s0-m6', 'choose_targets:s0-m5,s0-m7', 'choose_targets:s0-m6,s0-m7',
            'choose_targets:s0-m5', 'choose_targets:s0-m6', 'choose_targets:s0-m7', 'choose_no_target',
        ], self::ids($offer));
        self::assertSame('10.31.2', $offer->judge(0, 'choose_targets:s0-m6,s0-m5')->rule, 'the order served');
        self::assertSame('10.31.2', $offer->judge(0, 'choose_targets:s0-m5,s0-m5')->rule, 'named twice');
    }

    /** 10.7: a target with no legal option asks nothing — and a request open on such a state is a defect. */
    public function test_no_legal_target_asks_nothing(): void
    {
        $abilities = EffectStates::abilities([EffectStates::instruction('defeat', ['target' => [
            'quantifier' => 'a', 'allegiance' => 'rival', 'types' => ['unit'], 'text' => 'a rival Unit',
            'filters' => [['property' => 'cost', 'comparison' => 'ge', 'value' => 9, 'text' => 'cost 9 or more']],
        ]])]);
        $state = EffectStates::resolving(RequestKind::ChooseTargets);

        self::assertNull($this->offerOrNull($state, $abilities));
        $this->expectExceptionMessage('10.7 asks nothing');
        LegalActions::offer($state, new SlugCharacteristics(), $abilities);
    }

    /** ADR 0537, 5.3.2.5, 11.17.4.1: among the cards searched — one to add, a Gear to reveal or nothing found. */
    public function test_a_choice_among_the_cards_searched(): void
    {
        $search = EffectStates::instruction('search', ['target' => [
            'quantifier' => 'the', 'count' => 2, 'types' => ['card'], 'zone' => 'deck', 'text' => 'the top 2 cards',
        ]]);
        $state = $this->withDeck(EffectStates::resolving(
            RequestKind::ChooseTargets,
            next: 'effects.1',
            done: [new Binding('effects.0', ['s0-m11', 's0-m12'])],
        ));
        $add = EffectStates::instruction('add', [
            'target' => ['count' => 1, 'text' => '1'],
            'source' => $search['target'],
        ]);
        $gear = EffectStates::instruction('reveal', [
            'target' => ['quantifier' => 'a', 'types' => ['gear'], 'text' => 'a Gear'],
            'source' => $search['target'],
        ]);

        $one = $this->offer($state, EffectStates::abilities([$search, $add]));
        self::assertSame(['choose_targets:s0-m11', 'choose_targets:s0-m12'], self::ids($one));
        $found = $this->offer($state, EffectStates::abilities([$search, $gear]));
        self::assertSame(['choose_targets:s0-m12', 'choose_no_target'], self::ids($found));
    }

    /** 10.2.2: « A Rival discards 1 » — the rival chooses the card, among its own hand; seat 0 is not the one asked. */
    public function test_the_rival_chooses_what_it_discards(): void
    {
        $abilities = EffectStates::abilities([EffectStates::instruction('discard', [
            'actor' => ['quantifier' => 'a', 'players' => ['rival'], 'text' => 'A Rival'],
            'target' => ['count' => 1, 'text' => '1'],
        ])]);
        $state = $this->withRivalHand(EffectStates::resolving(RequestKind::ChooseTargets, 1));

        self::assertSame(['choose_targets:s1-m9'], self::ids($this->offer($state, $abilities)));
        $this->expectExceptionMessage('10.2.2');
        $this->offer($this->withRivalHand(EffectStates::resolving(RequestKind::ChooseTargets)), $abilities);
    }

    /** A Gig by its die `s1-d4`, then « by up to 4 » from 4 down to 0, and an adjustment signed. */
    public function test_a_gig_then_a_number_up_to_n_from_the_largest(): void
    {
        $increase = EffectStates::instruction('increase', [
            'target' => ['quantifier' => 'a', 'types' => ['gig'], 'text' => 'a Gig'],
            'amount' => ['value' => 4, 'upTo' => true],
        ]);
        $gig = $this->offer(EffectStates::resolving(RequestKind::ChooseTargets), EffectStates::abilities([$increase]));
        self::assertSame(['choose_targets:s1-d4'], self::ids($gig));

        $done = [new Binding('effects.0.target', [], [new DieIdentity(1, DieShape::D4)])];
        $number = $this->offer(
            EffectStates::resolving(RequestKind::ChooseNumber, done: $done),
            EffectStates::abilities([$increase]),
        );
        // E8/2.16, 6.3.3: the d4 shows 3, so « up to 4 » offers what its faces allow — 1, then 0 (2.8, FAQ A154)
        self::assertSame(['n1', 'n0'], self::designated($number));
        self::assertSame(['effects.0.amount', 0, 1], [$number->ask?->at, $number->ask?->min, $number->ask?->max]);
        self::assertSame('10.31.3', $number->judge(0, 'choose_number:n2')->rule);

        $adjust = EffectStates::abilities([
            [...$increase, 'verb' => 'adjust', 'amount' => ['value' => 1, 'upTo' => true]],
        ]);
        $signed = $this->offer(EffectStates::resolving(RequestKind::ChooseNumber, done: $done), $adjust);
        self::assertSame(['n1', 'n-1', 'n0'], self::designated($signed));
    }

    public function test_an_option_of_a_choice_in_printed_order_a_rival_chooser_and_both_asks_nothing(): void
    {
        $draw = EffectStates::instruction('draw', ['amount' => ['value' => 1]]);
        $choice = ['kind' => 'choice', 'mode' => 'one', 'text' => 'Choose one effect', 'options' => [
            ['text' => 'a', 'effects' => [$draw]], ['text' => 'b', 'effects' => [$draw]],
        ]];
        $offer = $this->offer(EffectStates::resolving(RequestKind::ChooseOption), EffectStates::abilities([$choice]));
        self::assertSame(['choose_option:o0', 'choose_option:o1'], self::ids($offer));
        self::assertSame('10.31', $offer->judge(0, 'choose_option:o2')->rule);

        $rival = [...$choice, 'mode' => 'whether', 'chooser' => [
            'quantifier' => 'a', 'players' => ['rival'], 'text' => 'A Rival',
        ]];
        $asked = $this->offer(EffectStates::resolving(RequestKind::ChooseOption, 1), EffectStates::abilities([$rival]));
        self::assertSame(1, $asked->request->seat);
        $both = [...$choice, 'mode' => 'both'];
        $state = EffectStates::resolving(RequestKind::ChooseOption);
        self::assertNull($this->offerOrNull($state, EffectStates::abilities([$both])));
    }

    public function test_a_card_type_is_an_option_and_a_choice_inside_an_option_is_reached_by_its_place(): void
    {
        $type = EffectStates::instruction('choose', ['target' => [
            'quantifier' => 'a', 'types' => ['card_type'], 'text' => 'a card type',
        ]]);
        $offer = $this->offer(EffectStates::resolving(RequestKind::ChooseOption), EffectStates::abilities([$type]));
        self::assertSame(['legend', 'unit', 'gear', 'program'], self::designated($offer));

        $inner = ['kind' => 'choice', 'mode' => 'one', 'text' => 'Choose', 'options' => [
            ['text' => 'a', 'effects' => [EffectStates::instruction('defeat', self::DEFEAT_RIVAL_UNIT)]],
        ]];
        $deep = $this->offer(
            EffectStates::resolving(RequestKind::ChooseTargets, next: 'effects.0.options.0.effects.0'),
            EffectStates::abilities([$inner]),
        );
        self::assertSame('effects.0.options.0.effects.0.target', $deep->ask?->at);
    }

    /** 10.12: two pending effects or more, served in their order of arrival; one asks nothing. */
    public function test_the_order_of_ones_pending_effects(): void
    {
        $abilities = EffectStates::abilities([EffectStates::instruction('draw')]);
        $offer = $this->offer(EffectStates::pending(3), $abilities);

        self::assertSame(['resolve_effect:e1', 'resolve_effect:e2', 'resolve_effect:e3'], self::ids($offer));
        self::assertNull($offer->ask);
        self::assertSame('10.12', $offer->judge(0, 'resolve_effect:e4')->rule);
        self::assertNull($this->offerOrNull(EffectStates::pending(1), $abilities));
    }

    /** 10.11.1 admits the requests of the effects, and only while an effect resolves or waits. */
    public function test_the_invariants_admit_the_effect_requests_at_their_moment_only(): void
    {
        self::assertSame([], GameStateInvariants::violations(EffectStates::resolving(RequestKind::ChooseTargets)));
        self::assertSame([], GameStateInvariants::violations(EffectStates::pending(2)));
        $idle = TurnStates::main()->withRequest(EffectStates::resolving(RequestKind::ChooseNumber)->request);
        self::assertContains(
            'The `choose_number` request is asked while an effect resolves (10.31).',
            GameStateInvariants::violations($idle),
        );
        self::assertContains(
            'Seat 0 chooses among its pending effects only when it has several (10.12).',
            GameStateInvariants::violations(EffectStates::pending(1)),
        );
    }

    /** A form not read yet throws, naming it, rather than answer « no candidate » (10.7 said in silence). */
    public function test_a_target_form_not_read_yet_throws(): void
    {
        $abilities = EffectStates::abilities([EffectStates::instruction('defeat', ['target' => [
            'quantifier' => 'a', 'designates' => 'equipped_card', 'types' => ['unit'], 'text' => 'the equipped Unit',
        ]])]);

        $this->expectException(UnreadTarget::class);
        $this->expectExceptionMessage('its key `designates`');
        $this->offer(EffectStates::resolving(RequestKind::ChooseTargets), $abilities);
    }

    private function offer(GameState $state, Abilities $abilities): Offer
    {
        $offer = $this->offerOrNull($state, $abilities);
        self::assertNotNull($offer);

        return $offer;
    }

    private function offerOrNull(GameState $state, Abilities $abilities): ?Offer
    {
        $request = $state->request;
        self::assertNotNull($request);

        return (new EffectOffer(new SlugCharacteristics(), $abilities))->offer($state, $request);
    }

    /** @return list<string> */
    private static function ids(Offer $offer): array
    {
        return array_map(static fn (LegalAction $action): string => $action->id, $offer->actions);
    }

    /** @return list<string> */
    private static function designated(Offer $offer): array
    {
        return array_map(static fn (LegalAction $action): string => $action->designates[0], $offer->actions);
    }

    private function withDeck(GameState $state): GameState
    {
        $deck = [
            new CardInstance('s0-m11', 'unit-1-c', 0),
            new CardInstance('s0-m12', 'gear-1-sell', 0),
        ];

        return $state->withSeat($state->seat(0)->withCards(ZoneKind::Deck, $deck)
            ->withCards(ZoneKind::Hand, array_values(array_filter(
                $state->seat(0)->cards(ZoneKind::Hand),
                static fn (CardInstance $card): bool => 's0-m3' !== $card->id,
            ))));
    }

    private function withRivalHand(GameState $state): GameState
    {
        return $state->withSeat($state->seat(1)->withCards(ZoneKind::Hand, [new CardInstance('s1-m9', 'unit-2', 1)]));
    }
}
