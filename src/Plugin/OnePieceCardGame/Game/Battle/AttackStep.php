<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Battle;

use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\Procedure\Procedure;
use App\Plugin\OnePieceCardGame\Game\State\BattleStep;
use App\Plugin\OnePieceCardGame\Game\State\GameState;

/**
 * 7.1.1 — the end of the Attack step, once its target is chosen (7.1.1.2): the effects of an attack activate
 * (7.1.1.3, `BattleEffects::whenAttacking()`, empty), then the battle goes to its Block step (7.1.2), or to its End
 * if the attacker or the target changed zone (7.1.1.4, `BattleSteps::after()`).
 */
#[Draft]
final readonly class AttackStep implements Procedure
{
    public function __construct(private BattleEffects $effects)
    {
    }

    public function rule(): string
    {
        return '7.1.1';
    }

    public function next(GameState $state): ?GameState
    {
        if (null === BattleSteps::at($state, BattleStep::Attack)) {
            return null;
        }
        $state = $this->effects->whenAttacking($state);
        $battle = $state->battle ?? throw new \LogicException('The effects of an attack keep the battle (7.1.1.3).');

        return BattleSteps::after($state, $battle, BattleStep::Block);
    }
}
