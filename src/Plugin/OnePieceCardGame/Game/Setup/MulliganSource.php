<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Setup;

use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\LiveGame;
use App\Plugin\OnePieceCardGame\Game\Request\ActionKind;
use App\Plugin\OnePieceCardGame\Game\Request\LegalAction;
use App\Plugin\OnePieceCardGame\Game\Request\LegalActionSource;
use App\Plugin\OnePieceCardGame\Game\Request\RequestKind;

/**
 * 5.2.1.6, 5.2.1.6.1 — « chaque joueur peut choisir de repiocher sa main » : keep it, or redraw all of it. Always
 * both: the rule puts no condition on the redraw, and the engine holds no opinion on a hand (ADR 0065).
 */
#[Draft]
final readonly class MulliganSource implements LegalActionSource
{
    public function answers(): RequestKind
    {
        return RequestKind::Mulligan;
    }

    public function actions(LiveGame $game): array
    {
        return [new LegalAction(ActionKind::KeepHand), new LegalAction(ActionKind::RedrawHand)];
    }
}
