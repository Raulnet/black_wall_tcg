<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Service\GameSetup\Journal;

use App\Plugin\OnePieceCardGame\Game\State\EffectDuration;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\ModifiedValue;
use App\Plugin\OnePieceCardGame\Service\GameSetup\OnePieceHiddenCards;
use App\Plugin\OnePieceCardGame\Service\GameSetup\Step\StepMove;
use App\Plugin\OnePieceCardGame\Service\GameSetup\Step\StepMoveKind;

/**
 * The lines of the values and the states an effect poses (one-piece E5/4.21,
 * [`EffectValues`](../Step/EffectValues.php)) — one per card, where its move stands.
 *
 * <a id="lignes"></a>
 * - `rest`, `ready` (a move that keeps a reason: the attacker and the blocker are the facts'): `effect.rest`,
 *   `effect.ready`, per card;
 * - `power`, `cost`: `effect.power`, `effect.cost` with `amount` signed (`+1000`), `effect.power_set`,
 *   `effect.cost_set` with the value set;
 * - `mark`: `effect.keyword` (`keyword`, its label the text's), `effect.cannot` (`verb`), `effect.negate`, per card;
 *   `effect.negate_player` (`subject` the player, `window`) for a window of a player negated. A `deferred`, a `can`,
 *   an interdiction on a player and an `[Once Per Turn]` used write none; an `expire` none.
 *
 * <a id="duree"></a>
 * **A line of a value or a state posed writes its duration** (one-piece E5/4.21.1, ADR 0456 point 1): `params` carries
 * `until`, the engine's identifier the text replaces by its label (`until.{id}` of the pool,
 * [`JournalText`](JournalText.php#duree)), and `until_subject`, the seat that label names — the effect's for « your
 * next turn », the other for « your opponent's next … », the owner of the card for the next Refresh Phase, none for
 * this turn or this battle. A move without a duration writes neither, and its line is the value alone. A duration
 * « … your opponent's next … » posed during the turn of the seat it names ends this turn: the line writes when it ends,
 * by `until_label` in the place of `until_subject` (one-piece E5/4.21.2, ADR 0488 point 2, [below](#finit-ce-tour)).
 *
 * <a id="secret"></a>
 * **A card is named only when both seats see it in one of the two states** — a cost changed in a hand writes no line.
 */
final class EffectValueLines
{
    /** The reasons whose card a line names, and their key. */
    private const array KEYS = [
        'rest' => JournalKey::EffectRest,
        'ready' => JournalKey::EffectReady,
        'power' => JournalKey::EffectPower,
        'cost' => JournalKey::EffectCost,
        'count' => JournalKey::EffectPower,
    ];

    /**
     * @param list<StepMove>     $moves
     * @param list<GameState>    $states the state before the rank, then after it
     * @param array<int, string> $names
     *
     * @return array<int, list<JournalEntry>> the lines, by the position of the move they stand at
     */
    public static function of(int $sequence, int $turn, array $moves, array $states, array $names): array
    {
        $lines = [];
        foreach ($moves as $position => $move) {
            if (null === $move->verb) {
                continue;
            }
            foreach (self::lines($sequence, $turn, $move, $states, $names) as $line) {
                $lines[$position][] = $line;
            }
        }

        return $lines;
    }

    /**
     * @param list<GameState>    $states
     * @param array<int, string> $names
     *
     * @return list<JournalEntry>
     */
    private static function lines(int $sequence, int $turn, StepMove $move, array $states, array $names): array
    {
        $seat = (int) ($move->fields['seat'] ?? 0);
        if (StepMoveKind::Mark === $move->kind) {
            return self::marked($sequence, $turn, $move, $states, $names);
        }
        $key = self::KEYS[(string) $move->verb] ?? null;
        if (null === $key || !in_array($move->kind, [StepMoveKind::Rest, StepMoveKind::Ready, StepMoveKind::Power,
            StepMoveKind::Cost], true)) {
            return [];
        }
        $cards = in_array($move->kind, [StepMoveKind::Rest, StepMoveKind::Ready], true)
            ? (array) $move->fields['cards'] : [(string) $move->fields['card']];
        $value = self::value($move);
        if (null !== $value && isset($move->fields['set'])) {
            $key = StepMoveKind::Power === $move->kind ? JournalKey::EffectPowerSet : JournalKey::EffectCostSet;
        }
        $lines = [];
        foreach ($cards as $card) {
            [$number, $owner] = self::number((string) $card, $states) ?? [null, null];
            if (null !== $number) {
                $params = ['number' => $number, ...null === $value ? [] : ['amount' => $value],
                    ...self::until($move, $owner, $names, self::active($states))];
                $lines[] = JournalEntry::of($sequence, $turn, $seat, $key, $params);
            }
        }

        return $lines;
    }

