<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game;

use App\Plugin\OnePieceCardGame\Game\State\CardInstance;
use App\Plugin\OnePieceCardGame\Game\State\GameState;

/**
 * Where the random operations of a game come from (one-piece E5/5.4, ADR 0495): a shuffle (3.2.4) and a pick between
 * two integers (5.2.1.4). Two sources, chosen when the rules are composed (`DraftRules::referee()`), never by a rule:
 *
 * - **`SeededDraws`** — the game's seed, through `Chance` (E5-6): every game with a seed, the Draft and the sessions;
 * - **`Declared/DeclaredDraws`** — the draws of a game without a seed, declared rank by rank.
 *
 * <a id="rang"></a>
 * **The rank of a draw is the counter the state carries** (`GameState::$draws`) in both: each operation returns the
 * state with one more draw, so a replay of the same facts and a state taken back by a rewind meet the same draws.
 */
#[Draft]
interface Draws
{
    /**
     * 3.2.4 — the cards in a new order, top first.
     *
     * @param list<CardInstance> $cards top first
     *
     * @return array{0: GameState, 1: list<CardInstance>} the state with one more draw, and the cards in their order
     */
    public function shuffle(GameState $state, array $cards): array;

    /** @return array{0: GameState, 1: int} the state with one more draw, and an integer in `[$min, $max]` */
    public function between(GameState $state, int $min, int $max): array;
}
