<?php

declare(strict_types=1);

namespace App\Repository;

use App\Core\Card\Entity\Card;
use App\Core\Game\Entity\Classification;
use App\Core\Game\Entity\Game;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Classification>
 */
class ClassificationRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Classification::class);
    }

    /**
     * The whole vocabulary, split by category — the cards filter renders one `<optgroup>`
     * per category because the same word can be a type in one game and a tag in another,
     * and a flat list of 137 entries would say nothing about which is which.
     *
     * **Given a game, the classifications at least one of ITS cards carries** (one-piece E1/4.5.1) — the vocabulary
     * has no `game_id`, so its usage through `card_classification` is what scopes it; a category none of them uses is
     * absent.
     *
     * @return array<string, Classification[]> category => classifications, name-ordered
     */
    public function findAllGroupedByCategory(?Game $usedBy = null): array
    {
        $builder = $this->createQueryBuilder('c')
            ->orderBy('c.category', 'ASC')
            ->addOrderBy('c.name', 'ASC')
        ;
        if ($usedBy !== null) {
            $builder->andWhere(sprintf(
                'c.id IN (SELECT uk.id FROM %s uc JOIN uc.classifications uk WHERE uc.game = :usedBy)',
                Card::class,
            ))->setParameter('usedBy', $usedBy);
        }
        $classifications = $builder->getQuery()->getResult();

        $grouped = [];
        foreach ($classifications as $classification) {
            $grouped[(string) $classification->getCategory()][] = $classification;
        }

        return $grouped;
    }
}