    /**
     * @param list<GameState>    $states
     * @param array<int, string> $names
     *
     * @return list<JournalEntry>
     */
    private static function marked(int $sequence, int $turn, StepMove $move, array $states, array $names): array
    {
        $fields = $move->fields;
        [$seat, $name] = [(int) $fields['seat'], (string) $fields['name']];
        $key = match ((string) $fields['modifies']) {
            ModifiedValue::Keyword->value => [JournalKey::EffectKeyword, ['keyword' => $name]],
            ModifiedValue::Cannot->value => [JournalKey::EffectCannot, ['verb' => $name]],
            ModifiedValue::Negate->value => [JournalKey::EffectNegate, []],
            default => null,
        };
        if (isset($fields['player'])) {
            $player = (int) $fields['player'];
            $until = self::until($move, $player, $names, self::active($states));
            $negated = ['subject' => $names[$player], 'window' => $name, ...$until];

            return ModifiedValue::Negate->value === $fields['modifies']
                ? [JournalEntry::of($sequence, $turn, $player, JournalKey::EffectNegatePlayer, $negated)] : [];
        }
        if (null === $key) {
            return [];
        }
        $lines = [];
        foreach ($move->chosen as $card) {
            [$number, $owner] = self::number($card, $states) ?? [null, null];
            if (null !== $number) {
                $until = self::until($move, $owner, $names, self::active($states));
                $params = ['number' => $number, ...$key[1], ...$until];
                $lines[] = JournalEntry::of($sequence, $turn, $seat, $key[0], $params);
            }
        }

        return $lines;
    }

    /** The `amount` of a line: signed for a change, the value itself for a value set, none for `rest` or `ready`. */
    private static function value(StepMove $move): ?string
    {
        if (isset($move->fields['set'])) {
            return (string) $move->fields['set'];
        }

        return isset($move->fields['amount']) ? sprintf('%+d', (int) $move->fields['amount']) : null;
    }

    /**
     * [Above](#duree) — `until` and `until_subject` of a line, none for a move without a duration.
     *
     * @param array<int, string> $names
     *
     * @return array<string, string>
     */
    private static function until(StepMove $move, ?int $owner, array $names, ?int $active): array
    {
        $until = EffectDuration::tryFrom((string) ($move->fields['until'] ?? ''));
        if (null === $until) {
            return [];
        }
        $seat = (int) $move->fields['seat'];
        $named = match ($until) {
            EffectDuration::ThisTurn, EffectDuration::ThisBattle => null,
            EffectDuration::UntilStartOfYourNextTurn => $seat,
            EffectDuration::UntilEndOfOpponentsNextTurn, EffectDuration::UntilEndOfOpponentsNextEndPhase => 1 - $seat,
            EffectDuration::NextRefreshPhase => $owner,
        };
        $now = self::endsNow($until, $named, $active);
        if (null !== $now) {
            return ['until' => $until->value, 'until_label' => $now];
        }

        return ['until' => $until->value, ...null === $named ? [] : ['until_subject' => $names[$named]]];
    }

    /**
     * <a id="finit-ce-tour"></a>
     * [Above](#duree) — the label of a duration « … your opponent's next … » posed during the turn of the seat it
     * names: it ends at 6.6.1.3 of THIS turn (ADR 0300, reading A), and the line writes when it ends (ADR 0488 point
     * 2) — `this_turn` for « next turn », `this_end_phase` for « next End Phase » —; null for any other.
     */
    private static function endsNow(EffectDuration $until, ?int $named, ?int $active): ?string
    {
        if (null === $active || $named !== $active) {
            return null;
        }

        return match ($until) {
            EffectDuration::UntilEndOfOpponentsNextTurn => EffectDuration::ThisTurn->value,
            EffectDuration::UntilEndOfOpponentsNextEndPhase => JournalText::THIS_END_PHASE,
            default => null,
        };
    }

    /**
     * The active seat of the rank — the state before it, where the effect was posed.
     *
     * @param list<GameState> $states
     */
    private static function active(array $states): ?int
    {
        return ([] === $states ? null : $states[0])?->activeSeat;
    }

    /**
     * [Above](#secret) — the number of `$card` and the seat that owns it when both seats see it in one of `$states`,
     * else null.
     *
     * @param list<GameState> $states
     *
     * @return array{string, int}|null
     */
    private static function number(string $card, array $states): ?array
    {
        foreach ($states as $state) {
            if (OnePieceHiddenCards::for($state, 0)->hides($card) || OnePieceHiddenCards::for($state, 1)->hides($card)) {
                continue;
            }
            foreach ($state->seats as $index => $seat) {
                $found = $seat->cardsById()[$card] ?? null;
                if (null !== $found) {
                    return [$found->cardNumber, $index];
                }
            }
        }

        return null;
    }
}
