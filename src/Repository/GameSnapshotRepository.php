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

    /**
     * Combien de snapshots porte chacune de ces sessions — la colonne « Snapshots » de la liste.
     *
     * **Une requête pour toute la page**, même raison que `DeckCardRepository::summarizeDecks()` :
     * `session.snapshots|length` dans le gabarit chargerait paresseusement la collection de chaque
     * ligne, soit vingt-cinq requêtes qui ramènent chacune des payloads JSON entiers pour n'en
     * compter que le nombre.
     *
     * Une session absente du tableau rendu en a zéro : `GROUP BY` ne produit pas de ligne pour un
     * groupe vide, et inventer un `0` ici obligerait à connaître la liste demandée.
     *
     * @param array<GameSession> $sessions
     *
     * @return array<int, int> identifiant de session => nombre de snapshots
     */
    public function countBySessions(array $sessions): array
    {
        if ($sessions === []) {
            return [];
        }

        $rows = $this->createQueryBuilder('s')
            ->select('IDENTITY(s.session) AS sessionId', 'COUNT(s.id) AS total')
            ->andWhere('s.session IN (:sessions)')
            ->setParameter('sessions', $sessions)
            ->groupBy('s.session')
            ->getQuery()
            ->getResult()
        ;

        $counts = [];
        foreach ($rows as $row) {
            $counts[(int) $row['sessionId']] = (int) $row['total'];
        }

        return $counts;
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
