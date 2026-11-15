<?php

declare(strict_types=1);

namespace App\Repository;

use App\Core\Deck\Entity\Deck;
use App\Core\Deck\Query\DeckListFilter;
use App\Core\Deck\Query\DeckPage;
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
     * One page of the decks collection view: game and owner are join-fetched (both are
     * displayed on every row) and the total number of copies is aggregated as a HIDDEN
     * field so it can be sorted on without being selected.
     *
     * **No Doctrine `Paginator` here, unlike `CardRepository::search()`**, and the reason is
     * the shape of the query: `deckCards` is joined for the aggregate and never selected, so
     * one SQL row is one deck and `setMaxResults()` / `setFirstResult()` slice exactly. The
     * total is a second `COUNT(DISTINCT d.id)` built by the same `criteria()` — the count and
     * the page cannot disagree on what matches. It is counted **before** offsetting, so a
     * stale `?page=99` is clamped to the last page instead of reading as an empty result.
     *
     * Cross-game listing is intentional here — this is the collection view, and
     * `.agent/database.md`'s "filter by game first" rule applies to game-scoped queries,
     * which this becomes as soon as `gameId` is set.
     *
     * @param int[]|null $restrictToIds the decks an out-of-query criterion has already
     *                                  selected — analysis freshness is not a column
     *                                  (`DeckListFilter::needsFreshnessSurvey()`). `null`
     *                                  means no such criterion; an **empty array** means the
     *                                  criterion matched nothing, which is a result, not an
     *                                  absence of one
     */
    public function search(DeckListFilter $filter, ?array $restrictToIds = null): DeckPage
    {
        if ($restrictToIds === []) {
            return new DeckPage([], 0, 1, $filter->perPage);
        }

        $total = (int) $this->criteria($this->createQueryBuilder('d'), $filter, $restrictToIds)
            ->select('COUNT(DISTINCT d.id)')
            ->getQuery()
            ->getSingleScalarResult()
        ;
        $page = min($filter->page, max(1, (int) ceil($total / $filter->perPage)));

        $qb = $this->createQueryBuilder('d')
            ->addSelect('g', 'o')
            ->leftJoin('d.owner', 'o')
            ->leftJoin('d.deckCards', 'dc')
            ->addSelect('COALESCE(SUM(dc.quantity), 0) AS HIDDEN copies')
            ->groupBy('d.id')
            ->addGroupBy('g.id')
            ->addGroupBy('o.id')
        ;

        /** @var list<Deck> $decks */
        $decks = $this->applySort($this->criteria($qb, $filter, $restrictToIds), $filter->sort)
            ->setFirstResult(($page - 1) * $filter->perPage)
            ->setMaxResults($filter->perPage)
            ->getQuery()
            ->getResult()
        ;

        return new DeckPage($decks, $total, $page, $filter->perPage);
    }

    /**
     * The criteria, shared by the count and the page: one set of `andWhere`, so the total can
     * never describe another list than the one shown. It joins the game (`g`) itself, since
     * both queries filter on it.
     *
     * @param int[]|null $restrictToIds see `search()`
     */
    private function criteria(QueryBuilder $qb, DeckListFilter $filter, ?array $restrictToIds): QueryBuilder
    {
        $qb->innerJoin('d.game', 'g');

        if ($filter->gameId !== null) {
            $qb->andWhere('g.id = :gameId')->setParameter('gameId', $filter->gameId);
        }

        if ($filter->search !== null) {
            $qb->andWhere('LOWER(d.name) LIKE :search')
                ->setParameter('search', '%' . mb_strtolower($filter->search) . '%');
        }

        if ($restrictToIds !== null) {
            $qb->andWhere('d.id IN (:ids)')->setParameter('ids', $restrictToIds);
        }

        if ($filter->ownership === DeckListFilter::OWNERSHIP_PRECONSTRUCTED) {
            $qb->andWhere('d.owner IS NULL');
        } elseif ($filter->ownership === DeckListFilter::OWNERSHIP_OWNED) {
            $qb->andWhere('d.owner IS NOT NULL');
        }

        return $qb;
    }

    /**
     * Sort keys are whitelisted by `DeckListFilter::SORTS`, so the match arm below is
     * exhaustive by construction; the name fallback covers an unknown key anyway.
     *
     * Every order ends on `d.id`: a page is a slice, and a slice of an order with ties is not
     * reproducible — two decks named alike could swap between page 1 and page 2 from one
     * request to the next, one shown twice and the other never.
     */
    private function applySort(QueryBuilder $qb, string $sort): QueryBuilder
    {
        return match ($sort) {
            'name_desc' => $qb->orderBy('d.name', 'DESC')->addOrderBy('d.id', 'ASC'),
            'cards_desc' => $qb->orderBy('copies', 'DESC')->addOrderBy('d.name', 'ASC')->addOrderBy('d.id', 'ASC'),
            'cards' => $qb->orderBy('copies', 'ASC')->addOrderBy('d.name', 'ASC')->addOrderBy('d.id', 'ASC'),
            'recent' => $qb->orderBy('d.id', 'DESC'),
            default => $qb->orderBy('d.name', 'ASC')->addOrderBy('d.id', 'ASC'),
        };
    }

    /**
     * Le bloc « Reprendre » de l'accueil (`getdesign.md` §8.4) : les derniers decks touchés,
     * avec l'âge de leur analyse.
     *
     * « Touché » est ici **la date de dernière analyse**, faute de mieux : `Deck` ne porte
     * aucun horodatage de modification, et en inventer un demanderait une migration. C'est
     * une approximation, mais une approximation honnête — un deck qu'on modifie est un deck
     * qu'on réanalyse.
     *
     * Le `CASE WHEN` de tri n'est pas une coquetterie : PostgreSQL classe les NULL en
     * **premier** en tri décroissant, donc un deck jamais analysé remonterait en tête du
     * bloc censé montrer les plus récents. Le DQL n'ayant pas de `NULLS LAST`, le drapeau
     * calculé est la façon portable de le dire — et il ne peut pas passer par `ORDER BY`
     * directement : le DQL n'y accepte qu'un alias de `SELECT`.
     *
     * @return array<int, array{deck: Deck, analysedAt: ?\DateTimeImmutable}>
     */
    public function findRecentlyAnalysed(int $limit): array
    {
        $rows = $this->createQueryBuilder('d')
            ->select('d', 'g', 'MAX(a.computedAt) AS analysedAt')
            ->addSelect('CASE WHEN MAX(a.computedAt) IS NULL THEN 1 ELSE 0 END AS HIDDEN neverAnalysed')
            ->innerJoin('d.game', 'g')
            ->leftJoin('d.analyses', 'a')
            ->groupBy('d.id')
            ->addGroupBy('g.id')
            ->orderBy('neverAnalysed', 'ASC')
            ->addOrderBy('analysedAt', 'DESC')
            ->addOrderBy('d.name', 'ASC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult()
        ;

        return array_map(static fn (array $row): array => [
            'deck' => $row[0],
            'analysedAt' => is_string($row['analysedAt'])
                ? new \DateTimeImmutable($row['analysedAt'])
                : null,
        ], $rows);
    }

    /**
     * Nombre de decks portant au moins une analyse — le dénominateur « analyses à jour » de
     * l'accueil. Compté en SQL : la collection `analyses` est chargée paresseusement, et la
     * parcourir ferait une requête par deck.
     */
    public function countAnalysed(): int
    {
        return (int) $this->createQueryBuilder('d')
            ->select('COUNT(DISTINCT d.id)')
            ->innerJoin('d.analyses', 'a')
            ->getQuery()
            ->getSingleScalarResult()
        ;
    }

    /**
     * Counted in SQL rather than through a collection on `Game`: the game details page
     * only shows the number and links to the decks view for the rest.
     */
    /**
     * Les decks d'un jeu, par nom — ce qu'un formulaire propose.
     *
     * Aucune notion de « jouable » ici, et c'est délibéré : savoir si une liste peut démarrer une
     * partie est une règle du jeu (`RiftboundGameSetup` la fait respecter à la 111, la 112 et la
     * 485.4.a), pas une requête. Le formulaire propose donc tout, et le refus vient de la règle
     * avec son numéro — ce qui apprend quelque chose, là où une liste silencieusement amputée
     * laisserait chercher pourquoi un deck n'y figure pas.
     *
     * @return list<Deck>
     */
    public function findByGameOrderedByName(Game $game): array
    {
        /** @var list<Deck> $decks */
        $decks = $this->createQueryBuilder('d')
            ->andWhere('d.game = :game')
            ->setParameter('game', $game)
            ->orderBy('d.name', 'ASC')
            ->getQuery()
            ->getResult()
        ;

        return $decks;
    }

    /**
     * Toutes les listes de tous les jeux, clefées par nom de jeu : le filtre `deck` de
     * `/cards` rend un `<optgroup>` par jeu, la forme exacte du `<select>` des sets
     * (`CardSetRepository::findAllGroupedByGame()`), pour la même raison — un deck reste
     * identifiable une fois plusieurs jeux chargés, et deux d'entre eux peuvent nommer une
     * liste pareil.
     *
     * Groupé ici plutôt que dans le gabarit parce que Twig n'a pas de `group_by`, et
     * qu'émettre des frontières d'`<optgroup>` depuis une liste plate demande de suivre la
     * ligne précédente.
     *
     * **Non filtrée par jeu, et légale au même titre que `countGroupedByGame()`** : elle
     * groupe PAR jeu et ne mélange rien.
     *
     * **Tous les decks, importés et construits** (task-103, ⚖️ n°2) : un deck du builder est
     * un deck, et `/decks` a déjà posé que le propriétaire est un critère et jamais une
     * garde. Filtrer sur `imported` serait une garde silencieuse — une liste construite dans
     * le builder manquerait ici sans que rien ne dise pourquoi.
     *
     * **Un jeu donné, son seul groupe** (one-piece E1/4.5.1) : une liste bornée à un jeu n'offre que ses decks, dans
     * la même forme et le même ordre — un jeu sans deck n'a pas de groupe, plutôt qu'un groupe vide.
     *
     * @return array<string, list<Deck>> nom du jeu => decks, ordonnés par nom
     */
    public function findAllGroupedByGame(?Game $game = null): array
    {
        $builder = $this->createQueryBuilder('d')
            ->addSelect('g')
            ->innerJoin('d.game', 'g')
            ->orderBy('g.name', 'ASC')
            ->addOrderBy('d.name', 'ASC')
        ;
        if ($game !== null) {
            $builder->andWhere('d.game = :game')->setParameter('game', $game);
        }
        /** @var list<Deck> $decks */
        $decks = $builder->getQuery()->getResult();

        $grouped = [];
        foreach ($decks as $deck) {
            $grouped[(string) $deck->getGame()?->getName()][] = $deck;
        }

        return $grouped;
    }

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

    /**
     * Le jeu de chaque deck du corpus, en une requête — l'inventaire dont part le relevé de
     * fraîcheur des analyses (`DeckAnalysisFreshness`).
     *
     * Même exception que `countGroupedByGame()`, et pour la même raison : rien n'est mélangé
     * entre jeux, chaque ligne **porte** son jeu. C'est ce qui permet ensuite de comparer
     * chaque deck à la version d'algorithme de son propre analyseur, et pas à une version
     * moyenne qui n'existe nulle part.
     *
     * @return array<int, string> deck id => slug du jeu
     */
    public function gameSlugByDeckId(): array
    {
        $rows = $this->createQueryBuilder('d')
            ->select('d.id AS deckId', 'g.slug AS gameSlug')
            ->innerJoin('d.game', 'g')
            ->getQuery()
            ->getScalarResult()
        ;

        $slugs = [];
        foreach ($rows as $row) {
            $slugs[(int) $row['deckId']] = (string) $row['gameSlug'];
        }

        return $slugs;
    }
}
