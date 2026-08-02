<?php

declare(strict_types=1);

namespace App\Repository;

use App\Core\Game\Entity\Domain;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Domain>
 */
class DomainRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Domain::class);
    }

    /**
     * Every domain, for the cards filter. Not scoped by game on purpose: the vocabulary
     * carries no `game_id` (it is meant to be shared), so scoping it would mean joining
     * through the cards — a query the seven-row table does not deserve.
     *
     * @return Domain[]
     */
    public function findAllOrderedByName(): array
    {
        return $this->createQueryBuilder('d')
            ->orderBy('d.name', 'ASC')
            ->getQuery()
            ->getResult()
        ;
    }
}
