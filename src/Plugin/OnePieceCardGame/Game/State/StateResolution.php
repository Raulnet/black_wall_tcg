<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\State;

use App\Plugin\OnePieceCardGame\Game\Draft;

/**
 * The state with its effect resolution replaced — the `with…` of `GameState::$resolution`, kept OUT of `GameState`
 * for the reason `StateEffects` is (the state has ten public methods). It checks no rule.
 */
#[Draft]
final class StateResolution
{
    public static function replaced(GameState $state, EffectResolution $resolution): GameState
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
            $state->effects,
            $state->draws,
            $resolution,
            $state->policyPicks,
            $state->lastGestureTurn,
        );
    }
}
