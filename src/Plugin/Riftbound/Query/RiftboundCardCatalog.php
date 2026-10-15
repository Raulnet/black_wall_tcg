<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Query;

use App\Core\Card\Query\CardPage;
use App\Core\Game\Entity\Domain;
use App\Core\Game\Entity\Game;
use App\Plugin\Riftbound\Ast\Index\InteractionIndex;
use App\Plugin\Riftbound\Entity\CardRiftbound;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\QueryBuilder;
use Doctrine\ORM\Tools\Pagination\Paginator;

/**
 * One page of the deck builder catalogue.
 *
 * Sits in the plugin rather than in `CardRepository` because everything it adds over the
 * Core search is Riftbound: the cost axis is `max(energy, power)` on `CardRiftbound`
 * (see that entity's `getConvertedCost()` for why it is a max and not a sum), and the
 * Domain Identity filter is rule `103.2.b`. `.agent/architecture.md` keeps both out of
 * `src/Core`.
 *
 * It reuses `CardPage` untouched: paging a list is not a game concept.
 */
final readonly class RiftboundCardCatalog
{
    /**
     * The converted cost, in DQL, kept identical to `CardRiftbound::getConvertedCost()`.
     *
     * If the two ever drift, the catalogue would filter and sort on one definition while
     * the analysis curve draws another — the kind of divergence nobody notices until the
     * numbers are compared side by side. `COALESCE` is not optional: both columns are
     * nullable, and a `NULL` cost would otherwise drop the card from every comparison.
     */
    private const COST = 'CASE WHEN COALESCE(c.energy, 0) >= COALESCE(c.power, 0)'
        . ' THEN COALESCE(c.energy, 0) ELSE COALESCE(c.power, 0) END';

    /**
     * The domain the corpus uses for what the rules call "no Domain" (`163.1.a`).
     *
     * It is never part of a Legend's Domain Identity, and a card carrying it is constrained
     * by nothing — so it has to be added to every identity, or the 78 colourless cards
     * would be filtered out of every deck that could legally play them.
     */
    private const COLORLESS = 'colorless';

    public function __construct(
        private EntityManagerInterface $entityManager,
        private InteractionIndex $index,
    ) {
    }

    /** Every Riftbound card, ignoring the filter — the "of TOTAL" half of the counter. */
    public function totalCards(Game $game): int
    {
        return (int) $this->entityManager->createQueryBuilder()
            ->select('COUNT(c.id)')
            ->from(CardRiftbound::class, 'c')
            ->where('c.game = :game')
            ->setParameter('game', $game)
            ->getQuery()
            ->getSingleScalarResult();
    }

    public function search(Game $game, RiftboundCatalogFilter $filter): CardPage
    {
        // Set, domains and classifications are join-fetched because every tile prints them:
        // sixty cards would otherwise be sixty lazy loads per page.
        $qb = $this->entityManager->createQueryBuilder()
            ->select('c', 'cs', 'dom', 'cla')
            ->from(CardRiftbound::class, 'c')
            ->innerJoin('c.cardSet', 'cs')
            ->leftJoin('c.domains', 'dom')
            ->leftJoin('c.classifications', 'cla')
            ->where('c.game = :game')
            ->setParameter('game', $game)
        ;

        $this->applyFilters($qb, $filter);
        $this->applySort($qb, $filter->sort);

        $query = $qb->getQuery()->setMaxResults($filter->perPage);
        $paginator = new Paginator($query, fetchJoinCollection: true);

        // Counting before offsetting is what lets `?page=99` on a narrowed filter clamp to
        // the last page instead of returning nothing — a stale bookmark, not an empty
        // result, and it must not read as one.
        $total = (int) count($paginator);
        $page = min($filter->page, max(1, (int) ceil($total / $filter->perPage)));
        $query->setFirstResult(($page - 1) * $filter->perPage);

        return new CardPage(iterator_to_array($paginator), $total, $page, $filter->perPage);
    }

    /**
     * Criteria get their **own** join aliases, distinct from the `dom`/`cla` the query
     * selects for display. Reusing the selected alias would restrict the hydrated
     * collection to the matching row, and a card filtered on one domain would come back
     * looking mono-domain — a silent, view-only corruption.
     */
    private function applyFilters(QueryBuilder $qb, RiftboundCatalogFilter $filter): void
    {
        if ($filter->search !== null) {
            // Name or rules text: someone looking for "draw a card" is looking for what a
            // card does, and no Riftbound card is named after its own effect.
            $qb->andWhere('LOWER(c.name) LIKE :search OR LOWER(c.rulesText) LIKE :search')
                ->setParameter('search', '%' . mb_strtolower($filter->search) . '%');
        }

        if ($filter->cardSetId !== null) {
            $qb->andWhere('cs.id = :cardSetId')->setParameter('cardSetId', $filter->cardSetId);
        }

        // OR within a criterion, AND between criteria: "Fury or Order" and "unit", which is
        // how anyone reads two groups of toggle buttons.
        if ($filter->domainIds !== []) {
            $qb->innerJoin('c.domains', 'fdom')
                ->andWhere('fdom.id IN (:domainIds)')
                ->setParameter('domainIds', $filter->domainIds);
        }

        if ($filter->classificationIds !== []) {
            $qb->innerJoin('c.classifications', 'fcla')
                ->andWhere('fcla.id IN (:classificationIds)')
                ->setParameter('classificationIds', $filter->classificationIds);
        }

        if ($filter->costs !== []) {
            $this->applyCosts($qb, $filter->costs);
        }

        if ($filter->legalOnly) {
            $qb->andWhere('c.banned = false');
        }

        if ($filter->identityDomainIds !== []) {
            $this->applyIdentity($qb, $filter->identityDomainIds);
        }

        if ($filter->mechanics->isActive()) {
            $this->applyMechanics($qb, $filter->mechanics);
        }
    }

    /**
     * The mechanic facet (task-234): the interaction index answers with card ids, the query keeps those rows.
     *
     * **An empty answer is an answer** — zero cards, never "every card": `IN ()` is not valid SQL, and dropping the
     * clause instead would show the whole corpus under a filter that matched nothing.
     */
    private function applyMechanics(QueryBuilder $qb, RiftboundMechanicCriteria $mechanics): void
    {
        $cardIds = $this->index->cardsWithMechanic($mechanics->values);
        if ($cardIds === []) {
            $qb->andWhere('1 = 0');

            return;
        }

        $qb->andWhere('c.originId IN (:mechanicCardIds)')->setParameter('mechanicCardIds', $cardIds);
    }

    /**
     * The top button is a ceiling, not a value: `6` selects "6 or more", so the 12-cost tail
     * of the corpus stays reachable without six nearly-empty buttons.
     *
     * @param list<int> $costs
     */
    private function applyCosts(QueryBuilder $qb, array $costs): void
    {
        $ceiling = RiftboundCatalogFilter::COST_CEILING;
        $clauses = [];

        // One equality per selected value rather than a single `IN`: DQL only accepts a
        // comparison operator after a `CASE … END`, never a set membership. The list is
        // capped at seven buttons, so the clause never grows past seven terms.
        foreach ($costs as $index => $cost) {
            if ($cost >= $ceiling) {
                continue;
            }

            $clauses[] = sprintf('(%s) = :cost%d', self::COST, $index);
            $qb->setParameter('cost' . $index, $cost);
        }

        if (in_array($ceiling, $costs, true)) {
            $clauses[] = sprintf('(%s) >= :costCeiling', self::COST);
            $qb->setParameter('costCeiling', $ceiling);
        }

        $qb->andWhere('(' . implode(' OR ', $clauses) . ')');
    }

    /**
     * Domain Identity (`103.2.b`): a card is playable only if the identity contains **all**
     * of its domains — so the test is on the domains the card has that the identity does
     * **not**, which is a `NOT EXISTS`, not an `IN`.
     *
     * An `IN` would let a Fury/Chaos card into a Fury/Order deck because one of its two
     * domains matches, which is precisely what `103.2.b.4` forbids.
     *
     * @param int[] $identityDomainIds
     */
    private function applyIdentity(QueryBuilder $qb, array $identityDomainIds): void
    {
        $allowed = $identityDomainIds;

        $colorless = $this->entityManager->createQueryBuilder()
            ->select('d.id')
            ->from(Domain::class, 'd')
            ->where('d.originId = :colorless')
            ->setParameter('colorless', self::COLORLESS)
            ->getQuery()
            ->getOneOrNullResult();

        if ($colorless !== null) {
            $allowed[] = (int) $colorless['id'];
        }

        $qb->andWhere(
            'NOT EXISTS (SELECT 1 FROM ' . CardRiftbound::class . ' c2'
            . ' INNER JOIN c2.domains d2 WITH d2.id NOT IN (:identityDomainIds)'
            . ' WHERE c2.id = c.id)',
        )->setParameter('identityDomainIds', array_values(array_unique($allowed)));
    }

    /**
     * `c.originId` then `c.id` closes every order, and the second is not redundant:
     * `origin_id` looks unique but is not — `sfd-193-221` is carried by two rows of the
     * corpus. A non-deterministic tie under LIMIT/OFFSET shows one row twice and the other
     * never, which reads as a missing card rather than as a sorting bug.
     */
    private function applySort(QueryBuilder $qb, string $sort): void
    {
        // Sorting on the cost goes through a `HIDDEN` alias: an ORDER BY cannot repeat the
        // `CASE` expression, and `HIDDEN` keeps the computed column out of the hydrated
        // result — the rows stay `CardRiftbound` objects rather than becoming arrays.
        if ($sort === 'cost' || $sort === 'cost_desc') {
            $qb->addSelect(sprintf('%s AS HIDDEN convertedCost', self::COST));
        }

        match ($sort) {
            'name' => $qb->orderBy('c.name', 'ASC'),
            'cost' => $qb->orderBy('convertedCost', 'ASC'),
            'cost_desc' => $qb->orderBy('convertedCost', 'DESC'),
            default => $qb->orderBy('c.originId', 'ASC'),
        };

        if ($sort !== 'origin') {
            $qb->addOrderBy('c.originId', 'ASC');
        }

        $qb->addOrderBy('c.id', 'ASC');
    }
}
