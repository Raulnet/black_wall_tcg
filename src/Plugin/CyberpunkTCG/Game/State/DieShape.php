<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\State;

/**
 * The six shapes of Gig dice (6.1.1, 7.2): each player brings exactly one of each.
 *
 * The shape is the number of sides AND the highest value (6.1.1, 6.3.3); the lowest value is always 1 (6.3.3).
 * The cases are declared in the order 7.8.1 stacks them in the fixer area, from the bottom up.
 */
enum DieShape: string
{
    case D4 = 'd4';
    case D6 = 'd6';
    case D8 = 'd8';
    case D10 = 'd10';
    case D12 = 'd12';
    case D20 = 'd20';

    /** 6.1.1, 6.3.3: the number of sides, which is the highest value. */
    public function sides(): int
    {
        return (int) substr($this->value, 1);
    }

    /** 6.3, 6.3.3: a value this die can show. */
    public function allows(int $value): bool
    {
        return $value >= 1 && $value <= $this->sides();
    }
}
