<?php

declare(strict_types=1);

namespace App\Repository;

use App\Core\Deck\Entity\Deck;
use App\Core\Game\Entity\Game;
use App\User\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Deck>
 */
class DeckRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Deck::class);
    }

    /**
     * Decks owned by a player for one game — `game` first, as required by
     * `.agent/database.md` (no cross-game query).
     *
     * @return Deck[]
     */
    public function findByGameAndOwner(Game $game, User $owner): array
    {
        return $this->createQueryBuilder('d')
            ->andWhere('d.game = :game')
            ->andWhere('d.owner = :owner')
            ->setParameter('game', $game)
            ->setParameter('owner', $owner)
            ->orderBy('d.name', 'ASC')
            ->getQuery()
            ->getResult()
        ;
    }

    /**
     * Counted in SQL rather than through a collection on `Game`: the show view only needs
     * the number, never the deck rows themselves.
     */
    public function countByGame(Game $game): int
    {
        return (int) $this->createQueryBuilder('d')
            ->select('COUNT(d.id)')
            ->andWhere('d.game = :game')
            ->setParameter('game', $game)
            ->getQuery()
            ->getSingleScalarResult()
        ;
    }

    /**
     * Deck count of every game in one query — the games list would otherwise issue one
     * `countByGame()` per row. Games without a deck are absent from the result: the
     * caller defaults them to 0.
     *
     * This is the one place where a query is not filtered by game, and it stays legal
     * because it never mixes game data: it groups by `game_id` and returns counts only.
     *
     * @return array<int, int> game id => deck count
     */
    public function countGroupedByGame(): array
    {
        $rows = $this->createQueryBuilder('d')
            ->select('IDENTITY(d.game) AS gameId', 'COUNT(d.id) AS total')
            ->groupBy('d.game')
            ->getQuery()
            ->getScalarResult()
        ;

        $counts = [];
        foreach ($rows as $row) {
            $counts[(int) $row['gameId']] = (int) $row['total'];
        }

        return $counts;
    }

    /**
     * Ownerless decks of a game: preconstructed and AI decks.
     *
     * @return Deck[]
     */
    public function findSharedByGame(Game $game): array
    {
        return $this->createQueryBuilder('d')
            ->andWhere('d.game = :game')
            ->andWhere('d.owner IS NULL')
            ->setParameter('game', $game)
            ->orderBy('d.name', 'ASC')
            ->getQuery()
            ->getResult()
        ;
    }
}
