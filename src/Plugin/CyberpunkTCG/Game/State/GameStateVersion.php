<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\State;

use App\Plugin\CyberpunkTCG\Game\State\Effect\Effects;

/**
 * The version of the state contract (cyberpunk E8/1.3, ADR 0662; 1.1 by E8/1.4; 1.2 by E8/1.5; 1.3 by E8/2.6; 1.4 by
 * E8/2.10; 1.5 by E8/1.7; 1.6 by E8/1.8;
 * 1.7 by E8/2.13; 1.8 by E8/2.18; 1.9 by E8/2.21; 1.10 by E8/2.22; 1.11 by E8/2.23; 1.12 by E8/2.23.1; 1.13 by
 * E8/2.23.4; 1.14 by E8/2.23.5; 1.15 by E11/2.2.2), and the one re-read that knows it.
 *
 * <a id="version"></a>
 * **`CURRENT` is what `game_snapshots.schema_version` receives**, BESIDE the payload and never inside it: the payload
 * is `GameState::toArray()` as it is, the contract of `document/engine/state.md` and of
 * `Resources/Schema/GameState.schema.json`, whose `$comment` names the same version.
 *
 * <a id="relecture"></a>
 * **`read()` THROWS `UnreadableState` on a version it does not know, and on a payload it would not write back
 * identically.** `GameState::fromArray()` already refuses a missing key, a key the state does not carry, a wrong type
 * and a value outside a closed vocabulary; the comparison of the state read with the payload is the second guard —
 * maps compared key-sorted, a database storing an object's keys in any order, and a list keeping its own.
 *
 * <a id="relecture-1-0"></a>
 * **A 1.0 payload reads exactly** (`FIRST`): it is the state of the palier A, which no turn had touched, so each key
 * 1.1 adds takes the one value that says so — no card lagging nor equipped, nothing sold nor called this turn, no
 * attack, no turn begun with both fixer areas empty, no overtime, no result. A 1.0 payload that already carries one of
 * those keys, or the `end` phase, is not a 1.0 payload and throws.
 *
 * <a id="relecture-1-1"></a>
 * **A 1.1 payload reads exactly too** (`TURN`): 1.2 adds no key, only the four requests of the turn to the values of
 * `request.kind` (`roll_in`, `main_phase`, `react`, `steal` — E8/1.5). A 1.0 or 1.1 payload that carries one of them
 * is not of its version and throws.
 *
 * <a id="relecture-1-2"></a>
 * **A payload before 1.3 reads exactly too**: 1.3 adds `phaseStep` (E8/2.6), the last imposed step of the phase under
 * way, which no state before it had taken — `null`, « no step taken yet ». A payload before 1.3 that already carries
 * the key is not of its version and throws.
 *
 * <a id="relecture-1-3"></a>
 * **A 1.3 payload reads exactly too**: 1.4 adds no key, only the four steps of the End of Turn check to the values of
 * `phaseStep` (`end_of_turn_effects`, `lose_lag`, `reset_turn_actions`, `begin_overtime` — E8/2.10). A payload before
 * 1.4 that carries one of them is not of its version and throws.
 *
 * <a id="relecture-1-4"></a>
 * **A 1.4 payload reads exactly too**: 1.5 adds `effects` (E8/1.7), which no state before it carried — the palier B
 * executes no card effect (ADR 0692) —, so it reads as `Effects::none()`: no effect pending nor resolving, none with
 * a duration, no trigger created, no first time past. A payload before 1.5 that already carries the key is not of its
 * version and throws.
 *
 * <a id="relecture-1-5"></a>
 * **A 1.5 payload reads exactly too**: 1.6 adds no key, only the five requests of the effects to the values of
 * `request.kind` (`optional_effect`, `choose_targets`, `choose_option`, `choose_number`, `order_effects` — E8/1.8). A
 * payload before 1.6 that carries one of them is not of its version and throws.
 *
 * <a id="relecture-1-6"></a>
 * **A 1.5 or 1.6 payload reads exactly too**: 1.7 adds `effects.resolver` (E8/2.13, 10.14.1), the seat resolving its
 * pending effects — `null`, « the turn player first » (10.13), which is what 1.5 and 1.6 did. A payload of either
 * that already carries the key is not of its version and throws.
 *
 * <a id="relecture-1-7"></a>
 * **A payload before 1.8 reads exactly too**: 1.8 adds no key, only the value `end_of_turn_triggers` of `phaseStep`
 * (E8/2.18, 8.16.1), the step taken when a trigger is due at the end of the turn — before 1.8, 8.16.1 and 8.16.2 were
 * the one step `end_of_turn_effects`, which still is a value. A payload before 1.8 that carries it is not of its
 * version and throws.
 *
 * <a id="relecture-1-8"></a>
 * **A payload 1.5 to 1.8 reads exactly too**: 1.9 adds `effects.replaced` and `effects.suspended` (E8/2.21, 10.24 to
 * 10.29), the replacements an action waiting has met and the effect a replacement stopped — none before 1.9: `[]` and
 * `null`. Such a payload that already carries them is not of its version and throws.
 *
 * <a id="relecture-1-9"></a>
 * **A payload before 1.10 reads exactly too**: 1.10 adds no key, only a place of `effects.lasting[].at` — a keyword
 * of a line, `keywords.N` (E8/2.22, 11.29.1: a Legend played by {Go Solo} « can attack this turn »), where every
 * place before was an instruction. A payload before 1.10 that carries one is not of its version and throws.
 *
 * <a id="relecture-1-10"></a>
 * **A payload before 1.11 reads exactly too**: 1.11 adds no key, only a place of a binding (`effects.resolving.done`,
 * `effects.suspended.done`) — `effects.N.holder`, the holder chosen for a Gear an effect plays (E8/2.23, 4.10.2,
 * 11.7.3), a role no text prints. A payload before 1.11 that carries one is not of its version and throws.
 *
 * <a id="relecture-1-11"></a>
 * **A payload before 1.12 reads exactly too**: 1.12 adds no key, only three places of a binding (E8/2.23.1) — in
 * `done`, `effects.N.measured` (the Gig a « power equal to the value of a … Gig » measures) and a role answered by one
 * seat when each player acts (`effects.N.target.by.1`, `effects.N.modality.by.0`, 10.33); in the `bound` of an effect,
 * `lines.L.…`, what an earlier line of the same Program bound (4.14.2). A payload before 1.12 that carries one is not
 * of its version and throws.
 *
 * <a id="relecture-1-12"></a>
 * **A payload before 1.13 reads exactly too**: 1.13 adds no key, only the request `order_replacements` to the values of
 * `request.kind` (E8/2.23.4, 10.28.1, 10.28.2) — the affected player choosing among the replacements of the same kind
 * one action meets, which a payload before took in the order of the areas without asking. A payload before 1.13 that
 * asks it is not of its version and throws.
 *
 * <a id="relecture-1-13"></a>
 * **A payload before 1.14 reads exactly too**: 1.14 adds no key, only two places (E8/2.23.5, ADR 0711) — a binding at
 * a trigger keyword of a pending effect (`triggers.N`), the card a Gear was equipped to when its {Defeated} met
 * (11.6.3, 4.12.1: no longer equipped, the state kept no trace of it), and an effect lasting this turn whose card no area holds,
 * the Program played that « Bottom-deck it after you play it » sends under its owner's deck once resolved (11.15.3),
 * which a payload before sent to the trash. A payload before 1.14 that carries one is not of its version and throws.
 *
 * <a id="relecture-1-14"></a>
 * **A payload before 1.15 reads exactly too**: 1.15 adds one optional key, `fight` on a mark of `effects.replaced`
 * (E11/2.2.2, ADR 0880) — the fight a loser whose defeat waits for a replacement lost, whose bonuses it keeps until its
 * defeat once the attack has ended (9.13, 11.4.2.3.1); a payload before never ended an attack while a loser waited, so
 * its marks carry none. A payload before 1.15 that carries one is not of its version and throws.
 *
 * It does NOT validate against the JSON schema — `Game/` imports no Core contract (ADR 0662): that is
 * `Schema/GameStateSchema`, through `JsonSchemaValidatorInterface` — and it does not check the invariants, which say
 * whether the rules allow a state and not whether it reads (`GameStateInvariants`).
 */
