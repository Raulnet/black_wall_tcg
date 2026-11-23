<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Effect;

use App\Plugin\OnePieceCardGame\Game\Card\Node;
use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\Resolve\CardFilters;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;

/**
 * 8.1.3.3, ADR 0297 — a permanent that modifies a GROUP of cards of the field: « All of your {Navy} type Characters
 * gain +1000 power », « Give all of your opponent's Characters −1 cost », « Your [Blugori] gains [Blocker] ». A
 * permanent is read at every instant (ADR 0297 keeps the fixing of its cards to an effect with a duration resolved
 * once): its group is the cards that answer its description NOW, judged at each read by `Resolve/CardFilters`, the one
 * reading of a filter.
 *
 * <a id="le-groupe"></a>
 * **The group read** — a selector with:
 * - a side, `your` or `opponents`, relative to the card that carries the permanent — or none, both seats' (« all
 *   Characters with a cost of 3 or 4 cannot attack »), where its reader says so (`$bothSides`);
 * - `all` (printed or implicit, « your {Dressrosa} type Characters »), or a NAME alone with no category (« your
 *   [Edward.Newgate] », ADR 0256: on the field, of any category);
 * - categories among `character`, `leader`, `leader_or_character`, `stage`, `card` (the Leader, Character and Stage
 *   areas, 3.1.2);
 * - filters `CardFilters` judges on the field, `other_than` with no value against the carrier (« other than this
 *   Character »); never a `power` filter.
 *
 * <a id="sans-boucle"></a>
 * **No reading loops**: a filter on a DERIVED number (`cost`, `base_cost`, `base_power` — `current`) is judged by a
 * reader of the layer below (`Effect/Readers`), whose permanents hold every read but those; and such a group never
 * modifies a cost (`PermanentReading`). The layer below then gives the same costs and bases, and a `power` filter,
 * which the power it modifies would read, is not read at all.
 */
#[Draft]
final class PermanentGroups
{
    /** The filters on a derived number, judged by the layer below ([sans boucle](#sans-boucle)). */
    public const array CURRENT = ['cost', 'base_cost', 'base_power'];
    /** [Le groupe](#le-groupe) — no side named, both seats', where its reader allows it. */
    public const string BOTH = 'both';

    private const array FIELDS = ['id', 'resolved', 'source', 'quantity', 'owner', 'categories', 'filters'];
    private const array ZONES = [
        'character' => [ZoneKind::Character],
        'leader' => [ZoneKind::Leader],
        'leader_or_character' => [ZoneKind::Leader, ZoneKind::Character],
        'stage' => [ZoneKind::Stage],
        'card' => [ZoneKind::Leader, ZoneKind::Character, ZoneKind::Stage],
    ];

    /**
     * The group `$target` describes ([le groupe](#le-groupe)), or null when it is not one: its side, its zones, its
     * filters, and whether one of them reads a derived number.
     *
     * @return array{side: string, zones: list<ZoneKind>, filters: list<Node>, current: bool}|null
     */
    public static function of(?Node $target, bool $bothSides = false): ?array
    {
        $owner = $target?->string('owner') ?? ($bothSides ? self::BOTH : null);
        if (null === $target || [] !== array_diff($target->filled(), self::FIELDS)
            || !in_array($owner, ['your', 'opponents', self::BOTH], true)) {
            return null;
        }
        $quantity = $target->node('quantity');
        $categories = $target->strings('categories');
        $all = null !== $quantity && 'all' === $quantity->string('quantity')
            && [] === array_diff($quantity->filled(), ['quantity', 'implicit', 'source']);
        $named = null === $quantity && [] === $categories && CardFilters::nameOnly($target);
        if (!$all && !$named) {
            return null;
        }
        $zones = [];
        foreach ($named ? ['card'] : $categories as $category) {
            foreach (self::ZONES[$category] ?? [] as $zone) {
                $zones[$zone->value] = $zone;
            }
        }
        $current = false;
        foreach ($target->nodes('filters') as $filter) {
            $names = self::names($filter);
            if (null !== CardFilters::gap($filter, null, true) || in_array('power', $names, true)) {
                return null;
            }
            $current = $current || [] !== array_intersect($names, self::CURRENT);
        }
        $unknown = array_diff($named ? [] : $categories, array_keys(self::ZONES));

        return [] === $zones || [] !== $unknown ? null
            : ['side' => $owner, 'zones' => array_values($zones), 'filters' => $target->nodes('filters'),
                'current' => $current];
    }

    /** @return list<string> the filter's name, or those of its alternatives (`FilterAny`) */
    private static function names(Node $filter): array
    {
        if (isset($filter->data['any'])) {
            return array_merge(...array_map(self::names(...), $filter->nodes('any')));
        }

        return [(string) $filter->string('filter')];
    }
}
