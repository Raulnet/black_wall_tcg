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
     * The newest version of a deck's analysis, or null when it has never been analysed.
     *
     * `findOneBy` with an order rather than `findOneByDeck`, which no longer means anything:
     * a deck holds a history, so "the analysis of this deck" is a question with as many
     * answers as there are versions.
     */
    public function findLatestByDeck(Deck $deck): ?DeckAnalyse
    {
        return $this->findOneBy(['deck' => $deck], ['version' => 'DESC']);
    }

    public function findOneByDeckAndVersion(Deck $deck, int $version): ?DeckAnalyse
    {
        return $this->findOneBy(['deck' => $deck, 'version' => $version]);
    }

    /**
     * The version the next analysis of this deck must take: `max + 1`, or 1 for a deck that
     * has none.
     *
     * Read from the database rather than from `count($deck->getAnalyses())`, because a
     * deleted version must not hand its number to a new one — a history whose numbers get
     * reused is a history that lies.
     */
    public function nextVersionFor(Deck $deck): int
    {
        if ($deck->getId() === null) {
            return 1;
        }

        $highest = $this->createQueryBuilder('a')
            ->select('MAX(a.version)')
            ->andWhere('a.deck = :deck')
            ->setParameter('deck', $deck)
            ->getQuery()
            ->getSingleScalarResult()
        ;

        return (int) $highest + 1;
    }
}
