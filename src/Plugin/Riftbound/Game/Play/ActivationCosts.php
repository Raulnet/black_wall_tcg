<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Play;

/**
 * **404 — le Total Cost d'une capacité activée**, dans les deux familles que la 356.7 nomme.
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
 * d'instruction (un paiement au milieu d'une résolution, 420.3), et restent dehors avec leurs
 * motifs.
 *
 * <a id="le-recyclage-non-plus"></a>
 * ## Et le RECYCLAGE est un TROISIÈME champ, pour les deux mêmes raisons plus une
 *
 * ```
 * 417.3. When Recycling is listed as a Cost, the action must be able to be completed for the cost
 *        to be paid.
 * 417.6. "Recycle X from [Zone]." … X cards of the instructed player's choice …
 * ```
 *
 * « *Recycle 1 from your trash:* » (task-102, cinq cartes) rompt la phrase qui borne
 * `ActivationCost` — il ne paie pas avec la source — **et** porte un montant, exactement comme
 * l'XP. Il ajoute une troisième raison que l'XP n'avait pas : il porte une **population**
 * ({@see ActivationRecycle} `#pourquoi-une-classe`), donc même un champ entier n'aurait pas suffi.
 *
 * **C'est l'un des DEUX qui posent une QUESTION** (la défausse est l'autre,
 * `#la-defausse-non-plus`) : la 417.6 laisse le choix des cartes au joueur, donc son paiement
 * s'ARRÊTE et demande ({@see SuspensionStage::ActivationCost}) là où les
 * quatre autres et l'XP se paient sans rien demander. C'est ce qui fait qu'il n'entre pas non plus
 * dans `payNonStandard()` : ce site paie *pendant* l'étape 4, celui-ci paie *avant* qu'elle
 * commence.
 *
 * **`null` est la réponse ordinaire**, jamais un aveu — la stance de `$xp` à `0`.
 *
 * <a id="la-defausse-non-plus"></a>
 * ## Et la DÉFAUSSE est un QUATRIÈME champ, pour les trois mêmes raisons à la ZONE près
 *
 * ```
 * 423.1.a. The player performing the discard chooses which card(s) are discarded, and may use
 *          Private Information to do so.
 * ```
 *
 * « *[Empower] — Discard a spell* », « *Discard a gear, [1], [Exhaust]:* » (task-114, six cartes)
 * est le **jumeau** du recyclage ci-dessus : il ne paie pas avec la source, il porte un montant, il
 * porte une population, et il pose une question. Ce qui change est la **zone** — la MAIN (108.7) et
 * non le Trash (108.2.d) —, donc son `detail` se **masque** là où celui du recyclage voyage aux deux
 * sièges ({@see ActivationDiscard} `#le-jumeau-du-recyclage`).
 *
 * **Les deux partagent l'ARRÊT** ({@see SuspensionStage::ActivationCost}, ⚖️ n°1 de la task-114) :
 * ce qui décide de l'énumérateur n'est pas le `stage` mais la **composante impayée** du coût
 * recompilé, dérivée du `remaining` de l'arrêt
 * ({@see \App\Plugin\Riftbound\Service\GameSetup\RiftboundActivationCostChoice} `#la-composante`).
 * Aucun schéma ne monte pour autant : le plateau porte déjà tout ce qu'il faut.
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
        /**
         * 357.2 / 417.3 — le recyclage que le CONTRÔLEUR paie depuis son Trash
         * (`#le-recyclage-non-plus`). `null` quand la capacité n'en demande pas.
         */
        public ?ActivationRecycle $recycle = null,
        /**
         * 357.2 / 423.1.a — la défausse que le CONTRÔLEUR paie depuis sa main
         * (`#la-defausse-non-plus`). `null` quand la capacité n'en demande pas.
         */
        public ?ActivationDiscard $discard = null,
        /**
         * 357.2 / 429.1.a — l'objet du Board que le CONTRÔLEUR tue pour payer (task-149,
         * {@see ActivationKill} `#le-troisieme-qui-designe`). `null` quand la capacité n'en demande
         * pas — et « *Kill this* » n'en est pas un : c'est `ActivationCost::Kill`.
         */
        public ?ActivationKill $kill = null,
        /**
         * **356.2.b / 702.2.b — le buff DÉSIGNÉ qu'un coût additionnel de carte fait dépenser**
         * (task-151, {@see ActivationSpendBuff} `#le-quatrieme-qui-designe`). `null` quand le coût
         * n'en demande pas — et « *Spend my buff* » n'en est pas un : c'est `ActivationCost::SpendBuff`.
         */
        public ?ActivationSpendBuff $spendBuff = null,
        /**
         * **356.2.b / 415.4 — l'objet ami PRÊT qu'un coût additionnel de carte fait épuiser**
         * (task-156, {@see ActivationExhaust} `#le-cinquieme-qui-designe`). `null` quand le coût n'en
         * demande pas — et « *[Exhaust]:* » n'en est pas un : c'est `ActivationCost::Exhaust`.
         */
        public ?ActivationExhaust $exhaust = null,
        /**
         * 124 / 356.2.a.1 (task-165) — un objet ami du Board rendu à la main de son propriétaire
         * (`Legion Quartermaster`, {@see ActivationReturn}), `null` quand le coût n'en demande aucun.
         */
        public ?ActivationReturn $returned = null,
        /**
         * 357.2 / 428 (task-213) — la carte du Trash que le CONTRÔLEUR bannit pour payer (`Iron Revenant`,
         * {@see ActivationBanish} `#bannir-pour-payer`), `null` quand le coût n'en demande aucune.
         */
        public ?ActivationBanish $banished = null,
    ) {
    }

    /**
     * <a id="les-deux-qui-demandent"></a>
     * **357.2 — le nombre total de désignations que ce coût demande au contrôleur**, défausse
     * (423.5) puis recyclage (417.6).
     *
     * C'est ce que l'arrêt porte dans son `remaining`, et c'est **tout ce qu'il faut stocker** :
     * la composante à laquelle une réponse s'adresse se **dérive** de ce nombre
     * ({@see \App\Plugin\Riftbound\Service\GameSetup\RiftboundActivationCostChoice}
     * `#la-composante`), donc aucun champ de plus ne voyage et aucun schéma ne monte.
     *
     * **`0` dit « ce coût ne demande rien »**, et c'est le cas ordinaire : les quatre `case`
     * d'{@see ActivationCost} et l'XP se paient sans poser de question.
     */
    public function questionCount(): int
    {
        return ($this->discard === null ? 0 : $this->discard->amount)
            + ($this->kill === null ? 0 : 1)
            + ($this->spendBuff === null ? 0 : 1)
            + ($this->exhaust === null ? 0 : $this->exhaust->amount)
            + ($this->returned === null ? 0 : 1)
            + ($this->banished === null ? 0 : 1)
            + ($this->recycle === null ? 0 : $this->recycle->amount);
    }

    /**
     * <a id="la-composante-due"></a>
     * **357.2 — la composante que la PROCHAINE réponse paie**, dérivée du `remaining` de l'arrêt.
     *
     * C'est le cœur du ⚖️ n°1 de la task-114 (option A) et la raison pour laquelle **aucun schéma
     * ne monte** : un arrêt unique porte la somme des deux montants (`questionCount()`), donc
     * « où en est-on » est déjà écrit — une valeur de `SuspensionStage` de plus, ou un champ de
     * plus sur `SuspendedResolution`, n'auraient fait que redire ce nombre.
     *
     * ```
     * remaining > recycle.amount  →  la DÉFAUSSE, qui est demandée en premier
     * sinon                       →  le RECYCLAGE
     * ```
     *
     * **L'ORDRE est une convention NOMMÉE, et zéro carte du corpus l'exerce** : aucune capacité
     * n'écrit les deux composantes, donc rien ne décide aujourd'hui — et ce que `ActivationCosts`
     * porte ne le dirait pas, ses deux composantes étant des CHAMPS et non une liste ordonnée. Ce
     * qu'un texte réel imposerait est son propre ordre (359.3.d par analogie) ; le jour où une
     * carte l'écrira, c'est ce paragraphe qu'il faudra relire, et ce qu'il faudra est un rang sur
     * chaque composante — pas un arrêt de plus.
     *
     * **`null` dit « rien à désigner »** — ce coût n'en demande aucune, ou toutes les réponses sont
     * données. C'est une réponse et jamais une erreur : le moteur referme alors l'arrêt.
     */
    public function componentDueAt(int $remaining): ?ActivationCostComponent
    {
        if ($remaining < 1) {
            return null;
        }

        // 355.13 (task-156) — un Kill « *any number* » est la SEULE composante de son coût
        // (`AdditionalCostShape` le refuse autrement) : tant qu'il reste une question, c'est lui.
        if ($this->kill?->anyNumber === true) {
            return ActivationCostComponent::Kill;
        }

        // 355.13 (task-160) — la même règle pour un buff dépensé « *any number* » (`Kraken Hunter`).
        if ($this->spendBuff?->anyNumber === true) {
            return ActivationCostComponent::SpendBuff;
        }

        $recycled = $this->recycle === null ? 0 : $this->recycle->amount;
        // 429.1.a (task-149) — le Kill qui désigne se range ENTRE les deux : défausse, Kill,
        // recyclage. La même convention nommée que ci-dessus — zéro carte n'en écrit deux.
        $killed = $this->kill === null ? 0 : 1;
        // 702.2.b (task-151) — le buff désigné se range après le Kill et avant le recyclage : la
        // même convention nommée, et aucune carte n'écrit les deux.
        $spent = $this->spendBuff === null ? 0 : 1;
        // 415.4 (task-156) — l'objet épuisé se range après le buff et avant le recyclage : la même
        // convention nommée, et aucune carte n'écrit les deux.
        $exhausted = $this->exhaust === null ? 0 : $this->exhaust->amount;
        // 124 (task-165) — l'objet rendu se range après l'épuisement et avant le recyclage : la même
        // convention nommée, et aucune carte n'écrit les deux.
        $returned = $this->returned === null ? 0 : 1;
        // 428 (task-213) — la carte bannie se range après l'objet rendu et avant le recyclage : la même
        // convention nommée, et aucune carte n'écrit les deux.
        $banished = $this->banished === null ? 0 : 1;
        $after = $recycled + $banished;

        if ($this->discard !== null && $remaining > $after + $killed + $spent + $exhausted + $returned) {
            return ActivationCostComponent::Discard;
        }

        if ($this->kill !== null && $remaining > $after + $spent + $exhausted + $returned) {
            return ActivationCostComponent::Kill;
        }

        if ($this->spendBuff !== null && $remaining > $after + $exhausted + $returned) {
            return ActivationCostComponent::SpendBuff;
        }

        if ($this->exhaust !== null && $remaining > $after + $returned) {
            return ActivationCostComponent::Exhaust;
        }

        if ($this->returned !== null && $remaining > $after) {
            return ActivationCostComponent::Return;
        }

        if ($this->banished !== null && $remaining > $recycled) {
            return ActivationCostComponent::Banish;
        }

        return $this->recycle === null ? null : ActivationCostComponent::Recycle;
    }

    /**
     * **423.1.a / 417.6 — la population que cette composante fait désigner.**
     *
     * Le pendant de `componentDueAt()` : ce qu'il nomme, celle-ci le rend. Les deux vivent ici
     * plutôt que chez l'énumérateur parce que ce sont des propriétés du COÛT — et parce que le
     * répondeur, le masquage et l'énumérateur doivent lire la même.
     */
    public function requirementOf(ActivationCostComponent $component): ?TargetRequirement
    {
        return match ($component) {
            ActivationCostComponent::Discard => $this->discard?->requirement,
            ActivationCostComponent::Recycle => $this->recycle?->requirement,
            ActivationCostComponent::Kill => $this->kill?->requirement,
            ActivationCostComponent::SpendBuff => $this->spendBuff?->requirement,
            ActivationCostComponent::Exhaust => $this->exhaust?->requirement,
            ActivationCostComponent::Return => $this->returned?->requirement,
            ActivationCostComponent::Banish => $this->banished?->requirement,
        };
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
     * capacité activée (404), le coût de base optionnel d'une déclenchée (383.3.a) et le coût qu'un
     * « you may » demande en résolution (383.3.a.3) —, et trois constructions divergeraient le jour
     * où une famille de plus entrerait. Le type qui porte les colonnes est le seul endroit d'où
     * elles ne peuvent pas diverger.
     *
     * **Des identifiants et jamais des phrases**, et **trois** portent un montant depuis la
     * task-114 : `xp:{n}` (730.2), `recycle:{n}` (417.6) et `discard:{n}` (423.5). Les quatre
     * autres n'en portent aucun — on n'épuise pas une source « deux fois »
     * (`#lxp-nest-pas-un-cout-de-soi`).
     *
     * **L'ORDRE est celui de la DÉCLARATION des champs** : ce que la source paie avec elle-même
     * (357.2), puis l'XP (730.2), puis le recyclage (417.6), puis la défausse (423.5). La 357.2 dit
     * « *in any order* », donc cet ordre-là ne décide de rien — il rend seulement deux journaux de
     * la même capacité comparables caractère par caractère. **Ce n'est pas l'ordre des QUESTIONS**,
     * qui est celui de `questionCount()` (`#les-deux-qui-demandent`) : une désignation se demande,
     * un identifiant se lit.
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

        if ($this->recycle !== null) {
            // 417.6 — le montant est dans l'identifiant parce que « *Recycle 3* » et « *Recycle 1*
            // » ne coûtent pas la même chose, et qu'un journal doit pouvoir dire laquelle des deux
            // a été payée. La forme est celle d'`xp:{n}`, à un mot près.
            $identifiers[] = 'recycle:' . $this->recycle->amount;
        }

        if ($this->kill !== null) {
            // 429.1.a (task-149) — un objet DÉSIGNÉ et tué, jamais la source (`kill`, sans montant,
            // est « *Kill this* ») : le montant dit « un objet choisi », la forme de `recycle:{n}`.
            $identifiers[] = 'kill:1';
        }

        if ($this->spendBuff !== null) {
            // 702.2.b (task-151) — un buff DÉSIGNÉ, jamais celui de la source (`spend_buff`, sans
            // montant) : la forme de `kill:1`.
            $identifiers[] = 'spend_buff:1';
        }

        if ($this->exhaust !== null) {
            // 415.4 (task-156) — un objet DÉSIGNÉ et épuisé, jamais la source (`exhaust`, sans
            // montant, est « *[Exhaust]:* ») : la forme de `kill:1`.
            $identifiers[] = 'exhaust:' . $this->exhaust->amount;
        }

        if ($this->returned !== null) {
            // 124 (task-165) — un objet DÉSIGNÉ et rendu à la main : la forme de `kill:1`.
            $identifiers[] = 'return:1';
        }

        if ($this->banished !== null) {
            // 428 (task-213) — une carte DÉSIGNÉE dans le Trash et bannie, jamais la source (`banish`, sans
            // montant, est « *Banish this* ») : la forme de `kill:1`.
            $identifiers[] = 'banish:1';
        }

        if ($this->discard !== null) {
            // 423.5 — le montant est dans l'identifiant pour la raison qui l'y met pour le
            // recyclage : « *Discard 2* » et « *Discard 1* » ne coûtent pas la même chose. La forme
            // est celle de `recycle:{n}`, à un mot près — un journal doit pouvoir dire laquelle des
            // deux zones a payé.
            $identifiers[] = 'discard:' . $this->discard->amount;
        }

        return $identifiers;
    }
}
