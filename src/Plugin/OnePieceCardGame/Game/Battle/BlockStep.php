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
 * answer would be « Ne pas bloquer », and a request with one answer is not posed. Today no card can — [Bloqueur] is
 * fiche 3.3 —, so the step goes on to the Counter step (7.1.3), or to the End if a card changed zone (7.1.2.3).
 *
 * When blockers exist, the request goes to the attacked seat, about the battle (`about` empty), and the step STAYS at
 * Block: the applier of the `block` answer (fiche 3.3) changes the target (7.1.2.2's effects in between) and hands over
 * through `BattleSteps::after()` to the Counter step, so that this procedure does not pose the request again.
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
        if (null === $battle || null === $state->activeSeat) {
            return null;
        }
        if ([] !== $this->choices->blockers($state)) {
            return $state->withPending(new PendingRequest(1 - $state->activeSeat, RequestKind::Block));
        }

        return BattleSteps::after($state, $battle, BattleStep::Counter);
    }
}
