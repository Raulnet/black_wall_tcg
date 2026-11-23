<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Resolve;

use App\Plugin\OnePieceCardGame\Game\Card\Node;
use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;

/**
 * The FORMS of the verbs this engine executes, as the artefact writes them — and the gap for any other form. The
 * instructions that act on a card of the field are `FieldVerbForms`'; the three below are this class'.
 *
 * <a id="les-formes"></a>
 * | verb | form read | rule |
 * |---|---|---|
 * | `draw` | `exactly_n` cards, no zone: the top of the player's deck to their hand, hidden | 4.5.1, 4.5.3 |
 * | `trash` | `exactly_n` or `up_to_n` cards `from` the player's hand, filtered (`CardFilters`): « défausser » | 10.2.14.1 |
 * | `trash` | `exactly_n` cards `from` the TOP of the player's deck, no choice ([plus bas](#defausser-du-deck)) | 3.2.3, 1.3.2 |
 * | `trash` | `exactly_n` or `up_to_n` cards `from` the TOP of a Life, the player's or the opponent's ([plus bas](#defausser-de-la-vie)) | 3.10.2 |
 * | `trash` | `exactly_n` cards `from` the OPPONENT's hand, chosen by the player of the effect ([plus bas](#de-la-main-adverse)) | 3.5.2 |
 * | `add` | `up_to_n` or `exactly_n` 1 card from the player's hand or trash, filtered, `to` the TOP (or top or bottom) of their Life, face down or up ([plus bas](#poser-en-vie)) | 3.10.2, 3.10.2.1 |
 * | `add` | `exactly_n` or `up_to_n` cards from the TOP of the deck `to` the top of the Life, or the hand | 3.10.2 |
 * | `add` | `exactly_n` or `up_to_n` cards from the TOP of the OPPONENT's Life `to` its owner's hand | 3.10.2 |
 * | `add` | the same, « Your opponent adds 1 card from the top of their Life cards to their hand » (`actor`) | 3.10.2 |
 * | `add` | `exactly_n` or `up_to_n` cards from the player's OWN Life `to` their hand ([plus bas](#sa-vie)) | 3.10.2 |
 * | `add` | `exactly_n` or `up_to_n` DON!! cards from the player's DON!! deck, `rested`, `active` or neither | 3.9.3 |
 * | `add` | `exactly_n` or `up_to_n` cards from the player's TRASH to their hand, filtered (`CardFilters`) | 3.5.2 |
 * | `give_don` | DON!! in a named state, to the player's Leader or a Character (`GiveDonByEffect`) | 6.5.5.1 |
 *
 * Except the `add` from the trash, a selector of these verbs carries no filter, no zone of its own, no anaphora: a
 * filter or an anaphora is a gap named here (« filtre `type` sur `trash` », « anaphore sur `add` ») until a fiche
 * writes it. « Piocher jusqu'à »
 * (4.5.4) and more than one card put on top of the Life (their order is not printed) are gaps too.
 *
 * The DON!! added with no `to` go to the cost area — 3.9.3 places them there « redressées, sauf indication contraire »
 * — the one reading of an absent field this engine makes, named in fiche 3.2 (question 9 of `decks.md` for the AST);
 * « as active » (`state: active`) says it, « rested » is the « indication contraire ».
 *
 * A card taken from the top of the opponent's Life to « the owner's hand » (3.10.2: the top card) is no damage: no
 * `[Déclenchement]` is revealed (10.1.5.1 speaks of damage).
 *
 * <a id="sa-vie"></a>
 * **« Add 1 card from the top of your Life cards to your hand »** — `add` from the player's own Life (`fromOwnLife()`):
 * the top card (3.10.2, also when no position is printed — « your opponent adds 1 card from their Life area », the
 * opponent performing it, `Actor`), or the top or the bottom one, the player's choice, for « from the top or bottom »
 * (`top_or_bottom`, one card). It is no damage: no `[Déclenchement]` is revealed (10.1.5.1), the card goes to the hand.
 *
 * <a id="defausser-du-deck"></a>
 * **« Trash N cards from the top of your deck »** — the top N cards, by number only (the deck is secret, 3.2.2), moved
 * one at a time (3.2.3) to the top of the player's trash, so that the last one moved — the N-th from the top — ends on
 * top (3.5.2). 1.3.2: from a deck shorter than N, the cards it holds; an empty deck is the defeat the rule processing
 * reads at the next step (9.2.1.2), as after a draw.
 *
 * <a id="defausser-de-la-vie"></a>
 * **« Trash up to 1 card from the top of your opponent's Life cards »** (`lifeTrashed()`) — the top cards of that Life
 * (3.10.2: « le joueur doit choisir la carte du dessus de sa Vie, sauf indication contraire »), by number only, each
 * on top of its owner's trash (3.5.2). « Trash up to 1 of your opponent's Life cards » (`life_card`, no zone) is the
 * same top card. It is no damage: no `[Déclenchement]` is revealed (10.1.5.1). An empty Life gives nothing — the FAQ
 * (`qa_st-01-st-04`): « if your opponent has no Life cards, nothing will happen ».
 *
 * <a id="de-la-main-adverse"></a>
 * **« Trash 2 cards from your opponent's hand »** — the player of the effect chooses the cards of the opponent's hand
 * face down (the FAQ: `qa_op03`, `qa_op17`, « The player who activated this [On Play] effect
 * chooses 1 card from the opponent's hand while it is face-down »); each goes on top of its owner's trash. The
 * identities offered are not secret here, the projection by seat (E6) hides the faces, as for `choose`
 * ([choisir dans une main](#choisir-dans-une-main)).
 *
 * <a id="poser-en-vie"></a>
 * **« Add up to 1 card from your hand to the top of your Life cards [face-up] »** (`toLife()`) — the player chooses
 * one card of their hand (or, « from your trash », of their trash), the selector's category and filters judged off the
 * field (`CardFilters`), and puts it on TOP of their Life (3.10.2, ADR 0298: the Life is a pile, the last card added
 * on top), face down — or face up when the artefact says so (`state: face_up`, 3.10.2.1: an open card by exception).
 * « To the top or bottom of your Life cards » (`eitherEnd()`) is the player's choice for that card (`Pick::withSides()`,
 * ADR 0277). More than one card is a gap named here (their order is not printed).
 *
 * <a id="choisir-dans-une-main"></a>
 * **« Your opponent chooses 1 card from your hand »**, « Choose 2 cards from your opponent's hand » — `choose` of
 * cards of a HAND (the chooser's or the other player's, `chosenHand()`), 8.4.4: designated, nothing more, and kept
 * for the anaphora after it (« trash that card », « your opponent reveals those cards », `SearchForms#le-choisi`).
 * Cards of a secret zone are chosen face down when the hand is the other player's (8.4.4.2; the FAQ `qa_op01`,
 * « Your opponent is to choose a card without seeing the faces of the cards in your hand »): the
 * identities offered are not secret here, the projection by seat (E6) hides the faces.
 *
 * <a id="l-acteur-adverse"></a>
 * **The one `actor` an instruction of these verbs carries** (`opponentActs()`): « Your opponent adds 1 card from the
 * top of their Life cards to their hand » — the opponent of the effect's player does the move, « their » being that
 * opponent's. It is the move above, the actor named: what moves is the TOP card (3.10.2, « le joueur doit choisir la
 * carte du dessus de sa Vie, sauf indication contraire »), so the opponent has nothing to choose and no request is
 * posed. Any other actor is a gap (`EffectCheck`).
 */
