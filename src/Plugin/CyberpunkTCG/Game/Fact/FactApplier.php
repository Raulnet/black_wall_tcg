<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Fact;

use App\Plugin\CyberpunkTCG\Game\State\GameState;

/**
 * What applies one fact to the state it was recorded on and returns the next state at rest.
 *
 * Implemented by `Engine\Referee` (fiche 2.3): a pure function of the state and the fact, the chance it needs drawn
 * from the state's seed (fiche 2.1) or from the declaration of a declared game (fiche 2.4). It is the one place an
 * answer becomes a change of state, so that playing and replaying cannot diverge.
 */
interface FactApplier
{
    public function apply(GameState $state, Fact $fact): GameState;
}
