<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Turn;

use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\LiveGame;
use App\Plugin\OnePieceCardGame\Game\Request\ActionKind;
use App\Plugin\OnePieceCardGame\Game\Request\LegalAction;
use App\Plugin\OnePieceCardGame\Game\Request\LegalActionSource;
use App\Plugin\OnePieceCardGame\Game\Request\RequestKind;

/**
 * 6.5.2.1 — « Lorsque vous déclarez la fin de la phase Principale, avancez à 6.6. Phase de Fin » : always offered in
 * the Main phase, with no condition. One source of `main` among several: playing a card (2.3), giving DON!! (2.4) and
 * declaring an attack (2.5) are theirs, and none of them knows this one.
 */
#[Draft]
final readonly class EndMainPhaseSource implements LegalActionSource
{
    public function answers(): RequestKind
    {
        return RequestKind::Main;
    }

    public function actions(LiveGame $game): array
    {
        return [new LegalAction(ActionKind::EndMainPhase)];
    }
}
