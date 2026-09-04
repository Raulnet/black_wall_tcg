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
     * Every domain, in the order its game ENUMERATES rather than alphabetically. Not scoped by
     * game on purpose: the vocabulary carries no `game_id` (it is meant to be shared), so
     * scoping it would mean joining through the cards — a query the seven-row table does not
     * deserve.
     *
     * **`position` first, `name` only to break a tie.** The rank is written by the plugin's
     * card importer from a closed list (Riftbound: rule 164.1), so the Core sorts on a number
     * without ever naming a domain — which is the whole point of the column (task-67, ⚖️ n°2).
     *
     * **A `null` position sorts LAST, and it is an answer**: « this domain has no rank in this
     * game ». `colorless` is that case. DQL has no `NULLS LAST`, so the nullity is projected
     * into a first sort key (`0` for a rank, `1` for none) — writing `ORDER BY d.position` alone
     * would put `colorless` **first** on PostgreSQL, which is the opposite of what is meant.
     *
     * **One method and not two.** Adding a `findAllOrdered()` beside the old
     * `findAllOrderedByName()` would leave two orders for one list, and a screen would quietly
     * pick the wrong one.
     *
     * @return Domain[]
     */
    public function findAllOrdered(): array
    {
        return $this->createQueryBuilder('d')
            ->addSelect('CASE WHEN d.position IS NULL THEN 1 ELSE 0 END AS HIDDEN unranked')
            ->orderBy('unranked', 'ASC')
            ->addOrderBy('d.position', 'ASC')
            ->addOrderBy('d.name', 'ASC')
            ->getQuery()
            ->getResult()
        ;
    }
}