#[Draft]
final class VerbForms
{
    public const array VERBS = ['draw', 'trash', 'add', GiveDonByEffect::VERB, ...FieldVerbForms::VERBS];

    private const array INSTRUCTION = ['id', 'resolved', 'source', 'link', 'optional', 'condition', 'verb', 'target'];
    private const array SELECTOR = ['id', 'resolved', 'source', 'quantity', 'categories'];

    public static function gap(Node $instruction): ?Gap
    {
        $verb = (string) $instruction->string('verb');
        $node = $instruction->id();
        if (self::onField($instruction)) {
            $field = FieldVerbForms::gap($instruction);

            return null === $field ? null : Gap::engine($field, $instruction->node('target')?->id() ?? $node);
        }
        if (FieldVerbForms::CHOOSE === $verb) { // FieldVerbForms#choisir: the field, or a hand
            $chosen = $instruction->string('chosen');
            $hand = null === $chosen && null !== self::chosenHand($instruction);
            $form = $hand ? self::handChosen($instruction) : (null === $chosen
                ? sprintf('`choose` depuis `%s`', $instruction->node('from')?->string('zone') ?? '?')
                : sprintf('`choose` d\'une valeur (`%s`)', $chosen));

            return null === $form ? null : Gap::engine($form, $node);
        }
        if (GiveDonByEffect::VERB === $verb) {
            $give = GiveDonByEffect::gap($instruction);

            return null === $give ? null : Gap::engine($give, $node);
        }
        $target = $instruction->node('target');
        if (null === $target) {
            return Gap::engine(sprintf('`%s` sans cible', $verb), $node);
        }
        $form = match ($verb) {
            'draw' => self::draw($instruction),
            'trash' => self::trash($instruction),
            default => self::add($instruction),
        };
        if (null !== $form) {
            return Gap::engine($form, $node);
        }
        $selector = match (true) {
            self::fromTrash($instruction), null !== self::toLife($instruction) => self::trashSelector($target, $verb),
            null !== self::lifeTrashed($instruction) => self::quantity($target, $verb),
            self::fromOwnHand($instruction) && [] !== $target->nodes('filters') => self::trashSelector($target, $verb),
            default => self::selector($verb, $target),
        };

        return null === $selector ? null : Gap::engine($selector, $target->id() ?? $node);
    }

