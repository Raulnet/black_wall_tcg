<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Cost;

use App\Plugin\OnePieceCardGame\Game\Card\Node;
use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;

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
 * | `trash_hand` | « trash N [filtered] cards from your hand » | 10.2.14.1 | a choice of cards in the hand |
 * | `reveal_hand` | « reveal N [filtered] cards from your hand » | 11.2.2 | a choice of cards in the hand |
 * | `return_field` | « return N of your [filtered] Characters to the owner's hand » | 3.1.6 | a choice on the field |
 * | `trash_deck` | « trash N cards from the top of your deck » | 3.5.2 | — |
 * | `life_to_hand` | « add 1 card from the top [or bottom] of your Life cards to your hand » | 3.10.2 | a choice |
 *
 * `count` is N (1 for the two « this » forms); `target` is the selector a CHOOSING action takes its cards by — its
 * printed category and its filters, judged by `Resolve/CardFilters` —; `to` and `toTop` say where `return_field` puts
 * the card: the hand, or the top or the bottom of the deck.
 *
 * <a id="la-vie"></a>
 * **A Life card added to the hand as a cost** (`life_to_hand`, 3.10.2): the TOP card of the player's Life — « le
 * joueur doit choisir la carte du dessus de sa Vie, sauf indication contraire » —, or, when the cost prints « from the
 * top or bottom of your Life cards » (`either`), the top or the bottom one, the player's choice. It is no damage: no
 * `[Déclenchement]` is revealed (10.1.5.1 speaks of damage), the card goes to the hand face down.
 */
#[Draft]
final readonly class CostPart
{
    public const string REST_DON = 'rest_don';
    public const string RETURN_DON = 'return_don';
    public const string REST_THIS = 'rest_this';
    public const string TRASH_THIS = 'trash_this';
    public const string TRASH_HAND = 'trash_hand';
    public const string REVEAL_HAND = 'reveal_hand';
    public const string RETURN_FIELD = 'return_field';
    public const string TRASH_DECK = 'trash_deck';
    public const string LIFE_TO_HAND = 'life_to_hand';

    /** The actions whose cards the player chooses (8.4.4) — a cost holds one at most (`CostReading::parts()`). */
    public const array CHOOSING = [self::TRASH_HAND, self::REVEAL_HAND, self::RETURN_FIELD, self::LIFE_TO_HAND];

    public function __construct(
        public string $kind,
        public int $count = 1,
        public ?Node $target = null,
        public ?ZoneKind $to = null,
        public bool $toTop = false,
        public bool $either = false,
    ) {
        if ($count < 1) {
            throw new \InvalidArgumentException('A cost action asks for one or more.');
        }
        if (in_array($kind, self::CHOOSING, true) && null === $target) {
            throw new \InvalidArgumentException(sprintf('A `%s` cost chooses its cards by a selector.', $kind));
        }
    }

    /** Whether this action is paid in DON!! — through the payment buffer (ADR 0224). */
    public function isDon(): bool
    {
        return self::REST_DON === $this->kind || self::RETURN_DON === $this->kind;
    }

    /** Whether the player chooses the cards of this action (8.4.4). */
    public function chooses(): bool
    {
        return in_array($this->kind, self::CHOOSING, true);
    }
}
