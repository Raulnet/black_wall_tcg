<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Service\Native;

/**
 * <a id="les-etats-alteres"></a>
 * The altered states of the invariants' test vector — cyberpunk E11/2.2: for each place of `GameStateInvariants`,
 * `TurnInvariants`, `RequestInvariants` and `EffectInvariants` that writes a message, at least one state that makes it
 * write it. Pure data: a case names the invariant it aims at (the identifier the Rust engine gives that place), one of
 * the six states the Rust tests already track (`native/cyberpunk/tests/states/`, copied from the corpus of fiche 1.2),
 * and the edits that break it — a dotted path into the payload and the value written there, a list index equal to the
 * list's length appending to it. `cyberpunk:invariants:vector` reads each altered state with
 * `GameStateVersion::read()` and records what PHP reports; the Rust engine applies the same edits and must report the
 * same lines.
 *
 * A case also breaks what its edit happens to break besides: the vector records every line PHP writes, in its order.
 * A case without invariant (`holds`) is a base state as it is, which reports nothing.
 */
final class NativeInvariantCases
{
    public const string STEAL = 'steal-chosen';
    public const string DELAYED = 'delayed-trigger';
    public const string LASTING = 'lasting-while';
    public const string WON = 'overtime-won';
    public const string REPLACED = 'replacement-suspended';
    public const string SETUP = 'setup-first-or-second';

    /** @return list<array{name: string, invariant: ?string, check: string, base: string, edits: list<array{string, mixed}>}> */
    public static function all(): array
    {
        $holds = array_map(
            static fn (string $base): array => self::case('holds-' . $base, null, $base, []),
            [self::STEAL, self::DELAYED, self::LASTING, self::WON, self::REPLACED, self::SETUP],
        );

        return [...$holds, ...self::game(), ...self::conservation(), ...self::turn(), ...self::attack(),
            ...self::request(), ...self::effect()];
    }

    /** @return list<array{name: string, invariant: ?string, check: string, base: string, edits: list<array{string, mixed}>}> */
    private static function game(): array
    {
        $fixer = [['owner' => 0, 'shape' => 'd20', 'value' => 20], ['owner' => 0, 'shape' => 'd12', 'value' => 12]];

        return [
            self::case('identity_twice', 'identity_twice', self::STEAL, ['seats.1.zones.hand.0.id' => 's0-m14']),
            self::case('card_readiness', 'card_readiness', self::STEAL, ['seats.0.zones.field.0.state' => null]),
            self::case('card_readiness-hand', 'card_readiness', self::STEAL, ['seats.0.zones.hand.0.state' => 'ready']),
            self::case('card_readiness-equipped', 'card_readiness', self::STEAL, [
                'seats.0.zones.field.0.equippedTo' => 's0-m04',
            ]),
            self::case('card_face_up_hidden', 'card_face_up_hidden', self::STEAL, ['seats.0.zones.hand.0.faceUp' => true]),
            self::case('card_face_up_hidden-deck', 'card_face_up_hidden', self::STEAL, [
                'seats.1.zones.deck.0.faceUp' => true,
            ]),
            self::case('pile_face_down', 'pile_face_down', self::STEAL, ['seats.1.zones.trash.0.faceUp' => false]),
            self::case('pile_owner', 'pile_owner', self::STEAL, ['seats.1.zones.trash.0.owner' => 0]),
            self::case('pile_owner-removed', 'pile_owner', self::STEAL, ['seats.1.zones.removed.0' => [
                'id' => 's0-x1', 'card' => 'maxtac-av', 'owner' => 0, 'faceUp' => false, 'state' => null,
                'lag' => false, 'equippedTo' => null,
            ]]),
            self::case('fixed_die_owner', 'fixed_die_owner', self::STEAL, ['seats.0.zones.fixer.0.owner' => 1]),
            self::case('fixed_die_value', 'fixed_die_value', self::STEAL, ['seats.0.zones.fixer.0.value' => 7]),
            self::case('six_dice', 'six_dice', self::STEAL, ['seats.0.zones.fixer' => $fixer]),
            self::case('before_first_turn', 'before_first_turn', self::SETUP, ['phase' => 'start']),
            self::case('turn_fields', 'turn_fields', self::LASTING, ['phase' => null]),
            self::case('first_turn_first_player', 'first_turn_first_player', self::LASTING, ['turn' => 1]),
        ];
    }

