<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Repository;

use App\Core\Session\Entity\GameSession;
use App\Plugin\OnePieceCardGame\Entity\OnePieceDeclarationRow;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * The declaration line of a One Piece game without a seed (one-piece E5/5.6, ADR 0498) — at most one per game.
 *
 * @extends ServiceEntityRepository<OnePieceDeclarationRow>
 */
class OnePieceDeclarationRowRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, OnePieceDeclarationRow::class);
    }

    public function findOfSession(GameSession $session): ?OnePieceDeclarationRow
    {
        return $this->findOneBy(['session' => $session]);
    }
}
