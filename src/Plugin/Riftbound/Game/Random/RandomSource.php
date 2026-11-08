<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Random;

use App\Plugin\Riftbound\Exception\SeedSourceMismatch;

/**
 * <a id="une-graine-si-et-seulement-si-seedee"></a>
 * **Le seul site qui décide de la source de hasard d'une partie depuis sa graine** (task 3.6) — lu par le
 * constructeur de `Boardgame` et par `RiftboundGameSetup::setUp()`, qui tire la 115 avant que le plateau existe.
 *
 * L'invariant : **une graine entière ⇔ un hasard seedé**. `null` exige une source déclarée
 * ({@see SeedSourceMismatch::nullSeedWithoutDeclaredSource()}) ; une source déclarée exige `null`
 * ({@see SeedSourceMismatch::declaredSourceWithSeed()}). Une partie à graine entière se rejoue donc toujours
 * depuis sa graine, et une partie déclarée ne peut pas se faire passer pour l'une d'elles — ni dans un snapshot
 * (`rngSeed: null` ne se reprend pas par `Boardgame::fromArray()`), ni dans `game_sessions`, dont la graine est
 * un entier.
 */
final class RandomSource
{
    /**
     * @param array<string, int> $operationCounts ce qu'un hasard SEEDÉ a déjà consommé — exclusif de `$random`
     *
     * @throws SeedSourceMismatch
     */
    public static function resolve(
        ?int $rngSeed,
        ?RandomOperations $random,
        array $operationCounts = [],
    ): RandomOperations {
        if ($random !== null && $operationCounts !== []) {
            throw new \InvalidArgumentException(
                'A Boardgame takes either a RandomOperations or the counts of a seeded one, not both.',
            );
        }

        if ($random !== null && !$random instanceof SeededRandomOperations) {
            return $rngSeed === null ? $random : throw SeedSourceMismatch::declaredSourceWithSeed($rngSeed);
        }

        if ($rngSeed === null) {
            throw SeedSourceMismatch::nullSeedWithoutDeclaredSource();
        }

        return $random ?? new SeededRandomOperations($rngSeed, $operationCounts);
    }
}
