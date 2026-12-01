<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game;

use App\Plugin\OnePieceCardGame\Game\State\GameState;

/** The draws of a game with a seed: `Chance`, as every game drew before one-piece E5/5.4 ({@see Draws}). */
#[Draft]
final readonly class SeededDraws implements Draws
{
    public function shuffle(GameState $state, array $cards): array
    {
        return Chance::shuffle($state, $cards);
    }

    public function between(GameState $state, int $min, int $max): array
    {
        return Chance::between($state, $min, $max);
    }
}
