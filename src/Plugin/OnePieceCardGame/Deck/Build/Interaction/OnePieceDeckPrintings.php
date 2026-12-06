<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Deck\Build\Interaction;

use App\Core\Deck\Entity\Deck;
use App\Plugin\OnePieceCardGame\Entity\CardOnePiece;

/**
 * The printing a deck SHOWS for each of its card numbers — one-piece E8/3.1, the rule of the deck panel
 * (`OnePieceDeckLines`, E2/3.5): the base printing when the deck holds it (`originId` = card number), else the row of
 * the lowest id. Its id gives the card's page and preview, its image the illustration; no query.
 */
final class OnePieceDeckPrintings
{
    /** @return array<string, CardOnePiece> card number => the printing shown */
    public static function of(Deck $deck): array
    {
        $byNumber = [];
        foreach ($deck->getDeckCards() as $row) {
            $card = $row->getCard();
            if ($card instanceof CardOnePiece && $row->getQuantity() > 0) {
                $byNumber[(string) $card->getCardNumber()][] = $card;
            }
        }
        $shown = [];
        foreach ($byNumber as $number => $cards) {
            $shown[(string) $number] = self::shown((string) $number, $cards);
        }

        return $shown;
    }

    /** @param non-empty-list<CardOnePiece> $cards */
    private static function shown(string $number, array $cards): CardOnePiece
    {
        foreach ($cards as $card) {
            if ($card->getOriginId() === $number) {
                return $card;
            }
        }
        usort($cards, static fn (CardOnePiece $a, CardOnePiece $b): int => (int) $a->getId() <=> (int) $b->getId());

        return $cards[0];
    }
}
