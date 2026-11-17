<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Turn;

use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\State\GameState;

/**
 * What « premier tour » means — two readings the rulebook asks, written once and read wherever a rule asks them.
 *
 * <a id="premier-tour"></a>
 * - **6.3.1, 6.4.1** speak of the first turn of THE PLAYER WHO PLAYS FIRST: no draw, one DON!! instead of two
 *   (`ofTheFirstPlayer()`);
 * - **6.5.6.1** says « aucun des joueurs ne peut combattre au cours de SON premier tour »: the first turn of EACH
 *   seat (`isFirstTurnOf()`), which fiche 2.5 reads.
 *
 * <a id="rien-de-stocke"></a>
 * **Nothing is stored for them**: the turn number and `firstPlayer` re-derive both. Turns alternate strictly
 * (6.6.1.4: « l'adversaire devient le joueur au tour actif »), so turn 1 is the first player's first turn and turn 2
 * the second player's. That holds as long as no rule gives an extra turn or skips one; the Règles complètes write
 * none, and an effect that would is a reason to store a count then, not now.
 */
#[Draft]
final class FirstTurn
{
    /** 6.3.1, 6.4.1 — the current turn is the first turn of the player who plays first. */
    public static function ofTheFirstPlayer(GameState $state): bool
    {
        return null !== $state->firstPlayer && 1 === $state->turn;
    }

    /** 6.5.6.1 — the current turn is `$seat`'s own first turn: turn 1 for the first player, turn 2 for the other. */
    public static function isFirstTurnOf(GameState $state, int $seat): bool
    {
        $first = $state->firstPlayer;

        return null !== $first && $state->turn === ($seat === $first ? 1 : 2);
    }
}
