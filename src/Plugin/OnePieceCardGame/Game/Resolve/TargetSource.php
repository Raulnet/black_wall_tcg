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
 * 8.4.4, 4.8.1 — the answers to a `target` request: one « Choisir cette cible » per designation the selector allows
 * (`Pick::options()`, the cards chosen together in the action's designation), and « Ne rien choisir » when
 * « jusqu'à » allows none (8.4.4.1). A choice of number only (the top of a deck, DON!! cards) designates the first
 * cards, in order.
 */
#[Draft]
final readonly class TargetSource implements LegalActionSource
{
    public function __construct(private ResolvingEffects $effects, private Verbs $verbs)
    {
    }

    public function answers(): RequestKind
    {
        return RequestKind::Target;
    }

    public function actions(LiveGame $game): array
    {
        if (!$game->buffer->isEmpty()) {
            return []; // a cost's cards are chosen in the buffer: `Cost/CostTargetSource`
        }
        $state = $game->state;
        $seat = $state->pending?->seat;
        $current = $state->resolution->current;
        $instruction = null === $current ? null : $this->effects->instruction($current);
        if (null === $seat || null === $current || null === $instruction) {
            return [];
        }

        return array_map(
            static fn (array $ids): LegalAction => [] === $ids
                ? new LegalAction(ActionKind::ChooseNothing)
                : new LegalAction(ActionKind::ChooseTarget, $ids),
            $this->verbs->pick($state, $current, $instruction)->options(),
        );
    }
}
