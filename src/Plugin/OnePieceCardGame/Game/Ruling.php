<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game;

use App\Plugin\OnePieceCardGame\Game\Request\ActionVerdict;

/**
 * What answering a request gives back: the verdict, and the game after it — the same game when the answer is
 * refused, since a refusal changes nothing.
 */
#[Draft]
final readonly class Ruling
{
    public function __construct(
        public ActionVerdict $verdict,
        public LiveGame $game,
    ) {
    }
}
