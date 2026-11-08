<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Exception;

use InvalidArgumentException;

/**
 * **Une graine et une source de hasard qui ne racontent pas la même partie** — task 3.6, ⚖️ n°10 de
 * l'[ADR 0166](../../../../docs/adr/0166-le-decoupage-de-e1-est-valide-utrecht-en-pause.md) : « *un `Boardgame` à
 * graine nulle sans source déclarée lève* ».
 *
 * Deux cas, et un seul invariant derrière eux : **une partie a une graine si et seulement si son hasard est
 * seedé**. Une graine `null` sans source déclarée n'a rien pour tirer ; une source déclarée sous une graine
 * entière écrirait un snapshot qui PRÉTEND se rejouer depuis cette graine (`rngSeed` entier,
 * `rngOperationCounts` vide) alors que rien de ce qu'il a joué n'en vient — la partie non rejouable que la 3.6
 * interdit de porter.
 */
final class SeedSourceMismatch extends InvalidArgumentException
{
    public static function nullSeedWithoutDeclaredSource(): self
    {
        return new self(
            'A game with a null seed draws nothing: it requires a declared RandomOperations, and none was given.',
        );
    }

    public static function declaredGameHasNoReplaySeed(): self
    {
        return new self('A declared game has no seed to replay from: it never enters a session.');
    }

    public static function declaredSourceWithSeed(int $rngSeed): self
    {
        return new self(sprintf(
            'A declared game has no seed, got %d: its snapshot would claim to replay from a seed it never drew'
            .' from.',
            $rngSeed,
        ));
    }
}
