<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Resolve;

use App\Plugin\OnePieceCardGame\Game\Card\Node;
use App\Plugin\OnePieceCardGame\Game\Card\PrintedCards;
use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;

/**
 * 4.10.1 — the two leaves with the predicate `is` that this engine evaluates (`Conditions` asks here):
 *
 * <a id="existence"></a>
 * - **existence** — « If there is a Character with a cost of 12 or more »: no object, the subject an `indefinite`
 *   selector of `character` with filters. « S'il y a » designates THE FIELD (3.1.2.1), and with no owner, both seats'
 *   (`document/engine/decks.md`, question 6 for the AST): the condition holds when one Character of either Character
 *   area satisfies every filter (`FieldFilters`, the cost read CURRENT — the permanent effects included). Read only
 *   when a field reader is given: the reader of the permanents themselves has none, so that a permanent whose
 *   condition reads a cost never takes part in computing a cost;
 * - **the Leader's name** — « If your Leader is [Nico Robin] »: the subject `your` `leader`, the object a `name`
 *   filter alone; the name is the English one the corpus prints (2.1.2, ADR 0208).
 *
 * Any other `is` stays a gap, named as before (`condition d'existence (`is` sans objet)`, `condition `is``).
 */
#[Draft]
final readonly class IsConditions
{
    public function __construct(private PrintedCards $cards, private ?FieldFilters $field = null)
    {
    }

    public function gap(Node $condition): ?Gap
    {
        $node = $condition->id();
        if (null === $condition->node('object')) {
            return null === $this->field || null !== self::existenceGap($condition->node('subject'))
                ? Gap::engine('condition d\'existence (`is` sans objet)', $node)
                : null;
        }

        return null === self::wantedName($condition) ? Gap::engine('condition `is`', $node) : null;
    }

    public function holds(GameState $state, int $seat, Node $condition): bool
    {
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

        return null !== $leader && $this->cards->card($leader->cardNumber)->name === self::wantedName($condition);
    }

    private static function existenceGap(?Node $subject): ?string
    {
        if (null === $subject || 'indefinite' !== $subject->string('owner')
            || ['character'] !== $subject->strings('categories')
            || [] !== array_diff($subject->filled(), ['id', 'resolved', 'source', 'owner', 'categories', 'filters'])) {
            return 'sujet';
        }
        foreach ($subject->nodes('filters') as $filter) {
            if (null !== FieldFilters::gap($filter)) {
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
            || null !== FieldFilters::gap($filters[0]) || true === ($filters[0]->data['negated'] ?? false)) {
            return null;
        }

        return $filters[0]->node('value')?->string('text');
    }
}
