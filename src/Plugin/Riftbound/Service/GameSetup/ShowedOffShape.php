<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Effect\Condition\ShowedOff;

/**
 * **« *If you showed off [a X]* »** (832.1.c.1, task-224) — le lecteur UNIQUE de la condition `showed_off`, pour les
 * trois sites qui lisent déjà `paid_additional_cost` : la branche d'un effet (`RiftboundEffectCompiler::predicate()`),
 * le montant d'un « *… instead* » ({@see ConditionalAmountShape}) et la condition relevée d'une déclenchée de pose
 * ({@see TriggerConditionShape}, {@see TriggerEventConditionShape} `#lobjet-montre`).
 *
 * Le filtre que l'`of` porte se lit en TYPES et en rien d'autre (« *a unit* », « *a card* », la forme nue) : c'est
 * ce que la note garde de l'objet (`ShownOffNote` `#ce-qui-se-note`). Un filtre plus riche n'a aucun occupant et
 * garde un refus par son nom (`named:showed_off:filter`).
 */
final class ShowedOffShape
{
    public const CONDITION_ID = 'showed_off';

    /** @param array<string, mixed>|null $condition */
    public static function reads(?array $condition): bool
    {
        return is_array($condition) && ($condition['kind'] ?? null) === 'named'
            && ($condition['conditionId'] ?? null) === self::CONDITION_ID;
    }

    /**
     * @param array<string, mixed> $condition
     *
     * @throws UnreadableExistence
     */
    public static function read(array $condition): ShowedOff
    {
        $of = is_array($condition['of'] ?? null) ? $condition['of'] : [];
        $filter = is_array($of['filter'] ?? null) ? $of['filter'] : [];
        $types = $filter['cardTypeIds'] ?? [];

        foreach ($filter as $field => $value) {
            if ($field !== 'cardTypeIds' && $value !== null && $value !== []) {
                throw new UnreadableExistence('named:showed_off:filter');
            }
        }

        if (!is_array($types) || array_filter($types, is_string(...)) !== $types || ($of['reference'] ?? null) !== null) {
            throw new UnreadableExistence('named:showed_off:filter');
        }

        return new ShowedOff(array_values($types));
    }
}