final class GameStateVersion
{
    /**
     * A MINOR rise (1.x) lets a payload carry one more key or one more value, a payload of the version before still
     * reading the same; a MAJOR one (2.0) removes a key or changes what one means.
     */
    public const int MAJOR = 1;
    public const int MINOR = 15;
    public const string CURRENT = self::MAJOR . '.' . self::MINOR;

    /** The first contract, the palier A's (E8/1.3). */
    public const string FIRST = self::MAJOR . '.0';

    /** The contract of the turn's keys (E8/1.4), before the requests of the turn. */
    public const string TURN = self::MAJOR . '.1';

    /** The contract of the requests of the turn (E8/1.5), before the step of the phase. */
    public const string REQUESTS = self::MAJOR . '.2';

    /** The contract of the step of the phase (E8/2.6), before the steps of the End of Turn check. */
    public const string PHASE_STEP = self::MAJOR . '.3';

    /** The contract of the steps of the End of Turn check (E8/2.10), before the effects. */
    public const string END_OF_TURN = self::MAJOR . '.4';

    /** The contract of the effects (E8/1.7), before the requests of the effects. */
    public const string EFFECTS = self::MAJOR . '.5';

    /** The contract of the requests of the effects (E8/1.8), before the seat resolving its effects. */
    public const string EFFECT_REQUESTS = self::MAJOR . '.6';

