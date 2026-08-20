<?php

declare(strict_types=1);

namespace App\Repository;

use App\Core\Game\Entity\Game;
use App\Core\Session\Entity\GameSession;
use App\Core\Session\Entity\GameSessionSeat;
use App\Core\Session\Entity\SeatController;
use App\Core\Session\Query\SessionListFilter;
use App\Core\Session\Query\SessionPage;
use App\User\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\QueryBuilder;
use Doctrine\ORM\Tools\Pagination\Paginator;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<GameSession>
 */
class GameSessionRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, GameSession::class);
    }

    /**
     * @return list<GameSession> newest first
     */
    public function findByGame(Game $game, int $limit = 50): array
    {
        return $this->createQueryBuilder('s')
            ->andWhere('s.game = :game')
            ->setParameter('game', $game)
            ->orderBy('s.createdAt', 'DESC')
            ->addOrderBy('s.id', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult()
        ;
    }

    /**
     * Une page de la liste des parties.
     *
     * Le jeu, les sièges, leurs decks et leurs joueurs sont ramenés en jointure : chaque ligne les
     * imprime tous, et une partie par ligne ferait cinq requêtes paresseuses par partie. `count()`
     * passe par le `Paginator` de Doctrine et non par `count($items)` — la requête joint une
     * collection to-many, donc le nombre de lignes SQL n'est pas le nombre de parties et un `LIMIT`
     * seul couperait une partie en deux.
     *
     * **Le listing inter-jeux est délibéré**, comme pour les decks : c'est la vue collection, et la
     * règle « filtrer par `game_id` d'abord » de `.agent/database.md` vise les requêtes rattachées à
     * un jeu — ce qu'elle devient dès que `gameId` est posé.
     */
    public function search(SessionListFilter $filter): SessionPage
    {
        $qb = $this->createQueryBuilder('s')
            ->addSelect('g', 'seat', 'd', 'u')
            ->innerJoin('s.game', 'g')
            ->leftJoin('s.seats', 'seat')
            ->leftJoin('seat.deck', 'd')
            ->leftJoin('seat.user', 'u')
        ;

        $this->applyFilters($qb, $filter);
        $qb->orderBy('s.createdAt', $filter->sort === 'oldest' ? 'ASC' : 'DESC')
            // `created_at` n'est pas unique : deux parties d'une même mesure peuvent partager la
            // seconde, et un ex æquo non déterministe échangerait deux lignes entre la page 2 et
            // la page 3 sous LIMIT/OFFSET. L'identifiant clôt l'ordre.
            ->addOrderBy('s.id', $filter->sort === 'oldest' ? 'ASC' : 'DESC')
        ;

        $query = $qb->getQuery()->setMaxResults($filter->perPage);
        $paginator = new Paginator($query, fetchJoinCollection: true);

        // Compter avant de décaler est ce qui permet de ramener une page hors bornes sur la
        // dernière au lieu de ne rien rendre : `?page=99` sur un filtre qui n'en produit que 3 est
        // un signet périmé, pas un résultat vide, et ne doit pas se lire comme tel.
        $total = (int) count($paginator);
        $page = min($filter->page, max(1, (int) ceil($total / $filter->perPage)));
        $query->setFirstResult(($page - 1) * $filter->perPage);

        return new SessionPage(array_values(iterator_to_array($paginator)), $total, $page, $filter->perPage);
    }

    /**
     * Les critères qui portent sur les **sièges** passent par un `EXISTS` et non par la jointure
     * que la requête sélectionne.
     *
     * Réutiliser l'alias `seat` restreindrait la collection hydratée aux seules lignes retenues :
     * une partie filtrée sur « avec un humain » reviendrait avec un seul siège, et la vue
     * afficherait un duel à un joueur. C'est le même piège que les domaines de `CardRepository`,
     * une corruption silencieuse et purement visuelle.
     */
    private function applyFilters(QueryBuilder $qb, SessionListFilter $filter): void
    {
        if ($filter->gameId !== null) {
            $qb->andWhere('g.id = :gameId')->setParameter('gameId', $filter->gameId);
        }

        $status = $filter->statusEnum();
        if ($status !== null) {
            $qb->andWhere('s.status = :status')->setParameter('status', $status);
        }

        if ($filter->players !== SessionListFilter::PLAYERS_ALL) {
            $human = $this->seatExists('fh', 'fh.controller = :human');
            $qb->andWhere($filter->players === SessionListFilter::PLAYERS_WITH_HUMAN ? $human : 'NOT ' . $human)
                ->setParameter('human', SeatController::Human);
        }

        if ($filter->userId !== null) {
            $qb->andWhere($this->seatExists('fu', 'fu.user = :userId'))
                ->setParameter('userId', $filter->userId);
        }
    }

    /**
     * `EXISTS (SELECT 1 FROM game_session_seats WHERE session = s AND …)`, en DQL.
     *
     * Construit à la main plutôt que par un sous-`QueryBuilder` : les deux appelants n'ont besoin
     * que d'une condition, et un second builder rendrait ses propres paramètres à recopier.
     */
    private function seatExists(string $alias, string $condition): string
    {
        return sprintf(
            'EXISTS (SELECT 1 FROM %s %s WHERE %s.session = s AND %s)',
            GameSessionSeat::class,
            $alias,
            $alias,
            $condition,
        );
    }

    /**
     * Les joueurs qui tiennent au moins un siège — les `<option>` du filtre « joueur ».
     *
     * La liste est celle des utilisateurs **présents dans des parties**, pas celle des comptes :
     * proposer quelqu'un qui n'a jamais joué offrirait un filtre dont on sait déjà qu'il ne rend
     * rien.
     *
     * @return list<User>
     */
    public function playersHoldingSeats(): array
    {
        // `IN (sous-requête)` et non `SELECT DISTINCT u` : PostgreSQL ne sait pas dédupliquer une
        // ligne qui porte une colonne `json`, et `User::$roles` en est une — le `DISTINCT` échoue
        // sur « could not identify an equality operator for type json ». Dédupliquer des
        // identifiants, lui, est toujours possible.
        return $this->getEntityManager()->createQuery(
            'SELECT u FROM ' . User::class . ' u WHERE u.id IN ('
            . 'SELECT IDENTITY(seat.user) FROM ' . GameSessionSeat::class . ' seat WHERE seat.user IS NOT NULL'
            . ') ORDER BY u.username ASC',
        )->getResult();
    }

    /**
     * La partie dont un siège porte **exactement** ce nom d'affichage, ou `null`.
     *
     * Elle sert le seul repère que le Core ait pour reconnaître une partie qu'il a produite lui-même
     * (`Core\Session\Stage\StagedScenario` `#etiquette`) : l'identifiant de manche voyage dans le
     * payload d'état, que seul le plugin sait lire, quand `display_name` est une colonne que le Core
     * possède. Un nom d'affichage n'a rien d'unique en général — un siège s'appelle « Joueur 1 » dans
     * la plupart des parties —, d'où `setMaxResults(1)` et l'ordre : la question posée ici est
     * « en existe-t-il une ? », jamais « laquelle exactement ».
     */
    public function findOneBySeatDisplayName(string $displayName): ?GameSession
    {
        $found = $this->createQueryBuilder('s')
            ->innerJoin('s.seats', 'seat')
            ->andWhere('seat.displayName = :name')
            ->setParameter('name', $displayName)
            ->orderBy('s.id', 'ASC')
            ->setMaxResults(1)
            ->getQuery()
            ->getResult()
        ;

        return $found[0] ?? null;
    }
}
