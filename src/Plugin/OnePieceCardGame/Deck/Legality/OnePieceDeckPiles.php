<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Deck\Legality;

use App\Core\Deck\Entity\DeckCard;
use App\Plugin\OnePieceCardGame\Deck\OnePieceDeckSection;
use App\Plugin\OnePieceCardGame\Entity\CardOnePiece;

/**
 * The two composed parts of a One Piece deck list, read once for every check — one-piece E2/3.1.
 *
 * A pile is a list of `{card, quantity}`, one per `DeckCard` row: a row is a PRINTING (ADR 0191), so two rows can share
 * a card number, and everything that counts « by card » counts by {@see self::countsByNumber()}.
 *
 * Only the two sections of {@see OnePieceDeckSection} are read. A row in another section, or carrying a card of
 * another game, is not part of what 5.1.2 asks for and is left out here — the importer (E2/3.2) is the one that
 * refuses such a row.
 */
final readonly class OnePieceDeckPiles
{
    /**
     * @param list<array{card: CardOnePiece, quantity: int}> $leader
     * @param list<array{card: CardOnePiece, quantity: int}> $main
     */
    public function __construct(
        public array $leader,
        public array $main,
    ) {
    }

    /**
     * @param array<string, DeckCard[]> $sections
     */
    public static function of(array $sections): self
    {
        return new self(
            self::pile($sections[OnePieceDeckSection::Leader->value] ?? []),
            self::pile($sections[OnePieceDeckSection::Main->value] ?? []),
        );
    }

    /**
     * The copies of each card number in a pile, in the order of first appearance.
     *
     * @param list<array{card: CardOnePiece, quantity: int}> $pile
     *
     * @return array<string, int>
     */
    public static function countsByNumber(array $pile): array
    {
        $counts = [];
        foreach ($pile as $line) {
            $number = (string) $line['card']->getCardNumber();
            $counts[$number] = ($counts[$number] ?? 0) + $line['quantity'];
        }

        return $counts;
    }

    /**
     * The number of cards of a pile, copies included.
     *
     * @param list<array{card: CardOnePiece, quantity: int}> $pile
     */
    public static function size(array $pile): int
    {
        return array_sum(array_column($pile, 'quantity'));
    }

    /**
     * The ids of the rows of a pile whose card number is one of `$numbers`.
     *
     * @param list<array{card: CardOnePiece, quantity: int}> $pile
     * @param list<string>                                   $numbers
     *
     * @return list<int>
     */
    public static function idsOfNumbers(array $pile, array $numbers): array
    {
        $ids = [];
        foreach ($pile as $line) {
            if (\in_array($line['card']->getCardNumber(), $numbers, true)) {
                $ids[] = (int) $line['card']->getId();
            }
        }

        return array_values(array_unique($ids));
    }

    /**
     * Every card number of the list, Leader first.
     *
     * @return list<string>
     */
    public function numbers(): array
    {
        return array_keys(self::countsByNumber([...$this->leader, ...$this->main]));
    }

    /**
     * The Leader card, when the Leader section holds exactly one card.
     */
    public function leaderCard(): ?CardOnePiece
    {
        return self::size($this->leader) === 1 ? $this->leader[0]['card'] : null;
    }

    /**
     * @param DeckCard[] $lines
     *
     * @return list<array{card: CardOnePiece, quantity: int}>
     */
    private static function pile(array $lines): array
    {
        $pile = [];
        foreach ($lines as $line) {
            $card = $line->getCard();
            if ($card instanceof CardOnePiece && $line->getQuantity() > 0) {
                $pile[] = ['card' => $card, 'quantity' => $line->getQuantity()];
            }
        }

        return $pile;
    }
}
