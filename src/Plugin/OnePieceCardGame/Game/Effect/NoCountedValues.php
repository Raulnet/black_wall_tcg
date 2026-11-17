<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Effect;

use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\Modification;

/**
 * 1.3.6 — a Count before the executor exists: it THROWS, since no rule of the Draft produces a modification by a Count
 * yet, and a Count read as zero would be a guess. Fiche 3.2 replaces it.
 */
#[Draft]
final readonly class NoCountedValues implements CountedValues
{
    public function of(GameState $state, Modification $modification): int
    {
        throw new \LogicException(sprintf(
            'The Count %s of %s is counted by the executor of effects (fiche 3.2), which does not exist yet.',
            (string) $modification->count,
            $modification->sourceCard,
        ));
    }
}
