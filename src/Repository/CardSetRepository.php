<?php

namespace App\Repository;

use App\Core\Game\Entity\CardSet;
use App\Core\Game\Entity\Game;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<CardSet>
 */
class CardSetRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, CardSet::class);
    }

    /**
     * Every card set of every game, keyed by game name: the cards filter renders one
     * `<optgroup>` per game so that a set stays identifiable once several games are
     * loaded and two of them ship a set with the same name.
     *
     * Grouped here rather than in the template because Twig has no `group_by`, and
     * emitting `<optgroup>` boundaries from a flat list means tracking the previous row.
     *
     * @return array<string, CardSet[]> game name => card sets, name-ordered
     */
    public function findAllGroupedByGame(): array
    {
        $cardSets = $this->createQueryBuilder('cs')
            ->addSelect('g')
            ->innerJoin('cs.game', 'g')
            ->orderBy('g.name', 'ASC')
            ->addOrderBy('cs.name', 'ASC')
            ->getQuery()
            ->getResult()
        ;

        $grouped = [];
        foreach ($cardSets as $cardSet) {
            $grouped[(string) $cardSet->getGame()?->getName()][] = $cardSet;
        }

        return $grouped;
    }

    /**
     * @return CardSet[]
     */
    public function findByGameOrderedByName(Game $game): array
    {
        return $this->createQueryBuilder('cs')
            ->andWhere('cs.game = :game')
            ->setParameter('game', $game)
            ->orderBy('cs.name', 'ASC')
            ->getQuery()
            ->getResult()
        ;
    }

    //    /**
    //     * @return CardSet[] Returns an array of CardSet objects
    //     */
    //    public function findByExampleField($value): array
    //    {
    //        return $this->createQueryBuilder('c')
    //            ->andWhere('c.exampleField = :val')
    //            ->setParameter('val', $value)
    //            ->orderBy('c.id', 'ASC')
    //            ->setMaxResults(10)
    //            ->getQuery()
    //            ->getResult()
    //        ;
    //    }

    //    public function findOneBySomeField($value): ?CardSet
    //    {
    //        return $this->createQueryBuilder('c')
    //            ->andWhere('c.exampleField = :val')
    //            ->setParameter('val', $value)
    //            ->getQuery()
    //            ->getOneOrNullResult()
    //        ;
    //    }
}
