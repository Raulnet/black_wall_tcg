<?php

declare(strict_types=1);

namespace App\Repository;

use App\Core\Game\Entity\Classification;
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
     * @return array<string, Classification[]> category => classifications, name-ordered
     */
    public function findAllGroupedByCategory(): array
    {
        $classifications = $this->createQueryBuilder('c')
            ->orderBy('c.category', 'ASC')
            ->addOrderBy('c.name', 'ASC')
            ->getQuery()
            ->getResult()
        ;

        $grouped = [];
        foreach ($classifications as $classification) {
            $grouped[(string) $classification->getCategory()][] = $classification;
        }

        return $grouped;
    }
}
