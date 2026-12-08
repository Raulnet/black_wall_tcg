<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Chance;

/**
 * A draw nothing gives (ADR 0665): a game without a seed asked to draw from a seed, or a rank its declaration does not
 * declare. **A declared game is declared for ever** — there is no fallback on chance, so the engine stops here, naming
 * the rank of the draw.
 */
final class UndeclaredDraw extends \RuntimeException
{
    private function __construct(string $message, public readonly int $rank)
    {
        parent::__construct($message);
    }

    public static function seedless(int $rank): self
    {
        return new self(sprintf(
            'Draw %d: the game has no seed, its draws are declared, and nothing draws them from a seed (ADR 0665).',
            $rank,
        ), $rank);
    }

    public static function rank(int $rank): self
    {
        return new self(sprintf('Draw %d: the declaration of the game declares no draw at this rank.', $rank), $rank);
    }
}
