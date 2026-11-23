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
 * | `turn_life` | « turn N cards from the top [or bottom] of your Life cards face-up / face-down » | 3.10.2.1 | a choice |
 * | `trash_life` | « trash N cards from the top [or bottom] of your Life cards » | 3.10.2, 3.5.2 | a choice |
 * | `place_hand` | « place N cards from your hand at the bottom [top] of your deck [in any order] » | 3.1.7 | choice |
 * | `return_active_don` | « return N of your active DON!! cards » ([plus bas](#don-redressees)) | 3.9.2 | — |
 *
 * The player's own cards of the field or of the trash taken by a selector — `rest_field`, `trash_field`, `place_field`,
 * `place_trash` — and `leave_this` are `FieldCosts`' forms.
 *
 * `count` is N (1 for the « this » forms); `target` is the selector a CHOOSING action takes its cards by — its
 * printed category and its filters, judged by `Resolve/CardFilters` —; `to` and `toTop` say where `return_field` puts
 * the card: the hand, or the top or the bottom of the deck.
 *
 * <a id="avec-cette-carte"></a>
 * **« Place this card and 1 card from your hand at the bottom of your deck in any order »** (`place_hand`,
 * `withThis`): the card the effect comes from is placed WITH the cards of the hand, and « in any order » is for all of
 * them (ADR 0348) — one choosing action of N + 1 cards, the card itself required among them, in the order the player
 * gives (ADR 0301, `Resolve/Pick::$required`), the last the bottom card. The « place this card » of the cost is that
 * action's (`CostReading#avec-cette-carte`).
 *
 * <a id="don-redressees"></a>
 * **« Return N of your active DON!! cards to your DON!! deck »** (`return_active_don`): N ACTIVE DON!! of the cost
 * area, one origin — interchangeable (3.9.2), so nothing is chosen: the first ones in identity order, after the DON!!
 * the cost rests (8.3.1.1). Not `DON!! −X` (8.3.1.6, any DON!! of the field), not through the payment buffer; returned
 * together, they open « When a DON!! card on your field is returned » once, with the `DON!! −X` of the same cost.
 * « Return 1 or more DON!! cards from your field » — a number the player chooses — is not this form (a gap, named).
 *
 * <a id="la-vie"></a>
 * **A Life card added to the hand as a cost** (`life_to_hand`, 3.10.2): the TOP card of the player's Life — « le
 * joueur doit choisir la carte du dessus de sa Vie, sauf indication contraire » —, or, when the cost prints « from the
 * top or bottom of your Life cards » (`either`), the top or the bottom one, the player's choice. It is no damage: no
 * `[Déclenchement]` is revealed (10.1.5.1 speaks of damage), the card goes to the hand face down.
 *
 * <a id="la-vie-defaussee"></a>
 * **A Life card trashed as a cost** (`trash_life`, 3.10.2): the TOP N cards of the player's Life, or the top or the
 * bottom one (`either`), on top of the trash (3.5.2). No damage: no `[Déclenchement]` is revealed (10.1.5.1). A Life
 * holding fewer than N cards cannot pay it (8.3.1.3).
 *
 * <a id="la-vie-retournee"></a>
 * **A Life card turned as a cost** (`turn_life`, 3.10.2.1, `faceUp` the face it is turned to): the TOP N cards of the
 * player's Life (3.10.2), the top or the bottom one (`either`), or, with no position, one of its Life cards on the
 * other face (« turn 1 of your face-up Life cards face-down »). A card already on the face the cost turns it to cannot
 * be turned to it: the cost is not payable (8.3.1.3). Turned face up, the card is in an open zone by exception
 * (3.10.2.1) — both players see it; it stays in its place in the Life (ADR 0298).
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
    public const string TURN_LIFE = 'turn_life';
    public const string TRASH_LIFE = 'trash_life';
    /** `CostReading#placer-de-la-main` — cards of the hand to the bottom (or the top, `toTop`) of the deck. */
    public const string PLACE_HAND = 'place_hand';
    /** [Plus haut](#don-redressees) — N active DON!! of the cost area returned to the DON!! deck. */
    public const string RETURN_ACTIVE_DON = 'return_active_don';

    /** The actions whose cards the player chooses (8.4.4) — a cost holds one at most (`CostReading::parts()`). */
    public const array CHOOSING = [self::TRASH_HAND, self::REVEAL_HAND, self::RETURN_FIELD, self::LIFE_TO_HAND,
        self::TURN_LIFE, self::TRASH_LIFE, self::PLACE_HAND, ...FieldCosts::CHOOSING];
    /** The actions that take the card the effect comes from — no choice, the card itself is paid. */
    public const array THIS = [self::REST_THIS, self::TRASH_THIS, FieldCosts::LEAVE_THIS];

    public function __construct(
        public string $kind,
        public int $count = 1,
        public ?Node $target = null,
        public ?ZoneKind $to = null,
        public bool $toTop = false,
        public bool $either = false,
        public bool $faceUp = false,
        public bool $withThis = false,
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

    /** How many cards the player's choice for this action names: N, and the card itself when `withThis`. */
    public function chosenCount(): int
    {
        return $this->count + ($this->withThis ? 1 : 0);
    }

    /** Whether the player chooses the cards of this action (8.4.4). */
    public function chooses(): bool
    {
        return in_array($this->kind, self::CHOOSING, true);
    }
}
