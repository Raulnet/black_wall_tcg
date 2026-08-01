<?php

declare(strict_types=1);

namespace App\Repository;

use App\Core\Deck\Entity\Deck;
use App\Core\Deck\Entity\DeckAnalyse;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<DeckAnalyse>
 */
class DeckAnalyseRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, DeckAnalyse::class);
    }

    /**
     * The upsert lookup of `DeckAnalyseService`: at most one analysis per deck, so this
     * is the whole query surface the domain needs for now.
     */
    public function findOneByDeck(Deck $deck): ?DeckAnalyse
    {
        return $this->findOneBy(['deck' => $deck]);
    }
}