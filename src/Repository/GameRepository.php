<?php

namespace App\Repository;

use App\Core\Game\Entity\Game;
use App\Core\Rule\Entity\GameRule;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\Query\Expr\Join;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Game>
 */
class GameRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Game::class);
    }

    /**
     * @return Game[]
     */
    public function findAllOrderedByName(): array
    {
        return $this->createQueryBuilder('g')
            ->orderBy('g.name', 'ASC')
            ->getQuery()
            ->getResult()
        ;
    }

    /**
     * Card set count of every game in one query, for the games list — the `EXTRA_LAZY`
     * collection would otherwise issue one COUNT per row.
     *
     * @return array<int, int> game id => card set count
     */
    public function countCardSetsGroupedByGame(): array
    {
        return $this->countGrouped('cardSets');
    }

    /**
     * Deliberately a second query rather than a second COUNT next to the card sets one:
     * joining both collections at once multiplies their rows and inflates both counts.
     *
     * @return array<int, int> game id => card count
     */
    public function countCardsGroupedByGame(): array
    {
        return $this->countGrouped('cards');
    }

    /**
     * The first game whose rulebook has been imported — what `/rules` shows when the URL
     * names no game.
     *
     * Deliberately not "the first game": a game with no rules would render an empty browser
     * with a working table of contents holding nothing, which reads as a bug rather than as
     * the missing import it is. The rules live in their own tables, so this is a join and
     * not a collection count.
     */
    public function findFirstWithRules(): ?Game
    {
        return $this->createQueryBuilder('g')
            ->innerJoin(GameRule::class, 'r', Join::WITH, 'r.game = g')
            ->orderBy('g.name', 'ASC')
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult()
        ;
    }

    /**
     * @param string $association a `Game` collection to count, joined by name
     * @return array<int, int> game id => count, games with an empty collection included
     */
    private function countGrouped(string $association): array
    {
        $rows = $this->createQueryBuilder('g')
            ->select('g.id AS gameId', 'COUNT(a.id) AS total')
            ->leftJoin('g.' . $association, 'a')
            ->groupBy('g.id')
            ->getQuery()
            ->getScalarResult()
        ;

        $counts = [];
        foreach ($rows as $row) {
            $counts[(int) $row['gameId']] = (int) $row['total'];
        }

        return $counts;
    }

    //    /**
    //     * @return Game[] Returns an array of Game objects
    //     */
    //    public function findByExampleField($value): array
    //    {
    //        return $this->createQueryBuilder('g')
    //            ->andWhere('g.exampleField = :val')
    //            ->setParameter('val', $value)
    //            ->orderBy('g.id', 'ASC')
    //            ->setMaxResults(10)
    //            ->getQuery()
    //            ->getResult()
    //        ;
    //    }

    //    public function findOneBySomeField($value): ?Game
    //    {
    //        return $this->createQueryBuilder('g')
    //            ->andWhere('g.exampleField = :val')
    //            ->setParameter('val', $value)
    //            ->getQuery()
    //            ->getOneOrNullResult()
    //        ;
    //    }
}
