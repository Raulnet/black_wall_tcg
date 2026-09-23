<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Play\TargetController;
use App\Plugin\Riftbound\Game\Play\TargetRequirement;

/**
 * **477.2 — « *I have all [Exhaust] abilities of all friendly legends, units, and gear* »**
 * (`Heimerdinger, Inventor`, ogn-111-298) : la passive qui EMPRUNTE des capacités — task-149, ⚖️ n°7.
 *
 * ```
 * 477.2.a. This layer deals with non-Copy effects that grant, remove, or replace the abilities or
 *          rules text of Game Objects.
 * 363.     Passive Abilities are Abilities that apply as long as their source is on the board.
 * ```
 *
 * <a id="ce-quelle-rend"></a>
 * ## Ce qu'elle rend : la POPULATION des prêteurs, et rien d'autre
 *
 * Aucun accord n'est posé ni stocké : la liste des capacités empruntées se RELIT à chaque offre
 * ({@see RiftboundActivations} `#emprunter`), sur les objets amis du Board de l'instant — une
 * source qui part cesse de prêter sans qu'aucun chemin ait à retirer quoi que ce soit (363). Ce
 * que l'item emporte est la carte du TEXTE ({@see \App\Plugin\Riftbound\Game\Chain\ChainItem}
 * `#la-capacite-empruntee`, schéma 1.60).
 *
 * <a id="une-seule-forme"></a>
 * **Une seule forme est lue, celle du corpus** : sur SOI, sans condition, permanente, un filtre de
 * coût `exhaust` et une population « *each friendly* » de types — tout autre refuse par son nom
 * (`static:grant_ability_pool:{champ}`), zéro occupant chacun.
 */
final class BorrowedAbilitiesShape
{
    public const PREFIX = 'static:grant_ability_pool:';

    /** Les trois classifications que la 477.2 laisse prêter ici (107.4 — un Legend est un objet). */
    private const LENDERS = ['legend', 'unit', 'gear'];

    /** @param array<string, mixed> $ability */
    public static function isPool(array $ability): bool
    {
        return ($ability['kind'] ?? null) === 'static'
            && is_array($ability['modifier'] ?? null)
            && ($ability['modifier']['operation'] ?? null) === 'grant_ability_pool';
    }

    /**
     * La population des objets dont la source emprunte les capacités `[Exhaust]`.
     *
     * @param array<string, mixed> $ability
     *
     * @throws EffectNotCompilable
     */
    public static function lendersIn(array $ability): TargetRequirement
    {
        if (($ability['condition'] ?? null) !== null) {
            throw self::refuse('condition');
        }

        $modifier = is_array($ability['modifier'] ?? null) ? $ability['modifier'] : [];
        $target = is_array($modifier['target'] ?? null) ? $modifier['target'] : [];

        if (($target['determiner'] ?? null) !== 'self' || (($target['reference'] ?? [])['role'] ?? null) !== 'self') {
            throw self::refuse('target');
        }

        if ((($modifier['duration'] ?? [])['kind'] ?? null) !== 'permanent') {
            throw self::refuse('duration');
        }

        $pool = is_array($modifier['grantedAbilityPool'] ?? null) ? $modifier['grantedAbilityPool'] : [];

        if (($pool['costFilter'] ?? null) !== 'exhaust') {
            throw self::refuse('cost_filter');
        }

        return self::population(is_array($pool['of'] ?? null) ? $pool['of'] : []);
    }

    /**
     * @param array<string, mixed> $of
     *
     * @throws EffectNotCompilable
     */
    private static function population(array $of): TargetRequirement
    {
        $filter = is_array($of['filter'] ?? null) ? $of['filter'] : [];

        if (($of['determiner'] ?? null) !== 'each' || ($filter['controller'] ?? null) !== 'friendly') {
            throw self::refuse('of');
        }

        foreach (['tags', 'lacksTags', 'namedConditions', 'lacksNamedConditions', 'hasKeywordIds', 'statComparisons', 'excludes', 'hasNamedTag'] as $field) {
            $value = $filter[$field] ?? null;

            if ($value !== null && $value !== []) {
                throw self::refuse('of:filter:' . $field);
            }
        }

        $types = array_values(array_map(strval(...), is_array($filter['cardTypeIds'] ?? null) ? $filter['cardTypeIds'] : []));

        if ($types === [] || array_diff($types, self::LENDERS) !== []) {
            throw self::refuse('of:types');
        }

        return new TargetRequirement($types, TargetController::Friendly);
    }

    private static function refuse(string $detail): EffectNotCompilable
    {
        return new EffectNotCompilable(EffectCompilationRefusal::UnsupportedAbility, self::PREFIX . $detail);
    }
}