    /** @return list<array{name: string, invariant: ?string, check: string, base: string, edits: list<array{string, mixed}>}> */
    private static function conservation(): array
    {
        return [
            self::case('card_left', 'card_left', self::STEAL, ['seats.0.zones.hand' => []], 'conservation'),
            self::case('card_changed', 'card_changed', self::STEAL, [
                'seats.0.zones.hand.0.card' => 'maxtac-av',
                'seats.1.zones.trash.0.owner' => 0,
            ], 'conservation'),
            self::case('card_from_nowhere', 'card_from_nowhere', self::STEAL, [
                'seats.0.zones.hand.0.id' => 's0-x1',
            ], 'conservation'),
            self::case('holds-conservation', null, self::DELAYED, [], 'conservation'),
        ];
    }

    /** @return list<array{name: string, invariant: ?string, check: string, base: string, edits: list<array{string, mixed}>}> */
    private static function turn(): array
    {
        return [
            self::case('lag_outside', 'lag_outside', self::STEAL, ['seats.0.zones.hand.0.lag' => true]),
            self::case('lag_outside-first-turn', 'lag_outside', self::SETUP, [
                'seats.0.zones.field.0' => ['id' => 's0-x1', 'card' => 'maxtac-av', 'owner' => 0, 'faceUp' => true,
                    'state' => 'ready', 'lag' => true, 'equippedTo' => null],
            ]),
            self::case('equipped_outside', 'equipped_outside', self::STEAL, [
                'seats.0.zones.hand.0.equippedTo' => 's0-m40',
            ]),
            self::case('equipped_holder_missing', 'equipped_holder_missing', self::STEAL, [
                'seats.0.zones.field.0.equippedTo' => 's0-x9',
                'seats.0.zones.field.0.state' => null,
            ]),
            self::case('equipped_to_equipped', 'equipped_to_equipped', self::STEAL, [
                'seats.0.zones.field.0.equippedTo' => 's0-m03',
                'seats.0.zones.field.0.state' => null,
            ]),
            self::case('equipped_face_down_legend', 'equipped_face_down_legend', self::STEAL, [
                'seats.0.zones.legends.0.faceUp' => false,
                'seats.0.zones.legends.1.equippedTo' => 's0-l3',
                'seats.0.zones.legends.1.state' => null,
            ]),
            self::case('equipped_lags', 'equipped_lags', self::STEAL, [
                'seats.0.zones.field.0.equippedTo' => 's0-m04',
                'seats.0.zones.field.0.state' => null,
                'seats.0.zones.field.0.lag' => true,
            ]),
            self::case('actions_before_first_turn', 'actions_before_first_turn', self::SETUP, [
                'seats.0.calledThisTurn' => 's0-l1',
            ]),
            self::case('sold_not_own', 'sold_not_own', self::STEAL, ['seats.1.soldThisTurn' => 's1-m31']),
            self::case('sold_not_own-rival-card', 'sold_not_own', self::STEAL, ['seats.0.soldThisTurn' => 's1-m31']),
            self::case('eddies_face_up', 'eddies_face_up', self::STEAL, ['seats.0.zones.eddies.0.faceUp' => true]),
            self::case('called_not_own', 'called_not_own', self::STEAL, ['seats.0.calledThisTurn' => 's1-l1']),
            self::case('empty_fixer_turns', 'empty_fixer_turns', self::STEAL, ['emptyFixerTurns' => 7]),
            self::case('overtime_too_soon', 'overtime_too_soon', self::STEAL, ['overtime' => true]),
            self::case('ended_asks', 'ended_asks', self::WON, ['request' => ['seat' => 0, 'kind' => 'main_phase']]),
            self::case('overtime_win', 'overtime_win', self::WON, ['overtime' => false]),
            self::case('tie_not_empty_deck', 'tie_not_empty_deck', self::WON, ['result.winner' => null]),
            self::case('step_outside_phase', 'step_outside_phase', self::STEAL, ['phaseStep' => 'draw']),
            self::case('step_outside_phase-setup', 'step_outside_phase', self::SETUP, ['phaseStep' => 'ready']),
        ];
    }

