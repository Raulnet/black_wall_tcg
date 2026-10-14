<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Ast\Grammar\TriggerSubject;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Effect\Condition\AllOf;
use App\Plugin\Riftbound\Game\Effect\Condition\BoardPredicate;
use App\Plugin\Riftbound\Game\Phase;
use App\Plugin\Riftbound\Game\Play\TargetController;
use App\Plugin\Riftbound\Game\Trigger\EventFacts;
use App\Plugin\Riftbound\Game\Trigger\EventQualifier;
use App\Plugin\Riftbound\Game\Trigger\GameEvent;
use App\Plugin\Riftbound\Game\Trigger\SubjectCondition;
use App\Plugin\Riftbound\Game\Trigger\TriggerDesignation;
use App\Plugin\Riftbound\Game\Trigger\TriggerOrigin;
use App\Plugin\Riftbound\Game\ZoneId;

/**
 * **Une capacité déclenchée que ce moteur sait faire partir** — l'artefact CardAst réduit à ce que
 * le détecteur compare, et rien de plus.
 *
 * <a id="pourquoi-typé"></a>
 * ## Pourquoi une classe plutôt que le nœud `trigger` tel quel
 *
 * `RiftboundEffectCompiler` est le seul endroit du dépôt qui lise la forme d'un artefact ; le
 * détecteur, lui, tourne sur un plateau. Rendre le tableau brut ferait lire la même forme à deux
 * classes, et c'est exactement ainsi que « vérifié à la compilation » et « évalué à l'exécution »
 * finissent par ne plus dire la même chose — un filtre refusé d'un côté, ignoré de l'autre, et une
 * capacité qui part quand elle ne devrait pas.
 *
 * **La garantie porte donc sur cette classe** : un `TriggerListener` n'existe que si tout ce qu'il
 * transporte est évaluable. Un champ que le compilateur ne sait pas honorer n'arrive pas ici
 * amputé, il fait refuser la carte (`EffectCompilationRefusal::UnsupportedTrigger`).
 *
 * <a id="source"></a>
 * ## `self` et `here` posent deux questions et ce moteur y répond pareil
 *
 * `object: self` demande « l'événement est-il arrivé à **moi** » (383.4.a, la Play Effect) ;
 * `location: here` demande « est-ce arrivé **là où je suis** » (359.3.f.1). Les deux se comparent
 * aujourd'hui au même identifiant, parce que les seules capacités `here` du corpus vivent **sur**
 * le battlefield dont elles parlent — un battlefield est sa propre localité. Elles cesseront de
 * coïncider le jour où une unité présente à un battlefield portera un `here`, ce qui demande que
 * quelque chose sache ranger des unités à un battlefield (task-06). `requiresTheSource()` porte la
 * réponse commune, les deux champs restent distincts pour que ce jour-là se voie.
 *
 * <a id="source-ou-participant"></a>
 * **⚠️ Et ce jour-là est ARRIVÉ à moitié, le 2026-08-26 (task-40, tranche 2).** Un fait de joueur —
 * un Conquer (471.1), un Combat gagné (468.3), une désignation posée (466.2.c.3) — porte sa
 * **localité** en source et les objets qui en **héritent** à côté (`EmittedEvent`
 * `#participants`) : sur le même événement, une unité répond `self` par la liste des participants
 * et un Battlefield répond `here` par la source. Ce que ce docblock annonçait s'est donc produit
 * sans que la réponse commune de `requiresTheSource()` cesse d'être exacte — c'est l'ÉVÉNEMENT qui
 * a gagné de quoi répondre aux deux, pas le listener qui a dû les séparer.
 */
