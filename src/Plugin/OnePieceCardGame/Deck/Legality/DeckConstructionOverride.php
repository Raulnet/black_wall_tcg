<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Deck\Legality;

/**
 * One entry of the tracked list `Resources/Dictionary/deck-construction-overrides.json` (one-piece E2/1.3, schema 1.1
 * since E2/3.1 — ADR 0195): a card whose printed text replaces a deck-building rule (5.1.2.4).
 *
 * Data, never a rule applied: the legality SIGNALS the card and quotes `$printed` (⚖️ E2-4, ADR 0193).
 */
final readonly class DeckConstructionOverride
{
    /** The kind of the DON!! deck entry (schema 1.1): the DON!! deck has another size than 5.1.2's ten. */
    public const KIND_RESIZES = 'resizes';

    public function __construct(
        public string $number,
        public string $name,
        public string $printed,
        public string $rule,
        public string $kind,
    ) {
    }

    public function resizesTheDonDeck(): bool
    {
        return $this->kind === self::KIND_RESIZES;
    }
}