    /**
     * 3.5.2 — `add` from the player's trash to their hand: the trash is an open zone, the player chooses the cards the
     * selector designates there (its printed category and filters, `CardFilters`).
     */
    public static function fromTrash(Node $instruction): bool
    {
        $from = $instruction->node('from');
        $to = $instruction->node('to');

        return 'add' === $instruction->string('verb')
            && 'trash_zone' === $from?->string('zone') && 'your' === $from->string('owner')
            && null === $from->string('position')
            && 'hand_zone' === $to?->string('zone') && 'your' === $to->string('owner')
            && null === $to->string('position');
    }

    /**
     * 3.10.2 — `add` from the top of the opponent's Life to its owner's hand: « … of your opponent's Life cards to the
     * owner's hand », or, the opponent the `actor` ([L'acteur adverse](#l-acteur-adverse)), « … of their Life cards to
     * their hand ».
     */
    public static function fromOpponentsLife(Node $instruction): bool
    {
        $from = $instruction->node('from');
        $to = $instruction->node('to');
        $theirs = self::opponentActs($instruction);
        $actor = null === $instruction->node('actor') || $theirs;

        return 'add' === $instruction->string('verb') && $actor
            && 'life_zone' === $from?->string('zone') && ($theirs ? 'their' : 'opponents') === $from->string('owner')
            && 'top' === $from->string('position')
            && 'hand_zone' === $to?->string('zone') && ($theirs ? 'their' : 'owners') === $to->string('owner')
            && null === $to->string('position');
    }

    /**
     * [Défausser de la Vie](#defausser-de-la-vie) — whose Life a `trash` takes its top cards from: `your`,
     * `opponents`, or null when it is no such `trash`.
     */
    public static function lifeTrashed(Node $instruction): ?string
    {
        $from = $instruction->node('from');
        $target = $instruction->node('target');
        if ('trash' !== $instruction->string('verb') || null === $target) {
            return null;
        }
        if (null === $from) {
            $owner = $target->string('owner');

            return ['life_card'] === $target->strings('categories') && [] === $target->nodes('filters')
                && in_array($owner, ['your', 'opponents'], true) ? $owner : null;
        }
        $owner = $from->string('owner');

        return 'life_zone' === $from->string('zone') && 'top' === $from->string('position')
            && null === $from->string('order') && in_array($owner, ['your', 'opponents'], true)
            && ['card'] === $target->strings('categories') && null === $target->string('owner') ? $owner : null;
    }

