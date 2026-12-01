<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Policy;

use App\Plugin\OnePieceCardGame\Game\Declared\Undeclared;
use App\Plugin\OnePieceCardGame\Game\Draft;

/**
 * The chance of ONE seat's policy — its own, never the game's (`Game/Chance`, whose counter lives in the state: a
 * policy drawing there would shift the shuffles of the game it plays).
 *
 * <a id="forme"></a>
 * **Its shape mirrors the game's**: a pure function of `(seed, seat, n)`, where `seed` is the game's seed, `seat` the
 * seat the policy answers for and `n` a counter of its own — the number of picks this policy already made. Each pick
 * builds its own generator from `sha256("policy:{seed}:{seat}:{n}")`, the same seeded `Xoshiro256StarStar` behind a
 * `Random\Randomizer`, and returns the chance with `n + 1`. The prefix and the seat keep the two seats' draws apart
 * from each other and from the game's (`sha256("{seed}:{n}")`). Same seed, same offers: same decisions.
 *
 * **A game without a seed (ADR 0495) picks nothing here**: `pick()` THROWS `Undeclared`, the CPU answers of such a
 * game being declared ({@see DeclaredAnswers}), never drawn.
 *
 * Nothing of it is needed to REPLAY a game: the log of facts holds what was decided, and a replay judges those facts
 * without asking any policy.
 */
#[Draft]
final readonly class PolicyChance
{
    public function __construct(
        public ?int $seed,
        public int $seat,
        public int $picks = 0,
    ) {
    }

    /**
     * @return array{0: self, 1: int} the chance with one more pick, and an index in `[0, $count - 1]`
     *
     * @throws Undeclared on a game without a seed: its CPU answers are declared ([the policy](DeclaredAnswers.php))
     */
    public function pick(int $count): array
    {
        if (null === $this->seed) {
            throw Undeclared::seedless(sprintf('pick %d of the policy of seat %d', $this->picks, $this->seat));
        }
        if ($count < 1) {
            throw new \InvalidArgumentException(sprintf('No index to pick among %d.', $count));
        }
        $seed = hash('sha256', sprintf('policy:%d:%d:%d', $this->seed, $this->seat, $this->picks), true);
        $index = (new \Random\Randomizer(new \Random\Engine\Xoshiro256StarStar($seed)))->getInt(0, $count - 1);

        return [new self($this->seed, $this->seat, $this->picks + 1), $index];
    }
}
