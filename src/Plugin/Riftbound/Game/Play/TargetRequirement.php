<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Play;

use App\Plugin\Riftbound\Game\CardInstance;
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
 * 355.9.a.2. "Spell" and "ability" refer to objects on the Chain unless specified otherwise.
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
     * @param bool $onChain 355.9.a.2 — « *"Spell" and "ability" refer to objects on the Chain
     *                       unless specified otherwise* ». `true` fait chercher la cible parmi les
     *                       Chain Items **finalisés** au lieu du Board, et c'est le seul champ de
     *                       cette classe qui change la ZONE balayée plutôt que de filtrer une
     *                       candidate (`#sur-la-chain`)
     * @param TargetTag|null $tag 150.2 / 821.1.c — le **tag** que la candidate doit porter, dans
     *                            le vocabulaire fermé de {@see TargetTag} (`#le-cinquieme`).
     *                            `null` veut dire « la clause ne dit rien du tag », comme les
     *                            trois champs au-dessus, et jamais « aucun tag »
     * @param TargetState|null $state 423.1.a / 414.1 — l'**état binaire** que la candidate doit
     *                                porter, dans le vocabulaire fermé de {@see TargetState}
     *                                (`#le-sixieme`). `null` veut dire « la clause ne dit rien de
     *                                l'état », jamais « aucun état » — un `is_stunned` demandé
     *                                écarte une unité saine, il n'écarte pas une unité épuisée
     * @param TargetZone|null $zone 355.9.a / 419.3 — la **zone hors Board** où chercher la carte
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
     * @param TargetController|null $zoneOwner 424.3.a — À QUI est la zone hors Board que `$zone`
     *                                         nomme. `null` veut dire « celle du choisisseur »
     *                                         (740.1.a), ce que {@see TargetZone} `#le-controleur`
     *                                         décrivait comme la seule lecture possible ; posé, il
     *                                         nomme le siège d'en face — la main qu'une révélation
     *                                         vient de rendre publique pour la durée de la
     *                                         résolution (424.1.a.3). Il n'a de sens qu'AVEC une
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
         * ACCORDÉ (477.2) demanderait le résolveur de couches, donc relancerait le point fixe de la
         * 476 sur un montant de passive — la borne que
         * {@see \App\Plugin\Riftbound\Service\GameSetup\DerivedAmountShape} `#la-borne-de-la-476`
         * pose pour la Might vaut ici pour la même raison. Ce qui est lu est la couche 0
         * ({@see \App\Plugin\Riftbound\Game\Layers\PrintedCharacteristics} `hasKeyword()`).
         */
        public ?TriggeredKeyword $keyword = null,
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
    ) {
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
                || $mightBound !== null || $keyword !== null || $tags !== []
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

        if ($cardTypeIds === [] && $zone === null && $tags === []) {
            // Une cible sans type acceptable ne peut jamais être satisfaite, donc la carte ne
            // serait jamais jouable — un refus de compilation est la réponse, pas un objet vide.
            //
            // <a id="une-main-est-une-population"></a>
            // **L'EXCEPTION est la main révélée de la 424.3.a**, et elle est de règle et non de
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
     * <a id="une-main-revelee-est-publique"></a>
     * **108.7 / 424.1 — les candidates de cette contrainte sont-elles de l'Information PRIVÉE ?**
     *
     * ```
     * 108.7.     A player's hand is Private Information.
     * 424.1.     Revealing is the act of PRESENTING A CARD TO ALL PLAYERS from a zone that one or
     *            more players do not have access to the information of.
     * 424.1.a.3. … for the duration of the resolution.
     * ```
     *
     * `TargetZone::isPrivate()` répond de la ZONE ; celle-ci répond de la **question**, et les deux
     * divergent sur un seul cas — la main qu'une révélation vient d'ouvrir (`zoneOwner`, task-99).
     * Une main d'en face n'est désignable que **parce qu'**un pas antérieur l'a présentée à tout le
     * monde, donc masquer ses candidates cacherait ce que la règle vient de montrer.
     *
     * **C'est la RÈGLE qui porte l'exception et jamais le masque** : sans `zoneOwner`, la zone est
     * celle du choisisseur (740.1.a) et rien ne l'a révélée — le `detail` reste absent pour l'autre
     * siège, la forme de la 422.1.a mot pour mot.
     */
    public function hidesItsCandidates(): bool
    {
        return ($this->zone?->isPrivate() ?? false) && $this->zoneOwner === null;
    }

    /** Cette classification est-elle l'une de celles que la clause accepte ? */
    public function admitsType(string $cardTypeId): bool
    {
        // 424.3.a — une liste vide n'existe qu'avec un `zoneOwner`, et elle dit « n'importe quelle
        // carte de cette zone » (`#une-main-est-une-population`). Le constructeur est seul à
        // garantir que les deux voyagent ensemble, donc ce `true` n'est jamais rendu ailleurs.
        if ($this->cardTypeIds === []) {
            return true;
        }

        return in_array($cardTypeId, $this->cardTypeIds, true);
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

        return true;
    }

    /**
     * <a id="le-sixieme"></a>
     * **423.1.a / 414.1** — cette candidate porte-t-elle l'état que la clause demande ?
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
    public function admitsPrintedCost(?int $energy, ?int $power): bool
    {
        return $this->costBound === null || $this->costBound->admits($energy, $power);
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
     * Ce que la contrainte demande, dans une forme qu'un journal et un écran peuvent lire.
     *
     * @return array{cardTypeIds: list<string>, controller: string|null, atBattlefield: bool, atSourceLocation: bool, tag: string|null, onChain: bool, state: string|null, zone: string|null, costBound: array{maxEnergy: int|null, maxPower: int|null}|null, playerRole: string|null, mightBound: string|null, keyword: string|null}
     */
    public function describe(): array
    {
        return [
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
        ];
    }
}
