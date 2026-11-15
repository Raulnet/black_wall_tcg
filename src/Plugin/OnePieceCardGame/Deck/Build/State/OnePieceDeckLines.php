<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Deck\Build\State;

use App\Core\Deck\Entity\DeckCard;
use App\Plugin\OnePieceCardGame\Deck\Build\OnePieceBuildEntry;
use App\Plugin\OnePieceCardGame\Deck\Legality\DeckConstructionOverrides;
use App\Plugin\OnePieceCardGame\Deck\Legality\OnePieceCopyLimit;
use App\Plugin\OnePieceCardGame\Entity\CardOnePiece;
use App\Plugin\OnePieceCardGame\Query\OnePieceKeywordDictionary;

/**
 * The `deck_card` rows of one section → one {@see OnePieceDeckLine} per CARD NUMBER — one-piece E2/3.5, ADR 0191.
 *
 * The quantity is the total of the number's printings; the card shown is the BASE printing when the deck holds it
 * (`originId` = card number, as `OnePieceDeckCardResolver` defines it), else the row of the lowest id — no query: a
 * printing is cosmetic (design spec §3), every printing of a number carries the same characteristics. The limit is
 * the server's ({@see OnePieceCopyLimit}, ADR 0196 hypothesis 2), the sentence is the tracked list's.
 */
final readonly class OnePieceDeckLines
{
    public function __construct(
        private OnePieceCopyLimit $limit,
        private DeckConstructionOverrides $overrides,
        private OnePieceKeywordDictionary $dictionary,
    ) {
    }

    /**
     * @param DeckCard[]                  $rows     one section's rows
     * @param array<string, list<string>> $failing  card number → the subjects of the `FAIL` checks accusing it
     *
     * @return list<OnePieceDeckLine> in the order of first appearance
     */
    public function of(array $rows, array $failing): array
    {
        $byNumber = [];
        foreach ($rows as $row) {
            $card = $row->getCard();
            if ($card instanceof CardOnePiece && $row->getQuantity() > 0) {
                $byNumber[(string) $card->getCardNumber()][] = ['card' => $card, 'quantity' => $row->getQuantity()];
            }
        }

        $lines = [];
        foreach ($byNumber as $number => $printings) {
            $number = (string) $number;
            $lines[] = new OnePieceDeckLine(
                $this->entry(self::shown($number, $printings), \count($printings)),
                array_sum(array_column($printings, 'quantity')),
                $failing[$number] ?? [],
                $this->overrides->byNumber()[$number] ?? null,
            );
        }

        return $lines;
    }

    private function entry(CardOnePiece $card, int $printings): OnePieceBuildEntry
    {
        $printed = $this->dictionary->entries();

        return new OnePieceBuildEntry(
            (string) $card->getCardNumber(),
            (string) $card->getName(),
            $card->getCategory() ?? throw new \UnexpectedValueException(sprintf(
                'Card %s has no category.',
                (string) $card->getCardNumber(),
            )),
            $card->getColors(),
            $card->getCost(),
            $card->getPower(),
            $card->getCounter(),
            $card->getLife(),
            array_map(
                static fn (string $id): array => ['id' => $id, 'printed' => $printed[$id]['printed'] ?? $id],
                $card->getKeywords(),
            ),
            $card->getImgUrl(),
            $printings,
            $this->limit->of((string) $card->getCardNumber()),
        );
    }

    /**
     * The base printing when the deck holds it, else the row of the lowest id.
     *
     * @param non-empty-list<array{card: CardOnePiece, quantity: int}> $printings
     */
    private static function shown(string $number, array $printings): CardOnePiece
    {
        $cards = array_column($printings, 'card');
        foreach ($cards as $card) {
            if ($card->getOriginId() === $number) {
                return $card;
            }
        }
        usort($cards, static fn (CardOnePiece $a, CardOnePiece $b): int => (int) $a->getId() <=> (int) $b->getId());

        return $cards[0];
    }
}
