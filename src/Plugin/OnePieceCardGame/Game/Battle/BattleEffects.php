<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Battle;

use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\State\EffectDuration;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\StateEffects;

/**
 * The NAMED PLACES of a battle where effects activate or end — called by the steps in the order the rulebook prints
 * (the stance of `Turn/TurnEffects`): the three where effects activate are empty (wave 3), the one where they end is
 * written (fiche 3.1).
 *
 * <a id="places"></a>
 * - 7.1.1.3 — `whenAttacking()`: [En attaquant], « quand vous attaquez », « quand vous vous faites attaquer » and
 *   [Attaque adverse] activate (wave 3, the executor of 3.2);
 * - 7.1.2.2 — `whenBlocking()`: [En bloquant] and « quand vous bloquez » activate once a [Bloqueur] is activated
 *   (10.2.15.1, wave 3);
 * - 7.1.5.2 — `atEndOfBattle()`: « à la fin de ce combat » and « si ce … combat » activate (wave 3);
 * - 7.1.5.3, 7.1.5.4 — `thisBattleEffectsEnd()`: the « pour tout le combat » effects of a seat become invalid, the
 *   active seat's first, then the other's (fiche 3.1, `GameState::$effects`).
 *
 * The steps already call them in the right order, so filling one changes no step.
 */
#[Draft]
final readonly class BattleEffects
{
    /** 7.1.1.3 — the effects of an attack declared and aimed activate. Wave 3. */
    public function whenAttacking(GameState $state): GameState
    {
        return $state;
    }

    /** 7.1.2.2 — a [Bloqueur] was activated: the [En bloquant] effects activate. Wave 3. */
    public function whenBlocking(GameState $state): GameState
    {
        return $state;
    }

    /** 7.1.5.2 — the « at the end of this battle » effects activate. Wave 3. */
    public function atEndOfBattle(GameState $state): GameState
    {
        return $state;
    }

    /**
     * 7.1.5.3, 7.1.5.4 — `$seat`'s effects lasting « for this battle » become invalid: the End of the battle calls it
     * for the active seat (7.1.5.3), then for the other (7.1.5.4).
     */
    public function thisBattleEffectsEnd(GameState $state, int $seat): GameState
    {
        return StateEffects::replaced($state, $state->effects->ending(EffectDuration::ThisBattle, $seat));
    }
}
