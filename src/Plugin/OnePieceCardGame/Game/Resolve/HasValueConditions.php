<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Resolve;

use App\Plugin\OnePieceCardGame\Game\Card\Node;
use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\State\CardInstance;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;

/**
 * 4.10.1 — « If this Character has 7000 power or more », « If your opponent's Leader has 6000 power or more »: a
 * condition `has` whose subject is ONE card of the field — this Character (the card of the effect), or the Leader of
 * a side (`your`, `opponents`) — and whose object is a number filter (`power`, `cost`, `base_power`, `base_cost`),
 * read on that card NOW by the one reading of a filter (`CardFilters`: the current power, 2.6.3; the current cost).
 * The card no longer on the field satisfies nothing (1.3.2).
 */
#[Draft]
final class HasValueConditions
{
    private const array NUMBERS = ['power', 'cost', 'base_power', 'base_cost'];
    private const array SUBJECT = ['id', 'resolved', 'source', 'owner', 'categories'];

    /** Whether `$condition` is a `has` of a number filter on one card (`gap()` says whether it is read). */
    public static function handles(Node $condition): bool
    {
        return 'has' === $condition->string('predicate')
            && in_array($condition->node('object')?->string('filter'), self::NUMBERS, true);
    }

    /** What keeps it from being read, or null. */
    public static function gap(Node $condition): ?string
    {
        $subject = $condition->node('subject');
        $object = $condition->node('object');
        $one = null !== $subject && [] === array_diff($subject->filled(), self::SUBJECT)
            && in_array([$subject->string('owner'), $subject->strings('categories')], [
                ['this', ['character']], ['your', ['leader']], ['opponents', ['leader']],
            ], true);
        if (!$one) {
            return 'sujet d\'une condition « a »';
        }

        return null === $object ? 'condition « a » sans valeur' : CardFilters::gap($object);
    }

    /** Whether the card the subject names holds the filter now, `$card` being the card of the effect. */
    public static function holds(
        CardFilters $filters,
        GameState $state,
        int $seat,
        Node $condition,
        ?string $card,
    ): bool {
        $subject = $condition->node('subject');
        $object = $condition->node('object');
        $side = 'opponents' === $subject?->string('owner') ? 1 - $seat : $seat;
        $named = self::card($state, $side, 'this' === $subject?->string('owner') ? $card : null);

        return null !== $named && null !== $object && $filters->hold($state, $side, $named, [$object], $card);
    }

    /** `$id` among `$seat`'s Characters, or its Leader when `$id` is null. */
    private static function card(GameState $state, int $seat, ?string $id): ?CardInstance
    {
        $zone = $state->seat($seat)->zone(null === $id ? ZoneKind::Leader : ZoneKind::Character);
        foreach ($zone->cards as $candidate) {
            if (null === $id || $candidate->id === $id) {
                return $candidate;
            }
        }

        return null;
    }
}
