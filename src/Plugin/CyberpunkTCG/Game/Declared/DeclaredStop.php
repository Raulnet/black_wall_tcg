<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Declared;

/** Why a declared game stopped where it did — cyberpunk E8/2.4. */
enum DeclaredStop: string
{
    /**
     * Nothing is imposed and nothing more is declared at a resting point: the Main Phase is open (8.8) — the turn
     * player's free choice, where a declaration naturally ends —, or the game is over (1.13, 1.17).
     */
    case Reached = 'reached';
    /** A seat is asked and its declared answers are spent: the POSITION a declaration writes when it stops early. */
    case Waiting = 'waiting';
    /** A declared answer is not in the offer: the rule refused it, as it refuses a human's. */
    case Refused = 'refused';
    /** The named point a caller asked for is reached (`DeclaredGame::to()`, cyberpunk E8/2.11). */
    case Point = 'point';
}
