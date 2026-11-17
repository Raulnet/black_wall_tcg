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
 * 5.2.1.5 — « il annonce s'il jouera en premier ou en second » : the two answers, always both.
 */
#[Draft]
final readonly class FirstOrSecondSource implements LegalActionSource
{
    public function answers(): RequestKind
    {
        return RequestKind::FirstOrSecond;
    }

    public function actions(LiveGame $game): array
    {
        return [new LegalAction(ActionKind::PlayFirst), new LegalAction(ActionKind::PlaySecond)];
    }
}
