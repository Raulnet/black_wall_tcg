<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Chance;

/**
 * Where a game's chance comes from, chosen ONCE when the game is composed and never by a rule
 * ([two sources](Chance.php#deux-sources), ADR 0665): a seed draws from itself, a game without a seed from its
 * declaration. A game with a seed AND a declaration, or with neither, is refused: each would leave a draw with two
 * answers or none.
 */
final class ChanceSource
{
    public static function for(?int $seed, ?DeclaredDraws $declared = null): Chance
    {
        return match (true) {
            null !== $seed && null === $declared => new SeededChance(),
            null === $seed && null !== $declared => new DeclaredChance($declared),
            null === $seed => throw new \InvalidArgumentException(
                'A game without a seed draws from its declaration, and none is given (ADR 0665).',
            ),
            default => throw new \InvalidArgumentException(sprintf(
                'A game with the seed %d draws from it; it takes no declaration (ADR 0665).',
                $seed,
            )),
        };
    }
}