    /** The contract of the seat resolving its effects (E8/2.13), before the step of the triggers of the end. */
    public const string RESOLVER = self::MAJOR . '.7';

    /** The contract of the step of the triggers of the end (E8/2.18), before the replacements. */
    public const string END_TRIGGERS = self::MAJOR . '.8';

    /** The contract of the replacements (E8/2.21), before the effect keywords. */
    public const string REPLACEMENTS = self::MAJOR . '.9';

    /** The contract of the effect keywords (E8/2.22), before the holder of a Gear an effect plays. */
    public const string KEYWORD_PLACES = self::MAJOR . '.10';

    /** The contract of the holder of a Gear an effect plays (E8/2.23), before the places of 2.23.1. */
    public const string HOLDER_PLACE = self::MAJOR . '.11';

    /** The contract of the places of 2.23.1 (E8/2.23.1), before the order of the replacements. */
    public const string WRITTEN_PLACES = self::MAJOR . '.12';

    /** The contract of the order of the replacements (E8/2.23.4), before the holder kept and the Program sent under. */
    public const string REPLACEMENT_ORDER = self::MAJOR . '.13';

    /** The contract of the holder kept and the Program sent under (E8/2.23.5), before the fight a loser keeps. */
    public const string HOLDER_KEPT = self::MAJOR . '.14';

    /** The versions this engine reads. */
    public const array READ = [
        self::FIRST,
        self::TURN,
        self::REQUESTS,
        self::PHASE_STEP,
        self::END_OF_TURN,
        self::EFFECTS,
        self::EFFECT_REQUESTS,
        self::RESOLVER,
        self::END_TRIGGERS,
        self::REPLACEMENTS,
        self::KEYWORD_PLACES,
        self::HOLDER_PLACE,
        self::WRITTEN_PLACES,
        self::REPLACEMENT_ORDER,
        self::HOLDER_KEPT,
        self::CURRENT,
    ];

    /** The values of `phaseStep` 1.4 adds: the steps of the End of Turn check (E8/2.10). */
    private const array PHASE_STEPS_SINCE_1_4 = [
        'end_of_turn_effects',
        'lose_lag',
        'reset_turn_actions',
        'begin_overtime',
    ];

