<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Effect\Condition\NotedAtDeparture;

/**
 * **808.1.d.3 — les deux conditions de Deathknell qu'une NOTE de départ sait trancher** (task-165),
 * ou `null` : le compilateur garde alors `conditional:look_back` (`RiftboundEffectCompiler`
 * `#look-back`).
 *
 * | Ce que la grammaire écrit | Ce qu'il lit |
 * |---|---|
 * | `existence` niée de `each` unité `friendly` dont l'`excludes` est `self`, sans zone | la solitude notée (740.2.a) |
 * | la même `existence`, NON niée (« *If I didn't die alone* », task-184) | la compagnie notée (740.2.a) |
 * | `named: is_mighty` de `self` | la Might notée (707, 708) |
 *
 * Toutes deux parlent de la SOURCE — l'objet mort. Toute autre forme reste refusée par le nom du
 * look-back : une condition sur un objet que la note ne décrit pas ne se relit nulle part.
 */
final class DepartureNoteConditionShape
{
    private const EMPTY_FIELDS = ['tags', 'lacksTags', 'namedConditions', 'lacksNamedConditions', 'hasKeywordIds', 'statComparisons'];

    /** @param array<string, mixed> $condition */
    public static function read(array $condition): ?NotedAtDeparture
    {
        if (self::isAloneOfSelf($condition, true)) {
            return NotedAtDeparture::alone();
        }

        if (self::isAloneOfSelf($condition, false)) {
            return NotedAtDeparture::accompanied();
        }

        $of = is_array($condition['of'] ?? null) ? $condition['of'] : [];

        if (($condition['kind'] ?? null) === 'named'
            && ($condition['conditionId'] ?? null) === MightBoundShape::MIGHTY
            && (($of['reference'] ?? [])['role'] ?? null) === 'self'
        ) {
            return NotedAtDeparture::mighty();
        }

        return null;
    }

    /** @param array<string, mixed> $condition */
    private static function isAloneOfSelf(array $condition, bool $negated): bool
    {
        $target = is_array($condition['target'] ?? null) ? $condition['target'] : [];
        $filter = is_array($target['filter'] ?? null) ? $target['filter'] : [];

        if (($condition['kind'] ?? null) !== 'existence' || ($condition['negated'] ?? null) !== $negated
            || ($target['determiner'] ?? null) !== 'each' || ($target['zone'] ?? null) !== null
            || ($filter['cardTypeIds'] ?? null) !== ['unit'] || ($filter['controller'] ?? null) !== 'friendly'
            || (($filter['excludes'] ?? [])['role'] ?? null) !== 'self'
        ) {
            return false;
        }

        foreach (self::EMPTY_FIELDS as $field) {
            if (($filter[$field] ?? []) !== [] && ($filter[$field] ?? null) !== null) {
                return false;
            }
        }

        return true;
    }
}