final readonly class TriggerListener
{
    /**
     * <a id="au-dessus-de-chaque-autre"></a>
     * **710 / 383.2.c (task-212) — « *a unit with Might greater than each other unit on the board* »** (`Titanic
     * Shrine`) : la clef de `$statFloors` qui ne nomme pas un coût imprimé mais la MARGE de la Might courante de
     * l'objet du fait sur la plus haute des autres unités du Board, lue à la détection (383.2.c : après que le fait
     * a été traité, donc l'unité jouée est sur le Board). « *greater than* » est une marge d'au moins 1 ; sans autre
     * unité, la comparaison à « *chaque* autre » est vraie. Lue par `RiftboundTriggerDetector` `#la-marge`.
     */
    public const MIGHT_MARGIN = 'might_over_each_other_unit';

    /**
     * @param int                 $abilityIndex le rang de la capacité dans `abilities[]` de l'artefact — ce que `ChainItem::$sourceAbilityIndex` porte
     * @param list<GameEvent>     $events       les événements écoutés (383.2.a) — jamais vide en pratique, un déclenchement qui n'en nomme aucun étant refusé à la compilation
     * @param string              $role         `reference.role` — `controller` (« c'est arrivé à toi ») ou `self` (« c'est arrivé à moi »), les deux que ce moteur sache comparer et qui se comparent pareil (`RiftboundEffectCompiler` `#role-self`)
     * @param string              $object       une constante `TriggerSubject::OBJECT_*`
     * @param string              $location     une constante `TriggerSubject::LOCATION_*`
     * @param list<string>        $cardTypeIds  les classifications acceptables de l'objet, `[]` si le sujet n'en restreint aucune
     * @param array<string, int>  $statFloors   `stat => minimum`, le `>=` de la 383 sur un coût imprimé
     * @param bool $requiresEmpowered 828.1.c — cette capacité n'est ACTIVE que tant que sa source porte le statut Empowered (`#dependante`)
     * @param bool $requiresLegion 812.1.c — cette capacité n'est ACTIVE que si son contrôleur a Finalized une AUTRE carte ce tour (`#dependante`)
     * @param string|null $turnOwner `self`/`opponent` — la 304 lue relativement au contrôleur, ou `null` quand la clause n'en dit rien (`#circonstances`)
     * @param string|null $window `showdown` (308.1) / `combat` (466), ou `null`
     * @param int|null $ordinal 383.1 — « *the [Nth] time … each turn* », le rang que le registre du tour départage (`#ordinal`), ou `null` quand la capacité part à chaque fois
     * @param TargetController|null $controller 740.1.a — le contrôleur que l'OBJET du fait doit avoir, lu relativement à la source (`#le-controleur-de-lobjet`), ou `null` quand le sujet n'en dit rien
     * @param list<SubjectCondition> $conditions les prédicats nommés que l'objet doit satisfaire (`#les-predicats-nommes`), `[]` quand le sujet n'en pose aucun
     * @param bool $excludesSelf 740.1.a — « *another* » : l'objet du fait ne doit pas être la source (`#autre-que-moi`)
     * @param list<self> $alternatives 383.2.a — les AUTRES clauses de la même Condition (`#alternatives`), `[]` quand la carte n'en écrit qu'une
     */
    public function __construct(
        public int $abilityIndex,
        public array $events,
        public string $role,
        public string $object,
        public string $location,
        public array $cardTypeIds = [],
        public array $statFloors = [],
        public bool $requiresEmpowered = false,
        public bool $requiresLegion = false,
        public ?string $turnOwner = null,
        public ?string $window = null,
        public ?int $ordinal = null,
        public ?TargetController $controller = null,
        public array $conditions = [],
        public bool $excludesSelf = false,
        public array $alternatives = [],
        /** @var list<EventQualifier> task-98 — les CIRCONSTANCES DU FAIT, confrontées à sa charge utile */
        public array $qualifiers = [],
        /**
         * <a id="la-condition"></a>
         * **383.2.a — le « *if* » que la CAPACITÉ porte**, relu à la DÉTECTION.
         *
         * ```
         * 383.2.a.   The Condition is the clause with When, At, or the Nth Time.
         * 383.2.c.1. An ability is only able to trigger while it is active.
         * ```
         *
         * ⚖️ **n°1 de la task-118 (option A)** : une condition fait partie de la Condition de
         * déclenchement, donc une déclenchée dont elle est fausse **ne part pas** — elle n'est pas
         * posée sur la Chain puis retirée. C'est la place des deux drapeaux voisins
         * (`#dependante`, `#la-812-1-c`), et pour la même raison : ce qui est gardé n'est pas
         * l'événement mais l'**oreille**.
         *
         * **Elle porte sur TOUTES les clauses** — la 383.2.a met les alternatives dans la
         * Condition et la condition PAR-DESSUS elle : le détecteur la lit donc avant de poser la
         * moindre question de clause, et une alternative n'en porte jamais une à elle.
         *
         * `null` quand la carte n'en écrit aucune ; le prédicat est un {@see BoardPredicate} de la
         * task-84, évalué sur la SOURCE (740.1.a pour son contrôleur, 359.3.f.1 pour son « *here* »).
         */
        public ?BoardPredicate $condition = null,
        /**
         * <a id="lorigine"></a>
         * **420.1.a / 811 — D'OÙ la carte jouée devait partir**, ou `null` quand la clause n'en dit
         * rien.
         *
         * La QUATRIÈME circonstance lue ({@see TriggerOrigin}), et la seule qui n'interroge ni le
         * plateau ni le registre : ce qui répond est le fait lui-même, comme pour les `qualifiers`
         * de la task-98 — d'où sa place à côté d'eux dans `matchesOne()` et non dans
         * `underTheRightCircumstances()`.
         */
        public ?TriggerOrigin $origin = null,
        /**
         * <a id="la-designation"></a>
         * **740.2.a / 740.2.b — « *attacks or defends ALONE* », « *one on one* »** (task-145), ou
         * `null` quand la clause n'en dit rien.
         *
         * La CINQUIÈME circonstance lue ({@see TriggerDesignation}), et la seule qui interroge
         * l'OBJET du fait sur le plateau : l'unité que la 323.2 vient de désigner, lue à la
         * détection — le Board du fait (`TriggerDesignation` `#lu-a-la-detection`).
         */
        public ?TriggerDesignation $designation = null,
        /**
         * <a id="depuis-ici"></a>
         * **421.1 — « *When a unit moves FROM here* »** (task-154) : le fait n'est pas arrivé LÀ
         * où est la source mais en est PARTI. Il ne se compare donc pas à l'objet du fait
         * (`requiresTheSource()` ne le demande plus) mais à la Location qu'il a quittée, que le
         * cri porte (`EventFact` `#dou-part-le-move`). Deux occupants au corpus : `Back-Alley Bar`
         * (un Battlefield, « *here* ») et `Stealthy Pursuer` (une unité, « *my location* »).
         *
         * **Le lieu dit QUELLE Origine** (449.1, task-168) : « *here* » compare la Location quittée à
         * celle de la source, « *a battlefield* » (`Harpoon Squad`, « *When I move from a
         * battlefield* ») demande seulement qu'elle soit un Battlefield (`requiresABattlefield()`,
         * lu sur l'Origine et non sur la Destination). Un Recall n'est pas un Move (458.1) et ne
         * crie rien ici.
         */
        public bool $departsFromHere = false,
        /**
         * <a id="la-premiere-de-la-partie"></a>
         * **115.2 / 485.7 — « *each player's FIRST Beginning Phase* »** (task-155) : le fait ne
         * part que si le siège dont la phase commence n'a encore jamais channelé
         * (`RiftboundEffectCompiler` `#la-premiere-de-la-partie`). Deux occupants au corpus :
         * `Obelisk of Power` et `The Arena's Greatest`.
         */
        public bool $firstOfTheGame = false,
        /**
         * <a id="sans-ce-tag"></a>
         * **133.8.a / 187.1 — « *another NON-Recruit unit you control* »** (task-158) : les tags que
         * l'objet du fait ne doit PAS porter, en `originId` (`TagVocabulary`). Lus sur ses tags
         * IMPRIMÉS ou déclarés (un token porte ceux que sa 187 écrit), une caractéristique que le
         * changement de zone ne fait pas tomber — donc lisible au look-back d'une mort. `[]` quand
         * le sujet n'en nie aucun. Occupant : `Viktor, Leader` ×2, sans qui la capacité bouclerait
         * sur ses propres Recruits.
         *
         * @var list<string>
         */
        public array $lacksTags = [],
        /**
         * <a id="avec-ce-tag"></a>
         * **150.2 — « *another DRAGON* »** (task-182) : les tags que l'objet du fait doit TOUS porter,
         * en `originId` (`TagVocabulary`), lus comme `#sans-ce-tag` sur ses tags imprimés ou déclarés.
         * `[]` quand le sujet n'en exige aucun. Occupant : `Gentle Gemdragon` (« *When you play me or
         * another Dragon* »).
         *
         * @var list<string>
         */
        public array $tags = [],
        /**
         * <a id="depuis-le-trash"></a>
         * **385.2 — une déclenchée qui écoute DEPUIS LE TRASH, et seulement de là** (task-158) :
         * « *When you conquer, you may discard 1 to return this from your trash to your hand* »
         * (`Super Mega Death Rocket!`, l'exemple même de la 385.2). La capacité « *self-describe[s]
         * its context* » : son effet agit sur « *this* » depuis le Trash, et c'est ce qui la fait
         * écouter là — le compilateur le lit sur l'effet (`RiftboundEffectCompiler`
         * `#le-trash-se-decrit`), le détecteur balaie les Trashes pour elle seule.
         *
         * **383.2.c.1 — et la clause dont le fait POSE la source au Trash** (task-178) : « *When
         * you discard me* » (`Flame Chompers`) se remplit à l'instant où la carte y entre, et c'est
         * de là qu'elle l'évalue ; le compilateur le lit sur la Condition
         * (`RiftboundEffectCompiler` `#elle-arrive-au-trash`, `#elle-arrive-au-trash` ci-dessous).
         */
        public bool $listensFromTrash = false,
        /**
         * <a id="lattache-a-moi"></a>
         * **435 / 818.2.a — les TAGS que la carte ATTACHÉE doit porter** (task-165, « *When you
         * attach an Equipment to me* »), `[]` partout ailleurs : le fait `attach` porte l'attaché en
         * source et le Top-Most en participant, donc « *me* » se reconnaît par le participant et
         * « *an Equipment* » se lit sur la source (`RiftboundEffectCompiler` `#lattache-a-moi`).
         *
         * @var list<string>
         */
        public array $attachedTags = [],
        /**
         * <a id="n-fois-par-tour"></a>
         * **383.3.e — « *Once each turn, when …* »** (task-184, `Pyke, Returned`) : combien de fois
         * la capacité peut être ACCOMPLIE par tour, ou `null` quand la carte n'en borne rien.
         *
         * ```
         * 383.3.e.1. Such a Triggered Ability will only be performed the specified number of times
         *            each turn. If its trigger condition would be fulfilled and it has already been
         *            performed that many times, it does not trigger.
         * ```
         *
         * Le détecteur compte au registre du tour, sous la clef qui compte déjà les activées bornées
         * de la 377.2.b (`TurnLedger` `#les-capacites-utilisees`) : la déclenchée est notée À SON
         * DÉPART, ce qui n'est « *performed* » que pour une capacité qui ne peut ni être déclinée
         * (383.3.e.2) ni perdre sa cible (383.3.a.2) — le compilateur n'admet la borne que pour
         * elles (`RiftboundEffectCompiler` `#une-fois-par-tour`).
         */
        public ?int $perTurn = null,
        /**
         * <a id="pendant-ta-phase"></a>
         * **383.1 / 315 — « *The first time a friendly unit dies DURING YOUR BEGINNING PHASE each turn* »**
         * (task-185, `Shard of Undoing`) : le rang ne compte que les faits criés pendant cette phase
         * (`TurnLedger` `#la-phase-dun-fait`), et la capacité ne part que pendant elle, au tour de son
         * contrôleur (« *your* », 304). `null` : toute phase. Posé seulement avec `$ordinal`.
         */
        public ?Phase $ordinalPhase = null,
        /**
         * <a id="la-190-6-c"></a>
         * **190.6.c — la capacité est contrôlée par le joueur qui a produit le FAIT** (task-187) : un
         * Battlefield dont le texte nomme le joueur qui choisit (« *When a player plays a spell, THEY
         * MAY …* », `Abandoned Hall`). Le détecteur pose l'item au siège du fait et non au contrôleur
         * du lieu ({@see ChooserControlsShape} `#le-joueur-qui-choisit-controle`).
         */
        public bool $controlledByPlayerOfEvent = false,
        /**
         * <a id="sans-cet-etat"></a>
         * **185.1 — « *a NON-TOKEN unit* »** (task-187, `Star Spring`) : les prédicats nommés que
         * l'objet du fait ne doit PAS satisfaire, le dual de `$conditions`. Le compilateur n'y admet
         * qu'un état qui survit au changement de zone (`is_token`).
         *
         * @var list<SubjectCondition>
         */
        public array $lacksConditions = [],
        /**
         * <a id="que-tu-possedes"></a>
         * **127.1 — « *When you banish a card YOU OWN* »** (`Master of Shadows`, task-200) : le
         * PROPRIÉTAIRE de l'objet du fait doit être le contrôleur de la source. La propriété ne
         * change jamais (127.1), donc elle se relit au look-back sur un objet déjà banni.
         */
        public bool $ownedByController = false,
        /**
         * <a id="avec-ce-mot-clef"></a>
         * **830.3 — « *When you play a gear WITH [DEPLOY]* »** (`Exemplar of Demacia`, task-222) : le mot-clef que
         * l'objet du fait doit porter, une caractéristique (830.3) relue sur lui par `KeywordsResolver::has()`.
         */
        public ?\App\Plugin\Riftbound\Game\Layers\TriggeredKeyword $keyword = null,
        /**
         * <a id="un-sujet-de-groupe"></a>
         * **383.4.e / 383.4.e.2.a — « *When ONE OR MORE friendly units attack here* »** (`Demacian Standard`,
         * task-227, CardAst `at_least 1` sur le sujet) : la capacité part UNE fois pour les objets d'un même ACTE, et
         * non une fois par objet ; l'item porte le LOT (`EventIdentity` `#le-lot`), que « *one of them* » désigne.
         * Un acte est ce qu'un point d'émission déclare (`EmittedEvent` `#un-acte`) ; un fait qui n'en déclare aucun
         * est son propre acte, donc un sujet de groupe y part comme avant, une fois par fait.
         */
        public bool $group = false,
        /**
         * <a id="a-lacceptation"></a>
         * **383.3.e.2.a — l'usage du tour s'inscrit à l'ACCEPTATION, jamais au départ** (task-232, `Seraphine,
         * Inspiring` : « *Once each turn, when …, YOU MAY draw 1* »). Le détecteur compte toujours au registre
         * (`#n-fois-par-tour`) mais n'y note rien : c'est le geste qui accepte le « *you may* » qui l'écrit (`PlayCard`
         * `#lusage-a-lacceptation`), et un refus le laisse vide (383.3.e.2.b). Deux faits du même drain avant toute
         * réponse font partir deux items ; le second accepté est alors un second usage — nommé, aucun site du corpus
         * n'épuise deux actes de trois unités sans qu'une Chain ne résolve entre eux.
         */
        public bool $countedOnAcceptance = false,
    ) {
    }

    /** `#a-lacceptation` — la même oreille, dont l'usage s'inscrit quand son contrôleur accepte. */
    public function countedOnAcceptance(): self
    {
        return new self(...[...get_object_vars($this), 'countedOnAcceptance' => true]);
    }

    /** `#un-sujet-de-groupe` — la même oreille, qui part une fois par acte. */
    public function asAGroup(): self
    {
        return new self(...[...get_object_vars($this), 'group' => true]);
    }

    /** `#que-tu-possedes` — l'objet du fait appartient-il au contrôleur de la source ? */
    public function admitsOwner(int $sourceController, int $objectOwner): bool
    {
        return !$this->ownedByController || $sourceController === $objectOwner;
    }

    /** `#la-190-6-c` — la même oreille, dont l'item part au siège du fait. */
    public function controlledByThePlayerOfEvent(): self
    {
        return new self(...[...get_object_vars($this), 'controlledByPlayerOfEvent' => true]);
    }

    /** `#pendant-ta-phase` — le même rang, borné à une phase du tour de son contrôleur. */
    public function withOrdinalPhase(Phase $phase): self
    {
        return new self(...[...get_object_vars($this), 'ordinalPhase' => $phase]);
    }

    /** `#n-fois-par-tour` — la même oreille, bornée à N départs par tour. */
    public function withPerTurn(int $times): self
    {
        return new self(
            $this->abilityIndex,
            $this->events,
            $this->role,
            $this->object,
            $this->location,
            $this->cardTypeIds,
            $this->statFloors,
            requiresEmpowered: $this->requiresEmpowered,
            requiresLegion: $this->requiresLegion,
            turnOwner: $this->turnOwner,
            window: $this->window,
            ordinal: $this->ordinal,
            controller: $this->controller,
            conditions: $this->conditions,
            excludesSelf: $this->excludesSelf,
            alternatives: $this->alternatives,
            qualifiers: $this->qualifiers,
            condition: $this->condition,
            origin: $this->origin,
            designation: $this->designation,
            departsFromHere: $this->departsFromHere,
            firstOfTheGame: $this->firstOfTheGame,
            lacksTags: $this->lacksTags,
            tags: $this->tags,
            listensFromTrash: $this->listensFromTrash,
            attachedTags: $this->attachedTags,
            perTurn: $times,
            ordinalPhase: $this->ordinalPhase,
            controlledByPlayerOfEvent: $this->controlledByPlayerOfEvent,
            lacksConditions: $this->lacksConditions,
            ownedByController: $this->ownedByController,
            keyword: $this->keyword,
            group: $this->group,
            countedOnAcceptance: $this->countedOnAcceptance,
        );
    }

    /**
     * **420.1.a / 811 — ce fait vient-il de la zone que la clause nomme ?**
     *
     * `true` quand la clause n'en nomme aucune, la stance d'`admitsTheFacts()` : une circonstance
     * absente n'exclut rien. La comparaison vit sur {@see TriggerOrigin} plutôt qu'ici, parce que
     * « *from face down* » et « *from [Hidden]* » sont deux impressions d'une seule zone et que
     * l'égalité est une propriété du vocabulaire (`TriggerOrigin` `#deux-mots-un-fait`).
     */
    public function admitsTheOrigin(?ZoneId $playedFrom): bool
    {
        return $this->origin === null || $this->origin->admits($playedFrom);
    }

    /**
     * <a id="les-qualifiers"></a>
     * **Ce fait remplit-il TOUTES les circonstances que la carte écrit ?** (task-98)
     *
     * Un `and` et pas un `or` : deux qualifiers sur une même clause sont deux exigences de la même
     * phrase (« *When I conquer after an attack* » plus un autre), et aucune carte du corpus n'en
     * porte deux — la boucle le tient quand même, parce que la 383.2.a met les **alternatives**
     * ailleurs (`#alternatives`).
     */
    public function admitsTheFacts(EventFacts $facts = new EventFacts()): bool
    {
        foreach ($this->qualifiers as $qualifier) {
            if (!$qualifier->isSatisfiedBy($facts)) {
                return false;
            }
        }

        return true;
    }

    /**
     * <a id="alternatives"></a>
     * **383.2.a — une Condition, PLUSIEURS clauses**, et un écouteur par clause.
     *
     * ```
     * 383.2.a.  The Condition is the clause with When, At, or the Nth Time.
     * 383.3.a.3 … Ornn, Blacksmith reads "When you play me or when I hold, …" …
     * 383.1.    … An ability triggers once for each time its condition is met …
     * ```
     *
     * Une alternative est un `TriggerListener` **complet** et non un champ de plus, pour la raison
     * qui fait exister cette classe (`#pourquoi-typé`) : elle porte son événement, son rôle, son
     * sujet, son lieu et ses circonstances, et le détecteur lui pose **exactement** les mêmes
     * questions qu'à la clause de tête — une seconde façon de comparer serait une seconde chose à
     * tenir d'accord.
     *
     * **Elles ne s'emboîtent pas** : `alternatives` d'une alternative est toujours `[]`, la
     * grammaire n'écrivant qu'un niveau (aucune carte du corpus n'écrit trois clauses).
     *
     * **UNE SEULE CAPACITÉ PART même si deux clauses sont remplies par le même fait** — la 383.1
     * dit « *once for each time its condition is met* », et un fait est une fois. Le détecteur
     * s'arrête donc à la première clause qui répond (`RiftboundTriggerDetector` `#une-clause-suffit`).
     *
     * <a id="recopie"></a>
     * **LES QUATRE CONSTRUCTEURS DÉRIVÉS RECOPIENT TOUT, ET UN TEST LE TIENT** (task-119). Chacun
     * ne change **qu'un** champ et repasse les autres à `new self()` un par un ; celui-ci et
     * `underEmpoweredStatus()` avaient perdu `qualifiers` — la task-98 l'a ajouté au constructeur
     * sans que les deux `with` d'alors le reprennent. **Zéro occupant au corpus** (aucun artefact
     * ne porte à la fois une restriction `event_qualifier` et une seconde clause ou un
     * `[Empowered]`), donc rien n'était faux en partie ; ce qui l'aurait été est la carte
     * **suivante**, dont la capacité aurait écouté **sans** sa circonstance — c'est-à-dire PLUS que
     * la carte, et sans une erreur. `TriggerListenerCopyTest` confronte chaque champ promu à chaque
     * constructeur dérivé **par réflexion**, pour qu'un champ ajouté demain ne se perde pas en
     * silence.
     *
     * @param list<self> $alternatives
     */
    public function withAlternatives(array $alternatives): self
    {
        return new self(
            $this->abilityIndex,
            $this->events,
            $this->role,
            $this->object,
            $this->location,
            $this->cardTypeIds,
            $this->statFloors,
            requiresEmpowered: $this->requiresEmpowered,
            requiresLegion: $this->requiresLegion,
            turnOwner: $this->turnOwner,
            window: $this->window,
            ordinal: $this->ordinal,
            controller: $this->controller,
            conditions: $this->conditions,
            excludesSelf: $this->excludesSelf,
            alternatives: $alternatives,
            qualifiers: $this->qualifiers,
            condition: $this->condition,
            origin: $this->origin,
            designation: $this->designation,
            departsFromHere: $this->departsFromHere,
            firstOfTheGame: $this->firstOfTheGame,
            lacksTags: $this->lacksTags,
            tags: $this->tags,
            listensFromTrash: $this->listensFromTrash,
            perTurn: $this->perTurn,
            ordinalPhase: $this->ordinalPhase,
            controlledByPlayerOfEvent: $this->controlledByPlayerOfEvent,
            lacksConditions: $this->lacksConditions,
            ownedByController: $this->ownedByController,
            keyword: $this->keyword,
            group: $this->group,
            countedOnAcceptance: $this->countedOnAcceptance,
        );
    }

    /**
     * **383.2.a — la même oreille, sous le « *if* » de la capacité** (`#la-condition`).
     *
     * Un `with` plutôt qu'un paramètre de plus à travers `subject()`, pour la raison
     * d'`underEmpoweredStatus()` : la condition est lue sur la CAPACITÉ (`$ability['condition']`),
     * pas sur son `trigger`, donc la faire descendre dans les deux constructions de `subject()`
     * aurait fait traverser un argument à deux méthodes qui n'ont rien à en savoir.
     *
     * **Il est appliqué APRÈS `withAlternatives()`**, et l'ordre est sans conséquence : les deux
     * `with` recopient champ par champ, et la condition ne descend dans aucune alternative — c'est
     * `matches()` qui la pose, une fois, avant toute question de clause.
     */
    public function withCondition(BoardPredicate $condition): self
    {
        return new self(
            $this->abilityIndex,
            $this->events,
            $this->role,
            $this->object,
            $this->location,
            $this->cardTypeIds,
            $this->statFloors,
            requiresEmpowered: $this->requiresEmpowered,
            requiresLegion: $this->requiresLegion,
            turnOwner: $this->turnOwner,
            window: $this->window,
            ordinal: $this->ordinal,
            controller: $this->controller,
            conditions: $this->conditions,
            excludesSelf: $this->excludesSelf,
            alternatives: $this->alternatives,
            qualifiers: $this->qualifiers,
            condition: $condition,
            origin: $this->origin,
            designation: $this->designation,
            departsFromHere: $this->departsFromHere,
            firstOfTheGame: $this->firstOfTheGame,
            lacksTags: $this->lacksTags,
            tags: $this->tags,
            listensFromTrash: $this->listensFromTrash,
            perTurn: $this->perTurn,
            ordinalPhase: $this->ordinalPhase,
            controlledByPlayerOfEvent: $this->controlledByPlayerOfEvent,
            lacksConditions: $this->lacksConditions,
            ownedByController: $this->ownedByController,
            keyword: $this->keyword,
            group: $this->group,
            countedOnAcceptance: $this->countedOnAcceptance,
        );
    }

    /** `SubjectCondition` `#mighty` — la question demande-t-elle une Might ? */
    public function readsAMight(): bool
    {
        return in_array(SubjectCondition::Mighty, $this->conditions, true);
    }

    /**
     * Tous les événements que cette capacité écoute, clause de tête ET alternatives (383.2.a).
     *
     * @return list<GameEvent>
     */
    public function allEvents(): array
    {
        $events = $this->events;
        foreach ($this->alternatives as $alternative) {
            $events = [...$events, ...$alternative->events];
        }

        return $events;
    }

    /**
     * <a id="les-predicats-nommes"></a>
     * **L'objet du fait satisfait-il les prédicats nommés du sujet ?** ({@see SubjectCondition})
     *
     * Ils se lisent sur le plateau **à l'instant de la détection**, ce qui est exact pour tout ce
     * que le compilateur a laissé passer : il refuse par leur nom ceux qu'un changement de zone
     * fait tomber quand le fait écouté se lit au look-back (`RiftboundEffectCompiler`
     * `#un-etat-qui-tombe`), donc aucun prédicat qui arrive ici ne peut répondre `false` par
     * construction.
     */
    public function admitsConditions(CardInstance $instance, ?EventFacts $facts = null, ?int $might = null): bool
    {
        foreach ($this->conditions as $condition) {
            // 124.1 / 424.1.a — un état que le fait a NOTÉ se relit dans sa charge utile
            // (`SubjectCondition` `#note-par-le-fait`, schéma 1.57). 710 / 711 — « *Mighty* » lit la
            // Might que le détecteur a résolue (`SubjectCondition` `#mighty`).
            if (!$condition->admits($instance, $facts, $might)) {
                return false;
            }
        }

        // `#sans-cet-etat` — « *non-token* » (185.1).
        foreach ($this->lacksConditions as $condition) {
            if ($condition->admits($instance, $facts, $might)) {
                return false;
            }
        }

        return true;
    }

    /**
     * `#sans-ce-tag` et `#avec-ce-tag` — l'objet du fait ne porte-t-il AUCUN des tags que le sujet
     * nie, et TOUS ceux qu'il exige ?
     *
     * @param list<string> $carried les `originId` des tags de l'objet
     */
    public function admitsTags(array $carried): bool
    {
        return array_intersect($this->lacksTags, $carried) === [] && array_diff($this->tags, $carried) === [];
    }

    /** `#sans-ce-tag` / `#avec-ce-tag` — le sujet lit-il les tags de l'objet ? */
    public function readsTags(): bool
    {
        return $this->lacksTags !== [] || $this->tags !== [];
    }

    /**
     * <a id="autre-que-moi"></a>
     * **740.1.a — « *another* friendly unit » : le participant n'est pas la source.**
     *
     * Une ligne, et elle porte sur des **identifiants d'instance** et non sur des cartes : deux
     * exemplaires d'une même carte sont deux objets, et « *another* » en exclut un seul.
     */
    public function admitsObject(string $sourceInstanceId, string $instanceId): bool
    {
        return !$this->excludesSelf || $instanceId !== $sourceInstanceId;
    }

    /**
     * <a id="le-controleur-de-lobjet"></a>
     * **740.1.a — « friendly » et « enemy » se lisent sur l'OBJET, relativement à la source.**
     *
     * ```
     * 740.1.a. "Friendly" and "enemy" are relative to the controller of the source …
     * 189.     Control [le contrôleur d'un permanent]
     * ```
     *
     * Le prédicat est celui d'une cible ({@see TargetController::admits()}) et non une seconde
     * comparaison écrite ici : « *an enemy unit* » désigne la même population qu'un sort ciblant
     * une unité ennemie, et deux façons de répondre finiraient par diverger sur le siège d'un
     * attaché (718.5.e) ou d'un objet dont le contrôle a changé.
     *
     * **Ce n'est PAS le siège de l'événement**, qui est celui dont l'action a produit le fait
     * (`EmittedEvent` `#a-quoi`) : une unité amie peut mourir de l'action d'un adversaire.
     */
    public function admitsController(int $sourceControllerIndex, int $objectControllerIndex): bool
    {
        return $this->controller?->admits($sourceControllerIndex, $objectControllerIndex) !== false;
    }

    /**
     * <a id="quel-siege"></a>
     * **383 — le fait doit-il être arrivé à un siège précis, et lequel ?**
     *
     * Cinq rôles, cinq réponses, et un `match` qui **lève** sur tout autre : un rôle que le
     * compilateur n'a pas retenu ne doit jamais arriver ici (`RiftboundEffectCompiler`
     * `#pourquoi-typé`), et le laisser passer par un `default` ferait entendre un déclenchement
     * sous une comparaison que personne n'a écrite.
     *
     * | Rôle | Ce qu'il compare | Règle |
     * |---|---|---|
     * | `controller` | le fait est arrivé à MON siège | 383 |
     * | `self` | idem, et l'objet doit être moi (`#source`) | 808.1.c |
     * | `opponent` | le fait est arrivé à un AUTRE siège | 740.1.a (`#role-opponent`) |
     * | `none` | **aucune comparaison** : l'acteur est l'objet, et c'est le sujet qui le décrit | 383.4.a (`#role-none`) |
     * | `any_player` | **aucune comparaison** non plus : le fait vient de n'importe quel siège, et c'est l'identité de l'item qui dira lequel | 383.4 ({@see RiftboundEffectCompiler} `#role-any-player`) |
     */
    public function seatMatches(int $sourceControllerIndex, int $eventSeatIndex): bool
    {
        return match ($this->role) {
            RiftboundEffectCompiler::CONTROLLER_ROLE,
            RiftboundEffectCompiler::SELF_ROLE => $sourceControllerIndex === $eventSeatIndex,
            RiftboundEffectCompiler::OPPONENT_ROLE => $sourceControllerIndex !== $eventSeatIndex,
            RiftboundEffectCompiler::NONE_ROLE,
            // 383.4 — « *When a player …* » : le fait est arrivé à n'importe quel siège, donc rien
            // n'est comparé. La même réponse que `none` pour une autre raison — celle-là ne nomme
            // aucun joueur, celle-ci les nomme tous ({@see RiftboundEffectCompiler} `#role-any-player`).
            RiftboundEffectCompiler::ANY_PLAYER_ROLE => true,
            default => throw new \LogicException(sprintf(
                'Rule 383: trigger role "%s" reached the detector without a comparison.',
                $this->role,
            )),
        };
    }

    /**
     * <a id="ordinal"></a>
     * **383.1 — cette capacité ne part-elle qu'à la Nième fois ?**
     *
     * Le rang est porté ici et le COMPTE vit dans le détecteur, ce qui est la frontière habituelle
     * de cette classe (`#pourquoi-typé`) : un artefact dit « la première fois », un plateau dit
     * combien de fois. Le registre du tour est la source du second
     * ({@see \App\Plugin\Riftbound\Game\Trigger\TurnLedger}).
     *
     * **La PORTÉE du compte est celle du sujet, et il n'y en a que deux** — l'objet quand
     * `requiresTheSource()` (« *the first time **I** move each turn* », 383.4.a), le siège sinon
     * (« *your second card each turn* », `reference.role: controller`). Le compilateur refuse par
     * son nom un rang posé sur un sujet **filtré**, faute de pouvoir redécrire un objet passé
     * (`RiftboundEffectCompiler` `#ordinal-et-filtre`).
     */
    public function countsOccurrences(): bool
    {
        return $this->ordinal !== null;
    }

    /**
     * **828.1.c — le même écouteur, sous la condition d'une Dependent Ability.**
     *
     * <a id="dependante"></a>
     * ## Une CONDITION D'ACTIVITÉ, et surtout pas une condition de déclenchement
     *
     * ```
     * 828.1.b.1. [Empowered] > [Text] is functionally short for "While I have the Empowered status,
     *            this card gains '[Text]'."
     * 828.1.c.   As long as the source has the Empowered status, the Dependent Ability will be
     *            active.
     * 383.2.c.1. An ability is only able to trigger while it is active.
     * ```
     *
     * La 383.2.a.1 (« *if I'm at a battlefield* ») est refusée par le compilateur sous
     * `unsupported_trigger: condition` et le restera : c'est une condition **du déclenchement**,
     * évaluée au moment du fait. Celle-ci est d'une autre nature — elle décide si la capacité
     * **existe**, donc si elle a jamais pu entendre quoi que ce soit —, et c'est la raison pour
     * laquelle elle vit sur le listener et non dans le `trigger` : ce qu'elle garde n'est pas
     * l'événement mais l'**oreille**.
     *
     * C'est le précédent de la 135.4 / 718.3, où une carte attachée échange une liste d'écoute
     * contre l'autre (`RiftboundTriggerDetector` `#lecoute-dun-attache`) : là-bas c'est l'attache
     * qui décide qu'une capacité est active, ici c'est un statut de l'objet — deux façons pour le
     * règlement de dire la même chose, et le détecteur les pose au même endroit.
     *
     * **Un `with` plutôt qu'un paramètre de plus à travers `subject()`** : la condition est
     * découverte par l'appelant qui a déballé le `static` (`EmpoweredAbility::triggeredIn()`), pas
     * par la lecture du `trigger` — la faire descendre dans les deux constructions de `subject()`
     * aurait fait traverser un argument à deux méthodes qui n'ont rien à en savoir.
     */
    public function underEmpoweredStatus(): self
    {
        return new self(
            $this->abilityIndex,
            $this->events,
            $this->role,
            $this->object,
            $this->location,
            $this->cardTypeIds,
            $this->statFloors,
            requiresEmpowered: true,
            requiresLegion: $this->requiresLegion,
            turnOwner: $this->turnOwner,
            window: $this->window,
            ordinal: $this->ordinal,
            controller: $this->controller,
            conditions: $this->conditions,
            excludesSelf: $this->excludesSelf,
            alternatives: $this->alternatives,
            qualifiers: $this->qualifiers,
            condition: $this->condition,
            origin: $this->origin,
            designation: $this->designation,
            departsFromHere: $this->departsFromHere,
            firstOfTheGame: $this->firstOfTheGame,
            lacksTags: $this->lacksTags,
            tags: $this->tags,
            listensFromTrash: $this->listensFromTrash,
            perTurn: $this->perTurn,
            ordinalPhase: $this->ordinalPhase,
            controlledByPlayerOfEvent: $this->controlledByPlayerOfEvent,
            lacksConditions: $this->lacksConditions,
            ownedByController: $this->ownedByController,
            keyword: $this->keyword,
            group: $this->group,
            countedOnAcceptance: $this->countedOnAcceptance,
        );
    }

    /** La même capacité, écoutée depuis le Trash (`#depuis-le-trash`). */
    public function fromTheTrash(): self
    {
        return $this->heardFrom($this->events, true);
    }

    /**
     * <a id="elle-arrive-au-trash"></a>
     * **383.2.c.1 — la clause dont le fait ENVOIE la source au Trash y est entendue** (task-178) :
     * « *When you discard me* » se remplit à l'instant même où la carte entre au Trash, et c'est là
     * qu'elle l'évalue. Les faits `$arriving` écoutent donc depuis le Trash, les autres de la même
     * clause restent au Board — `Scrapheap` (« *When this is played, discarded, or killed* ») garde
     * son jeu et sa mort où ils étaient, et seule sa défausse change de zone. Un fait ne se range
     * jamais des deux côtés, donc la capacité ne part pas deux fois.
     *
     * @param list<GameEvent> $arriving
     *
     * @return list<self> la capacité, découpée — elle-même quand aucun de ses faits n'arrive au Trash
     */
    public function splitAtTheTrash(array $arriving): array
    {
        $trash = array_values(array_filter($this->events, static fn (GameEvent $e): bool => in_array($e, $arriving, true)));
        if ($trash === [] || $this->listensFromTrash) {
            return [$this];
        }

        $board = array_values(array_filter($this->events, static fn (GameEvent $e): bool => !in_array($e, $trash, true)));

        return $board === []
            ? [$this->heardFrom($trash, true)]
            : [$this->heardFrom($board, false), $this->heardFrom($trash, true)];
    }

    /**
     * @param list<GameEvent> $events
     */
    private function heardFrom(array $events, bool $fromTrash): self
    {
        return new self(
            $this->abilityIndex,
            $events,
            $this->role,
            $this->object,
            $this->location,
            $this->cardTypeIds,
            $this->statFloors,
            requiresEmpowered: $this->requiresEmpowered,
            requiresLegion: $this->requiresLegion,
            turnOwner: $this->turnOwner,
            window: $this->window,
            ordinal: $this->ordinal,
            controller: $this->controller,
            conditions: $this->conditions,
            excludesSelf: $this->excludesSelf,
            alternatives: $this->alternatives,
            qualifiers: $this->qualifiers,
            condition: $this->condition,
            origin: $this->origin,
            designation: $this->designation,
            departsFromHere: $this->departsFromHere,
            firstOfTheGame: $this->firstOfTheGame,
            lacksTags: $this->lacksTags,
            tags: $this->tags,
            listensFromTrash: $fromTrash,
            attachedTags: $this->attachedTags,
            perTurn: $this->perTurn,
            ordinalPhase: $this->ordinalPhase,
            controlledByPlayerOfEvent: $this->controlledByPlayerOfEvent,
            lacksConditions: $this->lacksConditions,
            ownedByController: $this->ownedByController,
            keyword: $this->keyword,
            group: $this->group,
            countedOnAcceptance: $this->countedOnAcceptance,
        );
    }

    /**
     * <a id="la-812-1-c"></a>
     * **812.1.c — la MÊME oreille, sous une condition de TOUR.**
     *
     * ```
     * 812.1.b.1. Legion is functionally short for "If you have played another card this turn, this
     *            card gains [Text]."
     * 812.1.c.   As long as a card different than the one with the Legion ability has been Finalized
     *            by you on the same turn then the Dependent Ability is Active on the card with Legion.
     * 383.2.c.1. An ability is only able to trigger while it is active.
     * ```
     *
     * C'est `underEmpoweredStatus()` sur un autre fait, et les deux se posent au même endroit
     * (`RiftboundTriggerDetector` `#matches`) pour la raison qui y met déjà le statut : ce qu'elles
     * gardent n'est pas l'événement mais l'**oreille**. La différence est **qui répond** — un statut
     * de l'objet là-bas, le registre du tour ici ({@see \App\Plugin\Riftbound\Game\Trigger\TurnLedger}
     * `#la-812-1-c`).
     *
     * **Les deux champs restent distincts et ne s'excluent pas** : aucune carte du corpus ne porte
     * un `[Legion]` sous un `[Empowered]` (mesuré), mais les confondre en un seul drapeau « cette
     * capacité est dépendante » ferait lire un statut là où il faut lire un tour.
     */
    public function underLegionCondition(): self
    {
        return new self(
            $this->abilityIndex,
            $this->events,
            $this->role,
            $this->object,
            $this->location,
            $this->cardTypeIds,
            $this->statFloors,
            requiresEmpowered: $this->requiresEmpowered,
            requiresLegion: true,
            turnOwner: $this->turnOwner,
            window: $this->window,
            ordinal: $this->ordinal,
            controller: $this->controller,
            conditions: $this->conditions,
            excludesSelf: $this->excludesSelf,
            alternatives: $this->alternatives,
            qualifiers: $this->qualifiers,
            condition: $this->condition,
            origin: $this->origin,
            designation: $this->designation,
            departsFromHere: $this->departsFromHere,
            firstOfTheGame: $this->firstOfTheGame,
            lacksTags: $this->lacksTags,
            tags: $this->tags,
            listensFromTrash: $this->listensFromTrash,
            perTurn: $this->perTurn,
            ordinalPhase: $this->ordinalPhase,
            controlledByPlayerOfEvent: $this->controlledByPlayerOfEvent,
            lacksConditions: $this->lacksConditions,
            ownedByController: $this->ownedByController,
            keyword: $this->keyword,
            group: $this->group,
            countedOnAcceptance: $this->countedOnAcceptance,
        );
    }

    /**
     * <a id="le-seuil-dun-niveau"></a>
     * **824.1.c / 383.2.c.1 — la même oreille, sous le seuil d'un `[Level N]`** (task-180).
     *
     * Le seuil est une condition d'activité comme le « *if* » de la capacité (`#la-condition`) : le
     * détecteur la lit au même endroit, avant toute clause, sur le contrôleur de la SOURCE
     * (824.1.c.1). Une condition déjà posée ne s'efface pas — les deux se conjuguent (`AllOf`),
     * aucune carte du corpus n'en portant deux aujourd'hui.
     */
    public function underLevelThreshold(BoardPredicate $threshold): self
    {
        return $this->withCondition($this->condition === null
            ? $threshold
            : new AllOf([$this->condition, $threshold]));
    }

    /**
     * **La CAPACITÉ écoute-t-elle ce fait ?** — la question du détecteur, donc les alternatives
     * comprises : « *or when I hold* » écoute un `held` que la clause de tête ne nomme pas.
     * `matchesOne()` interroge ensuite chaque clause avec sa propre liste.
     */
    public function listensTo(GameEvent $event): bool
    {
        return in_array($event, $this->allEvents(), true);
    }

    /**
     * L'événement doit-il être arrivé **à cette source-ci** ? Voir `#source`.
     *
     * <a id="pas-battlefield"></a>
     * **`battlefield` N'EN EST PAS, et c'est toute la différence entre les deux lieux** : « *here* »
     * est la Location de la SOURCE (359.3.f.1), donc le fait doit la concerner ; « *a
     * battlefield* » (141.1.a.1) est n'importe lequel, donc le fait ne concerne la source ni de
     * près ni de loin — `Ribbon Dancer` bouge VERS un lieu qu'elle ne connaissait pas une seconde
     * plus tôt. Les ranger ensemble ferait qu'aucune carte de la famille ne partirait jamais.
     */
    public function requiresTheSource(): bool
    {
        return $this->object === TriggerSubject::OBJECT_SELF
            || ($this->location === TriggerSubject::LOCATION_HERE && !$this->departsFromHere && !$this->hearsAChoiceHere()
                && !$this->hearsAPlayHere());
    }

    /**
     * <a id="un-jeu-ici"></a>
     * **359.3.f.1 — « *When a player plays a unit HERE* »** (`Valley of Idols`, `Star Spring`,
     * task-187) : le fait arrive à la carte JOUÉE, jamais au Battlefield, donc « *here* » se compare à
     * la Location où elle a été jouée, notée par le fait (`EventFact` `#la-ou-le-fait-est-arrive`,
     * `PlayCard` `#la-ou-le-permanent-est-joue`), et non par `requiresTheSource()` — qui demandait que
     * le fait concerne le carton du lieu et ne partait donc jamais. Vrai pour un sujet qui n'est pas
     * « *me* » et qui n'écoute QUE `card_played`. **Une mort ICI se lit de même** (task-196, « *when an
     * enemy unit here dies* ») : `Kill::announce()` note la Location de l'objet avant de le déplacer
     * (808.1.d.3), et c'est elle qui se compare à celle de la source. **Une Might réduite ICI aussi** (task-223,
     * « *reduce the Might of an enemy unit here* », `Ahri, Confident`) : le cri note la Location de l'unité réduite
     * (`GameEvent::MightReduced` `#une-might-reduite`).
     */
    public function hearsAPlayHere(): bool
    {
        return $this->location === TriggerSubject::LOCATION_HERE
            && $this->object !== TriggerSubject::OBJECT_SELF
            && ($this->events === [GameEvent::CardPlayed] || $this->events === [GameEvent::PermanentKilled]
                || $this->events === [GameEvent::MightReduced]);
    }

    /**
     * <a id="un-choix-ici"></a>
     * **355.8 / 359.3.f.1 — « *When a player chooses a friendly unit HERE* »** (`The Dreaming Tree`,
     * task-159) : le fait arrive à l'objet CHOISI, jamais au Battlefield, donc « *here* » se compare
     * à la Location que le choix a notée (`EventFact` `#le-lieu-du-choix`) et non par
     * `requiresTheSource()`. Vrai pour un sujet filtré qui n'écoute QUE `chosen`.
     */
    public function hearsAChoiceHere(): bool
    {
        return $this->location === TriggerSubject::LOCATION_HERE
            && $this->object === TriggerSubject::OBJECT_FILTERED
            && $this->allEvents() === [GameEvent::Chosen];
    }

    /**
     * <a id="circonstances"></a>
     * Le lieu de l'événement doit-il être **un Battlefield** (141.1.a.1) ?
     */
    public function requiresABattlefield(): bool
    {
        return $this->location === TriggerSubject::LOCATION_BATTLEFIELD
            || $this->location === TriggerSubject::LOCATION_OTHER_BATTLEFIELD
            || $this->location === TriggerSubject::LOCATION_CONTROLLED_BATTLEFIELD;
    }

    /**
     * <a id="un-battlefield-que-tu-controles"></a>
     * Et ce Battlefield doit-il être CONTRÔLÉ par le contrôleur de la source (190.2.b, 740.1.a) ?
     * « *When an enemy unit attacks a battlefield you control* » (`Nine-Tailed Fox`, task-160) : le
     * contrôle se lit au moment où l'unité gagne la désignation Attacker (466.2.c.3) — la 190.4.b
     * le gèle pendant le Combat, donc c'est encore celui du Defender.
     */
    public function requiresAControlledBattlefield(): bool
    {
        return $this->location === TriggerSubject::LOCATION_CONTROLLED_BATTLEFIELD;
    }

    /** Et ce Battlefield doit-il être AUTRE que celui de la source (740.1.a) ? */
    public function excludesTheSourcesBattlefield(): bool
    {
        return $this->location === TriggerSubject::LOCATION_OTHER_BATTLEFIELD;
    }

    /**
     * Le sujet restreint-il **ce à quoi** l'événement est arrivé, au-delà de l'identité ?
     */
    public function filtersTheObject(): bool
    {
        return $this->object === TriggerSubject::OBJECT_FILTERED;
    }
}