    /**
     * `trash` of cards of the player's own hand (10.2.14.1); its filters, when printed (« trash 1 {Whitebeard Pirates}
     * type card from your hand »), judged off the field (`CardFilters`).
     */
    public static function fromOwnHand(Node $instruction): bool
    {
        $from = $instruction->node('from');

        return 'trash' === $instruction->string('verb') && 'hand_zone' === $from?->string('zone')
            && 'your' === $from->string('owner') && null === $from->string('position');
    }

    /** [De la main adverse](#de-la-main-adverse) — `trash` of cards of the opponent's hand. */
    public static function fromOpponentsHand(Node $instruction): bool
    {
        $from = $instruction->node('from');

        return 'trash' === $instruction->string('verb') && 'hand_zone' === $from?->string('zone')
            && 'opponents' === $from->string('owner') && null === $from->string('position');
    }

    /**
     * [Poser en Vie](#poser-en-vie) — `add` of one card of the player's hand or trash to the top of their Life: the
     * zone it comes from, or null.
     */
    public static function toLife(Node $instruction): ?ZoneKind
    {
        $from = $instruction->node('from');
        $to = $instruction->node('to');
        $zone = match ($from?->string('zone')) {
            'hand_zone' => ZoneKind::Hand,
            'trash_zone' => ZoneKind::Trash,
            default => null,
        };

        return 'add' === $instruction->string('verb') && null === $instruction->node('actor')
            && 'your' === $from?->string('owner') && null === $from->string('position')
            && 'life_zone' === $to?->string('zone') && 'your' === $to->string('owner')
            && in_array($to->string('position'), ['top', 'top_or_bottom'], true) && null === $to->string('order')
            && in_array($instruction->string('state'), [null, 'face_up'], true) ? $zone : null;
    }

    /** [Poser en Vie](#poser-en-vie) — « to the top or bottom of your Life cards »: the player says where. */
    public static function eitherEnd(Node $instruction): bool
    {
        return 'top_or_bottom' === $instruction->node('to')?->string('position');
    }

    /** [Sa Vie](#sa-vie) — `add` from the player's own Life to their hand. */
    public static function fromOwnLife(Node $instruction): bool
    {
        $from = $instruction->node('from');
        $to = $instruction->node('to');
        $position = $from?->string('position');
        $one = 1 === $instruction->node('target')?->node('quantity')?->int('value');

        return 'add' === $instruction->string('verb') && null === $instruction->node('actor')
            && 'life_zone' === $from?->string('zone') && 'your' === $from->string('owner')
            && null === $from->string('order')
            && (in_array($position, [null, 'top'], true) || ('top_or_bottom' === $position && $one))
            && 'hand_zone' === $to?->string('zone') && 'your' === $to->string('owner')
            && null === $to->string('position');
    }

    /**
     * [Choisir dans une main](#choisir-dans-une-main) — whose hand a `choose` takes its cards from: `your` (the
     * player who chooses), `opponents`, or null when it is no `choose` of a hand.
     */
    public static function chosenHand(Node $instruction): ?string
    {
        $from = $instruction->node('from');
        $owner = $from?->string('owner');

        return FieldVerbForms::CHOOSE === $instruction->string('verb') && 'hand_zone' === $from?->string('zone')
            && null === $from->string('position') && in_array($owner, ['your', 'opponents'], true) ? $owner : null;
    }

    /** What keeps a `choose` of a hand from being read, or null: its selector, read as off the field. */
    private static function handChosen(Node $instruction): ?string
    {
        $target = $instruction->node('target');
        $extra = self::extra($instruction, [...self::INSTRUCTION, 'from']);
        if (null !== $extra || null === $target) {
            return $extra ?? '`choose` sans cible';
        }
        $gap = CardFilters::categoryGap($target->strings('categories'));
        foreach ($target->nodes('filters') as $filter) {
            $gap ??= CardFilters::gap($filter, ZoneKind::Hand);
        }
        $unread = array_values(array_diff($target->filled(), [...self::SELECTOR, 'filters']));

        return $gap ?? ([] === $unread ? self::quantity($target, 'choose') : sprintf(
            '`%s` d\'un sélecteur de `choose`',
            implode('`, `', $unread),
        ));
    }

