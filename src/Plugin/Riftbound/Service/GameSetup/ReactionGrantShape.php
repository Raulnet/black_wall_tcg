<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Layers\GrantedPermission;
use App\Plugin\Riftbound\Game\Layers\PassiveGrant;

/**
 * <a id="une-reaction-conditionnee"></a>
 * **813.4 — « *While I'm in a showdown, your spells have [Reaction]* »** (`Kai'Sa, Rebel`, rad-sp4-005 / rad-063-167,
 * task-223).
 *
 * ```
 * 813.4. Some passive abilities may grant a card or ability Reaction under certain conditions. The card or ability
 *        does not have the Reaction keyword unless and until those circumstances are true.
 * 813.1.c.1. On Cards: "This can be played during Closed States on any player's turn."
 * ```
 *
 * Le jumeau d'`ActionGrantShape` (`#un-timing-lu-en-main`, 806.4) : `[Reaction]` est un TIMING (813.1.c.1), donc
 * l'accord vise des cartes amies en MAIN — une permission (`GrantedPermission::ReactionInHand`) que l'offre relit à
 * chaque question ({@see \App\Plugin\Riftbound\Game\Layers\PermissionGrants::grantsReaction()}). La population est lue
 * par la même méthode (`ActionGrantShape::timingGrantsIn()`).
 *
 * **La condition est une condition de SOURCE** (`SourceConditionShape` : « *while I'm in a showdown* » =
 * `SourceIsInShowdown`, la source au Battlefield du Showdown en cours, 344.1), relue à chaque offre : 813.4 « *unless
 * and until those circumstances are true* ». La 813.4.a / 813.4.b (« *could fulfill* », l'annulation à l'étape 5) ne
 * se posent pas : la condition porte sur une source du Board et non sur la carte jouée, donc elle est vraie ou fausse
 * au moment de l'offre. Toute autre forme refuse par son nom (`static:grant_keyword:reaction:…`).
 */
final class ReactionGrantShape
{
    private const PREFIX = 'static:grant_keyword:reaction:';

    /** @param array<string, mixed> $ability */
    public static function isReactionGrant(array $ability): bool
    {
        $modifier = is_array($ability['modifier'] ?? null) ? $ability['modifier'] : [];

        return ($modifier['kind'] ?? null) === 'modifier'
            && ($modifier['operation'] ?? null) === 'grant_keyword'
            && ($modifier['grantedKeywordId'] ?? null) === 'reaction';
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
        $condition = $ability['condition'] ?? null;
        $predicate = null;

        if ($condition !== null) {
            if (!is_array($condition) || !SourceConditionShape::reads($condition)) {
                throw new EffectNotCompilable(EffectCompilationRefusal::UnsupportedKeyword, self::PREFIX . 'condition');
            }

            try {
                $predicate = SourceConditionShape::read($condition);
            } catch (UnreadableExistence $refusal) {
                throw new EffectNotCompilable(EffectCompilationRefusal::UnsupportedKeyword, self::PREFIX . 'condition:' . $refusal->detail);
            }
        }

        return ActionGrantShape::timingGrantsIn($ability, GrantedPermission::ReactionInHand, self::PREFIX, $predicate);
    }
}
