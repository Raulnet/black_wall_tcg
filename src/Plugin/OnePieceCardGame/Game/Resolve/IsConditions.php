<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Resolve;

use App\Plugin\OnePieceCardGame\Game\Card\Node;
use App\Plugin\OnePieceCardGame\Game\Card\PrintedCards;
use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;

/**
 * 4.10.1 — the leaves with the predicate `is` that this engine evaluates (`Conditions` asks here):
 *
 * <a id="existence"></a>
 * - **existence** — « If there is a Character with a cost of 12 or more »: no object, the subject an `indefinite`
 *   selector of `character` with filters. « S'il y a » designates THE FIELD (3.1.2.1), and with no owner, both seats'
 *   (`document/engine/decks.md`, question 6 for the AST): the condition holds when one Character of either Character
 *   area satisfies every filter (`CardFilters`, the cost read CURRENT — the permanent effects included). Read only
 *   when a field reader is given: the reader of the permanents themselves has none, so that a permanent whose
 *   condition reads a cost never takes part in computing a cost;
 * - **the Leader's name** — « If your Leader is [Nico Robin] »: the subject `your` `leader`, the object a `name`
 *   filter alone; the name is the English one the corpus prints (2.1.2, ADR 0208);
 * - <a id="filtre-du-leader"></a>**a filter on the Leader** — « If your Leader is multicolored » (2.3.6, 2.3.5): the
 *   subject `your` `leader`, the object ONE filter (schema 1.7), judged on the Leader by the one reading of filters
 *   (`CardFilters`: two printed colours or more); read only when a field reader is given;
 * - <a id="jouee-ce-tour"></a>**« If this Character was played on this turn »** — the subject `this` `character`, the
 *   object the filter `past_event` of the verb `play`, `this_turn`. A Character card is « played » when it is placed
 *   in the Character area (3.7.3), and the card keeps the turn it entered its area (`CardInstance::$arrivedOnTurn`,
 *   which 3.7.4 reads): the card of the effect is in its player's Character area and arrived there this turn. A card
 *   that left the area and came back is a new card (3.1.6), arrived again. The reader passes the card of the effect;
 *   one that does not know it reads the leaf as not holding.
 *
 * <a id="les-seuls"></a>
 * **« If the only Characters on your field are {Impel Down} type Characters »** — the subject `all` `character` of
 * `your` field, the object `character` with filters: AT LEAST ONE Character in the player's Character area (2.2.4.1),
 * and EVERY one satisfies the filters (`CardFilters`; `{Impel Down}` is the filter `type`, 2.4). With no Character
 * at all, nothing fills the condition: it FAILS (ADR 0262, « null == false »). Read only when a field reader is given.
 *
 * <a id="inclut"></a>
 * **« If your Leader's type includes "Whitebeard Pirates" »**, « If your Leader's colors include blue » — the predicate
 * `includes` (schema 1.9) on the same form as [a filter on the Leader](#filtre-du-leader): the subject `your` `leader`,
 * the object ONE filter (`type_including`, 2.4.3.1; `color`, 2.3), judged on the Leader by the one reading of filters.
 * « Inclut » says what the filter already says — a type CONTAINING the text, a colour AMONG the Leader's —, so the
 * leaf is that filter's, and any other `includes` stays a gap (`condition `includes``).
 *
 * - **a list of filters on the Leader** ([plus bas](#filtres-du-leader)) and **a filter on the card of the effect**
 *   (« If this Character is rested », [plus bas](#filtre-de-cette-carte)), read only when a field reader is given.
 *
 * Any other `is` stays a gap, named as before (`condition d'existence (`is` sans objet)`, `condition `is``).
 */
