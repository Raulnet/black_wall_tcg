<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Layers;

use App\Plugin\Riftbound\Game\Effect\PlayerStat;
use App\Plugin\Riftbound\Game\Play\TargetRequirement;

/**
 * **Ce qu'une capacité CONTINUE accorde à sa propre source** (363, 479) — la cinquième entrée du
 * `LayersResolver`, et la première qui ne se lise ni sur l'objet ni sur le plateau mais sur le
 * **texte** de la carte.
 *
 * ```
 * 363.       Passive Abilities are Abilities that apply as long as their source is on the board.
 * 479.3.     Ability-Altering Effects … grant, remove, or replace the abilities of Game Objects.
 * 479.4.     Arithmetic … the mathematics of increasing and decreasing the numeric values.
 * 828.1.b.1. [Empowered] > [Text] is functionally short for "While I have the Empowered status,
 *            this card gains '[Text]'."
 * ```
 *
 * <a id="derive-jamais-stocke"></a>
 * ## Le régime du Might Bonus, mot pour mot — une SOURCE, jamais un `ActiveEffect`
 *
 * `ActiveEffect` `#derive-ou-stocke` énonce le principe qui découpe la task-23 : « *une
 * caractéristique se dérive, un effet se stocke* », et il ajoute qu'un effet est stocké **parce que
 * rien ne le redérive**. Une capacité continue est exactement l'autre cas : elle est écrite sur la
 * carte, donc elle se relit à chaque lecture — et le ⚖️ n°1 de la task-30 a tranché ainsi pour le
 * Might Bonus, dont la 137.3.a dit la même chose que la 363 (« *stops applying **as soon as** the
 * card … is no longer Attached* »).
 *
 * Posée comme un `ActiveEffect`, elle demanderait qu'on la **retire** — au Disempower (443, sans
 * handler), au changement de zone (124.1), à chaque relecture d'un snapshot — et un chemin oublié
 * la ferait survivre à sa condition, sans erreur et sans trace. `ActiveEffect` `#pas-d-attribut`
 * le dit d'ailleurs de la seule chose qui la distingue : une **condition** « *se réévalue, donc
 * elle demande que quelque chose la relise à chaque lecture* ». Ce quelque chose est le résolveur,
 * et cette classe est ce qu'il relit.
 *
 * <a id="ce-quelle-ne-porte-pas"></a>
 * ## Ce qu'elle ne porte pas, et chaque absence est une décision
 *
 * | Absent | Pourquoi |
 * |---|---|
 * | une **durée** | 363 — une passive s'applique tant que sa source est sur le Board, ce qui n'est pas une durée mais une **condition**. Un `EffectDuration::Permanent` serait exact et redondant, et un `ThisTurn` n'aurait aucun sens : le compilateur refuse toute autre durée par son nom |
 * | une **cible** | 828.1.b.1 — « *this card gains* » : la cible est la source, toujours. Un `targetInstanceId` serait une seconde façon de dire « moi », que le résolveur n'aurait aucun moyen de contredire |
 * | une **condition** | elle est portée par le **lecteur** : `LayersResolver` lit `CardInstance::isEmpowered()` (442.1.a) avant d'appliquer quoi que ce soit. La ranger ici ferait de cette classe un évaluateur, alors qu'elle est une donnée de corpus |
 * | un **timestamp** | 482.1.a — « *not rote values* », et l'ordre de la liste le porte déjà, comme pour `ActiveEffect` |
 *
 * <a id="un-seul-producteur"></a>
 * ## Un seul producteur aujourd'hui, et le nom dit lequel elle attend
 *
 * Elle s'appelle `ContinuousGrant` et non `EmpoweredGrant` parce que ce qu'elle décrit est la
 * **forme** d'une passive (363) et non la condition qui l'active : son unique producteur est
 * l'Empowered Ability de la 828 (task-41, tranche 3), et la task-43 lui en donnera d'autres — les
 * 38 « *I have +X [M]* » et les 28 « *I have [Assault]* » que `unsupported_ability: static` refuse
 * encore. Ce qui changera ce jour-là est la **condition** que le résolveur lit, jamais cette
 * classe.
 *
 * <a id="coherence"></a>
 * ## Les trois champs disent la même chose sous trois formes, et la relecture le vérifie
 *
 * C'est `ActiveEffect` `#coherence` appliqué à une donnée dérivée : une couche Arithmetic n'accorde
 * aucun mot-clef, une couche Ability n'en fait rien d'autre, et un mot-clef **redondant** (810.2,
 * 822.2) n'a pas de X — donc son montant est 0. Un objet incohérent serait ignoré par les deux
 * boucles du résolveur, sans erreur et sans trace.
 *
 * @see LayersResolver   qui l'applique (479.3 puis 479.4)
 * @see KeywordsResolver qui lit la moitié « permission » (810.3, 822.4)
 * @see ActiveEffect     l'autre moitié de la 475-482 — celle qui se stocke
 */
