<?php

namespace App\Repository;

use App\Core\Card\Entity\Card;
use App\Core\Card\Query\CardListFilter;
use App\Core\Card\Query\CardPage;
use App\Core\Deck\Entity\DeckCard;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\Query\Expr\Join;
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

        // Les cartes d'une LISTE, toutes sections confondues (task-103, ⚖️ n°1). `Card` ne
        // porte pas l'inverse de `DeckCard::$card` — le Core pointe vers la racine CTI et ne
        // se fait pas pointer en retour —, donc la jointure se déclare sur l'entité plutôt
        // que sur une association.
        //
        // Une carte présente en main ET en sideboard satisfait la jointure DEUX fois et sort
        // UNE fois, par le `SELECT DISTINCT` de la requête d'identifiants de `Paginator`
        // (`fetchJoinCollection: true`) — le second occupant de la propriété que le domaine
        // avait fait naître, et la raison pour laquelle elle a son test sur le corpus. Le
        // compteur d'en-tête compte donc des CARTES distinctes, jamais des exemplaires.
        if ($filter->deckId !== null) {
            $qb->innerJoin(DeckCard::class, 'fdc', Join::WITH, 'fdc.card = c')
                ->andWhere('fdc.deck = :deckId')
                ->setParameter('deckId', $filter->deckId);
        }

        if ($filter->search !== null) {
            $qb->andWhere('LOWER(c.name) LIKE :search')
                ->setParameter('search', '%' . mb_strtolower($filter->search) . '%');
        }

        // Partial on purpose, and anchored on neither end: the printed id is `ogn-001-298`,
        // so `ogn` narrows to a set, `ogn-001` to one card, and `001` finds the same card
        // in every set that printed a first card. An exact match would only ever be typed
        // right by someone who already had the card in front of them.
        if ($filter->originId !== null) {
            $qb->andWhere('LOWER(c.originId) LIKE :originId')
                ->setParameter('originId', '%' . mb_strtolower($filter->originId) . '%');
        }

        // UNION à l'intérieur du critère, intersection entre critères : « Fury ou Calm » et
        // « unité », qui est la façon dont se lisent deux groupes de boutons. C'est déjà le
        // contrat de `RiftboundCardCatalog` pour le catalogue du deckbuilder.
        //
        // Une carte bi-domaine qui coche les DEUX domaines demandés satisferait le `IN` deux
        // fois : c'est le `SELECT DISTINCT` de la requête d'identifiants de `Paginator`
        // (`fetchJoinCollection: true`) qui la rend une seule fois, pas une chance. Un test
        // sur fixtures compte cette carte-là — sans quoi le jour où la pagination changerait
        // de mécanisme, la liste se mettrait à doubler des lignes en silence.
        if ($filter->domainIds !== []) {
            $qb->innerJoin('c.domains', 'fdom')
                ->andWhere('fdom.id IN (:domainIds)')
                ->setParameter('domainIds', $filter->domainIds);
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
     * exhaustive by construction; the default arm covers an unknown key anyway — and it is
     * the printed card id, the order the sets are printed in.
     *
     * `c.originId` then `c.id` closes every order, and the second one is not redundant:
     * `origin_id` looks unique but is not (`sfd-193-221` is carried by two rows of the
     * corpus, both named "Grandmaster at Arms"). A non-deterministic tie is not a cosmetic
     * problem under LIMIT/OFFSET — the two rows can swap between page 5 and page 6, showing
     * one of them twice and the other never.
     */
    private function applySort(QueryBuilder $qb, string $sort): void
    {
        $descending = in_array($sort, ['name_desc', 'set_desc', 'origin_desc'], true);

        match ($sort) {
            'name' => $qb->orderBy('c.name', 'ASC'),
            'name_desc' => $qb->orderBy('c.name', 'DESC'),
            'set' => $qb->orderBy('cs.name', 'ASC'),
            'set_desc' => $qb->orderBy('cs.name', 'DESC'),
            'recent' => $qb->orderBy('c.id', 'DESC'),
            'origin_desc' => $qb->orderBy('c.originId', 'DESC'),
            default => $qb->orderBy('c.originId', 'ASC'),
        };

        if (!in_array($sort, ['origin', 'origin_desc'], true)) {
            $qb->addOrderBy('c.originId', $descending ? 'DESC' : 'ASC');
        }

        $qb->addOrderBy('c.id', 'ASC');
    }
}
