<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Battle;

use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\Procedure\Procedure;
use App\Plugin\OnePieceCardGame\Game\Request\RequestKind;
use App\Plugin\OnePieceCardGame\Game\State\BattleStep;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\PendingRequest;

/**
 * 7.1.2 — the Block step: the attacked seat may activate ONE [Bloqueur] in this battle (7.1.2.1).
 *
 * <a id="blocage"></a>
 * **The `block` request is posed only when a card can block** (`DefenderChoices::blockers()`): with none, its one
 * answer would be « Ne pas bloquer », and a request with one answer is not posed: the step goes on to the Counter
 * step (7.1.3), or to the End if a card changed zone (7.1.2.3).
 *
 * **It starts once the effects of the attack have resolved** (8.6.3, `BattleEffects::whenAttacking()`), and reads
 * first the guard of the Attack step (7.1.1.4): the attacker or the target changed zone, the battle goes to its End.
 *
 * When blockers exist, the request goes to the attacked seat, about the battle (`about` empty), and the step STAYS at
 * Block: the applier of the `block` answer (`BlockApplier`) changes the target (7.1.2.2's effects in between) and hands
 * over through `BattleSteps::after()` to the Counter step, so that this procedure does not pose the request again —
 * unless an [En bloquant] opened: the battle is then `blocked` (`State/Battle#bloque`), and this procedure hands over
 * once the queue is empty, reading the guard of 7.1.2.3 after those effects.
 */
#[Draft]
final readonly class BlockStep implements Procedure
{
    public function __construct(private DefenderChoices $choices)
    {
    }

    public function rule(): string
    {
        return '7.1.2';
    }

    public function next(GameState $state): ?GameState
    {
        $battle = BattleSteps::at($state, BattleStep::Block);
        if (null === $battle || null === $state->activeSeat || !$state->resolution->isIdle()) {
            return null;
        }
        if ($battle->blocked) { // 7.1.2.2 resolved: the block's effects done, 7.1.2.3 read now
            return BattleSteps::after($state, $battle, BattleStep::Counter);
        }
        if (!BattleSteps::stayed($state, $battle)) {
            return $state->withBattle($battle->withStep(BattleStep::End));
        }
        if ([] !== $this->choices->blockers($state)) {
            return $state->withPending(new PendingRequest(1 - $state->activeSeat, RequestKind::Block));
        }

        return BattleSteps::after($state, $battle, BattleStep::Counter);
    }
}
