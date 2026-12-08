<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Chance;

/**
 * A declared draw that cannot be what the game draws at its rank: an order that is not a permutation of the list
 * shuffled, an integer out of its range, a rank of the other kind, or a declaration given to a game with a seed. It
 * names the rank of the draw; the declaration is wrong, never the game.
 */
final class RefusedDraw extends \RuntimeException
{
    public function __construct(public readonly int $rank, string $why)
    {
        parent::__construct(sprintf('Draw %d: %s', $rank, $why));
    }
}
