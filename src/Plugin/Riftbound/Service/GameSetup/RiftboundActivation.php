<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Chain\AbilitySection;
use App\Plugin\Riftbound\Game\Chain\ChainItem;
use App\Plugin\Riftbound\Game\Effect\CompiledEffect;
use App\Plugin\Riftbound\Game\Effect\Condition\BoardPredicate;
use App\Plugin\Riftbound\Game\Play\ActivationCost;
use App\Plugin\Riftbound\Game\Play\ActivationCosts;
use App\Plugin\Riftbound\Game\Play\ActivationDiscount;
use App\Plugin\Riftbound\Game\Play\ActivationPermission;
use App\Plugin\Riftbound\Game\Play\ActivationRestriction;
use App\Plugin\Riftbound\Game\Play\CardCost;
use App\Plugin\Riftbound\Game\Play\PaymentOption;

/**
 * Une capacité activée qu'un siège peut déclarer (376-381, 402-407) — **ce que l'offre en sait**.
 *
 * C'est le pendant exact de {@see RiftboundPlayableCard} pour la seconde porte du Process of Play
 * (400), et les deux portent les mêmes trois choses : de quoi composer l'identifiant du geste, ce
 * qu'il coûte, et ce qu'il exécutera. La différence tient en un champ — un `abilityIndex` au lieu
 * d'une `PlayLocation` — parce que la 402.1 ne pose aucune carte et n'a donc aucune Location à
 * choisir, là où la 355.2 en offre une par Battlefield contrôlé.
 *
 * <a id="pourquoi-l-index"></a>
 * ## Pourquoi l'index de la capacité et pas la capacité elle-même
 *
 * `sourceAbilityIndex` est ce que le `ChainItem` retient (`ChainItem` `#quelle-capacite`), donc
 * c'est ce que la résolution relira pour recompiler. Une carte du corpus en porte jusqu'à deux —
 * `Renata Glasc, Mastermind` (sfd-088-221) écrit « *[1][Mind]: Draw 1* » et « *[4][Mind][Mind]
 * [Mind][Mind], Exhaust: Score 1 point* » — donc « quelle capacité » est une vraie question, et
 * l'identifiant du geste doit la porter : `activate:{instance}:{index}`.
 *
 * <a id="le-cout-est-lu-du-texte"></a>
 * ## Ce coût vient du CardAst, à l'INVERSE de celui d'une carte
 *
 * `CardCost` `#source` explique pourquoi le coût d'une **carte** se lit dans les colonnes du corpus
 * normalisé et jamais dans son artefact : ce n'est pas du texte, c'est une donnée imprimée. Le coût
 * d'une capacité activée est le contraire — la 377.1 le met **dans le texte**, « *recognized by the
 * presence of a ":" in the text of the card, preceded by a cost* », et la 404.1.a le redit du côté
 * du Process of Play. Les deux règles de rangement disent donc la même chose : le coût se lit là où
 * il est écrit.
 *
 * **Et il est plus précis que celui d'une carte**, ce qui n'était pas prévisible : l'artefact écrit
 * un nœud par symbole avec **son** domaine (`{resource: power, amount: 1, domain: mind}`), là où le
 * corpus normalisé donne un total de Power et la liste des domaines de la carte sans dire comment
 * il se répartit. L'ambiguïté des 41 cartes bi-domaine de `CardCost` `#domaine` ne se pose donc pas
 * ici — ce qui ne veut pas dire qu'elle ne peut pas apparaître autrement : une capacité dont les
 * symboles nomment **deux** domaines différents reste irreprésentable par `CardCost`, et
 * `RiftboundActivations` la refuse nommément plutôt que d'en choisir un.
 */
