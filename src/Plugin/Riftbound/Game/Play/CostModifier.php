<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Play;

use App\Plugin\Riftbound\Game\Effect\Condition\BoardPredicate;

/**
 * **356.3 / 356.4 — un modificateur de coût, compilé depuis une passive et RELU à chaque calcul.**
 *
 * ```
 * 356.4.a. Discounts may be applied by the card being played or by any other card or effect.
 * 356.4.e. If a discount applies a minimum cost, that minimum applies only to that discount.
 * 131.4.   … re-evaluated whenever the cost is computed.
 * ```
 *
 * <a id="derive-jamais-stocke"></a>
 * ## Rien n'est posé, tout est relu
 *
 * C'est le régime de `ContinuousGrant` `#derive-jamais-stocke` appliqué au coût plutôt qu'à la
 * Might : une remise n'est **pas** un `ActiveEffect` de la 473-480 — elle n'a aucune durée, elle
 * n'expire pas à la 317.2.c, et la 131.4 la fait réévaluer *à chaque fois qu'un coût est calculé*.
 * **Zéro schéma ne monte donc avec elle** : un plateau relu redonne les mêmes remises parce qu'il
 * porte les mêmes objets, et une source qui meurt entre l'offre et le paiement fait remonter le
 * prix au lieu de laisser payer un tarif qui n'existe plus (358.2).
 *
 * <a id="deux-sources"></a>
 * ## Ce que `$appliesTo` distingue, et c'est la 356.4.a en deux moitiés
 *
 * - **`null`** — « *the card being played* » : la passive est imprimée sur la carte elle-même et ne
 *   vaut que pour elle. Elle s'applique **depuis la main**, où aucun balayage de Board ne va la
 *   chercher, d'où la lecture séparée de `CostResolver` `#deux-sources` ;
 * - **une `TargetRequirement`** — « *any other card or effect* » : la passive vit sur un objet du
 *   Board et décrit *quelles* cartes elle touche. Son `controller` se lit **relativement à la
 *   SOURCE** (740.1.a), et c'est ce qui permet à une SURTAXE d'être écrite par l'adversaire —
 *   `Helm of Suppression` taxe « *enemy spells* », donc les cartes de celui qui ne la contrôle pas.
 *
 * <a id="le-montant"></a>
 * ## Le montant est une composante, jamais un total
 *
 * Les remises du corpus portent toutes sur une **composante** nommée (356.4.c) — tant d'Energy,
 * tant de Power d'un domaine — et jamais sur « le coût total » (356.4.d), qui n'a aucun occupant.
 * `$energy` et `$power` sont donc deux nombres et pas un, et `$powerDomain` dit lequel des deux
 * sens la part de Power prend : `null` réduit le Power de la carte quel que soit son domaine,
 * un domaine nommé ne s'applique **que** si la carte le porte — sans quoi une remise « *un Power
 * Calm de moins* » rendrait gratuit un coût en Power Fury.
 *
 * `$minimumEnergy` est la 356.4.e : un plancher **propre à cette remise**, que la remise suivante
 * a le droit de franchir. Il est en Energy parce que c'est la seule composante que le corpus
 * plafonne ; un plancher sur une autre composante est refusé par son nom à la compilation.
 */
final readonly class CostModifier
{
    /**
     * @param CostDirection         $direction     356.3 ou 356.4
     * @param int                   $energy        la part en Energy, par occurrence (`$countedBy`)
     * @param int                   $power         la part en Power, par occurrence
     * @param string|null           $powerDomain   le domaine que cette part de Power nomme, ou
     *                                             `null` pour « le Power de la carte » (`#le-montant`)
     * @param int|null              $minimumEnergy 356.4.e — le plancher de CETTE remise, ou `null`
     * @param TargetRequirement|null $appliesTo    `null` = la carte qui le porte (`#deux-sources`)
     * @param TargetRequirement|null $countedBy    ce qu'on compte pour multiplier le montant, ou
     *                                             `null` pour « une fois »
     * @param BoardPredicate|null   $condition     ce que la passive exige de sa SOURCE (131.4)
     * @param PlayOriginRequirement|null $origin   419.1.a — la ZONE d'où la carte doit partir pour
     *                                             que la remise s'applique ({@see PlayOriginRequirement}
     *                                             `#pas-un-boardpredicate`), `null` quand la carte
     *                                             n'en dit rien
     */
    public function __construct(
        public CostDirection $direction,
        public int $energy,
        public int $power,
        public ?string $powerDomain = null,
        public ?int $minimumEnergy = null,
        public ?TargetRequirement $appliesTo = null,
        public ?TargetRequirement $countedBy = null,
        public ?BoardPredicate $condition = null,
        public ?PlayOriginRequirement $origin = null,
    ) {
        if ($energy < 0 || $power < 0) {
            throw new \InvalidArgumentException('Rule 356: a cost modifier carries a magnitude, never a sign.');
        }

        if ($minimumEnergy !== null && $direction === CostDirection::Increase) {
            // Le schéma CardAst le dit dans les mêmes termes : « *a floor only makes sense for a
            // shrinking cost* ». Un plancher lu sur une surtaxe serait un champ qu'on applique à
            // l'envers, donc une carte moins chère parce qu'elle est taxée.
            throw new \LogicException('Rule 356.4.e: a minimum cost only bounds a discount.');
        }
    }

    /** 356.4.a — ce modificateur porte-t-il sur la carte qui l'imprime ? (`#deux-sources`) */
    public function isOwnCost(): bool
    {
        return $this->appliesTo === null;
    }

    /** Rien à retrancher ni à ajouter : la compilation l'a lu, il ne pèse sur aucune composante. */
    public function isNeutral(): bool
    {
        return $this->energy === 0 && $this->power === 0;
    }
}
