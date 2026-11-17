<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Battle;

use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\Procedure\Procedure;
use App\Plugin\OnePieceCardGame\Game\State\BattleStep;
use App\Plugin\OnePieceCardGame\Game\State\GameState;

/**
 * 7.1.5 — the End of the battle, in the order printed: the battle ends (7.1.5.1); the « at the end of this battle »
 * effects activate (7.1.5.2); the « for this battle » effects of the active seat, then of the other, become invalid
 * (7.1.5.3, 7.1.5.4) — three places of `BattleEffects`, the first empty until wave 3 —; and the game goes back to 6.5.2 (7.1.5.5): the battle
 * is removed from the state, and `Turn/MainRequest` poses the `main` request again on its own.
 */
#[Draft]
final readonly class EndOfBattle implements Procedure
{
    public function __construct(private BattleEffects $effects)
    {
    }

    public function rule(): string
    {
        return '7.1.5';
    }

    public function next(GameState $state): ?GameState
    {
        $active = $state->activeSeat;
        if (null === BattleSteps::at($state, BattleStep::End) || null === $active) {
            return null;
        }
        $state = $this->effects->atEndOfBattle($state);
        $state = $this->effects->thisBattleEffectsEnd($state, $active);
        $state = $this->effects->thisBattleEffectsEnd($state, 1 - $active);

        return $state->withBattle(null);
    }
}
