<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Cost;

use App\Plugin\OnePieceCardGame\Game\Draft;

/**
 * 8.3.1 — ONE action of an activation cost, in a form this engine pays (`CostReading` reads it from the artefact).
 *
 * <a id="les-formes"></a>
 * | kind | printed | rule | paid by |
 * |---|---|---|---|
 * | `rest_don` | the circled symbol (①), or « rest N of your DON!! cards » | 8.3.1.5 | the buffer, mode `rest` |
 * | `return_don` | `DON!! −X` | 8.3.1.6, 10.2.10.1 | the buffer, mode `return` |
 * | `rest_this` | « rest this Character / Stage » | 8.3.1, 4.4.1 | — |
 * | `trash_this` | « trash this Character / Stage » | 8.3.1, 3.5.2 | — |
 * | `trash_hand` | « trash N cards from your hand », a type filter at most | 10.2.14.1 | a choice of cards |
 * | `trash_deck` | « trash N cards from the top of your deck » | 3.5.2 | — |
 *
 * `count` is N (1 for the two « this » forms), `types` the English types a card trashed from the hand must have
 * (2.4), all of them.
 */
#[Draft]
final readonly class CostPart
{
    public const string REST_DON = 'rest_don';
    public const string RETURN_DON = 'return_don';
    public const string REST_THIS = 'rest_this';
    public const string TRASH_THIS = 'trash_this';
    public const string TRASH_HAND = 'trash_hand';
    public const string TRASH_DECK = 'trash_deck';

    /** @param list<string> $types */
    public function __construct(
        public string $kind,
        public int $count = 1,
        public array $types = [],
    ) {
        if ($count < 1) {
            throw new \InvalidArgumentException('A cost action asks for one or more.');
        }
    }

    /** Whether this action is paid in DON!! — through the payment buffer (ADR 0224). */
    public function isDon(): bool
    {
        return self::REST_DON === $this->kind || self::RETURN_DON === $this->kind;
    }
}
