<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Play\ActivationRestriction;

/**
 * <a id="toutes-mes-capacites"></a>
 * **377.2.b — « *Use my abilities only while I'm at a battlefield* »** (`Renata Glasc, Mastermind`,
 * task-167) : la condition d'USAGE de la 377.2.b écrite UNE fois pour TOUTES les capacités activées
 * de la carte.
 *
 * ```
 * 377.2.b. If an Activated Ability has a condition on "using" or "playing" it, that condition must be
 *          true in order to activate the ability in question. Example: Ultrasoft Poro reads "[E]: …
 *          Use this ability only while I'm at a battlefield." …
 * ```
 *
 * La grammaire la range en passive (`static`, `restrict_permission: activate_my_abilities`, durée
 * `while_condition: is_at_battlefield` sur la source). Ce n'est pas une passive : aucune couche de
 * la 479 ne la porte, elle ne retire aucun droit à un joueur ; elle borne le GESTE d'activer, comme
 * la borne de queue d'une seule capacité (`RiftboundEffectCompiler` `#la-borne-en-queue-deffet`).
 * Elle se lit donc en {@see ActivationRestriction::AtABattlefield}, posée sur chaque capacité
 * activée de la carte par `RiftboundEffectCompiler::activations()`, relue à l'offre et doublée à
 * l'exécution comme les autres conditions d'usage.
 *
 * **Une seule forme est lue** — la source, le lieu « *at a battlefield* », sans autre condition.
 * Toute autre forme reste une passive et garde le refus que `PassiveAbility` lui donne.
 */
final class UseMyAbilitiesShape
{
    private const PERMISSION = 'activate_my_abilities';

    /**
     * @param array<string, mixed> $ability
     */
    public static function isUseRestriction(array $ability): bool
    {
        if (($ability['kind'] ?? null) !== 'static' || ($ability['condition'] ?? null) !== null) {
            return false;
        }

        $modifier = is_array($ability['modifier'] ?? null) ? $ability['modifier'] : [];
        $target = is_array($modifier['target'] ?? null) ? $modifier['target'] : [];
        $duration = is_array($modifier['duration'] ?? null) ? $modifier['duration'] : [];
        $condition = is_array($duration['condition'] ?? null) ? $duration['condition'] : [];
        $of = is_array($condition['of'] ?? null) ? $condition['of'] : [];

        return ($modifier['kind'] ?? null) === 'modifier'
            && ($modifier['operation'] ?? null) === 'restrict_permission'
            && ($modifier['permissionId'] ?? null) === self::PERMISSION
            && self::isSelf($target)
            && ($duration['kind'] ?? null) === 'while_condition'
            && ($condition['kind'] ?? null) === 'named'
            && ($condition['conditionId'] ?? null) === 'is_at_battlefield'
            && self::isSelf($of);
    }

    /**
     * La condition d'usage que la carte pose sur toutes ses capacités activées, ou `null`.
     *
     * @param array<mixed> $abilities
     */
    public static function restrictionIn(array $abilities): ?ActivationRestriction
    {
        foreach ($abilities as $ability) {
            if (is_array($ability) && self::isUseRestriction($ability)) {
                return ActivationRestriction::AtABattlefield;
            }
        }

        return null;
    }

    /**
     * @param array<string, mixed> $target
     */
    private static function isSelf(array $target): bool
    {
        $reference = is_array($target['reference'] ?? null) ? $target['reference'] : [];

        return ($target['determiner'] ?? null) === 'self' && ($reference['role'] ?? null) === 'self';
    }
}
