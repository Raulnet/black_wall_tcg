<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

/**
 * **142.4.c — « *Any amount of your damage is enough to kill enemy units* »** (`Elder Dragon`, task-193).
 *
 * ```
 * 142.4.b. Lethal Damage for a Unit is a non-zero amount greater than or equal to that Unit's Might.
 * 142.4.c. Some effects may alter this amount. These effects will refer to the amount of damage needed
 *          to kill a unit. Example: Elder Dragon's passive ability reads "Any amount of your damage is
 *          enough to kill enemy units." This alters the Lethal Damage value for enemy units that have
 *          damage marked by you.
 * ```
 *
 * Une passive (363) qui ne pose AUCUN effet : elle redéfinit le létal tant que sa source est sur le Board,
 * pour les dégâts que son CONTRÔLEUR a marqués sur une unité ENNEMIE. Le compilateur la lit pour la laisser
 * passer, {@see RiftboundPrintedCharacteristics} pour la relire à chaque question (`UnitMight`
 * `#tout-degat-suffit`) — le MÊME lecteur, donc une forme qui compile est une forme appliquée. Une seule
 * forme est lue : la source « *your* », la population « *enemy units* » sans autre filtre ; toute autre
 * garde le refus `static:lethal_damage_override`.
 */
final class LethalDamageOverrideShape
{
    private const PREFIX = 'static:lethal_damage_override';

    /** @param array<string, mixed> $ability */
    public static function isLethalDamageOverride(array $ability): bool
    {
        return ($ability['kind'] ?? null) === 'static'
            && is_array($ability['modifier'] ?? null)
            && ($ability['modifier']['kind'] ?? null) === 'lethal_damage_override';
    }

    /**
     * @param array<string, mixed> $ability
     *
     * @throws EffectNotCompilable
     */
    public static function assertReadable(array $ability): void
    {
        $modifier = is_array($ability['modifier'] ?? null) ? $ability['modifier'] : [];
        $affecting = is_array($modifier['affecting'] ?? null) ? $modifier['affecting'] : [];
        $filter = is_array($affecting['filter'] ?? null) ? $affecting['filter'] : [];

        if (($ability['condition'] ?? null) !== null || ($modifier['sourceController'] ?? null) !== 'friendly'
            || ($affecting['determiner'] ?? null) !== 'each' || ($affecting['reference'] ?? null) !== null
            || ($affecting['zone'] ?? null) !== null
        ) {
            throw new EffectNotCompilable(EffectCompilationRefusal::UnsupportedAbility, self::PREFIX);
        }

        foreach ($filter as $field => $value) {
            $expected = match ($field) {
                'cardTypeIds' => ['unit'],
                'controller' => 'enemy',
                default => null,
            };

            if ($value !== $expected && $value !== [] && $value !== null) {
                throw new EffectNotCompilable(EffectCompilationRefusal::UnsupportedAbility, self::PREFIX . ':' . $field);
            }
        }

        if (($filter['controller'] ?? null) !== 'enemy') {
            throw new EffectNotCompilable(EffectCompilationRefusal::UnsupportedAbility, self::PREFIX . ':controller');
        }
    }
}
