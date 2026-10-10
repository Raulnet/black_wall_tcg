<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Layers;

use App\Plugin\Riftbound\Game\Effect\Condition\BoardPredicate;
use App\Plugin\Riftbound\Game\Play\TargetState;

/**
 * **Ce qu'une capacité continue accorde aux AUTRES objets amis** (363, 479.4, 740.1.a) — la
 * sixième entrée du `LayersResolver`, et la seconde source de tout ce moteur qui ait besoin du
 * **plateau** après le Might Bonus d'une carte attachée.
 *
 * ```
 * 363.       Passive Abilities are Abilities that apply as long as their source is on the board.
 * 479.4.     Arithmetic … the mathematics of increasing and decreasing the numeric values.
 * 740.1.a.   A "friendly" object is an object controlled by the same player.
 * 141.1.a.1. Units are at one of several Locations while on the Board: a Battlefield or their
 *            Base.
 * 359.3.f.1. Some information used by abilities is referenced from the source of those abilities …
 *            words like "here," "my," or "its."
 * ```
 *
 * <a id="pourquoi-une-seconde-classe"></a>
 * ## Pourquoi elle n'est pas un `ContinuousGrant` de plus
 *
 * `ContinuousGrant` `#ce-quelle-ne-porte-pas` refuse une **cible** en toutes lettres, et pour une
 * raison de règle : la 828.1.b.1 dit « *this card gains* », donc l'accord d'une Dependent Ability
 * s'applique à sa source et un champ de cible y serait une seconde façon d'écrire « moi ». Une
 * passive amie dit le contraire — « *Other friendly units have +1 [M] here* » —, donc **qui** elle
 * vise est une donnée de la carte, et il fallait un endroit pour la ranger.
 *
 * Elle **enveloppe** l'accord au lieu de le remplacer : ce que le résolveur applique une fois la
 * question « cet objet-ci est-il visé ? » tranchée est exactement un `ContinuousGrant`, avec sa
 * couche, son opération et sa cohérence (`ContinuousGrant` `#coherence`). Deux classes, une
 * arithmétique.
 *
 * <a id="trois-predicats-et-pas-un-filtre"></a>
 * ## Trois booléens, et pas un filtre générique — chacun est une clause du corpus
 *
 * Le filtre d'un `target` d'artefact porte onze champs ; ce qui est lu ici en porte **trois**, et
 * les huit autres refusent la capacité **par leur nom** à la compilation (`PassiveAbility`
 * `#le-filtre`). Un filtre générique aurait demandé un évaluateur — la seconde famille de
 * prédicats que la task-35 a refusée nommément — et surtout il aurait été **vrai par défaut** :
 * un champ qu'on oublie de lire est un bonus appliqué à des objets que la carte ne vise pas,
 * c'est-à-dire le sens NON SÛR que `#en-garde-incomplet` distingue depuis la task-23.
 *
 * | Champ | La clause | Ce que le corpus écrit |
 * |---|---|---|
 * | `unitsOnly` | 141.1 — « *units* » | `filter.cardTypeIds: ["unit"]` |
 * | `excludesSource` | « *Other* » | `filter.excludes.role: "self"` |
 * | `atSourceLocation` | 359.3.f.1 / 141.1.a.1 — « *here* » | `filter.namedConditions: ["is_at_my_battlefield"]` |
 *
 * <a id="et-deux-champs-de-plus"></a>
 * **DEUX champs de plus depuis la task-84, et ce ne sont pas des filtres** : `condition`
 * (`#la-condition`) porte le « *While …* » de la capacité — elle ne dit pas *qui* est visé mais
 * *quand* l'accord existe —, et `sourceOnly` (`#la-portee-self`) retourne `excludesSource` pour la
 * portée que le corpus écrit « *I have +1 [M]* ». Les trois booléens ci-dessus restent la
 * description de la POPULATION ; ces deux-là encadrent l'accord lui-même.
 *
 * <a id="le-quatrieme-predicat"></a>
 * **ET UN QUATRIÈME PRÉDICAT DE POPULATION DEPUIS LA TASK-113** — `tags` (`#les-tags`), la clause
 * « *Your **Mechs*** » (150.2) que le ⚖️ n°1 de la task-43 n'avait jamais couverte. Il décrit la
 * population comme les trois premiers, et il en diffère sur un point : c'est le seul à lire une
 * caractéristique que la couche 0 rend en **liste** plutôt qu'en booléen
 * (`PrintedCharacteristics::tagsOf()`), donc le seul dont la valeur vide (`[]`) veuille dire « pas
 * de filtre » au lieu de « non ».
 *
 * **`givenByAttachment` n'est PAS un cinquième prédicat de population** (`#each-give`) : il ne dit
 * pas *qui* est visé mais *par quel lien* — la population est le gear tagué Equipment, et l'accord
 * arrive à l'unité qu'il équipe (719). C'est la seule clause de cette classe qui sépare celui que
 * la carte DÉCRIT de celui qui REÇOIT.
 *
 * **« *friendly* » n'a pas de booléen**, et c'est délibéré : le résolveur ne balaie que les objets
 * du **contrôleur** de la carte dont il calcule la Might (`LayersResolver` `#chaque-ami`), donc la
 * 740.1.a est tenue par la **collecte** et non par un prédicat qu'un appelant pourrait oublier
 * d'interroger. Une passive qui viserait les objets d'en face (`controller: enemy`, deux cartes du
 * corpus) est refusée par son nom plutôt que servie par un quatrième booléen.
 *
 * @see ContinuousGrant ce qu'elle enveloppe
 * @see LayersResolver  `#chaque-ami`, qui décide si cet objet-ci est visé
 */
