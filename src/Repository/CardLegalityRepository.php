<?php

declare(strict_types=1);

namespace App\Repository;

use App\Core\Card\Entity\CardLegality;
use App\Core\Game\Entity\Game;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<CardLegality>
 */
class CardLegalityRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, CardLegality::class);
    }

    /**
     * The banned card ids of one format, as a set.
     *
     * A whole-format read rather than a lookup per card, because that is the shape every
     * caller needs: checking a deck means asking about forty cards at once, and forty
     * queries to answer one question is how a checklist becomes the slow part of a page.
     * A banlist is a handful of rows — loading it whole costs nothing.
     *
     * @return array<int, true> keyed by card id, so membership is an `isset`
     */
    public function bannedCardIds(Game $game, string $format): array
    {
        /** @var list<array{id: int}> $rows */
        $rows = $this->createQueryBuilder('legality')
            ->select('IDENTITY(legality.card) AS id')
            ->andWhere('legality.game = :game')
            ->andWhere('legality.format = :format')
            ->andWhere('legality.banned = true')
            ->setParameter('game', $game)
            ->setParameter('format', $format)
            ->getQuery()
            ->getArrayResult()
        ;

        $banned = [];
        foreach ($rows as $row) {
            $banned[(int) $row['id']] = true;
        }

        return $banned;
    }

    /**
     * Whether this format has any row at all — the question that decides between "nothing is
     * banned here" and "nobody has entered this format's banlist yet". The two look identical
     * in the results above and mean opposite things, which is why the fallback to
     * `Card::$banned` keys on this rather than on an empty set.
     */
    public function hasFormat(Game $game, string $format): bool
    {
        return $this->count(['game' => $game, 'format' => $format]) > 0;
    }

    /**
     * @return list<string> the formats this game has a banlist for, sorted
     */
    public function formatsOf(Game $game): array
    {
        /** @var list<array{format: string}> $rows */
        $rows = $this->createQueryBuilder('legality')
            ->select('DISTINCT legality.format AS format')
            ->andWhere('legality.game = :game')
            ->setParameter('game', $game)
            ->orderBy('legality.format', 'ASC')
            ->getQuery()
            ->getArrayResult()
        ;

        return array_column($rows, 'format');
    }
}
