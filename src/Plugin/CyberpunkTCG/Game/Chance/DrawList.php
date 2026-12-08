<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Chance;

/** [Declared draws](DeclaredDraws.php) as a list by rank: the first entry is draw 0, the next draw 1, and so on. */
final readonly class DrawList implements DeclaredDraws
{
    /** @param list<DeclaredOrder|int> $draws by rank */
    public function __construct(private array $draws)
    {
    }

    public function at(int $rank): DeclaredOrder|int|null
    {
        return $this->draws[$rank] ?? null;
    }
}
