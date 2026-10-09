<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Layers\FriendlyGrant;
use App\Plugin\Riftbound\Game\Layers\PrintedCharacteristics;

/**
 * **136.2.b / 718.3 — une passive d'Effect Text que ce moteur APPLIQUE sous attachement** (task-170),
 * et le seul endroit qui dise laquelle.
 *
 * ```
 * 136.2.b. Effect Text is inactive unless the card with the Effect Text is Attached to another card.
 * 718.3.   While in this state, Abilities in the card's Effect Text are appended to the Rules Text
 *          of the Top-Most Card.
 * 435.4.   When a card Attaches to a card, its location becomes the same as the new Top-Most Card.
 * ```
 *
 * <a id="lue-depuis-lattache"></a>
 * ## Elle est lue depuis l'ATTACHÉ, et c'est exact pour deux familles seulement
 *
 * La 718.3 appendait le texte au porteur ; ce moteur la lit sur l'objet attaché, qui partage sa
 * Location (435.4) et, au moment de l'attache, son contrôleur (l'`[Equip]` n'attache qu'à « *a unit
 * you control* », 818.1.c.2). Pour une passive qui ne nomme ni « *I* » ni « *other* » ni une condition sur sa source, les deux
 * lectures rendent la même réponse :
 *
 * | Famille | Carte | Ce que la lecture depuis l'attaché donne |
 * |---|---|---|
 * | Bonus Damage (713) | `Rabadon's Deathcrown` — « *Your spells and abilities deal 3* » | « *your* » = le contrôleur de l'attaché = celui du porteur |
 * | une passive amie (363) | `Shurelya's Requiem` — « *Your units here have [Ganking]* » | « *here* » = la Location de l'attaché = celle du porteur (435.4) |
 *
 * **Tout le reste garde le refus de `RiftboundEffectCompiler` `#effect-text-honore`**, et c'est
 * l'écart que cette classe existe pour borner : « *I have +2 [M]* » (`sourceOnly`) donnerait la
 * Might à l'Equipment, « *other* » exclurait l'Equipment au lieu du porteur, et une condition
 * « *while I'm …* » se lirait sur le mauvais objet (136.2.d — « *me* » est le porteur).
 *
 * <a id="deux-controleurs"></a>
 * **L'écart nommé — 718.5.e / 718.5.f** : un attaché peut changer de contrôleur sans son porteur.
 * « *Your* » se lit alors sur le contrôleur de l'attaché, quand la 718.3 le lirait sur celui du
 * porteur. Aucune carte du corpus ne sépare les deux une fois l'attache faite par `[Equip]`.
 */
final class EffectTextPassive
{
    /**
     * **Cette capacité d'Effect Text est-elle appliquée sous attachement ?** — le critère que
     * `RiftboundEffectCompiler::effectTextIsHonoured()` et `RiftboundPrintedCharacteristics`
     * partagent : une passive acceptée ici est exactement une passive que les deux lecteurs
     * appliquent.
     *
     * @param array<string, mixed> $ability
     */
    public static function isApplied(array $ability, PrintedCharacteristics $printed): bool
    {
        if (($ability['kind'] ?? null) !== 'static'
            || EmpoweredAbility::isDependentAbility($ability)
            || LevelAbility::isDependentAbility($ability)
            || LegionAbility::isDependentAbility($ability)
        ) {
            return false;
        }

        try {
            if (BonusDamageShape::isBonusDamage($ability)) {
                BonusDamageShape::modifiersIn($ability);

                return true;
            }

            if (PassiveAbility::isRestriction($ability) || PassiveAbility::isPermissionGrant($ability)) {
                return false;
            }

            $grants = PassiveAbility::friendlyGrantsIn($ability, $printed);
        } catch (EffectNotCompilable) {
            return false;
        }

        if ($grants === []) {
            return false;
        }

        foreach ($grants as $grant) {
            if (!self::readsTheSameFromTheAttached($grant)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Les passives amies de cette section que l'attaché porte pour le porteur (`#lue-depuis-lattache`),
     * `[]` dès qu'une capacité de la section n'est pas appliquée — le côté sûr de `friendlyGrants()`.
     *
     * @param list<mixed> $abilities `effectTextAbilities`
     *
     * @return list<FriendlyGrant>
     */
    public static function friendlyGrantsIn(array $abilities, PrintedCharacteristics $printed): array
    {
        $grants = [];

        foreach ($abilities as $ability) {
            if (!is_array($ability) || ($ability['kind'] ?? null) !== 'static'
                || BonusDamageShape::isBonusDamage($ability)
            ) {
                continue;
            }

            if (!self::isApplied($ability, $printed)) {
                return [];
            }

            $grants = [...$grants, ...PassiveAbility::friendlyGrantsIn($ability, $printed)];
        }

        return $grants;
    }

    /** « *I* », « *other* » et une condition se liraient sur l'attaché au lieu du porteur (136.2.d). */
    private static function readsTheSameFromTheAttached(FriendlyGrant $grant): bool
    {
        return !$grant->sourceOnly
            && !$grant->excludesSource
            && $grant->condition === null
            && !$grant->conditionOnTarget
            && !$grant->whileSourceMighty
            && !$grant->givenByAttachment;
    }
}
