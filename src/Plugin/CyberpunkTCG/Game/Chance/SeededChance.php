<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Chance;

use App\Plugin\CyberpunkTCG\Game\State\GameState;

/**
 * The chance of a game with a seed ([two sources](Chance.php#deux-sources)): a pure function of `GameState::$seed`
 * and of the rank of the draw (`GameState::$randomDraws`). Same seed and same rank, same result, byte for byte.
 *
 * <a id="un-flux-par-tirage"></a>
 * **Each draw builds its own generator** from `sha256("{seed}:{rank}")` — PHP's seeded `Xoshiro256StarStar` behind a
 * `Random\Randomizer`, reproducible for a given seed by contract. Two draws never share a stream: a draw added later
 * shifts the ranks after it without making two draws correlated, and nothing is held between two calls.
 *
 * 7.6.1 asks a shuffle « *timely and properly randomized* »: `Randomizer::shuffleArray()` is a uniform permutation.
 */
final readonly class SeededChance implements Chance
{
    /**
     * @template T
     *
     * @param list<T> $items
     *
     * @return Drawn<list<T>>
     */
    public function shuffle(GameState $state, array $items): Drawn
    {
        /** @var list<T> $shuffled `shuffleArray()` keeps the items and renumbers their keys */
        $shuffled = self::randomizer($state)->shuffleArray($items);

        return Drawn::at($state, $shuffled);
    }

    public function between(GameState $state, int $min, int $max): Drawn
    {
        if ($max < $min) {
            throw new \InvalidArgumentException(sprintf('No integer between %d and %d.', $min, $max));
        }

        return Drawn::at($state, self::randomizer($state)->getInt($min, $max));
    }

    /** @throws UndeclaredDraw on a game without a seed: its draws are declared, never drawn */
    private static function randomizer(GameState $state): \Random\Randomizer
    {
        if (null === $state->seed) {
            throw UndeclaredDraw::seedless($state->randomDraws);
        }
        $seed = hash('sha256', sprintf('%d:%d', $state->seed, $state->randomDraws), true);

        return new \Random\Randomizer(new \Random\Engine\Xoshiro256StarStar($seed));
    }
}
