<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Service\DeckImport;

/**
 * What {@see OnePieceDeckListParser} read from a deck list: its name, its cards in the order of the file (one entry
 * per card number, duplicates summed) and the report of every line it did not read as written — one-piece E2/2.1.
 * Its `form` (E2/2.1.1) says what the number of a line or an issue designates: a line of the file, or the position
 * of an element in the JSON array ({@see DeckListForm::locus()}).
 *
 * It knows neither the database nor legality: a number is not resolved into a card (E2/3.2), and a list of sixty
 * Leaders reads as well as a legal one (E2/3.1).
 */
final readonly class ParsedDeckList
{
    /**
     * @param list<DeckListLine> $lines in the order of their first line
     */
    public function __construct(
        public string $name,
        public array $lines,
        public DeckListReport $report,
        public DeckListForm $form = DeckListForm::Lines,
    ) {
    }

    /**
     * Card number => quantity, in the order of the file.
     *
     * @return array<string, int>
     */
    public function quantities(): array
    {
        $quantities = [];
        foreach ($this->lines as $line) {
            $quantities[$line->cardNumber] = $line->quantity;
        }

        return $quantities;
    }
}