    /** « Your opponent … »: the `actor` of the instruction is the opponent of the effect's player, and nothing more. */
    public static function opponentActs(Node $instruction): bool
    {
        $actor = $instruction->node('actor');

        return null !== $actor && ['opponent_player'] === $actor->strings('categories')
            && [] === array_diff($actor->filled(), ['id', 'resolved', 'source', 'categories']);
    }

    /**
     * Whether the instruction acts on a card of the field: `FieldVerbForms`' verbs, or the predicate `gains` alone — a
     * `return` of DON!! (`DonReturns`) or of cards looked at (`SearchForms`) being theirs, a `place` or a `choose` only
     * of the field (`FieldVerbForms#placer`, `#choisir`), a `trash` only of a Character or a Stage of the field
     * (`FieldVerbForms#defausser-du-terrain`).
     */
    public static function onField(Node $instruction): bool
    {
        $verb = $instruction->string('verb');
        $elsewhere = DonReturns::handles($instruction) || SearchForms::handles($instruction);
        if (FieldVerbForms::RETURN === $verb && $elsewhere) {
            return false;
        }
        if (FieldVerbForms::PLACE === $verb || FieldVerbForms::CHOOSE === $verb) {
            return FieldVerbForms::placedFromField($instruction) || FieldVerbForms::chosenOnField($instruction);
        }
        if (FieldVerbForms::TRASH === $verb) {
            return FieldVerbForms::trashedFromField($instruction);
        }

        return in_array($verb, FieldVerbForms::VERBS, true)
            || (null === $verb && in_array($instruction->string('predicate'), FieldVerbForms::PREDICATES, true));
    }

    /** The cards a selector of these verbs designates: `card` or `don_card`. */
    public static function category(Node $instruction): string
    {
        return $instruction->node('target')?->strings('categories')[0] ?? '';
    }

    private static function draw(Node $instruction): ?string
    {
        $extra = self::extra($instruction, self::INSTRUCTION);
        if (null !== $extra) {
            return $extra;
        }
        $quantity = $instruction->node('target')?->node('quantity');

        return 'exactly_n' === $quantity?->string('quantity') && 'card' === self::category($instruction)
            ? null
            : 'pioche « jusqu\'à » ou d\'autre chose que des cartes (4.5.4)';
    }

    private static function trash(Node $instruction): ?string
    {
        $extra = self::extra($instruction, [...self::INSTRUCTION, 'from']);
        if (null !== $extra) {
            return $extra;
        }
        $from = $instruction->node('from');
        if (self::fromDeck($instruction)) {
            $quantity = $instruction->node('target')?->node('quantity')?->string('quantity');

            return 'card' === self::category($instruction) && 'exactly_n' === $quantity
                ? null
                : '`trash` « jusqu\'à » ou d\'autre chose que des cartes du dessus du deck';
        }

        if (null !== self::lifeTrashed($instruction)) {
            return null;
        }
        $hand = 'hand_zone' === $from?->string('zone') && null === $from->string('position')
            && ('your' === $from->string('owner') || self::fromOpponentsHand($instruction));

        return $hand && 'card' === self::category($instruction)
            ? null
            : sprintf('`trash` depuis `%s`', $from?->string('zone') ?? 'sans zone');
    }

    /**
     * [Défausser du deck](#defausser-du-deck) — « trash 3 cards from the top of your deck »: `trash` `from` the TOP of
     * the player's deck.
     */
    public static function fromDeck(Node $instruction): bool
    {
        $from = $instruction->node('from');

        return 'trash' === $instruction->string('verb') && 'deck_zone' === $from?->string('zone')
            && 'your' === $from->string('owner') && 'top' === $from->string('position')
            && null === $from->string('order');
    }

