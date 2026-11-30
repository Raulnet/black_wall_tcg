<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Service\GameSetup\Step;

/**
 * What ONE fiche checks on the ranks of a game of the protocol (task-240, ADR 0468): `rank()` asserts on the spot what
 * a rank says on its own, `record()` gives what the comparison over the seventy games needs — scalars and arrays,
 * never a state —, and `compare()` makes those comparisons on the records of every game, read back from the JSON.
 *
 * A survey is built for one game and dropped with it: what it counts lives as long as its test.
 */
interface DraftSurvey
{
    public function rank(DraftRank $rank): void;

    /** @return array<string, mixed> */
    public function record(): array;

    /** @param array<string, array<string, mixed>> $records the record of each game, by name, in the order played */
    public static function compare(array $records): void;
}
