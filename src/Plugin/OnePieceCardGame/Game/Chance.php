<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game;

use App\Plugin\OnePieceCardGame\Game\Declared\Undeclared;
use App\Plugin\OnePieceCardGame\Game\State\GameState;

/**
 * THE source of chance of the engine (E5-6): one seed per game fixes every shuffle and every draw — same seed, same
 * game, byte for byte. No clock, no `random_int`, no other source anywhere under `Game/`.
 *
 * <a id="forme"></a>
 * **Its shape: a pure function of `(seed, n)`, where `n` is a counter the STATE carries** (`GameState::$draws`, the
 * number of random operations already made). Each operation — one shuffle (3.2.4), one pick among N — builds its own
 * generator from `sha256(seed:n)`, uses it, and returns the state with `n + 1`. So:
 *
 * - a replay of the same facts makes the same operations in the same order, hence the same draws;
 * - a state alone, re-read from its JSON or reached by a rewind, continues on the same draws as the game it came
 *   from: the counter is in it, nothing is hidden in a generator held by a service;
 * - two operations never share a generator, so adding one somewhere later shifts what follows without making two
 *   draws correlated.
 *
 * The generator is PHP's seeded `Xoshiro256StarStar` behind a `Random\Randomizer`, whose results for a given seed are
 * reproducible by contract. The redraw (5.2.1.6.1), and every later « mélangez votre deck », go through `shuffle()`.
 *
 * A seat policy that draws at random (`random_legal`, fiche 4.1) is a DECISION, not a rule: it does not draw from
 * here, or it would shift the game's own draws.
 *
 * <a id="sans-graine"></a>
 * **A game without a seed (`seed: null`, ADR 0495) draws nothing here**: its draws are declared, rank by rank
 * (`Declared/DeclaredDraws`), and this class THROWS `Undeclared` when asked to draw for it — a declared game holds no
 * implicit draw.
 */
#[Draft]
final class Chance
{
    /**
     * 3.2.4 — « le joueur changera aléatoirement l'ordre des cartes de ce deck ».
     *
     * @template T
     *
     * @param list<T> $items
     *
     * @return array{0: GameState, 1: list<T>} the state with one more draw, and the items in their new order
     */
    public static function shuffle(GameState $state, array $items): array
    {
        $shuffled = array_values(self::randomizer($state)->shuffleArray($items));

        return [$state->withDraws($state->draws + 1), $shuffled];
    }

    /** @return array{0: GameState, 1: int} the state with one more draw, and an integer in `[$min, $max]` */
    public static function between(GameState $state, int $min, int $max): array
    {
        if ($max < $min) {
            throw new \InvalidArgumentException(sprintf('No integer between %d and %d.', $min, $max));
        }

        return [$state->withDraws($state->draws + 1), self::randomizer($state)->getInt($min, $max)];
    }

    /** @throws Undeclared on a game without a seed ([its draws are declared](Declared/DeclaredDraws.php)) */
    private static function randomizer(GameState $state): \Random\Randomizer
    {
        if (null === $state->seed) {
            throw Undeclared::seedless(sprintf('draw %d of the game', $state->draws));
        }
        $seed = hash('sha256', sprintf('%d:%d', $state->seed, $state->draws), true);

        return new \Random\Randomizer(new \Random\Engine\Xoshiro256StarStar($seed));
    }
}
