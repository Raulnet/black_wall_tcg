<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Deck\Build;

use App\Plugin\OnePieceCardGame\Service\DeckImport\DeckListIssueKind;

/**
 * What {@see OnePieceImportReview} says about a pasted deck list — one-piece E2/3.6. A closed vocabulary of the
 * plugin, whose value is the stable code the builder's API (E2/4.2) returns.
 *
 * The first four are the parser's own report ({@see DeckListIssueKind}, word for word); the others are what only the
 * review sees: a number the game does not hold, more than one Leader, a list with no card, a JSON list the parser
 * cannot read at all. Every kind blocks the list but `merged`, a notice.
 */
enum OnePieceImportDiagnosticKind: string
{
    case Unreadable = 'unreadable';
    case NonPositiveQuantity = 'non_positive_quantity';
    case PrintingId = 'printing_id';
    case Merged = 'merged';

    /** A well-formed card number with no base printing in the game (unknown, or printed only in parallel). */
    case UnknownCard = 'unknown_card';

    /** More than one Leader card in the list, in one line or several (Règles complètes 5.1.2). */
    case SeveralLeaders = 'several_leaders';

    /** The list names no card at all: applying it would empty the deck. */
    case EmptyList = 'empty_list';

    /** A JSON-array list that is not a JSON array, or whose first element is not the deck name. */
    case UnreadableList = 'unreadable_list';

    public static function fromIssue(DeckListIssueKind $kind): self
    {
        return self::from($kind->value);
    }

    /** Whether the list cannot be applied while this diagnostic stands. */
    public function blocks(): bool
    {
        return self::Merged !== $this;
    }
}
