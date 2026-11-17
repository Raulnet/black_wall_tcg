<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Turn;

use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\State\GameState;

/**
 * The NAMED PLACES of the turn where effects begin or end — called by the phases in the order the rulebook prints,
 * empty today: each returns the state unchanged.
 *
 * <a id="places"></a>
 * Who fills them: the effects in progress and their durations are fiche 3.1 (`GameState::$effects`); the automatic
 * effects that « s'activent » at a moment are the executor of wave 3 (3.2). The phases already call them in the right
 * order, so filling one changes no phase.
 *
 * - 6.2.1 — `untilYourNextTurnEnds()`: « jusqu'au début de votre prochain tour » ends;
 * - 6.2.2 — `startOfTurn()`: « au début de votre tour / du tour de votre adversaire » activates;
 * - 6.5.1 — `startOfMainPhase()`: « au début de la phase Principale » activates;
 * - 6.6.1.1 — `endOfYourTurn()`: « Fin de votre tour » activates (once only, 6.6.1.1.1);
 * - 6.6.1.2, 6.6.1.3 — `thisTurnEffectsEnd()`: « pour tout le tour » and « jusqu'à la fin du tour » of a seat end,
 *   the active seat's first, then the other's.
 */
#[Draft]
final readonly class TurnEffects
{
    /** 6.2.1 — the effects in progress lasting « until the start of your next turn » end. Empty until fiche 3.1. */
    public function untilYourNextTurnEnds(GameState $state): GameState
    {
        return $state;
    }

    /** 6.2.2 — the « at the start of your turn / your opponent's turn » effects of both seats activate. Wave 3. */
    public function startOfTurn(GameState $state): GameState
    {
        return $state;
    }

    /** 6.5.1 — the « at the start of the Main phase » effects of both seats activate. Wave 3. */
    public function startOfMainPhase(GameState $state): GameState
    {
        return $state;
    }

    /** 6.6.1.1 — the « End of your turn » effects activate, once only (6.6.1.1.1). Wave 3. */
    public function endOfYourTurn(GameState $state): GameState
    {
        return $state;
    }

    /** 6.6.1.2, 6.6.1.3 — `$seat`'s effects lasting « this turn » / « until the end of the turn » end. Fiche 3.1. */
    public function thisTurnEffectsEnd(GameState $state, int $seat): GameState
    {
        return $state;
    }
}
