<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Effect\Condition\BoardPredicate;
use App\Plugin\Riftbound\Game\Layers\GrantedPermission;
use App\Plugin\Riftbound\Game\Layers\PassiveGrant;
use App\Plugin\Riftbound\Game\Layers\TriggeredKeyword;
use App\Plugin\Riftbound\Game\Play\TargetRequirement;

/**
 * <a id="un-timing-lu-en-main"></a>
 * **806.4 — « *Your gear with [Deploy] have [Action]* »** (`Jarvan IV, Martial Paragon`, rad-091-167, task-222).
 *
 * ```
 * 806.4.   Some passive abilities may grant a card or ability Action under certain conditions. The card or ability
 *          does not have the Action keyword unless and until those circumstances are true.
 * 806.1.   … can be played during the Main Phase or a Showdown, on your turn or in showdowns.
 * ```
 *
 * `[Action]` ne fait rien sur le Board : c'est un TIMING de jeu (806.1), donc l'accord vise des cartes que leur
 * contrôleur peut jouer — en MAIN. C'est la forme de `QuickDrawGrantShape` `#un-mot-clef-lu-en-main` : une
 * permission (`GrantedPermission::ActionInHand`) que l'offre relit à chaque question
 * ({@see \App\Plugin\Riftbound\Game\Layers\PermissionGrants::grantsAction()}), jamais un `ActiveEffect`.
 *
 * **Une seule forme** : `grant_keyword: action`, permanente, `each` carte AMIE, une classification nommée et au plus
 * UN mot-clef de la famille déclenchée (830.3), sans zone ou en main du contrôleur. Toute autre forme refuse par son
 * nom (`static:grant_keyword:action:…`).
 */
final class ActionGrantShape
{
    private const PREFIX = 'static:grant_keyword:action:';

    /** @param array<string, mixed> $ability */
    public static function isActionGrant(array $ability): bool
    {
        $modifier = is_array($ability['modifier'] ?? null) ? $ability['modifier'] : [];

        return ($modifier['kind'] ?? null) === 'modifier'
            && ($modifier['operation'] ?? null) === 'grant_keyword'
            && ($modifier['grantedKeywordId'] ?? null) === 'action';
    }

    /**
     * @param array<string, mixed> $ability
     *
     * @return list<PassiveGrant>
     *
     * @throws EffectNotCompilable
     */
    public static function permissionGrantsIn(array $ability): array
    {
        if (($ability['condition'] ?? null) !== null) {
            throw self::refuse('condition');
        }

        return self::timingGrantsIn($ability, GrantedPermission::ActionInHand, self::PREFIX);
    }

    /**
     * La population en main d'un TIMING accordé — `[Action]` ici, `[Reaction]` par {@see ReactionGrantShape} (813.4,
     * task-223), la même forme mot pour mot ; la condition est lue par l'appelant.
     *
     * @param array<string, mixed> $ability
     *
     * @return list<PassiveGrant>
     *
     * @throws EffectNotCompilable
     */
    public static function timingGrantsIn(
        array $ability,
        GrantedPermission $permission,
        string $prefix,
        ?BoardPredicate $condition = null,
    ): array {
        $modifier = is_array($ability['modifier'] ?? null) ? $ability['modifier'] : [];
        $target = is_array($modifier['target'] ?? null) ? $modifier['target'] : [];
        $filter = is_array($target['filter'] ?? null) ? $target['filter'] : [];
        $zone = $target['zone'] ?? null;

        if (($modifier['duration']['kind'] ?? null) !== 'permanent' || ($modifier['duration']['condition'] ?? null) !== null) {
            throw self::refuse('duration', $prefix);
        }

        if (($target['determiner'] ?? null) !== 'each' || ($target['reference'] ?? null) !== null
            || !($zone === null || (is_array($zone) && ($zone['zoneId'] ?? null) === 'hand'
                && (($zone['owner'] ?? [])['role'] ?? null) === 'controller'))
        ) {
            throw self::refuse('target', $prefix);
        }

        $types = is_array($filter['cardTypeIds'] ?? null) ? array_values(array_filter($filter['cardTypeIds'], 'is_string')) : [];
        $keywords = is_array($filter['hasKeywordIds'] ?? null) ? array_values($filter['hasKeywordIds']) : [];
        $keyword = $keywords === [] ? null : (count($keywords) === 1 && is_string($keywords[0]) ? TriggeredKeyword::tryFrom($keywords[0]) : null);

        if ($types === [] || ($keywords !== [] && $keyword === null) || ($filter['controller'] ?? null) !== 'friendly') {
            throw self::refuse('filter', $prefix);
        }

        foreach ($filter as $field => $value) {
            if (!in_array($field, ['cardTypeIds', 'hasKeywordIds', 'controller'], true)
                && $value !== null && $value !== [] && $value !== false
            ) {
                throw self::refuse('filter:' . (is_string($field) ? $field : 'shape'), $prefix);
            }
        }

        return [new PassiveGrant(
            $permission,
            unitsOnly: false,
            friendlyOnly: true,
            atSourceLocation: false,
            excludesSource: false,
            sourceOnly: false,
            condition: $condition,
            population: new TargetRequirement($types, keyword: $keyword),
        )];
    }

    private static function refuse(string $detail, string $prefix = self::PREFIX): EffectNotCompilable
    {
        return new EffectNotCompilable(EffectCompilationRefusal::UnsupportedKeyword, $prefix . $detail);
    }
}
