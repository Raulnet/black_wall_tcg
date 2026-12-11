<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Game\Effect;

use App\Plugin\CyberpunkTCG\Game\State\Attack;
use App\Plugin\CyberpunkTCG\Game\State\AttackStep;
use App\Plugin\CyberpunkTCG\Game\State\CardInstance;
use App\Plugin\CyberpunkTCG\Game\State\GameState;
use App\Plugin\CyberpunkTCG\Game\State\ZoneKind;
use App\Tests\Plugin\CyberpunkTCG\Game\Request\TurnStates;
use PHPUnit\Framework\TestCase;

/**
 * The forms of the verbs of the hand and the deck the corpus prints — cyberpunk E8/2.14: an optional fixed count
 * (FAQ A165), a choice in the trash, a return to the hand, a draw for each piece counted, a condition on the card a
 * Rival discarded, and an attack whose defender has left the field (9.6).
 */
final class HandAndDeckFormsTest extends TestCase
{
    private const array MAMAN = [
        ['kind' => 'instruction', 'verb' => 'discard', 'target' => [
            'count' => 2, 'types' => ['program'], 'text' => '2 Programs',
        ], 'modality' => 'may', 'text' => 'You may discard 2 Programs'],
        ['kind' => 'instruction', 'verb' => 'bottom_deck', 'target' => [
            'quantifier' => 'a', 'allegiance' => 'rival', 'states' => ['unequipped'], 'types' => ['unit'],
            'text' => 'a rival unequipped Unit',
        ], 'text' => 'bottom-deck a rival unequipped Unit', 'link' => 'if_you_do'],
    ];

    public function test_you_may_discard_2_programs_is_not_done_with_one(): void
    {
        $state = EffectGames::state();
        [$one, $asked] = HandAndDeckGames::run(EffectGames::referee($state, [LineAbilities::play(0, self::MAMAN)]), $state);
        self::assertSame([], $asked, 'FAQ A165: one Program cannot discard 2, so nothing is asked');
        self::assertSame(['s1-m1', 's1-m2'], HandAndDeckGames::zone($one, 1, ZoneKind::Field));

        $two = self::withHand($state, new CardInstance('s0-m30', 'program-1', 0));
        [$after] = HandAndDeckGames::run(EffectGames::referee($two, [LineAbilities::play(0, self::MAMAN)]), $two, [
            'apply_effect',
        ]);
        self::assertEqualsCanonicalizing(['s0-m4', 's0-m30'], HandAndDeckGames::zone($after, 0, ZoneKind::Trash));
        self::assertCount(1, HandAndDeckGames::zone($after, 1, ZoneKind::Field));
        self::assertCount(1, HandAndDeckGames::zone($after, 1, ZoneKind::Deck), '11.15.1.2: to its owner\'s deck');
        self::assertFalse($after->seat(1)->cards(ZoneKind::Deck)[0]->faceUp);
    }

    public function test_another_unit_is_added_from_the_trash_and_a_unit_returns_to_its_owner_s_hand(): void
    {
        $state = EffectGames::state();
        $state = $state->withSeat($state->seat(0)->withCards(ZoneKind::Trash, [
            new CardInstance('s0-m30', 'gear-1', 0, true),
            new CardInstance('s0-m31', 'unit-4', 0, true),
        ]));
        $lines = [LineAbilities::play(0, [
            ['kind' => 'instruction', 'verb' => 'add', 'target' => [
                'quantifier' => 'another', 'types' => ['unit'], 'text' => 'another Unit',
            ], 'from' => ['trash'], 'to' => 'hand', 'text' => 'Add another Unit from your trash to your hand'],
            ['kind' => 'instruction', 'verb' => 'return', 'target' => [
                'ref' => 'this', 'types' => ['unit'], 'text' => 'this Unit',
            ], 'to' => 'hand', 'zoneOwner' => 'owner', 'text' => 'return this Unit to its owner\'s hand'],
        ])];

        [$after] = HandAndDeckGames::run(EffectGames::referee($state, $lines), $state);

        self::assertSame(['s0-m30'], HandAndDeckGames::zone($after, 0, ZoneKind::Trash));
        self::assertSame(['s0-m31', EffectGames::PLAYED], array_slice(EffectGames::hand($after), 4));
        self::assertFalse($after->seat(0)->cards(ZoneKind::Hand)[4]->faceUp);
    }

