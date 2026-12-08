<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Chance;

use App\Plugin\CyberpunkTCG\Game\State\GameState;

/**
 * What one draw returns ([the rank](Chance.php#le-rang)): the state with one more draw counted, which the caller goes
 * on with, and the value drawn. `$rank` is the rank this draw had — `$state->randomDraws - 1`, kept to be named.
 *
 * @template-covariant T
 */
final readonly class Drawn
{
    /** @param T $value */
    public function __construct(
        public GameState $state,
        public mixed $value,
        public int $rank,
    ) {
    }

    /**
     * @template V
     *
     * @param V $value
     *
     * @return self<V> the state given with its counter one higher, and the value drawn at the rank it had
     */
    public static function at(GameState $state, mixed $value): self
    {
        return new self($state->withRandomDraws($state->randomDraws + 1), $value, $state->randomDraws);
    }
}
