<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Repository;

use App\Core\Session\Entity\GameSession;
use App\Plugin\OnePieceCardGame\Entity\OnePiecePaymentBufferRow;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * The payment buffer line of a One Piece game (ADR 0363) — at most one per game.
 *
 * @extends ServiceEntityRepository<OnePiecePaymentBufferRow>
 */
class OnePiecePaymentBufferRowRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, OnePiecePaymentBufferRow::class);
    }

    public function findOfSession(GameSession $session): ?OnePiecePaymentBufferRow
    {
        return $this->findOneBy(['session' => $session]);
    }
}
