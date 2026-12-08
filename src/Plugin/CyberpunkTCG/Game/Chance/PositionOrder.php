<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Chance;

/**
 * The plainest declared order: the positions themselves, written in advance — `[2, 0, 1]` puts the third item on top,
 * then the first, then the second. Whether it is a permutation of the list shuffled is judged by `DeclaredChance`,
 * against that list, at its rank.
 */
final readonly class PositionOrder implements DeclaredOrder
{
    /** @param list<int> $positions */
    public function __construct(public array $positions)
    {
    }

    public function positions(array $items, int $rank): array
    {
        return $this->positions;
    }
}
