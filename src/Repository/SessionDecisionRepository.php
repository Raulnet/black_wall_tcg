<?php

declare(strict_types=1);

namespace App\Repository;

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
}
