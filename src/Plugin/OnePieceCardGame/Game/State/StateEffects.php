<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\State;

use App\Plugin\OnePieceCardGame\Game\Draft;

/**
 * The state with its effects in progress replaced — the `with…` of `GameState::$effects`, kept OUT of `GameState`:
 * the state already has ten public methods (the conventions' ceiling, `GameState::withDraws()` says why), so an
 * eleventh lives here, beside it, with nothing else. It checks no rule (`GameStateInvariants` is the verifier).
 */
#[Draft]
final class StateEffects
{
    public static function replaced(GameState $state, ActiveEffects $effects): GameState
    {
        return new GameState(
            $state->seed,
            $state->artefacts,
            $state->seats,
            $state->turn,
            $state->firstPlayer,
            $state->activeSeat,
            $state->phase,
            $state->battle,
            $state->outcome,
            $state->pending,
            $effects,
            $state->draws,
            $state->resolution,
            $state->policyPicks,
            $state->lastGestureTurn,
        );
    }
}
