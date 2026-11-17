<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Turn;

use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\Procedure\Procedure;
use App\Plugin\OnePieceCardGame\Game\Request\RequestKind;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\PendingRequest;
use App\Plugin\OnePieceCardGame\Game\State\Phase;

/**
 * 6.5.2 — « Pendant la phase Principale, vous pouvez effectuer les actions de phase Principale suivantes […] dans
 * l'ordre de votre choix et autant de fois que vous le souhaitez. » The active seat is asked the `main` request.
 *
 * It starts from any Main phase with nothing pending, no battle and no effect waiting or resolving (8.6, fiche 3.2):
 * on entering the phase, and again after each action of the Main phase is resolved (fiches 2.3, 2.4, 2.5) — « autant
 * de fois que vous le souhaitez ». What the request offers is the sources' (`EndMainPhaseSource` here; playing a
 * card, giving DON!! and attacking add theirs).
 */
#[Draft]
final readonly class MainRequest implements Procedure
{
    public function rule(): string
    {
        return '6.5.2';
    }

    public function next(GameState $state): ?GameState
    {
        $active = $state->activeSeat;
        if (Phase::Main !== $state->phase || null === $active) {
            return null;
        }
        if (null !== $state->pending || null !== $state->battle || !$state->resolution->isIdle()) {
            return null;
        }

        return $state->withPending(new PendingRequest($active, RequestKind::Main));
    }
}
