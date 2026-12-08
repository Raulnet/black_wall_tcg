<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Chance;

/**
 * The minimal shape a declared source reads (fiche 2.1): by rank, what the draw of that rank gives — a
 * `DeclaredOrder` for a shuffle, an `int` for a draw in a range —, `null` past what is declared.
 *
 * The rank is `GameState::$randomDraws` before the draw ([the rank](Chance.php#le-rang)), so the declaration lives
 * BESIDE the state, never in it. The whole declaration of a game — its seats' answers, its value object re-read from
 * an array, its orders by card — is fiche 2.4, which implements this interface or builds a `DrawList`.
 */
interface DeclaredDraws
{
    public function at(int $rank): DeclaredOrder|int|null;
}
