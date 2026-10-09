<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Play;

/**
 * **417.3 / 417.6 — « *Recycle N from your trash* » comme COÛT**, avec son montant et la population
 * qu'il balaie.
 *
 * ```
 * 417.3. When Recycling is listed as a Cost, the action must be able to be completed for the cost
 *        to be paid. Example: Vi, Destructive has the ability "Recycle 1 from your trash: Give me
 *        +1 [M] this turn." … If they have no cards in their trash, they can't activate the
 *        ability, because they can't pay its cost.
 * 417.6. This action, when instructed, is sometimes formatted as "Recycle X from [Zone]." That
 *        means to take X cards of the instructed player's choice from the relevant zone and
 *        recycle them. Such an instruction does not target the recycled cards.
 * ```
 *
 * <a id="pourquoi-une-classe"></a>
 * ## Pourquoi un objet et pas un `case` d'{@see ActivationCost}
 *
 * Les quatre coûts de cette énumération-là se paient **sur la source** et se comparent à un état
 * binaire de l'objet (`ActivationCost` `#self`). Celui-ci se paie sur une **ZONE** et porte deux
 * choses qu'un `case` ne transporte pas : un **montant** (`Garbage Grabber` en recycle trois,
 * `Last Rites` deux) et une **population** (`Assembly Rig` écrit « *a unit from your trash* »).
 * C'est l'argument d'`ActivationCosts` `#lxp-nest-pas-un-cout-de-soi` mot pour mot, appliqué une
 * seconde fois — l'XP porte un montant et vit dans un champ, celui-ci porte un montant **et** une
 * population et vit dans un champ.
 *
 * <a id="une-zone-est-une-population"></a>
 * ## La contrainte NOMME la zone, et c'est elle qui borne quand la carte ne borne rien
 *
 * `Vi, Destructive` écrit « *Recycle 1 from your trash* » sans nommer de type : la ZONE est alors
 * la population entière, ce que {@see TargetRequirement} `#une-main-est-une-population` autorise
 * explicitement pour la famille « *a card in a zone other than the Board* » de la 355.9.a. Le
 * `zoneOwner` est donc **toujours posé** — il recopie le `owner: {role: controller}` que l'artefact
 * écrit —, et c'est lui qui rend la contrainte légale sans type.
 *
 * **Ce n'est pas une CIBLE pour autant**, et la 417.6 le dit en toutes lettres : « *does not target
 * the recycled cards* ». Ce qui est réemployé est le **balayage** d'une zone hors Board
 * ({@see \App\Plugin\Riftbound\Service\GameSetup\RiftboundTargetView} `inTheZone()`), jamais la
 * table de cibles de la 355.15 : rien de ce qui est recyclé ici n'est figé dans `ChainItem::
 * $choices`, et aucune restriction de ciblage (757, 809.1.c) ne s'y applique. C'est
 * `#jamais-deux-listes` posé sur un balayage plutôt que sur une liste.
 *
 * <a id="a-la-lettre"></a>
 * ## Pourquoi la 417.3 et pas la 417.6 pour la garde
 *
 * Les deux règles disent des choses différentes du même mot. La 417.6 décrit un recyclage
 * **instruit** et va jusqu'à autoriser « *as many as they can* » quand la zone n'en porte pas
 * assez (l'exemple de `Dr. Mundo, Expert`). La 417.3 décrit un recyclage listé comme **coût**, et
 * elle est catégorique : « *the action must be able to be completed for the cost to be paid* » —
 * donc un Trash trop court n'offre pas la capacité du tout, ce que l'exemple de `Vi, Destructive`
 * écrit noir sur blanc. La garde de l'offre lit donc la 417.3 et la 403.3, jamais le `min()` de la
 * 417.6.
 */
final readonly class ActivationRecycle
{
    /**
     * @param int               $amount      417.6 — le X de « *Recycle X from [Zone]* », toujours
     *                                       strictement positif : un « recycle 0 » n'est pas un
     *                                       coût, et le compilateur refuse la forme plutôt que de
     *                                       la porter
     * @param TargetRequirement $requirement 417.6 / 355.9.a — la population du Trash que la carte
     *                                       borne, ou la zone entière quand elle ne borne rien
     *                                       (`#une-zone-est-une-population`)
     */
    public function __construct(
        public int $amount,
        public TargetRequirement $requirement,
    ) {
        if ($amount < 1) {
            throw new \LogicException('Rule 417.6: a recycle cost recycles at least one card.');
        }

        if ($requirement->zone !== TargetZone::Trash) {
            // 417.6 — « *from [Zone]* ». Le corpus n'écrit que le Trash, et une autre zone n'aurait
            // pas la même garde : le Trash est public (108.2.d), donc ses candidates voyagent sans
            // masquage. Une main demanderait le contraire, et le silence serait pire qu'un refus.
            throw new \LogicException('Rule 417.6: this engine only pays a recycle cost from a trash.');
        }
    }

    /**
     * **417.3 / 403.3 — ce Trash porte-t-il de quoi payer ?**
     *
     * Elle prend les cartes DÉJÀ filtrées par la contrainte plutôt que le plateau : le balayage
     * d'une zone vit chez {@see \App\Plugin\Riftbound\Service\GameSetup\RiftboundTargetView}, et
     * `Game/` ne lit aucun corpus (§7.3). L'offre et la garde d'exécution lui posent donc la même
     * question sur la même liste, ce qui est ce qui les empêche de diverger.
     *
     * @param list<mixed> $eligible les cartes du Trash que la contrainte admet
     */
    public function payableWith(array $eligible): bool
    {
        return count($eligible) >= $this->amount;
    }
}
