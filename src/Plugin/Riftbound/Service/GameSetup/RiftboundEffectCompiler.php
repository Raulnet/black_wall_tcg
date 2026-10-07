<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Ast\Grammar\TriggerSubject;
use App\Plugin\Riftbound\Game\Action\AddAbility;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Chain\AbilitySection;
use App\Plugin\Riftbound\Game\Cleanup\UnitMight;
use App\Plugin\Riftbound\Game\Damage\DamagePrevention;
use App\Plugin\Riftbound\Game\DeclaredTokenCharacteristics;
use App\Plugin\Riftbound\Game\Delayed\DelayedQuantifier;
use App\Plugin\Riftbound\Game\Delayed\DelayedWindow;
use App\Plugin\Riftbound\Game\Effect\ActivatedTriggersInstruction;
use App\Plugin\Riftbound\Game\Effect\CardPlacement;
use App\Plugin\Riftbound\Game\Effect\CompiledEffect;
use App\Plugin\Riftbound\Game\Effect\Condition\AdditionalCostWasPaid;
use App\Plugin\Riftbound\Game\Effect\Condition\AllOf;
use App\Plugin\Riftbound\Game\Effect\Condition\AnyOf;
use App\Plugin\Riftbound\Game\Effect\Condition\AtTheBoundLocation;
use App\Plugin\Riftbound\Game\Effect\Condition\BanishedWithTheSource;
use App\Plugin\Riftbound\Game\Effect\Condition\BoardPopulation;
use App\Plugin\Riftbound\Game\Effect\Condition\BoardPredicate;
use App\Plugin\Riftbound\Game\Effect\Condition\BoundObjectHasLethalDamage;
use App\Plugin\Riftbound\Game\Effect\Condition\BoundObjectIsEquipped;
use App\Plugin\Riftbound\Game\Effect\Condition\BoundObjectMatches;
use App\Plugin\Riftbound\Game\Effect\Condition\ChampionZoneIsEmpty;
use App\Plugin\Riftbound\Game\Effect\Condition\CountComparison;
use App\Plugin\Riftbound\Game\Effect\Condition\EventLocatedPredicate;
use App\Plugin\Riftbound\Game\Effect\Condition\LimitedPlayWasMade;
use App\Plugin\Riftbound\Game\Effect\Condition\OpponentIsNearVictory;
use App\Plugin\Riftbound\Game\Effect\Condition\SubjectHasState;
use App\Plugin\Riftbound\Game\Effect\Condition\UnitExists;
use App\Plugin\Riftbound\Game\Effect\Condition\UnitIsAlone;
use App\Plugin\Riftbound\Game\Effect\ConditionalInstruction;
use App\Plugin\Riftbound\Game\Effect\CopyInstruction;
use App\Plugin\Riftbound\Game\Effect\CostGatedInstruction;
use App\Plugin\Riftbound\Game\Effect\CreatedToken;
use App\Plugin\Riftbound\Game\Effect\DelayedInstruction;
use App\Plugin\Riftbound\Game\Effect\DerivedAmount;
use App\Plugin\Riftbound\Game\Effect\DerivedStat;
use App\Plugin\Riftbound\Game\Effect\DesignationInstruction;
use App\Plugin\Riftbound\Game\Effect\EachSeatMayInstruction;
use App\Plugin\Riftbound\Game\Effect\EffectAddress;
use App\Plugin\Riftbound\Game\Effect\EffectStep;
use App\Plugin\Riftbound\Game\Effect\ExecutableEffect;
use App\Plugin\Riftbound\Game\Effect\ForEachInstruction;
use App\Plugin\Riftbound\Game\Effect\GainTagInstruction;
use App\Plugin\Riftbound\Game\Effect\ModeQuestion;
use App\Plugin\Riftbound\Game\Effect\ModifierInstruction;
use App\Plugin\Riftbound\Game\Effect\NewChoicesInstruction;
use App\Plugin\Riftbound\Game\Effect\PlacementDestination;
use App\Plugin\Riftbound\Game\Effect\PlayerRestrictionInstruction;
use App\Plugin\Riftbound\Game\Effect\PoolRest;
use App\Plugin\Riftbound\Game\Effect\PoolSelection;
use App\Plugin\Riftbound\Game\Effect\ReflexiveTriggerInstruction;
use App\Plugin\Riftbound\Game\Effect\ShortfallInstruction;
use App\Plugin\Riftbound\Game\Effect\StepBinding;
use App\Plugin\Riftbound\Game\Layers\AdditionalCostKeyword;
use App\Plugin\Riftbound\Game\Layers\EffectDuration;
use App\Plugin\Riftbound\Game\Layers\EffectLayer;
use App\Plugin\Riftbound\Game\Layers\GrantableKeyword;
use App\Plugin\Riftbound\Game\Layers\GrantableKeywords;
use App\Plugin\Riftbound\Game\Layers\MightKeyword;
use App\Plugin\Riftbound\Game\Layers\ModifierOperation;
use App\Plugin\Riftbound\Game\Layers\MoveKeyword;
use App\Plugin\Riftbound\Game\Layers\PlayKeyword;
use App\Plugin\Riftbound\Game\Layers\PrintedCharacteristics;
use App\Plugin\Riftbound\Game\Layers\PrintedOnlyKeyword;
use App\Plugin\Riftbound\Game\Layers\RestrictedPermission;
use App\Plugin\Riftbound\Game\Layers\TextCopies;
use App\Plugin\Riftbound\Game\Layers\TriggeredKeyword;
use App\Plugin\Riftbound\Game\Phase;
use App\Plugin\Riftbound\Game\Play\ActivationCost;
use App\Plugin\Riftbound\Game\Play\ActivationCosts;
use App\Plugin\Riftbound\Game\Play\ActivationDiscard;
use App\Plugin\Riftbound\Game\Play\ActivationDiscount;
use App\Plugin\Riftbound\Game\Play\ActivationExhaust;
use App\Plugin\Riftbound\Game\Play\ActivationKill;
use App\Plugin\Riftbound\Game\Play\ActivationRecycle;
use App\Plugin\Riftbound\Game\Play\ActivationRestriction;
use App\Plugin\Riftbound\Game\Play\AdditionalCost;
use App\Plugin\Riftbound\Game\Play\AmbushPermission;
use App\Plugin\Riftbound\Game\Play\BaseCostWaiver;
use App\Plugin\Riftbound\Game\Play\CardAdditionalCost;
use App\Plugin\Riftbound\Game\Play\CardCost;
use App\Plugin\Riftbound\Game\Play\LimitedPlay;
use App\Plugin\Riftbound\Game\Play\LimitedPlayCost;
use App\Plugin\Riftbound\Game\Play\MightBound;
use App\Plugin\Riftbound\Game\Play\PlayLocation;
use App\Plugin\Riftbound\Game\Play\PurposeClause;
use App\Plugin\Riftbound\Game\Play\ResourcePurpose;
use App\Plugin\Riftbound\Game\Play\TargetController;
use App\Plugin\Riftbound\Game\Play\TargetCostBound;
use App\Plugin\Riftbound\Game\Play\TargetExclusion;
use App\Plugin\Riftbound\Game\Play\TargetPlayerRole;
use App\Plugin\Riftbound\Game\Play\TargetRequirement;
use App\Plugin\Riftbound\Game\Play\TargetState;
use App\Plugin\Riftbound\Game\Play\TargetTag;
use App\Plugin\Riftbound\Game\Play\TargetZone;
use App\Plugin\Riftbound\Game\PlayerRestriction;
use App\Plugin\Riftbound\Game\Trigger\EventProducer;
use App\Plugin\Riftbound\Game\Trigger\EventQualifier;
use App\Plugin\Riftbound\Game\Trigger\GameEvent;
use App\Plugin\Riftbound\Game\Trigger\SubjectCondition;
use App\Plugin\Riftbound\Game\Trigger\TriggerDesignation;
use App\Plugin\Riftbound\Game\Trigger\TriggerOrigin;
use App\Plugin\Riftbound\Game\Trigger\UnemittedEvent;
use App\Plugin\Riftbound\Game\ZoneId;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundCardAstReader;

/**
 * **L'artefact CardAst d'une carte → ce que le moteur exécutera en résolvant** (340.1, 359.3.d).
 *
 * La frontière entre le corpus et le moteur, exactement là où `RiftboundPlayableCards` tient déjà
 * celle du coût : `Game/` est une fonction pure d'un plateau et ne lit aucun corpus, donc c'est ici
 * que l'arbre compilé devient un `CompiledEffect` que `EffectExecutor` sait dérouler.
 *
 * C'est la décision d'architecture de la task-04, tranchée le 2026-08-12 : **le CardAst est la
 * source unique**, le PHP est le dictionnaire d'exécution — un handler par `effectId`, jamais un
 * par carte, et aucun texte de carte n'est jamais relu à runtime.
 *
 * <a id="tout-ou-rien"></a>
 * ## Compiler, c'est refuser
 *
 * L'essentiel de cette classe n'est pas ce qu'elle construit mais ce qu'elle **rejette**. La 340.1
 * demande d'exécuter les effets « *in their entirety* » : une carte à moitié comprise doit être
 * injouable, pas jouable et à moitié résolue. Chaque refus est donc nommé
 * (`EffectCompilationRefusal`) et compté (`riftbound:effects:coverage`), la contrepartie runtime de
 * la discipline `SILENT_DISCARD` du pipeline hors ligne.
 *
 * La règle qui gouverne tout le reste : **un champ non représenté doit être nul**. Un nœud `action`
 * du CardAst porte onze champs que `EffectStep` ne porte pas ; si l'un d'eux est renseigné, la
 * carte est refusée. Sans ce garde-fou, « channel 1 rune **exhausted** » (`Mobilize`) channelerait
 * une rune prête en prétendant avoir suivi la carte — le défaut exact que le refus rend impossible.
 *
 * <a id="permissifs"></a>
 * ## Les mots-clefs ignorés, et pourquoi ce n'est pas « ceux marqués Permissive »
 *
 * Quatre mots-clefs sont ignorés plutôt que de rendre la carte injouable, et le critère n'est pas
 * l'étiquette du règlement mais une garantie qu'il donne : **le mot-clef n'ajoute que des façons ou
 * des moments de jouer la carte, et n'ajoute rien à sa résolution.** Ne pas l'implémenter retire
 * donc des coups légaux, sans jamais rendre une résolution fausse.
 *
 * | Mot-clef | La garantie, mot pour mot |
 * |---|---|
 * | `action` (806.1) | Permissive — « *can be played during showdowns on any player's turn* » |
 * | `reaction` (813.1) | Permissive — 813.3 : « *does not alter the function of any instruction… It is **only** Permission* » |
 * | `hidden` (811) | 811.3 : « *Instead of being hidden, a card with Hidden may be played for its cost as normal, at its normal timing with no restrictions on targeting.* » |
 * | `unique` (825) | 825.4 : « *Cards with Unique have no additional effects during gameplay.* » |
 *
 * <a id="unique-est-une-contrainte-de-deck"></a>
 * **`unique` (task-169) n'est pas une permission non plus, et la 825 le range ici par une garantie
 * plus forte encore** : la 825.3 en fait une restriction de CONSTRUCTION (« *A deck can contain only
 * one card of a given name* », 825.3.a), et la 825.4 dit qu'il n'ajoute RIEN en partie. Ce qui le
 * lit n'est pas le moteur mais la validation d'une liste (`RiftboundDeckLegality`), qui le tient déjà.
 * La 825.5 — « *whether or not a Card has Unique … may be checked or referenced by other Game
 * Effects* » — n'a aucun lecteur : aucune carte du corpus ne le nomme dans un filtre.
 *
 * **`hidden` n'est pas qualifié de Permissive par le règlement**, et il est quand même ici : la
 * 811.3 donne la même garantie sous une autre forme. Ce qui manque est l'action discrétionnaire
 * **Hide** (811.1.c) et le chemin « joué depuis face cachée » (811.1.d), pas la carte — décision
 * Raulnet du 2026-08-13, écartée nommément dans `.agent/roadmap.md`.
 *
 * **`quick_draw` (819.1) est le contre-exemple qui fixe le critère.** Il est *lui aussi* marqué
 * Permissive, et il n'a rien à faire dans cette liste : la 819.1 en fait également un **Triggered
 * Ability keyword**, donc il ajoute quelque chose à ce qui se passe. « Marqué Permissive » aurait
 * été le mauvais critère ; « n'ajoute rien à la résolution » est le bon.
 *
 * De même `legion` (812.1) est un **Dependent Keyword** — « *If you have played another card this
 * turn, this card gains [Text]* » — donc il conditionne une capacité et ne permet rien.
 *
 * <a id="appliques"></a>
 * ## Les mots-clefs APPLIQUÉS, et pourquoi ce n'est surtout pas la même liste
 *
 * Depuis la task-23 (tranche 1, 2026-08-25), `[Assault X]` (807) et `[Shield X]` (814) ne refusent
 * plus une carte. **Ils ne sont pas entrés dans `IGNORED_KEYWORDS`**, et la distinction est tout
 * ce qui rend la décision sûre :
 *
 * | | ce qui la justifie | ce que ça coûte si on se trompe |
 * |---|---|---|
 * | `IGNORED_KEYWORDS` | le mot-clef n'ajoute **rien à la résolution** (`#permissifs`) | des coups légaux en moins, jamais une résolution fausse |
 * | `MightKeyword` | le mot-clef est **appliqué** par le `LayersResolver` (`#assault-et-shield`) | rien — c'est le moteur qui le porte |
 *
 * Assault et Shield changent une caractéristique, donc la 142.4.b, donc **qui meurt**. Les ranger
 * dans la liste des ignorés aurait fait entrer cinquante cartes du corpus en promettant un
 * mot-clef que rien n'appliquerait — le mensonge exact que `#tout-ou-rien` refuse. Ce qui les
 * autorise ici n'est pas leur innocuité, c'est l'existence de leur lecteur.
 *
 * **La liste est donc `MightKeyword` et pas un littéral local** : la même énumération dit au
 * résolveur ce qu'il applique et au compilateur ce qu'il laisse passer, donc les deux ne peuvent
 * pas diverger d'un caractère (`MightKeyword` `#pourquoi-un-enum`).
 *
 * **La tranche 4 a ouvert la seconde moitié de la même phrase** : un `grant_keyword` — un nœud
 * `modifier` qui **accorde** `[Assault 2]` — compile désormais, parce que la couche Ability de la
 * 477.2 est écrite et que le résolveur somme l'accordé à l'imprimé (807.2). Le mot-clef accordé est
 * borné par la **même** énumération que l'imprimé (`abilityModifier()` `#grant-keyword`), donc les
 * deux moitiés ne peuvent pas diverger : ce qu'on peut imprimer est ce qu'on peut accorder.
 *
 * Une borne que ça ne franchit toujours pas : le refus `:valued` reste entier pour tout autre
 * mot-clef paramétré (`[Accelerate 2]`, `[Empower 1]`), imprimé comme accordé — une valeur que rien
 * n'applique dit quelque chose que personne ne fait.
 */
final readonly class RiftboundEffectCompiler
{
    /**
     * 813 — le mot-clef qui décide de ce qu'un état Closed autorise (`isReaction()`).
     *
     * Nommé plutôt que répété : il est à la fois **ignoré** par la compilation (813.3 : « *It is
     * only Permission* », donc rien à exécuter) et **lu** par le Process of Play (813.1.c.1, donc
     * tout ce qui décide du timing). Les deux lectures portent sur la même chaîne, et deux
     * littéraux finiraient par diverger d'une lettre.
     */
    public const REACTION_KEYWORD = 'reaction';

    /**
     * 729 — la ressource du JOUEUR qu'un coût d'activation sait nommer, à côté de l'Energy et du
     * Power de la 163 (`ActivationCosts` `#lxp-nest-pas-un-cout-de-soi`).
     */
    private const XP = 'xp';

    /**
     * 416.3 — le `kind` d'un coût de recyclage dans l'artefact. Nommé plutôt que littéral parce
     * qu'il est lu à un endroit et écrit à un autre ({@see self::activationRecycleCost()}).
     */
    private const RECYCLE_COST = 'recycle';

    /**
     * 422 — le `kind` d'un coût de DÉFAUSSE dans l'artefact, le jumeau du précédent à la zone près
     * ({@see self::activationDiscardCost()}). Nommé pour la même raison : lu ici, écrit là-bas.
     */
    private const DISCARD_COST = 'discard';

    /**
     * 806 / 308.1.a — le mot-clef qui décide de ce qu'un **Showdown State** autorise (`isAction()`).
     *
     * Le pendant exact de `REACTION_KEYWORD` et lu de la même façon, pour la même raison : la 813.3
     * fait des deux des permissions pures, donc rien à compiler et tout à demander. La 308.1.a les
     * nomme ensemble — « *Only cards and abilities with the Action or Reaction keywords can be
     * played or activated in a Showdown State* » — et la 813.1 fait de `[Reaction]` un `[Action]`
     * **plus** le droit de jouer en Closed State, ce qui est pourquoi une Reaction est jouable dans
     * un Showdown sans porter `[Action]`.
     */
    public const ACTION_KEYWORD = 'action';

    /**
     * Voir `#permissifs`. Quatre valeurs, chacune avec la règle qui la justifie, et le critère écrit
     * à côté pour qu'une quatrième ne s'ajoute pas par ressemblance.
     */
    private const IGNORED_KEYWORDS = [self::ACTION_KEYWORD, self::REACTION_KEYWORD, 'hidden', 'unique'];

    /**
     * 383 — « l'événement est-il arrivé au **contrôleur** de la capacité ? ». Le rôle de la grande
     * majorité des déclenchements exécutables du corpus.
     */
    public const CONTROLLER_ROLE = 'controller';

    /**
     * 383 — « l'événement est-il arrivé à **moi** ? », le rôle qu'un Deathknell écrit.
     *
     * <a id="role-self"></a>
     * **Accepté seulement accolé à `subject.object: self`**, et ce n'est pas une prudence de style :
     * c'est la seule combinaison où `self` et `controller` disent la même chose, donc la seule que
     * le détecteur puisse comparer sans une seconde façon de comparer. La 808.1.c le dit dans sa
     * propre grammaire — « *It is functionally short for "**When I** die, [Effect]"* » —, et le
     * `subject: self` que le schéma 2.150 pose à côté est la moitié qui rend la chose vérifiable :
     * `TriggerListener::requiresTheSource()` exige alors que l'objet du fait soit CETTE source.
     *
     * Les deux autres formes du corpus restent refusées et comptées (`role:self`) : `self` avec un
     * sujet `any/here` (3 capacités) demanderait de comparer une **localité** à un rôle, et `self`
     * avec un sujet `unrecorded` (4) est un trou de grammaire avant d'être une limite de moteur.
     */
    public const SELF_ROLE = 'self';

    /**
     * 740.1.a — « l'événement est-il arrivé à l'**adversaire** ? », le miroir de `controller`.
     *
     * <a id="role-opponent"></a>
     * Il entre avec la task-80 parce qu'il coûte exactement ce que `controller` coûte : une
     * comparaison de sièges, inversée ({@see TriggerListener::seatMatches()}). En Duel il n'y a
     * qu'un adversaire, donc « *quand un adversaire joue une carte* » est « le siège du fait n'est
     * pas le mien » — la même phrase que la 740.1.a fait lire relativement à la source. Un Mode à
     * équipes le rendrait faux, et c'est la raison pour laquelle `self_or_teammate`, `any_player`
     * et `each_player` restent refusés par leur nom : eux demandent de savoir QUI est allié.
     *
     * Mesuré : **6 nœuds sur 4 cartes** le portent.
     */
    public const OPPONENT_ROLE = 'opponent';

    /**
     * 383.4.a — **aucun rôle du tout : l'acteur EST l'objet dont parle le sujet.**
     *
     * <a id="role-none"></a>
     * ## Pourquoi l'absence est une réponse et non un trou
     *
     * « *When a friendly unit dies* » ne nomme aucun joueur : ce qui déclenche est un **objet**, et
     * « friendly » se lit sur lui relativement à la source (740.1.a), pas sur le siège dont
     * l'action a produit le fait. La grammaire l'écrit en posant dans `reference` une
     * `TargetPhrase` qui **redit le sujet** (`bindingId: trigger_subject`, le même
     * `SelectorFilterNode`) au lieu d'un `role`, et le compilateur refusait l'ensemble sous
     * `role:none`.
     *
     * **La redondance est CONTRÔLÉE et jamais supposée** ({@see subject()} `#reference-redit-le-sujet`) :
     * 25 des 26 nœuds du corpus portent une référence dont le filtre est celui du sujet au
     * caractère près ; le 26e (`unl-214-219`) diffère et reste refusé plus profond, sur son sujet
     * `unrecorded`. Aplatir sans vérifier jetterait une restriction en silence — le défaut exact
     * que `#role-niche` décrit pour l'autre forme.
     *
     * **Ce que `none` change au détecteur** : il ne compare AUCUN siège
     * ({@see TriggerListener::seatMatches()}). « *When a unit moves from here* » part pour une
     * unité adverse comme pour la sienne — la question « qui » n'a pas de réponse en siège, elle en
     * a une en objet, et c'est le filtre du sujet qui la porte.
     */
    public const NONE_ROLE = 'none';

    /**
     * Les rôles que le détecteur sait comparer — la liste que `RiftboundTriggerDetector::matches()`
     * consulte, plutôt qu'une valeur en dur qui divergerait de celle-ci.
     *
     * **`none` y est nommément et jamais par un `default`** : un rôle inconnu doit continuer de
     * faire refuser la carte par son nom (`self_or_teammate`, `any_player`, `each_player`,
     * `target_binding`), et un `default` qui l'attraperait ferait entrer en silence tout ce que la
     * grammaire inventerait demain.
     */
    /**
     * 383.4 — **le fait est arrivé à N'IMPORTE QUEL siège**, et rien n'est comparé.
     *
     * <a id="role-any-player"></a>
     * « *When **a player** plays a spell, they may …* » (`Abandoned Hall`, `Star Spring`,
     * `The Dreaming Tree`, `Valley of Idols` — quatre Battlefields) : la capacité part que le fait
     * vienne de son contrôleur ou d'en face, ce qui est **gratuit** au détecteur — c'est `none`
     * sans comparaison, la même réponse pour une autre raison.
     *
     * **Ce qui ne l'était pas est la SUITE**, et c'est pourquoi il a attendu le schéma 1.52 : le
     * « *they* » qui suit est le siège du FAIT (411.1), que `PendingTrigger::$seatIndex` ne porte
     * pas — celui-là est le CONTRÔLEUR, dont la 383.3.d a besoin pour l'ordre. Ce siège voyage
     * désormais dans l'identité du fait ({@see \App\Plugin\Riftbound\Game\Trigger\EventIdentity}).
     *
     * **`self_or_teammate` et `each_player` restent dehors** : eux demandent de savoir QUI est
     * allié, ce qu'un Mode à équipes seul dirait, et un lot par siège que rien ne produit.
     */
    public const ANY_PLAYER_ROLE = 'any_player';

    /** `#toi-ou-un-allie` — « *you or an ally* », réduit à « *you* » en Duel. */
    private const SELF_OR_TEAMMATE_ROLE = 'self_or_teammate';

    public const MATCHABLE_ROLES = [
        self::CONTROLLER_ROLE,
        self::SELF_ROLE,
        self::OPPONENT_ROLE,
        self::NONE_ROLE,
        self::ANY_PLAYER_ROLE,
    ];

    /**
     * **Les faits dont l'OBJET est contrôlé par le siège du fait** — voir `#le-siege-redit`.
     *
     * La liste est FERMÉE et mesurée, parce que l'équivalence qu'elle affirme n'est pas générale :
     * une unité AMIE peut mourir de l'action d'un adversaire (`#le-sujet-est-un-objet`), donc
     * `permanent_killed` n'y est pas et n'y sera jamais.
     *
     * - `card_played` (419.4.a) — « *the act of playing the card has been completed* » : le siège
     *   qui a joué la carte en est le contrôleur (189, 411.1) ;
     * - `draw` (413.1) — « *a single card … into their hand* » : la carte entre dans la main du
     *   siège qui pioche (108.7).
     */
    private const SEAT_STATING_EVENTS = [
        GameEvent::CardPlayed,
        GameEvent::Draw,
    ];

    /**
     * Les LIEUX que le détecteur sait confronter — `TriggerSubject::LOCATION_*`, schéma 2.155.
     *
     * `any` (rien à confronter) et `here` (359.3.f.1) sont là depuis la task-04 ; `battlefield`
     * (141.1.a.1) et `other_battlefield` (740.1.a) entrent avec la task-71 parce que
     * `Boardgame::locationOf()` répond aux deux sans un champ de plus — c'est le même balayage que
     * le ciblage et les passives amies interrogent déjà (`#jamais-deux-listes`). Ce qui reste
     * dehors est `unrecorded`, qui n'est pas un lieu mais un aveu.
     */
    public const MATCHABLE_LOCATIONS = [
        TriggerSubject::LOCATION_ANY,
        TriggerSubject::LOCATION_HERE,
        TriggerSubject::LOCATION_BATTLEFIELD,
        TriggerSubject::LOCATION_OTHER_BATTLEFIELD,
        // 190.2.b / 740.1.a (task-160) — « *a battlefield you control* » (`Nine-Tailed Fox`) : le même
        // balayage, plus le contrôleur du Battlefield comparé à celui de la source.
        TriggerSubject::LOCATION_CONTROLLED_BATTLEFIELD,
    ];

    /**
     * **383.2.a — le seul `trigger.logic` que ce moteur sache lire** (`#or-nest-pas-une-logique`).
     *
     * Il n'y en a que deux au schéma, et le second (`and`) est refusé par son nom : voir
     * `assertEventLogic()` `#et-est-refuse` pour ce qu'un `and` accepté ferait dire à une liste.
     */
    private const TRIGGER_LOGIC_OR = 'or';

    /**
     * 383.1 — le seul genre de `filters[]` que ce moteur lise, et la seule portée qu'il honore.
     *
     * <a id="deux-noms-une-question"></a>
     * **La grammaire écrit la MÊME question sous deux clefs**, et c'est mesuré : `trigger.filters[]`
     * la nomme `ordinal_occurrence` avec `ordinal`/`this_turn`, `subject.restrictions[]` la nomme
     * `ordinal` avec `n`/`turn` (task-71, famille B). Les deux disent « *the [Nth] time … each
     * turn* », donc le compilateur les réconcilie en **un** rang plutôt que d'en porter deux —
     * `ven-044-166` est la carte qui porte les deux à la fois.
     */
    private const ORDINAL_OCCURRENCE = 'ordinal_occurrence';

    /** 383.4.a — le second genre de `trigger.filters[]` que ce moteur lise (`#matches-filter`). */
    private const MATCHES_FILTER = 'matches_filter';

    /**
     * 356.4.f.1 — le `conditionId` que la grammaire écrit pour « *if you paid the additional
     * cost* », lu par {@see AdditionalCostWasPaid} et par personne d'autre.
     */
    private const PAID_ADDITIONAL_COST = 'paid_additional_cost';

    /** `#la-seconde-designation` — la liaison fixe de la cible hissée d'un `then` (task-166). */
    private const BRANCH_DESIGNATION = 'gate_then_designation';

    /** Le seul `of.role` d'un `matches_filter` qui parle de ce qui a DÉCLENCHÉ (`#matches-filter`). */
    private const EVENT_PARAM_ROLE = 'event_param';

    /** 359.3.e.14 — le rôle d'une référence à l'objet qu'un pas ANTÉRIEUR a nommé. */
    private const TARGET_BINDING_ROLE = 'target_binding';

    /**
     * 383.4.a — la liaison que la grammaire pose sur le SUJET d'un déclencheur, et qui n'est le
     * choix d'aucun pas (`#lobjet-du-fait-est-lantecedent`).
     */
    private const TRIGGER_SUBJECT_BINDING = 'trigger_subject';

    /**
     * 383.4.a — les `eventParam` qui nomment l'OBJET du fait (`#deux-ecritures-un-antecedent`).
     *
     * `object` est la TROISIÈME écriture du même antécédent (task-151, ⚖️ n°2) : « *When you ready a
     * friendly unit, give **it** +1 [M]* » (`Pirate's Haven`, 415) — la grammaire nomme l'objet du
     * fait par sa fonction plutôt que par son type, et c'est le même objet que `card` et `unit`.
     */
    // `target` (task-157) — l'unité qui SUBIT les dégâts d'un `deal_damage` (417, `Imperial Decree`).
    private const EVENT_OBJECT_PARAMS = ['card', 'unit', 'object', 'target'];

    /** 411.1 — les `eventParam` qui nomment le SIÈGE du fait (`#le-siege-du-fait-accomplit-ce-pas`). */
    // `player` (task-155) — « *At the start of each player's first Beginning Phase, THAT PLAYER
    // channels 1 rune* » (`Obelisk of Power`, `The Arena's Greatest`) : le joueur dont la phase
    // commence, c'est-à-dire le siège du fait (315.2, 411.1).
    private const EVENT_SEAT_PARAMS = ['controller', 'chooser', 'player'];

    /** task-98 — le genre de restriction qui porte une CIRCONSTANCE DU FAIT (famille F de la 71). */
    private const EVENT_QUALIFIER_RESTRICTION = 'event_qualifier';

    /**
     * 446.1 — « *to a **different** battlefield* » : la seule condition nommée qu'une destination
     * de Move puisse porter sans rien ajouter à la liste, l'origine en étant déjà exclue
     * (`#trois-destinations-de-plus`).
     */
    private const DIFFERENT_LOCATION = 'is_different_location';

    /** 170.11.c — « *open* » : inoccupé et non contrôlé (`#un-battlefield-open`). */
    private const OPEN_BATTLEFIELD = 'is_open';

    /**
     * Les charges utiles d'événement qu'un `matches_filter` puisse nommer sans qu'`EmittedEvent`
     * ait à porter un champ de plus : l'objet du fait, sous les deux noms que la grammaire écrit.
     * Les 17 nœuds du corpus disent tous `card`.
     */
    private const FILTERABLE_EVENT_PARAMS = ['card', 'unit'];

    /** La portée du registre : un TOUR, qui se vide (383.1.b). `this_game` n'a pas de registre. */
    private const ORDINAL_SCOPE_TURN = 'this_turn';

    /** Le même mot sous la clef de la 71 — voir `#deux-noms-une-question`. */
    /** 419.1.a / 811 — la circonstance qui dit D'OÙ la carte jouée est partie ({@see TriggerOrigin}). */
    private const ORIGIN_RESTRICTION = 'origin';

    /** 740.2 — « *attacks or defends alone* », la circonstance lue sur l'unité désignée (task-145). */
    private const DESIGNATION_RESTRICTION = 'designation';

    /** 434 / 818.2.a (task-165) — la SEPTIÈME circonstance : l'autre objet du fait (`#lattache-a-moi`). */
    private const PARTICIPANT_RESTRICTION = 'participant';

    private const ORDINAL_RESTRICTION = 'ordinal';

    /** … et sa portée à lui, que la grammaire écrit `turn` et non `this_turn`. */
    private const ORDINAL_RESTRICTION_SCOPE_TURN = 'turn';

    /** 355.3 — la clef de `ChainItem::$choices` qui porte le rang du mode retenu. */
    public const MODE_CHOICE_KEY = 'mode:';

    /**
     * Le rang du nœud `choice` que ce moteur sait lire — **zéro**, c'est-à-dire la racine de
     * l'effet. Mesuré : 19 des 20 nœuds du corpus y sont, et le vingtième est refusé
     * (`choice:nested`, voir `#modes`).
     */
    public const ROOT_MODE_STEP = 0;

    /**
     * Le seul `determiner` qu'un sujet filtré puisse porter ici — les dix cas du corpus l'écrivent
     * tous (`#filtre`). Un `each` ou un `the` dirait autre chose de la quantité.
     */
    private const SUPPORTED_DETERMINER = 'a';

    /**
     * 355.15 / 414.5 — le déterminant qui désigne **l'objet dont on lit le texte**.
     *
     * C'est le seul que la 357.2 sache payer ici (`ActivationCost` `#self`) : une source paie avec
     * elle-même sans qu'on ait rien à lui demander.
     */
    private const SELF_DETERMINER = 'self';

    /** 150.2 / 818.1.a — le tag que porte un Equipment (`#attacher-deux-objets-decrits`). */
    private const EQUIPMENT_TAG = 'Equipment';

    /** 355.8 — la liaison au nom fixe du Top-Most désigné (`#attacher-deux-objets-decrits`, `#liaisons`). */
    private const TOP_MOST_BINDING = 'attach_top_most_1';

    /**
     * **355.10.d** — le déterminant qui décrit TOUS les objets satisfaisant un filtre, plutôt que
     * d'en faire désigner un.
     *
     * « *programmatically selected based on its characteristics rather than chosen* », borné par la
     * 355.10.d.1 aux objets « *for which no choice is ever possible* ». C'est le seul autre que
     * `requirement()` sache lire (`#each`), et il n'en ressort **pas** comme une cible.
     *
     * **`all` reste refusé PAR SON NOM, et ce n'est pas un oubli** : le corpus en écrit **3** face
     * aux **161** `each` (mesuré), et rien ne dit que la grammaire leur donne le même sens — un
     * `all` pourrait porter le « *all units at **a** battlefield* » de la 355.10.b, que
     * `#each-sans-zone` refuse précisément parce qu'il est ambigu. Les confondre sur leur
     * ressemblance appliquerait à trois cartes ce que personne n'a mesuré ; le jour où l'une d'elles
     * est refusée là-dessus, on lira son texte avant de l'ajouter.
     */
    private const EACH_DETERMINER = 'each';

    /**
     * **441.1.a** — l'identifiant que `namedConditions` donne au statut Empowered, et le seul que
     * `#restriction-lue` sache lire.
     *
     * Il vient du vocabulaire **fermé** de la grammaire (`KeywordAbilityResolver::
     * empoweredCondition()`), donc le nommer ici est une lecture et non une convention locale — le
     * même contrat que `REACTION_KEYWORD` ou `SELF_DETERMINER` juste au-dessus.
     */
    private const EMPOWERED_CONDITION = 'is_empowered';

    /**
     * 818.1 — le mot-clef qui pose l'attache, et le seul dont l'activation réveille la section 136.
     *
     * C'est le **seul** endroit de ce fichier qui lise `fromKeywordId` : partout ailleurs, une
     * capacité activée est jugée sur son coût et son effet (`#cout-standard`). Ici la question
     * n'est pas ce que la capacité fait mais ce qu'elle **rend actif** (136.2.b), et seul le
     * mot-clef le dit.
     */
    private const EQUIP_KEYWORD = 'equip';

    /**
     * 422.1.a / 422.5 — le seul `determiner` qu'une clause de défausse puisse porter ici.
     *
     * `exactly` et pas `a`, et c'est ce que le corpus écrit : « *Discard 1* » est un nombre exact
     * de cartes à désigner, là où « *a unit* » est une cible unique parmi plusieurs. Les deux mots
     * ne décrivent pas la même question — voir `assertPlainHandSelection()` `#defausse-nue`.
     */
    private const HAND_SELECTION_DETERMINER = 'exactly';

    /**
     * 430.1 — la classification que l'action Channel nomme elle-même (« *taking one or more
     * **Runes** from the top of a player's Rune Deck* »), et le seul mot qu'une clause de `channel`
     * ait le droit de redire (`#une-rune-nest-pas-une-cible`).
     */
    private const RUNE_TYPE = 'rune';

    /** 411.1 — « *its owner* » : le rôle qui nomme le PROPRIÉTAIRE d'un objet visé plus haut. */
    private const OWNER_OF_BINDING_ROLE = 'owner_of_binding';

    /** 411.1 / 303.2.a — « *each player* » : le seul rôle FIXE que le corpus écrive sur une action. */
    private const EACH_PLAYER_ROLE = 'each_player';

    /**
     * 411.1 / 462 (task-185) — « *each opponent* », « *the defender* » : les rôles d'un siège AUTRE que
     * le contrôleur qui accomplit une action (`EffectStep` `#les-adversaires-designent`). En Duel, le
     * Defender d'un Combat où la source attaque est l'adversaire du contrôleur (462, 464.2.c.2).
     */
    private const OPPONENT_SEAT_ROLES = ['all_opponents', 'opponent'];

    /** 390.5 (task-185) — la capacité liée qu'une génératrice inscrit (`#la-capacite-liee`). */
    private const INSCRIBED_KIND = 'inscribed';

    /** 383 — le seul opérateur de comparaison que les filtres du corpus emploient (`#filtre`). */
    private const SUPPORTED_OPERATOR = 'greater_than_or_equal';

    /** 436.1 — la seule zone qu'un `predict` puisse regarder, et la seule position (`#combien-de-cartes`). */
    private const PREDICT_ZONE = 'main_deck';
    private const PREDICT_POSITION = 'top';

    /** Le rôle qu'un `stat_ref` doit viser pour parler de **ce qui a déclenché** et pas d'autre chose. */
    private const FILTERED_OBJECT_ROLE = 'filtered_object';

    /**
     * 355.10.b — la seule `zoneId` qu'un nœud de cible puisse porter ici : « at a battlefield » est
     * une **restriction** sur l'unité visée, jamais un second objet à choisir.
     */
    private const BATTLEFIELD_ZONE = 'battlefield';

    /**
     * 359.3.f.1 — le `namedConditions` de **Location** qu'un nœud de cible puisse porter ici :
     * « *here* », c'est-à-dire « à la Location de la source » ({@see TargetRequirement} `#ici`).
     *
     * Mesuré sur les 1 180 artefacts : **92 nœuds `target` sur 90 cartes** le portent, contre 44
     * occurrences pour les dix-sept autres prédicats réunis.
     *
     * <a id="ici-nest-plus-seul"></a>
     * **Il n'est plus le seul depuis la task-76** : les deux ÉTATS binaires du plateau se lisent à
     * côté de lui ({@see TargetState}), parce que la 423.1.a et la 414.1 en font des champs
     * **stockés** qu'aucune couche ne recalcule — `is_exhausted` occupe 4 cartes, `is_stunned` 0 sur
     * ce lecteur. Les autres prédicats demandent chacun une lecture différente — `is_buffed` (704),
     * `is_token` (179), `is_attacker` (464.2.c) — et restent refusés **par leur nom**, ce que le
     * détail du refus dit un par un.
     */
    private const TARGET_HERE = 'is_at_my_battlefield';

    /** 427.3 — « *banished with me* » : la marque `banishedBy` de la source (`#bannies-avec-moi`). */
    private const BANISHED_WITH_ME = 'is_banished_with_me';

    /** 355.3 — « *one you've not chosen this turn* » (CardAst 2.163, `ModeQuestion` `#pas-deux-fois-par-tour`). */
    private const NOT_CHOSEN_THIS_TURN = 'not_chosen_this_turn';

    /** 415.1 / 355.9.a / 355.9.a.4 — « *something* » sur le Board (`#quelque-chose-dexhausted`). */
    private const BOARD_OBJECT_TYPES = ['unit', 'gear', 'rune', 'legend'];

    /**
     * 355.11 — le `namedConditions` de GROUPE qu'un nœud de cible puisse porter : « *at the same
     * location* », lu relativement à la PREMIÈRE désignation ({@see TargetRequirement}
     * `#le-quatorzieme`). Un seul occupant au corpus, `Bellows Breath`.
     */
    private const TARGET_SAME_LOCATION = 'is_at_same_location';

    /** 355.11 / 740 (task-181) — `TargetRequirement` `#le-meme-controleur-du-groupe`. */
    private const TARGET_SAME_CONTROLLER = 'is_same_controller';

    /** 433 — l'échange (`#echanger`). */
    private const SWAP_EFFECT = 'swap_values';

    /** 464.2.c.3 — « *in combat* », une dérivation et non un état ({@see TargetRequirement} `#en-combat`). */
    private const TARGET_IN_COMBAT = 'is_in_combat';

    /** 477.2.a (task-167) — « *give … my keywords* » (`#mes-mots-clefs`). */
    private const GRANT_KEYWORDS_OF = 'grant_keywords_of';

    /** 818.3 (task-167) — « *an equipped unit* » ({@see TargetRequirement} `#equipee`). */
    private const TARGET_EQUIPPED = 'is_equipped';

    /** 355.13 — le `determiner` d'une clause qui fait désigner de zéro à N objets (`#jusqu-a-n`). */
    private const UP_TO_DETERMINER = 'up_to';

    /** 355.13 — « *any number* », zéro compris et sans plafond (`#jusqu-a-n`, task-161). */
    private const ANY_DETERMINER = 'any';

    /** Les statistiques comparables : deux coûts **imprimés**, donc lisibles dans le corpus seul. */
    private const COMPARABLE_STATS = ['energy_cost', 'power_cost'];

    /**
     * Les champs d'un `SelectorFilterNode` que le sujet d'un déclenchement peut porter et que ce
     * moteur **évalue** (`#filtre`). Tout autre champ non vide fait refuser la carte.
     */
    private const EVALUATED_FILTER_FIELDS = [
        'cardTypeIds',
        'statComparisons',
        'controller',
        'namedConditions',
        'excludes',
        // 133.8.a / 187.1 (task-158) — « *non-Recruit* » (`TriggerListener` `#sans-ce-tag`).
        'lacksTags',
        // 150.2 (task-182) — « *another Dragon* » (`TriggerListener` `#avec-ce-tag`).
        'tags',
        // 185.1 (task-187) — « *a NON-TOKEN unit* » (`TriggerListener` `#sans-cet-etat`).
        'lacksNamedConditions',
    ];

    /**
     * 477.3.a — le seul attribut que ce résolveur sache modifier. Les deux autres que la règle
     * nomme (Energy Cost, Power Cost) et le `bonus_damage` de la 713 sont refusés par leur nom.
     */
    private const MIGHT_ATTRIBUTE = 'might';

    /**
     * **432 — l'identifiant du dictionnaire que ce compilateur lit SANS handler de Game Action**
     * (`#le-double`).
     */
    private const DOUBLE_EFFECT = 'double';

    /**
     * Les champs d'un nœud `action` qu'un DOUBLE ne porte pas (`#le-double`).
     *
     * C'est `UNREPRESENTED_FIELDS` moins les trois que `doubleStep()` CONSOMME — `target` (la
     * 355.8, lue par `modifierOn()`), `attribute` (la caractéristique doublée) et `amount`/
     * `duration` (432.1.a) —, la stance de `ARITHMETIC_UNREPRESENTED_FIELDS` : « ce champ n'a pas
     * de sens ici » et « ce champ est la question » sont deux choses opposées.
     */
    private const DOUBLE_UNREPRESENTED_FIELDS = [
        'source', 'fromZone', 'toZone', 'resource', 'domain', 'attributeB',
        'enterExhausted', 'ignoresCost', 'costReduction', 'attachTo',
    ];

    /**
     * 477.3.b — la forme sous laquelle le corpus écrit une **limitation** (« *to a min of 1* ») :
     * un `amount` de type `range` avec un `minimum`. Voir `modifierAmount()` `#limitation`.
     */
    private const LIMITED_AMOUNT = 'range';

    /**
     * Les champs d'un nœud `modifier` qu'aucune des deux couches écrites ne représente — la couche
     * Trait (477.1) et les autres façons dont la 477.2 altère une capacité (remplacer, accorder un
     * texte, accorder une permission).
     *
     * Ils sont contrôlés **après** la couche, donc la plupart ne parlent jamais : un `copySource`
     * vit sur un `layer: trait`, déjà refusé. Le contrôle est écrit quand même, pour la raison de
     * `#tout-ou-rien` — un nœud d'une couche écrite qui en porterait un serait une forme que la
     * grammaire a produite et que rien n'a lue.
     */
    private const MODIFIER_UNREPRESENTED_FIELDS = [
        'grantedCost', 'permissionId', 'grantedAbility',
        'copySource', 'copyScope', 'grantedAbilityPool', 'grantedTag', 'permissionFilter',
    ];

    /**
     * 477.3 — `grantedKeywordId` s'y ajoute pour la seule couche **Arithmetic**, qui n'accorde rien.
     *
     * La couche Ability, elle, le **lit** : c'est sa charge utile. Deux listes plutôt qu'une seule
     * plus un cas particulier, parce que « ce champ n'a pas de sens ici » et « ce champ est la
     * question » sont deux choses opposées.
     */
    private const ARITHMETIC_UNREPRESENTED_FIELDS = ['grantedKeywordId', ...self::MODIFIER_UNREPRESENTED_FIELDS];

    /**
     * Les champs d'un nœud `action` que `EffectStep` ne porte pas, et qui doivent donc être nuls
     * (`#tout-ou-rien`).
     *
     * `target` en fait partie **en plus** du contrôle par `needsTarget()` : un effet qui ne cible
     * pas peut quand même porter un filtre de cible dans l'artefact (le `channel` de `Mobilize`
     * vise « a rune »), et c'est une restriction que rien n'appliquerait.
     */
    private const UNREPRESENTED_FIELDS = [
        'target', 'source', 'fromZone', 'toZone', 'resource', 'domain',
        'attribute', 'attributeB', 'enterExhausted', 'ignoresCost', 'costReduction',
        // 434 — le SECOND sélecteur d'un `attach` (`ExecutableEffect` `#deux-selecteurs`). Il est
        // listé ici pour la raison qui y met `target` : un effet qui n'attache pas peut porter ce
        // champ dans son artefact, et ce serait une restriction que rien n'appliquerait. Seul
        // `attach` le CONSOMME, par `targetField()`.
        'attachTo',
        // <a id="une-repartition"></a>
        // 417 — la RÉPARTITION d'un montant (`Alpha Strike` : « *deals damage equal to its Might
        // **split among** enemy units at battlefields* »). Elle est listée ici parce qu'elle n'était
        // lue NULLE PART : trois nœuds du corpus l'écrivent, et un `each` l'aurait appliquée en
        // ENTIER à chaque membre — c'est-à-dire bien PLUS que la carte, sans une erreur. Ce qui la
        // débloquerait est N questions de montant, qu'aucun arrêt ne porte (une suspension tient un
        // rang, jamais une distribution).
        'distribution',
    ];

    public function __construct(
        private RiftboundCardAstReader $ast,
        private AmbushPermission $ambush,
        // 740.2.a — le seul prédicat de plateau écrit à ce jour compte des **unités** à une
        // Location, et ce moteur n'a qu'une façon de savoir qu'un objet en est une
        // (`UnitIsAlone` `#un-aveu-qui-fait-agir`). Le compilateur le porte parce qu'un prédicat
        // est construit une fois par carte, comme une instruction — il n'en lit jamais rien.
        private UnitMight $might,
        // 187 — l'appariement d'un descripteur de token à la carte du corpus qui le DÉCRIT
        // (`RiftboundTokenIdentity` `#appariement`). Il est lu **à la compilation** et jamais à
        // l'exécution : le pas porte la chaîne résolue, donc `Game/` n'a aucun identifiant de carte
        // en dur (⚖️ n°1 de la task-55).
        private RiftboundTokenIdentity $tokens,
        // 355.9.a — la classification d'un objet du Board, pour la seule population que ce
        // compilateur decrive sans la cibler : une condition d'EXISTENCE ({@see UnitExists}
        // `#pourquoi-pas-la-vue`). Meme raison que `$might` juste au-dessus — un predicat est
        // construit une fois par carte, et le compilateur n'en lit jamais rien lui-meme.
        private PrintedCharacteristics $printed,
    ) {
    }

    /**
     * <a id="lartefact-par-une-porte"></a>
     * **L'artefact d'une carte, lu par UNE porte** (task-181) : le lecteur de corpus, puis la seule
     * réécriture qui demande la carte ENTIÈRE — « *Repeat this gear's play effect* »
     * (`#repeter-le-play-effect`). Toute lecture du compilateur passe par ici, pour qu'aucune ne
     * voie une autre carte que les autres.
     *
     * @return array<string, mixed>|null
     */
    private function artifact(string $cardId): ?array
    {
        $artifact = $this->ast->read($cardId);

        if ($artifact === null) {
            return null;
        }

        // 190.6.c (task-187) — la capacité d'un Battlefield qui nomme le joueur qui choisit est
        // contrôlée par lui ({@see ChooserControlsShape} `#le-joueur-qui-choisit-controle`). Le type
        // se lit sur la carte imprimée : la règle ne vaut que pour un lieu.
        $probe = new CardInstance($cardId . ':probe', $cardId, 0, 0, ZoneId::BattlefieldZone);

        if (in_array(self::BATTLEFIELD_ZONE, $this->printed->cardTypesOf($probe), true)) {
            $artifact = ChooserControlsShape::rewrite($artifact);
        }

        return self::withTheLinkedAbilityInscribed(self::withThePlayEffectRepeated($artifact));
    }

    /**
     * <a id="la-capacite-liee"></a>
     * **390.5 — une Delayed Linked Ability est INSCRITE par la capacité qui la génère, jamais écoutée
     * pour elle-même** (task-185, `Ashe, Focused`).
     *
     * ```
     * 390.5.     Delayed Linked Abilities are Linked Abilities that are generated by another Ability and
     *            reference that Ability or Game Objects it affects instead of a window of time.
     * 390.5.a.   If that Ability affects a Game Object, the Delayed Linked Ability's window will be as
     *            long as that Game Object is in an appropriate zone.
     * 390.5.c.1. If the Linked Ability causes the affected Game Objects to change zone to a non-board
     *            zone, the appropriate zone for the Delayed Linked Ability will be the zone the Game
     *            Object is moved to.
     * ```
     *
     * La grammaire écrit « *When they hold, return it to their hand* » comme une SECONDE capacité
     * déclenchée qui porte `linkedTo` (schéma 2.116) et cite les liaisons de la première. Elle devient
     * ici ce que la règle dit : un pas `delayed` APPENDU à la capacité génératrice — sa fenêtre est la
     * zone où celle-ci a mis l'objet (`DelayedWindow` `#tant-quelle-reste-bannie`), son fait est
     * accompli par le joueur que celle-ci a désigné (`DelayedInstruction` `#par-un-adversaire`) — et
     * la seconde capacité est rangée sous `inscribed` : elle n'écoute rien par elle-même. Une seule
     * forme est lue — l'objet BANNI par la génératrice, le fait d'un joueur qu'elle a désigné
     * adversaire, un sujet `any`, ni condition ni filtre ; toute autre garde sa capacité telle quelle,
     * et son refus.
     *
     * @param array<string, mixed> $artifact
     *
     * @return array<string, mixed>
     */
    private static function withTheLinkedAbilityInscribed(array $artifact): array
    {
        $abilities = is_array($artifact['abilities'] ?? null) ? $artifact['abilities'] : [];

        foreach ($abilities as $rank => $linked) {
            $object = is_array($linked) ? ($linked['linkedTo']['targetBindingId'] ?? null) : null;
            $trigger = is_array($linked) && is_array($linked['trigger'] ?? null) ? $linked['trigger'] : [];
            $player = $trigger['reference']['targetBindingId'] ?? null;

            if (!is_array($linked) || !is_string($object) || !is_string($player) || ($linked['kind'] ?? null) !== 'triggered'
                || ($linked['linkedTo']['role'] ?? null) !== self::TARGET_BINDING_ROLE
                || ($trigger['reference']['role'] ?? null) !== self::TARGET_BINDING_ROLE
                || count(is_array($trigger['events'] ?? null) ? $trigger['events'] : []) !== 1
                || ($trigger['subject']['object'] ?? null) !== 'any' || ($trigger['filters'] ?? []) !== []
                || ($linked['condition'] ?? null) !== null
            ) {
                continue;
            }

            foreach ($abilities as $host => $generating) {
                $steps = is_array($generating) && ($generating['effect']['kind'] ?? null) === 'sequence'
                    ? (is_array($generating['effect']['steps'] ?? null) ? $generating['effect']['steps'] : [])
                    : [];

                if ($host === $rank || ($generating['kind'] ?? null) !== 'triggered'
                    || !self::banishesTheBound($steps, $object) || !self::designatesAnOpponent($steps, $player)
                ) {
                    continue;
                }

                $artifact['abilities'][$host]['effect']['steps'][] = [
                    'kind' => 'delayed',
                    'filter' => null,
                    'boundTo' => null,
                    'scope' => DelayedWindow::WhileTargetBanished->value,
                    'quantifier' => DelayedQuantifier::First->value,
                    'eventId' => $trigger['events'][0],
                    'replacesEvent' => false,
                    'byOpponent' => true,
                    'appliedEffect' => $linked['effect'] ?? null,
                ];
                $artifact['abilities'][$rank] = ['kind' => self::INSCRIBED_KIND, 'by' => $host];

                break;
            }
        }

        return $artifact;
    }

    /**
     * 427 — un pas de la génératrice bannit-il l'objet de cette liaison ?
     *
     * @param array<mixed> $steps
     */
    private static function banishesTheBound(array $steps, string $binding): bool
    {
        foreach ($steps as $step) {
            if (is_array($step) && ($step['effectId'] ?? null) === ExecutableEffect::Banish->value
                && ($step['target']['reference']['role'] ?? null) === self::TARGET_BINDING_ROLE
                && ($step['target']['reference']['targetBindingId'] ?? null) === $binding
            ) {
                return true;
            }
        }

        return false;
    }

    /**
     * 355.9.a — un pas de la génératrice désigne-t-il, sous cette liaison, un ADVERSAIRE ?
     *
     * @param array<mixed> $steps
     */
    private static function designatesAnOpponent(array $steps, string $binding): bool
    {
        foreach ($steps as $step) {
            if (is_array($step) && ($step['kind'] ?? null) === 'choose'
                && ($step['target']['bindingId'] ?? null) === $binding
                && ($step['target']['playerRole'] ?? null) === TargetPlayerRole::Opponent->value
            ) {
                return true;
            }
        }

        return false;
    }

    /**
     * <a id="repeter-le-play-effect"></a>
     * **383.4.a — « *[Deathknell] Repeat this gear's play effect* »** (`Sprite Fountain`, task-181).
     *
     * ```
     * 383.4.a.   Play Effects are Triggered Abilities whose Condition includes the Permanent that has
     *            the Play Effect being played to the board.
     * 383.4.a.3. These Triggered Abilities can be referred to as Play Effects.
     * ```
     *
     * La grammaire écrit le renvoi `activate_triggers{eventId: card_played, of: self}` : il nomme une
     * AUTRE capacité de la même carte, sa Play Effect, et « *repeat* » en refait l'effet. Le renvoi
     * se résout donc ici, PAR LE RANG de la capacité nommée — son nœud d'effet devient celui de la
     * capacité qui la répète, sans recopier un jeton en dur. Ce n'est PAS l'activation de la
     * 383.4.g.1 (`#activer-les-conquer`) : la source est morte (808.1.d), sa Play Effect n'écoute plus
     * rien, et « *repeat* » ne fait vérifier aucune condition. Une Play Effect absente ou ambiguë
     * laisse le nœud intact, et son refus nommé (`activate_triggers:card_played`).
     *
     * @param array<string, mixed> $artifact
     *
     * @return array<string, mixed>
     */
    private static function withThePlayEffectRepeated(array $artifact): array
    {
        $abilities = is_array($artifact['abilities'] ?? null) ? $artifact['abilities'] : [];
        $playEffects = array_values(array_filter($abilities, static fn (mixed $ability): bool => is_array($ability)
            && ($ability['kind'] ?? null) === 'triggered'
            && ($ability['trigger']['events'] ?? null) === [GameEvent::CardPlayed->value]
            && ($ability['trigger']['subject']['object'] ?? null) === TriggerSubject::OBJECT_SELF));

        foreach ($abilities as $rank => $ability) {
            $effect = is_array($ability) ? ($ability['effect'] ?? null) : null;

            if (!is_array($effect) || ($effect['kind'] ?? null) !== 'activate_triggers'
                || ($effect['eventId'] ?? null) !== GameEvent::CardPlayed->value
                || ($effect['of']['reference']['role'] ?? null) !== self::SELF_ROLE
                || count($playEffects) !== 1
            ) {
                continue;
            }

            $artifact['abilities'][$rank]['effect'] = $playEffects[0]['effect'] ?? null;
        }

        return $artifact;
    }

    /**
     * @param array<string, mixed> $choices 355.15 — les choix DÉJÀ figés de l'item, quand il y en a
     *                                      un. Une compilation reste une fonction pure de
     *                                      (`cardId`, choix), donc elle se refait depuis un
     *                                      snapshot — c'est ce qui permet de ne rien stocker de
     *                                      l'effet lui-même ({@see ModeQuestion})
     */
    public function compile(string $cardId, array $choices = []): EffectCompilation
    {
        $artifact = $this->artifact($cardId);

        if ($artifact === null || !is_array($artifact['abilities'] ?? null)) {
            return EffectCompilation::refused(EffectCompilationRefusal::NoArtifact, $cardId);
        }

        // Une variable locale et jamais une propriété : ce service est `readonly` et
        // `retainedMode()` rappelle `flatten()` pour valider chaque mode, donc une compilation est
        // RÉENTRANTE — un état porté par l'instance ferait dire à la carte extérieure ce que sa
        // propre validation a trouvé.
        $mode = null;

        try {
            $compiled = $this->fromAbilities($artifact['abilities'], $choices, $mode);
            $effect = $compiled['effect'];

            // 390 — l'ADRESSE voyage avec l'effet pour qu'un pas `delayed` puisse en écrire la
            // recette ({@see EffectAddress} `#pourquoi`). `abilityIndex: null` dit « l'effet de la
            // CARTE », dont les pas sont la fusion des capacités : c'est le rang dans CETTE liste
            // que la recette retiendra, et `compile()` la reconstruit à l'identique.
            $addressed = $effect === null
                ? null
                : new CompiledEffect($effect->steps, new EffectAddress($cardId, choices: $choices));

            return EffectCompilation::executable($addressed, $compiled['inert'], mode: $mode);
        } catch (EffectNotCompilable $refusal) {
            return EffectCompilation::refused($refusal->refusal, $refusal->detail);
        }
    }

    /**
     * **Ce sur quoi UNE capacité de cette carte bloque la jouabilité de sa carte** — le verdict que
     * `compile()` aurait rendu si cette capacité avait été la seule.
     *
     * <a id="inspecter"></a>
     * ## Ce n'est PAS `compileAbility()`, et les confondre fausserait toute mesure
     *
     * `compileAbility()` répond « qu'exécute cette capacité quand son item résout » : elle ne
     * connaît donc que les deux genres qui posent un item (`triggered`, `activated`) et refuse tous
     * les autres sous `unsupported_ability`. Or un `keyword`, un `static` ou un `alternate_play_cost`
     * **passent** dans `compile()` sans rien refuser — mesuré au corpus : 1 074 des 1 869 capacités
     * ne sont ni déclenchées ni activées. Les compter refusées ferait dire au backlog des mécaniques
     * que presque toute carte bute sur `unsupported_ability`, ce qui est faux et rendrait le compte
     * « seul obstacle » nul partout.
     *
     * Cette méthode passe donc par `assertOneAbility()` `#un-seul-aiguillage`, l'aiguillage **de la
     * carte**, appliqué à une capacité et à elle seule.
     *
     * **Le verdict rendu est un PREMIER refus, jamais une liste** (⚖️ n°1 de la task-77) : le
     * compilateur lève à la première forme qu'il ne sait pas lire, donc « X est le seul obstacle de
     * cette carte » est un **plafond** — une capacité peut cacher un second refus derrière le
     * premier. Le rapport le dit sur chacune de ses lignes.
     *
     * Un `abilityIndex` hors bornes rend `NoArtifact` avec l'adresse demandée, la stance de
     * `compileAbility()` : un appelant qui se trompe d'adresse obtient un motif, jamais un effet
     * vide qui aurait l'air de fonctionner.
     */
    public function inspectAbility(
        string $cardId,
        int $abilityIndex,
        AbilitySection $section = AbilitySection::RulesText,
    ): EffectCompilation {
        $artifact = $this->artifact($cardId);
        $abilities = $this->abilitiesOf($artifact, $section, $cardId);

        if ($abilities === null || !array_key_exists($abilityIndex, $abilities)) {
            return EffectCompilation::refused(
                EffectCompilationRefusal::NoArtifact,
                sprintf('%s#%d', $cardId, $abilityIndex),
            );
        }

        $mode = null;
        $inert = [];

        // 812.1.b.1 (task-158) — un `[Legion] — … instead` de sort est le `[Text]` de l'effet du sort
        // ({@see LegionAbility} `#kill-it-now-instead`) : son verdict est celui de l'effet qu'il
        // rejoint.
        $rewritten = PaidCostChoiceShape::rewrite(
            LevelAbility::instructionsOnASpell(LegionAbility::insteadOnASpell($abilities)),
            [],
        );
        if (!array_key_exists($abilityIndex, $rewritten)) {
            $abilityIndex = (int) array_search('spell_effect', array_map(
                static fn (mixed $ability): mixed => is_array($ability) ? ($ability['kind'] ?? null) : null,
                $rewritten,
            ), true);
        }

        try {
            $steps = $this->assertOneAbility($rewritten[$abilityIndex], $abilityIndex, [], $mode, $inert);
        } catch (EffectNotCompilable $refusal) {
            return EffectCompilation::refused($refusal->refusal, $refusal->detail);
        }

        return EffectCompilation::executable(
            $steps === [] ? null : new CompiledEffect($steps),
            $inert,
            mode: $mode,
        );
    }

    /**
     * **383.3 / 340.1** — ce qu'**une** capacité de cette carte exécute quand elle résout.
     *
     * <a id="une-capacite"></a>
     * ## Pourquoi ce n'est pas `compile()` avec un filtre
     *
     * `compile()` répond « que fait cette **carte** en résolvant », et la réponse **exclut** ses
     * capacités déclenchées : elles ne s'exécutent pas quand la carte résout, elles s'exécutent
     * quand leur condition est remplie (383.3), ce qui peut être vingt tours plus tard ou jamais.
     * Les additionner ferait piocher `Cloud Drake` en entrant sur le plateau *et* en tant que
     * capacité — deux fois, pour une seule ligne de texte.
     *
     * Cette méthode répond à l'autre question, celle que `ChainItem::$sourceAbilityIndex` pose au
     * moment où l'item de la capacité résout.
     *
     * **Elle recompile plutôt que de mémoriser**, pour la raison que
     * `RiftboundPlayCardAction::resolve()` donne déjà : c'est une fonction pure du `cardId`, donc
     * la relire rend la même réponse et ne peut pas se désynchroniser d'un snapshot.
     */
    /**
     * **816.1.b — la capacité qu'un MOT-CLEF écrit, et qu'aucun artefact ne porte** (task-57).
     *
     * ```
     * 816.1.b. It is functionally short for "At the start of this permanent's controller's
     *          Beginning Phase, before scoring, kill this."
     * ```
     *
     * <a id="capacite-de-mot-clef"></a>
     * ## Elle ne lit AUCUN artefact, et c'est ce qui la distingue de `compileAbility()`
     *
     * Sa voisine lit `abilities[$rang]` d'une carte ; celle-ci n'a rien à lire. Le texte de la
     * capacité **est dans le règlement**, donc la compilation est une constante — et c'est
     * précisément pourquoi elle doit exister : deux tiers des occurrences du mot-clef ne sont pas
     * dans l'artefact de l'objet concerné (`RiftboundTriggerDetector` `#temporary-synthetise`).
     *
     * **Un pas `kill` sur sa propre SOURCE**, et rien d'autre : « *kill this* » ne désigne rien
     * (355.10.d), donc `onSource` et jamais une `requirement`. C'est la forme que la task-56 a
     * posée pour `determiner: self`, réutilisée telle quelle — aucune attente, aucun mistargeting,
     * et le même `Game/Action/Kill` (428.1.a.1) que tout le reste du moteur.
     *
     * **Elle passe par `EffectExecutor` comme les autres**, et c'est le point : un `match` qui
     * aurait tué directement depuis la résolution aurait été un SECOND chemin d'exécution, ce que
     * `#jamais-deux-listes` refuse. Un Deathknell sur l'objet tué part donc tout seul (808), et un
     * token cesse d'exister (186.1) par le point de passage unique de la 124.1.
     */
    public function compileKeywordAbility(
        TriggeredKeyword $keyword,
        string $cardId,
        // <a id="la-valeur-sommee"></a>
        // 823.2 / 136.2.c (task-190) — l'objet qui porte le mot-clef, sur son plateau : un texte présent
        // N fois porte N instances de `[Hunt X]`, et leurs valeurs se SOMMENT en une seule capacité
        // (`TextCopies` `#la-source-unique`). `null` hors résolution — la valeur imprimée, une fois.
        ?Boardgame $board = null,
        ?CardInstance $source = null,
    ): EffectCompilation {
        $copies = $board !== null && $source !== null ? TextCopies::of($board, $source, $this->printed) : 1;

        return EffectCompilation::executable(new CompiledEffect([
            match ($keyword) {
                TriggeredKeyword::Temporary => new EffectStep(
                    effect: ExecutableEffect::Kill,
                    onSource: true,
                ),
                // 823.1.c.1 — « *my controller gains X XP* » : aucun objet n'est désigné, c'est un
                // joueur qui gagne une ressource (729), le régime de `draw`.
                TriggeredKeyword::Hunt => new EffectStep(
                    effect: ExecutableEffect::GainXp,
                    amount: $this->printedKeywordValue($cardId, $keyword) * $copies,
                ),
                // 819.1.c — « *allows cards to be played AND ATTACHED using Reaction timing* » :
                // la capacité que le mot-clef écrit est l'attache elle-même, la forme exacte de
                // l'`[Equip]` (818.1.b) sans son coût. La carte attachée est la SOURCE — le pas ne
                // la porte donc pas —, et ce qui se désigne est le PORTEUR (818.1.b.1 : « *Equip's
                // choice is a Target* »), d'où l'attente `target` d'une déclenchée (355.5.b).
                // **Aucune unité amie → la capacité est RETIRÉE** (383.3.a.2) et le gear reste posé
                // à la Base, non attaché : c'est le chemin que `PlayCard::withdrawPendingAbility()`
                // tient déjà, jamais une attache qui échouerait en silence.
                TriggeredKeyword::QuickDraw => new EffectStep(
                    effect: ExecutableEffect::Attach,
                    requirement: new TargetRequirement(['unit'], TargetController::Friendly),
                ),
                // 817.1.b — « *When this is played, predict.* » Le X est celui de l'imprimé, 1
                // quand il est omis (436.3.a) — la lecture de `[Hunt]`, sur une autre famille.
                TriggeredKeyword::Vision => new EffectStep(
                    effect: ExecutableEffect::Predict,
                    amount: $this->printedKeywordValue($cardId, $keyword),
                ),
                // 821.1.c — « *you may choose a Card you control with the Equipment tag … to
                // attach it to this unit* » : la MÊME attache que la 819, la polarité inversée.
                // Là-bas la source EST ce qui s'attache et le porteur se désigne ; ici la source
                // est le PORTEUR et ce qui se désigne est l'Equipment, d'où `attachesChosen`
                // ({@see EffectStep} `#la-polarite-de-l-attache`).
                //
                // **Le tag est le critère de la règle, le type est une borne mesurée** : la
                // 821.1.c dit « *a Card … with the Equipment tag* » et ne nomme aucun type, mais
                // une contrainte sans type n'existe pas (355.9.a). `gear` est donc écrit à côté du
                // tag, et il n'écarte rien aujourd'hui — **40 cartes taguées `Equipment`, 40 de
                // type `gear`**, mesuré le 2026-09-04. Le jour où un Equipment d'un autre type
                // s'imprimera, c'est cette ligne qui devra bouger, pas le filtre de tag.
                //
                // **Rien n'exclut la source**, et ce n'est pas un oubli : une unité qui porte
                // `[Weaponmaster]` devrait aussi porter le tag `Equipment` pour se désigner
                // elle-même, ce qu'**aucune des 18 du corpus** ne fait (mesuré). La 434.1.g rendrait
                // de toute façon `false` sans rien changer au plateau.
                //
                // **Aucun Equipment ami → la capacité est RETIRÉE** (383.3.a.2), la stance de la
                // 819 mot pour mot : l'unité reste posée, rien ne s'attache.
                TriggeredKeyword::Weaponmaster => new EffectStep(
                    effect: ExecutableEffect::Attach,
                    requirement: new TargetRequirement(
                        ['gear'],
                        TargetController::Friendly,
                        tag: TargetTag::Equipment,
                    ),
                    attachesChosen: true,
                ),
                // 812.1.b.1 — le `[Text]` d'un `[Legion]` est celui de SA carte, pas du règlement :
                // il n'y a aucune capacité à fabriquer ici, et l'item en porte le RANG
                // ({@see TriggeredKeyword} `#ecrite-sur-la-carte`). Inatteignable — les trois
                // lecteurs de `sourceKeyword` demandent `synthesizesItsAbility()` avant d'appeler —
                // et écrite quand même : un appelant qui contournerait la question doit obtenir une
                // erreur bruyante plutôt qu'un effet fabriqué que la carte n'a pas écrit.
                TriggeredKeyword::Legion => throw new \LogicException(sprintf(
                    'Rule 812.1.b.1: the [Text] of a Legion ability is written on "%s" itself, '
                    .'so it is compiled from its ability index and never from the keyword.',
                    $cardId,
                )),
            },
        ]));
    }

    /**
     * <a id="le-x-dun-mot-clef-synthetise"></a>
     * **Le X imprimé d'un mot-clef qui écrit sa propre capacité**, 1 quand il est omis (436.3.a).
     *
     * Lu ICI et non passé par la file de déclenchements, parce que c'est une **caractéristique**
     * (823.2, 816.3) : elle se relit, elle ne se pose pas — le régime du Might Bonus, et ce qui
     * garde `PendingTrigger` et `ChainItem` à leur schéma.
     *
     * **L'accordé n'a pas de X, mesuré plutôt que supposé** : un `grant_keyword` de cette famille
     * porte un `amount` de 0 (`ActiveEffect` `#coherence`), donc un `[Hunt]` accordé vaut 1 — ce
     * que ce défaut rend sans une branche.
     */
    private function printedKeywordValue(string $cardId, TriggeredKeyword $keyword): int
    {
        $artifact = $this->artifact($cardId);
        $abilities = is_array($artifact['abilities'] ?? null) ? $artifact['abilities'] : [];

        foreach ($abilities as $ability) {
            if (!is_array($ability) || ($ability['kind'] ?? null) !== 'keyword') {
                continue;
            }

            if (($ability['keywordId'] ?? null) !== $keyword->value) {
                continue;
            }

            return is_int($ability['value'] ?? null) ? $ability['value'] : 1;
        }

        return 1;
    }

    /**
     * @param array<string, mixed> $choices 355.15 — les choix déjà figés de l'item, voir `compile()`
     */
    public function compileAbility(
        string $cardId,
        int $abilityIndex,
        AbilitySection $section = AbilitySection::RulesText,
        array $choices = [],
    ): EffectCompilation {
        // Locale et jamais une propriété : ce service est `readonly` et une compilation est
        // réentrante — voir `compile()`.
        $mode = null;

        $artifact = $this->artifact($cardId);
        // 136 — le rang seul avait cessé d'être une adresse (`AbilitySection`
        // `#un-rang-ne-suffit-plus`) : les deux listes se numérotent à partir de zéro, donc c'est
        // la section qui dit laquelle relire.
        $abilities = $this->abilitiesOf($artifact, $section, $cardId);

        if ($abilities === null) {
            return EffectCompilation::refused(EffectCompilationRefusal::NoArtifact, $cardId);
        }

        $ability = $abilities[$abilityIndex] ?? null;
        // 136.2.d / 808.1.c (task-170) — `#me-est-le-porteur`.
        $ability = $section === AbilitySection::EffectText ? self::meIsTheDyingBearer($ability) : $ability;
        $kind = is_array($ability) ? ($ability['kind'] ?? null) : null;

        // 828.1.b.1 — le rang d'une Dependent Ability désigne le déclenchement qu'elle niche, et
        // c'est ce que `listenersIn()` a inscrit. Le déballer ICI est ce qui garde les deux
        // d'accord : la file de déclenchements ne porte qu'un rang (`PendingTrigger`), donc un
        // chemin qui ne saurait pas le rouvrir résoudrait un item que rien n'exécute.
        if (is_array($ability) && EmpoweredAbility::isDependentAbility($ability)) {
            $nested = EmpoweredAbility::triggeredIn($ability);

            if ($nested !== null) {
                $ability = $nested;
                $kind = 'triggered';
            }
        }

        // 812.1.b.1 — la même chose sous un `[Legion]` : le rang désigne le déclenchement que
        // l'enveloppe niche, et c'est ce que `listenersIn()` a inscrit. La condition de la 812.1.c
        // ne se relit PAS ici — une fois l'item sur la Chain, la capacité a déjà été déclarée
        // Active (383.2.c.1), et la relire à la résolution ferait mourir un item que la règle a
        // laissé partir ({@see LegionAbility} `#ou-la-condition-se-lit`).
        if (is_array($ability) && LegionAbility::isDependentAbility($ability)) {
            $nested = LegionAbility::triggeredIn($ability);

            if ($nested !== null) {
                $ability = $nested;
                $kind = 'triggered';
            }
        }

        // 824.1.b.1 (task-180) — la même chose sous un `[Level N]` : le rang désigne le déclenchement
        // niché. Le seuil ne se relit PAS ici, pour la raison de la 812 juste au-dessus (383.2.c.1).
        if (is_array($ability) && LevelAbility::triggeredIn($ability) !== null) {
            $ability = LevelAbility::triggeredIn($ability);
            $kind = 'triggered';
        }

        // 477.2.a (task-171) — le rang d'une passive qui ACCORDE une capacité activée désigne cette
        // capacité-là ({@see GrantedActivationShape} `#la-capacite-accordee`) : c'est l'adresse que
        // l'offre a posée sur l'item, comme pour une Dependent Ability juste au-dessus.
        if (is_array($ability) && GrantedActivationShape::isGrant($ability)) {
            $ability = GrantedActivationShape::grantedIn($ability);
            $kind = 'activated';
        }

        if ($kind !== 'triggered' && $kind !== 'activated') {
            return EffectCompilation::refused(
                EffectCompilationRefusal::UnsupportedAbility,
                sprintf('%s#%d', $cardId, $abilityIndex),
            );
        }

        // 406.5 — « *execute the Ability just like a Spell* ». Une capacité ACTIVÉE n'a ni
        // condition à évaluer (383.2.c) ni sujet à comparer : c'est son contrôleur qui a décidé
        // qu'elle partait (378), donc les deux contrôles de la branche déclenchée n'ont pas de
        // sujet ici. Ses cibles, elles, sont choisies à l'étape 2 de SON process (402.2) et par le
        // même producteur que celles d'une carte — ce qui, depuis la task-40 (`#cible-capacite`),
        // est vrai de la branche déclenchée aussi : les deux ne diffèrent plus que par le sujet.
        if ($kind === 'activated') {
            try {
                // 377.2.b — la borne d'usage est relue ICI aussi, et par la MÊME méthode : un item
                // de la Chain recompile depuis son adresse (`#compiler-a-une-adresse`), donc une
                // borne lue à l'offre et oubliée à la résolution ferait tomber la ressource dans
                // le pool libre au moment où elle compte.
                $purpose = $this->activationPurpose($ability);
                $steps = $this->flatten(
                    $this->withoutUseRestrictionStep($ability['effect'] ?? null),
                    false,
                    $choices,
                    $mode,
                    self::paidBindingsOf($ability),
                );
                $this->assertNoReflexive($steps);
            } catch (EffectNotCompilable $refusal) {
                return EffectCompilation::refused($refusal->refusal, $refusal->detail);
            }

            return EffectCompilation::executable(
                $steps === [] ? null : new CompiledEffect(
                    $steps,
                    new EffectAddress($cardId, $section, $abilityIndex, $choices),
                    $purpose,
                ),
                mode: $mode,
            );
        }

        try {
            $verdict = $this->assertTriggerable($ability, $abilityIndex);

            if ($verdict instanceof InertTrigger) {
                // Inatteignable : une capacité inerte n'écoute rien, donc rien ne pose son item sur
                // la Chain et personne ne demande jamais ce qu'elle exécute. Le refus est écrit
                // quand même, parce qu'un appelant qui contournerait `listeners()` doit obtenir un
                // motif plutôt qu'un effet vide qui aurait l'air de fonctionner.
                return EffectCompilation::refused(
                    EffectCompilationRefusal::UnemittedEvent,
                    $verdict->event->value,
                );
            }

            // 383.3.b — le coût de base est SÉPARÉ de ce qui s'exécute, parce que les deux ne se
            // produisent ni au même moment ni sous la même règle (`#cout-de-base`). L'appelant le
            // paie à la finalisation (337.1) ; les pas rendus ici sont ceux de la résolution.
            [$baseCost, $optionalBaseCost, $effectNode] = $this->triggeredBaseCost($this->triggeredEffectOf($ability));

            // <a id="cible-capacite"></a>
            // **355.5.b — LE MOMENT A UN PRODUCTEUR DEPUIS LE 2026-08-27 (task-40, tranche 3).**
            //
            // Un `assertNoTarget()` refusait ici toute capacité déclenchée qui cible, et son motif
            // était exact au mot près : « *ce moment n'a pas de producteur, et lui en donner un
            // demanderait autre chose que du ciblage* ». C'est ce qui a été écrit — pas une
            // extension du ciblage mais un **arrêt** de plus ({@see SuspensionStage::Target}), qui
            // rend à son contrôleur le devoir que la 383.3 ne lui donnait pas.
            //
            // Ce qui reste refusé l'est **par sa forme** et non par le fait d'être une capacité :
            // `requirement()` `#cible` nomme `determiner:each`, `:up_to`, `filter:excludes`,
            // `filter:namedConditions:{prédicat}`… exactement comme pour une carte. Une capacité
            // déclenchée et une carte compilent donc la même chose depuis la même méthode, et la
            // branche `activated` cesse d'être « *la seule ligne où les deux branches diffèrent* ».
            $steps = $this->flatten($effectNode, $this->looksBack($verdict), $choices, $mode);

            // 388.1 / 403.1.b — la branche réflexe relit la capacité qui l'a créée : ni coût de base
            // ni « you may » de tête ne doivent s'y relire (`#la-branche-reflexe`).
            if (($baseCost !== null || $optionalBaseCost !== null) && self::reflexiveRank($steps) !== null) {
                throw new EffectNotCompilable(EffectCompilationRefusal::UnsupportedNode, 'reflexive:base_cost');
            }
        } catch (EffectNotCompilable $refusal) {
            return EffectCompilation::refused($refusal->refusal, $refusal->detail);
        }

        // 477.2.a (task-169) — une capacité accordée s'adresse par le rang d'un pas de l'effet de la
        // CARTE (`#accordee`) : celle qu'une capacité accorderait n'aurait pas d'adresse.
        foreach ($steps as $step) {
            if ($step->effect instanceof ModifierInstruction && $step->effect->grantedAbility !== null) {
                return EffectCompilation::refused(EffectCompilationRefusal::UnsupportedNode, 'grant_ability:in_ability');
            }
        }

        return EffectCompilation::executable(
            $steps === [] ? null : new CompiledEffect($steps, new EffectAddress($cardId, $section, $abilityIndex, $choices)),
            [],
            $baseCost,
            $optionalBaseCost,
            $mode,
        );
    }

    /**
     * <a id="compiler-a-une-adresse"></a>
     * **Ce qu'un item de la Chain exécute, compilé depuis SON adresse** — l'autre moitié de
     * l'aiguillage de {@see \App\Plugin\Riftbound\Game\Chain\ChainItem::effectAddress()}.
     *
     * Trois formes d'item passent ici et une seule ligne les sépare : un item-carte (aucun rang de
     * capacité), une capacité d'une source vivante (un rang), et une capacité **RETARDÉE** (392),
     * dont l'effet vit sous un pas `delayed` de l'effet que l'adresse désigne — d'où le rang de pas.
     *
     * **Une capacité retardée n'a ni mode ni coût de base**, et c'est la règle qui le dit : la 390
     * la fait créer par une résolution, donc ses choix (355.3) et son coût (383.3.b) auraient été
     * tranchés là. Ce qui reste est l'effet, et les cibles (355.5.b) qu'il demande à la
     * finalisation.
     *
     * **Un refus est un AVEU** : la recette ne compile plus, ou le rang ne porte pas
     * d'inscription — la stance de {@see self::delayedAt()}.
     */
    public function compileAt(EffectAddress $address, ?int $delayedStepIndex = null): EffectCompilation
    {
        if ($delayedStepIndex !== null) {
            $delayed = $this->delayedAt($address, $delayedStepIndex);
            $triggered = $delayed?->triggered;

            return $triggered === null
                ? EffectCompilation::refused(EffectCompilationRefusal::NoArtifact, 'delayed:' . $address->cardId)
                : EffectCompilation::executable($triggered);
        }

        if ($address->reflexiveBranch !== null) {
            return $this->reflexiveBranchAt($address);
        }

        return $address->abilityIndex === null
            ? $this->compile($address->cardId, $address->choices)
            : $this->compileAbility(
                $address->cardId,
                $address->abilityIndex,
                $address->section,
                $address->choices,
            );
    }

    /**
     * **388.1 — ce qu'une branche réflexe exécute** (`ChainItem` `#la-branche-reflexe`), relu dans la
     * capacité qui l'a créée : ses pas à elle, à une adresse qui les nomme. Ni mode, ni coût de base —
     * la capacité d'origine les a déjà tranchés (402.1, 403.1.b). **Un refus est un AVEU** : la
     * capacité ne compile plus, ou ne porte plus de Reflexive Trigger à ce rang.
     */
    private function reflexiveBranchAt(EffectAddress $address): EffectCompilation
    {
        $origin = $this->compileAbility(
            $address->cardId,
            (int) $address->abilityIndex,
            $address->section,
        );

        foreach ($origin->effect->steps ?? [] as $step) {
            $branch = $step->effect instanceof ReflexiveTriggerInstruction
                ? ($step->effect->branches[(int) $address->reflexiveBranch] ?? null)
                : null;

            if ($branch !== null) {
                return EffectCompilation::executable(new CompiledEffect($branch['steps'], $address));
            }
        }

        return EffectCompilation::refused(EffectCompilationRefusal::NoArtifact, 'reflexive:' . $address->cardId);
    }

    /**
     * <a id="rejouer-une-retardee"></a>
     * **390 — l'effet d'une capacité RETARDÉE, REJOUÉ depuis sa recette** (⚖️ n°1 de la task-86).
     *
     * Ce que le plateau porte est une {@see \App\Plugin\Riftbound\Game\Delayed\DelayedAbility} :
     * l'adresse du nœud plus le **rang** du pas qui l'a inscrite. La recompilation retrouve le même
     * `DelayedInstruction` parce qu'une compilation est une **fonction pure** de ces coordonnées et
     * des choix figés (355.15) — donc rien de l'effet n'a été sérialisé, la stance des schémas 1.31,
     * 1.34 et 1.37.
     *
     * **`null` est un AVEU et jamais un défaut** : l'artefact a disparu, l'adresse ne compile plus,
     * ou le rang ne porte pas d'inscription. Les deux lecteurs (l'état d'entrée, le prix) traitent ce
     * `null` comme « cette entrée ne dit rien de cet objet », ce qui offre **moins** que la carte et
     * jamais plus — le côté sûr, celui de `PrintedCharacteristics` `#null`.
     */
    /**
     * <a id="inscrire-une-retardee"></a>
     * **390 — le pas qui INSCRIT une capacité retardée**, sous ses deux écritures.
     *
     * `delayed` et `delayed_ability` sont la MÊME chose pour la 390.2 ({@see DelayedAbilityShape}
     * `#une-forme`), donc une seule porte. Ce que cette méthode ajoute au lecteur est ce que lui
     * seul ne peut pas savoir : la table des **liaisons** — « *when **it** dies* » (359.3.e.14)
     * désigne l'objet qu'un pas ANTÉRIEUR a choisi, et son rang n'est connu qu'ici.
     *
     * **Une liaison morte est REFUSÉE et jamais inscrite** : une entrée qui surveillerait un objet
     * que rien ne nomme n'aurait aucune chance de partir, c'est-à-dire une capacité muette — ce que
     * `src/Plugin/Riftbound/.agent/moteur/16-grain-du-refus-et-declenchements.md#grain-action` interdit exactement au même titre qu'un texte faux.
     *
     * @param array<string, mixed> $node
     * @param list<EffectStep>     $steps
     * @param array<string, int>   $bindings
     *
     * @throws EffectNotCompilable
     */
    private function delayedInto(array $node, string $kind, array &$steps, array &$bindings): void
    {
        // 390.3.a (task-168) — « *Recycle that spell after you play it* » (`#apres-lavoir-joue`).
        $recycle = $this->recycleAfterPlay($node, $steps, $bindings);

        if ($recycle !== null) {
            $this->push($steps, $bindings, $recycle, $node);

            return;
        }

        // <a id="la-liaison-du-dehors"></a>
        // 359.3.e.14 / 392 — « *Take control of an enemy unit … **Lose control of that unit** …
        // at end of turn* » (`Hostile Takeover`) : l'effet retardé nomme l'objet que le SORT a
        // désigné. Une capacité retardée se recompile seule, ses `bindings` partant vides, donc la
        // liaison ne résoudrait rien plus tard — elle est résolue ICI, où la table est encore là,
        // et l'entrée porte l'INSTANCE ({@see \App\Plugin\Riftbound\Game\Delayed\DelayedAbility}
        // `#surveille-et-vise`).
        $outer = $this->outerBindingOf($node, $steps, $bindings);

        $instruction = DelayedAbilityShape::read(
            $node,
            fn (mixed $applied): CompiledEffect => $this->delayedPayload($applied, $outer === null ? null : $outer[0]),
        );

        if ($outer !== null) {
            $instruction = $instruction->applyingTo($outer[1]);
        }

        if ($instruction->bound) {
            $bindingId = $this->referencedBinding($node['boundTo'] ?? null, 'target_binding');
            $watched = $bindingId === null ? null : ($bindings[$bindingId] ?? null);

            if ($watched === null) {
                throw new EffectNotCompilable(
                    EffectCompilationRefusal::UnsupportedNode,
                    'delayed:trigger:' . ($instruction->event === null ? 'none' : $instruction->event->value) . ':unbound',
                );
            }

            $instruction = $instruction->watching($watched);
        }

        // 812.1.b.1 (task-158) — `DelayedInstruction` `#sauf-si` : le `[Legion]` qui la remplace.
        if (is_array($node['unless'] ?? null)) {
            $instruction = $instruction->unlessThat($this->predicate($node['unless'], $bindings)[0]);
        }

        $this->push($steps, $bindings, new EffectStep($instruction), $node);
    }

    /**
     * <a id="leffet-dun-declencheur-retarde"></a>
     * **390.2 — l'effet que le Chain Item d'une capacité retardée résoudra**, compilé ICI.
     *
     * Il est aplati avec une table de liaisons **VIDE**, et c'est ce qui le rend sûr : une
     * `reference` vers un `bindingId` de l'effet englobant ne désigne rien à ce moment-là — le sort
     * a fini de résoudre —, donc `boundToStep()` rend `null`, l'appelant retombe sur
     * `requirement()` et la carte est refusée par son nom. Faire voyager la table aurait donné un
     * rang que la recompilation ne saurait pas relire.
     *
     * **Une inscription NICHÉE est refusée** pour la raison de `branchSteps()` : la recette d'une
     * capacité retardée clefe le pas par son rang dans l'effet de la CARTE (`DelayedAbility`
     * `#la-recette`), et un pas d'effet retardé n'en a pas.
     *
     * @throws EffectNotCompilable
     */

    /**
     * <a id="la-liaison-du-dehors-lue"></a>
     * **359.3.e.14 — la liaison de l'effet ENGLOBANT que cette inscription cite**, ou `null`.
     *
     * Elle est cherchée dans la charge utile du nœud et jamais dans son `boundTo`, qui dit ce que
     * le déclencheur SURVEILLE (`#la-liaison-du-dehors`). Trois refus, chacun par son nom :
     *
     * | Ce qui est refusé | Pourquoi |
     * |---|---|
     * | DEUX liaisons distinctes | une entrée porte UN objet visé, et en choisir une serait une supposition |
     * | une liaison que la table ne résout pas | une référence en avant : `push()` ne retient un `bindingId` qu'une fois son pas poussé |
     * | une redescription qui RESSERRE | un filtre posé sur un objet déjà figé (355.15) ne serait vérifié par personne — la stance de `redescribedBinding()` `#redit-lobjet-lie` |
     *
     * @param array<string, mixed> $node
     * @param list<EffectStep>     $steps
     * @param array<string, int>   $bindings
     *
     * @return array{0: string, 1: int}|null
     *
     * @throws EffectNotCompilable
     */
    private function outerBindingOf(array $node, array $steps, array $bindings): ?array
    {
        $cited = [];
        self::collectOuterBindings($node['appliedEffect'] ?? $node['ability'] ?? null, $bindings, $cited);

        if ($cited === []) {
            return null;
        }

        if (count($cited) > 1) {
            throw new EffectNotCompilable(
                EffectCompilationRefusal::UnsupportedField,
                'delayed:applied:binding:outer:several',
            );
        }

        $id = (string) array_key_first($cited);
        $rank = $bindings[$id];
        $requirement = $steps[$rank]->requirement;
        $outer = $requirement === null ? [] : $requirement->cardTypeIds;

        foreach ($cited[$id] as $types) {
            // 355.15 — la redescription n'a pas le droit de RESSERRER : un filtre posé sur un objet
            // déjà figé ne serait vérifié par personne, donc il est refusé plutôt qu'ignoré.
            if ($types !== [] && $types !== $outer) {
                throw new EffectNotCompilable(
                    EffectCompilationRefusal::UnsupportedField,
                    'delayed:applied:binding:outer:narrows',
                );
            }
        }

        return [$id, $rank];
    }

    /**
     * Les liaisons de l'effet ENGLOBANT que ce sous-arbre cite, avec les `cardTypeIds` que chaque
     * clause redit — `[]` quand elle n'en redit aucun (`#la-liaison-du-dehors-lue`).
     *
     * @param array<string, int>                 $bindings
     * @param array<string, list<list<string>>>  $cited
     */
    private static function collectOuterBindings(mixed $node, array $bindings, array &$cited): void
    {
        if (!is_array($node)) {
            return;
        }

        $reference = is_array($node['reference'] ?? null) ? $node['reference'] : null;

        if ($reference !== null
            && ($reference['role'] ?? null) === self::TARGET_BINDING_ROLE
            && is_string($reference['targetBindingId'] ?? null)
            && isset($bindings[$reference['targetBindingId']])
        ) {
            $types = is_array($node['filter'] ?? null) ? ($node['filter']['cardTypeIds'] ?? []) : [];
            $cited[$reference['targetBindingId']][] = is_array($types) ? array_values(array_map(strval(...), $types)) : [];
        }

        foreach ($node as $child) {
            self::collectOuterBindings($child, $bindings, $cited);
        }
    }

    /**
     * La liaison du dehors, réécrite en `trigger_subject` — et le filtre qui la redit, effacé.
     *
     * Les deux gestes vont ensemble : `outerBindingOf()` a vérifié que la redescription ne
     * resserre rien, donc la garder ferait refuser la clause sur `:determiner` ou `:reference`
     * pour un filtre dont on sait déjà qu'il ne dit rien de plus (`#la-liaison-du-dehors`).
     *
     * @param array<string, mixed> $node
     *
     * @return array<string, mixed>
     */
    private static function rewriteOuterBinding(array $node, string $outerBinding): array
    {
        // 127.1 / 390.5 (task-185) — « *return it to THEIR hand* » : le propriétaire de l'objet du
        // dehors est celui de l'objet que l'entrée vise, donc il suit la même réécriture.
        if (($node['role'] ?? null) === self::OWNER_OF_BINDING_ROLE && ($node['targetBindingId'] ?? null) === $outerBinding) {
            $node['targetBindingId'] = self::TRIGGER_SUBJECT_BINDING;
        }

        $reference = is_array($node['reference'] ?? null) ? $node['reference'] : null;

        if ($reference !== null
            && ($reference['role'] ?? null) === self::TARGET_BINDING_ROLE
            && ($reference['targetBindingId'] ?? null) === $outerBinding
        ) {
            $node['reference'] = ['role' => self::TARGET_BINDING_ROLE, 'targetBindingId' => self::TRIGGER_SUBJECT_BINDING];
            $node['determiner'] = self::SELF_DETERMINER;
            $node['filter'] = [];
            $node['zone'] = null;
            $node['quantity'] = null;
        }

        foreach ($node as $key => $child) {
            if (is_array($child)) {
                $node[$key] = self::rewriteOuterBinding($child, $outerBinding);
            }
        }

        return $node;
    }

    private function delayedPayload(mixed $node, ?string $outerBinding = null): CompiledEffect
    {
        $steps = [];
        $bindings = [];

        // 359.3.e.14 — la liaison du DEHORS est réécrite en `trigger_subject`, c'est-à-dire en
        // « l'objet que l'item porte » (`#lobjet-du-fait-est-lantecedent`) : `delayedInto()` a
        // vérifié qu'elle résout et qu'elle ne resserre rien, et l'inscription en gardera
        // l'INSTANCE. Sans la réécriture, un rang de l'effet englobant voyagerait dans une recette
        // que la recompilation ne saurait pas relire (`#la-liaison-du-dehors`).
        $node = $outerBinding === null ? $node : self::rewriteOuterBinding($node, $outerBinding);

        try {
            $this->flattenInto($node, $steps, $bindings);
        } catch (EffectNotCompilable $refusal) {
            // Le refus garde sa FAMILLE et gagne le préfixe du chantier : `riftbound:effects:
            // coverage` groupe la 390 sous un mot et distingue par le détail, la stance de
            // {@see DelayedAbilityShape} `#un-seul-namer`. Sans le préfixe, « ce moteur ne sait pas
            // exécuter *buff it* » se rangerait avec les cartes qui le font MAINTENANT.
            throw new EffectNotCompilable($refusal->refusal, 'delayed:applied:' . $refusal->detail);
        }

        if ($steps === []) {
            throw new EffectNotCompilable(EffectCompilationRefusal::UnsupportedNode, 'delayed:applied:empty');
        }

        foreach ($steps as $step) {
            if ($step->effect instanceof DelayedInstruction) {
                throw new EffectNotCompilable(EffectCompilationRefusal::UnsupportedNode, 'delayed:applied:delayed');
            }

            // <a id="une-retardee-ne-suspend-pas"></a>
            // 419.3 — un arrêt de résolution est clefé par l'INSTANCE de l'item suspendu
            // ({@see \App\Plugin\Riftbound\Game\Play\SuspendedResolution}), et une capacité
            // retardée n'en a aucune (392). Refusé par son nom plutôt que suspendu sur une clef
            // vide : ce qu'il faudrait est une identité d'item que ce moteur n'a pas, et aucune
            // carte du corpus ne l'exerce (mesuré).
            if ($step->effect->choosesFromHand()
                || $step->effect->looksAtTheTopOfTheDeck()
                || $step->choosesLocation
                || $step->isOptional()
                || $step->isLimitedPlay()
                || $step->effect instanceof CostGatedInstruction
            ) {
                throw new EffectNotCompilable(
                    EffectCompilationRefusal::UnsupportedNode,
                    'delayed:applied:suspends:' . $step->effect->label(),
                );
            }
        }

        return new CompiledEffect($steps);
    }

    public function delayedAt(EffectAddress $address, int $stepIndex): ?DelayedInstruction
    {
        $compilation = $address->abilityIndex === null
            ? $this->compile($address->cardId, $address->choices)
            : $this->compileAbility(
                $address->cardId,
                $address->abilityIndex,
                $address->section,
                $address->choices,
            );

        $step = $compilation->effect?->steps[$stepIndex] ?? null;

        // <a id="une-inscription-derriere-une-porte"></a>
        // 390 / 383.3.a.3 (task-166) — « *you may kill a friendly gear. If you do, you may play a gear
        // … this turn* » : l'inscription est le `then` UNIQUE d'une porte, exécutée au rang de la
        // porte (`EffectExecutor::payCostGate()`), donc c'est ce rang que la recette porte.
        if ($step?->effect instanceof CostGatedInstruction && count($step->effect->then) === 1
            && $step->effect->then[0]->effect instanceof DelayedInstruction
        ) {
            return $step->effect->then[0]->effect;
        }

        return $step?->effect instanceof DelayedInstruction ? $step->effect : null;
    }

    /**
     * **813.1.c.1 — cette carte peut-elle être jouée pendant un Closed State ?**
     *
     * <a id="reaction"></a>
     * ## Le seul mot-clef que ce compilateur lise DEUX fois
     *
     * `[Reaction]` est ignoré par `compile()` parce qu'il n'ajoute rien à la résolution (813.3 :
     * « *It is only Permission* », `#permissifs`) — et c'est **exactement** ce qui le rend lisible
     * ici sans risque : une permission ne se compile pas, elle se demande. La 813.1.c.1 la donne
     * mot pour mot : « *On Cards: "This can be played during Closed States on any player's turn."* »
     *
     * **Ce n'est pas la 338.1.a.2 entière, et l'écart est nommé.** La règle légitime aussi une carte
     * « *that will have Reaction when played under appropriate circumstances* » — c'est la 811.6,
     * une carte cachée qui gagne `[Reaction]` en étant jouée depuis sa face cachée. Rien ne peuple
     * la `FacedownZone` (`.agent/roadmap.md`), donc ce cas ne peut pas se produire ; le jour où il
     * le pourra, c'est ici qu'il s'ajoutera et non dans un second lecteur.
     *
     * **Un artefact absent répond `false`**, même stance que partout : une carte dont on ignore ce
     * qu'elle porte n'obtient pas une permission par défaut. Offrir *moins* que la règle est sûr ;
     * offrir une permission qu'on n'a pas lue serait faux.
     */
    public function isReaction(string $cardId): bool
    {
        // 819.1.b — « *Cards with Quick-Draw have Reaction inherently.* » Une SECONDE lecture dans
        // la MÊME méthode et jamais un second lecteur : c'est le ⚖️ n°2 de la task-28 (option A),
        // que la surcharge d'Ambush a posé et que celle-ci applique. Ce qui les distingue est la
        // borne — Ambush conditionne la permission à la Location choisie (822.1.b), la 819.1.b ne
        // conditionne rien, donc elle se lit ici, à côté de l'imprimé, et pas dans
        // `wouldHaveReaction()`.
        //
        // **L'IMPRIMÉ seul**, la borne de `carriesAmbush()` mot pour mot et pour une raison
        // MESURÉE : le seul accordeur du corpus est `Jax, Unmatched`, qui vise « *each Equipment in
        // your HAND* » — une passive sur une zone hors Board, que le balayage de la 363 ne lit pas
        // (`#chaque-ami`) et que ce compilateur refuse par sa forme (`static:target:zone:hand`). Une
        // caractéristique lue en main serait une NATURE de plus, la question que la 811.6 pose
        // déjà pour `[Hidden]` — elle se tranchera là-bas, pas ici en passant.
        return $this->carriesKeyword($cardId, self::REACTION_KEYWORD)
            || $this->carriesKeyword($cardId, TriggeredKeyword::QuickDraw->value);
    }

    /**
     * **338.1.a.2 / 822.1.b — « *one that WILL HAVE Reaction when played under appropriate
     * circumstances* »**, et la circonstance est la **Location choisie**.
     *
     * <a id="reaction-conditionnelle"></a>
     * ## Le ⚖️ n°2 de la task-28 (option A, Raulnet 2026-08-25) : le MÊME lecteur, pas un second
     *
     * `.agent/moteur.md` avait écrit d'avance que la seconde moitié de la 338.1.a.2 « *s'ajouterait
     * dans `isReaction()` et non dans un second lecteur* », en pensant à la 811.6 (une carte cachée
     * jouée depuis sa face cachée). **Ambush arrive le premier**, et pose exactement la même
     * question : la 822.1.b dit « *I have [Reaction] **as long as** I'm being played to a
     * battlefield where you control Units* », donc `[Reaction]` n'est pas une propriété de la carte
     * mais du **couple carte + Location**.
     *
     * C'est une surcharge de la lecture nue et jamais son remplacement : une carte qui **imprime**
     * `[Reaction]` l'a partout, y compris à sa Base, et la 813.1.c.1 ne connaît aucune condition.
     * L'ordre du `||` le dit — l'imprimé d'abord, la circonstance ensuite.
     *
     * <a id="pourquoi-une-location"></a>
     * ## Pourquoi la Location est un paramètre et pas une question au plateau
     *
     * Parce que la 822.1.b parle de « *being played TO* » : la circonstance n'est pas un état du
     * plateau mais un **choix que le joueur vient de faire** (355.2, l'étape 2 du Process of Play).
     * Une méthode qui aurait demandé « cette carte aurait-elle `[Reaction]` quelque part » aurait
     * répondu oui pour une pose à la Base, c'est-à-dire accordé une permission que la règle
     * conditionne.
     *
     * `null` veut donc dire « aucune Location n'est choisie » — un sort, un Gear — et rend la lecture
     * nue, ce qui est exact : la 822.1 met Ambush sur des **Units** (822.1.a).
     */
    public function wouldHaveReaction(
        string $cardId,
        Boardgame $board,
        int $seatIndex,
        ?PlayLocation $location,
        bool $fromFacedown = false,
        // 819.1.b / 366.2.a (task-165) — la carte a `[Quick-Draw]` par une passive vivante tant
        // qu'elle est en main (`QuickDrawGrantShape` `#un-mot-clef-lu-en-main`) : un FAIT du plateau
        // que l'appelant a lu, comme `$fromFacedown`.
        bool $quickDrawnInHand = false,
    ): bool {
        if ($this->isReaction($cardId) || $quickDrawnInHand) {
            return true;
        }

        // <a id="la-811-6"></a>
        // 811.6 — « *A card that is Hidden gains Reaction **while facedown or played from
        // facedown***, and may be played any time a card with Reaction may be played as a result* ».
        // C'est la SECONDE circonstance de cette méthode, et ce docblock l'annonçait depuis la
        // task-29 : elle s'ajoute ici et non dans un second lecteur. Ce qu'elle lit est l'ÉTAT et
        // non un mot-clef imprimé — une carte qui n'imprime rien l'obtient en étant cachée —, donc
        // l'argument est un FAIT du plateau que l'appelant a déjà lu (la carte est dans une
        // Facedown Zone), jamais une lecture de corpus.
        //
        // **`[Hidden]` imprimé ne suffit PAS** : la 811.3 laisse une carte à `[Hidden]` se jouer
        // normalement depuis la main, et la 811.6 ne donne la permission que face cachée. Lire le
        // mot-clef ici rendrait toute carte `[Hidden]` jouable en Closed State depuis la main.
        if ($fromFacedown) {
            return true;
        }

        return $location !== null
            && $this->carriesAmbush($cardId)
            && $this->ambush->grants($board, $seatIndex, $location);
    }

    /**
     * **822.1.a / 822.4** — cette carte porte-t-elle `[Ambush]` ?
     *
     * Le quatrième lecteur de mots-clefs de cette classe, et le second qui ne parle pas d'une
     * permission de **timing** mais d'une permission de **Location** (355.2.b). Il est ici pour la
     * raison qui y met déjà `isReaction()` : lire un artefact est le travail de cette classe, et un
     * second lecteur de mots-clefs finirait par ne pas répondre comme celui-ci.
     *
     * **Il ne lit que l'IMPRIMÉ**, à la différence de `KeywordsResolver::has()`, et c'est une borne
     * mesurée plutôt qu'un raccourci : **aucun nœud `grant_keyword:ambush` n'existe au corpus**
     * (`PlayKeyword` `#rien-ne-l-accorde`), et une carte encore en main n'est de toute façon pas un
     * Game Object que la 477.2 pourrait viser (400, 108.7).
     */
    public function carriesAmbush(string $cardId): bool
    {
        return $this->carriesKeyword($cardId, PlayKeyword::Ambush->value);
    }

    /**
     * **805.1 / 805.5** — cette carte porte-t-elle `[Accelerate]` ?
     *
     * <a id="accelerate"></a>
     * Le cinquième lecteur de mots-clefs de cette classe, et le seul qui parle d'un **coût** depuis
     * que la 809 est passée au résolveur de couches (task-91, `LayersResolver::deflectValueOf()`) :
     * une Deflect Value **accordée** ne se lit pas dans un artefact, et un mot-clef qu'une couche
     * peut donner n'a rien à faire chez un lecteur de corpus. La 805.5 en fait une caractéristique
     * de l'unité (« *is a
     * characteristic of the Unit and may be checked or referenced* »), ce qui est exactement ce
     * qu'une offre a besoin de savoir.
     *
     * **Il ne lit que l'IMPRIMÉ**, comme `carriesAmbush()`, et pour une raison plus forte : la 805.3
     * dit « *has no function while on the board* », donc un Accelerate **accordé** par la couche
     * Ability (477.2) n'aurait pas d'effet là où elle s'applique, et la carte qu'il concerne n'est
     * de toute façon pas un Game Object au moment où la question se pose (400, 108.7). Les **deux**
     * nœuds `grant_keyword:accelerate` du corpus restent donc refusés par leur famille
     * ({@see \App\Plugin\Riftbound\Game\Play\AdditionalCost} `#pourquoi-pas-grantable`).
     */
    public function carriesAccelerate(string $cardId): bool
    {
        return $this->carriesKeyword($cardId, AdditionalCost::Accelerate->value);
    }

    /**
     * **308.1.a / 806** — cette carte est-elle jouable pendant un **Showdown** ?
     *
     * <a id="action"></a>
     * `[Action]` **ou** `[Reaction]`, et le « ou » est dans la 813.1 plutôt qu'une commodité : une
     * Reaction est une Action à laquelle la 813.1.c ajoute le droit de jouer en Closed State, donc
     * une carte qui ne porte que `[Reaction]` est jouable dans un Showdown Open sans porter
     * `[Action]`. L'écrire comme deux appels aurait laissé croire à deux permissions indépendantes.
     *
     * Même stance qu'`isReaction()` sur un artefact absent : `false`. Offrir moins que la règle est
     * sûr, offrir une permission qu'on n'a pas lue serait faux.
     */
    public function isAction(string $cardId): bool
    {
        return $this->carriesKeyword($cardId, self::ACTION_KEYWORD)
            || $this->carriesKeyword($cardId, self::REACTION_KEYWORD);
    }

    /** La lecture commune aux permissions de la 813.3 — un mot-clef nu. */
    private function carriesKeyword(string $cardId, string $keywordId): bool
    {
        $artifact = $this->artifact($cardId);

        foreach (is_array($artifact['abilities'] ?? null) ? $artifact['abilities'] : [] as $ability) {
            if (is_array($ability)
                && ($ability['kind'] ?? null) === 'keyword'
                && ($ability['keywordId'] ?? null) === $keywordId
            ) {
                return true;
            }
        }

        return false;
    }

    /**
     * **Ce que cette carte écoute** (§50, 383.3) — et rien qu'elle n'écoute qu'à moitié.
     *
     * <a id="ecoute"></a>
     * ## Deux contrôles, l'un sur la capacité et l'autre sur la carte
     *
     * **La capacité** doit pouvoir partir (`assertTriggerable()`) *et* son effet doit compiler.
     * Faire partir une capacité dont l'effet ne s'exécute pas produirait un item qui traverse la
     * Chain sans rien faire — le pire des deux mondes, puisqu'il ouvrirait une fenêtre de Reactions
     * pour rien. `Hallowed Tomb` est le cas réel : un `held` parfaitement lisible sur un effet
     * `conditional` que rien ne sait évaluer.
     *
     * **La carte entière** doit compiler aussi, et c'est le contrôle qui mérite qu'on le justifie,
     * parce qu'il refuse des capacités dont il n'y a rien à redire. C'est la discipline
     * `#tout-ou-rien` appliquée à l'écoute : une carte à moitié comprise ne doit pas agir à moitié.
     * `Mel, Newly Awakened` en est l'exemple — son « when you play me, draw 1 » est impeccable, et
     * elle porte à côté une capacité activée et une **static** que ce moteur ne sait pas lire. Faire
     * partir la première en ignorant la troisième serait affirmer que la static ne la modifie pas,
     * ce que rien ici ne sait.
     *
     * **Aujourd'hui les deux contrôles rendent le même verdict sur toutes les cartes atteignables**,
     * et c'est ce qui rend le choix peu coûteux : les six cartes que le contrôle de carte écarte en
     * plus (`Lecturing Yordle`, `Mel` ×2, `Poro Snax`, `Scuttle Crab`) sont des unités et un gear
     * qui ne sont pas jouables, donc rien ne peut les mettre en jeu. Le jour où l'une le devient,
     * elle deviendra écoutante par le même geste.
     *
     * **C'est aussi ce qui rend le cas du battlefield correct.** Une carte jouable passe déjà par
     * `compile()` avant d'être offerte (`RiftboundPlayableCards` `#jouable`) ; un battlefield ou une
     * Legend n'est jamais joué depuis une main, donc **rien d'autre ne le filtrerait** —
     * `Grove of the God-Willow` et `Lady of Luminosity` n'existent en partie que parce que le
     * montage les a posées.
     *
     * Un artefact absent rend `[]` : même stance que partout, une carte dont on ignore ce qu'elle
     * fait n'écoute rien plutôt que d'écouter tout.
     *
     * @return list<TriggerListener>
     */
    public function listeners(string $cardId): array
    {
        if (!$this->compile($cardId)->isExecutable) {
            return [];
        }

        $artifact = $this->artifact($cardId);

        return $this->listenersIn(is_array($artifact['abilities'] ?? null) ? $artifact['abilities'] : []);
    }

    /**
     * **136.2.c / 718.3 — ce que l'EFFECT TEXT de cette carte fait écouter à son porteur.**
     *
     * ```
     * 136.2.b. Effect Text is inactive unless the card with the Effect Text is Attached to another
     *          card.
     * 136.2.c. The abilities in the Effect Text section of a card are appended to the Rules Text of
     *          the card to which the card with the Effect Text is Attached.
     * 718.3.   While in this state, Abilities in the card's Effect Text are appended to the Rules
     *          Text of the Top-Most Card.
     * ```
     *
     * <a id="ecoute-attachee"></a>
     * ## La seconde liste écoute, et elle n'écoute que sous ATTACHEMENT
     *
     * `listeners()` répond « qu'écoute cette carte » ; celle-ci répond « qu'écoute la carte à
     * laquelle celle-ci est attachée ». Les deux ne peuvent pas être une seule méthode, et pas
     * seulement parce que la liste diffère : la 136.2.b rend cette section **inactive** hors
     * attachement, donc son résultat n'a de sens que pour un objet dont
     * `CardInstance::attachedToInstanceId()` n'est pas `null` — c'est
     * `RiftboundTriggerDetector::sources()` qui pose la condition, jamais cette méthode.
     *
     * **Le contrôle de carte de `#ecoute` ne s'applique PAS ici**, et c'est la seule différence de
     * fond entre les deux. `listeners()` refuse une carte à moitié comprise parce qu'elle agirait à
     * moitié en entrant sur le Board ; un Effect Text, lui, n'agit que par l'attache — et l'attache
     * est refusée en amont quand la section n'est pas entièrement honorée
     * (`#effect-text-honore`). Le garde est donc déplacé, pas retiré.
     *
     * @return list<TriggerListener>
     */
    public function effectTextListeners(string $cardId): array
    {
        $artifact = $this->artifact($cardId);

        return $this->listenersIn(array_map(
            self::meIsTheDyingBearer(...),
            is_array($artifact['effectTextAbilities'] ?? null) ? $artifact['effectTextAbilities'] : [],
        ));
    }

    /**
     * <a id="me-est-le-porteur"></a>
     * **136.2.c / 136.2.d / 808.1.c — « *[Deathknell] — Banish ME* » dans un Effect Text** (`The Zero
     * Drive`, task-170) : la capacité est appendue au Rules Text du PORTEUR (718.3), donc « *me* » est
     * le porteur et non l'attaché (136.2.d réserve « *this* » à l'attaché). L'item d'une oreille
     * d'Effect Text porte l'ATTACHÉ en source (`RiftboundTriggerDetector` `#je-suis-le-porteur` —
     * c'est l'artefact qu'il relit, et « *banished with this* » le nomme) ; pour sa PROPRE mort,
     * le porteur est l'objet du fait (808.1.c, « *When I die* » — 383.4.a), et l'antécédent est
     * réécrit vers lui.
     *
     * **Écart nommé** : seule la mort du porteur est lue ainsi — c'est le seul fait dont l'objet
     * EST le porteur sans ambiguïté. Un « *me* » d'Effect Text sous un autre fait (« *When I
     * conquer, buff me* », `sfd-108-221`) vise encore l'attaché : un défaut antérieur, nommé et non
     * corrigé ici (il demanderait que l'item porte le porteur, un champ d'état).
     */
    private static function meIsTheDyingBearer(mixed $ability): mixed
    {
        $trigger = is_array($ability) && ($ability['kind'] ?? null) === 'triggered' && is_array($ability['trigger'] ?? null)
            ? $ability['trigger']
            : null;

        if ($trigger === null || ($trigger['events'] ?? null) !== [GameEvent::PermanentKilled->value]
            || ($trigger['subject']['object'] ?? null) !== self::SELF_ROLE
        ) {
            return $ability;
        }

        $ability['effect'] = self::withMeAsTheEventObject($ability['effect'] ?? null);

        return $ability;
    }

    /** `#me-est-le-porteur` — chaque `target` « *me* » devient l'objet du fait. */
    private static function withMeAsTheEventObject(mixed $node): mixed
    {
        if (!is_array($node)) {
            return $node;
        }

        foreach ($node as $key => $child) {
            $node[$key] = self::withMeAsTheEventObject($child);
        }

        $target = is_array($node['target'] ?? null) ? $node['target'] : null;

        if ($target !== null && ($target['determiner'] ?? null) === self::SELF_DETERMINER
            && is_array($target['reference'] ?? null) && ($target['reference']['role'] ?? null) === self::SELF_ROLE
        ) {
            $node['target']['reference'] = ['role' => self::EVENT_PARAM_ROLE, 'eventParam' => 'object'];
        }

        return $node;
    }

    /**
     * **136.2.b / 434 — ce moteur honore-t-il l'INTÉGRALITÉ de l'Effect Text de cette carte ?**
     *
     * <a id="effect-text-honore"></a>
     * ## C'est le `#grain-action` appliqué à l'attache, et il vient réparer la tranche 2
     *
     * Tant que rien ne pouvait attacher, ignorer la section 136 était **exact** : la 136.2.b la
     * rend inactive, donc il n'y avait rien à honorer (`EffectTextIsNotCompiledTest`). La tranche 2
     * a donné un producteur à l'attache, et cette exactitude est devenue une **perte** — équiper un
     * `Doran's Shield` accorderait `[Tank]` au porteur, que rien n'applique.
     *
     * Le refus se pose donc sur **la plus petite action qui mentirait**, et ce n'est ni la carte
     * (la poser sur le Board ne ment sur rien, 359.2.c) ni le geste d'attache en général : c'est
     * l'**activation d'`[Equip]`**. C'est le cas 2 de `src/Plugin/Riftbound/.agent/moteur/16-grain-du-refus-et-declenchements.md#grain-action` transposé —
     * « la carte est jouable et son Move est refusé » devient « la carte est jouable et son
     * `[Equip]` est refusé ».
     *
     * <a id="le-critere"></a>
     * ## Le critère est « chaque capacité de la section ÉCOUTE », et il est volontairement strict
     *
     * Une capacité de la section 136 a deux façons d'agir dans ce moteur : **écouter** (718.3), ou
     * être une passive qu'un lecteur APPLIQUE sous attachement ({@see EffectTextPassive}, task-170 —
     * le Bonus Damage, une passive amie). Le critère est donc « chaque capacité de la section est un
     * écouteur valide ou une passive appliquée », et tout le reste est refusé :
     *
     * - un `keyword` (`[Tank]`, `[Assault 2]`) n'est pas un écouteur, et surtout aucun lecteur ne
     *   l'applique — `RiftboundPrintedCharacteristics::readKeywords()` écarte cette section
     *   **exprès** (136.2.b), donc l'honorer demanderait d'abord un applicateur ;
     * - un autre `static` (un « *I have* », une condition sur le porteur) n'a pas de lecteur, un
     *   `unresolved` est un trou de grammaire ;
     * - un `triggered` dont l'événement n'a pas d'émetteur est **inerte**, donc pas un écouteur —
     *   et c'est exactement ce qu'on veut : équiper une carte dont le déclenchement ne partira
     *   jamais est le mensonge que ce garde existe pour empêcher.
     *
     * **Une section VIDE est honorée**, et c'est la moitié qui compte : les dix Equipment sans
     * Effect Text (150.2 permet un texte vide, 136.2.a le dit) n'ont rien à honorer.
     */
    public function effectTextIsHonoured(string $cardId): bool
    {
        $artifact = $this->artifact($cardId);
        $abilities = is_array($artifact['effectTextAbilities'] ?? null)
            ? $artifact['effectTextAbilities']
            : [];

        // <a id="ou-une-passive-appliquee"></a>
        // 718.3 (task-170) — une passive de la section est honorée quand un lecteur l'APPLIQUE sous
        // attachement ({@see EffectTextPassive} `#lue-depuis-lattache`) : le Bonus Damage de
        // `Rabadon's Deathcrown`, la passive amie de `Shurelya's Requiem`. Les autres gardent le
        // critère de l'écoute.
        $listening = array_values(array_filter(
            array_map(self::meIsTheDyingBearer(...), $abilities),
            fn (mixed $ability): bool => !is_array($ability) || !EffectTextPassive::isApplied($ability, $this->printed),
        ));

        return count($listening) === count($this->listenersIn($listening));
    }

    /**
     * Les écouteurs d'une **liste** de capacités — la boucle que les deux sections partagent.
     *
     * @param array<mixed> $abilities
     *
     * @return list<TriggerListener>
     */
    private function listenersIn(array $abilities): array
    {
        $listeners = [];
        foreach ($abilities as $index => $ability) {
            if (!is_array($ability)) {
                continue;
            }

            // 828.1.b.1 — un déclenchement peut être NICHÉ sous un `[Empowered] >`, et c'est alors
            // le même écouteur avec une condition d'activité de plus (`TriggerListener`
            // `#dependante`). Il garde le **rang de la capacité englobante** : un `static` n'a
            // qu'un `modifier`, donc le rang reste une adresse (`EmpoweredAbility` `#triggeredIn`).
            $dependent = EmpoweredAbility::isDependentAbility($ability);
            // 812.1.b.1 — la SECONDE enveloppe dépendante qui niche un déclenchement, et c'est le
            // même geste : un `[Legion]` rend Active une déclenchée écrite dans l'artefact, donc
            // l'écouteur est le même avec une condition d'activité de plus ({@see LegionAbility}
            // `#ou-la-condition-se-lit`). Il garde le rang de la capacité englobante.
            $legion = !$dependent && LegionAbility::isDependentAbility($ability);
            // 824.1.b.1 (task-180) — la TROISIÈME enveloppe qui niche un déclenchement : un `[Level N]`,
            // dont le seuil devient la condition de l'oreille ({@see LevelAbility}
            // `#une-declenchee-sous-un-niveau`).
            $level = !$dependent && !$legion && LevelAbility::triggeredIn($ability) !== null;
            $node = match (true) {
                $dependent => EmpoweredAbility::triggeredIn($ability),
                $legion => LegionAbility::triggeredIn($ability),
                $level => LevelAbility::triggeredIn($ability),
                default => $ability,
            };

            if ($node === null || ($node['kind'] ?? null) !== 'triggered') {
                continue;
            }

            try {
                $listener = $this->assertTriggerable($node, (int) $index);

                if ($listener instanceof InertTrigger) {
                    // La capacité ne peut pas partir dans ce moteur (`EventProducer` `#grain`) :
                    // elle n'écoute donc rien. Ne pas l'inscrire est la moitié qui rend l'inertie
                    // vraie — un écouteur enregistré sur un événement que rien n'émet serait
                    // inoffensif aujourd'hui et faux le jour où l'émetteur naîtrait.
                    continue;
                }

                // 383.3.b — le coût de base est retiré avant l'aplatissement, exactement comme dans
                // `compileAbility()` (`#cout-de-base`). Sans ça, une capacité qui en porte un ne
                // serait **jamais inscrite** : son `cost_gated` ferait lever `flatten()`, donc la
                // carte serait jouable (`fromAbilities()` accepte) et son déclenchement muet — le
                // silence exact que `#tout-ou-rien` refuse.
                [, , $effectNode] = $this->triggeredBaseCost($this->triggeredEffectOf($node));
                $this->flatten($effectNode, $this->looksBack($listener));
            } catch (EffectNotCompilable) {
                // Voir `#ecoute` : une capacité à moitié comprise n'écoute pas. Le refus est déjà
                // nommé et compté ailleurs (`riftbound:effects:coverage`), inutile de le relever ici.
                continue;
            }

            // 385.2 — `#le-trash-se-decrit` : la capacité dit elle-même qu'elle agit depuis le Trash.
            if (self::selfDescribesTheTrash($this->triggeredEffectOf($node))) {
                $listener = $listener->fromTheTrash();
            }

            try {
                $threshold = $level ? LevelAbility::conditionOf($ability) : null;
            } catch (EffectNotCompilable) {
                continue;
            }

            // 383.2.c.1 — `#elle-arrive-au-trash` : la clause dont le fait pose la source au Trash.
            foreach ($listener->splitAtTheTrash(self::arrivingInTheTrash($listener)) as $heard) {
                $listeners[] = match (true) {
                    $dependent => $heard->underEmpoweredStatus(),
                    $legion => $heard->underLegionCondition(),
                    $level && $threshold !== null => $heard->underLevelThreshold($threshold),
                    default => $heard,
                };
            }
        }

        return $listeners;
    }

    /**
     * @param array<mixed>         $abilities
     * @param array<string, mixed> $choices 355.15 — les choix déjà figés de l'item, voir `compile()`
     *
     * @return array{effect: CompiledEffect|null, inert: list<InertTrigger>}
     *
     * @throws EffectNotCompilable
     */
    private function fromAbilities(array $abilities, array $choices = [], ?ModeQuestion &$mode = null): array
    {
        $steps = [];
        $inert = [];

        // 812.1.b.1 (task-158) — « *[Legion] — Kill it now instead* » sur un sort
        // ({@see LegionAbility} `#kill-it-now-instead`) : le `[Text]` remplace la dernière instruction.
        $abilities = LevelAbility::instructionsOnASpell(LegionAbility::insteadOnASpell($abilities));
        // 355.1.a / 356.4.f.1 (task-183) — « *If you paid the additional cost, choose … instead* » : la
        // désignation que la décision de l'étape 2 remplace ({@see PaidCostChoiceShape}).
        $abilities = PaidCostChoiceShape::rewrite($abilities, $choices);

        foreach ($abilities as $index => $ability) {
            $steps = [...$steps, ...$this->assertOneAbility($ability, (int) $index, $choices, $mode, $inert)];
        }

        // 820.1.d — un `[Repeat]` PAYÉ à l'étape 2 fait exécuter les instructions une fois de
        // plus, et le compilateur l'écrit (`#repeat-paye`).
        $steps = $this->repeated($steps, $choices, $abilities);

        // Aucune instruction : la carte est exécutable et n'a rien à exécuter (`EffectCompilation`).
        return [
            'effect' => $steps === [] ? null : new CompiledEffect($steps),
            'inert' => $inert,
        ];
    }

    /**
     * <a id="repeat-paye"></a>
     * **820.1.d — ce qu'un `[Repeat]` PAYÉ change : les instructions, une seconde fois.**
     *
     * ```
     * 820.1.b.   … a player may pay to execute the effect of their spells and abilities a second
     *            time.
     * 820.1.d.   … "If you do, execute the instructions of this chain item one additional time
     *            during resolution."
     * 820.2.     … choices must be made at the usual time during the Make Relevant Choices step.
     * 820.2.a.   Choices made for the additional execution do not have to be the same as the
     *            choices made for the initial execution.
     * ```
     *
     * **Une CONCATÉNATION et jamais une boucle dans l'exécuteur** (⚖️ n°2 de la task-82,
     * option A), et c'est la 820.2.a qui décide : les choix de la seconde exécution sont des choix
     * **de plus**, pas les mêmes rejoués. Or tout ce qui pose une question dans ce moteur est clefé
     * par le RANG du pas — la table des cibles ({@see CompiledEffect} `#par-rang`), les modes, les
     * arrêts de résolution. Dédoubler les **rangs** rend donc la salve de la 820.2.a **gratuite** :
     * `target:{rang}` demande naturellement une seconde cible pour la seconde moitié, `mode:{rang}`
     * un second mode, et `RiftboundTargetChoice` ne gagne pas une ligne.
     *
     * L'autre forme — une boucle qui relirait les mêmes choix — aurait demandé de ranger **deux**
     * jeux de choix sous une seule clef de rang, c'est-à-dire de casser la clef qui fait tenir les
     * trois mécanismes ci-dessus.
     *
     * **C'est le même geste que le déroulé d'un `repeat` de grammaire** (`#repeat-se-deroule`) à
     * une différence près, et elle vaut d'être lue : là-bas N est écrit sur la carte et vaut pour
     * **une** instruction, ici N vaut 2 et porte sur l'item **entier** (820.1.d, « *the
     * instructions of this chain item* »).
     *
     * **La compilation reste une fonction pure de (`cardId`, choix)**, donc rien du dédoublement
     * n'est stocké : un snapshot qui porte `choices['repeat'] = true` se relit en recompilant, et
     * c'est ce qui laisse le schéma à sa place.
     *
     * @param list<EffectStep>     $steps
     * @param array<string, mixed> $choices 355.15 — les choix déjà figés de l'item
     * @param array<mixed>         $abilities les capacités de la carte (`#repeatsByTheCardPath`)
     *
     * @return list<EffectStep>
     */
    private function repeated(array $steps, array $choices, array $abilities = []): array
    {
        // 356.2.b.1 — l'absence de déclaration est le cas par défaut ; seul un `true` inscrit à
        // l'étape 2 répète (`AdditionalCost` `#declare-vaut-paye`). 820.1.c.1 / 357.2 (task-191) — un
        // `[Repeat]` à coût non standard se déclare par la clef des coûts de carte
        // ({@see AdditionalCostShape} `#repeat-par-le-cout-de-carte`).
        $paid = ($choices[AdditionalCost::Repeat->value] ?? null) === true
            || (($choices[AdditionalCost::Card->value] ?? null) === true && $this->repeatsByTheCardPath($abilities));

        if (!$paid) {
            return $steps;
        }

        // 820.2.a — la seconde exécution fait ses PROPRES choix, donc un pas qui cite un rang doit
        // citer celui de SA moitié : « *They deal damage equal to their Mights* » lirait sinon les
        // cibles du premier duel ({@see EffectStep} `#les-rangs-dune-seconde-execution`).
        $again = array_map(
            static fn (EffectStep $step): EffectStep => $step->withShiftedRanks(count($steps)),
            $steps,
        );

        return [...$steps, ...$again];
    }

    /**
     * `#repeat-paye` — la carte porte-t-elle un `[Repeat]` déclaré par la clef des coûts de carte ?
     *
     * @param array<mixed> $abilities
     */
    private function repeatsByTheCardPath(array $abilities): bool
    {
        foreach ($abilities as $ability) {
            $node = is_array($ability) && ($ability['kind'] ?? null) === 'additional_cost'
                ? $ability
                : (is_array($ability) ? ($ability['additionalCost'] ?? null) : null);

            if (is_array($node) && AdditionalCostShape::isRepeatPaidByTheCardPath($node)) {
                return true;
            }
        }

        return false;
    }

    /**
     * **Ce qu'UNE capacité de la liste coûte à la jouabilité de sa carte** — le corps de la boucle
     * de `fromAbilities()`, extrait pour qu'un second appelant puisse poser la même question sur
     * une seule capacite ({@see inspectAbility()}).
     *
     * <a id="un-seul-aiguillage"></a>
     * ## Un seul aiguillage, jamais deux
     *
     * Le backlog des mécaniques (`app:mechanics:backlog`) demande « sur quoi CHAQUE capacité de
     * cette carte butte-t-elle ». Le recopier ailleurs aurait produit une seconde lecture des
     * mêmes `kind`, à tenir d'accord avec celle-ci à chaque famille ajoutée — `#jamais-deux-listes`
     * posé sur un aiguillage plutôt que sur une liste. L'extraction ne change rien de ce que la
     * carte répond : `fromAbilities()` appelle cette méthode dans le même ordre et accumule les
     * mêmes pas.
     *
     * `$inert` est passé par référence pour la raison qui le faisait vivre dans la boucle : un
     * déclenchement inerte ne refuse rien mais doit être **compté** (`EventProducer` `#grain`).
     *
     * @param array<string, mixed> $choices
     * @param list<InertTrigger>   $inert
     *
     * @return list<EffectStep> ce que cette capacité ajoute à ce que la CARTE exécute — vide pour
     *                          tout ce qui n'est pas un `spell_effect`, dont les pas ne rejoignent
     *                          jamais ceux de la carte (`compileAbility()` `#une-capacite`)
     *
     * @throws EffectNotCompilable
     */
    private function assertOneAbility(
        mixed $ability,
        int $index,
        array $choices,
        ?ModeQuestion &$mode,
        array &$inert,
    ): array {
        if (!is_array($ability)) {
            throw new EffectNotCompilable(EffectCompilationRefusal::UnsupportedAbility, 'malformed');
        }

        $kind = is_string($ability['kind'] ?? null) ? $ability['kind'] : 'malformed';

        if ($kind === 'keyword') {
            $this->assertIgnorableKeyword($ability);

            return [];
        }

        // 390.5 (task-185) — une capacité liée INSCRITE par sa génératrice (`#la-capacite-liee`) : elle
        // n'écoute ni n'exécute rien par elle-même.
        if ($kind === self::INSCRIBED_KIND) {
            return [];
        }

        if ($kind === 'triggered') {
            // 383.3 — la carte reste jouable si ce moteur sait faire partir sa capacité ET
            // exécuter ce qu'elle fait. C'est ce qui débloque `Yordle Explorer` et `Cloud
            // Drake` : leur texte n'est pas un effet de sort, il attend un événement.
            //
            // **Ses pas ne rejoignent PAS ceux de la carte**, et c'est tout l'objet de
            // `compileAbility()` `#une-capacite` : une capacité déclenchée s'exécute quand sa
            // condition est remplie, jamais quand sa carte résout.
            $verdict = $this->assertTriggerable($ability, (int) $index);

            if ($verdict instanceof InertTrigger) {
                // Décision du 2026-08-16 (`EventProducer` `#grain`) : la capacité ne peut pas
                // partir, donc elle n'est rien — et son EFFET n'est pas examiné, parce qu'un
                // effet qui ne s'exécutera jamais ne peut mentir sur rien. C'est ce qui fait
                // entrer `Traveling Merchant`, dont l'effet est un `cost_gated` que ce moteur
                // ne sait pas porter : le refuser là-dessus refuserait une carte pour un texte
                // qui ne sera jamais lu.
                $inert[] = $verdict;

                return [];
            }

            // 355.5.b — la cible d'une capacité déclenchée ne refuse plus sa carte depuis la
            // task-40 (`#cible-capacite`), mais tout ce que `flatten()` ne sait pas porter la
            // refuse toujours ENTIÈRE, et le contrôle reste ici *en plus* de `listeners()` :
            // ils gardent deux choses différentes — là-bas l'écoute, ici la jouabilité. Ne le
            // mettre que dans `listeners()` rendrait l'unité jouable avec une capacité qui ne
            // partirait jamais, exactement le silence que `#tout-ou-rien` refuse.
            // 383.3.b — le coût de base est retiré de ce qui s'exécute avant d'être aplati
            // (`#cout-de-base`). Le coût lui-même n'est pas gardé ici : la JOUABILITÉ de la
            // carte ne dépend que de savoir qu'il est payable un jour, ce que le refus dit.
            [, , $effectNode] = $this->triggeredBaseCost($this->triggeredEffectOf($ability));
            $this->flatten($effectNode, $this->looksBack($verdict));

            return [];
        }

        if ($kind === 'activated') {
            // 377 / 401-406 — une capacité activée ne s'exécute PAS quand sa carte résout : son
            // contrôleur la déclare quand il veut (378), elle pose son propre item (401.1) et
            // elle est **répétable** (377). Ses pas ne rejoignent donc jamais ceux de la carte,
            // exactement comme ceux d'une déclenchée (`compileAbility()` `#une-capacite`) — les
            // additionner ferait piocher `Renata Glasc` en entrant sur le plateau.
            //
            // Ce qui est vérifié ici est donc la seule chose dont la JOUABILITÉ de la carte
            // dépende : que ce moteur saurait l'activer si on le lui demandait. Sans ce
            // contrôle la carte serait jouable en promettant une capacité qu'aucune offre ne
            // proposerait — le silence que `#tout-ou-rien` refuse.
            $this->assertActivatable($ability);

            return [];
        }

        if ($kind === 'static') {
            // 828 — une passive CONDITIONNÉE au statut Empowered ; 363 — une passive qui
            // s'applique tant que sa source est sur le Board (`#dependent-ability`,
            // `#passive-amie`). Tout autre `static` est refusé par SON NOM.
            $verdict = $this->assertStaticAbility($ability, (int) $index);

            if ($verdict instanceof InertTrigger) {
                $inert[] = $verdict;
            }

            return [];
        }

        if ($kind === 'replacement') {
            // 359.2.c / 359.2.d — l'ÉTAT D'ENTRÉE que la carte écrit sur elle-même : « *I enter
            // ready* », « *This enters exhausted* ». La grammaire le range sous `replacement`
            // parce qu'il remplace bien un défaut, mais ce n'en est pas un au sens de la 370 —
            // {@see EntryStateShape} `#pas-un-replacement` dit pourquoi la distinction décide de
            // l'endroit où le code vit.
            //
            // Elle est ignorée ici comme un mot-clef l'est : ce qui s'exécute quand la carte
            // résout ne change pas d'un iota selon l'état dans lequel elle entre. Ce que `PlayCard`
            // en tire est lu par le MÊME lecteur ({@see EntryStateShape} `#un-seul-lecteur`), donc
            // une forme qui passe ici est exactement une forme que le site d'entrée sait appliquer.
            //
            // Tout autre `watchedEvent` est un vrai Replacement (370.1.c) et garde son refus, SOUS
            // LE NOM DE L'ÉVÉNEMENT qu'il regarde (`#le-nom`).
            //
            // 369.1 / 370.1.b (task-189) — « *If you would reveal cards from a deck, look at the top card
            // first* » ({@see LookBeforeRevealShape}) : ce qui est lu ici est jeté, le passage obligé des
            // révélations relit l'artefact à chaque révélation (363, `RevealFromDeck` `#regarder-dabord`).
            if (LookBeforeRevealShape::isLookBeforeReveal($ability)) {
                LookBeforeRevealShape::assertReadable($ability);

                return [];
            }

            // 187.9 / 369.3 (task-184) — « *As you play me, add the Baron Pit battlefield token … If
            // you do, I enter there* » ({@see EntryLocationTokenShape} `#un-lieu-ajoute`).
            if (EntryLocationTokenShape::isEntryLocationToken($ability)) {
                $this->entryLocationTokenIdIn($ability);

                return [];
            }

            if (!EntryStateShape::reads($ability)) {
                throw new EffectNotCompilable(
                    EffectCompilationRefusal::UnsupportedAbility,
                    'replacement:'.EntryStateShape::nameOf($ability),
                );
            }

            // 363 / 740.1.a — « *Other friendly units enter ready* » ne parle pas de la carte qui
            // la porte : c'est une passive amie, relue au moment où une AUTRE carte entre
            // ({@see \App\Plugin\Riftbound\Game\Layers\FriendlyEntryState} `#option-a`). Les deux
            // formes se distinguent par le SUJET de l'événement regardé, jamais par leur filtre.
            if (EntryStateShape::targetsOthers($ability)) {
                EntryStateShape::readFriendly($ability);

                return [];
            }

            EntryStateShape::read($ability, $this->printed);

            return [];
        }

        if ($kind === 'alternate_play_cost') {
            // 829.1.c.1 — une capacité qui ne dit ni ce que la carte FAIT ni ce qu'elle coûte
            // en plus, mais ce qu'elle coûte **à la place**, depuis une autre zone. Elle est
            // donc ignorée ici comme un mot-clef l'est : ce qui s'exécute quand la carte résout
            // ne change pas d'un iota selon le prix payé (829.1.b.2, « *doesn't change the
            // timing or permissions of the card, only the zone it may be played from* »).
            //
            // Ce que l'offre en tire — le montant et la zone — est lu par le MÊME namer
            // ({@see FlowShape} `#pourquoi-une-classe`), donc une forme qui passe ici est
            // exactement une forme que `flowCostOf()` sait chiffrer.
            $name = FlowShape::nameOf($ability);

            if ($name !== null) {
                throw new EffectNotCompilable(EffectCompilationRefusal::UnsupportedAbility, $name);
            }

            return [];
        }

        if ($kind === 'additional_cost') {
            // 356.2 — une capacité qui ne dit pas ce que la carte FAIT mais ce qu'elle COÛTE. Elle
            // est ignorée ici quand ce moteur sait la chiffrer — un `[Repeat]` lisible (820), qui
            // ne change RIEN à ce que la carte exécute et tout à ce que sa résolution répète
            // (`#repeat-paye`) —, et refusée par son nom sinon ({@see AdditionalCostShape}
            // `#ce-quon-nomme`). La stance d'`alternate_play_cost` juste au-dessus.
            $name = AdditionalCostShape::nameOf($ability, $this->additionalCostReaders());

            if ($name !== null) {
                throw new EffectNotCompilable(EffectCompilationRefusal::UnsupportedAbility, $name);
            }

            return [];
        }

        if ($kind !== 'spell_effect') {
            throw new EffectNotCompilable(EffectCompilationRefusal::UnsupportedAbility, $kind);
        }

        return $this->fromSpellEffect($ability, $choices, $mode);
    }

    /**
     * **828 — l'Empowered Ability, la seule capacité CONTINUE que ce moteur applique.**
     *
     * ```
     * 828.1.b.1. [Empowered] > [Text] is functionally short for "While I have the Empowered status,
     *            this card gains '[Text]'."
     * 828.1.c.   As long as the source has the Empowered status, the Dependent Ability will be
     *            active.
     * 363.       Passive Abilities apply as long as their source is on the board.
     * ```
     *
     * <a id="dependent-ability"></a>
     * ## Ce que cette branche ouvre, et ce qu'elle laisse EXACTEMENT où il était
     *
     * Un `static` était refusé en bloc sous `unsupported_ability: static` — **146 cartes**, le plus
     * gros motif du rapport, et c'est le chantier de la task-43. Cette branche n'en prend qu'une
     * part : celle dont la condition est **nommée par le règlement** et lisible sur l'objet
     * lui-même (441.1.a, un état binaire du Board). Tout `static` qui n'est pas une Dependent
     * Ability garde donc son refus **au mot près**, ce qui est ce qui rend la mesure de cette
     * tranche lisible : la ligne `static` ne bouge que de ce que cette tranche ouvre.
     *
     * C'est le mouvement de la task-35 mot pour mot (`ConditionalInstruction`) : le nœud reste
     * refusé, sa **condition** ne l'est plus quand la règle la nomme — et rien n'a été assoupli.
     *
     * <a id="passive-amie"></a>
     * ## La SECONDE famille depuis la task-43 (tranche 2) — la passive AMIE (363)
     *
     * ```
     * 363.     Passive Abilities are Abilities that apply as long as their source is on the board.
     * 740.1.a. A "friendly" object is an object controlled by the same player.
     * ```
     *
     * Le refus opaque `static` a **disparu** : ce qui n'est pas une Dependent Ability passe par
     * `PassiveAbility::friendlyGrantsIn()`, qui rend les accords d'une passive amie ou lève **en
     * nommant ce qu'elle demanderait d'autre** — sa condition, sa cible, son opération, son
     * montant, sa durée. C'est le mouvement de la task-29 (`activated`, dix familles), de la
     * task-35 (`conditional`, huit lignes) et de la task-41 tranche 2 (`use_restriction`, trois
     * lignes), pour la cinquième fois : un motif qui comptait 167 cartes sous un mot en compte
     * zéro, et chaque ligne qui le remplace dit son travail.
     *
     * **La portée `self` n'est PAS ouverte**, et le motif est mesuré : `PassiveAbility`
     * `#pas-la-portee-self`.
     *
     * <a id="deux-issues-828"></a>
     * ## Trois issues, et la troisième est celle qui rend la carte jouable pour rien
     *
     * - un `[Text]` **applicable** — un accord continu (`EmpoweredAbility::grantsIn()`), lu par le
     *   `LayersResolver` et le `KeywordsResolver` à chaque lecture ;
     * - un `[Text]` **déclenché** (828.1.d) — un écouteur de plus, actif sous condition
     *   (`TriggerListener` `#dependante`) ;
     * - un déclenchement **inerte** — l'événement n'a pas d'émetteur, donc la capacité ne peut pas
     *   partir et ne ment sur rien (`EventProducer` `#grain`). C'est la même issue favorable que la
     *   branche `triggered` connaît depuis le 2026-08-16, et elle passe par le même chemin : le
     *   `InertTrigger` remonte à `fromAbilities()`, qui le compte.
     *
     * @param array<string, mixed> $ability
     *
     * @throws EffectNotCompilable
     */
    private function assertStaticAbility(array $ability, int $abilityIndex): ?InertTrigger
    {
        // 356.2.b.1 / 363 (task-183) — « *If you've played a spell this turn, you may pay [C] as an
        // additional cost to play me* » : une passive qui OFFRE un coût additionnel sous condition
        // (`#un-cout-sous-condition`). Rien à exécuter ici : l'offre et le Total Cost relisent l'artefact.
        if ($this->isConditionalAdditionalCost($ability)) {
            $this->conditionalAdditionalCost($ability);

            return null;
        }

        // 377.2.b (task-167) — « *Use my abilities only while I'm at a battlefield* » n'est pas une
        // passive : c'est la condition d'usage de chaque capacité activée de la carte, posée par
        // `activations()` ({@see UseMyAbilitiesShape} `#toutes-mes-capacites`). Rien à exécuter ici.
        if (UseMyAbilitiesShape::isUseRestriction($ability)) {
            return null;
        }

        // 477.2.a (task-171) — une passive qui ACCORDE une capacité activée ({@see
        // GrantedActivationShape} `#la-capacite-accordee`) : la population se lit, et la capacité
        // accordée doit être activable par ce moteur, sans quoi l'offre la sauterait en silence.
        if (GrantedActivationShape::isGrant($ability)) {
            GrantedActivationShape::populationIn($ability);
            $this->assertActivatable(GrantedActivationShape::grantedIn($ability));

            return null;
        }

        if (!EmpoweredAbility::isDependentAbility($ability)) {
            // 356.3 / 356.4 — une passive qui ne dit pas ce qu'une carte FAIT mais ce qu'elle
            // COÛTE. C'est une famille à part et pas un accord continu : elle ne pèse sur aucune
            // couche de la 477, donc elle a son lecteur, ses refus nommés et son propre résolveur
            // ({@see CostModifierShape} `#un-seul-namer`). Elle est routée AVANT la passive amie,
            // sans quoi `assertIsModifier()` la refuserait sous le mot `cost_modifier` et les
            // seize formes qu'elle recouvre resteraient indistinguables.
            if (CostModifierShape::isCostAbility($ability)) {
                // Ce qui est rendu ici est jeté, pour la raison qui vaut pour les deux autres
                // passives : `CostResolver` relit l'artefact à chaque calcul de coût (131.4,
                // {@see CostModifier} `#derive-jamais-stocke`), et garder le résultat en ferait
                // une seconde source à tenir d'accord.
                CostModifierShape::modifiersIn($ability, $this->printed);

                return null;
            }

            // 824 — la SECONDE Dependent Ability, routée APRÈS la passive de coût (un `[Level N]`
            // qui remise est une passive de COÛT, lue ci-dessus) et AVANT la passive amie : sa
            // condition est une comparaison, que `PassiveAbility` refuserait sous
            // `static:condition:comparison` — un motif qui dit la forme du nœud et pas le travail.
            // Ce qui est rendu ici est jeté, comme pour les deux autres passives.
            if (LevelAbility::isDependentAbility($ability)) {
                // 824.1.b.1 / 383.2.c.1 (task-180) — un `[Text]` DÉCLENCHÉ : le chemin de `[Legion]`
                // mot pour mot, le seuil posé sur l'oreille par `listenersIn()`
                // ({@see LevelAbility} `#une-declenchee-sous-un-niveau`).
                $triggered = LevelAbility::triggeredIn($ability);

                if ($triggered !== null) {
                    LevelAbility::conditionOf($ability);
                    $verdict = $this->assertTriggerable($triggered, $abilityIndex);

                    if ($verdict instanceof InertTrigger) {
                        return $verdict;
                    }

                    [, , $effectNode] = $this->triggeredBaseCost($this->triggeredEffectOf($triggered));
                    $this->flatten($effectNode, $this->looksBack($verdict));

                    return null;
                }

                // 824.1.b.1 / 429.2 (task-180) — un `[Text]` qui est une capacité d'`[Add]` : servi
                // par le geste `add:` de sa source sous le seuil ({@see RiftboundActivatedAdds}
                // `#un-add-de-niveau`). Toute autre activée garde son refus par sa sorte.
                $activated = LevelAbility::activatedIn($ability);

                if ($activated !== null && RiftboundActivatedAdds::addOf($activated) !== null) {
                    LevelAbility::conditionOf($ability);

                    return null;
                }

                // 054.1 / 824 — un niveau qui INTERDIT au lieu d'accorder (`Master Yi,
                // Unstoppable`). Le même aiguillage qu'un cran plus bas, posé une couche plus
                // haut : `grantsIn()` le refuserait sous `static:level:operation:
                // restrict_permission`, un mot qui ne dit ni le droit ni le site à écrire.
                if (PassiveAbility::isRestriction($ability)) {
                    LevelAbility::restrictionsIn($ability);

                    return null;
                }

                // 824.1.b.1 + 363 (task-186) — « *Your units have +1 [M]* » : une passive AMIE sous
                // le seuil ({@see LevelAbility} `#une-population-sous-un-niveau`).
                if (LevelAbility::targetsAPopulation($ability)) {
                    LevelAbility::friendlyGrantsIn($ability, $this->printed);

                    return null;
                }

                LevelAbility::grantsIn($ability);

                return null;
            }

            // 812 — la TROISIÈME Dependent Ability, routée APRÈS la passive de coût et le niveau et
            // AVANT la passive amie : `PassiveAbility::friendlyGrantsIn()` la refuserait sous
            // `static:triggered`, un mot qui dit la forme du nœud et pas le travail
            // ({@see LegionAbility} `#la-forme-dempowered`).
            //
            // **Seule la forme DÉCLENCHÉE est routée ici**, et c'est un écart délibéré au cadrage :
            // les trois `[Legion]` du corpus dont le `[Text]` n'est pas une déclenchée gardent leurs
            // refus actuels, qui disent chacun le travail que leur forme demande
            // (`#un-text-qui-nest-pas-une-declenchee`).
            if (LegionAbility::isDependentAbility($ability)) {
                $triggered = LegionAbility::triggeredIn($ability);

                if ($triggered !== null) {
                    $verdict = $this->assertTriggerable($triggered, $abilityIndex);

                    if ($verdict instanceof InertTrigger) {
                        return $verdict;
                    }

                    // 383.3.b — le coût de base est retiré avant l'aplatissement, comme dans les
                    // trois autres chemins d'une capacité déclenchée (`#cout-de-base`).
                    [, , $effectNode] = $this->triggeredBaseCost($this->triggeredEffectOf($triggered));
                    $this->flatten($effectNode, $this->looksBack($verdict));

                    return null;
                }
            }

            // 421.2.a / 002 — le COÛT d'un Hide qu'une carte écrit à la place du `[A]` de la
            // 811.1.b, routé ici pour le motif des voisines : `ContinuousGrantShape::
            // assertIsModifier()` le refuserait sous `static:cost_gated`, un mot qui recouvre cinq
            // cartes et autant de chantiers. Ce qui est rendu ici est jeté — {@see HideCostShape}
            // `#rien-nest-stocke` relit l'artefact à chaque question de coût (131.4).
            if (HideCostShape::isHideCost($ability)) {
                HideCostShape::costIn($ability);

                return null;
            }

            // 370 — le Replacement de MORT, routé AVANT la passive qui interdit et pour le même
            // motif : `ContinuousGrantShape::assertIsModifier()` le refuserait sous
            // `static:would_instead`, un mot qui recouvre sept cartes, trois événements et deux
            // chantiers distincts. Ce qui est rendu ici est jeté, comme partout dans cette méthode
            // — {@see \App\Plugin\Riftbound\Game\Replacement\DeathReplacements} relit
            // l'artefact à chaque mort (363).
            // 713 — le BONUS DAMAGE, routé avant le Replacement de mort et pour le motif de
            // toutes ses voisines : `ContinuousGrantShape::assertIsModifier()` le refuserait sous
            // `static:bonus_damage_modifier`, un mot qui dit la forme du nœud et pas le travail.
            // Ce qui est rendu ici est jeté, comme partout dans cette méthode —
            // {@see \App\Plugin\Riftbound\Game\Damage\BonusDamage} relit l'artefact à chaque
            // Deal (363).
            // <a id="copier-le-texte-du-porteur"></a>
            // 136.2.c / 718.3 / 477.1.b (task-190, ⚖️ n°1 en A) — « *As this is attached to a unit, copy
            // that unit's text to this Equipment's effect text* » (`Svellsongur`) : la forme est lue
            // au nœud près ({@see CopyTextShape}), puis JETÉE comme toutes ses voisines — le porteur a
            // alors son texte deux fois, et c'est {@see TextCopies} `#la-source-unique` qui le dit à
            // chaque lecteur, relu à chaque lecture. Rien n'est stocké : détaché, la copie cesse.
            if (CopyTextShape::isCopyText($ability)) {
                CopyTextShape::assertReadable($ability);

                return null;
            }

            if (BonusDamageShape::isBonusDamage($ability)) {
                BonusDamageShape::modifiersIn($ability);

                return null;
            }

            // 363 / 429 (task-170) — « *Your Gold [Add] an additional [1]* » ({@see ResourceBonusShape}) :
            // jeté ici, relu à chaque `[Add]` par `EffectExecutor` `#ladd-et-son-bonus`.
            if (ResourceBonusShape::isResourceBonus($ability)) {
                ResourceBonusShape::read($ability, $this->printed, $this->tokens);

                return null;
            }

            if (DeathReplacementShape::isDeathReplacement($ability)) {
                DeathReplacementShape::replacementsIn($ability);

                return null;
            }

            // 740.3.a / 466.1.a.2 (task-157) — « *If a combat where you are the attacker ends in a
            // tie, recall ALL units instead* » ({@see CombatTieReplacementShape}), appliqué par le 3d
            // du Combat Cleanup.
            if (CombatTieReplacementShape::isTieReplacement($ability)) {
                CombatTieReplacementShape::assertReadable($ability);

                return null;
            }

            // 194.3.a (task-159) — « *Increase the points needed to win the game by 1* »
            // ({@see VictoryScoreShape}) : ce qui est rendu est jeté, `VictoryScore` relit l'artefact
            // à chaque question (363).
            if (VictoryScoreShape::isVictoryScoreModifier($ability)) {
                VictoryScoreShape::increaseIn($ability);

                return null;
            }

            // 137.3 / 477.3.d (task-166) — « *Each Equipment attached to me gives double its base
            // Might bonus* » ({@see AttachedMightBonusShape}) : ce qui est rendu est jeté,
            // `LayersResolver` relit l'artefact à chaque calcul de Might (363).
            if (AttachedMightBonusShape::isAttachedMightBonus($ability)) {
                AttachedMightBonusShape::factorIn($ability);

                return null;
            }

            // 054.1 / 363 — la passive qui INTERDIT, routée avant la passive amie parce qu'elle
            // n'accorde rien : `ContinuousGrantShape::grantOf()` la refuserait sous
            // `static:operation:restrict_permission`, un mot qui recouvrait 19 cartes et treize
            // droits distincts. Ce qui est rendu ici est jeté, comme partout dans cette méthode —
            // {@see PermissionRestrictions} relit l'artefact à chaque question.
            if (PassiveAbility::isRestriction($ability)) {
                PassiveAbility::restrictionsIn($ability, $this->printed);

                return null;
            }

            // 355.2.b / 144.4 — la passive qui ACCORDE un droit, routée juste après celle qui en
            // retire un et pour le même motif : `ContinuousGrantShape::grantOf()` la refuserait
            // sous `static:operation:grant_permission`, un mot qui recouvre 12 cartes et huit
            // droits distincts. Ce qui est rendu ici est jeté — {@see PermissionGrants} relit
            // l'artefact à chaque question.
            if (PassiveAbility::isPermissionGrant($ability)) {
                PassiveAbility::permissionGrantsIn($ability, $this->printed);

                return null;
            }

            // 355.2.b — la SECONDE grammaire du même droit : « *You may play me to an open
            // battlefield* », que la grammaire écrit en modificateur `optional` plutôt qu'en
            // `permissionId` ({@see OptionalPlayShape} `#deux-grammaires-un-fait`). Routée juste
            // après l'accord nommé parce qu'elle rend le même `PassiveGrant` ; sans elle,
            // `ContinuousGrantShape::assertIsModifier()` la refuserait sous `static:optional`, un
            // mot qui recouvre 9 nœuds et trois chantiers distincts. Ce qui est rendu ici est jeté
            // — {@see \App\Plugin\Riftbound\Game\Layers\PermissionGrants} relit l'artefact.
            if (OptionalPlayShape::isOptionalPlay($ability)) {
                OptionalPlayShape::permissionGrantsIn($ability);

                return null;
            }

            // 805 / 363 (task-164) — `[Accelerate]` accordé aux unités jouées hors de la main
            // ({@see AccelerateGrantShape} `#un-mot-clef-qui-ne-sert-quau-jeu`). Ce qui est rendu est
            // jeté — {@see \App\Plugin\Riftbound\Game\Play\PlayPermissions::grantsAccelerate()} relit.
            if (AccelerateGrantShape::isAccelerateGrant($ability)) {
                AccelerateGrantShape::permissionGrantsIn($ability);

                return null;
            }

            // 819 / 366.2.a (task-165) — `[Quick-Draw]` accordé aux Equipment en main, le second
            // mot-clef du même site ({@see QuickDrawGrantShape} `#un-mot-clef-lu-en-main`).
            if (QuickDrawGrantShape::isQuickDrawGrant($ability)) {
                QuickDrawGrantShape::permissionGrantsIn($ability);

                return null;
            }

            // 477.2 (task-149) — la passive qui EMPRUNTE des capacités (`Heimerdinger`), routée ici
            // pour le motif des précédentes : `ContinuousGrantShape` la refuserait sous
            // `static:operation:grant_ability_pool`. Ce qui est rendu est jeté —
            // {@see RiftboundActivations} relit l'artefact à chaque offre (363).
            if (BorrowedAbilitiesShape::isPool($ability)) {
                BorrowedAbilitiesShape::lendersIn($ability);

                return null;
            }

            // 383.1 — la passive qui AMPLIFIE un déclenchement, routée ici pour le motif des trois
            // précédentes : `ContinuousGrantShape::assertIsModifier()` la refuserait sous
            // `static:trigger_amplifier`, un mot qui recouvre 5 cartes et trois textes. Ce qui est
            // rendu ici est jeté — {@see RiftboundTriggerDetector} relit l'artefact à chaque
            // détection (363).
            if (TriggerAmplifierShape::isAmplifier($ability)) {
                TriggerAmplifierShape::amplifiersIn($ability);

                return null;
            }

            // 816.1.c / 359.3.f.1 (task-182) — son jumeau négatif, « *Your [Temporary] effects at my
            // battlefield don't trigger* » ({@see TriggerSuppressorShape}). Ce qui est rendu est jeté —
            // `suppressedKeywordsOf()` relit l'artefact à chaque Beginning Phase.
            if (TriggerSuppressorShape::isSuppressor($ability)) {
                TriggerSuppressorShape::suppressedIn($ability);

                return null;
            }

            // 204.4 / 144.3 (task-184) — un coût appliqué au Move SIMULTANÉ, que ce moteur n'offre
            // pas : il n'est jamais dû ({@see AppliedCostShape} `#une-action-que-le-moteur-noffre-pas`).
            if (AppliedCostShape::isAppliedCost($ability)) {
                AppliedCostShape::assertInert($ability);

                return null;
            }

            // 363 — la passive AMIE, et tout ce que ce moteur ne sait pas appliquer refusé par son
            // nom (`#passive-amie`). Ce qui est rendu ici est jeté, pour la raison qui vaut déjà
            // pour la Dependent Ability : le résolveur relit l'artefact à chaque lecture de Might
            // (`ContinuousGrant` `#derive-jamais-stocke`), et garder le résultat en ferait une
            // seconde source à tenir d'accord.
            PassiveAbility::friendlyGrantsIn($ability, $this->printed);

            return null;
        }

        $triggered = EmpoweredAbility::triggeredIn($ability);

        if ($triggered === null) {
            // Le `[Text]` accorde quelque chose en continu : il suffit de savoir qu'on saura
            // l'appliquer. Ce qui est rendu ici est jeté — le résolveur relit l'artefact à chaque
            // lecture (`ContinuousGrant` `#derive-jamais-stocke`), et c'est cette relecture qui est
            // la seule source. Garder le résultat en ferait une seconde, à tenir d'accord.
            EmpoweredAbility::grantsIn($ability);

            return null;
        }

        $verdict = $this->assertTriggerable($triggered, $abilityIndex);

        if ($verdict instanceof InertTrigger) {
            return $verdict;
        }

        // 383.3.b — le coût de base est retiré avant l'aplatissement, comme dans les deux autres
        // chemins d'une capacité déclenchée (`#cout-de-base`).
        [, , $effectNode] = $this->triggeredBaseCost($this->triggeredEffectOf($triggered));
        $this->flatten($effectNode, $this->looksBack($verdict));

        return null;
    }

    /**
     * **383.2.c — la condition d'un déclenchement doit pouvoir être évaluée**, et ce moteur en
     * évalue exactement trois choses : l'événement, le siège, et le **sujet**.
     *
     * Tout le reste est refusé nommément — la condition supplémentaire de la 383.2.a.1 (« *if I'm
     * at a battlefield* »), les filtres sur ce qui a déclenché, la logique entre plusieurs
     * événements, et un événement que ce moteur n'émet pas. Le dernier est le plus important à
     * refuser : une capacité qui écoute `conquered` ne se déclencherait **jamais**, en silence, et
     * la carte serait jouable en promettant un texte qui ne s'exécute pas.
     *
     * <a id="deux-issues"></a>
     * ## Deux issues favorables, et non une — décision du 2026-08-16
     *
     * Un `TriggerListener` dit « cette capacité peut partir, voici ce qu'il faut comparer ». Un
     * `InertTrigger` dit l'inverse — « elle ne peut pas partir » — et c'est **aussi** une issue
     * favorable pour la carte, parce qu'une capacité qui ne part jamais ne peut mentir sur rien
     * (`EventProducer` `#grain`). Le refus, lui, garde son mot : il reste réservé à ce qui
     * mentirait.
     *
     * @param array<string, mixed> $ability
     *
     * @throws EffectNotCompilable
     */
    private function assertTriggerable(array $ability, int $abilityIndex): TriggerListener|InertTrigger
    {
        $trigger = is_array($ability['trigger'] ?? null) ? $ability['trigger'] : [];

        // 383 — un filtre sur ce qui a déclenché est une restriction que rien n'appliquerait, à
        // UNE famille près depuis la task-75 : l'ordinal de la 383.1, que le registre du tour
        // porte désormais (`ordinalFilter()`). Tout le reste est refusé **par son genre**, et
        // AVANT le `logic` (`assertEventLogic()`) — cet ordre décide de ce qui est vrai là-bas :
        // un `or` qui l'atteint ne relie que la clef `events`.
        [$filterOrdinal, $matchesFilter, $firstOfTheGame] = $this->triggerFilters(
            $trigger['filters'] ?? null,
            $trigger['events'] ?? null,
        );

        // <a id="la-condition-dune-declenchee"></a>
        // 383.2.a — ⚖️ n°1 de la task-118 (option A) : le « *if* » d'une déclenchée est lu ICI, au
        // même rang que le refus en bloc qu'il remplace, et il descend sur le `TriggerListener`
        // pour être relu à la DÉTECTION ({@see TriggerConditionShape}). La position n'a pas bougé
        // d'un cran exprès : lire la condition plus bas ferait qu'une carte à condition illisible
        // ET à événement non émis deviendrait INERTE au lieu d'être refusée, donc une ligne de
        // couverture changerait de colonne sans qu'une mécanique ait été écrite.
        // 383.2.a.1 — le « *if* » que la grammaire a rangé dans l'EFFET et que la règle met dans la
        // Condition, quand il parle du Battlefield du FAIT ({@see TriggerEventConditionShape}
        // `#pourquoi-un-relevement`). Le `then` est compilé à la place du `conditional` par
        // `triggeredEffectOf()`, qui interroge le MÊME prédicat.
        $hoisted = TriggerEventConditionShape::hoistable($ability);

        try {
            $condition = TriggerConditionShape::read(
                $hoisted['condition'] ?? $ability['condition'] ?? null,
                $this->printed,
                $this->might,
                readsTheEventsLocation: $hoisted !== null,
            );

            // 190.6.a (task-187) — la condition de la capacité ET celle relevée (`TriggerEventConditionShape`
            // `#sous-le-controle-du-lieu`) : les deux tiennent à la détection.
            if ($hoisted !== null && ($ability['condition'] ?? null) !== null && $condition !== null) {
                $own = TriggerConditionShape::read($ability['condition'], $this->printed, $this->might);
                $condition = $own === null ? $condition : new AllOf([$own, $condition]);
            }
        } catch (UnreadableExistence $refusal) {
            throw new EffectNotCompilable(
                EffectCompilationRefusal::UnsupportedTrigger,
                'condition:'.$refusal->detail,
            );
        }

        if (($ability['permissiveKeywordIds'] ?? []) !== []) {
            throw new EffectNotCompilable(EffectCompilationRefusal::UnsupportedTrigger, 'permissive');
        }

        $this->assertEventLogic($trigger);

        $events = is_array($trigger['events'] ?? null) ? $trigger['events'] : [];
        if ($events === []) {
            throw new EffectNotCompilable(EffectCompilationRefusal::UnsupportedTrigger, 'no_event');
        }

        $listened = [];
        $unemitted = [];
        foreach ($events as $event) {
            $emitted = GameEvent::emitted((string) $event);
            if ($emitted === null) {
                $unemitted[] = (string) $event;

                continue;
            }
            $listened[] = $emitted;
        }

        if ($unemitted !== []) {
            return $this->inertOrRefused($unemitted, $listened, $abilityIndex);
        }

        $role = $this->triggerRole($trigger['reference'] ?? null);

        // <a id="each-player-dune-phase"></a>
        // 315.2 — « *At the start of EACH PLAYER's Beginning Phase* » (task-155) : une seule phase
        // commence, celle du joueur du tour, donc « *each player's* » dit « peu importe de qui »
        // (`GameEvent::BeginningPhaseStarted` `#le-siege-est-celui-du-TOUR`) — la réponse
        // d'`any_player`. Bornée à ce seul événement : ailleurs, `each_player` demanderait un lot par
        // siège que rien ne produit (`#role-any-player`).
        if ($role === self::EACH_PLAYER_ROLE && $listened === [GameEvent::BeginningPhaseStarted]) {
            $role = self::ANY_PLAYER_ROLE;
        }

        if (!in_array($role, self::MATCHABLE_ROLES, true)) {
            throw new EffectNotCompilable(
                EffectCompilationRefusal::UnsupportedTrigger,
                'role:' . (is_string($role) ? $role : 'none'),
            );
        }

        $listener = $this->subject(
            $trigger['subject'] ?? null,
            $abilityIndex,
            $listened,
            (string) $role,
            $filterOrdinal,
            $trigger['reference'] ?? null,
            $matchesFilter,
            $firstOfTheGame,
        );

        $alternatives = is_array($trigger['alternatives'] ?? null) ? array_values($trigger['alternatives']) : [];

        if ($alternatives !== []) {
            $listener = $listener->withAlternatives($this->alternativeListeners($alternatives, $abilityIndex));
        }

        // 383.1 / 315 (task-185) — « *the first time … during your Beginning Phase* » (`TriggerListener`
        // `#pendant-ta-phase`).
        $ordinalPhase = $filterOrdinal === null ? null : $this->ordinalPhaseOf($trigger['filters'] ?? null);

        if ($ordinalPhase !== null) {
            $listener = $listener->withOrdinalPhase($ordinalPhase);
        }

        // 383.3.e — « *Once each turn, when …* » (`#une-fois-par-tour`).
        $perTurn = $this->triggerUsesPerTurn($ability);

        if ($perTurn !== null) {
            $listener = $listener->withPerTurn($perTurn);
        }

        // 383.2.a — la condition porte sur la Condition ENTIÈRE, clauses comprises, donc elle est
        // posée après elles et jamais dans l'une d'elles ({@see TriggerListener} `#la-condition`).
        $listener = $condition === null ? $listener : $listener->withCondition($condition);

        // 190.6.c (task-187) — le joueur que la capacité nomme la contrôle ({@see ChooserControlsShape}).
        return ($ability[ChooserControlsShape::MARK] ?? false) === true ? $listener->controlledByThePlayerOfEvent() : $listener;
    }

    /**
     * <a id="une-fois-par-tour"></a>
     * **383.3.e — une déclenchée bornée à N départs par tour** (task-184, `Pyke, Returned`), ou
     * `null` quand la carte n'en borne rien.
     *
     * ```
     * 383.3.e.1. Such a Triggered Ability will only be performed the specified number of times
     *            each turn. If its trigger condition would be fulfilled and it has already been
     *            performed that many times, it does not trigger.
     * 383.3.e.2. If the Triggered Ability says "you may" … as the first part of its effect, its
     *            controller has the choice of whether or not it is performed.
     * ```
     *
     * Le détecteur note la capacité À SON DÉPART ({@see TriggerListener} `#n-fois-par-tour`), ce qui
     * vaut « *performed* » tant que rien ne peut la défaire entre les deux. Deux choses le peuvent, et
     * elles ne sont pas traitées pareil :
     *
     * - un « *you may* » EN TÊTE (383.3.e.2) : décliner fait qu'elle n'a pas été accomplie, et un
     *   second fait du même tour doit pouvoir la redemander — la noter au départ ferait MOINS que la
     *   carte sur une question que le corpus pose réellement, donc c'est refusé par son nom
     *   (`use_restriction:optional`), la stance de la 383.3.e.2.b ;
     * - une cible qui manque (383.3.a.2) : la capacité est retirée « *to have not triggered* » et la
     *   note la tient quand même pour partie — c'est MOINS que la carte, jamais plus, et aucune
     *   déclenchée bornée du corpus ne cible (zéro occupant, mesuré).
     *
     * Toute autre borne — une autre fréquence, un `purposes`, une condition d'usage — refuse par son
     * nom : la 378 parle des activées, et aucune déclenchée du corpus n'en écrit.
     *
     * @param array<string, mixed> $ability
     *
     * @throws EffectNotCompilable
     */
    private function triggerUsesPerTurn(array $ability): ?int
    {
        $restriction = $ability['useRestriction'] ?? null;

        if ($restriction === null) {
            return null;
        }

        if (!is_array($restriction) || ($restriction['frequency'] ?? null) !== 'once_per_turn'
            || ($restriction['purposes'] ?? null) !== null || ($restriction['condition'] ?? null) !== null
        ) {
            throw new EffectNotCompilable(EffectCompilationRefusal::UnsupportedTrigger, 'use_restriction:shape');
        }

        $effect = $ability['effect'] ?? null;

        if (is_array($effect) && ($effect['kind'] ?? null) === 'optional') {
            throw new EffectNotCompilable(EffectCompilationRefusal::UnsupportedTrigger, 'use_restriction:optional');
        }

        return 1;
    }

    /**
     * <a id="alternatives"></a>
     * **383.2.a — les AUTRES clauses de la même Condition** (schéma CardAst 2.159,
     * [ADR 0057](../../../../docs/adr/0057-schema-cardast-2-159-les-conditions-composees.md)).
     *
     * ```
     * 383.2.    Triggered Abilities have a Condition and an Effect.
     * 383.2.a.  The Condition is the clause with When, At, or the Nth Time.
     * 383.3.a.3 … Ornn, Blacksmith reads "When you play me or when I hold, …" …
     * ```
     *
     * **La MÊME fonction, une boucle** : une alternative traverse `subject()` comme la clause de
     * tête, avec son propre `reference` et ses propres événements. Écrire une seconde lecture
     * aurait produit deux idées de « ce qu'un sujet lisible est », et c'est exactement ce que
     * `TriggerListener` `#pourquoi-typé` interdit.
     *
     * **CE QUI BUTE PORTE LE RANG DE LA CLAUSE QUI BUTE** — `alt:{n}:` devant le détail, le code de
     * refus inchangé. Une carte refusée pour sa seconde clause et une carte refusée pour sa
     * première ne sont pas le même chantier, et un compte qui les confondrait ferait croire qu'une
     * mécanique en débloque deux fois plus.
     *
     * **Une alternative n'a pas de `filters[]`** : la grammaire ne les remplit que sur la clause de
     * tête (l'assembleur y met un paramètre d'événement et l'ordinal de la 383.1), donc l'ordinal
     * d'une alternative arrive par ses `restrictions`, où `circumstances()` le lit déjà.
     *
     * @param list<mixed> $alternatives
     *
     * @return list<TriggerListener>
     *
     * @throws EffectNotCompilable
     */
    private function alternativeListeners(array $alternatives, int $abilityIndex): array
    {
        $listeners = [];

        foreach ($alternatives as $rank => $alternative) {
            $prefix = 'alt:' . $rank . ':';

            if (!is_array($alternative)) {
                throw new EffectNotCompilable(EffectCompilationRefusal::UnsupportedTrigger, $prefix . 'malformed');
            }

            $events = is_array($alternative['events'] ?? null) ? $alternative['events'] : [];
            $listened = [];
            foreach ($events as $event) {
                $emitted = GameEvent::emitted((string) $event);
                if ($emitted === null) {
                    // Pas d'`InertTrigger` ici, et c'est la 383.1 : une clause qui ne peut jamais
                    // être remplie n'empêche pas les AUTRES de l'être, donc la capacité n'est pas
                    // inerte — elle est incomplète. `#grain` demande alors un refus, jamais une
                    // capacité qui part sur la moitié de sa Condition.
                    throw new EffectNotCompilable(
                        EffectCompilationRefusal::UnemittedEvent,
                        $prefix . (string) $event,
                    );
                }
                $listened[] = $emitted;
            }

            if ($listened === []) {
                throw new EffectNotCompilable(EffectCompilationRefusal::UnsupportedTrigger, $prefix . 'no_event');
            }

            $role = $this->triggerRole($alternative['reference'] ?? null);
            if (!in_array($role, self::MATCHABLE_ROLES, true)) {
                throw new EffectNotCompilable(
                    EffectCompilationRefusal::UnsupportedTrigger,
                    $prefix . 'role:' . (is_string($role) ? $role : 'none'),
                );
            }

            try {
                $listeners[] = $this->subject(
                    $alternative['subject'] ?? null,
                    $abilityIndex,
                    $listened,
                    (string) $role,
                    null,
                    $alternative['reference'] ?? null,
                    null,
                );
            } catch (EffectNotCompilable $refusal) {
                throw new EffectNotCompilable($refusal->refusal, $prefix . $refusal->detail);
            }
        }

        return $listeners;
    }

    /**
     * **383.1 — « *the [Nth] time … each turn* », la SEULE famille de `filters[]` que ce moteur
     * lise**, et le genre de chacune des autres en refus.
     *
     * <a id="ordinal"></a>
     * ## Ce qui l'a débloquée est un état, pas une lecture
     *
     * La task-71 refusait cette famille sous « *un compteur par tour, que rien ne porte* » ; le
     * registre du tour existe depuis le schéma 1.35
     * ({@see \App\Plugin\Riftbound\Game\Trigger\TurnLedger}), donc « combien de fois ce fait
     * s'est-il produit avant celui-ci » est une question qu'on peut poser. Le compte lui-même vit
     * dans le détecteur, ce qui est la frontière habituelle : la compilation lit un artefact, le
     * détecteur lit un plateau.
     *
     * ## Quatre refus, chacun nommé par ce qui le fermerait
     *
     * | Ce que porte le filtre | Ici |
     * |---|---|
     * | `scope: this_turn` | accepté — c'est ce que le registre porte |
     * | `scope: this_game` | accepté pour la seule « *first Beginning Phase* » (`#la-premiere-de-la-partie`), refusé ailleurs |
     * | `phase` non nul (1 carte) | refusé : « *during your Beginning Phase* » est une circonstance de la famille C (`window`), qui ne connaît que le Showdown et le Combat |
     * | `eventId` qui ne nomme pas l'événement écouté | refusé : le compte porterait sur un autre fait que celui qui déclenche |
     * | tout autre `kind` | refusé **par son genre** |
     *
     * <a id="matches-filter"></a>
     * ## `matches_filter` est un FILTRE DE SUJET écrit à l'ancienne (task-80)
     *
     * « *When you play a **spell*** » s'écrit deux fois dans le même artefact : dans
     * `subject.filter` depuis le schéma 2.150, et dans `filters[]` sous la forme qu'une grammaire
     * d'avant la 71 produisait — `{kind: matches_filter, of: {role: event_param, eventParam:
     * card}, filter: …}`. Ce n'est pas une seconde question : c'est la MÊME phrase, et **16 des 17
     * nœuds du corpus portent le filtre du sujet au caractère près**.
     *
     * Le compilateur le lit donc comme un sujet, par le même `TargetRequirement`
     * (`#jamais-deux-listes`), et **contrôle l'égalité plutôt que de la supposer** : un
     * `matches_filter` qui dirait autre chose que le sujet est refusé par son nom
     * (`filters:matches_filter:differs`). Le 17e (`unl-215-219`) a un `subject.filter` **nul** et
     * porte tout dans `filters[]` : celui-là est ADOPTÉ comme filtre de sujet, ce qui est la même
     * lecture prise par l'autre bout.
     *
     * **Ce qui reste refusé par son nom** : un `of.role` autre qu'`event_param` — une liaison vers
     * un pas d'effet (`target_binding`) filtre le **résultat** d'une instruction et pas un
     * participant —, et un `eventParam` autre que `card`/`unit`, qui nommerait une charge utile
     * qu'`EmittedEvent` ne porte pas (task-71, famille F).
     *
     * **Un `eventId` qui NOMME l'événement écouté est accepté et ne dit rien de plus** : la 383.1
     * compte les occurrences du fait qui déclenche, donc le redire est une redondance de grammaire
     * et non une seconde question. Il n'est accepté que si la capacité n'écoute qu'UN fait — avec
     * un `or` (383.2.a), « le Nième » deviendrait ambigu entre deux compteurs.
     *
     * @param list<mixed>|null $events les identifiants d'événements écoutés, tels que l'artefact les porte
     *
     * @return array{int|null, array<string, mixed>|null, bool} le rang de la 383.1, le `SelectorFilterNode` d'un
     *                                                        `matches_filter`, et la première Beginning Phase de la
     *                                                        partie (`#la-premiere-de-la-partie`)
     *
     * @throws EffectNotCompilable
     */
    private function triggerFilters(mixed $filters, mixed $events): array
    {
        if (!is_array($filters) || $filters === []) {
            return [null, null, false];
        }

        $listened = is_array($events) ? $events : [];
        $ordinal = null;
        $matches = null;
        $firstOfTheGame = false;

        foreach ($filters as $filter) {
            $kind = is_array($filter) ? ($filter['kind'] ?? null) : null;

            if (is_array($filter) && $kind === self::MATCHES_FILTER) {
                $matches = $this->subjectFilterOf($filter, $matches);

                continue;
            }

            if (!is_array($filter) || $kind !== self::ORDINAL_OCCURRENCE) {
                throw new EffectNotCompilable(
                    EffectCompilationRefusal::UnsupportedTrigger,
                    'filters:' . (is_string($kind) ? $kind : 'unnamed'),
                );
            }

            if ($this->isTheFirstBeginningPhaseOfTheGame($filter, $listened)) {
                $firstOfTheGame = true;

                continue;
            }

            $this->assertOrdinalScope($filter, $listened);
            $ordinal = $this->readOrdinal($filter, $ordinal);
        }

        return [$ordinal, $matches, $firstOfTheGame];
    }

    /**
     * <a id="la-premiere-de-la-partie"></a>
     * **115.2 / 483.7 — « *At the start of each player's FIRST Beginning Phase* »** (`Obelisk of
     * Power`, `The Arena's Greatest`, task-155) : l'unique `scope: this_game` que ce moteur lit.
     *
     * Aucun registre de PARTIE n'est écrit pour elle, parce qu'un fait stocké la dit déjà : la
     * Channel Phase suit la Beginning Phase dans chaque tour (315.2, 315.3), et `channelledSeats`
     * note qu'un siège en a eu une (le fait que la 485.7 lit — `Boardgame::hasChannelled()`). À
     * l'instant où SA Beginning Phase commence, un siège qui n'a jamais channelé en est donc à sa
     * PREMIÈRE, quel que soit le numéro de tour et même si un tour supplémentaire s'est inséré
     * (735-738) — la dérivation par `turnNumber` que ce champ existe pour ne pas écrire.
     *
     * **Une seule forme** : le rang 1, l'événement `beginning_phase_started` et lui seul, aucune
     * phase. Tout autre `this_game` garde son refus par son nom (`assertOrdinalScope()`).
     *
     * @param array<mixed> $filter
     * @param list<mixed>  $events
     */
    private function isTheFirstBeginningPhaseOfTheGame(array $filter, array $events): bool
    {
        return ($filter['scope'] ?? null) === 'this_game'
            && ($filter['ordinal'] ?? $filter['n'] ?? null) === 1
            && ($filter['phase'] ?? null) === null
            && in_array($filter['eventId'] ?? null, [null, GameEvent::BeginningPhaseStarted->value], true)
            && $events === [GameEvent::BeginningPhaseStarted->value];
    }

    /**
     * Le `SelectorFilterNode` que porte un `matches_filter` — voir `#matches-filter`.
     *
     * **Deux `matches_filter` sur une même capacité sont refusés plutôt que fusionnés**, la stance
     * de `statFloors` : garder l'un des deux serait une décision que rien n'autorise, et aucune
     * carte du corpus n'en porte deux.
     *
     * @param array<mixed>              $filter
     * @param array<string, mixed>|null $seen le filtre déjà lu sur cette capacité, s'il y en a un
     *
     * @return array<string, mixed>
     *
     * @throws EffectNotCompilable
     */
    private function subjectFilterOf(array $filter, ?array $seen): array
    {
        if ($seen !== null) {
            throw new EffectNotCompilable(
                EffectCompilationRefusal::UnsupportedTrigger,
                'filters:matches_filter:twice',
            );
        }

        $of = is_array($filter['of'] ?? null) ? $filter['of'] : [];
        $role = $of['role'] ?? null;

        if ($role !== self::EVENT_PARAM_ROLE) {
            throw new EffectNotCompilable(
                EffectCompilationRefusal::UnsupportedTrigger,
                'filters:matches_filter:of:' . (is_string($role) ? $role : 'none'),
            );
        }

        $param = $of['eventParam'] ?? null;
        if (!in_array($param, self::FILTERABLE_EVENT_PARAMS, true)) {
            throw new EffectNotCompilable(
                EffectCompilationRefusal::UnsupportedTrigger,
                'filters:matches_filter:param:' . (is_string($param) ? $param : 'none'),
            );
        }

        $inner = $filter['filter'] ?? null;
        if (!is_array($inner)) {
            throw new EffectNotCompilable(
                EffectCompilationRefusal::UnsupportedTrigger,
                'filters:matches_filter:filter:none',
            );
        }

        return $inner;
    }

    /**
     * 383.1 / 315 (task-185) — la phase qu'un `ordinal_occurrence` borne, ou `null` (`TriggerListener`
     * `#pendant-ta-phase`). `assertOrdinalScope()` a déjà refusé une phase que ce moteur ne nomme pas.
     */
    private function ordinalPhaseOf(mixed $filters): ?Phase
    {
        foreach (is_array($filters) ? $filters : [] as $filter) {
            if (is_array($filter) && ($filter['kind'] ?? null) === self::ORDINAL_OCCURRENCE && is_string($filter['phase'] ?? null)) {
                return Phase::tryFrom($filter['phase']);
            }
        }

        return null;
    }

    /**
     * Les trois champs d'un `ordinal_occurrence` que ce moteur n'honore pas — voir `#ordinal`.
     *
     * @param array<mixed> $filter
     * @param list<mixed>  $events
     *
     * @throws EffectNotCompilable
     */
    private function assertOrdinalScope(array $filter, array $events): void
    {
        $scope = $filter['scope'] ?? null;
        if ($scope !== self::ORDINAL_SCOPE_TURN) {
            throw new EffectNotCompilable(
                EffectCompilationRefusal::UnsupportedTrigger,
                'filters:ordinal_occurrence:scope:' . (is_string($scope) ? $scope : 'none'),
            );
        }

        // 383.1 / 315 (task-185) — « *during your BEGINNING Phase* » (`TriggerListener` `#pendant-ta-phase`) :
        // une phase que ce moteur nomme se lit (`ordinalPhaseOf()`), toute autre garde son refus.
        $phase = $filter['phase'] ?? null;
        if ($phase !== null && (!is_string($phase) || Phase::tryFrom($phase) === null)) {
            throw new EffectNotCompilable(
                EffectCompilationRefusal::UnsupportedTrigger,
                'filters:ordinal_occurrence:phase:' . (is_string($phase) ? $phase : 'malformed'),
            );
        }

        $eventId = $filter['eventId'] ?? null;
        if ($eventId !== null && (count($events) !== 1 || $events[0] !== $eventId)) {
            throw new EffectNotCompilable(
                EffectCompilationRefusal::UnsupportedTrigger,
                'filters:ordinal_occurrence:event:' . (is_string($eventId) ? $eventId : 'malformed'),
            );
        }
    }

    /**
     * Le rang lui-même, et le refus d'une capacité qui en porterait **deux différents** — voir
     * `#deux-ordinaux`.
     *
     * @param array<mixed> $filter
     *
     * @throws EffectNotCompilable
     */
    private function readOrdinal(array $filter, ?int $seen): int
    {
        $ordinal = $filter['ordinal'] ?? $filter['n'] ?? null;

        if (!is_int($ordinal) || $ordinal < 1) {
            throw new EffectNotCompilable(
                EffectCompilationRefusal::UnsupportedTrigger,
                'filters:ordinal_occurrence:ordinal:none',
            );
        }

        if ($seen !== null && $seen !== $ordinal) {
            throw new EffectNotCompilable(
                EffectCompilationRefusal::UnsupportedTrigger,
                'ordinal:conflict',
            );
        }

        return $ordinal;
    }

    /**
     * **383.2.a — plusieurs événements pour une capacité, et le mot qui les relie.**
     *
     * <a id="or-nest-pas-une-logique"></a>
     * ## Un `or` sur des ÉVÉNEMENTS n'est pas une logique, c'est une liste
     *
     * « *When I attack **or** defend* » nomme deux faits dont l'un ou l'autre fait partir la même
     * capacité. C'est exactement ce que `TriggerListener::listensTo()` fait déjà — un `in_array`
     * sur la liste des événements écoutés —, donc accepter cette forme ne demande **aucune
     * évaluation** : elle est le comportement par défaut du détecteur, et le refus qui la barrait
     * refusait une lecture que le moteur savait faire.
     *
     * **Mesuré avant d'accepter** : les 38 nœuds `logic` du corpus portent **tous** la valeur
     * `"or"`, tous avec `filters` vide et `condition` nulle — donc aucun ne relie autre chose que
     * des événements, et la forme acceptée ici couvre le vocabulaire réel en entier.
     *
     * <a id="et-est-refuse"></a>
     * ## `and` est refusé PAR SON NOM, et ce n'est pas une précaution
     *
     * Le schéma CardAst autorise `"and"` (`CardAst.schema.json`, `$defs` du `trigger`), et aucune
     * carte du corpus ne le porte aujourd'hui. Il dirait « *les deux faits se sont produits* », ce
     * qu'une liste ne sait pas exprimer : `listensTo()` répondrait vrai au **premier** des deux,
     * donc un `and` accepté serait un `or` joué sous un autre nom — la carte partirait deux fois
     * trop tôt, sans erreur et sans trace. C'est le silence que `#tout-ou-rien` refuse, et le refus
     * porte donc la valeur pour qu'un lecteur sache quel travail l'ouvrirait.
     *
     * **L'ordre des trois gardes au-dessus décide de ce qui est vrai ici** : `filters` (383, ce qui
     * a déclenché) et `condition` (383.2.a.1) sont refusés *avant*, donc un `or` qui arrive jusqu'à
     * cette méthode ne relie que la clef `events`. La forme du ⚖️ était « accepté uniquement quand
     * il ne porte que sur `events` », et c'est cette place-là qui la tient — la revérifier ici
     * ferait deux lectures d'une même chose, ce que `#jamais-deux-listes` refuse.
     *
     * @param array<string, mixed> $trigger
     *
     * @throws EffectNotCompilable
     */
    private function assertEventLogic(array $trigger): void
    {
        $logic = $trigger['logic'] ?? null;

        if ($logic === null || $logic === self::TRIGGER_LOGIC_OR) {
            return;
        }

        throw new EffectNotCompilable(
            EffectCompilationRefusal::UnsupportedTrigger,
            'logic:' . (is_string($logic) ? $logic : 'malformed'),
        );
    }

    /**
     * <a id="le-if-de-la-383-2-a-1"></a>
     * **383.2.a.1 — ce qu'une capacité déclenchée EXÉCUTE**, une fois sa Condition relevée.
     *
     * C'est l'effet de la carte, ou le `then` du `conditional` de tête quand celui-ci parle du
     * Battlefield du fait : les cinq chemins d'une déclenchée passent par ici, donc la condition
     * relevée ne peut pas rester dans ce qui s'exécute ({@see TriggerEventConditionShape}
     * `#deux-consommateurs`).
     *
     * @param array<string, mixed> $ability
     */
    private function triggeredEffectOf(array $ability): mixed
    {
        return self::withTheMayCostJoined(TriggerEventConditionShape::hoistable($ability)['then'] ?? $ability['effect'] ?? null);
    }

    /**
     * <a id="le-may-porte-les-deux-couts"></a>
     * **383.3.a / 383.3.b / 356.7 — « *you may EXHAUST ME AND PAY [A] to ready it* »** (`Blade Dancer`,
     * task-170) : le « *you may* » porte le coût ENTIER, et les deux parts sont le coût de BASE de la
     * capacité (383.3.b, « *immediately following the "you may"* »). La grammaire écrit
     * `sequence[optional(exhaust me), cost_gated{pay [A], optional: false}]` — un épuisement facultatif
     * puis un paiement obligatoire, c'est-à-dire une autre capacité. La forme est relue ici en un
     * `cost_gated` optionnel au coût composé (`#un-composite-est-une-somme`) ; seul l'épuisement de
     * SOI est replié (414.4 — impossible s'il est déjà épuisé, ce que le payable dit), tout autre « *may* »
     * rend le nœud intact. `Deceiver` (« *you may discard 1 and exhaust me* ») garde sa forme : la
     * défausse n'est pas un épuisement de soi, et sa suite (la copie) est refusée par ailleurs.
     */
    private static function withTheMayCostJoined(mixed $effect): mixed
    {
        $steps = is_array($effect) && ($effect['kind'] ?? null) === 'sequence' && is_array($effect['steps'] ?? null)
            ? array_values($effect['steps'])
            : [];
        $may = is_array($steps[0] ?? null) ? $steps[0] : [];
        $gate = is_array($steps[1] ?? null) ? $steps[1] : [];
        $action = is_array($may['effect'] ?? null) ? $may['effect'] : [];
        $target = is_array($action['target'] ?? null) ? $action['target'] : [];

        if (($may['kind'] ?? null) !== 'optional' || ($gate['kind'] ?? null) !== 'cost_gated'
            || ($gate['optional'] ?? null) !== false || ($gate['else'] ?? null) !== null
            || ($action['kind'] ?? null) !== 'action' || ($action['effectId'] ?? null) !== ExecutableEffect::Exhaust->value
            || ($target['determiner'] ?? null) !== self::SELF_DETERMINER
            || (is_array($target['reference'] ?? null) ? ($target['reference']['role'] ?? null) : self::SELF_ROLE) !== self::SELF_ROLE
        ) {
            return $effect;
        }

        $paid = $gate['cost'] ?? null;
        $then = $gate['then'] ?? null;
        $rest = array_slice($steps, 2);

        return [
            'kind' => 'cost_gated',
            'cost' => [['kind' => ExecutableEffect::Exhaust->value, 'target' => $target], ...(is_array($paid) && array_is_list($paid) ? $paid : [$paid])],
            'then' => $rest === [] ? $then : ['kind' => 'sequence', 'steps' => [$then, ...$rest]],
            'optional' => true,
            'else' => null,
        ];
    }

    /**
     * **383.3.b — le COÛT DE BASE d'une capacité déclenchée**, séparé de ce qu'elle exécute.
     *
     * <a id="cout-de-base"></a>
     * ## La règle, et pourquoi la grammaire avait raison
     *
     * ```
     * 383.3.b.   If a Triggered Ability contains a cost within instructions at the beginning of the
     *            effect or immediately following the "you may"/"they may" that appears as the first
     *            part of the effect, that cost is treated as the base cost of the Triggered Ability.
     * 383.3.b.1. The cost must be paid in order to finalize the Triggered Ability to the Chain.
     * ```
     *
     * `Traveling Merchant` lit « *When I move, discard 1, then draw 1* » et son artefact écrit un
     * `cost_gated{cost: discard 1, then: draw 1}`. La task-37 y avait vu un trou de grammaire — une
     * `sequence` écrite comme un coût — et **c'était la lecture qui était fausse** : la 383.3.b fait
     * du `discard 1` le coût de base de la capacité, et l'exemple qu'elle donne elle-même
     * (`Ekko, Recurrent`, « *Recycle me to ready your runes* ») est mot pour mot la même forme.
     * Démenti daté du 2026-08-25.
     *
     * **Les deux moitiés ne se produisent ni au même moment ni sous la même règle**, d'où la
     * séparation plutôt qu'un premier pas de plus (`EffectCompilation` `#cout-de-base`) : le coût se
     * paie à la finalisation (337.1), l'effet s'exécute à la résolution (340.1), et la fenêtre de la
     * 359.3.c s'ouvre **entre les deux**.
     *
     * <a id="cout-de-base-optional"></a>
     * ## `optional` refuse les sept dixièmes du motif, et c'est un ⚖️ tranché
     *
     * La 383.3.a donne à un « *you may* » en tête d'effet un sens que ce moteur ne sait pas encore
     * poser : « *the controller of its source will choose whether or not to perform the Triggered
     * Ability during finalization* », donc une attente de plus (décliner) avec sa politique CPU.
     * **⚖️ n°1 de la task-39, tranché B par Raulnet le 2026-08-25 : hors périmètre**, refusé sous
     * `cost_gated:optional` et compté.
     *
     * Le champ qui le dit est neuf (`CardAst` **2.152**) et il a fallu l'écrire pour cette tranche :
     * la grammaire consommait le « you may » et le **jetait**, au motif qu'« un cost gate est
     * intrinsèquement optionnel ». Vrai d'un coût de jeu et d'une capacité activée, **faux** d'une
     * déclenchée, où la 383.3.b.1 rend le coût obligatoire. `Grand Duelist` (« *you may exhaust me
     * to channel 1* ») et `Traveling Merchant` produisaient jusque-là le **même nœud**, et les
     * confondre aurait épuisé une unité que son contrôleur n'a jamais accepté d'épuiser.
     *
     * Mesuré au corpus : sur les **80** `cost_gated` en tête d'une capacité déclenchée, **71** sont
     * optionnels et **9** obligatoires — 8 `discard` et le `recycle` d'`Ekko, Recurrent`.
     *
     * <a id="cout-de-base-discard"></a>
     * ## Un seul genre de coût OBLIGATOIRE passe, et c'est MESURÉ et non choisi
     *
     * Des 9 obligatoires, **8 sont un `discard`** — la question de la 422.1.a, que ce moteur sait
     * poser depuis la tranche 7b de la task-19. Le neuvième est un `recycle`, qu'aucune action
     * n'écrit.
     *
     * Les coûts que {@see ActivationCost} sait payer (`exhaust`, `kill`, `spend_buff`)
     * n'apparaissent ici **que** sur des capacités optionnelles, donc les câbler de CE côté-ci
     * serait du code sans entrée — ce que la task-04 a déjà payé une fois en écrivant puis retirant
     * une machinerie que rien n'atteignait. **Du côté optionnel, ils sont branchés depuis la
     * task-81** ({@see self::optionalBaseCost()} `#you-may`) : c'est la même mesure lue dans
     * l'autre sens.
     *
     * @param mixed $node l'effet de la capacité déclenchée, tel que l'artefact l'écrit
     *
     * @return array{0: CompiledEffect|null, 1: ActivationCosts|null, 2: mixed} le coût de base
     *                                                                          OBLIGATOIRE (383.3.b.1),
     *                                                                          le coût de base
     *                                                                          OPTIONNEL (383.3.a),
     *                                                                          et ce qu'il reste à
     *                                                                          exécuter
     *
     * @throws EffectNotCompilable
     */
    private function triggeredBaseCost(mixed $node): array
    {
        $headed = self::headedByAPaidMay($node);

        if ($headed !== null) {
            return $headed === $node ? [null, null, $node] : $this->triggeredBaseCost($headed);
        }

        if (!is_array($node) || ($node['kind'] ?? null) !== 'cost_gated') {
            return [null, null, $node];
        }

        // 383.3.a — voir `#cout-de-base-optional`. Un artefact d'avant le schéma 2.152 n'écrit pas
        // le champ, et « absent » n'est PAS « obligatoire » : le refuser distinctement évite qu'un
        // corpus non régénéré fasse payer un coût que la carte laissait décliner.
        $optional = $node['optional'] ?? null;
        if (!is_bool($optional)) {
            throw new EffectNotCompilable(EffectCompilationRefusal::UnsupportedNode, 'cost_gated:unrecorded');
        }

        // « *<cost>. If you do, <effect>. **Otherwise**, <effect>* » — une seconde branche que la
        // 383.3 ne décrit ni pour un coût obligatoire ni pour un « you may », et qu'aucun nœud du
        // corpus ne porte. Lue AVANT le partage optionnel/obligatoire parce qu'elle les concerne
        // tous les deux : une branche `else` fait exécuter quelque chose quand on ne paie PAS,
        // c'est-à-dire exactement ce que la 383.3.a.2 remplace par un retrait.
        if (($node['else'] ?? null) !== null) {
            throw new EffectNotCompilable(
                EffectCompilationRefusal::UnsupportedNode,
                $optional ? 'cost_gated:optional:else' : 'cost_gated:else',
            );
        }

        $cost = $node['cost'] ?? null;

        if ($optional) {
            // <a id="le-cout-qui-designe-est-une-cible"></a>
            // **355.12 — un coût qui DÉSIGNE n'est pas payé à la finalisation, il est CHOISI**
            // (task-117, ⚖️ n°1). Le nœud entier redescend donc dans l'aplatissement, où il devient
            // un {@see CostGatedInstruction} dont la cible vit au rang du pas ; ce qui reste à
            // décider est le oui/non de la 383.3.a.3 ({@see self::costGatedStep()} `#designe`).
            // **Une COMPOSANTE qui désigne fait redescendre le nœud entier** (task-126) : la
            // question posée reste le seul oui/non de la 383.3.a.3, et ce que le composite ajoute
            // est une part de ressources payée à côté de la désignation
            // ({@see self::optionalCostBeside()}).
            $designation = $this->designatingComponent($cost, 'cost_gated:optional');

            if ($designation !== null) {
                // 355.15 — une cible par rang : « *kill 3 other friendly units* » en demanderait
                // trois pour un seul pas, et c'est un chantier à part (⚖️ n°2, option A).
                $this->assertOneDesignation($designation, 'cost_gated:optional');

                return [null, null, $node];
            }

            // <a id="you-may-discard"></a>
            // 383.3.a + 383.3.b (task-158) — « *you may DISCARD 1 to …* » (`Super Mega Death Rocket!`) :
            // le coût qui suit le « *you may* » est le coût de BASE (383.3.b), et le contrôleur décide
            // à la finalisation s'il accomplit la capacité (383.3.a). Les deux champs sont donc posés
            // ENSEMBLE, la seule forme qui le fasse : un oui/non sans prix d'abord
            // ({@see EffectCompilation} `#cout-optionnel`), puis la défausse de la 422.1.a qu'un oui
            // ouvre — exactement l'ordre de la règle.
            if (is_array($cost) && ($cost['kind'] ?? null) === ExecutableEffect::Discard->value) {
                return [
                    new CompiledEffect([$this->discardCostStep($cost)]),
                    new ActivationCosts(new CardCost(0, 0)),
                    $node['then'] ?? null,
                ];
            }

            return [null, $this->optionalBaseCost($cost), self::pricedByTheBaseCost($node['then'] ?? null)];
        }

        // 356.7 — un coût composite (« *pay [E]1 AND exhaust me* ») demanderait de payer deux
        // gestes dans un ordre que la 357.2 laisse libre, et aucun coût obligatoire n'en est un.
        if (!is_array($cost) || !is_string($cost['kind'] ?? null)) {
            throw new EffectNotCompilable(EffectCompilationRefusal::UnsupportedNode, 'cost_gated:composite');
        }

        if ($cost['kind'] === ExecutableEffect::Recycle->value) {
            // <a id="recycle-me"></a>
            // 383.3.b / 416.3 — « *[Deathknell] — Recycle me to ready your runes* » (`Ekko,
            // Recurrent`, l'exemple que la 383.3.b cite mot pour mot) : le coût de base est un
            // RECYCLAGE DE SOI, payé depuis le Trash où la mort vient de poser la carte (808.1.d).
            return [new CompiledEffect([$this->recycleSelfCostStep($cost)]), null, $node['then'] ?? null];
        }

        if ($cost['kind'] !== ExecutableEffect::Discard->value) {
            throw new EffectNotCompilable(
                EffectCompilationRefusal::UnsupportedNode,
                'cost_gated:' . $cost['kind'],
            );
        }

        return [new CompiledEffect([$this->discardCostStep($cost)]), null, $node['then'] ?? null];
    }

    /**
     * <a id="you-may"></a>
     * **383.3.a — le coût qu'un « *you may* » de TÊTE laisse décliner** (task-52, tranche 1).
     *
     * ```
     * 383.3.a. If a Triggered Ability says "you may" or something similar as the first part of its
     *          Effect, the controller of the Ability chooses whether or not to perform the
     *          Triggered Ability during finalization.
     * ```
     *
     * ## Les TROIS colonnes de la 356.7 passent, et la quatrième est refusée par son nom
     *
     * ```
     * 356.7. Costs may be Energy costs, Power costs, or non-standard costs.
     * ```
     *
     * Ce qui entre est ce que le moteur sait **payer**, et c'est mesuré plutôt que choisi :
     *
     * | Colonne | Ce qui entre | Qui paie |
     * |---|---|---|
     * | 357.1 | l'Energy, le Power d'un domaine nommé | le Rune Pool (444.1) |
     * | 357.2 | `exhaust`, `kill`, `spend_buff` **sur la source** | l'objet, avec lui-même ({@see ActivationCost} `#self`) |
     * | 357.2 / 730.2 | l'XP, avec son **montant** | le contrôleur (729.1) |
     *
     * **La task-52 n'acceptait que la première**, et son motif était que les deux autres posent un
     * oui/non **nu** qu'aucune attente ne portait. Il est tombé de lui-même : l'arrêt
     * {@see \App\Plugin\Riftbound\Game\Play\SuspensionStage::OptionalCost} porte la question
     * depuis cette même task, ses deux gestes ne nomment aucune rune, et `paidWith` sert déjà les
     * quatre identifiants au navigateur (`.agent/routing.md`). Ce qui restait à faire n'était donc
     * pas une dixième attente mais **brancher des moyens de paiement qui existaient tous**.
     *
     * <a id="le-cout-qui-designe"></a>
     * ## Un coût qui DÉSIGNE reste refusé, et c'est le ⚖️ n°1 de la task-81 (option A)
     *
     * « *you may **kill a gear*** » demandait « un objet du Board (355.8) **avant** que la question
     * « payes-tu ? » ait un sens », donc deux arrêts imbriqués que `SuspensionStage`
     * `#jamais-les-deux` interdit. **La task-117 a retiré ce motif en relisant la 355.12** : l'objet
     * est une CIBLE de l'item, désignée à l'étape 2 avec les autres, et seul le oui/non se déplace
     * en résolution — il n'y a jamais eu deux arrêts, seulement une cible lue au mauvais moment.
     * Un `kill` qui désigne redescend donc dans l'aplatissement
     * (`#le-cout-qui-designe-est-une-cible`).
     *
     * **Les AUTRES genres gardent leur refus**, `cost_gated:optional:{genre}:other`, qui les
     * distingue de la famille sans moyen de paiement exactement comme `activated_cost:{genre}:
     * not_self` le fait un cran plus bas (`#cout-non-standard`). **Le prédicat est le MÊME**
     * ({@see self::paysWithItself()}) : deux lectures de « la source paie avec elle-même »
     * divergeraient sur la carte qui les départage.
     *
     * **Mesuré au corpus le 2026-09-06**, sur les cartes dont c'était le premier obstacle :
     * `exhaust` 8 (les 8 sur la source), `kill` 7 (**1** sur la source — `Overzealous Fan`, 6 qui
     * désignent), `resource:xp` 3, `spend_buff` 1 (qui désigne), plus un composite (3), un
     * `banish`, un `disempower`, un `burn` et un `discard`.
     *
     * <a id="composite-optionnel"></a>
     * **Un coût COMPOSITE est lu depuis la task-126**, et les trois motifs qui l'interdisaient sont
     * tombés un par un plutôt que d'un coup : la 112 a donné un pool au Power universel (163.2.b),
     * la 102 a donné à {@see ActivationCosts} ses composantes non standard (357.2), et la 117 a lu
     * un coût qui DÉSIGNE comme une cible du rang (355.12). Ce qui restait n'était donc pas une
     * arithmétique mais l'autorisation d'en faire la somme
     * ({@see self::compositeOptionalCost()} `#un-composite-est-une-somme`).
     *
     * @throws EffectNotCompilable
     */
    private function optionalBaseCost(mixed $cost): ActivationCosts
    {
        return $this->optionalCostOf($cost, 'cost_gated:optional');
    }

    /**
     * **356.7 — les trois colonnes d'un coût OPTIONNEL, lues une seule fois** pour les deux moments
     * où ce moteur en pose la question (task-81).
     *
     * <a id="un-lecteur-deux-prefixes"></a>
     * `$prefix` est le **seul** écart entre les deux appelants — `cost_gated:optional` pour la
     * 383.3.a (à la finalisation) et `cost_gated:resolution` pour la 383.3.a.3 (en résolution) — et
     * il ne sert qu'au **nom du refus** : les deux n'ouvrent pas le même chantier, donc les compter
     * ensemble ferait croire qu'une tranche les débloquerait tous. Ce qui est LU, lui, est
     * identique à l'octet près : deux lecteurs divergeraient sur la carte qui les départage.
     *
     * @throws EffectNotCompilable
     */
    private function optionalCostOf(mixed $cost, string $prefix): ActivationCosts
    {
        // 356.7 / 357.2 — la grammaire écrit un coût COMPOSÉ en LISTE (« *pay [1] and exhaust
        // this* »), et chacune de ses parts est un nœud de coût ordinaire. La somme est faite ici
        // plutôt que chez l'appelant parce que c'est le seul lecteur des trois colonnes.
        if (is_array($cost) && array_is_list($cost)) {
            return $this->compositeOptionalCost($cost, $prefix);
        }

        return $this->optionalCostComponent($cost, $prefix);
    }

    /**
     * <a id="un-composite-est-une-somme"></a>
     * **356.7 / 357.2 — un coût COMPOSÉ est la SOMME de ses parts, et rien d'autre** (task-126).
     *
     * ```
     * 356.7. Costs may be Energy costs, Power costs, or non-standard costs.
     * 357.2. In addition, pay any non-standard Cost summed in step 3 in any order.
     * ```
     *
     * **L'ORDRE n'est pas une question**, et c'est la 357.2 qui le dit (« *in any order* ») : ce
     * que {@see ActivationCosts} `#in-any-order` tient déjà pour une capacité activée vaut ici mot
     * pour mot — les parts sont indépendantes, donc l'addition commute et la liste n'a pas de rang.
     *
     * **Trois collisions sont refusées PAR LEUR NOM**, et aucune n'a d'occupant au corpus : deux
     * domaines de Power différents (`CardCost` `#domaine` ne sait pas dire lequel se paie
     * d'abord), la même composante non standard deux fois (on n'épuise pas une source deux fois,
     * 414.4), et deux montants d'XP (730.2). Les additionner en silence répondrait à une question
     * que personne n'a posée.
     *
     * @param list<mixed> $components
     *
     * @throws EffectNotCompilable
     */
    private function compositeOptionalCost(array $components, string $prefix): ActivationCosts
    {
        if ($components === []) {
            // Une liste vide est un coût de zéro, donc une question dont les deux réponses sont la
            // même. Aucun nœud du corpus n'est ainsi ; le refus est écrit quand même.
            throw new EffectNotCompilable(
                EffectCompilationRefusal::UnsupportedNode,
                $prefix . ':composite:empty',
            );
        }

        $total = new ActivationCosts(new CardCost(0, 0));

        foreach ($components as $component) {
            $total = $this->mergeOptionalCosts(
                $total,
                $this->optionalCostComponent($component, $prefix),
                $prefix,
            );
        }

        return $total;
    }

    /**
     * Les deux moitiés d'une somme de coûts, ou le refus qui nomme leur collision.
     *
     * @throws EffectNotCompilable
     */
    private function mergeOptionalCosts(
        ActivationCosts $left,
        ActivationCosts $right,
        string $prefix,
    ): ActivationCosts {
        $domains = array_values(array_unique([...$left->resources->domains, ...$right->resources->domains]));

        // 163.2.a / `CardCost` `#domaine` — un coût qui nomme deux domaines ne dit pas comment il
        // se répartit, et `powerDomain()` lève plutôt que de deviner. Refusé ici, où le nom du
        // refus peut encore dire ce qui manque.
        if (count($domains) > 1) {
            throw new EffectNotCompilable(
                EffectCompilationRefusal::UnsupportedNode,
                $prefix . ':composite:two_domains',
            );
        }

        foreach ($right->nonStandard as $each) {
            if (in_array($each, $left->nonStandard, true)) {
                // 414.4 — « on n'épuise pas une source deux fois », et la même phrase vaut pour un
                // compteur dépensé ou un `kill`. La liste de {@see ActivationCosts} n'a pas de
                // multiplicité, donc la seconde serait perdue en silence.
                throw new EffectNotCompilable(
                    EffectCompilationRefusal::UnsupportedNode,
                    $prefix . ':composite:twice:' . $each->value,
                );
            }
        }

        if ($left->xp > 0 && $right->xp > 0) {
            // 730.2 — deux montants d'XP dans un même coût : les sommer déciderait de ce que la
            // carte a écrit en deux fois, ce qu'aucun texte du corpus ne demande.
            throw new EffectNotCompilable(
                EffectCompilationRefusal::UnsupportedNode,
                $prefix . ':composite:twice:xp',
            );
        }

        return new ActivationCosts(
            new CardCost(
                $left->resources->energy + $right->resources->energy,
                $left->resources->power + $right->resources->power,
                $domains,
                $left->resources->anyPower + $right->resources->anyPower,
            ),
            [...$left->nonStandard, ...$right->nonStandard],
            $left->xp + $right->xp,
        );
    }

    /**
     * **UNE part d'un coût optionnel** — les trois colonnes de la 356.7 lues sur un seul nœud.
     *
     * @throws EffectNotCompilable
     */
    private function optionalCostComponent(mixed $cost, string $prefix): ActivationCosts
    {
        if (!is_array($cost) || !is_string($cost['kind'] ?? null)) {
            throw new EffectNotCompilable(
                EffectCompilationRefusal::UnsupportedNode,
                $prefix . ':composite',
            );
        }

        if ($cost['kind'] !== 'resource') {
            return new ActivationCosts(new CardCost(0, 0), [$this->optionalNonStandardCost($cost, $prefix)]);
        }

        $amount = $cost['amount'] ?? null;
        if (!is_int($amount) || $amount < 1) {
            throw new EffectNotCompilable(
                EffectCompilationRefusal::UnsupportedNode,
                // « *Pay ANY amount of Energy* » (3 cartes) écrit un `chosen_amount` : un montant
                // que le JOUEUR choisit, c'est-à-dire une question de nombre qu'aucun genre
                // d'attente ne porte. Hors périmètre de la task-81, nommé par ce refus.
                $prefix . ':resource:amount',
            );
        }

        $resource = $cost['resource'] ?? null;
        $domain = $cost['domain'] ?? null;

        // 730.2 — l'XP est marqué sur le JOUEUR (729.1) et n'est pas un Game Object (731), donc il
        // ne descend pas dans `ActivationCost` et voyage dans son champ, avec son montant
        // ({@see ActivationCosts} `#lxp-nest-pas-un-cout-de-soi`). Un `domain` posé à côté d'elle
        // décrirait un Power, et le refus est écrit quand même — la stance des `match` qui lèvent.
        if ($resource === 'xp') {
            if ($domain !== null) {
                throw new EffectNotCompilable(
                    EffectCompilationRefusal::UnsupportedNode,
                    $prefix . ':resource:xp_with_domain',
                );
            }

            return new ActivationCosts(new CardCost(0, 0), [], $amount);
        }

        if ($resource === 'energy') {
            // 163.1 — l'Energy n'a pas de couleur, donc un `domain` posé à côté d'elle décrirait
            // autre chose que ce que le pool retirera. Aucun nœud du corpus n'en porte, et le refus
            // est écrit quand même : c'est la stance des `match` qui lèvent.
            if ($domain !== null) {
                throw new EffectNotCompilable(
                    EffectCompilationRefusal::UnsupportedNode,
                    $prefix . ':resource:energy_with_domain',
                );
            }

            return new ActivationCosts(new CardCost($amount, 0));
        }

        if ($resource !== 'power') {
            throw new EffectNotCompilable(
                EffectCompilationRefusal::UnsupportedNode,
                $prefix . ':resource:' . (is_string($resource) ? $resource : 'malformed'),
            );
        }

        // <a id="le-a-dun-cout-optionnel"></a>
        // 135.2.e.5 — un `power` sans domaine dans un COÛT est le symbole `[A]`, « *can be paid by
        // Power of any Domain* », et `CardCost::$anyPower` le porte depuis la task-102. **Ce
        // lecteur-ci le lit depuis la task-126** : ce qui le lui interdisait n'était pas la règle
        // mais le fait qu'aucun des deux moments ne savait publier ni dépenser cette colonne — le
        // reste-à-payer la sert désormais (`RiftboundPlayCardAction::remainingOptionalCost()`) et
        // le paiement passe par le MÊME `PlayCard::pay()` que tout le reste, donc par
        // `payAnyPower()` `#apres-le-domaine`.
        //
        // **Ce n'est PAS le Power Universel de la 163.2.b**, qui est une propriété de la ressource
        // AJOUTÉE (`#luniversel-a-un-pool`) : les deux `[A]` ne se rencontrent qu'au paiement, où
        // `CardCost::coveredBy()` compte l'universel en RENFORT de la couleur demandée.
        if ($domain === null) {
            return new ActivationCosts(new CardCost(0, 0, [], $amount));
        }

        // Un domaine écrit mais VIDE est une couleur que la grammaire a perdue : la lire comme un
        // `[A]` rendrait le coût plus facile que la carte. Refusé par son nom, zéro occupant.
        if (!is_string($domain) || $domain === '') {
            throw new EffectNotCompilable(
                EffectCompilationRefusal::UnsupportedNode,
                $prefix . ':power_domain_empty',
            );
        }

        return new ActivationCosts(new CardCost(0, $amount, [$domain]));
    }

    /**
     * **357.2 — le coût non standard d'un « *you may* » de tête**, ou le refus qui le nomme.
     *
     * Le jumeau de {@see self::nonStandardCost()} pour la 383.3.a, et il ne diffère que par le
     * **préfixe** du motif : le vocabulaire payable est le même (`ActivationCost`), le prédicat
     * de la 357.2 est le même ({@see self::paysWithItself()}), et seul l'endroit d'où la question
     * part change. Les deux motifs restent distincts parce qu'ils n'ouvrent pas le même chantier —
     * `activated_cost:` se paie à l'étape 4 d'une activation, `cost_gated:optional:` à la
     * finalisation d'une déclenchée (383.3.b.1).
     *
     * @param array<string, mixed> $cost
     *
     * @throws EffectNotCompilable
     */
    private function optionalNonStandardCost(array $cost, string $prefix): ActivationCost
    {
        $kind = is_string($cost['kind'] ?? null) ? $cost['kind'] : 'malformed';
        $paid = ActivationCost::tryFrom($kind);

        // `banish`, `disempower`, `discard`, `burn`, `recycle` — des familles dont AUCUNE action
        // ne paie un coût aujourd'hui (`ActivationCost` `#trois-et-pas-cinq`). Refusées par
        // vacuité de geste, et non par une décision de périmètre.
        if ($paid === null) {
            throw new EffectNotCompilable(
                EffectCompilationRefusal::UnsupportedNode,
                $prefix . ':' . $kind,
            );
        }

        // 357.2 — ce qui arrive ici désigne AILLEURS que la source, et aucune action ne sait payer
        // avec un objet qu'il faudrait choisir au milieu de l'étape 4 ({@see ActivationCost}
        // `#self`). Le `kill` a quitté ce chemin avec la task-117 (`#le-cout-qui-designe`) : la
        // 355.12 en fait une cible, lue au rang du pas et jamais un paiement.
        if (!$this->paysWithItself($cost)) {
            throw new EffectNotCompilable(
                EffectCompilationRefusal::UnsupportedNode,
                $prefix . ':' . $kind . ':other',
            );
        }

        return $paid;
    }

    /**
     * **357.2 / `ActivationCost` `#self`** — ce coût désigne-t-il la SOURCE elle-même ?
     *
     * <a id="un-seul-predicat"></a>
     * Le seul lecteur de cette forme, et il a **deux** appelants qui n'en tirent pas le même motif
     * de refus — l'un pour une capacité activée (`activated_cost:{genre}:not_self`), l'autre pour
     * le coût optionnel d'une déclenchée (`cost_gated:optional:{genre}:other`). Deux lectures
     * divergeraient sur la carte qui les départage, et c'est `#jamais-deux-listes` posé sur un
     * prédicat plutôt que sur une liste.
     *
     * Un coût qui vise **ailleurs** — « *discard a gear* », « *kill a friendly unit* » — pose une
     * question au milieu du paiement, ce qu'aucun arrêt de ce moteur ne sait poser.
     *
     * @param array<string, mixed> $cost
     */
    private function paysWithItself(array $cost): bool
    {
        $target = is_array($cost['target'] ?? null) ? $cost['target'] : null;

        return $target !== null
            && ($target['determiner'] ?? null) === self::SELF_DETERMINER
            && ($target['filter'] ?? []) === []
            && ($target['zone'] ?? null) === null;
    }

    /**
     * <a id="designer-plutot-que-payer"></a>
     * **355.12 / 428 — ce coût fait-il accomplir une Game Action sur un objet DÉSIGNÉ ?**
     *
     * ```
     * 355.12. If a spell specifies that a player may perform a Game Action on some number of Game
     *         Objects, then all choices are considered targeted and chosen independently of the
     *         decision to perform the Game Action.
     * ```
     *
     * Le complément exact de {@see self::paysWithItself()} sur la même forme : l'un dit « la source
     * paie avec elle-même » (357.2), l'autre « la carte nomme un autre objet », et les deux lisent
     * le **même** champ — deux lectures divergeraient sur la carte qui les départage.
     *
     * <a id="deux-familles-et-un-nom-qui-ment"></a>
     * **DEUX familles, et c'est mesuré plutôt que choisi.** `kill` (428) est celle que la task-117
     * a lue ; `recall` est celle que la task-126 y ajoute, et son nom **ment sur sa règle** — la
     * 455 fait d'un Recall un retour à la **Base**, là où le seul nœud que la grammaire écrit sous
     * ce `kind` est gardé par « *to its owner's hand* » ({@see \App\Plugin\Riftbound\Ast\Grammar\CostClauseParser},
     * et le `$comment` de `RecallCostNode` au schéma, qui le définit comme « *return a friendly
     * gear to its owner's hand* »). Ce que le moteur exécute est donc {@see ExecutableEffect::Return}
     * (`ReturnToHand`) et jamais {@see \App\Plugin\Riftbound\Game\Action\Recall} : c'est le CONTRAT
     * DU SCHÉMA qui décide, pas le mot. **Le renommer est un travail de GRAMMAIRE**, nommé ici
     * plutôt que corrigé en passant — tant qu'il n'est pas fait, un vrai Recall de coût (455)
     * arriverait sous le même `kind` et serait renvoyé en main.
     *
     * Toute autre famille garde son refus **par son nom**
     * ({@see self::optionalNonStandardCost()} `#le-cout-qui-designe`).
     */
    private function designatedFamily(mixed $cost): ?ExecutableEffect
    {
        if (!is_array($cost) || $this->paysWithItself($cost)) {
            return null;
        }

        return match ($cost['kind'] ?? null) {
            ExecutableEffect::Kill->value => ExecutableEffect::Kill,
            'recall' => ExecutableEffect::Return,
            // 702.2.b (task-151, ⚖️ n°6) — « *you may spend a buff to …* » : la TROISIÈME famille,
            // un objet du Board désigné puis dépossédé de son buff (`Wildclaw Shaman`).
            ExecutableEffect::SpendBuff->value => ExecutableEffect::SpendBuff,
            // 416 / 383.3.b (task-164) — « *you may recycle ANOTHER friendly unit to …* » (`Rumble,
            // Hotheaded`) : la QUATRIÈME famille, un objet du Board désigné puis recyclé sous le Main
            // Deck de son propriétaire (416.1.c). « *Recycle me* » est l'autre forme
            // (`paysWithItself()`, `#recycle-me`).
            ExecutableEffect::Recycle->value => ExecutableEffect::Recycle,
            default => null,
        };
    }

    /**
     * <a id="prevenir"></a>
     * **437 — les deux formes d'un Prevent** (task-151, ⚖️ n°4 option A,
     * {@see \App\Plugin\Riftbound\Game\Damage\DamagePrevention} `#deux-formes`).
     *
     * - **« *Prevent all spell and ability damage this turn* »** (`Unyielding Spirit`) : la grammaire
     *   range la CATÉGORIE de la source dans `target` (`cardTypeIds: [spell]`, `includesAbilities`) —
     *   le détournement que le `$comment` de `damageSource` au schéma documente. Lue telle quelle, une
     *   PASSIVE RETARDÉE `each` / `ThisTurn` (390.4) qui protège toute unité ; rendue ici.
     * - **« *Prevent the next X damage that would be dealt to it this turn* »** (`Ki Barrier`) : `null`
     *   rendu, et le chemin commun compile la cible et le montant — un Prevent Value (1.62).
     *
     * Trois gardes communs, chacun nommé : une `damageSource` écrite (`Esteemed Hierophant`, une
     * catégorie par contrôleur que rien ne lit), une durée qui n'est pas « *this turn* », et — pour le
     * Prevent Value — un montant qui n'est pas un nombre imprimé (« *All* », 437.1.b.1.b, zéro occupant).
     *
     * @param array<string, mixed> $node
     *
     * @throws EffectNotCompilable
     */
    private function preventionWindow(array $node): ?EffectStep
    {
        if (($node['damageSource'] ?? null) !== null) {
            throw new EffectNotCompilable(EffectCompilationRefusal::UnsupportedNode, 'prevent_damage:damage_source');
        }

        $duration = is_array($node['duration'] ?? null) ? ($node['duration']['kind'] ?? 'shape') : 'none';

        if ($duration !== 'this_turn') {
            throw new EffectNotCompilable(
                EffectCompilationRefusal::UnsupportedNode,
                'prevent_damage:duration:' . (is_string($duration) ? $duration : 'shape'),
            );
        }

        $target = is_array($node['target'] ?? null) ? $node['target'] : [];
        $filter = is_array($target['filter'] ?? null) ? $target['filter'] : [];

        if (($target['determiner'] ?? null) !== self::EACH_DETERMINER || ($filter['includesAbilities'] ?? null) !== true) {
            $amount = is_array($node['amount'] ?? null) ? $node['amount'] : [];

            if (($amount['kind'] ?? null) !== 'constant') {
                $kind = $amount['kind'] ?? null;

                throw new EffectNotCompilable(
                    EffectCompilationRefusal::UnsupportedNode,
                    'prevent_damage:amount:' . (is_string($kind) ? $kind : 'none'),
                );
            }

            return null;
        }

        if (($filter['cardTypeIds'] ?? null) !== ['spell'] || ($node['amount'] ?? null) !== null) {
            throw new EffectNotCompilable(EffectCompilationRefusal::UnsupportedNode, 'prevent_damage:category');
        }

        return new EffectStep(new DelayedInstruction(
            DelayedWindow::ThisTurn,
            DelayedQuantifier::Each,
            new TargetRequirement(['unit']),
            preventsSpellAndAbilityDamage: true,
        ));
    }

    /**
     * <a id="pour-chaque-membre"></a>
     * **355.10.d / 383.3.a.3 / 702.2.b — « *For each friendly unit, you may spend its buff to ready
     * it* »** (`Overt Operation`, task-151, ⚖️ n°7 option A), lu en {@see ForEachInstruction}.
     *
     * **Une seule forme est lue, et elle est celle du corpus** : une population d'OBJETS
     * (`determiner: each`, sans référence de joueur) et un corps `cost_gated` optionnel dont le coût
     * est le buff DU membre (« *its* », `determiner: self` sans référence) ; le `then` lit le membre
     * par la liaison que la grammaire pose (`each_item`), donc par le rang de ce pas. **Les quatre
     * autres `for_each` du corpus portent un autre geste** — « *each player chooses* »
     * (`Cataclysmic Duel`, `Divine Judgment`, `Safety Inspector`) et « *each other player* »
     * (`King's Edict`) : une population de JOUEURS, refusée par son nom (`for_each:reference:{rôle}`).
     *
     * @param array<string, mixed> $node
     * @param list<EffectStep>     $steps
     * @param array<string, int>   $bindings
     *
     * @throws EffectNotCompilable
     */
    private function forEachStep(array $node, array $steps, array $bindings, bool $looksBack): EffectStep
    {
        if (!is_array($node['each'] ?? null)) {
            throw new EffectNotCompilable(EffectCompilationRefusal::UnsupportedNode, 'for_each:each:none');
        }

        $each = $node['each'];
        $role = is_array($each['reference'] ?? null) ? ($each['reference']['role'] ?? 'shape') : null;

        // 359.3.e.14 / 387.1 (task-186) — `#pour-chaque-tue`.
        $killed = $role === self::TARGET_BINDING_ROLE ? $this->forEachKilled($node, $bindings, $steps) : null;

        if ($killed !== null) {
            return $killed;
        }

        if ($role !== null) {
            throw new EffectNotCompilable(
                EffectCompilationRefusal::UnsupportedNode,
                'for_each:reference:' . (is_string($role) ? $role : 'shape'),
            );
        }

        $population = $this->requirement(['target' => $each], 'target', 'for_each', true, bindings: $bindings);
        $body = is_array($node['effect'] ?? null) ? $node['effect'] : [];
        $cost = is_array($body['cost'] ?? null) ? $body['cost'] : [];
        $member = is_array($cost['target'] ?? null) ? $cost['target'] : [];

        if (($body['kind'] ?? null) !== 'cost_gated' || ($body['optional'] ?? null) !== true) {
            $kind = $body['kind'] ?? null;

            throw new EffectNotCompilable(
                EffectCompilationRefusal::UnsupportedNode,
                'for_each:effect:' . (is_string($kind) ? $kind : 'shape') . (($body['optional'] ?? null) === false ? ':mandatory' : ''),
            );
        }

        // 702.2.b — « *spend ITS buff* » : le membre lui-même, jamais un objet désigné.
        if (($cost['kind'] ?? null) !== ExecutableEffect::SpendBuff->value
            || ($member['determiner'] ?? null) !== self::SELF_DETERMINER
            || ($member['reference'] ?? null) !== null
        ) {
            $costKind = $cost['kind'] ?? null;

            throw new EffectNotCompilable(
                EffectCompilationRefusal::UnsupportedNode,
                'for_each:cost:' . (is_string($costKind) ? $costKind : 'shape'),
            );
        }

        $binding = $each['bindingId'] ?? null;

        if (is_string($binding)) {
            // 359.3.e.14 — « *ready IT* » : le membre, que l'exécuteur pose au rang de ce pas.
            $bindings[$binding] = count($steps);
        }

        $then = $this->branchSteps($body['then'] ?? null, $bindings, 'then', $looksBack, 'for_each', $steps);

        return new EffectStep(new ForEachInstruction($population, $then));
    }

    /**
     * <a id="des-buffs-depenses"></a>
     * **702.2.b / 702.3 / 355.13 — « *Spend any number of buffs. For each buff spent, channel 1 rune
     * exhausted* »** (`Albus Ferros`, task-158) — deux nœuds, compilés en UN pas {@see ForEachInstruction}.
     *
     * ```
     * 702.2.b.2. A player can only spend buffs on units they control.
     * 702.3.     There can only be one Buff on a Unit at a time.
     * 704.1.     Buffs are counters, and thus are not targeted by spells and abilities.
     * 355.13.    … "any number" … including zero.
     * ```
     *
     * Une unité porte au plus UN buff (702.3) et on ne dépense que sur les siennes (702.2.b.2) :
     * « *any number of buffs* » est donc exactement un oui/non par unité amie buffée, et « *for each
     * buff spent* » la conséquence de chaque oui — la forme d'`Overt Operation` (`#pour-chaque-membre`),
     * dont le coût par membre EST « *spend its buff* ». Rien n'est désigné (704.1) : la population
     * se relit à la résolution, une question par membre. La grammaire lie le `for_each` au pas du
     * `spend_buff` par sa liaison (359.3.e.14) ; sans ce lien — ou avec un filtre sur les buffs —
     * les deux nœuds gardent leur chemin et leurs refus.
     *
     * @param list<mixed>        $siblings
     * @param list<EffectStep>   $steps
     * @param array<string, int> $bindings
     *
     * @throws EffectNotCompilable
     */
    private function spentBuffsInto(array $siblings, int $at, array &$steps, array &$bindings, bool $looksBack): int
    {
        $spend = $siblings[$at] ?? null;
        $each = $siblings[$at + 1] ?? null;

        if (!is_array($spend) || !is_array($each)
            || ($spend['effectId'] ?? null) !== ExecutableEffect::SpendBuff->value
            || ($spend['target']['determiner'] ?? null) !== 'any'
            || ($each['kind'] ?? null) !== 'for_each'
        ) {
            return 0;
        }

        $binding = $spend['target']['bindingId'] ?? null;
        $reference = $each['each']['reference'] ?? null;

        if (!is_string($binding) || !is_array($reference)
            || ($reference['role'] ?? null) !== 'target_binding'
            || ($reference['targetBindingId'] ?? null) !== $binding
        ) {
            return 0;
        }

        foreach (is_array($spend['target']['filter'] ?? null) ? $spend['target']['filter'] : [] as $field => $value) {
            if ($value !== null && $value !== []) {
                throw new EffectNotCompilable(EffectCompilationRefusal::UnsupportedNode, 'spend_buff:any:filter:' . $field);
            }
        }

        $then = $this->branchSteps($each['effect'] ?? null, $bindings, 'then', $looksBack, 'for_each', $steps);
        $steps[] = new EffectStep(new ForEachInstruction(
            new TargetRequirement(['unit'], TargetController::Friendly, state: TargetState::Buffed),
            $then,
        ));

        return 2;
    }

    /**
     * <a id="la-branche-reflexe"></a>
     * **387 / 387.1.b / 424 / 416.1.b — « *reveal the top rune of your rune deck, then recycle it. Do
     * one of the following based on its domain:* »** (`Twisted Fate, Gambler`, task-162).
     *
     * Trois nœuds — le `reveal` du dessus du Rune Deck de son contrôleur, le `recycle` qui le relit par
     * sa liaison, puis le `domain_branch` sur cette même liaison — compilent en UN pas
     * {@see ReflexiveTriggerInstruction} : la carte révélée n'est lue que pour son domaine, donc rien
     * n'est stocké. Chaque branche est aplatie À PART, dans son propre espace de rangs — elle sera les
     * pas d'un AUTRE item (388.1). Toute autre forme rend zéro et garde son chemin — et son refus,
     * `reveal.target:zone:rune_deck`.
     *
     * @param list<mixed>      $siblings
     * @param list<EffectStep> $steps
     *
     * @throws EffectNotCompilable
     */
    private function reflexiveInto(array $siblings, int $at, array &$steps, bool $looksBack): int
    {
        $head = $siblings[$at] ?? null;
        $pair = is_array($head) && ($head['kind'] ?? null) === 'sequence'
            ? array_values(is_array($head['steps'] ?? null) ? $head['steps'] : [])
            : [];
        $branch = $siblings[$at + 1] ?? null;
        $reveal = $pair[0] ?? null;
        $recycle = $pair[1] ?? null;
        $binding = is_array($reveal) ? ($reveal['target']['bindingId'] ?? null) : null;

        if (count($pair) !== 2 || !is_array($branch) || ($branch['kind'] ?? null) !== 'domain_branch'
            || !is_string($binding)
            || ($reveal['effectId'] ?? null) !== ExecutableEffect::Reveal->value
            || ($reveal['target']['zone'] ?? null) !== ['zoneId' => 'rune_deck', 'owner' => ['role' => self::CONTROLLER_ROLE], 'position' => self::PREDICT_POSITION]
            || ($reveal['target']['quantity'] ?? null) !== ['kind' => 'constant', 'amount' => 1]
            || ($recycle['effectId'] ?? null) !== ExecutableEffect::Recycle->value
            || ($recycle['target']['reference'] ?? null) !== ['role' => 'target_binding', 'targetBindingId' => $binding]
            || ($branch['of']['reference'] ?? null) !== ['role' => 'target_binding', 'targetBindingId' => $binding]
        ) {
            return 0;
        }

        foreach ([$reveal, $recycle] as $node) {
            foreach ($node as $field => $value) {
                if (!in_array($field, ['kind', 'effectId', 'target'], true) && $value !== null && $value !== []) {
                    throw new EffectNotCompilable(EffectCompilationRefusal::UnsupportedField, 'reflexive:' . $node['effectId'] . '.' . $field);
                }
            }
        }

        $branches = [];

        foreach (is_array($branch['branches'] ?? null) ? $branch['branches'] : [] as $printed) {
            if (!is_string($printed['domain'] ?? null)) {
                throw new EffectNotCompilable(EffectCompilationRefusal::UnsupportedNode, 'reflexive:domain');
            }

            $branchSteps = [];
            $branchBindings = [];
            $this->flattenInto($printed['effect'] ?? null, $branchSteps, $branchBindings, $looksBack);
            $branches[] = ['domain' => $printed['domain'], 'steps' => $branchSteps];
        }

        if ($branches === []) {
            throw new EffectNotCompilable(EffectCompilationRefusal::UnsupportedNode, 'reflexive:no_branch');
        }

        $steps[] = new EffectStep(new ReflexiveTriggerInstruction(ZoneId::RuneDeck, true, $branches));

        return 2;
    }

    /**
     * **411.1 / 355.10.e — chaque siège garde, le reste subit** ({@see EachSeatKeepsShape}).
     *
     * @param list<mixed>      $siblings
     * @param list<EffectStep> $steps
     *
     * @throws EffectNotCompilable
     */
    private function keptByEachSeatInto(array $siblings, int $at, array &$steps): int
    {
        $read = EachSeatKeepsShape::read($siblings, $at);

        if ($read === null) {
            return 0;
        }

        $steps[] = new EffectStep($read['instruction']);

        return $read['consumed'];
    }

    /**
     * <a id="chaque-siege-peut"></a>
     * **383.3.a.3 / 411.1 — « *You and each opponent may play a Gold gear token exhausted. For each
     * opponent who did, you play a Gold gear token exhausted.* »** (`Card Sharp`, task-171) — un
     * `each_player_optional` suivi du `for_each_choice` (`did`) qui compte ses « oui », compilés en UN
     * pas {@see EachSeatMayInstruction} (`#un-oui-par-siege`). Toute autre forme rend zéro et garde
     * son refus — `each_player_optional` seul, ou un `for_each_choice` sur un autre nœud.
     *
     * @param list<mixed>        $siblings
     * @param list<EffectStep>   $steps
     * @param array<string, int> $bindings
     *
     * @throws EffectNotCompilable
     */
    private function eachSeatMayInto(array $siblings, int $at, array &$steps, array &$bindings): int
    {
        $optional = $siblings[$at] ?? null;
        $counted = $siblings[$at + 1] ?? null;

        if (!is_array($optional) || !is_array($counted) || ($optional['kind'] ?? null) !== 'each_player_optional'
            || ($optional['chooser']['role'] ?? null) !== 'each_player'
            || ($counted['kind'] ?? null) !== 'for_each_choice' || ($counted['matchingOption'] ?? null) !== 'did'
            || !is_string($optional['bindingId'] ?? null) || ($counted['choiceBindingId'] ?? null) !== $optional['bindingId']
        ) {
            return 0;
        }

        $then = [];
        $this->flattenInto($optional['action'] ?? null, $then, $bindings);
        $forEachWhoDid = [];
        $this->flattenInto($counted['effect'] ?? null, $forEachWhoDid, $bindings);

        $steps[] = new EffectStep(new EachSeatMayInstruction($then, $forEachWhoDid));

        return 2;
    }

    /**
     * <a id="les-autres-choisissent"></a>
     * **411.1 / 355.10.e / 303.2.a — « *Starting with the next player, each other player chooses a
     * unit you don't control that hasn't been chosen for this spell. Kill those units.* »**
     * (`King's Edict`, task-161).
     *
     * Un `for_each` sur les ADVERSAIRES (`all_opponents`) dont le corps DÉSIGNE (`choose`), suivi
     * d'un `kill` de cette liaison : c'est la forme de `Cull the Weak` (`#chaque-joueur-tue`) vue
     * de l'autre côté — les autres choisissent, le contrôleur tue. Ce n'est pas une cible (355.10.e) :
     * rien n'est demandé à l'étape 2, et le pas unique porte `eachSeatDesignates`, lu du point de vue
     * du contrôleur (« *you don't control* », la grammaire écrit `enemy`) avec l'exclusion de ce qui a
     * déjà été choisi pour ce sort (`EffectStep` `#les-autres-choisissent`). Toute autre forme rend
     * zéro et garde son chemin — et son refus, `for_each:reference:{rôle}`.
     *
     * @param list<mixed>      $siblings
     * @param list<EffectStep> $steps
     */
    private function chosenByTheOthersInto(array $siblings, int $at, array &$steps): int
    {
        $each = $siblings[$at] ?? null;
        $kill = $siblings[$at + 1] ?? null;
        $choose = is_array($each['effect'] ?? null) ? $each['effect'] : [];
        $target = is_array($choose['target'] ?? null) ? $choose['target'] : [];
        $binding = $target['bindingId'] ?? null;
        $filter = is_array($target['filter'] ?? null) ? $target['filter'] : [];

        if (!is_array($each) || !is_array($kill) || ($each['kind'] ?? null) !== 'for_each'
            || ($each['each']['reference']['role'] ?? null) !== 'all_opponents'
            || ($choose['kind'] ?? null) !== 'choose' || !is_string($binding)
            || ($kill['effectId'] ?? null) !== ExecutableEffect::Kill->value
            || ($kill['target']['reference']['role'] ?? null) !== 'target_binding'
            || ($kill['target']['reference']['targetBindingId'] ?? null) !== $binding
            || ($kill['_unparsedContext'] ?? []) !== [] || ($kill['source'] ?? null) !== null
        ) {
            return 0;
        }

        $types = is_array($filter['cardTypeIds'] ?? null)
            ? array_values(array_map(strval(...), $filter['cardTypeIds']))
            : [];
        $excludes = $filter['excludes'] ?? null;
        unset($filter['cardTypeIds'], $filter['controller'], $filter['excludes']);

        if ($types === [] || ($target['determiner'] ?? null) !== self::SUPPORTED_DETERMINER
            || ($target['quantity'] ?? null) !== null || ($target['zone'] ?? null) !== null
            || !in_array($target['filter']['controller'] ?? null, [null, 'enemy'], true)
            || ($excludes !== null && $excludes !== ['role' => 'target_binding', 'targetBindingId' => $binding])
            || array_filter($filter, static fn (mixed $value): bool => $value !== null && $value !== []) !== []
        ) {
            throw new EffectNotCompilable(EffectCompilationRefusal::UnsupportedField, 'for_each:all_opponents:choose');
        }

        $steps[] = new EffectStep(
            ExecutableEffect::Kill,
            eachSeatDesignates: new TargetRequirement(
                $types,
                ($target['filter']['controller'] ?? null) === 'enemy' ? TargetController::Enemy : null,
            ),
            startsWithNextPlayer: true,
            othersChooseForTheController: true,
        );

        return 2;
    }

    /**
     * **702.2.b — la population d'un « *spend a buff* » qui désigne** : une unité que ce siège
     * contrôle et qui porte un buff, ce que la règle dit et que la clause n'écrit pas (`a`, filtre
     * vide). La forme est celle d'`AdditionalCostShape` `#le-buff-se-lit-ici` ; une clause qui
     * écrirait un filtre, un autre déterminant ou une quantité est refusée par son nom.
     *
     * @param array<string, mixed> $cost
     *
     * @throws EffectNotCompilable
     */
    private function spentBuffRequirement(array $cost, string $prefix): TargetRequirement
    {
        $target = is_array($cost['target'] ?? null) ? $cost['target'] : [];
        $determiner = is_string($target['determiner'] ?? null) ? $target['determiner'] : 'none';

        if ($determiner !== 'a' || ($target['quantity'] ?? null) !== null || ($target['zone'] ?? null) !== null) {
            throw new EffectNotCompilable(EffectCompilationRefusal::UnsupportedNode, $prefix . ':determiner:' . $determiner);
        }

        foreach (is_array($target['filter'] ?? null) ? $target['filter'] : [] as $field => $value) {
            if ($value !== null && $value !== []) {
                throw new EffectNotCompilable(EffectCompilationRefusal::UnsupportedNode, $prefix . ':filter:' . $field);
            }
        }

        return new TargetRequirement(['unit'], TargetController::Friendly, state: TargetState::Buffed);
    }

    /**
     * <a id="une-seule-designation"></a>
     * **La part d'un coût — simple ou COMPOSÉ — qui DÉSIGNE**, ou `null` quand aucune ne le fait.
     *
     * Une composante qui désigne ne se paie pas : elle est choisie à l'étape 2 avec les autres
     * cibles de l'item (355.12), et ce qui reste du coût se paie normalement à côté d'elle
     * ({@see self::optionalCostBeside()}).
     *
     * **DEUX désignations sont refusées par leur nom** : la table des cibles porte une cible par
     * RANG (355.15), et une porte de coût est un rang — c'est la même borne qu'`assertOneDesignation()`
     * pose à l'intérieur d'un seul nœud. Zéro occupant au corpus.
     *
     * @return array<string, mixed>|null
     *
     * @throws EffectNotCompilable
     */
    private function designatingComponent(mixed $cost, string $prefix): ?array
    {
        $found = null;

        foreach ($this->costComponents($cost) as $component) {
            if ($this->designatedFamily($component) === null) {
                continue;
            }

            if ($found !== null) {
                throw new EffectNotCompilable(
                    EffectCompilationRefusal::UnsupportedNode,
                    $prefix . ':composite:two_designations',
                );
            }

            /** @var array<string, mixed> $component */
            $found = $component;
        }

        return $found;
    }

    /**
     * **Ce qu'un coût porte À CÔTÉ de sa désignation**, ou `null` quand elle est tout le coût.
     *
     * `Emperor's Dais` (sfd-207-221) écrit « *pay [1] and return a unit you control here to its
     * owner's hand* » : l'Energy se paie au Rune Pool (444.1), le retour se choisit à l'étape 2
     * (355.12), et les deux vivent sur le MÊME pas — c'est ce qui a fait tomber l'exclusivité que
     * {@see CostGatedInstruction} posait entre ses deux colonnes.
     *
     * @param array<string, mixed> $designation
     *
     * @throws EffectNotCompilable
     */
    private function optionalCostBeside(mixed $cost, array $designation, string $prefix): ?ActivationCosts
    {
        $rest = [];

        foreach ($this->costComponents($cost) as $component) {
            if ($component !== $designation) {
                $rest[] = $component;
            }
        }

        return $rest === [] ? null : $this->optionalCostOf($rest, $prefix);
    }

    /**
     * Les parts d'un coût, qu'il en porte une ou plusieurs — **une seule lecture de la forme**.
     *
     * La grammaire écrit un coût simple en OBJET et un coût composé en LISTE ; tout ce qui lit un
     * coût optionnel a besoin des deux, donc la normalisation est écrite une fois. Un nœud
     * malformé n'est pas écarté ici : il redescend tel quel et se fait refuser **par son nom** là
     * où il est lu ({@see self::optionalCostComponent()}).
     *
     * @return list<mixed>
     */
    private function costComponents(mixed $cost): array
    {
        return is_array($cost) && array_is_list($cost) ? $cost : [$cost];
    }

    /**
     * <a id="une-cible-par-rang"></a>
     * **355.15 — une cible par rang, donc UN objet désigné par porte de coût** (⚖️ n°2 de la
     * task-117, option A).
     *
     * `Bottled Constellation` (ven-067-166) écrit « *you may kill 3 other friendly units and/or
     * gear* » : trois désignations pour un seul pas, là où la table des choix figés porte une cible
     * par rang. Les dérouler demanderait N rangs pour UNE question — ce qui casserait l'adressage
     * des arrêts (`#executer-n-fois`) — ou une cible à **cardinalité**, que rien de ce moteur ne
     * porte. C'est le chantier que la 820.3 ouvre déjà pour un coût additionnel (task-82), et il
     * est refusé **par son nom** plutôt que tué sur un objet que la carte n'a pas nommé.
     *
     * @param array<string, mixed> $cost
     *
     * @throws EffectNotCompilable
     */
    private function assertOneDesignation(array $cost, string $prefix): void
    {
        $target = is_array($cost['target'] ?? null) ? $cost['target'] : [];

        if (($target['quantity'] ?? null) !== null) {
            throw new EffectNotCompilable(
                EffectCompilationRefusal::UnsupportedNode,
                $prefix . ':' . ExecutableEffect::Kill->value . ':several',
            );
        }
    }

    /**
     * <a id="le-prix-du-jeu"></a>
     * **419.3.b — « *you may pay [Fury] TO PLAY ME* » : le coût de base de la capacité EST le prix
     * du jeu** (task-178). « *Treat all steps of Play as normal, except as noted by the game effect
     * creating this Limited Play Effect* » — et l'effet le note : la capacité dit ce qu'on paie pour
     * jouer la carte, le coût de base que la 383.3.b fait payer à la finalisation. Le Play qui suit
     * ne fait donc pas payer une seconde fois le coût imprimé de la carte : ses coûts de base sont
     * mis à zéro (356.1.b, `BaseCostWaiver::All`), et un coût additionnel éventuel reste dû.
     *
     * Lu sur la FORME : la conséquence d'un « *you may pay [ressources]* » de tête est un `play` de
     * la source elle-même, sans « *ignoring* » déjà écrit. `Flame Chompers` (« *pay [Fury] to play
     * me* ») et `Immortal Phoenix` (« *pay [1][Fury] to play me from your trash* ») en sont les deux
     * occupants ; « *play me* » payé DEUX fois rendait l'un et l'autre injouables sur un pool que
     * leur prix couvre.
     */
    /**
     * <a id="le-may-en-tete-dune-sequence"></a>
     * **383.3.a / 383.3.b — « *you may pay [1]. If you do, X. If it's a spell, Y* » : le « *you
     * may* » en TÊTE d'une séquence est celui de la capacité** (task-181, `Diana, Lunari`).
     *
     * ```
     * 383.3.a. If a Triggered Ability says "you may" … as the first part of its Effect, the
     *          controller of its source will choose whether or not to perform the Triggered
     *          Ability during finalization.
     * 383.3.b. If a Triggered Ability contains a cost … immediately following the "you may" that
     *          appears as the first part of the effect, that cost is treated as the base cost …
     * ```
     *
     * La grammaire écrit la seconde phrase en SŒUR de la porte, donc la porte n'est plus l'effet
     * entier et la lecture de tête ne la voyait pas : la séquence redescendait dans l'aplatissement,
     * où une porte NICHÉE se décide en résolution (383.3.a.3) — la mauvaise règle, et un `then` qui
     * ne peut pas y regarder le dessus du deck (`#les-rangs-dune-branche`). La séquence est donc
     * réécrite en une porte de tête dont le `then` porte la suite : `[gate, rest…]` →
     * `gate{then: [then, rest…]}`. Les phrases qui suivent ne s'exécutent que si la capacité est
     * accomplie, ce que la 383.3.a.2 dit (« *considered to have not triggered* »).
     *
     * **Borné au coût de RESSOURCES** (« *pay [N]* »), le seul que la phrase « *you may pay* » écrive.
     * Une porte qui DÉSIGNE (355.12) ou qui épuise sa source garde la lecture qu'elle a (`Void
     * Burrower`, `#accepter-ouvre-le-lot`) : l'élargir la ferait changer de moment sans que cette
     * task en mesure le coût — nommé dans ses écarts.
     *
     * @return mixed|null la porte réécrite, le nœud inchangé quand la porte ne se lit pas ainsi, ou
     *                    `null` quand le nœud n'est pas une séquence ouverte par une porte
     */
    private static function headedByAPaidMay(mixed $node): mixed
    {
        if (!is_array($node) || ($node['kind'] ?? null) !== 'sequence') {
            return null;
        }

        $steps = array_values(is_array($node['steps'] ?? null) ? $node['steps'] : []);
        $gate = $steps[0] ?? null;

        if (!is_array($gate) || ($gate['kind'] ?? null) !== 'cost_gated' || count($steps) < 2) {
            return null;
        }

        if (($gate['optional'] ?? null) !== true || ($gate['else'] ?? null) !== null
            || ($gate['cost']['kind'] ?? null) !== 'resource' || ($gate['then'] ?? null) === null
        ) {
            return $node;
        }

        $gate['then'] = ['kind' => 'sequence', 'steps' => [$gate['then'], ...array_slice($steps, 1)]];

        return $gate;
    }

    private static function pricedByTheBaseCost(mixed $then): mixed
    {
        if (!is_array($then) || ($then['kind'] ?? null) !== 'action'
            || ($then['effectId'] ?? null) !== ExecutableEffect::Play->value
            || ($then['target']['reference']['role'] ?? null) !== self::SELF_ROLE
            || ($then['ignoresCost'] ?? null) !== null
        ) {
            return $then;
        }

        $then['ignoresCost'] = BaseCostWaiver::All->value;

        return $then;
    }

    /**
     * <a id="le-trash-se-decrit"></a>
     * **385.2 — « *Triggered Abilities outside of the Board will self-describe their context* »**
     * (task-158) : l'exemple de la règle est `Super Mega Death Rocket!` — « *… to return this FROM
     * YOUR TRASH to your hand* » —, et c'est cette phrase qui dit d'où la capacité écoute. Lu sur
     * l'effet (la tête, ou la conséquence d'un `cost_gated`) : une action sur la SOURCE dont la zone
     * d'origine est le Trash. Un seul occupant au corpus ; toute autre forme écoute du Board.
     */
    private static function selfDescribesTheTrash(mixed $node): bool
    {
        if (!is_array($node)) {
            return false;
        }

        if (($node['kind'] ?? null) === 'cost_gated') {
            return self::selfDescribesTheTrash($node['then'] ?? null);
        }

        return ($node['kind'] ?? null) === 'action'
            && ($node['target']['reference']['role'] ?? null) === self::SELF_ROLE
            && ($node['fromZone']['zoneId'] ?? null) === 'trash';
    }

    /**
     * <a id="elle-arrive-au-trash"></a>
     * **383.2.c.1 — « *it is evaluated … if it enters that zone at the same time that its Trigger's
     * condition is met* »** (task-178) : lu sur la FORME de la Condition, jamais sur un nom — un
     * sujet `self` (« *me* », « *this* ») et un fait qui pose son objet au Trash
     * (`GameEvent::arrivesInTheTrash()`). `Flame Chompers` (« *When you discard me* ») en est
     * l'exemple ; la 385.2 n'y a rien à « décrire », la carte est au Trash parce que le fait l'y a
     * mise. Une Condition à plusieurs faits n'y déplace que ceux-là
     * (`TriggerListener` `#elle-arrive-au-trash`).
     *
     * @return list<GameEvent>
     */
    private static function arrivingInTheTrash(TriggerListener $listener): array
    {
        if ($listener->object !== TriggerSubject::OBJECT_SELF) {
            return [];
        }

        return array_values(array_filter($listener->events, static fn (GameEvent $e): bool => $e->arrivesInTheTrash()));
    }

    /**
     * **422.5 / 422.1.a** — le `discard N` d'un coût de base, en un pas exécutable.
     *
     * <a id="cout-de-base-sans-selecteur"></a>
     * Un nœud de **coût** ne porte pas de clause de sélection là où un nœud d'**effet** en porte
     * une (`assertPlainHandSelection()` `#defausse-nue`), et l'absence est la bonne forme : la
     * 422.1.a désigne le choisissant sans qu'aucun texte ait à le dire — « *the player who is
     * performing the action chooses which cards to send to their Trash* » —, et c'est le contrôleur
     * de la capacité (337.1). Il n'y a donc rien à vérifier ici que le nombre, et **rien à
     * fabriquer** : synthétiser la clause qu'un effet aurait portée reviendrait à inventer une
     * restriction que la carte n'imprime pas.
     *
     * @param array<string, mixed> $cost
     *
     * @throws EffectNotCompilable
     */
    private function discardCostStep(array $cost): EffectStep
    {
        $amount = $cost['amount'] ?? null;

        if (!is_array($amount) || ($amount['kind'] ?? null) !== 'constant') {
            throw new EffectNotCompilable(
                EffectCompilationRefusal::UnsupportedNode,
                'cost_gated:discard:amount:' . (is_array($amount) ? (string) ($amount['kind'] ?? 'malformed') : 'none'),
            );
        }

        $value = $amount['amount'] ?? null;
        if (!is_int($value) || $value < 1) {
            throw new EffectNotCompilable(EffectCompilationRefusal::UnsupportedNode, 'cost_gated:discard:amount:invalid');
        }

        // 355.9 — un coût de défausse ne vise personne : `EffectStep` le vérifie lui-même
        // (`#coherence`), `discard` ne demandant pas de cible mais une désignation en main.
        return new EffectStep(ExecutableEffect::Discard, amount: $value);
    }

    /**
     * **383.3.b / 416.3 — le coût de base « *Recycle me* »** (`#recycle-me`, task-149).
     *
     * Payé à la finalisation par {@see \App\Plugin\Riftbound\Game\Play\PlayCard::payRecycledSourceBaseCost()} :
     * la carte source quitte le Trash pour le dessous du Main Deck de son propriétaire (416.1), et
     * une carte qui n'y est plus RETIRE la capacité (416.3, « *must be able to be completed* »).
     *
     * @param array<string, mixed> $cost
     *
     * @throws EffectNotCompilable
     */
    private function recycleSelfCostStep(array $cost): EffectStep
    {
        $target = is_array($cost['target'] ?? null) ? $cost['target'] : [];
        $amount = is_array($cost['amount'] ?? null) ? $cost['amount'] : [];

        // 416.6 — « *Recycle X from your trash* » laisse CHOISIR les cartes, et une question de
        // plus au coût de base d'une déclenchée n'a aucun occupant : seule la forme « *me* » est
        // lue, dont la désignation est TRIVIALE (la source, 383.3.b).
        if (($target['determiner'] ?? null) !== self::SELF_DETERMINER
            || (($target['reference'] ?? [])['role'] ?? null) !== 'self'
        ) {
            throw new EffectNotCompilable(EffectCompilationRefusal::UnsupportedNode, 'cost_gated:recycle:not_self');
        }

        if (($amount['kind'] ?? null) !== 'constant' || ($amount['amount'] ?? null) !== 1) {
            throw new EffectNotCompilable(EffectCompilationRefusal::UnsupportedNode, 'cost_gated:recycle:amount');
        }

        // Aucun `onSource` : un coût de base n'est jamais exécuté par `EffectExecutor`, et la seule
        // forme de recyclage qu'il puisse porter est celle-ci — l'effet SUFFIT à la dire au payeur.
        return new EffectStep(ExecutableEffect::Recycle, amount: 1);
    }

    /**
     * **De QUI le déclenchement parle** — le rôle, sous ses DEUX formes d'artefact.
     *
     * <a id="role-niche"></a>
     * ## Une lecture de FORME, et non une exception par nom
     *
     * `TriggerNode.reference` est une `TargetPhrase`, et la grammaire l'écrit de deux façons selon
     * ce que la phrase déclenchante lui a donné à décrire :
     *
     * | Forme | Ce que porte `reference` | Corpus |
     * |---|---|---|
     * | **plate** | `role` directement (« *when **you** play a card* ») | **363** déclenchements |
     * | **nichée** | une `TargetPhrase` complète dont le `reference` interne porte le `role` | **179** |
     *
     * Les 179 sont **uniformes**, ce qui est ce qui rend la lecture sûre : `determiner: self`,
     * `filter` vide, `zone: null`, et un `reference` interne qui ne porte **que** `role: self`. Une
     * `TargetPhrase` qui ne restreint rien et ne désigne qu'un rôle **est** ce rôle — c'est la même
     * phrase écrite d'un cran plus profond, pas une seconde question.
     *
     * **Ce qui serait faux est d'aplatir sans vérifier.** Un `determiner` autre que `self`, un
     * filtre non vide ou une zone diraient quelque chose que le rôle seul ne dit pas, et les lire
     * comme un rôle nu jetterait une restriction en silence — le défaut exact que
     * `TriggerNode.subject` a coûté à la task-04 (`#sujet`). La forme entière est donc exigée, et
     * une forme nichée qui porterait autre chose retombe sur `none`, dont la task-80 fait un rôle
     * à part entière (`#role-none`) et non plus un refus : la vérification qu'elle exige est
     * l'égalité au sujet, faite là où le sujet est sous la main.
     *
     * **Elle est restée invisible jusqu'ici parce que rien n'allait la lire** : `move_completed`
     * était inerte, donc le compilateur s'arrêtait avant. La task-37 l'a chiffrée avec une sonde
     * jetable et l'a écartée ; c'est cette tranche qui la paie. La task-25 écrivait que le rôle est
     * « *absent de l'artefact* » — **démenti daté du 2026-08-25** : il est **niché**, ce qui n'est
     * pas la même chose, et la différence décide de ce qu'il faut écrire pour l'ouvrir.
     */
    private function triggerRole(mixed $reference): mixed
    {
        if (!is_array($reference)) {
            // Aucune référence du tout : rien ne nomme de joueur, donc l'acteur est l'objet
            // (`#role-none`). Zéro occupant au corpus — les 26 formes sans rôle portent toutes une
            // `TargetPhrase` —, écrit parce que c'est la même réponse et non par prudence.
            return self::NONE_ROLE;
        }

        if (isset($reference['role'])) {
            // <a id="toi-ou-un-allie"></a>
            // 383.4.d / 483.2.a (task-170) — « *When you OR AN ALLY hold* » (`Chem-Baroness`) : ce
            // moteur ne joue que le Duel (`CLAUDE.md`, aucun mode d'équipe), où le joueur n'a pas
            // d'allié. Le rôle se réduit donc à « *you* » — l'écart est NOMMÉ, et il redeviendrait
            // un refus le jour où un mode Team existerait.
            return $reference['role'] === self::SELF_OR_TEAMMATE_ROLE ? self::CONTROLLER_ROLE : $reference['role'];
        }

        $inner = $reference['reference'] ?? null;
        if (!is_array($inner)) {
            // La phrase ne niche aucun rôle : elle DÉCRIT l'objet, ce que `subject()` vérifie en
            // la confrontant au filtre du sujet (`#reference-redit-le-sujet`).
            return self::NONE_ROLE;
        }

        // La forme nichée n'est aplatie que si l'enveloppe ne restreint RIEN — voir `#role-niche`.
        $describesNothingElse = ($reference['determiner'] ?? null) === self::SELF_DETERMINER
            && ($reference['filter'] ?? []) === []
            && ($reference['zone'] ?? null) === null
            && ($reference['quantity'] ?? null) === null;

        // `nested` et pas `none` : la phrase niche BIEN un rôle, mais son enveloppe restreint autre
        // chose, donc l'aplatir jetterait une restriction. Le refus porte un nom à lui depuis la
        // task-80, `none` ayant cessé d'être un refus.
        return $describesNothingElse ? ($inner['role'] ?? null) : 'nested';
    }

    /**
     * **Le plus petit refus possible** — la capacité est-elle inerte, ou la carte ment-elle ?
     *
     * <a id="grain"></a>
     * ## La décision du 2026-08-16, appliquée
     *
     * Elle est née de `Traveling Merchant` (ogn-185-298), trouvée injouable en partie 95 : **un
     * refus se pose sur la plus petite action qui mentirait, jamais sur la carte entière.** Quatre
     * issues, dans cet ordre, et l'ordre est celui du risque décroissant :
     *
     * | Ce que la table dit des événements | Issue |
     * |---|---|
     * | l'un d'eux est **inconnu** de la table | refus — on ignore son producteur (`EventProducer` `#conservateur`) |
     * | la capacité écoute **aussi** un événement émis | refus — elle peut partir, donc elle n'est pas inerte |
     * | l'un d'eux est un `EngineFact` | refus — le fait arrive et personne ne peut le décliner |
     * | aucun n'a de producteur | **inerte** par vacuité, sans rien à retenir |
     *
     * <a id="cas-2-retire"></a>
     * **UNE CINQUIÈME LIGNE A ÉTÉ RETIRÉE LE 2026-08-25 (task-37)** : « *tous sont produits par le
     * Move de l'objet lui-même → inerte, à condition que le sujet soit `self`, et le Move est
     * retenu* ». C'était le **cas 2**, et son unique porteur — `move_completed` — a gagné son
     * émetteur (`GameEvent::MoveCompleted` `#le-cas-2`). La carte qui a fait naître toute cette
     * méthode **bouge** désormais, et sa capacité part comme n'importe quelle autre : elle ne passe
     * plus ici du tout, puisque son événement est dans `$listened`.
     *
     * Avec elle est parti `subjectIsTheSourceItself()`, dont le docblock `#sujet-self` expliquait
     * pourquoi la retenue exigeait `object: self` **et** `location: any` — retenir le Move d'une
     * carte n'empêche que *son* Move, donc un sujet `any`, `filtered`, `here` ou `unrecorded` aurait
     * laissé la capacité partir sur le geste d'un autre. Ce raisonnement était juste ; il n'a plus
     * de branche à garder, et `EventProducer` `#le-cas-2-est-vide` le conserve pour le prochain
     * événement qui prendrait cette forme.
     *
     * <a id="meme-motif"></a>
     * **Un refus garde exactement le motif et le détail qu'il avait avant cette tranche** : le
     * premier événement non émis, dans l'ordre du nœud. C'est ce qui rend la mesure avant/après
     * lisible — une carte qui reste refusée reste comptée sous la même clef, donc la seule chose
     * que le rapport montre est ce qui a **changé de camp**.
     *
     * @param list<string>    $unemitted les événements que `GameEvent` n'émet pas, dans l'ordre du nœud
     * @param list<GameEvent> $listened  ceux du même nœud qu'il émet — non vide = la capacité peut partir
     *
     * @throws EffectNotCompilable
     */
    private function inertOrRefused(
        array $unemitted,
        array $listened,
        int $abilityIndex,
    ): InertTrigger {
        $refusal = new EffectNotCompilable(EffectCompilationRefusal::UnemittedEvent, $unemitted[0]);

        if ($listened !== []) {
            throw $refusal;
        }

        $producers = [];
        foreach ($unemitted as $eventId) {
            $event = UnemittedEvent::of($eventId);
            if ($event === null || $event->producer() === EventProducer::EngineFact) {
                throw $refusal;
            }

            $producers[$eventId] = $event;
        }

        return new InertTrigger($abilityIndex, $producers[$unemitted[0]], EventProducer::NoProducer);
    }

    /**
     * **De QUOI le déclenchement parle** — `TriggerNode.subject`, requis depuis le schéma CardAst
     * 2.150.
     *
     * <a id="sujet"></a>
     * ## Le champ qui a débloqué la tranche, et ce qu'il refuse encore
     *
     * Avant lui, « *when you play **me*** » (`Cloud Drake`) et « *when you play a card **with Power
     * cost 🌈🌈 or more*** » (`Yordle Explorer`) produisaient le même nœud, si bien qu'aucune
     * capacité déclenchée n'était exécutable sans deviner
     * (`EffectCompilationRefusal::TriggerSubjectUnknown` `#sujet`). Quatre valeurs d'`object` et
     * trois de `location` répondent maintenant, et deux d'entre elles restent un refus :
     *
     * | Ce que porte le sujet | Ici |
     * |---|---|
     * | `object: self`, `location: any` | accepté — la Play Effect de la 383.4.a |
     * | `object: any`, `location: any` | accepté — aucune restriction, et l'artefact le dit |
     * | `location: here` | accepté — la localité de la 359.3.f.1 |
     * | `object: filtered` | accepté **si le filtre est évaluable**, voir `filter()` |
     * | `unrecorded` (objet **ou** lieu) | refusé — la grammaire a consommé une restriction sans la représenter |
     *
     * **`unrecorded` est le seul refus qui ne soit pas une limite de ce moteur** : c'est un trou de
     * grammaire, tarifé dans `report-gaps` (site `TriggerClauseParser::subjectRestriction`). Le
     * distinguer d'`any` est toute la raison d'être du champ — sans lui, une restriction perdue et
     * une absence de restriction s'écrivaient pareil, et les croire faisait piocher `Cloud Drake` à
     * chaque carte jouée.
     *
     * <a id="reference-redit-le-sujet"></a>
     * ## Quand aucun rôle n'est nommé, la RÉFÉRENCE doit redire le sujet (task-80)
     *
     * `role: none` (`#role-none`) veut dire « l'acteur est l'objet », et la grammaire l'écrit en
     * posant dans `reference` une `TargetPhrase` qui décrit ce même objet. La lecture n'est sûre
     * que si cette phrase ne dit **rien de plus** que le sujet : son `SelectorFilterNode` doit être
     * celui du sujet, sa `zone` et sa `quantity` nulles. Sinon la référence porte une restriction
     * que le sujet n'a pas, et l'ignorer serait le `#role-niche` à l'envers.
     *
     * Le contrôle est posé **ici** et pas dans `triggerRole()` pour deux raisons : le sujet y est
     * sous la main, et surtout un refus doit continuer de nommer l'obstacle le plus profond — le
     * seul nœud du corpus dont la référence diffère (`unl-214-219`) a un sujet `unrecorded`, donc
     * il reste compté sous `trigger_subject_unknown` et non sous une nouveauté de cette task.
     *
     * @param list<GameEvent>           $events
     * @param array<string, mixed>|null $matchesFilter le filtre qu'un `matches_filter` porte (`#matches-filter`)
     *
     * @throws EffectNotCompilable
     */
    private function subject(
        mixed $subject,
        int $abilityIndex,
        array $events,
        string $role,
        ?int $filterOrdinal = null,
        mixed $reference = null,
        ?array $matchesFilter = null,
        bool $firstOfTheGame = false,
    ): TriggerListener {
        if (!is_array($subject)) {
            // Un artefact d'avant le schéma 2.150. `null` et « aucune restriction » s'y écrivaient
            // pareil, ce qui est précisément ce que le champ existe pour distinguer.
            throw new EffectNotCompilable(EffectCompilationRefusal::TriggerSubjectUnknown, 'no_subject');
        }

        $rawObject = $subject['object'] ?? null;
        $rawLocation = $subject['location'] ?? null;
        $object = is_string($rawObject) ? $rawObject : TriggerSubject::OBJECT_UNRECORDED;
        $location = is_string($rawLocation) ? $rawLocation : TriggerSubject::LOCATION_UNRECORDED;

        if ($object === TriggerSubject::OBJECT_UNRECORDED || $location === TriggerSubject::LOCATION_UNRECORDED) {
            throw new EffectNotCompilable(
                EffectCompilationRefusal::TriggerSubjectUnknown,
                $object . '/' . $location,
            );
        }

        if (!in_array($location, self::MATCHABLE_LOCATIONS, true)) {
            throw new EffectNotCompilable(EffectCompilationRefusal::UnsupportedTrigger, 'location:' . $location);
        }

        if ($role === self::NONE_ROLE) {
            $this->assertReferenceRestatesTheSubject($reference, $subject['filter'] ?? null);
        }

        // <a id="direction-from"></a>
        // 420.1 — **`direction: from` se lit depuis la task-154, et sur la Location QUITTÉE.**
        // `StandardMove` crie `move_completed` avec l'unité en source et, depuis le schéma 1.63,
        // la Location qu'elle a quittée en charge utile (`EventFact` `#dou-part-le-move`) : c'est
        // la seule chose qu'un « *moves FROM here* » demande, et le plateau ne la dit plus une
        // fois l'unité arrivée. Deux bornes, chacune refusée par son nom plutôt que devinée :
        // le lieu doit être « *here* » (la seule Location que ce moteur rapporte à la source,
        // 359.3.f.1 — `Back-Alley Bar`, et `Stealthy Pursuer` dont « *my location* » s'écrit
        // pareil), et le fait doit être un Move (le seul qui porte une origine).
        $departsFromHere = ($subject['direction'] ?? null) === TriggerSubject::DIRECTION_FROM;

        // <a id="depuis-une-location"></a>
        // 197 / 420.1 (task-181) — « *When I move FROM A LOCATION* » (`Lillia, Fae Fawn`) : une Base et
        // un Battlefield sont deux Locations, donc tout Move en quitte une et la phrase ne restreint
        // rien qu'un `move_completed` ne dise déjà. Lue comme `location: any` sans borne d'origine ;
        // le « *there* » de l'effet relit l'origine sur la charge utile (`CreatedToken`
        // `#la-ou-le-move-est-parti`).
        if ($departsFromHere && $location === TriggerSubject::LOCATION_ANY && $events === [GameEvent::MoveCompleted]) {
            $departsFromHere = false;
        }

        // <a id="depuis-un-battlefield"></a>
        // 447.1 (task-168) — « *When I move FROM A BATTLEFIELD* » (`Harpoon Squad`) : l'Origine est
        // n'importe quel Battlefield, lue sur la même charge utile (`TriggerListener` `#depuis-ici`).
        if ($departsFromHere && !in_array($location, [TriggerSubject::LOCATION_HERE, TriggerSubject::LOCATION_BATTLEFIELD], true)) {
            throw new EffectNotCompilable(EffectCompilationRefusal::UnsupportedTrigger, 'direction:from:location:' . $location);
        }

        if ($departsFromHere && $events !== [GameEvent::MoveCompleted]) {
            throw new EffectNotCompilable(EffectCompilationRefusal::UnsupportedTrigger, 'direction:from:event');
        }

        [$turnOwner, $window, $restrictionOrdinal, $qualifiers, $origin, $designation] = $this->circumstances($subject);
        $this->assertDesignationIsOnADesignation($designation, $events);
        $ordinal = $this->reconcileOrdinals($filterOrdinal, $restrictionOrdinal);

        // <a id="role-self-ici"></a>
        // 359.3.f.1 / 383.4.a (task-181) — « *When a showdown begins HERE* » (`Diana, Lunari`) :
        // `role: self` sur un sujet `any/here` ne nomme AUCUN joueur. Le fait arrive à un LIEU, et
        // la grammaire écrit `self` pour dire que ce lieu est celui de la source — ce que
        // `location: here` compare déjà (`EmittedEvent::concerns()`). Il n'y a donc aucun siège à
        // comparer : c'est `role: none` (`#role-none`), sans référence à redire.
        if ($role === self::SELF_ROLE && $object === TriggerSubject::OBJECT_ANY
            && $location === TriggerSubject::LOCATION_HERE
        ) {
            $role = self::NONE_ROLE;
        }

        // `role: self` ne se compare qu'accolé à `object: self` — voir `#role-self`. Refusé ici et
        // pas plus haut parce que c'est la PAIRE qui décide, et que le compte reste `role:self`.
        if ($role === self::SELF_ROLE && $object !== TriggerSubject::OBJECT_SELF) {
            throw new EffectNotCompilable(EffectCompilationRefusal::UnsupportedTrigger, 'role:self');
        }

        // `#matches-filter` — un filtre d'objet posé sur un sujet qui n'en filtre AUCUN dirait une
        // restriction que le listener ne transporterait pas. Zéro occupant au corpus (les 17 nœuds
        // sont tous sur un sujet `filtered`), refusé plutôt que jeté en silence.
        if ($matchesFilter !== null && $object !== TriggerSubject::OBJECT_FILTERED) {
            throw new EffectNotCompilable(
                EffectCompilationRefusal::UnsupportedTrigger,
                'filters:matches_filter:on:' . $object,
            );
        }

        // <a id="ton-nieme-objet"></a>
        // 383.1 — **« *your SECOND card each turn* » NE FILTRE AUCUN OBJET** (task-137, ⚖️ n°2
        // option A). La grammaire écrit ces quatre cartes en sujet `filtered` porteur d'un
        // `determiner: each` et d'un filtre qui ne dit **que** `controller: friendly` ; or
        // « chaque carte que tu joues » ne restreint pas l'objet — c'est le SIÈGE, que
        // `reference.role: controller` nomme déjà. Un sujet qui ne décrit rien n'est pas un sujet
        // filtré, donc il entre par la branche `any` et l'ordinal se compte par siège, exactement
        // là où `#la-nieme-fois` le compte depuis la task-75.
        if ($object === TriggerSubject::OBJECT_FILTERED
            && ($subject['filter']['determiner'] ?? null) === self::EACH_DETERMINER
        ) {
            $this->assertSubjectStatesOnlyTheSeat($subject['filter'] ?? null, $role, $events, $matchesFilter);
            $object = TriggerSubject::OBJECT_ANY;
        }

        $attachedTags = $this->attachedTags($subject, $events, $object);

        if ($object === TriggerSubject::OBJECT_SELF || $object === TriggerSubject::OBJECT_ANY) {
            return new TriggerListener(
                $abilityIndex,
                $events,
                $role,
                $object,
                $location,
                turnOwner: $turnOwner,
                window: $window,
                ordinal: $ordinal,
                qualifiers: $qualifiers,
                origin: $origin,
                designation: $designation,
                departsFromHere: $departsFromHere,
                firstOfTheGame: $firstOfTheGame,
                attachedTags: $attachedTags,
            );
        }

        if ($attachedTags !== []) {
            // `#lattache-a-moi` — lu sur « *me* » seul ; zéro occupant ailleurs.
            throw new EffectNotCompilable(EffectCompilationRefusal::UnsupportedTriggerRestriction, 'participant:object:' . $object);
        }

        if ($object !== TriggerSubject::OBJECT_FILTERED) {
            throw new EffectNotCompilable(EffectCompilationRefusal::UnsupportedTrigger, 'object:' . $object);
        }

        $filterNode = $this->reconcileSubjectFilter($subject['filter'] ?? null, $matchesFilter);
        [$filterNode, $location, $departsFromHere] = self::hereWrittenAsAPredicate($filterNode, $events, $location, $departsFromHere);
        [$cardTypeIds, $statFloors, $controller, $conditions, $excludesSelf, $lacksTags, $tags, $lacksConditions] = $this->filter($filterNode, $events);

        // <a id="ordinal-et-filtre"></a>
        // 383.1 — **un rang ne se compte pas sur un sujet FILTRÉ**, et c'est un refus et non un
        // approximatif. Le registre du tour porte des faits (`{événement, siège, objet}`) et non
        // les objets tels qu'ils étaient à l'instant du fait : compter « la première unité AMIE
        // morte ce tour » demanderait de redécrire une carte déjà au Trash, ce que `passesFilter()`
        // refuse déjà de faire pour l'événement courant (`RiftboundTriggerDetector` `#introuvable`).
        // Compter sans le filtre ferait partir la capacité au mauvais rang, en silence — le seul
        // comportement que `#grain` interdit. Ce qui le débloquerait est une charge utile
        // d'événement qui DÉCRIVE son objet, c'est-à-dire la famille F de la task-71.
        //
        // **Il est posé APRÈS `filter()` et pas avant** : un compte de refus doit continuer de
        // nommer l'obstacle le plus profond. Ce garde a **zéro occupant** aujourd'hui.
        //
        // **Ce n'est PAS le sujet d'un « *your second card each turn* »** : celui-là ne décrit
        // aucun objet et entre par la branche `any` (`#ton-nieme-objet`, task-137), donc il
        // n'atteint jamais cette ligne. Ce qui est refusé ici est un rang posé sur un sujet qui
        // décrit RÉELLEMENT un objet.
        //
        // **Depuis la task-150 (⚖️ n°2, option A), le rang est ADMIS quand le filtre ne porte que des
        // critères qui SURVIVENT au changement de zone** (`Wraith of Echoes`, que la 383.1.b cite) :
        // le contrôleur (189), les types et les coûts imprimés, « *another* » (l'identité de
        // l'instance). Le registre porte l'instance de chaque fait passé, et le détecteur la
        // redécrit par le même prédicat que l'objet courant
        // (`RiftboundTriggerDetector` `#le-nieme-objet-filtre`). Trois formes gardent leur refus,
        // chacune sous son nom : un ÉTAT qui tombe (124.1 — seul `stunned` a un instantané, et au
        // fait COURANT seulement), un LIEU (une unité « *here* » passée peut avoir bougé depuis), une
        // CIRCONSTANCE du fait (la charge utile d'un fait passé n'est pas relue).
        if ($ordinal !== null && $conditions !== []) {
            throw new EffectNotCompilable(EffectCompilationRefusal::UnsupportedTrigger, 'ordinal:filtered_subject:state');
        }

        // 355.8 / 383.1 (task-159) — « *here* » sur un `chosen` SEUL se relit sur un fait passé : le
        // choix note la Location de l'objet (`EventFact` `#le-lieu-du-choix`, `The Dreaming Tree`).
        // Tout autre lieu garde son refus.
        // 359.3.f.1 (task-187) — et « *here* » sur un `card_played` SEUL : le fait note où la carte a été
        // jouée (`TriggerListener` `#un-jeu-ici`, `Star Spring`).
        if ($ordinal !== null && $location !== TriggerSubject::LOCATION_ANY
            && !($location === TriggerSubject::LOCATION_HERE && in_array($events, [[GameEvent::Chosen], [GameEvent::CardPlayed]], true))
        ) {
            throw new EffectNotCompilable(EffectCompilationRefusal::UnsupportedTrigger, 'ordinal:filtered_subject:location');
        }

        // 383.1 (task-159) — une CIRCONSTANCE du fait se relit sur un fait passé : les quatre
        // qualificatifs lisent la charge utile (`EventQualifier::isSatisfiedBy()`), et le registre du
        // tour la garde ({@see \App\Plugin\Riftbound\Game\Trigger\TurnLedger}).

        return new TriggerListener(
            $abilityIndex,
            $events,
            $role,
            $object,
            $location,
            $cardTypeIds,
            $statFloors,
            turnOwner: $turnOwner,
            window: $window,
            ordinal: $ordinal,
            controller: $controller,
            conditions: $conditions,
            excludesSelf: $excludesSelf,
            qualifiers: $qualifiers,
            origin: $origin,
            designation: $designation,
            departsFromHere: $departsFromHere,
            firstOfTheGame: $firstOfTheGame,
            lacksTags: $lacksTags,
            tags: $tags,
            lacksConditions: $lacksConditions,
        );
    }

    /**
     * <a id="ici-ecrit-en-predicat"></a>
     * **359.3.f.1 — « *here* » écrit en PRÉDICAT sur le sujet** (task-187) : « *a unit here is
     * returned to a player's hand* » (`Ripper's Bay`), « *plays a non-token unit here* » (`Star
     * Spring`). La grammaire pose `is_at_my_battlefield` dans le filtre du sujet et `location: any` ;
     * c'est le « *here* » de la source, que `location` sait déjà dire. Deux faits le lisent, chacun
     * à sa façon : un `card_played` est arrivé ICI (la lecture de `Valley of Idols`), un `returned` est
     * PARTI d'ici — la carte est en main quand le détecteur regarde, et la Location quittée est notée
     * par le fait (`EventFact` `#dou-part-le-move`, `#depuis-ici`). Tout autre fait garde le refus
     * nommé du prédicat (`#etats-nommes`).
     *
     * @param list<GameEvent> $events
     *
     * @return array{0: mixed, 1: string, 2: bool}
     */
    private static function hereWrittenAsAPredicate(mixed $filterNode, array $events, string $location, bool $departsFromHere): array
    {
        $named = is_array($filterNode) && is_array($filterNode['filter']['namedConditions'] ?? null)
            ? $filterNode['filter']['namedConditions']
            : [];

        if (!is_array($filterNode) || !in_array(self::TARGET_HERE, $named, true)
            || $location !== TriggerSubject::LOCATION_ANY || $departsFromHere
            || !in_array($events, [[GameEvent::CardPlayed], [GameEvent::Returned]], true)
        ) {
            return [$filterNode, $location, $departsFromHere];
        }

        $filterNode['filter']['namedConditions'] = array_values(array_diff($named, [self::TARGET_HERE]));

        return [$filterNode, TriggerSubject::LOCATION_HERE, $events === [GameEvent::Returned]];
    }

    /**
     * **Le filtre du sujet, ou celui qu'un `matches_filter` redit** — voir `#matches-filter`.
     *
     * Trois issues, et la troisième est la seule qui refuse : le sujet le porte seul (le cas
     * ordinaire), un `matches_filter` le porte seul (`unl-215-219`, dont `subject.filter` est nul),
     * ou les deux le portent et **doivent dire la même chose**. Retenir l'un des deux sans le
     * contrôler jetterait une restriction en silence, exactement comme `#role-niche`.
     *
     * @param array<string, mixed>|null $matchesFilter
     *
     * @return array<string, mixed>|null la `TargetPhrase` du sujet, telle que `filter()` la lit
     *
     * @throws EffectNotCompilable
     */
    private function reconcileSubjectFilter(mixed $subjectFilter, ?array $matchesFilter): mixed
    {
        if ($matchesFilter === null) {
            return $subjectFilter;
        }

        if (!is_array($subjectFilter)) {
            // La grammaire d'avant la 71 : tout est dans `filters[]`, et le sujet ne dit rien. La
            // phrase est reconstruite avec le `determiner` que `filter()` exige, `a` étant le seul
            // que les 17 nœuds du corpus écrivent.
            return ['determiner' => self::SUPPORTED_DETERMINER, 'filter' => $matchesFilter];
        }

        // `==` et non `===` : voir `assertReferenceRestatesTheSubject()`.
        if (($subjectFilter['filter'] ?? null) != $matchesFilter) {
            throw new EffectNotCompilable(
                EffectCompilationRefusal::UnsupportedTrigger,
                'filters:matches_filter:differs',
            );
        }

        return $subjectFilter;
    }

    /**
     * **Les deux clefs de la grammaire disent la même chose, ou la capacité est refusée** — voir
     * la constante `#deux-noms-une-question`.
     *
     * <a id="deux-ordinaux"></a>
     * `ven-044-166` (`Astral Heron`) porte les deux et elles s'accordent sur `1`. Deux rangs
     * DIFFÉRENTS sur une même capacité ne diraient pas quoi compter — « la première » et « la
     * seconde » du même fait ne peuvent pas être vraies ensemble —, donc le refus porte son nom
     * plutôt que d'en retenir un des deux.
     *
     * @throws EffectNotCompilable
     */
    private function reconcileOrdinals(?int $fromFilter, ?int $fromRestriction): ?int
    {
        if ($fromFilter !== null && $fromRestriction !== null && $fromFilter !== $fromRestriction) {
            throw new EffectNotCompilable(
                EffectCompilationRefusal::UnsupportedTrigger,
                'ordinal:conflict',
            );
        }

        return $fromFilter ?? $fromRestriction;
    }

    /**
     * Les CIRCONSTANCES que ce moteur sait évaluer — **deux genres sur six**, et les quatre autres
     * refusés par leur nom (`EffectCompilationRefusal::UnsupportedTriggerRestriction`
     * `#par-famille`).
     *
     * <a id="deux-genres"></a>
     * ## Pourquoi ces deux-là, et pas par facilité
     *
     * Le critère est celui de `filter()` un cran plus bas : **une circonstance entre si le plateau
     * la porte déjà**, jamais si on peut l'approcher. `turn_owner` se lit sur
     * `Boardgame::turnPlayerIndex()` (304) et `window` sur `Boardgame::showdown()` plus
     * `Showdown::isCombat()` (308.1, 464) — deux lectures qui existaient avant cette tranche et
     * dont aucune n'a demandé un champ de plus.
     *
     * **`ordinal` est entré à la task-75** (le registre du tour, schéma 1.35) et
     * **`event_qualifier` à la task-98** (la charge utile d'un fait, schéma 1.42) : les deux ont
     * demandé exactement ce que ce paragraphe annonçait — un état de plus, parce que rien ne le
     * redérivait. **Les DEUX derniers demandent encore quelque chose que rien ne produit** : un
     * `[Hidden]` pour `origin` (811, sans producteur) et le compte des unités d'un camp **à
     * l'instant du fait** pour `designation` (464.2.c).
     *
     * <a id="un-qualifier-sur-quatre-reste-dehors"></a>
     * **Quatre des cinq `event_qualifier` sont lus, le cinquième est refusé par son nom** :
     * `of_gear` a **zéro occupant** au corpus, donc l'écrire serait une branche qu'aucun artefact
     * n'exerce ({@see \App\Plugin\Riftbound\Game\Trigger\EventQualifier}).
     *
     * **La circonstance est lue relativement au CONTRÔLEUR** (740.1.a) et pas à un siège absolu,
     * ce qui est la raison pour laquelle la grammaire écrit `self`/`opponent` : c'est le détecteur
     * qui résout le siège, avec la source sous la main.
     *
     * @param array<string, mixed> $subject
     * @return array{0: string|null, 1: string|null, 2: int|null, 3: list<EventQualifier>, 4: TriggerOrigin|null, 5: TriggerDesignation|null}
     *
     * @throws EffectNotCompilable
     */
    private function circumstances(array $subject): array
    {
        $turnOwner = null;
        $window = null;
        $ordinal = null;
        $qualifiers = [];
        $origin = null;
        $designation = null;

        $restrictions = is_array($subject['restrictions'] ?? null) ? $subject['restrictions'] : [];
        foreach ($restrictions as $restriction) {
            if (!is_array($restriction) || !is_string($restriction['kind'] ?? null)) {
                throw new EffectNotCompilable(EffectCompilationRefusal::UnsupportedTriggerRestriction, 'unnamed');
            }

            if ($restriction['kind'] === self::ORDINAL_RESTRICTION) {
                $ordinal = $this->restrictionOrdinal($restriction, $ordinal);

                continue;
            }

            if ($restriction['kind'] === self::EVENT_QUALIFIER_RESTRICTION) {
                $qualifiers[] = $this->eventQualifier($restriction);

                continue;
            }

            if ($restriction['kind'] === self::ORIGIN_RESTRICTION) {
                $origin = $this->restrictionOrigin($restriction, $origin);

                continue;
            }

            if ($restriction['kind'] === self::DESIGNATION_RESTRICTION) {
                $designation = $this->restrictionDesignation($restriction, $designation);

                continue;
            }

            // 434 / 818.2.a (task-165) — « *attach an Equipment TO ME* » : lu par
            // `attachedTags()`, qui a besoin de l'événement et du sujet.
            if ($restriction['kind'] === self::PARTICIPANT_RESTRICTION) {
                continue;
            }

            $value = match ($restriction['kind']) {
                'turn_owner' => $restriction['player'] ?? null,
                'window' => $restriction['window'] ?? null,
                default => throw new EffectNotCompilable(
                    EffectCompilationRefusal::UnsupportedTriggerRestriction,
                    $restriction['kind'],
                ),
            };

            // Une valeur hors de ce que le genre déclare est refusée sous le genre : la garde
            // du vocabulaire fermé vit dans le schéma et dans son test de corpus, et un `match`
            // qui retomberait ici sans le dire réintroduirait le silence qu'on retire.
            if (!is_string($value)) {
                throw new EffectNotCompilable(
                    EffectCompilationRefusal::UnsupportedTriggerRestriction,
                    $restriction['kind'],
                );
            }

            if ($restriction['kind'] === 'turn_owner') {
                $turnOwner = $value;
            } else {
                $window = $value;
            }
        }

        return [$turnOwner, $window, $ordinal, $qualifiers, $origin, $designation];
    }

    /**
     * <a id="lattache-a-moi"></a>
     * **434 / 818.2.a — « *When you attach an Equipment TO ME* »** (`Aphelios, Exalted`, `Jax,
     * Unrelenting`, task-165) : le sujet est la source (« *me* ») et la restriction `participant`
     * décrit l'AUTRE objet du fait — la carte attachée, que l'événement porte en `sourceInstanceId`
     * pendant que le Top-Most voyage en participant ({@see \App\Plugin\Riftbound\Game\Action\Attach}).
     * Une seule forme : des TAGS (133.8.a, « *an Equipment* »), sur `attach`, sujet `self` ; toute
     * autre refuse par son nom (`participant:{champ}`). Rend `[]` quand le sujet n'en porte aucune.
     *
     * @param array<string, mixed> $subject
     * @param list<GameEvent>      $events
     *
     * @return list<string>
     *
     * @throws EffectNotCompilable
     */
    private function attachedTags(array $subject, array $events, string $object): array
    {
        $restrictions = is_array($subject['restrictions'] ?? null) ? $subject['restrictions'] : [];
        $tags = [];

        foreach ($restrictions as $restriction) {
            if (!is_array($restriction) || ($restriction['kind'] ?? null) !== self::PARTICIPANT_RESTRICTION) {
                continue;
            }

            $filter = is_array($restriction['filter']['filter'] ?? null) ? $restriction['filter']['filter'] : [];

            if ($events !== [GameEvent::Attached] || $object !== TriggerSubject::OBJECT_SELF || $tags !== []) {
                throw new EffectNotCompilable(EffectCompilationRefusal::UnsupportedTriggerRestriction, 'participant:shape');
            }

            foreach ($filter as $field => $value) {
                if ($field !== 'tags' && $value !== null && $value !== []) {
                    throw new EffectNotCompilable(
                        EffectCompilationRefusal::UnsupportedTriggerRestriction,
                        'participant:filter:' . (is_string($field) ? $field : 'malformed'),
                    );
                }
            }

            // 133.8.a — l'identifiant que le plateau porte (`TagVocabulary`), jamais le libellé imprimé.
            foreach (is_array($filter['tags'] ?? null) ? $filter['tags'] : [] as $label) {
                $tags[] = (is_string($label) ? TagVocabulary::originIdOf($label) : null)
                    ?? throw new EffectNotCompilable(EffectCompilationRefusal::UnsupportedTriggerRestriction, 'participant:filter:tag');
            }

            if ($tags === []) {
                throw new EffectNotCompilable(EffectCompilationRefusal::UnsupportedTriggerRestriction, 'participant:filter:no_tag');
            }
        }

        return $tags;
    }

    /**
     * **La CIRCONSTANCE du fait lui-même** (task-98) — quatre valeurs lues, la cinquième refusée
     * par son nom (`#un-qualifier-sur-quatre-reste-dehors`).
     *
     * Le refus porte le **qualifier** et non le genre : « `event_qualifier` » disait jusqu'ici neuf
     * cartes sous un mot, et ce que chacune attend n'était pas le même chantier.
     *
     * @param array<mixed> $restriction
     *
     * @throws EffectNotCompilable
     */
    private function eventQualifier(array $restriction): EventQualifier
    {
        $qualifier = $restriction['qualifier'] ?? null;
        $known = is_string($qualifier) ? EventQualifier::tryFrom($qualifier) : null;

        return $known ?? throw new EffectNotCompilable(
            EffectCompilationRefusal::UnsupportedTriggerRestriction,
            'event_qualifier:' . (is_string($qualifier) ? $qualifier : 'unnamed'),
        );
    }

    /**
     * **419.1.a / 811 — D'OÙ la carte jouée devait partir**, et les DEUX mots qui disent la même
     * zone ({@see TriggerOrigin} `#deux-mots-un-fait`).
     *
     * C'est la CINQUIÈME circonstance lue, et la première qui n'interroge ni le plateau, ni le
     * registre du tour, ni la charge utile d'un fait : ce qu'elle compare est l'**origine de
     * l'item** que le cri de `card_played` transporte (419.4.a). Le critère de `#deux-genres`
     * s'applique tel quel — elle entre parce que `ChainItem::$origin` est déjà porté (1.51) et
     * qu'il ne manquait qu'un chemin jusqu'au détecteur.
     *
     * **Deux `origin` qui se contrediraient LÈVENT**, la stance de `reconcileOrdinals()` : une
     * carte ne part pas de deux zones, et en choisir une serait inventer la circonstance. Zéro
     * occupant — les douze artefacts du corpus n'en écrivent qu'une par clause.
     *
     * @param array<mixed> $restriction
     *
     * @throws EffectNotCompilable
     */
    private function restrictionOrigin(array $restriction, ?TriggerOrigin $seen): TriggerOrigin
    {
        $origin = $restriction['origin'] ?? null;
        $read = is_string($origin) ? TriggerOrigin::tryFrom($origin) : null;

        if ($read === null) {
            throw new EffectNotCompilable(
                EffectCompilationRefusal::UnsupportedTriggerRestriction,
                'origin:' . (is_string($origin) ? $origin : 'none'),
            );
        }

        if ($seen !== null && $seen !== $read) {
            throw new EffectNotCompilable(
                EffectCompilationRefusal::UnsupportedTriggerRestriction,
                'origin:conflict',
            );
        }

        return $read;
    }

    /**
     * <a id="la-designation"></a>
     * **740.2.a / 740.2.b — « *attacks or defends ALONE* »** (`Mask of Foresight`, `Fiora,
     * Peerless`, task-145), la SIXIÈME circonstance lue ({@see TriggerDesignation}).
     *
     * Le genre attendait « *le compte des unités d'un camp à l'instant du fait* » ; il se lit sur
     * le Board de la détection, qui EST celui du fait — la 323.2 pose la désignation pendant le
     * Cleanup et le détecteur regarde juste après ({@see TriggerDesignation} `#lu-a-la-detection`).
     * Deux valeurs contradictoires sur une même clause LÈVENT, la stance de `restrictionOrigin()`.
     *
     * @param array<mixed> $restriction
     *
     * @throws EffectNotCompilable
     */
    private function restrictionDesignation(array $restriction, ?TriggerDesignation $seen): TriggerDesignation
    {
        $written = $restriction['designation'] ?? null;
        $read = is_string($written) ? TriggerDesignation::tryFrom($written) : null;

        if ($read === null) {
            throw new EffectNotCompilable(
                EffectCompilationRefusal::UnsupportedTriggerRestriction,
                'designation:' . (is_string($written) ? $written : 'none'),
            );
        }

        if ($seen !== null && $seen !== $read) {
            throw new EffectNotCompilable(
                EffectCompilationRefusal::UnsupportedTriggerRestriction,
                'designation:conflict',
            );
        }

        return $read;
    }

    /**
     * **L'objet d'une désignation est l'unité que la 323.2 désigne**, et seuls les deux cris de la
     * 464.2.c le portent en source : sur un autre fait, « *alone* » ne dirait pas de QUELLE unité
     * il parle. Refusé par son nom, zéro occupant au corpus.
     *
     * @param list<GameEvent> $events
     *
     * @throws EffectNotCompilable
     */
    private function assertDesignationIsOnADesignation(?TriggerDesignation $designation, array $events): void
    {
        if ($designation === null) {
            return;
        }

        foreach ($events as $event) {
            if ($event !== GameEvent::GainsAttackerDesignation && $event !== GameEvent::GainsDefenderDesignation) {
                throw new EffectNotCompilable(
                    EffectCompilationRefusal::UnsupportedTriggerRestriction,
                    'designation:' . $designation->value . ':event:' . $event->value,
                );
            }
        }
    }

    /**
     * **La famille B de la task-71, sous la clef de la 71** — « *your second card in a turn* ».
     *
     * Elle disait « *un compteur par tour, que rien ne porte* » ; le registre du tour le porte
     * depuis le schéma 1.35, donc le refus tombe pour la portée `turn` et **reste** pour toute
     * autre, qui demanderait un registre d'une autre durée de vie. Le rang lui-même est le `n` de
     * la grammaire — l'`ordinal` du filtre sous un autre nom, voir `#deux-noms-une-question`.
     *
     * @param array<mixed> $restriction
     *
     * @throws EffectNotCompilable
     */
    private function restrictionOrdinal(array $restriction, ?int $seen): int
    {
        $scope = $restriction['scope'] ?? null;
        if ($scope !== self::ORDINAL_RESTRICTION_SCOPE_TURN) {
            throw new EffectNotCompilable(
                EffectCompilationRefusal::UnsupportedTriggerRestriction,
                'ordinal:scope:' . (is_string($scope) ? $scope : 'none'),
            );
        }

        $ordinal = $restriction['n'] ?? null;
        if (!is_int($ordinal) || $ordinal < 1) {
            throw new EffectNotCompilable(
                EffectCompilationRefusal::UnsupportedTriggerRestriction,
                'ordinal:n:none',
            );
        }

        if ($seen !== null && $seen !== $ordinal) {
            throw new EffectNotCompilable(
                EffectCompilationRefusal::UnsupportedTriggerRestriction,
                'ordinal:conflict',
            );
        }

        return $ordinal;
    }

    /**
     * **La référence sans rôle ne dit-elle rien de plus que le sujet ?** — voir
     * `#reference-redit-le-sujet`.
     *
     * Une phrase qui redit le sujet est une redondance de grammaire ; une phrase qui ajoute une
     * zone, une quantité ou un autre filtre est une **restriction**, et la lire comme « aucun
     * rôle » la jetterait en silence. Le refus porte son nom (`role:none:reference_differs`) plutôt
     * que de retomber sur l'ancien `role:none`, qui ne dirait plus ce qui ne va pas.
     *
     * @throws EffectNotCompilable
     */
    private function assertReferenceRestatesTheSubject(mixed $reference, mixed $subjectFilter): void
    {
        if (!is_array($reference)) {
            return;
        }

        $inner = is_array($subjectFilter) ? ($subjectFilter['filter'] ?? null) : null;
        $restatesTheSubject = ($reference['zone'] ?? null) === null
            && ($reference['quantity'] ?? null) === null
            // `==` et non `===` : deux `SelectorFilterNode` identiques sont deux tableaux de mêmes
            // clefs et mêmes valeurs, dont l'ORDRE des clefs n'est pas une information. Un `===`
            // ferait dépendre une lecture de règle de l'ordre de sérialisation du générateur.
            && ($reference['filter'] ?? null) == $inner;

        if (!$restatesTheSubject) {
            throw new EffectNotCompilable(
                EffectCompilationRefusal::UnsupportedTrigger,
                'role:none:reference_differs',
            );
        }
    }

    /**
     * <a id="le-siege-redit"></a>
     * **383.1 / 189 — ce sujet ne décrit-il QUE le siège que le rôle nomme déjà ?**
     *
     * Quatre cartes du corpus écrivent « *your [Nth] card each turn* » (`Astral Heron`,
     * `Darius, Trifarian` ×2, `Frigid Jewel`), et la grammaire les rend toutes sous la même forme :
     * `subject.object: filtered`, `filter.determiner: each`, un `SelectorFilterNode` dont le seul
     * champ non vide est `controller: friendly`, et un `ordinal` en `subject.restrictions[]`.
     *
     * ## Ce qu'il faut vérifier, et pourquoi chacun
     *
     * | Ce qui est exigé | Pourquoi |
     * |---|---|
     * | l'objet n'est décrit par **rien** | un `cardTypeIds`, un tag, un état ou une exclusion serait une restriction que le registre du tour ne saurait pas rejouer — c'est le motif entier de `#ordinal-et-filtre` |
     * | `controller: friendly` | c'est la seule chose que le filtre dise, et le contrôleur **SURVIT** au changement de zone (189, `#controller-relatif`) |
     * | `role: controller` | le rôle dit « *le fait m'est arrivé* », donc il pose déjà exactement le siège que le filtre redit — les deux ensemble ne disent pas deux choses |
     * | l'événement rend l'objet au siège du fait | `card_played` (419.4.a, « *the act of playing the card has been completed* ») et `draw` (413.1, « *a single card … into their hand* ») : dans les deux, le joueur dont l'action produit le fait CONTRÔLE la carte concernée (189, 411.1). Ce n'est **pas** vrai en général — une unité AMIE peut mourir de l'action d'un adversaire (`#le-sujet-est-un-objet`) —, donc la liste est fermée et mesurée |
     * | aucun `matches_filter` | il redirait l'objet, que ce sujet n'a plus |
     *
     * **Sans le quatrième, la réconciliation serait FAUSSE** : `permanent_killed` porte un siège
     * qui n'est pas le contrôleur de l'objet, donc y lire « friendly » comme « mon siège » ferait
     * compter au registre des faits que la carte n'a pas écrits.
     *
     * **Tout ce qui n'est pas cette forme est refusé PAR SON NOM**, et zéro carte du corpus tombe
     * dans l'un de ces refus : les quatre `determiner: each` du corpus sont la forme exacte, et
     * toute autre `determiner` continue de buter sur `filter()` (`determiner:{valeur}`).
     *
     * @param list<GameEvent>           $events
     * @param array<string, mixed>|null $matchesFilter
     *
     * @throws EffectNotCompilable
     */
    private function assertSubjectStatesOnlyTheSeat(
        mixed $filter,
        string $role,
        array $events,
        ?array $matchesFilter,
    ): void {
        $prefix = 'determiner:each:';

        if ($role !== self::CONTROLLER_ROLE) {
            throw new EffectNotCompilable(EffectCompilationRefusal::UnsupportedTrigger, $prefix . 'role:' . $role);
        }

        if ($matchesFilter !== null) {
            throw new EffectNotCompilable(EffectCompilationRefusal::UnsupportedTrigger, $prefix . 'matches_filter');
        }

        foreach ($events as $event) {
            if (!in_array($event, self::SEAT_STATING_EVENTS, true)) {
                throw new EffectNotCompilable(
                    EffectCompilationRefusal::UnsupportedTrigger,
                    $prefix . 'event:' . $event->value,
                );
            }
        }

        if (!is_array($filter)) {
            throw new EffectNotCompilable(EffectCompilationRefusal::UnsupportedTrigger, $prefix . 'filter:none');
        }

        foreach (['bindingId', 'quantity', 'zone', 'reference'] as $field) {
            if (($filter[$field] ?? null) !== null) {
                throw new EffectNotCompilable(
                    EffectCompilationRefusal::UnsupportedTrigger,
                    $prefix . 'filter.' . $field,
                );
            }
        }

        $inner = is_array($filter['filter'] ?? null) ? $filter['filter'] : [];

        foreach ($inner as $field => $value) {
            if ($value === null || $value === [] || $field === 'controller') {
                continue;
            }

            throw new EffectNotCompilable(
                EffectCompilationRefusal::UnsupportedTrigger,
                $prefix . 'describes:' . (is_string($field) ? $field : 'malformed'),
            );
        }

        if (($inner['controller'] ?? null) !== TargetController::Friendly->value) {
            $controller = $inner['controller'] ?? null;

            throw new EffectNotCompilable(
                EffectCompilationRefusal::UnsupportedTrigger,
                $prefix . 'controller:' . (is_string($controller) ? $controller : 'none'),
            );
        }
    }

    /**
     * Le filtre d'un `object: filtered`, **ou un refus nommé pour chaque champ non honoré**.
     *
     * <a id="filtre"></a>
     * ## Deux champs évalués, et la discipline qui décide lesquels
     *
     * C'est celle d'`UNREPRESENTED_FIELDS` (`#tout-ou-rien`) appliquée au sujet : **un champ non
     * nul que ce moteur n'évalue pas fait refuser la carte**, jamais « on ignore ce qu'on ne sait
     * pas lire ». Le recensement du corpus est ce qui a fixé la liste — sur les dix déclenchements
     * `filtered` qui passent tous les autres contrôles, les champs employés sont `cardTypeIds` (9),
     * `namedConditions` (5 : `is_mighty`, `is_token`), `statComparisons` (3) et `excludes` (2).
     *
     * Deux sont évalués, les deux autres refusés par leur nom :
     *
     * | Champ | Ici | Pourquoi |
     * |---|---|---|
     * | `cardTypeIds` | évalué | la classification du corpus, que le plateau porte déjà |
     * | `statComparisons` | évalué pour `energy_cost`/`power_cost` en `>=` | un coût **imprimé**, donc une lecture du corpus et non du plateau |
     * | `controller` | **évalué depuis la task-80** | `friendly`/`enemy` lus relativement à la SOURCE (740.1.a) par le prédicat d'une cible ({@see TargetController::admits()}) — 42 nœuds du corpus, 24 `friendly` et 18 `enemy` |
     * | `namedConditions` | **trois évalués sur cinq depuis la task-80** | voir `#etats-nommes` |
     * | `excludes` | **évalué depuis la task-80** | « *another friendly unit* » (740.1.a) : le participant ≠ la source, une ligne. Les 10 nœuds du corpus disent tous `{role: self}`, et toute autre forme est refusée par son nom |
     *
     * <a id="etats-nommes"></a>
     * ## `namedConditions` — ⚖️ n°2 de la task-80, et la mesure qui le borne
     *
     * Cinq prédicats occupent ce champ au corpus, et **le couple (prédicat, événement écouté) est
     * ce qui décide**, jamais le prédicat seul :
     *
     * | Prédicat | Nœuds | Événement écouté | Ici |
     * |---|---|---|---|
     * | `is_token` | 2 | `card_played` | **évalué** — {@see CardInstance::$isToken} (179, schéma 1.28), une identité que rien ne fait tomber |
     * | `is_stunned` | 1 | `permanent_killed` | lu par {@see TargetState} (423.1.a), et **refusé sur cet événement-là** |
     * | `is_buffed` | 1 | `permanent_killed` | idem par {@see CardInstance::isBuffed()} (704) |
     * | `is_mighty` | 3 | `card_played` | **évalué depuis la task-158** — la Might courante sur le Board (710), l'imprimée hors du Board (711), par `LayersResolver::of()` ({@see SubjectCondition} `#mighty`) |
     * | `is_at_my_battlefield` | 3 | `permanent_killed` | **nommé non écrit** : c'est le « *here* » de la 359.3.f.1 écrit en prédicat, et le lire ici doublerait `location` |
     *
     * <a id="un-etat-qui-tombe"></a>
     * **UN ÉTAT QUE LE CHANGEMENT DE ZONE FAIT TOMBER N'EST PAS LISIBLE AU LOOK-BACK**, et c'est le
     * seul refus de cette task qui vienne d'une règle plutôt que d'un manque de code.
     * `CardInstance::moveTo()` remet à zéro `buffed` (705), `stunned` (124.1) et `empowered`
     * (441.2) dès que l'objet quitte le Board ; or le détecteur regarde **après** le Cleanup, donc
     * une unité tuée est déjà au Trash (808.1.d.3) et le prédicat répond `false` **par
     * construction**. Évaluer quand même donnerait une capacité qui ne part jamais, en silence — ce
     * que `#grain` interdit. Le refus porte son nom (`filter.namedConditions:{prédicat}:looks_back`)
     * et ce qui le débloquerait est un **instantané des attributs dans `EmittedEvent`**, c'est-à-dire
     * une montée de schéma (le registre du tour sérialise ces événements).
     *
     * **Le contrôleur, lui, SURVIT** (189) : c'est ce qui rend `filter.controller` lisible au
     * look-back là où aucun état binaire ne l'est.
     *
     * <a id="controller-relatif"></a>
     * **`controller` ne se compare PAS au siège de l'événement**, et c'est toute la question que la
     * task-80 a ouverte : « *when an **enemy** unit dies* » parle du contrôleur de l'UNITÉ (189),
     * pas du siège dont l'action a produit la mort. Le détecteur comparait le second
     * (`RiftboundTriggerDetector::matches()`), ce qui rendait la phrase inexprimable ; le filtre la
     * porte maintenant, et `TargetController::admits()` la lit — le **même** prédicat qu'une cible,
     * `#jamais-deux-listes` posé sur le contrôleur.
     *
     * `determiner` est contrôlé plutôt que supposé : les dix cas du corpus disent tous `a`, et un
     * `each`/`the` dirait autre chose de la quantité.
     *
     * @param list<GameEvent> $events les faits écoutés — lus pour le seul refus de `#un-etat-qui-tombe`
     *
     * @return array{list<string>, array<string, int>, TargetController|null, list<SubjectCondition>, bool, list<string>, list<string>, list<SubjectCondition>}
     *
     * @throws EffectNotCompilable
     */
    private function filter(mixed $filter, array $events = []): array
    {
        if (!is_array($filter)) {
            // `TriggerSubject::filteredByConditions()` — la restriction vit dans `filters[]`, que
            // le contrôle du dessus a déjà refusée. Écrit quand même : un `filtered` sans filtre
            // qui arriverait ici serait un sujet qui promet une restriction et n'en porte aucune.
            throw new EffectNotCompilable(EffectCompilationRefusal::UnsupportedTrigger, 'filter:none');
        }

        foreach (['bindingId', 'quantity', 'zone', 'reference'] as $field) {
            if (($filter[$field] ?? null) !== null) {
                throw new EffectNotCompilable(EffectCompilationRefusal::UnsupportedTrigger, 'filter.' . $field);
            }
        }

        if (($filter['determiner'] ?? null) !== self::SUPPORTED_DETERMINER) {
            throw new EffectNotCompilable(
                EffectCompilationRefusal::UnsupportedTrigger,
                'determiner:' . (is_string($filter['determiner'] ?? null) ? $filter['determiner'] : 'none'),
            );
        }

        $inner = is_array($filter['filter'] ?? null) ? $filter['filter'] : [];

        foreach ($inner as $field => $value) {
            if (($value === null || $value === []) || in_array($field, self::EVALUATED_FILTER_FIELDS, true)) {
                continue;
            }

            throw new EffectNotCompilable(
                EffectCompilationRefusal::UnsupportedTrigger,
                'filter.' . (is_string($field) ? $field : 'malformed'),
            );
        }

        $types = is_array($inner['cardTypeIds'] ?? null) ? $inner['cardTypeIds'] : [];
        $comparisons = is_array($inner['statComparisons'] ?? null) ? $inner['statComparisons'] : [];

        return [
            array_values(array_map(strval(...), $types)),
            $this->statFloors($comparisons),
            $this->subjectController($inner['controller'] ?? null),
            $this->subjectConditions($inner['namedConditions'] ?? null, $events),
            $this->excludesTheSource($inner['excludes'] ?? null),
            $this->lackedTags($inner['lacksTags'] ?? null),
            $this->lackedTags($inner['tags'] ?? null, 'tags'),
            $this->lackedConditions($inner['lacksNamedConditions'] ?? null),
        ];
    }

    /**
     * `filter.lacksNamedConditions` → les prédicats que l'objet du fait ne doit PAS satisfaire
     * (`TriggerListener` `#sans-cet-etat`, task-187), ou un refus nommé. Seul un état qui SURVIT au
     * changement de zone est admis — `is_token` (185.1, une identité de l'instance) : un état qui
     * tombe se lirait `false` au look-back et nierait à tort (`#un-etat-qui-tombe`).
     *
     * @return list<SubjectCondition>
     *
     * @throws EffectNotCompilable
     */
    private function lackedConditions(mixed $conditions): array
    {
        $read = [];

        foreach (is_array($conditions) ? $conditions : [] as $name) {
            $condition = is_string($name) ? SubjectCondition::tryFrom($name) : null;

            if ($condition === null || !$condition->survivesAZoneChange()) {
                throw new EffectNotCompilable(
                    EffectCompilationRefusal::UnsupportedTrigger,
                    'filter.lacksNamedConditions:' . (is_string($name) ? $name : 'malformed'),
                );
            }

            $read[] = $condition;
        }

        return $read;
    }

    /**
     * `filter.lacksTags` → les `originId` que l'objet du fait ne doit pas porter
     * (`TriggerListener` `#sans-ce-tag`), ou un refus qui nomme le tag inconnu. Le même lecteur rend
     * `filter.tags`, ceux qu'il doit porter (`#avec-ce-tag`, task-182).
     *
     * @return list<string>
     *
     * @throws EffectNotCompilable
     */
    private function lackedTags(mixed $labels, string $field = 'lacksTags'): array
    {
        $tags = [];

        foreach (is_array($labels) ? $labels : [] as $label) {
            $originId = is_string($label) ? TagVocabulary::originIdOf($label) : null;

            $tags[] = $originId ?? throw new EffectNotCompilable(
                EffectCompilationRefusal::UnsupportedTrigger,
                'filter.' . $field . ':' . (is_string($label) ? $label : 'malformed'),
            );
        }

        return $tags;
    }

    /**
     * `filter.namedConditions` → les prédicats évaluables, ou un refus nommé — voir `#etats-nommes`.
     *
     * @param list<GameEvent> $events
     *
     * @return list<SubjectCondition>
     *
     * @throws EffectNotCompilable
     */
    private function subjectConditions(mixed $conditions, array $events): array
    {
        if (!is_array($conditions) || $conditions === []) {
            return [];
        }

        $looksBack = array_filter($events, static fn (GameEvent $event): bool => $event->looksBack()) !== [];
        $read = [];

        foreach ($conditions as $name) {
            $condition = is_string($name) ? SubjectCondition::tryFrom($name) : null;

            if ($condition === null) {
                throw new EffectNotCompilable(
                    EffectCompilationRefusal::UnsupportedTrigger,
                    'filter.namedConditions:' . (is_string($name) ? $name : 'malformed'),
                );
            }

            // `#un-etat-qui-tombe` — l'état a disparu avec la zone, donc le lire répondrait `false`
            // par construction et la capacité ne partirait jamais.
            // 423.1.a — sauf l'état que le fait NOTE avant le déplacement (`SubjectCondition`
            // `#note-par-le-fait`, schéma 1.57, task-148).
            if ($looksBack && !$condition->survivesAZoneChange() && !$condition->isRecordedByTheFact($events)) {
                throw new EffectNotCompilable(
                    EffectCompilationRefusal::UnsupportedTrigger,
                    'filter.namedConditions:' . $condition->value . ':looks_back',
                );
            }

            $read[] = $condition;
        }

        return $read;
    }

    /**
     * `filter.excludes` → « le participant n'est pas la source » (740.1.a), ou un refus nommé.
     *
     * Les **10** nœuds du corpus disent `{role: self}` et rien d'autre — « *another friendly
     * unit* », « *a unit other than me* ». Une exclusion qui viserait autre chose désignerait un
     * objet que le sujet ne nomme pas, donc elle est refusée par son nom.
     *
     * @throws EffectNotCompilable
     */
    private function excludesTheSource(mixed $excludes): bool
    {
        if ($excludes === null) {
            return false;
        }

        $role = is_array($excludes) ? ($excludes['role'] ?? null) : null;

        if ($role !== self::SELF_ROLE) {
            throw new EffectNotCompilable(
                EffectCompilationRefusal::UnsupportedTrigger,
                'filter.excludes:' . (is_string($role) ? $role : 'malformed'),
            );
        }

        return true;
    }

    /**
     * `filter.controller` → le prédicat d'une cible, ou un refus nommé — voir `#controller-relatif`.
     *
     * La valeur est **contrôlée et jamais castée** : une troisième valeur qu'inventerait la
     * grammaire doit faire refuser la carte par son nom, jamais devenir `friendly` par défaut.
     *
     * @throws EffectNotCompilable
     */
    private function subjectController(mixed $controller): ?TargetController
    {
        if ($controller === null) {
            return null;
        }

        $resolved = is_string($controller) ? TargetController::tryFrom($controller) : null;

        if ($resolved === null) {
            throw new EffectNotCompilable(
                EffectCompilationRefusal::UnsupportedTrigger,
                'filter.controller:' . (is_string($controller) ? $controller : 'malformed'),
            );
        }

        return $resolved;
    }

    /**
     * `statComparisons` → `stat => minimum`, ou un refus nommé.
     *
     * Une seule forme est honorée, et c'est celle que les trois cas du corpus écrivent : le coût
     * **imprimé** de l'objet, comparé à une constante par un `>=`. `Lady of Luminosity - Starter`
     * dit « a spell with Energy cost 5 or more », `Yordle Explorer` « a card with Power cost 🌈🌈 or
     * more » — la 383 les évalue sur ce qui a déclenché, d'où le `reference.role: filtered_object`
     * qui est contrôlé et non supposé : un `stat_ref` portant sur autre chose parlerait d'une autre
     * carte.
     *
     * **Deux comparaisons sur la même statistique sont refusées plutôt que fusionnées** : garder la
     * plus contraignante serait une décision que rien n'autorise, et aucune carte n'en porte.
     *
     * @param array<mixed> $comparisons
     *
     * @return array<string, int>
     *
     * @throws EffectNotCompilable
     */
    private function statFloors(array $comparisons): array
    {
        $floors = [];

        foreach ($comparisons as $comparison) {
            if (!is_array($comparison) || ($comparison['kind'] ?? null) !== 'comparison') {
                throw new EffectNotCompilable(EffectCompilationRefusal::UnsupportedTrigger, 'comparison:malformed');
            }

            $operator = $comparison['operator'] ?? null;
            if ($operator !== self::SUPPORTED_OPERATOR) {
                throw new EffectNotCompilable(
                    EffectCompilationRefusal::UnsupportedTrigger,
                    'operator:' . (is_string($operator) ? $operator : 'none'),
                );
            }

            $left = is_array($comparison['left'] ?? null) ? $comparison['left'] : [];
            $stat = is_string($left['stat'] ?? null) ? $left['stat'] : 'none';

            if (($left['kind'] ?? null) !== 'stat_ref' || !in_array($stat, self::COMPARABLE_STATS, true)) {
                throw new EffectNotCompilable(EffectCompilationRefusal::UnsupportedTrigger, 'stat:' . $stat);
            }

            if (($left['aggregation'] ?? null) !== null
                || ($left['of']['reference']['role'] ?? null) !== self::FILTERED_OBJECT_ROLE) {
                throw new EffectNotCompilable(EffectCompilationRefusal::UnsupportedTrigger, 'stat_of:' . $stat);
            }

            $right = is_array($comparison['right'] ?? null) ? $comparison['right'] : [];
            $threshold = $right['amount'] ?? null;
            if (($right['kind'] ?? null) !== 'constant' || !is_int($threshold)) {
                throw new EffectNotCompilable(EffectCompilationRefusal::UnsupportedTrigger, 'threshold:' . $stat);
            }

            if (array_key_exists($stat, $floors)) {
                throw new EffectNotCompilable(EffectCompilationRefusal::UnsupportedTrigger, 'stat_twice:' . $stat);
            }

            $floors[$stat] = $threshold;
        }

        return $floors;
    }

    /**
     * Voir `#permissifs`.
     *
     * @param array<string, mixed> $ability
     *
     * @throws EffectNotCompilable
     */
    private function assertIgnorableKeyword(array $ability): void
    {
        $keywordId = is_string($ability['keywordId'] ?? null) ? $ability['keywordId'] : 'malformed';

        // 807 / 814 / 810 — APPLIQUÉ par un lecteur du moteur et non ignoré (`#appliques`). C'est le
        // seul endroit du compilateur où une carte passe parce qu'un autre composant fait le
        // travail, d'où la lecture du registre plutôt que d'un littéral : la liste appartient à ceux
        // qui appliquent (`GrantableKeywords` `#une-seule-liste`).
        $applied = GrantableKeywords::tryFrom($keywordId);

        // 809.1.b.2 — **la famille de la 809 est entrée dans le registre à la task-91**, donc son
        // `[Deflect 2]` imprimé (8 cartes du corpus) descend la même branche que `[Assault 2]` :
        // une valeur légitime, refusée seulement si elle n'est pas un entier. La branche autonome
        // qui la lisait plus bas a disparu avec ce déplacement — une seule liste (`#tout-ou-rien`).
        if ($applied instanceof MightKeyword || $applied instanceof AdditionalCostKeyword) {
            // Un `value` non entier serait un artefact malformé, pas un mot-clef à valeur : le
            // résolveur lirait `null` et appliquerait 1 (807.1.b.3), c'est-à-dire une valeur que
            // la carte ne porte pas. Aucun cas au corpus, et le contrôle est ce qui le vérifie.
            if (($ability['value'] ?? null) !== null && !is_int($ability['value'])) {
                throw new EffectNotCompilable(
                    EffectCompilationRefusal::UnsupportedKeyword,
                    $keywordId . ':malformed_value',
                );
            }

            return;
        }

        // 823.1.c.1 / 817 — **la cinquième famille se coupe en deux, et c'est le règlement qui
        // coupe** : `[Hunt X]` écrit « *my controller gains **X** XP* » et `[Vision X]` dit combien
        // de cartes on regarde, là où la 816.2 et la 819.2 disent « *redundant* ». Le prédicat vit
        // dans la famille (`TriggeredKeyword` `#le-x-de-la-famille`) et jamais ici : ce contrôle lit
        // une réponse, il ne la décide pas.
        if ($applied instanceof TriggeredKeyword && $applied->carriesAmount()) {
            if (($ability['value'] ?? null) !== null && !is_int($ability['value'])) {
                throw new EffectNotCompilable(
                    EffectCompilationRefusal::UnsupportedKeyword,
                    $keywordId . ':malformed_value',
                );
            }

            return;
        }

        if ($applied !== null) {
            // 810.2 — une famille **redondante** n'a pas de X, donc un `value` imprimé dirait
            // quelque chose que rien n'applique : `[Ganking 2]` ne donne pas deux permissions. Aucun
            // des 26 nœuds `ganking` du corpus n'en porte, mesuré et non supposé — le contrôle garde
            // la règle plutôt qu'un cas, exactement comme le `:valued` des mots-clefs ignorés.
            if (($ability['value'] ?? null) !== null) {
                throw new EffectNotCompilable(EffectCompilationRefusal::UnsupportedKeyword, $keywordId . ':valued');
            }

            return;
        }

        // 805 / 356.2.b — un mot-clef de **COÛT** : il n'ajoute rien à la résolution, il ajoute une
        // FORME de pose (356.2.b.1) et remplace la façon dont l'unité entre (359.2.d, 805.6).
        // Troisième famille de ce `match`, et la lecture passe par le registre de celui qui
        // l'applique — `AdditionalCost` — pour la raison qui fait déjà lire `GrantableKeywords`
        // au-dessus : la liste appartient à l'appliqueur, jamais à un littéral tenu ici.
        if (AdditionalCost::tryFrom($keywordId) !== null) {
            // 805.1.a — le montant est **fixe** (`[1][C]`), donc un `[Accelerate 2]` imprimé dirait
            // un surcoût que rien n'applique. Aucun des 39 nœuds du corpus n'en porte, mesuré et
            // non supposé — même stance que le `:valued` des redondants.
            if (($ability['value'] ?? null) !== null) {
                throw new EffectNotCompilable(EffectCompilationRefusal::UnsupportedKeyword, $keywordId . ':valued');
            }

            return;
        }

        if (!in_array($keywordId, self::IGNORED_KEYWORDS, true)) {
            throw new EffectNotCompilable(EffectCompilationRefusal::UnsupportedKeyword, $keywordId);
        }

        // Un mot-clef paramétré (`[Accelerate 2]`, `[Empower 1]`) ne peut pas être « seulement une
        // permission » : sa valeur dit quelque chose que rien n'appliquerait. Aucun des trois n'en
        // prend aujourd'hui, et ce contrôle est ce qui le vérifie plutôt que de le supposer.
        if (($ability['value'] ?? null) !== null) {
            throw new EffectNotCompilable(EffectCompilationRefusal::UnsupportedKeyword, $keywordId . ':valued');
        }
    }

    /**
     * <a id="les-preteurs"></a>
     * **477.2 — la population dont cette carte EMPRUNTE les capacités `[Exhaust]`**, ou `null`
     * quand elle n'en emprunte aucune (task-149, {@see BorrowedAbilitiesShape}).
     *
     * Une forme illisible rend `null` et jamais un refus : la carte entière l'a déjà été par son
     * nom à la compilation, donc elle n'est jamais sur le Board d'une partie qui la demanderait.
     */
    public function lendersOf(string $cardId): ?TargetRequirement
    {
        $artifact = $this->artifact($cardId);

        foreach (is_array($artifact['abilities'] ?? null) ? $artifact['abilities'] : [] as $ability) {
            if (!is_array($ability) || !BorrowedAbilitiesShape::isPool($ability)) {
                continue;
            }

            try {
                return BorrowedAbilitiesShape::lendersIn($ability);
            } catch (EffectNotCompilable) {
                return null;
            }
        }

        return null;
    }

    /**
     * **376-381 / 401-406 — les capacités activées que ce moteur sait DÉCLARER**, source par source.
     *
     * <a id="activations"></a>
     * ## Un troisième lecteur, et il répond à la question que les deux autres ne posent pas
     *
     * `compile()` dit ce qu'une **carte** exécute en résolvant, `compileAbility()` ce qu'**une** de
     * ses capacités exécute quand son item résout. Aucun des deux ne dit *ce qu'un joueur peut
     * déclarer maintenant*, et c'est ce que l'offre demande : la 378 (« *The controlling player
     * chooses when and whether to activate* ») fait de chaque capacité activée un geste distinct,
     * avec son coût (403.1.a) et son rang.
     *
     * **Elle rend une liste et jamais une seule**, à la différence de `RiftboundActivatedAdds`
     * `#thesis`, qui rend la première trouvée : là-bas la 429.2 fait résoudre l'`[Add]` hors Chain
     * et aucune carte du corpus n'en porte deux, ici `Renata Glasc, Mastermind` en porte deux qui
     * font des choses opposées (piocher, marquer un point). Choisir pour le joueur serait la
     * décision que la 378 lui réserve.
     *
     * **Une capacité que ce moteur ne saurait pas activer est SAUTÉE, jamais refusée**, et c'est la
     * seule stance possible ici : `fromAbilities()` a déjà refusé la carte entière si l'une d'elles
     * n'est pas activable (`assertActivatable()`), donc une carte qui atteint ce lecteur les a
     * toutes bonnes. Le `try` est ce qui garde les deux lectures d'accord sans les faire s'appeler.
     *
     * @return list<RiftboundActivation>
     */
    public function activations(string $cardId, string $instanceId): array
    {
        $artifact = $this->artifact($cardId);
        $abilities = is_array($artifact['abilities'] ?? null) ? $artifact['abilities'] : [];
        $activations = [];

        $effectTextIsHonoured = $this->effectTextIsHonoured($cardId);
        // 377.2.b (task-167) — la condition d'usage que la carte écrit pour TOUTES ses capacités
        // ({@see UseMyAbilitiesShape} `#toutes-mes-capacites`).
        $cardWide = UseMyAbilitiesShape::restrictionIn($abilities);

        foreach ($abilities as $index => $ability) {
            if (!is_array($ability) || ($ability['kind'] ?? null) !== 'activated') {
                continue;
            }

            // 136.2.b / 718.3 — **`[Equip]` n'est pas offert quand l'Effect Text n'est pas
            // entièrement honoré** (`#effect-text-honore`). L'attache RÉVEILLE la section 136 ; une
            // activation qui la réveillerait sans que le moteur sache l'appliquer ferait
            // exactement le silencieusement-faux que `#grain-action` interdit, et ce serait la
            // tranche 2 qui l'aurait introduit.
            //
            // **Le garde vise l'`[Equip]` et pas la carte** : poser le gear sur le Board ne ment
            // sur rien (359.2.c), et une carte refusée en entier priverait le joueur d'un objet
            // parfaitement légal. C'est le cas 2 de `#grain-action`, mot pour mot.
            //
            // **Il ne vise QUE l'`[Equip]`** : une autre capacité activée du même gear n'attache
            // rien, donc elle ne réveille rien — la 818.1.a nomme le mot-clef, et c'est lui qui
            // porte l'attache (818.1.b).
            if (($ability['fromKeywordId'] ?? null) === self::EQUIP_KEYWORD && !$effectTextIsHonoured) {
                continue;
            }

            $activation = $this->activationOf($cardId, $instanceId, (int) $index, $ability, $cardWide);

            if ($activation !== null) {
                $activations[] = $activation;
            }
        }

        return $activations;
    }

    /**
     * <a id="la-capacite-accordee"></a>
     * **477.2.a — les capacités activées que les passives de cette carte ACCORDENT**, chacune
     * adressée par le rang de sa passive, prêtes à être empruntées par l'objet qui les reçoit
     * ({@see GrantedActivationShape} `#la-capacite-accordee`, task-171). `$instanceId` est l'objet
     * qui active — le Legend de `Forge of the Fluft` —, et l'appelant le dit par `borrowedBy()`.
     *
     * @return list<RiftboundActivation>
     */
    public function grantedActivations(string $granterCardId, string $instanceId): array
    {
        $activations = [];

        foreach ($this->grantingPassives($granterCardId) as $index => $ability) {
            $activation = $this->activationOf(
                $granterCardId,
                $instanceId,
                $index,
                GrantedActivationShape::grantedIn($ability),
                null,
            );

            if ($activation !== null) {
                $activations[] = $activation;
            }
        }

        return $activations;
    }

    /**
     * `#la-capacite-accordee` — QUI reçoit chaque capacité accordée par cette carte, par le rang de
     * sa passive ; une passive que ce moteur ne lit pas n'accorde rien (la carte est refusée).
     *
     * @return array<int, GrantedActivationPopulation>
     */
    public function grantedActivationPopulations(string $granterCardId): array
    {
        $populations = [];

        foreach ($this->grantingPassives($granterCardId) as $index => $ability) {
            try {
                $populations[$index] = GrantedActivationShape::populationIn($ability);
            } catch (EffectNotCompilable) {
                continue;
            }
        }

        return $populations;
    }

    /**
     * Les capacités qu'un item ADRESSE sur cette carte : les siennes, et celles que ses passives
     * accordent (`#la-capacite-accordee`) — les deux rangs ne se recouvrent jamais, une capacité étant
     * soit activée, soit passive.
     *
     * @return list<RiftboundActivation>
     */
    public function addressedActivations(string $cardId, string $instanceId): array
    {
        return [...$this->activations($cardId, $instanceId), ...$this->grantedActivations($cardId, $instanceId)];
    }

    /**
     * `#la-capacite-accordee` — les passives de cette carte qui accordent une capacité activée, par
     * leur rang dans `abilities`.
     *
     * @return array<int, array<string, mixed>>
     */
    private function grantingPassives(string $cardId): array
    {
        $artifact = $this->artifact($cardId);
        $found = [];

        foreach (is_array($artifact['abilities'] ?? null) ? $artifact['abilities'] : [] as $index => $ability) {
            if (is_array($ability) && GrantedActivationShape::isGrant($ability)) {
                $found[(int) $index] = $ability;
            }
        }

        return $found;
    }

    /**
     * Une capacité ACTIVÉE de cette carte, prête à l'offre, ou `null` quand ce moteur ne saurait pas
     * l'activer (`#activations` : SAUTÉE, jamais refusée). Partagée par les capacités que la carte
     * imprime et par celles qu'une de ses passives ACCORDE (`#la-capacite-accordee`).
     *
     * @param array<string, mixed> $ability
     */
    private function activationOf(
        string $cardId,
        string $instanceId,
        int $index,
        array $ability,
        ?ActivationRestriction $cardWide,
    ): ?RiftboundActivation {
        // `#un-add-a-montant-choisi` — un `[Add]` à montant choisi résout hors Chain (429.2).
        if (RiftboundActivatedAdds::paysAnyAmountToAdd($ability)) {
            return null;
        }

        try {
            // 377.2.b — la condition d'usage voyage AVEC la capacité, et l'offre la
            // confrontera au plateau (`RiftboundActivations` `#restriction`). Elle est lue ici
            // parce que c'est un fait de la CARTE, comme le coût et les permissions
            // (`RiftboundActivation` `#deux-temps`).
            // 812.1 — un `[Legion]` rangé parmi les « permissive » n'en est PAS un : c'est la
            // condition d'usage de la 377.2.b (`#un-legion-nest-pas-permissif`).
            $restriction = $this->activationRestriction($ability);

            if ($cardWide !== null && $restriction !== null && $restriction !== $cardWide) {
                // Deux conditions d'usage sur une capacité : `RiftboundActivation` n'en porte
                // qu'une. Zéro occupant au corpus — la capacité n'est pas offerte.
                return null;
            }

            $restriction ??= $cardWide;
            // 377.2.b — la BORNE d'usage de ce que la capacité AJOUTE (`#la-poche-dune-activee`).
            $purpose = $this->activationPurpose($ability);
            $costs = $this->activationCost($ability);
            // 356.4.a — la remise que la capacité écrit sur SON PROPRE coût, lue ici parce que
            // c'est un fait de la CARTE comme le coût lui-même (`RiftboundActivation`
            // `#deux-temps`) ; le nombre, lui, se calcule sur le plateau
            // ({@see CostResolver} `#la-remise-imprimee`).
            $discount = ActivationDiscountShape::discountIn($ability, $this->printed);
            $steps = $this->flatten(
                $this->withoutUseRestrictionStep($ability['effect'] ?? null),
                paidBindings: self::paidBindingsOf($ability),
            );
            [$costs, $steps] = self::boundByThePaidDesignation($costs, $steps);
        } catch (EffectNotCompilable) {
            return null;
        }

        $permissive = is_array($ability['permissiveKeywordIds'] ?? null)
            ? array_map(strval(...), $ability['permissiveKeywordIds'])
            : [];

        return new RiftboundActivation(
            $instanceId,
            $cardId,
            $index,
            $costs,
            $steps === [] ? null : new CompiledEffect($steps, purpose: $purpose),
            // 813.1 / 806.1 — la permission se lit sur la CAPACITÉ et non sur la carte, à la
            // différence d'`isReaction()`/`isAction()` : la 377.1 met le mot-clef après le
            // « : », donc deux capacités d'une même source n'ont pas la même fenêtre. Les deux
            // restent `false` en pratique jusqu'à la tranche 3, qui les lit.
            in_array(self::REACTION_KEYWORD, $permissive, true),
            in_array(self::ACTION_KEYWORD, $permissive, true)
                || in_array(self::REACTION_KEYWORD, $permissive, true),
            restriction: $restriction,
            discount: $discount,
            condition: $restriction === ActivationRestriction::TurnHistory ? $this->activationCondition($ability) : null,
        );
    }

    /**
     * **Ce moteur saurait-il activer cette capacité ?** — le contrôle qui décide de la jouabilité
     * de sa carte, et le seul endroit où la tranche 1 se borne.
     *
     * <a id="cout-standard"></a>
     * ## La borne est le COÛT, et elle est mesurée
     *
     * La 356.7 nomme les deux familles — « *Costs may be Energy costs, Power costs, or non-standard
     * costs* » — et la 357.1 ne sait payer que la première (« *In total, pay the combined Energy
     * cost (if any) and Power cost (if any)* »), la 357.2 renvoyant les autres à un « *in any
     * order* » qu'aucun producteur ne sert. Un coût non standard est donc refusé **par son nom**,
     * ce qui fait de chaque famille une ligne du rapport de couverture plutôt qu'un refus opaque.
     *
     * Mesuré sur les 242 capacités activées du corpus (task-29, mesure d'entrée) : 97 n'ont qu'un
     * coût de ressources, 106 un `exhaust` (dont **105** un `exhaust:self`), et les 39 autres se
     * partagent `disempower`, `discard`, `kill`, `spend_buff`, `recycle`, `banish` et un
     * `cost_choice`.
     *
     * <a id="restriction"></a>
     * ## Un champ de plus, refusé parce qu'il change COMBIEN
     *
     * `costModifiers` est la 403.2/403.3 (remises et augmentations), la 356.4 vue depuis l'autre
     * porte : 7 capacités du corpus en portent, toutes visant `ability_activation_cost`.
     * **Six sont LUES depuis la task-106** ({@see ActivationDiscountShape}) : une remise imprimée
     * est la 356.4.a écrite sur une capacité, donc elle se lit et se chiffre au site unique du
     * Total Cost. La septième — un montant lu sur la CIBLE — garde son refus par son nom.
     *
     * **`useRestriction` était refusé ici et ne l'est plus** (task-41, tranche 2) : il porte la
     * 377.2.b, qui décide **quand** le geste est offert et non ce qu'il coûte, donc il a sa propre
     * lecture (`#restriction-lue`) et son propre vocabulaire ({@see ActivationRestriction}). Le
     * refus opaque `activated:use_restriction` a laissé place à quatre motifs nommés, dont un seul
     * n'est plus un refus.
     *
     * @param array<string, mixed> $ability
     *
     * @throws EffectNotCompilable
     */
    private function assertActivatable(array $ability): void
    {
        // <a id="un-add-a-montant-choisi"></a>
        // 204.3.b / 429.2 (task-171) — « *[E]: Pay any amount of Energy to [Add] that much [A]* »
        // (`Ancient Henge`) : servi par le geste `add:amount:{X}:{instance}` hors de la Chain
        // ({@see RiftboundActivatedAdds} `#un-montant-choisi`), donc ni aplati ni offert en
        // `activate:` (`activationOf()` le saute) — la forme est toute la vérification.
        if (RiftboundActivatedAdds::paysAnyAmountToAdd($ability)) {
            return;
        }

        $this->activationRestriction($ability);
        $this->activationCost($ability);
        // 356.4.a — une remise que ce moteur ne sait pas chiffrer rend la capacité **injouable**
        // plutôt que jouable à son prix imprimé : offrir un `[12]` là où la carte demande un `[4]`
        // serait le silencieusement-faux que `#grain-action` interdit.
        ActivationDiscountShape::discountIn($ability, $this->printed);
        $this->flatten($this->withoutUseRestrictionStep($ability['effect'] ?? null), paidBindings: self::paidBindingsOf($ability));
    }

    /**
     * <a id="la-borne-en-queue-deffet"></a>
     * **377.2.b — « *Use this ability only while I'm at a battlefield* » écrit en QUEUE d'effet**
     * (`Caitlyn, Patrolling`, `Xerath, Freed`, `Ultrasoft Poro` — task-148).
     *
     * La grammaire range cette phrase en DERNIER pas de l'effet — un `restrict_permission:
     * activate_this_ability` sur la source, `while_condition: is_at_battlefield` — et non dans
     * `useRestriction`. Ce n'est pas un pas de résolution : la 377.2.b la fait « *true in order to
     * activate* », donc c'est une condition d'USAGE ({@see ActivationRestriction::AtABattlefield}),
     * lue par l'offre et doublée à l'exécution comme les deux autres.
     *
     * **Une seule forme est lue** : toute autre condition (`Hungry Wolf`, « *if an enemy unit was
     * chosen this turn* ») laisse le pas en place, et `restrictionModifier()` le refuse par son nom
     * (`modifier:permission:activate_this_ability`).
     *
     * @param array<string, mixed> $ability
     */
    private function trailingUseRestriction(array $ability): ?ActivationRestriction
    {
        $effect = $ability['effect'] ?? null;
        $steps = is_array($effect) && ($effect['kind'] ?? null) === 'sequence' && is_array($effect['steps'] ?? null)
            ? $effect['steps']
            : [];
        $last = $steps === [] ? null : $steps[count($steps) - 1];

        return is_array($last) && $this->isAtABattlefieldRestriction($last) ? ActivationRestriction::AtABattlefield : null;
    }

    /**
     * L'effet sans la borne d'usage de queue (`#la-borne-en-queue-deffet`), ou tel quel.
     */
    private function withoutUseRestrictionStep(mixed $effect): mixed
    {
        if (!is_array($effect) || ($effect['kind'] ?? null) !== 'sequence' || !is_array($effect['steps'] ?? null)
            || $effect['steps'] === []
        ) {
            return $effect;
        }

        $steps = $effect['steps'];
        $last = $steps[count($steps) - 1];

        if (!is_array($last) || !$this->isAtABattlefieldRestriction($last)) {
            return $effect;
        }

        array_pop($steps);
        $effect['steps'] = $steps;

        return $effect;
    }

    /**
     * Le pas exact que la grammaire écrit pour « *Use this ability only while I'm at a battlefield* ».
     *
     * @param array<string, mixed> $step
     */
    private function isAtABattlefieldRestriction(array $step): bool
    {
        $target = is_array($step['target'] ?? null) ? $step['target'] : [];
        $duration = is_array($step['duration'] ?? null) ? $step['duration'] : [];
        $condition = is_array($duration['condition'] ?? null) ? $duration['condition'] : [];
        $of = is_array($condition['of'] ?? null) ? $condition['of'] : [];

        return ($step['kind'] ?? null) === 'modifier'
            && ($step['operation'] ?? null) === 'restrict_permission'
            && ($step['permissionId'] ?? null) === 'activate_this_ability'
            && ($step['amount'] ?? null) === null
            && ($target['determiner'] ?? null) === 'self'
            && (is_array($target['reference'] ?? null) ? ($target['reference']['role'] ?? null) : null) === 'self'
            && ($duration['kind'] ?? null) === 'while_condition'
            && ($condition['kind'] ?? null) === 'named'
            && ($condition['conditionId'] ?? null) === 'is_at_battlefield'
            && ($of['determiner'] ?? null) === 'self'
            && (is_array($of['reference'] ?? null) ? ($of['reference']['role'] ?? null) : null) === 'self';
    }

    /**
     * <a id="un-legion-nest-pas-permissif"></a>
     * **812.1 — un `[Legion]` rangé dans `permissiveKeywordIds` n'est PAS une permission**, et
     * l'ignorer offrirait la capacité sans sa condition.
     *
     * ```
     * 812.1.   Legion is a Dependent Keyword.
     * 812.1.c. As long as a card different than the one with the Legion ability has been Finalized
     *          by you on the same turn then the Dependent Ability is Active on the card with Legion.
     * ```
     *
     * Le champ s'appelle « permissive » et la grammaire y range **tout** mot-clef écrit après le
     * « : » d'une activée, `[Legion]` compris : `Sun Disc` (ogn-021-298) imprime
     * « *:exhaust:: [Legion] — The next unit you play this turn enters ready* » et les trois
     * `Hand of Noxus` (ogn-253-298, ogn-302-298, ogn-302-star-298) « *:exhaust:: [Reaction],
     * [Legion] — [Add] [1]* ». **Quatre cartes, mesurées le 2026-09-14.**
     *
     * Les deux lecteurs du champ n'en tirent que `isReaction()` et `isAction()` (813.1, 806.1),
     * donc `legion` y était **ignoré** jusqu'à ce qu'un refus le nomme
     * (`activated:dependent_keyword:legion`, task-111). **Depuis la task-144 il est LU** : c'est
     * la condition d'usage de la 377.2.b, {@see ActivationRestriction::Legion}, relue à l'offre
     * contre le registre du tour et jamais stockée. `[Reaction]` reste lu à côté, et c'est la
     * preuve que le champ porte deux natures.
     *
     * @param array<string, mixed> $ability
     */
    private function carriesLegion(array $ability): bool
    {
        $permissive = is_array($ability['permissiveKeywordIds'] ?? null)
            ? array_map(strval(...), $ability['permissiveKeywordIds'])
            : [];

        return in_array(LegionAbility::KEYWORD, $permissive, true);
    }

    /**
     * **377.2.b — la condition d'USAGE que cette capacité porte**, ou le refus qui nomme sa forme.
     *
     * ```
     * 377.2.b.   If an Activated Ability has a condition on "using" or "playing" it, that condition
     *            must be true in order to activate the ability in question.
     * 827.1.c.1. Empower is functionally short for "[Cost]: Empower this. Play only if not
     *            Empowered."
     * ```
     *
     * <a id="restriction-lue"></a>
     * ## Une forme est LUE, les quatre autres sont refusées PAR LEUR NOM
     *
     * C'est le mouvement de la tranche 1 de la task-29 et de la task-35, une troisième fois : un
     * refus opaque (`activated:use_restriction`, 56 cartes) devient des lignes qui disent chacune
     * quel travail les rouvrirait. Mesuré sur les **62** `useRestriction` d'activated du corpus :
     *
     * | Forme | Nœuds | Ici ? |
     * |---|---|---|
     * | `logical: not` sur `named: is_empowered` de `self` | **50** | **oui** — {@see ActivationRestriction::NotEmpowered} |
     * | `purposes` | 6 | non — la 429.2 généralisée, un usage FLÉCHÉ de la ressource produite |
     * | `condition: event_occurred` | 4 | non — un journal de tour (⚖️ n°2 de la task-35, sans producteur) |
     * | `frequency: once_per_turn` | 2 | non — une mémoire de tour sur l'objet |
     *
     * <a id="pas-de-from-keyword"></a>
     * **Elle ne lit PAS `fromKeywordId`, et c'est mesuré** : l'artefact ne le pose que sur les 40
     * `[Equip]`, jamais sur un `[Empower]`. Ce qui identifie la restriction est donc sa **forme**,
     * ce qui est plus sûr qu'un nom de mot-clef — une carte qui écrirait « *Use only if not
     * Empowered* » en toutes lettres serait lue pareil. C'est `#equip-zero-ligne` une seconde fois :
     * un mot-clef d'activation est un raccourci d'écriture (818.1.c.2, 827.1.c.1), et ce qu'il
     * abrège se déplie à la **grammaire** plutôt qu'ici.
     *
     * @param array<string, mixed> $ability
     *
     * @throws EffectNotCompilable
     */
    private function activationRestriction(array $ability): ?ActivationRestriction
    {
        $restriction = $ability['useRestriction'] ?? null;
        // 812.1.c — `#un-legion-nest-pas-permissif`.
        $legion = $this->carriesLegion($ability) ? ActivationRestriction::Legion : null;
        // 377.2.b — `#la-borne-en-queue-deffet`.
        $trailing = $this->trailingUseRestriction($ability);

        if ($trailing !== null && ($legion !== null || is_array($restriction))) {
            // Deux conditions d'usage sur une capacité : `RiftboundActivation` n'en porte qu'une.
            // Zéro occupant au corpus.
            throw new EffectNotCompilable(
                EffectCompilationRefusal::UnsupportedAbility,
                'activated:use_restriction:twice',
            );
        }

        if (!is_array($restriction)) {
            return $legion ?? $trailing;
        }

        if (($restriction['purposes'] ?? null) !== null) {
            // 377.2.b — **ce n'est PAS une restriction d'ACTIVATION** (task-104). La règle borne le
            // geste (« *must be true in order to activate* »), or « *Use only to play spells* »
            // borne la DÉPENSE : la ressource est déjà ajoutée quand la question se pose, et le
            // texte de rappel des cartes le dit (« *Abilities that add resources can't be reacted
            // to* », 429.2). La borne voyage donc par {@see self::activationPurpose()} jusqu'à la
            // POCHE du Rune Pool, et cette capacité n'a aucune condition d'activation.
            //
            // **Une forme que le vocabulaire ne sait pas dire reste REFUSÉE** — par son nom, ici :
            // l'ignorer rendrait librement dépensable une ressource que la carte réserve.
            $this->activationPurpose($ability);

            return $legion;
        }

        if ($legion !== null) {
            // Deux conditions d'usage sur une capacité : `RiftboundActivation` n'en porte qu'une.
            // Zéro occupant au corpus, et le refus le dit plutôt que d'en taire une.
            throw new EffectNotCompilable(
                EffectCompilationRefusal::UnsupportedAbility,
                'activated:dependent_keyword:'.LegionAbility::KEYWORD.':use_restriction',
            );
        }

        $frequency = $restriction['frequency'] ?? null;

        // 377.2.b (task-165) — « *Use only once per turn* » : une mémoire de tour sur la capacité
        // (`ActivationRestriction` `#une-fois-par-tour`). Une condition à côté resterait refusée.
        if ($frequency === ActivationRestriction::OncePerTurn->value && ($restriction['condition'] ?? null) === null) {
            return ActivationRestriction::OncePerTurn;
        }

        if ($frequency !== null) {
            // 383.3.e — le motif porte la fréquence elle-même : `once_per_turn` n'aura pas le même
            // travail qu'une autre le jour où le corpus en écrira une seconde.
            throw new EffectNotCompilable(
                EffectCompilationRefusal::UnsupportedAbility,
                'activated:use_restriction:'.(is_string($frequency) ? $frequency : 'frequency'),
            );
        }

        $condition = $restriction['condition'] ?? null;

        if (!is_array($condition)) {
            throw new EffectNotCompilable(
                EffectCompilationRefusal::UnsupportedAbility,
                'activated:use_restriction:shape',
            );
        }

        if ($this->isNotEmpoweredCondition($condition)) {
            return ActivationRestriction::NotEmpowered;
        }

        // 377.2.b / 383.1.b (task-170) — « *Use only if you've played an Equipment this turn* » :
        // une condition sur le registre du tour (`ActivationRestriction` `#un-fait-du-tour`), dont
        // le prédicat est lu par `activationCondition()`.
        if (EventOccurredConditionShape::reads($condition)) {
            $this->activationCondition($ability);

            return ActivationRestriction::TurnHistory;
        }

        // Le motif nomme la FORME de la condition et jamais la carte, comme les onze lignes de
        // `conditional:` que la task-35 a écrites.
        $kind = $condition['kind'] ?? null;

        throw new EffectNotCompilable(
            EffectCompilationRefusal::UnsupportedAbility,
            'activated:use_restriction:'.(is_string($kind) ? $kind : 'shape'),
        );
    }

    /**
     * **377.2.b / 383.1.b — le prédicat d'une condition d'usage sur le registre du tour**
     * (`ActivationRestriction` `#un-fait-du-tour`, task-170), `null` pour toute autre condition.
     *
     * @param array<string, mixed> $ability
     *
     * @throws EffectNotCompilable
     */
    private function activationCondition(array $ability): ?BoardPredicate
    {
        $condition = is_array($ability['useRestriction'] ?? null) ? ($ability['useRestriction']['condition'] ?? null) : null;

        if (!is_array($condition) || !EventOccurredConditionShape::reads($condition)) {
            return null;
        }

        try {
            return EventOccurredConditionShape::read($condition, $this->printed);
        } catch (UnreadableExistence $refusal) {
            throw new EffectNotCompilable(
                EffectCompilationRefusal::UnsupportedAbility,
                'activated:use_restriction:'.$refusal->detail,
            );
        }
    }

    /**
     * <a id="la-poche-dune-activee"></a>
     * **377.2.b / 429.1 — la BORNE d'usage de ce que cette capacité AJOUTE**, ou `null` quand elle
     * n'en écrit aucune (task-104).
     *
     * Ce qu'elle rend descend jusqu'au `CompiledEffect`, et de là dans la **poche** du Rune Pool
     * que le `[Add]` remplit ({@see \App\Plugin\Riftbound\Game\RunePocket} `#une-poche`) : la
     * borne est un fait de la CARTE, comme le coût et les permissions, donc elle se lit ici.
     *
     * **Le vocabulaire est fermé et une clause hors vocabulaire est REFUSÉE par son nom** — la
     * stance de `#restriction-lue` : une borne ignorée laisserait dépenser librement ce que la
     * carte réserve, c'est-à-dire PLUS que la carte.
     *
     * @param array<string, mixed> $ability
     *
     * @throws EffectNotCompilable
     */
    private function activationPurpose(array $ability): ?ResourcePurpose
    {
        $purposes = $ability['useRestriction']['purposes'] ?? null;

        if (!is_array($purposes) || $purposes === []) {
            return null;
        }

        $clauses = [];

        foreach ($purposes as $purpose) {
            $clause = is_array($purpose) ? PurposeClause::fromArtifact($purpose) : null;

            if ($clause === null) {
                throw new EffectNotCompilable(
                    EffectCompilationRefusal::UnsupportedAbility,
                    'activated:use_restriction:purpose:'
                        . (is_array($purpose) && is_string($purpose['window'] ?? null) ? $purpose['window'] : 'shape'),
                );
            }

            $clauses[] = $clause;
        }

        return new ResourcePurpose($clauses);
    }

    /**
     * **827.1.c.1 — « *not Empowered* », reconnue à sa FORME et jamais à un nom de mot-clef.**
     *
     * La grammaire l'écrit en trois étages, et les trois sont vérifiés : une négation **logique**,
     * une condition **nommée** (`is_empowered`, du vocabulaire fermé de `namedConditions`), et un
     * sujet qui est la **source** — la 827.1.b.1 disant que « *The source game object is not a
     * target of the Empower ability* ».
     *
     * **Le sujet compte autant que les deux autres** : accepter la négation sans le lire ferait
     * honorer « *si CETTE AUTRE unité n'est pas Empowered* » comme une condition sur soi, c'est-à-
     * dire offrir un geste que la règle refuse — le silencieusement-faux que `#tout-ou-rien`
     * interdit.
     *
     * @param array<string, mixed> $condition
     */
    private function isNotEmpoweredCondition(array $condition): bool
    {
        if (($condition['kind'] ?? null) !== 'logical' || ($condition['op'] ?? null) !== 'not') {
            return false;
        }

        $inner = $condition['conditions'] ?? null;

        if (!is_array($inner) || count($inner) !== 1 || !is_array($inner[0] ?? null)) {
            return false;
        }

        $named = $inner[0];

        if (($named['kind'] ?? null) !== 'named') {
            return false;
        }

        if (($named['conditionId'] ?? null) !== self::EMPOWERED_CONDITION) {
            return false;
        }

        $of = $named['of'] ?? null;

        return is_array($of) && ($of['determiner'] ?? null) === self::SELF_DETERMINER;
    }

    /**
     * <a id="le-cout-dun-equip"></a>
     * **818.1.b / 821.1.c.2 — le coût de l'`[Equip]` de cette carte**, ou `null`.
     *
     * Le SEUL lecteur est la 821 : `[Weaponmaster]` paie le coût d'un `[Equip]` **sans activer la
     * capacité** (821.1.c.6), donc il lui faut le coût sans passer par `activations()`, qui rend
     * des activations offrables et refuse l'`[Equip]` d'un gear dont l'Effect Text n'est pas honoré
     * (136.2.b). Ce garde-là protège une **activation** ; la 821 n'en fait aucune.
     *
     * **`null` couvre trois absences que l'appelant traite pareil** : la carte n'a pas d'`[Equip]`
     * (821.1.c.1 l'admet quand même comme candidate, 821.1.c.4 dit que ça ne se paie pas), son coût
     * n'est pas lisible par ce moteur, ou l'artefact est introuvable. Dans les trois cas la 821.1.c.5
     * s'applique — « *it stays in its current location* ».
     *
     * **Mesuré le 2026-09-04** : les 40 cartes taguées `Equipment` portent toutes un `[Equip]`, et
     * **32** de leurs coûts sont lisibles. Les 8 autres se répartissent en quatre familles que
     * `WeaponmasterEquipTest` publie une à une.
     *
     * **Le `[A]` n'en fait plus partie**, et le compte n'a pas bougé pour autant : la task-102 a
     * ouvert les 4 coûts qui paient en `power` sans domaine (135.2.e.5) en les additionnant dans
     * `CardCost::$anyPower`, donc `activated_cost:power_without_domain` n'a plus de site et le
     * chiffre que ce test publie est celui que les trois autres familles portent. Ce qui reste vrai
     * est la stance : quand un coût d'Equip n'est pas lisible, le moteur offre **moins** que la
     * règle, ce qui est le côté sûr.
     */
    public function equipCostOf(string $cardId): ?ActivationCosts
    {
        $artifact = $this->artifact($cardId);
        $abilities = is_array($artifact['abilities'] ?? null) ? $artifact['abilities'] : [];

        foreach ($abilities as $ability) {
            if (!is_array($ability) || ($ability['fromKeywordId'] ?? null) !== self::EQUIP_KEYWORD) {
                continue;
            }

            try {
                $costs = $this->activationCost($ability);
                // 356.4.a / 821.1.c.2 — « *as modulated by any abilities that alter Equip costs* » :
                // une remise que ce moteur ne sait pas lire rend le coût **entier** illisible, sans
                // quoi la 821 paierait un prix que l'activation de la même capacité ne demande pas.
                // Ce qu'elle vaut est rendu à part par {@see self::equipDiscountOf()}.
                ActivationDiscountShape::discountIn($ability, $this->printed);
            } catch (EffectNotCompilable) {
                return null;
            }

            // 730.2 / 821.1.c.6 — un `[Equip]` se paie **sans activer la capacité**, donc ce chemin
            // n'a aucun site où dépenser de l'XP : il rend un `CardCost` que `PaymentSolver`
            // couvre, et rien d'autre. Le coût est LU (la 729 le compte depuis la task-64) et reste
            // **illisible pour la 821** — un `null` de plus dans les trois que ce docblock nomme,
            // et `Shepherd's Heirloom` (unl-140-219) en est l'unique occupant.
            return $costs->xp === 0 ? $costs : null;
        }

        return null;
    }

    /**
     * <a id="la-remise-dun-equip"></a>
     * **356.4.a / 821.1.c.2 — la remise que l'`[Equip]` de cette carte écrit sur son propre coût**,
     * ou `null`.
     *
     * Le jumeau d'`equipCostOf()`, séparé pour la même raison que `flowCostOf()` l'est de l'offre :
     * la 821 paie ce coût **sans activer la capacité** (821.1.c.6), donc elle n'a aucun
     * `RiftboundActivation` d'où lire la remise et doit la demander à part. Les deux lectures
     * traversent le **même** namer, donc une forme illisible rend `null` **des deux côtés** — la
     * 821 ne peut pas payer un prix que l'activation refuse de chiffrer.
     *
     * **Zéro occupant tant que la task-106 T1 est seule** : la seule carte du corpus dont
     * l'`[Equip]` porte un `cost_modifier` est `Hextech Gauntlets` (unl-188-219), et son montant
     * est une **caractéristique de la cible** — refusée par son nom (`amount:stat_ref`) jusqu'à ce
     * que le moment de la 402.2 soit écrit.
     */
    public function equipDiscountOf(string $cardId): ?ActivationDiscount
    {
        $artifact = $this->artifact($cardId);
        $abilities = is_array($artifact['abilities'] ?? null) ? $artifact['abilities'] : [];

        foreach ($abilities as $ability) {
            if (!is_array($ability) || ($ability['fromKeywordId'] ?? null) !== self::EQUIP_KEYWORD) {
                continue;
            }

            try {
                return ActivationDiscountShape::discountIn($ability, $this->printed);
            } catch (EffectNotCompilable) {
                return null;
            }
        }

        return null;
    }

    /**
     * **829.1.c.1 — le coût pour lequel cette carte peut être jouée DEPUIS LE TRASH**, ou `null`.
     *
     * <a id="flow"></a>
     * C'est le pendant exact d'`equipCostOf()` : un montant que l'offre a besoin de connaître sans
     * exécuter quoi que ce soit, lu par le namer qui décide déjà de la jouabilité
     * ({@see FlowShape} `#pourquoi-une-classe`).
     *
     * **`null` couvre trois absences que l'appelant traite pareil** : la carte n'a pas de `[Flow]`
     * (le cas de 1 165 cartes sur 1 180), son nœud n'est pas lisible par ce moteur, ou l'artefact
     * est introuvable. Dans les trois cas la carte n'est **pas offerte au Trash**, et elle n'y porte
     * aucun verdict non plus : une carte du Trash sans Flow n'a pas de question
     * (`.agent/routing.md`, « *un geste sans verdict est absent* »).
     */
    public function flowCostOf(string $cardId): ?CardCost
    {
        $artifact = $this->artifact($cardId);
        $abilities = is_array($artifact['abilities'] ?? null) ? $artifact['abilities'] : [];

        foreach ($abilities as $ability) {
            if (!is_array($ability) || ($ability['kind'] ?? null) !== 'alternate_play_cost') {
                continue;
            }

            // Le MÊME namer que `fromAbilities()` : une forme illisible n'est offerte nulle part,
            // et la carte est de toute façon refusée par le compilateur sous ce motif. Deux
            // lectures divergeraient sur exactement la carte qu'un joueur regarde au Trash.
            if (FlowShape::nameOf($ability) !== null) {
                return null;
            }

            return FlowShape::costOf($ability);
        }

        return null;
    }

    /**
     * **366.1 / 812.1.c — le coût pour lequel une Legion Ability fait jouer cette carte depuis le
     * Trash** (`Undying Legion`, task-179), ou `null` — le jumeau de `flowCostOf()`, par le même
     * lecteur que la compilation ({@see OptionalPlayShape::legionTrashCostOf()}).
     */
    public function legionTrashCostOf(string $cardId): ?CardCost
    {
        $artifact = $this->artifact($cardId);

        foreach (is_array($artifact['abilities'] ?? null) ? $artifact['abilities'] : [] as $ability) {
            $cost = is_array($ability) ? OptionalPlayShape::legionTrashCostOf($ability) : null;

            if ($cost !== null) {
                return $cost;
            }
        }

        return null;
    }

    /**
     * **187.9 / 369.3 — la carte du Battlefield-jeton que cette unité ajoute en entrant, et où elle
     * entre** (task-184, `Baron Nashor`), ou `null` — par le lecteur de la compilation
     * ({@see EntryLocationTokenShape} `#un-lieu-ajoute`). Une forme illisible n'ajoute rien : la
     * carte est de toute façon refusée sous son nom, donc jamais jouée.
     */
    public function entryLocationTokenOf(string $cardId): ?string
    {
        $artifact = $this->artifact($cardId);

        foreach (is_array($artifact['abilities'] ?? null) ? $artifact['abilities'] : [] as $ability) {
            if (!is_array($ability) || !EntryLocationTokenShape::isEntryLocationToken($ability)) {
                continue;
            }

            try {
                return $this->entryLocationTokenIdIn($ability);
            } catch (EffectNotCompilable) {
                return null;
            }
        }

        return null;
    }

    /**
     * `#un-lieu-ajoute` — la carte du corpus qui décrit le jeton nommé (187.9), ou un refus nommé.
     *
     * @param array<string, mixed> $ability
     *
     * @throws EffectNotCompilable
     */
    private function entryLocationTokenIdIn(array $ability): string
    {
        $name = EntryLocationTokenShape::tokenNameOf($ability);

        return $this->tokens->cardIdFor($name, ['battlefield'], null)
            ?? throw new EffectNotCompilable(
                EffectCompilationRefusal::UnsupportedAbility,
                EntryLocationTokenShape::PREFIX . 'unknown_token',
            );
    }

    /**
     * **816.1.c / 359.3.f.1 — les mots-clefs déclenchés que cette carte empêche de partir à SA
     * Location** (`LeBlanc, Everywhere at Once`, task-182), relus de l'artefact par le lecteur de la
     * compilation ({@see TriggerSuppressorShape}). `[]` quand la carte n'en porte pas ou que sa forme
     * ne se lit pas — ne rien retirer est le côté sûr : la capacité part, le défaut de la 816.1.b.
     *
     * @return list<\App\Plugin\Riftbound\Game\Layers\TriggeredKeyword>
     */
    public function suppressedKeywordsOf(string $cardId): array
    {
        $artifact = $this->artifact($cardId);
        $keywords = [];

        foreach (is_array($artifact['abilities'] ?? null) ? $artifact['abilities'] : [] as $ability) {
            if (!is_array($ability) || ($ability['kind'] ?? null) !== 'static'
                || !TriggerSuppressorShape::isSuppressor($ability)
            ) {
                continue;
            }

            try {
                $keywords[] = TriggerSuppressorShape::suppressedIn($ability);
            } catch (EffectNotCompilable) {
                return [];
            }
        }

        return $keywords;
    }

    /**
     * <a id="replace"></a>
     * **438.3 / 438.7 — « *replace that battlefield with a Brush battlefield token* » et « *replace
     * this with the battlefield it replaced* »** (`Green Father`, `Brush`, task-179) : un pas
     * `Replace`, ou un refus qui nomme la forme.
     *
     * Deux sujets, chacun une LECTURE et jamais une question : la source (« *this* », 359.3.f.1) et
     * l'objet du fait (« *that battlefield* », 383.4.a — le lieu conquis ou tenu). Deux
     * remplaçants : un jeton de Battlefield que le corpus décrit (439.2, `RiftboundTokenIdentity`),
     * ou « *the battlefield it replaced* » — le Swap Back de la 438.7, qui ne vise que la source.
     * Tout le reste refuse par son nom, zéro occupant chacun.
     *
     * @param array<string, mixed> $node
     *
     * @throws EffectNotCompilable
     */
    private function replaceStep(array $node): EffectStep
    {
        $target = is_array($node['target'] ?? null) ? $node['target'] : [];
        $reference = is_array($target['reference'] ?? null) ? $target['reference'] : [];
        $role = $reference['role'] ?? null;
        $onEventObject = $role === 'event_param' && ($reference['eventParam'] ?? null) === 'battlefield'
            && ($target['filter']['cardTypeIds'] ?? null) === ['battlefield'];
        $onSource = $role === 'self';

        if (!$onSource && !$onEventObject) {
            throw new EffectNotCompilable(
                EffectCompilationRefusal::UnsupportedEffect,
                'replace:target:' . (is_string($role) ? $role : 'none'),
            );
        }

        $replacement = is_array($node['replacement'] ?? null) ? $node['replacement'] : [];

        // 438.7 — « *the battlefield it replaced* » : le Swap Back, de la source seulement.
        if (($replacement['reference']['role'] ?? null) === 'replaced_by_self') {
            if (!$onSource) {
                throw new EffectNotCompilable(EffectCompilationRefusal::UnsupportedEffect, 'replace:swap_back:target');
            }

            return new EffectStep(ExecutableEffect::Replace, onSource: true);
        }

        $types = array_values(array_filter(
            is_array($replacement['cardTypeIds'] ?? null) ? $replacement['cardTypeIds'] : [],
            is_string(...),
        ));
        $name = $replacement['name'] ?? null;
        $cardId = is_string($name) && $types === ['battlefield'] ? $this->tokens->cardIdFor($name, $types, null) : null;

        if ($cardId === null) {
            throw new EffectNotCompilable(
                EffectCompilationRefusal::UnsupportedEffect,
                'replace:with:' . ($types === [] ? 'undescribed' : implode('+', $types)),
            );
        }

        return new EffectStep(
            ExecutableEffect::Replace,
            onSource: $onSource,
            token: new CreatedToken($cardId, entersReady: true),
            onEventObject: $onEventObject,
        );
    }

    /**
     * <a id="repeat-cost"></a>
     * **820.1.c — le coût que le `[Repeat]` de cette carte demande**, ou `null` quand elle n'en
     * porte pas — ou quand ce moteur ne sait pas le chiffrer.
     *
     * Le jumeau exact de `flowCostOf()` : le montant est écrit sur la CARTE, donc `Game/` ne peut
     * pas aller le chercher (§7.3) et c'est ce service qui le lit pour lui
     * ({@see \App\Plugin\Riftbound\Game\Play\AdditionalCost} `#qui-ecrit-le-montant`). Le
     * **même** namer que `fromAbilities()` décide : une forme que le compilateur refuse n'est
     * chiffrée nulle part, sans quoi l'offre porterait une forme que la carte ne compile pas.
     *
     * **Les deux emplacements sont balayés**, comme partout dans ce dossier : 19 des 20 nœuds
     * `[Repeat]` du corpus sont une capacité de sorte `additional_cost`, et le champ
     * `additionalCost` d'un `spell_effect` en porte l'autre forme (`AdditionalCostShape`
     * `#pourquoi-une-classe`).
     */
    /**
     * <a id="card-additional-cost"></a>
     * **356.2 — le coût additionnel que cette CARTE écrit**, ou `null` quand elle n'en porte pas —
     * ou quand ce moteur ne sait pas le lire.
     *
     * Le jumeau de `repeatCostOf()` pour la forme SANS mot-clef (task-143) : le montant, les
     * composantes et la conséquence sont écrits sur la carte, donc `Game/` ne peut pas aller les
     * chercher (§7.3) et c'est ce service qui les lit pour lui. Le **même** namer que
     * `fromAbilities()` décide ({@see AdditionalCostShape} `#un-seul-lecteur`) : une forme que le
     * compilateur refuse n'est chiffrée nulle part.
     */
    public function cardAdditionalCostOf(string $cardId): ?CardAdditionalCost
    {
        foreach ($this->additionalCostNodesOf($cardId) as $node) {
            $cost = AdditionalCostShape::costOf($node, $this->additionalCostReaders());

            if ($cost !== null) {
                return $this->killBoundByTheTarget($cardId, $cost);
            }
        }

        // `#un-cout-sous-condition` — la passive qui offre le coût, sa condition posée dessus.
        $artifact = $this->artifact($cardId);

        foreach (is_array($artifact['abilities'] ?? null) ? $artifact['abilities'] : [] as $ability) {
            if (is_array($ability) && $this->isConditionalAdditionalCost($ability)) {
                try {
                    return $this->conditionalAdditionalCost($ability);
                } catch (EffectNotCompilable) {
                    return null;
                }
            }
        }

        return null;
    }

    /**
     * `#la-cible-bornee-par-le-tue` — le Kill d'un coût de carte, borné par la cible que l'effet borne
     * par lui (355.16 : l'arrêt n'offre que les unités qui couvrent la cible choisie).
     */
    private function killBoundByTheTarget(string $cardId, CardAdditionalCost $cost): CardAdditionalCost
    {
        if ($cost->costs->kill === null || $cost->costs->kill->anyNumber) {
            return $cost;
        }

        $rank = null;

        foreach (is_array($this->artifact($cardId)['abilities'] ?? null) ? $this->artifact($cardId)['abilities'] : [] as $ability) {
            if (is_array($ability) && ($ability['kind'] ?? null) === 'spell_effect' && is_array($ability['additionalCost'] ?? null)) {
                $rank ??= $this->rankBoundByThePaidCost($ability);
            }
        }

        if ($rank === null) {
            return $cost;
        }

        $kill = $cost->costs->kill;
        $costs = $cost->costs;

        return new CardAdditionalCost(...array_merge(get_object_vars($cost), [
            'costs' => new ActivationCosts(...array_merge(get_object_vars($costs), [
                'kill' => new ActivationKill(
                    new TargetRequirement(...array_merge(get_object_vars($kill->requirement), ['printedCostAtLeastOfStep' => $rank])),
                    $kill->anyNumber,
                ),
            ])),
        ]));
    }

    /**
     * `#un-cout-sous-condition` — une passive dont le modificateur est un coût additionnel ?
     *
     * @param array<mixed> $ability
     */
    private function isConditionalAdditionalCost(array $ability): bool
    {
        return ($ability['kind'] ?? null) === 'static'
            && is_array($ability['modifier'] ?? null)
            && ($ability['modifier']['kind'] ?? null) === 'additional_cost';
    }

    /**
     * <a id="un-cout-sous-condition"></a>
     * **356.2.b.1 / 363 — un coût additionnel OFFERT sous condition** (task-183, `Crescent Guardian`).
     *
     * ```
     * 356.2.b.1. Some Optional Costs specified by Passive Abilities on the card being played … are
     *            Non-Mandatory, and must be paid only if the player made the choice to pay them in
     *            step 2.
     * 363.       Passive Abilities apply as long as their source is on the board.
     * ```
     *
     * La grammaire écrit « *IF you've played a spell this turn, you may pay [C] as an additional cost* »
     * comme une passive (`static`) dont la condition garde le coût : c'est le coût de la 356.2.b.1
     * qu'un fait du tour rend déclarable. Le coût se lit par le lecteur unique
     * ({@see AdditionalCostShape} `#un-seul-lecteur`) et la condition par celui du registre du tour
     * ({@see EventOccurredConditionShape}) ; l'offre la relit à chaque question
     * ({@see CardAdditionalCost} `#sous-condition`). Une condition qu'aucun lecteur ne sait lire,
     * ou un coût illisible, garde son refus par son nom.
     *
     * @param array<mixed> $ability
     *
     * @throws EffectNotCompilable
     */
    private function conditionalAdditionalCost(array $ability): CardAdditionalCost
    {
        $node = $ability['modifier'];
        $name = AdditionalCostShape::nameOf($node, $this->additionalCostReaders());

        if ($name !== null) {
            throw new EffectNotCompilable(EffectCompilationRefusal::UnsupportedAbility, 'static:' . $name);
        }

        $cost = AdditionalCostShape::costOf($node, $this->additionalCostReaders());
        $condition = $ability['condition'] ?? null;

        if ($cost === null || !$cost->optional || !EventOccurredConditionShape::reads($condition)) {
            throw new EffectNotCompilable(EffectCompilationRefusal::UnsupportedAbility, 'static:additional_cost');
        }

        try {
            $predicate = EventOccurredConditionShape::read($condition, $this->printed);
        } catch (UnreadableExistence $refusal) {
            throw new EffectNotCompilable(
                EffectCompilationRefusal::UnsupportedAbility,
                'static:additional_cost:condition:' . $refusal->detail,
            );
        }

        return new CardAdditionalCost(
            $cost->optional,
            $cost->costs,
            $cost->reduction,
            $cost->waivesBaseCost,
            $cost->consequence,
            $cost->reducesPerKill,
            $cost->reducesPerSpentBuff,
            $cost->entersReady,
            $predicate,
        );
    }

    /**
     * Les nœuds de la 356.2 de cette carte, aux DEUX emplacements que le corpus emploie — une
     * capacité de sorte `additional_cost`, et le champ `additionalCost` d'un `spell_effect`
     * ({@see AdditionalCostShape} `#pourquoi-une-classe`).
     *
     * @return list<array<string, mixed>>
     */
    private function additionalCostNodesOf(string $cardId): array
    {
        $artifact = $this->artifact($cardId);
        $abilities = is_array($artifact['abilities'] ?? null) ? $artifact['abilities'] : [];
        $nodes = [];

        foreach ($abilities as $ability) {
            if (!is_array($ability)) {
                continue;
            }

            $node = ($ability['kind'] ?? null) === 'additional_cost'
                ? $ability
                : ($ability['additionalCost'] ?? null);

            if (is_array($node)) {
                $nodes[] = $node;
            }
        }

        return $nodes;
    }

    public function repeatCostOf(string $cardId): ?CardCost
    {
        $artifact = $this->artifact($cardId);
        $abilities = is_array($artifact['abilities'] ?? null) ? $artifact['abilities'] : [];

        foreach ($abilities as $ability) {
            if (!is_array($ability)) {
                continue;
            }

            $node = ($ability['kind'] ?? null) === 'additional_cost'
                ? $ability
                : ($ability['additionalCost'] ?? null);

            if (!is_array($node) || AdditionalCostShape::nameOf($node, $this->additionalCostReaders()) !== null) {
                continue;
            }

            $cost = AdditionalCostShape::repeatCostOf($node);

            if ($cost !== null) {
                return $cost;
            }
        }

        return null;
    }

    /**
     * **403.1.a** — le coût écrit avant le « : », ou le refus qui nomme ce qui n'est pas standard.
     *
     * @param array<string, mixed> $ability
     *
     * @throws EffectNotCompilable
     */
    private function activationCost(array $ability): ActivationCosts
    {
        $energy = 0;
        $power = 0;
        $anyPower = 0;
        $xp = 0;
        $domains = [];
        $nonStandard = [];
        $recycle = null;
        $discard = null;
        $kill = null;
        $exhaust = null;

        foreach (is_array($ability['costs'] ?? null) ? $ability['costs'] : [] as $cost) {
            $kind = is_array($cost) ? ($cost['kind'] ?? 'malformed') : 'malformed';

            if ($kind === self::DISCARD_COST) {
                if ($discard !== null) {
                    // 422.5 — un second coût de défausse sur la même capacité demanderait de savoir
                    // laquelle des deux une réponse paie, alors que la composante se dérive du
                    // `remaining` d'un arrêt unique
                    // ({@see \App\Plugin\Riftbound\Service\GameSetup\RiftboundActivationCostChoice}
                    // `#la-composante`). Zéro occupant au corpus, nommé plutôt que supposé
                    // impossible — la stance de `activated_cost:recycle:twice`.
                    throw new EffectNotCompilable(
                        EffectCompilationRefusal::UnsupportedAbility,
                        'activated_cost:discard:twice',
                    );
                }

                $discard = $this->activationDiscardCost(is_array($cost) ? $cost : []);

                continue;
            }

            if ($kind === self::RECYCLE_COST) {
                if ($recycle !== null) {
                    // 416.6 — un second recyclage demanderait DEUX arrêts sur le même item, et un
                    // plateau n'en porte qu'un (`SuspendedResolution` `#minimal`). Zéro occupant au
                    // corpus, nommé plutôt que supposé impossible.
                    throw new EffectNotCompilable(
                        EffectCompilationRefusal::UnsupportedAbility,
                        'activated_cost:recycle:twice',
                    );
                }

                $recycle = $this->activationRecycleCost(is_array($cost) ? $cost : []);

                continue;
            }

            // 414.4 / 357.2 (task-191) — « *Exhaust a unit you control, [E]: …* » (`Forgotten Signpost`) :
            // la composante qui désigne un objet ami PRÊT, la population lue par le lecteur des coûts
            // additionnels (task-156), la source exclue comme pour un Kill.
            if ($kind === 'exhaust' && is_array($cost) && !$this->paysWithItself($cost)) {
                $designation = $exhaust === null ? $this->additionalCostDesignation($cost, 'exhaust') : null;

                if ($designation === null) {
                    throw new EffectNotCompilable(EffectCompilationRefusal::UnsupportedAbility, 'activated_cost:exhaust:not_self');
                }

                $exhaust = new ActivationExhaust($designation->withExclusion(TargetExclusion::source()));

                continue;
            }

            if ($kind === ActivationCost::Kill->value && is_array($cost) && !$this->paysWithItself($cost)) {
                if ($kill !== null) {
                    // 355.15 lu pour un coût — une seconde désignation demanderait de dire laquelle
                    // une réponse paie. Zéro occupant, la stance de `activated_cost:recycle:twice`.
                    throw new EffectNotCompilable(EffectCompilationRefusal::UnsupportedAbility, 'activated_cost:kill:twice');
                }

                $kill = $this->activationKillCost($cost);

                continue;
            }

            if ($kind !== 'resource') {
                // 357.2 — voir `#cout-non-standard`. Le refus nomme la FAMILLE et pas la carte,
                // donc `riftbound:effects:coverage` groupe par ce qui reste à écrire.
                $nonStandard[] = $this->nonStandardCost(is_array($cost) ? $cost : [], is_string($kind) ? $kind : 'malformed');

                continue;
            }

            $amount = is_int($cost['amount'] ?? null) ? $cost['amount'] : null;
            $resource = is_string($cost['resource'] ?? null) ? $cost['resource'] : null;

            if ($amount === null || $amount < 0 || $resource === null) {
                throw new EffectNotCompilable(
                    EffectCompilationRefusal::UnsupportedAbility,
                    'activated_cost:malformed',
                );
            }

            if ($resource === self::XP) {
                // 730.2 — l'XP se dépense, et il ne passe PAS par le Rune Pool : la 163 ne le
                // compte pas comme une ressource de pool, donc il voyage à part
                // (`ActivationCosts` `#lxp-nest-pas-un-cout-de-soi`). C'est la seule ressource de
                // la 729 qu'un coût d'activation puisse nommer.
                $xp += $amount;

                continue;
            }

            if ($resource !== AddAbility::ENERGY && $resource !== AddAbility::POWER) {
                // 163 ne connaît que l'Energy et le Power, et la 729 ajoute l'XP juste au-dessus.
                // Toute autre ressource est nommée plutôt que dite malformée, ce qui en fait une
                // ligne du rapport — aucune n'a d'occupant au corpus aujourd'hui.
                throw new EffectNotCompilable(
                    EffectCompilationRefusal::UnsupportedAbility,
                    'activated_cost:' . $resource,
                );
            }

            if ($resource === AddAbility::ENERGY) {
                $energy += $amount;

                continue;
            }

            $domain = $cost['domain'] ?? null;

            if (!is_string($domain)) {
                // 135.2.e.5 — « *Power of any Domain … Its shorthand is [A]* », et la 135.2.e.5.a
                // ajoute « *When required as a cost, [A] can be paid by Power of any Domain* ».
                // C'est le MÊME besoin que le surcoût de la 809.1.c.1, donc le même champ et le
                // même chemin de paiement ({@see CardCost} `#any-power`) — un Power sans domaine
                // n'est pas un domaine non dit, c'est un domaine que la carte laisse au joueur.
                //
                // **Ce n'est PAS le Power Universel de la 163.2.b**, qui est une propriété de la
                // ressource AJOUTÉE et non du coût (`#luniversel-a-un-pool`). Les deux `[A]` se
                // rencontrent au PAIEMENT et nulle part ailleurs : ce champ demande, la colonne
                // `universal` du pool répond ({@see CardCost} `#any-power`).
                $anyPower += $amount;

                continue;
            }

            $power += $amount;

            if (!in_array($domain, $domains, true)) {
                $domains[] = $domain;
            }
        }

        if (count($domains) > 1) {
            // `RiftboundActivation` `#le-cout-est-lu-du-texte` — l'artefact nomme le domaine de
            // chaque symbole, donc l'ambiguïté des 41 cartes bi-domaine ne se pose pas ; deux
            // domaines RÉELLEMENT différents, si, et `CardCost` ne sait pas les porter.
            throw new EffectNotCompilable(
                EffectCompilationRefusal::UnsupportedAbility,
                'activated_cost:two_domains',
            );
        }

        return new ActivationCosts(
            new CardCost($energy, $power, $domains, $anyPower),
            $nonStandard,
            $xp,
            $recycle,
            $discard,
            $kill,
            exhaust: $exhaust,
        );
    }

    /**
     * `StepBinding` `#le-rang-du-cout` — les liaisons qu'un coût ADDITIONNEL pose (task-191) : l'objet
     * qu'un Kill ou un Exhaust désigne en se payant, rangé avant le premier pas.
     *
     * @return array<string, int>
     */
    private static function paidBindingsOfAdditionalCost(mixed $node): array
    {
        $bindings = [];

        foreach (is_array($node) && is_array($node['costChoices'] ?? null) ? $node['costChoices'] : [] as $choice) {
            $binding = is_array($choice) ? ($choice['target']['bindingId'] ?? null) : null;

            if (is_string($binding) && in_array($choice['kind'] ?? null, ['exhaust', 'kill'], true)) {
                $bindings[$binding] = StepBinding::PAID_COST;
            }
        }

        return $bindings;
    }

    /**
     * <a id="la-cible-bornee-par-le-tue"></a>
     * **206 / 355.16 / 357.2 — « *As an additional cost to play this, kill a friendly unit. Play a unit
     * from your trash that costs no more … than the killed unit* »** (task-191, `Heedless Resurrection`).
     *
     * La cible se choisit à l'étape 2, le Kill se paie à l'étape 4 (357.2.a) : la clause de la cible
     * porte la population du Kill bornée en retour (« *au moins ce que coûte la cible* »), donc une
     * cible n'est offerte que si une unité amie tuable la couvre, et l'arrêt du coût n'offre que les
     * unités qui la couvrent — la 355.16 tenue dans les deux sens. Le même lecteur sert l'arrêt
     * ({@see self::cardAdditionalCostOf()}).
     *
     * @param array<string, mixed> $ability
     * @param list<EffectStep>     $steps
     *
     * @return list<EffectStep>
     */
    private function boundBySpellPaidCost(array $ability, array $steps): array
    {
        $node = $ability['additionalCost'] ?? null;
        $cost = is_array($node) ? AdditionalCostShape::costOf($node, $this->additionalCostReaders()) : null;

        foreach ($steps as $rank => $step) {
            if ($cost?->costs->kill === null || $step->requirement?->printedCostAtMostOfStep !== StepBinding::PAID_COST) {
                continue;
            }

            $kill = $cost->costs->kill->requirement;
            $steps[$rank] = $step->withRequirement($step->requirement->withColocated(
                new TargetRequirement(...array_merge(get_object_vars($kill), [
                    'printedCostAtLeastOfStep' => $rank,
                    'boundsAPaidCost' => true,
                ])),
            ));
        }

        return $steps;
    }

    /**
     * `#la-cible-bornee-par-le-tue` — le rang de la cible que le coût de CETTE carte borne, ou `null`.
     *
     * @param array<string, mixed> $ability
     */
    private function rankBoundByThePaidCost(array $ability): ?int
    {
        try {
            $steps = $this->flatten(
                OtherThanTheDesignatedShape::rewriteOnASpell($this->withoutOwnCost($ability['effect'] ?? null)),
                paidBindings: self::paidBindingsOfAdditionalCost($ability['additionalCost'] ?? null),
            );
        } catch (EffectNotCompilable) {
            return null;
        }

        foreach ($steps as $rank => $step) {
            if ($step->requirement?->printedCostAtMostOfStep === StepBinding::PAID_COST) {
                return $rank;
            }
        }

        return null;
    }

    /**
     * `StepBinding` `#le-rang-du-cout` — les liaisons qu'un coût d'activation POSE (task-191) : l'objet
     * qu'un Exhaust ou un Kill désigne en se payant, rangé avant le premier pas.
     *
     * @param array<string, mixed> $ability
     *
     * @return array<string, int>
     */
    private static function paidBindingsOf(array $ability): array
    {
        $bindings = [];

        foreach (is_array($ability['costs'] ?? null) ? $ability['costs'] : [] as $cost) {
            $binding = is_array($cost) ? ($cost['target']['bindingId'] ?? null) : null;

            if (is_string($binding) && in_array($cost['kind'] ?? null, ['exhaust', 'kill'], true)) {
                $bindings[$binding] = StepBinding::PAID_COST;
            }
        }

        return $bindings;
    }

    /**
     * <a id="la-cible-et-le-cout"></a>
     * **355.16 / 357.2 — une cible qui EXCLUT l'objet du coût, et le coût qui exclut la cible**
     * (task-191, `Forgotten Signpost` : « *Move a DIFFERENT unit you control to the location of the unit
     * you exhausted to pay* »).
     *
     * La cible se choisit à l'étape 2, le coût se paie à l'étape 4 (357.2) : quand la cible est
     * désignée, l'objet du coût n'existe pas encore. L'exclusion se pose donc à l'ENVERS — la population
     * du coût exclut la cible du rang —, et la 355.16 interdit de désigner une cible qui laisserait le
     * coût sans réponse : la clause de la cible porte celle du coût comme la clause d'un rang porte celle
     * d'un rang suivant (`TargetRequirement` `#le-lieu-que-la-suite-exige`).
     *
     * @param list<EffectStep> $steps
     *
     * @return array{0: ActivationCosts, 1: list<EffectStep>}
     */
    private static function boundByThePaidDesignation(ActivationCosts $costs, array $steps): array
    {
        foreach ($steps as $rank => $step) {
            if ($costs->exhaust === null || $step->requirement?->excludes?->ofStep !== StepBinding::PAID_COST) {
                continue;
            }

            $paid = $costs->exhaust->requirement->withExclusion(TargetExclusion::ofStep($rank));
            $steps[$rank] = $step->withRequirement($step->requirement->withColocated(
                new TargetRequirement(...array_merge(get_object_vars($paid), ['boundsAPaidCost' => true])),
            ));

            return [
                new ActivationCosts(
                    $costs->resources,
                    $costs->nonStandard,
                    $costs->xp,
                    $costs->recycle,
                    $costs->discard,
                    $costs->kill,
                    spendBuff: $costs->spendBuff,
                    exhaust: new ActivationExhaust($paid),
                    returned: $costs->returned,
                ),
                $steps,
            ];
        }

        return [$costs, $steps];
    }

    /**
     * <a id="tuer-est-un-cout"></a>
     * **357.2 / 428.1.a — « *Kill a friendly unit or gear* » listé comme COÛT** (task-149), ou le
     * refus qui nomme ce que la carte demande de plus.
     *
     * Le jumeau d'{@see self::activationRecycleCost()} sur le Board : la population est lue par
     * `requirement()` — un seul objet (« *a* »), des types, le camp — et la SOURCE en est exclue
     * ({@see ActivationKill} `#pas-la-source`). Le corpus n'écrit que « *friendly* » : un Kill
     * payé sur un objet adverse serait un geste que la 357.2 ne décrit pas, refusé par son nom.
     *
     * @param array<string, mixed> $cost
     *
     * @throws EffectNotCompilable
     */
    private function activationKillCost(array $cost): ActivationKill
    {
        $requirement = $this->requirement($cost, 'target', 'activated_cost:kill');

        if ($requirement->controller !== TargetController::Friendly || $requirement->maximum !== null) {
            throw new EffectNotCompilable(EffectCompilationRefusal::UnsupportedAbility, 'activated_cost:kill:population');
        }

        return new ActivationKill(new TargetRequirement(
            $requirement->cardTypeIds,
            $requirement->controller,
            $requirement->atBattlefield,
            $requirement->atSourceLocation,
            state: $requirement->state,
            mightBound: $requirement->mightBound,
            tags: $requirement->tags,
            excludes: TargetExclusion::source(),
            inCombat: $requirement->inCombat,
            equipped: $requirement->equipped,
            anyTags: $requirement->anyTags,
        ));
    }

    /**
     * **359.3.e.14 — le rang dont le CONTRÔLEUR de l'objet accomplit ce pas**, ou `null` quand la
     * forme n'est pas celle-là (task-156, `Hidden Blade`, `Detonate`).
     *
     * `source: {role: controller_of_binding}` sur une liaison posée par le rang PRÉCÉDENT, un Kill
     * qui désigne : rien ne suspend entre les deux, donc le contrôleur lu juste avant la mort est
     * encore dans la boucle quand ce pas arrive ({@see EffectStep} `#le-controleur-de-lobjet-tue`).
     *
     * @param array<string, mixed> $node
     * @param array<string, int>   $bindings
     * @param list<EffectStep>     $steps
     */
    private function killedObjectController(array $node, array $bindings, array $steps): ?int
    {
        $source = $node['source'] ?? null;

        if (!is_array($source) || ($source['role'] ?? null) !== 'controller_of_binding'
            || !is_string($source['targetBindingId'] ?? null)
        ) {
            return null;
        }

        $rank = $bindings[$source['targetBindingId']] ?? null;

        if ($rank === null || $rank !== count($steps) - 1 || $steps[$rank]->effect !== ExecutableEffect::Kill
            || $steps[$rank]->requirement === null
        ) {
            return null;
        }

        return $rank;
    }

    /**
     * <a id="recycler-depuis-une-zone"></a>
     * **416.1 / 355.9.a — un recyclage qui DÉSIGNE ce qu'il recycle**, ou `null` quand la forme n'est
     * pas celle-là (task-156).
     *
     * ```
     * 355.9.a.  … e.g. "Recycle a unit from your trash" targets a unit card in your trash.
     * 416.1.b.  Runes are Recycled to the Rune Deck.
     * 416.1.c.  Each player Recycles cards to their own Main Deck and Rune Deck …
     * ```
     *
     * Deux formes, et chacune garde un refus nommé pour ce qui en déborde :
     *
     * - **une rune AMIE du Board** (« *recycle one of your runes* », `Sigil of the Storm`) — elle
     *   retourne sous le Rune Deck de son propriétaire (161.2.b). Tout autre objet du Board refuse
     *   `recycle.target:board` ;
     * - **des cartes d'un Trash** (« *up to 4 cards from trashes* », `Forge of the Future`) — celui du
     *   contrôleur, ou de CHAQUE joueur quand la zone n'a pas de propriétaire (`#toutes-les-zones`).
     *
     * @param array<string, mixed> $node
     * @param array<string, int>   $bindings
     *
     * @throws EffectNotCompilable
     */
    private function recycledTargets(array $node, string $effectId, array $bindings): ?TargetRequirement
    {
        $target = $node['target'] ?? null;

        if (!is_array($target) || !in_array($target['determiner'] ?? null, [self::SUPPORTED_DETERMINER, self::UP_TO_DETERMINER], true)
            || ($target['reference'] ?? null) !== null
        ) {
            return null;
        }

        $from = $node['fromZone'] ?? null;

        if ($from === null) {
            $requirement = $this->requirement($node, 'target', $effectId, bindings: $bindings);

            if ($requirement->cardTypeIds !== ['rune'] || $requirement->controller !== TargetController::Friendly
                || $requirement->maximum !== null
            ) {
                throw new EffectNotCompilable(EffectCompilationRefusal::UnsupportedField, $effectId . '.target:board');
            }

            return $requirement;
        }

        if (!is_array($from) || ($from['zoneId'] ?? null) !== 'trash') {
            return null;
        }

        $owner = is_array($from['owner'] ?? null) ? ($from['owner']['role'] ?? null) : null;

        if ($owner !== null && $owner !== 'controller') {
            return null;
        }

        return $this->requirement(
            $node,
            'target',
            $effectId,
            zone: TargetZone::Trash,
            zoneOwner: $owner === null ? null : TargetController::Friendly,
            bindings: $bindings,
            anyCardInZone: true,
            everyOwner: $owner === null,
        );
    }

    /**
     * **416.6 — « *recycle 3 from your trash* »** (`Dr. Mundo, Expert`, task-156) : un nombre, SON
     * Trash, et aucune clause de cible — le contrôleur choisit en résolution
     * ({@see EffectStep} `#recycler-depuis-le-trash`).
     *
     * @param array<string, mixed> $node
     */
    private function recyclesFromOwnTrash(array $node): bool
    {
        $from = $node['fromZone'] ?? null;
        $amount = $node['amount'] ?? null;

        return ($node['target'] ?? null) === null
            && is_array($from) && ($from['zoneId'] ?? null) === 'trash'
            && is_array($from['owner'] ?? null) && ($from['owner']['role'] ?? null) === 'controller'
            && is_array($amount) && ($amount['kind'] ?? null) === 'constant' && is_int($amount['amount'] ?? null)
            && $amount['amount'] >= 1;
    }

    /**
     * <a id="les-lecteurs-du-cout-additionnel"></a>
     * **356.2 — les deux lecteurs que le namer du coût additionnel emprunte** (task-156,
     * {@see AdditionalCostReaders} `#pourquoi-emprunter`).
     */
    private function additionalCostReaders(): AdditionalCostReaders
    {
        return new AdditionalCostReaders(
            fn (array $part, string $verb): ?TargetRequirement => $this->additionalCostDesignation($part, $verb),
            fn (array $consequence): ?CompiledEffect => $this->additionalCostConsequence($consequence),
        );
    }

    /**
     * **428.1.a / 414.4 — la population d'un coût additionnel qui désigne**, ou `null` quand elle ne
     * se lit pas (task-156).
     *
     * La forme de `activationKillCost()` : un seul objet (« *a* »), des types, le camp. Le corpus
     * n'écrit que « *friendly* » (740.1.a) ; un coût payé sur un objet adverse serait un geste que la
     * 357.2 ne décrit pas. L'épuisement ajoute l'état PRÊT, que l'exemple de la 414.4 exige : un objet
     * déjà épuisé ne paierait rien (414.1.b).
     *
     * @param array<string, mixed> $part
     */
    private function additionalCostDesignation(array $part, string $verb): ?TargetRequirement
    {
        // 355.13 (task-156) — « *any number* » se lit par le même lecteur que « *a* » : le nombre est
        // la question de l'arrêt ({@see ActivationKill} `#any-number`), la population celle d'un seul.
        if (is_array($part['target'] ?? null) && ($part['target']['determiner'] ?? null) === 'any'
            && ($part['target']['quantity'] ?? null) === null
        ) {
            $part['target']['determiner'] = 'a';
        }

        // 103.1 / 414.4 (task-166) — « *exhaust YOUR legend* » (`Bard, Mercurial`) : la grammaire écrit
        // `each` sur un possessif, et un joueur n'a qu'UNE Champion Legend (103.1), donc « chacune »
        // et « la » désignent le même objet. Lu seulement sur une légende amie.
        if (is_array($part['target'] ?? null) && ($part['target']['determiner'] ?? null) === 'each'
            && ($part['target']['filter']['cardTypeIds'] ?? null) === ['legend']
            && ($part['target']['filter']['controller'] ?? null) === 'friendly'
        ) {
            $part['target']['determiner'] = 'a';
        }

        try {
            $requirement = $this->requirement($part, 'target', 'additional_cost:' . $verb);
        } catch (EffectNotCompilable) {
            return null;
        }

        if ($requirement->controller !== TargetController::Friendly || $requirement->maximum !== null
            || $requirement->zone !== null || ($verb === 'exhaust' && $requirement->state !== null)
        ) {
            return null;
        }

        return new TargetRequirement(
            $requirement->cardTypeIds,
            $requirement->controller,
            $requirement->atBattlefield,
            $requirement->atSourceLocation,
            state: $verb === 'exhaust' ? TargetState::Ready : $requirement->state,
            mightBound: $requirement->mightBound,
            tags: $requirement->tags,
            excludes: TargetExclusion::source(),
            inCombat: $requirement->inCombat,
            equipped: $requirement->equipped,
            anyTags: $requirement->anyTags,
        );
    }

    /**
     * **356.4.f.1 / 359.2.b — la conséquence d'un coût additionnel**, compilée, ou `null` quand elle
     * ne se lit pas (task-156, `Clockwork Keeper`).
     *
     * Elle s'exécute quand le permanent résout, sans item à reprendre
     * ({@see CardAdditionalCost} `#la-consequence-dun-permanent`) : un pas qui DÉSIGNE, choisit une
     * Location, demande un « *you may* » ou joue une carte s'arrêterait, et il est refusé ici.
     *
     * @param array<string, mixed> $consequence
     */
    private function additionalCostConsequence(array $consequence): ?CompiledEffect
    {
        try {
            $steps = $this->flatten($consequence);
        } catch (EffectNotCompilable) {
            return null;
        }

        foreach ($steps as $step) {
            if ($step->requirement !== null || $step->eachRequirement !== null || $step->amongRequirement !== null
                || $step->choosesLocation || $step->optional || $step->play !== null
            ) {
                return null;
            }
        }

        return $steps === [] ? null : new CompiledEffect($steps);
    }

    /**
     * **357.2 / 422 — « *Discard a spell* », « *Discard 1* » listé comme COÛT**, ou le refus qui
     * nomme ce que la carte demande de plus.
     *
     * <a id="la-defausse-est-un-cout"></a>
     * Le JUMEAU d'{@see self::activationRecycleCost()} à la zone près, et pour les mêmes raisons de
     * forme : il ne paie pas avec la source ({@see ActivationCost} `#self`), il porte un montant,
     * il porte une population. Ce qu'il rend est donc un objet
     * ({@see ActivationDiscard} `#le-jumeau-du-recyclage`) et pas un `case`.
     *
     * <a id="sans-clause"></a>
     * **UN NŒUD SANS `target` EST LA MAIN ENTIÈRE, et c'est la seule différence de lecture avec le
     * recyclage** : `Punching Poro` écrit « *Discard 1* » et son coût n'a **aucun** nœud de cible,
     * là où `Vi, Destructive` écrit « *from your trash* » et en a un sans type. La contrainte est
     * alors construite ici plutôt que par `requirement()`, qui refuserait sur `:no_target` —
     * légitimement, puisqu'un effet qui CIBLE sans nœud de cible viserait n'importe quoi (355.8).
     * Une défausse ne cible pas (422.1.a), donc l'absence est une **réponse** : la zone est la
     * population ({@see TargetRequirement} `#une-main-est-une-population`).
     *
     * **Le montant doit être une CONSTANTE**, comme partout ailleurs dans ce compilateur : un
     * montant dérivé du plateau ferait varier ce qu'il faut désigner pendant qu'on désigne.
     *
     * @param array<string, mixed> $cost
     *
     * @throws EffectNotCompilable
     */
    private function activationDiscardCost(array $cost): ActivationDiscard
    {
        $amount = $cost['amount'] ?? null;

        if (!is_array($amount) || ($amount['kind'] ?? null) !== 'constant' || !is_int($amount['amount'] ?? null)) {
            throw new EffectNotCompilable(
                EffectCompilationRefusal::UnsupportedAbility,
                'activated_cost:discard:amount:' . (is_array($amount) && is_string($amount['kind'] ?? null)
                    ? $amount['kind']
                    : 'malformed'),
            );
        }

        if (!is_array($cost['target'] ?? null)) {
            // `#sans-clause` — « *Discard 1* » nu. La main du contrôleur EST la population, et
            // `zoneOwner` est posé pour la même raison que chez le recyclage : c'est lui qui rend
            // la contrainte légale quand aucun type n'est nommé.
            return new ActivationDiscard(
                $amount['amount'],
                new TargetRequirement([], zone: TargetZone::Hand, zoneOwner: TargetController::Friendly),
            );
        }

        return new ActivationDiscard(
            $amount['amount'],
            // 355.9.a — la famille « *a card in a zone other than the Board* », balayée par le MÊME
            // lecteur que les cibles de cette famille. Ce n'est pas un ciblage pour autant
            // ({@see ActivationDiscard} `#une-main-est-une-population`) : ce qui est réemployé est
            // le balayage, jamais la table de la 355.15.
            $this->requirement(
                $cost,
                'target',
                'activated_cost:discard',
                zone: TargetZone::Hand,
                zoneOwner: TargetController::Friendly,
            ),
        );
    }

    /**
     * **416.3 / 416.6 — « *Recycle N from your trash* » listé comme COÛT**, ou le refus qui nomme
     * ce que la carte demande de plus.
     *
     * <a id="le-recyclage-est-un-cout"></a>
     * Il ne passe pas par {@see self::nonStandardCost()} et c'est une décision de forme : ce
     * chemin-là exige que le coût vise la **source** ({@see ActivationCost} `#self`), alors que
     * celui-ci vise une ZONE. Ce qu'il rend n'est donc pas un `case` mais un objet à deux champs
     * ({@see ActivationRecycle} `#pourquoi-une-classe`), rangé à côté de l'XP.
     *
     * **Le montant doit être une CONSTANTE**, comme partout ailleurs dans ce compilateur : un
     * montant dérivé du plateau (« *recycle a card for each…* ») ferait varier ce qu'il faut
     * désigner pendant qu'on désigne, et le corpus n'en écrit aucun.
     *
     * @param array<string, mixed> $cost
     *
     * @throws EffectNotCompilable
     */
    private function activationRecycleCost(array $cost): ActivationRecycle
    {
        $amount = $cost['amount'] ?? null;

        if (!is_array($amount) || ($amount['kind'] ?? null) !== 'constant' || !is_int($amount['amount'] ?? null)) {
            throw new EffectNotCompilable(
                EffectCompilationRefusal::UnsupportedAbility,
                'activated_cost:recycle:amount:' . (is_array($amount) && is_string($amount['kind'] ?? null)
                    ? $amount['kind']
                    : 'malformed'),
            );
        }

        $target = is_array($cost['target'] ?? null) ? $cost['target'] : [];
        $zone = is_array($target['zone'] ?? null) ? $target['zone'] : [];
        $owner = is_array($zone['owner'] ?? null) ? $zone['owner'] : [];

        if (($zone['zoneId'] ?? null) !== ZoneId::Trash->value) {
            // 416.6 — « *from [Zone]* ». Une autre zone n'aurait pas la même garde : le Trash est
            // public (108.2.d) et ses candidates voyagent sans masquage. Le refus porte la zone
            // demandée, donc le rapport dit ce qu'il faudrait écrire.
            throw new EffectNotCompilable(
                EffectCompilationRefusal::UnsupportedAbility,
                'activated_cost:recycle:zone:' . (is_string($zone['zoneId'] ?? null) ? $zone['zoneId'] : 'none'),
            );
        }

        if (($owner['role'] ?? null) !== self::CONTROLLER_ROLE) {
            // 416.1.c — « *each player recycles to their own decks* ». Recycler depuis le Trash
            // d'un autre joueur enverrait des cartes sous SON deck pour payer notre capacité :
            // c'est un geste distinct, sans occupant au corpus.
            throw new EffectNotCompilable(
                EffectCompilationRefusal::UnsupportedAbility,
                'activated_cost:recycle:owner:' . (is_string($owner['role'] ?? null) ? $owner['role'] : 'none'),
            );
        }

        return new ActivationRecycle(
            $amount['amount'],
            // 355.9.a — la famille « *a card in a zone other than the Board* », balayée par le
            // MÊME lecteur que les cibles de cette famille ({@see ActivationRecycle}
            // `#une-zone-est-une-population`). Le `zoneOwner` est toujours posé : c'est lui qui
            // rend la contrainte légale quand la carte ne nomme aucun type.
            $this->requirement(
                $cost,
                'target',
                'activated_cost:recycle',
                zone: TargetZone::Trash,
                zoneOwner: TargetController::Friendly,
            ),
        );
    }

    /**
     * **357.2 — un coût non standard que la source paie AVEC ELLE-MÊME**, ou le refus qui le nomme.
     *
     * <a id="cout-non-standard"></a>
     * ## Deux refus distincts, et l'écart entre les deux est la mesure du travail restant
     *
     * | Ce qui est refusé | Détail rendu | Ce qu'il faudrait |
     * |---|---|---|
     * | une famille sans action | `activated_cost:disempower` | un geste que rien n'écrit |
     * | une famille écrite, mais qui vise ailleurs | `activated_cost:discard:not_self` | une **Decision Request au milieu de l'étape 4** |
     *
     * Le second est le plus important à distinguer, parce qu'il ne se lit pas comme le premier : le
     * geste existe (`Discard` est écrite depuis la 7b), et ce qui manque est de **demander quoi**.
     * Les confondre ferait croire qu'un handler de plus ouvrirait les quinze cartes concernées.
     *
     * @param array<string, mixed> $cost
     *
     * @throws EffectNotCompilable
     */
    private function nonStandardCost(array $cost, string $kind): ActivationCost
    {
        $paid = ActivationCost::tryFrom($kind);

        if ($paid === null) {
            throw new EffectNotCompilable(
                EffectCompilationRefusal::UnsupportedAbility,
                'activated_cost:' . $kind,
            );
        }

        // `ActivationCost` `#self` — la source paie avec elle-même, donc il n'y a rien à demander.
        // Tout le reste (« *discard a gear* », « *kill a friendly unit* ») pose une question que
        // l'étape 4 ne sait pas poser. Le prédicat est partagé avec la 383.3.a
        // ({@see self::paysWithItself()} `#un-seul-predicat`).
        if (!$this->paysWithItself($cost)) {
            throw new EffectNotCompilable(
                EffectCompilationRefusal::UnsupportedAbility,
                'activated_cost:' . $kind . ':not_self',
            );
        }

        return $paid;
    }

    /**
     * @param array<string, mixed> $ability
     * @param array<string, mixed> $choices 355.15 — les choix déjà figés de l'item, voir `compile()`
     *
     * @return list<EffectStep>
     *
     * @throws EffectNotCompilable
     */
    private function fromSpellEffect(array $ability, array $choices = [], ?ModeQuestion &$mode = null): array
    {
        // 356/357 — un coût additionnel change ce qu'il faut payer, pas ce qui résout, et rien dans
        // cette tranche ne sait le demander. C'est le MÊME nœud qu'une capacité de sorte
        // `additional_cost` (8 du corpus l'écrivent ici, 47 à la racine), donc le même namer
        // (`AdditionalCostShape` `#pourquoi-une-classe`) — deux littéraux auraient divergé.
        $additional = $ability['additionalCost'] ?? null;

        if (is_array($additional)) {
            $name = AdditionalCostShape::nameOf($additional, $this->additionalCostReaders());

            if ($name !== null) {
                throw new EffectNotCompilable(EffectCompilationRefusal::UnsupportedAbility, $name);
            }
        }

        // Le champ s'appelle « permissive » mais porte aussi `legion` (812.1), qui est Dependent.
        // Refuser tout ce qui n'est pas vide est donc le choix mesuré : aucun sort du périmètre n'en
        // porte, et supposer que le nom dit la vérité coûterait une capacité conditionnelle ignorée.
        $permissive = $ability['permissiveKeywordIds'] ?? [];
        if (is_array($permissive) && $permissive !== []) {
            throw new EffectNotCompilable(
                EffectCompilationRefusal::UnsupportedKeyword,
                implode('+', array_map(strval(...), $permissive)),
            );
        }

        // 355.9.b (task-164) — « *other* » sur un SORT désigne la cible sœur qui précède
        // ({@see OtherThanTheDesignatedShape} `#sur-un-sort`).
        $steps = $this->flatten(
            OtherThanTheDesignatedShape::rewriteOnASpell($this->withoutOwnCost($ability['effect'] ?? null)),
            false,
            $choices,
            $mode,
            // 357.2 / 355.10.c (task-191) — l'objet que le coût additionnel désigne ({@see StepBinding}).
            self::paidBindingsOfAdditionalCost($ability['additionalCost'] ?? null),
        );
        $steps = $this->boundBySpellPaidCost($ability, $steps);

        $this->assertNoSelfExclusion($steps);
        $this->assertNoReflexive($steps);

        return $steps;
    }

    /**
     * <a id="la-remise-de-la-carte-jouee"></a>
     * **356.4.a — la remise que le sort écrit sur lui-même n'est PAS une instruction** (task-140).
     *
     * « *This costs [2] less if you control a Mech* » change ce que la carte coûte à l'étape 3 du
     * Process of Play (356), avant qu'elle n'existe sur la Chain ; il n'y a rien à exécuter à la
     * résolution (359.3). Le pas est donc **retiré** de ce qui résout, après avoir été **lu** par le
     * lecteur que le site du Total Cost emploie ({@see CostModifierShape} `#la-carte-jouee`) — une
     * remise illisible refuse la carte sous son nom, jamais en silence : la jouer au tarif imprimé
     * serait offrir MOINS que la carte, la jouer remisée à tort serait offrir PLUS.
     *
     * Seule la racine d'un sort est concernée : une remise « *the card being played* » écrite dans
     * une capacité déclenchée n'aurait pas de carte jouée, et reste refusée sous `cost_modifier`.
     *
     * @throws EffectNotCompilable
     */
    private function withoutOwnCost(mixed $effect): mixed
    {
        if (!is_array($effect)) {
            return $effect;
        }

        if (CostModifierShape::isOwnCostStep($effect)) {
            CostModifierShape::ownCostOf($effect, $this->printed);

            return ['kind' => 'sequence', 'steps' => []];
        }

        if (($effect['kind'] ?? null) !== 'sequence' || !is_array($effect['steps'] ?? null)) {
            return $effect;
        }

        $kept = [];

        foreach ($effect['steps'] as $step) {
            if (CostModifierShape::isOwnCostStep($step)) {
                /** @var array<string, mixed> $step */
                CostModifierShape::ownCostOf($step, $this->printed);

                continue;
            }

            $kept[] = $step;
        }

        $effect['steps'] = $kept;

        return $effect;
    }

    /**
     * <a id="another-sur-un-sort"></a>
     * **355.9.b — « *another* » qui exclut la SOURCE n'a aucun référent sur un SORT.**
     *
     * ```
     * 740.1.a. "Friendly" and "my" are relative to the source of the ability.
     * ```
     *
     * Une capacité a une source *sur le Board* (377.3.a.1), donc « *another friendly unit* » y
     * écarte un objet réel — c'est ce que `Ribbon Dancer`, `Undertitan` et `Yuumi` écrivent. Un
     * **sort** n'en a pas : sa carte attend dans la zone de la Chain (328), qui n'est à aucune
     * Location du Board, donc l'exclusion n'écarterait personne et la clause offrirait **plus** que
     * la carte.
     *
     * **C'est un trou de GRAMMAIRE et le corpus le démontre lui-même** : `Piercing Light`
     * (sfd-023-221) dit « *deal 2 to a unit …, then deal 2 to up to one **other** unit* », où
     * « other » désigne l'unité du pas PRÉCÉDENT — et son premier pas ne porte **aucun**
     * `bindingId`, là où `Defiant Dance` en pose un (`compound_grant_first`) pour dire exactement
     * cette liaison. La grammaire sait donc l'écrire et ne l'a pas fait ici ; la lire comme un
     * `step(rang précédent)` serait une SUPPOSITION, et ce compilateur n'en fait pas.
     *
     * Le contrôle est une passe sur les pas d'un sort plutôt qu'un argument porté jusqu'à
     * `requirement()` : c'est ici, et ici seulement, que l'on sait que la source n'est pas un objet
     * du Board — les deux branches de capacité de `compileAbility()` ne passent pas par là.
     *
     * @param list<EffectStep> $steps
     *
     * @throws EffectNotCompilable
     */
    private function assertNoSelfExclusion(array $steps): void
    {
        foreach ($steps as $step) {
            foreach ([$step->requirement, $step->eachRequirement] as $requirement) {
                if ($requirement?->excludes?->isSource() === true) {
                    throw new EffectNotCompilable(
                        EffectCompilationRefusal::TargetingEffect,
                        'excludes:self:on_spell',
                    );
                }
            }
        }
    }

    /**
     * 359.3.d — « *from top to bottom of the rules text* » : un `sequence` s'aplatit dans l'ordre.
     *
     * @param array<string, mixed> $choices 355.15 — les choix déjà figés de l'item, voir `compile()`
     *
     * @return list<EffectStep>
     *
     * @throws EffectNotCompilable
     * @param array<string, int> $paidBindings
     */
    private function flatten(
        mixed $node,
        bool $looksBack = false,
        array $choices = [],
        ?ModeQuestion &$mode = null,
        // 357.2 / 355.10.c (task-191) — les liaisons que le COÛT pose avant le premier pas
        // ({@see StepBinding} `#le-rang-du-cout`), `[]` partout ailleurs.
        array $paidBindings = [],
    ): array {
        $steps = [];
        $bindings = $paidBindings;

        // 355.3 / 108.2 — « *on the top or bottom of your Main Deck* » est un choix de MODE, et il
        // est SYNTHÉTISÉ en nœud `choice` avant tout le reste : la ligne d'en dessous le lit alors
        // comme n'importe quel autre ({@see PlacementShape} `#le-dessus-ou-le-dessous-est-un-mode`).
        $node = PlacementShape::splitEnds($node);

        // 355.3 / 355.10.d.2 — « *Each other player chooses Cards or Runes* » : une option nommée
        // est un MODE, SYNTHÉTISÉ en nœud `choice` que la ligne d'en dessous lit comme les autres
        // ({@see OptionChoiceShape} `#un-mode-a-un-autre-siege`, task-148).
        $node = OptionChoiceShape::synthesize($node);

        // 355.3 — les modes se lisent AVANT tout aplatissement, parce que ce qu'ils choisissent est
        // l'effet ENTIER et non un pas de plus (`ModeQuestion` `#pourquoi-pas-un-pas`).
        $node = $this->retainedMode($node, $looksBack, $choices, $mode);

        if ($node === null) {
            // Une question ouverte : la carte est exécutable et ce qu'elle exécute n'est pas encore
            // décidé, donc AUCUNE cible n'est demandée et aucune résolution n'est offerte tant que
            // le rang n'est pas figé.
            return [];
        }

        $this->flattenInto($node, $steps, $bindings, $looksBack);

        // 401.2 — une branche réflexe est posée quand la résolution FINIT : son pas est le dernier
        // (`ReflexiveTriggerInstruction` `#une-branche-est-un-item`).
        $reflexive = self::reflexiveRank($steps);

        if ($reflexive !== null && $reflexive !== count($steps) - 1) {
            throw new EffectNotCompilable(EffectCompilationRefusal::UnsupportedNode, 'reflexive:not_last');
        }

        return $steps;
    }

    /**
     * Le rang du pas qui crée une branche réflexe, ou `null`.
     *
     * @param list<EffectStep> $steps
     */
    private static function reflexiveRank(array $steps): ?int
    {
        foreach ($steps as $rank => $step) {
            if ($step->effect instanceof ReflexiveTriggerInstruction) {
                return $rank;
            }
        }

        return null;
    }

    /**
     * <a id="do-this-sur-le-revele"></a>
     * **387.1 / 387.2 / 388.1 / 424.1 — « *Then if you revealed a Bird, Cat, Dog, or Poro, do this:
     * [Buff] a friendly unit.* »** (task-191, `Ivern, Nurturer`).
     *
     * La condition (387.2) porte sur la carte que le rang lié a RÉVÉLÉE (`matches_filter` sur la liaison
     * du lot, CardAst 2.169), et le corps devient un item Pending (388.1) dont la cible se choisit à sa
     * finalisation ({@see ReflexiveTriggerInstruction} `#les-tags-du-revele`). Seule une condition de
     * TAGS sur une liaison est lue ; toute autre garde son refus par son nom.
     *
     * **Le rang lu est celui du pas qui RÉVÈLE parmi ce qu'on regarde** (424.4.a, `amongRequirement`) :
     * la grammaire lie la carte révélée à la sélection du lot, que le compilateur fond dans ce pas sans
     * l'inscrire dans la table des liaisons — c'est ce rang que `PlayCard::takeRevealed()` note.
     *
     * @param array<string, mixed> $node
     * @param array<string, int>   $bindings
     * @param list<EffectStep>     $steps
     *
     * @throws EffectNotCompilable
     */
    private function reflexiveOnTheRevealed(array $node, array $bindings, bool $looksBack, array $steps): EffectStep
    {
        $condition = is_array($node['condition'] ?? null) ? $node['condition'] : [];
        $binding = $condition['of']['targetBindingId'] ?? null;
        $rank = is_string($binding) ? ($bindings[$binding] ?? null) : null;

        foreach ($steps as $index => $step) {
            if ($rank === null && is_string($binding) && $step->effect === ExecutableEffect::Reveal && $step->amongRequirement !== null) {
                $rank = $index;
            }
        }
        $filter = is_array($condition['filter'] ?? null) ? $condition['filter'] : [];
        // 133.8.a — le tag d'une carte se lit en minuscules (`PrintedCharacteristics::tagsOf()`).
        $tags = is_array($filter['tags'] ?? null)
            ? array_values(array_map(static fn (mixed $tag): string => mb_strtolower((string) $tag), $filter['tags']))
            : [];

        foreach ($filter as $field => $value) {
            if ($field !== 'tags' && $value !== null && $value !== []) {
                $tags = [];
            }
        }

        if (($condition['kind'] ?? null) !== self::MATCHES_FILTER || ($condition['of']['role'] ?? null) !== self::TARGET_BINDING_ROLE
            || !is_int($rank) || $tags === [] || ($node['else'] ?? null) !== null
        ) {
            throw new EffectNotCompilable(
                EffectCompilationRefusal::UnsupportedNode,
                'conditional:do_this:' . (is_string($condition['kind'] ?? null) ? $condition['kind'] : 'malformed'),
            );
        }

        $branch = [];
        $branchBindings = [];
        $this->flattenInto($node['then'] ?? null, $branch, $branchBindings, $looksBack);

        return new EffectStep(new ReflexiveTriggerInstruction(null, false, [['tags' => $tags, 'steps' => $branch]], revealedAtStep: $rank));
    }

    /**
     * 387 — un Reflexive Trigger est une capacité DÉCLENCHÉE : une carte ou une capacité activée qui en
     * porterait un le refuse par son nom (l'item créé n'aurait pas de rang de capacité à relire).
     *
     * @param list<EffectStep> $steps
     *
     * @throws EffectNotCompilable
     */
    private function assertNoReflexive(array $steps): void
    {
        if (self::reflexiveRank($steps) !== null) {
            throw new EffectNotCompilable(EffectCompilationRefusal::UnsupportedNode, 'reflexive:not_triggered');
        }
    }

    /**
     * <a id="modes"></a>
     * **355.3 — le mode retenu, ou la question posée.**
     *
     * Rend le nœud à aplatir : le nœud reçu quand la carte n'a pas de modes, la **branche** que
     * `choices['mode:{rang}']` désigne quand elle en a et qu'ils sont tranchés, et `null` quand la
     * question est ouverte — l'appelant en fait alors un effet vide et `$pendingMode` porte ce qu'il
     * faut demander.
     *
     * **TOUS les modes doivent compiler, ou la carte est refusée** sous
     * `choice:mode:{rang}:{motif}`, et c'est une règle plutôt qu'une prudence : offrir « *Choose
     * one — A. B.* » avec B absent ferait appliquer MOINS que la carte, et le refus se pose sur la
     * plus petite action qui mentirait (`src/Plugin/Riftbound/.agent/moteur/16-grain-du-refus-et-declenchements.md#grain-action`) — ici la carte, puisque le
     * mode est choisi à l'annonce et que rien de plus petit n'est offert. Le motif porte le rang et
     * le refus du mode, donc il dit **lequel** rouvrira la carte.
     *
     * **Un `choice` NICHÉ dans la séquence de racine est DISTRIBUÉ** (task-164, `Angle Shot`
     * sfd-011-221 — {@see NestedChoiceShape} `#distribuer`) : chaque mode devient la séquence entière,
     * donc les rangs se lisent sur l'effet retenu. Un `choice` plus profond, ou deux, garde
     * `choice:nested`.
     *
     * @param array<string, mixed> $choices 355.15 — les choix déjà figés de l'item
     *
     * @throws EffectNotCompilable
     */
    private function retainedMode(mixed $node, bool $looksBack, array $choices, ?ModeQuestion &$mode): mixed
    {
        // 144.4.a / 144.4.b (task-160) — « *to or from its base* » n'est pas une question de la 355.3 :
        // la direction découle de la position de l'unité (`ToOrFromBaseShape`).
        $node = ToOrFromBaseShape::merge($node);

        // 355.3 (task-164) — un `choice` niché dans la séquence de racine est un mode de l'effet
        // entier ({@see NestedChoiceShape} `#distribuer`).
        $node = NestedChoiceShape::distribute($node);

        if (!is_array($node) || ($node['kind'] ?? null) !== 'choice') {
            return $node;
        }

        $modes = is_array($node['modes'] ?? null) ? array_values($node['modes']) : [];

        // CardAst 2.153 — l'AVEU de la T1 : la carte restreint QUEL mode peut être pris (« *choose
        // one you've not chosen this turn* ») et la grammaire ne l'a pas enregistré. Offrir les
        // quatre modes d'`Udyr` à chaque activation appliquerait PLUS que la carte.
        // CardAst 2.163 — l'idiome du TOUR est enregistré, et le moteur sait le lire : ce que la
        // capacité a déjà pris ce tour est au registre (`ModeQuestion` `#pas-deux-fois-par-tour`).
        // L'autre idiome (« *you haven't already chosen* », [Repeat]) garde son aveu.
        $notChosenThisTurn = ($node['modeRestriction'] ?? null) === self::NOT_CHOSEN_THIS_TURN;

        if (($node['modeRestriction'] ?? null) !== null && !$notChosenThisTurn) {
            throw new EffectNotCompilable(
                EffectCompilationRefusal::UnsupportedNode,
                'choice:restriction:' . (is_string($node['modeRestriction']) ? $node['modeRestriction'] : 'malformed'),
            );
        }

        $labels = [];
        // La variable de boucle porte un autre nom que le paramètre par référence : `$mode` est la
        // question qu'on rendra, une branche n'en est pas une, et les confondre écraserait la
        // réponse de l'appelant par un tableau de nœuds.
        foreach ($modes as $rank => $branch) {
            try {
                $steps = $this->flatten($branch, $looksBack);
            } catch (EffectNotCompilable $refusal) {
                throw new EffectNotCompilable(
                    EffectCompilationRefusal::UnsupportedNode,
                    'choice:mode:' . $rank . ':' . $refusal->refusal->value . ':' . $refusal->detail,
                );
            }

            // 108.2 — le label d'un pas et non celui de son instruction : deux branches d'un
            // « *top or bottom* » portent la MÊME instruction et se distinguent par leur
            // destination ({@see EffectStep} `#le-label-dun-pas`).
            $labels[] = array_map(static fn (EffectStep $step): string => $step->label(), $steps);
        }

        $chosen = $choices[self::MODE_CHOICE_KEY . self::ROOT_MODE_STEP] ?? null;

        if (is_int($chosen) && array_key_exists($chosen, $modes)) {
            return $modes[$chosen];
        }

        // 355.3 / 485 — à QUI la question se pose (`OptionChoiceShape` `#un-mode-a-un-autre-siege`).
        $mode = new ModeQuestion(
            self::ROOT_MODE_STEP,
            $labels,
            askedToAnOpponent: ($node[OptionChoiceShape::ASKED_TO] ?? null) === OptionChoiceShape::OPPONENT,
            notChosenThisTurn: $notChosenThisTurn,
        );

        return null;
    }

    /**
     * L'aplatissement réel, qui porte en plus **la table des liaisons** (359.3.e.14).
     *
     * <a id="liaisons"></a>
     * ## Pourquoi une table, et pourquoi elle se remplit en chemin
     *
     * Une instruction peut désigner l'objet qu'une instruction **antérieure** a visé — le « *it* »
     * d'`En Garde`, le « *its controller* » d'`Hidden Blade` (359.3.e.14, dont c'est l'exemple).
     * L'artefact l'écrit par un `bindingId` posé sur la première cible et une `reference` qui le
     * cite ; le moteur, lui, clefe ses cibles par le **rang** du pas (`CompiledEffect` `#par-rang`).
     * Cette table est la traduction de l'un vers l'autre, et elle ne peut se construire qu'en
     * aplatissant, puisque c'est l'aplatissement qui décide des rangs.
     *
     * **Elle ne regarde jamais en avant** : un `bindingId` n'est connu qu'une fois son pas poussé,
     * donc une référence à une cible qui n'a pas encore été choisie ne se résout pas et retombe sur
     * le refus ordinaire (`targeting_effect: …:reference`). C'est ce que la 359.3.e.14 décrit —
     * l'instruction référencée est **antérieure**.
     *
     * @param list<EffectStep>  $steps    la liste plate en construction, dont l'index EST le rang
     * @param array<string,int> $bindings `bindingId` du CardAst → rang du pas qui l'a posé
     *
     * @throws EffectNotCompilable
     */
    private function flattenInto(mixed $node, array &$steps, array &$bindings, bool $looksBack = false): void
    {
        if (!is_array($node)) {
            throw new EffectNotCompilable(EffectCompilationRefusal::UnsupportedNode, 'malformed');
        }

        $kind = is_string($node['kind'] ?? null) ? $node['kind'] : 'malformed';

        // 824.1.c (task-180, ⚖️ n°1 en A) — l'instruction qu'un `[Level N]` ajoute à un SORT
        // ({@see LevelAbility} `#un-sort-lit-son-niveau`) : ses pas sont ceux de son `[Text]`, chacun
        // GARDÉ par le seuil (`EffectStep` `#garde-par-un-seuil`).
        if ($kind === LevelAbility::GATED) {
            $this->levelGatedInto($node, $steps, $bindings, $looksBack);

            return;
        }

        if ($kind === 'sequence') {
            // 355.9.b — « *Deal 2 to an enemy unit here and 1 to all OTHER enemy units here* » : l'autre
            // est l'objet désigné juste avant, pas la source ({@see OtherThanTheDesignatedShape}).
            $siblings = OtherThanTheDesignatedShape::rewrite(
                array_values(is_array($node['steps'] ?? null) ? $node['steps'] : []),
            );
            // 369.1 / 423.1.a.1 (task-183) — « *If it's already stunned, return it … instead* » : un
            // choix entre deux instructions par l'état de la cible ({@see InsteadOnTheTargetStateShape}).
            $siblings = InsteadOnTheTargetStateShape::rewrite($siblings);
            // 424.4.a — les QUATRE premiers nœuds peuvent être un seul geste du règlement
            // (`#regarder-et-prendre`) ; quand c'est le cas ils compilent en DEUX pas et la
            // boucle reprend après eux. Sinon `$taken` vaut zéro et rien ne change.
            $taken = $this->lookAndTakeInto($siblings, $steps);
            $count = count($siblings);

            while ($taken < $count) {
                // 424 / 436.1 — « *Reveal the top N. You may play one. Then recycle the rest.* »
                // est UN geste du règlement sur TROIS nœuds, et il peut commencer n'importe où dans
                // la séquence (`#choisir-dans-un-lot`). Quand la forme correspond, il compile en UN
                // pas et la boucle reprend après lui ; sinon `$read` vaut zéro et rien ne change.
                // 436.1 / 303.2.a — « *EACH player looks at …, chooses one, … each player plays
                // those cards* » (`Promising Future`, task-150) : lu avant le lot d'un seul siège,
                // qui refuserait sa zone d'un AUTRE propriétaire que le contrôleur.
                $read = $this->eachPlayerPoolInto($siblings, $taken, $steps);
                // 431.1.c / 424 — « *reveal … UNTIL you reveal a unit. Play it … and recycle the
                // rest* » (`Dazzling Aurora`, task-154) : un lot dont la TAILLE se lit au deck.
                $read = $read > 0 ? $read : $this->revealUntilInto($siblings, $taken, $steps);
                // 446.1 / 355.15 — « *Move an enemy unit. Then choose another enemy unit at its
                // destination* » (`Dragon's Rage`, task-154, `#a-sa-destination`).
                $read = $read > 0 ? $read : $this->moveToTheChosenInto($siblings, $taken, $steps, $bindings);
                $read = $read > 0 ? $read : $this->poolSelectionInto($siblings, $taken, $steps, $bindings, $looksBack);
                // 702.2.b / 702.3 / 355.13 — « *spend any number of buffs. For each buff spent, …* »
                // (`Albus Ferros`, task-158, `#des-buffs-depenses`) : deux nœuds, un geste.
                $read = $read > 0 ? $read : $this->spentBuffsInto($siblings, $taken, $steps, $bindings, $looksBack);
                // 411.1 / 355.10.e — « *each other player chooses a unit you don't control …. Kill
                // those units* » (`King's Edict`, task-161, `#les-autres-choisissent`) : deux nœuds, un geste.
                $read = $read > 0 ? $read : $this->chosenByTheOthersInto($siblings, $taken, $steps);
                // 411.1 / 355.10.e — « *each player chooses 2 units, … Recycle the rest* » (`Divine
                // Judgment`, task-162, `EachSeatKeepsShape`) : 1 + N nœuds, un geste.
                $read = $read > 0 ? $read : $this->keptByEachSeatInto($siblings, $taken, $steps);
                // 387 / 387.1.b — « *reveal the top rune of your rune deck, then recycle it. Do one of
                // the following based on its domain* » (`Twisted Fate, Gambler`, task-162) : un geste.
                $read = $read > 0 ? $read : $this->reflexiveInto($siblings, $taken, $steps, $looksBack);
                // 420.1 / 446.3 — « *Choose a unit you control. Move me to its location and it to my
                // original location* » (`Azir, Ascendant`, task-165) : l'échange de `Tideturner`
                // (`#echanger-deux-places`) posé à la racine d'une séquence et non sous un « *you may* ».
                $read = $read > 0 ? $read : $this->exchangeSiblingsInto($siblings, $taken, $steps, $bindings);
                // 383.3.a.3 / 411.1 — « *you and each opponent may … For each opponent who did, you …* »
                // (`Card Sharp`, task-171, {@see EachSeatMayInstruction}) : deux nœuds, un geste.
                $read = $read > 0 ? $read : $this->eachSeatMayInto($siblings, $taken, $steps, $bindings);
                // 411.1 / 356.4.f.1 — « *each player must kill … If you paid my additional cost, you don't
                // kill a unit this way* » (`Safety Inspector`, task-185, `#sauf-le-controleur-qui-a-paye`).
                $read = $read > 0 ? $read : $this->exemptedEachSeatInto($siblings, $taken, $steps);

                if ($read > 0) {
                    $taken += $read;

                    continue;
                }

                $this->flattenInto($siblings[$taken], $steps, $bindings, $looksBack);
                ++$taken;
            }

            return;
        }

        // 359.3.d / 740 — le « if » d'une carte est un pas comme un autre, et il choisit ce qui
        // agit sans agir lui-même (`ConditionalInstruction` `#un-pas-et-pas-une-structure`).
        if ($kind === 'conditional') {
            // 359.3.e / 359.3.f.4 — un `conditional` qui REMPLACE l'instruction d'avant n'est pas
            // un pas de plus : c'est le NOMBRE du pas d'avant qui se choisit à l'exécution
            // (`#replaces-previous`).
            if (($node['replacesPrevious'] ?? false) === true) {
                $this->replaceAmountOfPrevious($node, $steps, $bindings, $looksBack);

                return;
            }

            // 387.1 / 388.1 (task-191) — « *…, do this:* » : le corps est un Reflexive Trigger, un item
            // Pending et non un pas de cette résolution (`#do-this-sur-le-revele`).
            if (($node['doThis'] ?? null) === true) {
                $steps[] = $this->reflexiveOnTheRevealed($node, $bindings, $looksBack, $steps);

                return;
            }

            // 818.3 / 434 (task-165) — « *If it's equipped, you may attach one of its Equipment to
            // me* » : la condition EST la population de l'attache (`#une-de-ses-armes`).
            $ofItsEquipment = $this->attachOneOfItsEquipment($node, $bindings);

            if ($ofItsEquipment !== null) {
                $steps[] = $ofItsEquipment;

                return;
            }

            $steps[] = $this->conditionalStep($node, $bindings, $steps, $looksBack);

            return;
        }

        // 429.1 / 356.2 — « *Spend this Energy only during Showdowns* » (task-51). Ce n'est pas un
        // pas de plus qui suivrait l'`add_resource` qu'il restreint : c'est le SEUL nœud produit
        // par `SequenceEffectParser::tryParseAddedResourceSpendRestriction()`, et une ressource
        // FLÉCHÉE demanderait au pool de se souvenir d'un filtre — la machinerie sans entrée tant
        // que le reste de la famille n'entre pas (`ExecutableEffect::AddResource` `#formes-sures`).
        // Intercepté ICI et non dans `abilityModifier()` pour porter le nom que la carte mérite :
        // c'est `add_resource` que la carte refuse, pas un `modifier:operation:restrict_permission`
        // générique qui ne dirait rien de ce qui l'a produit.
        if (($node['permissionId'] ?? null) === 'spend_added_resource') {
            throw new EffectNotCompilable(EffectCompilationRefusal::UnsupportedEffect, 'add_resource:spend_restriction');
        }

        // 473-480 — un nœud `modifier` n'est PAS une Game Action : il ne fait rien au plateau, il
        // pose un effet qui s'y appliquera (`ModifierInstruction` `#pas-un-effet`). D'où une
        // seconde porte à ce niveau plutôt qu'un `effectId` de plus, que le vocabulaire fermé des
        // effets ne porte pas (`CompiledInstruction` `#pourquoi-deux`).
        if ($kind === 'modifier') {
            // <a id="cacher-sans-payer"></a>
            // 421.2.a / 356.1.b — « *You can hide cards ignoring costs this turn* » (`Guerilla
            // Warfare`, task-161) : une permission de COÛT posée sur un joueur pour le tour. Ce n'est
            // pas un effet de couche — aucun objet n'est modifié —, c'est une passive RETARDÉE
            // (390.4) que le site du coût d'un Hide lit, la forme de `#un-surcout-pour-le-tour`.
            if ($this->isHideIgnoringCosts($node)) {
                $this->push($steps, $bindings, new EffectStep(new DelayedInstruction(
                    DelayedWindow::ThisTurn,
                    DelayedQuantifier::Each,
                    null,
                    hidesIgnoringCosts: true,
                )), $node);

                return;
            }

            // <a id="regarder-les-cartes-cachees"></a>
            // 128.4 / 129.4 — « *You can look at their facedown cards this turn* » (`Scuttle Crab`,
            // task-181) : une permission de LECTURE posée sur le contrôleur pour le tour, la forme de
            // `#cacher-sans-payer` — aucun objet n'est modifié, c'est une passive RETARDÉE (390.4)
            // que le site qui sert une carte cachée lit ({@see DelayedInstruction}
            // `#regarder-les-cartes-cachees`).
            if ($this->isTurnPermissionOfTheController($node, 'look_at_facedown_cards')) {
                $this->push($steps, $bindings, new EffectStep(new DelayedInstruction(
                    DelayedWindow::ThisTurn,
                    DelayedQuantifier::Each,
                    null,
                    looksAtFacedownCards: true,
                )), $node);

                return;
            }

            // <a id="devenir-une-copie"></a>
            // 477.1.b (task-181) — « *They become copies of me* » (`Keeper of Masks`) : la copie n'est
            // pas un effet de couche stocké mais une caractéristique de l'instance (`CopyInstruction`).
            if (($node['operation'] ?? null) === 'become_copy_of') {
                $this->push($steps, $bindings, $this->copyStep($node, $bindings, $steps), $node);

                return;
            }

            // 477.1 / 355.5 — un référent de Trait non lié est une SECONDE désignation, posée avant
            // (`#le-referent-est-une-designation`). Sans effet sur tout autre modificateur.
            $node = $this->designateTheTraitReferent($node, $steps, $bindings);
            $this->push($steps, $bindings, $this->modifierStep($node, $this->withTargetLocation($node, $bindings, count($steps))), $node);

            return;
        }

        // 355.5 — désigner un objet en pas SÉPARÉ, sans rien exécuter au rang qu'il occupe
        // (`DesignationInstruction` `#elle-designe-elle-nexecute-pas`). Sa porte est ici et non
        // dans `step()` pour la raison du `modifier` : le vocabulaire fermé des effets n'a pas
        // d'`effectId` pour une désignation, et lui en fabriquer un casserait `ExecutableEffectTest`
        // en même temps que la définition d'une Game Action.
        //
        // `push()` retient la liaison que sa cible porte EXACTEMENT comme pour les autres pas, donc
        // les instructions suivantes la lisent par `boundToStep` sans une ligne de plus — c'est ce
        // qui fait de cette tranche un pas de plus et non un mécanisme de plus.
        if ($kind === 'choose') {
            $this->push($steps, $bindings, $this->designationStep($node, $bindings, $steps), $node);

            return;
        }

        // 439 — produire un Game Object qui n'existait pas (`#create-token`). Ce n'est pas un nœud
        // `action` : la grammaire lui donne sa propre sorte parce qu'il porte un DESCRIPTEUR
        // (439.3) là où une action porte une cible, donc il a sa porte comme le `modifier`.
        if ($kind === 'create_token') {
            $this->push($steps, $bindings, $this->createTokenStep($node), $node);

            // <a id="le-token-cite"></a>
            // 359.3.e.14 (task-168) — « *Play a … token. You may pay [Y] to ready **it*** » (`Guards!`) :
            // la liaison du descripteur nomme l'objet que ce rang PRODUIT, et une instruction
            // suivante la cite. Elle entre dans la table comme celle d'une cible, et l'exécuteur
            // note l'instance créée à ce rang (`EffectExecutor` `#le-token-cite`).
            if (is_string($node['bindingId'] ?? null)) {
                $bindings[$node['bindingId']] = count($steps) - 1;
            }

            return;
        }

        // 383.3.a.3 — le « *you may* » NU : un pas MARQUÉ, dont l'exécution se décide en
        // résolution (`#optional-se-scinde`). Ce qui ne compile pas garde le nom de l'effet
        // interne, comme avant.
        if ($kind === 'optional') {
            // 751 / 753 — « *You MAY make new choices for it* » : ne rien refaire est le sous-ensemble
            // vide de la 753, donc le « may » vit dans l'arrêt lui-même (`NewChoicesInstruction`
            // `#un-arret-par-rang`) et ne pose aucun oui/non de plus.
            if (($node['effect']['kind'] ?? null) === 'make_new_choices') {
                $this->newChoicesInto($node['effect'], $steps, $bindings);

                return;
            }

            // 356.1.b.2 / 390.4 (task-166) — « *you may play a gear … from hand THIS TURN, ignoring its
            // Energy cost* » : une permission pour le tour, pas un jeu en résolution
            // (`#jouer-sans-lenergie`).
            $waiver = $this->energyWaiverForTheTurn($node['effect'] ?? null);

            if ($waiver !== null) {
                $this->push($steps, $bindings, new EffectStep($waiver), $node);

                return;
            }

            $this->optionalInto($node, $steps, $bindings, $looksBack);

            return;
        }

        if ($kind === 'make_new_choices') {
            $this->newChoicesInto($node, $steps, $bindings);

            return;
        }

        // 383.3.a.3 — un `cost_gated` atteint ICI est NICHÉ, **ou bien c'est un coût de tête qui
        // DÉSIGNE** : `triggeredBaseCost()` lit celui de la TÊTE avant tout aplatissement
        // (`#cout-de-base`) et le renvoie ici quand son coût nomme un autre objet
        // (`#le-cout-qui-designe-est-une-cible`), la 355.12 en faisant une cible et non un
        // paiement. Dans les deux cas, ce qui reste se décide **en résolution**.
        if ($kind === 'cost_gated') {
            $this->costGatedInto($node, $steps, $bindings, $looksBack);

            return;
        }

        // 383.3.a.3 lue à l'envers — « *… UNLESS its controller pays [2]* » : une porte dont la
        // question va à l'AUTRE siège et dont le oui SAUTE l'instruction (`#un-unless`).
        if ($kind === 'unless') {
            $steps[] = $this->unlessStep($node, $steps, $bindings, $looksBack);

            return;
        }

        if ($kind === 'shortfall') {
            $this->shortfallInto($node, $steps, $bindings, $looksBack);

            return;
        }

        // 383.4.g.1 (task-159) — « *activate the conquer effects of units here* » (`Reckoner's Arena`) :
        // une émission synthétique et non une suite d'instructions (`#activer-les-conquer`).
        if ($kind === 'activate_triggers') {
            $steps[] = $this->activatedTriggersStep($node);

            return;
        }

        // 387.1.b (task-181) — « *Then, do the following based on the discarded card's type* »
        // (`Hwei, Brooding Painter`) : un Reflexive Trigger dont la branche est choisie par le TYPE
        // de la carte défaussée (`#selon-le-type`).
        if ($kind === 'type_branch') {
            $steps[] = $this->typeBranchStep($node, $bindings, $steps, $looksBack);

            return;
        }

        // 355.10.d / 383.3.a.3 (task-151) — « *For each friendly unit, you may spend its buff to
        // ready it* » : N questions à UN rang (`#pour-chaque-membre`).
        if ($kind === 'for_each') {
            $steps[] = $this->forEachStep($node, $steps, $bindings, $looksBack);

            return;
        }

        // 135.2.b — « *Play four 1 [M] Recruit unit tokens* » est QUATRE instructions, et le
        // compilateur les écrit (`#repeat-se-deroule`). L'exécuteur ne gagne aucune boucle.
        if ($kind === 'repeat') {
            $this->repeatInto($node, $steps, $bindings, $looksBack);

            return;
        }

        // 390.4 — le pas qui INSCRIT une capacité retardée. Sa porte est ici et non dans `step()`
        // pour la raison du `modifier` et du `create_token` : ce n'est pas une Game Action, il n'a
        // pas d'`effectId`, et il ne fait rien au plateau — il pose une attente que deux autres
        // moments liront ({@see DelayedInstruction} `#pas-un-effet`).
        if ($kind === 'delayed' || $kind === 'delayed_ability') {
            $this->delayedInto($node, $kind, $steps, $bindings);

            return;
        }

        // 355.3 — un `choice` atteint ICI est forcément NICHÉ : `flatten()` lit celui de la racine
        // avant tout aplatissement (`#modes`). Il porte donc son propre nom plutôt que le mot nu.
        if ($kind === 'choice') {
            throw new EffectNotCompilable(EffectCompilationRefusal::UnsupportedNode, 'choice:nested');
        }

        // <a id="un-surcout-pour-le-tour"></a>
        // 390.4 — « *When you hold here, your non-token units cost [1] more to play this turn* »
        // (`Vaults of Helia`, task-140) : un modificateur de coût qu'une résolution POSE pour une
        // fenêtre est une passive RETARDÉE (task-86), et la 390.4 l'écrit en toutes lettres. Le nœud
        // est RÉÉCRIT en l'inscription qu'il décrit — `each`, la fenêtre du tour, la population de
        // son filtre — et traverse le même chemin que « *the next spell you play this turn costs
        // [5] less* ». Aucun schéma ne monte : l'entrée existe depuis la 1.38, et sa recette est
        // l'adresse de ce nœud, recompilé à chaque lecture.
        if ($kind === 'cost_modifier' && $this->isThisTurnCostModifier($node)) {
            $this->delayedInto($this->asDelayedCostModifier($node), 'delayed', $steps, $bindings);

            return;
        }

        // 437.7 / 390.3 (task-170) — « *The next time that unit would be dealt damage this turn,
        // prevent it* » (`#le-prochain-degat-previent`).
        if ($kind === 'would_instead') {
            $this->push($steps, $bindings, $this->nextDamagePrevented($node, $bindings), $node);

            return;
        }

        if ($kind !== 'action') {
            throw new EffectNotCompilable(EffectCompilationRefusal::UnsupportedNode, $kind);
        }

        // 433 (task-168) — « *Swap the Might of two units …* » n'est pas une Game Action du
        // vocabulaire des handlers : ce sont DEUX effets de la couche 477.3 (`#echanger`).
        if (($node['effectId'] ?? null) === self::SWAP_EFFECT) {
            $this->push($steps, $bindings, $this->swapStep($node, $bindings), $node);

            return;
        }

        // 419.3 / 427.3 (task-170) — `#jouer-ce-quelle-a-banni`.
        $banished = self::playEachBanishedWithMe($node) ?? self::placeEachBanishedWithMe($node);

        if ($banished !== null) {
            $this->push($steps, $bindings, $banished, []);

            return;
        }

        // 359.3.e.14 (task-170) — `#n-des-tokens-crees`.
        $created = $this->amongTheCreated($node, $steps, $bindings);

        if ($created !== null) {
            $this->push($steps, $bindings, $created, []);

            return;
        }

        $node = $this->designateTheBattlefield($node, $steps, $bindings);
        $node = $this->designateTheTopMost($node, $steps, $bindings);
        $this->push($steps, $bindings, $this->step($node, $bindings, $steps), $node);
    }

    /**
     * <a id="le-prochain-degat-previent"></a>
     * **437 / 437.7 / 390.3 — « *The next time THAT UNIT would be dealt damage THIS TURN, prevent it* »**
     * (`Counter Strike`, task-170, ⚖️ n°1 option A) : un Replacement RETARDÉ (437.7 — « *Prevent is a
     * Delayed Replacement Effect* ») sur l'objet qu'un rang antérieur a désigné, inscrit pour le tour
     * et consommé par le premier dégât ({@see DelayedInstruction} `#prevenir-le-prochain-degat`).
     *
     * La grammaire écrit un nœud `would_instead` — sujet lié, événement `be_dealt_damage`, portée
     * `this_turn`, remplacement `prevent_damage` du même objet. Sa Prevent Value est le montant
     * imprimé, ou « *All* » quand la phrase dit « *prevent it* » (437.1.b.1.b) — un entier OU All.
     * Toute autre forme (un autre événement, une condition, une portée, un remplacement qui ne
     * prévient pas) garde le refus `would_instead` et son nom.
     *
     * @param array<string, mixed> $node
     * @param array<string, int>   $bindings
     *
     * @throws EffectNotCompilable
     */
    private function nextDamagePrevented(array $node, array $bindings): EffectStep
    {
        $subject = $this->referencedBinding(is_array($node['subject'] ?? null) ? ($node['subject']['reference'] ?? null) : null, self::TARGET_BINDING_ROLE);
        $replacement = is_array($node['replacement'] ?? null) ? $node['replacement'] : [];
        $replaced = $this->referencedBinding(is_array($replacement['target'] ?? null) ? ($replacement['target']['reference'] ?? null) : null, self::TARGET_BINDING_ROLE);
        $rank = $subject === null ? null : ($bindings[$subject] ?? null);
        $amount = $replacement['amount'] ?? null;

        if (($node['event'] ?? null) !== 'be_dealt_damage' || ($node['scope'] ?? null) !== 'this_turn'
            || ($node['condition'] ?? null) !== null || ($replacement['effectId'] ?? null) !== ExecutableEffect::PreventDamage->value
            || $rank === null || $replaced !== $subject
            || ($amount !== null && (($amount['kind'] ?? null) !== 'constant' || !is_int($amount['amount'] ?? null)))
        ) {
            throw new EffectNotCompilable(EffectCompilationRefusal::UnsupportedNode, 'would_instead');
        }

        $instruction = (new DelayedInstruction(
            DelayedWindow::ThisTurn,
            DelayedQuantifier::First,
            null,
            bound: true,
            preventsNextDamage: is_array($amount) ? (int) $amount['amount'] : DamagePrevention::ALL,
        ))->watching($rank);

        return new EffectStep($instruction);
    }

    /**
     * <a id="attacher-deux-objets-decrits"></a>
     * **434 / 434.3 / 718.1 — « *Attach a detached Equipment you control to a unit you control* »**
     * (`Grandmaster at Arms`, task-170) : les DEUX bouts de l'attache sont décrits, aucun n'est lié.
     * La 434.3 laisse l'effet choisir ; le Top-Most est désigné par un pas à lui (355.8, une
     * liaison au nom fixe — `#liaisons` : aucun compteur partagé n'est consommé), puis la carte
     * attachée par le pas d'attache lui-même ({@see attachAnEquipmentTo()} `#attacher-un-equipment-decrit`).
     * Tout autre bout décrit rend le nœud intact et garde le refus du chemin de l'`[Equip]`.
     *
     * @param array<string, mixed> $node
     * @param list<EffectStep>     $steps
     * @param array<string, int>   $bindings
     *
     * @return array<string, mixed>
     *
     * @throws EffectNotCompilable
     */
    private function designateTheTopMost(array $node, array &$steps, array &$bindings): array
    {
        $target = is_array($node['target'] ?? null) ? $node['target'] : [];
        $onto = is_array($node['attachTo'] ?? null) ? $node['attachTo'] : null;

        if (($node['effectId'] ?? null) !== ExecutableEffect::Attach->value || $onto === null
            || ($target['determiner'] ?? null) !== 'a' || ($target['reference'] ?? null) !== null
            || ($target['filter']['tags'] ?? null) !== [self::EQUIPMENT_TAG]
            || ($onto['determiner'] ?? null) !== 'a' || ($onto['reference'] ?? null) !== null
            || ($onto['bindingId'] ?? null) !== null || ($onto['quantity'] ?? null) !== null
        ) {
            return $node;
        }

        $designated = [...$onto, 'bindingId' => self::TOP_MOST_BINDING];
        $this->push($steps, $bindings, $this->designationStep(['kind' => 'choose', 'target' => $designated], $bindings, $steps), ['target' => $designated]);

        $node['attachTo'] = [
            'bindingId' => null,
            'determiner' => self::SELF_DETERMINER,
            'quantity' => null,
            'filter' => [],
            'zone' => null,
            'reference' => ['role' => self::TARGET_BINDING_ROLE, 'targetBindingId' => self::TOP_MOST_BINDING],
        ];

        return $node;
    }

    /**
     * <a id="le-battlefield-cible"></a>
     * **355.10.b / 199.1 — « *Deal damage … to ALL enemy units at A battlefield, then move your unit
     * THERE* »** (`Stormbringer`, task-157).
     *
     * ```
     * 355.10.b. … "Kill all units at a battlefield" targets a battlefield, but not any units.
     * ```
     *
     * Le Battlefield d'un `each` est une CIBLE, choisie à l'étape 2 (355.5) ; la grammaire l'écrit
     * comme le lieu de la population, avec sa propre liaison parce qu'une instruction suivante le
     * cite (« *there* »). Il devient donc un pas de désignation à part, poussé AVANT l'instruction —
     * la forme de `designateTheTraitReferent()` —, et la population se borne à sa Location
     * (`#la-zone-comme-perimetre`, 199.1). Une seule forme : un `each`, un lieu lié, filtré sur la
     * seule classification `battlefield` ; toute autre rend le nœud intact et garde son refus.
     *
     * @param array<string, mixed> $node
     * @param list<EffectStep>     $steps
     * @param array<string, int>   $bindings
     *
     * @param-out list<EffectStep> $steps
     *
     * @return array<string, mixed>
     *
     * @throws EffectNotCompilable
     */
    private function designateTheBattlefield(array $node, array &$steps, array &$bindings): array
    {
        $target = is_array($node['target'] ?? null) ? $node['target'] : [];
        $zone = is_array($target['zone'] ?? null) ? $target['zone'] : [];
        $location = is_array($zone['location'] ?? null) ? $zone['location'] : [];
        $filter = is_array($location['filter'] ?? null) ? $location['filter'] : [];
        $bindingId = $location['bindingId'] ?? null;
        $rest = array_filter($filter, static fn (mixed $value, string $key): bool => $key !== 'cardTypeIds'
            && $value !== null && $value !== [], \ARRAY_FILTER_USE_BOTH);

        if (($target['determiner'] ?? null) !== self::EACH_DETERMINER
            || ($zone['zoneId'] ?? null) !== self::BATTLEFIELD_ZONE
            || !is_string($bindingId) || ($location['determiner'] ?? null) !== 'a'
            || ($location['reference'] ?? null) !== null || ($location['quantity'] ?? null) !== null
            || ($filter['cardTypeIds'] ?? null) !== [self::BATTLEFIELD_ZONE] || $rest !== []
        ) {
            return $node;
        }

        $designated = ['bindingId' => $bindingId, 'determiner' => 'a', 'quantity' => null, 'filter' => ['cardTypeIds' => [self::BATTLEFIELD_ZONE]], 'zone' => null, 'reference' => null];
        $this->push($steps, $bindings, $this->designationStep(['kind' => 'choose', 'target' => $designated], $bindings, $steps), ['target' => $designated]);

        $node['target']['zone']['location'] = [
            'bindingId' => null,
            'determiner' => self::SELF_DETERMINER,
            'quantity' => null,
            'filter' => [],
            'zone' => null,
            'reference' => ['role' => self::TARGET_BINDING_ROLE, 'targetBindingId' => $bindingId],
        ];

        return $node;
    }

    /**
     * <a id="un-manque-est-deux-pas"></a>
     * **430.3 / 430.5 — « *Channel N runes exhausted. If you couldn't channel N runes this way, draw
     * 1* »** (`Mobilize`, `Catalyst of Aeons`, task-150, ⚖️ n°6 option A) : DEUX pas — l'action, puis
     * un pas qui compare ce qu'elle a FAIT à ce qu'elle demandait
     * ({@see ShortfallInstruction} `#le-resultat-dun-pas`).
     *
     * **Un seul écrivain est admis, le Channel** (`#un-seul-ecrivain`) : c'est la seule Game Action
     * que la 430.3 fasse s'exécuter « *as many as possible* » sous un manque que le corpus teste.
     * Toute autre action est refusée par son nom (`shortfall:action:{effet}`), et un Channel dont le
     * nombre est dérivé aussi (`shortfall:action:amount`) — comparer à une recette demanderait de la
     * relire au moment du manque.
     *
     * **Le `ifShort` ne s'arrête jamais** : `branchSteps()` refuse un pas qui pose une question, ce
     * qui garantit qu'aucune reprise ne tombe entre l'écrivain et le lecteur — le nombre ne vit que
     * le temps de la boucle d'{@see EffectExecutor::execute()}.
     *
     * @param array<string, mixed> $node
     * @param list<EffectStep>     $steps
     * @param array<string, int>   $bindings
     *
     * @throws EffectNotCompilable
     */
    private function shortfallInto(array $node, array &$steps, array &$bindings, bool $looksBack): void
    {
        $action = is_array($node['action'] ?? null) ? $node['action'] : [];
        $effectId = is_string($action['effectId'] ?? null) ? $action['effectId'] : 'malformed';

        if (($action['kind'] ?? null) !== 'action' || $effectId !== ExecutableEffect::Channel->value) {
            throw new EffectNotCompilable(EffectCompilationRefusal::UnsupportedNode, 'shortfall:action:' . $effectId);
        }

        $rank = count($steps);
        $this->flattenInto($action, $steps, $bindings, $looksBack);

        $channel = $steps[$rank] ?? null;

        if (count($steps) !== $rank + 1 || $channel === null || $channel->effect !== ExecutableEffect::Channel
            || $channel->amount === null || $channel->amount < 1 || $channel->byEachSeat || $channel->ownerOfStep !== null
        ) {
            throw new EffectNotCompilable(EffectCompilationRefusal::UnsupportedNode, 'shortfall:action:amount');
        }

        $then = $this->branchSteps($node['ifShort'] ?? null, $bindings, 'if_short', $looksBack, 'shortfall', $steps);

        if ($then === []) {
            throw new EffectNotCompilable(EffectCompilationRefusal::UnsupportedNode, 'shortfall:if_short:empty');
        }

        $steps[] = new EffectStep(new ShortfallInstruction($rank, $channel->amount, $then));
    }

    /**
     * `#cacher-sans-payer` — la permission de la 356.1.b sur le Hide, accordée au CONTRÔLEUR pour le
     * tour et à personne d'autre. Toute autre forme (un autre joueur, une autre durée, une condition)
     * garde le refus `modifier:operation:grant_permission`, par son nom.
     *
     * @param array<string, mixed> $node
     */
    private function isHideIgnoringCosts(array $node): bool
    {
        return $this->isTurnPermissionOfTheController($node, 'hide_ignoring_costs');
    }

    /**
     * Une permission accordée au CONTRÔLEUR pour le tour et à personne d'autre — `#cacher-sans-payer`,
     * `#regarder-les-cartes-cachees`. Toute autre forme garde le refus `modifier:operation:grant_permission`.
     *
     * @param array<string, mixed> $node
     */
    private function isTurnPermissionOfTheController(array $node, string $permissionId): bool
    {
        $duration = is_array($node['duration'] ?? null) ? $node['duration'] : [];
        $target = is_array($node['target'] ?? null) ? $node['target'] : [];

        return ($node['operation'] ?? null) === 'grant_permission'
            && ($node['permissionId'] ?? null) === $permissionId
            && ($duration['kind'] ?? null) === 'this_turn' && ($duration['condition'] ?? null) === null
            && ($target['determiner'] ?? null) === self::SELF_DETERMINER
            && ($target['reference'] ?? null) === ['role' => 'controller']
            && ($node['condition'] ?? null) === null;
    }

    /**
     * `#un-surcout-pour-le-tour` — un modificateur de coût borné au tour, qui vise d'autres cartes.
     *
     * @param array<string, mixed> $node
     */
    private function isThisTurnCostModifier(array $node): bool
    {
        $duration = is_array($node['duration'] ?? null) ? $node['duration'] : [];

        return ($duration['kind'] ?? null) === 'this_turn' && ($duration['condition'] ?? null) === null
            && ($node['appliesTo'] ?? null) === 'matching_play_cost';
    }

    /**
     * `#un-surcout-pour-le-tour` — le nœud `delayed` que ce modificateur décrit : la population de
     * son filtre devient celle de la fenêtre (355.9.b), et le modificateur porte sur la carte
     * jouée, sans durée — la fenêtre la porte.
     *
     * @param array<string, mixed> $node
     *
     * @return array<string, mixed>
     */
    private function asDelayedCostModifier(array $node): array
    {
        $applied = $node;
        unset($applied['duration']);
        $applied['appliesTo'] = 'own_play_cost';
        $applied['appliesToFilter'] = null;

        return [
            'kind' => 'delayed',
            'filter' => $node['appliesToFilter'] ?? null,
            'boundTo' => null,
            'scope' => 'this_turn',
            'quantifier' => 'each',
            'eventId' => 'card_played',
            'replacesEvent' => false,
            'appliedEffect' => $applied,
        ];
    }

    /**
     * <a id="repeat-se-deroule"></a>
     * **135.2.b — « exécuter N fois » se DÉROULE à la compilation, en N instructions.**
     *
     * ```
     * 135.2.b. If a number is written out as a word, it is treated as that number.
     * 439.1.   Create is the action of creating a new Game Object that did not exist before.
     * ```
     *
     * « *Play four 1 [M] Recruit unit tokens* » n'est pas une instruction qui porterait un montant :
     * c'est **quatre** instructions « *play a Recruit token* », et la 135.2.b est ce qui autorise à
     * le lire ainsi — le mot « four » est le nombre 4, écrit devant un pluriel. Le compilateur écrit
     * donc N copies du pas enveloppé, et {@see EffectExecutor} ne gagne **aucune boucle** : la
     * répétition est une propriété du texte, pas du moteur.
     *
     * <a id="pourquoi-pas-un-montant"></a>
     * ## Pourquoi N copies plutôt qu'un `amount` sur un seul pas
     *
     * Parce que **chaque copie est une instruction à part entière**, et que trois mécanismes du
     * moteur sont clefés par le RANG du pas :
     *
     * - la table des cibles ({@see CompiledEffect} `#par-rang`) — si l'effet enveloppé ciblait,
     *   N copies demandent N cibles, ce que la 820.2.a écrit pour le mot-clef `[Repeat]` et que
     *   rien ne contredit ici (« *Kill two units* » désigne deux unités, pas une deux fois) ;
     * - les arrêts de résolution ({@see EffectExecutor} `#suspendre`) — une question par copie, au
     *   rang de la copie, sans qu'aucun arrêt ait à se souvenir d'un compteur ;
     * - les liaisons (359.3.e.14) — chaque copie a le sien.
     *
     * Un `amount` sur un pas unique aurait fallu réécrire les trois. Le seul effet du corpus
     * enveloppé par un `repeat` est `create_token` (17 nœuds sur 19), qui ne cible pas et ne
     * s'arrête pas ; l'écrire par rang est ce qui le laisse vrai pour le prochain.
     *
     * <a id="deux-n-refuses"></a>
     * ## Les deux N que ce déroulé ne sait pas écrire, refusés par leur NOM
     *
     * | forme | le nom rendu | le travail qu'il nomme |
     * |---|---|---|
     * | « *for each Equipment you control* » (`Arise!`, sfd-198-221) | `repeat:times:for_each` | un N **lu au plateau** à la résolution, donc impossible à dérouler à la compilation |
     * | « *until you reveal a unit* » (`Dazzling Aurora`, ogn-160-298) | `repeat:times:until` | une boucle à **condition**, dont le nombre de tours n'existe qu'en jouant |
     *
     * Les deux sont des chantiers distincts et aucun n'est un déroulé : le premier demanderait un
     * pas qui compte, le second un exécuteur qui boucle. Une carte, chacun.
     *
     * @param array<string, mixed> $node
     * @param list<EffectStep>     $steps
     * @param array<string, int>   $bindings
     *
     * @throws EffectNotCompilable
     */
    private function repeatInto(array $node, array &$steps, array &$bindings, bool $looksBack): void
    {
        $times = $node['times'] ?? null;

        // La grammaire écrit `times: null` quand le nombre de tours est une CONDITION, et pose la
        // condition à côté (`until`). Les deux se lisent ensemble : un `times` nul sans `until`
        // serait un nœud que rien ne produit, donc il porte son propre nom plutôt que celui-ci.
        if (!is_array($times)) {
            throw new EffectNotCompilable(
                EffectCompilationRefusal::UnsupportedNode,
                ($node['until'] ?? null) !== null ? 'repeat:times:until' : 'repeat:times:none',
            );
        }

        $timesKind = is_string($times['kind'] ?? null) ? $times['kind'] : 'malformed';

        // 439 / 359.3.f.4 (task-170) — « *Play a 2 [M] Sand Soldier unit token for each Equipment
        // you control* » (`Arise!`) : `#des-tokens-comptes`.
        if ($timesKind !== 'constant' && $this->countsTheBoard($times)
            && is_array($node['effect'] ?? null) && ($node['effect']['kind'] ?? null) === 'create_token'
        ) {
            $this->countedTokensInto($node['effect'], $times, $steps, $bindings);

            return;
        }

        if ($timesKind !== 'constant') {
            throw new EffectNotCompilable(
                EffectCompilationRefusal::UnsupportedNode,
                'repeat:times:' . ($this->countsTheBoard($times) ? 'for_each' : $timesKind),
            );
        }

        $amount = $times['amount'] ?? null;

        // Un N qui ne serait ni un entier ni au moins 1 ne décrit aucune instruction : zéro copie
        // se lirait « la carte ne fait rien », ce qui est une affirmation et pas une lecture.
        if (!is_int($amount) || $amount < 1) {
            throw new EffectNotCompilable(EffectCompilationRefusal::UnsupportedNode, 'repeat:times:malformed');
        }

        for ($i = 0; $i < $amount; ++$i) {
            $this->flattenInto($node['effect'] ?? null, $steps, $bindings, $looksBack);
        }
    }

    /**
     * <a id="des-tokens-comptes"></a>
     * **439 / 359.3.f.4 — « *Play a … token FOR EACH Equipment you control* »** (`Arise!`, task-170) :
     * le nombre de tokens est un compte lu à l'EXÉCUTION, jamais déroulé à la compilation
     * (`#repeat-se-deroule` ne le peut pas). Un seul pas `create_object` porte la recette
     * ({@see DerivedAmount}) ; l'exécuteur crée N objets au même rang et les note tous
     * (`EffectExecutor` `#le-token-cite`). **Écart nommé** : la 439.2.b.1 pose la case de CHAQUE
     * token ; ici une seule question sert les N, la stance de la 355.13 que la 169 a prise pour
     * `Bard` (`#n-objets-une-case`) — les N objets sont identiques.
     *
     * @param array<string, mixed> $token
     * @param array<string, mixed> $times
     * @param list<EffectStep>     $steps
     * @param array<string, int>   $bindings
     *
     * @throws EffectNotCompilable
     */
    private function countedTokensInto(array $token, array $times, array &$steps, array &$bindings): void
    {
        try {
            $count = DerivedAmountShape::read($times, allowsMight: true, bindings: $bindings);
        } catch (UnreadableDerivedAmount $refusal) {
            throw new EffectNotCompilable(EffectCompilationRefusal::UnsupportedNode, 'repeat:times:for_each:' . $refusal->detail);
        }

        $this->push($steps, $bindings, $this->createTokenStep($token)->withConditionalAmount($count), $token);

        if (is_string($token['bindingId'] ?? null)) {
            $bindings[$token['bindingId']] = count($steps) - 1;
        }
    }

    /**
     * <a id="jouer-ce-quelle-a-banni"></a>
     * **419.3 / 427.3 / 356.1.b.1 / 397 — « *Play all units banished with this, ignoring their costs* »**
     * (`The Zero Drive`, task-170, ⚖️ n°1 de la 167 option A). La population est celle que la SOURCE a
     * bannie (`namedConditions: is_banished_with_me` — `CardInstance` `#banni-par`), lue au
     * Bannissement en résolution, et chacune se joue par le Process of Play limité au même rang
     * ({@see LimitedPlay} `#chaque-carte-bannie-avec`), sa case demandée (355.2.a). Seule cette forme
     * est lue — un type, la condition, « *ignoring their costs* » (356.1.b.1) ; toute autre rend `null`
     * et garde le refus de `PlayEffectShape`.
     *
     * @param array<string, mixed> $node
     */
    private static function playEachBanishedWithMe(array $node): ?EffectStep
    {
        $target = is_array($node['target'] ?? null) ? $node['target'] : [];
        $filter = is_array($target['filter'] ?? null) ? $target['filter'] : [];

        foreach ($filter as $field => $value) {
            if (!in_array($field, ['cardTypeIds', 'namedConditions'], true) && $value !== null && $value !== []) {
                return null;
            }
        }

        foreach (['zone', 'reference', 'quantity'] as $field) {
            if (($target[$field] ?? null) !== null) {
                return null;
            }
        }

        foreach (['fromZone', 'toZone', 'costReduction', 'source'] as $field) {
            if (($node[$field] ?? null) !== null) {
                return null;
            }
        }

        if (($node['effectId'] ?? null) !== ExecutableEffect::Play->value || ($target['determiner'] ?? null) !== self::EACH_DETERMINER
            || ($filter['namedConditions'] ?? null) !== ['is_banished_with_me'] || ($filter['cardTypeIds'] ?? null) !== ['unit']
            || ($node['ignoresCost'] ?? null) !== BaseCostWaiver::All->value
        ) {
            return null;
        }

        return new EffectStep(
            ExecutableEffect::Play,
            play: new LimitedPlay(new LimitedPlayCost(BaseCostWaiver::All), fromBanishment: true, eachBanishedWithTheSource: true),
        );
    }

    /**
     * <a id="pour-chaque-tue"></a>
     * **359.3.e.14 / 387.1 / 142.4.b — « *Then for each unit this kills, do this: Gain 1 XP* »** (`Alpha
     * Strike`, task-186) : la population est la liaison d'un rang antérieur, le corps est « *If this
     * kills it* » (une existence niée de chaque membre) sur UNE instruction à montant constant. Elle
     * devient ce pas, son montant multiplié par le nombre de désignées du rang dont les dégâts sont
     * létaux ({@see DerivedAmount} `#les-tues-dun-rang`). Toute autre forme rend `null`.
     *
     * @param array<string, mixed> $node
     * @param array<string, int>   $bindings
     * @param list<EffectStep>     $steps
     *
     * @throws EffectNotCompilable
     */
    private function forEachKilled(array $node, array $bindings, array $steps): ?EffectStep
    {
        $bound = $this->referencedBinding($node['each']['reference'] ?? null, self::TARGET_BINDING_ROLE);
        $rank = $bound === null ? null : ($bindings[$bound] ?? null);
        $body = is_array($node['effect'] ?? null) ? $node['effect'] : [];
        $condition = is_array($body['condition'] ?? null) ? $body['condition'] : [];
        $then = is_array($body['then'] ?? null) ? $body['then'] : [];
        $member = $node['each']['bindingId'] ?? null;

        if ($rank === null || ($body['kind'] ?? null) !== 'conditional' || ($body['else'] ?? null) !== null
            || ($condition['kind'] ?? null) !== 'existence' || ($condition['negated'] ?? null) !== true
            || $this->referencedBinding($condition['target'] ?? null, self::TARGET_BINDING_ROLE, nested: true) !== $member
            || ($then['kind'] ?? null) !== 'action' || ($then['target'] ?? null) !== null
            || ($then['amount']['kind'] ?? null) !== 'constant' || !is_int($then['amount']['amount'] ?? null)
        ) {
            return null;
        }

        $bindingsCopy = $bindings;
        $inner = [];
        $this->flattenInto($then, $inner, $bindingsCopy, false);

        if (count($inner) !== 1 || !$inner[0]->effect instanceof ExecutableEffect || !$inner[0]->effect->takesAmount()) {
            return null;
        }

        return $inner[0]->withConditionalAmount(DerivedAmount::ofKilledAt($then['amount']['amount'], $rank));
    }

    /**
     * <a id="ranger-ce-quelle-a-banni"></a>
     * **427.3 / 124 — « *put each in its trash* »** (`Virtuoso`, task-186) : la population est celle
     * que la SOURCE a bannie (`is_banished_with_me`), au plus un type, rangée chacune dans la zone de
     * son propriétaire ({@see CardPlacement} `#bannies-avec-moi`). Toute autre forme rend `null` et
     * garde le refus du ciblage.
     *
     * @param array<string, mixed> $node
     */
    private static function placeEachBanishedWithMe(array $node): ?EffectStep
    {
        $target = is_array($node['target'] ?? null) ? $node['target'] : [];
        $filter = is_array($target['filter'] ?? null) ? $target['filter'] : [];
        $types = is_array($filter['cardTypeIds'] ?? null) ? array_values($filter['cardTypeIds']) : [];

        foreach ($filter as $field => $value) {
            if (!in_array($field, ['cardTypeIds', 'namedConditions'], true) && $value !== null && $value !== []) {
                return null;
            }
        }

        foreach (['amount', 'source', 'fromZone', 'costReduction', 'ignoresCost'] as $field) {
            if (($node[$field] ?? null) !== null) {
                return null;
            }
        }

        if (($node['effectId'] ?? null) !== ExecutableEffect::PlaceInZone->value
            || ($target['determiner'] ?? null) !== self::EACH_DETERMINER
            || ($filter['namedConditions'] ?? null) !== [self::BANISHED_WITH_ME] || count($types) > 1
            || ($target['zone']['zoneId'] ?? null) !== ZoneId::Banishment->value
            || ($node['toZone']['zoneId'] ?? null) !== ZoneId::Trash->value
        ) {
            return null;
        }

        return new EffectStep(
            ExecutableEffect::PlaceInZone,
            placement: new CardPlacement(
                PlacementDestination::Trash,
                eachBanishedWithTheSource: true,
                banishedType: is_string($types[0] ?? null) ? $types[0] : null,
            ),
        );
    }

    /**
     * <a id="n-des-tokens-crees"></a>
     * **359.3.e.14 / 355.10.d — « *Then ready TWO OF THEM* »** (`Arise!`, task-170) : `fromAmong`
     * cite les objets qu'un rang antérieur vient de CRÉER (`#des-tokens-comptes`). Ils n'existaient
     * pas à l'étape 2, donc ce ne sont pas des cibles (355.8) : le pas est LIÉ à ce rang et porte le
     * nombre en `atMostOfBound` ({@see EffectStep} `#n-des-crees`), lu comme « *jusqu'à N d'entre eux* »
     * par l'exécuteur. **Écart nommé** : les objets créés par une même instruction
     * sont identiques, donc les N premiers servent ; aucune question n'est posée. Seul `ready` est lu
     * (l'unique occupant) ; tout autre effet rend le nœud intact.
     *
     * @param array<string, mixed> $node
     * @param list<EffectStep>     $steps
     * @param array<string, int>   $bindings
     */
    private function amongTheCreated(array $node, array $steps, array $bindings): ?EffectStep
    {
        $target = is_array($node['target'] ?? null) ? $node['target'] : [];
        $among = $this->referencedBinding($target['fromAmong'] ?? null, 'target_binding');
        $rank = is_string($among) ? ($bindings[$among] ?? null) : null;
        $quantity = is_array($target['quantity'] ?? null) ? $target['quantity'] : [];

        if (($node['effectId'] ?? null) !== ExecutableEffect::Ready->value || $rank === null
            || ($steps[$rank]->token ?? null) === null || ($target['determiner'] ?? null) !== 'up_to'
            || ($quantity['kind'] ?? null) !== 'constant' || !is_int($quantity['amount'] ?? null)
        ) {
            return null;
        }

        return new EffectStep(ExecutableEffect::Ready, boundToStep: $rank, atMostOfBound: $quantity['amount']);
    }

    /**
     * Ce `times` lit-il le PLATEAU pour connaître son nombre (« *for each …* ») ?
     *
     * La question porte sur la présence d'un nœud `count` **quelque part** dans l'expression, parce
     * que le corpus l'enveloppe dans une arithmétique (`Arise!` écrit `1 × count(Equipment)`) et
     * que ce qui bloque est le `count`, jamais la multiplication. Ce qui n'en contient aucun garde
     * le nom que la grammaire lui a donné : nommer `for_each` une forme que personne n'a mesurée
     * dirait un travail qui n'est pas celui-là.
     *
     * @param array<string, mixed> $times
     */
    private function countsTheBoard(array $times): bool
    {
        if (($times['kind'] ?? null) === 'count') {
            return true;
        }

        foreach ($times as $value) {
            if (is_array($value) && $this->countsTheBoard($value)) {
                return true;
            }
        }

        return false;
    }

    /**
     * <a id="optional-se-scinde"></a>
     * **383.3.a.3 — le « *you may* » NU devient un pas MARQUÉ** (task-83), ou un refus qui garde le
     * nom de l'effet interne.
     *
     * ```
     * 383.3.a.3. If "you may" or "they may" appears in any later part of the Effect of a triggered
     *            ability, it is decided on resolution.
     * 355.12.    If a spell specifies that a player *may* perform a Game Action on some number of
     *            Game Objects, then all choices are considered targeted and chosen independently
     *            of the decision to perform the Game Action.
     * 359.3.e.6. Instructions that can't be followed … are ignored.
     * ```
     *
     * **Le pas garde son RANG, et c'est la 355.12 qui le permet** : la cible d'un « *you may kill a
     * gear* » est choisie à la finalisation comme n'importe quelle autre (355.5, 355.8),
     * **indépendamment** du oui/non. L'enveloppe ne produit donc aucun rang à elle et ne cache
     * aucune cible — voir {@see EffectStep} `#le-you-may-est-un-drapeau`.
     *
     * **Deux formes sont refusées par leur nom, et les deux pour une raison de STRUCTURE** :
     *
     * - `optional:{effet}:sequence` — l'enveloppe produit plusieurs rangs. Une suspension porte UN
     *   rang (schéma 1.15), donc décliner ne saurait pas combien de pas sauter ;
     * - `optional:{effet}:suspends` — le pas enveloppé s'arrête déjà pour sa propre question (une
     *   main, 422.1.a ; le dessus du deck, 436.1 ; une case, 449.1). Un arrêt niché dans un arrêt
     *   n'a nulle part où s'écrire.
     *
     * **Ce qui ne compile pas garde le nom de l'EFFET INTERNE** (`optional:play`), parce que c'est
     * lui qui dit le travail : un `play` en résolution (419.3) reste le chantier voisin, et nommer
     * l'enveloppe dirait « une question sans porte » d'une carte dont ce n'est pas l'obstacle.
     *
     * @param array<string, mixed> $node
     * @param list<EffectStep>     $steps
     * @param array<string,int>    $bindings
     *
     * @param-out list<EffectStep> $steps
     *
     * @throws EffectNotCompilable
     */
    private function optionalInto(array $node, array &$steps, array &$bindings, bool $looksBack): void
    {
        $inner = $node['effect'] ?? null;

        // <a id="chaque-siege-peut-rendre"></a>
        // 411.1 / 355.10.e — « *Starting with the next player, each player MAY return a unit to its
        // owner's hand* » (`Whirlwind`, task-155) : le « *may* » est celui de chaque siège, donc ce
        // n'est pas le oui/non du contrôleur que ce `optional` pose d'ordinaire (`EffectStep`
        // `#chaque-siege-peut`). L'ordre part du joueur qui SUIT le contrôleur, la lecture de
        // `Promising Future` (`EffectStep` `#en-partant-du-suivant`) : la grammaire retire le
        // marqueur (`SequenceEffectParser::stripStartingWithNextPlayer()`), et cette forme n'a
        // qu'un occupant au corpus.
        if (is_array($inner) && ($inner['kind'] ?? null) === 'action'
            && ($inner['effectId'] ?? null) === ExecutableEffect::Return->value
            && ($inner['source']['role'] ?? null) === self::EACH_PLAYER_ROLE
        ) {
            $steps[] = $this->designatedByEachSeat($inner, ExecutableEffect::Return->value, ExecutableEffect::Return, true);

            return;
        }

        $name = 'optional:' . $this->optionalInnerName($inner);
        $before = count($steps);

        try {
            if (!$this->exchangeInto($inner, $steps, $bindings)) {
                $this->flattenInto($inner, $steps, $bindings, $looksBack);
            }
        } catch (EffectNotCompilable $refusal) {
            // <a id="le-detail-de-linterieur"></a>
            // 419.3 — le refus d'un `play` porte DÉJÀ la forme qui a bloqué
            // ({@see PlayEffectShape} `#le-perimetre`), donc l'enveloppe le **préfixe** au lieu de
            // le remplacer par un `effectId` nu : `optional:play:spell` dit quel chantier
            // rouvrirait la carte, `optional:play` n'en disait aucun.
            //
            // **La règle vaut pour TOUT effet interne depuis la task-125**, et `move` l'a rendue
            // nécessaire : `Vex, Mocking` reste dehors sur une destination que le nœud DÉRIVE
            // (`#trois-destinations-de-plus`), et `optional:move` ne disait pas laquelle des quatre
            // formes bloquait. Le critère est le même qu'avant — le détail commence par le nom de
            // l'effet enveloppé, donc il parle de LUI —, simplement lu sur cet effet plutôt que sur
            // un littéral.
            throw new EffectNotCompilable(
                $refusal->refusal,
                str_starts_with($refusal->detail, $this->optionalInnerName($inner) . ':')
                    ? 'optional:' . $refusal->detail
                    : $name,
            );
        }

        if (count($steps) !== $before + 1) {
            throw new EffectNotCompilable(EffectCompilationRefusal::UnsupportedNode, $name . ':sequence');
        }

        $step = $steps[$before];

        if ($step->effect->choosesFromHand()
            || $step->effect->looksAtTheTopOfTheDeck()
            // <a id="le-move-ne-suspend-plus"></a>
            // **449.1 — un `move` dont la destination est une QUESTION n'est plus refusé**
            // (task-125, ⚖️ n°1). Les deux questions sont SÉQUENTIELLES et vivent au même rang :
            // le oui/non de la 383.3.a.3 d'abord, puis la case quand le contrôleur accepte
            // ({@see \App\Plugin\Riftbound\Game\Play\LimitedPlay} `#deux-questions-un-rang`, que
            // la task-88 a écrit pour un `play`). Le plateau ne porte jamais qu'une suspension à
            // la fois, donc rien n'est niché dans rien — ce que `:suspends` refuse est un arrêt
            // OUVERT en même temps qu'un autre, et un `create_object` en est un : la case s'y
            // demande AVANT que l'objet existe, donc avant qu'il y ait un oui/non à poser.
            // `eachRequirement?->atBattlefield` est le QUATRIÈME geste du même arrêt (355.10.b) :
            // la case y borne une POPULATION au lieu de dire où l'objet va, et aucun nœud du corpus
            // ne l'écrit sous un « you may ». Il garde donc son refus, mesuré plutôt que supposé.
            || ($step->choosesLocation
                && ($step->effect !== ExecutableEffect::Move || $step->eachRequirement?->atBattlefield === true))
            // 383.3.a.3 — une porte de COÛT s'arrête déjà sur le même `stage`, et le même rang ne
            // peut pas porter deux questions (`RiftboundResolutionCost` `#deux-formes`).
            || $step->effect instanceof CostGatedInstruction
        ) {
            throw new EffectNotCompilable(EffectCompilationRefusal::UnsupportedNode, $name . ':suspends');
        }

        // Le pas est le DERNIER poussé — `count()` vient de le vérifier —, donc il se remplace en
        // le dépilant : réécrire `$steps[$before]` ferait une écriture par clef sur ce qui doit
        // rester une liste.
        array_pop($steps);

        // **Tout est recopié, et l'énumération est NOMMÉE** : la forme positionnelle s'arrêtait à
        // `derivesLocationFromSource` et laissait tomber en silence les huit champs écrits depuis
        // (`play`, `actorStep`, `derivedAmount`, `entersExhausted`, `ownerOfStep`, `byEachSeat`, et
        // les deux de la task-125). Un « you may » ne change qu'UNE chose au pas — son drapeau —,
        // donc en perdre une autre en passant est un pas qui ment sur ce qu'il fait.
        $steps[] = new EffectStep(
            $step->effect,
            $step->amount,
            $step->targetInstanceId,
            $step->requirement,
            $step->boundToStep,
            $step->onSource,
            $step->resource,
            $step->domain,
            $step->token,
            $step->eachRequirement,
            $step->attachesChosen,
            $step->choosesLocation,
            optional: true,
            derivesLocationFromSource: $step->derivesLocationFromSource,
            play: $step->play,
            actorStep: $step->actorStep,
            amongRequirement: $step->amongRequirement,
            derivedAmount: $step->derivedAmount,
            entersExhausted: $step->entersExhausted,
            ownerOfStep: $step->ownerOfStep,
            byEachSeat: $step->byEachSeat,
            startsWithNextPlayer: $step->startsWithNextPlayer,
            movesWithEventObject: $step->movesWithEventObject,
            eachSeatDesignates: $step->eachSeatDesignates,
            movesToLocationOfStep: $step->movesToLocationOfStep,
            eachSeatMay: $step->eachSeatMay,
            exchangesWithSource: $step->exchangesWithSource,
            controllerOfStep: $step->controllerOfStep,
            recyclesFromTrash: $step->recyclesFromTrash,
            movesToDefendedBattlefield: $step->movesToDefendedBattlefield,
            destinationIsBattlefield: $step->destinationIsBattlefield,
            destinationHoldsAFellow: $step->destinationHoldsAFellow,
            destinationIsOpen: $step->destinationIsOpen,
            movesToControllersBase: $step->movesToControllersBase,
            controlsWhileSourceOnBoard: $step->controlsWhileSourceOnBoard,
            // 422.1 / 124 — les deux derniers écrits depuis, recopiés pour la raison que le
            // paragraphe ci-dessus donne : un pas qui perdrait sa destination ne saurait plus où
            // envoyer sa carte, et `EffectStep` `#coherence` le refuse à la construction.
            discardsWholeHand: $step->discardsWholeHand,
            placement: $step->placement,
            fromPool: $step->fromPool,
            // schéma 1.52 — les deux coordonnées du FAIT, recopiées pour la raison que le
            // paragraphe ci-dessus donne : un « you may » qui perdrait son antécédent viserait
            // `null` et serait ignoré en silence (359.3.e.6).
            onEventObject: $step->onEventObject,
            byPlayerOfEvent: $step->byPlayerOfEvent,
            // <a id="ce-que-le-you-may-perdait"></a>
            // 434 (task-169) — quatre champs écrits depuis cette énumération et qu'elle laissait
            // tomber : `attachesToStep` (« *You may attach an Equipment … to it* », `Relentless
            // Pursuit`, dont l'attache partait sans Top-Most), et trois autres, recopiés pour la
            // raison du paragraphe d'en haut.
            attachesToStep: $step->attachesToStep,
            atMostOfBound: $step->atMostOfBound,
            movesToOrFromBase: $step->movesToOrFromBase,
            othersChooseForTheController: $step->othersChooseForTheController,
            onlyOpponentsDesignate: $step->onlyOpponentsDesignate,
            controllerExemptWhen: $step->controllerExemptWhen,
            splitsItsAmount: $step->splitsItsAmount,
        );
    }

    /**
     * Le nom que porte un « *you may* » qui n'entre pas — celui de l'effet qu'il enveloppe
     * (`#optional-se-scinde`).
     *
     * <a id="optional-play-se-scinde"></a>
     * **Il ne sert plus qu'aux deux refus de FORME de l'enveloppe** (`:sequence`, `:suspends`) : ce
     * que l'effet intérieur refuse porte désormais **son propre détail**, préfixé et non remplacé
     * (`#le-detail-de-linterieur`). Douze cartes se lisaient sous un seul `optional:play` quand les
     * formes nues d'à côté portaient déjà `play:{zone}:{quelle carte}`, et une somme de tranche
     * n'était pas lisible.
     */
    private function optionalInnerName(mixed $inner): string
    {
        if (!is_array($inner)) {
            return 'malformed';
        }

        $kind = is_string($inner['kind'] ?? null) ? $inner['kind'] : 'malformed';

        if ($kind !== 'action') {
            return $kind;
        }

        return is_string($inner['effectId'] ?? null) ? $inner['effectId'] : 'malformed';
    }

    /**
     * <a id="create-token"></a>
     * **439 — un nœud `create_token` compilé**, ou un refus qui nomme la forme qui a bloqué.
     *
     * ```
     * 439.1.   Create is the action of creating a new Game Object that did not exist before.
     * 185.2.d. Tokens follow all rules for their type.
     * 187.     [les caractéristiques des tokens standard — 1 [M] Recruit, Gold gear, 1 [M] Bird…]
     * ```
     *
     * ## Ce que le pas porte, et ce qu'il ne porte PAS
     *
     * Un `EffectStep` de cet effet ne porte **qu'une identité et un état d'entrée**
     * ({@see CreatedToken}) : pas de cible (439.2 crée sans désigner), pas de montant (deux
     * Recruits sont un `repeat` autour d'UN nœud, `ExecutableEffect::CreateObject` `#pas-un-cas-de-plus`),
     * pas de destination (le périmètre n'ouvre que la Base, et un champ à valeur unique ne dit rien).
     *
     * ## L'ORDRE des refus est ce qui décide du nom que chaque carte reçoit
     *
     * Un refus se pose sur la **première** chose qui bloque, donc l'ordre écrit ici est une
     * décision et pas une commodité : la FORME du nœud d'abord (ce que la grammaire a écrit), les
     * mots-clefs ensuite (ce que le moteur sait appliquer), l'IDENTITÉ après (ce que le corpus
     * décrit), la DESTINATION en dernier (ce que la règle laisse choisir).
     *
     * | Ce qui bloque | Le nom rendu | Le travail qu'il nomme |
     * |---|---|---|
     * | une **copie** (185.3.a.2, `copySource`) | `create_token:copy` | copier les caractéristiques d'un autre objet |
     * | un `battlefield` créé (107.2) | `create_token:battlefield` | une **zone** de plus sur le Board, pas un objet à la Base |
     * | « *only if there is no …* » (`onlyIfAbsent`) | `create_token:only_if_absent` | une condition d'existence à évaluer au rang de l'instruction |
     * | un mot-clef accordé que rien n'applique | `unsupported_keyword: {mot}` | l'appliquer, exactement comme s'il était imprimé |
     * | un nœud qui ne DÉCRIT pas l'objet (439.2) | `create_token:undescribed_types:{nom}` / `:undescribed_might:{nom}` | une grammaire qui lise la Might d'une Reflection |
     * | une destination que la règle laisse CHOISIR (439.2.b.1) | `create_token:destination:choice` | une attente que rien ne sert |
     * | une destination liée à une Location | `create_token:destination:battlefield` | résoudre la Location de la source |
     *
     * **⚠️ LA LIGNE « aucune carte du corpus » A DISPARU DE CE TABLEAU** (task-123) : la 439.2 met
     * les caractéristiques d'un objet créé **dans l'effet**, donc une famille que le corpus
     * n'illustre pas (Mech, Sand Soldier, Shadow Clone, Tentacle) reçoit une identité **synthétique**
     * ({@see \App\Plugin\Riftbound\Service\GameSetup\RiftboundTokenIdentity} `#lidentite-synthetique`)
     * et ses caractéristiques voyagent sur l'objet (schéma 1.48). Ce qui reste refusé n'est plus
     * l'absence de carte mais l'absence de **DESCRIPTION** — un objet sans classification (150), une
     * unité sans Might (142) : la Reflection, dont la 187.6 écrit `0` et dont le descripteur écrit
     * `null`.
     *
     * <a id="le-mot-clef-est-la-meme-question"></a>
     * ## Un mot-clef ACCORDÉ par la 187 pose la MÊME question qu'un mot-clef imprimé
     *
     * La 185.2.d fait suivre à un token « *all rules for their type* », donc `[Deflect]` sur un Bird
     * (187.7) et `[Deflect]` imprimé sur une unité sont le même fait — et le second est déjà
     * arbitré, par la liste fermée d'{@see assertIgnorableKeyword()}. Le contrôle passe donc par
     * **elle** plutôt que par un littéral tenu ici : la liste appartient à ceux qui appliquent
     * (`GrantableKeywords` `#une-seule-liste`), et écrire un second registre en ferait deux à tenir
     * d'accord.
     *
     * **Ce que ça produit est mesuré** : `deflect` passe (809.3 en fait une caractéristique, lue
     * depuis la task-42), `temporary` non — donc les onze nœuds Sprite du corpus sont refusés sous
     * `unsupported_keyword: temporary`, et le token qu'ils créeraient serait **permanent** faute
     * d'un lecteur de la 816. C'est le côté NON sûr — le moteur appliquerait PLUS que la carte —,
     * l'exact opposé du Gold dont la capacité activée n'est pas offerte (⚖️ n°2 de la task-55).
     *
     * <a id="le-nom-et-pas-le-tag"></a>
     * ## Le `tags[0]` du descripteur est le NOM que la 187 écrit, jamais un tag
     *
     * Mesuré, et c'est ce qui décide de la clef d'appariement ({@see TokenIdentity} `#appariement`) :
     * un descripteur de Gold écrit `tags: ['Gold']` là où les deux cartes Gold du corpus n'ont
     * **aucun** tag, et un descripteur de Sprite écrit `tags: ['Sprite']` là où la carte porte le
     * tag **Fae** que la 187.2 lui donne. Le champ porte donc le nom du token, et l'apparier au
     * tag rendrait zéro carte pour le Gold.
     *
     * **Le `domains` du descripteur n'entre pas dans la clef** : il vaut `[]` sur les 100 nœuds et
     * `['colorless']` sur les 14 cartes — le même fait (185.2.b, un token est *domainless*) écrit
     * dans deux vocabulaires, donc jamais un critère.
     *
     * <a id="le-bindingid-nest-pas-enregistre"></a>
     * ## Le `bindingId` du nœud n'entre PAS dans la table des liaisons
     *
     * `push()` ne retient que le `bindingId` d'un **sélecteur de cible** (`#liaisons`), et un
     * `create_token` n'en porte aucun : le sien nomme l'objet qu'il vient de **produire**. Il entre
     * dans la table À PART, par la porte du `create_token` (`#le-token-cite`, task-168), et le pas
     * le dit à l'exécuteur (`CreatedToken::$cited`).
     *
     * @param array<string, mixed> $node
     *
     * @throws EffectNotCompilable
     */
    private function createTokenStep(array $node): EffectStep
    {
        // 185.3.a.2 — une COPIE prend les caractéristiques d'un autre objet, donc rien de ce que la
        // 187 écrit ne la décrit. C'est aussi le seul nœud du corpus dont le descripteur est nul.
        if (($node['copySource'] ?? null) !== null) {
            throw new EffectNotCompilable(EffectCompilationRefusal::UnsupportedNode, 'create_token:copy');
        }

        $token = is_array($node['token'] ?? null) ? $node['token'] : null;

        if ($token === null) {
            throw new EffectNotCompilable(EffectCompilationRefusal::UnsupportedNode, 'create_token:descriptor:none');
        }

        $types = $this->tokenTypes($token);

        // 107.2 — un Battlefield est une ZONE du Board et non un objet posé à une Location, donc le
        // créer demanderait de faire naître la zone elle-même. Trois nœuds du corpus (Baron Pit).
        if (in_array('battlefield', $types, true)) {
            throw new EffectNotCompilable(EffectCompilationRefusal::UnsupportedNode, 'create_token:battlefield');
        }

        // 184.2 — « *only if you control no …* » : une condition d'existence, évaluée au rang de
        // l'instruction (359.3.d). Elle ne porte aujourd'hui que sur les trois nœuds refusés
        // au-dessus, et le contrôle est écrit quand même — sans lui, un `create_token` conditionnel
        // d'un Set à venir créerait son token SANS condition, en silence.
        if (($node['onlyIfAbsent'] ?? null) !== null) {
            throw new EffectNotCompilable(EffectCompilationRefusal::UnsupportedNode, 'create_token:only_if_absent');
        }

        // 184.3 — « *The effect may grant temporary abilities or modifications to the token* ». La
        // task-55 VALIDAIT ces identifiants sans les lire ; ils sont désormais portés jusqu'au
        // geste (`CreatedToken` `#les-mots-clefs-du-token`).
        //
        // **L'acceptation ne bouge pas d'un cas**, et c'est délibéré : `assertIgnorableKeyword()`
        // pose exactement la question qu'un mot-clef IMPRIMÉ doit passer — « quelqu'un
        // l'applique-t-il ? » —, et un token n'a aucune raison d'être plus exigeant qu'une carte.
        // La resserrer à `GrantableKeywords` aurait refusé les sept nœuds `Bird` du corpus, dont le
        // `[Deflect]` est lu par le budget de la 809.1.c et non par la couche Ability.
        //
        // **Seuls ceux qu'une FAMILLE connaît deviennent un accord**, parce que ce sont les seuls
        // qu'un lecteur ira chercher là (`KeywordsResolver::has()`). Les autres restent ce qu'ils
        // étaient : une redondance du descripteur avec ce que la carte token imprime déjà.
        $grantedKeywords = [];
        foreach ($token['grantedKeywordIds'] ?? [] as $granted) {
            $this->assertIgnorableKeyword(['keywordId' => $granted]);

            $keyword = is_string($granted) ? GrantableKeywords::tryFrom($granted) : null;
            if ($keyword !== null) {
                $grantedKeywords[] = $keyword;
            }
        }

        $tags = $token['tags'] ?? null;
        $name = is_array($tags) && is_string($tags[0] ?? null) ? $tags[0] : null;

        if ($name === null) {
            throw new EffectNotCompilable(EffectCompilationRefusal::UnsupportedNode, 'create_token:unnamed');
        }

        // 187.6 (task-181) — la Might que la règle donne au token quand la carte n'en imprime aucune
        // (`RiftboundTokenIdentity` `#la-might-de-la-regle`).
        $might = is_int($token['might'] ?? null)
            ? (int) $token['might']
            : (in_array('unit', $types, true) ? RiftboundTokenIdentity::ruleMightOf($name) : null);
        $cardId = $this->tokens->cardIdFor($name, $types, $might);
        $declared = null;

        // 439.2 — le corpus décrit quatorze tokens et pas un de plus (`RiftboundTokenIdentity`
        // `#lidentite-synthetique`) : pour les cinq familles qu'il n'illustre pas, l'identité se
        // DÉRIVE du nœud et les caractéristiques voyagent avec l'objet créé.
        if ($cardId === null) {
            $cardId = $this->tokens->syntheticIdFor($name, $types, $might);

            if ($cardId === null) {
                // `#ce-que-le-noeud-ne-decrit-pas` — le nœud n'écrit pas ce que la 439.2 promet.
                // Un objet sans classification (150) ou une unité sans Might (142) ne sont pas
                // décrits, et les poser demanderait d'inventer le nombre qui manque.
                throw new EffectNotCompilable(
                    EffectCompilationRefusal::UnsupportedNode,
                    'create_token:' . ($types === [] ? 'undescribed_types:' : 'undescribed_might:') . $name,
                );
            }

            $declared = new DeclaredTokenCharacteristics($types, $might, $this->tokenTags($tags, $name));
        }

        // 359.2.c / 359.2.d — la DESTINATION se lit sur le TYPE, dans l'ordre où le règlement pose
        // la question : « *Non-Unit Gear* » dit `unit` d'abord (la seule carte du corpus qui soit
        // les deux est refusée par son texte, `src/Plugin/Riftbound/.agent/moteur/14-couts-additionnels.md#la-seule-unite-gear`).
        $isUnit = in_array('unit', $types, true);
        $atTheMoveOrigin = $isUnit && self::namesTheMoveOrigin($node['destination'] ?? null);
        [$choosesLocation, $fromSource] = $atTheMoveOrigin ? [false, false] : $this->tokenDestination($node, $isUnit);

        // 184.1 — l'état d'entrée est CELUI QUE L'EFFET ÉCRIT, et le descripteur le porte
        // (`CreatedToken` `#le-descripteur-ecrit-letat`). Mesuré : les 32 nœuds Gold disent
        // `entersReady: false` et 30 d'entre eux viennent d'une carte qui imprime « exhausted » —
        // le dériver du type (359.2.d, un gear entre PRÊT) ferait entrer prête une carte qui dit
        // le contraire, c'est-à-dire PLUS que la carte.
        return new EffectStep(
            ExecutableEffect::CreateObject,
            token: new CreatedToken(
                $cardId,
                entersReady: ($token['entersReady'] ?? null) === true,
                grantedKeywords: $grantedKeywords,
                // 439.2 — `null` quand le corpus décrit l'objet : c'est lui qui répond alors, et
                // deux sources pour une même caractéristique n'auraient aucun arbitre.
                declared: $declared,
                // 359.3.e.14 (task-168) — `#le-token-cite`.
                cited: is_string($node['bindingId'] ?? null),
                atTheMoveOrigin: $atTheMoveOrigin,
            ),
            // 439.2.b.1 — la case est une QUESTION (`#ou-le-token-arrive`), et l'arrêt qui la pose
            // est celui de la 449.1 réemployé : même `stage`, même identifiant, aucun schéma.
            choosesLocation: $choosesLocation,
            // 359.3.f.1 — « *here* » : le pas dit qu'il faudra RELIRE la Location de la source,
            // jamais laquelle ({@see EffectStep} `#la-destination-se-derive`).
            derivesLocationFromSource: $fromSource,
        );
    }

    /**
     * <a id="le-nom-est-peut-etre-un-tag"></a>
     * **150.2 — les TAGS d'un token créé, en `originId` du plateau**, ou un refus nommé.
     *
     * Le champ `tags` du descripteur porte **le nom en tête** (`#le-nom-et-pas-le-tag`) puis les
     * tags réels, et les deux ne se lisent pas pareil :
     *
     * - **le NOM est un tag s'il en est un** : la 187.1 écrit « *with the Recruit tag* » et la
     *   187.2 donne au Sprite le tag `Fae`, donc le nom coïncide parfois et parfois pas. Un nom que
     *   le dictionnaire ne connaît pas n'est **pas** un tag, et c'est un fait (`Gold` 187.5,
     *   `Tentacle`) — jamais un oubli ;
     * - **un tag qui SUIT le nom doit être reconnu**, sinon la carte est refusée par son nom :
     *   le slugifier sans le reconnaître ferait d'une faute de frappe une population **vide**, le
     *   silence exact que {@see TagVocabulary} `#un-tag-inconnu-refuse` interdit. **Zéro occupant
     *   au corpus** — le seul tag suivant un nom est `Bilgewater` (`Up from the Deep`).
     *
     * La traduction passe par {@see TagVocabulary} et par lui seul : un artefact écrit l'étiquette
     * **imprimée** (`Sand Soldier`), le plateau ne connaît que l'`originId` (`sand_soldier`), et
     * comparer l'un à l'autre rendrait « aucune correspondance » sur toutes les cartes — donc
     * `Rumble, Scrapper` ne compterait aucun Mech.
     *
     * @param mixed $tags le champ `tags` du descripteur, le nom en tête
     *
     * @return list<string>
     *
     * @throws EffectNotCompilable
     */
    private function tokenTags(mixed $tags, string $name): array
    {
        $declared = [];

        foreach (is_array($tags) ? $tags : [] as $label) {
            if (!is_string($label)) {
                continue;
            }

            $originId = TagVocabulary::originIdOf($label);

            if ($originId !== null) {
                $declared[] = $originId;

                continue;
            }

            // Le nom en tête n'est pas tenu d'être un tag ; tout ce qui le suit l'est.
            if ($label !== $name) {
                throw new EffectNotCompilable(
                    EffectCompilationRefusal::UnsupportedNode,
                    'create_token:unknown_tag:' . $label,
                );
            }
        }

        return $declared;
    }

    /**
     * Les types de carte d'un descripteur de token, en chaînes.
     *
     * @param array<string, mixed> $token
     *
     * @return list<string>
     */
    private function tokenTypes(array $token): array
    {
        $types = [];

        foreach ($token['cardTypeIds'] ?? [] as $type) {
            if (is_string($type)) {
                $types[] = $type;
            }
        }

        return $types;
    }

    /**
     * <a id="ou-le-token-arrive"></a>
     * **439.2 — OÙ le token arrive**, en DEUX drapeaux, ou un refus qui nomme ce qui manque.
     *
     * ```
     * 439.2.b.   If a zone is not specified by the effect, the Game Object will be created to the
     *            appropriate zone for its type.
     * 439.2.b.1. Permanents will be Created at any location on the Board that they can be played to.
     * 439.2.c.   The zone a Game Object is created to can be specified implicitly by the Game Action
     *            being performed.
     * 359.2.d.   If it is a Non-Unit Gear, it enters the Board Ready at the player's Base.
     * 359.3.f.1. "Here" refers to the Location of the source of the effect.
     * ```
     *
     * **Trois lectures, et le TYPE en départage deux** — c'est la seule subtilité de cette
     * méthode :
     *
     * | Ce que le nœud écrit | Ce que ça veut dire | Ce qui est rendu |
     * |---|---|---|
     * | `destination: null` sur un **Gear** | la 359.2.d **fixe** la Base : rien à demander | `[false, false]` |
     * | `destination: null` sur une **unité** | la 439.2.b.1 en fait un **CHOIX du contrôleur** | `[true, false]` |
     * | `zoneId: base` | la Base du contrôleur, écrite | `[false, false]` |
     * | `zoneId: battlefield` + `location.reference.role: self` | « *play a … token **here*** » — la Location de la SOURCE, relue à l'exécution | `[false, true]` |
     *
     * **La 439.2.c est ce qui autorise la deuxième ligne** : « *specified implicitly by the Game
     * Action being performed* », et elle prend pour exemple le texte même des cartes du corpus —
     * « *Play a 1 [M] Recruit token* ». La liste des cases est donc celle de la 355.2.a, servie par
     * {@see \App\Plugin\Riftbound\Game\Play\PlayDestinations::forToken()}, et **la question est
     * l'arrêt de la 449.1 réemployé** : même `SuspensionStage`, même identifiant, aucun schéma.
     *
     * **La question n'est posée qu'à une UNITÉ**, et c'est ce qui garde
     * `CreateToken::place()` sûr : un Gear non-Unit n'entre qu'à la Base (359.2.d), donc aucune
     * garnison ne peut recevoir autre chose qu'une unité. Un `battlefield` écrit sur un Gear est
     * refusé par son nom plutôt que posé — **zéro occupant au corpus**, les six nœuds « *here* »
     * étant tous des unités.
     *
     * **Ce qui reste refusé porte son nom** : une `location` que la grammaire écrit autrement que
     * `{determiner: self, reference: {role: self}}` (un lieu **nommé**, un lieu **lié** — la
     * famille que `src/Plugin/Riftbound/.agent/moteur/05-destinations-modes-et-retrait.md#la-destination-dun-move` tient déjà dehors), un `zoneId` qui
     * n'est ni la Base ni un Battlefield, et un `owner.role` autre que `controller` (439.2.c).
     *
     * @param array<string, mixed> $node
     *
     * @return array{bool, bool} `[choisit sa Location, la dérive de la source]` — jamais les deux
     *
     * @throws EffectNotCompilable
     */
    private function tokenDestination(array $node, bool $isUnit): array
    {
        $destination = $node['destination'] ?? null;

        if ($destination === null) {
            // 439.2.b.1 contre 359.2.d — la même absence dit deux choses selon le type.
            return [$isUnit, false];
        }

        $zoneId = is_array($destination) && is_string($destination['zoneId'] ?? null)
            ? $destination['zoneId']
            : 'malformed';

        if ($zoneId === 'battlefield') {
            $this->assertTokenIsCreatedHere($destination, $isUnit);

            return [false, true];
        }

        if ($zoneId !== 'base') {
            throw new EffectNotCompilable(
                EffectCompilationRefusal::UnsupportedNode,
                'create_token:destination:' . $zoneId,
            );
        }

        // 439.2.c — « *created under the control of the player who controlled the source* ». Le
        // corpus n'écrit que ce rôle-là ; un autre désignerait un siège que ce pas ne connaît pas.
        $owner = is_array($destination['owner'] ?? null) ? $destination['owner'] : [];
        $role = is_string($owner['role'] ?? null) ? $owner['role'] : 'none';

        if ($role !== 'controller') {
            throw new EffectNotCompilable(
                EffectCompilationRefusal::UnsupportedNode,
                'create_token:destination:base:owner:' . $role,
            );
        }

        return [false, false];
    }

    /**
     * **359.3.f.1 — « *here* » et rien d'autre**, ou un refus qui nomme la forme lue.
     *
     * Les six nœuds `battlefield` du corpus écrivent tous
     * `{determiner: self, filter: {}, reference: {role: self}}` — c'est la forme du Move « *to
     * here* » que `MoveZones` lit déjà, à un champ près. Toute autre écriture désigne un lieu que
     * ce pas ne sait pas résoudre (un lieu nommé, un lieu lié à une cible antérieure), et
     * l'accepter poserait le token à la Location de la source **en le prétendant ailleurs**.
     *
     * @param mixed $destination
     *
     * @throws EffectNotCompilable
     */
    /**
     * `CreatedToken` `#la-ou-le-move-est-parti` — « *play a Sprite THERE* » sous « *When I move FROM a
     * location* » : la grammaire écrit la Location quittée `{role: event_param, eventParam: from}`,
     * sans liaison ni filtre. Toute autre forme garde la lecture de `tokenDestination()`.
     */
    private static function namesTheMoveOrigin(mixed $destination): bool
    {
        $location = is_array($destination) && is_array($destination['location'] ?? null) ? $destination['location'] : [];

        return ($location['reference'] ?? null) === ['role' => self::EVENT_PARAM_ROLE, 'eventParam' => 'from']
            && ($location['bindingId'] ?? null) === null
            && ($location['filter'] ?? []) === []
            && ($location['zone'] ?? null) === null;
    }

    private function assertTokenIsCreatedHere(mixed $destination, bool $isUnit): void
    {
        // 359.2.d — un Gear non-Unit entre à la Base et nulle part ailleurs, donc une garnison ne
        // peut recevoir que des unités (`CreateToken::place()`). Zéro occupant au corpus.
        if (!$isUnit) {
            throw new EffectNotCompilable(
                EffectCompilationRefusal::UnsupportedNode,
                'create_token:destination:battlefield:non_unit',
            );
        }

        $location = is_array($destination) && is_array($destination['location'] ?? null)
            ? $destination['location']
            : [];
        $reference = is_array($location['reference'] ?? null) ? $location['reference'] : [];
        $role = is_string($reference['role'] ?? null) ? $reference['role'] : 'none';

        if ($role !== 'self'
            || ($location['determiner'] ?? null) !== 'self'
            || ($location['bindingId'] ?? null) !== null
            || ($location['zone'] ?? null) !== null
            || ($location['quantity'] ?? null) !== null
            || ($location['filter'] ?? []) !== []
        ) {
            throw new EffectNotCompilable(
                EffectCompilationRefusal::UnsupportedNode,
                'create_token:destination:battlefield:' . $role,
            );
        }
    }

    /**
     * **808.1.d.3** — cette capacité écoute-t-elle un fait dont l'objet a pu quitter sa zone ?
     *
     * Un seul événement répond `true` aujourd'hui (`GameEvent::looksBack()`, la mort), et c'est
     * `predicate()` `#look-back` qui en tire la conséquence. La question est posée à l'ÉVÉNEMENT et
     * non au temps du verbe : c'est lui qui décide si l'objet est encore là quand on lit.
     */
    private function looksBack(TriggerListener $listener): bool
    {
        // Les alternatives comprises (383.2.a) : « *or when a friendly unit dies* » regarde en
        // arrière meme quand la clause de tete ne le fait pas.
        foreach ($listener->allEvents() as $event) {
            if ($event->looksBack()) {
                return true;
            }
        }

        return false;
    }

    /**
     * **355.5 — le pas qui désigne**, et la seule chose qu'il ait à décider est sa cible.
     *
     * Elle passe par le MÊME `requirement()` que celle d'une action, ce qui n'est pas une économie
     * mais le ⚖️ n°1 : la 355.7 fait de la désignation un *Targeting*, donc tout ce qu'un ciblage
     * refuse ici est refusé pour la même raison et sous le même nom — `choose:determiner:up_to`
     * (355.13), `choose:filter:no_type` pour les neuf nœuds qui choisissent un battlefield, un
     * joueur ou un sort, `choose:filter:excludes`, `choose:reference` (359.3.e.14, une désignation
     * qui citerait un pas antérieur ne désignerait rien de neuf).
     *
     * @param array<string, mixed> $node
     * @param array<string, int>   $bindings
     * @param list<EffectStep>     $steps
     *
     * @throws EffectNotCompilable
     */
    private function designationStep(array $node, array $bindings, array $steps): EffectStep
    {
        // 424.3.a — la zone hors Board où la désignation cherche, et à qui elle est
        // (`#la-main-revelee`). `null` partout ailleurs, c'est-à-dire sur le Board (355.9.a.1).
        [$zone, $zoneOwner] = $this->chooseZone($node, $bindings, $steps);

        return new EffectStep(
            effect: new DesignationInstruction(),
            requirement: $this->requirement(
                $node,
                'target',
                'choose',
                zone: $zone,
                zoneOwner: $zoneOwner,
                bindings: $bindings,
                // 355.10.a (task-182) — « *up to 3 cards from opponents' trashes* » : toute carte d'un
                // Trash public est une cible, sans classification (`#la-main-revelee`).
                anyCardInZone: $zone === TargetZone::Trash && $zoneOwner === TargetController::Enemy,
            ),
        );
    }

    /**
     * <a id="regarder-et-prendre"></a>
     * **424.4.a / 436.1 / 383.3.a.3 — « *look at the top N, you may reveal one from among them and
     * draw it, then recycle the rest* », en DEUX pas et sans aucun arrêt de plus.**
     *
     * ```
     * 424.4.a.  … "Reveal 2 cards from the top of your Main Deck. Put one into your hand and
     *           Recycle the other" …
     * 436.1.a.  When more than one card is Predicted, the Predicting player looks at that many
     *           cards and Recycles any number of them before putting the rest back …
     * 383.3.a.3 … Ornn, Blacksmith reads "… look at the top 4 cards of your Main Deck. You may
     *           reveal a gear from among them and draw it. Then recycle the rest." This "you may"
     *           does not appear as the first part of its effect, so the choice is made on
     *           resolution.
     * 413.1.    Drawing a card takes a single card from a zone and adds it to the player's Hand.
     * ```
     *
     * <a id="pourquoi-un-idiome"></a>
     * ## Pourquoi un idiome ENTIER plutôt que quatre nœuds lus un à un
     *
     * Le `predict` de tête n'est pas un `[Predict N]` : personne n'y recycle quoi que ce soit —
     * on **REGARDE** (436.1, « *looks at that many cards* »), et ce qui part au fond est décidé
     * deux phrases plus loin. Le lire seul l'aurait fait s'arrêter sur la question de la 436.1,
     * c'est-à-dire poser au contrôleur une question que la carte ne pose pas. Le seul discriminant
     * est ce que les nœuds SUIVANTS font de sa liaison, donc la reconnaissance porte sur la suite
     * et jamais sur un nœud.
     *
     * **Les huit cartes du corpus sont structurellement identiques**, mesuré : `Ornn` (sfd-058-221,
     * `058a`), `Ivern` (unl-051-219, `051a`), `Rift Herald` (unl-179-219, `179a`),
     * `Double Trouble` (unl-032-219) et `Fate Weaver` (unl-064-219). Un cinquième nœud qui suivrait
     * — le `conditional` d'`Ivern` — reste lu par la boucle ordinaire : ce lecteur consomme un
     * PRÉFIXE, jamais une séquence entière.
     *
     * <a id="deux-pas-et-rien-de-stocke"></a>
     * ## Deux pas, deux arrêts DÉJÀ ÉCRITS, et rien de stocké
     *
     * | Pas | Ce qu'il porte | Ce qui l'arrête |
     * |---|---|---|
     * | 0 | `Reveal`, `amount: N`, `optional`, et le FILTRE dans `amongRequirement` | 383.3.a.3 — `rescost:accept:` / `rescost:decline:`, la question du « you may » |
     * | 1 | `Recycle`, `amount: N` | rien — il achève |
     *
     * Accepter rouvre le MÊME rang sous l'arrêt `Predict` de la 436.1 : les candidates sont les N
     * cartes du dessus **filtrées**, et la réponse révèle (424.1.a.1) puis pioche (413.1). ⚖️ n°2,
     * option A : une source de plus n'est pas un genre de plus, et les deux moments sont écrits.
     *
     * **Rien n'est stocké** (⚖️ n°3, option A) : les N cartes se relisent du dessus du deck à chaque
     * question ({@see \App\Plugin\Riftbound\Service\GameSetup\RiftboundPredictChoice}
     * `#rien-nest-stocke`), et ce que le pas 1 a besoin de savoir — **une** carte est-elle partie —
     * voyage par la table de cibles de la 355.15, que la réponse remplit à son propre rang. Aucun
     * champ de `Boardgame` ne bouge, donc aucun schéma ne monte.
     *
     * **Le FILTRE ne vit PAS dans `requirement`**, et c'est la seule subtilité de forme : ce champ
     * fait d'un pas une cible de l'ÉTAPE 2 du Process of Play (`CompiledEffect::targetRequirements()`),
     * or celle-ci se choisit en pleine résolution — la 355.12 ne s'applique pas, la carte ne
     * « performe une Game Action sur » aucun objet désigné d'avance. D'où `amongRequirement`, lu
     * par le seul énumérateur de la 436.1.
     *
     * **Tout ce qui n'est pas exactement cette forme rend zéro** : la boucle ordinaire reprend, et
     * chaque nœud garde le refus qu'il avait — `optional:reveal` pour l'enveloppe,
     * `recycle.target` pour la queue.
     *
     * @param list<array<string, mixed>> $siblings
     * @param list<EffectStep>           $steps
     *
     * @return int le nombre de nœuds CONSOMMÉS, `0` quand la forme ne correspond pas
     *
     * @throws EffectNotCompilable
     */
    private function lookAndTakeInto(array $siblings, array &$steps): int
    {
        if (count($siblings) < 4 || $steps !== []) {
            // Le geste est celui d'un texte ENTIER : la 424.4.a le décrit du regard au recyclage,
            // donc il ne commence pas au milieu d'une autre séquence.
            return 0;
        }

        [$look, $may, $draw, $recycle] = array_slice($siblings, 0, 4);

        $looked = $this->lookedAtBinding($look);

        if ($looked === null
            || !$this->revealsOneFromAmong($may, $looked)
            || !$this->drawsTheRevealed($draw, $this->revealBinding($may))
            || !$this->recyclesTheRest($recycle, $looked)
        ) {
            return 0;
        }

        $count = $this->predictCount($look, ExecutableEffect::Predict->value);

        $steps[] = new EffectStep(
            ExecutableEffect::Reveal,
            $count,
            optional: true,
            // 355.9 — ce que « *a gear* » ou « *a unit* » admettent parmi les N regardées. Lu par
            // le MÊME `requirement()` que n'importe quelle cible, donc tout ce qu'un ciblage refuse
            // est refusé ici sous le même nom — c'est ainsi que `Fate Weaver` (unl-064-219) reste
            // dehors : elle plafonne un COÛT (`reveal:filter:statComparisons`), et un plafond ne se
            // lit que sur une cible en zone hors Board ({@see TargetCostBound} `#imprime`).
            amongRequirement: $this->requirement(
                is_array($may['effect'] ?? null) ? $may['effect'] : [],
                'target',
                'reveal',
            ),
        );

        $steps[] = new EffectStep(ExecutableEffect::Recycle, $count);

        return 4;
    }

    /**
     * **436.1 — le premier nœud REGARDE, et il rend la liaison qu'il pose**, ou `null`.
     *
     * @param array<string, mixed> $node
     */
    private function lookedAtBinding(array $node): ?string
    {
        if (($node['kind'] ?? null) !== 'action' || ($node['effectId'] ?? null) !== ExecutableEffect::Predict->value) {
            return null;
        }

        $binding = is_array($node['target'] ?? null) ? ($node['target']['bindingId'] ?? null) : null;

        return is_string($binding) ? $binding : null;
    }

    /**
     * **383.3.a.3 / 424.4.a — le second nœud est un « *you may* » qui RÉVÈLE une des cartes
     * regardées.**
     *
     * @param array<string, mixed> $node
     */
    private function revealsOneFromAmong(array $node, string $looked): bool
    {
        $inner = is_array($node['effect'] ?? null) ? $node['effect'] : [];
        $target = is_array($inner['target'] ?? null) ? $inner['target'] : [];

        return ($node['kind'] ?? null) === 'optional'
            && ($inner['effectId'] ?? null) === ExecutableEffect::Reveal->value
            && ($target['determiner'] ?? null) === self::SUPPORTED_DETERMINER
            && $this->referencedBinding($target['fromAmong'] ?? null, 'target_binding') === $looked
            && is_string($target['bindingId'] ?? null);
    }

    /**
     * La liaison que le « *you may reveal* » pose sur la carte révélée.
     *
     * @param array<string, mixed> $node
     */
    private function revealBinding(array $node): ?string
    {
        $binding = is_array($node['effect'] ?? null) ? ($node['effect']['target']['bindingId'] ?? null) : null;

        return is_string($binding) ? $binding : null;
    }

    /**
     * **413.1 — le troisième nœud pioche CETTE carte**, celle que le « you may » vient de révéler.
     *
     * @param array<string, mixed> $node
     */
    private function drawsTheRevealed(array $node, ?string $revealed): bool
    {
        if ($revealed === null || ($node['effectId'] ?? null) !== ExecutableEffect::Draw->value) {
            return false;
        }

        $target = is_array($node['target'] ?? null) ? $node['target'] : [];

        return $this->referencedBinding($target['reference'] ?? null, 'target_binding') === $revealed;
    }

    /**
     * **416 — le quatrième nœud recycle LE RESTE**, c'est-à-dire chacune des cartes regardées.
     *
     * @param array<string, mixed> $node
     */
    private function recyclesTheRest(array $node, string $looked): bool
    {
        if (($node['effectId'] ?? null) !== ExecutableEffect::Recycle->value) {
            return false;
        }

        $target = is_array($node['target'] ?? null) ? $node['target'] : [];

        return ($target['determiner'] ?? null) === self::EACH_DETERMINER
            && $this->referencedBinding($target['fromAmong'] ?? null, 'target_binding') === $looked;
    }

    /**
     * <a id="choisir-dans-un-lot"></a>
     * **424 / 436 / 355.3 — « *Reveal the top N of your Main Deck. You may play one. Then recycle
     * the rest.* »**, un geste du règlement sur TROIS nœuds (task-136, ⚖️ n°1 option A).
     *
     * ```
     * 424.1.     Revealing is the act of presenting a card to all players from a zone that one or
     *            more players do not have access to the information of.
     * 424.1.a.2. Cards remain in the zone they are being Revealed from.
     * 436.1.     … looks at that many cards from the top of their Main Deck …
     * 419.3.     Game effects may result in cards being played as part of their resolution.
     * 124.       … a card changes zones …
     * ```
     *
     * ## Pourquoi un idiome, et pourquoi il compile en UN pas
     *
     * Les trois nœuds ne se lisent pas séparément : le premier ouvre un lot dont la grammaire ne
     * dit rien au moteur (une liaison, pas une zone), le deuxième cite cette liaison sous un
     * `fromAmong` que `PlayEffectShape` et `PlacementShape` refusent tous deux par leur nom
     * (`play:pool_selection`, `place_in_zone:pool_selection`), et le troisième dit « *the rest* »,
     * qui n'a de sens que relativement au lot.
     *
     * **Ils compilent en UN seul pas parce que le « *you may* » de tête les enveloppe tous les
     * trois** : « *You may reveal the top 2 …* » (`Rek'Sai`) et « *you may exhaust me to reveal …* »
     * (`Void Burrower`) mettent une porte devant le geste entier, et une suspension porte UN rang
     * (schéma 1.15) — trois rangs auraient laissé la prise et le recyclage courir après un refus
     * ({@see \App\Plugin\Riftbound\Game\Effect\PoolSelection} `#un-seul-rang`). **Aucun schéma ne
     * monte** : le lot est un préfixe du Main Deck relu à chaque question.
     *
     * ## Ce que chaque nœud décide
     *
     * | Nœud | Ce qu'il donne |
     * |---|---|
     * | le REGARD (`reveal` 424.1, ou `predict` 108.2.a) | la taille du lot, et s'il est PUBLIC — c'est lui qui décide du masquage |
     * | la PRISE (`play` 419.3, ou `place_in_zone` 124) | le geste, ses termes (356.1.b, 356.4.a, 355.2) et si « aucune » est une réponse |
     * | le RESTE (`recycle` 416, ou `draw` 413) | ce que deviennent les cartes non prises |
     * | *(facultatif)* le « *if the played card is a unit, you may play it here* » | la case, 359.3.f.1 (⚖️ n°2) |
     *
     * **Tout ce qui n'est pas exactement cette forme rend zéro** : la boucle ordinaire reprend et
     * chaque nœud garde le refus qu'il avait.
     *
     * @param list<array<string, mixed>> $siblings
     * @param list<EffectStep>           $steps
     * @param array<string, int>         $bindings
     *
     * @param-out list<EffectStep> $steps
     *
     * @return int le nombre de nœuds CONSOMMÉS, `0` quand la forme ne correspond pas
     *
     * @throws EffectNotCompilable
     */
    private function poolSelectionInto(
        array $siblings,
        int $at,
        array &$steps,
        array &$bindings,
        bool $looksBack,
    ): int {
        if (!isset($siblings[$at], $siblings[$at + 1], $siblings[$at + 2])) {
            return 0;
        }

        $look = $this->poolLookAt($siblings[$at]);

        if ($look === null) {
            return 0;
        }

        $take = $this->poolTakeFrom($siblings[$at + 1], $look['binding']);
        $restAt = $at + 2;

        // 427 / 419.1.a (task-158) — « *You may banish a unit from among them … and play it,
        // ignoring its cost. Then recycle the rest.* » (`Baited Hook`) : le banish et le `play` sont
        // DEUX nœuds frères (`#banir-puis-jouer-en-deux-noeuds`), donc le reste est un rang plus loin.
        if ($take === null && isset($siblings[$at + 3])) {
            $take = $this->poolBanishThenPlaySiblings($siblings[$at + 1], $siblings[$at + 2], $look['binding'], $bindings);
            $restAt = $take === null ? $restAt : $at + 3;
        }

        $rest = $this->poolRestOf($siblings[$restAt], $look['binding']);

        if ($take === null || $rest === null) {
            return 0;
        }

        // `PoolSelection` `#le-lot-dun-autre` (task-161) — le deck d'en face n'est lu que si « *their* »
        // désigne exactement la carte prise, et que la prise la BANNIT d'abord : c'est du Bannissement
        // de son propriétaire que le contrôleur la joue (427.1). Toute autre forme garde son refus.
        if ($look['ownerBinding'] !== null
            && ($take['binding'] !== $look['ownerBinding'] || !$take['banishes'])
        ) {
            return 0;
        }

        // 359.3.f.1 — « *If the played card is a unit, you may play it **here*** » (`Rek'Sai`) ne
        // rejoue pas la carte : il dit OÙ elle entre (⚖️ n°2 de la task-136). Le nœud est donc
        // consommé par la case et jamais par un second `play`, qui poserait deux fois une carte
        // partie une fois.
        $here = $take['effectId'] === ExecutableEffect::Play->value
            && isset($siblings[$at + 3])
            && $this->poolPlaysItHere($siblings[$at + 3], $take['binding']);

        $pool = new PoolSelection(
            $look['size'],
            $look['public'],
            $take['optional'],
            $rest,
            $take['types'],
            mightBound: $take['mightBound'] ?? null,
            fromOpponent: $look['ownerBinding'] !== null,
        );
        // 383.3.a.3 — « *YOU MAY reveal the top 2* » (`Rek'Sai`) : la porte de tête est un oui/non
        // SANS coût, donc c'est le drapeau du pas et non une {@see CostGatedInstruction}. Décliner
        // ne montre rien, ne prend rien et ne recycle rien — le geste entier tient sur ce rang.
        $inner = $this->poolStep($take, $pool, $here, $look['optional']);

        $cost = $look['cost'];

        // 383.3.a.3 — la porte de tête, quand la carte en écrit une. Le `then` est construit ICI
        // et non par `branchSteps()`, qui refuse à juste titre un pas qui s'arrête : ici l'arrêt
        // n'est pas NICHÉ, il est le SECOND du même rang — le oui/non, puis laquelle
        // ({@see \App\Plugin\Riftbound\Game\Play\LimitedPlay} `#deux-questions-un-rang`).
        $steps[] = $cost === null
            ? $inner
            : new EffectStep(new CostGatedInstruction($this->optionalCostOf($cost, 'cost_gated:resolution'), [$inner]));

        return ($here ? 4 : 3) + ($restAt - $at - 2);
    }

    /**
     * <a id="chaque-joueur-regarde-puis-joue"></a>
     * **436.1 / 419.3 / 303.2.a — « *Each player looks at the top 5 cards of their Main Deck,
     * chooses one, then recycles the rest. Starting with the next player, each player plays those
     * cards, ignoring Energy costs.* »** (`Promising Future`, task-150, ⚖️ n°1 option A).
     *
     * Quatre nœuds, DEUX pas :
     *
     * | Rang | Ce que le pas fait | Qui |
     * |---|---|---|
     * | k | le lot de la 136, dont la carte désignée est GARDÉE au dessus ({@see PoolSelection} `#garder-pour-plus-tard`) et le reste recyclé | chaque siège sur SON deck, dans l'ordre du tour (303.2.a) |
     * | k+1 | un `play` de la 419.3 lié au rang k, Energy ignorée (356.1.b.1), joué par le propriétaire | chaque siège, en partant du joueur SUIVANT (`EffectStep` `#en-partant-du-suivant`) |
     *
     * **La référence AVANT de la grammaire est lue, et c'est une lecture sans supposition** : le
     * propriétaire de la zone regardée est écrit `target_binding` vers le `choose` qui SUIT, alors
     * que le `source: each_player` du nœud dit déjà « *their* Main Deck ». La forme est vérifiée
     * nœud par nœud — le `choose` lie exactement ce binding et prend `fromAmong` le lot, le
     * recyclage et le `play` sont tous deux `each_player` et visent ce lot et ce choix —, et toute
     * autre forme rend 0 : le lecteur ordinaire la refuse ensuite sous son nom.
     *
     * **Un sort gardé est offert quand il est jouable** ({@see \App\Plugin\Riftbound\Game\Effect\PoolCandidates}
     * `#moins-que-la-carte`, task-175) : chaque siège le joue à son tour par la frame parquée
     * (`PlayCard` `#chaque-siege-joue`).
     *
     * @param list<mixed>      $siblings
     * @param list<EffectStep> $steps
     *
     * @throws EffectNotCompilable
     */
    private function eachPlayerPoolInto(array $siblings, int $at, array &$steps): int
    {
        if (!isset($siblings[$at], $siblings[$at + 1], $siblings[$at + 2], $siblings[$at + 3])) {
            return 0;
        }

        [$look, $choose, $recycle, $play] = array_slice($siblings, $at, 4);

        if (!is_array($look) || !is_array($choose) || !is_array($recycle) || !is_array($play)
            || ($look['kind'] ?? null) !== 'action'
            || ($look['effectId'] ?? null) !== ExecutableEffect::Predict->value
            || ($look['source']['role'] ?? null) !== self::EACH_PLAYER_ROLE
        ) {
            return 0;
        }

        $target = is_array($look['target'] ?? null) ? $look['target'] : [];
        $zone = is_array($target['zone'] ?? null) ? $target['zone'] : [];
        $looked = $target['bindingId'] ?? null;
        $size = $target['quantity']['amount'] ?? null;
        $chooseTarget = is_array($choose['target'] ?? null) ? $choose['target'] : [];
        $chosen = $chooseTarget['bindingId'] ?? null;

        if (!is_string($looked) || !is_string($chosen) || !is_int($size) || $size < 1
            || ($target['determiner'] ?? null) !== 'exactly'
            || ($zone['zoneId'] ?? null) !== ZoneId::MainDeck->value
            || ($zone['position'] ?? null) !== 'top'
            || ($zone['owner']['role'] ?? null) !== self::TARGET_BINDING_ROLE
            || ($zone['owner']['targetBindingId'] ?? null) !== $chosen
            || ($choose['kind'] ?? null) !== 'choose'
            || ($chooseTarget['determiner'] ?? null) !== self::SUPPORTED_DETERMINER
            || $this->referencedBinding($chooseTarget['fromAmong'] ?? null, 'target_binding') !== $looked
            || !$this->recyclesTheRest($recycle, $looked)
            || ($recycle['source']['role'] ?? null) !== self::EACH_PLAYER_ROLE
            || ($play['kind'] ?? null) !== 'action'
            || ($play['effectId'] ?? null) !== ExecutableEffect::Play->value
            || ($play['source']['role'] ?? null) !== self::EACH_PLAYER_ROLE
            || $this->referencedBinding($play['target']['reference'] ?? null, self::TARGET_BINDING_ROLE) !== $chosen
        ) {
            return 0;
        }

        $read = PlayEffectShape::readFromPool($play, false);
        $limited = new LimitedPlay($read->cost, $read->destination, byOwner: true, fromPool: true);
        $rank = count($steps);

        $steps[] = new EffectStep(
            ExecutableEffect::Play,
            play: $limited,
            byEachSeat: true,
            fromPool: new PoolSelection($size, false, false, PoolRest::Recycle, holdsForLater: true),
        );
        $steps[] = new EffectStep(
            ExecutableEffect::Play,
            boundToStep: $rank,
            play: $limited,
            byEachSeat: true,
            startsWithNextPlayer: true,
        );

        return 4;
    }

    /**
     * <a id="a-sa-destination"></a>
     * **446.1 / 355.5 / 355.15 — « *Move an enemy unit. Then choose another enemy unit AT ITS
     * DESTINATION.* »** (`Dragon's Rage`, ogn-258-298, task-154, CardAst 2.163).
     *
     * Les deux objets sont désignés à l'étape 2 (355.5) et la destination du Move en DÉCOULE : un
     * Move sans destination écrite ferait nommer sa case en résolution (449.1), et « *at its
     * destination* » désignerait alors un objet d'un lieu que personne n'a encore nommé. Choisir
     * la seconde unité, c'est choisir ce lieu — celui où elle se trouve —, donc le Move part vers
     * la Location de l'objet du rang suivant ({@see EffectStep} `#la-ou-est-lobjet-designe`) et
     * la seconde exclut la première (« *another* », 355.9.b). Deux nœuds, deux pas ; toute autre
     * forme rend 0 et le `choose` garde son refus nommé.
     *
     * **L'écart est nommé** : une seconde unité DÉJÀ à la Location de la première n'y laisse aucun
     * Move possible (446.1), et la carte réelle ne la désignerait pas (355.16) ; le moteur l'admet,
     * le Move est ignoré (359.3.e.6) et les dégâts sont échangés — moins que la carte, jamais plus.
     *
     * @param list<mixed>        $siblings
     * @param list<EffectStep>   $steps
     * @param array<string, int> $bindings
     *
     * @throws EffectNotCompilable
     */
    private function moveToTheChosenInto(array $siblings, int $at, array &$steps, array &$bindings): int
    {
        if (!isset($siblings[$at], $siblings[$at + 1])) {
            return 0;
        }

        [$move, $choose] = array_slice($siblings, $at, 2);
        $moved = is_array($move) ? ($move['target']['bindingId'] ?? null) : null;
        $chosen = is_array($choose) ? ($choose['target']['bindingId'] ?? null) : null;

        if (!is_array($move) || !is_array($choose) || !is_string($moved) || !is_string($chosen)
            || ($move['kind'] ?? null) !== 'action'
            || ($move['effectId'] ?? null) !== ExecutableEffect::Move->value
            || ($move['toZone'] ?? null) !== null
            || ($choose['kind'] ?? null) !== 'choose'
            || $this->referencedBinding($choose['target']['atDestinationOf'] ?? null, self::TARGET_BINDING_ROLE) !== $moved
        ) {
            return 0;
        }

        $rank = count($steps);
        $withDestination = $move;
        $withDestination['toZone'] = [
            'zoneId' => self::BATTLEFIELD_ZONE,
            'owner' => null,
            'location' => ['bindingId' => null, 'filter' => [], 'reference' => ['role' => self::TARGET_BINDING_ROLE, 'targetBindingId' => $chosen]],
        ];
        // La liaison de la SECONDE unité est inscrite au rang qu'elle occupera, avant que le Move
        // la lise : les deux sont figées à l'annonce (355.15), donc rien n'est lu en avant.
        $bindings[$chosen] = $rank + 1;
        $this->push($steps, $bindings, $this->step($withDestination, $bindings, $steps), $move);

        $designation = $choose;
        unset($designation['target']['atDestinationOf']);
        $this->push($steps, $bindings, $this->designationStep($designation, $bindings, $steps), $designation);

        return 2;
    }

    /**
     * <a id="echanger-deux-places"></a>
     * **420.1 / 383.3.a — « *you may choose a friendly unit. Move me to its location and it to my
     * original location* »** (`Tideturner`, task-155, ⚖️ n°1) : trois nœuds — le `choose`, le Move de
     * la source vers la Location du désigné, le Move du désigné vers `self_before_move` — et UN pas
     * ({@see EffectStep} `#echanger-avec-la-source`), que l'enveloppe marque optionnel comme tout
     * « *you may* » à un pas. La règle elle-même l'écrit en deux Moves : l'exemple de la 383.3.a
     * est ce texte, mot pour mot. Toute autre forme rend `false` et garde le chemin commun.
     *
     * @param list<EffectStep>   $steps
     * @param array<string, int> $bindings
     *
     * @throws EffectNotCompilable
     */
    private function exchangeInto(mixed $inner, array &$steps, array &$bindings): bool
    {
        $nodes = is_array($inner) && ($inner['kind'] ?? null) === 'sequence' ? ($inner['steps'] ?? []) : [];

        if (!is_array($nodes) || count($nodes) !== 3) {
            return false;
        }

        [$choose, $mine, $theirs] = array_values($nodes);
        $chosen = is_array($choose) ? ($choose['target']['bindingId'] ?? null) : null;

        if (!is_string($chosen) || ($choose['kind'] ?? null) !== 'choose'
            || !$this->movesSelfTo($mine, 'target_binding', $chosen)
            || !is_array($theirs) || ($theirs['effectId'] ?? null) !== ExecutableEffect::Move->value
            || $this->referencedBinding($theirs['target']['reference'] ?? null, self::TARGET_BINDING_ROLE) !== $chosen
            || ($theirs['toZone']['location']['reference']['role'] ?? null) !== 'self_before_move'
        ) {
            return false;
        }

        $bindings[$chosen] = count($steps);
        $steps[] = new EffectStep(
            ExecutableEffect::Move,
            requirement: $this->requirement($choose, 'target', ExecutableEffect::Move->value),
            exchangesWithSource: true,
        );

        return true;
    }

    /**
     * <a id="une-de-ses-armes"></a>
     * **818.3 / 434 / 355.13 — « *If it's equipped, you may attach one of its Equipment to me* »**
     * (`Azir, Ascendant`, task-165), ou `null` quand la forme n'y est pas.
     *
     * La condition (818.3 : Equipped ⇔ au moins un Equipment attaché) et la population de l'attache
     * (« *one of ITS Equipment* ») disent la MÊME chose : une unité non équipée n'offre aucune
     * candidate. Le « *you may* » est le « *up to one* » que la grammaire écrit — zéro est une
     * réponse (355.13). Le pas est donc UNE attache vers la source (`attachesChosen`, la polarité de
     * `[Weaponmaster]`, 821.1.c) d'un Equipment attaché à l'objet du rang lié
     * (`TargetRequirement` `#attache-au-designe`). **Écart nommé** : la désignation se fait à
     * l'étape 2 (355.8) et non au moment où le « *you may* » se lit.
     *
     * @param array<string, mixed> $node
     * @param array<string, int>   $bindings
     */
    private function attachOneOfItsEquipment(array $node, array $bindings): ?EffectStep
    {
        $condition = is_array($node['condition'] ?? null) ? $node['condition'] : [];
        $then = is_array($node['then'] ?? null) ? $node['then'] : [];
        $attach = ($then['kind'] ?? null) === 'optional' && is_array($then['effect'] ?? null) ? $then['effect'] : [];
        $target = is_array($attach['target'] ?? null) ? $attach['target'] : [];
        $filter = is_array($target['filter'] ?? null) ? $target['filter'] : [];
        $binding = $this->referencedBinding($condition['of']['reference'] ?? null, self::TARGET_BINDING_ROLE);
        $rank = $binding === null ? null : ($bindings[$binding] ?? null);

        if ($rank === null || ($node['else'] ?? null) !== null
            || ($condition['kind'] ?? null) !== 'named' || ($condition['conditionId'] ?? null) !== 'is_equipped'
            || ($attach['effectId'] ?? null) !== ExecutableEffect::Attach->value
            || (($attach['attachTo']['reference'] ?? [])['role'] ?? null) !== self::SELF_ROLE
            || ($target['determiner'] ?? null) !== 'up_to' || ($target['quantity']['amount'] ?? null) !== 1
            || ($filter['tags'] ?? null) !== ['Equipment']
            || $this->referencedBinding($filter['attachedTo'] ?? null, self::TARGET_BINDING_ROLE) !== $binding
        ) {
            return null;
        }

        return new EffectStep(
            ExecutableEffect::Attach,
            requirement: new TargetRequirement(['gear'], tag: TargetTag::Equipment, maximum: 1, attachedToStep: $rank),
            attachesChosen: true,
        );
    }

    /**
     * **`#echanger-deux-places` à la racine** (task-165, `Azir, Ascendant`) — les trois nœuds de
     * l'échange lus parmi les frères d'une séquence, sans l'enveloppe « *you may* » de `Tideturner` :
     * rend le nombre de nœuds lus (3), ou `0` quand la forme n'y est pas.
     *
     * @param list<mixed>        $siblings
     * @param list<EffectStep>   $steps
     * @param array<string, int> $bindings
     *
     * @throws EffectNotCompilable
     */
    private function exchangeSiblingsInto(array $siblings, int $at, array &$steps, array &$bindings): int
    {
        $three = array_slice($siblings, $at, 3);

        return count($three) === 3 && $this->exchangeInto(['kind' => 'sequence', 'steps' => $three], $steps, $bindings) ? 3 : 0;
    }

    /**
     * « *Move ME to ITS location* » — un `move` de la source vers la Location de l'objet lié.
     *
     * @param mixed $node
     */
    private function movesSelfTo(mixed $node, string $role, string $binding): bool
    {
        return is_array($node)
            && ($node['kind'] ?? null) === 'action'
            && ($node['effectId'] ?? null) === ExecutableEffect::Move->value
            && ($node['target']['reference']['role'] ?? null) === 'self'
            && ($node['toZone']['location']['reference']['role'] ?? null) === $role
            && ($node['toZone']['location']['reference']['targetBindingId'] ?? null) === $binding;
    }

    /**
     * <a id="chaque-joueur-tue"></a>
     * **411.1 / 355.10.e — « *Each player kills one of their units* »** (`Cull the Weak`,
     * `Acceptable Losses`, task-154).
     *
     * Le `source: each_player` dit QUI accomplit, et la cible décrit ce que chacun désigne parmi SES
     * objets — « *their* » est le siège qui choisit, donc le contrôleur de la population est
     * relatif au choisisseur (`TargetController::Friendly`, 740.1.a). Ce n'est pas une cible
     * (355.10.e) : la population part sur `eachSeatDesignates` et aucune question n'est posée à
     * l'étape 2. Une seule forme est lue — un déterminant singulier et une classification seule —,
     * toute autre garde son refus nommé (`kill.source:each_player:*`).
     *
     * @param array<string, mixed> $node
     *
     * @throws EffectNotCompilable
     */
    private function killedByEachSeat(array $node, string $effectId, ?BoardPredicate $controllerExemptWhen = null): EffectStep
    {
        return $this->designatedByEachSeat($node, $effectId, ExecutableEffect::Kill, false, $controllerExemptWhen);
    }

    /**
     * <a id="sauf-le-controleur-qui-a-paye"></a>
     * **411.1 / 356.4.f.1 — « *each player must kill one of their units. If you paid my additional
     * cost, you don't kill a unit this way* »** (`Safety Inspector`, task-185) : deux nœuds, UN pas —
     * le Kill de chaque siège, dont le contrôleur est exempté tant que la décision de l'étape 2 dit
     * qu'il a payé (`EffectStep` `#le-controleur-exempte`, lue sur le fait `card_played` comme toute
     * condition `paid_additional_cost`, {@see AdditionalCostWasPaid}). Toute autre forme rend zéro et
     * garde son chemin.
     *
     * @param list<mixed>      $siblings
     * @param list<EffectStep> $steps
     *
     * @throws EffectNotCompilable
     */
    private function exemptedEachSeatInto(array $siblings, int $at, array &$steps): int
    {
        $action = $siblings[$at] ?? null;
        $conditional = $siblings[$at + 1] ?? null;
        $exemption = is_array($conditional) && is_array($conditional['then'] ?? null) ? $conditional['then'] : [];

        if (!is_array($action) || !is_array($conditional)
            || ($action['kind'] ?? null) !== 'action'
            || ($action['effectId'] ?? null) !== ExecutableEffect::Kill->value
            || ($action['source']['role'] ?? null) !== self::EACH_PLAYER_ROLE
            || ($conditional['kind'] ?? null) !== 'conditional'
            || ($conditional['else'] ?? null) !== null
            || ($conditional['condition']['kind'] ?? null) !== 'named'
            || ($conditional['condition']['conditionId'] ?? null) !== self::PAID_ADDITIONAL_COST
            || ($exemption['kind'] ?? null) !== 'action_exemption'
            || ($exemption['player']['role'] ?? null) !== self::CONTROLLER_ROLE
            || ($exemption['actionEffectId'] ?? null) !== $action['effectId']
        ) {
            return 0;
        }

        $steps[] = $this->killedByEachSeat($action, ExecutableEffect::Kill->value, new AdditionalCostWasPaid());

        return 2;
    }

    /**
     * **411.1 / 355.10.e — le pas que chaque siège désigne en résolution**, tué (`Cull the Weak`,
     * « *one of THEIR units* » : les siens) ou rendu (`Whirlwind`, « *a unit* » : n'importe
     * laquelle, chaque siège pouvant décliner — `EffectStep` `#chaque-siege-peut`).
     *
     * @param array<string, mixed> $node
     *
     * @throws EffectNotCompilable
     */
    private function designatedByEachSeat(
        array $node,
        string $effectId,
        ExecutableEffect $effect,
        bool $may,
        ?BoardPredicate $controllerExemptWhen = null,
    ): EffectStep {
        $target = is_array($node['target'] ?? null) ? $node['target'] : [];
        $filter = is_array($target['filter'] ?? null) ? $target['filter'] : [];
        $types = is_array($filter['cardTypeIds'] ?? null) ? array_values(array_map(strval(...), $filter['cardTypeIds'])) : [];
        // 359.3.f.1 (task-185) — « *one of their units HERE* » (`Atakhan`) : la Location de la source,
        // le prédicat de tout « *here* » postnominal ({@see EachSeatDesignation} `#ici`).
        $here = ($filter['namedConditions'] ?? null) === [self::TARGET_HERE];
        unset($filter['cardTypeIds']);

        if ($here) {
            unset($filter['namedConditions']);
        }

        if ($types === []
            || ($target['determiner'] ?? null) !== self::SUPPORTED_DETERMINER
            || ($target['quantity'] ?? null) !== null
            || ($target['zone'] ?? null) !== null
            || ($target['reference'] ?? null) !== null
            || array_filter($filter, static fn (mixed $value): bool => $value !== null && $value !== []) !== []
        ) {
            throw new EffectNotCompilable(EffectCompilationRefusal::UnsupportedField, $effectId . '.source:each_player:target');
        }

        // 108.7 / 127.1 — un `return` va à la main du PROPRIÉTAIRE de l'objet désigné, et c'est la
        // seule destination que `ReturnToHand` connaisse : `toZone` est consommé quand il le dit.
        $returnsToOwnersHand = $effect === ExecutableEffect::Return
            && ($node['toZone']['zoneId'] ?? null) === 'hand'
            && ($node['toZone']['owner']['role'] ?? null) === self::OWNER_OF_BINDING_ROLE
            && ($node['toZone']['owner']['targetBindingId'] ?? null) === ($target['bindingId'] ?? false);

        foreach ($node as $field => $value) {
            if ($field === 'toZone' && $returnsToOwnersHand) {
                continue;
            }

            if (!in_array($field, ['kind', 'effectId', 'target', 'source', '_unparsedContext'], true) && $value !== null) {
                throw new EffectNotCompilable(EffectCompilationRefusal::UnsupportedField, $effectId . '.' . $field);
            }
        }

        if (($node['_unparsedContext'] ?? []) !== []) {
            throw new EffectNotCompilable(EffectCompilationRefusal::UnparsedContext, $effectId);
        }

        return new EffectStep(
            $effect,
            // « *one of their units* » borne aux siens (`Cull the Weak`) ; « *a unit* » à n'importe
            // laquelle (`Whirlwind`) — le contrôleur relatif au siège qui désigne (740.1.a).
            eachSeatDesignates: new TargetRequirement($types, $may ? null : TargetController::Friendly, atSourceLocation: $here),
            startsWithNextPlayer: $may,
            eachSeatMay: $may,
            // 411.1 (task-185) — « *each opponent* », « *the defender* » (`#les-adversaires-designent`).
            onlyOpponentsDesignate: in_array($node['source']['role'] ?? null, self::OPPONENT_SEAT_ROLES, true),
            controllerExemptWhen: $controllerExemptWhen,
        );
    }

    /**
     * <a id="reveler-jusqua"></a>
     * **431.1.c / 424 / 419.3 / 356.1.b.1 — « *Reveal cards from the top of your Main Deck UNTIL
     * you reveal a unit. Play it, ignoring its cost, and recycle the rest.* »** (`Dazzling Aurora`,
     * task-154).
     *
     * ```
     * 431.1.c.   If an instruction directs a player to look at or reveal cards in excess to the
     *            number of cards in a player's Main Deck, that player looks at or Reveals as many as
     *            possible, but does not Burn Out, then proceeds with the rest of the instruction.
     * 431.1.c.1. If there are insufficient cards among the looked at or revealed cards to perform
     *            subsequent actions …, any further instructions are ignored.
     * ```
     *
     * Trois nœuds — un `repeat` borné par un PRÉDICAT (`until: matches_filter`), le `play` lié à la
     * carte révélée, le recyclage du reste —, et UN pas : le lot de la task-136 dont la taille se lit
     * au deck à l'exécution ({@see PoolSelection} `#jusqua-un-type`) et dont la prise n'est pas une
     * question — la seule carte du lot qui satisfasse le prédicat est la dernière. Toute autre forme
     * rend 0, et le `repeat` garde son refus nommé (`repeat:times:until`).
     *
     * @param list<mixed>      $siblings
     * @param list<EffectStep> $steps
     *
     * @throws EffectNotCompilable
     */
    private function revealUntilInto(array $siblings, int $at, array &$steps): int
    {
        if (!isset($siblings[$at], $siblings[$at + 1], $siblings[$at + 2])) {
            return 0;
        }

        [$repeat, $play, $recycle] = array_slice($siblings, $at, 3);

        if (!is_array($repeat) || !is_array($play) || !is_array($recycle)
            || ($repeat['kind'] ?? null) !== 'repeat'
            || ($repeat['times'] ?? null) !== null
            || !is_array($repeat['until'] ?? null)
            || !is_array($repeat['effect'] ?? null)
        ) {
            return 0;
        }

        $reveal = $repeat['effect'];
        $until = $repeat['until'];
        $target = is_array($reveal['target'] ?? null) ? $reveal['target'] : [];
        $zone = is_array($target['zone'] ?? null) ? $target['zone'] : [];
        $revealed = $target['bindingId'] ?? null;
        $types = $until['filter']['cardTypeIds'] ?? null;
        $untilFilter = is_array($until['filter'] ?? null) ? $until['filter'] : [];
        unset($untilFilter['cardTypeIds']);

        if (!is_string($revealed) || !is_array($types) || $types === []
            || ($reveal['effectId'] ?? null) !== ExecutableEffect::Reveal->value
            || ($target['determiner'] ?? null) !== 'exactly'
            || ($target['quantity']['amount'] ?? null) !== 1
            || ($zone['zoneId'] ?? null) !== ZoneId::MainDeck->value
            || ($zone['position'] ?? null) !== 'top'
            || ($zone['owner']['role'] ?? null) !== self::CONTROLLER_ROLE
            || ($until['kind'] ?? null) !== 'matches_filter'
            || $this->referencedBinding($until['of'] ?? null, 'target_binding') !== $revealed
            || array_filter($untilFilter, static fn (mixed $value): bool => $value !== null && $value !== []) !== []
            || ($play['kind'] ?? null) !== 'action'
            || ($play['effectId'] ?? null) !== ExecutableEffect::Play->value
            || ($play['source'] ?? null) !== null
            || $this->referencedBinding($play['target']['reference'] ?? null, self::TARGET_BINDING_ROLE) !== $revealed
            || !$this->recyclesTheRest($recycle, $revealed)
            || ($recycle['source'] ?? null) !== null
        ) {
            return 0;
        }

        $types = array_values(array_map(strval(...), $types));

        $steps[] = new EffectStep(
            ExecutableEffect::Play,
            play: PlayEffectShape::readFromPool($play, false),
            fromPool: new PoolSelection(1, true, false, PoolRest::Recycle, $types, untilCardTypeIds: $types),
        );

        return 3;
    }

    /**
     * **Le pas qui DÉSIGNE dans le lot**, avec les termes que son geste demande.
     *
     * @param array{effectId: string, node: array<string, mixed>, optional: bool, binding: ?string, banishes: bool, types: list<string>} $take
     *
     * @throws EffectNotCompilable
     */
    private function poolStep(array $take, PoolSelection $pool, bool $here, bool $optional): EffectStep
    {
        if ($take['effectId'] === ExecutableEffect::Play->value) {
            return new EffectStep(
                ExecutableEffect::Play,
                play: PlayEffectShape::readFromPool($take['node'], $here, $take['banishes']),
                optional: $optional,
                fromPool: $pool,
            );
        }

        if ($take['effectId'] === ExecutableEffect::Draw->value) {
            // `#piocher-dans-un-lot` — une carte, désignée à ce rang.
            return new EffectStep(ExecutableEffect::Draw, 1, optional: $optional, fromPool: $pool);
        }

        return new EffectStep(
            ExecutableEffect::PlaceInZone,
            optional: $optional,
            placement: PlacementShape::readFromPool($take['node'], ExecutableEffect::PlaceInZone->value),
            fromPool: $pool,
        );
    }

    /**
     * **424.1 / 436.1 — le premier nœud OUVRE un lot du dessus du Main Deck**, ou `null`.
     *
     * Trois choses en sortent, et la deuxième est celle qui décide du masquage : la taille du lot,
     * s'il a été **révélé** (424.1, « *to all players* ») ou seulement **regardé** (108.2.a), et le
     * coût que la porte de tête demande quand la carte en écrit une.
     *
     * @param array<string, mixed> $node
     *
     * @return array{binding: string, size: int, public: bool, optional: bool, cost: mixed, ownerBinding: string|null}|null
     */
    private function poolLookAt(array $node): ?array
    {
        $cost = null;
        $optional = false;
        $inner = $node;

        if (($node['kind'] ?? null) === 'optional') {
            $optional = true;
            // 383.3.a.3 — « *you may reveal the top 2* » : une porte sans coût.
            $inner = is_array($node['effect'] ?? null) ? $node['effect'] : [];
        } elseif (($node['kind'] ?? null) === 'cost_gated') {
            // 383.3.a.3 — « *you may EXHAUST ME to reveal the top 2* » (`Void Burrower`). Une porte
            // NON optionnelle serait une suite d'instructions (135.2.b) et non une question.
            if (($node['optional'] ?? null) !== true || ($node['else'] ?? null) !== null) {
                return null;
            }

            $cost = $node['cost'] ?? null;
            $inner = is_array($node['then'] ?? null) ? $node['then'] : [];
        }

        if (($inner['kind'] ?? null) !== 'action') {
            return null;
        }

        $effectId = $inner['effectId'] ?? null;

        if ($effectId !== ExecutableEffect::Reveal->value && $effectId !== ExecutableEffect::Predict->value) {
            return null;
        }

        $target = is_array($inner['target'] ?? null) ? $inner['target'] : [];
        $zone = is_array($target['zone'] ?? null) ? $target['zone'] : [];
        $binding = $target['bindingId'] ?? null;
        $amount = $target['quantity']['amount'] ?? null;

        // `PoolSelection` `#le-lot-dun-autre` (task-161) — « *Each opponent reveals the top card of
        // THEIR Main Deck* » : le `source` dit QUI révèle, et « *their* » est écrit par la grammaire
        // vers la prise qui suit (la référence AVANT de `Promising Future`, `#chaque-joueur-regarde-puis-joue`).
        // L'appelant vérifie que cette liaison est bien celle de la prise.
        $fromOpponent = ($inner['source']['role'] ?? null) === 'all_opponents'
            && ($zone['owner']['role'] ?? null) === self::TARGET_BINDING_ROLE
            && is_string($zone['owner']['targetBindingId'] ?? null);

        if (!is_string($binding)
            || !is_int($amount)
            || $amount < 1
            || ($target['determiner'] ?? null) !== 'exactly'
            || ($target['filter']['cardTypeIds'] ?? []) !== []
            || ($zone['zoneId'] ?? null) !== ZoneId::MainDeck->value
            || (($zone['owner']['role'] ?? null) !== self::CONTROLLER_ROLE && !$fromOpponent)
            || ($zone['position'] ?? null) !== 'top'
        ) {
            return null;
        }

        return [
            'binding' => $binding,
            'size' => $amount,
            // 383.3.a.3 — « *you may reveal* » : la porte de tête, sans coût.
            'optional' => $optional,
            // 424.1 contre 108.2.a — c'est ici, et nulle part ailleurs, que se décide qui verra les
            // candidates ({@see \App\Plugin\Riftbound\Game\Effect\PoolSelection} `#le-masquage-suit-le-regard`).
            'public' => $effectId === ExecutableEffect::Reveal->value,
            'cost' => $cost,
            'ownerBinding' => $fromOpponent ? $zone['owner']['targetBindingId'] : null,
        ];
    }

    /**
     * **419.3 / 124 — le deuxième nœud PREND une carte du lot**, ou `null`.
     *
     * Deux gestes, mesurés sur les cinq cartes du corpus : jouer la carte (419.3) ou la mettre en
     * main (124). Le premier la cite par un `fromAmong` vers la liaison du regard ; le second ne
     * cite RIEN — `Stacked Deck` n'a ni `target` ni liaison (task-129) —, et ce qui l'autorise est
     * sa place dans la séquence, juste après le regard et juste avant « *the rest* ».
     *
     * @param array<string, mixed> $node
     *
     * @return array{effectId: string, node: array<string, mixed>, optional: bool, binding: ?string, banishes: bool, types: list<string>}|null
     */
    private function poolTakeFrom(array $node, string $looked): ?array
    {
        if (($node['kind'] ?? null) === 'cost_gated') {
            return $this->poolBanishThenPlay($node, $looked);
        }

        $optional = ($node['kind'] ?? null) === 'optional';
        $inner = $optional && is_array($node['effect'] ?? null) ? $node['effect'] : $node;

        if (($inner['kind'] ?? null) !== 'action') {
            return null;
        }

        $effectId = $inner['effectId'] ?? null;
        $target = is_array($inner['target'] ?? null) ? $inner['target'] : null;

        if ($effectId === ExecutableEffect::Play->value) {
            if ($target === null
                || ($target['determiner'] ?? null) !== 'up_to'
                || ($target['quantity']['amount'] ?? null) !== 1
                || $this->referencedBinding($target['fromAmong'] ?? null, 'target_binding') !== $looked
            ) {
                return null;
            }

            $binding = $target['bindingId'] ?? null;

            return [
                'effectId' => $effectId,
                'node' => $inner,
                'optional' => $optional,
                'binding' => is_string($binding) ? $binding : null,
                'banishes' => false,
                'types' => [],
            ];
        }

        if ($effectId === ExecutableEffect::Draw->value) {
            return $this->poolDrawsOne($inner, $target, $looked, $optional);
        }

        if ($effectId !== ExecutableEffect::PlaceInZone->value) {
            return null;
        }

        // 124 — « *Put 1 into your hand* » : aucune cible, aucune liaison, un montant de UN. Tout
        // autre montant rangerait plusieurs cartes sous un rang qui n'en retient qu'une (355.15).
        if ($target !== null || ($inner['amount']['amount'] ?? null) !== 1) {
            return null;
        }

        return [
            'effectId' => $effectId,
            'node' => $inner,
            'optional' => $optional,
            'binding' => null,
            'banishes' => false,
            'types' => [],
        ];
    }

    /**
     * <a id="piocher-dans-un-lot"></a>
     * **413.1 — « *Look at the top 2 cards of your Main Deck. Draw one and recycle the other* »**
     * (`Called Shot`, task-167) : la PRISE du lot est une pioche, la troisième forme de l'idiome
     * après le jeu (419.3) et la mise en main (124).
     *
     * ```
     * 413.1. Drawing a card takes a single card from a zone and adds it to the player's Hand.
     * ```
     *
     * La 413.1 ne lie pas la pioche au dessus du deck — la 413.1.a n'en fait que le défaut (« *Unless
     * specified otherwise* ») —, donc piocher LA carte désignée dans le lot est une pioche (l'événement
     * `draw` crie), et pas une mise en main. La grammaire écrit « *one* » `up_to 1` ; la prise n'est
     * pas un « you may » (aucune porte), donc l'offre ne porte aucun `keep`
     * (`PlayCard::takeFromPool()`, 355.13 lue à l'envers). Toute autre forme rend `null`.
     *
     * @param array<string, mixed>      $inner
     * @param array<string, mixed>|null $target
     *
     * @return array{effectId: string, node: array<string, mixed>, optional: bool, binding: ?string, banishes: bool, types: list<string>}|null
     */
    private function poolDrawsOne(array $inner, ?array $target, string $looked, bool $optional): ?array
    {
        if ($target === null
            || ($target['determiner'] ?? null) !== 'up_to'
            || ($target['quantity']['amount'] ?? null) !== 1
            || ($target['filter'] ?? []) !== []
            || $this->referencedBinding($target['fromAmong'] ?? null, 'target_binding') !== $looked
        ) {
            return null;
        }

        return [
            'effectId' => ExecutableEffect::Draw->value,
            'node' => $inner,
            'optional' => $optional,
            'binding' => null,
            'banishes' => false,
            'types' => [],
        ];
    }

    /**
     * <a id="banir-puis-jouer-en-deux-noeuds"></a>
     * **427 / 419.1.a / 356.1.b.1 — « *You may banish a unit from among them that has Might up to 1
     * more than the killed unit and play it, ignoring its cost* »** (`Baited Hook`, task-158) : la
     * forme de `poolBanishThenPlay()` écrite en DEUX nœuds frères — un `optional` qui banit depuis
     * le lot, puis un `play` de la carte banie. Le filtre de la prise porte sa classification et,
     * au plus, une borne de Might relative ({@see PoolSelection} `#une-borne-de-might`, lue par
     * {@see MightBoundShape} `#une-marge`) ; tout autre champ rend `null` et les nœuds gardent
     * leur chemin et leurs refus.
     *
     * @param array<string, int> $bindings
     *
     * @return array{effectId: string, node: array<string, mixed>, optional: bool, binding: string, banishes: bool, types: list<string>, mightBound: MightBound|null}|null
     */
    private function poolBanishThenPlaySiblings(mixed $take, mixed $play, string $looked, array $bindings): ?array
    {
        if (!is_array($take) || !is_array($play) || ($take['kind'] ?? null) !== 'optional') {
            return null;
        }

        $banish = is_array($take['effect'] ?? null) ? $take['effect'] : [];
        $target = is_array($banish['target'] ?? null) ? $banish['target'] : [];
        $binding = $target['bindingId'] ?? null;
        $filter = is_array($target['filter'] ?? null) ? $target['filter'] : [];
        $types = is_array($filter['cardTypeIds'] ?? null) ? array_values(array_map(strval(...), $filter['cardTypeIds'])) : [];

        if (($banish['kind'] ?? null) !== 'action'
            || ($banish['effectId'] ?? null) !== ExecutableEffect::Banish->value
            || !is_string($binding)
            || ($target['determiner'] ?? null) !== 'a'
            || $this->referencedBinding($target['fromAmong'] ?? null, 'target_binding') !== $looked
            || array_diff($types, ['unit', 'gear']) !== []
            || ($play['kind'] ?? null) !== 'action'
            || ($play['effectId'] ?? null) !== ExecutableEffect::Play->value
            || $this->referencedBinding($play['target']['reference'] ?? null, 'target_binding') !== $binding
        ) {
            return null;
        }

        foreach ($filter as $field => $value) {
            if (!in_array($field, ['cardTypeIds', 'statComparisons'], true) && $value !== null && $value !== []) {
                return null;
            }
        }

        try {
            $bound = MightBoundShape::read($filter, $bindings);
        } catch (UnreadableMightBound) {
            return null;
        }

        return [
            'effectId' => ExecutableEffect::Play->value,
            'node' => $play,
            'optional' => true,
            'binding' => $binding,
            'banishes' => true,
            'types' => $types,
            'mightBound' => $bound,
        ];
    }

    /**
     * <a id="bannir-puis-jouer-dans-un-lot"></a>
     * **427 / 419.3 — « *You may banish a unit from among them, then play it, reducing its cost by
     * [5]* »** (`Reinforce`, `Void Burrower`, task-145) : la prise du lot est un BANISH suivi d'un
     * PLAY LIÉ, le geste de `#bannir-puis-rejouer` (task-94) posé sur une carte du lot.
     *
     * La grammaire l'écrit en `cost_gated` — le `banish` en coût, le `play` en `then`, liés par la
     * liaison de la prise (`pool_selection_N`) — et c'est ce qui la faisait refuser sous
     * `play:binding:unrecorded` : lue seule, la liaison nichée sous la porte n'avait aucun rang.
     * **Lue dans l'idiome, elle en a un** — le rang du lot, où la carte désignée est figée
     * (`#un-seul-rang`) —, donc la grammaire ne bouge pas.
     *
     * **Ce qui est lu** : la porte optionnelle (« *You may* »), le `banish` qui désigne dans le lot
     * « *a unit* » ou « *one* » (355.9 — le type, s'il y en a un, borne la population), et un `play`
     * qui renvoie à cette liaison. Tout autre forme rend `null` et la carte garde son refus.
     *
     * @param array<string, mixed> $node
     *
     * @return array{effectId: string, node: array<string, mixed>, optional: bool, binding: ?string, banishes: bool, types: list<string>}|null
     */
    private function poolBanishThenPlay(array $node, string $looked): ?array
    {
        $cost = is_array($node['cost'] ?? null) ? $node['cost'] : [];
        $then = is_array($node['then'] ?? null) ? $node['then'] : [];
        $target = is_array($cost['target'] ?? null) ? $cost['target'] : [];
        $binding = $target['bindingId'] ?? null;
        $determiner = $target['determiner'] ?? null;
        $filter = is_array($target['filter'] ?? null) ? $target['filter'] : [];
        $types = is_array($filter['cardTypeIds'] ?? null) ? array_values(array_map(strval(...), $filter['cardTypeIds'])) : [];

        // 355.5 (task-161) — « *CHOOSE one and banish it, then play it* » (`Blind Fury`) n'est pas un
        // « you may » : la même prise, obligatoire. Un « *up to one* » obligatoire ne se lit pas.
        $optional = ($node['optional'] ?? null) === true;

        if (!in_array($node['optional'] ?? null, [true, false], true)
            || (!$optional && $determiner !== 'a')
            || ($node['else'] ?? null) !== null
            || ($cost['kind'] ?? null) !== ExecutableEffect::Banish->value
            || !is_string($binding)
            || $this->referencedBinding($target['fromAmong'] ?? null, 'target_binding') !== $looked
            || !($determiner === 'a' || ($determiner === 'up_to' && ($target['quantity']['amount'] ?? null) === 1))
            || array_diff($types, ['unit', 'gear']) !== []
            || ($then['kind'] ?? null) !== 'action'
            || ($then['effectId'] ?? null) !== ExecutableEffect::Play->value
            || $this->referencedBinding($then['target']['reference'] ?? null, 'target_binding') !== $binding
        ) {
            return null;
        }

        // 355.9 — le filtre de la prise ne porte QUE sa classification : un tag, un état ou un coût
        // en plus seraient une population que `PoolCandidates` ne lit pas.
        foreach ($filter as $field => $value) {
            if ($field !== 'cardTypeIds' && $value !== null && $value !== []) {
                return null;
            }
        }

        return [
            'effectId' => ExecutableEffect::Play->value,
            'node' => $then,
            'optional' => $optional,
            'binding' => $binding,
            'banishes' => true,
            'types' => $types,
        ];
    }

    /**
     * **416 / 413 — le troisième nœud dit ce que deviennent les cartes NON prises**, ou `null`.
     *
     * @param array<string, mixed> $node
     */
    private function poolRestOf(array $node, string $looked): ?PoolRest
    {
        if (($node['kind'] ?? null) !== 'action') {
            return null;
        }

        $target = is_array($node['target'] ?? null) ? $node['target'] : [];

        if (($target['determiner'] ?? null) !== self::EACH_DETERMINER
            || $this->referencedBinding($target['fromAmong'] ?? null, 'target_binding') !== $looked
        ) {
            return null;
        }

        return match ($node['effectId'] ?? null) {
            ExecutableEffect::Recycle->value => PoolRest::Recycle,
            ExecutableEffect::Draw->value => PoolRest::Draw,
            default => null,
        };
    }

    /**
     * **359.3.f.1 — « *If the played card is a unit, you may play it here* »**, la case que la
     * clause de queue dérive de la SOURCE (`Rek'Sai`, ⚖️ n°2 de la task-136).
     *
     * **Ce n'est pas un second acte de jeu** : la carte a été jouée au nœud précédent, et la
     * rejouer poserait deux fois un objet parti une fois. La condition « *is a unit* » est
     * **vérifiée** ici plutôt que portée jusqu'à l'exécution, parce qu'elle est vraie par la 359.2.d
     * — seule une unité choisit une Location, un Gear non-Unit entrant à la Base quoi qu'il arrive
     * ({@see \App\Plugin\Riftbound\Game\Play\PlayDestinations} `#pour-un-token`). La lire quand même
     * est ce qui garde le refus honnête : une autre condition rend zéro, et la carte reste dehors.
     *
     * @param array<string, mixed> $node
     */
    private function poolPlaysItHere(array $node, ?string $taken): bool
    {
        if ($taken === null || ($node['kind'] ?? null) !== 'conditional' || ($node['else'] ?? null) !== null) {
            return false;
        }

        $condition = is_array($node['condition'] ?? null) ? $node['condition'] : [];

        if (($condition['kind'] ?? null) !== 'matches_filter'
            || $this->referencedBinding($condition['of'] ?? null, 'target_binding') !== $taken
            || ($condition['filter']['cardTypeIds'] ?? null) !== ['unit']
        ) {
            return false;
        }

        $then = is_array($node['then'] ?? null) ? $node['then'] : [];
        $inner = ($then['kind'] ?? null) === 'optional' && is_array($then['effect'] ?? null)
            ? $then['effect']
            : $then;

        if (($inner['effectId'] ?? null) !== ExecutableEffect::Play->value
            || $this->referencedBinding($inner['target']['reference'] ?? null, 'target_binding') !== $taken
        ) {
            return false;
        }

        $to = is_array($inner['toZone'] ?? null) ? $inner['toZone'] : [];

        return ($to['zoneId'] ?? null) === self::BATTLEFIELD_ZONE
            && ($to['location']['reference']['role'] ?? null) === 'self';
    }

    /**
     * <a id="la-main-revelee"></a>
     * **424.3.a — la MAIN d'un autre siège, ouverte par la révélation qui précède.**
     *
     * ```
     * 424.3.a. … "Choose an opponent and reveal your hand. That player picks a card in your
     *          hand…" When instructed to reveal their hand, that player reveals the cards
     *          currently in their hand.
     * 108.7.   A player's hand is Private Information.
     * ```
     *
     * **Une main d'en face n'est désignable que parce qu'un pas ANTÉRIEUR l'a révélée**, et c'est
     * la seule chose que ce lecteur vérifie qui ne soit pas une forme : le `targetBindingId` doit
     * nommer un pas qui a désigné un **joueur** (355.9.a, schéma 2.160). Sans lui, la clause
     * demanderait de choisir dans une zone que la 108.7 garde fermée.
     *
     * <a id="le-role-plutot-que-le-rang"></a>
     * ## Le rôle voyage, jamais le rang — et l'écart avec `actorStep` est assumé
     *
     * {@see EffectStep::$actorStep} porte le RANG du pas qui a désigné le joueur, parce qu'il se lit
     * à l'**exécution**, où la table de cibles (355.15) est là. Celui-ci se lit à l'**étape 2** du
     * Process of Play, où `RiftboundTargetView::legalFor()` ne reçoit aucune table — la lui faire
     * traverser demanderait un paramètre de plus à ses vingt-deux appelants pour une seule carte.
     *
     * **Le rôle rend le MÊME siège, et c'est une propriété du Duel** : la désignation liée porte
     * `playerRole: opponent` (740.2.a), et la 485 n'en met qu'un en face — donc « le joueur
     * désigné » et « l'adversaire » sont le même nombre, ce qu'un test tient. Un Mode à plus de deux
     * sièges rendrait les deux lectures distinctes, et c'est ce jour-là qu'il faudra le rang.
     *
     * **Tout le reste est refusé PAR SON NOM** : une autre zone (`choose:zone:{id}`), un autre
     * propriétaire (`choose:zone:owner:{role}` — `chosen_opponent` de `Bone Skewer` y tombe, la
     * grammaire y écrivant un rôle et non une liaison), une liaison qui ne nomme pas un joueur.
     *
     * @param array<string, mixed> $node
     * @param array<string, int>   $bindings
     * @param list<EffectStep>     $steps
     *
     * @return array{0: TargetZone|null, 1: TargetController|null}
     *
     * @throws EffectNotCompilable
     */
    private function chooseZone(array $node, array $bindings, array $steps): array
    {
        $target = is_array($node['target'] ?? null) ? $node['target'] : [];
        $zone = $target['zone'] ?? null;

        if (!is_array($zone)) {
            return [null, null];
        }

        $zoneId = is_string($zone['zoneId'] ?? null) ? $zone['zoneId'] : 'malformed';

        // 355.9.a / 419.3 (task-166) — « *a Mech from YOUR trash* », désigné pour être joué
        // (`#la-seconde-designation`) : son propre Trash, zone publique (108.6), et rien d'autre.
        if ($zoneId === ZoneId::Trash->value
            && (is_array($zone['owner'] ?? null) ? ($zone['owner']['role'] ?? null) : null) === self::CONTROLLER_ROLE
        ) {
            return [TargetZone::Trash, null];
        }

        // 355.10.a / 108.6 (task-182) — « *cards from OPPONENTS' trashes* » (`Disposal Order`) : le
        // Trash d'en face, zone publique, donc ses cartes sont des cibles. En Duel, « *opponents* »
        // est un seul siège (483.2.a), et le Trash est celui du camp ennemi (740.1.a).
        if ($zoneId === ZoneId::Trash->value
            && (is_array($zone['owner'] ?? null) ? ($zone['owner']['role'] ?? null) : null) === 'all_opponents'
        ) {
            return [TargetZone::Trash, TargetController::Enemy];
        }

        if ($zoneId !== ZoneId::Hand->value) {
            // 355.9.a — une zone que ce lecteur ne connaît pas. `targetLocationBound()` lit la
            // sienne, donc un `battlefield` continue de passer par là et n'arrive jamais ici — une
            // `base` non plus depuis la task-157 (198.1, `#la-zone-comme-perimetre`).
            if ($zoneId === self::BATTLEFIELD_ZONE || $zoneId === 'base') {
                return [null, null];
            }

            throw new EffectNotCompilable(EffectCompilationRefusal::TargetingEffect, 'choose:zone:' . $zoneId);
        }

        $owner = is_array($zone['owner'] ?? null) ? $zone['owner'] : [];
        $role = is_string($owner['role'] ?? null) ? $owner['role'] : 'malformed';

        if ($role === self::CONTROLLER_ROLE) {
            // 419.1.a — sa propre main : la lecture que la 88 avait déjà écrite pour un `play`.
            return [TargetZone::Hand, null];
        }

        $binding = $this->referencedBinding($owner, 'target_binding');
        $rank = $binding === null ? null : ($bindings[$binding] ?? null);

        // Une liaison connue dont le pas est HORS de cette liste : un `then` de porte de coût
        // (383.3.a) compile ses pas dans une liste à lui, donc le rang n'y désigne rien. Refusé par
        // son nom, jamais lu en silence.
        $designation = $rank === null ? null : ($steps[$rank] ?? null);

        if ($designation === null || !($designation->requirement?->isPlayer() ?? false)) {
            throw new EffectNotCompilable(
                EffectCompilationRefusal::TargetingEffect,
                'choose:zone:owner:' . $role,
            );
        }

        // 740.2.a — le joueur désigné EST l'adversaire en Duel (`#le-role-plutot-que-le-rang`), et
        // le compilateur le VÉRIFIE plutôt que de le supposer : une désignation de rôle `any_player`
        // pourrait rendre le contrôleur lui-même, dont la main n'a pas été révélée.
        if ($designation->requirement->playerRole !== TargetPlayerRole::Opponent) {
            throw new EffectNotCompilable(
                EffectCompilationRefusal::TargetingEffect,
                'choose:zone:owner:player_role',
            );
        }

        return [TargetZone::Hand, TargetController::Enemy];
    }

    /**
     * Pousse le pas, et retient le `bindingId` que sa cible portait (`#liaisons`).
     *
     * Les deux champs consultés sont ceux qui peuvent porter une cible de la 355.8 — `target`
     * partout, `attachTo` pour le seul `attach` (`ExecutableEffect` `#deux-selecteurs`). Un nœud qui
     * n'en porte aucun n'ajoute rien à la table, ce qui est le cas de l'écrasante majorité.
     *
     * @param list<EffectStep>     $steps
     * @param array<string,int>    $bindings
     * @param array<string, mixed> $node
     */
    private function push(array &$steps, array &$bindings, EffectStep $step, array $node): void
    {
        $rank = count($steps);
        $steps[] = $step;

        // 359.3.e.14 (task-183) — la Location d'ORIGINE qu'un Move nomme (« *from a battlefield* »
        // lié, `#le-lieu-du-rang-lie`) se lit au rang du Move.
        $origin = $node['fromZone']['location']['bindingId'] ?? null;

        if (is_string($origin) && ($node['effectId'] ?? null) === ExecutableEffect::Move->value) {
            $bindings[$origin] = $rank;
        }

        foreach (['target', 'attachTo'] as $field) {
            $selector = $node[$field] ?? null;
            $bindingId = is_array($selector) && is_string($selector['bindingId'] ?? null)
                ? $selector['bindingId']
                : null;

            if ($bindingId !== null) {
                $bindings[$bindingId] = $rank;
            }
        }
    }

    /**
     * <a id="fusionner"></a>
     * **359.3.e / 359.3.f.4 — « *Deal 2. If it's attacking, deal 4 instead.* » est UN pas**, dont
     * le nombre se lit à l'exécution.
     *
     * ```
     * 359.3.f.4. Information referenced by an instruction is checked on execution of the
     *            referencing instruction.
     * ```
     *
     * La grammaire écrit deux nœuds — l'instruction, puis un `conditional` à `replacesPrevious`
     * qui la redit avec un autre nombre —, et les compiler en deux rangs appliquerait les DEUX.
     * Cette méthode remplace donc le pas déjà poussé par lui-même, son montant imprimé devenu
     * l'`ifFalse` d'un {@see DerivedAmount} conditionnel ({@see DerivedAmount}
     * `#le-instead-nest-pas-un-replacement`).
     *
     * **Ce n'est PAS le Replacement de la 370** (« *would … instead* »), qui intercepte un
     * ÉVÉNEMENT avant qu'il ait lieu et n'a aucun producteur ici.
     *
     * <a id="tout-doit-coincider"></a>
     * ## La branche doit REDIRE le pas, et rien d'autre
     *
     * Ce qui est vérifié n'est pas « la branche ressemble », c'est « la branche est le **même**
     * pas à un nombre près » : même instruction, mêmes champs, et une cible qui **cite** celle du
     * pas d'avant par sa liaison (359.3.e.14) plutôt que d'en demander une neuve. Le moindre écart
     * est refusé **par son nom** — une branche qui ferait autre chose n'est pas un montant, c'est
     * une instruction que ce moteur n'exécuterait qu'à moitié.
     *
     * @param array<string, mixed> $node
     * @param list<EffectStep>     $steps
     * @param array<string, int>   $bindings
     *
     * @param-out list<EffectStep> $steps
     *
     * @throws EffectNotCompilable
     */
    private function replaceAmountOfPrevious(array $node, array &$steps, array $bindings, bool $looksBack): void
    {
        $rank = count($steps) - 1;

        if ($rank < 0) {
            // 359.3.e — un « *instead* » sans instruction devant ne remplace rien.
            throw $this->replacementRefusal('no_previous');
        }

        $previous = $steps[$rank];

        // 429.1 / 429.2 — un `[Add]` ne traverse pas la Chain, et sa capacité est recomposée
        // ailleurs à partir d'un montant ENTIER lu sur l'artefact
        // ({@see RiftboundActivatedAdds}, {@see \App\Plugin\Riftbound\Game\Action\AddAbility}) :
        // une recette n'y a nulle part où vivre, et compiler celle-ci ferait diverger le montant
        // que l'offre annonce de celui que la résolution crédite. Refusé par son nom, ce qui le
        // garde compté (`Platewyrm Egg`, ven-075-166).
        if ($previous->effect === ExecutableEffect::AddResource) {
            throw new EffectNotCompilable(
                EffectCompilationRefusal::UnsupportedEffect,
                'add_resource:conditional',
            );
        }

        if (($node['else'] ?? null) !== null) {
            // 359.3.e — un `else` décrirait un TROISIÈME nombre, que la forme ne porte pas.
            throw $this->replacementRefusal('else');
        }

        [$predicate, $subjectStep, $readsSource] = $this->replacementCondition($node, $bindings, $looksBack);

        // <a id="le-nombre-seul"></a>
        // 359.3.f.4 (task-157) — « *If I'm [Empowered], deal 2 instead* » (`Akali, Deadly Weapon`) :
        // la branche ne redit QUE le nombre, sans cible ni rien d'autre — l'ellipse est ce que
        // « *instead* » veut dire. Elle est donc le pas d'avant à ce nombre près, par construction,
        // et la compiler seule demanderait une cible que la carte ne nomme pas une seconde fois.
        $restated = $this->restatedAmount($node['then'] ?? null, $previous);

        if ($restated !== null) {
            $then = $previous->withResolvedAmount($restated);
        } else {
            $branch = [];
            $branchBindings = $bindings;
            $this->flattenInto($node['then'] ?? null, $branch, $branchBindings, $looksBack);

            if (count($branch) !== 1) {
                // Une suite d'instructions n'est pas un nombre de rechange (`#tout-doit-coincider`).
                throw $this->replacementRefusal('then:sequence');
            }

            $then = $branch[0];

            // L'ordre des deux contrôles dit ce que la ligne du backlog NOMME : une branche qui
            // fait autre chose est un travail (« exécuter cette instruction-là »), une branche
            // identique sans nombre en est un autre (« il n'y a rien à remplacer »). Vérifier le
            // nombre d'abord aurait rangé `Existential Dread` — « *Stun a unit. If it's stunned,
            // RETURN it instead* » — sous « pas de montant », ce qui est vrai et ne dit rien.
            $this->assertReplacesTheSameStep($previous, $then, $rank);
        }

        if ($previous->amount === null || $then->amount === null) {
            // 359.3.f.4 — les deux nombres doivent être IMPRIMÉS : un montant lui-même dérivé
            // demanderait une recette dans une recette, et un pas sans nombre n'en a aucun à
            // remplacer.
            throw $this->replacementRefusal('amount');
        }

        $fused = $previous->withConditionalAmount(DerivedAmount::ofCondition(
            $predicate,
            // Le nombre d'APRÈS le « *instead* » est celui qu'on applique quand la condition tient.
            ifTrue: $then->amount,
            ifFalse: $previous->amount,
            subjectStep: $subjectStep,
            readsSource: $readsSource,
        ));

        // Le pas est remplacé EN PLACE — le rang ne bouge pas (`#fusionner`) —, et la liste est
        // reconstruite parce que c'en est une : `$steps` est indexé par le RANG, que trois tables du
        // moteur clefent ({@see \App\Plugin\Riftbound\Game\Effect\CompiledEffect} `#par-rang`).
        $steps = array_values(array_replace($steps, [$rank => $fused]));
    }

    /**
     * <a id="une-instruction-gardee"></a>
     * **824.1.c (task-180, ⚖️ n°1 en A) — les pas qu'un `[Level N]` ajoute à un SORT, gardés par
     * son seuil** ({@see LevelAbility} `#un-sort-lit-son-niveau`).
     *
     * Le `[Text]` s'aplatit comme n'importe quelle instruction, avec la MÊME table de liaisons — il
     * est un pas de l'effet et non une branche, donc sa cible a un rang à elle (355.15) — et chaque
     * pas produit porte le seuil (`EffectStep` `#garde-par-un-seuil`). Un refus garde sa famille et
     * gagne le préfixe `level:`, pour qu'un chantier de niveau se lise comme tel.
     *
     * @param array<string, mixed> $node
     * @param list<EffectStep>     $steps
     * @param array<string, int>   $bindings
     *
     * @param-out list<EffectStep> $steps
     *
     * @throws EffectNotCompilable
     */
    private function levelGatedInto(array $node, array &$steps, array &$bindings, bool $looksBack): void
    {
        $gate = XpConditionShape::predicateFor($node['condition'] ?? null, LevelAbility::PREFIX . 'condition:');
        $before = count($steps);

        try {
            $this->flattenInto($node['then'] ?? null, $steps, $bindings, $looksBack);
        } catch (EffectNotCompilable $refusal) {
            throw new EffectNotCompilable($refusal->refusal, 'level:' . $refusal->detail);
        }

        foreach ($steps as $rank => $step) {
            if ($rank >= $before) {
                $steps[$rank] = $step->withActiveWhile($gate);
            }
        }
    }

    /**
     * **`#le-nombre-seul` — le nombre IMPRIMÉ d'une branche qui ne redit que lui**, ou `null`.
     *
     * Une action du MÊME effet, un montant constant, et aucun autre champ posé — ni cible, ni
     * source, ni zone : tout écart rend `null`, et la branche retombe sur la comparaison complète
     * (`#tout-doit-coincider`), qui la refuse par son nom.
     */
    private function restatedAmount(mixed $then, EffectStep $previous): ?int
    {
        if (!is_array($then) || ($then['kind'] ?? null) !== 'action'
            || !$previous->effect instanceof ExecutableEffect
            || ($then['effectId'] ?? null) !== $previous->effect->value
            || !is_array($then['amount'] ?? null) || ($then['amount']['kind'] ?? null) !== 'constant'
            || !is_int($then['amount']['amount'] ?? null)
        ) {
            return null;
        }

        foreach ($then as $field => $value) {
            if (!in_array($field, ['kind', 'effectId', 'amount', '_unparsedContext'], true) && $value !== null && $value !== []) {
                return null;
            }
        }

        return $then['amount']['amount'];
    }

    /**
     * La condition d'un « *… instead* », avec le SUJET dont elle parle — ou un refus qui la nomme.
     *
     * Deux grammaires, un seul appelant : le `named` (`is_empowered`, `is_attacker`,
     * `is_beginning_phase`) est lu par {@see ConditionalAmountShape}, qui rend le sujet avec le
     * prédicat ; l'`existence` réemploie {@see existencePredicate()} tel quel — « *if you control
     * 7 or more runes* » est le compte de la task-84, et une seconde lecture en aurait fait deux
     * réponses à tenir d'accord (`#jamais-deux-listes`).
     *
     * **Aucune autre forme n'entre**, et c'est délibéré : les prédicats que {@see predicate()}
     * sait rendre par ailleurs interrogent la SOURCE sans que ce chemin sache la leur passer, donc
     * les accepter les rendrait silencieusement faux. Ils sont refusés par le nom de leur `kind`.
     *
     * @param array<string, mixed> $node
     * @param array<string, int>   $bindings
     *
     * @return array{BoardPredicate, int|null, bool}
     *
     * @throws EffectNotCompilable
     */
    private function replacementCondition(array $node, array $bindings, bool $looksBack): array
    {
        $condition = is_array($node['condition'] ?? null) ? $node['condition'] : [];

        // 824.1.c (task-180) — le seuil d'un `[Level N]` qui REMPLACE le nombre d'une instruction de
        // sort (« *[Level 6][>] Give it +3 [M] this turn instead* », {@see LevelAbility}
        // `#un-sort-lit-son-niveau`) : une ressource du JOUEUR, sans sujet et sans source — lue à
        // l'exécution du pas (⚖️ n°1 de la task-180, option A), et aussi vraie après une mort.
        if (XpConditionShape::isXpCondition($condition)) {
            return [XpConditionShape::predicateFor($condition, 'conditional:replaces_previous:xp:'), null, false];
        }

        if (ConditionalAmountShape::reads($condition)) {
            try {
                return $this->assertReadableNow(ConditionalAmountShape::read($condition, $bindings), $looksBack);
            } catch (UnreadableExistence $refusal) {
                throw $this->replacementRefusal($refusal->detail);
            }
        }

        if (($condition['kind'] ?? null) === 'existence') {
            try {
                [$predicate, $subject] = $this->existencePredicate($condition, $bindings);
            } catch (EffectNotCompilable $refusal) {
                // Le détail que `existencePredicate()` rend est déjà préfixé `conditional:` ; il
                // est re-préfixé ici pour que la ligne du backlog dise la FAMILLE qui l'a demandé.
                throw new EffectNotCompilable(
                    $refusal->refusal,
                    'conditional:replaces_previous:' . preg_replace('/^conditional:/', '', $refusal->detail),
                );
            }

            return $this->assertReadableNow([$predicate, $subject, false], $looksBack);
        }

        throw $this->replacementRefusal(
            is_string($condition['kind'] ?? null) ? $condition['kind'] : 'malformed',
        );
    }

    /**
     * <a id="look-back-porte-sur-un-objet"></a>
     * **359.3.e.13 / 808.1.d.3 — un *look-back* refuse une question posée à un OBJET, pas toute
     * question.**
     *
     * ```
     * 808.1.d.3. (un Deathknell part après que l'objet a quitté le Board)
     * 124.1.     (le changement de zone efface ce que l'objet portait)
     * ```
     *
     * La condition d'un Deathknell ne peut pas interroger sa source ni une cible : la 124.1 a
     * effacé les états, et `predicate()` refuse donc la famille entière (`#look-back`). Mais
     * `LeBlanc, Fragmented` (unl-172-219) écrit « *If it's **your Beginning Phase**, draw 2
     * instead* » — une question posée au TOUR (304), que rien n'a effacé et que la 359.3.f.4 fait
     * justement lire à l'exécution.
     *
     * Ce qui décide n'est donc pas le contexte mais le **sujet** : une condition qui n'en nomme
     * aucun est aussi vraie après la mort qu'avant, une condition qui en nomme un est refusée par
     * son nom. C'est `#grain-action` posé sur une condition — refuser la plus petite chose qui
     * mentirait.
     *
     * @param array{BoardPredicate, int|null, bool} $read
     *
     * @return array{BoardPredicate, int|null, bool}
     *
     * @throws EffectNotCompilable
     */
    private function assertReadableNow(array $read, bool $looksBack): array
    {
        [$predicate, $subjectStep, $readsSource] = $read;

        if ($looksBack && ($subjectStep !== null || $readsSource)) {
            throw $this->replacementRefusal('look_back:' . $predicate->label());
        }

        return $read;
    }

    /**
     * `#tout-doit-coincider` — la branche redit-elle le pas d'avant à un nombre près ?
     *
     * Deux vérifications, et la seconde est celle qui compte : **la cible**. Le pas d'avant la
     * DÉSIGNE (355.8), la branche la CITE par sa liaison (359.3.e.14) — une branche qui en
     * demanderait une neuve ferait choisir deux fois ce que la carte fait choisir une fois, et la
     * table de la 355.15 n'a qu'une entrée à ce rang.
     *
     * @throws EffectNotCompilable
     */
    private function assertReplacesTheSameStep(EffectStep $previous, EffectStep $then, int $rank): void
    {
        if ($this->replacementSignature($previous) != $this->replacementSignature($then)) {
            throw $this->replacementRefusal('then:differs');
        }

        if (self::namesAnObject($previous)) {
            $citesIt = $then->boundToStep === $rank
                && $then->requirement === null
                && $then->targetInstanceId === null
                && $then->eachRequirement === null
                && !$then->onSource;

            if (!$citesIt) {
                throw $this->replacementRefusal('then:target');
            }

            return;
        }

        if (self::namesAnObject($then)) {
            throw $this->replacementRefusal('then:target');
        }
    }

    /** Les cinq façons dont un pas porte l'objet sur lequel il agit ({@see EffectStep} `#deux-cibles`). */
    private static function namesAnObject(EffectStep $step): bool
    {
        return $step->targetInstanceId !== null
            || $step->requirement !== null
            || $step->boundToStep !== null
            || $step->eachRequirement !== null
            || $step->onSource;
    }

    /**
     * Tout ce qu'une branche doit redire À L'IDENTIQUE — c'est-à-dire tout sauf le nombre et
     * l'objet, que `assertReplacesTheSameStep()` compare à part.
     *
     * @return array<string, mixed>
     */
    private function replacementSignature(EffectStep $step): array
    {
        return [
            'effect' => $step->effect,
            'resource' => $step->resource,
            'domain' => $step->domain,
            'token' => $step->token,
            'attachesChosen' => $step->attachesChosen,
            'choosesLocation' => $step->choosesLocation,
            'optional' => $step->optional,
            'derivesLocationFromSource' => $step->derivesLocationFromSource,
            'play' => $step->play,
            'actorStep' => $step->actorStep,
            'amongRequirement' => $step->amongRequirement,
            'entersExhausted' => $step->entersExhausted,
            'ownerOfStep' => $step->ownerOfStep,
            'byEachSeat' => $step->byEachSeat,
            'startsWithNextPlayer' => $step->startsWithNextPlayer,
        ];
    }

    /** Le refus de cette famille, sous un nom qui dit le travail (`#fusionner`). */
    private function replacementRefusal(string $detail): EffectNotCompilable
    {
        return new EffectNotCompilable(
            EffectCompilationRefusal::UnsupportedNode,
            'conditional:replaces_previous:' . $detail,
        );
    }

    /**
     * **Un nœud `conditional` → un pas qui choisit** (359.3.d, 740), ou un refus qui nomme la
     * CONDITION qui a bloqué.
     *
     * <a id="conditional"></a>
     * ## `unsupported_node: conditional` se scinde ici en autant de lignes que de formes
     *
     * Le refus opaque de ce nœud comptait 32 cartes sans jamais dire ce qu'il aurait fallu écrire.
     * Chaque forme du corpus a désormais son détail — `conditional:named:is_empowered`,
     * `conditional:comparison`, `conditional:event_occurred:card_played` — et c'est ce que
     * `riftbound:effects:coverage` imprime. Le motif reste `unsupported_node`, parce qu'il répond à
     * « quel travail ferme cette ligne » et que la réponse est la même pour toutes : écrire le
     * prédicat que la condition demande.
     *
     * <a id="replaces-previous"></a>
     * **`replacesPrevious` ne passe PAS par ici** : il est intercepté par `flattenInto()`, qui
     * fusionne la branche avec le pas qu'elle remplace ({@see replaceAmountOfPrevious()}). Un
     * `conditional` ordinaire s'AJOUTE à ce qui précède, celui-là **remplace** — « *deal 2. If
     * it's attacking, deal 4 **instead*** » n'inflige pas 6 —, donc le traiter comme un pas de
     * plus serait le seul arrangement franchement faux.
     *
     * @param array<string, mixed> $node
     * @param array<string, int>   $bindings
     * @param list<EffectStep>     $steps    les pas DÉJÀ compilés — lus par le sujet d'un
     *                                       `matches_filter` (`#le-sujet-revele`) et par les
     *                                       branches (`#les-rangs-dune-branche`)
     *
     * @throws EffectNotCompilable
     */
    private function conditionalStep(array $node, array $bindings, array $steps, bool $looksBack = false): EffectStep
    {
        if (($node['replacesPrevious'] ?? false) === true) {
            // `#replaces-previous` — `flattenInto()` l'intercepte ; y arriver est du code moteur
            // qui s'est trompé, jamais un artefact.
            throw new \LogicException('Rule 359.3.e: a replacing conditional is fused, never compiled as a step.');
        }

        [$predicate, $subjectStep] = $this->predicate($node['condition'] ?? null, $bindings, $looksBack);
        $then = $this->branchSteps($node['then'] ?? null, $bindings, 'then', $looksBack, outer: $steps);
        $else = ($node['else'] ?? null) === null
            ? []
            : $this->branchSteps($node['else'], $bindings, 'else', $looksBack, outer: $steps);

        // <a id="le-you-may-dune-branche"></a>
        // 383.3.a.3 (task-159) — « *When you hold here, you may return … if it is empty* » (`Hallowed
        // Tomb`) : une branche qui n'est QU'UN « *you may* » pose sa question au rang du `conditional`
        // lui-même, qui devient le pas optionnel ; `EffectExecutor` ne la pose que si la condition
        // tient (une question sans issue ne se pose pas). Tout autre arrêt niché dans une branche est
        // refusé par son nom — `branch()` ne s'arrête devant rien, et une porte de coût y LEVAIT
        // (`Protective Sands`, trouvé par la paire `Renekton Nexus` / `Garen Proving Grounds`).
        $hoisted = $else === [] && count($then) === 1 && $then[0]->isOptional();

        foreach ($hoisted ? [] : [...$then, ...$else] as $nested) {
            if ($nested->isOptional() || $nested->effect instanceof CostGatedInstruction) {
                throw new EffectNotCompilable(
                    EffectCompilationRefusal::UnsupportedNode,
                    'conditional:branch:' . $nested->effect->label() . ':suspends',
                );
            }
        }

        $instruction = new ConditionalInstruction(
            $predicate,
            $then,
            $else,
            $subjectStep,
            // 424.1.a.2 — la carte RÉVÉLÉE n'a bougé de nulle part, donc « elle » se RELIT au
            // dessus du Main Deck plutôt que dans une table de cibles ({@see ConditionalInstruction}
            // `#le-sujet-est-le-dessus-du-deck`).
            $subjectStep !== null && $this->revealsTheTopOfTheDeck($steps[$subjectStep] ?? null),
            // 359.3.f.1 (task-157) — `ConditionalInstruction` `#le-sujet-est-la-source`.
            $subjectStep === null && $this->asksTheSource($node['condition'] ?? null),
        );

        return $hoisted ? new EffectStep($instruction, optional: true) : new EffectStep($instruction);
    }

    /**
     * <a id="activer-les-conquer"></a>
     * **383.4.g.1 — « *activate the conquer effects of units HERE* »**, seule forme lue : l'événement
     * est `conquered` et la population est toute unité à la Location de la source
     * ({@see ActivatedTriggersInstruction} `#une-emission-synthetique`). « *Repeat this gear's play
     * effect* » (`Sprite Fountain`, `card_played`) n'arrive plus ici : son renvoi est résolu à la
     * lecture de l'artefact (`#repeter-le-play-effect`) ; une Play Effect introuvable garde le refus.
     *
     * @param array<string, mixed> $node
     *
     * @throws EffectNotCompilable
     */
    private function activatedTriggersStep(array $node): EffectStep
    {
        $eventId = is_string($node['eventId'] ?? null) ? $node['eventId'] : 'malformed';

        if ($eventId !== GameEvent::Conquered->value) {
            throw new EffectNotCompilable(EffectCompilationRefusal::UnsupportedNode, 'activate_triggers:' . $eventId);
        }

        $of = is_array($node['of'] ?? null) ? $node['of'] : [];
        $filter = is_array($of['filter'] ?? null) ? $of['filter'] : [];
        $rest = array_filter(
            $filter,
            static fn (mixed $value, string $key): bool => !in_array($key, ['cardTypeIds', 'namedConditions'], true)
                && $value !== null && $value !== [],
            \ARRAY_FILTER_USE_BOTH,
        );

        if (($of['determiner'] ?? null) !== self::EACH_DETERMINER || ($filter['cardTypeIds'] ?? null) !== ['unit']
            || ($filter['namedConditions'] ?? null) !== [self::TARGET_HERE] || $rest !== []
            || ($of['zone'] ?? null) !== null || ($of['reference'] ?? null) !== null
        ) {
            throw new EffectNotCompilable(EffectCompilationRefusal::UnsupportedNode, 'activate_triggers:of');
        }

        return new EffectStep(new ActivatedTriggersInstruction(GameEvent::Conquered));
    }

    /**
     * <a id="selon-le-type"></a>
     * **387.1.b / 388.1 — « *do the following based on the discarded card's type: Spell — … Gear — …
     * Unit — …* »** (`Hwei, Brooding Painter`, task-181).
     *
     * ```
     * 387.1.b. "Do the following" … The effect will specify which of the related Reflexive Triggers
     *          will go on the chain when the condition is met.
     * 388.1.   A new ability is created and added to the chain as a Pending Item.
     * ```
     *
     * La forme de `Twisted Fate, Gambler` (`#reflexe`) dont le SÉLECTEUR change : non plus le domaine
     * de la rune du dessus révélée, mais les types de la carte que le rang lié a DÉFAUSSÉE (422.1.a),
     * notée sur l'item à la réponse ({@see \App\Plugin\Riftbound\Game\Chain\ChainItem}
     * `#la-carte-defaussee`, schéma 1.79). Chaque branche devient un item Pending (388.1). **Une
     * carte à deux types prend les DEUX branches** (`Patched Porobot`, unité et gear) : « *based on
     * the discarded card's type* » nomme chacun de ses types, et la règle ne départage pas. Seule
     * une liaison vers une DÉFAUSSE est lue ; toute autre garde le refus `type_branch`.
     *
     * @param array<string, mixed> $node
     * @param array<string, int>   $bindings
     * @param list<EffectStep>     $steps
     *
     * @throws EffectNotCompilable
     */
    private function typeBranchStep(array $node, array $bindings, array $steps, bool $looksBack): EffectStep
    {
        $binding = $this->referencedBinding($node['of']['reference'] ?? null, self::TARGET_BINDING_ROLE);
        $rank = $binding === null ? null : ($bindings[$binding] ?? null);

        if ($rank === null || ($steps[$rank] ?? null)?->effect !== ExecutableEffect::Discard) {
            throw new EffectNotCompilable(EffectCompilationRefusal::UnsupportedNode, 'type_branch');
        }

        $branches = [];

        foreach (is_array($node['branches'] ?? null) ? $node['branches'] : [] as $printed) {
            if (!is_string($printed['cardTypeId'] ?? null)) {
                throw new EffectNotCompilable(EffectCompilationRefusal::UnsupportedNode, 'type_branch:type');
            }

            $branchSteps = [];
            $branchBindings = [];
            $this->flattenInto($printed['effect'] ?? null, $branchSteps, $branchBindings, $looksBack);
            $branches[] = ['type' => $printed['cardTypeId'], 'steps' => $branchSteps];
        }

        if ($branches === []) {
            throw new EffectNotCompilable(EffectCompilationRefusal::UnsupportedNode, 'type_branch:no_branch');
        }

        return new EffectStep(new ReflexiveTriggerInstruction(null, false, $branches, discardedAtStep: $rank));
    }

    /**
     * `#devenir-une-copie` — la seule forme lue : la source copiée est la source de l'effet (« *of
     * me* »), la cible est ce qu'un `create_token` antérieur de la même résolution a créé (« *They* »,
     * la liaison du token cité). Deux refus nommés pour le reste :
     *
     * - `become_copy_of:source` — copier un objet qu'aucun rang n'a désigné (`Deceiver`, « *a copy of
     *   another unit there* », une désignation de plus) ; « *a copy of THAT UNIT* » (`Mirror Image`,
     *   task-186) lit le rang lié (`CopyInstruction` `#une-autre-source`) ;
     * - `become_copy_of:target` — une cible qui n'est pas un token créé à un rang antérieur.
     *
     * @param array<string, mixed> $node
     * @param array<string, int>   $bindings
     * @param list<EffectStep>     $steps
     *
     * @throws EffectNotCompilable
     */
    private function copyStep(array $node, array $bindings, array $steps): EffectStep
    {
        $source = is_array($node['copySource'] ?? null) ? $node['copySource'] : [];
        $sourceStep = $this->copiedRank($source, $bindings);

        if ($sourceStep === null && (($source['determiner'] ?? null) !== self::SELF_DETERMINER
            || ($source['reference'] ?? null) !== ['role' => self::SELF_ROLE]
            || ($source['filter'] ?? []) !== [] || ($source['zone'] ?? null) !== null)
        ) {
            throw new EffectNotCompilable(EffectCompilationRefusal::UnsupportedNode, 'become_copy_of:source');
        }

        $rank = $this->boundToStep($node['target'] ?? null, $bindings);

        if ($rank === null || ($steps[$rank] ?? null)?->token?->cited !== true
            || ($node['duration']['kind'] ?? null) !== 'permanent' || ($node['condition'] ?? null) !== null
        ) {
            throw new EffectNotCompilable(EffectCompilationRefusal::UnsupportedNode, 'become_copy_of:target');
        }

        // 135.2.b — « *play two … THEY become copies* » : un `repeat` déroulé crée à des rangs
        // CONSÉCUTIFS le même objet décrit, et « *they* » les nomme tous (`#repeat-se-deroule`).
        $ranks = [$rank];
        $created = $steps[$rank]->token?->cardId;
        for ($before = $rank - 1; ($steps[$before] ?? null)?->token?->cardId === $created; --$before) {
            array_unshift($ranks, $before);
        }

        return new EffectStep(new CopyInstruction($ranks, $sourceStep), boundToStep: $rank);
    }

    /**
     * `CopyInstruction` `#une-autre-source` (task-186) — « *a copy of THAT UNIT* » : le rang qu'une
     * désignation antérieure a lié (355.15), ou `null`. Le filtre imprimé ne fait que redire le type de
     * la liaison (« *that UNIT* ») ; un lieu ou un autre champ garde le refus `become_copy_of:source`.
     *
     * @param array<string, mixed> $source
     * @param array<string, int>   $bindings
     */
    private function copiedRank(array $source, array $bindings): ?int
    {
        $bound = $this->referencedBinding($source['reference'] ?? null, self::TARGET_BINDING_ROLE);
        $filter = is_array($source['filter'] ?? null) ? $source['filter'] : [];

        foreach ($filter as $field => $value) {
            if ($field !== 'cardTypeIds' && $value !== null && $value !== []) {
                return null;
            }
        }

        if ($bound === null || ($source['zone'] ?? null) !== null || !isset($bindings[$bound])) {
            return null;
        }

        return $bindings[$bound];
    }

    /** 359.3.f.1 — la condition est-elle un prédicat de SOURCE portant sur la source (`self`) ? */
    private function asksTheSource(mixed $condition): bool
    {
        if (!is_array($condition)) {
            return false;
        }

        // <a id="un-compte-ici"></a>
        // 359.3.f.1 / 199.1 (task-159) — « *if you have 7+ units HERE* » (`The Grand Plaza`) : un
        // compte borné à la Location de la source se pose À la source, qu'aucun rang n'a désignée.
        // Un Battlefield est sa propre Location (`BoardPopulation::matching()`).
        if (($condition['kind'] ?? null) === 'existence') {
            $named = $condition['target']['filter']['namedConditions'] ?? [];

            // 427.3 / 359.3.f.1 (task-186) — « *banished WITH ME* » (`Virtuoso`) : la source aussi.
            return is_array($named) && (in_array(self::TARGET_HERE, $named, true)
                || in_array(self::BANISHED_WITH_ME, $named, true));
        }

        return SourceConditionShape::reads($condition)
            && ($condition['of']['reference']['role'] ?? null) === self::SELF_ROLE;
    }

    /**
     * <a id="le-sujet-revele"></a>
     * **424.3 — ce pas est-il le `reveal` du dessus du Main Deck ?**
     *
     * Le discriminant du sujet d'un `matches_filter` : un pas de `reveal` n'inscrit RIEN dans la
     * table de la 355.15 — la 424.1.a.2 laisse les cartes dans leur zone et
     * `revealCount()` `#rien-ne-lie` dit pourquoi rien n'est stocké —, donc « elle » se relit du
     * dessus du deck. Tout autre pas lié a bien désigné quelque chose (355.12), et son objet vit
     * dans la table.
     *
     * **UNE carte, et le nombre est vérifié** : « *reveal the top card … if it's a gear* » parle
     * d'une carte au singulier. Un `reveal 2` suivi d'un « *if it's* » nommerait un objet parmi
     * deux, ce qu'aucune carte du corpus n'écrit et que ce prédicat ne prétend pas trancher.
     */
    private function revealsTheTopOfTheDeck(?EffectStep $step, bool $aLot = false): bool
    {
        // 416 (task-150) — un recyclage peut redire un LOT (« *recycle them* ») ; « *draw it* » et
        // « *put it* » ne redisent qu'UNE carte.
        return $step !== null && $step->effect === ExecutableEffect::Reveal
            && ($aLot ? $step->amount !== null && $step->amount >= 1 : $step->amount === 1);
    }

    /**
     * **424 — la taille du lot que le pas lié a révélé**, ou `null` (`#le-compte-dun-lot`).
     *
     * @param array<string, mixed> $node
     * @param array<string, int>   $bindings
     * @param list<EffectStep>     $steps
     */
    private function referencedRevealSize(array $node, array $bindings, array $steps): ?int
    {
        $target = is_array($node['target'] ?? null) ? $node['target'] : [];
        $binding = $this->referencedBinding($target['reference'] ?? null, self::TARGET_BINDING_ROLE);
        $step = $binding === null ? null : ($steps[$bindings[$binding] ?? -1] ?? null);

        return $step !== null && $this->revealsTheTopOfTheDeck($step, true) ? $step->amount : null;
    }

    /**
     * <a id="le-lot-du-dernier-reveal"></a>
     * **424 — le lot qu'un pas ANTÉRIEUR de cette résolution a révélé du dessus du Main Deck**, ou
     * `null` (`DerivedAmountShape` `#le-compte-dun-lot`). Le DERNIER : un compte parle du lot qui
     * vient d'être présenté, et le corpus n'en écrit jamais deux dans un même effet.
     *
     * @param list<EffectStep> $steps
     */
    private function revealedLotSize(array $steps): ?int
    {
        foreach (array_reverse($steps) as $step) {
            if ($step->fromPool === null && $this->revealsTheTopOfTheDeck($step, true)) {
                return $step->amount;
            }
        }

        return null;
    }

    /**
     * **383.3.a.3 — « *you may pay X. If you do, Y* » au milieu d'une résolution** (task-81, T2).
     *
     * ```
     * 383.3.a.3. If "you may" … appears in any later part of the Effect of a triggered ability,
     *            it is decided on resolution.
     * ```
     *
     * <a id="cout-en-resolution"></a>
     * ## Trois formes de `cost_gated`, et celle-ci est la seule qui ARRÊTE une résolution
     *
     * | Où le nœud est écrit | Lu par | Quand la question se pose |
     * |---|---|---|
     * | en TÊTE d'une déclenchée, `optional: true` | `triggeredBaseCost()` | à la finalisation (383.3.a) |
     * | en TÊTE d'une déclenchée, `optional: false` | `triggeredBaseCost()` | le coût de base (383.3.b.1) |
     * | **niché**, `optional: true` | **ici** | **en résolution** (383.3.a.3) |
     *
     * **Un `cost_gated` niché OBLIGATOIRE n'est PAS un coût du tout**, et c'est la 135.2.b qui le
     * dit : ce sont deux instructions, exécutées dans l'ordre du texte
     * (`#une-sequence-et-pas-un-cout`). L'aiguillage est donc ici, et il est la seule chose que
     * cette méthode fasse — demander « payes-tu ? » pour une chose que la carte n'offre pas de
     * refuser serait une question dont une seule réponse existe.
     *
     * @param array<string, mixed> $node
     * @param list<EffectStep>     $steps
     * @param array<string, int>   $bindings
     *
     * @throws EffectNotCompilable
     */
    private function costGatedInto(array $node, array &$steps, array &$bindings, bool $looksBack = false): void
    {
        // Même stance qu'en tête (`#cout-de-base-optional`) : « absent » n'est PAS « obligatoire ».
        $optional = $node['optional'] ?? null;
        if (!is_bool($optional)) {
            throw new EffectNotCompilable(EffectCompilationRefusal::UnsupportedNode, 'cost_gated:nested:unrecorded');
        }

        // « *<cost>. If you do, <effect>. **Otherwise**, <effect>* » — la seconde branche qu'aucune
        // règle ne décrit et qu'aucun nœud du corpus ne porte, refusée ici comme en tête, et pour
        // les DEUX issues : elle ferait exécuter quelque chose quand on ne paie pas, ce qui n'a de
        // sens ni pour une porte ni pour une séquence.
        if (($node['else'] ?? null) !== null) {
            throw new EffectNotCompilable(
                EffectCompilationRefusal::UnsupportedNode,
                $optional ? 'cost_gated:resolution:else' : 'cost_gated:sequence:else',
            );
        }

        if (!$optional) {
            $this->costGatedSequenceInto($node, $steps, $bindings, $looksBack);

            return;
        }

        try {
            // `#la-seconde-designation` (task-183) — les pas d'AVANT la porte amorcent son `then` : une
            // main d'en face s'y lit par le joueur qu'un rang antérieur a désigné (`#la-main-revelee`).
            $steps[] = $this->costGatedStep($node, $bindings, $looksBack, count($steps), $steps);
        } catch (EffectNotCompilable $refusal) {
            // `#la-seconde-designation` — seule la cible d'un `then` qui désignerait est hissée.
            $hoisted = $refusal->refusal === EffectCompilationRefusal::TargetingEffect
                && str_starts_with($refusal->detail, 'cost_gated:resolution:then:')
                ? $this->hoistTheBranchDesignation($node, $steps, $bindings)
                : null;

            if ($hoisted === null) {
                throw $refusal;
            }

            $steps[] = $this->costGatedStep($hoisted, $bindings, $looksBack, count($steps), $steps);
        }
    }

    /**
     * <a id="jouer-sans-lenergie"></a>
     * **356.1.b.2 / 390.4 / 419.1.a — « *you may play a gear with Energy cost no more than [7] from
     * hand this turn, ignoring its Energy cost* »** (`Jayce, Man of Progress`, task-166), ou `null`
     * pour toute autre forme.
     *
     * Ce n'est pas un jeu en résolution (419.3) : « *this turn* » ouvre une FENÊTRE, et la carte se
     * joue ensuite par le Process of Play ordinaire, depuis la main, quand son contrôleur le décide.
     * La permission est donc une passive RETARDÉE ({@see DelayedInstruction} `#jouer-sans-lenergie`),
     * consommée par la première carte admise — « *a gear* » en dit une (390.4, quantificateur
     * `first`). Le « *you may* » est celui de la permission elle-même : ne pas s'en servir est ne pas
     * jouer de gear, rien n'est demandé en résolution. **Écart nommé** : la première carte admise
     * jouée depuis la main la consomme, même si son contrôleur aurait préféré la garder pour une
     * autre — aucune n'y perd, puisque l'Énergie ignorée est toujours un gain.
     *
     * @return DelayedInstruction|null
     */
    private function energyWaiverForTheTurn(mixed $node): ?DelayedInstruction
    {
        if (!is_array($node) || ($node['kind'] ?? null) !== 'action' || ($node['effectId'] ?? null) !== ExecutableEffect::Play->value
            || ($node['ignoresCost'] ?? null) !== 'energy' || ($node['duration']['kind'] ?? null) !== 'this_turn'
            || ($node['fromZone']['zoneId'] ?? null) !== TargetZone::Hand->value
            || ($node['costReduction'] ?? null) !== null || ($node['toZone'] ?? null) !== null
        ) {
            return null;
        }

        $target = is_array($node['target'] ?? null) ? $node['target'] : [];
        $filter = is_array($target['filter'] ?? null) ? $target['filter'] : [];
        $types = is_array($filter['cardTypeIds'] ?? null) ? array_values(array_map(strval(...), $filter['cardTypeIds'])) : [];

        if (($target['determiner'] ?? null) !== 'a' || ($target['reference'] ?? null) !== null || $types === []) {
            return null;
        }

        foreach ($filter as $field => $value) {
            if (!in_array($field, ['cardTypeIds', 'statComparisons'], true) && $value !== null && $value !== []) {
                return null;
            }
        }

        return new DelayedInstruction(
            DelayedWindow::ThisTurn,
            DelayedQuantifier::First,
            new TargetRequirement($types, costBound: $this->targetCostBound($target, ExecutableEffect::Play->value)),
            waivesEnergyCost: true,
        );
    }

    /**
     * <a id="la-seconde-designation"></a>
     * **355.5 / 359.3.e.14 — la SECONDE désignation d'une porte qui désigne déjà** (task-166) :
     * « *you may recycle another friendly unit to play a Mech from your trash* » (`Rumble,
     * Hotheaded`), « *you may pay [1] to ready a unit* ».
     *
     * Un pas de branche ne porte pas de cible (`#les-rangs-dune-branche` : il n'a pas de rang dans
     * l'effet, donc la table de la 355.15 ne saurait où le ranger). La cible du `then` est donc
     * DÉSIGNÉE au rang d'avant la porte, comme le Battlefield de `#pay-any-amount`, et le `then` agit
     * sur cette liaison (359.3.e.14) : décliner la porte n'y touche pas, et un objet qui a quitté sa
     * zone rend l'instruction ignorée (359.3.e.6). **La désignation se fait à l'étape 2 et non en
     * résolution** — l'écart que la task-165 a nommé pour `Azir` (`#une-de-ses-armes`), et le prix
     * de ne pas inventer un arrêt de plus. Seul un `then` d'UNE action à cible décrite est hissé ;
     * tout le reste garde son refus. L'identifiant est un littéral fixe (`docs/CARDAST.md`
     * `#discipline-schema`), jamais un tirage du compteur.
     *
     * @param array<string, mixed> $node
     * @param list<EffectStep>     $steps
     * @param array<string, int>   $bindings
     *
     * @return array<string, mixed>|null la porte réécrite, ou `null` quand rien ne se hisse
     *
     * @throws EffectNotCompilable
     */
    private function hoistTheBranchDesignation(array $node, array &$steps, array &$bindings): ?array
    {
        $then = is_array($node['then'] ?? null) ? $node['then'] : [];

        // <a id="la-designation-en-tete-du-then"></a>
        // 355.12 (task-183) — « *You may pay 2 XP to CHOOSE a card from their hand. If you do, they
        // discard that card* » (`Insightful Investigator`) : le `then` S'OUVRE sur sa propre désignation.
        // Elle est hissée telle quelle avant la porte, sa liaison intacte, et le reste du `then` la
        // relit par cette liaison — la forme ci-dessous, où la grammaire n'avait pas nommé la cible.
        $first = ($then['kind'] ?? null) === 'sequence' && is_array($then['steps'] ?? null)
            ? (array_values($then['steps'])[0] ?? null)
            : null;

        if (is_array($first) && ($first['kind'] ?? null) === 'choose' && is_string($first['target']['bindingId'] ?? null)
            && ($first['target']['reference'] ?? null) === null && count($then['steps']) > 1
        ) {
            $this->push($steps, $bindings, $this->designationStep($first, $bindings, $steps), $first);
            $rest = array_slice(array_values($then['steps']), 1);
            $node['then'] = count($rest) === 1 ? $rest[0] : ['kind' => 'sequence', 'steps' => $rest];

            return $node;
        }
        $target = is_array($then['target'] ?? null) ? $then['target'] : null;

        if (($then['kind'] ?? null) !== 'action' || $target === null || ($target['bindingId'] ?? null) !== null
            || ($target['reference'] ?? null) !== null || ($target['determiner'] ?? null) !== 'a'
            || ($target['quantity'] ?? null) !== null
        ) {
            return null;
        }

        // 419.3 — « *play a Mech from your trash* » : la ZONE où la carte est cherchée est celle d'où
        // elle part, donc la désignation la porte (355.9.a) et le `then` la relit par la liaison.
        if (($target['zone'] ?? null) === null && is_array($then['fromZone'] ?? null)) {
            $target['zone'] = $then['fromZone'];
        }

        $designated = ['bindingId' => self::BRANCH_DESIGNATION] + $target;
        $this->push(
            $steps,
            $bindings,
            $this->designationStep(['kind' => 'choose', 'target' => $designated], $bindings, $steps),
            ['target' => $designated],
        );

        $node['then']['target'] = [
            'bindingId' => null,
            'determiner' => self::SELF_DETERMINER,
            'quantity' => null,
            'filter' => [],
            'zone' => null,
            'reference' => ['role' => self::TARGET_BINDING_ROLE, 'targetBindingId' => self::BRANCH_DESIGNATION],
        ];

        return $node;
    }

    /**
     * <a id="une-sequence-et-pas-un-cout"></a>
     * **135.2.b — un `cost_gated` niché OBLIGATOIRE est une SUITE D'INSTRUCTIONS** (task-81, T3).
     *
     * ```
     * 135.2.b.   Instructions are a type of text that appears on spells and within abilities.
     * 359.3.d.   [les instructions s'exécutent dans l'ordre du texte]
     * 359.3.e.6. Instructions that can't be followed … are ignored.
     * ```
     *
     * ## Ce que la grammaire écrit, et ce que la règle en fait
     *
     * « *Discard 1, then draw 2* » (`Lunar Boon`), « *Exhaust all friendly units, then deal 12* »
     * (`Unchecked Power`), « *Kill a friendly unit to give +[M]* » (`Deathgrip`) : la grammaire y
     * voit un `cost_gated` parce que la phrase a la FORME d'un coût, et la 135.2.b dit qu'elle n'en
     * est pas un — ce sont deux instructions, exécutées dans l'ordre du texte.
     *
     * **Rien à demander, donc aucun arrêt** : la carte n'offre pas de refuser, il n'y a pas de
     * « payes-tu ? » à poser, et le contrôleur n'a aucune décision à prendre. C'est exactement ce
     * que le refus `cost_gated:nested:mandatory` de la tranche 2 nommait, et cette méthode est ce
     * qui le lève.
     *
     * <a id="pourquoi-pas-un-if-you-do"></a>
     * ## « *If you do* » n'apparaît PAS dans ces textes, et c'est la règle qui l'explique
     *
     * Une instruction qui échoue — rien à défausser, aucune unité amie — ne fait pas tomber la
     * suivante : la 359.3.e.6 fait ignorer **celle-là** et la résolution continue. Une carte n'a
     * donc pas besoin d'écrire une condition pour dire ce qui se passe alors, et aucune de celles
     * du corpus ne l'écrit. **Le lien entre les deux moitiés est l'ORDRE, jamais une garde**, et
     * c'est pourquoi cette lecture n'a besoin d'aucun `conditional` : deux rangs plats suffisent.
     *
     * <a id="la-tete-est-lue-avant"></a>
     * ## Les déclenchées gardent leur 383.3.b, et c'est vrai par CONSTRUCTION
     *
     * `triggeredBaseCost()` lit le `cost_gated` de **tête** d'une capacité déclenchée avant tout
     * aplatissement (`#cout-de-base`), donc tout ce qui arrive ici est **niché** — un texte plus
     * loin dans l'effet, qu'aucune règle ne fait payer à la finalisation. Il n'y a donc aucun
     * drapeau « l'hôte est-il un sort ? » à porter : le seul cas que la 383.3.b vise ne passe
     * jamais par ce chemin.
     *
     * **La seule tête qui redescende est OPTIONNELLE et DÉSIGNE** (task-117,
     * `#le-cout-qui-designe-est-une-cible`), donc elle ne passe jamais par CETTE méthode : un coût
     * de tête obligatoire reste lu là-haut, et c'est la 383.3.b.1 qui le veut.
     *
     * @param array<string, mixed> $node
     * @param list<EffectStep>     $steps
     * @param array<string, int>   $bindings
     *
     * @throws EffectNotCompilable
     */
    private function costGatedSequenceInto(
        array $node,
        array &$steps,
        array &$bindings,
        bool $looksBack = false,
    ): void {
        // 204.3.b (task-158) — `#pay-any-amount` : le seul coût en ressource d'une instruction, et
        // il pose une question plutôt qu'une suite d'instructions.
        if ($this->paysAnyAmount($node)) {
            $this->payAnyAmountInto($node, $steps, $bindings, $looksBack);

            return;
        }

        // 204.3.b / 429.2 / 429.3.a (task-167) — « *Pay any amount of Energy to [Add] that much [A]* »
        // (`Ancient Henge`) : la forme de `#pay-any-amount`, mais son `then` AJOUTE. Un `[Add]`
        // activé résout dès qu'il est finalisé, hors Chain et sans Priority (429.2, 429.2.a), et
        // s'active pendant un paiement (429.3) — par le geste `add:exhaust:` de
        // `RiftboundActivatedAdds`, qui ne pose aucune question. La porte au montant choisi est une
        // question en RÉSOLUTION, posée par un item de la Chain : la servir par la Chain ferait
        // passer la Priority (contre la 429.2.a) et l'interdirait pendant un paiement. Le geste
        // `add:` porte son montant depuis la task-171 (`#un-add-a-montant-choisi`), donc cette porte
        // n'est atteinte que par une forme que ce lecteur-là ne reconnaît pas : le refus reste.
        if ($this->addsAnyAmount($node)) {
            throw new EffectNotCompilable(EffectCompilationRefusal::UnsupportedNode, 'cost_gated:any_amount:add');
        }

        $this->flattenInto($this->costAsInstruction($node['cost'] ?? null), $steps, $bindings, $looksBack);
        $this->flattenInto($node['then'] ?? null, $steps, $bindings, $looksBack);
    }

    /**
     * <a id="pay-any-amount"></a>
     * **204.3.b / 444.2 — « *Pay any amount of [A] to deal that much damage to all enemy units at a
     * battlefield* »** (`Bullet Time`, task-158, ⚖️ n°1 en A) — l'exemple même de la 204.3.b.
     *
     * ```
     * 204.3.b. … Bullet Time … As the spell resolves, its controller pays any amount of [A] as a
     *          cost, and deals that much damage to all units at a battlefield as the effect.
     * 444.2.   When a player is instructed to Pay a resource, that player may remove that resource
     *          from their Rune Pool if it exists there. If they choose not to, the instruction is
     *          ignored.
     * ```
     *
     * La forme lue est exacte : un coût `resource: power` SANS domaine (le `[A]` de la 135.2.e.5) au
     * montant `chosen_amount`, et un `then` dont le montant est `chosen_amount` lui aussi. Le `then`
     * est compilé avec un montant d'attente (1) que la réponse remplace
     * ({@see CostGatedInstruction} `#un-montant-choisi`). « *at a battlefield* » est un lieu que la
     * 355.10.b fait CIBLER : il est désigné à l'étape 2, au rang d'avant la porte
     * (`#le-battlefield-cible`), parce qu'une branche ne pose aucune question de case
     * (`#une-branche-ne-choisit-pas-de-case`).
     *
     * @param array<string, mixed> $node
     */
    private function paysAnyAmount(array $node): bool
    {
        $cost = is_array($node['cost'] ?? null) ? $node['cost'] : [];
        $then = is_array($node['then'] ?? null) ? $node['then'] : [];

        return ($cost['kind'] ?? null) === 'resource'
            && ($cost['resource'] ?? null) === 'power'
            && ($cost['domain'] ?? null) === null
            && ($cost['amount']['kind'] ?? null) === 'chosen_amount'
            && ($then['kind'] ?? null) === 'action'
            && ($then['amount']['kind'] ?? null) === 'chosen_amount';
    }

    /**
     * `#un-add-a-montant-choisi` — un coût de ressource au montant choisi dont le `then` ajoute.
     *
     * @param array<string, mixed> $node
     */
    private function addsAnyAmount(array $node): bool
    {
        $cost = is_array($node['cost'] ?? null) ? $node['cost'] : [];
        $then = is_array($node['then'] ?? null) ? $node['then'] : [];

        return ($cost['kind'] ?? null) === 'resource'
            && ($cost['amount']['kind'] ?? null) === 'chosen_amount'
            && ($then['effectId'] ?? null) === ExecutableEffect::AddResource->value;
    }

    /**
     * `#pay-any-amount` — le lieu désigné d'abord, puis la porte au montant choisi.
     *
     * @param array<string, mixed> $node
     * @param list<EffectStep>     $steps
     * @param array<string, int>   $bindings
     *
     * @throws EffectNotCompilable
     */
    private function payAnyAmountInto(array $node, array &$steps, array &$bindings, bool $looksBack): void
    {
        $then = $node['then'];
        $then['amount'] = ['kind' => 'constant', 'amount' => 1];

        $zone = is_array($then['target']['zone'] ?? null) ? $then['target']['zone'] : null;

        if ($zone !== null && ($zone['zoneId'] ?? null) === self::BATTLEFIELD_ZONE && ($zone['location'] ?? null) === null) {
            $then['target']['zone']['location'] = [
                'bindingId' => 'chosen_battlefield',
                'determiner' => 'a',
                'quantity' => null,
                'filter' => ['cardTypeIds' => [self::BATTLEFIELD_ZONE]],
                'zone' => null,
                'reference' => null,
            ];
            $then = $this->designateTheBattlefield($then, $steps, $bindings);
        }

        $paid = $this->branchSteps($then, $bindings, 'then', $looksBack, 'cost_gated:any_amount', $steps);

        $steps[] = new EffectStep(new CostGatedInstruction(null, $paid, chosenAmount: true));
    }

    /**
     * **135.2.b — le nœud de COÛT relu comme un nœud d'INSTRUCTION.**
     *
     * <a id="un-cout-nest-pas-un-effectid"></a>
     * La grammaire écrit un coût `{kind: kill, target: …}` là où une instruction s'écrit
     * `{kind: action, effectId: kill, target: …}` : le `kind` d'un coût **est** l'`effectId` de
     * l'action qu'il décrit, et les deux autres champs sont les mêmes. La conversion ne devine donc
     * rien — elle renomme, et tout ce que le nœud portait d'autre reste `null`, ce que le contrôle
     * de représentabilité de `step()` vérifie derrière.
     *
     * **Une RESSOURCE est refusée par son nom**, et c'est la seule forme que cette relecture écarte :
     * payer de l'Energy n'est pas une Game Action (408-444), aucun `effectId` ne la nomme, et une
     * instruction « dépense 1 » n'existe pas. Les trois cartes du corpus dans ce cas écrivent
     * d'ailleurs « *Pay ANY amount* » (`chosen_amount`), un montant que le joueur choisit et
     * qu'aucun genre d'attente ne porte — hors périmètre de la task-81, nommé par ce refus.
     *
     * **Un coût COMPOSITE l'est aussi** : la 356.7 laisse leur ordre libre (357.2), donc en faire
     * une suite d'instructions imposerait un ordre que la carte n'écrit pas. Aucun nœud du corpus
     * n'est dans ce cas.
     *
     * @return array<string, mixed>
     *
     * @throws EffectNotCompilable
     */
    private function costAsInstruction(mixed $cost): array
    {
        if (!is_array($cost) || !is_string($cost['kind'] ?? null)) {
            throw new EffectNotCompilable(EffectCompilationRefusal::UnsupportedNode, 'cost_gated:sequence:composite');
        }

        if ($cost['kind'] === 'resource') {
            throw new EffectNotCompilable(EffectCompilationRefusal::UnsupportedNode, 'cost_gated:sequence:resource');
        }

        return [
            'kind' => 'action',
            'effectId' => $cost['kind'],
            'amount' => $cost['amount'] ?? null,
            'target' => $cost['target'] ?? null,
        ];
    }

    /**
     * **383.3.a.3 — la PORTE elle-même**, quand le « you may » laisse le contrôleur refuser.
     *
     * Le `then` vit DANS le pas et non aux rangs d'après, sans quoi décliner reprendrait sur ce
     * qu'on vient de refuser de payer ({@see CostGatedInstruction} `#pourquoi-un-pas`).
     *
     * @param array<string, mixed> $node
     * @param array<string, int>   $bindings
     * @param list<EffectStep>     $outer    `#la-seconde-designation` — les pas d'avant la porte
     *
     * @throws EffectNotCompilable
     */
    private function costGatedStep(
        array $node,
        array $bindings,
        bool $looksBack = false,
        ?int $rank = null,
        array $outer = [],
    ): EffectStep {
        // 359.3.e.14 / 808.1.d.3 (task-165) — l'objet que le coût DÉSIGNE est lié au rang de la
        // porte, où la table de cibles le porte : « *the Might of the unit you recycled* »
        // (`Rumble, Hotheaded`) le relit depuis le `then` (`PlayEffectShape` `#une-remise-notee`).
        $costBinding = is_array($node['cost'] ?? null) ? ($node['cost']['target']['bindingId'] ?? null) : null;

        if ($rank !== null && is_string($costBinding)) {
            $bindings[$costBinding] = $rank;
        }

        $then = $this->branchSteps($node['then'] ?? null, $bindings, 'then', $looksBack, 'cost_gated:resolution', $outer);

        if ($then === []) {
            // Un coût qui ne paie rien : personne n'accepterait de le payer, et l'offrir poserait
            // une question dont les deux réponses sont la même. Aucun nœud du corpus n'est ainsi.
            throw new EffectNotCompilable(EffectCompilationRefusal::UnsupportedNode, 'cost_gated:resolution:empty');
        }

        $cost = $node['cost'] ?? null;

        // <a id="designe"></a>
        // **355.12 — le coût qui DÉSIGNE : une cible au rang de la porte**, et rien à payer au Rune
        // Pool ({@see CostGatedInstruction} `#le-cout-qui-designe`). L'objet a été choisi à l'étape
        // 2 avec les autres cibles de l'item (355.5, 355.8) ; ce que la résolution demande est le
        // seul oui/non de la 383.3.a.3, et accepter tue (428) avant d'exécuter le `then`.
        $designation = $this->designatingComponent($cost, 'cost_gated:resolution');

        if ($designation !== null) {
            $designated = $this->designatedFamily($designation)
                ?? throw new \LogicException('A designating cost component has a family.');
            $this->assertOneDesignation($designation, 'cost_gated:resolution');

            return new EffectStep(
                // **Une part de RESSOURCES peut voyager à côté** depuis la task-126 : la 356.7 ne
                // dit nulle part qu'un coût qui désigne soit seul, et `Emperor's Dais` en est
                // l'occupant (`#une-seule-designation`). `null` reste la réponse ordinaire.
                new CostGatedInstruction(
                    $this->optionalCostBeside($cost, $designation, 'cost_gated:resolution'),
                    $then,
                    $designated,
                ),
                requirement: $designated === ExecutableEffect::SpendBuff
                    ? $this->spentBuffRequirement($designation, 'cost_gated:resolution:spend_buff')
                    : $this->requirement(
                        $designation,
                        'target',
                        'cost_gated:resolution:' . $designated->value,
                        bindings: $bindings,
                    ),
            );
        }

        return new EffectStep(
            new CostGatedInstruction(
                $this->optionalCostOf($cost, 'cost_gated:resolution'),
                $then,
            ),
            // 411.1 — « *When a player plays a unit here, **THEY** may pay [1] …* » : la porte
            // appartient au siège que son `then` nomme, sans quoi la question serait posée au
            // contrôleur du Battlefield et payée de SON pool ({@see EffectStep}
            // `#le-siege-du-fait-accomplit`). Le drapeau REMONTE du pas débloqué plutôt que d'être
            // relu : c'est lui qui porte le `source` que la carte écrit.
            byPlayerOfEvent: self::anyPerformedByPlayerOfEvent($then),
        );
    }

    /**
     * <a id="un-unless"></a>
     * **« *Deal 6 to it UNLESS its controller has you draw 2* », « *Counter a spell UNLESS its
     * controller pays [2]* »** (`Shakedown`, `Hard Bargain`, task-145, ⚖️ n°2 option A).
     *
     * ```
     * 383.3.a.3. … the controller of the ability makes the decision … on resolution.
     * 189.       Control is the association between a Game Object and the player who has the
     *            ability to use it or make decisions for it.
     * 359.3.e.6. Instructions that can't be followed … are ignored.
     * ```
     *
     * C'est un {@see CostGatedInstruction} INVERSÉ ({@see CostGatedInstruction}
     * `#un-unless-est-une-porte-inversee`) : la question va au **contrôleur de l'objet** que
     * `payer.targetBindingId` nomme, accepter paie son prix et SAUTE l'instruction, décliner la
     * laisse s'exécuter. **Aucun arrêt de plus, aucun schéma** : c'est l'arrêt `ResolutionCost`,
     * dont le siège attendu est porté par la suspension (la défausse de la 97 en est le précédent).
     *
     * **Le payeur est lu comme la carte l'écrit — le contrôleur de la cible, à la RÉSOLUTION** :
     * « *an enemy unit* » (`Shakedown`) rend toujours l'adversaire, « *a spell* » (`Hard Bargain`)
     * rend le contrôleur du sort, qui peut être celui de la résolution.
     *
     * **Deux formes de prix** : une instruction (« *has you draw 2* », exécutée par le contrôleur
     * de la résolution) ou des ressources du pool du PAYEUR (« *pays [2]* », 444.1 — la grammaire
     * l'écrit en `cost_gated` à `then: no_effect`). **Deux formes de cible** : déclarée par un pas
     * antérieur (`Shakedown`, un `choose`) ou par l'instruction elle-même (`Hard Bargain`), et
     * alors la porte la porte à son rang (355.5) et l'instruction la relit par liaison.
     *
     * @param array<string, mixed> $node
     * @param list<EffectStep>     $steps
     * @param array<string, int>   $bindings
     *
     * @throws EffectNotCompilable
     */
    private function unlessStep(array $node, array $steps, array &$bindings, bool $looksBack): EffectStep
    {
        $payer = is_array($node['payer'] ?? null) ? $node['payer'] : [];
        $role = $payer['role'] ?? null;
        $binding = $payer['targetBindingId'] ?? null;

        if ($role !== 'controller_of_binding' || !is_string($binding)) {
            throw new EffectNotCompilable(
                EffectCompilationRefusal::UnsupportedNode,
                'unless:payer:' . (is_string($role) ? $role : 'none'),
            );
        }

        $effect = is_array($node['effect'] ?? null) ? $node['effect'] : [];
        $rank = count($steps);
        $requirement = null;
        $target = $effect['target'] ?? null;

        // 355.5 — « *Counter a spell unless …* » : l'instruction DÉCLARE sa cible, donc la porte la
        // porte à son rang et l'instruction la relit par liaison (359.3.e.14).
        if (is_array($target) && ($target['bindingId'] ?? null) === $binding) {
            $effectId = is_string($effect['effectId'] ?? null) ? $effect['effectId'] : 'none';
            $executable = ExecutableEffect::tryFrom($effectId)
                ?? throw new EffectNotCompilable(EffectCompilationRefusal::UnsupportedNode, 'unless:effect:' . $effectId);
            $requirement = $this->requirement($effect, 'target', $effectId, onChain: $executable->targetsTheChain(), bindings: $bindings);
            $effect['target'] = [
                'bindingId' => null,
                'determiner' => self::SELF_DETERMINER,
                'quantity' => null,
                'filter' => [],
                'zone' => null,
                'reference' => ['role' => self::TARGET_BINDING_ROLE, 'targetBindingId' => $binding],
            ];
            $bindings[$binding] = $rank;
        }

        $payerStep = $bindings[$binding]
            ?? throw new EffectNotCompilable(EffectCompilationRefusal::UnsupportedNode, 'unless:payer:unbound');

        $then = $this->branchSteps($effect, $bindings, 'effect', $looksBack, 'unless', $steps);

        if ($then === []) {
            throw new EffectNotCompilable(EffectCompilationRefusal::UnsupportedNode, 'unless:effect:empty');
        }

        [$cost, $price] = $this->unlessPrice($node['price'] ?? null, $bindings, $looksBack, $steps);

        return new EffectStep(
            new CostGatedInstruction(
                $cost,
                $then,
                punitive: true,
                price: $price,
                payerStep: $payerStep,
                declaresTarget: $requirement !== null,
            ),
            requirement: $requirement,
        );
    }

    /**
     * Le PRIX d'un `unless` : des ressources du pool du payeur, ou des instructions (`#un-unless`).
     *
     * @param array<string, int> $bindings
     * @param list<EffectStep>   $steps
     *
     * @return array{0: ActivationCosts|null, 1: list<EffectStep>}
     *
     * @throws EffectNotCompilable
     */
    private function unlessPrice(mixed $price, array $bindings, bool $looksBack, array $steps): array
    {
        if (!is_array($price)) {
            throw new EffectNotCompilable(EffectCompilationRefusal::UnsupportedNode, 'unless:price:none');
        }

        // 444.1 — « *pays [2]* » : la grammaire l'écrit en `cost_gated` dont le `then` ne fait rien.
        if (($price['kind'] ?? null) === 'cost_gated') {
            if (($price['then']['kind'] ?? null) !== 'no_effect') {
                throw new EffectNotCompilable(EffectCompilationRefusal::UnsupportedNode, 'unless:price:then');
            }

            return [$this->optionalCostOf($price['cost'] ?? null, 'unless:price'), []];
        }

        $instructions = $this->branchSteps($price, $bindings, 'price', $looksBack, 'unless', $steps);

        if ($instructions === []) {
            throw new EffectNotCompilable(EffectCompilationRefusal::UnsupportedNode, 'unless:price:empty');
        }

        return [null, $instructions];
    }

    /**
     * Le `then` d'une porte de coût nomme-t-il le siège du FAIT ? (411.1)
     *
     * **Un seul suffit**, et c'est exact au corpus : les portes dont le `then` tient plusieurs pas
     * ne mêlent jamais deux responsables — la 411.1 écrit « *up to ONE player* », donc deux
     * responsables dans un même « you may » seraient une carte qui se contredit.
     *
     * @param list<EffectStep> $then
     */
    private static function anyPerformedByPlayerOfEvent(array $then): bool
    {
        foreach ($then as $step) {
            if ($step->byPlayerOfEvent) {
                return true;
            }
        }

        return false;
    }

    /**
     * Les pas d'une branche — aplatis avec la **même** table de liaisons, et bornés à ce qu'un pas
     * niché peut faire (`ConditionalInstruction` `#pas-de-cible-a-elle`).
     *
     * Deux refus, et chacun protège une structure du moteur plutôt qu'une règle :
     *
     * - **une cible NEUVE** (355.8) — la table des cibles est clefée par le rang du pas, et un pas
     *   de branche n'en a pas. L'offrir demanderait une clef composite, donc un chantier à part ;
     * - **un choix dans une ZONE PRIVÉE** — une suspension porte UN rang (schéma 1.15), pas un
     *   chemin. `ConditionalInstruction::choosesFromHand()` et `looksAtTheTopOfTheDeck()` répondent
     *   donc `false` de bonne foi, et c'est ce refus qui les rend vraies. Les deux arrêts sont
     *   refusés par la MÊME branche : ce qui les interdit ici n'est pas la zone mais le fait de
     *   suspendre (`ExecutableEffect` `#quatrieme-axe`).
     *
     * @param array<string, int> $bindings
     * @param list<EffectStep>   $outer    les pas déjà compilés, qui AMORCENT la liste locale
     *                                     (`#les-rangs-dune-branche`)
     *
     * @return list<EffectStep>
     *
     * @throws EffectNotCompilable
     */
    private function branchSteps(
        mixed $node,
        array $bindings,
        string $side,
        bool $looksBack = false,
        string $prefix = 'conditional',
        array $outer = [],
    ): array {
        // <a id="les-rangs-dune-branche"></a>
        // 359.3.e.14 — la liste est AMORCÉE par les pas déjà compilés, et ce qui est rendu est ce
        // qui a été ajouté par-dessus. Ce préfixe ne coûte rien à l'aplatissement et sert deux
        // choses : `$bindings` continue de désigner les bons rangs pour un pas de branche qui LIT
        // une liaison antérieure, et un `bindingId` qu'un pas de branche POSERAIT ne vaut plus le
        // rang 0 — c'est-à-dire un pas du dehors — dans la copie locale de la table.
        $steps = $outer;
        $before = count($outer);
        // Les liaisons sont lues et jamais nourries au-delà de cette branche : un pas de branche ne
        // se voit pas attribuer de rang dans l'effet, donc la table est une COPIE.
        $scoped = $bindings;
        $this->flattenInto($node, $steps, $scoped, $looksBack);

        $steps = array_slice($steps, $before);

        foreach ($steps as $step) {
            if ($step->requirement !== null) {
                throw new EffectNotCompilable(
                    EffectCompilationRefusal::TargetingEffect,
                    $prefix . ':' . $side . ':' . $step->effect->label(),
                );
            }

            // 390 — une inscription NICHÉE porterait un rang que rien ne saurait relire : la recette
            // d'une capacité retardée ({@see DelayedAbility} `#la-recette`) clefe le pas par son rang
            // dans l'effet de la carte, et un pas de branche n'en a pas. Refusé par son nom plutôt
            // qu'inscrit à un rang faux.
            // <a id="une-branche-ne-choisit-pas-de-case"></a>
            // **449.1 / 439.2.b.1 — un pas de branche qui CHOISIRAIT UNE CASE est refusé lui
            // aussi** (task-98), et c'était le trou de cette liste : `$step->choosesLocation` vit
            // sur le PAS et non sur l'effet ({@see EffectExecutor} `#suspendre`), donc les deux
            // prédicats d'à côté ne le voyaient pas. La boucle d'`execute()` s'arrête devant un
            // tel pas ; `branch()` ne s'arrête devant rien, et l'exécuteur LÈVE.
            //
            // **Trouvé par une paire de mesure et non par un test** : `Trapping Grounds`
            // (unl-217-219, « *if you assigned 3 or more excess damage, play a 1 [M] Bird unit
            // token* ») est devenue exécutable avec la charge utile d'un fait, et sa création de
            // token — une UNITÉ, donc une case à choisir (439.2.b.1) — vit dans la branche d'un
            // `conditional`. Trente parties `Vi / Fiora` l'ont fait planter au premier Conquer.
            // 390 (task-166) — la SEULE inscription d'une porte de coût porte le rang de la porte, et
            // `delayedAt()` l'y retrouve (`#une-inscription-derriere-une-porte`).
            $soleInscription = $step->effect instanceof DelayedInstruction && count($steps) === 1
                && $prefix === 'cost_gated:resolution';

            // 424.3.a (task-183) — lu sur le PAS et non sur l'effet, la stance de la boucle d'`execute()` :
            // un `discard` LIÉ à une carte désignée n'a rien à demander ({@see EffectStep}
            // `#designee-ou-choisie`), donc il ne s'arrête pas et une branche peut le porter.
            if ($step->choosesFromHand()
                || $step->effect->looksAtTheTopOfTheDeck()
                || $step->choosesLocation
                || ($step->effect instanceof DelayedInstruction && !$soleInscription)
                // 430.5 — un manque lit la boucle d'`execute()`, qu'une branche ne traverse pas.
                || $step->effect instanceof ShortfallInstruction
            ) {
                throw new EffectNotCompilable(
                    EffectCompilationRefusal::UnsupportedNode,
                    $prefix . ':' . $side . ':' . $step->effect->label(),
                );
            }
        }

        return $steps;
    }

    /**
     * **`#letat-dune-cible` — un état binaire (423, 414) lu sur un rang désigné**, ou `null`.
     *
     * @param array<string, mixed> $condition
     * @param array<string, int>   $bindings
     *
     * @return array{BoardPredicate, int}|null
     */
    private function boundStatePredicate(array $condition, array $bindings): ?array
    {
        $named = $condition['conditionId'] ?? null;
        $state = ($condition['kind'] ?? null) === 'named' && is_string($named) ? TargetState::tryFrom($named) : null;
        $binding = $this->referencedBinding($condition['of']['reference'] ?? null, self::TARGET_BINDING_ROLE);
        $rank = $binding === null ? null : ($bindings[$binding] ?? null);

        return $state === null || $rank === null ? null : [new SubjectHasState($state), $rank];
    }

    /**
     * **818.3 (task-165) — « *If it's equipped* » lu sur un rang désigné** ({@see BoundObjectIsEquipped}),
     * ou `null`.
     *
     * @param array<string, mixed> $condition
     * @param array<string, int>   $bindings
     *
     * @return array{BoardPredicate, int}|null
     */
    private function boundEquippedPredicate(array $condition, array $bindings): ?array
    {
        if (($condition['kind'] ?? null) !== 'named' || ($condition['conditionId'] ?? null) !== 'is_equipped') {
            return null;
        }

        $binding = $this->referencedBinding($condition['of']['reference'] ?? null, self::TARGET_BINDING_ROLE);
        $rank = $binding === null ? null : ($bindings[$binding] ?? null);

        return $rank === null ? null : [new BoundObjectIsEquipped($this->printed), $rank];
    }

    /**
     * **740** — la condition d'un `conditional`, lue comme un prédicat de plateau.
     *
     * Rend le prédicat **et le rang** dont il parle (359.3.e.14), ou refuse en nommant la forme.
     * `#conditional` dit ce que chaque refus demanderait.
     *
     * <a id="look-back"></a>
     * ## Une condition de Deathknell parle du PASSÉ, et elle est refusée pour ça d'abord
     *
     * ```
     * 359.3.e.12. If an object is no longer in the zone it was in when it was targeted … its
     *             characteristics are undefined.
     * 808.1.d.3.  … note the ability before moving the card.
     * ```
     *
     * `Unsung Hero` lit « *If I **was** [Mighty], draw 2* » et `Lonely Poro` « *If I **died**
     * alone* » : quand ces capacités résolvent, leur source est **déjà au Trash** (808.1.d.2), donc
     * une lecture de plateau répondrait sur un objet qui n'y est plus. `is_mighty` y rendrait
     * **toujours faux** (711 : hors du Board, la Might vaut l'imprimée, et 359.3.e.12 la rend
     * indéfinie), et `alone` compterait des unités à une Location que la carte a quittée.
     *
     * La question est donc posée à la **note** prise au Kill et jamais au plateau (808.1.d.3,
     * task-165) : deux formes s'y lisent — la solitude et le seuil de 708 —, lues par
     * {@see DepartureNoteConditionShape} sur la charge utile du fait (`EventFact`
     * `#la-note-de-depart`, schéma 1.69). Toute autre forme reste refusée **avant** d'être regardée,
     * sous `conditional:look_back`, ce que le ⚖️ n°1 de la task-35 a tranché (option A).
     *
     * **La détection est celle de `GameEvent::looksBack()`** et jamais une lecture de temps
     * grammatical : c'est l'ÉVÉNEMENT qui dit que l'objet a pu quitter sa zone, et c'est déjà la
     * question que le détecteur de déclenchements pose (`RiftboundTriggerDetector` `#ou`).
     *
     * @param array<string, int> $bindings
     * @param bool $looksBack la capacité écoute-t-elle un événement dont l'objet a pu quitter sa
     *                        zone ? (`#look-back`)
     * @return array{BoardPredicate, int|null}
     *
     * @throws EffectNotCompilable
     */
    private function predicate(mixed $condition, array $bindings, bool $looksBack = false): array
    {
        if (!is_array($condition)) {
            throw new EffectNotCompilable(EffectCompilationRefusal::UnsupportedNode, 'conditional:malformed');
        }

        // 359.3.e.13 / 808.1.d.3 — la condition d'un Deathknell parle d'un PASSÉ. Voir
        // `#look-back` : le refus est posé AVANT la forme, parce qu'il vaut quelle qu'elle soit.
        if ($looksBack) {
            // 808.1.d.3 (task-165) — la NOTE prise au départ tranche deux formes, la solitude et le
            // seuil de 708 ({@see DepartureNoteConditionShape}) ; toute autre garde son refus.
            return [DepartureNoteConditionShape::read($condition)
                ?? throw new EffectNotCompilable(EffectCompilationRefusal::UnsupportedNode, 'conditional:look_back'), null];
        }

        $kind = is_string($condition['kind'] ?? null) ? $condition['kind'] : 'malformed';

        if ($kind === 'existence') {
            return $this->existencePredicate($condition, $bindings);
        }

        // 359.3.f.1 — « *if I'm at a battlefield* » interroge la SOURCE et non le Board, et
        // les trois noms que ce lecteur connaît étaient déjà écrits pour un modificateur de coût
        // ({@see SourceConditionShape} `#deux-sujets`). Le prédicat ne dépend d'aucune liaison : son
        // sujet est celui de la capacité, que `EffectExecutor` passe déjà.
        // <a id="letat-dune-cible"></a>
        // 423 / 359.3.e.14 (task-157) — « *choose an enemy unit. If IT is stunned, kill it.
        // Otherwise, stun it* » (`Solari Chief`) : l'état binaire se lit sur l'objet qu'un pas
        // ANTÉRIEUR a désigné (355.15), au moment de la résolution — le même prédicat que pour la
        // source ({@see SubjectHasState}), posé sur le rang lié. Une cible qui n'est plus sur le
        // Board ne porte plus d'état (359.3.e.12) : le prédicat répond non, et la branche `else`
        // vise un objet absent, donc elle est ignorée à son tour (359.3.e.6).
        $boundState = $this->boundStatePredicate($condition, $bindings) ?? $this->boundEquippedPredicate($condition, $bindings);

        if ($boundState !== null) {
            return $boundState;
        }

        if (SourceConditionShape::reads($condition)) {
            try {
                return [SourceConditionShape::read($condition), null];
            } catch (UnreadableExistence $refusal) {
                throw new EffectNotCompilable(
                    EffectCompilationRefusal::UnsupportedNode,
                    'conditional:' . $refusal->detail,
                );
            }
        }

        // 108.7 / 142.4.b — une COMPARAISON de statistique. Ce lecteur n'a qu'un appelant, et c'est
        // une borne de la 476 ({@see ComparisonConditionShape} `#un-seul-appelant`).
        if (ComparisonConditionShape::reads($condition)) {
            try {
                return [ComparisonConditionShape::read($condition, $this->printed, $this->might), null];
            } catch (UnreadableExistence $refusal) {
                throw new EffectNotCompilable(
                    EffectCompilationRefusal::UnsupportedNode,
                    'conditional:comparison:' . $refusal->detail,
                );
            }
        }

        // 740 — un « et » / « ou » de conditions. Il ne lit AUCUN plateau : ce qui compose une
        // condition refusée reste refusé **sous le nom de celle-ci**, donc le compte du backlog
        // continue de désigner le travail réel plutôt que l'enveloppe.
        if ($kind === 'logical') {
            return [$this->logicalPredicate($condition, $bindings), null];
        }

        // 469.1 — « *within N points of the Victory Score* » : les deux nombres viennent du plateau,
        // la carte n'apporte que la distance ({@see OpponentIsNearVictory} `#une-distance-et-pas-un-seuil`).
        if ($kind === 'within_range') {
            return [$this->nearVictoryPredicate($condition), null];
        }

        // 359.3.e.14 / 355.9 — « *if it's a gear* » : l'objet qu'un pas ANTÉRIEUR a nommé
        // satisfait-il ce filtre ? Le quatrième genre de condition de ce moteur
        // ({@see BoundObjectMatches} `#le-quatrieme-genre`).
        if ($kind === self::MATCHES_FILTER) {
            return $this->boundFilterPredicate($condition, $bindings);
        }

        // 356.4.f.1 — « *If you paid the additional cost, …* ». Elle ne pose aucune question au
        // plateau : ce qu'elle lit est la DÉCISION de l'étape 2, portée par le fait `card_played`
        // (schéma 1.53, {@see AdditionalCostWasPaid} `#pourquoi-un-fait`). Son `of` ne dit rien
        // qu'elle lise — la 356.2.b.1 nomme le joueur qui joue la carte, et c'est le contrôleur de
        // l'item : un sujet rendu ici affirmerait un antécédent que la carte n'écrit pas.
        if ($kind === 'named' && ($condition['conditionId'] ?? null) === self::PAID_ADDITIONAL_COST) {
            return [new AdditionalCostWasPaid(), null];
        }

        // 812.1.c (task-158) — la condition d'un `[Legion]` posée sur une instruction
        // ({@see LegionAbility} `#kill-it-now-instead`) : le registre du tour du contrôleur, le MÊME
        // lecteur que celui d'une passive ({@see TurnHistoryConditionShape}).
        if ($kind === 'named' && ($condition['conditionId'] ?? null) === LegionAbility::CONDITION) {
            try {
                return [TurnHistoryConditionShape::read($condition), null];
            } catch (UnreadableExistence $refusal) {
                throw new EffectNotCompilable(EffectCompilationRefusal::UnsupportedNode, 'conditional:' . $refusal->detail);
            }
        }

        // Le `named` porte son identifiant, parce que c'est LUI qui dit le travail : `is_mighty`
        // demande le résolveur (708), `is_empowered` un compteur que rien ne pose (830).
        $detail = $kind === 'named' && is_string($condition['conditionId'] ?? null)
            ? 'named:' . $condition['conditionId']
            : $kind;

        // Un `event_occurred` de même : l'événement nommé dit s'il existe un fait du tour à lire.
        if ($kind === 'event_occurred' && is_string($condition['eventId'] ?? null)) {
            $detail = 'event_occurred:' . $condition['eventId'];
        }

        throw new EffectNotCompilable(EffectCompilationRefusal::UnsupportedNode, 'conditional:' . $detail);
    }

    /**
     * <a id="matches-filter-lie"></a>
     * **359.3.e.14 / 355.9 — « *if it's a gear* », « *if it was an enemy unit* »** (task-127).
     *
     * ```
     * 359.3.e.14. Some instructions may reference Game Objects affected by … other instructions in
     *             a card. The referenced and referencing instructions are called "linked
     *             instructions."
     * ```
     *
     * Le sujet est un **RANG** et jamais une instance ({@see ConditionalInstruction} `#le-sujet`),
     * et le filtre est lu par {@see MatchesFilterShape} — un lecteur à lui, parce qu'un objet déjà
     * nommé n'a ni population ni zone à décrire (`#pourquoi-un-lecteur-a-lui`).
     *
     * **Trois refus de FORME, chacun nommant ce qu'il faudrait** :
     *
     * | Ce que le nœud porte | Refus | Ce qu'il demanderait |
     * |---|---|---|
     * | un `of.role` autre que `target_binding` | `matches_filter:of:{rôle}` | un sujet que rien ne désigne — la source (359.3.f.1) est déjà lue par {@see SourceConditionShape} |
     * | une liaison que la table ne connaît pas | `matches_filter:unbound` | la 359.3.e.14 dit « *earlier* » : une référence en AVANT ne se résout pas |
     * | un `filter` absent | `matches_filter:filter:none` | un filtre vide qualifierait tout, donc rendrait la condition toujours vraie |
     *
     * @param array<string, mixed> $condition
     * @param array<string, int>   $bindings
     *
     * @return array{BoardPredicate, int|null}
     *
     * @throws EffectNotCompilable
     */
    private function boundFilterPredicate(array $condition, array $bindings): array
    {
        $of = $condition['of'] ?? null;
        $binding = $this->referencedBinding($of, self::TARGET_BINDING_ROLE);

        if ($binding === null) {
            $role = is_array($of) && is_string($of['role'] ?? null) ? $of['role'] : 'none';

            throw new EffectNotCompilable(
                EffectCompilationRefusal::UnsupportedNode,
                'conditional:matches_filter:of:' . $role,
            );
        }

        $rank = $bindings[$binding] ?? null;

        if ($rank === null) {
            // 359.3.e.14 — la table ne regarde jamais en avant : une référence à un pas qui n'a pas
            // encore été poussé ne désigne rien.
            throw new EffectNotCompilable(
                EffectCompilationRefusal::UnsupportedNode,
                'conditional:matches_filter:unbound',
            );
        }

        $filter = $condition['filter'] ?? null;

        if (!is_array($filter)) {
            throw new EffectNotCompilable(
                EffectCompilationRefusal::UnsupportedNode,
                'conditional:matches_filter:filter:none',
            );
        }

        try {
            $requirement = MatchesFilterShape::read($filter);
        } catch (UnreadableExistence $refusal) {
            throw new EffectNotCompilable(
                EffectCompilationRefusal::UnsupportedNode,
                'conditional:matches_filter:' . $refusal->detail,
            );
        }

        // **Ce qui est rendu est le RANG et jamais l'instance** : c'est `#le-sujet-revele`, au site
        // qui a les pas sous la main, qui décide ensuite si « elle » se relit du dessus du deck ou
        // se lit dans la table de la 355.15.
        return [new BoundObjectMatches($requirement, new BoardPopulation($this->printed)), $rank];
    }

    /**
     * **469.1 — « *within N points of the Victory Score* »**, ou un refus qui nomme la forme.
     *
     * Les trois champs sont vérifiés plutôt que supposés : la **statistique** lue doit être les
     * points, la **portée** un adversaire (`OpponentIsNearVictory` `#un-seul-adversaire`), et le
     * repère le **Victory Score** — « *within 3 of MY points* » serait une autre question, et
     * aucune carte ne l'écrit.
     *
     * @param array<string, mixed> $condition
     *
     * @throws EffectNotCompilable
     */
    private function nearVictoryPredicate(array $condition): BoardPredicate
    {
        // {@see NearVictoryShape} `#deux-appelants` — le lecteur est partagé avec la remise de coût.
        try {
            return NearVictoryShape::read($condition, $this->printed);
        } catch (UnreadableExistence $refusal) {
            throw new EffectNotCompilable(
                EffectCompilationRefusal::UnsupportedNode,
                'conditional:within_range:' . $refusal->detail,
            );
        }
    }

    /**
     * <a id="logical"></a>
     * **740 — un « et » / « ou » de conditions**, composé par {@see AllOf} / {@see AnyOf}.
     *
     * <a id="le-nom-du-membre-gagne"></a>
     * ## Ce qui compose une condition refusée reste refusé SOUS LE NOM DE CELLE-CI
     *
     * Le refus d'un membre remonte **tel quel**, sans être ré-enveloppé sous `conditional:logical` :
     * c'est ce qui garde le backlog utile. Une carte dont le « ou » porte un `is_attacker` doit se
     * compter sous `conditional:named:is_attacker` — le travail qui la débloquerait — et non sous
     * une enveloppe qui ne dit rien de ce qu'il faut écrire. C'est la discipline de
     * `#existence-par-forme` appliquée à une composition.
     *
     * **Une LIAISON dans un membre est refusée** : `predicate()` rend un prédicat **et** le rang
     * dont il parle (359.3.e.14), or une composition n'a qu'un rang à rendre. Deux membres liés à
     * deux instructions différentes n'en auraient pas un seul, et en choisir un tairait l'autre.
     * Aucune carte du corpus ne l'écrit.
     *
     * @param array<string, mixed> $condition
     * @param array<string, int>   $bindings
     *
     * @throws EffectNotCompilable
     */
    private function logicalPredicate(array $condition, array $bindings): BoardPredicate
    {
        $members = [];

        foreach (is_array($condition['conditions'] ?? null) ? $condition['conditions'] : [] as $member) {
            [$predicate, $binding] = $this->predicate($member, $bindings);

            if ($binding !== null) {
                throw new EffectNotCompilable(
                    EffectCompilationRefusal::UnsupportedNode,
                    'conditional:logical:binding',
                );
            }

            $members[] = $predicate;
        }

        if ($members === []) {
            throw new EffectNotCompilable(EffectCompilationRefusal::UnsupportedNode, 'conditional:logical:empty');
        }

        return match ($condition['op'] ?? null) {
            'and' => new AllOf($members),
            'or' => new AnyOf($members),
            default => throw new EffectNotCompilable(
                EffectCompilationRefusal::UnsupportedNode,
                'conditional:logical:op:' . (is_string($condition['op'] ?? null) ? $condition['op'] : 'none'),
            ),
        };
    }

    /**
     * <a id="si-ca-la-tue"></a>
     * **« *If this kills it* » — les Lethal Damage de l'objet LIÉ** (323.5, 359.3.e.14, task-144).
     *
     * La grammaire écrit la phrase en existence NIÉE de l'objet qu'un pas antérieur a frappé
     * (`InEffectConditionParser`, « *it no longer exists* ») ; la 321 interdit le Cleanup pendant la
     * résolution, donc ce qui se lit est la condition de la 323.5 et non la mort
     * ({@see BoundObjectHasLethalDamage} `#la-mort-na-pas-encore-eu-lieu`).
     *
     * **La forme est vérifiée champ par champ**, parce qu'une existence d'objet lié qui dirait autre
     * chose — non niée, filtrée, ou à une zone — n'a aucun occupant et ne veut pas dire « tué » :
     * elle garde le refus `conditional:existence:reference`. `Smite` ne passe plus par ici depuis
     * que sa grammaire écrit le Replacement retardé qu'elle imprime (390.3, `SequenceEffectParser`
     * `splitIfItWouldDieThisTurn()`).
     *
     * @param array<string, mixed> $condition
     * @param array<string, mixed> $target
     * @param array<string, int>   $bindings
     *
     * @return array{BoardPredicate, int|null}
     *
     * @throws EffectNotCompilable
     */
    private function killedBoundObject(array $condition, array $target, array $bindings): array
    {
        $binding = $this->referencedBinding($target, self::TARGET_BINDING_ROLE, nested: true);
        $filter = $target['filter'] ?? [];

        if (($condition['negated'] ?? null) !== true || $binding === null
            || ($filter !== [] && $filter !== (object) []) || ($target['zone'] ?? null) !== null
        ) {
            throw $this->existenceRefusal('reference');
        }

        $rank = $bindings[$binding] ?? null;

        if ($rank === null) {
            // 359.3.e.14 — la table ne regarde jamais en avant.
            throw $this->existenceRefusal('reference:unbound');
        }

        return [new BoundObjectHasLethalDamage($this->might), $rank];
    }

    /**
     * **740.2.a — « *alone* »**, la seule `existence` que ce moteur sache évaluer aujourd'hui.
     *
     * <a id="alone"></a>
     * ## La forme, et pourquoi c'est celle-là
     *
     * Une existence **NIÉE** d'unité amie, `excludes` retirant le sujet, à la Location de ce même
     * sujet : c'est mot pour mot « *there are no other friendly units at the same location* ». La
     * grammaire l'écrit ainsi pour le mot `alone` comme pour la périphrase d'`En Garde` (« *the only
     * unit you control there* »), ce que la task-27 a mesuré avant de la produire.
     *
     * **Les deux références doivent citer la MÊME liaison** — celle qu'on exclut et celle dont on
     * lit la Location. Deux liaisons différentes diraient « *aucune unité amie autre que X à
     * l'endroit de Y* », qui n'est pas la 740.2.a et qu'aucune carte n'écrit.
     *
     * <a id="existence-par-forme"></a>
     * ## Et une SECONDE depuis la tranche 2 : « *your Champion Zone is empty* » (108.3)
     *
     * `ChampionZoneIsEmpty` `#pourquoi-celle-la` dit ce qui la sépare des seize autres : elle ne
     * demande ni un **type**, ni un **tag**, ni un **compte** — seulement si une zone contient une
     * carte, ce qu'un plateau sait sans corpus.
     *
     * **Tout le reste est refusé avec un détail qui dit son travail**, et c'est ce que la tranche 2
     * ajoute de plus visible : `conditional:existence` comptait 18 cartes sous un seul mot.
     *
     * | Détail du refus | Corpus | Ce qu'il demanderait |
     * |---|---|---|
     * | `conditional:existence:count` | 8 | `at_least` / `exactly` — un **nombre** d'objets, jamais une présence |
     * | `conditional:existence:named_conditions` | 5 | un état nommé (`is_at_my_battlefield`, `is_empowered`, `is_hidden_facedown`) sans producteur |
     * | `conditional:existence:tags` | 2 | un **tag** du corpus (`Poro`, `Mech`), que `Game/` ne lit pas |
     * | `conditional:existence:reference` | 2 | « *if this kills it* » — une référence à la Game Action elle-même (359.3.e.14.b) |
     * | `conditional:existence:zone:{id}` | — | une autre zone que la Champion Zone |
     * | `conditional:existence:type:{id}` | — | un type que le plateau ne distingue pas d'un autre |
     *
     * @param array<string, mixed> $condition
     * @param array<string, int>   $bindings
     *
     * @return array{BoardPredicate, int|null}
     *
     * @throws EffectNotCompilable
     */
    private function existencePredicate(array $condition, array $bindings): array
    {
        $target = is_array($condition['target'] ?? null) ? $condition['target'] : [];
        $filter = is_array($target['filter'] ?? null) ? $target['filter'] : [];

        // 359.3.e.14.b — « *if this kills it* » ne parle pas d'une population mais du **geste** qui
        // vient d'avoir lieu, et la règle distingue les deux en toutes lettres.
        if (($target['reference'] ?? null) !== null) {
            return $this->killedBoundObject($condition, $target, $bindings);
        }

        // 359.3.e.14 (task-183) — « *at THAT battlefield* » : la Location qu'un rang antérieur a
        // nommée ({@see AtTheBoundLocation} `#le-lieu-du-rang-lie`).
        $boundLocation = $this->referencedBinding($target['zone']['location']['reference'] ?? null, self::TARGET_BINDING_ROLE);

        if ($boundLocation !== null && ($target['zone']['zoneId'] ?? null) === self::BATTLEFIELD_ZONE) {
            return $this->atTheBoundLocation($condition, $boundLocation, $bindings);
        }

        // 427.3 (task-186) — « *if there are four spells banished with me* » (`Virtuoso`) : un compte
        // au Bannissement de ce que la SOURCE a banni ({@see BanishedWithTheSource}).
        if (($filter['namedConditions'] ?? null) === [self::BANISHED_WITH_ME]) {
            return [$this->banishedWithMe($condition, $target, $filter), null];
        }

        // 423.1.a / 414.1 / 415.2 — un ÉTAT binaire, et depuis la task-84 un COMPTE (`at_least`,
        // `exactly`, `at_most`) : les deux se lisent AVANT le refus groupé, parce que ce sont les
        // seules formes qu'un plateau sache trancher sans corpus ni compteur
        // ({@see ExistenceConditionShape} `#deux-questions-un-lecteur`). Tout autre prédicat garde
        // son refus par son nom.
        if (ExistenceConditionShape::reads($condition)) {
            return $this->existenceStatePredicate($condition);
        }

        foreach (['tags', 'lacksTags', 'namedConditions', 'lacksNamedConditions', 'hasKeywordIds', 'statComparisons'] as $field) {
            if (($filter[$field] ?? []) !== []) {
                throw $this->existenceRefusal($field === 'namedConditions' ? 'named_conditions' : $field);
            }
        }

        // 108.3 — la zone décide avant le reste : « *if it is empty* » ne compte aucune population.
        if (($target['zone']['zoneId'] ?? null) === ZoneId::ChampionZone->value) {
            return $this->championZonePredicate($condition, $target);
        }

        // 355.13 / 355.11 — `at_least` et `exactly` demandent un NOMBRE, pas une présence, et la
        // 740.2.a n'en connaît aucun : « *no other friendly units* » est zéro par définition.
        // Un determiner ABSENT n'est pas un compte pour autant : c'est une forme qu'on ne
        // reconnaît pas, et la dire « compte » enverrait chercher le mauvais travail.
        $determiner = $target['determiner'] ?? null;

        if (!is_string($determiner)) {
            throw $this->existenceRefusal('shape');
        }

        if (!in_array($determiner, ['each', 'a'], true)) {
            throw $this->existenceRefusal('count');
        }

        return $this->aloneOrRefuse($condition, $target, $filter, $bindings);
    }

    /**
     * <a id="bannies-avec-moi"></a>
     * **427.3 — « *four spells banished with me* »** (`Virtuoso`, task-186) : un compte (`exactly` /
     * `at_least` / `at_most`, 355.11) des cartes du Bannissement de son contrôleur que la source a
     * bannies, un seul type au plus. Toute autre clause du filtre refuse par son nom.
     *
     * @param array<string, mixed> $condition
     * @param array<string, mixed> $target
     * @param array<string, mixed> $filter
     *
     * @throws EffectNotCompilable
     */
    private function banishedWithMe(array $condition, array $target, array $filter): BanishedWithTheSource
    {
        foreach ($filter as $field => $value) {
            if (!in_array($field, ['cardTypeIds', 'namedConditions'], true) && $value !== null && $value !== []) {
                throw $this->existenceRefusal('banished_with_me:'.$field);
            }
        }

        $types = is_array($filter['cardTypeIds'] ?? null) ? array_values($filter['cardTypeIds']) : [];
        $quantity = is_array($target['quantity'] ?? null) ? $target['quantity'] : [];
        $comparison = CountComparison::tryFrom(is_string($target['determiner'] ?? null) ? $target['determiner'] : '');

        if (count($types) > 1 || ($condition['negated'] ?? false) !== false || $comparison === null
            || ($quantity['kind'] ?? null) !== 'constant' || !is_int($quantity['amount'] ?? null)
            || ($target['zone']['zoneId'] ?? null) !== ZoneId::Banishment->value
            || ($target['zone']['owner']['role'] ?? null) !== 'controller'
        ) {
            throw $this->existenceRefusal('banished_with_me:shape');
        }

        return new BanishedWithTheSource(
            $this->printed,
            is_string($types[0] ?? null) ? $types[0] : null,
            $comparison,
            $quantity['amount'],
        );
    }

    /**
     * **740.2.a** — la forme `alone` et rien d'autre (`#alone`).
     *
     * @param array<string, mixed> $condition
     * @param array<string, mixed> $target
     * @param array<string, mixed> $filter
     * @param array<string, int>   $bindings
     *
     * @return array{BoardPredicate, int|null}
     *
     * @throws EffectNotCompilable
     */
    private function aloneOrRefuse(array $condition, array $target, array $filter, array $bindings): array
    {
        // 740.1.a — « *friendly* », relatif au contrôleur de l'item ; et 740.2.a compte des UNITÉS.
        if (($condition['negated'] ?? null) !== true
            || ($target['determiner'] ?? null) !== 'each'
            || ($filter['controller'] ?? null) !== 'friendly'
            || ($filter['cardTypeIds'] ?? null) !== ['unit']
        ) {
            throw $this->existenceRefusal('shape');
        }

        $excluded = $this->referencedBinding($filter['excludes'] ?? null, 'target_binding');
        $located = $this->referencedBinding(
            (is_array($target['zone'] ?? null) ? $target['zone'] : [])['location'] ?? null,
            'location_of_binding',
            nested: true,
        );

        if ($excluded === null || $excluded !== $located || !isset($bindings[$excluded])) {
            throw $this->existenceRefusal('shape');
        }

        return [new UnitIsAlone($this->might), $bindings[$excluded]];
    }

    /**
     * **108.3** — « *your Champion Zone is empty* » (`ChampionZoneIsEmpty`).
     *
     * @param array<string, mixed> $condition
     * @param array<string, mixed> $target
     *
     * @return array{BoardPredicate, int|null}
     *
     * @throws EffectNotCompilable
     */
    private function championZonePredicate(array $condition, array $target): array
    {
        // « *empty* » est une existence NIÉE, sans population à filtrer : un `each` ou un type
        // ferait de la question un compte, que `#existence-par-forme` refuse ailleurs.
        if (($condition['negated'] ?? null) !== true || ($target['determiner'] ?? null) !== 'a') {
            throw $this->existenceRefusal('zone:' . ZoneId::ChampionZone->value);
        }

        // 108.3.d — « *your* » : la zone du contrôleur de l'item, et jamais celle d'en face.
        if (($target['zone']['owner']['role'] ?? null) !== 'controller') {
            throw $this->existenceRefusal('zone:' . ZoneId::ChampionZone->value);
        }

        return [new ChampionZoneIsEmpty(), null];
    }

    /**
     * <a id="existence-detat"></a>
     * **423.1.a / 414.1** — « *if an opponent controls a stunned unit* » : la forme est lue par
     * {@see ExistenceConditionShape}, partagée avec les deux autres appelants de la même grammaire
     * (`#trois-appelants`), et ce qu'elle refuse est **renommé** sous la famille de ce compilateur.
     *
     * @param array<string, mixed> $condition
     *
     * @return array{BoardPredicate, int|null}
     *
     * @throws EffectNotCompilable
     */
    private function existenceStatePredicate(array $condition): array
    {
        try {
            return [ExistenceConditionShape::read($condition, $this->printed), null];
        } catch (UnreadableExistence $refusal) {
            throw $this->existenceRefusal($refusal->detail);
        }
    }

    /**
     * `#le-lieu-du-rang-lie` — un compte posé à la Location qu'un rang antérieur a nommée, le rang
     * devenant le SUJET de la condition ({@see AtTheBoundLocation}).
     *
     * @param array<string, mixed> $condition
     * @param array<string, int>   $bindings
     *
     * @return array{BoardPredicate, int}
     *
     * @throws EffectNotCompilable
     */
    private function atTheBoundLocation(array $condition, string $binding, array $bindings): array
    {
        $rank = $bindings[$binding] ?? throw $this->existenceRefusal('zone:location:unbound');
        // La Location liée est bornée comme celle d'un fait (`CountMatches` `#le-lieu-du-fait`) : la
        // clause est relue par le lecteur partagé avec le rôle qui le lui dit.
        $condition['target']['zone']['location'] = ['reference' => ['role' => 'event_param']];

        try {
            $population = ExistenceConditionShape::read($condition, $this->printed, readsTheEventsLocation: true);
        } catch (UnreadableExistence $refusal) {
            throw $this->existenceRefusal($refusal->detail);
        }

        if (!$population instanceof EventLocatedPredicate) {
            throw $this->existenceRefusal('zone:location:not_a_count');
        }

        return [new AtTheBoundLocation($population), $rank];
    }

    /** Un refus d'`existence` qui NOMME la forme (`#existence-par-forme`). */
    private function existenceRefusal(string $detail): EffectNotCompilable
    {
        return new EffectNotCompilable(
            EffectCompilationRefusal::UnsupportedNode,
            'conditional:existence:' . $detail,
        );
    }

    /**
     * Le `bindingId` qu'une référence cite, quand elle porte bien le rôle attendu.
     *
     * Deux formes dans l'artefact et une seule question : `excludes` porte la référence **à plat**,
     * une Location la porte sous un nœud de cible (`reference`). Le booléen dit laquelle, plutôt que
     * deux méthodes qui liraient la même clef.
     */
    private function referencedBinding(mixed $node, string $role, bool $nested = false): ?string
    {
        if (!is_array($node)) {
            return null;
        }

        $reference = $nested ? ($node['reference'] ?? null) : $node;

        if (!is_array($reference) || ($reference['role'] ?? null) !== $role) {
            return null;
        }

        return is_string($reference['targetBindingId'] ?? null) ? $reference['targetBindingId'] : null;
    }

    /**
     * **359.3.e.14** — ce pas vise-t-il la cible d'un pas ANTÉRIEUR, plutôt que la sienne ?
     *
     * La forme est celle qu'écrit `TargetNodeFactory::forReference()` : `determiner: self`, aucun
     * filtre, aucune zone, et une `reference` de rôle `target_binding`. C'est le « *it* » de la
     * règle, et il ne pose aucune question de la 355.8 — la cible est déjà choisie et figée (355.15).
     *
     * <a id="deux-ecritures"></a>
     * **La grammaire écrit la même chose de DEUX façons**, et le second lecteur existe pour la
     * raison qui a donné trois écritures à `predictCount()` (`#combien-de-cartes`) : `determiner: a`
     * avec un filtre dont **chaque champ est vide**, ce qu'écrit une clause qui redit son antécédent
     * par un article (« *…and they discard **that card*** », 424.3.a). Un filtre à clefs présentes
     * et vides ne dit rien de plus qu'un filtre absent — la comparaison est donc faite sur les
     * VALEURS et non sur la présence des clefs, sans quoi les deux écritures diraient deux choses.
     *
     * **Ce qui reste distinct est le `determiner` qui COMPTE** : un `exactly`, un `up_to` ou une
     * `quantity` posée décrivent une population, pas un antécédent, et retombent sur
     * `requirement()` comme avant.
     *
     * Rend `null` dès que la forme diffère, ou que la liaison n'est pas connue : l'appelant retombe
     * alors sur `requirement()`, dont le refus `…:reference` compte déjà ces cas.
     *
     * @param array<string, int> $bindings
     */
    /**
     * <a id="lobjet-du-fait-est-lantecedent"></a>
     * **383.4.a — ce pas vise-t-il l'OBJET que le FAIT nommait, plutôt qu'une cible à lui ?**
     *
     * ```
     * 383.4.a. … the object that the event happened to …
     * 355.12.  … all choices are considered targeted and chosen independently …
     * ```
     *
     * « *When a unit you control becomes [Mighty], you may pay [Order] to ready **it*** »
     * (`Fiora, Worthy`), « *When you buff a friendly unit, … ready **it*** » (`Mistfall`),
     * « *When a player plays a unit here, they may pay [1] to [Buff] **it*** »
     * (`Valley of Idols`). Le pronom n'ouvre **aucune question de la 355.8** : l'objet est celui
     * auquel le fait est arrivé, déjà connu quand la capacité part.
     *
     * <a id="deux-ecritures-un-antecedent"></a>
     * **La grammaire l'écrit de DEUX façons, et les deux disent le même objet** — mesuré sur les
     * trois cartes : `{role: target_binding, targetBindingId: 'trigger_subject'}` redit le SUJET du
     * déclencheur, `{role: event_param, eventParam: card|unit}` nomme l'objet du fait. Elles sont
     * lues ensemble parce qu'elles décrivent la même chose ; les séparer aurait donné deux champs
     * sur `EffectStep` pour un antécédent unique.
     *
     * **`trigger_subject` n'est PAS une liaison de pas** : {@see self::push()} ne retient que les
     * `bindingId` d'une cible, et le sujet d'un déclencheur n'est le choix d'aucun rang — c'est
     * pourquoi `boundToStep()` rendait `null` et l'appelant refusait sur `determiner:self`.
     *
     * **Tout autre `eventParam` garde son refus par son nom** : `controller`, `chooser` et
     * `player` nomment un SIÈGE et non un objet (`#le-siege-du-fait-accomplit-ce-pas`), et
     * `to_location` / `battlefield` nomment un LIEU, lu ailleurs (`#trois-destinations-de-plus`).
     *
     * @return bool `true` quand la forme correspond ; l'appelant retombe sinon sur `requirement()`
     */
    private function targetsTheEventObject(mixed $target): bool
    {
        if (!is_array($target) || !$this->isPlainAntecedent($target)) {
            return false;
        }

        $reference = is_array($target['reference'] ?? null) ? $target['reference'] : [];
        $role = $reference['role'] ?? null;

        if ($role === self::TARGET_BINDING_ROLE) {
            return ($reference['targetBindingId'] ?? null) === self::TRIGGER_SUBJECT_BINDING;
        }

        // <a id="le-it-nu"></a>
        // 390.2 / 359.3.f.3 (task-169) — « *When a friendly unit is played this turn, buff IT* »
        // (`Rally the Troops`) : la grammaire écrit l'antécédent d'un déclencheur RETARDÉ sans
        // `eventParam` — `{role: event_param}` nu, « l'objet auquel le fait surveillé est arrivé »
        // (`ReplacementAbilityParser`). C'est l'objet que l'entrée a admis et que l'item porte
        // (`RiftboundTriggerDetector::delayedFirings()`), le même que `card` nomme.
        return $role === self::EVENT_PARAM_ROLE
            && (!array_key_exists('eventParam', $reference)
                || in_array($reference['eventParam'], self::EVENT_OBJECT_PARAMS, true));
    }

    /**
     * La forme d'un « *it* » : un antécédent, jamais une population.
     *
     * C'est le contrôle que {@see self::boundToStep()} fait déjà et dans les mêmes termes
     * (`#deux-ecritures`) — un `determiner` qui ne compte pas, aucune `quantity`, aucune `zone`,
     * et un filtre dont **chaque champ est vide**. Il est extrait parce que deux lecteurs le font
     * désormais, et deux copies auraient divergé au premier champ ajouté à une clause.
     *
     * @param array<string, mixed> $target
     */
    private function isPlainAntecedent(array $target): bool
    {
        if (!in_array($target['determiner'] ?? null, [self::SELF_DETERMINER, self::SUPPORTED_DETERMINER], true)
            || ($target['quantity'] ?? null) !== null
            || ($target['zone'] ?? null) !== null
        ) {
            return false;
        }

        foreach (is_array($target['filter'] ?? null) ? $target['filter'] : [] as $value) {
            if (($value ?? []) !== [] && $value !== null) {
                return false;
            }
        }

        return true;
    }

    /**
     * <a id="le-siege-du-fait-accomplit-ce-pas"></a>
     * **411.1 / 411.4 — ce pas est-il accompli par le siège qui a produit le FAIT ?**
     *
     * La forme lue est le `source` du nœud, sous les **trois** écritures que le corpus emploie pour
     * dire la même chose : `{role: any_player}` (`Star Spring`), `{role: event_param, eventParam:
     * controller}` (`Valley of Idols`) et `{role: event_param, eventParam: chooser}`
     * (`The Dreaming Tree`). Les trois nomment « *they* », c'est-à-dire le siège du fait — et c'est
     * la RÈGLE qui les réunit, pas une commodité : la 411.4 fait d'un « *when **you** …* » un fait
     * dont le responsable est nommé, et ces cartes disent « *when **a player** …* ».
     *
     * **Un effet que ce moteur ne sait pas faire accomplir par ce siège-là est refusé PAR SON NOM**
     * ({@see ExecutableEffect} `#par-le-siege-du-fait`), la discipline d'`actingSeatStep()` : le
     * laisser passer ferait agir le contrôleur du Battlefield, c'est-à-dire quelqu'un que la carte
     * ne nomme pas une fois sur deux.
     *
     * @param array<string, mixed> $node
     *
     * @throws EffectNotCompilable
     */
    private function performedByPlayerOfEvent(array $node, string $effectId, ExecutableEffect $effect): bool
    {
        $source = $node['source'] ?? null;

        if (!is_array($source)) {
            return false;
        }

        $role = is_string($source['role'] ?? null) ? $source['role'] : 'malformed';
        $names = $role === self::ANY_PLAYER_ROLE
            || ($role === self::EVENT_PARAM_ROLE
                && in_array($source['eventParam'] ?? null, self::EVENT_SEAT_PARAMS, true));

        if (!$names) {
            return false;
        }

        if (!$effect->performedByPlayerOfEvent()) {
            throw new EffectNotCompilable(
                EffectCompilationRefusal::UnsupportedField,
                $effectId . '.source:player_of_event',
            );
        }

        return true;
    }

    /**
     * **359.3.e.14 — le RANG du pas antérieur que ce « *it* » désigne**, ou `null`
     * (`#deux-ecritures`).
     *
     * @param array<string, int> $bindings
     */
    private function boundToStep(mixed $target, array $bindings): ?int
    {
        if (!is_array($target)
            || !in_array($target['determiner'] ?? null, [self::SELF_DETERMINER, self::SUPPORTED_DETERMINER], true)
            || ($target['quantity'] ?? null) !== null
        ) {
            return null;
        }

        $filter = is_array($target['filter'] ?? null) ? $target['filter'] : [];

        foreach ($filter as $value) {
            if (($value ?? []) !== [] && $value !== null) {
                return null;
            }
        }

        if (($target['zone'] ?? null) !== null) {
            return null;
        }

        $bindingId = $this->referencedBinding($target['reference'] ?? null, 'target_binding');

        return $bindingId === null ? null : ($bindings[$bindingId] ?? null);
    }

    /**
     * <a id="le-type-qui-departage"></a>
     * **359.3.e.14 — « *give THAT UNIT +[M]* » : une liaison qui recopie le SEUL type de son antécédent**
     * (`Riposte`, task-170). Deux `choose` précèdent — une unité, un sort — et chaque pronom porte le
     * type qui départage (`docs/CARDAST.md` « Deux `Choose` ne sont pas forcément ambigus »). Un filtre
     * qui ne dit QUE des types redit l'objet lié sans rien ajouter ; tout autre champ rend `null` et
     * garde le refus `:reference`.
     *
     * @param array<string, int> $bindings
     */
    private function typedBinding(mixed $target, array $bindings): ?int
    {
        if (!is_array($target) || ($target['determiner'] ?? null) !== self::SUPPORTED_DETERMINER
            || ($target['quantity'] ?? null) !== null || ($target['zone'] ?? null) !== null
        ) {
            return null;
        }

        foreach (is_array($target['filter'] ?? null) ? $target['filter'] : [] as $field => $value) {
            if ($field !== 'cardTypeIds' && $value !== null && $value !== []) {
                return null;
            }
        }

        $bindingId = $this->referencedBinding($target['reference'] ?? null, self::TARGET_BINDING_ROLE);

        return $bindingId === null ? null : ($bindings[$bindingId] ?? null);
    }

    /**
     * <a id="quelle-action-a-produit-la-liaison"></a>
     * **La Game Action du pas LIÉ**, ou `null` quand il n'y a aucune liaison.
     *
     * Son unique lecteur est la 419.3 : « *Banish a friendly unit, THEN play it* » ne se compile
     * que si le pas lié est bien un `banish` (427.4.a), sans quoi la zone d'origine serait
     * SUPPOSÉE — une carte liée à un `kill` se rejouerait depuis le Trash sans que rien ne l'ait
     * dit ({@see PlayEffectShape} `#la-carte-quun-banish-vient-de-poser`).
     *
     * Un pas dont l'instruction n'est pas une Game Action — un `conditional`, un `modifier`, une
     * désignation — rend `null` comme s'il n'y avait aucune liaison : la question ne se pose que
     * pour un handler du vocabulaire fermé.
     *
     * @param array<string, int> $bindings
     * @param list<EffectStep>   $steps
     */
    private function boundEffect(mixed $target, array $bindings, array $steps): ?ExecutableEffect
    {
        $rank = $this->boundToStep($target, $bindings);
        $bound = $rank === null ? null : ($steps[$rank] ?? null);
        $effect = $bound?->effect;

        return $effect instanceof ExecutableEffect ? $effect : null;
    }

    /**
     * `#la-seconde-designation` — la ZONE où la désignation du rang lié a cherché, ou `null` quand le
     * rang lié n'est pas une désignation hors Board.
     *
     * @param array<string, int> $bindings
     * @param list<EffectStep>   $steps
     */
    private function boundDesignationZone(mixed $target, array $bindings, array $steps): ?TargetZone
    {
        $rank = $this->boundToStep($target, $bindings);
        $bound = $rank === null ? null : ($steps[$rank] ?? null);

        return $bound?->effect instanceof DesignationInstruction ? $bound->requirement?->zone : null;
    }

    /**
     * **Un nœud `modifier` → un `EffectStep` de couche**, ou un refus qui NOMME ce qui a bloqué.
     *
     * <a id="modifier"></a>
     * ## Une seule forme passe, et elle est « *A unit gets +N [M] [this turn]* »
     *
     * ```
     * 477.3.a. This layer deals with the mathematics of increasing and decreasing the numeric
     *          values of the traits of Game Objects. Might Energy Cost Power Cost
     * 710.     Units on the board are evaluated according to their current Might.
     * ```
     *
     * `layer: arithmetic`, `attribute: might`, `operation: increase|decrease`, `amount` **constant**,
     * `duration: this_turn|permanent`, et une cible **unique** au sens de la 355.9 — la même forme
     * exactement que celle d'un `deal_damage`, et pour la même raison : c'est la seule question que
     * le producteur de la 355.8 sache poser.
     *
     * <a id="deux-couches"></a>
     * ## Et une SECONDE depuis la tranche 4 : « *give a unit [Assault 2] this turn* » (477.2)
     *
     * `layer: ability`, `operation: grant_keyword`, `grantedKeywordId` dans `MightKeyword`, la même
     * durée, la même cible, et un `amount` **facultatif** — un `[Assault]` nu vaut 1 (807.1.b.3).
     * Elle est traitée par une branche à elle (`abilityModifier()`) parce que ce qu'elle contrôle
     * n'est pas ce que l'autre contrôle : pas d'attribut, un mot-clef à la place, et l'implicite de
     * la 807.1.b.3 à résoudre.
     *
     * **Tout le reste est refusé avec un détail qui dit le travail**, jamais un `default`
     * silencieux. Ce que le corpus porte, et ce que chaque ligne demanderait :
     *
     * | Détail du refus | Motif | Ce qui le débloque |
     * |---|---|---|
     * | `modifier:layer:trait` | `unsupported_node` | la couche 477.1 — `set_trait`, `become_copy_of` (hors périmètre) |
     * | `modifier:attribute:…` | `unsupported_node` | un `bonus_damage` (713) ou un `might_bonus` (137) que rien ne lit |
     * | `modifier:limited` | `unsupported_node` | le **snapshotting** de la 477.3.b (`LayersResolver` `#snapshotting`) |
     * | `modifier:amount:stat_ref` | `unsupported_node` | une Might dérivée d'un autre objet, donc une lecture pendant la résolution |
     * | `modifier:amount:binary` / `:count` | `unsupported_node` | un montant dérivé du plateau, refusé comme celui d'un `draw` |
     * | `modifier:duration:while_condition` | `unsupported_node` | une durée qui se **réévalue**, donc le point fixe de la 476 avec un producteur |
     * | `modifier:duration:until_turn` | `unsupported_node` | un tour nommé, donc un compteur que rien ne porte (`this_combat` est lu depuis la task-159, 466.7.c) |
     * | `modifier:duration:while_attached` | `unsupported_node` | le handler `attach` (task à part) |
     * | `grant_keyword:ganking` / `:deflect` / `:tank` / `:temporary` / `:repeat` / `:flow` | `unsupported_keyword` | une permission de Move, un surcoût (356.2.a.2), une assignation (465.2.c), un Kill de fin de tour (816)… une task chacun |
     * | `grant_keyword:determiner:each` etc. | `targeting_effect` | comptés avec les autres cibles |
     *
     * **L'ordre des contrôles porte du sens** : la couche d'abord, parce qu'un `become_copy_of` doit
     * se lire « il manque la 477.1 » et non « il manque un attribut » — un refus plus profond est un
     * refus plus juste, et c'est ce que la 7b avait établi.
     *
     * @param array<string, mixed> $node
     * @param array<string, int>   $bindings les liaisons connues (`#liaisons`)
     *
     * @throws EffectNotCompilable
     */
    /**
     * **432 — « *Double a friendly unit's Might this turn* »**, compilé en un `+X [M]` dont le X se
     * lit sur l'objet modifié (`#le-double`).
     *
     * ```
     * 432.1.   Doubling is the act of increasing a numeric attribute by an amount equal to that
     *          attribute's current value.
     * 432.1.a. This creates an effect that modulates that attribute by that specific amount for the
     *          duration specified by the Game Effect that instructed the player to perform this
     *          action.
     * 432.2.   Doubling is a Limited Action.
     * ```
     *
     * **L'opération est une HAUSSE et le montant n'est pas ici** : la 432.1 dit « *increasing … by
     * an amount equal to that attribute's current value* », donc ce qui est compilé est
     * `Increase` plus une RECETTE, et le nombre se lit à l'application — le régime du snapshot de
     * la 477.3.b ({@see \App\Plugin\Riftbound\Game\Effect\EffectExecutor} `#le-double`).
     *
     * **La cible passe par `modifierOn()` et non par une seconde lecture** : les trois formes du
     * corpus sont celles qu'il lit déjà — la SOURCE (`Vi, Hotheaded`, 355.10.d), une cible
     * DÉCRITE (`Last Stand`, `Dominus`, 355.9) et une cible LIÉE (`Lotus Trap`, 355.15).
     *
     * **Ce qui reste refusé porte son nom** : un attribut qui n'est pas la Might
     * (`double:attribute:none` — `Lotus Trap` double des **dégâts** « *that would be dealt* »,
     * c'est-à-dire un Replacement de la 370 sans point d'interception), et un montant imprimé, que
     * la 432.1 interdit d'écrire.
     *
     * @param array<string, mixed> $node
     * @param array<string, int>   $bindings les liaisons connues (`#liaisons`)
     *
     * @throws EffectNotCompilable
     */
    private function doubleStep(array $node, array $bindings = []): EffectStep
    {
        // 477.3.a — la couche Arithmetic ne sait lire que la Might, la borne d'`arithmeticModifier()`
        // mot pour mot. `Lotus Trap` tombe ici : son `attribute` est nul parce que ce qu'elle
        // double n'est pas une caractéristique d'objet mais un ÉVÉNEMENT (370).
        if (($node['attribute'] ?? null) !== self::MIGHT_ATTRIBUTE) {
            throw new EffectNotCompilable(
                EffectCompilationRefusal::UnsupportedEffect,
                self::DOUBLE_EFFECT . ':attribute:'
                    . (is_string($node['attribute'] ?? null) ? $node['attribute'] : 'none'),
            );
        }

        // 432.1 — le montant EST la valeur courante de l'attribut, donc un montant imprimé
        // décrirait un second nombre que rien ne saurait départager. Zéro occupant au corpus.
        if (($node['amount'] ?? null) !== null) {
            throw new EffectNotCompilable(
                EffectCompilationRefusal::UnsupportedEffect,
                self::DOUBLE_EFFECT . ':amount:printed',
            );
        }

        foreach (self::DOUBLE_UNREPRESENTED_FIELDS as $field) {
            if (($node[$field] ?? null) !== null && ($node[$field] ?? []) !== []) {
                throw new EffectNotCompilable(
                    EffectCompilationRefusal::UnsupportedEffect,
                    self::DOUBLE_EFFECT . ':' . $field,
                );
            }
        }

        if (($node['_unparsedContext'] ?? []) !== []) {
            throw new EffectNotCompilable(EffectCompilationRefusal::UnparsedContext, self::DOUBLE_EFFECT);
        }

        $instruction = new ModifierInstruction(
            EffectLayer::Arithmetic,
            ModifierOperation::Increase,
            $this->modifierDuration($node, self::DOUBLE_EFFECT),
        );

        return $this->modifierOn(
            $node,
            $bindings,
            $instruction,
            null,
            self::DOUBLE_EFFECT,
            DerivedAmount::ofModifiedStat(DerivedStat::Might),
        );
    }

    /**
     * **Un nœud `modifier` → un `EffectStep` de couche**, ou un refus qui NOMME ce qui a bloqué.
     *
     * <a id="modifier"></a>
     * ## Une seule forme passe, et elle est « *A unit gets +N [M] [this turn]* »
     *
     * ```
     * 477.3.a. This layer deals with the mathematics of increasing and decreasing the numeric
     *          values of the traits of Game Objects. Might Energy Cost Power Cost
     * 710.     Units on the board are evaluated according to their current Might.
     * ```
     *
     * `layer: arithmetic`, `attribute: might`, `operation: increase|decrease`, `amount` **constant**,
     * `duration: this_turn|permanent`, et une cible **unique** au sens de la 355.9 — la même forme
     * exactement que celle d'un `deal_damage`, et pour la même raison : c'est la seule question que
     * le producteur de la 355.8 sache poser.
     *
     * <a id="deux-couches"></a>
     * ## Et une SECONDE depuis la tranche 4 : « *give a unit [Assault 2] this turn* » (477.2)
     *
     * `layer: ability`, `operation: grant_keyword`, `grantedKeywordId` dans `MightKeyword`, la même
     * durée, la même cible, et un `amount` **facultatif** — un `[Assault]` nu vaut 1 (807.1.b.3).
     * Elle est traitée par une branche à elle (`abilityModifier()`) parce que ce qu'elle contrôle
     * n'est pas ce que l'autre contrôle : pas d'attribut, un mot-clef à la place, et l'implicite de
     * la 807.1.b.3 à résoudre.
     *
     * **Tout le reste est refusé avec un détail qui dit le travail**, jamais un `default`
     * silencieux. Ce que le corpus porte, et ce que chaque ligne demanderait :
     *
     * | Détail du refus | Motif | Ce qui le débloque |
     * |---|---|---|
     * | `modifier:layer:trait` | `unsupported_node` | la couche 477.1 — `set_trait`, `become_copy_of` (hors périmètre) |
     * | `modifier:attribute:…` | `unsupported_node` | un `bonus_damage` (713) ou un `might_bonus` (137) que rien ne lit |
     * | `modifier:limited` | `unsupported_node` | le **snapshotting** de la 477.3.b (`LayersResolver` `#snapshotting`) |
     * | `modifier:amount:stat_ref` | `unsupported_node` | une Might dérivée d'un autre objet, donc une lecture pendant la résolution |
     * | `modifier:amount:binary` / `:count` | `unsupported_node` | un montant dérivé du plateau, refusé comme celui d'un `draw` |
     * | `modifier:duration:while_condition` | `unsupported_node` | une durée qui se **réévalue**, donc le point fixe de la 476 avec un producteur |
     * | `modifier:duration:until_turn` | `unsupported_node` | un tour nommé, donc un compteur que rien ne porte (`this_combat` est lu depuis la task-159, 466.7.c) |
     * | `modifier:duration:while_attached` | `unsupported_node` | le handler `attach` (task à part) |
     * | `grant_keyword:ganking` / `:deflect` / `:tank` / `:temporary` / `:repeat` / `:flow` | `unsupported_keyword` | une permission de Move, un surcoût (356.2.a.2), une assignation (465.2.c), un Kill de fin de tour (816)… une task chacun |
     * | `grant_keyword:determiner:each` etc. | `targeting_effect` | comptés avec les autres cibles |
     *
     * **L'ordre des contrôles porte du sens** : la couche d'abord, parce qu'un `become_copy_of` doit
     * se lire « il manque la 477.1 » et non « il manque un attribut » — un refus plus profond est un
     * refus plus juste, et c'est ce que la 7b avait établi.
     *
     * @param array<string, mixed> $node
     * @param array<string, int>   $bindings les liaisons connues (`#liaisons`)
     *
     * @throws EffectNotCompilable
     */
    private function modifierStep(array $node, array $bindings = []): EffectStep
    {
        $layer = EffectLayer::tryFrom(is_string($node['layer'] ?? null) ? $node['layer'] : 'malformed')
            ?? throw new EffectNotCompilable(
                EffectCompilationRefusal::UnsupportedNode,
                'modifier:layer:' . (is_string($node['layer'] ?? null) ? $node['layer'] : 'malformed'),
            );

        return match ($layer) {
            EffectLayer::Trait => $this->traitModifier($node, $bindings),
            EffectLayer::Arithmetic => $this->arithmeticModifier($node, $bindings),
            EffectLayer::Ability => $this->abilityModifier($node, $bindings),
        };
    }

    /**
     * <a id="la-couche-trait"></a>
     * **477.1.a.1 — « *Its Might becomes 5 this turn* », « *increase its Might TO the Might of
     * another friendly unit* »** (task-149, schéma 1.59).
     *
     * Le nombre POSÉ est une constante imprimée (`Dragon Form`) ou la Might COURANTE d'un objet
     * qu'un pas antérieur a désigné ({@see DerivedAmount::ofBoundStat()}), lue à l'application
     * (359.3.f.4) : ce qui se stocke est un NOMBRE, jamais la recette (`LayersResolver`
     * `#la-derniere-posee-gagne`).
     *
     * <a id="increase-to"></a>
     * **« *increase … TO* » est lu comme une POSE**, la lecture que la grammaire écrit
     * (`set_trait`) et que le cadrage retient : un référent plus faible fait donc BAISSER la Might,
     * là où le verbe laisserait attendre un plancher. Écart nommé, zéro occupant mesuré — le CPU
     * ne choisit pas le référent par sa Might.
     *
     * @param array<string, mixed> $node
     * @param array<string, int>   $bindings
     *
     * @throws EffectNotCompilable
     */
    private function traitModifier(array $node, array $bindings): EffectStep
    {
        // 477.1.a (task-185) — « *I gain that tag* » (`GainTagInstruction` `#pourquoi`).
        if (($node['operation'] ?? null) === 'grant_tag') {
            return $this->gainedTagStep($node);
        }

        if (($node['attribute'] ?? null) !== self::MIGHT_ATTRIBUTE) {
            throw new EffectNotCompilable(
                EffectCompilationRefusal::UnsupportedNode,
                'modifier:trait:attribute:' . (is_string($node['attribute'] ?? null) ? $node['attribute'] : 'none'),
            );
        }

        if (($node['operation'] ?? null) !== ModifierOperation::SetTrait->value) {
            // 477.1.b — `become_copy_of` : une copie de caractéristiques entières, sans lecteur.
            throw new EffectNotCompilable(
                EffectCompilationRefusal::UnsupportedNode,
                'modifier:trait:operation:' . (is_string($node['operation'] ?? null) ? $node['operation'] : 'none'),
            );
        }

        $instruction = new ModifierInstruction(
            EffectLayer::Trait,
            ModifierOperation::SetTrait,
            $this->modifierDuration($node),
        );

        $this->assertModifierIsRepresentable($node, self::ARITHMETIC_UNREPRESENTED_FIELDS);

        $amount = is_array($node['amount'] ?? null) ? $node['amount'] : [];

        if (($amount['kind'] ?? null) !== 'stat_ref') {
            return $this->modifierOn($node, $bindings, $instruction, $this->modifierAmount($node), 'modifier');
        }

        return $this->modifierOn($node, $bindings, $instruction, null, 'modifier', $this->traitReferent($amount, $bindings));
    }

    /**
     * **477.1.a — « *I gain that tag* »** (task-185, `Ivern, Friend to All`) : un tag du vocabulaire,
     * écrit en valeur par `OptionChoiceShape` `#ivern`, gagné par la SOURCE pour toujours (« *I* »,
     * 359.3.f.1 — `GainTagInstruction` `#pourquoi`). Une autre cible, une durée ou un tag inconnu
     * refusent par leur nom (`modifier:trait:grant_tag:…`).
     *
     * @param array<string, mixed> $node
     *
     * @throws EffectNotCompilable
     */
    private function gainedTagStep(array $node): EffectStep
    {
        $tag = is_string($node['grantedTag'] ?? null) ? $node['grantedTag'] : null;
        $target = is_array($node['target'] ?? null) ? $node['target'] : [];

        if (($target['reference']['role'] ?? null) !== self::SELF_ROLE) {
            throw new EffectNotCompilable(EffectCompilationRefusal::UnsupportedNode, 'modifier:trait:grant_tag:target');
        }

        if (($node['duration']['kind'] ?? null) !== 'permanent') {
            throw new EffectNotCompilable(EffectCompilationRefusal::UnsupportedNode, 'modifier:trait:grant_tag:duration');
        }

        if ($tag === null || !in_array($tag, TagVocabulary::originIds(), true)) {
            throw new EffectNotCompilable(EffectCompilationRefusal::UnsupportedNode, 'modifier:trait:grant_tag:tag');
        }

        return new EffectStep(new GainTagInstruction($tag));
    }

    /**
     * **359.3.e.14 / 359.3.f.1 — l'objet dont la Might est POSÉE**, lu sur un rang lié ou sur la
     * source (« *my Might* »). Toute autre forme refuse par son nom.
     *
     * @param array<string, mixed> $amount
     * @param array<string, int>   $bindings
     *
     * @throws EffectNotCompilable
     */
    private function traitReferent(array $amount, array $bindings): DerivedAmount
    {
        if (($amount['stat'] ?? null) !== DerivedStat::Might->value || ($amount['aggregation'] ?? null) !== null) {
            throw new EffectNotCompilable(EffectCompilationRefusal::UnsupportedNode, 'modifier:trait:amount:stat');
        }

        $of = is_array($amount['of'] ?? null) ? $amount['of'] : [];
        $reference = is_array($of['reference'] ?? null) ? $of['reference'] : [];

        if (($reference['role'] ?? null) === self::SELF_ROLE) {
            return DerivedAmount::ofSourceStat(DerivedStat::Might);
        }

        $binding = $this->referencedBinding($reference, self::TARGET_BINDING_ROLE);
        $rank = $binding === null ? null : ($bindings[$binding] ?? null);

        if ($rank === null) {
            throw new EffectNotCompilable(EffectCompilationRefusal::UnsupportedNode, 'modifier:trait:amount:unbound');
        }

        return DerivedAmount::ofBoundStat($rank, DerivedStat::Might);
    }

    /**
     * <a id="le-referent-est-une-designation"></a>
     * **355.5 — « *the Might of ANOTHER friendly unit* » désigne un SECOND objet** (task-149,
     * `Convergent Mutation`) : la grammaire l'écrit comme un sélecteur nu sous le montant, sans
     * liaison. Il devient un pas de DÉSIGNATION posé AVANT le modificateur, lié à un identifiant
     * synthétique que le montant lit alors comme un rang (`#la-couche-trait`) — la forme de
     * « *Choose a friendly unit* » écrite une seconde fois.
     *
     * **« *another* » est l'objet MODIFIÉ et non la source** : la grammaire écrit `excludes: {role:
     * self}`, qu'un sort sans source sur le Board ne saurait lire (`excludes:self:on_spell`) ; la
     * phrase parle de la cible du pas, donc l'exclusion est réécrite vers SA liaison (355.9.b).
     *
     * @param array<string, mixed> $node
     * @param list<EffectStep>     $steps
     * @param array<string, int>   $bindings
     *
     * @return array<string, mixed> le nœud dont le montant lit désormais le rang désigné
     *
     * @throws EffectNotCompilable
     */
    private function designateTheTraitReferent(array $node, array &$steps, array &$bindings): array
    {
        $amount = $node['amount'] ?? null;
        $of = is_array($amount) && ($amount['kind'] ?? null) === 'stat_ref' && is_array($amount['of'] ?? null)
            ? $amount['of']
            : null;

        if (($node['layer'] ?? null) !== EffectLayer::Trait->value || $of === null
            || ($of['determiner'] ?? null) !== 'a' || ($of['reference'] ?? null) !== null
        ) {
            return $node;
        }

        $synthetic = '__trait_referent_' . count($steps);
        $modified = $this->referencedBinding(
            is_array($node['target']['reference'] ?? null) ? $node['target']['reference'] : null,
            self::TARGET_BINDING_ROLE,
        );

        if (is_array($of['filter']['excludes'] ?? null) && ($of['filter']['excludes']['role'] ?? null) === self::SELF_ROLE) {
            if ($modified === null) {
                throw new EffectNotCompilable(EffectCompilationRefusal::UnsupportedNode, 'modifier:trait:another:unbound');
            }

            $of['filter']['excludes'] = ['role' => self::TARGET_BINDING_ROLE, 'targetBindingId' => $modified];
        }

        $of['bindingId'] = $synthetic;
        $this->push($steps, $bindings, $this->designationStep(['kind' => 'choose', 'target' => $of], $bindings, $steps), ['target' => $of]);

        $node['amount']['of'] = [
            'bindingId' => null,
            'determiner' => self::SELF_DETERMINER,
            'quantity' => null,
            'filter' => [],
            'zone' => null,
            'reference' => ['role' => self::TARGET_BINDING_ROLE, 'targetBindingId' => $synthetic],
        ];

        return $node;
    }

    /**
     * <a id="echanger"></a>
     * **433 — « *Swap the Might of two units at the same battlefield this turn* »** (`Switcheroo`,
     * task-168).
     *
     * ```
     * 433.1.a. Swapping creates two different effects … One that Increases one value and one that
     *          Decreases the other. These effects last for the duration specified by the effect.
     * 433.1.b. … determine the difference between these values and then apply an Increase for that
     *          amount to the lower value … and a Decrease of that amount to the higher value.
     * ```
     *
     * Deux désignations à UN rang (355.14, `#exactement-n`) bornées à une même Location (355.11),
     * et une instruction de la couche Arithmetic qui les lit ENSEMBLE : la différence est arrêtée à
     * l'application et retenue (477.3.b) — deux `ActiveEffect` ordinaires, aucun schéma
     * (`EffectExecutor` `#echanger`). Seule la Might est lue (477.3.a nomme aussi deux coûts) ;
     * tout autre attribut est refusé par son nom.
     *
     * @param array<string, mixed> $node
     * @param array<string, int>   $bindings
     *
     * @throws EffectNotCompilable
     */
    private function swapStep(array $node, array $bindings): EffectStep
    {
        if (($node['attribute'] ?? null) !== self::MIGHT_ATTRIBUTE || ($node['attributeB'] ?? null) !== null) {
            throw new EffectNotCompilable(
                EffectCompilationRefusal::UnsupportedNode,
                self::SWAP_EFFECT . ':attribute:' . (is_string($node['attribute'] ?? null) ? $node['attribute'] : 'none'),
            );
        }

        foreach (['amount', 'source', 'fromZone', 'toZone', 'resource', 'domain'] as $field) {
            if (($node[$field] ?? null) !== null) {
                throw new EffectNotCompilable(EffectCompilationRefusal::UnsupportedField, self::SWAP_EFFECT . '.' . $field);
            }
        }

        if (($node['_unparsedContext'] ?? []) !== []) {
            throw new EffectNotCompilable(EffectCompilationRefusal::UnparsedContext, self::SWAP_EFFECT);
        }

        $quantity = $node['target']['quantity'] ?? null;

        if (($node['target']['determiner'] ?? null) !== 'exactly' || !is_array($quantity) || ($quantity['amount'] ?? null) !== 2) {
            throw new EffectNotCompilable(EffectCompilationRefusal::TargetingEffect, self::SWAP_EFFECT . ':target:not_two');
        }

        $instruction = new ModifierInstruction(
            EffectLayer::Arithmetic,
            ModifierOperation::Increase,
            $this->modifierDuration($node, self::SWAP_EFFECT),
            swapsTheTwo: true,
        );

        return $this->modifierOn($node, $bindings, $instruction, 0, self::SWAP_EFFECT);
    }

    /**
     * <a id="apres-lavoir-joue"></a>
     * **390.3.a — « *you may play a spell from your trash … **Recycle that spell after you play it*** »**
     * (`Fizz, Trickster`, task-168).
     *
     * ```
     * 390.3.a. Some Delayed Replacements take the form "then recycle it," or "then banish it," in
     *          reference to chain items being played by linked abilities or instructions. These are
     *          short for "if it would leave the chain after becoming a finalized chain item, and
     *          leaving the chain wasn't instructed by its own execution, perform the specified game
     *          action instead."
     * ```
     *
     * La grammaire l'écrit comme une capacité retardée sans fenêtre (`delayed`, `scope: null`) sur
     * le `card_played` de la carte liée. C'est la forme de `Kai'Sa` (`#recycler-le-sort-joue`, 161) :
     * la frame parquée attend la SORTIE du sort, qui va au Trash (359.3.d), et le rang suivant l'en
     * recycle — même état final, aucun champ sur le `ChainItem`. Ce que « *after you play it* » ajoute
     * est une condition : le rang lié doit avoir JOUÉ (359.3.e.14.a, {@see LimitedPlayWasMade}).
     * Toute autre forme rend `null` et garde le refus de la fenêtre non dite.
     *
     * @param array<string, mixed> $node
     * @param list<EffectStep>     $steps
     * @param array<string, int>   $bindings
     *
     * @throws EffectNotCompilable
     */
    private function recycleAfterPlay(array $node, array $steps, array $bindings): ?EffectStep
    {
        $bindingId = $this->referencedBinding($node['boundTo'] ?? null, 'target_binding');
        $rank = $bindingId === null ? null : ($bindings[$bindingId] ?? null);
        $applied = is_array($node['appliedEffect'] ?? null) ? $node['appliedEffect'] : [];

        if ($rank === null || ($steps[$rank] ?? null)?->effect !== ExecutableEffect::Play
            || ($node['scope'] ?? null) !== null || ($node['eventId'] ?? null) !== 'card_played'
            || ($node['quantifier'] ?? null) !== 'first' || ($node['replacesEvent'] ?? null) !== false
            || ($applied['kind'] ?? null) !== 'action' || ($applied['effectId'] ?? null) !== 'recycle'
            || $this->referencedBinding($applied['target']['reference'] ?? null, 'target_binding') !== $bindingId
        ) {
            return null;
        }

        // « *that spell* » redit la carte liée : sa description (`cardTypeIds: [spell]`) n'est pas
        // une restriction de plus, donc le nœud est relu comme le « *Then recycle it* » de Kai'Sa.
        $applied['target'] = [
            'bindingId' => null, 'determiner' => self::SELF_DETERMINER, 'quantity' => null, 'filter' => [],
            'zone' => null, 'reference' => ['role' => 'target_binding', 'targetBindingId' => $bindingId],
        ];

        return new EffectStep(new ConditionalInstruction(
            new LimitedPlayWasMade($rank),
            [$this->step($applied, $bindings, $steps)],
        ));
    }

    /**
     * **477.3** — « *A unit gets +N [M] [this turn]* » (`#modifier`).
     *
     * @param array<string, mixed> $node
     * @param array<string, int>   $bindings les liaisons connues (`#liaisons`)
     *
     * @throws EffectNotCompilable
     */
    private function arithmeticModifier(array $node, array $bindings = []): EffectStep
    {
        // 477.3.a nomme trois attributs (Might, Energy Cost, Power Cost) ; ce résolveur n'en lit
        // qu'un, et `ActiveEffect` `#pas-d-attribut` explique pourquoi il n'est pas un champ.
        if (($node['attribute'] ?? null) !== self::MIGHT_ATTRIBUTE) {
            throw new EffectNotCompilable(
                EffectCompilationRefusal::UnsupportedNode,
                'modifier:attribute:' . (is_string($node['attribute'] ?? null) ? $node['attribute'] : 'none'),
            );
        }

        $operation = $this->modifierOperation($node);

        // 477.2 posé sur la couche 477.3 — la grammaire l'écrit, et l'accepter appliquerait un
        // mot-clef comme s'il était un nombre. Le refus dit la couche, pas le mot-clef.
        if ($operation === ModifierOperation::GrantKeyword) {
            throw new EffectNotCompilable(
                EffectCompilationRefusal::UnsupportedNode,
                'modifier:operation:' . $operation->value,
            );
        }

        $instruction = new ModifierInstruction(
            EffectLayer::Arithmetic,
            $operation,
            $this->modifierDuration($node),
            // 477.3.b — la limitation, `null` quand la carte n'en écrit aucune. Elle voyage sur
            // l'INSTRUCTION et non dans le montant parce que ce qui est compilé est un X non borné
            // et une borne : ce qui les combine est la Might lue **au moment d'appliquer**, que
            // seul l'exécuteur a sous la main (`modifierMinimum()` `#limitation`).
            minimum: $this->modifierMinimum($node, $operation),
        );

        $this->assertModifierIsRepresentable($node, self::ARITHMETIC_UNREPRESENTED_FIELDS);

        // 477.3.b / 710 (task-167) — « *+[M] equal to my Might this turn* » (`Kato the Arm`) : une
        // Might COURANTE lue par le même lecteur qu'un compte, une fois, à l'application, puis
        // retenue comme un nombre (`#un-modificateur-compte`).
        if (is_array($node['amount'] ?? null) && in_array($node['amount']['kind'] ?? null, ['binary', 'stat_ref'], true)) {
            return $this->modifierOn($node, $bindings, $instruction, null, 'modifier', $this->countedModifierAmount($node, $bindings));
        }

        return $this->modifierOn($node, $bindings, $instruction, $this->modifierAmount($node), 'modifier');
    }

    /**
     * <a id="un-modificateur-compte"></a>
     * **477.3 / 359.3.f.4 — « *Give a friendly unit … +2 [M] this turn for each enemy unit there* »**
     * (`Against the Odds`, task-164) : le X est un PRODUIT, lu par le même lecteur que celui d'un
     * `draw` ({@see DerivedAmountShape} `#toujours-multiply`), une fois, à l'exécution. Ce qui est
     * posé est ensuite un NOMBRE (477.3.b, « *remembered* ») : une unité ennemie qui arrive après ne
     * change rien, la stance du Double ({@see DerivedAmount} `#la-might-de-lobjet-modifie`).
     *
     * @param array<string, mixed> $node
     * @param array<string, int>   $bindings
     *
     * @throws EffectNotCompilable
     */
    private function countedModifierAmount(array $node, array $bindings): DerivedAmount
    {
        try {
            return DerivedAmountShape::read($node['amount'], allowsMight: true, bindings: $bindings);
        } catch (UnreadableDerivedAmount $refusal) {
            throw new EffectNotCompilable(EffectCompilationRefusal::UnsupportedNode, 'modifier:amount:' . $refusal->detail);
        }
    }

    /**
     * `DerivedAmountShape` `#la-ou-est-la-cible` — la liaison que la grammaire pose sur « *a
     * battlefield* » de la cible pointe sur le RANG de ce pas : la cible est à ce Battlefield, donc
     * « *there* » se relit comme la Location de ce qu'il désigne (199.1, 198.2).
     *
     * @param array<string, mixed> $node
     * @param array<string, int>   $bindings
     *
     * @return array<string, int>
     */
    private function withTargetLocation(array $node, array $bindings, int $rank): array
    {
        $location = $node['target']['zone']['location'] ?? null;

        if (self::isABareBattlefieldBinding($location) && is_array($location) && is_string($location['bindingId'])) {
            $bindings[$location['bindingId']] = $rank;
        }

        return $bindings;
    }

    /**
     * **355.9 / 355.10.d** — sur QUOI ce `modifier` s'applique, dans les cinq formes que
     * `EffectStep` `#deux-cibles` énumère.
     *
     * Extraite parce que les deux couches (477.3 et 477.2) posent exactement la même question et
     * qu'elles la posaient déjà en deux copies : la task-56 leur ajoutait deux façons chacune, donc
     * quatre lectures d'un même champ à tenir d'accord. Le nom de l'effet reste un **paramètre** —
     * `modifier` d'un côté, `grant_keyword` de l'autre — parce que c'est lui qui nomme le refus, et
     * que les deux lignes du rapport ne disent pas le même travail.
     *
     * <a id="modifier-sa-source"></a>
     * **Un `modifier` peut nommer sa source depuis la task-56** (355.10.d, `ModifierInstruction`
     * `#sa-propre-source`) : « *I get +2 [M] this turn* » n'offre aucun choix. C'est le même
     * prédicat que pour une Game Action, donc la même méthode le lit — et le même resserrement
     * s'applique, une `reference` qui n'est ni nulle ni `role: self` restant une **liaison**
     * (359.3.e.14) et non la source.
     *
     * @param array<string, mixed> $node
     * @param array<string, int>   $bindings les liaisons connues (`#liaisons`)
     *
     * @throws EffectNotCompilable
     */
    private function modifierOn(
        array $node,
        array $bindings,
        ModifierInstruction $instruction,
        ?int $amount,
        string $effectId,
        ?DerivedAmount $derived = null,
    ): EffectStep {
        $onSource = $this->namesItsSource($node, 'target');
        // 383.4.a — « *give **it** +1 [M] this turn* », où « *it* » est l'objet du FAIT (`Mask of
        // Foresight`, task-145) : le troisième antécédent que `#lobjet-du-fait-est-lantecedent`
        // lit pour une action, lu ici pour un modificateur par le MÊME prédicat.
        $onEventObject = !$onSource && $this->targetsTheEventObject($node['target'] ?? null);
        $bound = $onSource || $onEventObject ? null : (
            $this->boundToStep($node['target'] ?? null, $bindings)
                ?? $this->typedBinding($node['target'] ?? null, $bindings)
        );
        $onEach = !$onSource && !$onEventObject && $bound === null && $this->namesEachObject($node, 'target');

        $described = !$onSource && !$onEventObject && $bound === null
            ? $this->requirement($node, 'target', $effectId, $onEach, bindings: $bindings, readsExactly: true)
            : null;

        return new EffectStep(
            $instruction,
            $amount,
            requirement: $onEach ? null : $described,
            boundToStep: $bound,
            onSource: $onSource,
            eachRequirement: $onEach ? $described : null,
            onEventObject: $onEventObject,
            // 432.1 — la RECETTE d'un Double, quand la carte ne chiffre rien
            // ({@see DerivedAmount} `#la-might-de-lobjet-modifie`). `EffectStep` `#coherence`
            // refuse déjà qu'un pas porte les deux.
            derivedAmount: $derived,
        );
    }

    /**
     * <a id="restreindre"></a>
     * **144 / 810.1.c.1** — « *[Stun] it. **They can't move it this turn.*** » (`Vex, Apathetic`).
     *
     * C'est la TROISIÈME sorte d'{@see \App\Plugin\Riftbound\Game\Layers\ActiveEffect}, et la
     * seule qui **retire** un droit. Ce qui la rend lisible sans nouvelle machinerie est qu'elle est
     * le miroir exact d'une permission déjà écrite : `[Ganking]` ajoute des destinations au Standard
     * Move et la 810.1.c.1 précise « *It does not restrict or remove options* » — les deux parlent
     * de la liste de la **144**, que `StandardMove::destinations()` construit en un seul endroit.
     *
     * **La `permissionId` est BORNÉE par {@see \App\Plugin\Riftbound\Game\Layers\RestrictedPermission},
     * pas par une liste locale** — la discipline de `#grant-keyword` : la même énumération dit au
     * lecteur ce qu'il applique et dit ici ce qu'on peut retirer, donc les deux ne peuvent pas
     * diverger. Les **six autres** `permissionId` du corpus (`play_cards`, `play_spells`,
     * `be_countered`, `activate_this_ability` ×2, `chosen_by_enemy_spells`) restent refusées **par
     * leur nom**, chacune demandant un lecteur que rien n'a écrit.
     *
     * **Aucun montant, aucun attribut, aucun mot-clef** : une permission n'est pas une grandeur, et
     * un nœud qui porterait l'un des trois décrirait deux choses sous une seule.
     *
     * @param array<string, mixed> $node
     * @param array<string, int>   $bindings les liaisons connues (`#liaisons`)
     *
     * @throws EffectNotCompilable
     */
    private function restrictionModifier(
        array $node,
        array $bindings,
        ModifierOperation $operation,
    ): EffectStep {
        $named = is_string($node['permissionId'] ?? null) ? $node['permissionId'] : 'none';

        // <a id="un-droit-retire-a-un-joueur"></a>
        // **054.1 — le droit retiré à un JOUEUR** (schéma 1.54, task-145) : « *opponents can't play
        // cards this turn* » vise un siège, jamais un objet ({@see PlayerRestriction}).
        $forPlayer = PlayerRestriction::tryFrom($named);

        if ($forPlayer !== null) {
            return $this->playerRestrictionStep($node, $bindings, $forPlayer);
        }

        $permission = RestrictedPermission::tryFrom($named)
            ?? throw new EffectNotCompilable(
                EffectCompilationRefusal::UnsupportedNode,
                'modifier:permission:' . $named,
            );

        foreach (['attribute', 'grantedKeywordId', 'amount'] as $field) {
            if (($node[$field] ?? null) !== null) {
                throw new EffectNotCompilable(
                    EffectCompilationRefusal::UnsupportedNode,
                    'restrict_permission:' . $field,
                );
            }
        }

        $instruction = new ModifierInstruction(
            EffectLayer::Ability,
            $operation,
            $this->modifierDuration($node),
            permission: $permission,
        );

        // `permissionId` quitte la liste des champs NON représentés — c'est précisément celui que
        // cette branche lit. Le retirer ici plutôt que de la constante garde le refus entier pour
        // les deux autres branches, qui n'en font toujours rien (`#tout-ou-rien`).
        $this->assertModifierIsRepresentable($node, array_values(array_filter(
            self::MODIFIER_UNREPRESENTED_FIELDS,
            static fn (string $field): bool => $field !== 'permissionId',
        )));

        // Le montant est `0` et non `null` : une restriction n'a pas de grandeur, et
        // `ActiveEffect` `#coherence` refuse toute autre valeur — la stance d'un mot-clef
        // redondant (810.2), pour la même raison.
        return $this->modifierOn($node, $bindings, $instruction, 0, 'restrict_permission');
    }

    /**
     * <a id="accordee"></a>
     * **477.2.a — « *This turn, that unit has "When I conquer, you may move me to my base"* »**
     * (`Relentless Pursuit`, task-169, schéma 1.73) : une capacité DÉCLENCHÉE écrite entre
     * guillemets, accordée à l'objet pour la durée. Le pas pose un effet actif `grant_ability` qui
     * l'ADRESSE (la carte, le rang de ce pas) ; le détecteur l'écoute comme une capacité de l'objet
     * ({@see AbilitySection} `#accordee`), et `compileAbility()` la relit sous la section `granted`.
     *
     * Ce qui est vérifié ici est ce que la 477.2.a demande d'une capacité pour qu'elle AGISSE : un
     * déclencheur que ce moteur entend et un effet qu'il exécute — la discipline de `#ecoute`. Une
     * capacité accordée d'un autre genre (activée, passive) garde son refus par son nom.
     *
     * @param array<string, mixed> $node
     * @param array<string, int>   $bindings
     *
     * @throws EffectNotCompilable
     */
    private function grantedAbilityModifier(array $node, array $bindings): EffectStep
    {
        $granted = is_array($node['grantedAbility'] ?? null) ? $node['grantedAbility'] : null;
        $kind = is_string($granted['kind'] ?? null) ? $granted['kind'] : 'none';

        if ($granted === null || $kind !== 'triggered') {
            throw new EffectNotCompilable(EffectCompilationRefusal::UnsupportedNode, 'grant_ability:' . $kind);
        }

        if ($this->listenersIn([$granted]) === []) {
            throw new EffectNotCompilable(EffectCompilationRefusal::UnsupportedNode, 'grant_ability:triggered:unheard');
        }

        foreach (['attribute', 'grantedKeywordId', 'amount'] as $field) {
            if (($node[$field] ?? null) !== null) {
                throw new EffectNotCompilable(EffectCompilationRefusal::UnsupportedNode, 'grant_ability:' . $field);
            }
        }

        $instruction = new ModifierInstruction(
            EffectLayer::Ability,
            ModifierOperation::GrantAbility,
            $this->modifierDuration($node),
            grantedAbility: $granted,
        );

        $this->assertModifierIsRepresentable($node, array_values(array_filter(
            self::MODIFIER_UNREPRESENTED_FIELDS,
            static fn (string $field): bool => $field !== 'grantedAbility',
        )));

        // `0` : une capacité accordée n'a aucune grandeur, la stance d'une restriction.
        return $this->modifierOn($node, $bindings, $instruction, 0, 'grant_ability');
    }

    /**
     * **477.2.a — les capacités que cette carte ACCORDE, par le rang du pas qui les accorde dans
     * l'effet de la carte** (`#accordee`). Seul l'effet d'une CARTE (un sort) est relu — un pas d'une
     * capacité refuse sa compilation (`grant_ability:in_ability`) —, sans choix : une carte modale
     * qui accorderait déplacerait ses rangs, et aucune ne le fait au corpus.
     *
     * @return array<int, array<string, mixed>>
     */
    private function grantedAbilitiesOf(string $cardId): array
    {
        $granted = [];

        foreach ($this->compile($cardId)->effect->steps ?? [] as $rank => $step) {
            if ($step->effect instanceof ModifierInstruction && $step->effect->grantedAbility !== null) {
                $granted[$rank] = $step->effect->grantedAbility;
            }
        }

        return $granted;
    }

    /**
     * **477.2.a — les écouteurs d'UNE capacité accordée** (`#accordee`), au rang qui l'adresse.
     *
     * @return list<TriggerListener>
     */
    public function grantedListeners(string $cardId, int $index): array
    {
        $granted = $this->grantedAbilitiesOf($cardId)[$index] ?? null;

        return $granted === null ? [] : $this->listenersIn([$index => $granted]);
    }

    /**
     * La liste de capacités qu'une SECTION désigne (`AbilitySection`), `null` quand l'artefact n'en
     * porte aucune.
     *
     * @param array<string, mixed>|null $artifact
     *
     * @return array<mixed>|null
     */
    private function abilitiesOf(?array $artifact, AbilitySection $section, string $cardId): ?array
    {
        return match ($section) {
            AbilitySection::RulesText => is_array($artifact['abilities'] ?? null) ? $artifact['abilities'] : null,
            AbilitySection::EffectText => is_array($artifact['effectTextAbilities'] ?? null) ? $artifact['effectTextAbilities'] : null,
            AbilitySection::Granted => $artifact === null ? null : $this->grantedAbilitiesOf($cardId),
        };
    }

    /**
     * **054.1 / 317.2.c — « *Opponents can't play cards this turn* »** (`Brynhir`, task-145) : un
     * droit retiré à un JOUEUR, qui dure le tour et rien d'autre ({@see PlayerRestriction}).
     *
     * Deux façons de nommer le joueur sont lues ({@see PlayerRestrictionInstruction} `#qui`) —
     * `all_opponents` et `controller_of_binding` — et toute autre est refusée par son nom, comme
     * toute durée autre que « *this turn* », un montant, un attribut ou un mot-clef.
     *
     * @param array<string, mixed> $node
     * @param array<string, int>   $bindings
     *
     * @throws EffectNotCompilable
     */
    private function playerRestrictionStep(array $node, array $bindings, PlayerRestriction $restriction): EffectStep
    {
        foreach (['attribute', 'grantedKeywordId', 'amount'] as $field) {
            if (($node[$field] ?? null) !== null) {
                throw new EffectNotCompilable(EffectCompilationRefusal::UnsupportedNode, 'restrict_player:' . $field);
            }
        }

        if ($this->modifierDuration($node, 'restrict_player') !== EffectDuration::ThisTurn) {
            throw new EffectNotCompilable(EffectCompilationRefusal::UnsupportedNode, 'restrict_player:duration');
        }

        $target = is_array($node['target'] ?? null) ? $node['target'] : [];
        $reference = is_array($target['reference'] ?? null) ? $target['reference'] : [];
        $role = is_string($reference['role'] ?? null) ? $reference['role'] : 'none';

        $instruction = match ($role) {
            'all_opponents' => new PlayerRestrictionInstruction($restriction, opponents: true),
            'controller_of_binding' => new PlayerRestrictionInstruction(
                $restriction,
                ofStep: $bindings[(string) ($reference['targetBindingId'] ?? '')]
                    ?? throw new EffectNotCompilable(EffectCompilationRefusal::UnsupportedNode, 'restrict_player:target:unbound'),
            ),
            default => throw new EffectNotCompilable(EffectCompilationRefusal::UnsupportedNode, 'restrict_player:target:' . $role),
        };

        return new EffectStep($instruction);
    }

    /**
     * **477.2** — « *give a unit [Assault 2] this turn* » (`#deux-couches`).
     *
     * <a id="grant-keyword"></a>
     * ## Le mot-clef accordé est borné par `MightKeyword`, et pas par une liste locale
     *
     * ```
     * 477.2.b.   Effects that use the words "give", "have", or "has" … are Ability-Altering Effects.
     * 807.1.b.3. If no value is given for X, X is 1.
     * ```
     *
     * La même énumération dit au `LayersResolver` ce qu'il applique, au contrôle des mots-clefs
     * **imprimés** ce qu'il laisse passer (`#appliques`), et ici ce qu'on peut accorder — les trois
     * ne peuvent donc pas diverger. Accorder `[Ganking]` reste refusé **par son nom** parce qu'une
     * permission de Move n'a aucun lecteur ; l'accepter ferait entrer la carte en promettant un
     * mot-clef que rien n'appliquerait, le mensonge exact que `#tout-ou-rien` refuse.
     *
     * **L'implicite de la 807.1.b.3 est résolu ICI**, à la même place que celui d'un mot-clef
     * imprimé (`RiftboundPrintedCharacteristics` `#mots-clefs`) : le résolveur ne connaît que des
     * entiers, jamais « le mot-clef est là sans valeur ».
     *
     * @param array<string, mixed> $node
     * @param array<string, int>   $bindings les liaisons connues (`#liaisons`)
     *
     * @throws EffectNotCompilable
     */
    private function abilityModifier(array $node, array $bindings = []): EffectStep
    {
        if (($node['operation'] ?? null) === self::GRANT_KEYWORDS_OF) {
            return $this->keywordsOfSourceModifier($node, $bindings);
        }

        $operation = $this->modifierOperation($node);

        if ($operation === ModifierOperation::RestrictPermission) {
            return $this->restrictionModifier($node, $bindings, $operation);
        }

        if ($operation === ModifierOperation::GrantAbility) {
            return $this->grantedAbilityModifier($node, $bindings);
        }

        if ($operation !== ModifierOperation::GrantKeyword) {
            throw new EffectNotCompilable(
                EffectCompilationRefusal::UnsupportedNode,
                'modifier:operation:' . $operation->value,
            );
        }

        $granted = is_string($node['grantedKeywordId'] ?? null) ? $node['grantedKeywordId'] : 'none';
        $keyword = GrantableKeywords::tryFrom($granted)
            ?? throw new EffectNotCompilable(
                EffectCompilationRefusal::UnsupportedKeyword,
                'grant_keyword:' . $granted,
            );

        // 477.2 n'a pas d'attribut : ce qui est altéré est nommé par `grantedKeywordId`. Un nœud
        // qui porterait les deux serait une forme que rien n'a lue.
        if (($node['attribute'] ?? null) !== null) {
            throw new EffectNotCompilable(
                EffectCompilationRefusal::UnsupportedNode,
                'grant_keyword:attribute:' . (is_string($node['attribute']) ? $node['attribute'] : 'malformed'),
            );
        }

        $instruction = new ModifierInstruction(
            EffectLayer::Ability,
            $operation,
            $this->modifierDuration($node),
            $keyword,
        );

        $this->assertModifierIsRepresentable($node, self::MODIFIER_UNREPRESENTED_FIELDS);

        return $this->modifierOn(
            $node,
            $bindings,
            $instruction,
            $this->grantedKeywordValue($node, $keyword),
            'grant_keyword',
        );
    }

    /**
     * <a id="mes-mots-clefs"></a>
     * **477.2.a — « *give a friendly unit my keywords … this turn* »** (`Kato the Arm`, task-167) :
     * un accord de la couche 2 dont le mot-clef n'est pas imprimé mais LU sur la source à
     * l'application ({@see ModifierInstruction} `#les-mots-clefs-de-la-source`). La grammaire
     * l'écrivait `become_copy_of` (`keywords_only`) jusqu'au CardAst 2.167 : la 477.1.b fait d'une
     * copie un changement de TOUS les traits en couche 1, ce que la carte ne dit pas. La seule
     * source lue est la source de la capacité (« *my* », 359.3.f.1) ; toute autre forme refuse par
     * son nom.
     *
     * @param array<string, mixed> $node
     * @param array<string, int>   $bindings
     *
     * @throws EffectNotCompilable
     */
    private function keywordsOfSourceModifier(array $node, array $bindings): EffectStep
    {
        if (($node['copySource']['reference']['role'] ?? null) !== self::SELF_ROLE) {
            throw new EffectNotCompilable(EffectCompilationRefusal::UnsupportedNode, 'grant_keywords_of:source');
        }

        $node['copySource'] = null;
        $this->assertModifierIsRepresentable($node, self::MODIFIER_UNREPRESENTED_FIELDS);

        return $this->modifierOn(
            $node,
            $bindings,
            new ModifierInstruction(
                EffectLayer::Ability,
                ModifierOperation::GrantKeyword,
                $this->modifierDuration($node),
                keywordsOfSource: true,
            ),
            0,
            self::GRANT_KEYWORDS_OF,
        );
    }

    /**
     * L'opération, ou un refus qui la nomme — commune aux deux couches (`#modifier`).
     *
     * @param array<string, mixed> $node
     *
     * @throws EffectNotCompilable
     */
    private function modifierOperation(array $node): ModifierOperation
    {
        $raw = is_string($node['operation'] ?? null) ? $node['operation'] : 'malformed';

        return ModifierOperation::tryFrom($raw)
            ?? throw new EffectNotCompilable(EffectCompilationRefusal::UnsupportedNode, 'modifier:operation:' . $raw);
    }

    /**
     * `#tout-ou-rien` — aucun champ que l'`EffectStep` ne porte ne doit être renseigné.
     *
     * @param array<string, mixed> $node
     * @param list<string>         $fields
     *
     * @throws EffectNotCompilable
     */
    private function assertModifierIsRepresentable(array $node, array $fields): void
    {
        foreach ($fields as $field) {
            if (($node[$field] ?? null) !== null && ($node[$field] ?? []) !== []) {
                throw new EffectNotCompilable(EffectCompilationRefusal::UnsupportedNode, 'modifier:' . $field);
            }
        }

        if (($node['_unparsedContext'] ?? []) !== []) {
            throw new EffectNotCompilable(EffectCompilationRefusal::UnparsedContext, 'modifier');
        }
    }

    /**
     * **807.1.a / 807.1.b.3** — le X du mot-clef accordé, ou 1 quand la carte l'omet.
     *
     * Un `amount` absent n'est pas une donnée manquante mais la forme la plus **fréquente** de la
     * règle : quinze des trente-six nœuds `grant_keyword` de Might du corpus écrivent `[Assault]`
     * ou `[Shield]` nu. Tout le reste — `binary`, `count`, `stat_ref`, `range` — est une dérivation
     * du plateau, refusée comme celle d'un `modifier` arithmétique et par le même raisonnement.
     *
     * @param array<string, mixed> $node
     *
     * @throws EffectNotCompilable
     */
    private function grantedKeywordValue(array $node, GrantableKeyword $keyword): int
    {
        $amount = $node['amount'] ?? null;

        // 810.2 / 822.2 — une famille **redondante** n'a pas de X. Un `amount`, quel qu'il soit, est
        // donc une forme que rien ne lit : `ActiveEffect` `#coherence` refuserait de la stocker, et
        // la stocker à 0 en silence aurait perdu ce que la carte porte. Aucun des 29 nœuds
        // `grant_keyword:ganking` du corpus n'en a un — mesuré, et le refus garde la règle. La
        // question est celle du registre depuis la task-91 : la 809.2 somme les Deflect Values
        // (`GrantableKeywords` `#un-x-ou-pas`), donc `[Deflect]` accordé descend la branche à X.
        if (!GrantableKeywords::carriesAValue($keyword)) {
            if ($amount !== null) {
                throw new EffectNotCompilable(
                    EffectCompilationRefusal::UnsupportedNode,
                    'grant_keyword:' . $keyword->value . ':valued',
                );
            }

            return 0;
        }

        if ($amount === null) {
            // 807.1.b.3 / 809.1.b.3 — les deux familles à X écrivent le même implicite, et il vaut
            // 1 dans les deux règles.
            return MightKeyword::IMPLICIT_VALUE;
        }

        $kind = is_array($amount) && is_string($amount['kind'] ?? null) ? $amount['kind'] : 'malformed';

        if ($kind !== 'constant' || !is_array($amount) || !is_int($amount['amount'] ?? null)) {
            throw new EffectNotCompilable(
                EffectCompilationRefusal::UnsupportedNode,
                'grant_keyword:amount:' . $kind,
            );
        }

        if ($amount['amount'] < 0) {
            // 477.3.c — un X négatif n'est pas une baisse déguisée, c'est une forme que rien ne lit.
            throw new EffectNotCompilable(EffectCompilationRefusal::UnsupportedNode, 'grant_keyword:amount:negative');
        }

        return $amount['amount'];
    }

    /**
     * **317.2.c** — la durée, ou un refus qui dit laquelle manque (`#modifier`).
     *
     * Une `condition` non nulle sur une durée par ailleurs connue est refusée elle aussi : la
     * 477 ne connaît pas de « *this turn, si …* », donc une durée conditionnelle est une forme que
     * la grammaire a produite et que rien ne sait relire.
     *
     * @param array<string, mixed> $node
     *
     * @throws EffectNotCompilable
     */
    private function modifierDuration(array $node, string $effectId = 'modifier'): EffectDuration
    {
        $duration = is_array($node['duration'] ?? null) ? $node['duration'] : [];
        $kind = is_string($duration['kind'] ?? null) ? $duration['kind'] : 'malformed';

        $known = EffectDuration::tryFrom($kind)
            ?? throw new EffectNotCompilable(
                EffectCompilationRefusal::UnsupportedNode,
                $effectId . ':duration:' . $kind,
            );

        if (($duration['condition'] ?? null) !== null) {
            throw new EffectNotCompilable(
                EffectCompilationRefusal::UnsupportedNode,
                $effectId . ':duration:conditional',
            );
        }

        return $known;
    }

    /**
     * Le montant — **constant, ou le X d'une limitation de la 477.3.b** (`#limitation`).
     *
     * <a id="limitation"></a>
     * ## `amount.kind: range` EST la limitation de la 477.3.b, et elle est LUE depuis la task-92
     *
     * ```
     * 477.3.b. When an arithmetic effect from a source that is not a passive ability has a
     *          limitation that applies, it is limited at the time of its application, and is
     *          "remembered" at that limited level for the duration of its effect. This process is
     *          called "snapshotting." Example: If an effect gives a unit "-4 [M] to a min of 1 this
     *          turn" choosing a unit with 2 [M], then the effect will generate -1 [M] this turn.
     * ```
     *
     * Le corpus écrit « *to a min of 1* » comme un `amount` de forme `range` — **seize** nœuds,
     * tous des baisses, tous à `minimum: 1` et `maximum: null` (mesuré). Ce qui les refusait était
     * l'absence de *snapshotting* : les accepter en ignorant la borne aurait donné un -4 là où la
     * règle donne -1, c'est-à-dire une carte jouable qui tue une unité devant vivre.
     *
     * **Ce que la compilation en fait est de PORTER les deux nombres, jamais de les combiner** :
     * le X reste ici, la borne part sur l'instruction (`modifierMinimum()`), et le seul endroit qui
     * sache les réunir est celui qui a la Might sous la main **au moment d'appliquer**
     * (`EffectExecutor` `#snapshot`). Un montant borné dès la compilation serait un montant figé
     * pour toutes les cibles d'un `each`, ce que le ⚖️ n°3 (option A) refuse.
     *
     * **Ce qui reste refusé porte son nom** : un `maximum` (477.3.e.1.b, une hausse plafonnée —
     * même mécanisme, aucun occupant au corpus), une limitation sur une opération qui n'est pas une
     * **baisse** (la formule du snapshot est celle d'une baisse ; aucun occupant), et un X ou un
     * minimum qui ne soient pas des constantes (une dérivation du plateau, refusée comme partout).
     *
     * @param array<string, mixed> $node
     *
     * @throws EffectNotCompilable
     */
    private function modifierAmount(array $node): int
    {
        $amount = $node['amount'] ?? null;
        $kind = is_array($amount) && is_string($amount['kind'] ?? null) ? $amount['kind'] : 'malformed';

        if ($kind === self::LIMITED_AMOUNT && is_array($amount)) {
            // 477.3.b — le X **non borné**, tel que la carte l'imprime. Il est niché sous une
            // seconde enveloppe `constant`, la grammaire décrivant un intervalle par ses bouts.
            return $this->limitedBound($amount['amount'] ?? null, 'amount');
        }

        if ($kind !== 'constant' || !is_array($amount) || !is_int($amount['amount'] ?? null)) {
            throw new EffectNotCompilable(EffectCompilationRefusal::UnsupportedNode, 'modifier:amount:' . $kind);
        }

        if ($amount['amount'] < 0) {
            // 477.3.c — « *Players cannot increase a numeric attribute by a negative amount.* » Le
            // sens vit dans `operation`, jamais dans le signe (`ModifierOperation` `#pas-un-signe`),
            // donc un montant négatif ici est une forme que rien ne sait lire.
            throw new EffectNotCompilable(EffectCompilationRefusal::UnsupportedNode, 'modifier:amount:negative');
        }

        return $amount['amount'];
    }

    /**
     * **477.3.b — la LIMITATION, ou `null` quand la carte n'en écrit aucune** (`#limitation`).
     *
     * Elle est lue à part du montant, et pas dans la même méthode, parce que les deux nombres
     * partent à deux endroits : le X sur `EffectStep::$amount` comme celui d'un `Draw`, la borne
     * sur `ModifierInstruction` — qui décrit « ce qui ne varie pas d'un pas à l'autre », ce qu'une
     * borne imprimée est et qu'une Might lue ne sera jamais.
     *
     * **Trois refus, chacun nommé pour le travail qu'il désigne** — et les trois ont **zéro
     * occupant** au corpus, ce qui est mesuré et non supposé :
     *
     * | Refus | Ce qu'il faudrait |
     * |---|---|
     * | `modifier:limited:maximum` | la 477.3.e.1.b, une **hausse plafonnée** : même mécanisme, autre sous-couche |
     * | `modifier:limited:{operation}` | une limitation sur autre chose qu'une baisse — `min(X, Might − minimum)` est la formule d'une baisse, et l'appliquer à une hausse rendrait un nombre que la règle n'écrit pas |
     * | `modifier:limited:minimum:{kind}` | une borne **dérivée** du plateau, refusée comme tout montant dérivé (478-479) |
     *
     * @param array<string, mixed> $node
     *
     * @throws EffectNotCompilable
     */
    private function modifierMinimum(array $node, ModifierOperation $operation): ?int
    {
        $amount = $node['amount'] ?? null;

        if (!is_array($amount) || ($amount['kind'] ?? null) !== self::LIMITED_AMOUNT) {
            return null;
        }

        if (($amount['maximum'] ?? null) !== null) {
            throw new EffectNotCompilable(EffectCompilationRefusal::UnsupportedNode, 'modifier:limited:maximum');
        }

        if ($operation !== ModifierOperation::Decrease) {
            throw new EffectNotCompilable(
                EffectCompilationRefusal::UnsupportedNode,
                'modifier:limited:' . $operation->value,
            );
        }

        return $this->limitedBound($amount['minimum'] ?? null, 'minimum');
    }

    /**
     * Un bout d'intervalle de la 477.3.b — une **constante positive**, ou un refus qui dit lequel.
     *
     * Les deux bouts (`amount`, `minimum`) sont écrits par la grammaire sous la même enveloppe
     * `{kind: constant, amount: N}`, donc ils se lisent par la même méthode : deux lectures d'une
     * même forme auraient divergé au premier `count` accepté d'un seul côté.
     *
     * @throws EffectNotCompilable
     */
    private function limitedBound(mixed $bound, string $field): int
    {
        $kind = is_array($bound) && is_string($bound['kind'] ?? null) ? $bound['kind'] : 'malformed';

        if ($kind !== 'constant' || !is_array($bound) || !is_int($bound['amount'] ?? null)) {
            throw new EffectNotCompilable(
                EffectCompilationRefusal::UnsupportedNode,
                'modifier:limited:' . $field . ':' . $kind,
            );
        }

        if ($bound['amount'] < 0) {
            // 477.3.c / 143.2.b — ni un X ni une borne de Might ne sont négatifs : le sens vit dans
            // `operation` (`ModifierOperation` `#pas-un-signe`) et une Might est bornée à 0.
            throw new EffectNotCompilable(
                EffectCompilationRefusal::UnsupportedNode,
                'modifier:limited:' . $field . ':negative',
            );
        }

        return $bound['amount'];
    }

    /**
     * Un nœud `action` → un `EffectStep`, ou un refus nommé.
     *
     * @param array<string, mixed> $node
     * @param array<string, int>   $bindings les liaisons connues (`#liaisons`)
     * @param list<EffectStep>     $steps    les pas DÉJÀ compilés, pour la seule question qu'une
     *                                       liaison pose sur le pas lié : quelle Game Action l'a
     *                                       produite (427.4.a — `PlayEffectShape`
     *                                       `#la-carte-quun-banish-vient-de-poser`)
     *
     * @throws EffectNotCompilable
     */
    private function step(array $node, array $bindings = [], array $steps = []): EffectStep
    {
        $effectId = is_string($node['effectId'] ?? null) ? $node['effectId'] : 'malformed';

        // <a id="le-double"></a>
        // 432 — « *Double my Might this turn* » est lu AVANT `handlerFor()`, qui ne connaît que les
        // Game Actions à handler. Ce n'en est pas une de plus : la 432.1.a écrit que doubler
        // **crée un effet qui module** la caractéristique, c'est-à-dire exactement ce qu'un
        // `modifier` de la 477.3 pose déjà — et le X est la valeur courante de l'attribut, lue au
        // moment d'appliquer ({@see \App\Plugin\Riftbound\Game\Effect\DerivedAmount}
        // `#la-might-de-lobjet-modifie`). Écrire un `ExecutableEffect::Double` aurait demandé un
        // second site d'écriture d'`ActiveEffect`, un second lecteur de durée et un second contrôle
        // de cible, pour dire la même chose que `modify()` dit déjà (⚖️ n°1 de la task-119).
        if ($effectId === self::DOUBLE_EFFECT) {
            return $this->doubleStep($node, $bindings);
        }

        if ($effectId === ExecutableEffect::Replace->value) {
            return $this->replaceStep($node);
        }

        $effect = ExecutableEffect::handlerFor($effectId);

        // <a id="spend-buff-nest-pas-une-instruction"></a>
        // 702.2.b / 704.1 — `spend_buff` n'a de handler que comme COÛT qui désigne
        // ({@see ExecutableEffect} `#spend-buff`) : un pas nu ne dit pas sur quelle unité agir, donc
        // il garde son refus au caractère près (`Albus Ferros`).
        if ($effect === null || $effect === ExecutableEffect::SpendBuff) {
            throw new EffectNotCompilable(EffectCompilationRefusal::UnsupportedEffect, $effectId);
        }

        // 434 / 435 (task-164) — une attache dont AUCUN bout n'est la source (`#entre-deux-designes`).
        if ($effect === ExecutableEffect::Attach || $effect === ExecutableEffect::Detach) {
            $link = $this->linkBetweenDesignated($node, $effect, $effectId, $bindings);

            if ($link !== null) {
                return $link;
            }
        }

        // 411.1 / 355.10.e — « *Each player kills one of their units* » (`#chaque-joueur-tue`).
        // 411.1 (task-185) — « *each OPPONENT must kill …* », « *the DEFENDER must kill …* » : les
        // autres sièges seuls (`EffectStep` `#les-adversaires-designent`).
        if ($effect === ExecutableEffect::Kill
            && in_array($node['source']['role'] ?? null, [self::EACH_PLAYER_ROLE, ...self::OPPONENT_SEAT_ROLES], true)
        ) {
            return $this->killedByEachSeat($node, $effectId);
        }

        // 437 (task-151) — un Prevent se lit en deux formes (`#prevenir`) ; ce qui passe ce garde est
        // le Prevent Value d'UNE unité, compilé par le chemin commun (cible, liaison, montant).
        if ($effect === ExecutableEffect::PreventDamage) {
            $window = $this->preventionWindow($node);

            if ($window !== null) {
                return $window;
            }
        }

        // 355.14 — « *deal 5 damage SPLIT among any number of enemy units here* » (`#le-split`) :
        // relu comme un « *up to 5* » (355.14.c) dont la répartition se demandera en résolution.
        $splits = $this->readsASplit($node, $effect);

        if ($splits) {
            $node = $this->splitAsUpTo($node);
        }

        // <a id="changer-de-zone"></a>
        // 108 / 124 — la FORME d'un changement de zone par instruction, lue avant tout le reste
        // parce qu'elle peut changer le HANDLER : « *return a spell from your trash to your hand* »
        // n'est pas le *bounce* de la 124 mais un `place_in_zone`, et c'est la forme du nœud qui le
        // dit ({@see PlacementShape} `#deux-verbes-un-geste`). `$effectId` ne bouge PAS — un refus
        // reste attribuable au verbe que la carte imprime.
        $placement = PlacementShape::read($node, $effect, $effectId);

        if ($placement !== null) {
            $effect = ExecutableEffect::PlaceInZone;
        }

        // <a id="jouer-par-effet"></a>
        // 419.3 — la forme d'un `play` est lue AVANT tout le reste, et ce qu'elle refuse porte le
        // nom du chantier qui rouvrirait la carte ({@see PlayEffectShape} `#le-perimetre`). Avant
        // le ciblage, parce qu'un SORT reste dehors quelle que soit la forme de son filtre : nommer
        // `play:filter:statComparisons` sur `Fizz` ferait porter à cette carte le travail d'une
        // autre (`PlayEffectShape` `#ordre`).
        // 419.1.a (task-164) — une carte désignée sans zone se cherche en main (`PlayEffectShape`
        // `#la-main-par-defaut`).
        $node = $effect === ExecutableEffect::Play ? PlayEffectShape::withDefaultOrigin($node) : $node;
        $limitedPlay = $effect === ExecutableEffect::Play
            ? PlayEffectShape::read(
                $node,
                $this->boundEffect($node['target'] ?? null, $bindings, $steps),
                $bindings,
                // 419.3 (task-166) — la carte qu'une DÉSIGNATION a nommée dans la zone d'où elle part
                // (`#la-seconde-designation`).
                $this->boundDesignationZone($node['target'] ?? null, $bindings, $steps) === PlayEffectShape::zoneOf($node),
            )
            : null;

        // 355.5 / 355.9 — un effet qui cible porte désormais sa contrainte, ou fait refuser la
        // carte en nommant la forme qui a bloqué. Le champ `target` est CONSOMMÉ ici, donc il sort
        // du contrôle de représentabilité ci-dessous — pour un effet qui ne cible pas, il y reste.
        // 827.1.b.1 — « *The source game object is not a target of the Empower ability.* » Lu AVANT
        // `requirement()`, sans quoi le `determiner: self` des 64 nœuds de mot-clef serait refusé
        // comme une forme de ciblage (`#nomme-sa-source`).
        $onSource = $effect->mayNameItsSource() && $this->namesItsSource($node, $effect->targetField());

        // 424.3.a — un `discard` ne « cible » pas (`ExecutableEffect` `#pas-une-cible`) et peut
        // néanmoins nommer un ANTÉCÉDENT : « *Choose a card from it, and they discard that card* ».
        // C'est la seule forme de ce dossier où une liaison arrive sur un effet qui n'a pas de
        // cible, et elle est lue ici plutôt qu'ailleurs pour que `assertPlainHandSelection()` ne
        // réclame pas une clause de sélection à une instruction qui n'en a aucune.
        // 413.1 / 416 / 124 (task-127, task-129) — « *…draw **it*** », « *…recycle **it*** »,
        // « *…put **it** in your trash* » : la clause REDIT la carte que le `reveal` du rang d'avant
        // a présentée, c'est-à-dire l'objet même de l'action
        // (`#la-carte-revelee-est-lobjet-de-laction`). Lu AVANT `boundToStep()`, qui rendrait sinon
        // le rang du `reveal` — un pas qui n'inscrit AUCUNE cible dans la table de la 355.15, donc
        // une liaison morte et une instruction silencieusement ignorée.
        $redescribesTheRevealed = $this->redescribesTheRevealed($node, $effect, $effectId, $bindings, $steps);

        // 383.4.a — l'objet que le FAIT nommait, TROISIÈME antécédent possible d'un « *it* » après
        // le rang lié et le rang propre (`#lobjet-du-fait-est-lantecedent`). Lu AVANT
        // `boundToStep()`, qui rendrait `null` sur `trigger_subject` — une liaison que `push()` ne
        // retient pas — et laisserait la clause tomber sur `:determiner:self`.
        $onEventObject = !$onSource && !$redescribesTheRevealed
            && ($effect->needsTarget() || $effect->choosesFromHand())
            && $this->targetsTheEventObject($node[$effect->targetField()] ?? null);

        // 416 / 424.3.a (task-154) — « *Choose a non-unit card from it, and recycle THAT CARD* »
        // (`Sabotage`) : un `recycle` qui ne cible pas (`#recycle-une-seule-forme`) et nomme
        // pourtant un ANTÉCÉDENT, la carte désignée dans la main révélée — la forme exacte de la
        // défausse liée de `Mindsplitter`, pour l'autre Game Action de la 424.3.a.
        $recyclesADesignatedCard = $effect === ExecutableEffect::Recycle
            && ($node['target']['reference']['role'] ?? null) === self::TARGET_BINDING_ROLE;

        $bound = !$onSource && !$redescribesTheRevealed && !$onEventObject
            && ($effect->needsTarget() || $effect->choosesFromHand() || $recyclesADesignatedCard)
            ? $this->boundToStep($node[$effect->targetField()] ?? null, $bindings)
                // 189 — « *Lose control of **that unit*** » REDIT l'objet qu'un pas antérieur a
                // désigné, avec sa classification (`#redit-lobjet-lie`). `boundToStep()` refuse un
                // filtre non vide, donc la clause tomberait sur `:reference` sans ce lecteur.
                ?? $this->redescribedBinding($node, $effect, $effectId, $bindings, $steps)
                // 359.3.e.14 (task-181) — « *Deal 4 to THAT UNIT* » (`Crescent Strike`) : la liaison
                // qui recopie le seul type de son antécédent (`#le-type-qui-departage`), la lecture
                // qu'un modificateur fait déjà.
                ?? $this->typedBinding($node[$effect->targetField()] ?? null, $bindings)
            : null;

        // 355.10.d — « *deal 1 to each enemy unit* » décrit un ENSEMBLE et ne demande rien
        // (`#each`). La description est lue par la même méthode que celle d'une cible ; c'est le
        // CHAMP qui la reçoit qui dit ce qu'on en fait (`EffectStep` `#la-cinquieme`).
        $onEach = !$onSource && !$redescribesTheRevealed && !$onEventObject && $bound === null && $effect->needsTarget()
            && $this->namesEachObject($node, $effect->targetField());

        // <a id="le-each-dun-lieu"></a>
        // 355.10.b — « *Deal 3 to all enemy units **at a battlefield*** » : l'ensemble est borné à
        // UN lieu, que la règle fait CIBLER. Le pas s'arrête donc pour le faire nommer — l'arrêt
        // de la 449.1, son identifiant `location:{rang}:{id}` et sa politique `first_location`,
        // réemployés tels quels (`#tous-les-lieux`). Le QUATRIÈME énumérateur derrière un arrêt
        // qui en avait trois ({@see \App\Plugin\Riftbound\Game\Effect\EffectExecutor}
        // `#la-quatrieme-question`).
        $eachAsksALocation = $onEach && $this->eachAsksALocation($node, $effect->targetField());

        // 355.9.a.2 — « *Gain control of **a spell*** » (`Mystic Reversal`) vise un Chain Item et non
        // un objet du Board : le contrôleur d'un item finalisé (329) et ses choix figés (355.15)
        // sont un chantier de Chain, pas de Board (`#le-controle-dun-item-de-chain`).
        $this->assertControlsABoardObject($node, $effect, $effectId);
        // 390.5.b (task-169) — `#tant-que-la-source`.
        $controlWhileSource = $this->controlWhileSourceOnBoard($node, $effect, $effectId);

        // <a id="combien-de-designations"></a>
        // 415 / 355.9.a.1 — « *Ready 2 runes* » : le nombre écrit sur un `ready` dit combien
        // d'OBJETS le contrôleur désigne, jamais un montant d'effet (`designationCount()`).
        $designations = $this->designationCount($node, $effect);

        $described = !$onSource && !$redescribesTheRevealed && !$onEventObject && $effect->needsTarget() && $bound === null
            ? $this->requirement(
                $node,
                $effect->targetField(),
                $effectId,
                $onEach,
                // 191.2 (task-162) — « *Gain control of a spell* » cherche sur la Chain (355.9.a.2).
                $effect->targetsTheChain()
                    || ($effect === ExecutableEffect::GainControl && ($node['target']['filter']['cardTypeIds'] ?? null) === ['spell']),
                // 355.9.a — la zone hors Board où chercher la carte que la 419.3 fait jouer, et le
                // seul cas où un PLAFOND DE COÛT se lise sur une cible ({@see TargetCostBound}
                // `#imprime`). Les deux voyagent ensemble parce qu'ils naissent du même besoin.
                // 355.9.a — la zone hors Board où chercher : celle qu'un `play` niché nomme
                // (419.3), ou celle d'où un changement de zone DÉSIGNE sa carte (`#changer-de-zone`).
                // Les deux ne coexistent jamais — un `play` n'est pas un `place_in_zone`.
                $limitedPlay === null ? $placement?->origin : PlayEffectShape::zoneOf($node),
                bindings: $bindings,
                mayAskALocation: $eachAsksALocation,
                anyCardInZone: $placement?->origin !== null,
                // 355.14 — le nombre d'objets à désigner, `null` partout sauf sur un `ready` à
                // montant (`#combien-de-designations`).
                exactly: $designations,
                // 108.3.e (task-160) — « *from your Champion Zone or the board* » (`Swift Scout`).
                alsoOnBoard: $placement !== null && $placement->originAlsoOnBoard,
            )
            : null;

        $requirement = $onEach ? null : $described;

        // 818.1.b — « *Equip … Attaches THE CARD WITH EQUIP to a chosen Unit* » : la carte attachée
        // est la source, ce que l'artefact écrit `target: {determiner: self}` sur les quarante
        // Equipment du corpus. Le champ est vérifié et CONSOMMÉ ici — un `attach` qui viserait
        // autre chose demanderait de désigner deux objets, et la 355.8 n'en pose qu'un.
        $attachesSelf = $effect === ExecutableEffect::Attach && $this->assertAttachesSelf($node, $effectId);

        // 422.1.a — la même consommation, pour un champ qui ne dit PAS la même chose : la clause
        // d'une défausse décrit les cartes à désigner dans sa propre main, pas une cible de la
        // 355.9 (`ExecutableEffect` `#pas-une-cible`). Elle est vérifiée et jetée — le pas ne porte
        // que le nombre, parce que c'est tout ce que la forme acceptée dit de plus.
        // 424.3.a — la SECONDE forme n'a aucune clause à consommer : la carte est déjà désignée
        // (355.15), donc `assertPlainHandSelection()` n'a rien à lire et le pas n'a pas de nombre
        // à porter — il en défausse UNE, celle-là ({@see EffectStep} `#designee-ou-choisie`).
        $boundDiscard = ($bound !== null || $onEventObject) && $effect->choosesFromHand();
        $handChoice = !$boundDiscard && $effect->choosesFromHand()
            && $this->assertPlainHandSelection($node, $effectId);

        // 411.1 / 422.1 (task-127) — les DEUX champs qu'une défausse porte et qu'aucun autre effet
        // ne porte sous cette forme : CHAQUE joueur comme responsable (107, « *Each player
        // discards…* ») et la MAIN ENTIÈRE comme objet de l'action. Les deux sont CONSOMMÉS ici, la
        // discipline de `channelPerformer()` et d'`assertZoneShape()` ; tout autre effet continue
        // de refuser `source` et `fromZone`.
        $byEachSeat = $this->performedByEachSeat($node, $effect);
        $discardsWholeHand = $effect === ExecutableEffect::Discard
            && $this->discardsTheWholeHand($node, $effectId, $byEachSeat);

        // <a id="chaque-siege-ne-peut-pas-choisir"></a>
        // 422.1.a / 419.3 — « *Each player discards 1* » (`Minah Swiftfoot`) demanderait DEUX
        // questions, une par siège, et un arrêt de résolution porte UN siège et UN rang
        // ({@see \App\Plugin\Riftbound\Game\Play\SuspendedResolution}). Le laisser passer ferait
        // défausser le seul contrôleur en prétendant avoir suivi la carte — silencieusement faux,
        // ce que `src/Plugin/Riftbound/.agent/moteur/16-grain-du-refus-et-declenchements.md#grain-action` interdit. « *discards their hand* » n'y tombe pas :
        // il n'y a rien à choisir, donc rien à demander (`#la-main-entiere`).
        if ($byEachSeat && !$discardsWholeHand && $effect->choosesFromHand()) {
            throw new EffectNotCompilable(
                EffectCompilationRefusal::UnsupportedField,
                $effectId . '.source:each_player:chooses',
            );
        }

        // 436.1 / 436.3.a — combien de cartes on regarde, la même consommation par effet que
        // `attachTo`, `resource` ou `toZone` : le nœud porte la réponse dans DEUX champs selon la
        // façon dont la grammaire l'a écrite, et le pas n'en garde que le nombre
        // (`#combien-de-cartes`).
        $predicted = $effect === ExecutableEffect::Predict ? $this->predictCount($node, $effectId) : null;

        // 424.3 — la meme consommation, pour le seul autre effet dont le NOMBRE vive dans la cible :
        // « *Reveal N cards from the top of your Main Deck* » (`#combien-de-cartes-revelees`).
        $revealed = $effect === ExecutableEffect::Reveal
            ? $this->revealCount($node, $effectId, $bindings, $steps)
            : null;

        // 424.3.a — une main révélée n'a AUCUN nombre (`#une-main-revelee`), donc le pas n'en porte
        // pas et le `?? $this->amount()` plus bas ne doit pas retomber sur `reveal.amount:null`.
        $revealsAHand = $effect === ExecutableEffect::Reveal && ($node['fromZone'] ?? null) !== null;

        // 429.1 — `resource`/`domain` sont CONSOMMÉS ici pour ce seul effet, la même discipline
        // que `target`/`attachTo` : un nœud qui ne credite rien ne porte ni l'un ni l'autre, et
        // c'est ce que le contrôle de représentabilité continue de vérifier pour tous les autres.
        $credit = $effect === ExecutableEffect::AddResource ? $this->addResourceCredit($node, $effectId) : null;

        // 430.1 / 430.2 — la même consommation, pour les DEUX champs qu'un `channel` porte et
        // qu'aucun autre effet ne porte : la clause « *a rune* », qui redit l'objet de l'action
        // (`#une-rune-nest-pas-une-cible`), et l'état d'entrée que la 430.2 laisse stipuler.
        $channelsRunes = $effect === ExecutableEffect::Channel
            && $this->assertPlainRuneSelection($node, $effectId);
        $entersExhausted = $effect === ExecutableEffect::Channel
            && $this->assertChanneledEntryState($node, $effectId);

        // 411.1 — QUI channelle, quand ce n'est pas le contrôleur : le PROPRIÉTAIRE d'un objet
        // qu'un pas antérieur a visé, ou CHAQUE joueur (`#qui-channelle`). Le champ `source` est
        // consommé pour ce seul effet, et tout autre rôle est refusé par son nom.
        // 127.1 (task-129) — « *Its **owner** places it on the top or bottom of **their** Main
        // Deck* » (`Keeper's Verdict`) nomme son responsable exactement comme `Retreat` nomme celui
        // de son `channel`, donc c'est le MÊME lecteur : `performedByOwnerOfTarget()` borne la
        // liste, et tout autre rôle reste refusé par son nom.
        $channelPerformer = $effect === ExecutableEffect::Channel || $effect === ExecutableEffect::PlaceInZone
            ? $this->channelPerformer($node, $bindings, $steps, $effectId, $effect)
            : [null, false];

        // 359.3.e.14 / 355.10.d (task-156) — « *Kill a unit at a battlefield. ITS CONTROLLER draws
        // 2* » (`Hidden Blade`) : le responsable est le contrôleur de l'objet que le rang PRÉCÉDENT
        // tue, lu avant qu'il meure (`#le-controleur-de-lobjet-tue`). `source` est consommé pour
        // cette seule forme ; toute autre garde son refus `draw.source`.
        $controllerOfStep = $effect === ExecutableEffect::Draw ? $this->killedObjectController($node, $bindings, $steps) : null;

        // 416 / 355.9.a (task-156) — un recyclage qui DÉSIGNE (« *recycle one of your runes* »,
        // « *up to 4 cards from trashes* ») ou qui fait CHOISIR dans son Trash (« *recycle 3 from
        // your trash* », 416.6) : `#recycler-depuis-une-zone`.
        $recycledTargets = $effect === ExecutableEffect::Recycle && !$recyclesADesignatedCard && $bound === null
            && !$redescribesTheRevealed
            ? $this->recycledTargets($node, $effectId, $bindings)
            : null;
        $recyclesFromTrash = $effect === ExecutableEffect::Recycle && $recycledTargets === null
            && !$recyclesADesignatedCard && !$redescribesTheRevealed && $this->recyclesFromOwnTrash($node);

        if ($recycledTargets !== null) {
            $requirement = $recycledTargets;
        }

        // 194.1.c — `source` est CONSOMMÉ pour ce seul effet, la même discipline que `attachTo`,
        // `resource` ou `toZone` : un effet qui ne fait gagner aucun point ne le porte pas, et le
        // contrôle de représentabilité continue de le refuser pour tous les autres
        // (`#qui-gagne-le-point`).
        // 411.1 — « *Choose a player. **They** [Burn 1]* » : le siège responsable de l'action est
        // celui qu'un pas ANTÉRIEUR a désigné. Lu avant `assertGainedByController()`, qui refuserait
        // sur `gain_point.source:target_binding` un `source` que celui-ci consomme.
        $actorStep = $this->actingSeatStep($node, $bindings, $steps, $effectId, $effect);

        // 411.1 / 411.4 — « *When a player plays a unit here, **THEY** may …* » : le responsable
        // n'est ni le contrôleur ni un rang, c'est le siège du FAIT
        // (`#le-siege-du-fait-accomplit-ce-pas`). `source` est CONSOMMÉ ici pour les trois écritures
        // que le corpus emploie, et tout autre effet continue de le refuser.
        $byPlayerOfEvent = $actorStep === null && $this->performedByPlayerOfEvent($node, $effectId, $effect);

        // 417 / 359.3.f.1 — QUI frappe, quand ce n'est pas la source de la capacité : `source` est
        // CONSOMMÉ pour ce seul effet, et ce qu'il change est le référent de « *its Might* »
        // (`#qui-frappe`). Lu APRÈS `actingSeatStep()`, qui lit le même champ pour un JOUEUR
        // désigné — un `deal_damage` n'est pas de ceux que la 411.1 fait accomplir par un autre,
        // donc les deux ne se marchent jamais dessus.
        $dealtBy = $effect === ExecutableEffect::DealDamage
            ? $this->damageSourceStep($node, $bindings, $steps, $effectId)
            : null;

        // 195 (task-159) — « *you win the game* » : le même `source` que le point, lu par la même
        // garde (`ExecutableEffect` `#win-game`).
        $scoresController = ($effect === ExecutableEffect::GainPoint || $effect === ExecutableEffect::WinGame)
            && $actorStep === null
            && !$byPlayerOfEvent
            && $this->assertGainedByController($node, $effectId);

        // 124.1 / 449 — `toZone` et `fromZone` sont CONSOMMÉS pour ces deux seuls effets, la même
        // discipline que `target`/`attachTo`/`resource` : un effet qui ne change pas de zone ne les
        // porte pas, et le contrôle de représentabilité continue de les refuser pour tous les
        // autres (`#zone-de-destination`).
        // 124 — un `return` devenu `place_in_zone` a déjà consommé ses deux clauses de zone
        // (`#changer-de-zone`), donc `assertZoneShape()` n'a plus rien à y lire.
        $movesZone = $effect === ExecutableEffect::Return || $effect === ExecutableEffect::Move;

        // 447 — voir `#la-troisieme-forme` et `#fromzone-restreint-la-cible` : la forme lue dit si
        // la destination est une QUESTION (449.1) et ce que l'ORIGINE restreint (355.10.b,
        // 359.3.f.1). La première voyage jusqu'au pas, les deux autres jusqu'à la cible.
        $zones = $movesZone
            ? $this->assertZoneShape($node, $effect, $effectId, $onSource, $bindings)
            : new MoveZoneShape();

        // 355.10.b — un `fromZone` ne crée aucune cible : il RESSERRE celle que le nœud décrit
        // déjà. Une instruction qui n'en décrit aucune (`onSource`, une liaison) n'a donc rien à
        // resserrer, et une restriction posée là ne serait lue par personne — d'où le refus.
        if ($zones->restrictsOrigin()) {
            if ($requirement === null) {
                throw new EffectNotCompilable(
                    EffectCompilationRefusal::UnsupportedEffect,
                    $effectId . ':from:' . self::BATTLEFIELD_ZONE . ':no_target',
                );
            }

            $requirement = new TargetRequirement(
                $requirement->cardTypeIds,
                $requirement->controller,
                $requirement->atBattlefield || $zones->fromBattlefield,
                $requirement->atSourceLocation || $zones->fromSourceLocation,
                $requirement->tag,
                $requirement->onChain,
                // 423.1.a / 414.1 — l'état voyage avec le reste : une origine resserrée ne dit
                // rien de l'état, donc l'oublier ici l'effacerait en silence.
                $requirement->state,
                inCombat: $requirement->inCombat,
                equipped: $requirement->equipped,
            );
        }

        foreach (self::UNREPRESENTED_FIELDS as $field) {
            if ($field === 'target'
                && ($described !== null || $bound !== null || $handChoice || $attachesSelf || $onSource
                    || $predicted !== null || $revealed !== null || $channelsRunes
                    || $redescribesTheRevealed
                    // 383.4.a — la clause REDIT l'objet du fait, donc elle est consommée comme une
                    // liaison (`#lobjet-du-fait-est-lantecedent`).
                    || $onEventObject)
            ) {
                continue;
            }

            // 430.2 — `assertChanneledEntryState()` vient de lire ce champ, pour le seul effet
            // dont le règlement écrive une stipulation d'entrée. Tout autre effet continue de le
            // refuser : un `enterExhausted` posé ailleurs serait un état que personne ne lirait.
            if ($field === 'enterExhausted' && $effect === ExecutableEffect::Channel) {
                continue;
            }

            // 434 — `attachTo` porte la cible de la 355.8 pour ce seul effet, donc il est consommé
            // par `requirement()` au lieu d'être refusé (`ExecutableEffect` `#deux-selecteurs`).
            if ($field === 'attachTo' && $effect === ExecutableEffect::Attach) {
                continue;
            }

            // 429.1 — voir `#credit` : `resource` et `domain` sont ce que `addResourceCredit()`
            // vient de lire, pour le seul effet qui en ait besoin.
            if (($field === 'resource' || $field === 'domain') && $credit !== null) {
                continue;
            }

            // 194.1.c — voir `#qui-gagne-le-point` : `assertGainedByController()` vient de le lire,
            // pour le seul effet dont le bénéficiaire ne soit pas déductible du pas.
            // 411.1 — `actingSeatStep()` vient de lire le même champ quand il nomme un joueur
            // DÉSIGNÉ ({@see ExecutableEffect} `#par-un-autre-siege`).
            if ($field === 'source' && ($scoresController || $actorStep !== null)) {
                continue;
            }

            // 411.1 — `performedByPlayerOfEvent()` vient de lire le même champ quand il nomme le
            // siège du FAIT ({@see ExecutableEffect} `#par-le-siege-du-fait`).
            if ($field === 'source' && $byPlayerOfEvent) {
                continue;
            }

            // 411.1 / 422.1 — voir `#la-main-entiere` : `discardedByEachSeat()` et
            // `discardsTheWholeHand()` viennent de lire ces deux champs pour le seul effet dont le
            // corpus écrive « *Each player discards their hand* ».
            if ($field === 'source' && $byEachSeat) {
                continue;
            }

            if ($field === 'fromZone' && $discardsWholeHand) {
                continue;
            }

            // 417 — `damageSourceStep()` vient de lire le même champ pour le seul effet dont la
            // règle nomme un AUTEUR (`#qui-frappe`). Il a déjà refusé toute forme qu'il ne sait pas
            // lire, donc ce qui arrive ici est lu ; tout autre effet continue de refuser `source`.
            if ($field === 'source' && $effect === ExecutableEffect::DealDamage) {
                continue;
            }

            // 411.1 — `channelPerformer()` vient de lire le même champ pour les deux rôles que le
            // corpus écrit sur un `channel` (`#qui-channelle`).
            if ($field === 'source' && $effect === ExecutableEffect::Channel) {
                continue;
            }

            // 124.1 / 449 — voir `#zone-de-destination` : `assertZoneShape()` vient de les lire, et
            // `fromZone` y est vérifié NUL plutôt qu'ignoré.
            if (($field === 'toZone' || $field === 'fromZone') && ($movesZone || $placement !== null)) {
                continue;
            }

            // 420.1 — « *I may BE MOVED with it* » (`Stealthy Pursuer`, task-154) : le passif écrit
            // `source: {role: self}` sur un Move dont l'objet est déjà la source (`onSource`). Rien
            // n'est dit de plus que la cible : c'est le seul rôle consommé, tout autre refuse.
            if ($field === 'source' && $effect === ExecutableEffect::Move && $onSource
                && ($node['source']['role'] ?? null) === 'self'
            ) {
                continue;
            }

            // 189 / 740.1.a (task-169) — « *YOU control it* » : `source: {role: controller}` nomme le
            // siège que `setController()` reçoit déjà (`#tant-que-la-source`), tout autre rôle refuse.
            if ($field === 'source' && $effect === ExecutableEffect::GainControl
                && ($node['source']['role'] ?? null) === self::CONTROLLER_ROLE
            ) {
                continue;
            }

            // 127.1 — « *its owner places it* » : `source` est CONSOMMÉ ici pour ce seul effet, la
            // discipline du `channel` juste au-dessus (`#changer-de-zone`).
            if ($field === 'source' && $placement !== null) {
                continue;
            }

            // 359.3.e.14 / 416 (task-156) — `killedObjectController()`, `recycledTargets()` et
            // `recyclesFromOwnTrash()` viennent de lire ces champs (`#recycler-depuis-une-zone`).
            if (($field === 'source' && $controllerOfStep !== null)
                || (($field === 'target' || $field === 'fromZone') && $recycledTargets !== null)
                || ($field === 'fromZone' && $recyclesFromTrash)
            ) {
                continue;
            }

            // 416.1.c (task-182) — « *Their OWNERS recycle them* » (`Disposal Order`) : le recyclage
            // place déjà chaque carte sous le Main Deck de son propriétaire, donc `source` qui nomme le
            // propriétaire de la MÊME liaison ne dit rien de plus. Toute autre liaison refuse.
            if ($field === 'source' && $recyclesADesignatedCard
                && ($node['source']['role'] ?? null) === self::OWNER_OF_BINDING_ROLE
                && ($node['source']['targetBindingId'] ?? null) === ($node['target']['reference']['targetBindingId'] ?? false)
            ) {
                continue;
            }

            // 424.3.a — `revealsAHand()` vient de lire `fromZone` ET `source` pour ce seul effet
            // (`#une-main-revelee`) : la même discipline que `toZone`/`fromZone` pour un Move.
            if (($field === 'fromZone' || $field === 'source') && $revealsAHand) {
                continue;
            }

            // 419.3.b / 356.1.b — les QUATRE champs qu'un `play` porte et que `PlayEffectShape::read()`
            // vient de consommer : d'où la carte part (419.1.a), où elle entre (355.2.a), quel coût
            // de base est ignoré (356.1.b) et quelle remise s'applique (356.4.a). La même discipline
            // que `toZone`/`fromZone` pour un Move : tout autre effet continue de les refuser.
            // 411.1 — `source` s'y ajoute pour un `play` : « *its owner plays it* » nomme le siège
            // RESPONSABLE de l'acte, ce que `PlayEffectShape::byOwner()` vient de lire.
            if ($limitedPlay !== null
                && in_array($field, ['fromZone', 'toZone', 'ignoresCost', 'costReduction', 'source'], true)
            ) {
                continue;
            }

            if (($node[$field] ?? null) !== null) {
                throw new EffectNotCompilable(EffectCompilationRefusal::UnsupportedField, $effectId . '.' . $field);
            }
        }

        if (($node['_unparsedContext'] ?? []) !== []) {
            throw new EffectNotCompilable(EffectCompilationRefusal::UnparsedContext, $effectId);
        }

        // 359.3.f.4 — le nombre IMPRIMÉ, ou la RECETTE de celui qu'il faudra lire à l'exécution
        // ({@see EffectStep} `#le-montant-derive`). Les deux sont exclusifs, et `amountOf()` est
        // seul à décider lequel : l'écrire en ligne aurait redemandé la sorte du nœud deux fois.
        // 422.1 — « *discards their hand* » n'a PAS de nombre, la stance du `reveal` d'une main et
        // de la carte déjà désignée ({@see EffectStep} `#deux-formes-un-nombre`).
        // 415 — un `ready` dont le nombre est un COMPTE DE DÉSIGNATIONS n'a plus de montant
        // d'effet à lire : `requirement()` vient de le consommer (`#combien-de-designations`), et
        // le laisser arriver à `amountOf()` le referait refuser sous `ready.amount`.
        // 416 — « *recycle THAT card* » (`Sabotage`) : une carte, celle que le rang lié a désignée ;
        // le nombre est la liaison, pas un montant.
        $noAmount = $revealsAHand || $boundDiscard || $discardsWholeHand || $designations !== null
            || ($recyclesADesignatedCard && $bound !== null)
            // 416 (task-156) — un recyclage qui désigne n'a pas de montant : ce sont ses cibles.
            || $recycledTargets !== null;

        // 413.1 / 416.1 — « *draw it* » prend UNE carte, celle du dessus : le nombre est la règle
        // et non la carte (`#la-carte-revelee-est-lobjet-de-laction`). Un `place_in_zone` n'en
        // prend AUCUN — son paramètre est la destination (`ExecutableEffect` `#place-in-zone`) —,
        // donc la question est posée à l'effet plutôt qu'au seul drapeau.
        //
        // 416 / 424 (task-150) — « *then recycle **them*** » (`Teemo, Strategist`) redit un LOT de N
        // cartes révélées et non une seule : le recyclage en prend N, toutes encore au dessus.
        $one = $redescribesTheRevealed && $effect->takesAmount()
            ? ($effect === ExecutableEffect::Recycle ? ($this->referencedRevealSize($node, $bindings, $steps) ?? 1) : 1)
            : null;

        [$printed, $derived] = $noAmount || $revealed !== null || $predicted !== null || $one !== null
            ? [$noAmount ? null : ($revealed ?? $predicted ?? $one), null]
            : $this->amountOf($node, $effect, $dealtBy, $bindings, $this->revealedLotSize($steps));

        return new EffectStep(
            $effect,
            $printed,
            // 355.14.c (task-186) — `#un-split-derive` : la Might de celui qui frappe borne la clause.
            requirement: $splits && $dealtBy !== null ? $requirement?->withAtMostMightOf($dealtBy->step) : $requirement,
            boundToStep: $bound,
            onSource: $onSource,
            resource: $credit?->resource,
            domain: $credit?->domain,
            eachRequirement: $onEach ? $described : null,
            // 449.1 / 355.10.b — le pas dit qu'une case est à NOMMER, jamais laquelle. Deux
            // raisons de le dire, une seule question : la destination d'un Move ou d'un Create
            // (`#la-troisieme-forme`), et le LIEU où un ensemble se trouve (`#le-each-dun-lieu`).
            choosesLocation: $zones->choosesLocation || $eachAsksALocation,
            // 359.3.f.1 — « *to here* » : le pas dit qu'il faudra RELIRE la Location de la source,
            // jamais laquelle ({@see EffectStep} `#la-destination-se-derive`).
            derivesLocationFromSource: $zones->toSourceLocation,
            // 411.1 — le RANG du pas qui a désigné le joueur accomplissant l'action, `null` quand
            // c'est le contrôleur ({@see EffectStep} `#qui-accomplit`).
            actorStep: $actorStep,
            // 383.4.a / 411.1 — les deux coordonnées du FAIT, schéma 1.52 : l'objet qu'il nommait
            // et le siège qui l'a produit ({@see EffectStep} `#lobjet-du-fait`,
            // `#le-siege-du-fait-accomplit`).
            onEventObject: $onEventObject,
            byPlayerOfEvent: $byPlayerOfEvent,
            // 419.3.b — ce que l'instruction change au Process of Play, `null` partout ailleurs
            // ({@see EffectStep} `#le-play-est-un-pas-a-part`).
            play: $limitedPlay,
            // 359.3.f.4 — la RECETTE du montant, `null` quand la carte l'imprime.
            derivedAmount: $derived,
            // 430.2 — « *Channel 1 rune **exhausted*** », `false` partout ailleurs : la 430.2.a
            // fait de « prêt » le défaut ({@see EffectStep} `#letat-dentree-dune-rune`).
            entersExhausted: $entersExhausted,
            // 411.1 — les deux autres façons de nommer le responsable d'une Game Action, `null` et
            // `false` partout ailleurs ({@see EffectStep} `#le-proprietaire-accomplit`).
            ownerOfStep: $channelPerformer[0],
            // 411.1 — `each_player`, lu pour le `channel` (430) comme pour la défausse et la pioche
            // que la task-127 fait entrer (`#chaque-siege-defausse`).
            byEachSeat: $channelPerformer[1] || $byEachSeat,
            // 464.2.c / 355.10.b — les deux lectures que la task-125 ajoute au `toZone` : « *there* »
            // (le Battlefield du Showdown, relu à l'exécution) et la borne d'une destination
            // CHOISIE (`#trois-destinations-de-plus`).
            movesToDefendedBattlefield: $zones->toDefendedBattlefield,
            // 420.1 — « *moved WITH IT* » ({@see EffectStep} `#avec-lobjet-du-fait`).
            movesWithEventObject: $zones->toEventObjectLocation,
            // 446.1 / 355.15 — « *at its destination* » ({@see EffectStep} `#la-ou-est-lobjet-designe`).
            movesToLocationOfStep: $zones->toLocationOfStep,
            destinationIsBattlefield: $zones->battlefieldsOnly,
            // 449.1 / 198.1 (task-168) — `#la-ou-sont-les-siens`.
            destinationHoldsAFellow: $zones->toAFellowsLocation,
            // 170.11.c (task-169) — `EffectStep` `#un-battlefield-open`.
            destinationIsOpen: $zones->toOpenBattlefield,
            // 449.1 (task-169) — `EffectStep` `#vers-ta-base`.
            movesToControllersBase: $zones->toControllersBase,
            // 390.5.b (task-169) — `EffectStep` `#tant-que-la-source`.
            controlsWhileSourceOnBoard: $controlWhileSource,
            // 144.4.a / 144.4.b (task-160) — `EffectStep` `#vers-ou-depuis-sa-base`.
            movesToOrFromBase: $zones->toOrFromBase,
            // 422.1 — « *discards their hand* » : rien à choisir, donc rien à demander
            // ({@see EffectStep} `#la-main-entiere`).
            discardsWholeHand: $discardsWholeHand,
            // 359.3.e.14 / 416.6 (task-156) — `#le-controleur-de-lobjet-tue`, `#recycler-depuis-le-trash`.
            controllerOfStep: $controllerOfStep,
            recyclesFromTrash: $recyclesFromTrash,
            // 108 / 124 — OÙ la carte va, et d'où elle se relit quand aucune cible ne la nomme
            // ({@see CardPlacement} `#deux-facons-de-nommer-la-carte`).
            placement: $placement === null
                ? null
                : new CardPlacement(
                    $placement->destination,
                    $redescribesTheRevealed,
                    // 385.2 — `CardPlacement` `#la-source-depuis-sa-zone`.
                    $onSource ? $placement->origin : null,
                ),
            // 355.14.e — les cibles se PARTAGENT le montant (`#le-split`).
            splitsItsAmount: $splits,
        );
    }

    /**
     * <a id="le-split"></a>
     * **355.14 — le SPLIT** (`Volibear, Furious`, task-145, ⚖️ n°4 option A).
     *
     * ```
     * 355.14.a. If a card specifies that an amount of damage may be split among some number of
     *           Units, then each Unit chosen is Targeted.
     * 355.14.c. A number of Targets can only be chosen up to … the initial amount of damage …
     * 355.14.e. The choice of how much damage is divided … is not decided until the resolution.
     * ```
     *
     * **Deux moitiés, et la première est déjà écrite** : la désignation est un « *up to N* »
     * (355.13, task-132) dont N est le montant imprimé (355.14.c) ; la répartition est l'arrêt
     * `SuspensionStage::Split` (schéma 1.55). La grammaire écrit « *any number* » en
     * `determiner: any` et le partage en `distribution: split` : le nœud est RÉÉCRIT en `up_to`
     * pour que la contrainte de ciblage se lise par le lecteur de la 132, sans une seconde forme.
     *
     * **Un montant DÉRIVÉ entre depuis la task-186** (`Alpha Strike`, « *equal to its Might* », que la
     * grammaire écrit sur un `each`) : son N est la Might de celui qui frappe, chiffrée à la question
     * de la finalisation (`#un-split-derive`) puis relue en résolution (355.14.h). **La 715.3 ne
     * fait pas grandir N** : le Bonus Damage s'ajoute au montant RÉPARTI, jamais au nombre de cibles
     * désignables — le moteur offre moins que la règle, jamais plus.
     *
     * @param array<string, mixed> $node
     */
    private function readsASplit(array $node, ExecutableEffect $effect): bool
    {
        $target = is_array($node['target'] ?? null) ? $node['target'] : [];
        $amount = is_array($node['amount'] ?? null) ? $node['amount'] : [];

        if (($node['distribution'] ?? null) !== 'split' || $effect !== ExecutableEffect::DealDamage
            || ($target['quantity'] ?? null) !== null
        ) {
            return false;
        }

        // <a id="un-split-derive"></a>
        // 355.14.c / 417 (task-186) — « *It deals damage equal to its Might split among enemy units
        // at battlefields* » (`Alpha Strike`) : la population (`each`) est celle où l'on désigne, le
        // montant est la Might de CELUI QUI FRAPPE (`#qui-frappe`), et elle borne le nombre de
        // cibles au moment de la question (`TargetRequirement` `#au-plus-sa-might`).
        if (self::isADerivedSplit($node)) {
            return true;
        }

        return ($target['determiner'] ?? null) === 'any'
            && ($amount['kind'] ?? null) === 'constant'
            && is_int($amount['amount'] ?? null)
            && $amount['amount'] >= 1
            && ($node['source'] ?? null) === null;
    }

    /**
     * `#un-split-derive` — un montant `stat_ref` de Might, frappé par un objet désigné.
     *
     * @param array<string, mixed> $node
     */
    private static function isADerivedSplit(array $node): bool
    {
        $amount = is_array($node['amount'] ?? null) ? $node['amount'] : [];

        return in_array($node['target']['determiner'] ?? null, ['each', 'any'], true)
            && ($amount['kind'] ?? null) === 'stat_ref' && ($amount['stat'] ?? null) === 'might'
            && ($node['source']['role'] ?? null) === 'target_binding';
    }

    /**
     * @param array<string, mixed> $node
     *
     * @return array<string, mixed>
     */
    private function splitAsUpTo(array $node): array
    {
        /** @var array<string, mixed> $target */
        $target = $node['target'];

        if (self::isADerivedSplit($node)) {
            // `#un-split-derive` — « *any number* » à la compilation, borné à la question.
            $target['determiner'] = 'any';
        } else {
            $target['determiner'] = self::UP_TO_DETERMINER;
            $target['quantity'] = ['kind' => 'constant', 'amount' => $node['amount']['amount']];
        }

        $node['target'] = $target;
        unset($node['distribution']);

        return $node;
    }

    /**
     * <a id="chaque-siege-defausse"></a>
     * **411.1 / 107 — CHAQUE joueur accomplit**, ou le contrôleur (task-127).
     *
     * ```
     * 411.1. Game Actions may be the responsibility of up to one player.
     * ```
     *
     * Le jumeau de `channelPerformer()` `#qui-channelle` pour les DEUX autres effets que le corpus
     * fait accomplir par tout le monde — « *Each player discards their hand, **then draws 4*** »
     * (`Invert Timelines`) en nomme deux d'une phrase. Il ne rend qu'un booléen là où le `channel`
     * rend un couple : la troisième façon de nommer un responsable (le PROPRIÉTAIRE d'un objet
     * visé, 127.1) n'a aucun occupant sur ces deux-là, donc l'écrire ici serait un chemin qu'aucune
     * carte n'exerce.
     *
     * **Un rôle inconnu n'est PAS refusé ici** : `actingSeatStep()` a déjà lu la seule autre forme
     * (un joueur DÉSIGNÉ, 355.9.a), et ce qui n'est ni l'un ni l'autre retombe sur le contrôle de
     * représentabilité, qui le nomme `{effet}.source:{rôle}` — un seul site de refus pour ce champ.
     *
     * @param array<string, mixed> $node
     */
    private function performedByEachSeat(array $node, ExecutableEffect $effect): bool
    {
        $source = $node['source'] ?? null;

        if (!is_array($source)) {
            return false;
        }

        return ($source['role'] ?? null) === self::EACH_PLAYER_ROLE && $effect->performedByEachSeat();
    }

    /**
     * <a id="la-main-entiere"></a>
     * **422.1 — la défausse porte-t-elle sur la MAIN ENTIÈRE ?** (task-127)
     *
     * ```
     * 422.1.   Discarding is the act of a player sending one or more cards from their hand to
     *          their Trash.
     * 422.1.a. The player who is performing the discard chooses which card(s) … to discard.
     * ```
     *
     * « *Each player discards **their hand*** » écrit la zone et **aucun montant** : ce n'est pas
     * un « *Discard X* » de la 422.5 dont X se trouverait valoir la taille de la main, c'est la
     * main comme OBJET de l'action. La 422.1.a n'y laisse donc rien à choisir
     * ({@see EffectStep} `#la-main-entiere`).
     *
     * **La zone est vérifiée et non supposée**, et l'OWNER doit être le responsable : une défausse
     * qui viderait la main d'un joueur que l'action ne nomme pas est une carte que ce moteur
     * n'exécute pas. Les deux refus portent leur nom.
     *
     * @param array<string, mixed> $node
     *
     * @throws EffectNotCompilable
     */
    private function discardsTheWholeHand(array $node, string $effectId, bool $byEachSeat): bool
    {
        $from = $node['fromZone'] ?? null;

        if ($from === null) {
            return false;
        }

        $zone = is_array($from) && is_string($from['zoneId'] ?? null) ? $from['zoneId'] : 'malformed';

        if ($zone !== ZoneId::Hand->value) {
            throw new EffectNotCompilable(
                EffectCompilationRefusal::UnsupportedField,
                $effectId . '.from:' . $zone,
            );
        }

        $owner = is_array($from['owner'] ?? null) ? $from['owner'] : [];
        $expected = $byEachSeat ? self::EACH_PLAYER_ROLE : self::CONTROLLER_ROLE;

        if (($owner['role'] ?? null) !== $expected) {
            throw new EffectNotCompilable(
                EffectCompilationRefusal::UnsupportedField,
                $effectId . '.from:hand:owner:' . (is_string($owner['role'] ?? null) ? $owner['role'] : 'none'),
            );
        }

        if (($node['amount'] ?? null) !== null) {
            // 422.5 — « *Discard X from your hand* » dirait DEUX choses du même geste, un nombre et
            // une zone entière. Zéro occupant au corpus, refusé plutôt que tranché.
            throw new EffectNotCompilable(
                EffectCompilationRefusal::UnsupportedField,
                $effectId . '.from:hand:amount',
            );
        }

        return true;
    }

    /**
     * <a id="la-carte-revelee-est-lobjet-de-laction"></a>
     * **413.1 / 416.1 — « *draw it* », « *recycle it* » REDISENT l'objet de l'action** (task-127).
     *
     * ```
     * 413.1.     Drawing a card is the act of taking a single card from the top of a player's Main
     *            Deck and putting it into their hand.
     * 424.1.a.2. [Revealing] does not cause the card to leave the zone it is in.
     * ```
     *
     * « *Reveal the top card of your Main Deck. If it's a gear, **draw it**. Otherwise, **recycle
     * it**.* » : la carte révélée EST le dessus du Main Deck, que le `reveal` n'a pas déplacée. Ce
     * que le « *it* » nomme est donc exactement ce que la 413.1 prend, et ce que la 416 recycle —
     * la clause **redit** l'objet de l'action, elle n'en désigne pas un second.
     *
     * C'est la lecture qu'`assertPlainRuneSelection()` `#une-rune-nest-pas-une-cible` fait déjà
     * pour un `channel` : la 430.1 nomme elle-même l'objet de l'action, donc la clause n'est pas une
     * cible. Ici la règle est la 413.1, et le pas n'en garde que le NOMBRE — un.
     *
     * <a id="pourquoi-le-pas-lie-est-verifie"></a>
     * ## Ce que le pas LIÉ doit être, et pourquoi c'est vérifié
     *
     * Le pas cité doit être un `reveal` d'**une** carte du dessus (`#le-sujet-revele`). Sans ce
     * contrôle, un `draw` lié à un `kill` piocherait une carte en prétendant prendre celle qu'on
     * vient de tuer — une instruction silencieusement fausse, ce que `#grain-action` interdit.
     * Tout autre pas lié laisse le champ `target` au contrôle de représentabilité, qui le nomme
     * `{effet}.target`.
     *
     * **Le montant est vérifié NUL** : « *draw 2 it* » n'existe pas, et deux nombres pour un pas
     * seraient exactement ce que le constructeur d'{@see EffectStep} `#coherence` refuse.
     *
     * @param array<string, mixed> $node
     * @param array<string, int>   $bindings
     * @param list<EffectStep>     $steps
     *
     * @throws EffectNotCompilable
     */
    private function redescribesTheRevealed(
        array $node,
        ExecutableEffect $effect,
        string $effectId,
        array $bindings,
        array $steps,
    ): bool {
        // 124 (task-129) — le TROISIÈME geste que le corpus fasse sur la carte révélée :
        // « *Otherwise, **put it in your trash*** » (`Pakaa Protector`), « *…**put it in your
        // hand*** » (`Ravenbloom Conservatory`). Même clause, même lecture, même conséquence — le
        // pas ne porte ni cible ni nombre, et l'exécution relit le dessus du Main Deck.
        if ($effect !== ExecutableEffect::Draw
            && $effect !== ExecutableEffect::Recycle
            && $effect !== ExecutableEffect::PlaceInZone
        ) {
            return false;
        }

        $target = $node['target'] ?? null;

        if (!is_array($target) || ($target['determiner'] ?? null) !== self::SELF_DETERMINER) {
            return false;
        }

        $binding = $this->referencedBinding($target['reference'] ?? null, self::TARGET_BINDING_ROLE);
        $rank = $binding === null ? null : ($bindings[$binding] ?? null);

        if ($rank === null || !$this->revealsTheTopOfTheDeck($steps[$rank] ?? null, $effect === ExecutableEffect::Recycle)) {
            return false;
        }

        if (($node['amount'] ?? null) !== null) {
            throw new EffectNotCompilable(
                EffectCompilationRefusal::UnsupportedField,
                $effectId . '.target:revealed:amount',
            );
        }

        return true;
    }

    /**
     * <a id="refaire-les-choix"></a>
     * **751 — « *make new choices for IT* »** (`Mystic Reversal`, task-162) : le pas
     * {@see NewChoicesInstruction}, lié au rang qui a désigné l'item (359.3.e.14). Sans liaison vers un
     * rang antérieur, refusé par son nom (`make_new_choices:unbound`).
     *
     * @param array<string, mixed> $node
     * @param list<EffectStep>     $steps
     * @param array<string, int>   $bindings
     *
     * @throws EffectNotCompilable
     */
    private function newChoicesInto(array $node, array &$steps, array $bindings): void
    {
        $of = is_array($node['of'] ?? null) ? $node['of'] : [];
        $binding = ($of['reference']['role'] ?? null) === self::TARGET_BINDING_ROLE
            ? ($of['reference']['targetBindingId'] ?? null)
            : null;
        $rank = is_string($binding) ? ($bindings[$binding] ?? null) : null;

        if ($rank === null || ($of['determiner'] ?? null) !== self::SELF_DETERMINER) {
            throw new EffectNotCompilable(EffectCompilationRefusal::UnsupportedNode, 'make_new_choices:unbound');
        }

        $steps[] = new EffectStep(new NewChoicesInstruction($rank));
    }

    /**
     * <a id="tant-que-la-source"></a>
     * **390.5.b / 477.1.a — « *You control it UNTIL I LEAVE THE BOARD* »** (`Akshan, Mischievous`,
     * task-169) : la durée d'un changement de contrôle, lue sur le nœud. Sans durée, `false` ;
     * `while_source_on_board` rend `true` ({@see EffectStep} `#tant-que-la-source`) ; toute autre
     * durée sur un `gain_control` REFUSE par son nom plutôt que d'être tue — le contrôle deviendrait
     * permanent en silence.
     *
     * @param array<string, mixed> $node
     *
     * @throws EffectNotCompilable
     */
    private function controlWhileSourceOnBoard(array $node, ExecutableEffect $effect, string $effectId): bool
    {
        $duration = $node['duration'] ?? null;

        // La durée d'un autre effet est lue par son propre site (`preventionWindow()` pour la 437).
        if ($duration === null || $effect !== ExecutableEffect::GainControl) {
            return false;
        }

        $kind = is_array($duration) && is_string($duration['kind'] ?? null) ? $duration['kind'] : 'malformed';

        if ($kind !== EffectDuration::WhileSourceOnBoard->value
            || ($duration['condition'] ?? null) !== null
        ) {
            throw new EffectNotCompilable(EffectCompilationRefusal::UnsupportedNode, $effectId . ':duration:' . $kind);
        }

        return true;
    }

    /**
     * <a id="le-controle-dun-item-de-chain"></a>
     * **355.9.a.2 — un changement de contrôle qui vise la CHAIN est refusé par son nom** (task-130).
     *
     * ```
     * 355.9.a.2. "Spell" and "ability" refer to objects on the Chain.
     * ```
     *
     * « *Gain control of a spell. You may make new choices for it.* » (`Mystic Reversal`,
     * ogn-080-298) ne désigne aucun objet du Board : la cible est un **Chain Item**, qui a son
     * propre contrôleur (329) et dont les choix sont FIGÉS (355.15). Reprendre les deux est un
     * chantier de Chain, et rien de ce que la 189 sait écrire ne s'y applique.
     *
     * **Sans ce refus la carte serait offerte et silencieusement fausse** : le compilateur
     * produirait une contrainte de Board portant `cardTypeIds: ['spell']`, qui ne trouverait jamais
     * de candidate — la carte serait injouable par la 355.8, sans qu'aucun motif ne dise pourquoi.
     *
     * **Ce n'est PAS `targetsTheChain()`** ({@see ExecutableEffect} `#cinquieme-axe`) : cet axe dit
     * où un effet **sait** chercher, et celui-ci ne sait pas. Le lire sur le TYPE écrit dans le nœud
     * est ce qui convient ici, parce que c'est le seul endroit où la carte le dit.
     *
     * @param array<string, mixed> $node
     *
     * @throws EffectNotCompilable
     */
    private function assertControlsABoardObject(array $node, ExecutableEffect $effect, string $effectId): void
    {
        if ($effect !== ExecutableEffect::GainControl && $effect !== ExecutableEffect::LoseControl) {
            return;
        }

        $target = is_array($node['target'] ?? null) ? $node['target'] : [];
        $filter = is_array($target['filter'] ?? null) ? $target['filter'] : [];
        $types = is_array($filter['cardTypeIds'] ?? null) ? $filter['cardTypeIds'] : [];

        // 191.2 (task-162) — « *Gain control of a SPELL* » est écrit (`EffectExecutor`
        // `#le-controle-dun-sort`) ; une capacité (191.4.b : son contrôle ne suit pas celui de sa
        // source) et la perte de contrôle d'un sort gardent le refus.
        if ($effect === ExecutableEffect::GainControl && $types === ['spell']) {
            return;
        }

        if (in_array('spell', $types, true) || in_array('ability', $types, true)) {
            throw new EffectNotCompilable(
                EffectCompilationRefusal::UnsupportedEffect,
                $effectId . ':on_chain',
            );
        }
    }

    /**
     * <a id="redit-lobjet-lie"></a>
     * **359.3.e.14 — « *Lose control of **that unit*** » REDIT l'objet d'un pas antérieur** (task-130),
     * et la clause qui l'accompagne ne dit rien de plus que la liaison.
     *
     * `Hostile Takeover` (sfd-202-221) écrit « *Take control of an enemy unit at a battlefield. …
     * Lose control of that unit and recall it at end of turn.* » : la grammaire pose une liaison
     * vers le `gain_control` **et** recopie sa classification (`cardTypeIds: ['unit']`).
     * {@see self::boundToStep()} refuse tout filtre non vide — une liaison ne décrit rien —, donc la
     * clause tomberait sur `:reference` alors qu'elle nomme un objet déjà choisi.
     *
     * C'est la lecture qu'{@see self::redescribesTheRevealed()} fait pour « *draw **it*** » : une
     * clause qui **redit** l'objet de l'action n'en désigne pas un second.
     *
     * <a id="jamais-plus-que-la-liaison"></a>
     * ## Ce que la redescription a le droit de dire : rien de neuf
     *
     * Les types recopiés doivent être un **sous-ensemble** de ceux que le pas lié exigeait déjà.
     * Une clause qui dirait PLUS — un contrôleur, une zone, un type que la liaison n'avait pas —
     * serait une seconde contrainte appliquée à un objet déjà figé (355.15), c'est-à-dire un filtre
     * que personne ne vérifierait jamais. Chaque forme refusée porte son nom.
     *
     * **Bornée à `lose_control` et `counter`** (task-170, `Riposte`), la stance de
     * `redescribesTheRevealed()` : un effet y entre le jour où une carte du corpus l'écrit, jamais avant.
     *
     * @param array<string, mixed> $node
     * @param array<string, int>   $bindings
     * @param list<EffectStep>     $steps
     *
     * @throws EffectNotCompilable
     */
    private function redescribedBinding(
        array $node,
        ExecutableEffect $effect,
        string $effectId,
        array $bindings,
        array $steps,
    ): ?int {
        // 425 (task-170) — « *Choose … a spell. COUNTER THAT SPELL …* » (`Riposte`) redit le sort
        // désigné au rang de son `choose`, avec sa classification : la même lecture.
        if ($effect !== ExecutableEffect::LoseControl && $effect !== ExecutableEffect::Counter) {
            return null;
        }

        $target = is_array($node['target'] ?? null) ? $node['target'] : [];
        $binding = $this->referencedBinding($target['reference'] ?? null, self::TARGET_BINDING_ROLE);
        $rank = $binding === null ? null : ($bindings[$binding] ?? null);

        if ($binding === null) {
            return null;
        }

        if ($rank === null) {
            // <a id="la-liaison-vit-dehors"></a>
            // 390.2 — la liaison est écrite dans l'effet EXTÉRIEUR : « *Take control of an enemy
            // unit … **Lose control of that unit** … at end of turn* » (`Hostile Takeover`) inscrit
            // une capacité retardée dont l'effet nomme l'objet que le SORT a désigné, et une
            // capacité retardée se recompile seule ({@see \App\Plugin\Riftbound\Game\Delayed\DelayedAbility}
            // `#la-recette`) — ses `bindings` partent donc vides.
            //
            // **Ce qui le débloquerait est un CHAMP de plus sur l'inscription**, donc une montée de
            // schéma : `DelayedAbility::$boundToInstanceId` (1.39) existe et dit ce que le
            // DÉCLENCHEUR surveille (359.3.e.14), pas ce que son effet vise — les confondre ferait
            // lire `ending_step_started` comme « concerne cette unité », c'est-à-dire une capacité
            // qui ne partirait jamais. Refusé par son nom plutôt que deviné.
            throw new EffectNotCompilable(
                EffectCompilationRefusal::UnsupportedField,
                $effectId . ':binding:outer',
            );
        }

        if (($target['determiner'] ?? null) !== self::SUPPORTED_DETERMINER
            || ($target['quantity'] ?? null) !== null
            || ($target['zone'] ?? null) !== null
        ) {
            throw new EffectNotCompilable(
                EffectCompilationRefusal::TargetingEffect,
                $effectId . ':redescribes:shape',
            );
        }

        $filter = is_array($target['filter'] ?? null) ? $target['filter'] : [];

        foreach ($filter as $field => $value) {
            if ($field !== 'cardTypeIds' && ($value ?? []) !== [] && $value !== null) {
                throw new EffectNotCompilable(
                    EffectCompilationRefusal::TargetingEffect,
                    $effectId . ':redescribes:' . (is_string($field) ? $field : 'malformed'),
                );
            }
        }

        $types = array_values(array_map(strval(...), is_array($filter['cardTypeIds'] ?? null) ? $filter['cardTypeIds'] : []));
        $bound = $steps[$rank]->requirement?->cardTypeIds;

        if ($bound === null || array_diff($types, $bound) !== []) {
            // 355.15 — la clause dit PLUS que la liaison (ou la liaison ne décrivait rien) : le
            // filtre porterait sur un objet déjà choisi, donc personne ne le vérifierait.
            throw new EffectNotCompilable(
                EffectCompilationRefusal::TargetingEffect,
                $effectId . ':redescribes:narrows',
            );
        }

        return $rank;
    }

    /**
     * <a id="combien-de-cartes"></a>
     * **436.1 / 436.3.a — combien de cartes ce `predict` fait regarder**, jamais moins de une.
     *
     * ```
     * 436.1.   Predicting a card is the act of looking at a single card from the top of the Main
     *          Deck and choosing whether or not to Recycle it.
     * 436.3.a. If omitted, X is presumed to be 1.
     * ```
     *
     * **La grammaire écrit la même chose de trois façons, mesuré sur les 26 nœuds du corpus** —
     * et c'est pour ça que ce lecteur existe plutôt qu'un `amount()` nu :
     *
     * | Forme | Nœuds | Ce qu'elle dit |
     * |---|---|---|
     * | `amount: {constant N}`, `target: null` | 4 | « *Predict N* » |
     * | `amount: null`, `target: null` | 5 | « *Predict* » — X vaut 1 (436.3.a) |
     * | `amount: null`, `target: exactly N du dessus du `main_deck`` | 17 | « *look at the top N cards …* », la forme longue |
     *
     * La troisième est **lue** et non refusée, parce qu'elle ne dit rien de plus : la zone y est
     * le Main Deck du contrôleur et la position son dessus, c'est-à-dire exactement ce que la
     * 436.1 impose déjà. La refuser aurait laissé dehors les deux tiers du corpus pour une
     * différence d'orthographe. Toute AUTRE forme de `target` est refusée en la nommant — un
     * `predict` qui regarderait le deck d'en face n'est pas la même règle.
     *
     * @param array<string, mixed> $node
     *
     * @throws EffectNotCompilable
     */
    private function predictCount(array $node, string $effectId): int
    {
        $target = $node['target'] ?? null;

        if ($target === null) {
            // 436.3.a — un `amount` absent vaut 1, et `amount()` le refuserait : `needsAmount()`
            // répond `false` pour ce seul effet, précisément pour laisser ce défaut s'appliquer.
            return $this->amount($node, ExecutableEffect::Predict) ?? 1;
        }

        if (($node['amount'] ?? null) !== null) {
            // Les deux champs ensemble diraient le nombre deux fois, et rien ne garantit qu'ils
            // disent le même : aucun nœud du corpus ne le fait, et le contrôle est ce qui le
            // vérifie.
            throw new EffectNotCompilable(EffectCompilationRefusal::UnsupportedNode, $effectId . ':amount_and_target');
        }

        if (!is_array($target)) {
            throw new EffectNotCompilable(EffectCompilationRefusal::UnsupportedNode, $effectId . '.target:malformed');
        }

        $zone = is_array($target['zone'] ?? null) ? $target['zone'] : [];
        $owner = is_array($zone['owner'] ?? null) ? $zone['owner'] : [];

        // <a id="le-deck-dun-autre"></a>
        // 108.4 / 127.1 (task-144) — deux formes ont chacune leur nom, parce que ce qu'elles
        // demandent n'est pas le même travail : la RUNE DECK (`Twisted Fate, Gambler`, ⚖️ n°4 —
        // une zone que `TargetZone` n'a pas, un recyclage de rune et un mode DÉRIVÉ de la carte
        // révélée) et le Main Deck d'un AUTRE joueur (`Blind Fury`, dont la grammaire lie « *their*
        // » à la liaison d'un `choose` vide et PERD la prise « *banish it, then play it, ignoring
        // its cost* » sans un diagnostic — le travail est de GRAMMAIRE avant d'être de moteur).
        if (($zone['zoneId'] ?? null) !== self::PREDICT_ZONE) {
            $zoneId = is_string($zone['zoneId'] ?? null) ? $zone['zoneId'] : 'none';

            throw new EffectNotCompilable(EffectCompilationRefusal::UnsupportedField, $effectId . '.target:zone:' . $zoneId);
        }

        if (($owner['role'] ?? null) !== self::CONTROLLER_ROLE) {
            $role = is_string($owner['role'] ?? null) ? $owner['role'] : 'none';

            throw new EffectNotCompilable(
                EffectCompilationRefusal::UnsupportedField,
                $effectId . '.target:zone:owner:' . $role,
            );
        }

        if (($zone['position'] ?? null) !== self::PREDICT_POSITION) {
            throw new EffectNotCompilable(EffectCompilationRefusal::UnsupportedField, $effectId . '.target:zone:position');
        }

        if (($target['determiner'] ?? null) !== self::HAND_SELECTION_DETERMINER) {
            $determiner = is_string($target['determiner'] ?? null) ? $target['determiner'] : 'malformed';

            throw new EffectNotCompilable(
                EffectCompilationRefusal::UnsupportedField,
                $effectId . '.target:determiner:' . $determiner,
            );
        }

        $quantity = is_array($target['quantity'] ?? null) ? $target['quantity'] : [];

        if (($quantity['kind'] ?? null) !== 'constant' || !is_int($quantity['amount'] ?? null)) {
            throw new EffectNotCompilable(EffectCompilationRefusal::UnsupportedNode, $effectId . '.target:quantity');
        }

        foreach (is_array($target['filter'] ?? null) ? $target['filter'] : [] as $field => $value) {
            if (($value ?? []) !== [] && $value !== null) {
                throw new EffectNotCompilable(
                    EffectCompilationRefusal::UnsupportedField,
                    $effectId . '.target:filter:' . (is_string($field) ? $field : 'malformed'),
                );
            }
        }

        return $quantity['amount'];
    }

    /**
     * <a id="combien-de-cartes-revelees"></a>
     * **424.3 — combien de cartes ce `reveal` présente, et depuis QUELLE zone.**
     *
     * ```
     * 424.3.   This action is formatted as "Reveal cards from [zone]." or "Reveal [Zone]."
     * 424.2.a. Players may only Reveal cards from Private or Secret zones when instructed to do so
     *          by Game Effects.
     * ```
     *
     * Le jumeau de `predictCount()` (`#combien-de-cartes`) et pour la même raison : le dictionnaire
     * donne à `reveal` un paramètre `amount` obligatoire, et **aucun** des 33 nœuds du corpus ne le
     * remplit — ils écrivent tous le nombre et la zone dans le `target`.
     *
     * ## UNE forme passe, et les cinq autres sont refusées en les nommant — mesuré
     *
     * | Ce que l'artefact porte | Nœuds | Verdict |
     * |---|---|---|
     * | `determiner: exactly`, `quantity` constante, filtre vide, `zone: main_deck / controller / top` | **15** | accepté |
     * | `fromAmong: reveal_target_1` — « *reveal a gear from among them* » | 8 | `reveal.target:from_among` |
     * | `fromZone: hand` d'un adversaire désigné | 7 | `reveal.from:hand` |
     * | `zone: rune_deck` | 1 | `reveal.target:zone:rune_deck` (task-144, ⚖️ n°4) |
     * | `zone.owner: target_binding` (le deck d'en face) | 1 | `reveal.target:zone:owner:target_binding` (task-144, `#le-deck-dun-autre`) |
     * | `reference: predicted_card` — re-révéler ce qu'on vient de prédire | 1 | `reveal.target:reference` |
     *
     * <a id="rien-ne-lie"></a>
     * ## Le `bindingId` du nœud est CONSOMMÉ et rien ne le stocke
     *
     * Les 15 nœuds acceptés portent `bindingId: reveal_target_1`, et les 8 refusés ci-dessus sont
     * précisément ceux qui le **relisent** (« *…and draw it* », « *for each card with [Hidden]* »).
     * Stocker l'ensemble révélé n'aurait donc **aucun lecteur** : `draw` (413) ne prend pas de cible
     * (`ExecutableEffect::needsTarget()`), et les huit consommateurs sont refusés sur leur propre
     * forme. C'est la stance de `predict` — « *rien des cartes regardées n'est stocké* » — et la
     * règle la rend gratuite : la 424.1.a.2 laisse les cartes dans leur zone, donc le dessus du deck
     * reste le dessus du deck et se relit.
     *
     * @param array<string, mixed> $node
     * @param array<string, int>   $bindings
     * @param list<EffectStep>     $steps
     *
     * @throws EffectNotCompilable
     */
    private function revealCount(array $node, string $effectId, array $bindings, array $steps): ?int
    {
        $from = $node['fromZone'] ?? null;

        if ($from !== null) {
            return $this->revealsAHand($node, $from, $effectId, $bindings, $steps);
        }

        $target = $node['target'] ?? null;

        if (!is_array($target)) {
            throw new EffectNotCompilable(EffectCompilationRefusal::UnsupportedField, $effectId . '.target:none');
        }

        if (($target['fromAmong'] ?? null) !== null) {
            // 424.4.a — choisir PARMI ce qui vient d'être révélé est une question de plus, que rien
            // ne sait poser (`#rien-ne-lie`).
            throw new EffectNotCompilable(
                EffectCompilationRefusal::UnsupportedField,
                $effectId . '.target:from_among',
            );
        }

        if (($target['reference'] ?? null) !== null) {
            throw new EffectNotCompilable(
                EffectCompilationRefusal::UnsupportedField,
                $effectId . '.target:reference',
            );
        }

        $zone = is_array($target['zone'] ?? null) ? $target['zone'] : [];
        $owner = is_array($zone['owner'] ?? null) ? $zone['owner'] : [];

        // <a id="le-deck-dun-autre"></a>
        // 108.4 / 127.1 (task-144) — deux formes ont chacune leur nom, parce que ce qu'elles
        // demandent n'est pas le même travail : la RUNE DECK (`Twisted Fate, Gambler`, ⚖️ n°4 —
        // une zone que `TargetZone` n'a pas, un recyclage de rune et un mode DÉRIVÉ de la carte
        // révélée) et le Main Deck d'un AUTRE joueur (`Blind Fury`, dont la grammaire lie « *their*
        // » à la liaison d'un `choose` vide et PERD la prise « *banish it, then play it, ignoring
        // its cost* » sans un diagnostic — le travail est de GRAMMAIRE avant d'être de moteur).
        if (($zone['zoneId'] ?? null) !== self::PREDICT_ZONE) {
            $zoneId = is_string($zone['zoneId'] ?? null) ? $zone['zoneId'] : 'none';

            throw new EffectNotCompilable(EffectCompilationRefusal::UnsupportedField, $effectId . '.target:zone:' . $zoneId);
        }

        if (($owner['role'] ?? null) !== self::CONTROLLER_ROLE) {
            $role = is_string($owner['role'] ?? null) ? $owner['role'] : 'none';

            throw new EffectNotCompilable(
                EffectCompilationRefusal::UnsupportedField,
                $effectId . '.target:zone:owner:' . $role,
            );
        }

        if (($zone['position'] ?? null) !== self::PREDICT_POSITION) {
            throw new EffectNotCompilable(EffectCompilationRefusal::UnsupportedField, $effectId . '.target:zone:position');
        }

        if (($target['determiner'] ?? null) !== self::HAND_SELECTION_DETERMINER) {
            $determiner = is_string($target['determiner'] ?? null) ? $target['determiner'] : 'malformed';

            throw new EffectNotCompilable(
                EffectCompilationRefusal::UnsupportedField,
                $effectId . '.target:determiner:' . $determiner,
            );
        }

        $quantity = is_array($target['quantity'] ?? null) ? $target['quantity'] : [];

        if (($quantity['kind'] ?? null) !== 'constant' || !is_int($quantity['amount'] ?? null)) {
            throw new EffectNotCompilable(EffectCompilationRefusal::UnsupportedNode, $effectId . '.target:quantity');
        }

        foreach (is_array($target['filter'] ?? null) ? $target['filter'] : [] as $field => $value) {
            if (($value ?? []) !== [] && $value !== null) {
                throw new EffectNotCompilable(
                    EffectCompilationRefusal::UnsupportedField,
                    $effectId . '.target:filter:' . (is_string($field) ? $field : 'malformed'),
                );
            }
        }

        if (($node['amount'] ?? null) !== null) {
            // Les deux champs ensemble diraient le nombre deux fois — la garde de `predictCount()`.
            throw new EffectNotCompilable(EffectCompilationRefusal::UnsupportedNode, $effectId . ':amount_and_target');
        }

        return $quantity['amount'];
    }

    /**
     * <a id="une-main-revelee"></a>
     * **424.3.a — révéler la MAIN d'un joueur désigné, et non N cartes d'un deck.**
     *
     * ```
     * 424.3.a. … "Choose an opponent and reveal your hand. That player picks a card in your
     *          hand…" When instructed to reveal their hand, that player reveals the cards
     *          currently in their hand.
     * 424.1.a.2. Cards remain in the zone they are being Revealed from.
     * ```
     *
     * **Rend `null`, et `null` n'est pas zéro** : le nombre n'est écrit nulle part parce que la
     * règle ne le demande pas — on présente la main *courante*, quelle qu'elle soit. C'est le seul
     * `reveal` du corpus dont la quantité ne soit pas une constante, et le pas la porte donc en
     * ABSENCE, que {@see \App\Plugin\Riftbound\Game\Effect\EffectExecutor::reveal()} lit
     * comme « la main » — la stance de `.agent/routing.md`, « *une ABSENCE et un VIDE ne disent pas
     * la même chose* ».
     *
     * **QUI révèle est lu ailleurs** : `source` nomme le joueur désigné, et `actingSeatStep()` en
     * fait le siège responsable de l'action (411.1). Ce lecteur ne vérifie que la ZONE, et il exige
     * que son propriétaire soit **le même** que celui du `source` — deux liaisons différentes
     * feraient révéler la main de l'un au nom de l'autre.
     *
     * **Tout le reste garde son refus par son nom** : une autre zone (`reveal.from:{zone}`), un
     * propriétaire qui n'est pas une liaison vers un joueur (`reveal.from:hand:owner:{role}` —
     * `chosen_opponent` y tombe), et une cible posée à côté (`reveal.from:hand:target`), qui dirait
     * le nombre deux fois.
     *
     * @param array<string, mixed> $node
     * @param array<string, int>   $bindings
     * @param list<EffectStep>     $steps
     *
     * @throws EffectNotCompilable
     */
    private function revealsAHand(array $node, mixed $from, string $effectId, array $bindings, array $steps): null
    {
        $zoneId = is_array($from) && is_string($from['zoneId'] ?? null) ? $from['zoneId'] : 'malformed';

        if ($zoneId !== ZoneId::Hand->value) {
            throw new EffectNotCompilable(EffectCompilationRefusal::UnsupportedField, $effectId . '.from:' . $zoneId);
        }

        $owner = is_array($from) && is_array($from['owner'] ?? null) ? $from['owner'] : [];
        $binding = $this->referencedBinding($owner, 'target_binding');
        $rank = $binding === null ? null : ($bindings[$binding] ?? null);

        $designation = $rank === null ? null : ($steps[$rank] ?? null);

        if ($designation === null || !($designation->requirement?->isPlayer() ?? false)) {
            $role = is_string($owner['role'] ?? null) ? $owner['role'] : 'malformed';

            throw new EffectNotCompilable(
                EffectCompilationRefusal::UnsupportedField,
                $effectId . '.from:hand:owner:' . $role,
            );
        }

        // 411.1 — la main révélée est celle du joueur qui révèle. Les deux champs nomment la même
        // liaison sur les six nœuds du corpus, et un désaccord serait un artefact dont on ne peut
        // rien faire plutôt qu'une carte à instruire.
        if ($this->referencedBinding($node['source'] ?? null, 'target_binding') !== $binding) {
            throw new EffectNotCompilable(
                EffectCompilationRefusal::UnsupportedField,
                $effectId . '.from:hand:source',
            );
        }

        if (($node['target'] ?? null) !== null || ($node['amount'] ?? null) !== null) {
            // 424.3.a ne compte rien : une quantité posée à côté dirait le nombre d'une main.
            throw new EffectNotCompilable(
                EffectCompilationRefusal::UnsupportedField,
                $effectId . '.from:hand:target',
            );
        }

        return null;
    }

    /**
     * <a id="credit"></a>
     * **429.1 — ce que ce nœud `add_resource` crédite**, ou un refus nommé (task-51, tranche 1,
     * `ExecutableEffect::AddResource` `#formes-sures`).
     *
     * Trois formes SÛRES et rien de plus : un montant **constant** (les `chosen_amount` du corpus
     * demanderaient une question que ce moteur ne sait pas poser à l'annonce d'un `[Add]`, 429.2
     * le résolvant sans fenêtre), une Energy sans domaine, un Power **nommé** (163.2.a) ou un Power
     * **UNIVERSEL** (163.2.b, task-112).
     *
     * <a id="luniversel-a-un-pool"></a>
     * **Le Power universel compile depuis la task-112**, et ce qui a changé n'est pas cette lecture
     * mais le **pool** : {@see AddAbility::poolKey()} rendait déjà `universal` et rien ne savait
     * dépenser cette colonne, donc le refus `add_resource:power_without_domain` disait vrai. Le
     * schéma 1.47 la porte, {@see \App\Plugin\Riftbound\Game\Play\CardCost::coveredBy()} la
     * compte et {@see \App\Plugin\Riftbound\Game\Player::spendPowerFor()} la dépense en dernier
     * — le crédit a enfin un endroit où atterrir et un chemin pour en repartir.
     *
     * **Un domaine VIDE n'est pas un domaine absent** : l'artefact d'un `[Add] [A]` écrit
     * `domain: null`, et une chaîne vide serait une couleur que rien ne nomme. Le lecteur exige
     * donc `null` et refuse le reste ({@see AddAbility} `#la-clef-du-universel`).
     *
     * `AddAbility` porte la même validation ENERGY/domaine dans son constructeur — ce contrôle-ci
     * ne la double pas, il la précède : refuser AVANT de construire l'objet nomme la carte, quand
     * l'`InvalidArgumentException` d'`AddAbility` ne nommerait qu'un contrat de code.
     *
     * @param array<string, mixed> $node
     *
     * @throws EffectNotCompilable
     */
    private function addResourceCredit(array $node, string $effectId): AddAbility
    {
        $amount = $node['amount'] ?? null;
        $amountKind = is_array($amount) && is_string($amount['kind'] ?? null) ? $amount['kind'] : 'malformed';

        if ($amountKind !== 'constant' || !is_int($amount['amount'] ?? null)) {
            throw new EffectNotCompilable(
                EffectCompilationRefusal::UnsupportedEffect,
                $effectId . ':amount:' . ($amountKind === 'chosen_amount' ? 'chosen' : $amountKind),
            );
        }

        $resource = is_string($node['resource'] ?? null) ? $node['resource'] : 'malformed';
        $domain = is_string($node['domain'] ?? null) ? $node['domain'] : null;

        if ($resource !== AddAbility::ENERGY && $resource !== AddAbility::POWER) {
            throw new EffectNotCompilable(EffectCompilationRefusal::UnsupportedEffect, $effectId . ':resource:' . $resource);
        }

        // 163.2.b — un Power **UNIVERSEL** n'a pas de domaine imprimé, et il est désormais crédité
        // sous sa propre clef (`#luniversel-a-un-pool`) : `AddAbility::poolKey()` le range, le pool
        // le porte (schéma 1.47), et la 163.2.b le laisse payer n'importe quelle couleur. Une chaîne
        // VIDE, en revanche, n'est pas ça — c'est un domaine que la grammaire a perdu, et la laisser
        // passer crediterait un universel là où la carte imprime une couleur.
        if ($resource === AddAbility::POWER && $domain === '') {
            throw new EffectNotCompilable(EffectCompilationRefusal::UnsupportedEffect, $effectId . ':power_domain_empty');
        }

        // 163.1.a — « Energy has no Domain. » Aucune carte du corpus ne porte cette forme
        // aujourd'hui ; le refus est écrit quand même, la stance des `match` qui lèvent
        // (`AddAbility`'s own constructor guard, lu ici avant de construire l'objet).
        if ($resource === AddAbility::ENERGY && $domain !== null) {
            throw new EffectNotCompilable(EffectCompilationRefusal::UnsupportedEffect, $effectId . ':energy_with_domain');
        }

        return new AddAbility($resource, $domain, $amount['amount']);
    }

    /**
     * **827.1.b.1 — ce nœud nomme-t-il sa propre SOURCE plutôt qu'une cible ?**
     *
     * <a id="nomme-sa-source"></a>
     * ## Un prédicat, jamais un refus — et c'est ce qui le distingue d'`assertAttachesSelf()`
     *
     * Le garde de l'attache **lève** sur autre chose que `self`, parce que la 818.1.b ne connaît
     * qu'une forme : un `[Equip]` attache « *the card with Equip* », et une carte qui en
     * attacherait une autre demanderait de désigner deux objets là où la 355.8 n'en pose qu'un.
     * L'Empower n'a pas cette borne — la 441.1 en rend Empowered « *one or more Game Objects* » —,
     * donc un nœud qui nomme autre chose **retombe sur `requirement()`** et se fait refuser par la
     * forme de son ciblage, avec le détail qui dit lequel.
     *
     * **Mesuré sur le corpus** : 68 nœuds `empower`, dont **64** portent exactement cette forme
     * (`determiner: self`, aucun filtre, aucune zone, aucune référence) — celle que la 827.1.c.1
     * écrit, « *[Cost]: Empower **this*** ». Les quatre autres disent `determiner: a` avec un
     * filtre, et **aucune de leurs cartes n'entre** : leur refus vient d'ailleurs.
     *
     * **Un `target` ABSENT n'est pas la source**, et le distinguer compte : une instruction qui ne
     * nomme rien retombe sur `requirement()`, qui la refuse sous `…:no_target` (355.8, « *offert,
     * il viserait n'importe quoi* »). Répondre `true` ici ferait Empowerer la source d'un nœud qui
     * ne l'a jamais désignée.
     *
     * @param array<string, mixed> $node
     */
    private function namesItsSource(array $node, string $field): bool
    {
        $target = $node[$field] ?? null;

        if (!is_array($target) || ($target['determiner'] ?? null) !== self::SELF_DETERMINER) {
            return false;
        }

        // 359.3.e.14 — une RÉFÉRENCE À UNE LIAISON n'est pas la source, c'est la cible qu'un pas
        // antérieur a déjà choisie (`#liaisons`). Les deux formes portent le même `determiner:
        // self`, donc les confondre ferait agir sur la carte qui parle plutôt que sur celle dont
        // elle parle — un « return IT » qui renverrait la source, sans erreur et sans trace.
        //
        // **DEUX nœuds `empower` du corpus portent cette forme** (mesuré : 62 en `role: self`,
        // 2 en `role: target_binding`), donc ce garde ne s'ajoute pas pour la task-53 seule — il
        // répare un silence que le `determiner` nu laissait passer depuis la task-41. Ce qu'ils
        // deviennent est un `boundToStep()` ordinaire, c'est-à-dire ce que leur texte dit.
        $reference = $target['reference'] ?? null;

        return $reference === null
            || (is_array($reference) && ($reference['role'] ?? null) === self::SELF_DETERMINER);
    }

    /**
     * **355.10.d — ce nœud décrit-il TOUS les objets d'un ensemble plutôt qu'une cible ?**
     *
     * <a id="decrit-un-ensemble"></a>
     * Un prédicat, jamais un refus — la stance de `#nomme-sa-source` : ce qu'il rend `false` retombe
     * sur `requirement()` et s'y fait refuser par la forme de son ciblage, avec le détail qui dit
     * laquelle. Il ne lit que le **déterminant** ; tout le reste (le filtre, la zone, la référence)
     * est vérifié par `requirement()` lui-même, appelé avec `$each: true` — sans quoi deux lectures
     * d'un même nœud finiraient par ne plus dire la même chose.
     *
     * **Il ne s'applique qu'à un effet qui CIBLE** (`needsTarget()`), et c'est l'appelant qui le
     * garde : un `draw` ou un `channel` ne porte aucun nœud de cible, donc « chacun » n'y a pas de
     * sens et un `each` y serait un champ que le contrôle de représentabilité doit refuser.
     *
     * @param array<string, mixed> $node
     */
    private function namesEachObject(array $node, string $field): bool
    {
        $target = $node[$field] ?? null;

        return is_array($target) && ($target['determiner'] ?? null) === self::EACH_DETERMINER;
    }

    /**
     * <a id="zone-de-destination"></a>
     * **124.1 / 449 — la ZONE que ce nœud vise est-elle une que le moteur sache honorer ?**
     *
     * Deux effets de la task-53 déplacent un objet, et ils ne portent leur destination ni dans
     * `target` ni dans un paramètre : `toZone` la dit, `fromZone` restreint parfois l'origine. Les
     * deux étaient jusqu'ici refusés en bloc par le contrôle de représentabilité
     * (`unsupported_field: return.toZone`), ce qui était exact et muet.
     *
     * <a id="deux-formes-et-pas-une-de-plus"></a>
     * ## DEUX formes passent, et chacune est une FONCTION de l'objet déplacé
     *
     * | Effet | `toZone` accepté | Ce que ça veut dire |
     * |---|---|---|
     * | `return` | `hand` + `owner: {role: owner_of_binding, targetBindingId: <sa propre cible>}` | « *return it to **its owner's** hand* » (108.7, 127.1) |
     * | `move` | `base` + `owner: {role: controller_of_binding, targetBindingId: <sa propre cible>}`, ou `owner: {role: controller}` **quand le nœud nomme sa source** | « *move it to **its controller's** base* » (141.1.a.1) |
     *
     * **C'est ce qui permet à `EffectStep` de ne gagner AUCUN champ** : les deux destinations se
     * relisent depuis l'objet au moment de l'exécution
     * (`EffectExecutor` `#la-destination-se-derive`). Un `toZone` qui nommerait un troisième siège
     * ne serait pas dérivable, et c'est exactement ce que le contrôle du **binding** refuse :
     * l'`owner` doit désigner la cible de CE pas, jamais une autre.
     *
     * <a id="le-binding-doit-etre-le-sien"></a>
     * ## Pourquoi le binding est vérifié plutôt que lu
     *
     * `owner_of_binding` porte un `targetBindingId`, et rien ne garantit qu'il désigne la cible du
     * nœud : le corpus écrit `unl-169-219` avec un `banished_card_1` venu d'un pas antérieur. Le
     * comparer à la liaison que la cible porte elle-même (`bindingId`, ou celle que sa `reference`
     * cite) est donc la seule façon de dire « *son* propriétaire » sans le supposer.
     *
     * <a id="fromzone-restreint-la-cible"></a>
     * ## Un `fromZone` restreint la CIBLE, et `TargetRequirement` le disait déjà (task-73 T2)
     *
     * « *Move a unit **from a battlefield** to its controller's base* » restreint l'origine, et la
     * 355.10.b dit ce qu'est cette clause pour sa jumelle : « *"Kill a unit at a battlefield"
     * targets a unit, but not a battlefield, because the units are targets and "at a battlefield"
     * is a restriction* ». Ce n'est donc pas une propriété du Move mais une propriété de ce qu'il
     * a le droit de déplacer — c'est-à-dire exactement ce que `TargetRequirement` exprime.
     *
     * **Deux formes du corpus se lisent, et une troisième reste refusée par son nom** :
     *
     * | `fromZone` | Ce que la carte imprime | Verdict |
     * |---|---|---|
     * | `{zoneId: battlefield, owner: null, location: null}` | « *from a battlefield* » | `atBattlefield` (355.10.b) |
     * | `location.reference.role: self` | « *from here* » | `atSourceLocation` (359.3.f.1) |
     * | `location` avec sa propre liaison et un filtre | « *from a battlefield [décrit]* » | **refusé**, `from:battlefield:chosen` |
     *
     * La troisième nommerait un Battlefield **particulier** comme origine, ce qu'aucun champ de
     * `TargetRequirement` ne dit : l'accepter offrirait une unité qui n'est pas au bon lieu, donc
     * **plus** que la carte — le sens non sûr que la tranche 1 de la task-43 a payé une fois.
     *
     * <a id="la-destination-liee"></a>
     * ## Les quatre formes de destination LIÉE sont refusées, chacune par son nom
     *
     * `move:to:battlefield` était **une** ligne pour quatre travaux distincts, et aucun moyen de
     * savoir lequel rouvrirait quelle carte. Le détail les sépare désormais :
     *
     * | `toZone.location` | Ce qu'il faudrait |
     * |---|---|
     * | `reference.role: location_of_binding` | lire `Boardgame::locationOf()` sur la cible d'un AUTRE rang, donc une table qui rende un lieu et non un rang de PAS |
     * | `reference.role: self_before_move` | l'origine d'un objet AVANT son propre déplacement, que rien ne stocke |
     * | `reference.role: event_param` | une charge utile d'événement que `EmittedEvent` n'a pas (task-71, famille F) |
     * | `bindingId` + `filter` | une destination CHOISIE mais **restreinte** — la question de T1 avec un filtre de Location par-dessus |
     *
     * Tout le reste est refusé avec un détail qui dit ce qu'il faudrait, jamais un `default`
     * silencieux : un `battlefield` demanderait de résoudre une **Location** liée, ce que la table
     * de liaisons (`#liaisons`) ne sait pas faire — elle rend le rang d'un PAS, pas l'index d'un
     * lieu.
     *
     * <a id="la-troisieme-forme"></a>
     * ## Une TROISIÈME forme passe depuis la task-73 : `move` SANS destination
     *
     * ```
     * 449.1. The source of the Move will provide details on any restrictions on legality for
     *        Destination.
     * ```
     *
     * Un `move` dont le `toZone` est nul ne dit pas où : « *Move a friendly unit* » (5 cartes du
     * corpus). Il était refusé parce que « *l'honorer serait choisir à la place de la carte* » —
     * ce que cette task fait **DEMANDER** au lieu de refuser, la 449.1 faisant porter la légalité
     * de la destination par la source du Move, donc au moment où il a lieu.
     *
     * Elle rend donc un **booléen** plutôt que rien : `true` quand la destination est une
     * question, `false` quand elle se dérive de l'objet déplacé. C'est ce booléen qui devient
     * `EffectStep::$choosesLocation` — le pas dit qu'il y a une question, jamais quelles cases
     * sont légales, que le Board seul connaît (446.1).
     *
     * **`return` n'y a pas droit**, et le contrôle est explicite plutôt qu'implicite : un `return`
     * sans destination irait dans une main que personne ne nomme (124.1), là où un Move va dans
     * une case du Board qu'on peut désigner. Le refus `return:to:none` est inchangé.
     *
     * @param array<string, mixed> $node
     *
     * @param array<string, int> $bindings 359.3.e.14 — les liaisons connues (`#la-ou-est-le-designe`)
     *
     * @throws EffectNotCompilable
     */
    private function assertZoneShape(
        array $node,
        ExecutableEffect $effect,
        string $effectId,
        bool $onSource,
        array $bindings = [],
    ): MoveZoneShape {
        // 144.4.a / 144.4.b (task-160) — « *to or from its base* », fondu par `ToOrFromBaseShape` : la
        // question de la 449.1 bornée aux Battlefields, posée seulement quand l'unité est à sa Base.
        if ($effect === ExecutableEffect::Move && ($node[ToOrFromBaseShape::MARKER] ?? null) === true) {
            return new MoveZoneShape(true, battlefieldsOnly: true, toOrFromBase: true);
        }

        $origin = $this->assertOriginShape($node, $effect, $effectId);

        $to = $node['toZone'] ?? null;

        if (!is_array($to)) {
            // 449.1 — un nœud sans destination ne dit pas où. Sur un **Move**, c'est une question
            // que le contrôleur tranche à la résolution (`#la-troisieme-forme`) ; sur un `return`,
            // ça reste un refus, une main n'étant pas une case qu'on désigne (124.1).
            if ($effect === ExecutableEffect::Move) {
                return new MoveZoneShape(true, $origin->fromBattlefield, $origin->fromSourceLocation);
            }

            throw new EffectNotCompilable(EffectCompilationRefusal::UnsupportedEffect, $effectId . ':to:none');
        }

        $zoneId = is_string($to['zoneId'] ?? null) ? $to['zoneId'] : 'malformed';
        $expected = $effect === ExecutableEffect::Return ? 'hand' : 'base';

        // 359.3.f.1 — « *move an enemy unit **to here*** » : la destination est la Location de la
        // SOURCE, lue à l'exécution (`#ici-est-une-destination`). C'est la même règle que
        // `fromSourceLocation` dans l'autre sens, et un `return` n'y a pas droit — une main n'est
        // pas une case du Board (124.1).
        if ($effect === ExecutableEffect::Move && $zoneId === self::BATTLEFIELD_ZONE && $this->toHere($to)) {
            return new MoveZoneShape(
                false,
                $origin->fromBattlefield,
                $origin->fromSourceLocation,
                toSourceLocation: true,
            );
        }

        // 359.3.f.1 / 464.2.c / 355.10.b — les TROIS formes que la task-125 lit, chacune nommée là
        // où elle est écrite (`#trois-destinations-de-plus`). Elles rendent toutes un `MoveZoneShape`
        // et jamais un refus ; ce qui n'est aucune des trois retombe sur la ligne d'après, qui
        // nomme ce qui a bloqué.
        if ($effect === ExecutableEffect::Move && $zoneId === self::BATTLEFIELD_ZONE) {
            $derived = $this->derivedBattlefield($to, $origin, $bindings, $this->ownBindingOf($node));

            if ($derived !== null) {
                return $derived;
            }
        }

        if ($zoneId !== $expected) {
            throw new EffectNotCompilable(
                EffectCompilationRefusal::UnsupportedEffect,
                $effectId . ':to:' . $zoneId . $this->boundDestination($to),
            );
        }

        $owner = is_array($to['owner'] ?? null) ? $to['owner'] : [];
        $role = is_string($owner['role'] ?? null) ? $owner['role'] : 'none';
        $bound = $effect === ExecutableEffect::Return ? 'owner_of_binding' : 'controller_of_binding';

        // 141.1.a.1 — quand l'instruction nomme sa propre source, « son contrôleur » et « le
        // contrôleur de la capacité » sont le MÊME siège, donc `role: controller` y est exact.
        //
        // <a id="a-base-est-la-sienne"></a>
        // **740.1.a — et c'est vrai une seconde fois quand la cible est AMIE** (task-83 T2) :
        // « *move a friendly unit here **to base*** » ne nomme aucun possesseur, et le contrôleur
        // de l'unité déplacée EST celui de la capacité. Les deux lectures de « base » coïncident
        // donc, et l'exécution passe par le même `PlayLocation::base()` que la forme liée — qui
        // dépose l'objet à la Base de SON contrôleur, jamais à celle d'un autre.
        //
        // Un `role: controller` sur une cible **ennemie** resterait faux (« *to their base* »
        // s'écrit `controller_of_binding`, que le corpus emploie), donc la garde lit le filtre au
        // lieu de croire le rôle.
        if (($onSource || $this->movesAFriendlyTarget($node)) && $role === 'controller') {
            return new MoveZoneShape(false, $origin->fromBattlefield, $origin->fromSourceLocation);
        }

        // <a id="vers-ta-base"></a>
        // 449.1 (task-169) — « *move an ENEMY gear to YOUR base* » (`Akshan, Mischievous`) : `role:
        // controller` sur une cible qui n'est pas amie nomme la Base du siège de l'instruction, la
        // seule lecture que « *your* » ait (740.1.a) ({@see EffectStep} `#vers-ta-base`).
        if ($effect === ExecutableEffect::Move && $role === 'controller'
            && ($node['target']['filter']['controller'] ?? null) === 'enemy'
        ) {
            return new MoveZoneShape(false, $origin->fromBattlefield, $origin->fromSourceLocation, toControllersBase: true);
        }

        if ($role !== $bound) {
            throw new EffectNotCompilable(
                EffectCompilationRefusal::UnsupportedEffect,
                $effectId . ':to:' . $zoneId . ':owner:' . $role,
            );
        }

        if (($owner['targetBindingId'] ?? null) !== $this->ownBindingOf($node)) {
            // Voir `#le-binding-doit-etre-le-sien` : la destination se dérive de l'objet déplacé, et
            // un `owner` qui en désigne un autre n'est pas dérivable.
            throw new EffectNotCompilable(
                EffectCompilationRefusal::UnsupportedEffect,
                $effectId . ':to:' . $zoneId . ':owner:foreign_binding',
            );
        }

        return new MoveZoneShape(false, $origin->fromBattlefield, $origin->fromSourceLocation);
    }

    /**
     * **447 — ce que le nœud dit de l'ORIGINE**, en restrictions de cible (`#fromzone-restreint-la-cible`).
     *
     * Un `fromZone` absent ne restreint rien, ce qui est le cas de tous les nœuds hors des quatre
     * `move` mesurés. Un `return` n'en porte aucun au corpus, et n'en portera pas : la 124.1 renvoie
     * dans une main, d'où l'objet vient rarement.
     *
     * @param array<string, mixed> $node
     *
     * @throws EffectNotCompilable
     */
    /**
     * <a id="ici-est-une-destination"></a>
     * **359.3.f.1 — le `toZone` dit-il « *here* » ?** (task-83 T2)
     *
     * ```
     * 359.3.f.1. "Here" refers to the Location of the source of the effect.
     * ```
     *
     * La forme lue est **exactement** celle que `assertOriginShape()` lit dans l'autre sens :
     * `location.reference.role: self`, sans liaison et sans filtre. Les deux autres formes que le
     * corpus écrit à cette place — `location_of_event_param`, `event_param`, `target_binding` —
     * gardent leur refus par leur nom (`#la-destination-liee`) : elles nomment un lieu que la
     * source ne détermine pas.
     *
     * **Un `bindingId` ou un `filter` REFUSENT**, et l'ordre compte : un `location` qui porte l'un
     * des deux décrit une case **choisie** (449.1) ou **restreinte**, pas la Location de la source
     * — l'accepter ici enverrait l'unité ailleurs que là où la carte le dit.
     *
     * @param array<string, mixed> $to
     */
    /**
     * <a id="trois-destinations-de-plus"></a>
     * **Les trois destinations que la task-125 lit sur un `battlefield`**, ou `null` quand le nœud
     * n'en écrit aucune — l'appelant nomme alors ce qui a bloqué (`#la-destination-liee`).
     *
     * ```
     * 359.3.f.1. "Here" refers to the Location of the source of the effect.
     * 464.2.c.   … units at that battlefield gain the Attacker or Defender designation …
     * 355.10.b.  e.g., "Kill a unit at a battlefield" targets a unit, but not a battlefield …
     * 449.1.     The source of the Move will provide details on any restrictions on legality for
     *            Destination.
     * ```
     *
     * | Ce que le nœud écrit | La carte | La LECTURE, et quand elle a lieu |
     * |---|---|---|
     * | `reference: {role: event_param, eventParam: to_location}` | `Irresistible Faefolk`, `sfd-125-221` | la Location de la SOURCE, relue à l'exécution — la MÊME que « *here* » |
     * | `reference: {role: event_param, eventParam: battlefield}` | `Loyal Pup` | le Battlefield du Showdown COURANT (`#la-defense` de {@see MoveZoneShape}) |
     * | `filter: {cardTypeIds: [battlefield], namedConditions ⊆ [is_different_location]}` | `Imposing Challenger` | une QUESTION (449.1), bornée aux Battlefields |
     *
     * <a id="pourquoi-to-location-est-ici"></a>
     * ## Pourquoi « *that battlefield* » est lu comme « *here* », et ce que ça suppose
     *
     * Les **deux** nœuds du corpus qui écrivent `event_param: to_location` (`unl-112-219`,
     * `sfd-125-221`) pendent sous un déclencheur `move_completed` dont le sujet est **`self`** :
     * l'objet qui a bougé EST la source de l'effet, donc « le lieu où il vient d'arriver » et « la
     * Location de la source » sont le même lieu, lu au même instant. C'est la 359.3.f.1 appliquée
     * à une phrase que la grammaire a écrite autrement.
     *
     * **La supposition est MESURÉE plutôt que promise**, et un test la tient sur les artefacts
     * ({@see \App\Tests\Plugin\Riftbound\Service\GameSetup\DerivedMoveDestinationTest}
     * `#le-sujet-est-la-source`) : le jour où une carte écrira `to_location` sous un sujet filtré,
     * il rougira — le lieu serait alors celui d'un autre objet, que rien ici ne saurait nommer.
     * C'est le dispositif d'`UnemittedEventTest`, une table tenue fermée **sur le corpus**.
     *
     * **`location_of_event_param` se lit depuis la task-181** (`Vex, Mocking`, `#le-lieu-du-fait`) :
     * « *the location of the unit you stunned* » nomme un OBJET du fait, et le fait NOTE désormais
     * où il lui est arrivé (`EventFact` `#la-ou-le-fait-est-arrive`, schéma 1.79) — c'est ce qui
     * manquait, deux unités pouvant être étourdies et l'une d'elles avoir bougé ou péri depuis.
     *
     * @param array<string, mixed> $to
     * @param array<string, int>   $bindings 359.3.e.14 — les liaisons connues (`#la-ou-est-le-designe`)
     */
    private function derivedBattlefield(
        array $to,
        MoveZoneShape $origin,
        array $bindings = [],
        ?string $moved = null,
    ): ?MoveZoneShape {
        $location = $to['location'] ?? null;

        // <a id="la-ou-sont-les-siens"></a>
        // 449.1 / 198.1 (task-168) — « *Move an enemy unit to a location where there's a unit with
        // the same controller* » (`Temptation`) : la question de la 449.1, bornée par une RELATION
        // entre la destination et l'objet déplacé — un lieu où une autre unité du même contrôleur
        // se trouve déjà (`EffectStep` `#la-ou-sont-les-siens`).
        if ($moved !== null && is_array($location) && $this->holdsAFellowOf($location, $moved)) {
            return new MoveZoneShape(
                true,
                $origin->fromBattlefield,
                $origin->fromSourceLocation,
                toAFellowsLocation: true,
            );
        }

        // <a id="vers-un-battlefield"></a>
        // 449.1 / 355.10.b (task-157) — « *then move it to A battlefield* » (`Showstopper`) : la
        // destination n'est ni décrite ni liée, donc c'est la question de la 449.1, bornée aux
        // Battlefields que la carte nomme — la forme de « *to a different battlefield* » sans la
        // restriction que la 446.1 porte déjà.
        if ($location === null && ($to['owner'] ?? null) === null) {
            return new MoveZoneShape(
                true,
                $origin->fromBattlefield,
                $origin->fromSourceLocation,
                battlefieldsOnly: true,
            );
        }

        if (!is_array($location) || ($location['bindingId'] ?? null) !== null) {
            return null;
        }

        $reference = is_array($location['reference'] ?? null) ? $location['reference'] : [];
        $filter = is_array($location['filter'] ?? null) ? $location['filter'] : [];

        if (($reference['role'] ?? null) === self::EVENT_PARAM_ROLE && $filter === []) {
            return match ($reference['eventParam'] ?? null) {
                // 359.3.f.1 — « *that battlefield* » sous un sujet `self` EST « *here* »
                // (`#pourquoi-to-location-est-ici`), donc le MÊME champ et le même exécutant : une
                // seconde lecture aurait fini par ne plus coïncider avec la première.
                'to_location' => new MoveZoneShape(
                    false,
                    $origin->fromBattlefield,
                    $origin->fromSourceLocation,
                    toSourceLocation: true,
                ),
                'battlefield' => new MoveZoneShape(
                    false,
                    $origin->fromBattlefield,
                    $origin->fromSourceLocation,
                    toDefendedBattlefield: true,
                ),
                default => null,
            };
        }

        // <a id="la-ou-est-le-designe"></a>
        // 446.1 / 355.15 — « *Move an enemy unit. Then choose another enemy unit AT ITS DESTINATION* »
        // (`Dragon's Rage`, task-154) : la destination est la Location d'un objet DÉSIGNÉ à un autre
        // rang, relue à l'exécution. Seul `moveToTheChosenInto()` écrit cette forme, la liaison
        // déjà inscrite (`#a-sa-destination`).
        // `location_of_binding` (CardAst 2.164, task-155) — « *You may move a friendly unit to THAT
        // enemy unit's battlefield* » (`Zenith Blade`) : le même lieu, écrit par le possessif.
        $bound = in_array($reference['role'] ?? null, [self::TARGET_BINDING_ROLE, 'location_of_binding'], true)
            && $filter === []
            ? ($bindings[(string) ($reference['targetBindingId'] ?? '')] ?? null)
            : null;

        if (is_int($bound)) {
            return new MoveZoneShape(
                false,
                $origin->fromBattlefield,
                $origin->fromSourceLocation,
                toLocationOfStep: $bound,
            );
        }

        // <a id="avec-lui"></a>
        // 420.1 / 383.4.a — « *I may be moved WITH IT* » (`Stealthy Pursuer`, task-154) : la
        // destination est la Location de l'objet du FAIT (`trigger_subject`), que l'item porte
        // depuis le schéma 1.52 (`EventIdentity`) — relue à l'exécution, là où l'unité suivie
        // vient d'arriver, Base comprise : la carte suit l'unité, le `zoneId` que la grammaire
        // écrit par défaut n'y ajoute rien.
        // <a id="le-lieu-du-fait"></a>
        // 383.4.a / 423.1 (task-181) — « *you may move me to THAT battlefield* » (`Vex, Mocking`) :
        // `location_of_event_param` nomme la Location de l'objet du FAIT — la même destination que
        // « *with it* », que l'exécutant lit d'abord sur la Location que le fait a NOTÉE (`EventFact`
        // `#la-ou-le-fait-est-arrive`, schéma 1.79), puis sur le plateau quand le fait n'en note
        // aucune. Seuls `unit` et `card` nomment l'objet du fait ; un autre paramètre garde son refus.
        $eventObject = ($reference['role'] ?? null) === 'location_of_event_param'
            && in_array($reference['eventParam'] ?? null, ['unit', 'card'], true);

        if ($eventObject && $filter === []) {
            return new MoveZoneShape(
                false,
                $origin->fromBattlefield,
                $origin->fromSourceLocation,
                toEventObjectLocation: true,
            );
        }

        if (($reference['role'] ?? null) === 'target_binding'
            && ($reference['targetBindingId'] ?? null) === 'trigger_subject'
            && $filter === []
        ) {
            return new MoveZoneShape(
                false,
                $origin->fromBattlefield,
                $origin->fromSourceLocation,
                toEventObjectLocation: true,
            );
        }

        if ($reference !== []) {
            return null;
        }

        // 449.1 / 355.10.b — « *to a different battlefield* » : la question est posée, et la carte
        // en borne les réponses aux Battlefields. La 446.1 exclut déjà l'origine, ce que la
        // grammaire écrit `is_different_location` — le lire n'ajoute donc rien à la liste et le
        // taire n'en retirerait rien ; ce qui compte est de ne RIEN accepter d'autre.
        $conditions = is_array($filter['namedConditions'] ?? null) ? $filter['namedConditions'] : [];
        $rest = array_filter(
            $filter,
            static fn (mixed $value, string $key): bool => $key !== 'cardTypeIds'
                && $key !== 'namedConditions'
                && $value !== null
                && $value !== [],
            \ARRAY_FILTER_USE_BOTH,
        );

        // <a id="un-battlefield-open"></a>
        // 170.11.c (task-169) — « *to an OPEN battlefield* » (`Bard, Mercurial`) : la même question,
        // bornée aux Battlefields inoccupés ET non contrôlés, lus sur le Board de l'instant
        // ({@see \App\Plugin\Riftbound\Game\Effect\EffectStep} `#un-battlefield-open`).
        if (($filter['cardTypeIds'] ?? null) === [self::BATTLEFIELD_ZONE]
            && $rest === []
            && array_diff($conditions, [self::DIFFERENT_LOCATION, self::OPEN_BATTLEFIELD]) === []
        ) {
            return new MoveZoneShape(
                true,
                $origin->fromBattlefield,
                $origin->fromSourceLocation,
                battlefieldsOnly: true,
                toOpenBattlefield: in_array(self::OPEN_BATTLEFIELD, $conditions, true),
            );
        }

        return null;
    }

    /**
     * `#la-ou-sont-les-siens` — la Location est-elle décrite par « *where there's a unit with the
     * same controller* » que l'objet LIÉ `$moved`, et par rien d'autre ?
     *
     * La grammaire écrit le lieu `cardTypeIds: [battlefield]` pour le mot « *location* », que la 198.1
     * définit comme « *the Battlefields and the Bases* » : la Base du contrôleur de l'objet est donc
     * une réponse comme une autre, et c'est le contrôleur des unités présentes qui borne la liste.
     *
     * @param array<string, mixed> $location
     */
    private function holdsAFellowOf(array $location, string $moved): bool
    {
        $filter = is_array($location['filter'] ?? null) ? $location['filter'] : [];
        $contains = is_array($filter['containsFilter'] ?? null) ? $filter['containsFilter'] : null;

        if ($contains === null || ($filter['cardTypeIds'] ?? null) !== [self::BATTLEFIELD_ZONE]
            || ($location['reference'] ?? null) !== null || ($location['quantity'] ?? null) !== null
            || ($location['determiner'] ?? null) !== 'a'
        ) {
            return false;
        }

        $reference = is_array($contains['controllerRef'] ?? null) ? $contains['controllerRef'] : [];
        $rest = array_filter(
            $contains,
            static fn (mixed $value, string $key): bool => !in_array($key, ['cardTypeIds', 'controllerRef'], true)
                && $value !== null && $value !== [],
            \ARRAY_FILTER_USE_BOTH,
        );
        $outer = array_filter(
            $filter,
            static fn (mixed $value, string $key): bool => !in_array($key, ['cardTypeIds', 'containsFilter'], true)
                && $value !== null && $value !== [],
            \ARRAY_FILTER_USE_BOTH,
        );

        return ($contains['cardTypeIds'] ?? null) === ['unit'] && $rest === [] && $outer === []
            && ($reference['role'] ?? null) === self::TARGET_BINDING_ROLE
            && ($reference['targetBindingId'] ?? null) === $moved;
    }

    /**
     * **359.3.f.1 — le `toZone` dit-il « *here* » ?** (task-83 T2, `#ici-est-une-destination`)
     *
     * @param array<string, mixed> $to
     */
    private function toHere(array $to): bool
    {
        $location = $to['location'] ?? null;

        if (!is_array($location)
            || ($location['bindingId'] ?? null) !== null
            || ($location['filter'] ?? []) !== []
        ) {
            return false;
        }

        $reference = $location['reference'] ?? null;

        return is_array($reference) && ($reference['role'] ?? null) === 'self';
    }

    /**
     * « *a battlefield* » lié et rien d'autre : un déterminant `a`, le seul type `battlefield`, aucune
     * référence (`#le-lieu-du-rang-lie`).
     *
     * @param array<mixed> $location
     */
    private function namesAnyBattlefield(array $location): bool
    {
        $filter = is_array($location['filter'] ?? null) ? $location['filter'] : [];

        if (!is_string($location['bindingId'] ?? null) || ($location['determiner'] ?? null) !== 'a'
            || ($location['reference'] ?? null) !== null || ($location['zone'] ?? null) !== null
            || ($filter['cardTypeIds'] ?? null) !== [self::BATTLEFIELD_ZONE]
        ) {
            return false;
        }

        foreach ($filter as $field => $value) {
            if ($field !== 'cardTypeIds' && $value !== null && $value !== []) {
                return false;
            }
        }

        return true;
    }

    /**
     * **740.1.a — l'objet déplacé est-il DÉCRIT comme ami ?** (task-83 T2, `#a-base-est-la-sienne`)
     *
     * Lu sur le **filtre de la cible** et jamais sur le rôle du possesseur : c'est le filtre qui
     * dit que le contrôleur de l'unité et celui de la capacité sont le même siège, donc que « base »
     * n'a qu'une lecture.
     *
     * @param array<string, mixed> $node
     */
    private function movesAFriendlyTarget(array $node): bool
    {
        $target = $node['target'] ?? null;
        $filter = is_array($target) ? ($target['filter'] ?? null) : null;

        return is_array($filter) && ($filter['controller'] ?? null) === 'friendly';
    }

    /**
     * **355.10.b / 359.3.f.1 — ce que le `fromZone` RESTREINT** (`#fromzone-restreint-la-cible`).
     *
     * @param array<string, mixed> $node
     *
     * @throws EffectNotCompilable
     */
    private function assertOriginShape(array $node, ExecutableEffect $effect, string $effectId): MoveZoneShape
    {
        $from = $node['fromZone'] ?? null;

        if ($from === null) {
            return new MoveZoneShape();
        }

        $from = is_array($from) ? $from : [];
        $zoneId = is_string($from['zoneId'] ?? null) ? $from['zoneId'] : 'malformed';

        if ($effect !== ExecutableEffect::Move || $zoneId !== self::BATTLEFIELD_ZONE) {
            throw new EffectNotCompilable(
                EffectCompilationRefusal::UnsupportedEffect,
                $effectId . ':from:' . $zoneId,
            );
        }

        $location = $from['location'] ?? null;

        // 355.10.b — « *from a battlefield* » nu : la cible doit être à un Battlefield, sans que
        // lequel soit dit. C'est le champ que `TargetRequirement` porte depuis la task-16.
        if ($location === null) {
            return new MoveZoneShape(fromBattlefield: true);
        }

        $location = is_array($location) ? $location : [];
        $reference = is_array($location['reference'] ?? null) ? $location['reference'] : [];

        // 359.3.f.1 — « *from here* » : la cible doit être à la Location de la SOURCE, ce que
        // `targetIsHere()` lit déjà sur la cible elle-même.
        if (($reference['role'] ?? null) === 'self') {
            return new MoveZoneShape(fromSourceLocation: true);
        }

        // 359.3.e.14 (task-183) — « *from A battlefield* » avec sa propre liaison et aucun autre
        // critère que le type (`Isolate`) : c'est la forme nue, dont la Location est NOMMÉE pour qu'une
        // instruction suivante la relise (« *at that battlefield* », {@see AtTheBoundLocation}).
        // `push()` lie cette liaison au rang du Move.
        if ($this->namesAnyBattlefield($location)) {
            return new MoveZoneShape(fromBattlefield: true);
        }

        // Une origine qui nomme un Battlefield PARTICULIER (sa propre liaison, son filtre) : voir
        // `#fromzone-restreint-la-cible`, aucun champ ne la dit et l'ignorer offrirait plus que la
        // carte.
        throw new EffectNotCompilable(
            EffectCompilationRefusal::UnsupportedEffect,
            $effectId . ':from:' . $zoneId . ':chosen',
        );
    }

    /**
     * La FAMILLE d'une destination liée, pour que le refus dise le travail (`#la-destination-liee`).
     *
     * Rend une chaîne vide quand le nœud ne porte pas de `location` : le refus reste alors
     * `move:to:{zone}` nu, ce qu'il était avant cette tranche.
     *
     * @param array<string, mixed> $to
     */
    private function boundDestination(array $to): string
    {
        $location = $to['location'] ?? null;

        if (!is_array($location)) {
            return '';
        }

        $reference = is_array($location['reference'] ?? null) ? $location['reference'] : [];
        $role = $reference['role'] ?? null;

        if (is_string($role)) {
            return ':ref:' . $role;
        }

        // Une destination CHOISIE mais restreinte : la question de la 449.1 avec un filtre de
        // Location par-dessus. La task-125 en lit UNE borne — « *a different battlefield* »,
        // c'est-à-dire la liste de la 446.1 sans la Base (`#trois-destinations-de-plus`) — et
        // nomme les autres par la CONDITION qui bloque plutôt que par un `:malformed` muet : c'est
        // `is_open` (170.11) sur les trois nœuds restants, un travail qui a un nom.
        if (is_string($location['bindingId'] ?? null)) {
            return ':chosen';
        }

        $filter = is_array($location['filter'] ?? null) ? $location['filter'] : [];
        $conditions = is_array($filter['namedConditions'] ?? null) ? $filter['namedConditions'] : [];

        return $conditions === []
            ? ':malformed'
            : ':filter:' . implode('+', array_map(strval(...), $conditions));
    }

    /**
     * La liaison que la CIBLE de ce nœud porte — la sienne, ou celle que sa référence cite.
     *
     * @param array<string, mixed> $node
     */
    private function ownBindingOf(array $node): ?string
    {
        $target = is_array($node['target'] ?? null) ? $node['target'] : [];

        if (is_string($target['bindingId'] ?? null)) {
            return $target['bindingId'];
        }

        $reference = is_array($target['reference'] ?? null) ? $target['reference'] : [];

        return is_string($reference['targetBindingId'] ?? null) ? $reference['targetBindingId'] : null;
    }

    /**
     * <a id="qui-gagne-le-point"></a>
     * **194.1.c — le point va-t-il bien au CONTRÔLEUR de l'item qui résout ?**
     *
     * ```
     * 194.1.c. [Players can gain points via] Spells, Triggered Abilities and Activated Abilities
     *          that instruct them to gain one or more points.
     * ```
     *
     * `EffectStep` ne porte aucun bénéficiaire — comme `draw` (413), `channel` (430) et `gain_xp`
     * (730.1), le siège est celui que `EffectExecutor` reçoit déjà. Ce garde vérifie donc que le
     * nœud dit bien **ça**, et refuse en nommant la forme qui dit autre chose.
     *
     * ## Quatre formes au corpus, deux acceptées — mesuré sur les 25 nœuds
     *
     * | `source` | Nœuds | Ce que la carte imprime | Verdict |
     * |---|---|---|---|
     * | `{role: controller}` | 16 | « *you score 1 point* » | accepté |
     * | absent (`null`) | 7 | « *Score 1 point.* », sans sujet | accepté — la 194.1.c ne connaît pas d'autre bénéficiaire par défaut |
     * | `{role: target_binding}` | 2 | « *choose an opponent. They score 1 point* » (Draven) | **refusé**, nommé |
     * | `{role: event_param, eventParam: player}` | 1 | « *that player gains 1 point* » (`The Arena's Greatest`) | **refusé**, nommé |
     *
     * <a id="pas-un-joueur-designe"></a>
     * ## Pourquoi les deux derniers sont REFUSÉS plutôt qu'écrits
     *
     * Les deux demandent de **nommer un joueur** que le pas ne porte pas, et aucun des deux n'a de
     * quoi le faire :
     *
     * - le `target_binding` renvoie à un nœud `choose` dont le `filter` est **VIDE** dans
     *   l'artefact — « *opponent* » n'y est écrit nulle part. En Duel la 355.10.d.2 trancherait
     *   sans demander, mais seulement si quelque chose disait que la chose choisie est un
     *   **joueur** ; le déduire du silence serait une invention. La carte est de toute façon
     *   refusée plus tôt, sur le `choose:filter:no_type` que la couverture compte déjà ;
     * - l'`event_param` demande une charge utile d'événement que `EmittedEvent` ne porte pas — le
     *   même manque que `direction: from` (`src/Plugin/Riftbound/.agent/moteur/18-charge-utile-et-structure-du-tour.md#direction-from`).
     *
     * Ce qui les débloquerait est donc une **donnée** dans les deux cas : un type sur l'objet
     * choisi, ou un joueur dans l'événement. Pas une branche de plus ici.
     *
     * @param array<string, mixed> $node
     *
     * @throws EffectNotCompilable
     */
    private function assertGainedByController(array $node, string $effectId): bool
    {
        $source = $node['source'] ?? null;

        if ($source === null) {
            return true;
        }

        if (!is_array($source)) {
            throw new EffectNotCompilable(
                EffectCompilationRefusal::UnsupportedField,
                $effectId . '.source:malformed',
            );
        }

        $role = is_string($source['role'] ?? null) ? $source['role'] : 'malformed';

        if ($role !== self::CONTROLLER_ROLE) {
            throw new EffectNotCompilable(
                EffectCompilationRefusal::UnsupportedField,
                $effectId . '.source:' . $role,
            );
        }

        return true;
    }

    /**
     * **818.1.b — la carte attachée est-elle bien la SOURCE ?**
     *
     * ```
     * 818.1.b.   Equip has a cost to activate and Attaches the card with Equip to a chosen Unit
     *            when the cost is paid.
     * 818.1.c.2. Equip is functionally short for "[Cost]: Attach this gear to a unit you control."
     * ```
     *
     * <a id="attach-to"></a>
     * ## Une seule forme, et c'est celle des quarante Equipment
     *
     * Mesuré avant d'être écrit : le littéral `"equip"` n'apparaît qu'à un chemin dans tout le
     * corpus (`abilities[N].fromKeywordId`), et les quarante nœuds qu'il coiffe portent
     * **exactement** le même `target` — `determiner: self`, sans quantité, sans filtre et sans
     * référence. La 818.1.b est donc représentée telle quelle, et ce garde ne refuse aujourd'hui
     * aucune carte à `[Equip]`.
     *
     * **Ce qu'il refuse est ailleurs, et c'est tout son intérêt** : les huit cartes non-Equipment
     * qui ordonnent un `attach` (`Angle Shot`, `Rell, Magnetic`, `Azir, Ascendant`,
     * `Akshan, Mischievous`, `Relentless Pursuit`, `Grandmaster at Arms`, `Forge of the Fluft`)
     * attachent une carte **qu'elles ne sont pas** — donc deux objets à désigner, quand la 355.8
     * n'en pose qu'un. Les laisser passer ferait attacher la source à la place de la carte que le
     * texte nomme, en silence.
     *
     * Le refus est `UnsupportedField` et non `TargetingEffect`, pour la raison qui range déjà la
     * défausse ainsi : ce n'est pas la forme d'un ciblage de la 355 qui bloque, c'est un champ du
     * nœud `action` que ce moteur ne représente pas.
     *
     * @param array<string, mixed> $node
     *
     * @throws EffectNotCompilable
     */
    private function assertAttachesSelf(array $node, string $effectId): bool
    {
        $target = $node['target'] ?? null;

        if (!is_array($target)) {
            throw new EffectNotCompilable(EffectCompilationRefusal::UnsupportedField, $effectId . '.target:none');
        }

        $determiner = is_string($target['determiner'] ?? null) ? $target['determiner'] : 'malformed';

        if ($determiner !== self::SELF_DETERMINER) {
            throw new EffectNotCompilable(
                EffectCompilationRefusal::UnsupportedField,
                $effectId . '.target:determiner:' . $determiner,
            );
        }

        return true;
    }

    /**
     * <a id="qui-channelle"></a>
     * **411.1** — QUI channelle, quand la carte le dit.
     *
     * ```
     * 411.1. Game Actions may be the responsibility of up to one player. The player that performs
     *        the Game Action is responsible for it.
     * ```
     *
     * Deux rôles, et le corpus écrit exactement ceux-là :
     *
     * | Ce que l'artefact porte | La carte | Ce que le pas garde |
     * |---|---|---|
     * | `{role: owner_of_binding, targetBindingId: X}` | `Retreat` — « *Return a friendly unit to its owner's hand. **Its owner** channels 1* » | le RANG du pas X (`EffectStep` `#le-proprietaire-accomplit`) |
     * | `{role: each_player}` | `The Papertree` — « *When you hold here, **each player** channels 1* » | un drapeau (`#chaque-siege-accomplit`) |
     *
     * **Le rang doit désigner un OBJET et pas un joueur** : un `owner_of_binding` qui pointerait
     * une désignation de joueur (355.9.a) n'aurait aucun propriétaire à lire — c'est le contrôle
     * symétrique de celui qu'`actingSeatStep()` fait dans l'autre sens.
     *
     * **Une liaison morte retombe sur le contrôleur**, la stance d'`actingSeat()` : une cible
     * absente ne fait pas lever, elle laisse l'instruction retomber sur son cas ordinaire
     * (359.3.e.6). Elle est donc lue ici comme **absente** plutôt que refusée.
     *
     * **Tout autre rôle est refusé PAR SON NOM** — `{role: controller}` dirait le défaut sans que
     * rien ne le vérifie, `chosen_player` et `event_param` demandent un chantier chacun — et la
     * ligne de couverture dit lequel.
     *
     * @param array<string, mixed> $node
     * @param array<string, int>   $bindings
     * @param list<EffectStep>     $steps
     *
     * @return array{0: int|null, 1: bool}
     *
     * @throws EffectNotCompilable
     */
    private function channelPerformer(
        array $node,
        array $bindings,
        array $steps,
        string $effectId,
        ExecutableEffect $effect,
    ): array {
        $source = $node['source'] ?? null;

        if (!is_array($source)) {
            return [null, false];
        }

        $role = is_string($source['role'] ?? null) ? $source['role'] : 'malformed';

        if ($role === self::EACH_PLAYER_ROLE && $effect->performedByEachSeat()) {
            return [null, true];
        }

        // 411.1 — le siège du FAIT (« *that player channels* », task-155) : `performedByPlayerOfEvent()`
        // consomme ce champ un pas plus bas (`#le-siege-du-fait-accomplit-ce-pas`).
        if ($role === self::EVENT_PARAM_ROLE && in_array($source['eventParam'] ?? null, self::EVENT_SEAT_PARAMS, true)) {
            return [null, false];
        }

        $binding = $this->referencedBinding($source, self::OWNER_OF_BINDING_ROLE);

        if ($binding === null || !$effect->performedByOwnerOfTarget()) {
            throw new EffectNotCompilable(
                EffectCompilationRefusal::UnsupportedField,
                $effectId . '.source:' . $role,
            );
        }

        $rank = $bindings[$binding] ?? null;

        // 355.9.a — un joueur désigné n'a pas de propriétaire, et une liaison morte n'a rien à
        // lire : les deux retombent sur le contrôleur plutôt que de faire lever.
        if ($rank === null || ($steps[$rank]->requirement?->isPlayer() ?? false)) {
            return [null, false];
        }

        return [$rank, false];
    }

    /**
     * <a id="une-rune-nest-pas-une-cible"></a>
     * **430.1** — la clause d'un `channel` REDIT l'objet de l'action, elle ne désigne rien.
     *
     * ```
     * 430.1. Channeling is the action of taking one or more Runes from the top of a player's Rune
     *        Deck and putting them on the board.
     * ```
     *
     * La règle nomme elle-même ce qui est channelé — des runes, prises du DESSUS d'un Rune Deck —,
     * donc « *Channel 1 rune* » n'ouvre aucun choix : il n'y a rien à désigner, et
     * `ExecutableEffect::needsTarget()` répond déjà `false`. Ce que l'artefact écrit est une clause
     * qui redit ce mot, et la laisser refuser par le contrôle de représentabilité coûtait neuf
     * cartes.
     *
     * **La forme acceptée est celle-là et rien d'autre** : un `determiner: a`, aucune `quantity`,
     * aucune `zone`, aucune `reference`, et un filtre qui ne porte que `cardTypeIds: ['rune']`.
     * Tout le reste est refusé en nommant ce qui a bloqué, sous `UnsupportedField` comme la
     * défausse (`#defausse-nue`) : ce n'est pas un ciblage de la 355, c'est un champ du nœud
     * `action` que `EffectStep` ne représente pas.
     *
     * **Le `bindingId` est IGNORÉ, et c'est mesuré** : aucun des trente-six nœuds `channel` du
     * corpus ne voit son étiquette citée ailleurs dans sa propre carte. L'accepter ne peut donc
     * pas faire perdre une liaison — et le jour où une carte en citerait une, elle serait refusée
     * là où la liaison se lit, jamais ici.
     *
     * **Une zone ou une origine autre que le Rune Deck reste dehors** faute d'occupant : la 430.1
     * n'en connaît pas d'autre, et « *channel a rune from your trash* » n'existe nulle part.
     *
     * @param array<string, mixed> $node
     *
     * @throws EffectNotCompilable
     */
    private function assertPlainRuneSelection(array $node, string $effectId): bool
    {
        $target = $node['target'] ?? null;

        if (!is_array($target)) {
            // 430.1 — un `channel` sans clause ne dit pas moins que les autres : l'action nomme
            // son objet. Rien à consommer, donc rien à refuser — `ven-036-166` est dans ce cas.
            return false;
        }

        $determiner = is_string($target['determiner'] ?? null) ? $target['determiner'] : 'malformed';
        if ($determiner !== self::SUPPORTED_DETERMINER) {
            throw new EffectNotCompilable(
                EffectCompilationRefusal::UnsupportedField,
                $effectId . '.target:determiner:' . $determiner,
            );
        }

        foreach (['quantity', 'zone', 'reference'] as $field) {
            if (($target[$field] ?? null) !== null) {
                throw new EffectNotCompilable(
                    EffectCompilationRefusal::UnsupportedField,
                    $effectId . '.target:' . $field,
                );
            }
        }

        $filter = is_array($target['filter'] ?? null) ? $target['filter'] : [];

        foreach ($filter as $field => $value) {
            if ($field === 'cardTypeIds') {
                continue;
            }

            if (($value ?? []) !== [] && $value !== null) {
                throw new EffectNotCompilable(
                    EffectCompilationRefusal::UnsupportedField,
                    $effectId . '.target:filter:' . (is_string($field) ? $field : 'malformed'),
                );
            }
        }

        // 430.1 — la clause doit redire CE mot et aucun autre. Une clause muette n'est pas une
        // redite : « channel a … » sans classification décrirait quelque chose que la règle ne
        // nomme pas, donc elle est refusée comme n'importe quel filtre étranger.
        if (($filter['cardTypeIds'] ?? null) !== [self::RUNE_TYPE]) {
            throw new EffectNotCompilable(
                EffectCompilationRefusal::UnsupportedField,
                $effectId . '.target:filter:cardTypeIds',
            );
        }

        return true;
    }

    /**
     * <a id="la-rune-entre-epuisee"></a>
     * **430.2** — la stipulation d'entrée d'un `channel`, `false` quand la carte n'en écrit aucune.
     *
     * ```
     * 430.2.   The Game Effect that instructs a player to channel 1 or more runes may specify the
     *          conditions or circumstances under which those runes enter the board.
     * 430.2.a. By default, runes are channeled readied.
     * ```
     *
     * **Un `null` n'est pas un aveu, c'est la 430.2.a** : la règle écrit le défaut, donc l'absence
     * de stipulation dit « prêt » — exactement ce que la tâche de tour (316.2) channelle déjà.
     * Seule une valeur qui n'est ni l'un ni l'autre fait refuser, et le détail la nomme.
     *
     * @param array<string, mixed> $node
     *
     * @throws EffectNotCompilable
     */
    private function assertChanneledEntryState(array $node, string $effectId): bool
    {
        $state = $node['enterExhausted'] ?? null;

        if ($state !== null && !is_bool($state)) {
            throw new EffectNotCompilable(
                EffectCompilationRefusal::UnsupportedField,
                $effectId . '.enterExhausted:malformed',
            );
        }

        return $state === true;
    }

    /**
     * **422.1.a** — la clause d'une défausse est-elle celle que ce moteur sait poser en question ?
     *
     * <a id="defausse-nue"></a>
     * ## Une seule forme, et elle est « n'importe quelle carte de ta main »
     *
     * Le corpus écrit `Discard 1` avec un nœud `target` qui dit exactement ça : `determiner:
     * exactly`, une `quantity` constante, un `filter` **entièrement vide**, aucune `zone` et aucune
     * `reference`. La 422.1.a n'en demande pas davantage — « *chooses which cards to send to their
     * Trash* », sans restriction — et c'est cette forme-là qui devient l'attente `choice`.
     *
     * **Tout le reste est refusé en nommant ce qui a bloqué**, sous `UnsupportedField` et non sous
     * `TargetingEffect` : ce n'est pas un ciblage de la 355 (`ExecutableEffect` `#pas-une-cible`),
     * c'est un champ du nœud `action` que `EffectStep` ne représente pas — le motif exact que
     * `EffectCompilationRefusal::UnsupportedField` décrit. Les formes réellement présentes au
     * corpus et refusées ici :
     *
     * | Ce que l'artefact porte | La carte | Ce qu'il faudrait |
     * |---|---|---|
     * | `determiner: a` sans quantité | `unl-135-219` (« *discard a card* » d'une main visée) | savoir défausser dans la main d'un AUTRE |
     * | `source: each_player` | `ogn-201-298`, `ven-111-166` | la 422 appliquée à plusieurs sièges |
     * | un `filter` non vide | aucune aujourd'hui | une restriction sur ce qu'on peut jeter |
     *
     * **La quantité n'est PAS confrontée à `amount`.** Les deux disent le même nombre dans tout le
     * corpus (« Discard 1 » → `amount: 1`, `quantity: 1`), et c'est `amount` qui fait foi : la
     * 422.5 formate l'action « *Discard X* », donc X est le paramètre de l'action. Ajouter un
     * contrôle d'égalité inventerait une règle que le règlement n'écrit pas, pour un désaccord
     * qu'aucun artefact ne produit.
     *
     * @param array<string, mixed> $node
     *
     * @throws EffectNotCompilable
     */
    private function assertPlainHandSelection(array $node, string $effectId): bool
    {
        $target = $node['target'] ?? null;

        if (!is_array($target)) {
            // <a id="defausse-sans-clause"></a>
            // 422.1.a / 411.1 (task-127) — **une défausse SANS clause est celle du contrôleur.**
            // « *Discard 2* » (`Jinx, Demolitionist`), « *Discard 1, then draw 2* » (`Lunar Boon`)
            // n'écrivent aucun `target`, et il n'y a rien à y lire : la 422.1 dit « *from THEIR
            // hand* » et la 411.1 nomme le responsable — le contrôleur par défaut, le siège désigné
            // quand un pas antérieur en nomme un (`#qui-channelle` pour le geste voisin). Un
            // `target` absent EST donc « le contrôleur », comme un `source` absent est la carte.
            //
            // Ce que ce `return` ne décide PAS : le NOMBRE, qui reste celui de la 422.5 lu par
            // `amountOf()`, et le SIÈGE, qu'`actingSeatStep()` a déjà consommé. La forme acceptée
            // ci-dessous ne dit rien de plus que celle-ci — elle le dit avec un nœud.
            return true;
        }

        $determiner = is_string($target['determiner'] ?? null) ? $target['determiner'] : 'malformed';
        if ($determiner !== self::HAND_SELECTION_DETERMINER) {
            throw new EffectNotCompilable(
                EffectCompilationRefusal::UnsupportedField,
                $effectId . '.target:determiner:' . $determiner,
            );
        }

        foreach (['zone', 'reference'] as $field) {
            if (($target[$field] ?? null) !== null) {
                throw new EffectNotCompilable(
                    EffectCompilationRefusal::UnsupportedField,
                    $effectId . '.target:' . $field,
                );
            }
        }

        foreach (is_array($target['filter'] ?? null) ? $target['filter'] : [] as $field => $value) {
            if (($value ?? []) !== [] && $value !== null) {
                throw new EffectNotCompilable(
                    EffectCompilationRefusal::UnsupportedField,
                    $effectId . '.target:filter:' . (is_string($field) ? $field : 'malformed'),
                );
            }
        }

        return true;
    }

    /**
     * **355.9** — la contrainte que la cible de ce pas devra respecter, ou un refus qui **nomme la
     * forme** qui a bloqué.
     *
     * <a id="cible"></a>
     * ## Ce qui passe, et pourquoi c'est cette forme-là
     *
     * Une seule : un `determiner: a` (donc **une** cible, 355.13 exclue), un filtre qui ne porte que
     * `cardTypeIds` et éventuellement `controller` (355.9.b), et une zone qui est soit absente —
     * « unit » veut dire *sur le Board* par la 355.9.a.1 — soit `battlefield` sans propriétaire ni
     * Location, la restriction de la 355.10.b.
     *
     * C'est la forme que **la moitié des nœuds `target` du corpus** prennent, et le refus des autres
     * est compté sous `EffectCompilationRefusal::TargetingEffect` avec un détail qui dit lequel :
     *
     * | Détail | Ce que ça veut dire | Ce qui le débloque |
     * |---|---|---|
     * | `determiner:all` | 355.10.d — affecte tout, ne cible rien | la même lecture que `each`, sur un determiner que le corpus n'écrit pas |
     * | `determiner:up_to` / `:any` | 355.13 / 355.11 — zéro à N cibles | un choix multiple, donc un `min`/`max` sur l'attente |
     * | `filter:excludes` etc. | une restriction de plus (355.9.b) | un champ de plus sur `TargetRequirement`, mesuré |
     * | `reference:…` | 355.15 — une cible **déjà choisie**, rejouée plus loin | une table de liaisons, pas un choix |
     * | `zone:trash` etc. | 355.9.a — une autre zone publique | une seconde source de candidats |
     *
     * **Le refus reste `TargetingEffect` et ne devient pas un motif par forme**, parce que le motif
     * répond à « quel travail ferme cette ligne » et que la réponse est la même pour toutes :
     * élargir le ciblage. Le détail, lui, dit dans quel ordre s'y prendre.
     *
     * <a id="each"></a>
     * ## `determiner: each` passe par ICI et n'en ressort pas comme une cible (task-56)
     *
     * ```
     * 355.10.d. It is programmatically selected based on its characteristics rather than chosen by
     *           the spell or ability's controller.
     * ```
     *
     * La **description** est la même — « *each enemy unit* » et « *an enemy unit* » se filtrent par
     * les mêmes champs (355.9.b) —, donc c'est la même méthode qui la lit et les mêmes refus qui la
     * nomment. Ce qui change est **ce que l'appelant en fait** : `step()` range la contrainte d'un
     * `each` dans `EffectStep::$eachRequirement`, que rien ne transforme en question
     * (`EffectStep` `#pourquoi-pas-le-meme-champ`).
     *
     * <a id="each-sans-zone"></a>
     * **Un `each` BORNÉ À UN BATTLEFIELD est refusé par son nom, et c'est un trou de GRAMMAIRE**
     * mesuré carte par carte :
     *
     * ```
     * 355.10.b. e.g., "Kill all units at a battlefield" TARGETS a battlefield, but not any units.
     * 355.10.d. e.g., "Kill all units at battlefields" doesn't target anything.
     * ```
     *
     * Les deux phrases ne décrivent pas le même coup — l'une fait choisir **un** lieu, l'autre les
     * balaie **tous** — et l'artefact leur écrit le **même** `zone: {zoneId: battlefield, owner:
     * null, location: null}`. Mesuré : `Flurry of Blades` et `Unchecked Power` disent « *at
     * battlefields* » (pluriel), `Firestorm` et `Bullet Time` disent « *at **a** battlefield* »
     * (singulier), et rien dans le nœud ne les sépare. L'accepter appliquerait l'instruction à tout
     * le plateau pour les deux dernières, c'est-à-dire **plus** que la carte — le sens non sûr que
     * la task-43 tranche 1 a payé une fois. Le refus dit `…:each:zone:battlefield`, et ce qui le
     * débloque est la grammaire, pas le moteur.
     *
     * Le « *here* » de la 359.3.f.1, lui, passe : il ne borne pas à un lieu **choisi** mais à celui
     * de la source, donc il n'a pas d'ambiguïté à lever.
     *
     * @param bool $each 355.10.d — lire la description d'un ENSEMBLE plutôt que d'une cible
     *
     * @param array<string, mixed> $node
     * @param array<string, int>   $bindings 359.3.e.14 — les liaisons connues, pour une borne de
     *                                       Might qui compare à un objet désigné plus tôt
     *
     * @throws EffectNotCompilable
     */
    private function requirement(
        array $node,
        string $field,
        string $effectId,
        bool $each = false,
        bool $onChain = false,
        ?TargetZone $zone = null,
        ?TargetController $zoneOwner = null,
        array $bindings = [],
        bool $mayAskALocation = false,
        bool $anyCardInZone = false,
        ?int $exactly = null,
        bool $readsExactly = false,
        bool $everyOwner = false,
        bool $alsoOnBoard = false,
    ): TargetRequirement {
        // 818.1.b.1 — la cible d'un `attach` se lit dans `attachTo` et non dans `target`
        // (`ExecutableEffect` `#deux-selecteurs`). Le champ est un PARAMÈTRE et non une question
        // posée ici : un `modifier` n'est pas une `ExecutableEffect` et n'a donc pas de
        // `targetField()` à consulter, alors qu'il cible comme les autres.
        $target = $node[$field] ?? null;

        if (!is_array($target)) {
            // 355.8 : un effet qui cible sans nœud de cible est un artefact dont on ne peut rien
            // faire — offert, il viserait n'importe quoi.
            throw new EffectNotCompilable(EffectCompilationRefusal::TargetingEffect, $effectId . ':no_target');
        }

        $expected = $each ? self::EACH_DETERMINER : self::SUPPORTED_DETERMINER;
        $determiner = is_string($target['determiner'] ?? null) ? $target['determiner'] : 'malformed';

        // 355.13 — « *up to N* » est une clause de ciblage comme une autre à un nombre près
        // (`#jusqu-a-n`). Elle n'existe que là où l'on DÉSIGNE : un `each` décrit une population
        // programmatique (355.10.d), et « jusqu'à N » d'une population que personne ne choisit ne
        // voudrait rien dire.
        $maximum = $each ? null : $this->targetMaximum($target, $effectId, $determiner);

        // <a id="exactement-n"></a>
        // 355.8 / 355.9 (task-156) — « *Give **two** friendly units each +2 [M]* » (`Back to Back`) :
        // la grammaire écrit `determiner: exactly` et un nombre constant. Ce sont N désignations
        // DISTINCTES et toutes obligatoires — la 355.8 exige un choix valide pour chaque cible —,
        // donc le plancher ET le plafond de la 355.14 (`TargetRequirement` `#le-quinzieme`). Lu
        // pour le seul appelant qui le demande : un modificateur.
        $readExact = $readsExactly && !$each && $exactly === null && $determiner === 'exactly';

        if ($readExact) {
            $quantity = $target['quantity'] ?? null;
            $exactly = is_array($quantity) && ($quantity['kind'] ?? null) === 'constant'
                && is_int($quantity['amount'] ?? null) && $quantity['amount'] >= 2 ? $quantity['amount'] : null;

            if ($exactly === null) {
                throw new EffectNotCompilable(
                    EffectCompilationRefusal::TargetingEffect,
                    $effectId . ':determiner:exactly:quantity',
                );
            }
        }

        if ($maximum !== null && $exactly !== null) {
            // 355.13 contre 355.14 — « *up to* » dit que zéro est une réponse, un montant dit
            // combien il en faut : les deux ensemble se contrediraient. **Zéro occupant.**
            throw new EffectNotCompilable(
                EffectCompilationRefusal::TargetingEffect,
                $effectId . ':determiner:up_to:amount',
            );
        }

        if ($maximum === null && !$readExact && ($determiner !== $expected || ($target['quantity'] ?? null) !== null)) {
            throw new EffectNotCompilable(
                EffectCompilationRefusal::TargetingEffect,
                $effectId . ':determiner:' . $determiner,
            );
        }

        if (($target['reference'] ?? null) !== null) {
            throw new EffectNotCompilable(EffectCompilationRefusal::TargetingEffect, $effectId . ':reference');
        }

        // CardAst 2.153 — l'AVEU de la task-58 T1 : la carte restreint les objets qu'on peut
        // désigner et la grammaire n'a pas enregistré la restriction. Honorer un tel sélecteur
        // viserait PLUS que la carte — `Decree of Focus` (ven-040-166) donnerait +4 à n'importe
        // quelle unité amie là où son texte demande « *in combat with an enemy Fury unit or being
        // chosen by an enemy Fury spell* » —, c'est-à-dire le sens NON sûr que la tranche 1 de la
        // task-43 existait déjà pour éviter. Le refus est ce que l'aveu sert à produire : sans lui,
        // un artefact amputé se lit exactement comme un artefact sans restriction.
        if (($target['unrecordedRestriction'] ?? null) === true) {
            throw new EffectNotCompilable(
                EffectCompilationRefusal::TargetingEffect,
                $effectId . ':unrecorded_restriction',
            );
        }

        // 355.9.a — schema 2.160 : la contrainte ne décrit pas un objet mais un JOUEUR, donc rien
        // de ce qui suit ne s'applique. Lu AVANT `targetTypes()`, qui refuserait sur
        // `choose:filter:no_type` un nœud dont l'absence de type est la RÈGLE et non un trou.
        $playerRole = $this->targetPlayerRole($target, $effectId, $each, $onChain, $zone);
        if ($playerRole !== null) {
            return new TargetRequirement([], playerRole: $playerRole);
        }

        // 424.3.a — dans une main révélée, la ZONE est la population et « *a card* » n'a aucune
        // classification à nommer ({@see TargetRequirement} `#une-main-est-une-population`). Partout
        // ailleurs une absence de type reste un trou de grammaire, refusé par son nom.
        // 355.9.b / 710 — la borne de Might, lue AVANT `targetTypes()` : c'est elle qui CONSOMME
        // les `statComparisons` d'une cible du Board, exactement comme `targetCostBound()` les
        // consomme pour une cible en zone (`#le-plafond-de-cout`). Les deux ne se rencontrent
        // jamais — un coût imprimé se lit sur une carte hors du Board, une Might courante sur un
        // objet qui y est (711).
        //
        // <a id="le-plafond-dun-contre"></a>
        // **425 / 355.9.a.2 — un Chain Item se borne par son coût IMPRIMÉ, comme une carte en zone**
        // (`Defy`, task-145) : « *Counter a spell that costs no more than [4] and no more than [1
        // Power]* » plafonne ce que le sort IMPRIME (356.1) et jamais son Total Cost — un sort
        // remisé reste contrable selon son imprimé. Un item de la Chain n'a pas de Might à borner
        // (il n'est pas un objet du Board, 711), donc `statComparisons` y est un coût ou rien.
        // <a id="le-plafond-dun-objet-du-board"></a>
        // 206 / 185.3.a.1 (task-166) — « *kill a gear with Energy cost no more than [1]* »
        // (`Pickpocket`) : un objet du BOARD borné par son coût IMPRIMÉ. La 206 dit que tout effet
        // qui lit un coût lit l'imprimé, donc le même `TargetCostBound` répond — et un token, qui n'en
        // imprime aucun, vaut zéro (185.3.a.1, `TargetCostBound::admits()` lit `null` comme 0). Lu
        // seulement quand TOUTES les comparaisons portent sur un coût : une Might garde sa borne.
        $boundsItsPrintedCost = $zone !== null || $onChain || $this->comparesOnlyPrintedCosts($target);

        // <a id="la-somme-du-groupe"></a>
        // 355.11 / 710 (task-161) — « *with TOTAL Might 4 or less* » borne le GROUPE et pas chaque
        // candidate ({@see TargetRequirement} `#la-somme-du-groupe`). Lue AVANT la borne par
        // candidate, qui refuserait l'agrégation sans savoir qu'elle est consommée ; seulement sur
        // une clause qui désigne un groupe — ailleurs la somme n'a pas de sens et garde son refus.
        $totalMight = $maximum === null || $boundsItsPrintedCost ? null : $this->targetTotalMight($target, $effectId);

        if ($totalMight !== null) {
            unset($target['filter']['statComparisons']);
        }

        $mightBound = $boundsItsPrintedCost ? null : $this->targetMightBound($target, $effectId, $bindings);

        // 708 (task-185) — « *Mighty* » est CONSOMMÉ par la borne (`#une-cible-mighty`) : `targetTypes()`
        // ne le refuse donc plus, la discipline de `statComparisons` juste au-dessus.
        if ($mightBound !== null && is_array($target['filter']['namedConditions'] ?? null)) {
            $target['filter']['namedConditions'] = array_values(array_diff(
                $target['filter']['namedConditions'],
                [MightBoundShape::MIGHTY],
            ));
        }

        // 355.11 — un groupe suppose plusieurs désignations. `assertOnlyHere()` admet le prédicat
        // pour tous les nœuds de cible, donc c'est ici qu'un `each` ou une cible unique qui le
        // porterait est refusé par son nom : l'ignorer appliquerait l'instruction à des objets de
        // Locations différentes, c'est-à-dire PLUS que la carte. **Zéro occupant au corpus.**
        if ($maximum === null && $exactly === null && $this->targetGroupsByLocation($target)) {
            throw new EffectNotCompilable(
                EffectCompilationRefusal::TargetingEffect,
                $effectId . ':filter:namedConditions:' . self::TARGET_SAME_LOCATION,
            );
        }

        // 355.11 (task-181) — la même garde pour « *with the same controller* » : sans groupe, il
        // n'y a rien à faire partager.
        if ($maximum === null && $exactly === null && $this->targetGroupsByController($target)) {
            throw new EffectNotCompilable(
                EffectCompilationRefusal::TargetingEffect,
                $effectId . ':filter:namedConditions:' . self::TARGET_SAME_CONTROLLER,
            );
        }

        // <a id="un-mot-clef-imprime-en-zone"></a>
        // 811.5 / 355.9.a — « *a card with [Hidden] from your hand* » (`Ava Achiever`, task-149) :
        // une population de ZONE hors Board filtrée par un mot-clef IMPRIMÉ
        // ({@see \App\Plugin\Riftbound\Game\Layers\PrintedOnlyKeyword} `#pas-un-grantable`).
        // Lu AVANT `targetTypes()`, qui refuserait `hasKeywordIds` sans savoir qu'il est consommé.
        $printedKeyword = $this->targetPrintedKeyword($target, $zone);
        // 477.2.a / 816.3 (task-185) — « *without [Temporary]* » (`TargetRequirement` `#sans-ce-mot-clef`),
        // lu AVANT `targetTypes()`, qui le refuserait sans savoir qu'il est consommé.
        $lacksKeyword = $this->targetLacksKeyword($target, $zone, $effectId);

        if ($lacksKeyword !== null) {
            unset($target['filter']['lacksKeywordIds']);
        }

        if ($printedKeyword !== null) {
            unset($target['filter']['hasKeywordIds']);
        }

        // <a id="ou-une-carte-cachee"></a>
        // 811.5 / 107.3 (CardAst 2.164) — « *gear, unit, OR [Hidden] card* » (`Pack of Wonders`,
        // task-155) : une population en UNION, lue AVANT `targetTypes()` qui la refuserait sans
        // savoir qu'elle est consommée ({@see TargetRequirement} `#la-population-alternative`).
        $alternativeKeyword = $this->targetAlternativeKeyword($target, $zone, $effectId, $each);

        if ($alternativeKeyword !== null) {
            unset($target['filter']['alternativeKeywordIds']);
        }

        // <a id="quelque-chose-dexhausted"></a>
        // 415.1 / 355.9.a — « *ready SOMETHING ELSE that's exhausted* » (`Miss Fortune, Captain`,
        // task-154) : la clause ne nomme aucune classification, et ce n'est pas un trou de
        // grammaire — c'est l'ÉTAT qui dit quoi chercher, comme la zone le dit pour une main
        // révélée. La population est celle que la règle de l'action borne : « *a non-spell Game
        // Object on the board* » (415.1), soit les familles de la 355.9.a (« *a permanent or rune
        // on the board* ») et la légende de la 355.9.a.4 (la Legend Zone est du Board, 107.4).
        // Bornée à un état sur le Board, jamais ailleurs : sans état ni zone, une absence de type
        // reste le refus nommé `{effet}:filter:no_type`.
        // 133.8.a (task-164) — « *an EQUIPMENT with the same controller* » (`Angle Shot`) :
        // un TAG borne la population comme une classification (`DerivedAmountShape`
        // `#un-compte-par-tag`), puisqu'il n'est porté que par ses cartes.
        $anyBoardObject = $zone === null && !$onChain && $zoneOwner === null
            && ($target['filter']['cardTypeIds'] ?? []) === []
            && ($this->targetState($target, $effectId) !== null || ($target['filter']['tags'] ?? []) !== []);

        $types = $this->targetTypes(
            $target,
            $effectId,
            $boundsItsPrintedCost || $mightBound !== null,
            // 355.9.a — « *a card in a zone other than the Board* » : la ZONE est la population, et
            // « *a card* » n'a aucune classification à nommer ({@see TargetRequirement}
            // `#une-main-est-une-population`). Deux occupants, et ils ne se ressemblent pas : la
            // main révélée de la 424.3.a (`zoneOwner`) et « *put **a card** from your hand on the
            // top or bottom* » (`Altar of Memories`, task-129). Partout ailleurs — sur le Board, et
            // sur une zone dont l'appelant n'a pas dit que la zone bornait — une absence de type
            // reste un trou de grammaire, refusé par son nom.
            // 133.8.a (task-164) — un TAG borne la population d'une zone comme celle du Board
            // (« *play an EQUIPMENT …* », `Rell, Magnetic`).
            $zoneOwner !== null || $anyCardInZone || $printedKeyword !== null || $anyBoardObject
                || ($zone !== null && ($target['filter']['tags'] ?? []) !== []),
            readsTheChain: $onChain,
        );

        if ($types === [] && $anyBoardObject) {
            $types = self::BOARD_OBJECT_TYPES;
        }

        if ($types === [] && $printedKeyword !== null && $effectId === ExecutableEffect::Play->value) {
            // <a id="un-sort-cache-nest-pas-offert"></a>
            // 359.3 — « *a card* » couvre un SORT à `[Hidden]` joué depuis la MAIN, origine qu'un sort
            // joué en résolution n'a pas (`PlayCard` `#un-sort-joue-en-resolution` : le Trash et le
            // Bannissement). La population est bornée aux PERMANENTS : le moteur offre MOINS que la
            // carte, jamais plus (ADR 0006).
            $types = ['unit', 'gear'];
        }

        $controller = $this->targetController($target, $effectId);
        // 355.9.a.1 — « *at a battlefield* » borne une population du **Board**, et une cible en zone
        // hors Board n'en a aucune : la zone a déjà été lue et CONSOMMÉE par l'appelant
        // (`#la-main-revelee`), donc la relire ici refuserait sur `:zone:hand` ce qui vient d'être
        // accepté. Aucun nœud à zone hors Board du corpus n'écrit de battlefield.
        // 198 (task-157) — la zone comme PÉRIMÈTRE : « *there* », « *at the same battlefield* »,
        // « *in your base* », « *at a battlefield I moved to or from* » (`#la-zone-comme-perimetre`).
        $bound = ($zone === null ? $this->targetLocationBound($target, $effectId, $bindings) : null)
            ?? ['atBattlefield' => false, 'atLocationOfStep' => null, 'atBase' => false, 'baseOwner' => null, 'atEventLocations' => false];
        $atBattlefield = $bound['atBattlefield'];

        // 355.10.b contre 355.10.d — voir `#each-sans-zone`. Lu APRÈS le filtre, pour que la carte
        // dont la description est illisible ET le lieu ambigu soit refusée sur le motif le plus
        // profond : un refus plus profond est un refus plus juste.
        //
        // La 355.10.d (« *at battlefields* ») passe telle quelle : `atBattlefield` borne déjà la
        // population aux Locations Battlefield (141.1.a.1), et c'est le MÊME champ que lisent
        // `RiftboundTargetView` et `BoardPopulation`. La 355.10.b (« *at **a** battlefield* »)
        // passe SI l'appelant sait poser la question de la 449.1 — sinon elle reste refusée, parce
        // que l'appliquer partout viserait le plateau entier, c'est-à-dire PLUS que la carte.
        if ($each && $atBattlefield && !$this->coversEveryLocation($target) && !$mayAskALocation
            && $bound['atLocationOfStep'] === null && !$bound['atEventLocations'] && !$this->targetIsHere($target)
        ) {
            throw new EffectNotCompilable(
                EffectCompilationRefusal::TargetingEffect,
                $effectId . ':each:zone:' . self::BATTLEFIELD_ZONE,
            );
        }

        return new TargetRequirement(
            $types,
            $controller,
            $atBattlefield,
            $this->targetIsHere($target),
            onChain: $onChain,
            keyword: $printedKeyword,
            state: $this->targetState($target, $effectId),
            zone: $zone,
            costBound: $boundsItsPrintedCost ? $this->targetCostBound($target, $effectId, $bindings) : null,
            // 206 / 355.16 (task-191) — `TargetRequirement` `#au-plus-le-cout-du-designe`.
            printedCostAtMostOfStep: $boundsItsPrintedCost && $this->boundedByThePaidObject($target, $bindings)
                ? StepBinding::PAID_COST
                : null,
            // 424.3.a — à QUI est la zone, quand ce n'est pas au choisisseur (`#la-main-revelee`).
            zoneOwner: $zoneOwner,
            mightBound: $mightBound,
            // 355.9.b — « *another* » ({@see TargetExclusion} `#deux-formes-un-champ`).
            excludes: $this->targetExclusion($target, $effectId, $bindings),
            // 355.13 / 355.14 — « *up to N* », ou le N EXACT d'un « *Ready 2 runes* »
            // (`#combien-de-designations`). Les deux vivent dans les mêmes champs parce que la
            // question posée au contrôleur est la même à un plancher près.
            maximum: $maximum ?? $exactly,
            // 355.11 — « *at the same location* », lu seulement là où un groupe existe. « *Any number
            // of units at A battlefield* » (`Fox-Fire`, task-161) est aussi un groupe au même lieu :
            // la 355.11.b l'illustre « *at a single battlefield* ». L'artefact n'écrit pas le
            // singulier (`#each-sans-zone`) ; le seul occupant le porte, et un pluriel lu ainsi
            // offrirait MOINS que la carte, jamais plus.
            sameLocation: $this->targetGroupsByLocation($target)
                || ($maximum === TargetRequirement::ANY_NUMBER && $atBattlefield),
            // 355.11 / 740 (task-181) — `TargetRequirement` `#le-meme-controleur-du-groupe`.
            sameController: $this->targetGroupsByController($target),
            // 355.14 — le PLANCHER, `null` partout sauf sur un `ready` à montant.
            minimum: $exactly,
            // 355.9 — « *a non-unit card* » (`TargetRequirement` `#le-type-exclu`).
            lacksCardTypeIds: array_values(array_map(
                strval(...),
                is_array($target['filter']['lacksCardTypeIds'] ?? null) ? $target['filter']['lacksCardTypeIds'] : [],
            )),
            // 108.2 / 416.1.c (task-156) — « *from trashes* » (`TargetRequirement` `#toutes-les-zones`).
            everyOwner: $everyOwner,
            // 811.5 / 107.3 — « *or [Hidden] card* » (`#ou-une-carte-cachee`).
            alternativeKeyword: $alternativeKeyword,
            // 464.2.c.3 — « *all enemy units in combat* » (`Cannon Barrage`, task-150).
            inCombat: in_array(
                self::TARGET_IN_COMBAT,
                is_array($target['filter']['namedConditions'] ?? null) ? $target['filter']['namedConditions'] : [],
                true,
            ),
            // 198.2 / 199.1 / 198.1 / 420.1 (task-157) — `#la-zone-comme-perimetre`.
            atLocationOfStep: $bound['atLocationOfStep'],
            atBase: $bound['atBase'],
            baseOwner: $bound['baseOwner'],
            atEventLocations: $bound['atEventLocations'],
            // 133.8.a (task-160) — « *a TEEMO unit* » : les tags imprimés qu'une cible exige
            // (`TargetRequirement` `#le-onzieme`), lus par le prédicat de la vue.
            tags: count($target['filter']['tags'] ?? []) > 1 ? [] : $this->targetTags($target, $effectId),
            // 150.2 / 133.8.a (task-185) — `TargetRequirement` `#lun-de-ces-tags`.
            anyTags: count($target['filter']['tags'] ?? []) > 1 ? $this->targetTags($target, $effectId) : [],
            // 108.3.e / 127.1 (task-160) — `TargetRequirement` `#la-zone-ou-le-board`, `#que-tu-possedes`.
            alsoOnBoard: $alsoOnBoard,
            ownedByChooser: $this->targetOwnedByChooser($target, $effectId),
            // 355.11 (task-161) — `#la-somme-du-groupe`.
            totalMightAtMost: $totalMight,
            // 740.1 (task-164) — `TargetRequirement` `#le-meme-controleur`.
            controllerOfStep: $this->targetControllerOfStep($target, $effectId, $bindings),
            // 355.9.a.2 / 383.4.b.3 (task-165) — `TargetRequirement` `#un-sort-ou-une-capacite`.
            includesAbilities: $onChain && ($target['filter']['includesAbilities'] ?? null) === true,
            chooses: $onChain ? $this->chainItemChooses($target, $effectId) : null,
            // 359.3.e.9.a (task-182) — `TargetRequirement` `#lui-et-aucun-autre`.
            choosesOnlyStep: $onChain ? $this->chainItemChoosesOnly($target, $effectId, $bindings) : null,
            // 818.3 (task-167) — `TargetRequirement` `#equipee`.
            equipped: in_array(
                self::TARGET_EQUIPPED,
                is_array($target['filter']['namedConditions'] ?? null) ? $target['filter']['namedConditions'] : [],
                true,
            ),
            lacksKeyword: $lacksKeyword,
            // 359.3.f.1 (task-183) — `TargetRequirement` `#ailleurs-que-la-source`.
            awayFromSource: in_array(
                self::DIFFERENT_LOCATION,
                is_array($target['filter']['namedConditions'] ?? null) ? $target['filter']['namedConditions'] : [],
                true,
            ),
        );
    }

    /**
     * <a id="ce-que-litem-a-choisi"></a>
     * **383.4.b.3 / 355.6 — « *… that chooses a friendly unit or gear* »** (`Not So Fast`, task-165) :
     * la population des objets que l'item VISÉ doit avoir désignés, ou `null` quand la clause n'en
     * écrit aucune. Une seule forme : des types et un camp, lu relativement au choisisseur (740.1.a) ;
     * tout autre champ refuse par son nom (`{effet}:filter:targetsFilter:{champ}`).
     *
     * @param array<string, mixed> $target
     *
     * @throws EffectNotCompilable
     */
    private function chainItemChooses(array $target, string $effectId): ?TargetRequirement
    {
        $filter = $target['filter']['targetsFilter'] ?? null;

        if (!is_array($filter)) {
            return null;
        }

        foreach ($filter as $field => $value) {
            if (!in_array($field, ['cardTypeIds', 'controller'], true) && $value !== null && $value !== []) {
                throw new EffectNotCompilable(
                    EffectCompilationRefusal::TargetingEffect,
                    $effectId . ':filter:targetsFilter:' . (is_string($field) ? $field : 'malformed'),
                );
            }
        }

        $types = array_values(array_map(strval(...), is_array($filter['cardTypeIds'] ?? null) ? $filter['cardTypeIds'] : []));
        $controller = is_string($filter['controller'] ?? null) ? TargetController::tryFrom($filter['controller']) : null;

        if ($types === [] || (($filter['controller'] ?? null) !== null && $controller === null)) {
            throw new EffectNotCompilable(EffectCompilationRefusal::TargetingEffect, $effectId . ':filter:targetsFilter:shape');
        }

        return new TargetRequirement($types, $controller);
    }

    /**
     * <a id="lui-et-aucun-autre"></a>
     * **359.3.e.9.a — « *… that chooses it and NO OTHER friendly unit* »** (`Repulse`, task-182) : le
     * rang de l'objet désigné que l'item visé doit être seul à avoir choisi parmi ce que
     * `targetsFilter` admet, ou `null` quand la clause n'écrit pas `lacksTargetsFilter`. La grammaire
     * l'écrit comme la MÊME population que `targetsFilter` dont l'`excludes` nomme la liaison ; toute
     * autre forme refuse par son nom (`{effet}:filter:lacksTargetsFilter:shape`).
     *
     * @param array<string, mixed> $target
     * @param array<string, int>   $bindings
     *
     * @throws EffectNotCompilable
     */
    private function chainItemChoosesOnly(array $target, string $effectId, array $bindings): ?int
    {
        $lacks = $target['filter']['lacksTargetsFilter'] ?? null;

        if ($lacks === null) {
            return null;
        }

        $refusal = new EffectNotCompilable(EffectCompilationRefusal::TargetingEffect, $effectId . ':filter:lacksTargetsFilter:shape');
        $chooses = $target['filter']['targetsFilter'] ?? null;
        $excludes = is_array($lacks) ? ($lacks['excludes'] ?? null) : null;

        if (!is_array($lacks) || !is_array($chooses) || !is_array($excludes)
            || ($excludes['role'] ?? null) !== self::TARGET_BINDING_ROLE
            || !is_string($excludes['targetBindingId'] ?? null)
            || [...$lacks, 'excludes' => null] != [...$chooses, 'excludes' => null]
        ) {
            throw $refusal;
        }

        return $bindings[$excludes['targetBindingId']] ?? throw $refusal;
    }

    /**
     * <a id="entre-deux-designes"></a>
     * **434 / 435 — « *Attach THAT Equipment to THAT unit* », « *… and attach it to me* »**
     * (`Angle Shot`, `Rell, Magnetic`, task-164) : la carte attachée est l'objet qu'un pas antérieur
     * a désigné, et le Top-Most un autre désigné (`attachTo` lié) ou la SOURCE (`attachTo: self`,
     * la polarité de `attachesChosen`, 821.1.c). Le handler est écrit une fois pour les attaches
     * par effet des tasks suivantes (`Azir`, `Relentless Pursuit`, `Grandmaster at Arms`, `Forge of
     * the Fluft`, `Veiled Temple`) ; une forme qui ne lie aucun des deux bouts rend `null` et suit le
     * chemin de l'`[Equip]` (`assertAttachesSelf()`), qui la refuse par son nom.
     *
     * « *that Equipment* » arrive parfois SANS identifiant (`role: target_binding` nu) : l'antécédent
     * est alors la dernière liaison posée (359.3.e.14), la lecture de `targetControllerOfStep()`.
     *
     * @param array<string, mixed> $node
     * @param array<string, int>   $bindings
     *
     * @throws EffectNotCompilable
     */
    private function linkBetweenDesignated(array $node, ExecutableEffect $effect, string $effectId, array $bindings): ?EffectStep
    {
        $attached = $this->designatedRank($node['target'] ?? null, $bindings);
        $onto = is_array($node['attachTo'] ?? null) ? $node['attachTo'] : null;
        $ontoRole = is_array($onto['reference'] ?? null) ? ($onto['reference']['role'] ?? null) : null;

        if ($attached !== null && $onto === null && $effect === ExecutableEffect::Detach) {
            // 435.1 — « *you may detach IT* » (`Veiled Temple`) : de son Top-Most courant, quel
            // qu'il soit ; 435.1.a.1 si elle n'est attachée à rien.
            return new EffectStep($effect, boundToStep: $attached);
        }

        if ($attached === null && $effect === ExecutableEffect::Detach && $onto !== null) {
            return $this->detachOneOfItsEquipment($node, $onto, $bindings);
        }

        if ($attached === null && $effect === ExecutableEffect::Attach && $onto !== null) {
            $described = $this->attachAnEquipmentTo($node, $onto, $effectId, $bindings);

            if ($described !== null) {
                return $described;
            }
        }

        if ($attached === null || $onto === null) {
            return null;
        }

        if ($ontoRole === self::SELF_ROLE && $effect === ExecutableEffect::Attach) {
            return new EffectStep($effect, boundToStep: $attached, attachesChosen: true);
        }

        $topMost = $this->designatedRank($onto, $bindings)
            ?? throw new EffectNotCompilable(EffectCompilationRefusal::TargetingEffect, $effectId . ':attachTo:unbound');

        return new EffectStep($effect, boundToStep: $attached, attachesToStep: $topMost);
    }

    /**
     * <a id="attacher-un-equipment-decrit"></a>
     * **434 / 740.1 — « *You may attach AN EQUIPMENT WITH THE SAME CONTROLLER to IT* »**
     * (`Relentless Pursuit`, task-169) : la carte attachée est DÉCRITE et désignée à l'étape 2
     * (355.8), le Top-Most est l'objet qu'un rang antérieur a désigné. La relation « *same
     * controller* » est celle d'`Angle Shot` (`TargetRequirement` `#le-meme-controleur`). Le « *may* »
     * qui l'enveloppe est décidé à la résolution (383.3.a.3) ; la désignation, elle, est indépendante
     * de cette décision (355.12). Tout autre filtre rend `null` et garde le refus du chemin de l'`[Equip]`.
     *
     * @param array<string, mixed> $node
     * @param array<string, mixed> $onto
     * @param array<string, int>   $bindings
     *
     * @throws EffectNotCompilable
     */
    private function attachAnEquipmentTo(array $node, array $onto, string $effectId, array $bindings): ?EffectStep
    {
        $target = is_array($node['target'] ?? null) ? $node['target'] : [];
        $filter = is_array($target['filter'] ?? null) ? $target['filter'] : [];
        $topMost = $this->designatedRank($onto, $bindings);

        $read = ['tags', 'controllerRef', 'controller', 'namedConditions', 'lacksNamedConditions'];

        foreach ($filter as $field => $value) {
            if (!in_array($field, $read, true) && $value !== null && $value !== []) {
                return null;
            }
        }

        // 718.1 (task-170, `Grandmaster at Arms`) — « *a DETACHED / an ATTACHED Equipment you
        // control* » : un état binaire de la candidate (`TargetState::Attached` / `Detached`) et le
        // camp du choisisseur (740.1.a). Toute autre condition garde le refus.
        $state = match (true) {
            ($filter['namedConditions'] ?? []) === [] && ($filter['lacksNamedConditions'] ?? []) === [] => null,
            ($filter['namedConditions'] ?? []) === ['is_attached'] && ($filter['lacksNamedConditions'] ?? []) === [] => TargetState::Attached,
            ($filter['lacksNamedConditions'] ?? []) === ['is_attached'] && ($filter['namedConditions'] ?? []) === [] => TargetState::Detached,
            default => false,
        };
        $controller = $filter['controller'] ?? null;

        if ($topMost === null || ($target['determiner'] ?? null) !== 'a' || ($filter['tags'] ?? null) !== ['Equipment']
            || ($target['zone'] ?? null) !== null || ($target['reference'] ?? null) !== null
            || ($target['quantity'] ?? null) !== null || $state === false
            || ($controller !== null && $controller !== TargetController::Friendly->value)
        ) {
            return null;
        }

        return new EffectStep(
            ExecutableEffect::Attach,
            requirement: new TargetRequirement(
                ['gear'],
                $controller === null ? null : TargetController::Friendly,
                tag: TargetTag::Equipment,
                state: $state,
                controllerOfStep: $this->targetControllerOfStep($target, $effectId, $bindings),
            ),
            attachesToStep: $topMost,
        );
    }

    /**
     * <a id="detacher-une-de-ses-armes"></a>
     * **435 / 435.3 / 818.3 — « *Then detach an Equipment from it* »** (`Strike Down`, task-167) : la
     * carte détachée est UN Equipment attaché à l'objet qu'un rang antérieur a désigné, la population
     * d'`attachOneOfItsEquipment()` (`TargetRequirement` `#attache-au-designe`) sous le verbe inverse.
     * La 435.3 laisse l'effet choisir ; **écart nommé**, celui d'`Azir` et de `Rumble` : la
     * désignation se fait à l'étape 2 (355.8) et non à la résolution. Une unité qui n'a plus
     * d'Equipment à la résolution ne détache rien (435.1.a.1). Tout autre filtre rend `null` et le
     * nœud garde le refus du chemin de l'`[Equip]`.
     *
     * @param array<string, mixed> $node
     * @param array<string, mixed> $onto
     * @param array<string, int>   $bindings
     */
    private function detachOneOfItsEquipment(array $node, array $onto, array $bindings): ?EffectStep
    {
        $target = is_array($node['target'] ?? null) ? $node['target'] : [];
        $filter = is_array($target['filter'] ?? null) ? $target['filter'] : [];
        $topMost = $this->designatedRank($onto, $bindings);

        foreach ($filter as $field => $value) {
            if ($field !== 'tags' && $value !== null && $value !== []) {
                return null;
            }
        }

        if ($topMost === null || ($target['determiner'] ?? null) !== 'a' || ($filter['tags'] ?? null) !== ['Equipment']
            || ($target['zone'] ?? null) !== null || ($target['reference'] ?? null) !== null
        ) {
            return null;
        }

        return new EffectStep(
            ExecutableEffect::Detach,
            requirement: new TargetRequirement(['gear'], tag: TargetTag::Equipment, attachedToStep: $topMost),
        );
    }

    /**
     * Le rang qu'un sélecteur LIÉ cite (`role: target_binding`, avec ou sans identifiant), ou `null`.
     *
     * @param array<string, int> $bindings
     */
    private function designatedRank(mixed $selector, array $bindings): ?int
    {
        $reference = is_array($selector) && is_array($selector['reference'] ?? null) ? $selector['reference'] : null;

        if ($reference === null || ($reference['role'] ?? null) !== self::TARGET_BINDING_ROLE || $bindings === []) {
            return null;
        }

        $binding = $reference['targetBindingId'] ?? null;

        return is_string($binding) ? ($bindings[$binding] ?? null) : max($bindings);
    }

    /**
     * **740.1 — « *an Equipment with the same controller* »** (`Angle Shot`, task-164) : le rang dont
     * la cible fixe le contrôleur, ou `null` quand la clause n'en nomme aucun.
     *
     * La grammaire écrit `controllerRef: {role: target_binding}` et OMET l'identifiant quand la
     * phrase compare à l'objet désigné juste avant (« *a unit and an Equipment with the same
     * controller* ») : le référent est alors la DERNIÈRE liaison posée (359.3.e.14, l'antécédent le
     * plus proche). Toute autre forme refuse par son nom.
     *
     * @param array<string, mixed> $target
     * @param array<string, int>   $bindings
     *
     * @throws EffectNotCompilable
     */
    private function targetControllerOfStep(array $target, string $effectId, array $bindings): ?int
    {
        $reference = $target['filter']['controllerRef'] ?? null;

        if ($reference === null) {
            return null;
        }

        $refusal = new EffectNotCompilable(EffectCompilationRefusal::TargetingEffect, $effectId . ':filter:controllerRef');

        if (!is_array($reference) || ($reference['role'] ?? null) !== self::TARGET_BINDING_ROLE) {
            throw $refusal;
        }

        $binding = $reference['targetBindingId'] ?? null;

        if (is_string($binding)) {
            return $bindings[$binding] ?? throw $refusal;
        }

        return $bindings === [] ? throw $refusal : max($bindings);
    }

    /**
     * `#la-somme-du-groupe` — la somme de Might qu'une clause de groupe exige, ou `null`.
     *
     * @param array<string, mixed> $target
     *
     * @throws EffectNotCompilable
     */
    private function targetTotalMight(array $target, string $effectId): ?int
    {
        try {
            return MightBoundShape::readTotal(is_array($target['filter'] ?? null) ? $target['filter'] : []);
        } catch (UnreadableMightBound $refusal) {
            throw new EffectNotCompilable(
                EffectCompilationRefusal::TargetingEffect,
                $effectId . ':filter:' . $refusal->detail,
            );
        }
    }

    /**
     * **133.8.a — les tags qu'une cible exige**, en `originId` (`TargetRequirement` `#le-onzieme`) ;
     * un tag que le vocabulaire ne connaît pas est refusé par son nom plutôt qu'ignoré (task-160).
     *
     * @param array<string, mixed> $target
     *
     * @return list<string>
     *
     * @throws EffectNotCompilable
     */
    private function targetTags(array $target, string $effectId): array
    {
        $tags = [];
        $printed = is_array($target['filter']['tags'] ?? null) ? $target['filter']['tags'] : [];

        // « *a Bird, Cat, Dog, or Poro* » (`Starhound`, unl-219) écrit une DISJONCTION dans la même
        // liste : l'appelant range une liste à plusieurs éléments dans `TargetRequirement::$anyTags`
        // (`#lun-de-ces-tags`, task-185) et jamais dans `$tags`, qui les exige TOUS. Aucun texte du
        // corpus n'exige deux tags ensemble.
        foreach ($printed as $label) {
            $tags[] = (is_string($label) ? TagVocabulary::originIdOf($label) : null) ?? throw new EffectNotCompilable(
                EffectCompilationRefusal::TargetingEffect,
                $effectId . ':filter:tag:' . (is_string($label) ? $label : 'malformed'),
            );
        }

        return $tags;
    }

    /**
     * **477.2.a / 816.3 — le mot-clef qu'une candidate du BOARD ne doit pas avoir** (task-185,
     * `Shadow's Call` : « *a friendly unit without [Temporary]* »), ou `null` quand la clause n'en
     * exclut aucun. Un seul identifiant, d'une famille que `KeywordsResolver::has()` sait lire —
     * imprimé ou accordé ; une zone hors Board, plusieurs identifiants ou une autre famille refusent
     * par leur nom (`{effet}:filter:lacksKeywordIds…`).
     *
     * @param array<string, mixed> $target
     *
     * @throws EffectNotCompilable
     */
    private function targetLacksKeyword(array $target, ?TargetZone $zone, string $effectId): MoveKeyword|PlayKeyword|TriggeredKeyword|null
    {
        $lacks = $target['filter']['lacksKeywordIds'] ?? null;

        if ($lacks === null || $lacks === []) {
            return null;
        }

        $id = is_array($lacks) && count($lacks) === 1 && is_string($lacks[array_key_first($lacks)] ?? null)
            ? $lacks[array_key_first($lacks)]
            : null;
        $keyword = $id === null || $zone !== null
            ? null
            : (MoveKeyword::tryFrom($id) ?? PlayKeyword::tryFrom($id) ?? TriggeredKeyword::tryFrom($id));

        return $keyword ?? throw new EffectNotCompilable(
            EffectCompilationRefusal::TargetingEffect,
            $effectId . ':filter:lacksKeywordIds' . ($id === null ? '' : ':' . $id),
        );
    }

    /**
     * **127.1 — « *you own* »** (task-160, `TargetRequirement` `#que-tu-possedes`) : le seul rôle
     * lisible est le contrôleur de la capacité ; tout autre est refusé par son nom.
     *
     * @param array<string, mixed> $target
     *
     * @throws EffectNotCompilable
     */
    private function targetOwnedByChooser(array $target, string $effectId): bool
    {
        $owned = $target['filter']['ownedBy'] ?? null;

        if ($owned === null) {
            return false;
        }

        if (!is_array($owned) || ($owned['role'] ?? null) !== 'controller') {
            throw new EffectNotCompilable(EffectCompilationRefusal::TargetingEffect, $effectId . ':filter:ownedBy');
        }

        return true;
    }

    /**
     * **811.5 — le mot-clef IMPRIMÉ qu'une population de zone hors Board exige**, ou `null`
     * (`#un-mot-clef-imprime-en-zone`).
     *
     * Une seule forme, celle du corpus : UN identifiant que {@see PrintedOnlyKeyword} connaît, sur
     * une clause qui cherche dans une zone hors Board. Sur le Board, un mot-clef peut être ACCORDÉ
     * (477.2) et la couche 0 ne suffirait pas — la clause garde alors son refus
     * (`{effet}:filter:hasKeywordIds`).
     *
     * @param array<string, mixed> $target
     */
    private function targetPrintedKeyword(array $target, ?TargetZone $zone): ?PrintedOnlyKeyword
    {
        $ids = $target['filter']['hasKeywordIds'] ?? null;

        if ($zone === null || !is_array($ids) || count($ids) !== 1 || !is_string($ids[0] ?? null)) {
            return null;
        }

        return PrintedOnlyKeyword::tryFrom($ids[0]);
    }

    /**
     * **811.5 / 107.3 — le mot-clef IMPRIMÉ d'une population ALTERNATIVE**, ou `null`
     * (`#ou-une-carte-cachee`).
     *
     * Une seule forme, celle du corpus : UN identifiant que {@see PrintedOnlyKeyword} connaît, sur
     * une cible UNIQUE du Board d'un `return` — la seule action qui sache sortir une carte d'une
     * Facedown Zone (`ReturnToHand` `#depuis-une-facedown-zone`). Toute autre forme garde son refus
     * par son nom (`{effet}:filter:alternativeKeywordIds`) : un `each` compterait par un balayage
     * qui ne visite pas les Facedown Zones, donc MOINS que la carte sans le dire.
     *
     * @param array<string, mixed> $target
     */
    private function targetAlternativeKeyword(array $target, ?TargetZone $zone, string $effectId, bool $each): ?PrintedOnlyKeyword
    {
        $ids = $target['filter']['alternativeKeywordIds'] ?? null;

        if ($zone !== null || $each || $effectId !== ExecutableEffect::Return->value
            || !is_array($ids) || count($ids) !== 1 || !is_string($ids[0] ?? null)
        ) {
            return null;
        }

        return PrintedOnlyKeyword::tryFrom($ids[0]);
    }

    /**
     * <a id="jusqu-a-n"></a>
     * **355.13 — combien d'objets cette clause fait désigner**, `null` quand c'est exactement un.
     *
     * ```
     * 355.13. If a card specifies that a player chooses "any number" or "up to" some number of Game
     *         Objects to be affected, they may choose any number of available targets, including
     *         zero.
     * ```
     *
     * **Une seule forme est lue** — `determiner: up_to` avec une `quantity` CONSTANTE —, et les
     * quatre nœuds du corpus l'écrivent tous ainsi (`Singularity` 2, `Bellows Breath` 3,
     * `Shuriken Flip` 1, `Piercing Light` 1). Les deux voisines gardent leur refus **par leur
     * nom**, et chacune demande autre chose que ce champ :
     *
     * | Ce qui reste dehors | Pourquoi |
     * |---|---|
     * | une `quantity` DÉRIVÉE du plateau | le nombre se lirait à la résolution (359.3.f.4) quand la 355.13 le demande à l'étape 2 — zéro occupant |
     *
     * **« *Any number* » est lu depuis la task-161** (`determiner: any`, sans `quantity`) : le
     * plafond est {@see TargetRequirement::ANY_NUMBER} (`TargetRequirement` `#nimporte-quel-nombre`),
     * et ce qui borne réellement le groupe est la somme de sa Might (`#la-somme-du-groupe`).
     *
     * @param array<string, mixed> $target
     *
     * @throws EffectNotCompilable
     */
    private function targetMaximum(array $target, string $effectId, string $determiner): ?int
    {
        if ($determiner === self::ANY_DETERMINER && ($target['quantity'] ?? null) === null) {
            return TargetRequirement::ANY_NUMBER;
        }

        if ($determiner !== self::UP_TO_DETERMINER) {
            return null;
        }

        $quantity = $target['quantity'] ?? null;

        if (!is_array($quantity) || ($quantity['kind'] ?? null) !== 'constant' || !is_int($quantity['amount'] ?? null)) {
            throw new EffectNotCompilable(
                EffectCompilationRefusal::TargetingEffect,
                $effectId . ':determiner:up_to:quantity',
            );
        }

        if ($quantity['amount'] < 1) {
            throw new EffectNotCompilable(
                EffectCompilationRefusal::TargetingEffect,
                $effectId . ':determiner:up_to:quantity',
            );
        }

        return $quantity['amount'];
    }

    /**
     * <a id="combien-de-designations"></a>
     * **415 / 355.9.a.1 — le nombre écrit sur un `ready` est un COMPTE D'OBJETS**, jamais un
     * montant d'effet.
     *
     * ```
     * 355.9.a.1. "Unit," "gear," and "rune" refer to objects on the Board unless specified otherwise.
     * 355.10.a.  … e.g., "Ready a legend" targets a legend, because the Legend Zone is Public.
     * 415.1.c.   If a Unit is instructed to be Readied while it is already Ready, nothing
     *            additional happens.
     * ```
     *
     * « *At the end of your turn, ready 2 runes* » (`Dark Child - Starter`) ne redresse pas « deux
     * fois » un objet : elle en DÉSIGNE deux (355.9.a.1, dont la 355.10.a donne l'exemple pour une
     * Legend). `ExecutableEffect::Ready` ne prend donc toujours aucun montant — ce nombre-là
     * appartient à la contrainte de cible, et `requerement()` le range en `minimum` ET `maximum`
     * ({@see TargetRequirement} `#le-quinzieme`).
     *
     * **Un `1` n'est PAS une clause de plus** : « ready 1 » est la clause à cible unique que 532
     * cartes écrivent, donc il se lit `null` — poser `minimum = maximum = 1` aurait fait passer un
     * rang ordinaire par la machinerie de la 132 pour exactement le même résultat.
     *
     * **Une rune déjà prête reste une candidate** (415.1.c, « *nothing additional happens* ») : le
     * refus `state: is_exhausted` n'est pas posé, parce que la carte ne l'écrit pas.
     *
     * @param array<string, mixed> $node
     *
     * @throws EffectNotCompilable
     */
    private function designationCount(array $node, ExecutableEffect $effect): ?int
    {
        if ($effect !== ExecutableEffect::Ready) {
            return null;
        }

        $amount = $node['amount'] ?? null;

        if ($amount === null) {
            return null;
        }

        $kind = is_array($amount) ? ($amount['kind'] ?? null) : null;

        if ($kind !== 'constant' || !is_int($amount['amount'] ?? null)) {
            // 355.14 — un nombre DÉRIVÉ du plateau se lirait à l'exécution (359.3.f.4) alors que
            // la désignation se fait à l'étape 2. **Zéro occupant.**
            throw new EffectNotCompilable(
                EffectCompilationRefusal::TargetingEffect,
                ExecutableEffect::Ready->value . ':amount:' . (is_string($kind) ? $kind : 'none'),
            );
        }

        if ($amount['amount'] < 1) {
            throw new EffectNotCompilable(
                EffectCompilationRefusal::TargetingEffect,
                ExecutableEffect::Ready->value . ':amount:quantity',
            );
        }

        return $amount['amount'] === 1 ? null : $amount['amount'];
    }

    /**
     * <a id="another"></a>
     * **355.9.b — l'objet que « *another* » met dehors**, ou `null` quand la clause n'exclut rien.
     *
     * Les deux formes du corpus et ce qui les sépare sont dans {@see TargetExclusion}
     * `#deux-formes-un-champ`. Ce qui vit ici est le NOM du refus, et la table des **liaisons** —
     * `Defiant Dance` dit « *and **another** unit* » d'un objet désigné au rang précédent, et son
     * rang n'est connu qu'ici (la stance de `delayedInto()` et de `targetMightBound()`).
     *
     * **Une liaison MORTE est refusée et jamais ignorée** : une exclusion qui n'écarterait personne
     * offrirait la même unité deux fois, c'est-à-dire PLUS que la carte — le sens non sûr que ce
     * compilateur refuse partout.
     *
     * @param array<string, mixed> $target
     * @param array<string, int>   $bindings
     *
     * @throws EffectNotCompilable
     */
    private function targetExclusion(array $target, string $effectId, array $bindings): ?TargetExclusion
    {
        $excludes = $target['filter']['excludes'] ?? null;

        if (!is_array($excludes)) {
            return null;
        }

        $role = is_string($excludes['role'] ?? null) ? $excludes['role'] : 'malformed';

        if ($role === self::SELF_ROLE) {
            return TargetExclusion::source();
        }

        // 383.4.a (task-187) — « *ANOTHER unit* » que l'objet du fait (`TargetExclusion` `#lobjet-du-fait`).
        if ($role === self::EVENT_PARAM_ROLE && in_array($excludes['eventParam'] ?? null, self::EVENT_OBJECT_PARAMS, true)) {
            return TargetExclusion::eventObject();
        }

        $binding = $this->referencedBinding($excludes, 'target_binding');
        $rank = $binding === null ? null : ($bindings[$binding] ?? null);

        if ($rank === null) {
            throw new EffectNotCompilable(
                EffectCompilationRefusal::TargetingEffect,
                $effectId . ':filter:excludes:' . ($binding === null ? $role : 'unbound'),
            );
        }

        return TargetExclusion::ofStep($rank);
    }

    /**
     * <a id="au-meme-lieu"></a>
     * **355.11 — les objets désignés doivent-ils être au MÊME lieu ?**
     *
     * Lu **après** `targetTypes()`, comme `targetIsHere()` et `targetState()` : ce prédicat a déjà
     * été admis là-bas ou la carte est refusée. Il n'est consulté que sur une clause à `maximum`,
     * parce qu'un groupe d'un seul objet n'a rien à contraindre — c'est l'invariant que
     * {@see TargetRequirement} `#le-quatorzieme` vérifie de son côté.
     *
     * @param array<string, mixed> $target
     */
    private function targetGroupsByLocation(array $target): bool
    {
        $filter = is_array($target['filter'] ?? null) ? $target['filter'] : [];
        $conditions = is_array($filter['namedConditions'] ?? null) ? $filter['namedConditions'] : [];

        return in_array(self::TARGET_SAME_LOCATION, $conditions, true);
    }

    /**
     * **355.11 / 740 — les objets désignés doivent-ils avoir le MÊME contrôleur ?** (task-181,
     * `TargetRequirement` `#le-meme-controleur-du-groupe`). Le jumeau de `targetGroupsByLocation()`.
     *
     * @param array<string, mixed> $target
     */
    private function targetGroupsByController(array $target): bool
    {
        $filter = is_array($target['filter'] ?? null) ? $target['filter'] : [];
        $conditions = is_array($filter['namedConditions'] ?? null) ? $filter['namedConditions'] : [];

        return in_array(self::TARGET_SAME_CONTROLLER, $conditions, true);
    }

    /**
     * <a id="la-borne-de-might"></a>
     * **355.9.b — la Might COURANTE qu'une clause exige de sa cible**, ou un refus qui nomme la
     * forme.
     *
     * Le jumeau de `targetCostBound()` (`#le-plafond-de-cout`) sur l'autre moitié du champ
     * `statComparisons`, et l'écart entre les deux est celui de la 711 : un coût est **imprimé**,
     * donc lisible sur une carte au Trash et immuable ; une Might est **courante**, donc relue à la
     * résolution ({@see \App\Plugin\Riftbound\Game\Play\MightBound} `#le-jumeau-de-costbound`).
     *
     * La grammaire elle-même vit dans {@see MightBoundShape}, partagée avec la population d'une
     * restriction et avec un compte dérivé : ce qui reste ici est le NOM du refus.
     *
     * @param array<string, mixed> $target
     * @param array<string, int>   $bindings
     *
     * @throws EffectNotCompilable
     */
    private function targetMightBound(array $target, string $effectId, array $bindings): ?MightBound
    {
        $filter = is_array($target['filter'] ?? null) ? $target['filter'] : [];

        // <a id="une-cible-mighty"></a>
        // 708 / 710 (task-185) — « *kill a friendly [Mighty] unit* » (`Sacrifice`) : « *Mighty* » EST
        // une borne de Might (« *as long as its Might is 5 or greater* »), lue sur la Might COURANTE
        // d'un objet du Board comme toute autre ({@see MightBound::mighty()}). Une seconde borne écrite
        // en chiffres sur le même filtre décrirait un « et » que le corpus n'écrit pas : refusée.
        if (in_array(MightBoundShape::MIGHTY, is_array($filter['namedConditions'] ?? null) ? $filter['namedConditions'] : [], true)) {
            if (($filter['statComparisons'] ?? []) !== []) {
                throw new EffectNotCompilable(
                    EffectCompilationRefusal::TargetingEffect,
                    $effectId . ':filter:namedConditions:' . MightBoundShape::MIGHTY . ':statComparisons',
                );
            }

            return MightBound::mighty();
        }

        try {
            return MightBoundShape::read($filter, $bindings);
        } catch (UnreadableMightBound $refusal) {
            throw new EffectNotCompilable(
                EffectCompilationRefusal::TargetingEffect,
                $effectId . ':filter:' . $refusal->detail,
            );
        }
    }

    /**
     * <a id="le-plafond-de-cout"></a>
     * **355.9 — le plafond de coût IMPRIMÉ qu'une clause pose sur la carte qu'elle fait jouer.**
     *
     * ```
     * 355.9.  A valid choice for a target is any Game Object or player that fulfills all
     *         restrictions on the target.
     * ```
     *
     * **Il n'est lu QUE pour une cible en zone hors Board**, c'est-à-dire pour un `play` de la
     * 419.3, et c'est une borne mesurée plutôt qu'une timidité : les six autres critères d'une
     * cible interrogent un objet du **Board**, dont le « coût » n'est plus une question — il a été
     * payé. Les seules clauses du corpus qui plafonnent un coût sont celles qui choisissent une
     * carte à jouer (`Spectral Matron`, `Glasc Mixologist`, et les deux sorts que le ⚖️ n°1 laisse
     * dehors), donc l'ouvrir à tous les effets ferait entrer des cartes qu'aucune règle de cette
     * tranche n'a instruites.
     *
     * **Une seule forme est lue** : `stat ≤ constante`, sur l'un des deux coûts imprimés
     * (`#comparable-stats`), à propos de l'objet filtré lui-même. Tout le reste est refusé **par son
     * nom** — un `less_than` contre le score du contrôleur (`Kai'Sa`) demande une lecture du
     * plateau, pas du corpus.
     *
     * @param array<string, mixed> $target
     * @param array<string, int>   $bindings
     *
     * @throws EffectNotCompilable
     */
    private function targetCostBound(array $target, string $effectId, array $bindings = []): ?TargetCostBound
    {
        $comparisons = is_array($target['filter']['statComparisons'] ?? null)
            ? $target['filter']['statComparisons']
            : [];

        $bounds = [];
        $floors = [];
        $belowPoints = false;

        foreach ($comparisons as $comparison) {
            if (is_array($comparison) && $this->comparesEnergyToControllerPoints($comparison)) {
                // `TargetCostBound` `#sous-les-points` (task-161, `Kai'Sa`).
                $belowPoints = true;

                continue;
            }

            if (!is_array($comparison)) {
                throw new EffectNotCompilable(
                    EffectCompilationRefusal::TargetingEffect,
                    $effectId . ':filter:statComparisons:malformed',
                );
            }

            $left = is_array($comparison['left'] ?? null) ? $comparison['left'] : [];
            $right = is_array($comparison['right'] ?? null) ? $comparison['right'] : [];
            $stat = is_string($left['stat'] ?? null) ? $left['stat'] : 'malformed';
            // 206 (task-181) — « *[4] or more* » : le plancher, l'autre sens (`TargetCostBound` `#un-plancher`).
            $operator = $comparison['operator'] ?? null;

            // <a id="plafond-de-lobjet-du-cout"></a>
            // 206 / 355.16 (task-183) — « *costs no more Energy and no more Power than THE KILLED UNIT* »
            // (`Heedless Resurrection`) : un plafond lu sur l'objet que le COÛT additionnel désigne. La
            // cible se choisit à l'étape 2 et le Kill se paie à l'étape 4 (357.2) : il faudrait borner la
            // cible par les unités amies tuables, puis le Kill par la cible choisie (355.16). Refusé par
            // ce nom, qui dit ce travail.
            // 206 / 355.16 (task-191) — l'objet du coût a un rang (`StepBinding` `#le-rang-du-cout`) : la
            // borne est portée par la clause (`TargetRequirement` `#au-plus-le-cout-du-designe`).
            if ($this->comparesToThePaidObject($comparison, $bindings)) {
                continue;
            }

            if (($right['kind'] ?? null) === 'stat_ref' && in_array($stat, self::COMPARABLE_STATS, true)
                && ($right['of']['reference']['role'] ?? null) === self::TARGET_BINDING_ROLE
            ) {
                throw new EffectNotCompilable(
                    EffectCompilationRefusal::TargetingEffect,
                    $effectId . ':filter:statComparisons:' . $stat . ':than_the_designated',
                );
            }

            if (!in_array($operator, ['less_than_or_equal', 'greater_than_or_equal'], true)
                || ($left['kind'] ?? null) !== 'stat_ref'
                || ($left['aggregation'] ?? null) !== null
                || ($left['of']['reference']['role'] ?? null) !== 'filtered_object'
                || !in_array($stat, self::COMPARABLE_STATS, true)
                || ($right['kind'] ?? null) !== 'constant'
                || !is_int($right['amount'] ?? null)
            ) {
                throw new EffectNotCompilable(
                    EffectCompilationRefusal::TargetingEffect,
                    $effectId . ':filter:statComparisons:' . $stat,
                );
            }

            if ($operator === 'greater_than_or_equal') {
                $floors[$stat] = $right['amount'];

                continue;
            }

            $bounds[$stat] = $right['amount'];
        }

        return $bounds === [] && $floors === [] && !$belowPoints
            ? null
            : new TargetCostBound(
                $bounds['energy_cost'] ?? null,
                $bounds['power_cost'] ?? null,
                $belowPoints,
                $floors['energy_cost'] ?? null,
                $floors['power_cost'] ?? null,
            );
    }

    /**
     * `TargetRequirement` `#au-plus-le-cout-du-designe` — une comparaison « *no more … than* » du coût
     * imprimé de l'objet filtré à celui de l'objet que le COÛT désigne ?
     *
     * @param array<mixed>       $comparison
     * @param array<string, int> $bindings
     */
    private function comparesToThePaidObject(array $comparison, array $bindings): bool
    {
        $right = is_array($comparison['right'] ?? null) ? $comparison['right'] : [];
        $left = is_array($comparison['left'] ?? null) ? $comparison['left'] : [];
        $binding = $right['of']['reference']['targetBindingId'] ?? null;

        $stat = $left['stat'] ?? null;

        return ($comparison['operator'] ?? null) === 'less_than_or_equal'
            && ($left['kind'] ?? null) === 'stat_ref' && ($right['kind'] ?? null) === 'stat_ref'
            && in_array($stat, self::COMPARABLE_STATS, true)
            && $stat === ($right['stat'] ?? null)
            && ($left['of']['reference']['role'] ?? null) === 'filtered_object'
            && ($right['of']['reference']['role'] ?? null) === self::TARGET_BINDING_ROLE
            && is_string($binding) && ($bindings[$binding] ?? null) === StepBinding::PAID_COST;
    }

    /**
     * `TargetRequirement` `#au-plus-le-cout-du-designe` — la clause compare-t-elle LES DEUX coûts
     * imprimés à ceux de l'objet du coût (206 : « *no more Energy and no more Power* ») ?
     *
     * @param array<string, mixed> $target
     * @param array<string, int>   $bindings
     */
    private function boundedByThePaidObject(array $target, array $bindings): bool
    {
        $stats = [];

        foreach (is_array($target['filter']['statComparisons'] ?? null) ? $target['filter']['statComparisons'] : [] as $comparison) {
            if (is_array($comparison) && $this->comparesToThePaidObject($comparison, $bindings)) {
                $stats[] = $comparison['left']['stat'];
            }
        }

        sort($stats);

        return $stats === ['energy_cost', 'power_cost'];
    }

    /**
     * `#le-plafond-dun-objet-du-board` — la clause ne compare-t-elle QUE des coûts imprimés ?
     *
     * @param array<string, mixed> $target
     */
    private function comparesOnlyPrintedCosts(array $target): bool
    {
        $comparisons = is_array($target['filter']['statComparisons'] ?? null) ? $target['filter']['statComparisons'] : [];

        foreach ($comparisons as $comparison) {
            if (!is_array($comparison) || !in_array($comparison['left']['stat'] ?? null, self::COMPARABLE_STATS, true)) {
                return false;
            }
        }

        return $comparisons !== [];
    }

    /**
     * « *with Energy cost LESS THAN YOUR POINTS* » (206, 194) — la seule comparaison DÉRIVÉE qu'un
     * plafond de coût sache lire (`TargetCostBound` `#sous-les-points`).
     *
     * @param array<string, mixed> $comparison
     */
    private function comparesEnergyToControllerPoints(array $comparison): bool
    {
        $left = is_array($comparison['left'] ?? null) ? $comparison['left'] : [];
        $right = is_array($comparison['right'] ?? null) ? $comparison['right'] : [];

        return ($comparison['operator'] ?? null) === 'less_than'
            && ($left['kind'] ?? null) === 'stat_ref' && ($left['stat'] ?? null) === 'energy_cost'
            && ($left['aggregation'] ?? null) === null
            && ($left['of']['reference']['role'] ?? null) === 'filtered_object'
            && ($right['kind'] ?? null) === 'stat_ref' && ($right['stat'] ?? null) === 'points'
            && ($right['aggregation'] ?? null) === null
            && ($right['of']['reference']['role'] ?? null) === self::CONTROLLER_ROLE;
    }

    /**
     * <a id="ici-nomme"></a>
     * **359.3.f.1 — « *here* » passe, les seize autres prédicats sont refusés PAR LEUR NOM.**
     *
     * Avant cette tranche le refus disait `filter:namedConditions` et rien de plus : dix-sept
     * travaux différents sous une seule ligne, et aucun moyen de savoir lequel rouvrirait quelle
     * carte. Il dit désormais `filter:namedConditions:is_exhausted`, `…:is_stunned`,
     * `…:is_buffed` — c'est le mouvement que la task-29 a fait pour `unsupported_ability:
     * activated` et la task-35 pour `conditional`, appliqué au dernier refus opaque du ciblage.
     *
     * **Une liste VIDE n'est pas un refus** : le filtre par défaut de la grammaire écrit
     * `namedConditions: []` sur tous les nœuds de cible, donc le tester par « non vide » comme les
     * autres champs aurait été exact — c'est ce que fait la boucle appelante pour eux, et c'est
     * pourquoi cette méthode reçoit la liste plutôt que le champ.
     *
     * @param array<mixed> $conditions
     *
     * @throws EffectNotCompilable
     */
    private function assertOnlyHere(array $conditions, string $effectId): void
    {
        foreach ($conditions as $condition) {
            if ($condition === self::TARGET_HERE || $condition === self::TARGET_SAME_LOCATION
                || $condition === self::DIFFERENT_LOCATION
                || $condition === self::TARGET_SAME_CONTROLLER
                || $condition === self::TARGET_IN_COMBAT || $condition === self::TARGET_EQUIPPED
            ) {
                continue;
            }

            // 423.1.a / 414.1 — un ÉTAT binaire du plateau se lit désormais (`TargetState`
            // `#un-etat-nest-pas-une-caracteristique`). Tout le reste garde son refus **par son
            // nom**, ce qui laisse `is_buffed`, `is_token` et les autres comptés un par un.
            if (is_string($condition) && TargetState::tryFrom($condition) !== null) {
                continue;
            }

            throw new EffectNotCompilable(
                EffectCompilationRefusal::TargetingEffect,
                $effectId . ':filter:namedConditions:' . (is_string($condition) ? $condition : 'malformed'),
            );
        }
    }

    /**
     * <a id="letat-dune-cible"></a>
     * **423.1.a / 414.1** — l'état binaire que la clause demande, ou `null` quand elle n'en demande
     * aucun ({@see TargetRequirement} `#le-sixieme`).
     *
     * Lue **après** `targetTypes()`, exactement comme `targetIsHere()` et pour la même raison : ce
     * qui arrive ici a déjà vu tout autre prédicat refusé, donc une seconde vérification serait la
     * deuxième lecture d'une même liste que ce compilateur refuse partout.
     *
     * **Un seul état par clause**, et ce n'est pas une borne choisie : deux états sur un même
     * filtre demanderaient de dire si le « et » est une conjonction ou une alternative, ce que le
     * corpus n'écrit nulle part — le second est donc refusé par son nom, comme un prédicat inconnu.
     *
     * @param array<string, mixed> $target
     *
     * @throws EffectNotCompilable
     */
    private function targetState(array $target, string $effectId): ?TargetState
    {
        $filter = is_array($target['filter'] ?? null) ? $target['filter'] : [];
        $conditions = is_array($filter['namedConditions'] ?? null) ? $filter['namedConditions'] : [];

        $state = null;
        foreach ($conditions as $condition) {
            $candidate = is_string($condition) ? TargetState::tryFrom($condition) : null;

            if ($candidate === null) {
                continue;
            }

            if ($state !== null) {
                throw new EffectNotCompilable(
                    EffectCompilationRefusal::TargetingEffect,
                    $effectId . ':filter:namedConditions:' . $condition,
                );
            }

            $state = $candidate;
        }

        return $state;
    }

    /**
     * 359.3.f.1 — la cible doit-elle être à la Location de la source ? ({@see TargetRequirement}
     * `#ici`)
     *
     * Lue **après** `targetTypes()`, qui a déjà refusé tout autre prédicat : ce qui arrive ici est
     * donc soit vide, soit exactement `here`. Aucune revérification, pour la raison que
     * `RiftboundTargetActions::instanceFor()` donne — deux lectures d'une même liste finissent par
     * ne plus dire la même chose.
     *
     * @param array<string, mixed> $target
     */
    private function targetIsHere(array $target): bool
    {
        $filter = is_array($target['filter'] ?? null) ? $target['filter'] : [];
        $conditions = is_array($filter['namedConditions'] ?? null) ? $filter['namedConditions'] : [];

        return in_array(self::TARGET_HERE, $conditions, true);
    }

    /**
     * <a id="qui-frappe"></a>
     * **417 / 359.3.f.1 — QUI inflige les dégâts**, quand ce n'est pas la source de la capacité.
     *
     * ```
     * 417.       Deal — Spells, Units, Abilities, and other game effects may Deal Damage to units.
     * 359.3.f.1. Some information used by abilities is referenced from the source of those
     *            abilities, or from one or more targets of a spell or ability… words like "here,"
     *            "my," or "its."
     * ```
     *
     * Le champ `source` d'un `deal_damage` est CONSOMMÉ ici, la même discipline que `resource` pour
     * un `channel` ou `toZone` pour un Move : tout autre effet continue de le refuser par son nom,
     * et c'est ce qui garde `kill.source` dehors.
     *
     * **Trois formes, et une seule est un refus** :
     *
     * | `source` | Ce que la carte écrit | Ce que ça rend |
     * |---|---|---|
     * | absent, ou `role: self` | « *Deal damage equal to **my** Might* » | `null` — la source de la capacité, le défaut de la règle |
     * | `role: target_binding` vers un OBJET | « ***They** deal damage equal to their Mights* » | le rang qui l'a désigné ({@see DamageSource}) |
     * | tout le reste | — | refusé par le nom du rôle |
     *
     * **Une liaison vers un JOUEUR est refusée** et non ignorée : la 417 fait infliger les dégâts
     * par un objet du jeu, un joueur n'a pas de Might (710), et `actingSeatStep()` fait le contrôle
     * symétrique dans l'autre sens pour la 411.1.
     *
     * **Un montant IMPRIMÉ sous un frappeur désigné est refusé lui aussi**, et il faut lire pourquoi
     * plutôt que de le croire arbitraire : la source ne décide alors plus RIEN que ce moteur
     * observe — elle ne nommerait que l'émetteur d'un événement de dégâts, qu'aucune des 1 180
     * cartes n'écoute ({@see DamageSource} `#ce-quelle-ne-decide-pas`). La laisser passer
     * l'effacerait en silence ; la refuser nomme le travail. **Zéro occupant au corpus** : les 17
     * nœuds à `source` écrivent tous un `stat_ref`.
     *
     * @param array<string, mixed> $node
     * @param array<string, int>   $bindings
     * @param list<EffectStep>     $steps
     *
     * @throws EffectNotCompilable
     */
    private function damageSourceStep(array $node, array $bindings, array $steps, string $effectId): ?DamageSource
    {
        $source = $node['source'] ?? null;

        if ($source === null) {
            return null;
        }

        $role = is_array($source) && is_string($source['role'] ?? null) ? $source['role'] : 'malformed';

        if ($role === self::SELF_ROLE) {
            // 359.3.f.1 — « *We deal damage equal to our Mights* » (`Carnivorous Snapvine`) : celui
            // qui frappe EST la source de la capacité, donc rien à lier.
            return null;
        }

        $binding = $this->referencedBinding($source, 'target_binding');

        if ($binding === null) {
            throw new EffectNotCompilable(
                EffectCompilationRefusal::UnsupportedField,
                $effectId . '.source:' . $role,
            );
        }

        $rank = $bindings[$binding] ?? null;

        if ($rank === null) {
            // La liaison ne désigne aucun pas ANTÉRIEUR : `push()` ne retient un `bindingId` qu'une
            // fois son pas poussé (`#liaisons`), donc une liaison inconnue est une référence en
            // avant, qui ne pointe sur rien à l'exécution.
            throw new EffectNotCompilable(
                EffectCompilationRefusal::UnsupportedField,
                $effectId . '.source:unbound',
            );
        }

        if ($steps[$rank]->requirement?->isPlayer() ?? false) {
            throw new EffectNotCompilable(
                EffectCompilationRefusal::UnsupportedField,
                $effectId . '.source:player',
            );
        }

        return new DamageSource($rank, $binding);
    }

    /**
     * <a id="qui-accomplit-laction"></a>
     * **411.1** — le rang du pas qui a DÉSIGNÉ le joueur accomplissant cette action, ou `null`.
     *
     * ```
     * 411.1. Some Game Actions are performed by a player … The player that performs the Game Action
     *        is responsible for it.
     * ```
     *
     * La forme lue est `source: {role: target_binding, targetBindingId: X}` où X est la liaison
     * d'une **désignation de joueur** (355.9.a). Les deux conditions comptent autant l'une que
     * l'autre : une liaison qui désigne un OBJET n'est pas un acteur (« *deal damage equal to its
     * Might* » écrit la même forme), et une liaison morte n'en est pas un non plus.
     *
     * **Ce qui voyage est le RANG et jamais le siège** : le joueur est un choix de partie que la
     * 355.15 fige dans l'item, donc le pas ne peut porter que l'adresse de la question — la stance
     * exacte de `boundToStep()`.
     *
     * **Un effet que ce moteur ne sait pas faire accomplir par un autre est refusé PAR SON NOM**
     * ({@see ExecutableEffect} `#par-un-autre-siege`) : laisser passer ferait accomplir l'action
     * par le contrôleur, c'est-à-dire par quelqu'un que la carte ne nomme pas.
     *
     * @param array<string, mixed> $node
     * @param array<string, int>   $bindings
     * @param list<EffectStep>     $steps
     *
     * @throws EffectNotCompilable
     */
    private function actingSeatStep(
        array $node,
        array $bindings,
        array $steps,
        string $effectId,
        ExecutableEffect $effect,
    ): ?int {
        $binding = $this->referencedBinding($node['source'] ?? null, 'target_binding');

        if ($binding === null) {
            return null;
        }

        $rank = $bindings[$binding] ?? null;

        if ($rank === null || !($steps[$rank]->requirement?->isPlayer() ?? false)) {
            return null;
        }

        if (!$effect->performedByChosenSeat()) {
            throw new EffectNotCompilable(
                EffectCompilationRefusal::UnsupportedField,
                $effectId . '.source:player',
            );
        }

        return $rank;
    }

    /**
     * <a id="un-joueur-est-une-cible"></a>
     * **355.9.a** — cette clause désigne-t-elle un JOUEUR, et lequel ?
     *
     * ```
     * 355.9.a. A target is a valid choice if it meets all of the following requirements … It is a
     *          permanent or rune on the board, a spell or ability on the chain, A PLAYER or zone…
     * ```
     *
     * Le CardAst le dit en propre depuis le schéma 2.160 ({@see TargetPlayerRole} `#deux-valeurs`),
     * et c'était nécessaire : « *a player* » et « *an opponent* » laissent tous deux un filtre vide,
     * donc les deviner depuis l'absence de type aurait rendu « n'importe quel joueur » là où dix
     * impressions sur douze disent « un adversaire » — c'est-à-dire PLUS que la carte.
     *
     * **Tout le reste est refusé par son nom** : un joueur n'a ni classification, ni zone, ni
     * ensemble (355.10.d — « *each player* » est un rôle fixe qui ne désigne personne), donc un
     * nœud qui en porterait un ne décrirait aucune population. Les refus gardent le préfixe
     * `player:` pour qu'une ligne de couverture dise laquelle des deux familles a bloqué.
     *
     * @param array<string, mixed> $target
     *
     * @throws EffectNotCompilable
     */
    private function targetPlayerRole(
        array $target,
        string $effectId,
        bool $each,
        bool $onChain,
        ?TargetZone $zone,
    ): ?TargetPlayerRole {
        $role = $target['playerRole'] ?? null;

        if ($role === null) {
            return null;
        }

        $named = TargetPlayerRole::tryFrom(is_string($role) ? $role : 'malformed');

        if ($named === null || $each || $onChain || $zone !== null) {
            throw new EffectNotCompilable(
                EffectCompilationRefusal::TargetingEffect,
                $effectId . ':player:' . (is_string($role) ? $role : 'malformed'),
            );
        }

        $filter = is_array($target['filter'] ?? null) ? $target['filter'] : [];

        foreach ($filter as $field => $value) {
            if (($value ?? []) !== []) {
                throw new EffectNotCompilable(
                    EffectCompilationRefusal::TargetingEffect,
                    $effectId . ':player:filter:' . (is_string($field) ? $field : 'malformed'),
                );
            }
        }

        if (($target['zone'] ?? null) !== null || ($target['fromAmong'] ?? null) !== null) {
            throw new EffectNotCompilable(
                EffectCompilationRefusal::TargetingEffect,
                $effectId . ':player:zone',
            );
        }

        return $named;
    }

    /**
     * 355.9.a.1 — les classifications que la clause accepte. Le filtre ne doit rien porter d'autre.
     *
     * @param array<string, mixed> $target
     *
     * @return list<string> non vide, SAUF pour la main révélée de la 424.3.a, où la zone est déjà
     *                       la population ({@see TargetRequirement} `#une-main-est-une-population`)
     *
     * @throws EffectNotCompilable
     */
    private function targetTypes(
        array $target,
        string $effectId,
        bool $allowCostBound = false,
        bool $allowAnyCard = false,
        bool $readsTheChain = false,
    ): array {
        $filter = is_array($target['filter'] ?? null) ? $target['filter'] : [];

        foreach ($filter as $field => $value) {
            // 355.9.a.2 / 383.4.b.3 (task-165) — sur la Chain, `requirement()` lit ces deux champs
            // (`TargetRequirement` `#un-sort-ou-une-capacite`, `#ce-que-litem-a-choisi`).
            if ($readsTheChain && in_array($field, ['includesAbilities', 'targetsFilter', 'lacksTargetsFilter'], true)) {
                continue;
            }

            // 355.9 — `targetCostBound()` lit ce champ pour une cible en zone hors Board, et lui
            // seul (`#le-plafond-de-cout`). La même discipline que `namedConditions` juste en
            // dessous : ce qui est CONSOMMÉ ailleurs n'est pas refusé ici.
            if ($field === 'statComparisons' && $allowCostBound) {
                continue;
            }

            if ($field === 'namedConditions') {
                // 359.3.f.1 — un seul prédicat est lisible sans corpus ni compteur, et le refus des
                // autres **les nomme** au lieu de dire « namedConditions » (`#ici-nomme`).
                $this->assertOnlyHere(is_array($value) ? $value : [], $effectId);

                continue;
            }

            // 355.9.b — `targetExclusion()` lit ce champ (`#another`), la discipline exacte de
            // `statComparisons` et de `namedConditions` : ce qui est CONSOMMÉ ailleurs n'est pas
            // refusé ici.
            if ($field === 'excludes') {
                continue;
            }

            // 355.9 (CardAst 2.163) — « *a NON-UNIT card* » : `requirement()` le porte sur la
            // contrainte (`TargetRequirement` `#le-type-exclu`), seulement dans une ZONE — la seule
            // forme du corpus (`Sabotage`). Sur le Board, une absence de type resterait un trou.
            if ($field === 'lacksCardTypeIds' && $allowAnyCard) {
                continue;
            }

            // 133.8.a / 127.1 (task-160) — `targetTags()` et `targetOwnedByChooser()` lisent ces deux
            // champs : ce qui est CONSOMMÉ ailleurs n'est pas refusé ici.
            if ($field === 'tags' || $field === 'ownedBy') {
                continue;
            }

            // 740.1 (task-164) — `targetControllerOfStep()` lit ce champ (`TargetRequirement`
            // `#le-meme-controleur`).
            if ($field === 'controllerRef') {
                continue;
            }

            if (!in_array($field, ['cardTypeIds', 'controller'], true) && ($value ?? []) !== []) {
                throw new EffectNotCompilable(
                    EffectCompilationRefusal::TargetingEffect,
                    $effectId . ':filter:' . (is_string($field) ? $field : 'malformed'),
                );
            }
        }

        $types = array_values(array_map(strval(...), is_array($filter['cardTypeIds'] ?? null) ? $filter['cardTypeIds'] : []));

        if ($types === [] && !$allowAnyCard) {
            // Sans type, la clause ne dit pas *quoi* viser — `Frigid Touch` le dirait par un
            // `reference`, déjà refusé plus haut, donc ce qui reste ici est un trou de grammaire.
            throw new EffectNotCompilable(EffectCompilationRefusal::TargetingEffect, $effectId . ':filter:no_type');
        }

        return $types;
    }

    /**
     * 355.9.b — « enemy unit », « unit you control », ou rien.
     *
     * @param array<string, mixed> $target
     *
     * @throws EffectNotCompilable
     */
    private function targetController(array $target, string $effectId): ?TargetController
    {
        $filter = is_array($target['filter'] ?? null) ? $target['filter'] : [];
        $controller = $filter['controller'] ?? null;

        if ($controller === null) {
            return null;
        }

        return TargetController::tryFrom(is_string($controller) ? $controller : 'malformed')
            ?? throw new EffectNotCompilable(
                EffectCompilationRefusal::TargetingEffect,
                $effectId . ':controller:' . (is_string($controller) ? $controller : 'malformed'),
            );
    }

    /**
     * 355.10.b — « at a battlefield » restreint la cible sans être une cible.
     *
     * Une zone absente veut dire « sur le Board » (355.9.a.1) et non « n'importe où » : c'est la
     * règle qui borne la recherche, pas une tolérance.
     *
     * @param array<string, mixed> $target
     *
     * @throws EffectNotCompilable
     */
    /**
     * <a id="tous-les-lieux"></a>
     * **355.10.d — cette zone couvre-t-elle TOUS les Battlefields, ou UN seul ?** (schéma CardAst
     * 2.162, `#each-sans-zone`).
     *
     * ```
     * 355.10.b. e.g., "Kill all units at a battlefield" TARGETS a battlefield, but not any units.
     * 355.10.d. e.g., "Kill all units at battlefields" doesn't target anything.
     * ```
     *
     * La clef est **absente** sur la forme singulière, donc son absence est la réponse « un seul » —
     * la stance d'un `window` ou d'un `replacesPrevious` : un artefact qui ne dit rien décrit le cas
     * fréquent. Ce qui l'a rendue lisible est la GRAMMAIRE et non ce compilateur
     * ({@see \App\Plugin\Riftbound\Ast\Grammar\TargetPhraseParser}) : les deux tournures se
     * lexent différemment depuis toujours et s'écrivaient pareil.
     *
     * @param array<string, mixed> $target
     */
    private function coversEveryLocation(array $target): bool
    {
        $zone = $target['zone'] ?? null;

        return is_array($zone) && ($zone['allLocations'] ?? null) === true;
    }

    /**
     * **355.10.b — ce pas doit-il faire NOMMER le Battlefield où sa population se trouve ?**
     * (`#tous-les-lieux`).
     *
     * `true` pour un `each` borné à **un** Battlefield, et `false` partout ailleurs — une cible
     * unique « *at a battlefield* » est un **where** qui restreint la candidate (355.9) et ne
     * choisit aucune case, un `each` « *at battlefields* » les balaie toutes.
     *
     * @param array<string, mixed> $node
     */
    private function eachAsksALocation(array $node, string $field): bool
    {
        $target = $node[$field] ?? null;

        if (!is_array($target) || ($target['determiner'] ?? null) !== self::EACH_DETERMINER) {
            return false;
        }

        $zone = $target['zone'] ?? null;

        // 359.3.f.1 (task-157) — « *buff all other friendly units THERE* » (`Peak Guardian`) : le
        // lieu est celui de la SOURCE (`is_at_my_battlefield`), déjà borné, donc rien à nommer.
        return is_array($zone)
            && ($zone['zoneId'] ?? null) === self::BATTLEFIELD_ZONE
            && ($zone['owner'] ?? null) === null
            && ($zone['location'] ?? null) === null
            && ($zone['allLocations'] ?? null) !== true
            && !$this->targetIsHere($target);
    }

    /**
     * <a id="la-zone-comme-perimetre"></a>
     * **198 / 355.10.b — la ZONE qui borne une population, et les cinq formes qu'elle prend**
     * (task-157).
     *
     * ```
     * 198.1.    Locations include the Battlefields and the Bases.
     * 198.2.    A permanent's Location is a characteristic of that permanent that may be referenced
     *           by Game Effects.
     * 199.1.    A Battlefield is both a location and also a Game Object at that location.
     * 355.10.b. … "Kill a unit at a battlefield" targets a unit, but not a battlefield, because the
     *           units are targets and "at a battlefield" is a restriction.
     * ```
     *
     * Une zone absente veut dire « sur le Board » (355.9.a.1) et non « n'importe où ». Posée, elle
     * restreint la population sans être une cible, et l'artefact en écrit cinq formes :
     *
     * | `zone` | La carte | Le champ |
     * |---|---|---|
     * | `battlefield`, rien d'autre | « *a unit at a battlefield* » | `atBattlefield` |
     * | `battlefield`, `location.reference` → une liaison antérieure | « *units THERE* » (`Siphon Power`), « *at the same battlefield* » (`Facebreaker`) | `atLocationOfStep` (199.1 pour un Battlefield désigné) |
     * | `battlefield`, `location.reference.role: event_param` (`to_location`, `from_location`) | « *at a battlefield I moved to or from* » (`Akali, Deadly Weapon`) | `atEventLocations` |
     * | `base`, `owner: controller` | « *a friendly unit in your base* » (`Showstopper`) | `atBase`, `baseOwner: friendly` |
     * | `base`, sans propriétaire | « *an enemy unit in a base* » (`Yone, Blademaster`) | `atBase` |
     *
     * Toute autre forme garde son refus nommé (`{effet}:zone:{zoneId}`) : un lieu que ce lecteur ne
     * sait pas lire, honoré quand même, offrirait une candidate qui n'est pas au bon endroit — PLUS
     * que la carte.
     *
     * @param array<string, mixed> $target
     * @param array<string, int>   $bindings 359.3.e.14 — les liaisons connues
     *
     * @return array{atBattlefield: bool, atLocationOfStep: int|null, atBase: bool, baseOwner: TargetController|null, atEventLocations: bool}|null
     *
     * @throws EffectNotCompilable
     */
    private function targetLocationBound(array $target, string $effectId, array $bindings): ?array
    {
        $zone = $target['zone'] ?? null;

        if ($zone === null) {
            return null;
        }

        $zoneId = is_array($zone) && is_string($zone['zoneId'] ?? null) ? $zone['zoneId'] : 'malformed';
        $refusal = new EffectNotCompilable(EffectCompilationRefusal::TargetingEffect, $effectId . ':zone:' . $zoneId);
        $bound = ['atBattlefield' => false, 'atLocationOfStep' => null, 'atBase' => false, 'baseOwner' => null, 'atEventLocations' => false];
        $location = is_array($zone) ? ($zone['location'] ?? null) : null;

        if ($zoneId === 'base') {
            $owner = is_array($zone) ? ($zone['owner'] ?? null) : null;

            if ($location !== null || ($owner !== null && ($owner['role'] ?? null) !== 'controller')) {
                throw $refusal;
            }

            return ['atBase' => true, 'baseOwner' => $owner === null ? null : TargetController::Friendly] + $bound;
        }

        if ($zoneId !== self::BATTLEFIELD_ZONE || ($zone['owner'] ?? null) !== null) {
            throw $refusal;
        }

        $bound['atBattlefield'] = true;

        // 355.10.b (task-164) — « *a friendly unit at A battlefield … for each enemy unit THERE* »
        // (`Against the Odds`) : la grammaire lie « *a battlefield* » pour que « *there* » le cite,
        // mais ce Battlefield n'est pas une cible (355.10.b, c'est une restriction). Une liaison
        // posée sur un sélecteur « *a battlefield* » nu dit donc la même chose qu'un lieu absent.
        if ($location === null || self::isABareBattlefieldBinding($location)) {
            return $bound;
        }

        $reference = is_array($location) && is_array($location['reference'] ?? null) ? $location['reference'] : null;

        if ($reference === null || ($location['bindingId'] ?? null) !== null || ($location['filter'] ?? []) !== []) {
            throw $refusal;
        }

        $role = $reference['role'] ?? null;

        if ($role === self::EVENT_PARAM_ROLE) {
            $params = is_array($reference['eventParams'] ?? null) ? $reference['eventParams'] : [];
            sort($params);

            // 420.1 — « *to OR from* » : les deux Locations du Move, et elles seules.
            if ($params !== ['from_location', 'to_location']) {
                throw $refusal;
            }

            return ['atEventLocations' => true] + $bound;
        }

        $rank = in_array($role, [self::TARGET_BINDING_ROLE, 'location_of_binding'], true)
            ? ($bindings[(string) ($reference['targetBindingId'] ?? '')] ?? null)
            : null;

        if (!is_int($rank)) {
            throw $refusal;
        }

        return ['atLocationOfStep' => $rank] + $bound;
    }

    /**
     * `#la-zone-comme-perimetre` — une Location LIÉE (`bindingId`) qui ne dit rien de plus que « *a
     * battlefield* » : aucune référence, et un filtre dont le seul champ posé est la classification
     * `battlefield`. Toute autre forme reste au refus de l'appelant.
     */
    private static function isABareBattlefieldBinding(mixed $location): bool
    {
        if (!is_array($location) || !is_string($location['bindingId'] ?? null)
            || ($location['reference'] ?? null) !== null || ($location['zone'] ?? null) !== null
            || ($location['quantity'] ?? null) !== null || ($location['determiner'] ?? null) !== 'a'
        ) {
            return false;
        }

        $filter = is_array($location['filter'] ?? null) ? $location['filter'] : [];

        foreach ($filter as $field => $value) {
            if ($field === 'cardTypeIds' ? $value !== [self::BATTLEFIELD_ZONE] : ($value !== null && $value !== [])) {
                return false;
            }
        }

        return ($filter['cardTypeIds'] ?? null) === [self::BATTLEFIELD_ZONE];
    }

    /**
     * <a id="le-montant-lu-ou-imprime"></a>
     * **Le nombre de ce pas — imprimé, ou la RECETTE de celui qu'il faudra lire** (359.3.f.4).
     *
     * Les deux réponses sont exclusives et c'est le `kind` du nœud qui tranche : `constant` rend un
     * entier, `binary` et `stat_ref` une recette, tout le reste un refus qui nomme la forme. Ce qui
     * a changé avec la task-101 n'est pas ce que le compilateur ACCEPTE mais l'endroit où le nombre
     * se calcule — la règle dit « *checked on execution* », donc rien n'est chiffré ici.
     *
     * @param array<string, mixed> $node
     * @param DamageSource|null    $dealtBy 417 — l'objet DÉSIGNÉ qui frappe, sur lequel « *its* »
     *                                      se lit alors (`#qui-frappe`)
     * @param array<string, int>   $bindings 355.15 — pour le coût d'une carte défaussée (359.3.e.13)
     *
     * @return array{0: int|null, 1: \App\Plugin\Riftbound\Game\Effect\DerivedAmount|null}
     *
     * @throws EffectNotCompilable
     */
    private function amountOf(
        array $node,
        ExecutableEffect $effect,
        ?DamageSource $dealtBy = null,
        array $bindings = [],
        // 424 — `#le-lot-du-dernier-reveal`, `null` quand aucun pas n'a révélé de lot.
        ?int $revealedLot = null,
    ): array {
        $raw = $node['amount'] ?? null;
        $kind = is_array($raw) && is_string($raw['kind'] ?? null) ? $raw['kind'] : null;

        if ($kind === null || $kind === 'constant') {
            if ($dealtBy !== null) {
                // 417 — un frappeur DÉSIGNÉ sous un montant imprimé ne décide plus rien que ce
                // moteur observe (`#qui-frappe`) : le laisser passer l'effacerait en silence.
                throw new EffectNotCompilable(
                    EffectCompilationRefusal::UnsupportedField,
                    $effect->value . '.source:printed_amount',
                );
            }

            return [$this->amount($node, $effect), null];
        }

        if (!$effect->takesAmount()) {
            // Lu AVANT la forme : un effet qui ne prend aucun nombre n'a pas de montant à dériver,
            // et nommer la forme ici enverrait chercher le mauvais travail.
            throw new EffectNotCompilable(EffectCompilationRefusal::UnsupportedField, $effect->value . '.amount');
        }

        try {
            // 708 — une population de RÉSOLUTION peut lire une Might courante : elle se lit une
            // fois, hors de toute couche ({@see DerivedAmountShape} `#la-borne-de-la-476`).
            // 359.3.f.1 — et « *its* » se lit sur celui qui frappe, quand la carte en désigne un
            // ({@see DerivedAmountShape} `#deux-ecritures-un-referent`).
            // 359.3.e.13 — et le coût d'une carte DÉFAUSSÉE se lit sur le rang qui l'a prise
            // ({@see DerivedAmountShape} `#le-cout-de-la-defaussee`).
            return [null, DerivedAmountShape::read($raw, allowsMight: true, dealtBy: $dealtBy, bindings: $bindings, revealedLot: $revealedLot)];
        } catch (UnreadableDerivedAmount $refusal) {
            throw new EffectNotCompilable(EffectCompilationRefusal::UnsupportedNode, $refusal->detail);
        }
    }

    /**
     * Le nombre IMPRIMÉ, qui doit être une **constante**.
     *
     * Tout le reste est une dérivation, que {@see amountOf()} lit ou refuse par son nom — ce
     * lecteur-ci reste celui de la constante, et le `predict` de la 436.3.a l'appelle directement
     * parce que son X ne se dérive jamais.
     *
     * @param array<string, mixed> $node
     *
     * @throws EffectNotCompilable
     */
    private function amount(array $node, ExecutableEffect $effect): ?int
    {
        $amount = $node['amount'] ?? null;

        if ($amount === null) {
            if ($effect->needsAmount()) {
                throw new EffectNotCompilable(EffectCompilationRefusal::UnsupportedNode, $effect->value . '.amount:null');
            }

            return null;
        }

        if (!is_array($amount) || ($amount['kind'] ?? null) !== 'constant' || !is_int($amount['amount'] ?? null)) {
            throw new EffectNotCompilable(
                EffectCompilationRefusal::UnsupportedNode,
                is_array($amount) && is_string($amount['kind'] ?? null) ? $amount['kind'] : 'malformed',
            );
        }

        if (!$effect->takesAmount()) {
            throw new EffectNotCompilable(EffectCompilationRefusal::UnsupportedField, $effect->value . '.amount');
        }

        return $amount['amount'];
    }
}