#[Draft]
final readonly class IsConditions
{
    public const string INCLUDES = 'includes';

    public function __construct(private PrintedCards $cards, private ?CardFilters $field = null)
    {
    }

    /** [Inclut](#inclut) — the gap of a leaf `includes`, or null when it is a filter on the Leader read in full. */
    public function includesGap(Node $condition): ?Gap
    {
        $node = $condition->id();
        if (null === self::leaderFilter($condition)) {
            return Gap::engine('condition `includes`', $node);
        }

        return null === $this->field ? Gap::engine('condition `includes` d\'un filtre sur le Leader', $node) : null;
    }

    public function gap(Node $condition): ?Gap
    {
        $node = $condition->id();
        if (null === $condition->node('object')) {
            return null === $this->field || null !== self::existenceGap($condition->node('subject'))
                ? Gap::engine('condition d\'existence (`is` sans objet)', $node)
                : null;
        }

        if (self::only($condition)) {
            return null === $this->field ? Gap::engine('condition `is` « the only Characters … »', $node) : null;
        }
        if (self::playedThisTurn($condition)) {
            return null;
        }
        if (null !== self::wantedName($condition)) {
            return null;
        }
        if (null !== self::leaderFilters($condition)) {
            return null === $this->field ? Gap::engine('condition `is` d\'un filtre sur le Leader', $node) : null;
        }
        if (null !== self::ownFilter($condition)) {
            return null === $this->field ? Gap::engine('condition `is` d\'un filtre sur cette carte', $node) : null;
        }

        return Gap::engine('condition `is`', $node);
    }

    /** Whether the leaf is « the only Characters on your field are <filtered Characters> », read in full. */
    private static function only(Node $condition): bool
    {
        $subject = $condition->node('subject');
        $object = $condition->node('object');
        $zone = $subject?->node('zone');
        if (null === $subject || null === $object || null === $zone) {
            return false;
        }
        $read = ['id', 'resolved', 'source', 'categories'];
        $plain = [] === array_diff($subject->filled(), [...$read, 'quantity', 'zone'])
            && [] === array_diff($object->filled(), [...$read, 'filters']);
        $filters = $object->nodes('filters');
        $judged = [] !== $filters && [] === array_filter(
            $filters,
            static fn (Node $filter): bool => null !== CardFilters::gap($filter),
        );

        return $plain && $judged && 'all' === $subject->node('quantity')?->string('quantity')
            && ['character'] === $subject->strings('categories') && ['character'] === $object->strings('categories')
            && 'field' === $zone->string('zone') && 'your' === $zone->string('owner');
    }

    /** `$card`: the card of the effect, which « this Character was played on this turn » reads. */
    public function holds(GameState $state, int $seat, Node $condition, ?string $card = null): bool
    {
        if (self::playedThisTurn($condition)) {
            foreach ($state->seat($seat)->zone(ZoneKind::Character)->cards as $here) {
                if ($here->id === $card) {
                    return $here->arrivedOnTurn === $state->turn;
                }
            }

            return false;
        }
        if (self::only($condition)) {
            return $this->onlyHolds($state, $seat, $condition);
        }
        $subject = $condition->node('subject');
        if (null === $condition->node('object') && null !== $subject && null !== $this->field) {
            foreach ($state->seats as $side) {
                foreach ($side->zone(ZoneKind::Character)->cards as $card) {
                    if ($this->field->hold($state, $side->seat, $card, $subject->nodes('filters'))) {
                        return true;
                    }
                }
            }

            return false;
        }
        $leader = $state->seat($seat)->zone(ZoneKind::Leader)->cards[0] ?? null;
        $name = self::wantedName($condition);
        if (null !== $name) {
            return null !== $leader && $this->cards->card($leader->cardNumber)->name === $name;
        }
        $own = self::ownFilter($condition);
        if (null !== $own) {
            return $this->ownHolds($state, $seat, $own, $card);
        }
        $filters = self::leaderFilters($condition) ?? [];

        return null !== $leader && null !== $this->field && $this->field->hold($state, $seat, $leader, $filters);
    }

    /** [Les seuls](#les-seuls) — at least one Character of `$seat`, and every one of them filtered so (ADR 0262). */
    private function onlyHolds(GameState $state, int $seat, Node $condition): bool
    {
        $characters = $state->seat($seat)->zone(ZoneKind::Character)->cards;
        $filters = $condition->node('object')?->nodes('filters') ?? [];
        foreach ($characters as $card) {
            if (null === $this->field || !$this->field->hold($state, $seat, $card, $filters)) {
                return false;
            }
        }

        return [] !== $characters;
    }

    /** Whether the leaf is « this Character was played on this turn » ([plus haut](#jouee-ce-tour)), read in full. */
    /**
     * « If your Leader is multicolored » (2.3.6, schema 1.7): the subject `your` `leader` alone, the object ONE filter
     * that `CardFilters` judges on the field — the filter itself, read on the Leader by the one reading of filters.
     */
    private static function leaderFilter(Node $condition): ?Node
    {
        $subject = $condition->node('subject');
        $object = $condition->node('object');
        $plain = [] === array_diff($subject?->filled() ?? [], ['id', 'resolved', 'source', 'owner', 'categories']);

        return null !== $object && null !== $object->string('filter') && $plain
            && 'your' === $subject?->string('owner') && ['leader'] === $subject->strings('categories')
            && null === CardFilters::gap($object) ? $object : null;
    }

    /**
     * <a id="filtres-du-leader"></a>
     * [A filter on the Leader](#filtre-du-leader), or a LIST of them — « If your Leader is [Sabo], [Portgas.D.Ace] or
     * [Monkey.D.Luffy] », « If your Leader is [Boa Hancock] or multicolored »: the object's `filters`, each judged on
     * the Leader by the one reading of filters (`CardFilters`: a name of a list, an alternative `any`), all of them
     * holding. The filters, or null when the leaf is not that form.
     *
     * @return list<Node>|null
     */
    private static function leaderFilters(Node $condition): ?array
    {
        $filter = self::leaderFilter($condition);
        if (null !== $filter) {
            return [$filter];
        }
        $subject = $condition->node('subject');
        $object = $condition->node('object');
        $filters = $object?->nodes('filters') ?? [];
        $plain = [] === array_diff($subject?->filled() ?? [], ['id', 'resolved', 'source', 'owner', 'categories'])
            && [] === array_diff($object?->filled() ?? [], ['id', 'resolved', 'source', 'filters']);
        $judged = [] === array_filter($filters, static fn (Node $one): bool => null !== CardFilters::gap($one));

        return $plain && [] !== $filters && $judged && 'your' === $subject?->string('owner')
            && ['leader'] === $subject->strings('categories') ? $filters : null;
    }

    /**
     * <a id="filtre-de-cette-carte"></a>
     * **« If this Character is rested »**, « If this Character is active » — the subject `this` (a Character, a Leader
     * or a Stage), the object ONE filter judged on the card of the effect by the one reading of filters (`CardFilters`,
     * 4.4.1 for an orientation), on the field: a card of the effect that is not in its player's Leader, Character or
     * Stage area satisfies nothing. The reader passes the card of the effect; one that does not know it reads the leaf
     * as not holding — like [« played this turn »](#jouee-ce-tour). The filter, or null when the leaf is not that form.
     */
    private static function ownFilter(Node $condition): ?Node
    {
        $subject = $condition->node('subject');
        $object = $condition->node('object');
        $categories = $subject?->strings('categories') ?? [];
        $plain = [] === array_diff($subject?->filled() ?? [], ['id', 'resolved', 'source', 'owner', 'categories']);

        return null !== $object && null !== $object->string('filter') && $plain && 'this' === $subject?->string('owner')
            && 1 === count($categories) && in_array($categories[0], ['character', 'leader', 'stage'], true)
            && null === CardFilters::gap($object, null, true) ? $object : null;
    }

    /** [Above](#filtre-de-cette-carte) — the card of the effect stands on `$seat`'s field and satisfies `$filter`. */
    private function ownHolds(GameState $state, int $seat, Node $filter, ?string $card): bool
    {
        foreach ([ZoneKind::Leader, ZoneKind::Character, ZoneKind::Stage] as $zone) {
            foreach ($state->seat($seat)->zone($zone)->cards as $here) {
                if ($here->id === $card) {
                    return null !== $this->field && $this->field->hold($state, $seat, $here, [$filter], $card);
                }
            }
        }

        return false;
    }

    private static function playedThisTurn(Node $condition): bool
    {
        $subject = $condition->node('subject');
        $object = $condition->node('object');
        $value = $object?->node('value');

        return null !== $subject && 'this' === $subject->string('owner')
            && ['character'] === $subject->strings('categories')
            && [] === array_diff($subject->filled(), ['id', 'resolved', 'source', 'owner', 'categories'])
            && 'past_event' === $object?->string('filter') && true !== ($object->data['negated'] ?? false)
            && [] === array_diff($object->filled(), ['filter', 'value', 'resolved', 'source'])
            && 'play' === $value?->string('verb') && 'this_turn' === $value->string('duration')
            && [] === array_diff($value->filled(), ['verb', 'duration']);
    }

    private static function existenceGap(?Node $subject): ?string
    {
        if (null === $subject || 'indefinite' !== $subject->string('owner')
            || ['character'] !== $subject->strings('categories')
            || [] !== array_diff($subject->filled(), ['id', 'resolved', 'source', 'owner', 'categories', 'filters'])) {
            return 'sujet';
        }
        foreach ($subject->nodes('filters') as $filter) {
            if (null !== CardFilters::gap($filter)) {
                return 'filtre';
            }
        }

        return null;
    }

    /** The English name « your Leader is [X] » asks for, or null when the leaf is not of that form. */
    private static function wantedName(Node $condition): ?string
    {
        $subject = $condition->node('subject');
        $object = $condition->node('object');
        $filters = $object?->nodes('filters') ?? [];
        $read = ['id', 'resolved', 'source', 'owner', 'categories'];
        $plainSubject = [] === array_diff($subject?->filled() ?? [], $read);
        $plainObject = [] === array_diff($object?->filled() ?? [], ['id', 'resolved', 'source', 'filters']);
        if ('your' !== $subject?->string('owner') || ['leader'] !== $subject->strings('categories') || !$plainSubject
            || !$plainObject || 1 !== count($filters) || 'name' !== $filters[0]->string('filter')
            || null !== CardFilters::gap($filters[0]) || true === ($filters[0]->data['negated'] ?? false)) {
            return null;
        }

        return $filters[0]->node('value')?->string('text');
    }
}
