<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Deck\Legality;

/**
 * One entry of the tracked list `Resources/Dictionary/deck-construction-overrides.json` (one-piece E2/1.3, schema 1.1
 * since E2/3.1 — ADR 0195): a card whose printed text replaces a deck-building rule (5.1.2.4).
 *
 * Data, and signalled: the legality quotes `$printed` for every listed card (⚖️ E2-4, ADR 0193). One kind only is
 * applied — the lift of 5.1.2.3, read by {@see OnePieceCopyLimit} (ADR 0196, hypothesis 1).
 */
final readonly class DeckConstructionOverride
{
    /** The kind of the DON!! deck entry (schema 1.1): the DON!! deck has another size than 5.1.2's ten. */
    public const KIND_RESIZES = 'resizes';

    /** The kind of an entry that lifts a limit: « autant d'exemplaires […] que vous le souhaitez » on 5.1.2.3. */
    public const KIND_ALLOWS = 'allows';

    /** 5.1.2.3 — the copy limit by card number. */
    public const RULE_COPY_LIMIT = '5.1.2.3';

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

    public function liftsTheCopyLimit(): bool
    {
        return $this->kind === self::KIND_ALLOWS && $this->rule === self::RULE_COPY_LIMIT;
    }
}
