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

    /**
     * Le **premier** état de chaque tour de cette partie — les points de reprise du retour arrière.
     *
     * <a id="debuts-de-tour"></a>
     * **Une dérivation, pas une marque.** Rien n'écrit « ici commence le tour 4 » : `turn_number`
     * est déjà dénormalisé du payload sur chaque ligne (voir `GameSnapshot`), donc « le début du
     * tour N » est le plus petit rang qui le porte, et se lit d'un `GROUP BY`. Poser un drapeau
     * serait une seconde source de vérité qui divergerait au premier écrivain distrait — la même
     * doctrine que le staging d'un Battlefield, qui se dérive au lieu de se marquer.
     *
     * **Le Core répond sans ouvrir le payload**, et c'est ce qui rend le retour arrière générique :
     * il n'a besoin d'aucune règle de jeu, seulement des colonnes que cette table possède déjà.
     *
     * Conséquence à connaître plutôt qu'à corriger : **le premier tour commence au snapshot 0**,
     * c'est-à-dire à l'état que le montage a écrit, *avant* le Mulligan de la 117. « Revenir au
     * début du tour 1 » et « revenir avant le mulligan » sont donc le même point, parce que c'en
     * est un seul — en fabriquer deux demanderait d'inventer un état qui n'a jamais existé.
     *
     * @return list<array{sequence: int, turn: int}> par tour croissant, donc par rang croissant
     */
    public function turnStarts(GameSession $session): array
    {
        if ($session->getId() === null) {
            return [];
        }

        $rows = $this->createQueryBuilder('s')
            ->select('MIN(s.sequence) AS sequence', 's.turnNumber AS turn')
            ->andWhere('s.session = :session')
            ->setParameter('session', $session)
            ->groupBy('s.turnNumber')
            ->orderBy('s.turnNumber', 'ASC')
            ->getQuery()
            ->getResult()
        ;

        return array_values(array_map(
            static fn (array $row): array => ['sequence' => (int) $row['sequence'], 'turn' => (int) $row['turn']],
            $rows,
        ));
    }

    /**
     * Les rangs d'une partie, **sans leur payload** : ce qui nomme chaque état et le rang qu'il recopie, pour qui remonte
     * une partie sans ouvrir ses états.
     *
     * @return list<array{id: int, sequence: int, rolledBackFrom: int|null, createdAt: \DateTimeImmutable}> par rang croissant
     */
    public function ranksOf(GameSession $session): array
    {
        /** @var list<array{id: int, sequence: int, rolledBackFrom: int|null, createdAt: \DateTimeImmutable}> $ranks */
        $ranks = $this->createQueryBuilder('s')
            ->select('s.id', 's.sequence', 's.rolledBackFrom', 's.createdAt')
            ->andWhere('s.session = :session')
            ->setParameter('session', $session)
            ->orderBy('s.sequence', 'ASC')
            ->getQuery()
            ->getArrayResult()
        ;

        return $ranks;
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
