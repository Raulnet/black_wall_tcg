<?php

declare(strict_types=1);

namespace App\Repository;

use App\Core\Card\Entity\CardLegality;
use App\Core\Card\Entity\CardLegalityPair;
use App\Core\Card\Legality\CardLegalityStatus;
use App\Core\Game\Entity\Game;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\QueryBuilder;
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
     * The restricted cards of one format with the number of copies each is legal in.
     *
     * @return array<int, int> copies allowed, keyed by card id
     */
    public function restrictedCopies(Game $game, string $format): array
    {
        /** @var list<array{id: int, copies: int}> $rows */
        $rows = $this->createQueryBuilder('legality')
            ->select('IDENTITY(legality.card) AS id', 'legality.copies AS copies')
            ->andWhere('legality.game = :game')
            ->andWhere('legality.format = :format')
            ->andWhere('legality.status = :restricted')
            ->setParameter('game', $game)
            ->setParameter('format', $format)
            ->setParameter('restricted', CardLegalityStatus::Restricted)
            ->getQuery()
            ->getArrayResult()
        ;

        $restricted = [];
        foreach ($rows as $row) {
            $restricted[(int) $row['id']] = (int) $row['copies'];
        }

        return $restricted;
    }

    /**
     * The forbidden pairs of one format, each as (smaller id, larger id) — the order the table
     * stores them in (`CardLegalityPair`). Read here rather than through a repository of its own
     * so that one repository answers "what does this format's list say", whichever table holds it.
     *
     * @return list<array{0: int, 1: int}>
     */
    public function forbiddenPairs(Game $game, string $format): array
    {
        /** @var list<array{a: int, b: int}> $rows */
        $rows = $this->pairs($game)
            ->select('IDENTITY(pair.cardA) AS a', 'IDENTITY(pair.cardB) AS b')
            ->andWhere('pair.format = :format')
            ->setParameter('format', $format)
            ->orderBy('a', 'ASC')
            ->addOrderBy('b', 'ASC')
            ->getQuery()
            ->getArrayResult()
        ;

        return array_map(static fn (array $row): array => [(int) $row['a'], (int) $row['b']], $rows);
    }

    /**
     * Whether this format has any row at all — the question that decides between "nothing is
     * banned here" and "nobody has entered this format's banlist yet". The two look identical
     * in the results above and mean opposite things, which is why the fallback to
     * `Card::$banned` keys on this rather than on an empty set.
     *
     * "Any row" counts a restricted card and a forbidden pair as much as a ban (ADR 0185): a
     * format whose list restricts one card has been entered, even if it bans none.
     */
    public function hasFormat(Game $game, string $format): bool
    {
        if ($this->count(['game' => $game, 'format' => $format]) > 0) {
            return true;
        }

        $pairs = $this->pairs($game)
            ->select('COUNT(pair.id)')
            ->andWhere('pair.format = :format')
            ->setParameter('format', $format)
            ->getQuery()
            ->getSingleScalarResult()
        ;

        return (int) $pairs > 0;
    }

    /**
     * @return list<string> the formats this game has a list for, in either table, sorted
     */
    public function formatsOf(Game $game): array
    {
        /** @var list<array{format: string}> $rows */
        $rows = $this->createQueryBuilder('legality')
            ->select('DISTINCT legality.format AS format')
            ->andWhere('legality.game = :game')
            ->setParameter('game', $game)
            ->getQuery()
            ->getArrayResult()
        ;

        /** @var list<array{format: string}> $pairRows */
        $pairRows = $this->pairs($game)
            ->select('DISTINCT pair.format AS format')
            ->getQuery()
            ->getArrayResult()
        ;

        $formats = array_values(array_unique([
            ...array_column($rows, 'format'),
            ...array_column($pairRows, 'format'),
        ]));
        sort($formats);

        return $formats;
    }

    private function pairs(Game $game): QueryBuilder
    {
        return $this->getEntityManager()->createQueryBuilder()
            ->from(CardLegalityPair::class, 'pair')
            ->andWhere('pair.game = :game')
            ->setParameter('game', $game)
        ;
    }
}
