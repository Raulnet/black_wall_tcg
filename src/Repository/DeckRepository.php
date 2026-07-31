<?php

declare(strict_types=1);

namespace App\Repository;

use App\Core\Deck\Entity\Deck;
use App\Core\Deck\Query\DeckListFilter;
use App\Core\Game\Entity\Game;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\QueryBuilder;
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
     * The decks collection view, in one query: game and owner are join-fetched (both are
     * displayed on every row) and the total number of copies is aggregated as a HIDDEN
     * field so it can be sorted on without being selected.
     *
     * Cross-game listing is intentional here — this is the collection view, and
     * `.agent/database.md`'s "filter by game first" rule applies to game-scoped queries,
     * which this becomes as soon as `gameId` is set.
     *
     * @return Deck[]
     */
    public function search(DeckListFilter $filter): array
    {
        $qb = $this->createQueryBuilder('d')
            ->addSelect('g', 'o')
            ->innerJoin('d.game', 'g')
            ->leftJoin('d.owner', 'o')
            ->leftJoin('d.deckCards', 'dc')
            ->addSelect('COALESCE(SUM(dc.quantity), 0) AS HIDDEN copies')
            ->groupBy('d.id')
            ->addGroupBy('g.id')
            ->addGroupBy('o.id')
        ;

        if ($filter->gameId !== null) {
            $qb->andWhere('g.id = :gameId')->setParameter('gameId', $filter->gameId);
        }

        if ($filter->search !== null) {
            $qb->andWhere('LOWER(d.name) LIKE :search')
                ->setParameter('search', '%' . mb_strtolower($filter->search) . '%');
        }

        if ($filter->ownership === DeckListFilter::OWNERSHIP_PRECONSTRUCTED) {
            $qb->andWhere('d.owner IS NULL');
        } elseif ($filter->ownership === DeckListFilter::OWNERSHIP_OWNED) {
            $qb->andWhere('d.owner IS NOT NULL');
        }

        return $this->applySort($qb, $filter->sort)->getQuery()->getResult();
    }

    /**
     * Sort keys are whitelisted by `DeckListFilter::SORTS`, so the match arm below is
     * exhaustive by construction; the name fallback covers an unknown key anyway.
     */
    private function applySort(QueryBuilder $qb, string $sort): QueryBuilder
    {
        return match ($sort) {
            'name_desc' => $qb->orderBy('d.name', 'DESC'),
            'cards_desc' => $qb->orderBy('copies', 'DESC')->addOrderBy('d.name', 'ASC'),
            'cards' => $qb->orderBy('copies', 'ASC')->addOrderBy('d.name', 'ASC'),
            'recent' => $qb->orderBy('d.id', 'DESC'),
            default => $qb->orderBy('d.name', 'ASC'),
        };
    }

    /**
     * Counted in SQL rather than through a collection on `Game`: the game details page
     * only shows the number and links to the decks view for the rest.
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
     * count per row. Games without a deck are absent from the result: the caller defaults
     * them to 0.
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
}