    public function test_draw_1_for_each_friendly_gig_with_an_odd_value_counts_at_the_resolution(): void
    {
        $line = LineAbilities::draw(1, ['forEach' => [
            'quantifier' => 'each', 'filters' => [['property' => 'value', 'comparison' => 'odd', 'text' => 'odd']],
            'allegiance' => 'friendly', 'types' => ['gig'], 'text' => 'each friendly Gig with an odd value',
        ], 'countedAt' => 'resolution']);
        $state = EffectGames::state(5, [1, 4, 3]);

        [$after] = HandAndDeckGames::run(EffectGames::referee($state, [LineAbilities::play(0, [$line])]), $state);

        self::assertSame(['s0-m21', 's0-m22'], array_slice(EffectGames::hand($after), 4));
    }

    public function test_that_rival_discards_1_more_when_the_card_s_cost_equals_a_friendly_gig_value(): void
    {
        $rival = ['quantifier' => 'a', 'players' => ['rival'], 'text' => 'A Rival'];
        $lines = [LineAbilities::play(0, [
            ['kind' => 'instruction', 'verb' => 'discard', 'actor' => $rival, 'target' => ['count' => 1, 'text' => '1'],
                'text' => 'A Rival discards 1'],
            ['kind' => 'instruction', 'verb' => 'discard', 'actor' => ['ref' => 'that', 'players' => ['rival'],
                'text' => 'that Rival'], 'target' => ['count' => 1, 'text' => '1'], 'amount' => ['more' => true],
                'text' => 'that Rival discards 1 more', 'condition' => ['kind' => 'condition', 'test' => 'compare',
                    'left' => ['property' => 'cost', 'of' => ['quantifier' => 'the', 'verb' => 'discard',
                        'types' => ['card'], 'text' => 'the card'], 'text' => 'cost'],
                    'comparison' => 'eq', 'right' => ['property' => 'value', 'of' => ['quantifier' => 'a',
                        'allegiance' => 'friendly', 'types' => ['gig'], 'text' => 'a friendly Gig'], 'text' => 'v'],
                    'text' => 'the card\'s cost equals the value of a friendly Gig']],
        ])];
        foreach (['s1-m3' => 1, 's1-m4' => 2] as $chosen => $discarded) {
            $state = EffectGames::state(3, [2]);
            $state = $state->withSeat($state->seat(1)->withCards(ZoneKind::Hand, [
                new CardInstance('s1-m3', 'unit-5', 1),
                new CardInstance('s1-m4', 'unit-2', 1),
                new CardInstance('s1-m5', 'gear-1', 1),
            ]));

            [$after] = HandAndDeckGames::run(EffectGames::referee($state, $lines), $state, [
                'choose_targets:' . $chosen,
            ]);

            self::assertCount($discarded, HandAndDeckGames::zone($after, 1, ZoneKind::Trash), $chosen);
        }
    }

    public function test_an_attack_whose_defender_left_the_field_ends_before_the_react_step(): void
    {
        $state = TurnStates::main()->withAttack(new Attack('s0-m5', 's1-m1', AttackStep::Declare));
        $state = $state->withSeat($state->seat(1)->withCards(ZoneKind::Field, [
            $state->seat(1)->cards(ZoneKind::Field)[1],
        ]))->withRequest(null);
        $referee = EffectGames::referee($state, []);

        $step = $referee->advance($state);

        self::assertSame('open_react_step', $step?->step->value);
        self::assertSame('9.6', $step->revealed['ended'] ?? null);
        self::assertNull($step->state->attack);
    }

    private static function withHand(GameState $state, CardInstance $card): GameState
    {
        return $state->withSeat($state->seat(0)->withCards(ZoneKind::Hand, [
            ...$state->seat(0)->cards(ZoneKind::Hand),
            $card,
        ]));
    }
}
