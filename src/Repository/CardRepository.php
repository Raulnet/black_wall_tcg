<?php

namespace App\Repository;

use App\Core\Card\Entity\Card;
use App\Core\Card\Query\CardListFilter;
use App\Core\Card\Query\CardPage;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\QueryBuilder;
use Doctrine\ORM\Tools\Pagination\Paginator;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Card>
 */
class CardRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Card::class);
    }

    /**
     * One page of the cards collection view.
     *
     * Set, game, domains and classifications are join-fetched because every row prints
     * them — 1181 cards would otherwise be 1181 lazy loads per page. `Card` being a CTI
     * root, Doctrine adds the join to the plugin table on its own, so the rows come back
     * as `CardRiftbound` with their cost and rules text already hydrated.
     *
     * The count is Doctrine's `Paginator`, not `count($items)`: the query fetch-joins
     * to-many collections, so the SQL row count is not the card count and `LIMIT` alone
     * would slice a card in half.
     */
    public function search(CardListFilter $filter): CardPage
    {
        $qb = $this->createQueryBuilder('c')
            ->addSelect('cs', 'g', 'dom', 'cla')
            ->innerJoin('c.cardSet', 'cs')
            ->innerJoin('c.game', 'g')
            ->leftJoin('c.domains', 'dom')
            ->leftJoin('c.classifications', 'cla')
        ;

        $this->applyFilters($qb, $filter);
        $this->applySort($qb, $filter->sort);

        $query = $qb->getQuery()->setMaxResults($filter->perPage);
        $paginator = new Paginator($query, fetchJoinCollection: true);

        // Counting before offsetting is what lets an out-of-range page be clamped to the
        // last one instead of returning nothing: `?page=99` on a filter that narrowed down
        // to 3 pages is a stale bookmark, not an empty result, and must not read as one.
        // `Paginator` reads the offset when it iterates, so setting it after the count is
        // both legal and the only order in which the total is known.
        $total = (int) count($paginator);
        $page = min($filter->page, max(1, (int) ceil($total / $filter->perPage)));
        $query->setFirstResult(($page - 1) * $filter->perPage);

        return new CardPage(iterator_to_array($paginator), $total, $page, $filter->perPage);
    }

    /**
     * The domain and classification criteria get their **own** join aliases, distinct from
     * the `dom`/`cla` the query selects for display. Reusing the selected alias would
     * restrict the hydrated collection to the matching row, and a card filtered on one
     * domain would come back looking mono-domain — a silent, view-only corruption.
     */
    private function applyFilters(QueryBuilder $qb, CardListFilter $filter): void
    {
        if ($filter->gameId !== null) {
            $qb->andWhere('g.id = :gameId')->setParameter('gameId', $filter->gameId);
        }

        if ($filter->cardSetId !== null) {
            $qb->andWhere('cs.id = :cardSetId')->setParameter('cardSetId', $filter->cardSetId);
        }

        if ($filter->search !== null) {
            $qb->andWhere('LOWER(c.name) LIKE :search')
                ->setParameter('search', '%' . mb_strtolower($filter->search) . '%');
        }

        if ($filter->domainId !== null) {
            $qb->innerJoin('c.domains', 'fdom')
                ->andWhere('fdom.id = :domainId')
                ->setParameter('domainId', $filter->domainId);
        }

        if ($filter->classificationId !== null) {
            $qb->innerJoin('c.classifications', 'fcla')
                ->andWhere('fcla.id = :classificationId')
                ->setParameter('classificationId', $filter->classificationId);
        }

        if ($filter->legality === CardListFilter::LEGALITY_LEGAL) {
            $qb->andWhere('c.banned = false');
        } elseif ($filter->legality === CardListFilter::LEGALITY_BANNED) {
            $qb->andWhere('c.banned = true');
        }
    }

    /**
     * Sort keys are whitelisted by `CardListFilter::SORTS`, so the match arm below is
     * exhaustive by construction; the name fallback covers an unknown key anyway.
     *
     * Every order ends on `c.originId`, the only column of the corpus that is unique —
     * without a tie-break, two cards sharing a name can swap places between two pages and
     * one of them is never shown.
     */
    private function applySort(QueryBuilder $qb, string $sort): void
    {
        match ($sort) {
            'name_desc' => $qb->orderBy('c.name', 'DESC'),
            'set' => $qb->orderBy('cs.name', 'ASC'),
            'set_desc' => $qb->orderBy('cs.name', 'DESC'),
            'recent' => $qb->orderBy('c.id', 'DESC'),
            default => $qb->orderBy('c.name', 'ASC'),
        };

        $qb->addOrderBy('c.originId', $sort === 'set_desc' ? 'DESC' : 'ASC');
    }
}
