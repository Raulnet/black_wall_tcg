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
 *
 * <a id="lxp-nest-pas-un-cout-de-soi"></a>
 * ## L'XP est un CHAMP ici et non un `case` d'`ActivationCost`, et c'est la règle qui le décide
 *
 * ```
 * 729.   XP is a resource that is accrued, spent, or otherwise modified by Players.
 * 730.2. To Spend XP, reduce the value of XP marked on the Player.
 * 731.   XP is not a Game Object.
 * ```
 *
 * `ActivationCost` `#self` est une famille fermée par une phrase : « *la source paie avec
 * elle-même* ». Un `exhaust`, un `kill`, un `spend_buff` se comparent à un **état de l'objet** et
 * se paient sur lui. L'XP est marqué sur le **JOUEUR** (729.1) et n'est pas un Game Object (731) :
 * lui faire un `case` dans cette énumération rendrait fausse la seule phrase qui la borne, et la
 * question « cet objet peut-il payer ? » n'aurait plus de réponse uniforme.
 *
 * Il porte en outre un **MONTANT** (« *Spend 2 XP:* »), qu'un `case` d'énumération ne saurait pas
 * transporter — les trois autres n'en ont aucun, parce qu'on n'épuise pas une source « deux fois ».
 *
 * **Il se paie quand même à la 357.2 et pas à la 357.1** : le Rune Pool ne le couvre pas, donc
 * `PaymentSolver` n'a rien à en dire, et l'attente `pay` publie un reste-à-payer qui ne le contient
 * pas. C'est la troisième colonne d'une addition à deux familles, du même côté que la seconde.
 *
 * <a id="mesure-xp"></a>
 * **Mesuré sur le corpus (2026-09-04)** : 19 cartes portent un coût `resource: xp`, et **douze**
 * l'écrivent en coût d'ACTIVATION (`abilities[].costs[]`, 14 nœuds) — les seules que ce champ
 * couvre, et l'`[Equip]` de `Shepherd's Heirloom` (unl-158-219) en fait partie. Les sept autres
 * l'écrivent dans un `costChoices` (un choix ENTRE des coûts, `Conscription`) ou dans un `cost`
 * d'instruction (un paiement au milieu d'une résolution, 419.3), et restent dehors avec leurs
 * motifs.
 */
final readonly class ActivationCosts
{
    /**
     * @param CardCost             $resources 357.1 — l'Energy et le Power, la part que le Rune Pool couvre
     * @param list<ActivationCost> $nonStandard 357.2 — ce que la source paie avec elle-même, dans
     *                                          l'ordre du texte (`#in-any-order` dit pourquoi il ne
     *                                          compte pas)
     * @param int $xp 357.2 / 730.2 — l'XP que le CONTRÔLEUR dépense (`#lxp-nest-pas-un-cout-de-soi`).
     *                `0` est la réponse ordinaire, jamais un aveu : une capacité qui n'en demande
     *                pas n'a rien à déclarer
     */
    public function __construct(
        public CardCost $resources,
        public array $nonStandard = [],
        public int $xp = 0,
    ) {
    }

    public function has(ActivationCost $cost): bool
    {
        return in_array($cost, $this->nonStandard, true);
    }

    /**
     * <a id="paidwith"></a>
     * **357.2 / 730.2 — les deux colonnes NON standard, en identifiants**, dans la forme exacte que
     * `paidWith` sert au navigateur (`.agent/routing.md`).
     *
     * **Un seul namer, et sa place est ici** : trois moments servent cette clef — le coût d'une
     * capacité activée (403), le coût de base optionnel d'une déclenchée (383.3.a) et le coût qu'un
     * « you may » demande en résolution (383.3.a.3) —, et trois constructions divergeraient le jour
     * où une famille de plus entrerait. Le type qui porte les colonnes est le seul endroit d'où
     * elles ne peuvent pas diverger.
     *
     * **Des identifiants et jamais des phrases**, et `xp` est le SEUL qui porte un montant : on
     * n'épuise pas une source « deux fois » (`#lxp-nest-pas-un-cout-de-soi`).
     *
     * **`[]` est rendu et jamais converti** : c'est à l'appelant de décider si une absence se sert
     * en clef absente — ce que les trois font, mais pour leur propre contrat de payload.
     *
     * @return list<string>
     */
    public function paidWith(): array
    {
        $identifiers = array_map(static fn (ActivationCost $cost): string => $cost->value, $this->nonStandard);

        if ($this->xp > 0) {
            $identifiers[] = 'xp:' . $this->xp;
        }

        return $identifiers;
    }
}