    /** The values of `request.kind` 1.2 adds: the requests of the turn (E8/1.5). */
    private const array REQUESTS_SINCE_1_2 = ['roll_in', 'main_phase', 'react', 'steal'];

    /** The values of `request.kind` 1.6 adds: the requests of the effects (E8/1.8). */
    private const array REQUESTS_SINCE_1_6 = [
        'optional_effect',
        'choose_targets',
        'choose_option',
        'choose_number',
        'order_effects',
    ];

    /** The keys of `effects` 1.9 adds (E8/2.21), with the value each takes before: no replacement met. */
    private const array EFFECTS_SINCE_1_9 = ['replaced' => [], 'suspended' => null];

    /** The keys 1.1 adds, with the value each takes in a 1.0 payload. */
    private const array ROOT_SINCE_1_1 = [
        'attack' => null,
        'emptyFixerTurns' => 0,
        'overtime' => false,
        'result' => null,
    ];
    private const array SEAT_SINCE_1_1 = ['soldThisTurn' => null, 'calledThisTurn' => null];
    private const array CARD_SINCE_1_1 = ['lag' => false, 'equippedTo' => null];

    /** @param array<mixed> $payload the stored state, decoded */
    public static function read(string $version, array $payload): GameState
    {
        if (!in_array($version, self::READ, true)) {
            throw new UnreadableState(sprintf(
                'State contract version "%s" is unknown: this engine reads %s.',
                $version,
                implode(', ', self::READ),
            ));
        }
        self::turnRequestSince12($version, $payload);
        $read = self::FIRST === $version ? self::fromFirst($payload) : $payload;
        $since17 = [
            self::RESOLVER,
            self::END_TRIGGERS,
            self::REPLACEMENTS,
            self::KEYWORD_PLACES,
            self::HOLDER_PLACE,
            self::WRITTEN_PLACES,
            self::REPLACEMENT_ORDER,
            self::HOLDER_KEPT,
            self::CURRENT,
        ];
        $since15 = [self::EFFECTS, self::EFFECT_REQUESTS, ...$since17];
        if (!in_array($version, [self::PHASE_STEP, self::END_OF_TURN, ...$since15], true)) {
            $read = self::added($read, ['phaseStep' => null], 'game state', '1.3');
        }
        if (!in_array($version, $since15, true)) {
            $read = self::added($read, ['effects' => Effects::none()->toArray()], 'game state', '1.5');
        } elseif (!in_array($version, $since17, true) && is_array($read['effects'] ?? null)) {
            $read['effects'] = self::added($read['effects'], ['resolver' => null], 'effects', '1.7');
        }
        $since19 = [self::REPLACEMENTS, self::KEYWORD_PLACES, self::HOLDER_PLACE, self::WRITTEN_PLACES,
            self::REPLACEMENT_ORDER, self::HOLDER_KEPT, self::CURRENT];
        if (in_array($version, $since15, true) && !in_array($version, $since19, true)
            && is_array($read['effects'] ?? null)) {
            $read['effects'] = self::added($read['effects'], self::EFFECTS_SINCE_1_9, 'effects', '1.9');
        }
        self::keywordPlaceSince110($version, $read['effects']['lasting'] ?? []);
        self::holderPlaceSince111($version, $read['effects'] ?? []);
        self::placesSince112($version, $read['effects'] ?? []);
        self::placesSince114($version, $read);
        self::fightSince115($version, $read['effects']['replaced'] ?? []);
        $step = $read['phaseStep'] ?? null;
        self::triggersStepSince18($version, $step);
        $endSteps = in_array($version, [self::END_OF_TURN, ...$since15], true);
        if (!$endSteps && in_array($step, self::PHASE_STEPS_SINCE_1_4, true)) {
            throw new UnreadableState(sprintf(
                'A %s payload takes no step of the End of Turn check: `%s` is taken since 1.4.',
                $version,
                (string) $step,
            ));
        }
        try {
            $state = GameState::fromArray($read);
        } catch (\InvalidArgumentException|\ValueError $refusal) {
            $message = sprintf('Not a %s state payload: %s', $version, $refusal->getMessage());

            throw new UnreadableState($message, 0, $refusal);
        }
        if (self::canonical($state->toArray()) !== self::canonical($read)) {
            throw new UnreadableState(sprintf(
                'A state payload carries a key or a value the state does not write: it is not a %s payload.',
                $version,
            ));
        }

        return $state;
    }

