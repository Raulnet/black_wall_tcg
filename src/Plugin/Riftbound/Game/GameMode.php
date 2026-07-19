<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game;

/**
 * Rule 476 (Modes of Play) - a Mode dictates Victory Score, Battlefield
 * Count, setup, and first-turn adjustments (rule 478.1-478.8). Only rule
 * 480 (1v1 Duel) is implemented for the MVP; rule 481 (1v1 Match, a Bo3
 * wrapper around repeated Duels) and any Team mode are deliberately left
 * out rather than half-modeled - PROJECT_GUIDELINES principle 3: an
 * unconfirmed hypothesis (how a Bo3 match's Boardgame-per-game vs
 * Boardgame-per-match split should work) must not be implemented as if
 * settled.
 */
enum GameMode: string
{
    case Duel1v1 = '1v1_duel';

    /** Rule 480.3. */
    public function victoryScore(): int
    {
        return match ($this) {
            self::Duel1v1 => 8,
        };
    }

    /** Rule 480.4: number of Battlefields placed in the shared Battlefield Zone (each player contributes 3 during deck building per 480.4.a, but only this many are actually in play). */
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
}
