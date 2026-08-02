<?php

declare(strict_types=1);

namespace App\Repository;

use App\Core\Rule\Entity\GameRuleText;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<GameRuleText>
 *
 * Deliberately bare. A translation is never looked up on its own — it is reached through
 * the rule it belongs to, which is what carries the number everything else cites. The class
 * exists so `GameRuleText` has a repository to name, not because there is a query to put in
 * it; adding one that fetches text without its rule would be an invitation to lose the
 * number on the way to the view.
 */
class GameRuleTextRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, GameRuleText::class);
    }
}