    private static function add(Node $instruction): ?string
    {
        if ('don_card' === self::category($instruction)) {
            $extra = self::extra($instruction, [...self::INSTRUCTION, 'from', 'state']);
            $from = $instruction->node('from');

            if (!in_array($instruction->string('state'), [null, 'rested', 'active'], true)) {
                return sprintf('état `%s` d\'une DON!! ajoutée', (string) $instruction->string('state'));
            }

            return $extra ?? ('don_deck_zone' === $from?->string('zone') && 'your' === $from->string('owner')
                ? null
                : 'ajout de DON!! hors du deck DON!! du joueur');
        }
        $actor = self::opponentActs($instruction) ? ['actor'] : [];
        $state = null !== self::toLife($instruction) ? ['state'] : [];
        $extra = self::extra($instruction, [...self::INSTRUCTION, 'from', 'to', ...$actor, ...$state]);
        if (null !== $extra) {
            return $extra;
        }
        if (self::fromTrash($instruction) || self::fromOpponentsLife($instruction) || self::fromOwnLife($instruction)) {
            return null;
        }
        if (null !== self::toLife($instruction)) {
            return 1 === $instruction->node('target')?->node('quantity')?->int('value')
                ? null
                : 'ordre de plusieurs cartes posées au-dessus de la Vie';
        }
        $from = $instruction->node('from');
        $to = $instruction->node('to');
        $fromTop = 'deck_zone' === $from?->string('zone') && 'your' === $from->string('owner')
            && 'top' === $from->string('position');
        $toLife = 'life_zone' === $to?->string('zone') && 'top' === $to->string('position');
        $toHand = 'hand_zone' === $to?->string('zone') && null === $to->string('position');
        if (!$fromTop || 'your' !== $to?->string('owner') || (!$toLife && !$toHand)) {
            return sprintf('`add` de `%s` vers `%s`', $from?->string('zone') ?? '?', $to?->string('zone') ?? '?');
        }
        $value = $instruction->node('target')?->node('quantity')?->int('value');

        return $toLife && 1 !== $value ? 'ordre de plusieurs cartes posées au-dessus de la Vie' : null;
    }

    /** @param list<string> $read */
    private static function extra(Node $instruction, array $read): ?string
    {
        $extra = array_values(array_diff($instruction->filled(), $read));

        return [] === $extra
            ? null
            : sprintf('champ `%s` sur `%s`', implode('`, `', $extra), $instruction->string('verb'));
    }

    private static function selector(string $verb, Node $target): ?string
    {
        $extra = array_values(array_diff($target->filled(), self::SELECTOR));
        if (in_array('refersTo', $extra, true) || 'demonstrative' === $target->string('owner')) {
            return sprintf('anaphore sur `%s`', $verb);
        }
        if (in_array('filters', $extra, true)) {
            $names = array_map(
                static fn (Node $filter): string => (string) $filter->string('filter'),
                $target->nodes('filters'),
            );

            return sprintf('filtre `%s` sur `%s`', implode('`, `', $names), $verb);
        }
        if ([] !== $extra) {
            return sprintf('`%s` d\'un sélecteur de `%s`', implode('`, `', $extra), $verb);
        }
        $categories = $target->strings('categories');
        if (1 !== count($categories) || !in_array($categories[0], ['card', 'don_card'], true)) {
            return sprintf('cible `%s` de `%s`', implode('`, `', $categories), $verb);
        }

        return self::quantity($target, $verb);
    }

    /**
     * The selector of an `add` from the trash or to the Life: a printed category and filters read off the field (the
     * hand or the trash, `CardFilters`), and a quantity.
     */
    private static function trashSelector(Node $target, string $verb): ?string
    {
        $extra = array_values(array_diff($target->filled(), [...self::SELECTOR, 'filters']));
        if ([] !== $extra) {
            return sprintf('`%s` d\'un sélecteur de `%s`', implode('`, `', $extra), $verb);
        }
        $gap = CardFilters::categoryGap($target->strings('categories'));
        foreach ($target->nodes('filters') as $filter) {
            $gap ??= CardFilters::gap($filter, ZoneKind::Trash);
        }

        return null === $gap ? self::quantity($target, $verb) : sprintf('%s sur `%s`', $gap, $verb);
    }

    private static function quantity(Node $target, string $verb): ?string
    {
        $quantity = $target->node('quantity');
        if (null === $quantity) {
            return sprintf('quantité absente sur `%s`', $verb);
        }
        $kind = $quantity->string('quantity');
        $plain = [] === array_diff($quantity->filled(), ['quantity', 'value', 'resolved', 'source']);
        if (!in_array($kind, ['exactly_n', 'up_to_n'], true) || null === $quantity->int('value') || !$plain) {
            return sprintf('quantité `%s` sur `%s`', $kind ?? '?', $verb);
        }

        return null;
    }
}
