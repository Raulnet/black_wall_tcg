<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Service\DeckImport;

/**
 * What {@see OnePieceDeckListParser} reports about a line of a deck list — one-piece E2/2.1.
 *
 * Three refusals (the line carries no card) and one notice (the line is read, summed into an earlier one). The format
 * is `Resources/Decks/CLAUDE.md`; nothing outside it is guessed.
 */
enum DeckListIssueKind: string
{
    /** Neither a `# name`, a comment, a blank line nor `4xOP16-001` / `4 OP16-001`. */
    case Unreadable = 'unreadable';

    /** A card line whose quantity is zero or negative. */
    case NonPositiveQuantity = 'non_positive_quantity';

    /** A card line naming a printing (`OP16-001_p1`) instead of the card (ADR 0191). */
    case PrintingId = 'printing_id';

    /** A second line of the same card number: read, and added to the first. */
    case Merged = 'merged';

    public function isRefusal(): bool
    {
        return self::Merged !== $this;
    }
}
