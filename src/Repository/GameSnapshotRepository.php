<?php

declare(strict_types=1);

namespace App\Repository;

use App\Core\Session\Entity\GameSession;
use App\Core\Session\Entity\GameSnapshot;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<GameSnapshot>
 */
class GameSnapshotRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, GameSnapshot::class);
    }

    public function findOneBySequence(GameSession $session, int $sequence): ?GameSnapshot
    {
        return $this->findOneBy(['session' => $session, 'sequence' => $sequence]);
    }

    public function findLatest(GameSession $session): ?GameSnapshot
    {
        return $this->findOneBy(['session' => $session], ['sequence' => 'DESC']);
    }

    /**
     * The sequence the next snapshot of this session must take: `max + 1`, or 0 for a
     * session with none — setup's snapshot is number zero, being the state *before* any turn.
     *
     * Read from the database rather than counted off the collection, for the reason
     * `DeckAnalyseRepository::nextVersionFor()` gives: a deleted snapshot must not hand its
     * number to a new one. It races under concurrent writes, and the unique constraint on
     * `(session_id, sequence)` is what turns that race into an error instead of a silent
     * overwrite.
     */
    public function nextSequenceFor(GameSession $session): int
    {
        if ($session->getId() === null) {
            return 0;
        }

        $highest = $this->createQueryBuilder('s')
            ->select('MAX(s.sequence)')
            ->andWhere('s.session = :session')
            ->setParameter('session', $session)
            ->getQuery()
            ->getSingleScalarResult()
        ;

        return $highest === null ? 0 : (int) $highest + 1;
    }
}