final readonly class RiftboundActivation
{
    /**
     * @param string              $instanceId la SOURCE — la carte qui porte la capacité, qui ne bouge pas (377.3.a.1)
     * @param int                 $abilityIndex laquelle de ses capacités (`#pourquoi-l-index`)
     * @param ActivationCosts     $costs 404.1.a — le coût écrit avant le « : » (`#le-cout-est-lu-du-texte`), dans ses DEUX familles (356.7)
     * @param CompiledEffect|null $effect ce qu'elle exécute en résolvant (407.5) ; `null` n'a aucun
     *                                    producteur aujourd'hui — la 377.1 exige un effet après le
     *                                    « : » — et le type reste nullable parce que
     *                                    `EffectCompilation` le rend ainsi
     * @param bool                $isReaction 813.1.c.2 — activable dans un **Closed State**, sur le tour de n'importe qui
     * @param bool                $isAction 806.1.c.2 — activable pendant un **Showdown**, sur le tour de n'importe qui
     * @param list<PaymentOption> $options 405.1 — les façons de payer ce coût sur CE plateau, vide
     *                                     tant que l'offre ne les a pas résolues (`#deux-temps`)
     * @param ActivationRestriction|null $restriction 377.2.b — la condition d'usage que cette
     *                                                capacité porte, `null` quand elle n'en a
     *                                                aucune (`#la-restriction-est-un-fait-de-carte`)
     * @param ActivationDiscount|null $discount 356.4.a — la remise que la capacité écrit sur SON PROPRE
     *                                    coût (`#la-remise-est-un-fait-de-carte`), `null` quand
     *                                    elle n'en écrit aucune
     */
    public function __construct(
        public string $instanceId,
        public string $cardId,
        public int $abilityIndex,
        public ActivationCosts $costs,
        public ?CompiledEffect $effect = null,
        public bool $isReaction = false,
        public bool $isAction = false,
        public array $options = [],
        public ?ActivationRestriction $restriction = null,
        public ?ActivationDiscount $discount = null,
        /**
         * <a id="empruntee"></a>
         * **479.3 — `true` quand la source JOUE le texte d'une autre carte** (task-149,
         * `Heimerdinger, Inventor`) : `$cardId` est alors la carte du TEXTE, `$instanceId` la
         * source qui s'épuise. L'identifiant d'offre gagne un segment
         * (`activate:{instance}:borrowed:{cardId}:{index}`, `RiftboundTurnActions` `#emprunte`).
         */
        public bool $borrowed = false,
        /**
         * 377.2.b / 383.1.b (task-170) — le prédicat d'`ActivationRestriction::TurnHistory`
         * (`ActivationRestriction` `#un-fait-du-tour`), `null` pour toute autre restriction.
         */
        public ?BoardPredicate $condition = null,
        /**
         * <a id="les-exemplaires"></a>
         * **136.2.c / 377.2.b — combien d'exemplaires de cette capacité la source porte** (task-190) : un
         * porteur qui a son texte N fois a N fois chaque activée ({@see \App\Plugin\Riftbound\Game\Layers\TextCopies}
         * `#la-source-unique`). Les exemplaires sont IDENTIQUES — même coût, même effet —, donc une seule
         * offre les sert tous ; ce que le nombre change est la condition d'usage (« *Use only once per
         * turn* » : N usages par tour, un par exemplaire). Posé par l'offre (`RiftboundActivations::onBoard()`).
         */
        public int $copies = 1,
        /**
         * 442.1.c.1 / 827.1.c.1 (task-200) — combien de fois la source peut être Empowered, lu sur le
         * plateau par l'offre (`PermissionGrants` `#la-borne`) et passé à la restriction
         * `not_empowered` : « *I can be [Empowered] up to three times* » (`Kayle, Justified`).
         */
        public int $empowerBound = 1,
        /**
         * <a id="accordee-par-un-effet"></a>
         * **479.3.a (task-200) — la LISTE où le rang se lit** : `granted` pour une capacité activée qu'un
         * effet actif accorde (« *give it "[A][A]: Ready me."* », `Dominus`), adressée par le rang du pas
         * de la carte qui l'accorde ({@see \App\Plugin\Riftbound\Game\Chain\AbilitySection} `#accordee`).
         * L'item de Chain la porte (`ChainItem::$sourceAbilitySection`) et la résolution la relit là.
         */
        public AbilitySection $section = AbilitySection::RulesText,
        /**
         * <a id="le-cout-de-base"></a>
         * **206.1 — l'Energy du coût de BASE de cette capacité** (task-205, `Curator of the Sands` : « *an activated
         * ability with Energy cost [7] or more* ») : l'imprimé, que `withCost()` remplace dans `$costs` par le prix
         * remisé du plateau. `null` tant qu'aucune remise ne l'a remplacé — `$costs` porte alors l'imprimé lui-même.
         * Il voyage jusqu'au fait `ability_activated` (`EventFact::BaseEnergyCost`).
         */
        public ?int $baseEnergy = null,
        /**
         * <a id="deux-formes"></a>
         * **818.1.c.3 — les FORMES du coût quand il s'écrit « *[A] or exhaust a friendly unit* »** (task-219,
         * `Blade of the Exile`) : une forme par alternative, chacune un `ActivationCosts` complet. Vide pour toute
         * capacité à un seul coût — et pour un « *pay either cost* » de ressources seules, que le paiement tranche
         * (`CardCost` `#lune-ou-lautre-forme`). L'offre sert UNE activation par forme (`#la-forme-retenue`).
         *
         * @var list<ActivationCosts>
         */
        public array $forms = [],
        /**
         * <a id="la-forme-retenue"></a>
         * **818.1.c.3 — la forme que CETTE offre paie** (task-219), son rang dans `$forms`, `null` quand il n'y en a
         * pas. Elle voyage dans l'identifiant (`activate:{instance}:{index}@{forme}`, `RiftboundTurnActions`
         * `#la-forme-dun-cout`) et sur l'item (`ChainItem::COST_FORM`), et tout lecteur d'un item la relit par
         * `forItem()` — la recompilation rend les deux formes, l'item dit laquelle a été déclarée (355.15).
         */
        public ?int $form = null,
    ) {
    }

    /**
     * `#deux-formes` — les activations que l'offre sert : une par forme, ou celle-ci quand le coût n'en a qu'une.
     *
     * @return non-empty-list<self>
     */
    public function offeredForms(): array
    {
        if ($this->forms === []) {
            return [$this];
        }

        return array_map(fn (int $rank): self => $this->withForm($rank), array_keys($this->forms));
    }

    /** `#la-forme-retenue` — cette activation, sous la forme que l'item a déclarée (`null` : la seule). */
    public function forItem(ChainItem $item): self
    {
        $form = $item->choice(ChainItem::COST_FORM);

        return $this->forms === [] || !is_int($form) || !isset($this->forms[$form]) ? $this : $this->withForm($form);
    }

    /** `#la-forme-retenue` — cette activation, payée sous la forme de ce rang. */
    private function withForm(int $rank): self
    {
        return new self(...array_merge(get_object_vars($this), ['costs' => $this->forms[$rank], 'form' => $rank]));
    }

    /** `#le-cout-de-base` — 206.1 : jamais le prix remisé que `withCost()` a posé. */
    public function baseEnergy(): int
    {
        return $this->baseEnergy ?? $this->costs->resources->energy;
    }

    /** `#accordee-par-un-effet` — la même capacité, lue dans une autre liste. */
    public function inSection(AbilitySection $section): self
    {
        return new self(
            $this->instanceId,
            $this->cardId,
            $this->abilityIndex,
            $this->costs,
            $this->effect,
            $this->isReaction,
            $this->isAction,
            $this->options,
            $this->restriction,
            $this->discount,
            $this->borrowed,
            $this->condition,
            $this->copies,
            $this->empowerBound,
            $section,
            $this->baseEnergy,
            forms: $this->forms,
            form: $this->form,
        );
    }

    /** 479.3 — la même capacité, jouée par une AUTRE source qui l'emprunte (`#empruntee`). */
    public function borrowedBy(string $sourceInstanceId): self
    {
        return new self(
            $sourceInstanceId,
            $this->cardId,
            $this->abilityIndex,
            $this->costs,
            $this->effect,
            $this->isReaction,
            $this->isAction,
            $this->options,
            $this->restriction,
            $this->discount,
            true,
            $this->condition,
            $this->copies,
            $this->empowerBound,
            $this->section,
            $this->baseEnergy,
            forms: $this->forms,
            form: $this->form,
        );
    }

    /**
     * <a id="la-remise-est-un-fait-de-carte"></a>
     * **404 — le coût RÉSOLU de cette capacité sur CE plateau** (`#deux-temps`, une troisième fois).
     *
     * `$costs` porte l'**imprimé**, fait de la carte ; ce que la 356.4 en retire dépend du plateau,
     * donc il se calcule là où tous les coûts se calculent
     * ({@see \App\Plugin\Riftbound\Game\Play\CostResolver} `#la-remise-imprimee`) et se **pose**
     * ici, une fois, par l'énumérateur qui tient le plateau. Les quatre lecteurs du nombre —
     * `cost()`, `coveredByPool()`, le journal et `PlayCard::complete()` — lisent alors le même
     * sans savoir qu'une remise existe.
     *
     * Les coûts NON standard ne bougent pas : la 356.4 ne remise que des ressources (356.4.b).
     */
    public function withCost(CardCost $resolved): self
    {
        return new self(
            $this->instanceId,
            $this->cardId,
            $this->abilityIndex,
            // Les composantes qui DÉSIGNENT voyagent toutes : en perdre une ici rendrait une
            // capacité remisée gratuite de ce qu'elle demandait (417.6, 423, 429.1.a).
            new ActivationCosts(
                $resolved,
                $this->costs->nonStandard,
                $this->costs->xp,
                $this->costs->recycle,
                $this->costs->discard,
                $this->costs->kill,
                // task-201 — les trois composantes qui désignent et que la remise perdait : une capacité
                // remisée par un lieu (`Risen Altar`) garde ce qu'elle fait désigner.
                $this->costs->spendBuff,
                $this->costs->exhaust,
                $this->costs->returned,
                $this->costs->banished,
            ),
            $this->effect,
            $this->isReaction,
            $this->isAction,
            $this->options,
            $this->restriction,
            $this->discount,
            $this->borrowed,
            $this->condition,
            $this->copies,
            $this->empowerBound,
            $this->section,
            $this->baseEnergy(),
            forms: $this->forms,
            form: $this->form,
        );
    }

    /**
     * <a id="la-restriction-est-un-fait-de-carte"></a>
     * **La condition d'usage est un fait de la CARTE, sa satisfaction un fait du PLATEAU.**
     *
     * C'est `#deux-temps` appliqué une seconde fois, et c'est ce qui décide de sa place : quelle
     * condition une capacité porte se lit dans l'artefact et se mémorise (377.2.b, 827.1.c.1) ;
     * *si elle est vraie* change au premier Empower et se relit à chaque requête. Le champ porte
     * donc la **question** et jamais sa réponse — {@see ActivationRestriction::satisfiedBy()} est
     * le seul endroit qui la pose, et ses trois appelants l'appellent plutôt que de la refaire.
     *
     * **`null` veut dire « aucune condition » et jamais « je ne sais pas »** : une forme que le
     * compilateur ne sait pas lire ne devient pas `null`, elle **refuse** la capacité par son nom
     * (`RiftboundEffectCompiler` `#restriction-lue`). Un `null` d'aveu aurait offert un geste que la
     * règle interdit.
     */
    public function restrictionIsMet(Boardgame $game, CardInstance $source): bool
    {
        if ($this->restriction === ActivationRestriction::TurnHistory) {
            // `ActivationRestriction` `#un-fait-du-tour` — « *you've …* » : le siège de la source.
            return $this->condition?->isSatisfiedBy($game, $source->controllerIndex(), $source->instanceId) ?? false;
        }

        // <a id="deux-conditions"></a>
        // 377.2.b (task-199) — une fréquence ET un fait du tour (`Hungry Wolf`) : le prédicat d'abord,
        // puis la restriction, toutes deux vraies.
        if ($this->condition !== null
            && !$this->condition->isSatisfiedBy($game, $source->controllerIndex(), $source->instanceId)
        ) {
            return false;
        }

        return $this->restriction === null
            || $this->restriction->satisfiedBy($game, $source, $this->abilityIndex, $this->copies, $this->empowerBound);
    }

    /**
     * <a id="deux-temps"></a>
     * **Ce que le corpus sait, puis ce que le plateau ajoute.** `RiftboundEffectCompiler::
     * activations()` construit cet objet depuis l'artefact seul — coût, effet, permissions — parce
     * que ce sont des faits de la **carte**, vrais dans toute partie. Les façons de payer sont un
     * fait du **plateau**, que seule `RiftboundActivations::of()` connaît.
     *
     * Les deux temps sont séparés pour la raison qui sépare déjà `compile()` de `verdicts()` : une
     * compilation est une fonction pure d'un `cardId` et se mémorise, une payabilité change à
     * chaque rune tapée. Les fondre ferait relire le corpus à chaque requête.
     *
     * @param non-empty-list<PaymentOption> $options
     */
    public function withOptions(array $options): self
    {
        return new self(
            $this->instanceId,
            $this->cardId,
            $this->abilityIndex,
            $this->costs,
            $this->effect,
            $this->isReaction,
            $this->isAction,
            $options,
            $this->restriction,
            $this->discount,
            $this->borrowed,
            $this->condition,
            $this->copies,
            $this->empowerBound,
            $this->section,
            $this->baseEnergy,
            forms: $this->forms,
            form: $this->form,
        );
    }

    /**
     * `#deux-conditions` (task-199) — la condition d'usage qui MANQUE : le fait du tour quand c'est lui
     * (`TurnHistory`), la restriction de la capacité sinon. Le motif grisé d'une capacité à deux
     * conditions nomme ainsi celle qui bloque, jamais l'autre.
     */
    public function unmetRestriction(Boardgame $game, CardInstance $source): ?ActivationRestriction
    {
        if ($this->condition !== null && $this->restriction !== ActivationRestriction::TurnHistory
            && !$this->condition->isSatisfiedBy($game, $source->controllerIndex(), $source->instanceId)
        ) {
            return ActivationRestriction::TurnHistory;
        }

        return $this->restriction;
    }

    /** `#deux-conditions` — la même capacité, grisée sous la condition qui lui manque. */
    public function restrictedBy(?ActivationRestriction $restriction): self
    {
        return new self(
            $this->instanceId,
            $this->cardId,
            $this->abilityIndex,
            $this->costs,
            $this->effect,
            $this->isReaction,
            $this->isAction,
            $this->options,
            $restriction,
            $this->discount,
            $this->borrowed,
            $this->condition,
            $this->copies,
            $this->empowerBound,
            $this->section,
            $this->baseEnergy,
            forms: $this->forms,
            form: $this->form,
        );
    }

    /** 442.1.c.1 — la borne d'Empower de la source, lue sur le plateau (`$empowerBound`). */
    public function withEmpowerBound(int $empowerBound): self
    {
        return new self(
            $this->instanceId,
            $this->cardId,
            $this->abilityIndex,
            $this->costs,
            $this->effect,
            $this->isReaction,
            $this->isAction,
            $this->options,
            $this->restriction,
            $this->discount,
            $this->borrowed,
            $this->condition,
            $this->copies,
            $empowerBound,
            $this->section,
            $this->baseEnergy,
            forms: $this->forms,
            form: $this->form,
        );
    }

    /** `#les-exemplaires` — la même capacité, portée `$copies` fois par sa source. */
    public function withCopies(int $copies): self
    {
        return new self(
            $this->instanceId,
            $this->cardId,
            $this->abilityIndex,
            $this->costs,
            $this->effect,
            $this->isReaction,
            $this->isAction,
            $this->options,
            $this->restriction,
            $this->discount,
            $this->borrowed,
            $this->condition,
            $copies,
            $this->empowerBound,
            $this->section,
            $this->baseEnergy,
            forms: $this->forms,
            form: $this->form,
        );
    }

    /**
     * **Le Rune Pool couvre-t-il déjà ce coût ?** (405.1)
     *
     * Le pendant exact de `RiftboundPlayableCard::coveredByPool()`, et le même critère pour la même
     * raison : c'est lui qui décide si l'activation s'achève dans son pas ou si la partie s'arrête
     * pour demander (`RiftboundActivateAction` `#un-ou-deux-pas`). Une option **vide** veut dire
     * « rien à taper » — c'est la même question que
     * {@see RiftboundPlayableCard::coveredByPool()} `#pas-la-premiere` pose pour une carte.
     *
     * Elle porte sur l'**ENSEMBLE** des options et jamais sur la première : un coût à Power sans
     * domaine (135.2.e.5, `[A][A]` sur `Butcher of the Sands`) fait énumérer une répartition par
     * domaine, dont l'ordre est celui de `ksort` — arbitraire. Lire `options[0]` laissait donc une
     * activation Pending sur un pool qui la couvrait, et le pas suivant LEVAIT
     * (`RiftboundAdvanceSession` `#et-il-leve-encore`). Mesuré par `Renekton Draft`, dont la Legend
     * est la première capacité à `[A][A]` qu'une partie ait offerte.
     */
    public function coveredByPool(): bool
    {
        foreach ($this->options as $option) {
            if ($option->isEmpty()) {
                return true;
            }
        }

        return false;
    }

    /** 357.1 — la part que le Rune Pool paie, raccourci des trois lecteurs qui ne veulent qu'elle. */
    /**
     * **Cette capacité porte-t-elle la permission que le moment EXIGE ?** (806.1.c.2, 813.1.c.2)
     *
     * <a id="reaction-porte-action"></a>
     * La 813.1.b dit que « *Reaction grants the corresponding card or effect **all abilities and
     * permissions of Action*** », donc une `[Reaction]` répond `true` aux deux — c'est déjà ce que
     * `RiftboundEffectCompiler::activations()` écrit dans `$isAction`, et cette méthode ne fait que
     * le rendre lisible sous le nom de la règle plutôt que sous celui d'un booléen.
     *
     * L'inverse est faux et c'est ce qui rend les deux fenêtres distinctes : une `[Action]` nue ne
     * répond pas `true` à `Reaction`, donc elle ne peut pas s'activer sur une Chain (338.1.a.2).
     */
    public function carries(ActivationPermission $permission): bool
    {
        return match ($permission) {
            ActivationPermission::Reaction => $this->isReaction,
            ActivationPermission::Action => $this->isAction,
        };
    }

    /**
     * **La permission à INVOQUER pour activer celle-ci hors de la Main Phase**, celle que
     * `PlayCard::activate()` reçoit et vérifie contre le moment.
     *
     * La plus large en premier : une `[Reaction]` est aussi une Action (813.1.b), et l'invoquer
     * sous le nom d'Action la ferait refuser sur une Chain non vide alors que la 813.1.c.2 l'y
     * autorise. `null` quand elle n'en porte aucune — la 381 est alors le seul chemin.
     */
    public function permission(): ?ActivationPermission
    {
        if ($this->isReaction) {
            return ActivationPermission::Reaction;
        }

        return $this->isAction ? ActivationPermission::Action : null;
    }

    public function cost(): CardCost
    {
        return $this->costs->resources;
    }

    /**
     * **357.2 — les coûts que la source paie avec elle-même**, dans l'ordre du texte.
     *
     * @return list<ActivationCost>
     */
    public function nonStandardCosts(): array
    {
        return $this->costs->nonStandard;
    }

    /**
     * **730.2 — l'XP que le CONTRÔLEUR dépense**, `0` quand la capacité n'en demande pas.
     *
     * Il voyage à part des trois autres coûts non standard parce que la 731 en fait une ressource
     * du joueur et non un Game Object (`ActivationCosts` `#lxp-nest-pas-un-cout-de-soi`).
     */
    public function xpCost(): int
    {
        return $this->costs->xp;
    }
}
