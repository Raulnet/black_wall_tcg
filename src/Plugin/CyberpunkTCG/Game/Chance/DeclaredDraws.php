<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Chance;

use App\Plugin\CyberpunkTCG\Game\State\GameState;

/**
 * The minimal shape a declared source reads (fiche 2.1): by rank, what the draw of that rank gives — a
 * `DeclaredOrder` for a shuffle, an `int` for a draw in a range —, `null` past what is declared.
 *
 * The rank is `GameState::$randomDraws` before the draw ([the rank](Chance.php#le-rang)), so the declaration lives
 * BESIDE the state, never in it. It is read from the STATE the draw is made on (E8/2.6): a declaration may name a
 * draw by what the state says of it rather than by its rank — the roll of a Gig by the seat that rolls and how many
 * it has rolled in (`Declared\DeclaredGigRolls`), a rank that the mulligans before it would otherwise shift. The
 * whole declaration of a game — its seats' answers, its value object re-read from an array, its orders by card — is
 * fiche 2.4, which implements this interface or builds a `DrawList`.
 */
interface DeclaredDraws
{
    public function at(GameState $state): DeclaredOrder|int|null;
}