    /** [Before 1.10](#relecture-1-9), no lasting effect lies at a keyword of a line (`keywords.N`). */
    private static function keywordPlaceSince110(string $version, mixed $lasting): void
    {
        $since110 = [self::KEYWORD_PLACES, self::HOLDER_PLACE, self::WRITTEN_PLACES, self::REPLACEMENT_ORDER,
            self::HOLDER_KEPT, self::CURRENT];
        if (in_array($version, $since110, true) || !is_array($lasting)) {
            return;
        }
        foreach ($lasting as $effect) {
            $at = is_array($effect) ? ($effect['at'] ?? null) : null;
            if (is_string($at) && str_starts_with($at, 'keywords.')) {
                throw new UnreadableState(sprintf(
                    'A %s payload gives no keyword of a line for a while (`%s`): {Go Solo} is played since 1.10.',
                    $version,
                    $at,
                ));
            }
        }
    }

    /** [Before 1.11](#relecture-1-10), no binding lies at the holder of a Gear an effect plays (`effects.N.holder`). */
    private static function holderPlaceSince111(string $version, mixed $effects): void
    {
        $since111 = [self::HOLDER_PLACE, self::WRITTEN_PLACES, self::REPLACEMENT_ORDER, self::HOLDER_KEPT,
            self::CURRENT];
        if (in_array($version, $since111, true) || !is_array($effects)) {
            return;
        }
        foreach ([$effects['resolving'] ?? null, $effects['suspended'] ?? null] as $resolution) {
            $done = is_array($resolution) && is_array($resolution['done'] ?? null) ? $resolution['done'] : [];
            foreach ($done as $binding) {
                $at = is_array($binding) ? ($binding['at'] ?? null) : null;
                if (is_string($at) && str_ends_with($at, '.holder')) {
                    throw new UnreadableState(sprintf(
                        'A %s payload binds no holder of a Gear played by an effect (`%s`): it is chosen since 1.11.',
                        $version,
                        $at,
                    ));
                }
            }
        }
    }

    /**
     * [Before 1.12](#relecture-1-11), no binding lies at a Gig measured (`effects.N.measured`), at one seat's answer
     * (`….by.N`) or at an earlier line of the same Program (`lines.L.…`).
     */
    private static function placesSince112(string $version, mixed $effects): void
    {
        $since112 = [self::WRITTEN_PLACES, self::REPLACEMENT_ORDER, self::HOLDER_KEPT, self::CURRENT];
        if (in_array($version, $since112, true) || !is_array($effects)) {
            return;
        }
        $bindings = [];
        foreach ([$effects['resolving'] ?? null, $effects['suspended'] ?? null] as $resolution) {
            $resolution = is_array($resolution) ? $resolution : [];
            $effect = is_array($resolution['effect'] ?? null) ? $resolution['effect'] : [];
            $bindings = [...$bindings, ...(array) ($resolution['done'] ?? []), ...(array) ($effect['bound'] ?? [])];
        }
        foreach ((array) ($effects['pending'] ?? []) as $effect) {
            $bindings = [...$bindings, ...(array) (is_array($effect) ? ($effect['bound'] ?? []) : [])];
        }
        foreach ($bindings as $binding) {
            $at = is_array($binding) ? ($binding['at'] ?? null) : null;
            if (is_string($at) && 1 === preg_match('/(\.measured$|\.by\.\d+$|^lines\.)/', $at)) {
                throw new UnreadableState(sprintf(
                    'A %s payload binds no Gig measured, no answer of one seat, no earlier line (`%s`): since 1.12.',
                    $version,
                    $at,
                ));
            }
        }
    }

