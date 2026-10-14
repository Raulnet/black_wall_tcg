<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Play;

use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Combat\Showdown;
use App\Plugin\Riftbound\Game\Effect\Condition\SourceIsInShowdown;
use App\Plugin\Riftbound\Game\Effect\Condition\SourceMovedThisTurn;
use App\Plugin\Riftbound\Game\Effect\LocationFilter;
use App\Plugin\Riftbound\Game\Layers\MoveKeyword;
use App\Plugin\Riftbound\Game\Layers\PlayKeyword;
use App\Plugin\Riftbound\Game\Layers\PrintedOnlyKeyword;
use App\Plugin\Riftbound\Game\Layers\TriggeredKeyword;

/**
 * **Ce qu'une cible doit être** (355.9) — la contrainte, jamais la cible elle-même.
 *
 * <a id="pourquoi-pas-l-instance"></a>
 * ## Une contrainte compilée, une instance choisie : deux moments, deux objets
 *
 * `RiftboundEffectCompiler` produit un `CompiledEffect` **une fois par `cardId`**, comme une
 * fonction pure du corpus — deux parties qui jouent la même carte compilent le même objet. La cible,
 * elle, est un choix de la 355 fait *dans une partie*, à l'étape 2 du Process of Play, et la 355.15
 * l'y fige. Les deux ne peuvent donc pas vivre au même endroit : mettre l'instance dans la
 * compilation ferait d'un cache de corpus un état de partie.
 *
 * Le choix vit là où la règle le met — dans les `choices` du `ChainItem` (`ChainItem` `#choices`) —
 * et `EffectExecutor` les rapproche au moment de résoudre. `EffectStep::$targetInstanceId` reste
 * pour les appelants **internes** qui construisent un pas avec une cible déjà connue (le Combat, le
 * Cleanup) : eux n'ont jamais eu de choix à faire.
 *
 * <a id="ce-qu-elle-porte"></a>
 * ## Quatre champs, et ils sont mesurés sur le corpus plutôt que prévus
 *
 * Les 31 cartes que `targeting_effect` refusait portent **22 formes distinctes** de nœud `target`,
 * dont deux en couvrent la moitié : `a unit` et `a unit at a battlefield`. Les trois champs
 * ci-dessous sont exactement ce que ces formes-là demandent, et tout le reste — `each`, `up_to`,
 * `all`, un `excludes`, un `namedConditions`, une comparaison de statistique, une référence à une
 * cible déjà choisie — reste **refusé et compté** (`EffectCompilationRefusal::TargetingEffect`,
 * dont le détail nomme désormais la forme). Élargir la contrainte est un travail mesurable ; la
 * deviner d'avance aurait produit des champs qu'aucune carte ne remplit.
 *
 * <a id="ici"></a>
 * ## Le quatrième dit « *here* », et c'est une RELATION et non une propriété
 *
 * ```
 * 359.3.f.1. Some information used by abilities is referenced from the source of those abilities…
 *            This can usually be recognized by the presence of words like "here," "my," or "its."
 * 141.1.a.1. Units are at one of several Locations while on the Board: a Battlefield or their Base.
 * ```
 *
 * Les trois premiers champs se lisent sur la **candidate** — son type, son contrôleur, la Location
 * où elle est. `atSourceLocation` ne se lit sur personne : il compare la Location de la candidate à
 * celle de la **source de la capacité**, donc il demande un second objet que
 * `RiftboundTargetView::legalFor()` ne recevait pas. C'est la seule raison pour laquelle il a fallu
 * changer une signature là-bas plutôt que d'ajouter un `if` dans `admits()`.
 *
 * **Mesuré : 92 nœuds `target` du corpus le portent, sur 90 cartes** — le prédicat de cible le plus
 * fréquent de loin, les dix-sept autres totalisant 44 occurrences. C'est le « *here* » des Attack
 * Triggers (`Crackshot Corsair`, `Yasuo, Remorseful`, `Lucian, Gunslinger`…).
 *
 * <a id="la-regle-gagne"></a>
 * **La grammaire l'appelle `is_at_my_battlefield` et la règle dit LOCATION** — la 141.1.a.1 met une
 * unité « *at one of several Locations … a Battlefield **or their Base*** ». Pris à la lettre, le
 * nom de l'artefact rendrait `false` sur deux unités qui se font face à une Base, c'est-à-dire
 * appliquerait **moins** que la carte. C'est exactement l'arbitrage que la task-35 a tranché pour le
 * « *there* » d'`En Garde` (`.agent/moteur.md`, « la lecture de l'artefact et celle de la règle
 * divergent sur un mot, et c'est la règle qui gagne ») : ce champ lit une **Location**.
 *
 * <a id="pas-une-cible"></a>
 * ## Ce qui n'est PAS une cible, et que la 355.10 range ailleurs
 *
 * - **le Battlefield de « Kill a unit at a battlefield »** — 355.10.b : « *targets a unit, but not
 *   a battlefield, because the units are targets and "at a battlefield" is a restriction* ». D'où
 *   `atBattlefield`, un booléen de **restriction** et pas une seconde cible à choisir ;
 * - **« Kill all gear »** — 355.10.d, programmatique : aucun choix n'est jamais possible. Le nœud
 *   `each`/`all` du CardAst est donc refusé ici et devra être **exécuté sans cible**, pas ciblé ;
 * - **une main, un deck** — 355.10.a : une zone dont le statut d'information n'est pas Public ne se
 *   cible pas. Aucune forme de cette classe n'y mène : la 355.9.a.1 fait de « unit » un objet du
 *   **Board**, et c'est là que `RiftboundTargetView` cherche.
 *
 * <a id="sur-la-chain"></a>
 * ## Le SIXIÈME champ ne filtre rien — il change la zone où l'on cherche (355.9.a.2)
 *
 * ```
 * 355.9.a.   It is a permanent or rune on the board, A SPELL OR ABILITY ON THE CHAIN, a player or
 *            zone…
 * 355.9.a.2. "Spell" and "ability" refer to FINALIZED objects on the Chain unless specified otherwise.
 * 355.9.c.   It is not the spell or ability itself. e.g., A spell that says "Counter a spell"
 *            cannot target itself.
 * ```
 *
 * Les cinq champs ci-dessus se lisent tous sur une candidate **du Board** ; `onChain` dit qu'il
 * n'y a pas de candidate du Board du tout. C'est pour ça qu'il vit dans la **collecte** de
 * `RiftboundTargetView` et non dans `admits()` — la stance d'`atBattlefield` et d'`atSourceLocation`
 * poussée d'un cran : ces deux-là restreignent un balayage, celui-ci le remplace.
 *
 * **La 355.9.c est portée par la même collecte** et pas par un `excludes` : la source d'un
 * « *Counter a spell* » est l'item qui contient l'instruction, donc c'est le balayage qui la saute.
 * Elle est du même coup la première clause de cette classe dont le règlement donne l'exemple mot
 * pour mot.
 */
