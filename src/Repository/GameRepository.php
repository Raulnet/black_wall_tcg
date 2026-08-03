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
     * Every game whose rulebook has been imported — the rules browser's game switcher, and
     * the source of its default, which is the **first** of this list.
     *
     * Deliberately not "every game": one with no rules would render an empty browser with a
     * working table of contents holding nothing, which reads as a bug rather than as the
     * missing import it is. The rules live in their own tables, so this is a join and not a
     * collection count.
     *
     * **Games with a card corpus come first, and that is the whole point of the ordering.**
     * Alphabetical alone made `/rules` open on Cyberpunk — correct, stable, and useless: the
     * game being worked on is the one that has cards, decks and generated knowledge behind
     * it, not the one whose name sorts first. This says so in a way no game name is hardcoded
     * into: a rulebook-only plugin (`.agent/plugin.md`) sorts after one with a corpus, and the
     * day a second game gets cards the two settle by name.
     *
     * `DISTINCT` because the join multiplies each game by its thousands of rules — which is
     * also why the card counts come from a second query and the ordering is finished in PHP:
     * joining the cards as well would multiply every count by that game's rule total, and
     * `SELECT DISTINCT` forbids ordering on a subquery it does not select. Two small queries
     * on a three-row table, against one that would silently rank games by
     * `cards × rules`.
     *
     * @return Game[]
     */
    public function findAllWithRules(): array
    {
        $games = $this->createQueryBuilder('g')
            ->distinct()
            ->innerJoin(GameRule::class, 'r', Join::WITH, 'r.game = g')
            ->orderBy('g.name', 'ASC')
            ->getQuery()
            ->getResult()
        ;

        $cardCounts = $this->countCardsGroupedByGame();

        usort($games, static function (Game $a, Game $b) use ($cardCounts): int {
            $corpus = ($cardCounts[(int) $b->getId()] ?? 0) <=> ($cardCounts[(int) $a->getId()] ?? 0);

            return $corpus !== 0 ? $corpus : ((string) $a->getName() <=> (string) $b->getName());
        });

        return $games;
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
