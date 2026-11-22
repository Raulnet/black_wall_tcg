<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Resolve;

use App\Plugin\OnePieceCardGame\Game\Battle\Battled;
use App\Plugin\OnePieceCardGame\Game\Card\Node;
use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\State\GameState;

/**
 * ADR 0306 — the leaf « If this Leader battles your opponent's Character during this turn »: a fact
 * ALREADY HAPPENED (`ConditionLeaf.past`, schema 1.9, read here for this leaf only), held when the card of the effect
 * battled one of the opponent's Characters this turn — what `Battle/Battled` keeps, by the FAQ's three cases.
 *
 * <a id="la-forme"></a>
 * Read in full, else a gap: the predicate `battles`, `past`, the duration `this_turn`; the subject the card of the
 * effect (`this`, a Leader or a Character, 8.4.4.3); the object the opponent's Characters, no filter, no number. Any
 * other form — another object, a filter on it, an event still to come — stays a gap that names it.
 */
#[Draft]
final class BattledCondition
{
    public const string PREDICATE = 'battles';

    private const array READ = ['id', 'resolved', 'source', 'subject', 'predicate', 'object', 'negated', 'duration',
        'past'];
    private const array SELECTOR = ['id', 'resolved', 'source', 'owner', 'categories'];

    public static function gap(Node $condition): ?Gap
    {
        $subject = $condition->node('subject');
        $object = $condition->node('object');
        $read = [] === array_diff($condition->filled(), self::READ)
            && true === ($condition->data['past'] ?? null) && 'this_turn' === $condition->string('duration')
            && null !== $subject && 'this' === $subject->string('owner')
            && 1 === count($subject->strings('categories'))
            && in_array($subject->strings('categories')[0], ['leader', 'character'], true)
            && [] === array_diff($subject->filled(), self::SELECTOR)
            && null !== $object && 'opponents' === $object->string('owner')
            && ['character'] === $object->strings('categories') && [] === array_diff($object->filled(), self::SELECTOR);

        return $read ? null : Gap::engine('condition « a combattu » hors de sa forme lue', $condition->id());
    }

    /** `$card`: the card of the effect — without it, nothing has battled. */
    public static function holds(GameState $state, int $seat, ?string $card): bool
    {
        return null !== $card && Battled::has($state, $seat, $card);
    }
}
