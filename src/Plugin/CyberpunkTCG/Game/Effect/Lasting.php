<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Effect;

use App\Plugin\CyberpunkTCG\Game\State\Effect\EffectDuration;
use App\Plugin\CyberpunkTCG\Game\State\Effect\LastingEffect;
use App\Plugin\CyberpunkTCG\Game\State\GameState;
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
 *
 * The other durations of the corpus (`turn_played`, `next_turn`, `during_your_turn`, `next_time_this_turn`) end nowhere
 * yet: {@see ENDED} does not declare them, so no handler gives them and the register keeps their lines skipped
 * (cause `duration`).
 *
 * <a id="une-piece-partie"></a>
 * **A card that leaves the field and the Legends area is no longer modified** ({@see kept()}): the power an effect
 * gives exists only where a power is read (3.17.2; 11.23.3 keeps the last power of the field for a {DEFEATED}, which
 * the effect's source remembers, 10.10.1). The card is dropped from the effects that named it, and an effect left
 * with no card ends: a card played again the same turn is a card without the bonus. `Engine\Referee` applies it after
 * every step and every answer, the one funnel every move crosses.
 */
final class Lasting
{
    /** The durations whose end the engine takes, so the only ones a handler may give (`duration:` of the register). */
    public const array ENDED = [EffectDuration::ThisTurn, EffectDuration::UntilYourNextTurn];

    /**
     * The effects with `$duration` ended: every one for `this_turn`; for `until_your_next_turn` those `$seat` controls
     * that began before this turn.
     *
     * @return array{0: GameState, 1: list<array{source: string, card: string, cards: list<string>, duration: string}>}
     */
    public static function ended(GameState $state, EffectDuration $duration, int $seat): array
    {
        $kept = [];
        $ended = [];
        foreach ($state->effects->lasting as $lasting) {
            $ends = $lasting->duration === $duration && (EffectDuration::ThisTurn === $duration
                || ($lasting->controller === $seat && $lasting->turn < $state->turn));
            if (!$ends) {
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

    /** [A card gone](#une-piece-partie) dropped from every effect that named it; the state as it is when none is. */
    public static function kept(GameState $state): GameState
    {
        if ([] === $state->effects->lasting) {
            return $state;
        }
        $kept = [];
        $changed = false;
        foreach ($state->effects->lasting as $lasting) {
            $cards = array_values(array_filter(
                $lasting->cards,
                static fn (string $id): bool => self::inPlay($state, $id),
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