final readonly class TargetRequirement
{
    /**
     * <a id="nimporte-quel-nombre"></a>
     * **355.13 — « *any number* »**, le plafond qui n'en est pas un (`Fox-Fire`, task-161).
     *
     * Écrit dans `$maximum` plutôt que dans un marqueur à part : tous les lecteurs de la 355.13
     * (s'arrêter, zéro est une réponse, une désignée n'est plus offerte) posent la même question à
     * « *up to N* » et à « *any number* », et la seule différence est qu'aucun N ne referme le rang.
     * `describe()` le rend sous `anyNumber` pour qu'un journal ne lise pas un nombre que la carte
     * n'écrit pas.
     */
    public const ANY_NUMBER = PHP_INT_MAX;

    /**
     * @param list<string> $cardTypeIds les classifications acceptées (`unit`, `gear`…), dans le
     *                                 vocabulaire du corpus ; **non vide**, ce que le constructeur
     *                                 vérifie plutôt que de le promettre par une annotation
     * @param TargetController|null  $controller  355.9.b, relatif au contrôleur de l'item —
     *                                            `null` quand la clause ne restreint rien
     *                                            (`TargetController` `#absence`)
     * @param bool $atBattlefield 355.10.b — « at a battlefield » restreint la cible à une Location
     *                            de Battlefield ; `false` veut dire « n'importe où sur le Board »
     *                            (355.9.a.1), Base comprise, et jamais « à la Base »
     * @param bool $atSourceLocation 359.3.f.1 / 141.1.a.1 — « *here* » : la cible doit être à la
     *                               **Location de la source** de la capacité (`#ici`). `false` ne
     *                               veut pas dire « ailleurs » mais « la clause ne dit rien du
     *                               lieu », comme les deux champs au-dessus
     * @param bool $onChain 355.9.a.2 — « *"Spell" and "ability" refer to FINALIZED objects on the
     *                       Chain unless specified otherwise* ». `true` fait chercher la cible parmi les
     *                       Chain Items **finalisés** au lieu du Board, et c'est le seul champ de
     *                       cette classe qui change la ZONE balayée plutôt que de filtrer une
     *                       candidate (`#sur-la-chain`)
     * @param TargetTag|null $tag 150.2 / 821.1.c — le **tag** que la candidate doit porter, dans
     *                            le vocabulaire fermé de {@see TargetTag} (`#le-cinquieme`).
     *                            `null` veut dire « la clause ne dit rien du tag », comme les
     *                            trois champs au-dessus, et jamais « aucun tag »
     * @param TargetState|null $state 424.1.a / 415.1 — l'**état binaire** que la candidate doit
     *                                porter, dans le vocabulaire fermé de {@see TargetState}
     *                                (`#le-sixieme`). `null` veut dire « la clause ne dit rien de
     *                                l'état », jamais « aucun état » — un `is_stunned` demandé
     *                                écarte une unité saine, il n'écarte pas une unité épuisée
     * @param TargetZone|null $zone 355.9.a / 420.3 — la **zone hors Board** où chercher la carte
     *                              ({@see TargetZone} `#pourquoi-ici`). C'est le SEPTIÈME champ et
     *                              le SECOND qui change la zone balayée plutôt que de filtrer une
     *                              candidate ; `null` veut dire « sur le Board » (355.9.a.1), et
     *                              jamais « n'importe où »
     * @param TargetCostBound|null $costBound 355.9 — le coût IMPRIMÉ que la clause plafonne
     *                                        ({@see TargetCostBound}). `null` veut dire « la clause
     *                                        ne plafonne rien », la stance de `tag` et de `state`
     * @param TargetPlayerRole|null $playerRole 355.9.a — la contrainte ne décrit pas un objet mais
     *                                          un JOUEUR ({@see TargetPlayerRole}, `#le-huitieme`).
     *                                          C'est le seul champ EXCLUSIF de cette classe : posé,
     *                                          `cardTypeIds` est vide et tous les autres critères
     *                                          sont nuls, ce que le constructeur vérifie
     * @param MightBound|null $mightBound 355.9.b / 710 — la **Might courante** que la candidate
     *                                    doit avoir ({@see MightBound} `#pourquoi`). `null` veut
     *                                    dire « la clause ne dit rien de la Might », la stance de
     *                                    `tag`, de `state` et de `costBound` — et c'est le SEUL
     *                                    critère de cette classe qui soit **relu à la résolution**
     *                                    (758.1), parce qu'il est le seul dont la valeur bouge
     * @param TargetController|null $zoneOwner 425.3.a — À QUI est la zone hors Board que `$zone`
     *                                         nomme. `null` veut dire « celle du choisisseur »
     *                                         (740.1.a), ce que {@see TargetZone} `#le-controleur`
     *                                         décrivait comme la seule lecture possible ; posé, il
     *                                         nomme le siège d'en face — la main qu'une révélation
     *                                         vient de rendre publique pour la durée de la
     *                                         résolution (425.1.a.3). Il n'a de sens qu'AVEC une
     *                                         zone, ce que le constructeur vérifie
     */
    public function __construct(
        public array $cardTypeIds,
        public ?TargetController $controller = null,
        public bool $atBattlefield = false,
        public bool $atSourceLocation = false,
        public ?TargetTag $tag = null,
        public bool $onChain = false,
        public ?TargetState $state = null,
        public ?TargetZone $zone = null,
        public ?TargetCostBound $costBound = null,
        public ?TargetPlayerRole $playerRole = null,
        public ?TargetController $zoneOwner = null,
        public ?MightBound $mightBound = null,
        /**
         * <a id="le-dixieme"></a>
         * **Le mot-clef IMPRIMÉ qu'une population exige** — le DIXIÈME champ, et le seul qui se lise
         * dans le corpus plutôt que sur le plateau ou dans la partie.
         *
         * `[Temporary]` (`Petal Pixie`, « *I have +1 [M] for each other friendly unit with
         * [Temporary]* ») en est le seul occupant, et c'est ce qui borne le champ : un mot-clef
         * ACCORDÉ (479.3) demanderait le résolveur de couches, donc relancerait le point fixe de la
         * 478 sur un montant de passive — la borne que
         * {@see \App\Plugin\Riftbound\Service\GameSetup\DerivedAmountShape} `#la-borne-de-la-476`
         * pose pour la Might vaut ici pour la même raison. Ce qui est lu est la couche 0
         * ({@see \App\Plugin\Riftbound\Game\Layers\PrintedCharacteristics} `hasKeyword()`).
         */
        public TriggeredKeyword|PrintedOnlyKeyword|null $keyword = null,
        /**
         * <a id="le-onzieme"></a>
         * **150.2 — les TAGS du corpus qu'une POPULATION exige**, en `originId` et jamais en
         * étiquette imprimée (`TagVocabulary` `#deux-ecritures-dun-meme-tag`).
         *
         * **Ce n'est pas `$tag`, et les deux ne fusionnent pas** : celui-là est le vocabulaire
         * FERMÉ d'un critère de **désignation** que le règlement nomme (821.1.c, `equipment` et
         * rien d'autre — {@see TargetTag} `#pourquoi-une-seule-valeur`) ; celui-ci est la
         * classification **ouverte** que le corpus imprime (`Dragon`, `Mech`) et qu'une passive
         * décrit déjà par la même forme depuis la task-113 ({@see \App\Plugin\Riftbound\Game\Layers\FriendlyGrant}
         * `#le-quatrieme-predicat`). Les confondre aurait demandé d'énumérer le corpus dans un enum
         * que le règlement ne nomme pas.
         *
         * **Tous** les tags demandés doivent être portés — « *another Dragon* » n'en nomme qu'un,
         * et aucun texte du corpus n'en nomme deux.
         *
         * @var list<string>
         */
        public array $tags = [],
        /**
         * <a id="le-douzieme"></a>
         * **355.9.b — l'objet que la clause met HORS de sa population** : « *another* »
         * ({@see TargetExclusion} `#deux-formes-un-champ`).
         *
         * `null` veut dire « la clause n'exclut rien », la stance de `tag`, de `state` et de
         * `costBound` — et jamais « elle n'exclut aucun objet », qui est le contraire. C'est le
         * DOUZIÈME champ et le second qui se lise relativement à quelque chose d'extérieur à la
         * candidate, après `atSourceLocation` : ce qu'il compare est une **instance** que
         * l'appelant va chercher (la source de la capacité, ou la table figée de la 355.15).
         */
        public ?TargetExclusion $excludes = null,
        /**
         * <a id="le-treizieme"></a>
         * **355.13 — combien d'objets la clause fait désigner, quand ce n'est pas exactement un.**
         *
         * ```
         * 355.13. If a card specifies that a player chooses "any number" or "up to" some number of
         *         Game Objects to be affected, they may choose any number of available targets,
         *         INCLUDING ZERO. If they choose zero, the spell or ability can be played without
         *         any targets.
         * ```
         *
         * `null` veut dire « **une** cible », ce qu'écrit tout le corpus d'avant la task-132 ; un
         * entier N ≥ 1 veut dire « de zéro à N », donc N questions successives au plus et une
         * réponse « je m'arrête » offerte dès la première.
         *
         * <a id="le-sans-borne-na-aucun-occupant"></a>
         * **« *Any number* » vaut {@see self::ANY_NUMBER}** (`#nimporte-quel-nombre`) et jamais
         * `null`, qui dit déjà « une seule » — la lecture de 528 cartes. `Fox-Fire` le borne par une
         * somme (`#la-somme-du-groupe`), `Emperor's Divide` et `Azir, Sovereign` par rien d'autre que
         * le plateau.
         */
        public ?int $maximum = null,
        /**
         * <a id="le-quatorzieme"></a>
         * **355.11 — les objets désignés doivent être AU MÊME LIEU**, une contrainte de GROUPE.
         *
         * `Bellows Breath` — « *Deal 1 to up to three units **at the same location*** » — est le
         * seul occupant du corpus, et c'est le premier critère de cette classe qui ne se lise ni
         * sur la candidate ni sur la source mais sur **les réponses déjà données** : la première
         * désignation pose la Location, les suivantes doivent la partager (141.1.a.1).
         *
         * Il n'a donc de sens qu'avec un `maximum`, ce que le constructeur vérifie : borner un
         * groupe d'un seul objet ne dit rien.
         */
        public bool $sameLocation = false,
        /**
         * <a id="le-quinzieme"></a>
         * **416 / 355.14 — combien d'objets la clause fait désigner AU MOINS**, quand ce n'est pas
         * « de zéro à N ».
         *
         * ```
         * 355.9.a.1. "Unit," "gear," and "rune" refer to objects on the Board unless specified
         *            otherwise.
         * 355.13.    … "any number" or "up to" … INCLUDING ZERO.
         * ```
         *
         * « *Ready 2 runes* » (`Dark Child - Starter`) désigne **exactement** deux objets : c'est
         * la forme de la 132 à un mot près — la carte n'écrit pas « *up to* », donc zéro n'est PAS
         * une réponse et la 355.13 ne s'applique pas. Le champ vient donc **à côté** de `$maximum`
         * plutôt qu'à sa place : les deux ensemble disent « de MIN à MAX », et `minimum = maximum`
         * est le seul couple que le corpus écrive.
         *
         * `null` veut dire « la 355.13 s'applique » (zéro est une réponse) et jamais « zéro » :
         * c'est ce que 532 cartes écrivent, et c'est la distinction qui décide si `target:{rang}:
         * done` est offert.
         *
         * <a id="moins-de-candidates-referme"></a>
         * **Moins de N candidates referment le rang sur ce qu'il a**, la stance de la 423.4 (« *as
         * many as possible* ») lue pour un Ready : la 355.8 exige qu'il y en ait **une** pour que
         * la capacité parte (383.3.a.2), pas qu'il y en ait N.
         */
        public ?int $minimum = null,
        /**
         * <a id="en-combat"></a>
         * **466.2.c.3 — « *in combat* »** (`Cannon Barrage`, task-150, ⚖️ n°5 option A) : une unité
         * au Battlefield du Combat COURANT portant la désignation Attacker ou Defender (323.2).
         *
         * **Ce n'est pas un {@see TargetState}**, et la différence est celle de `#letat-dun-objet` :
         * un état est un fait que le plateau STOCKE sur l'objet, « en combat » se DÉRIVE de la
         * Location de l'objet et du Showdown ouvert (344.1). Il est lu par le MÊME prédicat que la
         * condition de source `is_in_combat` ({@see \App\Plugin\Riftbound\Game\Effect\Condition\SourceIsInShowdown}
         * `combatOnly`), appliqué à chaque candidate — hors Combat, la population est VIDE.
         */
        public bool $inCombat = false,
        /**
         * <a id="attache-a-la-source"></a>
         * **718 / 719 — « *attached to me* »** (`Riven, Shattered`, task-150, ⚖️ n°3 option A) : la
         * population est celle des cartes que la SOURCE porte attachées. Une RELATION et non un
         * état : elle se lit sur `attachedToInstanceId()` de la candidate, relativement à la source
         * de la capacité (359.3.f.1), jamais sur un champ que la candidate porterait seule.
         */
        public bool $attachedToSource = false,
        /**
         * <a id="le-type-exclu"></a>
         * **355.9 — « *Choose a NON-UNIT card from it* »** (`Sabotage`, task-154, CardAst 2.163) :
         * les classifications que la candidate ne doit PAS porter, le jumeau nié de
         * `$cardTypeIds`. `[]` partout ailleurs. Il ne décrit aucune population à lui seul — la zone
         * la décrit (`#une-main-est-une-population`) —, il la restreint.
         *
         * @var list<string>
         */
        public array $lacksCardTypeIds = [],
        /**
         * <a id="la-population-alternative"></a>
         * **811.5 / 107.3 — « *gear, unit, OR [Hidden] card* »** (`Pack of Wonders`, task-155,
         * CardAst 2.164) : une population en UNION avec `$cardTypeIds`, décrite par un mot-clef
         * IMPRIMÉ — et c'est la seule qui atteigne une carte FACE CACHÉE : la 811.5.a fait de
         * `[Hidden]` une caractéristique « *independent of the state of being facedown* », donc la
         * carte posée dans une Facedown Zone la porte. `null` partout ailleurs.
         */
        public ?PrintedOnlyKeyword $alternativeKeyword = null,
        /**
         * <a id="toutes-les-zones"></a>
         * **108.2 / 417.1.c — « *Recycle up to 4 cards from TRASHES* »** (`Forge of the Future`,
         * task-156) : la zone hors Board de CHAQUE joueur, et pas celle du choisisseur. Chaque carte
         * désignée retourne au deck de son PROPRIÉTAIRE (417.1.c). N'a de sens qu'avec `$zone` ;
         * `false` partout ailleurs.
         */
        public bool $everyOwner = false,
        /**
         * <a id="au-lieu-dun-designe"></a>
         * **198.2 / 359.3.e.14 — « *an enemy unit AT THE SAME battlefield* », « *units THERE* »**
         * (task-157) : la population est bornée à la Location de l'objet que le pas de ce RANG a
         * désigné, figé par la 355.15. Un Battlefield désigné est lui-même cette Location — la 199.1
         * en fait « *both a location and also a Game Object at that location* »
         * ({@see \App\Plugin\Riftbound\Game\Boardgame::locationOfDesignated()}). Un rang et jamais
         * une instance, la stance de {@see TargetExclusion} `#un-rang-jamais-une-instance`. Tant que
         * le rang n'a rien désigné (l'offre d'une carte en main), la borne ne restreint rien : c'est
         * `$colocated`, posé sur le rang cité, qui garantit que la suite aura une candidate.
         */
        public ?int $atLocationOfStep = null,
        /**
         * <a id="le-lieu-que-la-suite-exige"></a>
         * **355.16 — la clause d'un rang SUIVANT bornée à la Location de celle-ci** (task-157) :
         * « *A player may not make choices during this step that will deterministically result in
         * illegal choices … later in this process* ». `Facebreaker` ne peut pas désigner une unité
         * amie à un Battlefield où aucune unité ennemie ne l'attend, sans quoi le rang suivant
         * n'aurait aucune réponse et l'item resterait Pending — un gel. Jamais écrit par le
         * compilateur : {@see \App\Plugin\Riftbound\Game\Effect\CompiledEffect::targetRequirements()}
         * le DÉRIVE des `$atLocationOfStep` de la suite, donc les deux ne peuvent pas diverger.
         */
        public ?TargetRequirement $colocated = null,
        /**
         * <a id="dans-une-base"></a>
         * **198.1 / 141.1.a.1 — « *a friendly unit IN YOUR BASE* », « *an enemy unit in A base* »**
         * (task-157) : la population est bornée aux Bases, la seconde Location d'une unité, là où
         * `$atBattlefield` la borne aux Battlefields. `$baseOwner` dit À QUI est la Base
         * (740.1.a, relatif au choisisseur) — `null` pour « *a base* », n'importe laquelle.
         */
        public bool $atBase = false,
        public ?TargetController $baseOwner = null,
        /**
         * <a id="la-ou-le-fait-a-eu-lieu"></a>
         * **421.1 / 383.4.a — « *a unit at a battlefield I moved TO OR FROM* »** (`Akali, Deadly
         * Weapon`, task-157) : la population est bornée aux Locations que le FAIT nomme — l'origine
         * que `move_completed` porte (`moved_from`, schéma 1.63) et la Location de la source qui vient
         * d'y arriver. Le choisisseur les reçoit de l'item ({@see \App\Plugin\Riftbound\Game\Chain\ChainItem}
         * `$facts`), jamais d'un état stocké ici.
         */
        public bool $atEventLocations = false,
        /**
         * <a id="la-zone-ou-le-board"></a>
         * **108.3.e / 355.9.a — « *from your Champion Zone OR THE BOARD* »** (`Swift Scout`, task-160) :
         * la population de `$zone` en UNION avec les unités du Board, les deux zones publiques
         * (108.3.e, 107.1.d). N'a de sens qu'avec une `$zone` : seule une origine hors Board peut
         * s'élargir au Board.
         */
        public bool $alsoOnBoard = false,
        /**
         * <a id="que-tu-possedes"></a>
         * **127.1 — « *a Teemo unit YOU OWN* »** (`Swift Scout`, task-160) : le PROPRIÉTAIRE de la
         * candidate est le choisisseur, et non son contrôleur (189 : un contrôle peut changer, la
         * propriété jamais). La restriction de la 355.9.b sur le contrôleur reste `$controller`.
         */
        public bool $ownedByChooser = false,
        /**
         * <a id="la-somme-du-groupe"></a>
         * **355.11 / 710 — « *units … with TOTAL Might 4 or less* »** (`Fox-Fire`, task-161) : une
         * borne sur la SOMME des Might courantes du groupe désigné, et non sur chaque candidate. Lue
         * à chaque désignation (355.11.a, 355.16 : une candidate qui ferait dépasser n'est pas
         * offerte) et relue à la résolution (355.11.b, `EffectExecutor` `#la-somme-relue`). N'a de
         * sens qu'avec un `$maximum`, ce que le constructeur vérifie.
         */
        public ?int $totalMightAtMost = null,
        /**
         * <a id="le-meme-controleur"></a>
         * **740.1 / 355.9.b — « *Choose a unit and an Equipment WITH THE SAME CONTROLLER* »**
         * (`Angle Shot`, task-164) : la candidate doit être contrôlée par le contrôleur de l'objet
         * que le pas de ce RANG a désigné (355.15). Un rang et jamais une instance, la stance de
         * `$atLocationOfStep` ; et comme lui, il pose la 355.16 sur le rang cité
         * (`#le-lieu-que-la-suite-exige`) : on ne désigne pas une unité dont le contrôleur n'a aucun
         * Equipment à offrir ensuite.
         */
        public ?int $controllerOfStep = null,
        /**
         * <a id="un-sort-ou-une-capacite"></a>
         * **355.9.a.2 / 426.1.a — « *Counter an enemy spell OR ABILITY …* »** (`Not So Fast`,
         * task-165) : la population de la Chain comprend aussi les CAPACITÉS, dont aucune carte n'est
         * sur la Chain (377.3.a.1) — la candidate est alors leur SOURCE, où qu'elle soit. N'a de sens
         * que sur la Chain, ce que le constructeur vérifie.
         */
        public bool $includesAbilities = false,
        /**
         * <a id="ce-que-litem-a-choisi"></a>
         * **383.4.b.3 / 355.6 — « *… that CHOOSES a friendly unit or gear* »** (`Not So Fast`,
         * task-165) : l'item visé doit avoir désigné AU MOINS un objet que cette seconde contrainte
         * admet, lue relativement au choisisseur (740.1.a). « *Chooses* » veut dire cible (355.6).
         * N'a de sens que sur la Chain.
         */
        public ?TargetRequirement $chooses = null,
        /**
         * <a id="attache-au-designe"></a>
         * **718 / 818.3 — « *one of ITS Equipment* »** (`Azir, Ascendant`, task-165) : la candidate
         * est attachée à l'objet que le pas de ce RANG a désigné (355.15). Un rang et jamais une
         * instance, la stance de `$controllerOfStep` ; le jumeau lié d'`$attachedToSource`.
         */
        public ?int $attachedToStep = null,
        /**
         * <a id="equipee"></a>
         * **818.3 — « *Choose an EQUIPPED friendly unit* »** (`Strike Down`, task-167) : la candidate
         * est un Top-Most auquel au moins un Equipment est attaché (818.3.b). Un état DÉRIVÉ et jamais
         * stocké, la lecture de `BoundObjectIsEquipped` posée sur une candidate : les cartes attachées
         * de l'instant (`Boardgame::attachedTo()`) et leur tag imprimé (133.8.a), que seul l'appelant
         * sait lire — d'où un drapeau et non un {@see TargetState}, dont `admits()` ne lit que l'instance.
         */
        public bool $equipped = false,
        /**
         * <a id="le-meme-controleur-du-groupe"></a>
         * **355.11 / 740 — les objets désignés doivent-ils avoir le MÊME contrôleur ?** (task-181,
         * `Tricksy Tentacles` : « *any number of enemy units WITH THE SAME CONTROLLER* »). Le jumeau
         * de `sameLocation` : la première désignation pose le contrôleur, les suivantes doivent le
         * partager. **Satisfait par construction en Duel** quand la clause dit aussi « *enemy* » —
         * il n'y a qu'un adversaire (485.2.a) —, et écrit quand même pour le jour où un Mode à
         * équipes en aura deux. N'a de sens qu'avec un `maximum`.
         */
        public bool $sameController = false,
        /**
         * <a id="lui-et-aucun-autre"></a>
         * **359.3.e.9.a / 383.4.b.3 — « *Counter an enemy spell or ability that chooses IT and NO
         * OTHER friendly unit* »** (`Repulse`, task-182) : parmi les objets que l'item visé a
         * désignés et que `$chooses` admet, il y a l'objet que le pas de ce RANG a désigné (355.15),
         * et aucun autre. Les cibles comptées sont celles de la 359.3.e.9.a : un objet resté sur le
         * Board compte même invalidé, un objet parti hors du Board ne compte plus. Un rang et jamais
         * une instance, la stance de `$controllerOfStep` ; un rang pas encore désigné (l'offre d'une
         * carte en main) ne borne rien. N'a de sens qu'avec `$chooses`.
         */
        public ?int $choosesOnlyStep = null,
        /**
         * <a id="ailleurs-que-la-source"></a>
         * **359.3.f.1 / 448.1 — « *an enemy unit AT A DIFFERENT LOCATION* »** (task-183, `Evelynn,
         * Entrancing`) : le contraire d'`$atSourceLocation`, lu sur la même comparaison de deux
         * Locations. Une source qui n'est à aucune Location n'a pas d'« ailleurs » : rien n'est admis.
         */
        public bool $awayFromSource = false,
        /**
         * <a id="lun-de-ces-tags"></a>
         * **150.2 / 133.8.a — « *a Bird, Cat, Dog, OR Poro* »** (task-185, `Starhound`, `Stalking Wolf`) :
         * une DISJONCTION de tags du corpus, en `originId` — la candidate en porte AU MOINS UN. Le
         * jumeau de `$tags` (`#le-onzieme`), qui les exige TOUS : la grammaire écrit les deux dans la
         * même liste, et le compilateur range la liste à plusieurs éléments ici. Vide n'écarte personne.
         *
         * @var list<string>
         */
        public array $anyTags = [],
        /**
         * <a id="sans-ce-tag"></a>
         * **133.8.a / 150.2 — « *a NON-DRAGON unit* »** (task-199, `Ocean Drake`) : les tags du corpus, en
         * `originId`, qu'aucune candidate ne doit porter — le jumeau négatif de `$tags`, lu par le même
         * prédicat ({@see admitsTags()}). Vide n'écarte personne.
         *
         * @var list<string>
         */
        public array $lacksTags = [],
        /**
         * <a id="sans-ce-mot-clef"></a>
         * **479.3.a / 816.3 — « *a friendly unit WITHOUT [Temporary]* »** (task-185, `Shadow's Call`) :
         * le mot-clef que la candidate du Board ne doit PAS avoir, imprimé OU accordé (« *whether or
         * not a permanent has Temporary, is a characteristic … and may be checked* ») — lu par
         * `KeywordsResolver::has()`, le lecteur unique qui voit la couche 2. `null` n'écarte personne.
         */
        public MoveKeyword|PlayKeyword|TriggeredKeyword|null $lacksKeyword = null,
        /**
         * <a id="au-plus-sa-might"></a>
         * **355.14.c — « *damage equal to its Might split among …* »** (`Alpha Strike`, task-186) : le
         * rang dont l'objet désigné FRAPPE, et dont la Might courante borne le nombre de cibles
         * désignables (« *up to, and not exceeding, the initial amount of damage* »). Le maximum est
         * `ANY_NUMBER` à la compilation et se chiffre à la question (`RiftboundTargetChoice`
         * `#au-plus-sa-might`). `null` partout ailleurs.
         */
        public ?int $atMostMightOfStep = null,
        /**
         * <a id="au-plus-le-cout-du-designe"></a>
         * **206 / 355.16 — « *a unit from your trash that costs no more Energy and no more Power than
         * THE KILLED UNIT* »** (`Heedless Resurrection`, task-191) : le coût IMPRIMÉ de la candidate est
         * plafonné par celui de l'objet que ce RANG a désigné — le rang du coût
         * ({@see \App\Plugin\Riftbound\Game\Effect\StepBinding} `#le-rang-du-cout`). Tant que le rang
         * n'a rien désigné (l'étape 2 précède le paiement, 357.2), la borne ne restreint rien, et c'est
         * `$colocated` — la population du coût, bornée en retour — qui tient la 355.16.
         */
        public ?int $printedCostAtMostOfStep = null,
        /**
         * <a id="au-moins-le-cout-du-designe"></a>
         * **355.16 — le miroir** : la population d'un COÛT dont l'objet doit coûter au moins ce que coûte
         * la cible de ce rang (task-191) — « *They cannot choose* » ce qui rendrait la suite illégale.
         */
        public ?int $printedCostAtLeastOfStep = null,
        /**
         * <a id="la-population-dun-cout"></a>
         * **357.2 / 355.16 — cette clause est la population d'un COÛT** (task-191) : portée en
         * `$colocated` par une cible, elle ne contraint que tant que le coût n'est pas PAYÉ — l'objet
         * payé parti (un Kill), la question de la 355.16 a déjà eu sa réponse.
         */
        public bool $boundsAPaidCost = false,
        /**
         * <a id="un-battlefield-filtre"></a>
         * **355.5 / 199.1 / 170.11.a — un Battlefield DÉSIGNÉ borné par ce que la carte en dit**
         * (task-192, {@see LocationFilter}) : « *Choose a battlefield where you have units* » (`Moonfall`).
         * Le contrôle se lit sur le Battlefield et non sur son carton, donc `$controller` reste `null`
         * quand ce champ est posé.
         */
        public ?LocationFilter $battlefieldIs = null,
        /**
         * <a id="ailleurs-que-le-designe"></a>
         * **355.5 / 355.16 — « *and another unit you control AT A DIFFERENT LOCATION* »** (`Smoke and
         * Mirrors`, task-192 ; `Resonating Strike`, VEN) : la candidate n'est PAS à la Location de l'objet
         * désigné à ce rang (199.1 pour un Battlefield désigné). Le jumeau inversé d'`$atLocationOfStep`,
         * lu par le même énumérateur ; un rang pas encore désigné ne borne rien, et la 355.16 tient le
         * premier rang par `$colocated` ({@see boundRank()}).
         */
        public ?int $notAtLocationOfStep = null,
        /**
         * <a id="bannie-par-la-source"></a>
         * **428.3 — « *Cards and effects can refer to cards that were banished by the same object* »**
         * (`Cursed Sarcophagus`, task-193 : « *Play a unit banished with this* ») : la candidate, au
         * Bannissement, porte la marque `banishedBy` de la SOURCE (`CardInstance` `#banni-par`). Elle
         * n'a de sens que dans cette zone, ce que le constructeur tient.
         */
        public bool $banishedBySource = false,
        /**
         * <a id="un-par-lieu"></a>
         * **355.13 / 141.1.a.1 — « *Choose up to one enemy unit AT EACH LOCATION* »** (`Elder Dragon`,
         * task-193) : au plus UNE désignation par Location — chaque Base, chaque Battlefield. Le nombre de
         * désignations n'est pas borné autrement (`$maximum` vaut `ANY_NUMBER`) : c'est le nombre de Locations
         * occupées par des candidates qui le borne, lu par l'énumérateur comme `$sameLocation` l'est.
         */
        public bool $onePerLocation = false,
        /**
         * <a id="lun-de-ces-domaines"></a>
         * **164.1 / 133.3 — « *an enemy CALM unit* »** (task-194, `Decree of Rage` et les trois autres
         * Decrees de VEN) : les domaines que la candidate doit porter, en `originId` du vocabulaire fermé
         * des six domaines — AU MOINS UN, la stance d'`$anyTags` : une carte bi-domaine Calm et Mind est
         * une carte Calm. Lus sur les caractéristiques imprimées (`PrintedCharacteristics::domainsOf()`).
         * Vide n'écarte personne.
         *
         * @var list<string>
         */
        public array $anyDomains = [],
        /**
         * <a id="du-nom-de-la-source"></a>
         * **132.1 / 366.1 — « *a card with MY NAME in your trash* », « *each card with THIS NAME* »** (task-194,
         * `Shadow Assassin`, `Consuming Curse`) : la candidate porte le NOM de la source — le nom imprimé
         * (`PrintedCharacteristics::nameOf()`), jamais l'identifiant : deux impressions d'une carte ont deux
         * `cardId` et un nom. Une RELATION à la source, lue là où la source est connue (le balayage), la stance
         * d'`$attachedToSource`. Une source sans nom n'en partage aucun : rien n'est admis.
         */
        public bool $sharesNameWithSource = false,
        /**
         * <a id="en-showdown"></a>
         * **308.1 / 344.1 — « *a friendly unit IN A SHOWDOWN* »** (`Rogue Assassin`, task-200) : une unité
         * au Battlefield du Showdown COURANT, Combat compris (308.1 : « *If a Showdown or Combat is in
         * progress* »). Le pendant de `#en-combat` sans la désignation : il se DÉRIVE de la Location de
         * l'objet et du Showdown ouvert, par le prédicat de source `is_in_showdown`
         * ({@see \App\Plugin\Riftbound\Game\Effect\Condition\SourceIsInShowdown}) appliqué à chaque
         * candidate — hors Showdown, la population est VIDE.
         */
        public bool $inShowdown = false,
        /**
         * <a id="du-tag-nomme"></a>
         * **763 — « *a unit WITH THE NAMED TAG* »** (`The List`, task-204) : la candidate porte le tag que la
         * SOURCE a nommé (`CardInstance` `#ce-qui-a-ete-nomme`). Une RELATION à la source, lue là où la source
         * est connue (le balayage), la stance de `#du-nom-de-la-source` ; une source qui n'a rien nommé n'admet
         * personne.
         */
        public bool $hasNamedTag = false,
        /**
         * <a id="une-des-relations"></a>
         * **355.9.b (task-208) — « *a friendly unit that's in combat with an enemy Fury unit OR that's being chosen by an
         * enemy Fury spell* »** (`Decree of Focus`) : les RELATIONS que la candidate peut entretenir avec un autre objet
         * ({@see TargetRelation}), en DISJONCTION — au moins une doit tenir, pour N relations. Lues sur le plateau par
         * `RiftboundTargetView` `#une-relation-tient`. Vide n'écarte personne.
         *
         * @var list<TargetRelation>
         */
        public array $anyOfRelations = [],
        /**
         * <a id="qui-a-bouge-ce-tour"></a>
         * **421.1 (task-212) — « *an enemy unit THAT MOVED THIS TURN* »** (`Siren's Song`) : la candidate a accompli au
         * moins un Move ce tour, lu au registre du tour par le prédicat de source « *if I moved this turn* »
         * ({@see \App\Plugin\Riftbound\Game\Effect\Condition\SourceMovedThisTurn}) appliqué à chaque candidate —
         * la stance de `#en-showdown`. Un fait de la PARTIE, jamais du corpus.
         */
        public bool $movedThisTurn = false,
        /**
         * <a id="parmi-les-objets-du-fait"></a>
         * **383.4.e.2.a / 355.5 — « *give ONE OF THEM +2 [M]* »** (`Demacian Standard`, task-227) : la candidate est un
         * objet du LOT que l'acte a fait partir (`EventIdentity` `#le-lot`), lu sur l'item par l'appelant et jamais
         * stocké ici — la stance de `#la-ou-le-fait-a-eu-lieu`. Un objet arrivé APRÈS l'acte n'en est pas (⚖️ n°3 en A).
         */
        public bool $amongEventLot = false,
        /**
         * <a id="une-des-clauses"></a>
         * **355.9.b (task-231) — « *a unit with 3 [M] or less OR A GEAR* »** (`Burn Away`), « *a unit at a battlefield
         * or a gear* » (`Fading Memories`) : les ALTERNATIVES de la clause ({@see TargetClause}), en DISJONCTION — au
         * moins une doit admettre la candidate, chacune lue sur SA classification (un « *unit gear* » passe par celle
         * des deux qui l'admet). `$cardTypeIds` porte l'union de leurs types, donc tout lecteur qui ne connaît que le
         * type voit la population entière ; la borne et la Location d'une alternative ne valent que pour elle, et
         * `$mightBound` reste `null`. Lues par `RiftboundTargetView` `#une-clause-tient` et relues à la résolution
         * (`EffectExecutor` `#la-borne-est-relue-pourquoi`). Vide n'écarte personne.
         *
         * @var list<TargetClause>
         */
        public array $anyOfClauses = [],
    ) {
        if ($onePerLocation && $maximum === null) {
            throw new \LogicException('Rule 355.13: one object per Location is a designation of several objects.');
        }

        if ($banishedBySource && $zone !== TargetZone::Banishment) {
            throw new \LogicException('Rule 428.3: only a card in Banishment was banished by an object.');
        }

        if ($choosesOnlyStep !== null && $chooses === null) {
            throw new \LogicException('Rule 359.3.e.9.a: "it and no other" bounds what the item chooses.');
        }

        if (($includesAbilities || $chooses !== null) && !$onChain) {
            throw new \LogicException('Rule 355.9.a.2: only an item on the Chain is a spell or an ability that chooses.');
        }

        if ($totalMightAtMost !== null && ($maximum === null || $totalMightAtMost < 0)) {
            // 355.11 — une borne de groupe suppose un groupe, et une somme de Might est positive ou
            // nulle (une Might est un nombre du plateau, 710).
            throw new \LogicException('Rule 355.11: a total-Might bound constrains a group of targets.');
        }

        if ($alsoOnBoard && $zone === null) {
            throw new \LogicException('Rule 355.9.a: only a zone other than the Board widens to the Board.');
        }

        if ($baseOwner !== null && !$atBase) {
            throw new \LogicException('Rule 198.1: a base owner names a base, and this clause names none.');
        }

        if ($atBase && $atBattlefield) {
            // 141.1.a.1 — une unité est à UNE Location, Battlefield ou Base : les deux bornes ensemble
            // ne décriraient aucune population.
            throw new \LogicException('Rule 141.1.a.1: a target is sought at a battlefield or in a base, never both.');
        }

        if ($everyOwner && ($zone === null || $zoneOwner !== null)) {
            throw new \LogicException('Rule 108.2: every owner\'s zone is a zone, and nobody\'s in particular.');
        }

        if ($minimum !== null && ($maximum === null || $minimum < 1 || $minimum > $maximum)) {
            // 355.14 — un plancher sans plafond ne dit pas combien, et un plancher au-dessus du
            // plafond ne décrit aucun coup. Le seul couple du corpus est `minimum === maximum`.
            throw new \LogicException('Rule 355.14: a designation floor is a positive number within its ceiling.');
        }

        if ($maximum !== null && $maximum < 1) {
            // 355.13 — « *up to* some number » : zéro est une RÉPONSE, jamais une borne. Une clause
            // qui ferait désigner « jusqu'à zéro objet » ne décrirait aucun coup.
            throw new \LogicException('Rule 355.13: an "up to" clause designates at least one object.');
        }

        if ($sameController && $maximum === null) {
            // 355.11 — `#le-meme-controleur-du-groupe`, la même garde que celle de dessous.
            throw new \LogicException('Rule 355.11: a same-controller group needs more than one object.');
        }

        if ($sameLocation && $maximum === null) {
            // 355.11 — une contrainte de groupe suppose un groupe : la Location partagée est posée
            // par la PREMIÈRE désignation, et une clause à cible unique n'en a pas de seconde à
            // contraindre (`#le-quatorzieme`).
            throw new \LogicException('Rule 355.11: a same-location group needs more than one object.');
        }

        if ($zoneOwner !== null && $zone === null) {
            // 355.9.a — un propriétaire de zone sans zone ne dit rien : la population balayée est
            // celle du Board, dont le propriétaire est déjà porté par `controller`. Deux champs
            // qui diraient la même chose au même moment finiraient par se contredire.
            throw new \LogicException('Rule 355.9.a: a zone owner without a zone names nothing.');
        }

        if ($playerRole !== null) {
            // 355.9.a range les cibles en familles, et « *a player* » n'est pas « *a permanent … on
            // the board* » : un joueur n'a ni classification, ni Location, ni tag, ni état, ni coût
            // imprimé, donc un critère d'objet posé à côté ne décrirait aucune population. La garde
            // est ici plutôt que dans l'appelant pour la raison qui met déjà celle d'`onChain` ici :
            // c'est un invariant de l'objet, pas une politique du compilateur.
            if ($cardTypeIds !== [] || $controller !== null || $atBattlefield || $atSourceLocation
                || $tag !== null || $onChain || $state !== null || $zone !== null || $costBound !== null
                || $mightBound !== null || $keyword !== null || $tags !== [] || $anyTags !== [] || $lacksKeyword !== null
                || $anyDomains !== []
                // 355.9.a — un joueur n'est ni exclu par « *another* » (aucun texte du corpus ne
                // l'écrit) ni désigné « *jusqu'à N* » : les deux critères de la task-132 sont des
                // critères d'OBJET comme les onze au-dessus. Le TROISIÈME (`sameLocation`) n'a pas
                // à figurer ici — la garde de groupe ci-dessus l'a déjà refusé sans maximum, donc
                // il ne peut pas arriver seul.
                || $excludes !== null || $maximum !== null || $minimum !== null
                // 466.2.c.3 / 718 — deux critères d'OBJET de plus (task-150).
                || $inCombat || $attachedToSource || $equipped
                // 355.9.b (task-208, task-231) — une relation, une alternative sont des critères d'OBJET.
                || $anyOfRelations !== [] || $anyOfClauses !== []
            ) {
                throw new \LogicException('Rule 355.9.a: a player target carries no object criterion.');
            }

            return;
        }

        if ($onChain && $zone !== null) {
            // 355.9.a range les cibles en familles et une candidate n'appartient qu'à une :
            // « *a spell or ability on the Chain* » et « *a card in a zone other than the Board* »
            // sont deux balayages, et les demander ensemble ne décrirait aucune population.
            throw new \LogicException('Rule 355.9.a: a target is sought on the Chain or in a zone, never both.');
        }

        // **La TROISIÈME est un ÉTAT du Board** (442.2, task-196) : « *something that's [Empowered]* »
        // décrit sa population par un état que seuls des Game Objects du Board portent — la population
        // est bornée par lui (`BoardPopulation` `#quelque-chose`).
        // **La QUATRIÈME est un MOT-CLEF** (task-201) : « *cards with [Reaction]* » (`Mystic Vortex`) ne nomme
        // aucune classification, et le mot-clef borne la population aussi bien qu'un tag.
        if ($cardTypeIds === [] && $zone === null && $tags === [] && $anyTags === [] && $state === null && $keyword === null) {
            // Une cible sans type acceptable ne peut jamais être satisfaite, donc la carte ne
            // serait jamais jouable — un refus de compilation est la réponse, pas un objet vide.
            //
            // <a id="une-main-est-une-population"></a>
            // **L'EXCEPTION est la main révélée de la 425.3.a**, et elle est de règle et non de
            // tolérance : « *Choose a card from it* » ne nomme aucune classification parce que la
            // ZONE est déjà la population — c'est la famille « *a card in a zone other than the
            // Board* » de la 355.9.a, où le type borne ce que la zone ne borne pas. Sur le Board
            // l'absence de type est un trou de grammaire ; ici c'est ce que la carte imprime.
            //
            // **La SECONDE est un TAG** (150.2, task-122, `#le-onzieme`) : « *another **Dragon*** »
            // décrit sa population par étiquette et le corpus ne lui donne aucun type — le tag dit
            // QUOI chercher aussi bien qu'une classification, donc la population est bornée.
            //
            // **La condition lit `$zone` et non `$zoneOwner` depuis la task-129**, et c'est la
            // phrase ci-dessus lue à la lettre plutôt qu'un élargissement : ce qui borne la
            // population est la ZONE (« *a card in a zone other than the Board* »), pas le fait
            // qu'elle soit celle d'en face. `Altar of Memories` en est le second occupant — « *put
            // **a card** from your hand on the top or bottom of your Main Deck* », une zone du
            // CHOISISSEUR (740.1.a) —, et le masquage ne bouge pas d'un iota : il se lit sur
            // `hidesItsCandidates()`, qui répond de la zone ET de son propriétaire.
            throw new \LogicException('Rule 355.9.a: a target requirement must name at least one card type.');
        }
    }

    /**
     * <a id="le-huitieme"></a>
     * **355.9.a** — cette contrainte décrit-elle un JOUEUR plutôt qu'un objet ?
     *
     * Le HUITIÈME champ, et le seul qui ne filtre ni ne déplace un balayage : il en **remplace** la
     * population entière. `onChain` et `zone` disent où chercher une carte ; celui-ci dit qu'on ne
     * cherche aucune carte — les candidates sont les SIÈGES de la partie, que rien du Board ne
     * décrit. C'est aussi pourquoi il est exclusif : voir le constructeur.
     */
    public function isPlayer(): bool
    {
        return $this->playerRole !== null;
    }

    /**
     * <a id="une-borne-de-lieu"></a>
     * **811.1.d.2 — cette contrainte peut-elle être bornée à UN Battlefield ?**
     *
     * ```
     * 811.1.d.2. … those targets must be chosen from among options at that battlefield, UNLESS the
     *            ability explicitly restricts targeting in a way that makes this impossible.
     * ```
     *
     * La clause « *unless* » est lue ici, et **structurellement** : les trois formes ci-dessous ne
     * désignent rien qui ait une Location, donc les borner ne laisserait **aucune** candidate à des
     * clauses que la règle ne veut pas fermer — un Chain Item est sur la Chain (355.9.a.2, `chain`
     * sans index), une carte d'une zone hors Board est dans un Trash ou une main (355.9.a), et un
     * joueur n'est nulle part (`#les-sieges`).
     *
     * **Ce n'est pas une lecture de TEXTE**, et c'est ce qui la garde sûre : la règle dit
     * « *explicitly restricts targeting in a way that makes this impossible* », donc ce qu'il faut
     * constater est l'**impossibilité**, que ces trois champs disent seuls. Une clause « *at base* »
     * ou « *at another location* » n'a aucun champ dans ce vocabulaire aujourd'hui — elle
     * n'existe pas au corpus —, et le jour où elle en aurait un, c'est ici qu'elle s'ajouterait.
     *
     * **Elle en a un depuis la task-192** : « *another unit you control AT A DIFFERENT LOCATION* »
     * (`#ailleurs-que-le-designe`) — la 811.1.d.4 cite `Smoke and Mirrors` mot pour mot : la première
     * cible peut être choisie au Battlefield caché, donc elle doit l'être ; la seconde est ailleurs que
     * la première PAR CONSTRUCTION, donc elle n'est pas bornée.
     */
    /**
     * <a id="un-groupe"></a>
     * **355.11 — une restriction tenue par le GROUPE de cibles** : la somme des Might (`Fox-Fire`), le même lieu
     * (`Bellows Breath`, « *up to three units at the same location* ») ou le même contrôleur. C'est ce que la 355.11.b
     * relit à la résolution, et que le sous-ensemble MAXIMAL de la 355.11.b.1 doit retenir (task-225).
     */
    public function constrainsTheGroup(): bool
    {
        return $this->totalMightAtMost !== null || $this->sameLocation || $this->sameController;
    }

    public function admitsALocationBound(): bool
    {
        return !$this->onChain && $this->zone === null && !$this->isPlayer() && $this->notAtLocationOfStep === null;
    }

    /**
     * <a id="une-main-revelee-est-publique"></a>
     * **108.7 / 425.1 — les candidates de cette contrainte sont-elles de l'Information PRIVÉE ?**
     *
     * ```
     * 108.7.     A player's hand is Private Information.
     * 425.1.     Revealing is the act of PRESENTING A CARD TO ALL PLAYERS from a zone that one or
     *            more players do not have access to the information of.
     * 425.1.a.3. … for the duration of the resolution.
     * ```
     *
     * `TargetZone::isPrivate()` répond de la ZONE ; celle-ci répond de la **question**, et les deux
     * divergent sur un seul cas — la main qu'une révélation vient d'ouvrir (`zoneOwner`, task-99).
     * Une main d'en face n'est désignable que **parce qu'**un pas antérieur l'a présentée à tout le
     * monde, donc masquer ses candidates cacherait ce que la règle vient de montrer.
     *
     * **C'est la RÈGLE qui porte l'exception et jamais le masque** : sans `zoneOwner`, la zone est
     * celle du choisisseur (740.1.a) et rien ne l'a révélée — le `detail` reste absent pour l'autre
     * siège, la forme de la 423.1.a mot pour mot.
     */
    public function hidesItsCandidates(): bool
    {
        return ($this->zone?->isPrivate() ?? false) && $this->zoneOwner === null;
    }

    /** Cette classification est-elle l'une de celles que la clause accepte ? */
    public function admitsType(string $cardTypeId): bool
    {
        // 355.9 — « *a non-unit card* » (`#le-type-exclu`) : une classification niée écarte la
        // candidate qui la porte, quelle que soit la liste positive.
        if (in_array($cardTypeId, $this->lacksCardTypeIds, true)) {
            return false;
        }

        // 425.3.a — une liste vide n'existe qu'avec un `zoneOwner`, et elle dit « n'importe quelle
        // carte de cette zone » (`#une-main-est-une-population`). Le constructeur est seul à
        // garantir que les deux voyagent ensemble, donc ce `true` n'est jamais rendu ailleurs.
        if ($this->cardTypeIds === []) {
            return true;
        }

        return in_array($cardTypeId, $this->cardTypeIds, true);
    }

    /**
     * **355.9 — ces classifications (celles d'UNE carte) satisfont-elles la clause ?** L'une doit
     * être admise, et aucune ne doit être niée (`#le-type-exclu`) : une unité-gear n'est pas une
     * « *non-unit card* ».
     *
     * @param list<string> $cardTypeIds
     */
    public function admitsTypes(array $cardTypeIds): bool
    {
        if (array_intersect($cardTypeIds, $this->lacksCardTypeIds) !== []) {
            return false;
        }

        foreach ($cardTypeIds as $type) {
            if ($this->admitsType($type)) {
                return true;
            }
        }

        return false;
    }

    /**
     * <a id="le-cinquieme"></a>
     * **150.2 / 821.1.c** — ces tags satisfont-ils la clause ?
     *
     * `true` quand la clause n'en demande aucun : l'absence de restriction n'écarte personne, la
     * stance de `controller` (`TargetController` `#absence`) et des deux booléens de Location.
     *
     * **Le tag se lit sur la candidate et jamais sur son TYPE**, alors que les deux vivent dans la
     * même table de classifications : `unit` et `equipment` y sont deux lignes de la même carte, et
     * un moteur qui les confondrait rendrait « un gear » et « une carte taguée Equipment » égaux —
     * ils ne le sont que sur le corpus d'aujourd'hui (mesuré : **40 cartes taguées `Equipment`, 40
     * de type `gear`**), et ce serait une coïncidence promue en règle.
     *
     * @param list<string> $tags les `originId` des tags de la candidate
     */
    public function admitsTags(array $tags): bool
    {
        if ($this->tag !== null && !in_array($this->tag->value, $tags, true)) {
            return false;
        }

        // 150.2 — `#le-onzieme` : les tags du CORPUS, tous exigés ensemble. Une liste vide n'écarte
        // personne, la stance de la ligne au-dessus.
        foreach ($this->tags as $required) {
            if (!in_array($required, $tags, true)) {
                return false;
            }
        }

        // 133.8.a (task-199) — `#sans-ce-tag` : aucun.
        if (array_intersect($this->lacksTags, $tags) !== []) {
            return false;
        }

        // 150.2 (task-185) — `#lun-de-ces-tags` : un seul suffit.
        return $this->anyTags === [] || array_intersect($this->anyTags, $tags) !== [];
    }

    /**
     * **164.1 — ces domaines satisfont-ils la clause ?** (`#lun-de-ces-domaines`) — au moins un des
     * domaines demandés ; `true` quand la clause n'en demande aucun.
     *
     * @param list<string> $domains les `originId` des domaines de la candidate
     */
    public function admitsDomains(array $domains): bool
    {
        return $this->anyDomains === [] || array_intersect($this->anyDomains, $domains) !== [];
    }

    /** Cette clause lit-elle un DOMAINE de la candidate ? — la garde de ses lecteurs. */
    public function readsDomains(): bool
    {
        return $this->anyDomains !== [];
    }

    /** Cette clause lit-elle un TAG de la candidate ? — la garde de ses lecteurs, qui paient la lecture. */
    public function readsTags(): bool
    {
        return $this->tag !== null || $this->tags !== [] || $this->anyTags !== [] || $this->lacksTags !== [];
    }

    /**
     * **466.2.c.3 — la candidate est-elle EN COMBAT ?** (`#en-combat`) — au Battlefield du Combat
     * courant (344.1, par le prédicat de source) ET désignée Attacker ou Defender (323.2).
     */
    public function admitsCombat(Boardgame $game, CardInstance $instance): bool
    {
        // 421.1 (task-212) — `#qui-a-bouge-ce-tour`.
        if ($this->movedThisTurn
            && !(new SourceMovedThisTurn(1))->isSatisfiedBy($game, $instance->controllerIndex(), $instance->instanceId)
        ) {
            return false;
        }

        // 308.1 / 344.1 (task-200) — `#en-showdown`.
        if ($this->inShowdown
            && !(new SourceIsInShowdown())->isSatisfiedBy($game, $instance->controllerIndex(), $instance->instanceId)
        ) {
            return false;
        }

        if (!$this->inCombat) {
            return true;
        }

        $markers = $instance->statusMarkers();

        return (new SourceIsInShowdown(combatOnly: true))->isSatisfiedBy($game, $instance->controllerIndex(), $instance->instanceId)
            && (in_array(Showdown::ATTACKER, $markers, true) || in_array(Showdown::DEFENDER, $markers, true));
    }

    /** **718 — la candidate est-elle attachée à la SOURCE ?** (`#attache-a-la-source`) */
    public function admitsAttachment(CardInstance $instance, ?string $sourceInstanceId): bool
    {
        return !$this->attachedToSource
            || ($sourceInstanceId !== null && $instance->attachedToInstanceId() === $sourceInstanceId);
    }

    /**
     * <a id="le-sixieme"></a>
     * **424.1.a / 415.1** — cette candidate porte-t-elle l'état que la clause demande ?
     *
     * `true` quand la clause n'en demande aucun, la stance exacte d'{@see admitsTags()} : l'absence
     * de restriction n'écarte personne.
     *
     * **L'état se lit sur l'INSTANCE et jamais sur la carte**, ce qui distingue ce critère des cinq
     * autres : `cardTypeIds`, `tag` et les deux Locations se répondent depuis le corpus ou depuis
     * le plateau, quand Stunned et Exhausted sont des champs que la partie a **écrits**. C'est
     * aussi pourquoi il n'est jamais figé : la 355.15 fige le CHOIX, pas ce qui le rendait légal.
     */
    public function admitsState(CardInstance $instance): bool
    {
        return $this->state === null || $this->state->admits($instance);
    }

    /**
     * <a id="le-septieme"></a>
     * **355.9** — ce coût imprimé tient-il sous ce que la clause plafonne ?
     *
     * `true` quand elle ne plafonne rien, la stance exacte d'{@see admitsTags()}. Les deux nombres
     * viennent du CORPUS et non du plateau ({@see TargetCostBound} `#imprime`), ce qui est ce qui
     * les rend lisibles sur une carte au Trash ou en main.
     */
    public function admitsPrintedCost(?int $energy, ?int $power, ?int $chooserPoints = null, ?int $sourceMight = null): bool
    {
        return $this->costBound === null || $this->costBound->admits($energy, $power, $chooserPoints, $sourceMight);
    }

    /**
     * <a id="le-neuvieme"></a>
     * **355.9.b / 710** — cette Might satisfait-elle ce que la clause exige ?
     *
     * `true` quand elle n'exige rien, la stance exacte d'{@see admitsTags()}. À la différence des
     * huit autres critères, celui-ci prend **deux** nombres : la Might de la candidate et celle du
     * référent, que seul l'appelant sait aller chercher ({@see MightBound} `#trois-bornes`) — c'est
     * la raison pour laquelle il ne se répond pas depuis la seule `CardInstance`.
     */
    public function admitsMight(?int $might, ?int $bounded): bool
    {
        return $this->mightBound === null || $this->mightBound->admits($might, $bounded);
    }

    /**
     * <a id="le-dixieme-predicat"></a>
     * **Ce mot-clef imprimé satisfait-il la clause ?**
     *
     * `true` quand elle n'en demande aucun, la stance exacte d'{@see admitsTags()}. Comme le
     * plafond de coût, la lecture vient du CORPUS et non du plateau (`#le-dixieme`) : c'est
     * l'appelant qui va la chercher, parce que `Game/` ne lit jamais le corpus (§7.3).
     */
    public function admitsKeyword(bool $carriesIt): bool
    {
        return $this->keyword === null || $carriesIt;
    }

    /**
     * <a id="le-douzieme-predicat"></a>
     * **355.9.b — cette candidate est-elle celle que « *another* » met dehors ?**
     *
     * `true` quand la clause n'exclut rien, la stance exacte d'{@see admitsTags()} : l'absence de
     * restriction n'écarte personne.
     *
     * **L'instance exclue est RÉSOLUE par l'appelant et passée ici**, comme la Might du référent
     * d'une borne : elle ne dépend pas de la candidate (c'est la source de la capacité, ou l'objet
     * qu'un rang antérieur a désigné), donc la relire par candidate poserait N fois la même
     * question. `null` dit « rien à écarter » et n'écarte personne
     * ({@see TargetExclusion::excluded()}).
     */
    public function admitsAgainstExclusion(?string $excluded, string $instanceId): bool
    {
        return $this->excludes === null || $excluded === null || $excluded !== $instanceId;
    }

    /**
     * **355.13 — combien d'objets restent à désigner**, ce que l'attente sert sous `remaining`.
     *
     * `null` sur une clause à cible unique : la question ne se pose pas, et servir `1` ferait lire
     * « il en reste une à prendre » là où il en faut exactement une — c'est la distinction que
     * `.agent/routing.md` tient entre une clef absente et une clef vide.
     */
    public function remainingAfter(int $designated): ?int
    {
        // `#nimporte-quel-nombre` (task-161) — « *any number* » n'a aucun reste chiffrable : servir
        // `PHP_INT_MAX - n` ferait lire un nombre que la carte n'écrit pas.
        if ($this->maximum === null || $this->maximum === self::ANY_NUMBER) {
            return null;
        }

        return max(0, $this->maximum - $designated);
    }

    /**
     * <a id="zero-est-une-reponse"></a>
     * **355.13 — « *including zero* » s'applique-t-il à cette clause ?**
     *
     * `true` pour un « *up to N* », qui ne rend jamais la carte injouable (`RiftboundTargetChoice`
     * `#jusqu-a-n-nest-jamais-injouable`) ; `false` pour une clause à cible unique **et** pour un
     * « *Ready 2 runes* », dont la 355.8 exige une candidate. C'est le prédicat que les quatre
     * lecteurs de la 355.8 interrogent, à la place du `maximum !== null` qu'ils lisaient : la 132
     * avait fait des deux la même question, et la 142 les sépare.
     */
    public function mayDesignateNone(): bool
    {
        return $this->maximum !== null && $this->minimum === null;
    }

    /**
     * **355.13 / 355.14 — le contrôleur peut-il s'ARRÊTER après N désignations ?**
     *
     * `target:{rang}:done` n'est offert qu'à partir du plancher : « *Ready 2 runes* » n'en offre
     * jamais (le rang se referme de lui-même à la seconde), « *up to 3* » l'offre dès la première.
     */
    public function mayStopAfter(int $designated): bool
    {
        return $this->maximum !== null && $designated >= ($this->minimum ?? 0);
    }

    /**
     * **355.16 — la même contrainte, sachant qu'un rang suivant se bornera à la Location de la
     * désignée** (`#le-lieu-que-la-suite-exige`). Le seul écrivain est `CompiledEffect`.
     */
    /**
     * `#le-lieu-que-la-suite-exige` — le rang ANTÉRIEUR auquel cette clause se lie (sa Location, son
     * contrôleur, ou l'objet qu'elle exclut), celui sur lequel la 355.16 pose sa contrainte ; `null`
     * sinon.
     *
     * <a id="lautre-que-celui-la"></a>
     * **355.16 (task-169) — « *… to ANOTHER friendly unit* » exclut l'objet d'un rang antérieur**
     * (`Deathgrip`) : désigner au premier rang la seule unité amie laisserait le second sans réponse,
     * et la carte resterait Pending sans rien à payer — le gel que la mesure CPU a trouvé. L'exclusion
     * ne lie que la clause OBLIGATOIRE d'UN objet : « *up to one other unit* » (`Piercing Light`)
     * peut répondre zéro, et ne contraint donc rien.
     */
    public function boundRank(): ?int
    {
        $excluded = $this->maximum === null && $this->minimum === null
            ? $this->excludes?->ofStep
            : null;

        // 355.16 / 359.3.e.9.a (task-182) — « *Counter an enemy spell … that chooses IT* » (`Repulse`) :
        // désigner au premier rang une unité qu'aucun item ennemi ne vise seule laisserait le
        // contre sans réponse (`#lui-et-aucun-autre`).
        return $this->atLocationOfStep ?? $this->notAtLocationOfStep ?? $this->controllerOfStep ?? $this->choosesOnlyStep
            // 355.16 (task-191) — `#au-moins-le-cout-du-designe`.
            ?? $this->printedCostAtLeastOfStep ?? $excluded;
    }

    /**
     * 808.1.d.3 (task-222) — la même clause, son « *here* » lu à une Location NOTÉE plutôt qu'à celle de la source
     * (partie du Board) : elle balaie les Battlefields, et l'appelant la borne au lieu noté
     * (`EffectExecutor::eachOf()`).
     */
    public function atANotedLocation(): self
    {
        return new self(...array_merge(get_object_vars($this), ['atSourceLocation' => false, 'atBattlefield' => true]));
    }

    /** `#au-plus-sa-might` — la même clause, bornée par la Might de ce rang. */
    public function withAtMostMightOf(int $step): self
    {
        return new self(...array_merge(get_object_vars($this), ['atMostMightOfStep' => $step]));
    }

    /** `#au-plus-sa-might` — la même clause, son maximum chiffré à l'instant de la question. */
    public function withMaximum(int $maximum): self
    {
        return new self(...array_merge(get_object_vars($this), ['maximum' => max(0, $maximum)]));
    }

    /**
     * `#le-quinzieme` (task-220) — la même clause, faite de N désignations distinctes et obligatoires : « *Banish THAT
     * MANY units you control* » quand l'étape 2 a déclaré X = N (`ChosenAmountShape`). N = 1 est la clause d'une cible.
     */
    public function withExactly(int $count): self
    {
        return $count < 2 ? $this : new self(...array_merge(get_object_vars($this), ['maximum' => $count, 'minimum' => $count]));
    }

    /** `TargetExclusion` `#lobjet-du-fait` — la même clause, son exclusion liée à l'objet du fait. */
    public function withExclusion(TargetExclusion $excludes): self
    {
        return new self(...array_merge(get_object_vars($this), ['excludes' => $excludes]));
    }

    public function withColocated(self $later): self
    {
        return new self(...array_merge(get_object_vars($this), ['colocated' => $later]));
    }

    /**
     * <a id="les-rangs-dune-seconde-execution"></a>
     * **820.2.a — la même contrainte, dont les RANGS cités sont décalés d'une exécution** (task-164,
     * `Piercing Light`) : « *up to one OTHER unit* » exclut la cible de SA moitié du `[Repeat]`, pas
     * celle de la première ({@see \App\Plugin\Riftbound\Game\Effect\EffectStep}
     * `#les-rangs-dune-seconde-execution`). Rend `$this` quand aucun rang n'est cité.
     */
    public function withShiftedRanks(int $by): self
    {
        $excluded = $this->excludes?->ofStep;

        if ($by === 0 || ($excluded === null && $this->atLocationOfStep === null && $this->controllerOfStep === null
            && $this->notAtLocationOfStep === null)
        ) {
            return $this;
        }

        return new self(...array_merge(get_object_vars($this), [
            'excludes' => $excluded === null || $excluded < 0 ? $this->excludes : TargetExclusion::ofStep($excluded + $by),
            'atLocationOfStep' => $this->atLocationOfStep === null ? null : $this->atLocationOfStep + $by,
            'controllerOfStep' => $this->controllerOfStep === null ? null : $this->controllerOfStep + $by,
            'notAtLocationOfStep' => $this->notAtLocationOfStep === null ? null : $this->notAtLocationOfStep + $by,
        ]));
    }

    /**
     * **198.2 — cette candidate est-elle à la Location où la clause la borne ?** `$bound` est la
     * Location lue par l'appelant (celle du désigné, ou du fait) ; `null` ne borne rien.
     *
     * @param list<string>|null $bounds les Locations admises, `null` quand la clause n'en borne aucune
     */
    public function admitsLocation(?string $location, ?array $bounds): bool
    {
        return $bounds === null || ($location !== null && in_array($location, $bounds, true));
    }

    /**
     * Ce que la contrainte demande, dans une forme qu'un journal et un écran peuvent lire.
     *
     * @return array{cardTypeIds: list<string>, controller: string|null, atBattlefield: bool, atSourceLocation: bool, tag: string|null, onChain: bool, state: string|null, zone: string|null, costBound: array{maxEnergy: int|null, maxPower: int|null, energyBelowChooserPoints?: true}|null, playerRole: string|null, mightBound: string|null, keyword: string|null, excludes: string|null, maximum: int|null, sameLocation: bool, minimum: int|null, inCombat: bool, attachedToSource: bool, lacksCardTypeIds: list<string>, alternativeKeyword: string|null, everyOwner?: true, atLocationOfStep?: int, colocated?: array<string, mixed>, atBase?: string, atEventLocations?: true, anyNumber?: true, totalMightAtMost?: int, controllerOfStep?: int, includesAbilities?: true, chooses?: array<string, mixed>, attachedToStep?: int, equipped?: true, lacksTags?: list<string>, inShowdown?: true, anyOfRelations?: list<string>, anyOfClauses?: list<string>, movedThisTurn?: true, amongEventLot?: true}
     */
    public function describe(): array
    {
        $shape = [
            'cardTypeIds' => $this->cardTypeIds,
            'controller' => $this->controller?->value,
            'atBattlefield' => $this->atBattlefield,
            'atSourceLocation' => $this->atSourceLocation,
            'tag' => $this->tag?->value,
            'onChain' => $this->onChain,
            'state' => $this->state?->value,
            'zone' => $this->zone?->value,
            'costBound' => $this->costBound?->describe(),
            'playerRole' => $this->playerRole?->value,
            'mightBound' => $this->mightBound?->describe(),
            'keyword' => $this->keyword?->value,
            'excludes' => $this->excludes?->describe(),
            'maximum' => $this->maximum,
            'sameLocation' => $this->sameLocation,
            'sameController' => $this->sameController,
            'minimum' => $this->minimum,
            'inCombat' => $this->inCombat,
            'attachedToSource' => $this->attachedToSource,
            'lacksCardTypeIds' => $this->lacksCardTypeIds,
            'alternativeKeyword' => $this->alternativeKeyword?->value,
        ];

        // 108.2 (task-156) — ABSENTE sauf quand elle est vraie : les formes publiées avant gardent
        // leur contrat caractère pour caractère.
        if ($this->everyOwner) {
            $shape['everyOwner'] = true;
        }

        // 198.2 / 355.16 / 198.1 / 421.1 (task-157) — la même stance : absentes sauf posées.
        if ($this->atLocationOfStep !== null) {
            $shape['atLocationOfStep'] = $this->atLocationOfStep;
        }

        if ($this->colocated !== null) {
            $shape['colocated'] = $this->colocated->describe();
        }

        if ($this->atBase) {
            $shape['atBase'] = $this->baseOwner === null ? 'any' : $this->baseOwner->value;
        }

        if ($this->atEventLocations) {
            $shape['atEventLocations'] = true;
        }

        // 355.9.a.2 / 383.4.b.3 (task-165) — absentes sauf posées.
        if ($this->includesAbilities) {
            $shape['includesAbilities'] = true;
        }

        if ($this->chooses !== null) {
            $shape['chooses'] = $this->chooses->describe();
        }

        // 355.13 (task-193) — absente sauf posée.
        if ($this->onePerLocation) {
            $shape['onePerLocation'] = true;
        }

        // 428.3 (task-193) — absente sauf posée.
        if ($this->banishedBySource) {
            $shape['banishedBySource'] = true;
        }

        // 308.1 (task-200) — absente sauf posée.
        if ($this->inShowdown) {
            $shape['inShowdown'] = true;
        }

        // 421.1 (task-212) — absente sauf posée.
        if ($this->movedThisTurn) {
            $shape['movedThisTurn'] = true;
        }

        // 383.4.e.2.a (task-227) — absente sauf posée.
        if ($this->amongEventLot) {
            $shape['amongEventLot'] = true;
        }

        // 359.3.f.1 (task-183) — absente sauf posée.
        if ($this->awayFromSource) {
            $shape['awayFromSource'] = true;
        }

        // 359.3.e.9.a (task-182) — absente sauf posée.
        if ($this->choosesOnlyStep !== null) {
            $shape['choosesOnlyStep'] = $this->choosesOnlyStep;
        }

        if ($this->attachedToStep !== null) {
            $shape['attachedToStep'] = $this->attachedToStep;
        }

        // 818.3 (task-167) — absente sauf posée.
        if ($this->equipped) {
            $shape['equipped'] = true;
        }

        // 150.2 (task-185) — `#lun-de-ces-tags`, absente sauf posée.
        if ($this->anyTags !== []) {
            $shape['anyTags'] = $this->anyTags;
        }

        // 133.8.a (task-199) — `#sans-ce-tag`, absente sauf posée.
        if ($this->lacksTags !== []) {
            $shape['lacksTags'] = $this->lacksTags;
        }

        // 132.1 (task-194) — `#du-nom-de-la-source`, absente sauf posée.
        if ($this->sharesNameWithSource) {
            $shape['sharesNameWithSource'] = true;
        }

        // 164.1 (task-194) — `#lun-de-ces-domaines`, absente sauf posée.
        if ($this->anyDomains !== []) {
            $shape['anyDomains'] = $this->anyDomains;
        }

        // 355.9.b (task-208) — `#une-des-relations`, absente sauf posée.
        if ($this->anyOfRelations !== []) {
            $shape['anyOfRelations'] = array_map(static fn (TargetRelation $relation): string => $relation->describe(), $this->anyOfRelations);
        }

        // 355.9.b (task-231) — `#une-des-clauses`, absente sauf posée.
        if ($this->anyOfClauses !== []) {
            $shape['anyOfClauses'] = array_map(static fn (TargetClause $clause): string => $clause->describe(), $this->anyOfClauses);
        }

        // 479.3.a (task-185) — `#sans-ce-mot-clef`, absente sauf posée.
        if ($this->lacksKeyword !== null) {
            $shape['lacksKeyword'] = $this->lacksKeyword->value;
        }

        // 355.13 / 355.11 (task-161) — la même stance : absentes sauf posées.
        if ($this->maximum === self::ANY_NUMBER) {
            $shape['maximum'] = null;
            $shape['anyNumber'] = true;
        }

        if ($this->controllerOfStep !== null) {
            $shape['controllerOfStep'] = $this->controllerOfStep;
        }

        if ($this->totalMightAtMost !== null) {
            $shape['totalMightAtMost'] = $this->totalMightAtMost;
        }

        return $shape;
    }
}
