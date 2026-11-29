<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\State;

use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\Policy\PolicyChance;

/**
 * The counter of a seat's policy chance in the state (`GameState::$policyPicks`, ADR 0372,
 * [the state](GameState.php#le-hasard-du-cpu)) — read into the chance a policy draws with, written back once it has
 * answered. Kept OUT of `GameState` for the reason `StateEffects` is (the state has ten public methods). It checks no
 * rule: no rule reads the counter.
 *
 * <a id="hors-du-rejeu"></a>
 * **A replay of the facts asks no policy** (`Referee::replay()`): it rebuilds every key of the state but this one,
 * which stays where the origin put it. `engine()` is the state a replay can rebuild — the payload without the
 * counter —, what the comparisons of a game to its replay compare (`Run/DraftBench`).
 */
#[Draft]
final class StatePolicy
{
    /** The chance the policy answering for `$seat` draws with: the game's seed, the seat, its picks so far. */
    public static function chance(GameState $state, int $seat): PolicyChance
    {
        return new PolicyChance($state->seed, $seat, 0 === $seat ? $state->policyPicks[0] : $state->policyPicks[1]);
    }

    /** The state once the policy of `$chance->seat` has answered: its counter is now `$chance->picks`. */
    public static function picked(GameState $state, PolicyChance $chance): GameState
    {
        $picks = $state->policyPicks;
        $picks[0 === $chance->seat ? 0 : 1] = $chance->picks;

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
            $state->resolution,
            $picks,
            $state->lastGestureTurn,
        );
    }

    /**
     * [Above](#hors-du-rejeu) — the serialised state without the counter of the policies.
     *
     * @return array<string, mixed>
     */
    public static function engine(GameState $state): array
    {
        $data = $state->toArray();
        unset($data['policyPicks']);

        return $data;
    }
}
