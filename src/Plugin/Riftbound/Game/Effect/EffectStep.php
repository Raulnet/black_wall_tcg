<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Effect;

use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\Effect\Condition\BoardPredicate;
use App\Plugin\Riftbound\Game\Layers\TriggeredKeyword;
use App\Plugin\Riftbound\Game\Play\LimitedPlay;
use App\Plugin\Riftbound\Game\Play\PlayerTarget;
use App\Plugin\Riftbound\Game\Play\TargetRequirement;
use App\Plugin\Riftbound\Game\Trigger\EventIdentity;

/**
 * **Une instruction exécutable** : la Game Action à effectuer, et les deux seules choses que ce
 * moteur sait lui passer — un nombre et une cible.
 *
 * <a id="pauvre"></a>
 * ## Volontairement pauvre, parce que c'est le compilateur qui refuse
 *
 * Un nœud `action` du CardAst porte douze champs (`fromZone`, `toZone`, `resource`, `domain`,
 * `attribute`, `enterExhausted`, `ignoresCost`, `costReduction`…). Cette classe en porte deux. La
 * différence n'est pas une perte : `RiftboundEffectCompiler` **refuse de compiler** tout nœud dont
 * un champ non représentable est non nul, et la carte devient injouable
 * (`RefusalCode::EffectNotExecutable`) au lieu de résoudre à moitié.
 *
 * C'est la discipline `SILENT_DISCARD` du pipeline CardAst transposée au runtime, et c'est le seul
 * arrangement qui tienne : un pas qui accepterait un `enterExhausted` sans savoir quoi en faire
 * channelerait des runes prêtes en prétendant avoir suivi la carte.
 *
 * <a id="coherence"></a>
 * ## La cohérence est vérifiée à la construction, et bruyamment
 *
 * `amount` et `targetInstanceId` ne veulent pas dire la même chose selon l'effet — `Exhaust` n'a
 * aucun paramètre (dictionnaire), `Draw` exige un nombre, `DealDamage` exige les deux. Un pas
 * incohérent est du **code moteur qui s'est trompé**, jamais un joueur qui a mal cliqué : d'où une
 * `LogicException` et non un `TurnRuleViolationException`, la distinction que ce dépôt tient
 * partout (voir `ChainProcess::assertExecuting()`).
 *
 * <a id="deux-cibles"></a>
 * ## Deux façons de porter une cible, et elles décrivent deux moments
 *
 * | Champ | Qui le remplit | Quand |
 * |---|---|---|
 * | `targetInstanceId` | un appelant **interne** (le Combat, le Cleanup) | la cible est déjà connue |
 * | `requirement` | `RiftboundEffectCompiler`, depuis l'artefact | la cible sera **choisie** (355.5) |
 * | `boundToStep` | idem, depuis une `reference` de l'artefact | la cible est celle d'un pas ANTÉRIEUR (359.3.e.14) |
 * | `onSource` | idem, depuis un `target: {determiner: self}` | l'objet EST la source, et n'est pas une cible (827.1.b.1) |
 *
 * <a id="la-troisieme"></a>
 * ## La troisième est arrivée avec le `conditional`, et elle est une LIAISON
 *
 * 359.3.e.14 : « *Some instructions may reference Game Objects affected by … other instructions in
 * a card. The referenced and referencing instructions are called “linked instructions.”* » Le
 * « *it* » d'`En Garde` (« *then an additional +1 [M] this turn if **it** is …* ») ne pose donc
 * aucune question de la 355.8 : il désigne la cible déjà choisie au rang 0, et `$boundToStep` porte
 * ce rang.
 *
 * **Un rang et pas un `bindingId`**, pour la raison qui clefe déjà la table des cibles par le rang
 * (`CompiledEffect` `#par-rang`) : c'est ce que `EffectExecutor` parcourt, et un identifiant de
 * liaison aurait demandé une seconde table pour dire la même chose.
 *
 * **Une liaison morte n'est pas une erreur** : si le pas lié a été ignoré (une cible partie du
 * plateau, 359.3.e.2), la table ne porte rien à ce rang, et la 359.3.e.14.a l'écrit — « *If the
 * earlier linked instruction is Ignored, the later linked instruction will also be Ignored.* » L'exécuteur y
 * répond par l'issue de la task-225 ({@see InstructionOutcome}, `EffectExecutor` `#lissue-dune-instruction`).
 *
 * <a id="la-quatrieme"></a>
 * ## La quatrième est arrivée avec l'Empower, et elle n'est PAS une cible
 *
 * ```
 * 827.1.b.1. The source game object is not a target of the Empower ability.
 * 827.1.c.1. Empower is functionally short for "[Cost]: Empower this. Play only if not Empowered."
 * ```
 *
 * Le « *this* » du mot-clef s'écrit `target: {determiner: self}` dans l'artefact — la forme que
 * portent **64 des 68 nœuds `empower` du corpus** — et la règle dit en toutes lettres que ce n'en
 * est pas une cible. Ce pas ne pose donc **aucune** question de la 355.8 : l'objet est celui d'où
 * l'instruction vient, et `EffectExecutor` le lit dans son `$sourceInstanceId` comme il lit déjà
 * celui d'un `attach` (`#deux-absences`).
 *
 * **Un booléen sur le PAS et non une réponse de l'effet**, et c'est ce qui la distingue de
 * `needsTarget()` : un `empower` peut parfaitement nommer un autre objet (442.1, « *one or more
 * Game Objects* »), et trois cartes du corpus le font. C'est donc le **nœud** qui tranche, jamais
 * le vocabulaire — `ExecutableEffect::mayNameItsSource()` dit seulement qu'un effet a le droit
 * d'écrire cette forme (`#troisieme-axe`).
 *
 * **Elle compte pour UNE des façons de porter un objet**, donc les quatre restent exclusives : un
 * pas qui la porterait avec une `requirement` demanderait à un joueur de désigner ce que la règle
 * vient de lui refuser de choisir.
 *
 * <a id="resource"></a>
 * ## `$resource` / `$domain` sont arrivés avec le CINQUIÈME effet, et lui seul (task-51)
 *
 * ```
 * 430.1. Adding is the action of putting resources into a player's Rune Pool.
 * ```
 *
 * `ExecutableEffect::AddResource` `#pas-runes` est le seul de ce moteur dont l'exécution dépende
 * de *quoi* créditer et pas seulement de *combien* — `$amount` porte le nombre (430.5), ces deux
 * champs portent le reste. Ils ne sont **pas** une cinquième façon de porter un objet : ils ne
 * désignent rien sur le plateau, ils décrivent la ressource elle-même, et c'est pour ça qu'ils
 * vivent à côté d'`$amount` plutôt qu'aux côtés des quatre de `#deux-cibles`.
 *
 * <a id="token"></a>
 * ## `$token` est arrivé avec le SIXIÈME effet, et lui seul (task-55)
 *
 * ```
 * 440.3. An effect that Creates a Game Object will specify the state and nature of the Game
 *        Object created.
 * ```
 *
 * `ExecutableEffect::CreateObject` est le seul de ce moteur dont l'exécution ait besoin de savoir
 * **quoi** produire — les cinq autres agissent sur un objet qui existe déjà. Le raisonnement est
 * mot pour mot celui de `#resource` : ce n'est **pas** une cinquième façon de porter un objet
 * (`#deux-cibles`), parce qu'il ne désigne rien sur le plateau — il décrit l'objet qui n'y est pas
 * encore. D'où sa place à côté d'`$amount` plutôt qu'aux côtés des quatre.
 *
 * Voir {@see CreatedToken} pour ce qu'il porte et, surtout, pour ce qu'il ne porte pas.
 *
 * <a id="la-cinquieme"></a>
 * ## La cinquième est arrivée avec le `each`, et elle ne désigne PAS un objet — elle en décrit N
 *
 * ```
 * 355.10.d.   It is programmatically selected based on its characteristics rather than chosen by
 *             the spell or ability's controller.
 * 355.10.d.1. This exception applies solely to objects for which no choice is ever possible.
 * ```
 *
 * « *Give friendly units +2 [M] this turn* » n'affecte pas **un** objet mais **tous** ceux qui
 * satisfont sa description, et la 355.10.d dit qu'aucun d'eux n'est une cible. `$eachRequirement`
 * porte donc la même {@see TargetRequirement} que `$requirement` — c'est la même description
 * (355.9.b) — et le champ qui la porte dit ce qu'on en fait : `EffectExecutor` l'énumère par
 * {@see AffectedObjects} au moment d'exécuter, plutôt que de la faire figurer dans une question.
 *
 * <a id="pourquoi-pas-le-meme-champ"></a>
 * **Pourquoi un CHAMP de plus et pas un booléen à côté de `$requirement`** : `CompiledEffect::
 * targetRequirements()` lit `$requirement` pour dire ce qu'il faudra **choisir** avant de finaliser
 * l'item (355.8). Un `each` rangé là ferait poser l'attente `target` sur un ensemble que la
 * 355.10.d déclare non choisi — c'est-à-dire demanderait à un joueur de désigner ce que la règle
 * lui refuse de choisir. Le champ séparé rend l'erreur **impossible** plutôt qu'évitée : la lecture
 * qui produit l'attente ne le voit pas.
 *
 * **Elle compte pour UNE des façons de porter un objet**, donc les cinq restent exclusives.
 *
 * <a id="deux-instructions"></a>
 * ## Deux natures d'instruction, une seule forme de pas
 *
 * `$effect` n'est plus une `ExecutableEffect` depuis la tranche 2 de la task-23 mais une
 * {@see CompiledInstruction} : une **Game Action** (409-445) ou un effet de **couche** (475-482).
 * La forme du pas ne change pas d'un iota — un nombre, une cible, et les mêmes contrôles de
 * cohérence —, parce que ce qui varie entre les deux est ce qu'elles font, pas ce qu'on leur
 * passe. Voir `CompiledInstruction` `#pourquoi-deux` pour pourquoi une seule énumération ne
 * pouvait pas les porter.
 *
 * Un pas qui cible en porte donc **exactement un des deux**, jamais les deux ni aucun. La raison
 * tient en une phrase : une compilation est une fonction pure d'un `cardId`, un choix est un fait
 * de partie — voir `TargetRequirement` `#pourquoi-pas-l-instance`. Le rapprochement se fait à la
 * résolution, dans `EffectExecutor::execute()`, qui reçoit les choix que le `ChainItem` a figés.
 */