    /**
     * [Before 1.14](#relecture-1-13), no binding lies at a trigger keyword (`triggers.N`: the card a Gear was equipped
     * to when its {Defeated} met) and no effect lasting names a card that no area holds (a Program played that goes
     * under its owner's deck once resolved).
     *
     * @param array<mixed> $read
     */
    private static function placesSince114(string $version, array $read): void
    {
        $effects = is_array($read['effects'] ?? null) ? $read['effects'] : [];
        if (in_array($version, [self::HOLDER_KEPT, self::CURRENT], true) || [] === $effects) {
            return;
        }
        $bindings = [];
        foreach ([$effects['resolving'] ?? null, $effects['suspended'] ?? null] as $resolution) {
            $effect = is_array($resolution) && is_array($resolution['effect'] ?? null) ? $resolution['effect'] : [];
            $bindings = [...$bindings, ...(array) ($effect['bound'] ?? [])];
        }
        foreach ((array) ($effects['pending'] ?? []) as $effect) {
            $bindings = [...$bindings, ...(array) (is_array($effect) ? ($effect['bound'] ?? []) : [])];
        }
        foreach ($bindings as $binding) {
            $at = is_array($binding) ? ($binding['at'] ?? null) : null;
            if (is_string($at) && 1 === preg_match('/^triggers\.\d+$/', $at)) {
                throw new UnreadableState(sprintf(
                    'A %s payload binds nothing at a trigger keyword (`%s`): a Gear\'s holder is kept since 1.14.',
                    $version,
                    $at,
                ));
            }
        }
        $held = array_diff(self::lastingCards($effects), self::areaCards($read));
        if ([] !== $held) {
            throw new UnreadableState(sprintf(
                'A %s payload gives nothing for a while to a card no area holds (%s): it is written since 1.14.',
                $version,
                implode(', ', $held),
            ));
        }
    }

    /** [Before 1.15](#relecture-1-14), no mark of a loser's defeat retains the fight it lost (`fight`). */
    private static function fightSince115(string $version, mixed $replaced): void
    {
        if (self::CURRENT === $version || !is_array($replaced)) {
            return;
        }
        foreach ($replaced as $mark) {
            if (is_array($mark) && array_key_exists('fight', $mark)) {
                throw new UnreadableState(sprintf(
                    'A %s payload retains no fight on a replaced mark: a loser keeps its fight since 1.15.',
                    $version,
                ));
            }
        }
    }

    /**
     * @param array<mixed> $effects
     *
     * @return list<string>
     */
    private static function lastingCards(array $effects): array
    {
        $cards = [];
        foreach ((array) ($effects['lasting'] ?? []) as $lasting) {
            foreach (is_array($lasting) ? (array) ($lasting['cards'] ?? []) : [] as $card) {
                $cards[] = (string) $card;
            }
        }

        return $cards;
    }

    /**
     * @param array<mixed> $read
     *
     * @return list<string>
     */
    private static function areaCards(array $read): array
    {
        $cards = [];
        foreach ((array) ($read['seats'] ?? []) as $seat) {
            foreach (is_array($seat) ? (array) ($seat['zones'] ?? []) : [] as $pieces) {
                foreach ((array) $pieces as $piece) {
                    if (is_array($piece) && isset($piece['id'])) {
                        $cards[] = (string) $piece['id'];
                    }
                }
            }
        }

        return $cards;
    }

    /** [Before 1.8](#relecture-1-7), no step `end_of_turn_triggers` is taken. */
    private static function triggersStepSince18(string $version, mixed $step): void
    {
        $since18 = [self::END_TRIGGERS, self::REPLACEMENTS, self::KEYWORD_PLACES, self::HOLDER_PLACE,
            self::WRITTEN_PLACES, self::REPLACEMENT_ORDER, self::HOLDER_KEPT, self::CURRENT];
        if (!in_array($version, $since18, true) && 'end_of_turn_triggers' === $step) {
            throw new UnreadableState(sprintf(
                'A %s payload takes no step `end_of_turn_triggers`: it is taken since 1.8.',
                $version,
            ));
        }
    }

