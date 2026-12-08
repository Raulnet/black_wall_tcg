<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Card;

/**
 * The port of the printed corpus — cyberpunk E8/2.2: what the engine reads of a card, without a database.
 *
 * Served by the tracked corpus `Cards/cards.json` ({@see TrackedPrintedCorpus}); a test may serve a handful of cards
 * by the same class. The engine never reads an entity: `Game/` names no Doctrine class (ADR 0662).
 */
interface PrintedCorpus
{
    /** The card of this key — the `$card` of a `State\CardInstance`; throws when the corpus has none. */
    public function card(string $slug): PrintedCard;

    /**
     * The card a deck list names by `Name: Subtitle` (or `Name`), case ignored — the reading of the importer, which
     * compares the lower-cased display name; `null` when no card carries it.
     */
    public function named(string $displayName): ?PrintedCard;
}
