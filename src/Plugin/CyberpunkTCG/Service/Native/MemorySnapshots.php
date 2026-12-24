<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Service\Native;

use App\Core\Session\Entity\GameSession;
use App\Core\Session\Entity\GameSnapshot;
use App\Repository\GameSnapshotRepository;
use Symfony\Component\DependencyInjection\Attribute\Exclude;

/**
 * The ranks of ONE game held in memory, read by the projection as it reads `game_snapshots` — cyberpunk E12/1.3, for
 * the corpus of the views ([`NativeViewGame`](NativeViewGame.php#la-partie-en-memoire)), which has no database.
 *
 * <a id="la-fenetre"></a>
 * **`from()` hides the ranks before one from `findBy()`**: `CyberpunkJournalSteps` walks from the rank read down to the
 * first rank it does not find, so with the ranks from N - 1 it gives the lines of rank N alone. `findOneBySequence()`
 * always answers.
 */
#[Exclude]
final class MemorySnapshots extends GameSnapshotRepository
{
    private int $first = 0;

    /** @param list<GameSnapshot> $ranks by sequence, from 0 */
    public function __construct(private readonly array $ranks)
    {
        // the parent's constructor asks for the registry of the database: there is none
    }

    public function from(int $first): void
    {
        $this->first = $first;
    }

    public function rank(int $sequence): GameSnapshot
    {
        return $this->ranks[$sequence];
    }

    /** @return list<GameSnapshot> */
    public function findBy(array $criteria, ?array $orderBy = null, ?int $limit = null, ?int $offset = null): array
    {
        return \array_slice($this->ranks, max(0, $this->first));
    }

    public function findOneBySequence(GameSession $session, int $sequence): ?GameSnapshot
    {
        return $this->ranks[$sequence] ?? null;
    }

    /** @return list<array{id: int, sequence: int, rolledBackFrom: int|null, createdAt: \DateTimeImmutable}> */
    public function ranksOf(GameSession $session): array
    {
        return array_map(static fn (GameSnapshot $rank): array => [
            'id' => (int) $rank->getId(),
            'sequence' => $rank->getSequence(),
            'rolledBackFrom' => $rank->getRolledBackFrom(),
            'createdAt' => $rank->getCreatedAt(),
        ], $this->ranks);
    }
}
