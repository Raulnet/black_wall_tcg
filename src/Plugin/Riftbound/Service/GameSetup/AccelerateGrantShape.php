<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Layers\GrantedPermission;
use App\Plugin\Riftbound\Game\Layers\PassiveGrant;

/**
 * **805 / 363 — « *Friendly units played from anywhere other than a player's hand have
 * [Accelerate]* »** (`Rek'Sai, Breacher`, task-164).
 *
 * ```
 * 805.2.a. Accelerate costs cannot be paid while the unit is on the board, only as part of the
 *          steps of playing a card.
 * 366.2.a. These apply at all times in any zone from which the card with the ability can be played.
 * ```
 *
 * <a id="un-mot-clef-qui-ne-sert-quau-jeu"></a>
 * ## Un mot-clef accordé à des cartes qui ne sont PAS sur le Board
 *
 * `[Accelerate]` n'a aucune fonction sur le Board (805.3) : il ne sert qu'au moment de jouer
 * (805.2.a). L'accorder à une unité posée ne dirait rien ; ce que la passive fait est d'OUVRIR le
 * coût additionnel optionnel de la 805.1.b à une unité amie qu'on joue depuis une autre zone que la
 * main. Il se lit donc là où l'`[Accelerate]` imprimé est offert
 * (`RiftboundPlayableCards::declarableAdditionalCosts()`), qui demande à
 * {@see \App\Plugin\Riftbound\Game\Play\PlayPermissions::grantsAccelerate()} si une passive vivante
 * l'accorde à l'ORIGINE du jeu — la Champion Zone, le Trash, une Facedown Zone, un jeu en résolution.
 * {@see \App\Plugin\Riftbound\Game\Layers\GrantableKeywords} ne l'accueille pas : aucune couche de
 * la 479 n'a de quoi en faire.
 *
 * **Une seule forme** : `grant_keyword: accelerate`, durée permanente, `each` unité amie, et le seul
 * filtre `lacksNamedConditions: [was_played_from_hand]`. Toute autre refuse par son nom
 * (`static:grant_keyword:accelerate:…`).
 */
final class AccelerateGrantShape
{
    private const PREFIX = 'static:grant_keyword:accelerate:';

    /** @param array<string, mixed> $ability */
    public static function isAccelerateGrant(array $ability): bool
    {
        $modifier = is_array($ability['modifier'] ?? null) ? $ability['modifier'] : [];

        return ($modifier['kind'] ?? null) === 'modifier'
            && ($modifier['operation'] ?? null) === 'grant_keyword'
            && ($modifier['grantedKeywordId'] ?? null) === 'accelerate';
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
        $modifier = is_array($ability['modifier'] ?? null) ? $ability['modifier'] : [];
        $target = is_array($modifier['target'] ?? null) ? $modifier['target'] : [];
        $filter = is_array($target['filter'] ?? null) ? $target['filter'] : [];

        if (($ability['condition'] ?? null) !== null) {
            throw self::refuse('condition');
        }

        if (($modifier['duration']['kind'] ?? null) !== 'permanent' || ($modifier['duration']['condition'] ?? null) !== null) {
            throw self::refuse('duration');
        }

        if (($target['determiner'] ?? null) !== 'each' || ($target['zone'] ?? null) !== null || ($target['reference'] ?? null) !== null) {
            throw self::refuse('target');
        }

        foreach ($filter as $field => $value) {
            $expected = match ($field) {
                'cardTypeIds' => ['unit'],
                'controller' => 'friendly',
                'lacksNamedConditions' => ['was_played_from_hand'],
                default => null,
            };

            if ($value !== $expected && !($expected === null && ($value === null || $value === []))) {
                throw self::refuse('filter:' . (is_string($field) ? $field : 'shape'));
            }
        }

        if (($filter['lacksNamedConditions'] ?? null) !== ['was_played_from_hand']) {
            // « *Friendly units have [Accelerate]* » sans l'origine : aucun occupant au corpus.
            throw self::refuse('origin');
        }

        return [new PassiveGrant(
            GrantedPermission::AccelerateOutsideTheHand,
            unitsOnly: true,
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
