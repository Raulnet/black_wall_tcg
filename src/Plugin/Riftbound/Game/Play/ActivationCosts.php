<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Play;

/**
 * **403 — le Total Cost d'une capacité activée**, dans les deux familles que la 356.7 nomme.
 *
 * ```
 * 356.7. Costs may be Energy costs, Power costs, or non-standard costs.
 * 357.1. In total, pay the combined Energy cost (if any) and Power cost (if any).
 * 357.2. In addition, pay any non-standard Cost summed in step 3 in any order.
 * ```
 *
 * <a id="pas-un-cardcost-elargi"></a>
 * ## Pourquoi ce n'est pas un champ de plus sur `CardCost`
 *
 * `CardCost` répond à « combien de Rune Pool », et **trois lecteurs lui posent cette question sans
 * se soucier du reste** : `PaymentSolver` (quelles runes taper), `assertCovers()` (358.2) et
 * l'attente `pay` qui en publie le reste dû. Y ajouter les coûts non standard leur ferait porter un
 * champ qu'aucun ne lit — et surtout, `PaymentSolver` finirait par devoir décider si une source
 * épuisée « couvre », alors que la 357.1 ne parle que de ressources.
 *
 * Les deux familles se paient donc **côte à côte et à deux moments différents** : le pool à la
 * 357.1, le reste à la 357.2. C'est le règlement qui les sépare, pas ce fichier.
 *
 * <a id="in-any-order"></a>
 * **« *in any order* » est tenu par la FORME**, et c'est ce qui rend la liste sûre : les trois coûts
 * que ce moteur sait payer visent tous la **source** (`ActivationCost` `#self`) et sont
 * **indépendants** — épuiser n'empêche pas de dépenser un compteur, et tuer se fait en dernier de
 * toute façon puisque plus rien n'a besoin de l'objet ensuite. Aucun ordre n'est donc à choisir, et
 * la 357.2 est vraie sans qu'une ligne l'écrive. Le jour où un coût dépendra d'un autre, c'est ici
 * que l'ordre deviendra une question — et une question de joueur (357.2), pas de moteur.
 */
final readonly class ActivationCosts
{
    /**
     * @param CardCost             $resources 357.1 — l'Energy et le Power, la part que le Rune Pool couvre
     * @param list<ActivationCost> $nonStandard 357.2 — ce que la source paie avec elle-même, dans
     *                                          l'ordre du texte (`#in-any-order` dit pourquoi il ne
     *                                          compte pas)
     */
    public function __construct(
        public CardCost $resources,
        public array $nonStandard = [],
    ) {
    }

    public function has(ActivationCost $cost): bool
    {
        return in_array($cost, $this->nonStandard, true);
    }
}
