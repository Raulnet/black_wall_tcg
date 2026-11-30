<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\End;

use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\LiveGame;
use App\Plugin\OnePieceCardGame\Game\Request\ActionKind;
use App\Plugin\OnePieceCardGame\Game\Request\LegalAction;
use App\Plugin\OnePieceCardGame\Game\Request\LegalActionSource;
use App\Plugin\OnePieceCardGame\Game\Request\RequestKind;
use App\Plugin\OnePieceCardGame\Game\State\Phase;

/**
 * `reset_idle_turns` — the count of the turns passed in a row reset (ADR 0469, point 3, `IdleTurns#remettre-a-zero`):
 * one source of `main` among several, offered to the seat whose turn it is in its Main phase **only once the count
 * has begun** (`IdleTurns::passed()` at least 1). Its value is that count: `reset_idle_turns=5` is the last turn before
 * the draw. Not offered when the count is nil — before any turn passed, or once a gesture counted in this turn.
 */
#[Draft]
final readonly class IdleTurnsResetSource implements LegalActionSource
{
    public function answers(): RequestKind
    {
        return RequestKind::Main;
    }

    public function actions(LiveGame $game): array
    {
        $state = $game->state;
        $passed = IdleTurns::passed($state);
        if (Phase::Main !== $state->phase || $passed < 1 || $state->pending?->seat !== $state->activeSeat) {
            return [];
        }

        return [new LegalAction(ActionKind::ResetIdleTurns, value: $passed)];
    }
}
