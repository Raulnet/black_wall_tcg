<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Turn;

use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\Fact\Fact;
use App\Plugin\OnePieceCardGame\Game\Fact\FactApplier;
use App\Plugin\OnePieceCardGame\Game\Fact\FactKind;
use App\Plugin\OnePieceCardGame\Game\Request\RequestKind;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\Phase;

/**
 * The one decision of the turn, applied: `end_main_phase` (6.5.2.1) — « avancez à 6.6. Phase de Fin ». The `main`
 * request is answered and the phase becomes End; what the End phase does is the next imposed step (`EndPhase`).
 *
 * It refuses (`\DomainException`) a fact of a seat that is not asked the `main` request.
 */
#[Draft]
final readonly class TurnApplier implements FactApplier
{
    public function kinds(): array
    {
        return [FactKind::EndMainPhase];
    }

    public function apply(GameState $state, Fact $fact): GameState
    {
        $pending = $state->pending;
        if (FactKind::EndMainPhase !== $fact->kind) {
            throw new \LogicException(sprintf('The turn does not apply a %s fact.', $fact->kind->value));
        }
        if (null === $pending || RequestKind::Main !== $pending->kind || $pending->seat !== $fact->seat) {
            throw new \DomainException(sprintf('Seat %d is not asked the `main` request (6.5.2).', $fact->seat));
        }

        return $state->withPending(null)->withTurn($state->turn, $state->activeSeat, Phase::End);
    }
}
