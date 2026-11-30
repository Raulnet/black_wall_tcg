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
 * has begun** (`IdleTurns::passed()` at least 1). Not offered when the count is nil — before any turn passed, or once
 * a gesture counted in this turn.
 *
 * <a id="identifiant"></a>
 * **Its identifier is `reset_idle_turns`, bare, and it carries no value** (ADR 0481, point 3): the count it resets is
 * read in the state (`IdleTurns::passed()`, served as `idleTurns`), by the screen and by the caller of a CPU policy
 * (`Policy/CpuAnswers::atTheLimit()`), never in the identifier. `reset_idle_turns=5` is not an action of any offer.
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

        return [new LegalAction(ActionKind::ResetIdleTurns)];
    }
}
