<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game;

/**
 * Rule 481 (Modes of Play) - a Mode dictates Victory Score, Battlefield
 * Count, setup, and first-turn adjustments (rule 483.1-483.8). Only rule
 * 485 (1v1 Duel) is implemented for the MVP; rule 486 (1v1 Match, a Bo3
 * wrapper around repeated Duels) and any Team mode are deliberately left
 * out rather than half-modeled - PROJECT_GUIDELINES principle 3: an
 * unconfirmed hypothesis (how a Bo3 match's Boardgame-per-game vs
 * Boardgame-per-match split should work) must not be implemented as if
 * settled.
 */
enum GameMode: string
{
    case Duel1v1 = '1v1_duel';

    /** Rule 485.3. */
    public function victoryScore(): int
    {
        return match ($this) {
            self::Duel1v1 => 8,
        };
    }

    /** Rule 485.4: number of Battlefields placed in the shared Battlefield Zone (each player contributes 3 during deck building per 485.4.a, but only this many are actually in play). */
    public function battlefieldCount(): int
    {
        return match ($this) {
            self::Duel1v1 => 2,
        };
    }

    public function playerCount(): int
    {
        return match ($this) {
            self::Duel1v1 => 2,
        };
    }

    /**
     * Rule 483.7 (First Turn Process) as rule 485.7 spells it out for the Duel: "The player going
     * second channels an *extra* Rune from their Rune Deck during their first Channel Phase of the
     * game."
     *
     * It lives on the Mode and not in the turn engine because 483.7 makes it a property of the
     * Mode — and because the other Modes do not say the same thing, which is the trap this method
     * exists to spring. 487.7, 488.7 and 489.7 add a second adjustment the Duel does NOT have:
     * "The player going first *does not draw a card* during their first Draw Phase." A Mode added
     * here inherits nothing; it states its own First Turn Process, and the day one of them skips a
     * draw, that is a second method next to this one rather than a condition inside the Draw Phase.
     */
    public function extraRuneOnTheDraw(): int
    {
        return match ($this) {
            self::Duel1v1 => 1,
        };
    }
}
