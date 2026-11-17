<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Battle;

use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\LiveGame;
use App\Plugin\OnePieceCardGame\Game\Request\ActionKind;
use App\Plugin\OnePieceCardGame\Game\Request\LegalAction;
use App\Plugin\OnePieceCardGame\Game\Request\LegalActionSource;
use App\Plugin\OnePieceCardGame\Game\Request\RequestKind;

/**
 * 7.1.2.1, 10.1.4.1 — the answers of the `block` request: « Bloquer avec cette carte » (`block:{card}`) for each card
 * `DefenderChoices::blockers()` allows, and « Ne pas bloquer » (`no_block`), the refusal named by what it refuses.
 * The request is posed only when there is a blocker (`Battle/BlockStep`), so the offer always holds both.
 */
#[Draft]
final readonly class BlockSource implements LegalActionSource
{
    public function __construct(private DefenderChoices $choices)
    {
    }

    public function answers(): RequestKind
    {
        return RequestKind::Block;
    }

    public function actions(LiveGame $game): array
    {
        $blocks = array_map(
            static fn (string $blocker): LegalAction => new LegalAction(ActionKind::Block, [$blocker]),
            $this->choices->blockers($game->state),
        );

        return [...$blocks, new LegalAction(ActionKind::NoBlock)];
    }
}
