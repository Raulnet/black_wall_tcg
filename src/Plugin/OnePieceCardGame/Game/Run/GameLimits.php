<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Run;

use App\Plugin\OnePieceCardGame\Game\Draft;

/**
 * What stops a game that does not end by itself — and says so (`GameEnd`), never as a disguised end: the number of
 * turns played (a game stops before answering on turn `$turns + 1`), and the number of answers given, which bounds a
 * turn that would never end.
 */
#[Draft]
final readonly class GameLimits
{
    public const int TURNS = 40;
    public const int ANSWERS = 20000;

    public function __construct(
        public int $turns = self::TURNS,
        public int $answers = self::ANSWERS,
    ) {
        if ($turns < 1 || $answers < 1) {
            throw new \InvalidArgumentException(
                sprintf('Limits must be positive: %d turns, %d answers.', $turns, $answers),
            );
        }
    }

    /** @return array{turns: int, answers: int} */
    public function toArray(): array
    {
        return ['turns' => $this->turns, 'answers' => $this->answers];
    }
}
