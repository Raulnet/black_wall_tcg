<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Resolve;

use App\Plugin\OnePieceCardGame\Entity\OnePieceCardCategory;
use App\Plugin\OnePieceCardGame\Game\Card\Node;
use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\State\CardInstance;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\ResolvingEffect;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;

/**
 * 4.10.1 — two « si » that read what the effect resolving has DONE, not the board: the card an earlier instruction
 * designated, and whether an earlier « you may » was done.
 *
 * <a id="la-carte-designee"></a>
 * **« If the revealed card has a cost of 4 or more »**, « If that card is a {X} type Character card with a cost of 4 or
 * less », « If that card's type includes "Whitebeard Pirates" », « If the trashed card has a cost of 6 or more » — the
 * subject an anaphora (`refersTo`) to the target of an earlier instruction of the same effect, which the resolution
 * keeps (`ResolvingEffect::$designated`): the card revealed from the top of a deck (`SearchForms#reveler-du-dessus`),
 * the card trashed from it, the card of a hand chosen and revealed. Three predicates: `has` a filter, `is` a printed
 * category and filters, `includes` a type (`type_including`, 2.4.3.1) — each judged by the one reading of the filters
 * (`CardFilters`), off the field, wherever the card is now and whoever owns it. The condition holds when every card
 * designated holds it, and at least one was; none designated (an empty deck, 1.3.2), it fails. **The chosen cost**
 * (« If the revealed card has the chosen cost », ADR 0327) is the number the player announced for an earlier `choose`
 * of a value (`ResolvingEffect::$chosen`), read as the filter's value.
 *
 * <a id="si-vous-le-faites"></a>
 * **« If you do, … »**, « If they do not, … » — the predicate `did` (`done()`): the instruction just before it, a
 * « you may » (or « Your opponent may »), was applied — answered « apply » and, when it designates, something was
 * designated — as many as it names when it names an exact number: a « you may trash 1 card from your hand » with an
 * empty hand did nothing, and an opponent who trashes the 2 cards of their hand for « may trash 3 cards » did not do it
 * (FAQ `qa_op17`: « since they won't be able fulfill the condition to trash 3 cards, you can still K.O. »). After an
 * instruction « up to N » with no « you may » (« Play up to 1 … . If you do, draw 1 card »), it was done when something
 * was designated. The negation is « if they do not ». It is read only as a leaf of the instruction's own condition,
 * never inside an `and` / `or`.
 */