    /**
     * [A 1.0 payload](#relecture-1-0) with the keys of 1.1 added, each at the value that means « nothing yet ». A part
     * that is not shaped as it should is left as it is, for `GameState::fromArray()` to refuse it by name.
     *
     * @param array<mixed> $payload
     *
     * @return array<mixed>
     */
    private static function fromFirst(array $payload): array
    {
        if ('end' === ($payload['phase'] ?? null)) {
            throw new UnreadableState('A 1.0 payload has no `end` phase: the End of Turn check is named since 1.1.');
        }
        $payload = self::added($payload, self::ROOT_SINCE_1_1, 'game state', '1.1');
        if (!is_array($payload['seats'] ?? null)) {
            return $payload;
        }
        foreach ($payload['seats'] as $index => $seat) {
            if (!is_array($seat)) {
                continue;
            }
            $seat = self::added($seat, self::SEAT_SINCE_1_1, 'seat', '1.1');
            foreach (is_array($seat['zones'] ?? null) ? $seat['zones'] : [] as $zone => $pieces) {
                if (in_array($zone, ['fixer', 'gig'], true) || !is_array($pieces)) {
                    continue;
                }
                $seat['zones'][$zone] = array_map(static fn (mixed $card): mixed => is_array($card)
                    ? self::added($card, self::CARD_SINCE_1_1, 'card', '1.1')
                    : $card, $pieces);
            }
            $payload['seats'][$index] = $seat;
        }

        return $payload;
    }

    /**
     * [A 1.0 or 1.1 payload](#relecture-1-1) asks none of the requests of the turn, [one before 1.6](#relecture-1-5)
     * none of the effects, [one before 1.13](#relecture-1-12) no order of the replacements.
     *
     * @param array<mixed> $payload
     */
    private static function turnRequestSince12(string $version, array $payload): void
    {
        $request = $payload['request'] ?? null;
        $kind = is_array($request) ? ($request['kind'] ?? null) : null;
        $before12 = in_array($version, [self::FIRST, self::TURN], true);
        if ($before12 && is_string($kind) && in_array($kind, self::REQUESTS_SINCE_1_2, true)) {
            throw new UnreadableState(sprintf(
                'A %s payload asks no request of the turn: `%s` is asked since 1.2.',
                $version,
                $kind,
            ));
        }
        $since16 = !in_array($version, [self::FIRST, self::TURN, self::REQUESTS, self::PHASE_STEP, self::END_OF_TURN,
            self::EFFECTS], true);
        if (!$since16 && is_string($kind) && in_array($kind, self::REQUESTS_SINCE_1_6, true)) {
            throw new UnreadableState(sprintf(
                'A %s payload asks no request of an effect: `%s` is asked since 1.6.',
                $version,
                $kind,
            ));
        }
        $since113 = in_array($version, [self::REPLACEMENT_ORDER, self::HOLDER_KEPT, self::CURRENT], true);
        if (!$since113 && 'order_replacements' === $kind) { // [before 1.13](#relecture-1-12)
            throw new UnreadableState(sprintf(
                'A %s payload asks no order of the replacements: `order_replacements` is asked since 1.13.',
                $version,
            ));
        }
    }

    /**
     * @param array<mixed>         $data
     * @param array<string, mixed> $keys
     *
     * @return array<mixed>
     */
    private static function added(array $data, array $keys, string $what, string $since): array
    {
        $carried = array_intersect_key($data, $keys);
        if ([] !== $carried) {
            throw new UnreadableState(sprintf(
                'A %s payload before %s carries no [%s]: those keys are %s\'s.',
                $what,
                $since,
                implode(', ', array_keys($carried)),
                $since,
            ));
        }

        return [...$data, ...$keys];
    }

    private static function canonical(mixed $value): mixed
    {
        if (!is_array($value)) {
            return $value;
        }
        $value = array_map(self::canonical(...), $value);
        if (!array_is_list($value)) {
            ksort($value, SORT_STRING);
        }

        return $value;
    }
}
