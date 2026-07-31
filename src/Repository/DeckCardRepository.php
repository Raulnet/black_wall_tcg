<?php

declare(strict_types=1);

namespace App\Repository;

use App\Core\Deck\Entity\Deck;
use App\Core\Deck\Entity\DeckCard;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<DeckCard>
 */
class DeckCardRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, DeckCard::class);
    }

    /**
     * Full composition of a deck, cards joined in one query — the `DeckAnalyzer` reads
     * every line anyway, so lazy loading them one by one would be pure N+1.
     *
     * @return DeckCard[]
     */
    public function findByDeckWithCards(Deck $deck): array
    {
        return $this->createQueryBuilder('dc')
            ->addSelect('c')
            ->innerJoin('dc.card', 'c')
            ->andWhere('dc.deck = :deck')
            ->setParameter('deck', $deck)
            ->orderBy('dc.section', 'ASC')
            ->addOrderBy('c.name', 'ASC')
            ->getQuery()
            ->getResult()
        ;
    }
}