final readonly class ContinuousGrant
{
    /**
     * @param int $amount positif ou nul — le SENS est porté par `$operation`
     *                    (`ModifierOperation` `#pas-un-signe`), jamais par le signe. Sous
     *                    `grant_keyword` c'est le **X** du mot-clef (807.1.a), déjà résolu à 1
     *                    quand la carte l'omet (807.1.b.3), et **0** sur une famille redondante
     */
    public function __construct(
        public EffectLayer $layer,
        public ModifierOperation $operation,
        public ?GrantableKeyword $keyword,
        public int $amount,
        /**
         * <a id="le-montant-compte"></a>
         * **479.4 / 478 — « *I have +1 [M] for each friendly gear* »** : la population dont le
         * COMPTE multiplie `$amount`, ou `null` quand la carte imprime son nombre.
         *
         * Posée, `$amount` cesse d'être le montant et devient le **facteur** : le résolveur rend un
         * accord ORDINAIRE dont le montant est le produit ({@see LayersResolver} `#le-compte-dune-passive`),
         * donc aucun des trois lecteurs de `$amount` n'a une ligne de plus.
         *
         * **Elle ne lit JAMAIS une Might** — le compilateur le refuse par son nom
         * (`static:amount:count:filter:might`) —, et c'est la borne de la 478 : ce compte est relu
         * à chaque passe du point fixe, donc une Might y relancerait le point fixe sur lui-même.
         * C'est la borne de `PassiveAbility` `#la-condition-est-lue`, posée sur un montant.
         */
        public ?TargetRequirement $population = null,
        /**
         * <a id="une-ressource-du-joueur"></a>
         * **194 — « *My Might is increased by your points* »** (`Draven, Showboat`, task-145) : une
         * ressource du CONTRÔLEUR de la source dont la valeur multiplie `$amount`, ou `null`.
         *
         * Elle suit le régime de `$population` mot pour mot — `$amount` devient le facteur, le
         * résolveur rend un accord ORDINAIRE ({@see LayersResolver} `#le-compte-dune-passive`) — et
         * elle ne lit aucune Might, donc la borne de la 478 tient : c'est `[Level N]` lisant l'XP
         * (824.1.b), jamais la dépendance de la 480-481.
         */
        public ?PlayerStat $playerStat = null,
        /**
         * <a id="un-plancher"></a>
         * **« *…, to a minimum of 1 [M]* »** — le plancher d'une BAISSE de passive, recopié de
         * {@see FriendlyGrant} `#un-plancher` par la collecte et relu à chaque passe (478) : la
         * baisse vaut `min(amount, Might − minimum)` sur la Might d'avant elle
         * ({@see LayersResolver} `#le-plancher-dune-passive`). `null` partout ailleurs.
         */
        public ?int $minimum = null,
    ) {
        $this->assertIsCoherent();
    }

    /**
     * 479 — la couche, l'opération et le mot-clef doivent dire la même chose (`#coherence`).
     */
    /** 479.4 / 478 — le montant se relit-il au plateau à chaque passe (`#le-montant-compte`) ? */
    public function isDerived(): bool
    {
        return $this->population !== null || $this->playerStat !== null;
    }

    private function assertIsCoherent(): void
    {
        if ($this->population !== null && $this->playerStat !== null) {
            throw new \LogicException('Rule 477.3: a derived grant counts a population OR reads a player stat, never both.');
        }

        if (($this->population !== null || $this->playerStat !== null) && $this->layer !== EffectLayer::Arithmetic
            && ($this->keyword === null || !GrantableKeywords::carriesAValue($this->keyword))
        ) {
            // 479.3 / 807.1.b — un mot-clef accordé peut porter un X COMPTÉ (« *[Assault] equal to the
            // number of enemy units here* », task-168, `ContinuousGrantShape` `#un-x-compte`), mais
            // seulement une famille à X : un mot-clef redondant n'a aucun nombre à recevoir.
            throw new \LogicException(
                'Rule 477.3: only an arithmetic grant or a valued keyword derives its amount from a counted population.',
            );
        }

        $grantsKeyword = $this->operation === ModifierOperation::GrantKeyword;

        if ($grantsKeyword !== ($this->layer === EffectLayer::Ability)) {
            throw new \LogicException(sprintf(
                'Rule 477: a "%s" continuous grant cannot sit in the %s layer.',
                $this->operation->value,
                $this->layer->value,
            ));
        }

        if ($grantsKeyword !== ($this->keyword !== null)) {
            throw new \LogicException(
                'Rule 477.2: a granted keyword is exactly what a grant_keyword grant carries, and nothing else does.',
            );
        }

        // 810.2 / 822.2 — un mot-clef redondant n'a pas de grandeur : lui en donner une la ferait
        // entrer dans une somme que la 807.2 réserve aux siens. La question est celle du registre
        // (`GrantableKeywords` `#un-x-ou-pas`), donc la 809.2 y entre sans que ce garde change de
        // sens : Deflect porte un X, et il n'entre dans aucune Might.
        if ($this->keyword !== null && !GrantableKeywords::carriesAValue($this->keyword) && $this->amount !== 0) {
            throw new \LogicException(sprintf(
                'Rule %s: "%s" is redundant, so it carries no value (%d given).',
                $this->keyword->rule(),
                $this->keyword->value,
                $this->amount,
            ));
        }

        if ($this->minimum !== null
            && ($this->layer !== EffectLayer::Arithmetic || $this->operation !== ModifierOperation::Decrease)
        ) {
            throw new \LogicException('Rule 477.3.b: only an arithmetic decrease carries a minimum.');
        }

        if ($this->amount < 0) {
            throw new \LogicException(
                'Rule 477.3.e: the sense of a continuous grant is its operation, never the sign of its amount.',
            );
        }
    }
}
