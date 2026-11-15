<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Service\DeckImport;

use App\Core\Game\Entity\Game;
use App\Plugin\OnePieceCardGame\Entity\CardOnePiece;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Resolves the card numbers of a deck list into the row of each card's BASE PRINTING — one-piece E2/3.2.
 *
 * Since E1/3.1.1 the game holds one `card` row per printing (ADR 0191): `CardOnePiece::$cardNumber` is shared by the
 * printings of a card, `Card::$originId` is the printing id, and the base printing is the one whose `originId` IS the
 * card number (`OP16-001`, never `OP16-001_p1`). A deck list names the card (`Resources/Decks/CLAUDE.md`), so a number
 * resolves to that one row, whatever parallels the card has.
 *
 * A number with no base row in this game — unknown, or printed only through parallels (`AbsentBase`, not in the
 * corpus) — is simply absent from the answer: refusing it is the importer's decision, never a guess here.
 */
final class OnePieceDeckCardResolver
{
    public function __construct(private readonly EntityManagerInterface $entityManager)
    {
    }

    /**
     * @param list<string> $numbers card numbers as the list writes them
     *
     * @return array<string, CardOnePiece> card number => its base printing, for this game only
     */
    public function resolve(Game $game, array $numbers): array
    {
        if ([] === $numbers) {
            return [];
        }
        /** @var list<CardOnePiece> $cards */
        $cards = $this->entityManager->createQueryBuilder()
            ->select('c')
            ->from(CardOnePiece::class, 'c')
            ->where('c.game = :game')
            ->andWhere('c.cardNumber IN (:numbers)')
            ->andWhere('c.originId = c.cardNumber')
            ->setParameter('game', $game)
            ->setParameter('numbers', array_values(array_unique($numbers)))
            ->getQuery()
            ->getResult();

        $resolved = [];
        foreach ($cards as $card) {
            $resolved[(string) $card->getCardNumber()] = $card;
        }

        return $resolved;
    }
}
