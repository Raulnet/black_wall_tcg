<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Repository;

use App\Core\Session\Entity\GameSession;
use App\Plugin\CyberpunkTCG\Entity\CyberpunkDeclarationRow;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * The declaration line of a Cyberpunk game without a seed (cyberpunk E8/4.5) — at most one per game.
 *
 * @extends ServiceEntityRepository<CyberpunkDeclarationRow>
 */
class CyberpunkDeclarationRowRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, CyberpunkDeclarationRow::class);
    }

    public function findOfSession(GameSession $session): ?CyberpunkDeclarationRow
    {
        return $this->findOneBy(['session' => $session]);
    }
}
