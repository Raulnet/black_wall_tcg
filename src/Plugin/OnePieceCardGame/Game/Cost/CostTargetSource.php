<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Cost;

use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\LiveGame;
use App\Plugin\OnePieceCardGame\Game\Request\ActionKind;
use App\Plugin\OnePieceCardGame\Game\Request\LegalAction;
use App\Plugin\OnePieceCardGame\Game\Request\LegalActionSource;
use App\Plugin\OnePieceCardGame\Game\Request\RequestKind;

/**
 * 8.4.4, 10.2.14.1 — the `target` request of a COST while the buffer has cards due (`PaymentBuffer::request()`): the
 * cards the cost's choosing action takes — to trash or to reveal from the hand, to return from the field —, one
 * « Choisir cette cible » per choice of N cards
 * (`CostPlan::pick()`) — one verified answer when the order of the selection is part of it (ADR 0302, ADR 0310) —,
 * « Ne rien choisir » — choosing none is not paying (8.3.1.3): the buffer empties —, and « Ne pas payer ce coût »
 * (`decline_cost`, ADR 0484 point 6, one-piece E5/4.24.1): the refusal `Cost/CostGestures` gives every buffer of a
 * cost, a « Non » for a « You may … : ».
 * It reads the buffer; the `target` of an effect resolving is `Resolve/TargetSource`'s, and neither offers while the
 * other's request is served.
 */
#[Draft]
final readonly class CostTargetSource implements LegalActionSource
{
    public function __construct(
        private CostStage $stage,
        private CostPlan $plan,
    ) {
    }

    public function answers(): RequestKind
    {
        return RequestKind::Target;
    }

    public function actions(LiveGame $game): array
    {
        $for = $game->buffer->for;
        if (null === $for || 0 === $game->buffer->cardsDue) {
            return [];
        }
        $subject = $this->stage->subject($game->state, $for);
        $parts = $subject['parts'];
        $pick = $this->plan->pick($subject['state'], $for->seat, $parts, $subject['card']);

        return [
            new LegalAction(ActionKind::ChooseNothing),
            new LegalAction(ActionKind::DeclineCost),
            ...(null === $pick ? [] : $pick->legal()),
        ];
    }
}
