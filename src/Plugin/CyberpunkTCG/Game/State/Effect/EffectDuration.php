<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\State\Effect;

/**
 * How long an effect with a duration applies (10.23) — the ids of `Resources/Dictionary/durations.json` of category
 * `duration`, and `next_time_this_turn`, the occurrence a permission is `bound` to (ADR 0543): it applies until that
 * event has happened once, this turn. A test holds the cases equal to the dictionary's ids.
 *
 * Its end is read from the turn the effect began and the seat that controls it ([`LastingEffect`](LastingEffect.php)),
 * never stored: `this_turn` and `turn_played` end with that turn (8.16.2), `next_turn` with the turn after it,
 * `until_your_next_turn` when its controller's next turn begins (8.6.2.1).
 */
enum EffectDuration: string
{
    case ThisTurn = 'this_turn';
    case UntilYourNextTurn = 'until_your_next_turn';
    case TurnPlayed = 'turn_played';
    case DuringYourTurn = 'during_your_turn';
    case NextTurn = 'next_turn';
    case NextTimeThisTurn = 'next_time_this_turn';

    /**
     * The most turns after the one it began in that it may still apply — two seats take turns in alternation —, null
     * when the rulebook does not bound it (`during_your_turn`, `defined: false` in the dictionary).
     */
    public function turnsAtMost(): ?int
    {
        return match ($this) {
            self::ThisTurn, self::TurnPlayed, self::NextTimeThisTurn => 0,
            self::NextTurn => 1,
            self::UntilYourNextTurn => 2,
            self::DuringYourTurn => null,
        };
    }
}
