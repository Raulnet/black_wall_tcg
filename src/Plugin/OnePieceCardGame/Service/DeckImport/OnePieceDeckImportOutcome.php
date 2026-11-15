<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Service\DeckImport;

/**
 * What {@see OnePieceDeckImporter} did with one deck list — one-piece E2/3.2.
 *
 * Four answers and no fifth: an illegal deck is not one of them, because legality is read (E2/3.1), it does not filter
 * the import.
 */
enum OnePieceDeckImportOutcome: string
{
    /** No imported deck of this game had this name: one is created. */
    case Created = 'created';

    /** The imported deck of this name existed and its composition differed: it is replaced. */
    case Updated = 'updated';

    /** The imported deck of this name already had exactly this composition: nothing is written. */
    case Unchanged = 'unchanged';

    /** At least one card number resolves to no card of the game: nothing is written, the deck is not half-imported. */
    case Refused = 'refused';
}
