<?php

declare(strict_types=1);

namespace App\Repository;

use App\Core\Session\Entity\DecisionOutcome;
use App\Core\Session\Entity\GameSession;
use App\Core\Session\Entity\SessionDecision;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<SessionDecision>
 */
class SessionDecisionRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, SessionDecision::class);
    }

    /**
     * Le journal d'une partie, dans l'ordre où il s'est écrit.
     *
     * Trié sur `sequence` **puis** `id`, et le second critère n'est pas décoratif : deux décisions
     * peuvent produire le même rang si un snapshot a été purgé, et un tri instable ferait sauter
     * des lignes d'un rafraîchissement à l'autre dans un tiroir qu'on relit sans arrêt.
     *
     * @return list<SessionDecision>
     */
    public function journalOf(GameSession $session): array
    {
        return $this->createQueryBuilder('d')
            ->andWhere('d.session = :session')
            ->setParameter('session', $session)
            ->orderBy('d.sequence', 'ASC')
            ->addOrderBy('d.id', 'ASC')
            ->getQuery()
            ->getResult()
        ;
    }

    /**
     * La dernière décision **appliquée** d'un siège dans une partie, ou `null` quand il n'en a aucune.
     *
     * Une lecture du journal et rien d'autre : une politique qui se souvient de ce qu'elle a engagé le relit ici, sans
     * qu'aucune colonne ni clef d'état ne le porte en double (on ne stocke que ce que rien ne redérive). Une décision
     * refusée n'a rien produit, elle n'est pas la dernière.
     */
    public function lastOfSeat(GameSession $session, int $seatIndex): ?SessionDecision
    {
        return $this->createQueryBuilder('d')
            ->andWhere('d.session = :session')
            ->andWhere('d.seatIndex = :seat')
            ->andWhere('d.outcome = :accepted')
            ->setParameter('session', $session)
            ->setParameter('seat', $seatIndex)
            ->setParameter('accepted', DecisionOutcome::Accepted)
            ->orderBy('d.sequence', 'DESC')
            ->addOrderBy('d.id', 'DESC')
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult()
        ;
    }

    /**
     * Les rangs qu'une décision appliquée a écrits ; les autres l'ont été par les règles.
     *
     * @return list<int>
     */
    public function writtenRanks(GameSession $session): array
    {
        $ranks = $this->createQueryBuilder('d')
            ->select('d.sequence')
            ->andWhere('d.session = :session')
            ->andWhere('d.outcome = :accepted')
            ->setParameter('session', $session)
            ->setParameter('accepted', DecisionOutcome::Accepted)
            ->getQuery()
            ->getSingleColumnResult()
        ;

        return array_values(array_map(intval(...), $ranks));
    }
}
