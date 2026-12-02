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
     * The vocabulary split by category — the cards filter renders one `<optgroup>` per group because the same word
     * can be a type in one game and a tag in another, and a flat list would say nothing about which is which.
     *
     * **Given a game, the classifications of that game at least one of ITS cards carries** (one-piece E1/4.5.1,
     * cyberpunk E1/1.3): the row's `game_id` scopes it (ADR 0512), the usage keeps a term no card prints any more out
     * of the filter; a category none of them uses is absent. **Without a game**, every game's vocabulary, grouped by
     * game THEN category (`Riftbound · cardType`): two games may both print a `Unit`, and one optgroup holding both
     * would offer two identical labels.
     *
     * @return array<string, Classification[]> group => classifications, name-ordered
     */
    public function findAllGroupedByCategory(?Game $usedBy = null): array
    {
        $builder = $this->createQueryBuilder('c')
            ->join('c.game', 'g')
            ->orderBy('g.name', 'ASC')
            ->addOrderBy('c.category', 'ASC')
            ->addOrderBy('c.name', 'ASC')
        ;
        if ($usedBy !== null) {
            $builder->andWhere('c.game = :usedBy')->andWhere(sprintf(
                'c.id IN (SELECT uk.id FROM %s uc JOIN uc.classifications uk WHERE uc.game = :usedBy)',
                Card::class,
            ))->setParameter('usedBy', $usedBy);
        }
        $classifications = $builder->getQuery()->getResult();

        $grouped = [];
        foreach ($classifications as $classification) {
            $category = (string) $classification->getCategory();
            $group = $usedBy !== null
                ? $category
                : sprintf('%s · %s', $classification->getGame()?->getName(), $category);
            $grouped[$group][] = $classification;
        }

        return $grouped;
    }

    /**
     * The whole vocabulary of ONE game, split by category and name-ordered — what a screen of that game offers, used
     * by a card or not (the deck builder's type buttons). Another game's rows never appear (ADR 0512).
     *
     * @return array<string, Classification[]> category => classifications
     */
    public function findByGameGroupedByCategory(Game $game): array
    {
        $classifications = $this->createQueryBuilder('c')
            ->andWhere('c.game = :game')
            ->setParameter('game', $game)
            ->orderBy('c.category', 'ASC')
            ->addOrderBy('c.name', 'ASC')
            ->getQuery()
            ->getResult();

        $grouped = [];
        foreach ($classifications as $classification) {
            $grouped[(string) $classification->getCategory()][] = $classification;
        }

        return $grouped;
    }
}
