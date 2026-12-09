<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Request\Turn;

use App\Plugin\CyberpunkTCG\Game\Request\ActionKind;
use App\Plugin\CyberpunkTCG\Game\Request\ActionVerdict;
use App\Plugin\CyberpunkTCG\Game\Request\LegalAction;
use App\Plugin\CyberpunkTCG\Game\State\GameState;

/**
 * An answer that designates nothing and is always open while its request is: `pass_turn` — 8.9, « at any point during
 * your Main phase while you are not taking an action, you may choose to pass your turn » — and `end_react_step` —
 * 9.12, « while not taking a reaction and while there are no effects pending resolution, the defending player may
 * choose to end the React Step » (no effect is ever pending at palier B, ADR 0692).
 *
 * So the Main Phase and the React Step always offer at least one action: neither request can block the game.
 */
final readonly class GestureRules implements ActionRules
{
    public function __construct(private ActionKind $kind)
    {
        if (ActionKind::PassTurn !== $kind && ActionKind::EndReactStep !== $kind) {
            throw new \InvalidArgumentException(sprintf('`%s` designates something.', $kind->value));
        }
    }

    public function kinds(): array
    {
        return [$this->kind];
    }

    public function candidates(GameState $state, int $seat): array
    {
        return [new LegalAction($this->kind)];
    }

    public function refusal(GameState $state, int $seat, LegalAction $action): ?ActionVerdict
    {
        return Board::arity($action, 0);
    }
}
