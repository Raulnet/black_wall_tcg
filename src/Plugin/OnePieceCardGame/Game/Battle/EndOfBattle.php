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
 * (7.1.5.3, 7.1.5.4) — three places of `BattleEffects` —; and the game goes back to 6.5.2 (7.1.5.5): the battle is
 * removed from the state, and `Turn/MainRequest` poses the `main` request again on its own. When 7.1.5.2 opened
 * effects, the battle is kept, marked (`State/Battle#fin`), until the executor has resolved them; the next pass goes on
 * from 7.1.5.3.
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
        $battle = $state->battle;
        if (null !== $battle && !$battle->ending) { // State/Battle#fin: 7.1.5.2, its effects resolved first
            $opened = $this->effects->atEndOfBattle($state);
            if (count($opened->resolution->queue) !== count($state->resolution->queue)) {
                return $opened->withBattle($battle->withEnding());
            }
        }
        $state = $this->effects->thisBattleEffectsEnd($state, $active);
        $state = $this->effects->thisBattleEffectsEnd($state, 1 - $active);

        return $state->withBattle(null);
    }
}
