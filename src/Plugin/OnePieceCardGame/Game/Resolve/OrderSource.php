<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Resolve;

use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\LiveGame;
use App\Plugin\OnePieceCardGame\Game\Request\ActionKind;
use App\Plugin\OnePieceCardGame\Game\Request\LegalAction;
use App\Plugin\OnePieceCardGame\Game\Request\LegalActionSource;
use App\Plugin\OnePieceCardGame\Game\Request\RequestKind;

/**
 * 8.6.1.1, ADR 0296 — the answers to an `order` request: « Résoudre cet effet d'abord », one per effect of the group
 * its seat orders (`EffectOrder`), designating its card, its value the index of the effect in the card's artefact —
 * two effects of one card are two answers. No refusal: every effect of the group resolves, only the order is chosen.
 */
#[Draft]
final readonly class OrderSource implements LegalActionSource
{
    public function __construct(private EffectOrder $order)
    {
    }

    public function answers(): RequestKind
    {
        return RequestKind::Order;
    }

    public function actions(LiveGame $game): array
    {
        $queue = $game->state->resolution->queue;
        $actions = [];
        foreach ($this->order->asking($game->state) as $position => $index) {
            $actions[] = new LegalAction(ActionKind::ResolveFirst, [$queue[$position]->card], $index);
        }

        return $actions;
    }
}