    /** @return list<array{name: string, invariant: ?string, check: string, base: string, edits: list<array{string, mixed}>}> */
    private static function attack(): array
    {
        $gigs = [['owner' => 1, 'shape' => 'd4'], ['owner' => 1, 'shape' => 'd8'], ['owner' => 0, 'shape' => 'd6']];

        return [
            self::case('attack_outside_main', 'attack_outside_main', self::STEAL, ['phase' => 'end']),
            self::case('attacker_not_in_field', 'attacker_not_in_field', self::STEAL, ['attack.attacker' => 's0-m14']),
            self::case('target_not_in_field', 'target_not_in_field', self::STEAL, [
                'attack.target' => 's1-m09', 'attack.step' => 'fight', 'attack.chosen' => [],
            ]),
            self::case('fight_or_steal', 'fight_or_steal', self::STEAL, ['attack.step' => 'fight', 'attack.chosen' => []]),
            self::case('chosen_outside_steal', 'chosen_outside_steal', self::STEAL, ['attack.step' => 'react']),
            self::case('chosen_twice', 'chosen_twice', self::STEAL, ['attack.chosen.1' => ['owner' => 1, 'shape' => 'd4']]),
            self::case('chosen_twice-not-there', 'chosen_twice', self::STEAL, [
                'attack.chosen.0' => ['owner' => 1, 'shape' => 'd20'],
            ]),
            self::case('steal_nothing_left', 'steal_nothing_left', self::STEAL, [
                'attack.chosen' => $gigs, 'request' => ['seat' => 0, 'kind' => 'steal'],
            ]),
        ];
    }

    /** @return list<array{name: string, invariant: ?string, check: string, base: string, edits: list<array{string, mixed}>}> */
    private static function request(): array
    {
        $ask = static fn (int $seat, string $kind): array => ['request' => ['seat' => $seat, 'kind' => $kind]];
        $won = ['result' => null, 'phase' => 'start', 'phaseStep' => 'draw'];

        return [
            self::case('turn_request_before_turn', 'turn_request_before_turn', self::SETUP, $ask(0, 'main_phase')),
            self::case('setup_request_in_turn', 'setup_request_in_turn', self::STEAL, $ask(0, 'mulligan')),
            self::case('first_or_second_decided', 'first_or_second_decided', self::SETUP, ['firstPlayer' => 0]),
            self::case('mulligan_undecided', 'mulligan_undecided', self::SETUP, $ask(1, 'mulligan')),
            self::case('roll_in_empty_fixer', 'roll_in_empty_fixer', self::WON, [...$won, ...$ask(0, 'roll_in')]),
            self::case('roll_in_before_draw', 'roll_in_before_draw', self::STEAL, [
                'attack' => null, 'phase' => 'start', ...$ask(0, 'roll_in'),
            ]),
            self::case('main_phase_in_attack', 'main_phase_in_attack', self::STEAL, $ask(0, 'main_phase')),
            self::case('react_outside_step', 'react_outside_step', self::STEAL, $ask(1, 'react')),
            self::case('react_to_attacker', 'react_to_attacker', self::STEAL, [
                'attack.step' => 'react', 'attack.chosen' => [], ...$ask(0, 'react'),
            ]),
            self::case('steal_outside_step', 'steal_outside_step', self::STEAL, ['attack' => null, ...$ask(0, 'steal')]),
            self::case('steal_to_defender', 'steal_to_defender', self::STEAL, $ask(1, 'steal')),
            self::case('choice_without_resolution', 'choice_without_resolution', self::STEAL, $ask(0, 'choose_targets')),
            self::case('order_while_resolving', 'order_while_resolving', self::DELAYED, $ask(1, 'order_effects')),
            self::case('order_fewer_than_two', 'order_fewer_than_two', self::STEAL, $ask(0, 'order_effects')),
            self::case('replacements_not_several', 'replacements_not_several', self::REPLACED, [
                ...$ask(0, 'order_replacements'),
            ]),
            self::case('request_outside_phase', 'request_outside_phase', self::STEAL, [
                'attack' => null, 'phase' => 'end', ...$ask(0, 'main_phase'),
            ]),
            self::case('request_to_non_turn_player', 'request_to_non_turn_player', self::STEAL, [
                'attack' => null, ...$ask(1, 'main_phase'),
            ]),
        ];
    }

