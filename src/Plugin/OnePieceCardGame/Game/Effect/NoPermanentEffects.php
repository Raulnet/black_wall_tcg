<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Effect;

use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\State\CardInstance;
use App\Plugin\OnePieceCardGame\Game\State\GameState;

/**
 * 8.1.3.3 — the permanent effects as the Draft reads them before the executor exists: none. Fiche 3.2 replaces this
 * implementation by the one that reads the artefacts; nothing else changes.
 */
#[Draft]
final readonly class NoPermanentEffects implements PermanentEffects
{
    public function on(GameState $state, CardInstance $card): array
    {
        return [];
    }
}