#[Draft]
final readonly class DesignatedConditions
{
    public const string DID = 'did';
    private const array PREDICATES = ['has', 'is', IsConditions::INCLUDES];
    private const array SUBJECT = ['id', 'resolved', 'source', 'owner', 'categories', 'refersTo'];
    private const array OBJECT = ['id', 'resolved', 'source', 'owner', 'quantity', 'categories', 'filters'];

    public function __construct(private ?CardFilters $field = null)
    {
    }

    /** Whether the condition is a leaf on a card the effect designated ([plus haut](#la-carte-designee)). */
    public static function handles(Node $condition): bool
    {
        return null !== $condition->node('subject')?->string('refersTo')
            && in_array($condition->string('predicate'), self::PREDICATES, true);
    }

    /** [Si vous le faites](#si-vous-le-faites) — whether the condition is a `did` leaf. */
    public static function did(Node $condition): bool
    {
        return self::DID === $condition->string('predicate') && null === $condition->string('operator');
    }

    public function gap(Node $condition): ?Gap
    {
        $node = $condition->id();
        if (self::did($condition)) {
            return self::didGap($condition);
        }
        $subject = $condition->node('subject');
        $plain = null !== $subject && [] === array_diff($subject->filled(), self::SUBJECT)
            && in_array($subject->strings('categories'), [['card'], ['pronoun']], true);
        if (!$plain || null === $this->field) {
            return Gap::engine('sujet d\'une condition sur une carte désignée', $node);
        }
        $filters = $this->filters($condition);
        if (null === $filters) {
            return Gap::engine('objet d\'une condition sur une carte désignée', $node);
        }
        foreach ($filters as $filter) {
            $gap = isset($filter->data['value']['chosen']) ? null : CardFilters::gap($filter, ZoneKind::Deck);
            if (null !== $gap) {
                return Gap::engine(sprintf('%s d\'une condition sur une carte désignée', $gap), $node);
            }
        }

        return null;
    }

    /**
     * [La carte désignée](#la-carte-designee) — every card the subject designates holds the object, and one did.
     * `negated` is the caller's.
     */
    public function holds(GameState $state, Node $condition): bool
    {
        $current = $state->resolution->current;
        $referent = (string) $condition->node('subject')?->string('refersTo');
        $ids = null === $current ? [] : ($current->designated[$referent] ?? []);
        $field = $this->field ?? throw new \LogicException('A designated card is read by a field reader.');
        $category = self::category($condition);
        $filters = array_map(
            static fn (Node $filter): Node => self::chosen($filter, $current),
            $this->filters($condition) ?? [],
        );
        foreach ($ids as $id) {
            [$card, $seat] = self::located($state, $id);
            $printed = null === $card ? null : $field->category($card);
            if (null === $card || (null !== $category && $category !== $printed)
                || !$field->hold($state, $seat, $card, $filters)) {
                return false;
            }
        }

        return [] !== $ids;
    }

    /**
     * [Si vous le faites](#si-vous-le-faites) — the « you may » before was applied and, designating, designated
     * something.
     */
    public static function done(ResolvingEffect $current, ?Node $previous): bool
    {
        $optional = true === ($previous?->data['optional'] ?? false)
            || true === ($previous?->data['actorOptional'] ?? false);
        if (null === $previous || ($optional && true !== ($current->decisions[(string) $previous->id()] ?? null))) {
            return false;
        }
        $designated = count($current->designated[Verbs::selector($previous)] ?? []);
        $quantity = $previous->node('target')?->node('quantity');
        $exactly = 'exactly_n' === $quantity?->string('quantity') ? (int) $quantity->int('value') : null;

        return null === $quantity || (null === $exactly ? $designated > 0 : $designated === $exactly);
    }

    /** The structure of a `did`: no object, its subject the player of the effect or an anaphora. */
    private static function didGap(Node $condition): ?Gap
    {
        $subject = $condition->node('subject');
        $read = [] === array_diff($condition->filled(), ['id', 'resolved', 'source', 'subject', 'predicate', 'negated'])
            && (['self_player'] === $subject?->strings('categories') || null !== $subject?->string('refersTo'));

        return $read ? null : Gap::engine('condition `did` dont la forme n\'est pas lue', $condition->id());
    }

    /**
     * The filters the object asks: one filter (`has`, `includes`), or the filters of a selector (`is`) — null for an
     * object of another form.
     *
     * @return list<Node>|null
     */
    private function filters(Node $condition): ?array
    {
        $object = $condition->node('object');
        if (null === $object) {
            return null;
        }
        if (null !== $object->string('filter')) {
            return 'is' === $condition->string('predicate') ? null : [$object];
        }
        $plain = 'is' === $condition->string('predicate') && [] === array_diff($object->filled(), self::OBJECT)
            && null === $object->node('quantity') && in_array($object->string('owner'), [null, 'indefinite'], true)
            && ([] === $object->strings('categories')
                || null === CardFilters::categoryGap($object->strings('categories')));

        return $plain ? $object->nodes('filters') : null;
    }

    /** The printed category an `is` asks (`CardFilters::PRINTED`), or null for any. */
    private static function category(Node $condition): ?OnePieceCardCategory
    {
        $categories = $condition->node('object')?->strings('categories') ?? [];

        return CardFilters::PRINTED[$categories[0] ?? 'card'] ?? null;
    }

    /** The filter, its value the number announced when it is « the chosen » one (ADR 0327). */
    private static function chosen(Node $filter, ?ResolvingEffect $current): Node
    {
        $of = $filter->data['value']['chosen'] ?? null;
        if (!is_string($of)) {
            return $filter;
        }
        $value = $current?->chosen[$of] ?? throw new \LogicException(sprintf('No value was chosen for %s.', $of));

        return new Node(['value' => $value] + $filter->data);
    }

    /** @return array{0: ?CardInstance, 1: int} the card wherever it is, and the seat that owns it */
    private static function located(GameState $state, string $id): array
    {
        foreach ($state->seats as $side) {
            $card = $side->cardsById()[$id] ?? null;
            if (null !== $card) {
                return [$card, $side->seat];
            }
        }

        return [null, 0];
    }
}