final readonly class FriendlyGrant
{
    public function __construct(
        public ContinuousGrant $grant,
        /** 141.1 — « *units* » : la cible doit être une Unit, ce que la couche 0 sait dire. */
        public bool $unitsOnly,
        /** « *Other* » — la source elle-même est hors de sa propre passive. */
        public bool $excludesSource,
        /** 359.3.f.1 / 141.1.a.1 — « *here* » : la MÊME Location que la source. */
        public bool $atSourceLocation,
        /**
         * <a id="la-condition"></a>
         * **363 — « *While …* » : la passive ne s'applique QUE tant que ceci est vrai.**
         *
         * `null` veut dire « la carte ne conditionne rien », jamais « la condition est vraie » —
         * la stance de tous les champs optionnels de ce dossier. Elle est **relue à chaque
         * calcul** par le résolveur et n'est jamais posée en `ActiveEffect` : c'est le régime de
         * `[Level N]` (824.1.c, `LayersResolver` `#sept-sources`), et il tombe juste pour la même
         * raison — une condition de plateau peut cesser d'être vraie sans qu'aucun chemin ait à
         * retirer quoi que ce soit.
         */
        public ?BoardPredicate $condition = null,
        /**
         * <a id="la-portee-self"></a>
         * **La passive vise sa PROPRE source, et rien d'autre** — « *While you have another unit
         * here, I have +1 [M]* » (`Trusty Ramhound`).
         *
         * C'est l'exact inverse d'`$excludesSource`, et c'est pour ça que la portée `self` entre
         * sans un second chemin de collecte : le balayage du résolveur voit déjà la source (elle
         * est un objet ami du même siège), il suffit de lui demander de ne garder qu'elle.
         *
         * ⚠️ **Elle n'est ouverte QU'AVEC une condition** (⚖️ n°1 de la task-84), et le motif est
         * celui que `PassiveAbility` `#pas-la-portee-self` a mesuré : une passive `self` **sans**
         * condition est soit un montant dérivé que la 480-481 refuserait de toute façon, soit un
         * « *while* » que la grammaire a perdu — et l'appliquer en permanence donnerait PLUS que
         * la carte.
         */
        public bool $sourceOnly = false,
        /**
         * <a id="les-tags"></a>
         * **150.2 — « *Your **Mechs** have [Shield]* » : la population est bornée par une
         * ÉTIQUETTE**, et `[]` veut dire « la carte n'en nomme aucune ».
         *
         * ```
         * 150.2. Tags are classifications that carry no rule of their own …
         * ```
         *
         * C'est le QUATRIÈME prédicat de population, après `unitsOnly`, `excludesSource` et
         * `atSourceLocation` — celui que le ⚖️ n°1 de la task-43 n'avait jamais couvert, son
         * périmètre s'arrêtant au « *each friendly unit* » nu. Il est lu comme `unitsOnly` l'est,
         * dans la collecte du résolveur (`LayersResolver` `#chaque-ami`), contre
         * `PrintedCharacteristics::tagsOf()` — une caractéristique **imprimée**, que le plateau
         * porte déjà pour le ciblage d'un `[Equip]` (821.1.c).
         *
         * **Les valeurs sont les `originId` du corpus**, en minuscules (`mech`, `sand_soldier`),
         * jamais l'étiquette telle que la carte l'imprime : la traduction se fait une fois, à la
         * compilation ({@see \App\Plugin\Riftbound\Service\GameSetup\TagVocabulary}), et un tag
         * hors du dictionnaire fermé y **refuse** la capacité.
         *
         * **Plusieurs tags valent ET** — un objet doit tous les porter. Aucune carte du corpus
         * n'en nomme deux sur une passive amie, et lire « ou » sans occupant aurait été un choix
         * sans mesure : le ET applique **moins**, ce qui est le côté sûr.
         *
         * **`TargetTag` (le ciblage) garde son vocabulaire d'un mot** (⚖️ n°1 de la task-113,
         * option A, Raulnet 2026-09-14) : deux lecteurs d'un même fait imprimé, pas un vocabulaire
         * partagé — le ciblage lit un tag pour DÉSIGNER (821.1.c, une règle le nomme), la passive
         * pour PEUPLER (150.2, la carte le nomme). Élargir l'enum de ciblage à 117 valeurs aurait
         * fait grandir un filtre de désignation pour un besoin de population.
         *
         * @var list<string>
         */
        public array $tags = [],
        /**
         * <a id="each-give"></a>
         * **719 / 137 — « *Your Equipment each give [Assault]* » : la population DONNE, et c'est
         * l'unité qu'elle ÉQUIPE qui reçoit.**
         *
         * ```
         * 719.3.   An Attached card is placed under the card it is Attached to.
         * 137.3.   A card's Might Bonus modulates the Might of the card to which the card that has
         *          the Might Bonus is Attached.
         * 137.3.a. The Might Bonus … stops applying as soon as the card with the Might Bonus is no
         *          longer Attached.
         * ```
         *
         * `Purifier` (sfd-183-221, sfd-241-221) imprime son rappel en toutes lettres — « *+1 [M]
         * while **equipped unit** is an attacker* » —, donc l'accord ne porte pas sur le gear : un
         * Equipment n'est pas une unité, il n'attaque jamais, et lui poser un `[Assault]` serait un
         * mot-clef que personne ne lit. C'est le chemin du Might Bonus (137.3) lu à l'envers — le
         * gear donne, le porteur reçoit.
         *
         * **Un Equipment NON ATTACHÉ ne donne rien** (⚖️ n°2 de la task-113, option A, Raulnet
         * 2026-09-14), et c'est la 137.3.a mot pour mot : la collecte ne trouve alors aucune carte
         * attachée au visité, donc aucun accord.
         *
         * **« *each* » est un COMPTE et pas un booléen** : deux Equipment attachés donnent deux
         * fois (807.2, « *the values are summed* »), donc le résolveur rend le NOMBRE d'attachés
         * qui satisfont la population plutôt qu'un oui/non (`LayersResolver` `#combien-de-fois`).
         *
         * **Ce qui décide est le TAG et non une forme de phrase** : la grammaire perd la
         * différence entre « *your Mechs **have*** » et « *your Equipment **each give*** » — les
         * deux artefacts sont un `modifier` à `determiner: each` byte pour byte —, donc la lecture
         * s'ancre sur le seul fait qui les distingue, la classification `equipment` que la 821.1.c
         * nomme déjà comme celle des cartes qui s'attachent.
         */
        public bool $givenByAttachment = false,
        /**
         * <a id="la-condition-porte-sur-le-visite"></a>
         * **363 / 740.2.a — la condition parle de l'objet VISÉ et non de la source** — « *While a
         * friendly unit defends alone, **it** gets +2 [M]* » (`Wuju Bladesman`, ogs-019-024).
         *
         * `false` est le cas normal, celui des six formes d'avant la task-131 : « *While I'm at a
         * battlefield, your units have +1 [M]* » décrit l'état de la SOURCE, donc la question se
         * pose une fois par passive. Ici la carte décrit l'état de **chaque** destinataire — la
         * grammaire l'écrit en liant la condition (`of.bindingId`) à la cible du modificateur
         * (`reference.role: target_binding`) —, donc la question se pose une fois par objet visité
         * et l'accord n'atteint que ceux qui y répondent `true`.
         *
         * Ce n'est **pas** un prédicat de population de plus : la population reste celle que les
         * quatre booléens ci-dessus décrivent (ici « *a friendly unit* »), et ce champ dit
         * seulement **à qui** on pose la condition. Un accord qui viserait sa propre source
         * (`$sourceOnly`) et porterait ce drapeau poserait deux fois la même question ; la lecture
         * refuse la combinaison ({@see \App\Plugin\Riftbound\Service\GameSetup\PassiveAbility}).
         *
         * **Rien n'est stocké** : la condition se relit à chaque passe du point fixe (478) comme
         * celle d'une passive de source, et aucun schéma ne monte.
         */
        public bool $conditionOnTarget = false,
        /**
         * <a id="un-etat"></a>
         * **704 / 185.1 — « *Friendly **buffed** units have [Deflect]* »** (`Spirit's Refuge`,
         * task-145) : la population bornée par un ÉTAT de l'objet, `null` quand la carte n'en nomme
         * aucun.
         *
         * Le CINQUIÈME prédicat de population, lu comme les quatre autres dans la collecte du
         * résolveur ({@see LayersResolver} `#chaque-ami`), et par le **même** dictionnaire qu'une
         * cible ({@see TargetState}) : un compteur de Buff (704, schéma 1.17) et la nature de
         * token (185.1, schéma 1.28) sont stockés sur l'instance et ne sont **pas** des Might, donc
         * la relecture à chaque passe du point fixe ne relance pas la 478.
         */
        public ?TargetState $state = null,
        /**
         * <a id="un-camp-ennemi"></a>
         * **740.1.a lue à l'ENVERS — « *Stunned **enemy** units here have -8 [M]* »** (`Leona,
         * Zealot`, ogn-079-298, task-148) : la population est dans le camp d'EN FACE.
         *
         * `false` est le cas normal — « *friendly* », que la collecte tient toute seule en ne
         * balayant que le Board du contrôleur du visité ({@see LayersResolver} `#chaque-ami`).
         * `true` demande l'AUTRE Board : le résolveur visite, pour l'objet calculé, les passives des
         * objets que l'ADVERSAIRE de son contrôleur contrôle (`#les-deux-boards-dun-accord`). Rien
         * n'est stocké, et aucun schéma ne monte : c'est le même accord, relu à chaque passe.
         *
         * **« Les deux camps » (`controller: null`) est `#les-deux-camps`** depuis la task-159.
         */
        public bool $enemyOnly = false,
        /**
         * <a id="un-plancher"></a>
         * **479.4.b lue à l'envers — « *…, to a minimum of 1 [M]* » sur une PASSIVE** (`Leona,
         * Zealot`, task-148), `null` quand la carte n'en écrit aucun.
         *
         * ```
         * 479.4.b. When an arithmetic effect from a source that is not a passive ability has a
         *          limitation that applies, it is limited at the time of its application …
         * ```
         *
         * La règle ne snapshotte QUE ce qui n'est pas une passive : ici la limitation se **relit à
         * chaque passe du point fixe** (478), `min(X, Might − minimum)` recalculé sur la Might
         * d'avant cette baisse — ce qu'une condition et un état de population font déjà. Seule une
         * BAISSE en porte un ; le lecteur de la grammaire refuse le reste par son nom.
         */
        public ?int $minimum = null,
        /**
         * <a id="tant-que-je-suis-mighty"></a>
         * **708 / 478.4 — « *While I'm [Mighty], I have [Deflect], [Ganking], and [Shield]* »**
         * (`Fiora, Victorious`, task-158) : un accord à SOI dont la condition est la Might de sa
         * source — l'exemple même de la 478.4.
         *
         * La condition ne se pose PAS en {@see \App\Plugin\Riftbound\Game\Effect\Condition\BoardPredicate},
         * parce qu'elle lit la valeur que le point fixe est en train de calculer : le résolveur relit
         * la couche Ability à chaque passe sur la Might de la passe PRÉCÉDENTE (478.3), donc un buff
         * qui porte Fiora à 5 lui donne ses trois mots-clefs au passage suivant, et Shield l'y ajoute
         * ensuite (`LayersResolver` `#la-might-de-la-passe`). Toujours `sourceOnly`, sans autre
         * condition : ce champ parle de la source, et seulement d'elle.
         */
        public bool $whileSourceMighty = false,
        /**
         * <a id="les-deux-camps"></a>
         * **199.1 / 359.3.f.1 — « *Units here have +1 [M]* »** (`Trifarian War Camp`, `Windswept
         * Hillock`, task-159) : une population sans camp, `controller: null` à l'artefact — toute
         * unité à la Location de la source, quel que soit son contrôleur.
         *
         * `false` est le cas des deux autres camps (`friendly`, `#un-camp-ennemi`). `true` fait
         * accepter la passive depuis les objets des DEUX sièges et depuis le carton d'un
         * Battlefield, contrôlé ou non ({@see LayersResolver} `#le-carton-du-lieu`) : la 190.6
         * ne parle que des capacités qui choisissent ou qui disent « *you* », et une passive qui
         * ne dit ni l'un ni l'autre s'applique aussi sous un Battlefield sans contrôleur. Rien
         * n'est stocké, aucun schéma ne monte.
         */
        public bool $anySide = false,
        /**
         * <a id="avec-ce-mot-clef"></a>
         * **814.3 / 816.3 — « *Units here WITH [Temporary] have [Shield]* »** (`Black Flame Altar`,
         * task-187) : le mot-clef que l'objet visé doit porter — « *whether or not a permanent has
         * Temporary, is a characteristic of the permanent and may be checked or referenced* » (816.3).
         * Imprimé ou ACCORDÉ par un effet à durée (`Shadow's Call`, 479.3) ; un mot-clef accordé par
         * une autre passive n'est pas vu (lu pendant la couche qui le calcule — zéro occupant).
         * `null` : la population n'en exige aucun.
         */
        public ?GrantableKeyword $keyword = null,
        /**
         * <a id="les-gear"></a>
         * **133.4.a.2 / 809.3 — « *Your GEAR have [Deflect]* »** (`Watchful Curator`, task-211) : la population
         * est bornée aux GEAR, le second type de permanent (133.4.a.2) — le pendant de `$unitsOnly` (141.1).
         * ```
         * 133.4.a.2. Unit and Gear are permanent types.
         * 809.3.     Deflect, and whether or not a Game Object has Deflect, is a characteristic of the permanent …
         * ```
         * Lu dans la collecte du résolveur ({@see LayersResolver} `#chaque-ami`) contre le type IMPRIMÉ
         * (`PrintedCharacteristics::cardTypesOf()`) : un gear n'a pas de Might, donc le seul accord qui le
         * touche est un mot-clef de la couche Ability (479.3), et la compilation refuse une hausse de Might
         * posée sur cette population. Rien n'est stocké, aucun schéma ne monte.
         */
        public bool $gearOnly = false,
        /**
         * <a id="un-supertype"></a>
         * **133.7.a — « *CHAMPION units here have +1 [M]* »** (`Packed Amphitheater`, task-215) : les supertypes
         * que chaque objet de la population doit porter (`champion`), la troisième classification à côté du
         * type et des tags (CardAst 2.184 `superTypeIds`). Lu dans la collecte du résolveur
         * ({@see LayersResolver} `#chaque-ami`) contre les classifications IMPRIMÉES
         * (`PrintedCharacteristics::cardTypesOf()`, qui rend le type ET le supertype). Rien n'est stocké.
         *
         * @var list<string>
         */
        public array $superTypes = [],
    ) {
    }

    /** La même passive, sous « *While I'm [Mighty]* » (`#tant-que-je-suis-mighty`). */
    public function whileSourceIsMighty(): self
    {
        return new self(
            $this->grant,
            $this->unitsOnly,
            $this->excludesSource,
            $this->atSourceLocation,
            $this->condition,
            $this->sourceOnly,
            $this->tags,
            $this->givenByAttachment,
            $this->conditionOnTarget,
            $this->state,
            $this->enemyOnly,
            $this->minimum,
            true,
            $this->anySide,
            $this->keyword,
            $this->gearOnly,
            $this->superTypes,
        );
    }

    /**
     * <a id="sous-un-niveau"></a>
     * **824.1.b.1 — la même passive, ACTIVE seulement sous le seuil d'un `[Level N]`** (`Wuju
     * Master`, task-186 : « *[Level 6][>] Your units have +1 [M]* »). La condition est relue à
     * chaque calcul comme toute condition de passive (`#la-condition`), sur le contrôleur de la
     * SOURCE (824.1.c, 824.1.c.1) ; l'appelant refuse une passive qui en portait déjà une.
     */
    public function underCondition(BoardPredicate $condition): self
    {
        return new self(
            $this->grant,
            $this->unitsOnly,
            $this->excludesSource,
            $this->atSourceLocation,
            $condition,
            $this->sourceOnly,
            $this->tags,
            $this->givenByAttachment,
            $this->conditionOnTarget,
            $this->state,
            $this->enemyOnly,
            $this->minimum,
            $this->whileSourceMighty,
            $this->anySide,
            $this->keyword,
            $this->gearOnly,
            $this->superTypes,
        );
    }

    /** La même passive, bornée par un plancher (`#un-plancher`) — les autres champs ne bougent pas. */
    public function withMinimum(int $minimum): self
    {
        return new self(
            $this->grant,
            $this->unitsOnly,
            $this->excludesSource,
            $this->atSourceLocation,
            $this->condition,
            $this->sourceOnly,
            $this->tags,
            $this->givenByAttachment,
            $this->conditionOnTarget,
            $this->state,
            $this->enemyOnly,
            $minimum,
            $this->whileSourceMighty,
            $this->anySide,
            $this->keyword,
            $this->gearOnly,
            $this->superTypes,
        );
    }
}
