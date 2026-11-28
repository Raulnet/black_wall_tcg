<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Service\GameSetup\Step;

use App\Plugin\OnePieceCardGame\Game\State\ActiveEffect;
use App\Plugin\OnePieceCardGame\Game\State\EffectDuration;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\Phase;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;

/**
 * The end of the Main phase and the end of a turn (one-piece E5/4.9) — read in the two states, never in the engine.
 *
 * <a id="fin-de-la-phase-principale"></a>
 * **The fact `end_main_phase`** (6.5.2.1) serves `phase` End and nothing else: the Main request is lifted, the End
 * phase reached. Anything else that moved in the same rank makes it `partial` (`StepMoves::covers()`).
 *
 * <a id="expire"></a>
 * **`expire {seat, cards}`** — the effects in progress of `seat` that the End phase ends (6.6.1.2 for the active seat,
 * then 6.6.1.3 for the other) stop on these cards of the field, in one batch. The effects are those of the state
 * before and no longer in the state after, whose duration ends at that place (`EffectDuration`): `this_turn` for both
 * seats, and for the non-active seat `until_end_of_opponents_next_turn` / `…_next_end_phase` (ADR 0300). `seat` is the
 * seat whose effects end — the rule's order —; the cards are those of the Leader, Character and Stage areas of either
 * seat in the state before that the ended effects applied to, in the order they were applied. **One per seat and per
 * `modifies`** (E5/4.21, `expires()`), in the order of the effects: what falls is said — `power`, `keyword`… An ended
 * effect on a player serves `cards: []` and `player`; one on no card of the field serves no move. The effects that end
 * in the Refresh phase (6.2.1 `until_start_of_your_next_turn`, 6.2.4 `next_refresh_phase`) are the start of the turn's
 * ([`TurnSteps`](TurnSteps.php#ordre)); the `[Once Per Turn]` used this turn fall here too, after the effects
 * ([`OncePerTurnMarks`](OncePerTurnMarks.php#expire)).
 */
final class TurnEndSteps
{
    private const array FIELD = [ZoneKind::Leader, ZoneKind::Character, ZoneKind::Stage];

    /** @return list<StepMove>|null the moves of the fact `end_main_phase`, null when the two states are not it */
    public static function fact(GameState $before, GameState $after, StepFact $fact): ?array
    {
        if ('end_main_phase' !== $fact->kind || Phase::Main !== $before->phase || Phase::End !== $after->phase
            || $after->turn !== $before->turn) {
            return null;
        }

        return [StepMove::plain(StepMoveKind::Phase, ['phase' => Phase::End->value])];
    }

    /** @return list<StepMove> the `expire` of the active seat, then of the other — none when nothing of the field */
    public static function expired(GameState $before, GameState $after): array
    {
        $active = $before->activeSeat;
        if (null === $active) {
            return [];
        }
        $field = self::field($before);
        $ended = array_values(array_filter(
            self::ended($before, $after),
            static fn (ActiveEffect $effect): bool => self::endsAtTheEndPhase($effect, $active),
        ));

        return [...self::expires($ended, $active, $field), ...self::expires($ended, 1 - $active, $field),
            ...OncePerTurnMarks::expired($before, $after)];
    }

    /**
     * [Above](#expire) — the `expire` of `$seat`'s effects among `$ended`: one per `modifies` (and per player for an
     * effect on a player), in the order of the effects, on the cards of `$field` they applied to.
     *
     * @param list<ActiveEffect> $ended
     * @param list<string>       $field
     *
     * @return list<StepMove>
     */
    public static function expires(array $ended, int $seat, array $field): array
    {
        [$groups, $cards] = [[], []];
        foreach ($ended as $effect) {
            if ($effect->seat !== $seat) {
                continue;
            }
            $modifies = $effect->modification->modifies->value;
            $key = $modifies . '|' . ($effect->player ?? '');
            $groups[$key] ??= ['seat' => $seat, 'modifies' => $modifies,
                ...null === $effect->player ? [] : ['player' => $effect->player]];
            $cards[$key] = [...$cards[$key] ?? [], ...array_values(array_intersect($effect->cards, $field))];
        }
        $moves = [];
        foreach ($groups as $key => $fields) {
            $on = array_values(array_unique($cards[$key]));
            if ([] !== $on || isset($fields['player'])) {
                $moves[] = StepMove::plain(StepMoveKind::Expire, ['seat' => $seat, 'cards' => $on,
                    ...array_diff_key($fields, ['seat' => true])]);
            }
        }

        return $moves;
    }

    /** Whether 6.6.1.2 / 6.6.1.3 of a turn whose active seat is `$active` ends `$effect`. */
    private static function endsAtTheEndPhase(ActiveEffect $effect, int $active): bool
    {
        return match ($effect->duration) {
            EffectDuration::ThisTurn => true,
            EffectDuration::UntilEndOfOpponentsNextTurn,
            EffectDuration::UntilEndOfOpponentsNextEndPhase => $effect->seat !== $active,
            default => false,
        };
    }

    /** @return list<ActiveEffect> the effects in progress of `$before` that `$after` no longer has, counted once */
    public static function ended(GameState $before, GameState $after): array
    {
        $left = [];
        foreach ($after->effects->effects as $effect) {
            $key = (string) json_encode($effect->toArray());
            $left[$key] = ($left[$key] ?? 0) + 1;
        }
        $ended = [];
        foreach ($before->effects->effects as $effect) {
            $key = (string) json_encode($effect->toArray());
            if (0 < ($left[$key] ?? 0)) {
                --$left[$key];
                continue;
            }
            $ended[] = $effect;
        }

        return $ended;
    }

    /** @return list<string> the cards of the Leader, Character and Stage areas of both seats */
    public static function field(GameState $state): array
    {
        $ids = [];
        foreach ($state->seats as $seat) {
            foreach (self::FIELD as $kind) {
                $ids = [...$ids, ...$seat->zone($kind)->ids()];
            }
        }

        return $ids;
    }
}
