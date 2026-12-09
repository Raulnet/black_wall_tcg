<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Chance;

use App\Plugin\CyberpunkTCG\Game\State\GameState;

/**
 * THE only place the engine draws chance from (fiche 2.1, ADR 0665): a shuffle and an integer in a range. No clock, no
 * `random_int`, no other source anywhere under `Game/`.
 *
 * <a id="deux-sources"></a>
 * **Two sources behind one port**, and a rule never knows which one it reads:
 *
 * - **`SeededChance`** — a game with a seed: a pure function of `GameState::$seed` and of the rank of the draw;
 * - **`DeclaredChance`** — a game without a seed (`seed: null`): what a declaration says, rank by rank, and a THROW on
 *   a rank it does not declare or an order that is not a permutation of its input.
 *
 * `ChanceSource::for()` chooses between them when a game is composed, never a rule.
 *
 * <a id="le-rang"></a>
 * **The rank of a draw is `GameState::$randomDraws`**, the counter the state carries: every draw reads its rank from
 * the state it is given and returns that state with the counter one higher, in a `Drawn` — `$drawn->state` is the
 * state the caller goes on with, `$drawn->value` what was drawn. So a state re-read from its JSON or taken back by a
 * rewind meets the same draws again, and a draw whose returned state is dropped is a draw the game never made.
 *
 * The palier A draws here for its shuffles — the main deck (7.6), the three Legends (7.7.1), the deck after a
 * mulligan (7.9.3.2) — and for the player who chooses first or second (7.5.1). The roll of a Gig die (6.3, 8.6.5.2) is
 * an integer in `[1, sides]`, served by `between()` to the « roll in » of the Start Phase (`Turn\RollIn`, E8/2.6).
 */
interface Chance
{
    /**
     * A list in a new order — top first when it is a pile (7.6, 7.7.1, 7.9.3.2).
     *
     * @template T
     *
     * @param list<T> $items
     *
     * @return Drawn<list<T>> the items in their new order, a permutation of `$items`
     *
     * @throws UndeclaredDraw when the source has nothing for this rank
     * @throws RefusedDraw    when what the source has for this rank is not a permutation of `$items`
     */
    public function shuffle(GameState $state, array $items): Drawn;

    /**
     * An integer in `[$min, $max]`, both included — which of two seats (7.5.1), the face of a die (6.3).
     *
     * @return Drawn<int>
     *
     * @throws UndeclaredDraw when the source has nothing for this rank
     * @throws RefusedDraw    when what the source has for this rank is not an integer in the range
     */
    public function between(GameState $state, int $min, int $max): Drawn;
}