final readonly class EffectStep
{
    /**
     * @param int|null $amount le nombre que l'instruction porte, ou `null` quand l'effet n'en prend
     *                         pas. Pour `Heal`, `null` veut dire « effacer tous les dégâts » (419.1)
     * @param string|null $targetInstanceId l'objet visé (355.8) quand un appelant interne le
     *                                      connaît déjà — voir `#deux-cibles`
     * @param TargetRequirement|null $requirement ce que la cible devra être (355.9), quand elle
     *                                            reste à choisir — voir `#deux-cibles`
     * @param int|null $boundToStep le rang du pas dont la cible est aussi la sienne (359.3.e.14) —
     *                              voir `#la-troisieme`
     * @param bool $onSource l'instruction agit sur sa propre SOURCE, qui n'est pas une cible
     *                       (827.1.b.1) — voir `#la-quatrieme`
     * @param string|null $resource 430.1 — voir `#resource`. `null` pour tout ce qui n'est pas
     *                              `ExecutableEffect::AddResource`
     * @param string|null $domain 163.2.a — le domaine du Power crédité, `null` pour de l'Energy
     *                            (163.1.a) — voir `#resource`
     * @param CreatedToken|null $token 440.3 — voir `#token`. `null` pour tout ce qui n'est pas
     *                                 `ExecutableEffect::CreateObject`
     * @param TargetRequirement|null $eachRequirement 355.10.d — ce que les objets affectés doivent
     *                                                être, quand l'instruction les décrit tous au
     *                                                lieu d'en désigner un — voir `#la-cinquieme`
     * @param bool $attachesChosen 821.1.c — sur une attache seulement : l'objet DÉSIGNÉ est ce qui
     *                             s'attache et la SOURCE est le Top-Most, l'inverse de la 819.1.c
     *                             — voir `#la-polarite-de-l-attache`
     * @param bool $choosesLocation 451.1 / 440.2.b.1 — sur un `move` ou un `create_object` : la
     *                              carte ne dit PAS où, donc c'est le contrôleur qui nomme la
     *                              Location à la résolution — voir `#la-destination-nest-pas-ecrite`
     * @param bool $optional 383.3.a.3 — le pas est enveloppé d'un « *you may* » écrit plus loin dans
     *                       l'effet, donc son exécution se DÉCIDE à la résolution — voir
     *                       `#le-you-may-est-un-drapeau`
     * @param bool $derivesLocationFromSource 359.3.f.1 — sur un `move` ou un `create_object` : la
     *                                    destination est « *ici* », c'est-à-dire la Location de la
     *                                    SOURCE, relue à l'exécution — voir `#la-destination-se-derive`
     * @param int|null $actorStep 412.1 — le rang du pas qui a DÉSIGNÉ le joueur accomplissant cette
     *                            Game Action (« *They [Burn 1]* »), `null` quand c'est le contrôleur
     *                            de la résolution — voir `#qui-accomplit`
     * @param bool $entersExhausted 431.2 — sur un `channel` : la rune entre ÉPUISÉE plutôt que
     *                              prête (431.2.a) — voir `#letat-dentree-dune-rune`
     * @param int|null $ownerOfStep 412.1 — le rang du pas dont l'objet désigné a un PROPRIÉTAIRE
     *                              qui accomplit (« *its owner channels* ») — voir
     *                              `#le-proprietaire-accomplit`
     * @param bool $byEachSeat 412.1 / 303.2.a — CHAQUE joueur accomplit, dans l'ordre du tour
     *                         (« *each player channels* ») — voir `#chaque-siege-accomplit`
     */
    public function __construct(
        public CompiledInstruction $effect,
        public ?int $amount = null,
        public ?string $targetInstanceId = null,
        public ?TargetRequirement $requirement = null,
        public ?int $boundToStep = null,
        public bool $onSource = false,
        public ?string $resource = null,
        public ?string $domain = null,
        public ?CreatedToken $token = null,
        public ?TargetRequirement $eachRequirement = null,
        public bool $attachesChosen = false,
        public bool $choosesLocation = false,
        public bool $optional = false,
        public bool $derivesLocationFromSource = false,
        public ?LimitedPlay $play = null,
        public ?int $actorStep = null,
        public ?TargetRequirement $amongRequirement = null,
        /**
         * <a id="le-montant-derive"></a>
         * **359.3.f.4 — le montant que la carte fait LIRE au plateau**, quand elle ne le chiffre pas.
         *
         * `null` est le cas de tout ce que ce moteur exécutait avant la task-101 : la carte imprime
         * un nombre, il vit dans `$amount`, et rien n'est lu. Quand elle écrit « *equal to my
         * Might* » ou « *for each of your Mighty units* », `$amount` reste **`null`** et cette
         * recette porte de quoi le résoudre — jamais le nombre lui-même, que la 359.3.f.4 fait
         * vérifier « *on execution of the referencing instruction* » et non à la compilation.
         *
         * Les deux champs sont donc **exclusifs**, ce que le constructeur vérifie : un montant
         * imprimé et un montant lu décriraient deux nombres pour un même pas.
         */
        public ?DerivedAmount $derivedAmount = null,
        /**
         * <a id="letat-dentree-dune-rune"></a>
         * **431.2 — la rune entre-t-elle ÉPUISÉE ?**
         *
         * ```
         * 431.2.   The Game Effect that instructs a player to channel 1 or more runes may specify
         *          the conditions or circumstances under which those runes enter the board.
         *          Example: A spell reads "Channel 1 rune exhausted."
         * 431.2.a. By default, runes are channeled readied.
         * ```
         *
         * **`false` est la RÈGLE et non un aveu** : la 431.2.a en fait le défaut, donc un pas qui
         * ne dit rien channelle prêt — c'est ce que la tâche de tour (316.2) fait déjà, et c'est
         * pourquoi ce champ est additif. Les dix nœuds `channel` que ce moteur compile disent tous
         * « exhausted » ; aucune carte du corpus n'écrit « ready », qui ne dirait rien.
         *
         * **Ce n'est PAS l'état d'entrée de la 359.2.c** ({@see \App\Plugin\Riftbound\Service\GameSetup\EntryStateResolver}) :
         * celui-là est relu sur le plateau à chaque entrée d'un OBJET et peut être contredit par
         * une passive amie ; celui-ci est écrit par l'instruction qui channelle, et la 431.2 en
         * fait une stipulation du Game Effect — donc il voyage sur le pas.
         */
        public bool $entersExhausted = false,
        /**
         * <a id="le-proprietaire-accomplit"></a>
         * **412.1 / 127.1 — le rang du pas dont l'objet désigné a un PROPRIÉTAIRE qui accomplit.**
         *
         * ```
         * 412.1. Game Actions may be the responsibility of up to one player. The player that
         *        performs the Game Action is responsible for it.
         * ```
         *
         * « *Return a friendly unit to its owner's hand. **Its owner** channels 1 rune exhausted* »
         * (`Retreat`) : ce qui accomplit n'est ni le contrôleur ni un joueur DÉSIGNÉ, c'est le
         * propriétaire d'un objet qu'un pas antérieur a visé. Le RANG voyage, jamais le siège —
         * la stance exacte d'`$actorStep` et de `$boundToStep` —, et le propriétaire se relit sur
         * la `CardInstance` : la 127.1 en fait une propriété qui ne change jamais de zone en zone,
         * donc le pas qui a rendu la carte à la main ne l'a pas perdue.
         *
         * **Il est EXCLUSIF d'`$actorStep`** : une action a « *up to one* » responsable, et deux
         * façons de le nommer ne diraient pas laquelle gagne.
         */
        public ?int $ownerOfStep = null,
        /**
         * <a id="chaque-siege-accomplit"></a>
         * **412.1 / 303.2.a — CHAQUE joueur accomplit l'action, dans l'ordre du tour.**
         *
         * ```
         * 303.2.a. If one or more game actions … are activated simultaneously, then Turn Order is
         *          referenced to organize the sequence of actions, starting with the current Turn
         *          Player.
         * ```
         *
         * « *When you hold here, **each player** channels 1 rune exhausted* » (`The Papertree`).
         * Ce n'est pas un rang : aucun pas n'a désigné personne, le rôle est FIXE. Le pas est donc
         * exécuté une fois par siège, chacun sur SON Rune Deck — la stance de « N tokens sont N
         * questions », sans question ici.
         *
         * **Exclusif des deux champs ci-dessus**, pour la même raison qu'ils le sont entre eux.
         */
        public bool $byEachSeat = false,
        /**
         * <a id="lobjet-du-fait"></a>
         * **383.4.a — ce pas vise l'OBJET que le fait nommait**, et non une cible à lui (schéma 1.52).
         *
         * ```
         * 383.4.a.    … the object that the event happened to …
         * 355.12.     … all choices are considered targeted and chosen independently …
         * 359.3.e.6.  Instructions that can't be followed because of illegal targets … are Ignored.
         * ```
         *
         * « *When a unit you control becomes [Mighty], you may pay [Order] to ready **it*** »
         * (`Fiora, Worthy`), « *When you buff a friendly unit, … ready **it*** » (`Mistfall`),
         * « *When a player plays a unit here, they may pay [1] to [Buff] **it*** »
         * (`Valley of Idols`) : le pronom ne pose **aucune question de la 355.8** — l'objet est
         * celui auquel le fait est arrivé, et il est déjà connu quand la capacité part.
         *
         * **C'est `$boundToStep` avec une autre source de vérité** : le premier lit la table figée
         * de la 355.15 au rang d'un pas ANTÉRIEUR, celui-ci lit l'identité que l'item porte
         * ({@see \App\Plugin\Riftbound\Game\Trigger\EventIdentity}). Les deux sont donc
         * **EXCLUSIFS** : un « *it* » désigne un antécédent et un seul.
         *
         * **Une instance PARTIE fait ignorer l'instruction** (359.3.e.6), exactement comme une
         * liaison morte (359.3.e.14.a) : le lecteur est le même (`EffectExecutor::chosenFor()`),
         * donc il n'y a pas deux façons de traiter un antécédent disparu.
         */
        public bool $onEventObject = false,
        /**
         * <a id="le-siege-du-fait-accomplit"></a>
         * **412.1 — le siège qui accomplit ce pas est celui qui a produit le FAIT** (schéma 1.52).
         *
         * ```
         * 412.1. Game Actions may be the responsibility of up to one player. The player that
         *        performs the Game Action is responsible for it.
         * 412.4. If an ability triggers when "you" do something, it triggers when a Game Action
         *        that you are responsible for occurs.
         * ```
         *
         * « *When a player plays a unit here, **they** may pay [1] to [Buff] it* »
         * (`Valley of Idols`), « *When a player chooses a friendly unit here with a spell …
         * **they** draw 1* » (`The Dreaming Tree`) : le contrôleur de la capacité est qui TIENT le
         * Battlefield (190.2), et le fait vient d'en face une fois sur deux. Le pronom nomme donc
         * un siège que ni le contrôleur ni un rang ne disent.
         *
         * **C'est la QUATRIÈME façon de nommer un responsable, et elle reste exclusive des trois
         * autres** (`$actorStep`, `$ownerOfStep`, `$byEachSeat`) : la 412.1 écrit « *up to ONE
         * player* ». Ce qui la distingue d'`$actorStep` est qu'aucun pas n'a DÉSIGNÉ personne — le
         * siège n'est pas un choix de partie que la 355.15 fige, c'est une coordonnée du fait.
         *
         * **Un item qu'aucun fait n'a fait partir retombe sur son contrôleur**, la stance
         * d'`actingSeat()` : un aveu, jamais une exception.
         */
        public bool $byPlayerOfEvent = false,
        /**
         * <a id="la-ou-lon-defend"></a>
         * **466.2.c — la destination est le Battlefield où l'on DÉFEND** (task-125).
         *
         * « *When you defend at a battlefield, you may move me **there*** » (`Loyal Pup`). Le lieu
         * n'est ni celui de la source (359.3.f.1, qui est la Base tant qu'elle n'a pas bougé) ni
         * une question : c'est celui du **Showdown courant**, relu à l'exécution comme toute autre
         * destination dérivée ({@see \App\Plugin\Riftbound\Game\Effect\EffectExecutor}
         * `#la-ou-lon-defend`).
         *
         * **Exclusif de `$derivesLocationFromSource` et de `$choosesLocation`** : ce sont les trois
         * façons dont un Move dit où il va, et un pas n'en écrit qu'une.
         */
        public bool $movesToDefendedBattlefield = false,
        /**
         * **355.10.b — la question de la 451.1 bornée aux BATTLEFIELDS** (task-125).
         *
         * Lu par le seul lecteur de destinations ({@see
         * \App\Plugin\Riftbound\Game\Effect\EffectExecutor::destinationsForStep()}), qui retire la
         * Base de la liste de la 448.1. Il n'a de sens qu'avec `$choosesLocation` — seul ce que la
         * carte fait CHOISIR peut être borné — et ne dit rien tout seul.
         */
        public bool $destinationIsBattlefield = false,
        /**
         * <a id="la-ou-sont-les-siens"></a>
         * **451.1 / 198.1 — la question de la 451.1 bornée aux Locations où une AUTRE unité du
         * contrôleur de l'objet déplacé se trouve déjà** (`Temptation`, task-168). Lu par le seul
         * lecteur de destinations ({@see \App\Plugin\Riftbound\Game\Effect\EffectExecutor::destinationsForStep()}),
         * la Base comprise (198.1). Il n'a de sens qu'avec `$choosesLocation`.
         */
        public bool $destinationHoldsAFellow = false,
        /**
         * <a id="un-battlefield-open"></a>
         * **170.11.c / 451.1 — la question de la 451.1 bornée aux Battlefields OPEN** (`Bard,
         * Mercurial`, task-169) : « *unoccupied and uncontrolled* », lu sur le Board de l'instant par
         * le seul lecteur de destinations. Aucun Battlefield open, aucune réponse : le Move n'a pas
         * lieu (359.3.e.6). Il n'a de sens qu'avec `$choosesLocation`.
         */
        public bool $destinationIsOpen = false,
        /**
         * <a id="le-filtre-de-destination"></a>
         * **451.1 / 355.4 / 170.11.a — la question de la 451.1 bornée par ce que la carte dit du
         * Battlefield** (task-192, {@see LocationFilter}) : « *to a battlefield you control* » (`Call to
         * Battle`), « *to an occupied enemy battlefield* » (`Maduli the Gatekeeper`), lu sur le Board de
         * l'instant par le seul lecteur de destinations, pour le siège de la résolution. Aucun Battlefield
         * ne répond, aucune réponse : le Move n'a pas lieu (359.3.e.6). Il n'a de sens qu'avec
         * `$choosesLocation`.
         */
        public ?LocationFilter $destinationFilter = null,
        /**
         * <a id="la-condition-de-la-destination"></a>
         * **« *Move me to an occupied enemy battlefield IF my Might is greater than the total Might of
         * enemy units THERE* »** (`Maduli the Gatekeeper`, task-192, {@see MightAgainstDestination}) :
         * une condition qui lit la destination CHOISIE, donc lue après la réponse et juste avant le Move
         * (359.3.f.2) — fausse, le Move n'a pas lieu. Il n'a de sens qu'avec `$choosesLocation`.
         */
        public ?MightAgainstDestination $destinationGate = null,
        /**
         * <a id="vers-ta-base"></a>
         * **451.1 — « *move an enemy gear to YOUR base* »** (`Akshan, Mischievous`, task-169) : la
         * Base du siège qui accomplit l'instruction, et non celle du contrôleur de l'objet
         * ({@see \App\Plugin\Riftbound\Game\Action\StandardMove} `#la-base-dun-autre`).
         */
        public bool $movesToControllersBase = false,
        /**
         * <a id="tant-que-la-source"></a>
         * **391.5.b / 479.2.a — un changement de contrôle borné par la présence de la SOURCE sur le
         * Board** (`Akshan, Mischievous`, task-169) : l'exécuteur pose un effet actif
         * `gain_control` / `while_source_on_board`, que le Cleanup retire en rendant le contrôle
         * (`Cleanup` `#rendre-le-controle`). `false` partout ailleurs : un `gain_control` sans durée
         * est permanent, celui de `Hostile Takeover` se rend par une capacité retardée.
         */
        public bool $controlsWhileSourceOnBoard = false,
        /**
         * <a id="la-main-entiere"></a>
         * **423.1 / 107 — la défausse porte-t-elle sur la MAIN ENTIÈRE ?** (task-127)
         *
         * ```
         * 423.1.   Discarding is the act of a player sending one or more cards from their hand to
         *          their Trash.
         * 423.1.a. The player who is performing the action chooses which cards to send to their
         *          Trash, and may use Private Information to do so.
         * 423.5.   This action is formatted as "Discard X."
         * ```
         *
         * « *Each player discards their hand* » (`Invert Timelines`) est la TROISIÈME forme d'un
         * `discard`, à côté du « *Discard 2* » de la 423.5 et de la carte déjà désignée de la
         * 425.3.a (`#designee-ou-choisie`). Ce qui la distingue des deux autres n'est pas la zone —
         * les trois désignent dans une main — mais le fait qu'**il n'y ait rien à choisir** : la
         * 423.1.a fait choisir le joueur *lesquelles*, et « toutes » ne laisse aucune question.
         *
         * Elle ne porte donc **aucun nombre** (`#deux-formes-un-nombre`) et **ne suspend pas** : une
         * question à réponse unique ne se pose pas, la stance du pool qui couvre (445) et de la
         * cible légale unique (355.10.d.2).
         *
         * **Le nombre n'est PAS relu à l'exécution pour autant** : « la main » n'est pas un montant
         * dérivé (359.3.f.4) mais l'objet même de l'action — un `DerivedAmount` aurait fabriqué un
         * `Discard X` dont X se trouve être la taille de la main, et aurait rouvert la question de
         * la 423.1.a sur les X cartes.
         */
        public bool $discardsWholeHand = false,
        /**
         * <a id="ou-la-carte-va"></a>
         * **108 / 124 — OÙ la carte part, quand l'instruction la change de zone** (task-129).
         *
         * `null` partout sauf sous {@see ExecutableEffect::PlaceInZone}, et **non nul** dès qu'il
         * s'agit de lui : c'est le paramètre de ce handler comme `$token` est celui d'un
         * `create_object` (`#token`) et `$resource` celui d'un `add_resource` (`#resource`). Il ne
         * désigne **aucun objet** — les quatre façons de `#deux-cibles` restent exclusives et
         * inchangées —, il dit ce qu'on fait de celui qu'elles ont nommé.
         *
         * Le constructeur vérifie les deux sens : un `place_in_zone` sans destination ne saurait
         * pas où aller, et une destination posée sur un autre effet décrirait un déplacement que
         * personne n'exécuterait.
         */
        public ?CardPlacement $placement = null,
        /**
         * **425 / 437.1 — le pas DÉSIGNE une carte dans un lot du dessus du Main Deck** (task-136).
         *
         * Le lot est un PRÉFIXE relu à chaque question et jamais stocké
         * ({@see PoolSelection} `#le-lot-est-un-prefixe`), et il vit sur un pas UNIQUE : le regard,
         * la prise et « *the rest* » sont un seul rang, sans quoi le « *you may* » de tête ne
         * saurait pas combien de pas sauter (`#un-seul-rang`).
         */
        public ?PoolSelection $fromPool = null,
        /**
         * <a id="le-split"></a>
         * **355.14 — « *deal 5 damage split among any number of enemy units here* »** (`Volibear`,
         * task-145) : les cibles de ce rang (un « *up to N* », 355.14.c) se PARTAGENT le montant, et
         * la répartition est une question de RÉSOLUTION (355.14.e, `SuspensionStage::Split`).
         * Posé seulement sur un `deal_damage` qui désigne jusqu'à N objets.
         */
        public bool $splitsItsAmount = false,
        /**
         * <a id="en-partant-du-suivant"></a>
         * **303.2.a lu avec « *starting with the next player* »** (`Promising Future`, task-150,
         * ⚖️ n°1 option A) : l'ordre du tour d'un pas {@see $byEachSeat} part du joueur QUI SUIT le
         * contrôleur de la résolution, au lieu du Turn Player. Le 738 le décrit — « *the Second and
         * Fourth Player choose, banish, and play one Time Warp each* » : le Second joue avant le
         * Fourth, et le First, contrôleur, en dernier.
         */
        public bool $startsWithNextPlayer = false,
        /**
         * <a id="avec-lobjet-du-fait"></a>
         * **421.1 / 383.4.a — « *I may be moved WITH IT* »** (`Stealthy Pursuer`, task-154) : la
         * QUATRIÈME destination dérivée d'un Move, la Location où se trouve l'objet que le FAIT
         * nommait ({@see $onEventObject}), relue à l'exécution — là où l'unité suivie vient
         * d'arriver. Exclusif des trois autres formes, comme elles le sont entre elles.
         */
        public bool $movesWithEventObject = false,
        /**
         * <a id="chaque-siege-designe"></a>
         * **412.1 / 355.10.e — « *Each player kills one of their units* »** (task-154) : la
         * population que CHAQUE siège désigne en résolution, parmi les objets qu'il contrôle
         * ({@see \App\Plugin\Riftbound\Game\Play\EachSeatDesignation}). Ce n'est pas une cible
         * (355.10.e), donc pas un `$requirement` : rien n'est demandé à l'étape 2.
         */
        public ?TargetRequirement $eachSeatDesignates = null,
        /**
         * <a id="la-ou-est-lobjet-designe"></a>
         * **448.1 / 355.15 — « *Move an enemy unit. Then choose another enemy unit AT ITS
         * DESTINATION* »** (`Dragon's Rage`, task-154, CardAst 2.163) : la CINQUIÈME destination
         * dérivée d'un Move, la Location de l'objet qu'un AUTRE rang a désigné à l'étape 2. Les deux
         * cibles sont figées à l'annonce (355.15) ; la destination du Move est celle où la seconde
         * se trouve, donc « *at its destination* » est vrai par construction. Un rang, que
         * `withShiftedRanks()` décale comme les autres.
         */
        public ?int $movesToLocationOfStep = null,
        /**
         * <a id="chaque-siege-peut"></a>
         * **412.1 — « *each player MAY return a unit* »** (`Whirlwind`, task-155) : le « *may* » est
         * celui de CHAQUE siège, pas un oui/non du contrôleur (383.3.a.3 ne s'y applique pas — c'est
         * l'instruction qui est optionnelle, siège par siège). Un siège qui a des candidates peut
         * répondre « rien » ({@see \App\Plugin\Riftbound\Game\Play\EachSeatDesignation}). Posé
         * seulement avec {@see $eachSeatDesignates}.
         */
        public bool $eachSeatMay = false,
        /**
         * <a id="echanger-avec-la-source"></a>
         * **421.1 — « *Move me to its location and it to my original location* »** (`Tideturner`,
         * task-155) : DEUX Moves, la source vers la Location de l'objet désigné puis celui-ci vers
         * la Location que la source vient de QUITTER — lue avant le premier Move, donc rien n'est
         * stocké. Un seul pas, parce que « *my original location* » n'existe qu'entre les deux ;
         * c'est la Game Action Move (421), jamais le Swap de la 434, qui échange deux VALEURS
         * numériques. Posé seulement sur un `move` qui désigne.
         */
        public bool $exchangesWithSource = false,
        /**
         * <a id="echanger-deux-designes"></a>
         * **421.1 / 355.5 — « *Choose a unit you control and another unit you control at a different
         * location. If at least one of them has [Temporary], move EACH TO THE OTHER'S location* »**
         * (`Smoke and Mirrors`, task-192) : l'objet de `$boundToStep` et celui de ce rang échangent leurs
         * Locations — les deux lues AVANT le premier Move, le jumeau d'`$exchangesWithSource` entre deux
         * désignés. Le Move de la 421, jamais le Swap de la 434, qui échange deux VALEURS numériques.
         */
        public ?int $exchangesWithStep = null,
        /**
         * **« *If at least one of them has [Temporary]* »** (task-192) : l'échange n'a lieu que si l'un des
         * deux objets porte ce mot-clef à l'exécution (359.3.f.2) — imprimé, accordé à durée ou en
         * continu ({@see \App\Plugin\Riftbound\Game\Layers\KeywordsResolver::has()}, 816.3). Posé
         * seulement avec `$exchangesWithStep`.
         */
        public ?TriggeredKeyword $exchangeRequires = null,
        /**
         * <a id="le-controleur-de-lobjet-tue"></a>
         * **359.3.e.14 / 355.10.d — « *Kill a unit at a battlefield. ITS CONTROLLER draws 2* »**
         * (`Hidden Blade`, task-156) : le siège qui accomplit est le CONTRÔLEUR de l'objet que le
         * rang nommé vient d'agir, lu juste AVANT que ce rang s'exécute — l'objet a quitté le Board
         * quand ce pas-ci arrive. Des instructions LIÉES : si le rang nommé est ignoré (sa cible n'est
         * plus sur le Board), ce pas l'est aussi (359.3.e.14.a). Le rang est le PRÉCÉDENT, et rien ne
         * suspend entre les deux (`EffectExecutor` `#le-controleur-lu-avant`) ; la 355.10.d dit que
         * ce joueur n'est pas une cible. Exclusif des autres façons de nommer le responsable (412.1).
         */
        public ?int $controllerOfStep = null,
        /**
         * <a id="recycler-depuis-le-trash"></a>
         * **417.6 — « *recycle 3 from your trash* »** (`Dr. Mundo, Expert`, task-156) : le contrôleur
         * CHOISIT les cartes en résolution, et ce ne sont pas des cibles (417.6 : « *does not target
         * the recycled cards* »). Le pas s'arrête sur l'arrêt `trash_choice` quand le Trash en porte
         * plus que le nombre ; sinon il recycle tout (417.4, « *as many as possible* »), sans question.
         */
        public bool $recyclesFromTrash = false,
        /**
         * <a id="vers-ou-depuis-sa-base"></a>
         * **144.4.a / 144.4.b / 421.1 — « *Move a friendly unit to OR FROM its base* »** (`Unforgiven`,
         * task-160) : la direction découle de la POSITION de l'objet désigné, relue à l'exécution —
         * à sa Base, il va à un Battlefield que son contrôleur nomme (la question de la 451.1 bornée
         * aux Battlefields, `$choosesLocation` + `$destinationIsBattlefield`) ; à un Battlefield, il
         * rentre à sa Base sans question. Un seul choix de siège, l'unité (355.5) ; la grammaire
         * écrit deux modes dont les deux branches désignent la même liaison, et le compilateur les
         * fond ({@see \App\Plugin\Riftbound\Service\GameSetup\ToOrFromBaseShape}).
         */
        public bool $movesToOrFromBase = false,
        /**
         * <a id="les-autres-choisissent"></a>
         * **412.1 / 355.10.e / 303.2.a — « *Starting with the next player, each OTHER player chooses a
         * unit YOU don't control that hasn't been chosen for this spell. Kill those units* »**
         * (`King's Edict`, task-161) : les sièges qui désignent sont les AUTRES que le contrôleur,
         * en partant du suivant ; la population se lit du point de vue du CONTRÔLEUR (740.1.a,
         * « *you* »), et un objet déjà désigné à ce rang n'est plus offert (« *hasn't been chosen
         * for this spell* », une mémoire de l'item — les clefs `designated:{rang}:{siège}`). Le
         * contrôleur ne choisit rien. Posé seulement avec {@see $eachSeatDesignates}.
         */
        public bool $othersChooseForTheController = false,
        /**
         * <a id="entre-deux-designes"></a>
         * **435 / 436 — « *Attach THAT Equipment to THAT unit or detach that Equipment from that
         * unit* »** (`Angle Shot`, task-164) : le TOP-MOST est l'objet que le pas de ce rang a
         * désigné (355.15), et la carte attachée (ou détachée) est celle de `$boundToStep`. Le
         * troisième sens d'une attache, à côté de la 818.1.b (la source s'attache) et de la 821.1.c
         * (`$attachesChosen`, la source porte) : aucun des deux bouts n'est la source.
         */
        public ?int $attachesToStep = null,
        /**
         * <a id="n-des-crees"></a>
         * **359.3.e.14 / 355.10.d — « *ready TWO OF THEM* »** (`Arise!`, task-170) : jusqu'à N des
         * objets que le rang `$boundToStep` a CRÉÉS (`RiftboundEffectCompiler` `#n-des-tokens-crees`).
         * Ce n'est ni un montant de l'action (416 n'en a pas) ni une cible de l'étape 2 (355.8 — ils
         * n'existaient pas encore) : un plafond sur la liaison. Posé seulement avec `$boundToStep`.
         */
        public ?int $atMostOfBound = null,
        /**
         * <a id="garde-par-un-seuil"></a>
         * **824.1.c — ce pas n'existe que tant que le contrôleur a N XP** (task-180, ⚖️ n°1 en A).
         *
         * ```
         * 824.1.c. As long as the controlling player has [N] XP, then the Dependent Ability will be
         *          Active on the card with Level
         * 824.1.d. The Dependent Ability will be Inactive as soon as the controlling player has
         *          less than [N] XP.
         * ```
         *
         * « *Move an enemy unit. [Level 6][>] [Stun] an enemy unit.* » (`Skyward Strike`) : le
         * `[Text]` d'un `[Level N]` de SORT est une instruction de plus
         * ({@see \App\Plugin\Riftbound\Service\GameSetup\LevelAbility} `#un-sort-lit-son-niveau`),
         * et ce prédicat est lu DEUX fois, aux deux moments que le ⚖️ nomme : à l'étape des choix
         * (sa cible n'est demandée que s'il tient — `CompiledEffect::targetRequirements()`), et à la
         * résolution (le pas est ignoré s'il ne tient plus, 359.3.e.6). Un seuil atteint APRÈS le
         * jeu n'ouvre donc aucune cible : le pas résout sans désignation, donc ignoré.
         *
         * `null` partout ailleurs. Il ne porte aucun RANG et se recopie tel quel.
         */
        public ?BoardPredicate $activeWhile = null,
        /**
         * <a id="les-adversaires-designent"></a>
         * **412.1 / 303.2.a — « *EACH OPPONENT must kill one of their units* », « *the DEFENDER must
         * kill …* »** (task-185, `Shard of Undoing`, `Atakhan`) : les sièges qui désignent sont les
         * AUTRES que le contrôleur, chacun parmi les SIENS (« *their* », 740.1.a) — le contraire de
         * `$othersChooseForTheController`, qui lit la population du point de vue du contrôleur. Posé
         * seulement avec {@see $eachSeatDesignates}.
         */
        public bool $onlyOpponentsDesignate = false,
        /**
         * <a id="le-controleur-exempte"></a>
         * **412.1 / 356.4.f.1 — « *If you paid my additional cost, you don't kill a unit this way* »**
         * (task-185, `Safety Inspector`) : tant que ce prédicat tient À LA RÉSOLUTION — lu sur la charge
         * utile du fait qui a fait partir la capacité —, le contrôleur ne désigne rien. Posé seulement
         * avec {@see $eachSeatDesignates}. Il ne porte aucun RANG et se recopie tel quel.
         */
        public ?BoardPredicate $controllerExemptWhen = null,
        /**
         * <a id="son-bonus-de-degats"></a>
         * **713 / 715.1 — « *This deals 1 Bonus Damage for each card with this name in your trash* »** (task-194,
         * `Consuming Curse`) : le Bonus Damage que le sort accorde à SON PROPRE Deal, un montant DÉRIVÉ lu à
         * l'exécution du Deal (359.3.f.4) et ajouté par cible (715.2) au Bonus des sources du Board. Prevent le
         * compte avec le reste (438.1.a.1) ; sans dégât infligé, il ne s'applique pas (715.4). Posé seulement sur
         * un pas `deal_damage`.
         */
        public ?DerivedAmount $bonusDamage = null,
        /**
         * <a id="ladversaire-accomplit"></a>
         * **412.1 / 487 (task-208) — « *AN OPPONENT reveals their hand* »** (`Bone Skewer`) : le responsable de
         * l'action est l'adversaire du contrôleur de la résolution, nommé par un RÔLE et non par une désignation
         * (`chosen_opponent` — aucun pas ne l'a choisi). En Duel la 487 n'en met qu'un en face, donc le rôle
         * rend un siège ; un Mode à plus de deux sièges demanderait la désignation que la 199 lit déjà
         * (`#qui-accomplit`). Exclusif de {@see $actorStep} et de {@see $byPlayerOfEvent}.
         */
        public bool $byOpponent = false,
    ) {
        $this->assertCoherent();

        if (($onlyOpponentsDesignate || $controllerExemptWhen !== null) && $eachSeatDesignates === null) {
            throw new \LogicException('Rule 412.1: only a step each player designates says which players designate.');
        }

        if ($atMostOfBound !== null && ($boundToStep === null || $atMostOfBound < 1)) {
            throw new \LogicException('Rule 355.10.d: "N of them" caps a binding, and needs one.');
        }

        if ($movesToLocationOfStep !== null && ($effect !== ExecutableEffect::Move || $choosesLocation
            || $derivesLocationFromSource || $movesToDefendedBattlefield || $movesWithEventObject)
        ) {
            throw new \LogicException('Rule 451.1: a Move says where it goes in exactly one way.');
        }

        // 421.1 (task-192) — un Move qu'un autre siège accomplit va là où est l'objet d'un rang
        // (`EffectExecutor` `#un-siege-deplace-le-sien`), jamais vers une case qu'il nommerait.
        // 359.3.f.1 (task-231) — ou vers la Location de la SOURCE (« *to my battlefield* », `Angler Wyrm`).
        $designatedMove = $effect === ExecutableEffect::Move && ($movesToLocationOfStep !== null || $derivesLocationFromSource);

        if ($eachSeatDesignates !== null
            // 423.1.a (task-198) — « *Each player discards 1* » : une défausse désignée dans la main du siège.
            && (!in_array($effect, [ExecutableEffect::Kill, ExecutableEffect::Return, ExecutableEffect::Discard], true) && !$designatedMove
                || $requirement !== null)
        ) {
            throw new \LogicException('Rule 355.10.e: only a kill, a return or a discard that each player performs is designated at resolution.');
        }

        if ($exchangesWithSource && ($effect !== ExecutableEffect::Move || $requirement === null)) {
            throw new \LogicException('Rule 421.1: only a Move that designates an object exchanges it with its source.');
        }

        if ($othersChooseForTheController && $eachSeatDesignates === null) {
            throw new \LogicException('Rule 412.1: only a step each player designates lets the other players choose.');
        }

        if ($eachSeatMay && $eachSeatDesignates === null) {
            throw new \LogicException('Rule 412.1: only a step each player designates lets each player decline.');
        }

        if ($movesWithEventObject && ($effect !== ExecutableEffect::Move || $choosesLocation
            || $derivesLocationFromSource || $movesToDefendedBattlefield)
        ) {
            throw new \LogicException('Rule 451.1: a Move says where it goes in exactly one way.');
        }

        if ($startsWithNextPlayer && !$byEachSeat && $eachSeatDesignates === null) {
            throw new \LogicException('Rule 303.2.a: only a step each player performs has an order to start from.');
        }

        if ($splitsItsAmount && ($effect !== ExecutableEffect::DealDamage || $requirement?->maximum === null)) {
            throw new \LogicException('Rule 355.14: only a deal_damage that designates up to N objects splits its amount.');
        }
    }

    /**
     * <a id="le-label-dun-pas"></a>
     * **L'identifiant que ce pas IMPRIME** — celui de son instruction, plus ce que le pas lui-même
     * ajoute au sens.
     *
     * Un seul cas l'écarte aujourd'hui de `$this->effect->label()` : une carte qui envoie « *on
     * the top or bottom* » (108.2) compile **deux branches** que la 355.3 fait trancher, et deux
     * options étiquetées `place_in_zone` seraient un choix dont rien ne dirait ce qu'il tranche
     * ({@see \App\Plugin\Riftbound\Service\GameSetup\PlacementShape}
     * `#le-dessus-ou-le-dessous-est-un-mode`). La destination fait partie de l'instruction, donc
     * elle fait partie de son nom.
     *
     * **Ses TROIS lecteurs sont ceux qui PUBLIENT** : l'offre de modes (355.3), la couverture des
     * effets, et le `detail.steps` d'une résolution consignée — c'est-à-dire ce qu'une remesure CPU
     * contre CPU compte. Rien d'exécutable ne le lit : un `match` sur une chaîne serait une seconde
     * façon de dire ce que `$effect` dit déjà.
     */
    public function label(): string
    {
        if ($this->placement === null) {
            return $this->effect->label();
        }

        return $this->effect->label() . ':' . $this->placement->label();
    }

    /**
     * <a id="qui-accomplit"></a>
     * **412.1 — le siège qui ACCOMPLIT l'action n'est pas toujours le contrôleur de la résolution.**
     *
     * ```
     * 412.1.    Some Game Actions are performed by a player … The player that performs the Game
     *           Action is responsible for it.
     * 423.1.a.  The player who is performing the action chooses which cards to send to their Trash,
     *           and may use Private Information to do so.
     * ```
     *
     * « *Choose a player. **They** discard 1* » (`Bewitching Spirit`) désigne un joueur au rang N
     * puis lui fait faire quelque chose au rang N+1. Ce qui voyage est le **RANG** et jamais le
     * siège : la désignation est un choix de partie (355.15), figé dans les `choices` de l'item,
     * donc le pas ne peut porter que l'adresse de la question — la stance exacte de `boundToStep`,
     * qui porte le rang d'un objet désigné et non l'objet.
     *
     * **`null` est le cas normal et veut dire « le contrôleur »**, jamais « personne » : la 412.1
     * ne laisse aucune Game Action sans responsable. C'est ce qui rend ce champ additif — aucun pas
     * existant ne change de sens.
     *
     * **La 423.1.a est ce qui interdit d'agir À SA PLACE** : le contrôleur ne choisit pas la carte
     * que l'autre défausse, donc l'attente s'ouvre sur le siège désigné et non sur lui. C'est la
     * première question de ce moteur posée à l'autre siège en pleine résolution.
     */
    /**
     * <a id="le-pas-resolu"></a>
     * **359.3.f.4 — le MÊME pas, son montant lu** : la recette a été résolue, le nombre la remplace.
     *
     * Une copie plutôt qu'un champ mutable, parce qu'un `EffectStep` est un objet de COMPILATION —
     * partagé par toutes les parties qui jouent cette carte ({@see TargetRequirement}
     * `#pourquoi-pas-l-instance`). Écrire le nombre dessus ferait d'un cache de corpus un état de
     * partie, et deux plateaux liraient la Might du premier.
     *
     * Elle est **exhaustive par construction** : tout champ ajouté au constructeur et oublié ici
     * disparaîtrait du pas résolu, donc la liste est recopiée en entier et nommée argument par
     * argument plutôt que par position.
     */
    /**
     * <a id="le-instead-de-la-carte"></a>
     * **359.3.e** — le même pas, dont le nombre imprimé cède la place à la RECETTE qui choisit
     * entre les deux nombres que la carte écrit ({@see DerivedAmount}
     * `#le-instead-nest-pas-un-replacement`).
     *
     * **Le rang ne bouge pas, et c'est tout le point** : la table des cibles (355.15), celle des
     * modes (355.3) et les arrêts de résolution (420.3) sont clefés par le rang du pas, donc
     * remplacer le pas en place est ce qui garde le « *it* » du texte pointé sur **une** cible.
     */
    public function withConditionalAmount(DerivedAmount $derived): self
    {
        return new self(
            $this->effect,
            // 359.3.f.4 — le nombre imprimé vit désormais DANS la recette, comme son `ifFalse` :
            // le laisser ici en ferait deux nombres pour un même pas (`#coherence`).
            null,
            $this->targetInstanceId,
            $this->requirement,
            $this->boundToStep,
            $this->onSource,
            $this->resource,
            $this->domain,
            $this->token,
            $this->eachRequirement,
            $this->attachesChosen,
            $this->choosesLocation,
            $this->optional,
            $this->derivesLocationFromSource,
            $this->play,
            $this->actorStep,
            $this->amongRequirement,
            derivedAmount: $derived,
            entersExhausted: $this->entersExhausted,
            ownerOfStep: $this->ownerOfStep,
            byEachSeat: $this->byEachSeat,
            startsWithNextPlayer: $this->startsWithNextPlayer,
            movesWithEventObject: $this->movesWithEventObject,
            eachSeatDesignates: $this->eachSeatDesignates,
            movesToLocationOfStep: $this->movesToLocationOfStep,
            eachSeatMay: $this->eachSeatMay,
            exchangesWithSource: $this->exchangesWithSource,
            exchangesWithStep: $this->exchangesWithStep,
            exchangeRequires: $this->exchangeRequires,
            controllerOfStep: $this->controllerOfStep,
            recyclesFromTrash: $this->recyclesFromTrash,
            // schéma 1.52 — ni l'un ni l'autre ne porte de RANG : ils se recopient tels quels.
            onEventObject: $this->onEventObject,
            byPlayerOfEvent: $this->byPlayerOfEvent,
            // 466.2.c / 355.10.b / 423.1 — les trois derniers champs écrits sont recopiés NOMMÉS
            // comme les autres : la forme positionnelle s'arrête plus haut, et un pas qui perdrait
            // sa destination ou la main qu'il vide mentirait sur ce qu'il fait.
            movesToDefendedBattlefield: $this->movesToDefendedBattlefield,
            destinationIsBattlefield: $this->destinationIsBattlefield,
            destinationHoldsAFellow: $this->destinationHoldsAFellow,
            destinationIsOpen: $this->destinationIsOpen,
            destinationFilter: $this->destinationFilter,
            destinationGate: $this->destinationGate,
            movesToControllersBase: $this->movesToControllersBase,
            controlsWhileSourceOnBoard: $this->controlsWhileSourceOnBoard,
            movesToOrFromBase: $this->movesToOrFromBase,
            othersChooseForTheController: $this->othersChooseForTheController,
            onlyOpponentsDesignate: $this->onlyOpponentsDesignate,
            controllerExemptWhen: $this->controllerExemptWhen,
            attachesToStep: $this->attachesToStep,
            atMostOfBound: $this->atMostOfBound,
            discardsWholeHand: $this->discardsWholeHand,
            // 124 — la destination ne porte aucun RANG et ne dépend d'aucun montant : elle se
            // recopie telle quelle, et un pas qui la perdrait ne saurait plus où envoyer sa carte
            // (`#ou-la-carte-va`).
            placement: $this->placement,
            splitsItsAmount: $this->splitsItsAmount,
            activeWhile: $this->activeWhile,
            bonusDamage: $this->bonusDamage,
            byOpponent: $this->byOpponent,
        );
    }

    /**
     * <a id="les-rangs-dune-seconde-execution"></a>
     * **820.1.d / 820.2.a — le même pas, DÉCALÉ d'une exécution.**
     *
     * ```
     * 820.1.d.  "If you do, execute the instructions of this chain item one additional time during
     *           resolution."
     * 820.2.a.  Choices made for the additional execution do not have to be the same as the choices
     *           made for the initial execution.
     * ```
     *
     * Un `[Repeat]` payé concatène les pas ({@see \App\Plugin\Riftbound\Service\GameSetup\RiftboundEffectCompiler}
     * `#repeat-paye`), ce qui dédouble les RANGS et rend la salve de choix de la 820.2.a gratuite.
     * Mais un pas qui cite un rang — « *They deal damage equal to **their** Mights* » cite celui qui
     * a désigné l'unité — cite un rang **absolu** : recopié tel quel, le second duel lirait les
     * cibles du PREMIER, c'est-à-dire exactement les mêmes choix que la 820.2.a dit de ne pas
     * imposer. Les quatre champs qui portent un rang sont donc décalés d'autant.
     *
     * **`targetInstanceId` n'en est pas un** : c'est une instance et non un rang, et aucun pas
     * compilé n'en porte — le champ est rempli à l'exécution.
     *
     * **Zéro occupant avant la task-121, mesuré** : les 43 cartes à `[Repeat]` du corpus compilaient
     * toutes sans un seul rang posé, donc le décalage n'a aucune partie antérieure à changer.
     * `Marching Orders` (sfd-114-221) en est le premier.
     */
    public function withShiftedRanks(int $by): self
    {
        if ($by === 0) {
            return $this;
        }

        return new self(
            $this->effect,
            $this->amount,
            $this->targetInstanceId,
            // 820.2.a (task-164) — une exclusion ou un lieu cités par rang ({@see TargetRequirement}
            // `#les-rangs-dune-seconde-execution`).
            $this->requirement?->withShiftedRanks($by),
            $this->boundToStep === null ? null : $this->boundToStep + $by,
            $this->onSource,
            $this->resource,
            $this->domain,
            $this->token,
            $this->eachRequirement?->withShiftedRanks($by),
            $this->attachesChosen,
            $this->choosesLocation,
            $this->optional,
            $this->derivesLocationFromSource,
            $this->play,
            $this->actorStep === null ? null : $this->actorStep + $by,
            $this->amongRequirement,
            derivedAmount: $this->derivedAmount?->withShiftedSubject($by),
            entersExhausted: $this->entersExhausted,
            ownerOfStep: $this->ownerOfStep === null ? null : $this->ownerOfStep + $by,
            byEachSeat: $this->byEachSeat,
            startsWithNextPlayer: $this->startsWithNextPlayer,
            movesWithEventObject: $this->movesWithEventObject,
            eachSeatDesignates: $this->eachSeatDesignates,
            // `StepBinding` `#le-rang-du-cout` — le rang du coût précède les deux exécutions : il ne se décale pas.
            movesToLocationOfStep: $this->movesToLocationOfStep === null || $this->movesToLocationOfStep < 0
                ? $this->movesToLocationOfStep
                : $this->movesToLocationOfStep + $by,
            eachSeatMay: $this->eachSeatMay,
            exchangesWithSource: $this->exchangesWithSource,
            exchangesWithStep: $this->exchangesWithStep === null ? null : $this->exchangesWithStep + $by,
            exchangeRequires: $this->exchangeRequires,
            controllerOfStep: $this->controllerOfStep === null ? null : $this->controllerOfStep + $by,
            recyclesFromTrash: $this->recyclesFromTrash,
            // schéma 1.52 — ni l'un ni l'autre ne porte de RANG : ils se recopient tels quels.
            onEventObject: $this->onEventObject,
            byPlayerOfEvent: $this->byPlayerOfEvent,
            // Aucun des trois ne porte de RANG, donc ils se recopient tels quels — nommés, pour la
            // raison qui nomme les deux du dessus.
            movesToDefendedBattlefield: $this->movesToDefendedBattlefield,
            destinationIsBattlefield: $this->destinationIsBattlefield,
            destinationHoldsAFellow: $this->destinationHoldsAFellow,
            destinationIsOpen: $this->destinationIsOpen,
            destinationFilter: $this->destinationFilter,
            destinationGate: $this->destinationGate,
            movesToControllersBase: $this->movesToControllersBase,
            controlsWhileSourceOnBoard: $this->controlsWhileSourceOnBoard,
            movesToOrFromBase: $this->movesToOrFromBase,
            othersChooseForTheController: $this->othersChooseForTheController,
            onlyOpponentsDesignate: $this->onlyOpponentsDesignate,
            controllerExemptWhen: $this->controllerExemptWhen,
            attachesToStep: $this->attachesToStep === null ? null : $this->attachesToStep + $by,
            atMostOfBound: $this->atMostOfBound,
            discardsWholeHand: $this->discardsWholeHand,
            // 124 — la destination ne porte aucun RANG et ne dépend d'aucun montant : elle se
            // recopie telle quelle, et un pas qui la perdrait ne saurait plus où envoyer sa carte
            // (`#ou-la-carte-va`).
            placement: $this->placement,
            splitsItsAmount: $this->splitsItsAmount,
            activeWhile: $this->activeWhile,
            bonusDamage: $this->bonusDamage,
            byOpponent: $this->byOpponent,
        );
    }

    /**
     * `#garde-par-un-seuil` — le même pas, n'existant que tant que `$gate` tient (824.1.c). Un pas
     * déjà gardé est refusé plutôt que d'empiler deux seuils : aucun `[Level]` n'en niche un autre.
     */
    public function withActiveWhile(BoardPredicate $gate): self
    {
        if ($this->activeWhile !== null) {
            throw new \LogicException('Rule 824.1.c / 355.5: a step is gated by one condition, never two.');
        }

        return new self(
            $this->effect,
            $this->amount,
            $this->targetInstanceId,
            $this->requirement,
            $this->boundToStep,
            $this->onSource,
            $this->resource,
            $this->domain,
            $this->token,
            $this->eachRequirement,
            $this->attachesChosen,
            $this->choosesLocation,
            $this->optional,
            $this->derivesLocationFromSource,
            $this->play,
            $this->actorStep,
            $this->amongRequirement,
            derivedAmount: $this->derivedAmount,
            entersExhausted: $this->entersExhausted,
            ownerOfStep: $this->ownerOfStep,
            byEachSeat: $this->byEachSeat,
            startsWithNextPlayer: $this->startsWithNextPlayer,
            movesWithEventObject: $this->movesWithEventObject,
            eachSeatDesignates: $this->eachSeatDesignates,
            movesToLocationOfStep: $this->movesToLocationOfStep,
            eachSeatMay: $this->eachSeatMay,
            exchangesWithSource: $this->exchangesWithSource,
            exchangesWithStep: $this->exchangesWithStep,
            exchangeRequires: $this->exchangeRequires,
            controllerOfStep: $this->controllerOfStep,
            recyclesFromTrash: $this->recyclesFromTrash,
            onEventObject: $this->onEventObject,
            byPlayerOfEvent: $this->byPlayerOfEvent,
            movesToDefendedBattlefield: $this->movesToDefendedBattlefield,
            destinationIsBattlefield: $this->destinationIsBattlefield,
            destinationHoldsAFellow: $this->destinationHoldsAFellow,
            destinationIsOpen: $this->destinationIsOpen,
            destinationFilter: $this->destinationFilter,
            destinationGate: $this->destinationGate,
            movesToControllersBase: $this->movesToControllersBase,
            controlsWhileSourceOnBoard: $this->controlsWhileSourceOnBoard,
            movesToOrFromBase: $this->movesToOrFromBase,
            othersChooseForTheController: $this->othersChooseForTheController,
            onlyOpponentsDesignate: $this->onlyOpponentsDesignate,
            controllerExemptWhen: $this->controllerExemptWhen,
            attachesToStep: $this->attachesToStep,
            atMostOfBound: $this->atMostOfBound,
            discardsWholeHand: $this->discardsWholeHand,
            placement: $this->placement,
            splitsItsAmount: $this->splitsItsAmount,
            activeWhile: $gate,
            bonusDamage: $this->bonusDamage,
            byOpponent: $this->byOpponent,
        );
    }

    /**
     * `#garde-par-un-seuil` — ce pas existe-t-il sur ce plateau, pour ce contrôleur ? Toujours
     * `true` quand aucun seuil ne le garde.
     */
    public function isActiveOn(Boardgame $game, int $seatIndex): bool
    {
        return $this->activeWhile === null || $this->activeWhile->isSatisfiedBy($game, $seatIndex, null);
    }

    /**
     * 355.16 (task-191) — le même pas, sa clause remplacée ({@see StepBinding} `#le-rang-du-cout` : la
     * cible bornée par l'objet qu'un coût désignera).
     */
    /** `#la-condition-de-la-destination` (task-192) — le même Move, gardé par ce qu'il lira à la case nommée. */
    public function withDestinationGate(MightAgainstDestination $gate): self
    {
        if (!$this->choosesLocation) {
            throw new \LogicException('Rule 451.1: only a Move whose destination is named reads that destination.');
        }

        return new self(...array_merge(get_object_vars($this), ['destinationGate' => $gate]));
    }

    /** 713 (task-194) — `#son-bonus-de-degats` : le même Deal, augmenté du Bonus que le sort s'accorde. */
    public function withBonusDamage(DerivedAmount $bonus): self
    {
        if ($this->effect !== ExecutableEffect::DealDamage || $this->bonusDamage !== null) {
            throw new \LogicException('Rule 713: a Bonus Damage is granted once, to a Deal action.');
        }

        return new self(...array_merge(get_object_vars($this), ['bonusDamage' => $bonus]));
    }

    public function withRequirement(TargetRequirement $requirement): self
    {
        return new self(...array_merge(get_object_vars($this), ['requirement' => $requirement]));
    }

    public function withResolvedAmount(int $amount): self
    {
        return new self(
            $this->effect,
            $amount,
            $this->targetInstanceId,
            $this->requirement,
            $this->boundToStep,
            $this->onSource,
            $this->resource,
            $this->domain,
            $this->token,
            $this->eachRequirement,
            $this->attachesChosen,
            $this->choosesLocation,
            $this->optional,
            $this->derivesLocationFromSource,
            $this->play,
            $this->actorStep,
            $this->amongRequirement,
            // 359.3.f.4 — la recette a servi : le pas résolu porte un nombre et plus une lecture.
            derivedAmount: null,
            // 431.2 — la stipulation d'entrée survit à la résolution du montant : « *channel X
            // runes exhausted* » lu sur le plateau reste « exhausted ».
            entersExhausted: $this->entersExhausted,
            // 412.1 — QUI accomplit ne dépend pas du montant : les deux rôles survivent tels quels.
            ownerOfStep: $this->ownerOfStep,
            byEachSeat: $this->byEachSeat,
            startsWithNextPlayer: $this->startsWithNextPlayer,
            movesWithEventObject: $this->movesWithEventObject,
            eachSeatDesignates: $this->eachSeatDesignates,
            movesToLocationOfStep: $this->movesToLocationOfStep,
            eachSeatMay: $this->eachSeatMay,
            exchangesWithSource: $this->exchangesWithSource,
            exchangesWithStep: $this->exchangesWithStep,
            exchangeRequires: $this->exchangeRequires,
            controllerOfStep: $this->controllerOfStep,
            recyclesFromTrash: $this->recyclesFromTrash,
            // schéma 1.52 — ni l'un ni l'autre ne porte de RANG : ils se recopient tels quels.
            onEventObject: $this->onEventObject,
            byPlayerOfEvent: $this->byPlayerOfEvent,
            // 466.2.c / 355.10.b / 423.1 — les trois derniers champs écrits sont recopiés NOMMÉS
            // comme les autres : la forme positionnelle s'arrête plus haut, et un pas qui perdrait
            // sa destination ou la main qu'il vide mentirait sur ce qu'il fait.
            movesToDefendedBattlefield: $this->movesToDefendedBattlefield,
            destinationIsBattlefield: $this->destinationIsBattlefield,
            destinationHoldsAFellow: $this->destinationHoldsAFellow,
            destinationIsOpen: $this->destinationIsOpen,
            destinationFilter: $this->destinationFilter,
            destinationGate: $this->destinationGate,
            movesToControllersBase: $this->movesToControllersBase,
            controlsWhileSourceOnBoard: $this->controlsWhileSourceOnBoard,
            movesToOrFromBase: $this->movesToOrFromBase,
            othersChooseForTheController: $this->othersChooseForTheController,
            onlyOpponentsDesignate: $this->onlyOpponentsDesignate,
            controllerExemptWhen: $this->controllerExemptWhen,
            attachesToStep: $this->attachesToStep,
            atMostOfBound: $this->atMostOfBound,
            discardsWholeHand: $this->discardsWholeHand,
            // 124 — la destination ne porte aucun RANG et ne dépend d'aucun montant : elle se
            // recopie telle quelle, et un pas qui la perdrait ne saurait plus où envoyer sa carte
            // (`#ou-la-carte-va`).
            placement: $this->placement,
            splitsItsAmount: $this->splitsItsAmount,
            activeWhile: $this->activeWhile,
            bonusDamage: $this->bonusDamage,
            byOpponent: $this->byOpponent,
        );
    }

    public function performedByAnotherSeat(): bool
    {
        return $this->actorStep !== null;
    }

    /**
     * **412.1** — le siège qui accomplit CE pas, le contrôleur par défaut.
     *
     * Deux replis, et les deux rendent le contrôleur : le pas ne désigne personne (le cas de tout
     * le corpus), ou la désignation a été **ignorée** — une liaison morte (359.3.e.14.a) ou un
     * identifiant qui ne nomme pas un siège. Le second est le régime de `chosenFor()` mot pour
     * mot : une cible absente ne fait pas lever, elle laisse l'instruction retomber sur son cas
     * ordinaire (359.3.e.6).
     *
     * @param array<int, string> $targets 355.15 — les cibles figées, clefées par le rang du pas
     */
    public function actingSeat(
        int $controllerIndex,
        array $targets,
        EventIdentity $identity = new EventIdentity(),
    ): int {
        // 412.1 — la QUATRIÈME façon de nommer le responsable, lue AVANT le rang parce qu'elle est
        // exclusive de lui (`#le-siege-du-fait-accomplit`). Un item qu'aucun fait n'a fait partir
        // retombe sur son contrôleur, comme une désignation ignorée.
        if ($this->byPlayerOfEvent) {
            return $identity->seatOr($controllerIndex);
        }

        // 487 (task-208) — `#ladversaire-accomplit` : le seul siège d'en face.
        if ($this->byOpponent) {
            return 1 - $controllerIndex;
        }

        if ($this->actorStep === null) {
            return $controllerIndex;
        }

        return PlayerTarget::seatOf($targets[$this->actorStep] ?? null) ?? $controllerIndex;
    }

    /**
     * <a id="la-destination-se-derive"></a>
     * **359.3.f.1 — la destination d'un « *move … to here* » se RELIT, elle ne voyage pas.**
     *
     * ```
     * 359.3.f.1. "Here" refers to the Location of the source of the effect.
     * ```
     *
     * C'est le régime de `moveToBase()` appliqué à la seconde destination dérivée : ce qui est
     * stocké est **qu'**il faut la relire, jamais laquelle — la source peut avoir bougé entre la
     * finalisation et la résolution, et c'est son lieu du **moment de l'exécution** que la règle
     * nomme. Une source qui n'est à aucune Location du Board (448.1) fait donc laisser tomber
     * l'instruction (359.3.e.5), comme partout ici.
     *
     * **Ce n'est PAS `$choosesLocation`** : personne ne demande rien, la carte a écrit où.
     */
    /**
     * <a id="le-play-est-un-pas-a-part"></a>
     * **420.3 — ce pas JOUE une carte, donc la boucle de résolution s'y arrête.**
     *
     * Le CINQUIÈME arrêt d'`EffectExecutor::execute()`, et le premier dont la raison ne soit pas
     * une question posée à un joueur : le geste est un Process of Play entier (354-359), que seul
     * `PlayCard` sait dérouler ({@see ExecutableEffect} `#play`). Le drapeau vit sur le PAS et non
     * sur l'effet parce que ce qu'il porte — le prix ignoré, la remise, la destination bornée —
     * est écrit par la carte-hôte et change d'un nœud à l'autre.
     */
    public function isLimitedPlay(): bool
    {
        return $this->limitedPlayStep() !== null;
    }

    /**
     * <a id="designee-ou-choisie"></a>
     * **423.1.a — ce pas fait-il CHOISIR une carte dans une main, ou agit-il sur une carte déjà
     * désignée ?**
     *
     * Le discriminant vit sur le PAS et non sur l'effet, exactement comme `$choosesLocation` pour
     * un Move (`EffectExecutor::execute()` `#suspendre`) et pour la même raison : `discard` a deux
     * formes, et l'effet répond pour les deux.
     *
     * | Forme | Ce que le pas porte | Ce qui se passe |
     * |---|---|---|
     * | « *Discard 2* » | un `amount`, aucune liaison | la résolution s'ARRÊTE, le contrôleur désigne |
     * | « *… and they discard that card* » (425.3.a) | un `boundToStep` | la carte a été **désignée à l'étape 2** (355.5), donc il n'y a rien à demander |
     *
     * Lire l'effet seul aurait fait s'arrêter la seconde forme sur une question dont la réponse
     * était déjà figée — c'est-à-dire redemander au contrôleur ce que la 355.15 a verrouillé.
     */
    /**
     * <a id="deux-formes-un-nombre"></a>
     * **Ce pas doit-il porter un NOMBRE ?** — la question de {@see ExecutableEffect::needsAmount()},
     * posée au PAS parce que deux effets ont une seconde forme où la règle n'en écrit aucun.
     *
     * | Effet | La forme qui compte | La forme qui ne compte pas |
     * |---|---|---|
     * | `reveal` (425) | « *Reveal 2 cards from the top …* » (425.4.a) | « *reveal your hand* » (425.3.a) — on présente ce qu'on a |
     * | `discard` (423) | « *Discard 2* » (423.5) | « *they discard that card* » (425.3.a) — une carte, désignée |
     *
     * Les deux secondes formes viennent de la MÊME règle, et c'est ce qui rend ce prédicat petit :
     * la 425.3.a décrit une main entière puis une carte, c'est-à-dire les deux endroits d'un même
     * texte où un nombre serait un fait fabriqué. Le discriminant est ce que le pas porte déjà —
     * le siège qui accomplit (412.1) pour l'un, la liaison (355.15) pour l'autre —, jamais un champ
     * de plus.
     */
    public function needsAmount(): bool
    {
        if (!$this->effect instanceof ExecutableEffect) {
            return false;
        }

        return match (true) {
            $this->effect === ExecutableEffect::Reveal && $this->actorStep !== null => false,
            // 425.3.a (task-208) — la main de l'adversaire nommé par un rôle (`#ladversaire-accomplit`).
            $this->effect === ExecutableEffect::Reveal && $this->byOpponent => false,
            $this->effect === ExecutableEffect::Discard && $this->boundToStep !== null => false,
            // 417 (task-154) — « *recycle that card* » : la liaison EST le nombre (une carte).
            $this->effect === ExecutableEffect::Recycle && $this->boundToStep !== null => false,
            // 417.1 (task-156) — un recyclage qui DÉSIGNE : ses cibles sont le nombre.
            $this->effect === ExecutableEffect::Recycle && $this->requirement !== null => false,
            // 417.1.a (task-213) — « *recycle me* » : la source est le nombre (une carte).
            $this->effect === ExecutableEffect::Recycle && $this->onSource => false,
            // 423.1 — « *discards their hand* » : la TROISIÈME forme, et le nombre y serait un fait
            // fabriqué de la même façon que dans les deux du dessus (`#la-main-entiere`).
            $this->effect === ExecutableEffect::Discard && $this->discardsWholeHand => false,
            default => $this->effect->needsAmount(),
        };
    }

    /**
     * <a id="parmi-ce-quon-regarde"></a>
     * **425.4.a / 437.1 — ce pas fait-il DÉSIGNER une des cartes qu'un regard vient d'ouvrir ?**
     *
     * Le prédicat de l'idiome « *look at the top N, you may reveal one from among them and draw
     * it* » ({@see \App\Plugin\Riftbound\Service\GameSetup\RiftboundEffectCompiler}
     * `#regarder-et-prendre`), et il tient en un `&&` parce que les deux champs qu'il lit ne se
     * rencontrent nulle part ailleurs : un `Reveal` OPTIONNEL — la 425 n'a rien d'autre à décider —
     * dont la carte à présenter est bornée par un filtre.
     *
     * **`amongRequirement` n'est PAS `requirement`**, et l'écart est de règle : ce dernier fait du
     * pas une cible de l'étape 2 du Process of Play ({@see CompiledEffect::targetRequirements()}),
     * or celle-ci se désigne en pleine RÉSOLUTION — la 383.3.a.3 met la décision là, et la 355.12
     * ne s'applique qu'à ce qu'une Game Action vise. Son unique lecteur est l'énumérateur de la
     * 437.1.
     */
    public function revealsFromAmongTheTop(): bool
    {
        return $this->optional
            && $this->effect === ExecutableEffect::Reveal
            && $this->amongRequirement !== null;
    }

    /**
     * **425 — ce pas révèle-t-il le DESSUS d'un deck dans la boucle de l'exécuteur ?** (task-189) — les
     * deux sites que `EffectExecutor` exécute lui-même : le lot du dessus du Main Deck (`reveal` avec un
     * nombre, ni main ni « *from among them* ») et la rune d'un Reflexive Trigger (388.1.b). La boucle
     * s'y arrête quand un regard doit précéder ({@see \App\Plugin\Riftbound\Game\Action\RevealFromDeck}
     * `#regarder-dabord`) ; les deux sites de `PlayCard` (un lot montré, un lot regardé) le demandent
     * eux-mêmes.
     */
    public function revealsTheTopOfADeck(): bool
    {
        return ($this->effect instanceof ReflexiveTriggerInstruction && $this->effect->revealsTopOf !== null)
            || ($this->effect === ExecutableEffect::Reveal && $this->amount !== null
                && $this->actorStep === null && !$this->revealsFromAmongTheTop());
    }

    public function choosesFromHand(): bool
    {
        return $this->boundToStep === null
            // 423.1.a — « toutes » ne laisse rien à choisir, donc rien à demander : une question à
            // réponse unique ne se pose pas (`#la-main-entiere`).
            && !$this->discardsWholeHand
            && $this->effect instanceof ExecutableEffect
            && $this->effect->choosesFromHand();
    }

    /**
     * <a id="le-then-dune-porte"></a>
     * **Le pas qui JOUE, qu'il soit celui-ci ou le `then` d'une porte de coût**, ou `null`.
     *
     * `Flame Chompers` (ogn-006-298) écrit « *you may pay [Fury] to play me* » : la grammaire en
     * fait un `cost_gated`, donc le `play` vit dans son `then` (383.3.a.3) et non sur ce pas. Les
     * trois lecteurs — l'arrêt, l'énumérateur de cases et le geste — doivent trouver le **même**
     * pas dans les deux formes, sans quoi une carte serait offerte par l'un et introuvable par
     * l'autre (`#jamais-deux-listes`).
     *
     * **Un `then` à plusieurs pas ne compte pas** : la suspension porte UN rang, donc un `play`
     * accompagné d'autre chose n'aurait nulle part où poser sa question de Location. Le
     * compilateur le refuse par son nom plutôt que de le laisser arriver ici.
     */
    public function limitedPlayStep(): ?self
    {
        if ($this->play !== null) {
            return $this;
        }

        if (!$this->effect instanceof CostGatedInstruction || count($this->effect->then) !== 1) {
            return null;
        }

        $inner = $this->effect->then[0];

        return $inner->play === null ? null : $inner;
    }

    /**
     * <a id="choisir-dans-un-lot"></a>
     * **425 / 437.1 — ce pas fait-il DÉSIGNER une carte dans un lot qu'on vient de regarder ?**
     *
     * Le prédicat de l'idiome « *Reveal the top N. You may play one. Then recycle the rest.* »
     * ({@see \App\Plugin\Riftbound\Service\GameSetup\RiftboundEffectCompiler} `#choisir-dans-un-lot`),
     * lu par l'arrêt, l'énumérateur et la réponse.
     */
    public function selectsFromPool(): bool
    {
        return $this->fromPool !== null;
    }

    /**
     * **Le pas qui DÉSIGNE dans un lot, qu'il soit celui-ci ou le `then` d'une porte de coût**, ou
     * `null`.
     *
     * Le jumeau exact de `limitedPlayStep()` et pour la même raison : `Void Burrower` (sfd-187-221)
     * écrit « *you may exhaust me to reveal the top 2* », donc la grammaire en fait un `cost_gated`
     * et le geste vit dans son `then`. Les trois lecteurs — l'arrêt, l'énumérateur et la réponse —
     * doivent y trouver le **même** pas dans les deux formes (`#jamais-deux-listes`).
     */
    public function poolSelectionStep(): ?self
    {
        if ($this->fromPool !== null) {
            return $this;
        }

        if (!$this->effect instanceof CostGatedInstruction || count($this->effect->then) !== 1) {
            return null;
        }

        $inner = $this->effect->then[0];

        return $inner->fromPool === null ? null : $inner;
    }

    public function derivesDestinationFromSource(): bool
    {
        return $this->derivesLocationFromSource;
    }

    /**
     * <a id="le-you-may-est-un-drapeau"></a>
     * ## Pourquoi un DRAPEAU sur le pas, et pas une instruction enveloppante
     *
     * ```
     * 383.3.a.3. If "you may" or "they may" appears in any later part of the Effect of a triggered
     *            ability, it is decided on resolution.
     * 355.12.    If a spell specifies that a player *may* perform a Game Action on some number of
     *            Game Objects, then all choices are considered targeted and chosen independently
     *            of the decision to perform the Game Action.
     * ```
     *
     * Un « *you may kill a gear* » est **un** pas dont l'exécution se décide, jamais deux : le pas
     * garde son RANG, donc sa cible (355.12 la fait choisir à la finalisation, indépendamment du
     * oui/non), sa liaison (359.3.e.14) et son entrée dans `targetRequirements()`. Envelopper les
     * instructions comme {@see CostGatedInstruction} le fait aurait coûté exactement ça — un pas
     * niché n'a pas de rang, donc pas de cible neuve —, et la 355.12 dit que la cible est bien là.
     *
     * **Ce que le drapeau ne fait PAS** : il ne change rien à l'exécution du pas. Accepter exécute
     * ce pas-là, décliner ne fait rien et la résolution reprend au rang suivant (359.3.e.6) — le
     * `then` d'un `cost_gated` n'a donc aucun équivalent ici, parce qu'il n'y a rien à débloquer.
     *
     * **Un seul pas par « you may »** : le compilateur refuse une enveloppe qui produirait deux
     * rangs (une suspension porte UN rang, donc décliner ne saurait pas où reprendre) et une
     * enveloppe dont le pas s'arrête déjà pour autre chose (un arrêt niché dans un arrêt n'a pas où
     * s'écrire). Les deux refus portent leur nom.
     */
    public function isOptional(): bool
    {
        return $this->optional;
    }

    /**
     * **412.1 / 355.10.e — chaque siège choisit-il en résolution à ce rang ?** Qu'il désigne ce qui
     * subit (`#chaque-siege-designe`) ou ce qu'il GARDE (`EachSeatKeepsInstruction`
     * `#garder-le-reste`, task-162) : le même arrêt, `each_seat_choice`.
     */
    public function asksEachSeat(): bool
    {
        return $this->eachSeatDesignates !== null || $this->effect instanceof EachSeatKeepsInstruction;
    }

    /**
     * Voir `#coherence`.
     */
    private function assertCoherent(): void
    {
        if ($this->derivedAmount !== null && $this->amount !== null) {
            // 359.3.f.4 — un montant imprimé et un montant lu décriraient deux nombres pour un
            // même pas, et rien ne dirait lequel gagne (`#le-montant-derive`).
            throw new \LogicException(
                'Rule 359.3.f.4: a step carries either a printed amount or a derived one, never both.',
            );
        }

        $named = ($this->targetInstanceId !== null ? 1 : 0)
            + ($this->requirement !== null ? 1 : 0)
            + ($this->boundToStep !== null ? 1 : 0)
            // 827.1.b.1 — la source n'est pas une cible, et c'est quand même la quatrième façon de
            // désigner l'objet sur lequel l'instruction agit (`#la-quatrieme`).
            + ($this->onSource ? 1 : 0)
            // 355.10.d — la cinquième, et la seule qui en désigne PLUSIEURS (`#la-cinquieme`).
            + ($this->eachRequirement !== null ? 1 : 0)
            // 383.4.a — la HUITIÈME façon, et la troisième qui nomme un ANTÉCÉDENT après le rang
            // lié et la source : l'objet que le FAIT nommait (`#lobjet-du-fait`). Elle compte comme
            // les autres — c'est bien un objet désigné —, et son exclusivité avec `boundToStep` est
            // vérifiée plus bas.
            + ($this->onEventObject ? 1 : 0);

        if ($this->onSource && !$this->effect->mayNameItsSource()) {
            throw new \LogicException(sprintf(
                'Rule %s: effect "%s" cannot name its own source.',
                $this->effect->rule(),
                $this->effect->label(),
            ));
        }

        // <a id="la-polarite-de-l-attache"></a>
        // **Une attache a deux bouts, et le pas dit lequel est la SOURCE** (435.1). La 819.1.c en
        // fait la carte attachée — le gear que l'on vient de jouer —, la 821.1.c le Top-Most —
        // l'unité qui porte le mot-clef. Le champ ne désigne donc **aucun objet de plus** : il dit
        // dans quel sens lire les deux qu'il y a déjà, et c'est pourquoi il ne compte pas dans
        // `$named`. Le poser sur autre chose qu'une attache n'aurait aucun sens à lire, donc c'est
        // un refus et pas une valeur ignorée.
        // 412.1 — « *up to ONE player* » : trois façons de nommer le responsable, jamais deux à la
        // fois. Un pas qui en porterait deux ne dirait pas laquelle gagne.
        $responsible = ($this->actorStep !== null ? 1 : 0)
            + ($this->ownerOfStep !== null ? 1 : 0)
            + ($this->byEachSeat ? 1 : 0)
            // schéma 1.52 — la QUATRIÈME façon (`#le-siege-du-fait-accomplit`), comptée avec les
            // trois autres : « *up to ONE player* » ne se dit pas deux fois.
            + ($this->byPlayerOfEvent ? 1 : 0)
            // 359.3.e.14 (task-156) — la CINQUIÈME (`#le-controleur-de-lobjet-tue`).
            + ($this->controllerOfStep !== null ? 1 : 0);

        if ($responsible > 1) {
            throw new \LogicException(
                'Rule 412.1: a Game Action is the responsibility of up to one player.',
            );
        }

        if ($this->onEventObject && $this->boundToStep !== null) {
            // 359.3.e.14 / 383.4.a — « *it* » a UN antécédent : l'objet d'un pas antérieur, ou
            // celui du fait. Deux à la fois serait du code moteur qui a perdu le fil
            // (`#lobjet-du-fait`).
            throw new \LogicException('Rule 359.3.e.14: a step reads one antecedent, never two.');
        }

        // 124 — une destination est le paramètre de `place_in_zone` et d'aucune autre instruction,
        // la discipline de `$token` et de `$resource` : la poser ailleurs décrirait un déplacement
        // que personne n'exécuterait, et l'omettre ici laisserait le handler sans savoir où aller.
        if (($this->placement !== null) !== ($this->effect === ExecutableEffect::PlaceInZone)) {
            throw new \LogicException(sprintf(
                'Rule 124: only "place_in_zone" carries a destination, and it always does (got "%s").',
                $this->effect->label(),
            ));
        }

        // 431.2 — « *channel 1 rune exhausted* » est une stipulation de l'action Channel, et
        // d'aucune autre : la poser ailleurs décrirait un état d'entrée que personne ne lirait.
        if ($this->entersExhausted && $this->effect !== ExecutableEffect::Channel) {
            throw new \LogicException(sprintf(
                'Rule 431.2: effect "%s" does not channel, so it stipulates no entry state.',
                $this->effect->label(),
            ));
        }

        if (($this->attachesChosen || $this->attachesToStep !== null)
            && !in_array($this->effect, [ExecutableEffect::Attach, ExecutableEffect::Detach], true)
        ) {
            throw new \LogicException(sprintf(
                'Rule 435.1: effect "%s" is not an attachment, so it has no polarity to invert.',
                $this->effect->label(),
            ));
        }

        // <a id="la-destination-nest-pas-ecrite"></a>
        // **451.1 — le pas dit que la DESTINATION est une question, jamais laquelle.** « *The
        // source of the Move will provide details on any restrictions on legality for
        // Destination* » : quand la carte n'en écrit aucune, c'est le contrôleur qui nomme, et les
        // cases légales se relisent du Board (448.1) au moment où la résolution atteint ce rang —
        // le régime de `EffectExecutor` `#la-destination-se-derive`, pour une destination qu'on
        // demande au lieu de la dériver. Le champ ne désigne donc **aucun objet de plus** et ne
        // compte pas dans `$named` : la cible du Move reste celle des cinq façons ci-dessus.
        //
        // Le poser sur autre chose qu'un Move ou un Create n'aurait rien à lire — un `return` va
        // dans une main (124.1), qui n'est pas une Location du Board —, donc c'est un refus et pas
        // une valeur ignorée. C'est la stance d'`$attachesChosen` juste au-dessus.
        //
        // <a id="deux-effets-une-question"></a>
        // **440.2.b.1 — le SECOND effet qui pose la question, et c'est la même** : « *Permanents
        // will be Created at any location on the Board that they can be played to* », c'est-à-dire
        // la liste de la 355.2.a — la même que celle du Play, servie par le même énumérateur et
        // répondue par le même `location:{rang}:{id}`. Ce qui change est le GESTE que la réponse
        // fait (un Move là-bas, une création ici), jamais la question.
        //
        // <a id="la-troisieme-raison"></a>
        // **355.10.b — la TROISIÈME raison de poser la question, et la seule qui ne soit pas une
        // DESTINATION.** « *Deal 3 to all enemy units at a battlefield* » ne déplace rien et ne
        // crée rien : ce que le contrôleur nomme est le lieu **où l'ensemble se trouve**, ce que le
        // règlement écrit « *TARGETS a battlefield, but not any units* ». La question, son
        // identifiant et sa politique ne changent pas d'un caractère (`EffectExecutor`
        // `#la-quatrieme-question`) ; ce qui change est le geste que la réponse fait, comme entre
        // un Move et un Create. Le discriminant est donc le PAS et non l'effet — n'importe quelle
        // Game Action peut décrire un ensemble borné à un lieu —, et c'est pourquoi il se lit sur
        // `eachRequirement` plutôt que dans la liste ci-dessus.
        $asksALocation = [ExecutableEffect::Move, ExecutableEffect::CreateObject];

        if ($this->choosesLocation
            && !in_array($this->effect, $asksALocation, true)
            && $this->eachRequirement?->atBattlefield !== true
        ) {
            throw new \LogicException(sprintf(
                'Rule 451.1: effect "%s" neither Moves nor Creates nor describes a set at one battlefield.',
                $this->effect->label(),
            ));
        }

        // 359.3.f.1 — « *here* » se lit sur les MÊMES deux effets, et pour la même raison : ce qui
        // est stocké est **qu'**il faudra relire la Location de la source, jamais laquelle. Un
        // troisième effet qui le porterait n'aurait rien à en faire.
        if ($this->derivesLocationFromSource && !in_array($this->effect, $asksALocation, true)) {
            throw new \LogicException(sprintf(
                'Rule 359.3.f.1: effect "%s" neither Moves nor Creates, so "here" names nothing for it.',
                $this->effect->label(),
            ));
        }

        // 440.2.b — les deux destinations sont EXCLUSIVES : « ici » est une lecture silencieuse,
        // « n'importe où » est une question, et un pas qui porterait les deux poserait une question
        // dont la réponse serait déjà écrite.
        if ($this->choosesLocation && $this->derivesLocationFromSource) {
            throw new \LogicException(sprintf(
                'Rule 440.2.b: effect "%s" cannot both derive its Location and ask for it.',
                $this->effect->label(),
            ));
        }

        // 425 / 420.3 / 124 — un pas qui désigne dans un lot fait l'un des DEUX gestes mesurés au
        // corpus, et il porte les termes de celui-là. Un troisième verbe serait un pas qui ment sur
        // ce qu'il fait ({@see PoolSelection}).
        if ($this->fromPool !== null
            && !($this->effect === ExecutableEffect::Play && $this->play !== null)
            && !($this->effect === ExecutableEffect::PlaceInZone && $this->placement !== null)
            // 414.1 — « *Draw one* » (`Called Shot`, task-167) : piocher une carte DÉSIGNÉE du lot.
            && $this->effect !== ExecutableEffect::Draw
        ) {
            throw new \LogicException(sprintf(
                'Rule 437.1: effect "%s" cannot take a card out of a looked-at pool.',
                $this->effect->label(),
            ));
        }

        if ($this->boundToStep !== null && $this->boundToStep < 0) {
            throw new \LogicException(sprintf(
                'Rule 359.3.e.14: effect "%s" is linked to step %d, which is not a rank.',
                $this->effect->label(),
                $this->boundToStep,
            ));
        }

        // 425.1.a.2 — la SIXIÈME façon de nommer l'objet, et la seule qui n'en nomme aucun : la
        // carte révélée n'a quitté aucune zone, donc « elle » se relit au dessus du Main Deck
        // ({@see CardPlacement} `#deux-facons-de-nommer-la-carte`). Elle n'entre pas dans `$named`
        // — ce n'est ni une cible, ni une liaison, ni une source —, et c'est pourquoi le compte
        // attendu vaut zéro dans ce seul cas. `Draw` et `Recycle` y échappent autrement, en ne
        // ciblant pas du tout (`ExecutableEffect::needsTarget()`).
        // 425 / 437.1 — la SEPTIÈME, et elle n'en nomme aucun non plus : la carte d'un lot se
        // DÉSIGNE en pleine résolution (task-136), donc elle n'est ni une cible de l'étape 2
        // (355.5), ni une liaison, ni une source. La question se pose à ce rang, et la réponse
        // l'y écrit ({@see PoolSelection} `#le-lot-est-un-prefixe`).
        // 412.1 / 355.10.e — la HUITIÈME : chaque siège désigne en résolution (task-154), donc rien
        // n'est nommé à la compilation (`#chaque-siege-designe`).
        // 420.3 / 428.3 (task-170) — la NEUVIÈME : chaque carte que la source a bannie, relue en
        // résolution ({@see \App\Plugin\Riftbound\Game\Play\LimitedPlay} `#chaque-carte-bannie-avec`).
        $expected = $this->fromPool !== null
            || ($this->placement !== null && $this->placement->fromTopOfMainDeck)
            || $this->eachSeatDesignates !== null
            || $this->play?->eachBanishedWithTheSource === true
            // 428.3 (task-186) — la DIXIÈME, la même population rangée au Trash ({@see CardPlacement}
            // `#bannies-avec-moi`).
            || $this->placement?->eachBanishedWithTheSource === true
            ? 0
            : 1;

        if ($this->effect->needsTarget() && $named !== $expected) {
            throw new \LogicException(sprintf(
                'Rule %s: effect "%s" acts on a target, so it needs exactly one of an instance, a '
                . 'requirement or a link, and %d were given.',
                $this->effect->rule(),
                $this->effect->label(),
                $named,
            ));
        }

        // 425.3.a — l'EXCEPTION, et elle est de règle : un `discard` ne cible pas (355.9), et
        // « *they discard that card* » nomme quand même l'objet — celui qu'un pas antérieur a
        // désigné (355.15). C'est une LIAISON et jamais une cible, donc elle n'ouvre aucune
        // question de la 355.8 ({@see EffectStep} `#designee-ou-choisie`).
        // 417 (task-154) — et le recyclage de la même carte (« *recycle that card* », `Sabotage`) :
        // l'autre Game Action que la 425.3.a laisse faire à la carte désignée.
        $namesAnAntecedent = $this->effect instanceof ExecutableEffect
            && ($this->effect->choosesFromHand() || $this->effect === ExecutableEffect::Recycle)
            && $named === 1
            && $this->boundToStep !== null;
        // 417.1 / 355.9.a (task-156) — un recyclage qui DÉSIGNE (« *recycle one of your runes* ») :
        // une vraie cible de la 355.9.a, portée par sa contrainte.
        $namesAnAntecedent = $namesAnAntecedent
            || ($this->effect === ExecutableEffect::Recycle && $named === 1 && $this->requirement !== null)
            // 417.1.b / 355.10.d (task-210) — « *recycle all your runes* » : un ENSEMBLE décrit, rien de désigné.
            || ($this->effect === ExecutableEffect::Recycle && $named === 1 && $this->eachRequirement !== null)
            // 417.1.a / 355.10.d (task-213) — « *recycle me* » : la source, aucune question (`EffectExecutor`
            // `#recycler-la-source`).
            || ($this->effect === ExecutableEffect::Recycle && $named === 1 && $this->onSource);

        if (!$this->effect->needsTarget() && $named !== 0 && !$namesAnAntecedent) {
            throw new \LogicException(sprintf(
                'Rule %s: effect "%s" takes no target, yet one was given.',
                $this->effect->rule(),
                $this->effect->label(),
            ));
        }

        // 359.3.f.4 — un montant DÉRIVÉ satisfait l'exigence : le nombre existe, il se lit à
        // l'exécution au lieu d'être imprimé (`#le-montant-derive`).
        if ($this->needsAmount() && $this->amount === null && $this->derivedAmount === null) {
            throw new \LogicException(sprintf(
                'Rule %s: effect "%s" needs an amount and none was given.',
                $this->effect->rule(),
                $this->effect->label(),
            ));
        }

        if ($this->amount !== null && !$this->effect->takesAmount()) {
            throw new \LogicException(sprintf(
                'Rule %s: effect "%s" takes no amount, yet %d was given.',
                $this->effect->rule(),
                $this->effect->label(),
                $this->amount,
            ));
        }

        if ($this->amount !== null && $this->amount < 0) {
            throw new \LogicException(sprintf(
                'Rule %s: effect "%s" was given a negative amount (%d).',
                $this->effect->rule(),
                $this->effect->label(),
                $this->amount,
            ));
        }

        // 430.1 — voir `#resource` : le SEUL effet qui porte ces deux champs, et il les porte
        // toujours (son handler ne sait pas créditer une ressource qu'on ne lui a pas dite).
        $isAddResource = $this->effect === ExecutableEffect::AddResource;

        if ($isAddResource && $this->resource === null) {
            throw new \LogicException(sprintf(
                'Rule %s: effect "%s" credits a resource and none was given.',
                $this->effect->rule(),
                $this->effect->label(),
            ));
        }

        if (!$isAddResource && ($this->resource !== null || $this->domain !== null)) {
            throw new \LogicException(sprintf(
                'Rule %s: effect "%s" does not credit a resource, yet one was given.',
                $this->effect->rule(),
                $this->effect->label(),
            ));
        }

        // 440.3 — voir `#token` : le SEUL effet qui décrive l'objet qu'il produit, et il le décrit
        // toujours (son handler ne sait pas créer un objet dont personne ne lui a dit la nature).
        $isCreate = $this->effect === ExecutableEffect::CreateObject;

        if ($isCreate && $this->token === null) {
            throw new \LogicException(sprintf(
                'Rule %s: effect "%s" creates a Game Object and none was described.',
                $this->effect->rule(),
                $this->effect->label(),
            ));
        }

        // 439.1 (task-179) — Replace CRÉE aussi un jeton, à la place d'un objet ; son pas sans jeton
        // est le Swap Back (`ExecutableEffect` `#replace`).
        if (!$isCreate && $this->token !== null && $this->effect !== ExecutableEffect::Replace) {
            throw new \LogicException(sprintf(
                'Rule %s: effect "%s" creates nothing, yet a token was described.',
                $this->effect->rule(),
                $this->effect->label(),
            ));
        }
    }
}
