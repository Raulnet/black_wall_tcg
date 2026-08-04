<?php

declare(strict_types=1);

namespace App\Repository;

use App\Core\Game\Entity\Game;
use App\Core\Session\Entity\GameSession;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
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
}