    /** @return list<array{name: string, invariant: ?string, check: string, base: string, edits: list<array{string, mixed}>}> */
    private static function effect(): array
    {
        $effect = static fn (int $id): array => ['id' => $id, 'controller' => 1, 'source' => [
            'id' => 's1-m34', 'card' => 'cyberpsychosis', 'owner' => 1, 'seat' => null, 'zone' => null,
            'faceUp' => true, 'power' => null,
        ], 'line' => 0, 'trigger' => null, 'node' => null, 'bound' => []];
        $mark = ['card' => 's0-m03', 'line' => 0, 'seat' => 0, 'about' => null, 'turn' => 5];

        return [
            self::case('effect_before_first_turn', 'effect_before_first_turn', self::SETUP, ['effects.sequence' => 1]),
            self::case('pending_out_of_order', 'pending_out_of_order', self::DELAYED, [
                'effects.pending' => [$effect(3), $effect(2)],
            ]),
            self::case('resolving_still_pending', 'resolving_still_pending', self::DELAYED, [
                'effects.pending' => [$effect(11)],
            ]),
            self::case('ranked_beyond_sequence', 'ranked_beyond_sequence', self::DELAYED, ['effects.sequence' => 5]),
            self::case('resolver_idle', 'resolver_idle', self::STEAL, ['effects.resolver' => 0]),
            self::case('source_not_in_game', 'source_not_in_game', self::DELAYED, ['effects.delayed.0.source.owner' => 0]),
            self::case('named_not_in_game', 'named_not_in_game', self::LASTING, ['effects.lasting.0.cards' => ['s9-x']]),
            self::case('turn_action_while_busy', 'turn_action_while_busy', self::DELAYED, [
                'request' => ['seat' => 1, 'kind' => 'main_phase'],
            ]),
            self::case('lasting_outlived', 'lasting_outlived', self::LASTING, ['effects.lasting.1.turn' => 7]),
            self::case('lasting_outlived-ahead', 'lasting_outlived', self::LASTING, ['effects.lasting.0.turn' => 9]),
            self::case('delayed_outlived', 'delayed_outlived', self::DELAYED, ['effects.delayed.0.turn' => 9]),
            self::case('mark_twice_or_stale', 'mark_twice_or_stale', self::STEAL, ['effects.oncePerTurn' => [$mark]]),
            self::case('mark_twice_or_stale-twice', 'mark_twice_or_stale', self::STEAL, [
                'effects.oncePerTurn' => [[...$mark, 'turn' => 6], [...$mark, 'turn' => 6]],
            ]),
        ];
    }

    /**
     * @param array<string, mixed> $edits
     *
     * @return array{name: string, invariant: ?string, check: string, base: string, edits: list<array{string, mixed}>}
     */
    private static function case(string $name, ?string $invariant, string $base, array $edits, string $check = 'violations'): array
    {
        $pairs = [];
        foreach ($edits as $path => $value) {
            $pairs[] = [$path, $value];
        }

        return ['name' => $name, 'invariant' => $invariant, 'check' => $check, 'base' => $base, 'edits' => $pairs];
    }
}
