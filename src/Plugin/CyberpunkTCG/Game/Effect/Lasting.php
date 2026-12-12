<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Effect;

use App\Plugin\CyberpunkTCG\Game\State\Effect\EffectDuration;
use App\Plugin\CyberpunkTCG\Game\State\Effect\LastingEffect;
use App\Plugin\CyberpunkTCG\Game\State\GameState;
use App\Plugin\CyberpunkTCG\Game\State\HeldCards;
use App\Plugin\CyberpunkTCG\Game\State\ZoneKind;

/**
 * <a id="les-durees"></a>
 * When an effect with a duration stops applying — cyberpunk E8/2.15, 10.23, 10.23.1: « *once there are no other
 * pending effects* ». Each end is taken by an imposed step of the turn, and a turn step is only ever taken when no
 * effect is pending nor resolving (`Turn\TurnSteps` serves the effects' steps first, 10.11.1): the queue is empty by
 * construction when a duration ends.
 *
 * | Duration | Ends at | Rule |
 * |---|---|---|
 * | `this_turn` | the step `end_of_turn_effects` of the turn, whoever's turn it began in | 8.16.2 |
 * | `until_your_next_turn` | the step `start_of_turn_effects` of its controller's next turn | 8.6.2.1 |
 * | `turn_played` | with `this_turn`: « the turn it's played » is this one (E8/2.23.2) | 8.16.2 |
 * | `next_turn` | the step `end_of_turn_effects` of the turn after it began, applying only then (E8/2.23.2) | 8.16.2 |
 * | `next_time_this_turn` | its piece's next attack, or fight for [a bound](EffectNodes.php#une-borne) | 8.16.2 |
 *
 * `next_time_this_turn` ends at the attack ({@see attacked()}, ADR 0543) or, written by a created trigger, at the
 * fight ({@see fought()}, ADR 0702).
 *
 * The other durations of the corpus (`during_your_turn`) end nowhere yet: {@see ENDED} does not
 * declare them, so no handler gives them and the register keeps their lines skipped (cause `duration`).
 *
 * <a id="une-piece-partie"></a>
 * **A card that leaves the field and the Legends area is no longer modified** ({@see kept()}): the power an effect
 * gives exists only where a power is read (3.17.2; 11.23.3 keeps the last power of the field for a {DEFEATED}, which
 * the effect's source remembers, 10.10.1). The card is dropped from the effects that named it, and an effect left
 * with no card ends: a card played again the same turn is a card without the bonus. `Engine\Referee` applies it after
 * every step and every answer, the one funnel every move crosses. A Program held by no area while its effects resolve
 * (4.14.2, [`HeldCards`](../State/HeldCards.php)) is not gone: « Bottom-deck it after you play it » names it until
 * [`Held`](Held.php#un-program-joue) sends it under its owner's deck (E8/2.23.5, 11.15.3).
 */
final class Lasting
{
    /** The durations whose end the engine takes, so the only ones a handler may give (`duration:` of the register). */
    public const array ENDED = [
        EffectDuration::ThisTurn,
        EffectDuration::UntilYourNextTurn,
        EffectDuration::TurnPlayed,
        EffectDuration::NextTurn,
    ];

    /**
     * The effects ended at the moment `$duration` names: at `this_turn`'s, every `this_turn` and `turn_played` one and
     * the `next_turn` ones that began before this turn; at `until_your_next_turn`'s, those `$seat` controls that began
     * before this turn.
     *
     * @return array{0: GameState, 1: list<array{source: string, card: string, cards: list<string>, duration: string}>}
     */
    public static function ended(GameState $state, EffectDuration $duration, int $seat): array
    {
        $kept = [];
        $ended = [];
        foreach ($state->effects->lasting as $lasting) {
            if (!self::ends($lasting, $duration, $seat, $state->turn)) {
                $kept[] = $lasting;
                continue;
            }
            $ended[] = [
                'source' => $lasting->source->id,
                'card' => $lasting->source->card,
                'cards' => $lasting->cards,
                'duration' => $lasting->duration->value,
            ];
        }

        return [[] === $ended ? $state : $state->withEffects($state->effects->withLasting($kept)), $ended];
    }

    private static function ends(LastingEffect $lasting, EffectDuration $moment, int $seat, int $turn): bool
    {
        if (EffectDuration::UntilYourNextTurn === $moment) {
            return $lasting->duration === $moment && $lasting->controller === $seat && $lasting->turn < $turn;
        }

        return match ($lasting->duration) {
            EffectDuration::ThisTurn, EffectDuration::TurnPlayed, EffectDuration::NextTimeThisTurn
                => EffectDuration::ThisTurn === $moment,
            EffectDuration::NextTurn => EffectDuration::ThisTurn === $moment && $lasting->turn < $turn,
            default => false,
        };
    }

    /**
     * E8/2.23.2, ADR 0543: « the next time this Unit attacks this turn » has come — the effects bound to it that name
     * `$attacker` end once it has declared its attack (9.3), their permission used for that one.
     */
    public static function attacked(GameState $state, string $attacker): GameState
    {
        return self::met($state, [$attacker], false);
    }

    /**
     * E8/2.23.3, ADR 0702: « the next time a rival Unit fights this turn » has come — the prohibitions [a created
     * trigger bounded](EffectNodes.php#une-borne) that name one of `$fighters` end once the fight is fought, applied
     * during it.
     *
     * @param list<string> $fighters
     */
    public static function fought(GameState $state, array $fighters): GameState
    {
        return self::met($state, $fighters, true);
    }

    /**
     * The `next_time_this_turn` effects naming one of `$pieces` ended — those a created trigger wrote (at a place
     * `effects.N.effects.M`, its fight) or the others (its attack).
     *
     * @param list<string> $pieces
     */
    private static function met(GameState $state, array $pieces, bool $bounded): GameState
    {
        $kept = array_values(array_filter(
            $state->effects->lasting,
            static fn (LastingEffect $lasting): bool => EffectDuration::NextTimeThisTurn !== $lasting->duration
                || $bounded !== (1 === preg_match('/^effects\.\d+\.effects\.\d+$/', $lasting->at))
                || [] === array_intersect($pieces, $lasting->cards),
        ));

        return \count($kept) === \count($state->effects->lasting)
            ? $state
            : $state->withEffects($state->effects->withLasting($kept));
    }

    /** [A card gone](#une-piece-partie) dropped from every effect that named it; the state as it is when none is. */
    public static function kept(GameState $state): GameState
    {
        if ([] === $state->effects->lasting) {
            return $state;
        }
        $kept = [];
        $changed = false;
        $held = HeldCards::of($state);
        foreach ($state->effects->lasting as $lasting) {
            $cards = array_values(array_filter(
                $lasting->cards,
                static fn (string $id): bool => self::inPlay($state, $id) || isset($held[$id]),
            ));
            if ($cards === $lasting->cards) {
                $kept[] = $lasting;
                continue;
            }
            $changed = true;
            if ([] !== $cards) {
                $kept[] = new LastingEffect(
                    $lasting->source,
                    $lasting->controller,
                    $lasting->line,
                    $lasting->at,
                    $cards,
                    $lasting->amount,
                    $lasting->duration,
                    $lasting->while,
                    $lasting->turn,
                );
            }
        }

        return $changed ? $state->withEffects($state->effects->withLasting($kept)) : $state;
    }

    private static function inPlay(GameState $state, string $id): bool
    {
        foreach ($state->seats as $seat) {
            $zone = $seat->zoneOf($id);
            if (ZoneKind::Field === $zone || ZoneKind::Legends === $zone) {
                return true;
            }
        }

        return false;
    }
}
