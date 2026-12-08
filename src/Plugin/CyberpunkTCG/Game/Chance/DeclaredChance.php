<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Chance;

use App\Plugin\CyberpunkTCG\Game\State\GameState;

/**
 * The chance of a game without a seed ([two sources](Chance.php#deux-sources), ADR 0665): what its declaration says,
 * at the rank of the draw (`GameState::$randomDraws`), and the state with one more draw — exactly as `SeededChance`
 * would return it, so nothing downstream tells the two apart.
 *
 * - **a shuffle** reads a `DeclaredOrder` and keeps it only if it is a PERMUTATION of the list shuffled — as many
 *   positions as items, each index once — (7.6, 7.7.1, 7.9.3.2: the cards are the same, only their order changes);
 * - **a draw in a range** reads an `int` and keeps it only inside the range.
 *
 * A rank the declaration does not declare THROWS `UndeclaredDraw`; a declared draw that cannot be the draw asked
 * THROWS `RefusedDraw`; both name the rank. There is no fallback on chance. A game WITH a seed draws from it, never
 * from a declaration: it is refused here too.
 */
final readonly class DeclaredChance implements Chance
{
    public function __construct(private DeclaredDraws $draws)
    {
    }

    public function shuffle(GameState $state, array $items): Drawn
    {
        $rank = $state->randomDraws;
        $declared = $this->declared($state);
        if (!$declared instanceof DeclaredOrder) {
            $why = sprintf('the declaration gives the integer %d; the game shuffles a list.', $declared);

            throw new RefusedDraw($rank, $why);
        }
        $positions = $declared->positions($items, $rank);
        self::checkPermutation($positions, count($items), $rank);

        return Drawn::at($state, array_map(static fn (int $position): mixed => $items[$position], $positions));
    }

    public function between(GameState $state, int $min, int $max): Drawn
    {
        if ($max < $min) {
            throw new \InvalidArgumentException(sprintf('No integer between %d and %d.', $min, $max));
        }
        $declared = $this->declared($state);
        if (!is_int($declared) || $declared < $min || $declared > $max) {
            throw new RefusedDraw($state->randomDraws, sprintf(
                'the declaration gives %s; the game draws an integer in [%d, %d].',
                is_int($declared) ? (string) $declared : 'an order',
                $min,
                $max,
            ));
        }

        return Drawn::at($state, $declared);
    }

    private function declared(GameState $state): DeclaredOrder|int
    {
        if (null !== $state->seed) {
            throw new RefusedDraw($state->randomDraws, sprintf(
                'the game has the seed %d and draws from it, never from a declaration.',
                $state->seed,
            ));
        }

        return $this->draws->at($state->randomDraws) ?? throw UndeclaredDraw::rank($state->randomDraws);
    }

    /** @param list<int> $positions */
    private static function checkPermutation(array $positions, int $count, int $rank): void
    {
        $sorted = $positions;
        sort($sorted);
        if ($sorted !== (0 === $count ? [] : range(0, $count - 1))) {
            throw new RefusedDraw($rank, sprintf(
                'the declared order [%s] is not a permutation of the %d items shuffled.',
                implode(', ', $positions),
                $count,
            ));
        }
    }
}
