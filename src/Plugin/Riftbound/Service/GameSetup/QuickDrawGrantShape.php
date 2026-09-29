<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Layers\GrantedPermission;
use App\Plugin\Riftbound\Game\Layers\PassiveGrant;

/**
 * **819 / 801.3.a / 366.2.a — « *Each Equipment in your hand has [Quick-Draw]* »** (`Jax,
 * Unmatched`, task-165).
 *
 * ```
 * 819.1.b.  Cards with Quick-Draw have Reaction inherently.
 * 819.1.d.  Quick-Draw is functionally short for "[Reaction]" and "When you play this, attach it
 *           to a Unit you control."
 * 366.2.a.  These apply at all times in any zone from which the card with the ability can be played.
 * ```
 *
 * <a id="un-mot-clef-lu-en-main"></a>
 * ## Un mot-clef accordé à des cartes EN MAIN, lu là où il sert
 *
 * La jumelle d'{@see AccelerateGrantShape} (task-164), second mot-clef du même site : ce que
 * `[Quick-Draw]` fait n'a lieu qu'au JEU de la carte — la permission de la 819.1.b (offerte par
 * `RiftboundPlayableCards`, qui demande si la carte AURAIT `[Reaction]`) et l'attache de la 819.1.d
 * (posée par le détecteur sur le `card_played` d'une carte partie de la main). Les deux lecteurs
 * demandent à {@see \App\Plugin\Riftbound\Game\Layers\PermissionGrants::grantsQuickDraw()} si une
 * passive vivante l'accorde, et rien n'est stocké.
 *
 * **Une seule forme** : `grant_keyword: quick_draw`, permanente, `each` carte taguée `Equipment` de
 * la main du contrôleur, sans condition. Toute autre refuse par son nom
 * (`static:grant_keyword:quick_draw:…`).
 */
final class QuickDrawGrantShape
{
    private const PREFIX = 'static:grant_keyword:quick_draw:';

    /** @param array<string, mixed> $ability */
    public static function isQuickDrawGrant(array $ability): bool
    {
        $modifier = is_array($ability['modifier'] ?? null) ? $ability['modifier'] : [];

        return ($modifier['kind'] ?? null) === 'modifier'
            && ($modifier['operation'] ?? null) === 'grant_keyword'
            && ($modifier['grantedKeywordId'] ?? null) === 'quick_draw';
    }

    /**
     * @param array<string, mixed> $ability
     * @return list<PassiveGrant>
     * @throws EffectNotCompilable
     */
    public static function permissionGrantsIn(array $ability): array
    {
        $modifier = is_array($ability['modifier'] ?? null) ? $ability['modifier'] : [];
        $target = is_array($modifier['target'] ?? null) ? $modifier['target'] : [];
        $filter = is_array($target['filter'] ?? null) ? $target['filter'] : [];
        $zone = is_array($target['zone'] ?? null) ? $target['zone'] : [];

        if (($ability['condition'] ?? null) !== null) {
            throw self::refuse('condition');
        }

        if (($modifier['duration']['kind'] ?? null) !== 'permanent' || ($modifier['duration']['condition'] ?? null) !== null) {
            throw self::refuse('duration');
        }

        if (($target['determiner'] ?? null) !== 'each' || ($target['reference'] ?? null) !== null
            || ($zone['zoneId'] ?? null) !== 'hand' || (($zone['owner'] ?? [])['role'] ?? null) !== 'controller'
        ) {
            throw self::refuse('target');
        }

        foreach ($filter as $field => $value) {
            $expected = match ($field) {
                'tags' => ['Equipment'],
                'controller' => 'friendly',
                default => null,
            };

            if ($value !== $expected && !($expected === null && ($value === null || $value === []))) {
                throw self::refuse('filter:' . (is_string($field) ? $field : 'shape'));
            }
        }

        return [new PassiveGrant(
            GrantedPermission::QuickDrawInHand,
            unitsOnly: false,
            friendlyOnly: true,
            atSourceLocation: false,
            excludesSource: false,
            sourceOnly: false,
        )];
    }

    private static function refuse(string $detail): EffectNotCompilable
    {
        return new EffectNotCompilable(EffectCompilationRefusal::UnsupportedKeyword, self::PREFIX . $detail);
    }
}
