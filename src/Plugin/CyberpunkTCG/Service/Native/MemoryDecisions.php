<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Service\Native;

use App\Core\Session\Entity\GameSession;
use App\Core\Session\Entity\GameSnapshot;
use App\Core\Session\Entity\SessionDecision;
use App\Repository\SessionDecisionRepository;
use Symfony\Component\DependencyInjection\Attribute\Exclude;

/**
 * The lines of ONE game's journal held in memory, all accepted, read by the projection as it reads
 * `session_decisions` — cyberpunk E12/1.3 ([`NativeViewGame`](NativeViewGame.php#la-partie-en-memoire)).
 */
#[Exclude]
final class MemoryDecisions extends SessionDecisionRepository
{
    /** @param array<int, SessionDecision> $lines by the rank each one wrote */
    public function __construct(private readonly array $lines)
    {
        // the parent's constructor asks for the registry of the database: there is none
    }

    /** @return list<SessionDecision> */
    public function findBy(array $criteria, ?array $orderBy = null, ?int $limit = null, ?int $offset = null): array
    {
        return array_values($this->lines);
    }

    /** The line that wrote the snapshot asked, the only question the projection has for one line. */
    public function findOneBy(array $criteria, ?array $orderBy = null): ?SessionDecision
    {
        $snapshot = $criteria['snapshot'] ?? null;

        return $snapshot instanceof GameSnapshot ? $this->lines[$snapshot->getSequence()] ?? null : null;
    }

    /** @return list<int> */
    public function writtenRanks(GameSession $session): array
    {
        return array_keys($this->lines);
    }
}
