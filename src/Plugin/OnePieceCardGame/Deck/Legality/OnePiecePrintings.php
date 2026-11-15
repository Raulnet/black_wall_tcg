<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Deck\Legality;

use App\Core\Game\Entity\Game;
use App\Plugin\OnePieceCardGame\Entity\CardOnePiece;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Every printing of the card numbers a deck holds — one-piece E2/3.1, ADR 0191.
 *
 * A legality row is keyed by a `card` row, and a row is a PRINTING: a ban written on `OP01-001_p1` must also catch a
 * deck that plays the base `OP01-001`. The format check therefore reads the legality of EVERY printing of a number,
 * including those the deck does not hold — which is a query, filtered by game first (`.agent/database.md`).
 *
 * Not final: the unit tests of the format check answer this lookup without a database.
 */
class OnePiecePrintings
{
    public function __construct(private readonly EntityManagerInterface $entityManager)
    {
    }

    /**
     * @param list<string> $numbers
     *
     * @return list<CardOnePiece>
     */
    public function ofNumbers(Game $game, array $numbers): array
    {
        if ($numbers === []) {
            return [];
        }

        /** @var list<CardOnePiece> $printings */
        $printings = $this->entityManager->createQueryBuilder()
            ->select('c')
            ->from(CardOnePiece::class, 'c')
            ->where('c.game = :game')
            ->andWhere('c.cardNumber IN (:numbers)')
            ->setParameter('game', $game)
            ->setParameter('numbers', $numbers)
            ->orderBy('c.id')
            ->getQuery()
            ->getResult();

        return $printings;
    }
}
