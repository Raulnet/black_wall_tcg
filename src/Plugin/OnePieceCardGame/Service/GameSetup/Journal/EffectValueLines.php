<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Service\GameSetup\Journal;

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
            $number = self::number((string) $card, $states);
            if (null !== $number) {
                $params = ['number' => $number, ...null === $value ? [] : ['amount' => $value]];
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
            $negated = ['subject' => $names[$player], 'window' => $name];

            return ModifiedValue::Negate->value === $fields['modifies']
                ? [JournalEntry::of($sequence, $turn, $player, JournalKey::EffectNegatePlayer, $negated)] : [];
        }
        if (null === $key) {
            return [];
        }
        $lines = [];
        foreach ($move->chosen as $card) {
            $number = self::number($card, $states);
            if (null !== $number) {
                $lines[] = JournalEntry::of($sequence, $turn, $seat, $key[0], ['number' => $number, ...$key[1]]);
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
     * [Above](#secret) — the number of `$card` when both seats see it in one of `$states`, else null.
     *
     * @param list<GameState> $states
     */
    private static function number(string $card, array $states): ?string
    {
        foreach ($states as $state) {
            if (OnePieceHiddenCards::for($state, 0)->hides($card) || OnePieceHiddenCards::for($state, 1)->hides($card)) {
                continue;
            }
            foreach ($state->seats as $seat) {
                $found = $seat->cardsById()[$card] ?? null;
                if (null !== $found) {
                    return $found->cardNumber;
                }
            }
        }

        return null;
    }
}
