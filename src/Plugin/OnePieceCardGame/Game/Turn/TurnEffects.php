<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Turn;

use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\Resolve\DeferredInstructions;
use App\Plugin\OnePieceCardGame\Game\State\EffectDuration;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\StateEffects;

/**
 * The NAMED PLACES of the turn where effects begin or end — called by the phases in the order the rulebook prints.
 *
 * <a id="places"></a>
 * The two places where effects in progress END are written (fiche 3.1, `GameState::$effects`, `EffectDuration`);
 * the three where automatic effects « s'activent » are empty, for the executor of wave 3 (3.2). The phases call them
 * in the right order, so filling one changes no phase.
 *
 * - 6.2.1 — `untilYourNextTurnEnds()`: « jusqu'au début de votre prochain tour » ends;
 * - 6.2.2 — `startOfTurn()`: « au début de votre tour / du tour de votre adversaire » activates;
 * - 6.5.1 — `startOfMainPhase()`: « au début de la phase Principale » activates;
 * - 6.6.1.1 — `endOfYourTurn()`: « Fin de votre tour » activates (once only, 6.6.1.1.1);
 * - 6.6.1.2, 6.6.1.3 — `thisTurnEffectsEnd()`: « pour tout le tour » and « jusqu'à la fin du tour » of a seat end,
 *   the active seat's first, then the other's — and, for the other, « until the end of your opponent's next turn /
 *   End Phase », at the first End phase of an opponent's turn that comes (`EffectDuration`, ADR 0300).
 */
#[Draft]
final readonly class TurnEffects
{
    /**
     * 6.2.1 — the ACTIVE seat's effects in progress lasting « until the start of your next turn » end, at its Refresh
     * phase. Any Refresh of that seat after the effect was applied is « votre prochain tour »: no turn number needed.
     */
    public function untilYourNextTurnEnds(GameState $state): GameState
    {
        $active = $state->activeSeat;
        if (null === $active) {
            return $state;
        }

        return StateEffects::replaced(
            $state,
            $state->effects->ending(EffectDuration::UntilStartOfYourNextTurn, $active),
        );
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

    /**
     * 6.6.1.1 — the « End of your turn » effects activate, once only (6.6.1.1.1): the instructions an effect deferred
     * to « the end of this turn » join the queue (`Resolve/DeferredInstructions`, 10.2.7.1); no `[End of Your Turn]`
     * window is opened yet.
     */
    public function endOfYourTurn(GameState $state): GameState
    {
        return DeferredInstructions::endOfTurn($state);
    }

    /**
     * 6.6.1.2, 6.6.1.3 — `$seat`'s effects lasting « this turn » / « until the end of the turn » become invalid: the
     * End phase calls it for the active seat (6.6.1.2), then for the other (6.6.1.3).
     */
    public function thisTurnEffectsEnd(GameState $state, int $seat): GameState
    {
        $effects = $state->effects->ending(EffectDuration::ThisTurn, $seat);
        if ($seat !== $state->activeSeat) { // 6.6.1.3, ADR 0300: the first End phase of `$seat`'s opponent that comes
            $effects = $effects->ending(EffectDuration::UntilEndOfOpponentsNextTurn, $seat)
                ->ending(EffectDuration::UntilEndOfOpponentsNextEndPhase, $seat);
        }

        return StateEffects::replaced($state, $effects);
    }
}
