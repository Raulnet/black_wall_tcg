<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\End;

use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\Fact\Fact;
use App\Plugin\OnePieceCardGame\Game\Fact\FactApplier;
use App\Plugin\OnePieceCardGame\Game\Fact\FactKind;
use App\Plugin\OnePieceCardGame\Game\Request\RequestKind;
use App\Plugin\OnePieceCardGame\Game\State\GameState;

/**
 * The fact `reset_idle_turns`, applied (ADR 0469, point 3, `IdleTurns#remettre-a-zero`): it changes NOTHING of the
 * game — the `main` request stays asked, no card, no DON!!, no phase moves. What it does is to be a gesture that
 * counts: `CountedGestures`, which wraps every rule, writes its turn in `GameState::$lastGestureTurn`, and the count
 * is back to zero.
 *
 * It refuses (`\DomainException`) a fact of a seat that is not asked the `main` request in its own turn, and a reset
 * when the count has not begun — the offer never holds it then (`IdleTurnsResetSource`).
 */
#[Draft]
final readonly class IdleTurnsReset implements FactApplier
{
    public function kinds(): array
    {
        return [FactKind::ResetIdleTurns];
    }

    public function apply(GameState $state, Fact $fact): GameState
    {
        if (FactKind::ResetIdleTurns !== $fact->kind) {
            throw new \LogicException(sprintf('Resetting the count does not apply a %s fact.', $fact->kind->value));
        }
        $pending = $state->pending;
        if (null === $pending || RequestKind::Main !== $pending->kind || $pending->seat !== $fact->seat
            || $fact->seat !== $state->activeSeat) {
            throw new \DomainException(sprintf('Seat %d is not asked the `main` request (ADR 0469).', $fact->seat));
        }
        if (IdleTurns::passed($state) < 1) {
            throw new \DomainException('No turn was passed in a row: there is no count to reset (ADR 0469).');
        }

        return $state;
    }
}
