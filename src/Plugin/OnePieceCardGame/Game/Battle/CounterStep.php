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
 * 7.1.3 — the Counter step: the attacked seat may counter, in any order and as many times as it wishes (7.1.3.1).
 *
 * <a id="contre"></a>
 * **The `counter` request is posed only when the attacked seat has something to counter with**
 * (`DefenderChoices::counters()`): with nothing, its one answer would be « Ne pas contrer », and a request with one
 * answer is not posed. Today nothing can — the Counter is fiche 3.5 —, so the step goes on to the Damage step (7.1.4),
 * or to the End if a card changed zone (7.1.3.1.3).
 *
 * When a counter exists, the request goes to the attacked seat, about the battle, and the step STAYS at Counter: each
 * counter answer (fiche 3.5) leaves it there, so that this procedure poses the request again — « autant de fois qu'il
 * le souhaite » —, and « Ne pas contrer » hands over through `BattleSteps::after()` to the Damage step.
 */
#[Draft]
final readonly class CounterStep implements Procedure
{
    public function __construct(private DefenderChoices $choices)
    {
    }

    public function rule(): string
    {
        return '7.1.3';
    }

    public function next(GameState $state): ?GameState
    {
        $battle = BattleSteps::at($state, BattleStep::Counter);
        if (null === $battle || null === $state->activeSeat) {
            return null;
        }
        if ([] !== $this->choices->counters($state)) {
            return $state->withPending(new PendingRequest(1 - $state->activeSeat, RequestKind::Counter));
        }

        return BattleSteps::after($state, $battle, BattleStep::Damage);
    }
}
