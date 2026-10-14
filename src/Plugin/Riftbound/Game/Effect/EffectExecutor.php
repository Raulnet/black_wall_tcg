<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Effect;

use App\Plugin\Riftbound\Game\Action\AddAbilities;
use App\Plugin\Riftbound\Game\Action\AddAbility;
use App\Plugin\Riftbound\Game\Action\Attach;
use App\Plugin\Riftbound\Game\Action\Banish;
use App\Plugin\Riftbound\Game\Action\Buff;
use App\Plugin\Riftbound\Game\Action\Burn;
use App\Plugin\Riftbound\Game\Action\Channel;
use App\Plugin\Riftbound\Game\Action\Counter;
use App\Plugin\Riftbound\Game\Action\CreateToken;
use App\Plugin\Riftbound\Game\Action\DepartureNote;
use App\Plugin\Riftbound\Game\Action\Discard;
use App\Plugin\Riftbound\Game\Action\Disempower;
use App\Plugin\Riftbound\Game\Action\Empower;
use App\Plugin\Riftbound\Game\Action\Exhaust;
use App\Plugin\Riftbound\Game\Action\Kill;
use App\Plugin\Riftbound\Game\Action\PlaceInZone;
use App\Plugin\Riftbound\Game\Action\Ready;
use App\Plugin\Riftbound\Game\Action\Recall;
use App\Plugin\Riftbound\Game\Action\Recycle;
use App\Plugin\Riftbound\Game\Action\Replace;
use App\Plugin\Riftbound\Game\Action\ReturnToHand;
use App\Plugin\Riftbound\Game\Action\RevealFromDeck;
use App\Plugin\Riftbound\Game\Action\StandardMove;
use App\Plugin\Riftbound\Game\Action\Stun;
use App\Plugin\Riftbound\Game\Action\TurnDraw;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Chain\ChainItem;
use App\Plugin\Riftbound\Game\Chain\ChainItemKind;
use App\Plugin\Riftbound\Game\Cleanup\UnitMight;
use App\Plugin\Riftbound\Game\Damage\BonusDamage;
use App\Plugin\Riftbound\Game\Damage\DamagePrevention;
use App\Plugin\Riftbound\Game\Delayed\DelayedAbility;
use App\Plugin\Riftbound\Game\Effect\Condition\BanishedWithTheSource;
use App\Plugin\Riftbound\Game\Effect\Condition\BoardPopulation;
use App\Plugin\Riftbound\Game\Effect\Condition\BoundObjectHasLethalDamage;
use App\Plugin\Riftbound\Game\Effect\Condition\SubjectNotedMightIs;
use App\Plugin\Riftbound\Game\Layers\ActiveEffect;
use App\Plugin\Riftbound\Game\Layers\AlternateCostKeyword;
use App\Plugin\Riftbound\Game\Layers\BecameType;
use App\Plugin\Riftbound\Game\Layers\ChosenInstruction;
use App\Plugin\Riftbound\Game\Layers\EffectDuration;
use App\Plugin\Riftbound\Game\Layers\EffectLayer;
use App\Plugin\Riftbound\Game\Layers\KeywordsResolver;
use App\Plugin\Riftbound\Game\Layers\MightReductionAmplification;
use App\Plugin\Riftbound\Game\Layers\MightReductionAmplifier;
use App\Plugin\Riftbound\Game\Layers\ModifierOperation;
use App\Plugin\Riftbound\Game\Layers\PrintedCharacteristics;
use App\Plugin\Riftbound\Game\Layers\ResourceBonus;
use App\Plugin\Riftbound\Game\Layers\TextCopies;
use App\Plugin\Riftbound\Game\Play\PlayDestinations;
use App\Plugin\Riftbound\Game\Play\PlayLocation;
use App\Plugin\Riftbound\Game\Play\ResourcePurpose;
use App\Plugin\Riftbound\Game\Play\SuspensionStage;
use App\Plugin\Riftbound\Game\Play\TargetClause;
use App\Plugin\Riftbound\Game\Play\TargetRequirement;
use App\Plugin\Riftbound\Game\Play\TargetZone;
use App\Plugin\Riftbound\Game\Replacement\LookBeforeReveal;
use App\Plugin\Riftbound\Game\Trigger\EmittedEvent;
use App\Plugin\Riftbound\Game\Trigger\EventFact;
use App\Plugin\Riftbound\Game\Trigger\EventFacts;
use App\Plugin\Riftbound\Game\Trigger\EventIdentity;
use App\Plugin\Riftbound\Game\Trigger\GameEvent;
use App\Plugin\Riftbound\Game\ZoneId;

/**
 * **340.1 / 359.3.d** — exécuter les effets de jeu d'un Chain Item qui résout. Le no-op que
 * `ChainProcess::resolve()` annonçait depuis la task-02 a désormais son corps.
 *
 * Fonction pure d'un `Boardgame`, comme tout ce qui vit sous `Game/` : aucun corpus, aucune base,
 * aucune session. Ce qui traverse la frontière est un `CompiledEffect`, que
 * `RiftboundEffectCompiler` a produit depuis l'artefact CardAst — cette classe ne lit jamais un
 * artefact, ne connaît aucun `cardId`, et n'a **jamais un handler par carte** (la décision
 * d'architecture de la task-04 : le CardAst est la source unique, le PHP est le dictionnaire
 * d'exécution).
 *
 * <a id="atomique"></a>
 * ## L'atomicité, et ce qu'elle veut dire ici
 *
 * §52 / RFT-GAME-012 : un effet termine **tout** avant que quoi que ce soit d'autre ne soit traité.
 * Concrètement, `execute()` déroule ses pas de bout en bout sans jamais rendre la main au moteur de
 * pas — aucune fenêtre d'opportunité ne s'ouvre à l'intérieur, aucun snapshot ne coupe la boucle.
 * C'est le critère de découpe de la task-02 appliqué à l'envers : un pas se termine là où une
 * fenêtre s'ouvre, et il ne s'en ouvre aucune pendant une résolution.
 *
 * <a id="suspendre"></a>
 * ## Elle S'ARRÊTE pourtant, depuis la tranche 7b — et ce n'est pas une entorse
 *
 * La 340.1 interdit qu'**autre chose** se produise dans une résolution ; elle n'interdit pas qu'une
 * résolution pose une question à celui qui l'exécute. La 423.1.a en donne le premier cas réel de ce
 * moteur — « *The player who is performing the action **chooses** which cards to send to their
 * Trash* » — et la 420.3 le nomme du côté général (« *Game effects may result in cards being played
 * as part of their resolution* »).
 *
 * `execute()` rend donc **le rang de l'instruction qui a demandé**, ou `null` quand tout a été
 * exécuté. Ce que l'arrêt n'ouvre pas est ce qui compte : personne ne reçoit Priority (312.1.b, la
 * même lecture que pendant une finalisation), aucune routine de fin de geste ne court (321 — et le
 * mot que la 318 lui donne est précisément celui que ce fichier n'a pas le droit d'écrire, ce qu'un
 * test vérifie sur son texte), et le tour reste gelé.
 * L'appelant reprend au rang **suivant** une fois la question répondue (`$fromStep`), ce qui est
 * aussi ce qu'une partie reprise depuis un snapshot fait — d'où `Boardgame::suspendedResolution()`
 * et le schéma **1.15**.
 *
 * **Cette classe ne pose PAS l'attente et ne connaît aucun siège attendu** : elle dit où elle s'est
 * arrêtée, et `PlayCard::resolveTopItem()` en fait un état du plateau. C'est la même frontière que
 * partout ici — un `Boardgame` et des instructions entrent, rien du corpus ni de la session.
 *
 * **Les déclenchements sont donc collectés, pas résolus** — ce sera la seconde tranche de la
 * task-04. Aujourd'hui il n'y a rien à collecter : aucun trigger n'a de détecteur, ce qui rend
 * l'atomicité vraie par vacuité et vérifiable seulement le jour où elle cessera de l'être. Elle est
 * écrite maintenant parce que la structure de la boucle est ce qui la garantit, et qu'une boucle
 * qui rendrait la main entre deux pas serait beaucoup plus coûteuse à corriger après coup.
 *
 * <a id="cibles"></a>
 * ## Les cibles arrivent d'à côté, et c'est la 355 qui l'impose
 *
 * `Exhaust`, `Ready`, `DealDamage` et `Heal` visent une cible (355.8). Ils ont été écrits une
 * tranche avant leur producteur et ne pouvaient alors être atteints que par un appelant interne
 * (le Combat, le ménage de fin de geste) qui construisait un pas avec une instance déjà connue.
 *
 * **Depuis la task-16, un sort du corpus les atteint**, et il le fait par l'autre chemin : le
 * compilateur pose une `TargetRequirement` sur le pas, le Process of Play fait choisir à l'étape 2
 * (355.5), le `ChainItem` fige le choix (355.15), et `execute()` reçoit ici cette table.
 *
 * **Elle est clefée par le rang du pas** (`CompiledEffect` `#par-rang`) : `ogn-248-298` porte six
 * « Deal 1 to a unit » d'affilée, qui sont six cibles distinctes et non une répétée.
 *
 * <a id="cible-partie"></a>
 * **Une cible manquante à la table ne lève pas.** 359.3.e.6 la traite comme une instruction qu'on
 * ne peut pas suivre, donc elle est ignorée (`#ignorees`) — même réponse qu'une cible qui a quitté
 * le plateau entre le choix et la résolution (359.3.e.2), ce qui est justement le cas qu'une
 * Reaction produit. Le contrôle « toutes les cibles ont été choisies » est celui de la 355.8, et il
 * a lieu **avant** de finaliser, pas ici.
 *
 * <a id="ignorees"></a>
 * ## Une instruction qu'on ne peut pas suivre est **ignorée**, jamais refusée
 *
 * 359.3.e.6 : « *Instructions that can't be followed because of illegal targets … are
 * considered Ignored.* » Épuiser une unité déjà épuisée, soigner une unité intacte, viser
 * une carte qui a quitté le plateau (359.3.e.2) ne lèvent donc rien — à la différence stricte du
 * chemin discrétionnaire de la 164.2, où le même geste demandé par un **joueur** est refusé
 * (`RefusalCode::CardAlreadyExhausted`). Deux règles, deux réponses, et les confondre ferait
 * planter une résolution parfaitement légale.
 *
 * Le refus, lui, a lieu **avant** : une carte dont un effet n'est pas exécutable n'est pas jouable
 * du tout (`RefusalCode::EffectNotExecutable`), plutôt que jouable et résolue à moitié.
 *
 * <a id="modifier"></a>
 * ## Une instruction qui ne fait rien AU plateau, et laisse pourtant quelque chose
 *
 * Depuis la tranche 2 de la task-23, un pas peut porter un {@see ModifierInstruction} au lieu d'une
 * Game Action (`CompiledInstruction` `#pourquoi-deux`). Ce qu'il exécute est d'une autre nature :
 * un `Draw` change le plateau une fois et n'a rien à laisser derrière lui, un « *+2 [M] this turn* »
 * doit **encore s'appliquer** à chaque lecture suivante. Son exécution est donc l'écriture d'un
 * `ActiveEffect` sur le `Boardgame`, et le calcul appartient au `LayersResolver` — jamais un nombre
 * posé sur l'instance, que §7.3 refuse et que la 479 rendrait faux au premier second effet.
 *
 * **L'ordre d'arrivée EST le timestamp** (482.1.a : « *Timestamps are not rote values* »), donc
 * cette classe n'en écrit aucun : elle ajoute à la fin d'une liste, et la 482.3 se lit dessus.
 *
 * **Depuis la tranche 4, la même ligne pose aussi un mot-clef accordé** (479.3, « *give a unit
 * [Assault 2] this turn* ») : c'est la même écriture, dans la même liste, à la même place — voir
 * `ActiveEffect` `#deux-couches`. Ce qui change est ce que le `LayersResolver` en fait, et cette
 * classe n'a donc **rien** à décider de plus.
 *
 * <a id="conditional"></a>
 * ## Une instruction qui n'agit pas, et choisit ce qui agit
 *
 * Depuis la task-35, un pas peut porter une {@see ConditionalInstruction} — le « *if* » d'une
 * carte. Elle ne touche à rien : elle pose une question au plateau (`BoardPredicate`) et laisse
 * passer l'une de ses deux branches, dont les pas sont exécutés **ici même**, dans la même boucle
 * et sans rendre la main (`#atomique`).
 *
 * **Rien de la condition n'atteint un handler**, et c'est ce que la forme garantit : `branch()` est
 * le seul endroit du moteur qui appelle un prédicat, et les huit Game Actions n'ont pas gagné un
 * paramètre. C'était l'objection que `CompiledEffect` `#plat` posait à un champ de garde par pas.
 */
final readonly class EffectExecutor
{
    public function __construct(
        private TurnDraw $draw,
        private Channel $channel,
        // 441 — le geste de la task-79. Il porte lui-même son Burn Out (441.4), donc l'exécuteur
        // n'a pas à connaître la 432 : c'est `Burn` qui séquence, comme `TurnDraw` pour la pioche.
        private Burn $burn,
        private Kill $kill,
        private Buff $buff,
        private Attach $attach,
        private Empower $empower,
        // 424 — le geste de la task-70, et le TREIZIÈME collaborateur de cette classe. Le seuil de
        // `.agent/conventions.md` (dix) est dépassé et il l'était déjà : ce que compte ce
        // constructeur n'est pas un nombre de responsabilités mais le vocabulaire fermé des Game
        // Actions que la 340.1 fait exécuter, donc le découper produirait un second `match` à tenir
        // d'accord avec celui-ci (`#pourquoi-deux`) — exactement ce que ce dossier refuse ailleurs.
        private Stun $stun,
        // 426 — le contre, et le SEUL geste de ce constructeur dont la cible ne soit pas un
        // objet du Board : il retire un Chain Item (`Game/Action/Counter`).
        private Counter $counter,
        // 430.1 — le SEUL écrivain du Rune Pool (`AddAbilities::add()` `#pourquoi-public`), pour
        // que `[Add]` généralisé (task-51) ne repose jamais une seconde représentation du pool.
        private AddAbilities $addAbilities,
        // 124.1 / 421 — les deux gestes de zone de la task-53. `StandardMove` est le MÊME
        // service que le geste discrétionnaire de la 144 : `byInstruction()` partage sa
        // machinerie plutôt que d'en reposer une seconde (`#la-meme-machinerie`).
        private ReturnToHand $returnToHand,
        private StandardMove $standardMove,
        // 440 — le seul geste de ce dossier qui produise un Game Object au lieu d'en déplacer un
        // (task-55, `CreateToken` `#ni-un-play-ni-un-transfert`).
        private CreateToken $createToken,
        // 355.10.d — les objets qu'un `each` affecte, énumérés à la RÉSOLUTION (task-56). C'est le
        // MÊME évaluateur que les candidates d'une cible (`AffectedObjects` `#le-meme-evaluateur`),
        // et c'est une interface pour la raison qui en fait une d'`UnitMight` : décider qu'une
        // carte est une « unité » demande le corpus, que `Game/` ne lit pas (§7.3).
        private AffectedObjects $affected,
        // 416 — le point de passage unique du Readying, que `ReadyAll` (416.3.a) emprunte aussi :
        // un cri posé dans un seul des deux producteurs se tairait pour l'autre
        // (`Ready` `#un-seul-point-de-passage`, la leçon de `became_mighty`).
        private Ready $ready,
        // 355.2.a — où une carte jouée PAR UN EFFET peut entrer (task-88). Le QUATORZIÈME
        // collaborateur, et il entre pour la raison que le paragraphe ci-dessus donne des treize
        // autres : c'est un lecteur du vocabulaire fermé, pas une responsabilité de plus. Il lit le
        // corpus par `PrintedCharacteristics`, la seule porte que `Game/` ait vers lui (§7.3).
        private PlayDestinations $playDestinations,
        // 479.4.b — la Might COURANTE d'une cible, au moment d'appliquer (`#snapshot`). Le
        // QUINZIÈME collaborateur, et le premier qui ne soit ni une Game Action ni un
        // énumérateur : c'est une **lecture**, et la seule que la 479.4.b demande. Elle traverse
        // `UnitMight` — donc le `LayersResolver` — plutôt qu'un calcul local, sans quoi deux
        // définitions de « la Might de cette unité » cohabiteraient dans le même moteur.
        private UnitMight $might,
        // 428 — le Bannissement (task-94). Le SEIZIÈME collaborateur, et une Game Action de plus
        // au même titre que `Kill` : la 428.2.a et la 428.2.b interdisent de la faire passer par
        // l'une des deux voisines, donc elle a son point de passage à elle
        // ({@see Banish} `#pas-un-kill`).
        private Banish $banish,
        // 423.1 — la défausse, et le DIX-SEPTIÈME collaborateur. Elle entre parce que la 425.3.a
        // lui donne une seconde forme, celle qui ne demande rien : « *Choose a card from it, and
        // they discard that card* » désigne à l'étape 2 (355.5), donc le geste s'exécute dans cette
        // boucle comme n'importe quelle autre Game Action ({@see EffectStep} `#designee-ou-choisie`).
        private Discard $discard,
        // 417 — le recyclage, et le DIX-HUITIÈME collaborateur. Il entre parce que la 425.4.a
        // donne à une CARTE une façon de le demander (« *Then recycle the rest* ») ; le geste, lui,
        // servait déjà trois autres sites depuis la task-87 ({@see Recycle} `#un-cri-par-acte`).
        private Recycle $recycle,
        // 108 / 124 — le changement de zone par instruction, et le DIX-NEUVIÈME collaborateur
        // ({@see PlaceInZone} `#aucune-game-action`). Il entre parce que douze textes du corpus
        // demandent le même geste sous deux verbes, et qu'aucune Game Action numérotée ne le nomme.
        private PlaceInZone $placeInZone,
        // 456-460 — le Recall, et le VINGTIÈME collaborateur. Il entre pour la raison qui a fait
        // entrer `Recycle` : le geste existait depuis la task-120 et servait trois sites (323.6,
        // 468.1.a.2, le Replacement de mort de la 370), et ce qui manquait était une façon pour une
        // **carte** de le demander ({@see Recall} `#pourquoi-une-classe-maintenant`).
        private Recall $recall,
        // 713 — le Bonus Damage, et le VINGT-ET-UNIÈME collaborateur. Il entre pour la raison qui a
        // fait entrer `UnitMight` : ce n'est ni une Game Action ni un énumérateur mais une
        // **lecture**, et la seule que la 715.2 demande — posée par cible, au seul instant où
        // l'action de Deal existe ({@see \App\Plugin\Riftbound\Game\Damage\BonusDamage}).
        //
        // **`null` est le régime d'un plateau monté à la main**, la stance de
        // `Kill::$replacements` : un Deal inflige alors ce que l'instruction imprime, ce qui est le
        // défaut de la 418 et le côté sûr. Un `0` ajouté est vrai partout où rien n'accorde.
        private ?BonusDamage $bonusDamage = null,
        // 359.3.e.13 — le coût IMPRIMÉ d'une carte qu'un pas antérieur a déplacée (task-144,
        // `Get Excited!`), et le VINGT-DEUXIÈME collaborateur : une **lecture** de plus, par la
        // seule porte que `Game/` ait vers le corpus (§7.3). `null` est le régime d'un plateau
        // monté à la main, la stance de `$bonusDamage` : le nombre est alors inconnaissable, et la
        // 359.3.f.2.a fait ignorer l'instruction plutôt que d'infliger un nombre inventé.
        private ?PrintedCharacteristics $printed = null,
        // 425 / 811.5 — le lot du dessus du Main Deck, pour le COMPTE d'un lot révélé (`Teemo,
        // Strategist`, task-150 — {@see DerivedAmount} `#le-lot-revele`), et le VINGT-TROISIÈME
        // collaborateur : la définition unique de « le lot » ({@see PoolCandidates} `#le-lot`).
        // `null` est le régime d'un plateau monté à la main, la stance de `$printed`.
        private ?PoolCandidates $pool = null,
        // 438 — ce qu'un Prevent laisse passer (task-151, {@see DamagePrevention} `#deux-formes`), le
        // VINGT-QUATRIÈME collaborateur. `null` est le régime d'un plateau monté à la main : rien
        // n'est prévenu, la stance de `$bonusDamage`.
        private ?DamagePrevention $prevention = null,
        // 425 (task-189) — le passage obligé de toute révélation depuis un deck, le VINGT-CINQUIÈME
        // collaborateur ({@see RevealFromDeck} `#le-passage-oblige`) : un Replacement de « révéler
        // depuis un deck » se lit là, jamais sur l'un des sites. Construit par défaut dans un montage
        // à la main.
        private RevealFromDeck $revealFromDeck = new RevealFromDeck(),
    ) {
    }

    /**
     * Exécute les instructions, dans l'ordre du texte (359.3.d), sans interruption (`#atomique`) —
     * **jusqu'à celle qui demande quelque chose** (`#suspendre`).
     *
     * @param int $seatIndex le **contrôleur** de l'item qui résout — pas le joueur du tour, qu'un
     *                       sort `[Reaction]` n'est pas (813.1.c.1)
     * @param array<int, string|list<string>> $targets 355.15 — les cibles figées à l'étape 2, clefées par le
     *                                    rang du pas (`#cibles`)
     * @param int $fromStep le rang où reprendre. `0` pour une résolution qui commence ; le rang
     *                      **suivant** celui d'une question répondue pour une reprise — les pas
     *                      d'avant ont déjà été exécutés et les rejouer les doublerait
     * @param string|null $sourceInstanceId l'objet dont ces instructions viennent — la carte du
     *                                      Chain Item qui résout, ou la source d'une capacité. Il
     *                                      ne sert qu'aux effets qui SURVIVENT à leur exécution
     *                                      (`#modifier`, `ActiveEffect` `#source`), à `attach`
     *                                      (818.1.b) et à `empower` (827.1.b.1) ; les sept autres
     *                                      Game Actions ne le regardent jamais
     *
     * @return int|null le rang de l'instruction qui a posé une question (`#suspendre`), ou `null`
     *                  quand tout a été exécuté
     */
    public function execute(
        Boardgame $game,
        int $seatIndex,
        CompiledEffect $effect,
        array $targets = [],
        int $fromStep = 0,
        ?string $sourceInstanceId = null,
        EventFacts $facts = new EventFacts(),
        // schéma 1.52 — l'IDENTITÉ du fait à côté de ses NOMBRES : qui l'a produit (412.1) et à
        // quoi il est arrivé (383.4.a). Vide sur tout effet qu'un joueur a joué lui-même
        // ({@see \App\Plugin\Riftbound\Game\Trigger\EventIdentity} `#a-cote-des-nombres`).
        EventIdentity $identity = new EventIdentity(),
    ): ?int {
        // <a id="un-rang-n-objets"></a>
        // 355.13 — un rang « *up to N* » porte de zéro à N objets, tous les autres exactement un.
        // Les deux formes sont **normalisées ici et une seule fois** : `$single` est ce que les
        // douze lecteurs de la table figée lisaient déjà (une liaison, un propriétaire, le sujet
        // d'une condition — tous des « *it* » qui ne peuvent désigner qu'un objet), `$multi` ne
        // sert qu'au pas qui les affecte tous. Normaliser par lecteur aurait fait douze endroits où
        // se tromper de forme.
        $multi = [];
        $single = [];
        // 357.2 / 355.10.c (task-191) — l'objet du coût, au rang qui précède tous les pas
        // ({@see StepBinding} `#le-rang-du-cout`).
        $targets = StepBinding::designations($targets, $game->topChainItem());
        foreach ($targets as $rank => $chosen) {
            $multi[$rank] = is_string($chosen) ? [$chosen] : $chosen;

            if ($multi[$rank] !== []) {
                $single[$rank] = $multi[$rank][0];
            }
        }

        $targets = $single;
        /** @var array<int, int> $channeled 431.5 — rang d'un Channel → runes posées (`#le-manque-est-transitoire`) */
        $channeled = [];
        // <a id="le-controleur-lu-avant"></a>
        // 359.3.e.14 (task-156) — rang d'un Kill → le contrôleur de son objet, lu AVANT qu'il meure,
        // ou `null` quand le Kill est ignoré (sa cible n'est plus sur le Board) : « *Its controller
        // draws 2* » lit ce nombre au rang suivant, et la 359.3.e.14.a ignore la pioche quand le Kill
        // l'a été. Transitoire comme `$channeled` : rien ne suspend entre les deux rangs
        // (`RiftboundEffectCompiler::killedObjectController()`).
        /** @var array<int, int|null> $controllers */
        $controllers = [];
        // <a id="lissue-dune-instruction"></a>
        // 359.3.e.6 / 359.3.e.14 (task-225, ⚖️ n°2 en A) — rang → ce qu'il est advenu de son instruction
        // ({@see InstructionOutcome}). Transitoire comme `$controllers` : rien n'est stocké, et un rang absent
        // de la table est un rang exécuté.
        /** @var array<int, InstructionOutcome> $outcomes */
        $outcomes = [];
        $readControllers = array_filter(array_map(
            static fn (EffectStep $step): ?int => $step->controllerOfStep,
            $effect->steps,
        ), static fn (?int $rank): bool => $rank !== null);
        $notedMights = self::notedMightRanks($effect);

        foreach ($effect->steps as $index => $step) {
            if ($index < $fromStep) {
                continue;
            }

            // 824.1.d / 359.3.e.6 (task-180, ⚖️ n°1 en A) — un pas qu'un `[Level N]` de sort garde
            // n'existe plus quand le contrôleur est repassé sous le seuil : il est ignoré, sa cible
            // éventuelle avec (`EffectStep` `#garde-par-un-seuil`).
            if (!$step->isActiveOn($game, $seatIndex)) {
                continue;
            }

            // 370.1.c (task-189) — un Replacement fait regarder le dessus du deck AVANT que ce pas n'en
            // révèle : la boucle s'arrête, `PlayCard` pose la question et rejoue ce rang une fois répondue
            // ({@see RevealFromDeck} `#regarder-dabord`).
            if ($step->revealsTheTopOfADeck() && $this->revealFromDeck->lookFirst($game, $seatIndex, $index) !== null) {
                return $index;
            }

            // 359.3.e.14.a — une instruction LIÉE à un rang IGNORÉ est ignorée, quoi qu'elle lise elle-même.
            $linkedTo = $step->controllerOfStep ?? $step->boundToStep;
            if ($linkedTo !== null && $linkedTo !== $index
                && !($outcomes[$linkedTo] ?? InstructionOutcome::Executed)->letsALinkedInstructionRun()
            ) {
                $outcomes[$index] = InstructionOutcome::Ignored;

                continue;
            }

            $outcomes[$index] = $this->outcomeBefore($game, $step, $targets[$index] ?? null);

            if (in_array($index, $readControllers, true)) {
                $controllers[$index] = $this->onBoard($game, $step, $targets[$index] ?? null)?->controllerIndex();
            }

            if (in_array($index, $notedMights, true)) {
                $this->noteMightBeforeDeparture($game, $step, $index, $targets[$index] ?? null);
            }

            if ($step->controllerOfStep !== null) {
                // 359.3.e.14.b — le contrôleur est lu AVANT l'action (`#le-controleur-lu-avant`) : un Kill NIÉ
                // (sa mort remplacée) laisse « *Its controller draws 2* » s'exécuter, la liée ne référençant
                // pas l'action elle-même. Un Kill IGNORÉ a déjà sauté la liée ci-dessus (359.3.e.14.a).
                $controller = $controllers[$step->controllerOfStep] ?? null;

                if ($controller !== null) {
                    $this->perform($game, $controller, $step, $index, $targets, $sourceInstanceId, $effect->address, $facts, $effect->purpose, $multi, $identity);
                }

                continue;
            }

            // 417.6 / 417.4 (task-156) — « *recycle 3 from your trash* » : une question quand le
            // Trash en porte plus que le nombre, et tout le Trash sans question sinon
            // ({@see EffectStep} `#recycler-depuis-le-trash`). La réponse est faite par `PlayCard`.
            if ($step->recyclesFromTrash) {
                $trash = $game->player($seatIndex)->trash;

                if ($trash->count() > (int) $step->amount) {
                    return $index;
                }

                $cards = $trash->cards();

                foreach ($cards as $card) {
                    $trash->remove($card->instanceId);
                }

                $this->recycle->toMainDeck($game, $game->player($seatIndex), $cards, 'from_trash');

                continue;
            }

            // <a id="le-cout-sarrete-comme-les-autres"></a>
            // **383.3.a.3 — le QUATRIÈME arrêt, et il s'écrit comme les trois autres.** Ce que le
            // pas demande n'est ni une carte ni une case mais un oui/non sur un coût, et le geste
            // de la réponse est un PAIEMENT : `payCostGate()` l'exécute, exactement comme
            // `moveToChosenLocation()` exécute celui de la 451.1. Cette boucle ne fait que
            // s'arrêter.
            if ($step->effect instanceof CostGatedInstruction) {
                // 359.3.d (task-201) — `CostGatedInstruction` `#une-porte-gardee` : la condition fausse, rien à
                // demander, l'instruction est ignorée.
                if ($step->effect->guard !== null
                    && !$step->effect->guard->isSatisfiedBy($game, $seatIndex, null, $facts)
                ) {
                    continue;
                }

                // 383.3.b (task-198) — un coût OBLIGATOIRE qui désigne se paie en passant, sans
                // question ({@see CostGatedInstruction} `#le-cout-impose`).
                if ($step->effect->mandatory) {
                    $this->payCostGate($game, $seatIndex, $effect, $index, $targets, $sourceInstanceId, $identity, $effect->address, $facts);

                    continue;
                }

                return $index;
            }

            // 383.3.a.3 (task-151) — « *For each friendly unit, you may …* » : N questions à ce rang,
            // posées une par une par `PlayCard` ({@see ForEachInstruction} `#n-questions-a-un-rang`).
            // La boucle s'y arrête toujours ; c'est l'appelant qui sait quels membres ont répondu.
            if ($step->effect instanceof ForEachInstruction) {
                return $index;
            }

            // 383.3.a.3 / 412.1 (task-171) — « *you and each opponent may …* » : une question par
            // siège à ce rang, posée par `PlayCard` ({@see EachSeatMayInstruction} `#un-oui-par-siege`).
            if ($step->effect instanceof EachSeatMayInstruction) {
                return $index;
            }

            // 383.3.a.3 — le « *you may* » NU s'arrête au MÊME endroit et pour la même raison : ce
            // que le pas demande est un oui/non, et le geste de la réponse est ce pas-là même
            // ({@see EffectStep} `#le-you-may-est-un-drapeau`). `performOptionalStep()` l'exécute
            // quand le contrôleur accepte, exactement comme `payCostGate()` exécute un `then`.
            if ($step->isOptional()) {
                // 383.3.a.3 (task-159) — un « *you may* » qui est la seule issue d'une condition
                // fausse n'a rien à offrir : aucune question (`RiftboundEffectCompiler`
                // `#le-you-may-dune-branche`).
                if ($step->effect instanceof ConditionalInstruction
                    && !$this->branchIsTaken($game, $seatIndex, $step->effect, $targets, $sourceInstanceId, $facts)
                ) {
                    continue;
                }

                return $index;
            }

            // 412.1 / 355.10.e — chaque siège désigne en résolution : `PlayCard` pose les questions
            // et fait mourir l'ensemble ({@see EffectStep} `#chaque-siege-designe`).
            if ($step->asksEachSeat()) {
                return $index;
            }

            // 751 (task-162) — le nouveau contrôleur refait les cibles d'un item finalisé : `PlayCard`
            // pose les questions ({@see NewChoicesInstruction} `#un-arret-par-rang`).
            if ($step->effect instanceof NewChoicesInstruction) {
                return $index;
            }

            // <a id="nommer-sarrete"></a>
            // 762 / 763 (task-204) — le contrôleur NOMME une valeur dans un vocabulaire fermé : `PlayCard`
            // pose la question et la réponse écrit la valeur sur la source ({@see NameInstruction}).
            if ($step->effect instanceof NameInstruction) {
                return $index;
            }

            // <a id="jouer-sarrete-aussi"></a>
            // 420.3 — le CINQUIÈME arrêt, et le premier dont la raison ne soit PAS une question :
            // le geste est un Process of Play entier (354-359), que seul `PlayCard` sait dérouler
            // ({@see \App\Plugin\Riftbound\Game\Play\LimitedPlay}). L'appeler d'ici ferait de
            // deux collaborateurs un cycle, donc la boucle rend le rang et `executeFrom()` joue —
            // exactement comme elle rend le rang d'une défausse pour que la réponse la fasse.
            // <a id="choisir-dans-un-lot-sarrete"></a>
            // 425 / 437.1 — le SEPTIÈME arrêt, et il se lit AVANT le `play` : ce pas désigne une
            // carte dans un lot du dessus du Main Deck, et le geste ne se fait qu'une fois la carte
            // nommée ({@see PoolSelection}). Laisser `isLimitedPlay()` répondre d'abord jouerait
            // une carte que personne n'a désignée.
            if ($step->selectsFromPool()) {
                return $index;
            }

            // <a id="le-split-sarrete"></a>
            // 355.14.e — le DIXIÈME arrêt : plusieurs cibles se partagent le montant, et la
            // répartition se décide en résolution ({@see SuspensionStage::Split}). Une cible seule
            // n'arrête rien — elle prend tout (355.10.d.2), et `perform()` le fait.
            if ($step->splitsItsAmount && count($multi[$index] ?? []) > 1) {
                return $index;
            }

            if ($step->isLimitedPlay()) {
                return $index;
            }

            // 423.1.a — l'instruction fait choisir dans une main, donc elle ne s'exécute pas ici :
            // elle s'ARRÊTE (`#suspendre`). Le geste lui-même (`Discard::fromHand()`) est fait par
            // la réponse, une carte à la fois, et non par cette boucle.
            // 437.1 — le second arrêt, et la MÊME sortie : ce qui décide n'est pas la zone mais
            // le fait qu'une question soit due (`ExecutableEffect` `#quatrieme-axe`). Le geste
            // (recycler, 417) est fait par la réponse, une carte à la fois, jamais par cette boucle.
            // 451.1 — le TROISIÈME arrêt, et le seul dont le discriminant vive sur le PAS et non
            // sur l'effet : `move` a deux formes, l'une dont la destination se dérive de l'objet
            // (`#la-destination-se-derive`) et l'autre où la carte ne dit pas où
            // (`RiftboundEffectCompiler` `#la-troisieme-forme`). Un prédicat sur `ExecutableEffect`
            // aurait donc répondu pour les deux, et fait s'arrêter un « *move it to its
            // controller's base* » qui ne demande rien à personne.
            // 425.3.a — le prédicat est lu sur le PAS et non sur l'effet : un `discard` LIÉ agit
            // sur une carte désignée à l'étape 2, donc il n'a rien à demander
            // ({@see EffectStep} `#designee-ou-choisie`).
            if ($step->choosesFromHand()
                || $step->effect->looksAtTheTopOfTheDeck()
                || ($step->choosesLocation && !$this->goesBackToItsBase($game, $step, $targets[$index] ?? null))
            ) {
                return $index;
            }

            // <a id="le-manque-est-transitoire"></a>
            // 431.5 — « *If you couldn't channel N runes this way* » ({@see ShortfallInstruction}) :
            // le nombre de runes que le Channel du rang lu a POSÉES vit dans cette boucle et nulle
            // part ailleurs — ni sur le plateau, ni dans ce service, `readonly` et réentrant. Rien ne
            // suspend entre l'écrivain et le lecteur (`RiftboundEffectCompiler`
            // `#un-manque-est-deux-pas`), donc une reprise ne peut pas tomber entre eux.
            if ($step->effect instanceof ShortfallInstruction) {
                $placed = $channeled[$step->effect->ofStep] ?? throw new \LogicException(
                    'Rule 431.5: a shortfall reads a Channel this resolution has not performed.',
                );

                if ($step->effect->isShort($placed)) {
                    foreach ($step->effect->then as $then) {
                        $this->perform($game, $seatIndex, $then, $index, $targets, $sourceInstanceId, $effect->address, $facts, $effect->purpose, $multi, $identity);
                    }
                }

                continue;
            }

            // 355.11.b (task-175) — un groupe qui ne tient plus sa restriction ARRÊTE la résolution :
            // son contrôleur rechoisit un sous-ensemble des cibles d'origine (`PlayCard`
            // `#le-sous-ensemble`), et le MÊME rang est rejoué sur ce sous-ensemble (`#la-somme-relue`).
            if ($step->requirement?->constrainsTheGroup() === true
                && !$this->groupStillHolds($game, $step->requirement, $multi[$step->boundToStep ?? $index] ?? [])
            ) {
                return $index;
            }

            $runesBefore = $step->effect === ExecutableEffect::Channel ? $this->runesInRuneDecks($game) : null;
            $tokensBefore = $step->token?->cited === true ? $game->tokensCreated() : null;

            // 391.4 — l'adresse de CET effet accompagne chaque pas, parce qu'un `delayed` en écrit
            // la recette ({@see EffectAddress} `#pourquoi`). Elle est portée par le `CompiledEffect`
            // et non par ce service, qui est `readonly` et réentrant.
            $this->perform($game, $seatIndex, $step, $index, $targets, $sourceInstanceId, $effect->address, $facts, $effect->purpose, $multi, $identity);
            $outcomes[$index] = $this->outcomeAfter($game, $step, $targets[$index] ?? null, $outcomes[$index]);

            // 359.3.e.14 — `#le-token-cite` : l'instance créée à ce rang est NOTÉE, et lue par les
            // rangs suivants de cette même boucle comme par une reprise.
            if ($tokensBefore !== null && $game->tokensCreated() > $tokensBefore) {
                // `#n-tokens` — un rang peut créer N objets ; tous sont notés, dans l'ordre.
                $multi[$index] = [];
                for ($ordinal = 0; $tokensBefore + $ordinal < $game->tokensCreated(); ++$ordinal) {
                    $created = CreateToken::instanceIdFor($tokensBefore + $ordinal, $step->token->cardId);
                    $this->noteCreated($game, $index, $created, $step, $ordinal);
                    $multi[$index][] = $created;
                }
                $targets[$index] = $multi[$index][0];
            }

            if ($runesBefore !== null) {
                // 431.3 — « *as many as possible* » : ce qui a quitté les Rune Decks est ce qui a été
                // posé, quel que soit le siège qui a accompli l'action (412.1).
                $channeled[$index] = $runesBefore - $this->runesInRuneDecks($game);
            }
        }

        return null;
    }

    /**
     * **359.3.d / 740** — évaluer la condition, puis exécuter la branche qu'elle désigne.
     *
     * <a id="au-rang"></a>
     * Le prédicat est lu **au moment où la résolution atteint ce rang**, jamais à l'annonce : la
     * 355.8 ne demande qu'une cible légale à l'étape 2, et l'état du plateau peut avoir changé
     * depuis — une Reaction jouée dans la fenêtre de la 359.3.c déplace une unité, et c'est l'état
     * d'après qui décide (`BoardPredicate` `#quand`).
     *
     * <a id="la-charge-utile-descend"></a>
     * **La CHARGE UTILE du fait descend avec le pas** (task-98), et c'est ce qui rend « *if you
     * assigned 3 or more excess damage* » lisible : la condition parle du fait qui a fait PARTIR
     * la capacité (383), que le plateau ne porte plus — elle est donc passée en argument depuis
     * l'item qui résout, jamais relue quelque part ({@see
     * \App\Plugin\Riftbound\Game\Trigger\EventFacts} `#voyage`). Elle est **vide** pour tout
     * effet qu'un joueur a joué lui-même : un sort n'a été fait partir par rien.
     *
     * **Les pas de branche gardent la table de cibles du pas englobant**, et c'est ce qui les rend
     * exécutables sans rang à eux : ils ne peuvent porter qu'une **liaison** (359.3.e.14,
     * `ConditionalInstruction` `#pas-de-cible-a-elle`), donc leur cible se lit au rang du pas lié.
     * Le rang passé ici est celui du `conditional` lui-même, et il ne sert qu'à ceux qui n'ont
     * aucune liaison — c'est-à-dire à aucun, par construction.
     *
     * **Aucune suspension ne peut naître d'une branche** : le compilateur refuse un pas de branche
     * qui ferait choisir dans une main (423.1.a), donc `execute()` n'a pas à savoir revenir au
     * milieu d'un `conditional`. C'est la borne qui garde `SuspendedResolution` à un seul rang
     * (schéma 1.15) plutôt qu'à un chemin.
     *
     * @param array<int, string>       $targets
     * @param array<int, list<string>> $multi   355.13 — voir `perform()` : une branche porte des
     *                                          pas comme les autres, donc elle transmet ce que ses
     *                                          pas peuvent lire. **Zéro occupant au corpus**, et la
     *                                          transmettre coûte un argument là où l'oublier ferait
     *                                          un `each` silencieusement vide
     */
    private function branch(
        Boardgame $game,
        int $seatIndex,
        ConditionalInstruction $conditional,
        int $index,
        array $targets,
        ?string $sourceInstanceId,
        ?EffectAddress $address = null,
        EventFacts $facts = new EventFacts(),
        ?ResourcePurpose $purpose = null,
        array $multi = [],
        // schéma 1.52 — une branche porte des pas comme les autres, donc elle transmet l'identité
        // du fait que ses pas peuvent lire (412.1, 383.4.a). Premier occupant : `Virtuoso` (task-186),
        // dont l'appel ne la transmettait pas.
        EventIdentity $identity = new EventIdentity(),
    ): void {
        $taken = $this->branchIsTaken($game, $seatIndex, $conditional, $targets, $sourceInstanceId, $facts)
            ? $conditional->then
            : $conditional->else;

        foreach ($taken as $step) {
            $this->perform($game, $seatIndex, $step, $index, $targets, $sourceInstanceId, $address, $facts, $purpose, $multi, $identity);
        }
    }

    /**
     * **359.3.d — la condition du `conditional` tient-elle ?** Le sujet se relit comme le pas l'a
     * compilé ; lue par `branch()` et par l'arrêt d'un « *you may* » hissé
     * (`RiftboundEffectCompiler` `#le-you-may-dune-branche`).
     *
     * @param array<int, string> $targets
     */
    private function branchIsTaken(
        Boardgame $game,
        int $seatIndex,
        ConditionalInstruction $conditional,
        array $targets,
        ?string $sourceInstanceId,
        EventFacts $facts,
    ): bool {
        // 425.1.a.2 — la carte RÉVÉLÉE n'a bougé de nulle part et n'est dans aucune table de cibles
        // (355.15) : « elle » est le dessus du Main Deck, relu à cet instant
        // ({@see ConditionalInstruction} `#le-sujet-est-le-dessus-du-deck`). Tout autre sujet a été
        // désigné à l'étape 2 et vit dans `$targets`.
        $subject = match (true) {
            $conditional->subjectIsTopOfMainDeck => $this->topOfMainDeck($game, $seatIndex),
            // 359.3.f.1 — `ConditionalInstruction` `#le-sujet-est-la-source`.
            $conditional->subjectIsSource => $sourceInstanceId,
            $conditional->subjectStep === null => null,
            default => $targets[$conditional->subjectStep] ?? null,
        };

        return $conditional->condition->isSatisfiedBy($game, $seatIndex, $subject, $facts);
    }

    /**
     * **383.4.g.1 — un `conquered` par siège qui a des unités à la Location de la source**, entendu
     * par elles seules (`EmittedEvent` `#une-activation`). Une source sans Location n'active rien
     * (359.3.f.2.a).
     */
    private function activate(Boardgame $game, ?string $sourceInstanceId): void
    {
        foreach ($game->battlefields() as $battlefield) {
            if ($battlefield->card->instanceId !== $sourceInstanceId) {
                continue;
            }

            foreach ($game->players() as $player) {
                $units = array_map(
                    static fn (CardInstance $unit): string => $unit->instanceId,
                    $battlefield->unitsOf($player->index),
                );

                if ($units !== []) {
                    $game->emitActivation(new EmittedEvent(
                        GameEvent::Conquered,
                        $player->index,
                        $battlefield->card->instanceId,
                        $units,
                        activatedFor: $units,
                    ));
                }
            }
        }
    }

    /** 431.3 — combien de runes les Rune Decks portent encore, tous sièges confondus. */
    private function runesInRuneDecks(Boardgame $game): int
    {
        $count = 0;

        foreach ($game->players() as $player) {
            $count += count($player->runeDeck->cards());
        }

        return $count;
    }

    /**
     * **355.15 / 359.3.e.14** — la cible de ce pas : la sienne, ou celle d'un pas **antérieur**
     * auquel il est lié.
     *
     * Un pas ordinaire lit la table à son propre rang ; un pas lié (`EffectStep` `#la-troisieme`) la
     * lit au rang du pas qu'il référence. Une liaison morte rend `null`, ce que `#ignorees` traite
     * comme n'importe quelle cible absente — c'est la 359.3.e.14.a, dont le résultat est exactement
     * celui de la 359.3.e.6.
     *
     * @param array<int, string> $targets
     */
    private function chosenFor(
        EffectStep $step,
        int $index,
        array $targets,
        EventIdentity $identity = new EventIdentity(),
    ): ?string {
        // 383.4.a — le TROISIÈME antécédent possible d'un « *it* », après le rang lié et le rang
        // propre : l'objet que le FAIT nommait ({@see EffectStep} `#lobjet-du-fait`). Il ne lit
        // aucune table — rien n'a été désigné —, et une instance partie rend `null`, ce que
        // `#ignorees` traite comme n'importe quelle cible absente (359.3.e.6).
        if ($step->onEventObject) {
            return $identity->instanceId;
        }

        return $targets[$step->boundToStep ?? $index] ?? null;
    }

    /** `ExecutableEffect` `#replace` — 439.3 ou 439.7.b selon que le pas porte un jeton. */
    private function replace(Boardgame $game, int $seatIndex, EffectStep $step, ?string $target): void
    {
        if ($target === null) {
            return;
        }

        $step->token === null
            ? (new Replace())->swapBack($game, $target)
            : (new Replace())->replace($game, $seatIndex, $target, $step->token->cardId);
    }

    /**
     * @param array<int, string>       $targets 355.15 — les cibles figées, clefées par le rang du pas
     * @param array<int, list<string>> $multi   355.13 — les désignations de CHAQUE rang, quand il
     *                                          y en a plus d'une (`#un-rang-n-objets`)
     */
    private function perform(
        Boardgame $game,
        int $seatIndex,
        EffectStep $step,
        int $index,
        array $targets,
        ?string $sourceInstanceId,
        ?EffectAddress $address = null,
        EventFacts $facts = new EventFacts(),
        // 377.2.b — la borne d'usage de ce que cet effet AJOUTE, `null` partout sauf sur les six
        // capacités du corpus qui en écrivent une ({@see CompiledEffect} `#la-poche`).
        ?ResourcePurpose $purpose = null,
        // 355.13 — les désignations de CHAQUE rang, quand il y en a plus d'une
        // (`#un-rang-n-objets`). `[]` chez les quatre appelants qui reprennent UN pas après une
        // question : aucune carte du corpus n'écrit un « *up to N* » derrière un coût, un « you
        // may » ou une branche.
        array $multi = [],
        // schéma 1.52 — l'identité du fait, lue par `chosenFor()` (383.4.a) et par
        // `responsibleSeats()` (412.1).
        EventIdentity $identity = new EventIdentity(),
    ): void {
        $chosen = $this->chosenFor($step, $index, $targets, $identity);

        if ($step->effect instanceof ShortfallInstruction) {
            // 431.5 — un manque ne se lit que dans la boucle d'`execute()` (`#le-manque-est-transitoire`).
            throw new \LogicException('Rule 431.5: a shortfall is read by the resolution loop only.');
        }

        // 420.3.c / 359.3.e.6 (task-203, lecture A) — une instruction INERTE ne fait rien, et c'est tout ce
        // qu'elle a à faire ici ({@see InertInstruction} `#la-lecture-litterale`) : rien ne s'offre, rien ne
        // se mémorise, rien ne se rejoue.
        if ($step->effect instanceof InertInstruction) {
            return;
        }

        // 359.3.d / 740 — un `conditional` est un pas comme un autre, et sa condition se lit ICI,
        // au rang qu'elle occupe (`#conditional`).
        // 383.4.g.1 (task-159) — une activation crie au détecteur, elle n'agit sur rien
        // ({@see ActivatedTriggersInstruction} `#une-emission-synthetique`).
        if ($step->effect instanceof ActivatedTriggersInstruction) {
            $this->activate($game, $sourceInstanceId);

            return;
        }

        if ($step->effect instanceof ConditionalInstruction) {
            // schéma 1.52 (task-186) — l'identité du fait suit la branche : « *you may banish IT* »
            // sous un « *if* » (`Virtuoso`) vise l'objet du fait, son premier occupant.
            $this->branch($game, $seatIndex, $step->effect, $index, $targets, $sourceInstanceId, $address, $facts, $purpose, $multi, $identity);

            return;
        }

        // 388 / 389.1 (task-162) — révéler, recycler, et POSER la branche que le domaine désigne
        // ({@see ReflexiveTriggerInstruction} `#une-branche-est-un-item`).
        if ($step->effect instanceof ReflexiveTriggerInstruction) {
            $this->createReflexiveBranch($game, $seatIndex, $step->effect, $index, $targets);

            return;
        }

        // 355.5 — la désignation a eu lieu à l'ÉTAPE 2, avant le Total Cost et bien avant cette
        // résolution : sa cible est déjà dans la table figée de la 355.15, et les pas liés la
        // lisent par leur `boundToStep`. Il n'y a donc rien à faire à ce rang, et le traiter par son
        // TYPE comme le `conditional` juste au-dessus est ce qui évite un `effectId` fantôme dans le
        // `match` des Game Actions (`DesignationInstruction` `#rien-a-faire-au-rang`).
        if ($step->effect instanceof DesignationInstruction) {
            return;
        }

        // 435 / 436 (task-164) — une attache entre DEUX objets désignés : le Top-Most se lit sur la
        // table figée, à son rang ({@see EffectStep} `#entre-deux-designes`).
        if ($step->attachesToStep !== null) {
            $this->linkDesignated($game, $seatIndex, $step, $chosen, $targets[$step->attachesToStep] ?? null);

            return;
        }

        // 428.1 / 420.1.a (task-210) — le dessus du Main Deck banni, et la permission de le jouer depuis le
        // Bannissement ({@see BanishFromDeckTopInstruction} `#pourquoi`).
        if ($step->effect instanceof BanishFromDeckTopInstruction) {
            $this->banishFromDeckTop($game, $seatIndex, $step->effect, $sourceInstanceId, $index);

            return;
        }

        // 425.1 / 206 / 417.1.c (task-219) — un lot par joueur, comparé entre les joueurs
        // ({@see EachPlayerRevealsInstruction} `#pourquoi`).
        if ($step->effect instanceof EachPlayerRevealsInstruction) {
            $this->eachPlayerReveals($game, $seatIndex, $step->effect, $index);

            return;
        }

        // 054.1 — un droit retiré à un JOUEUR (schéma 1.54) : traité par son TYPE, comme la
        // désignation au-dessus ({@see PlayerRestrictionInstruction} `#pourquoi`).
        if ($step->effect instanceof PlayerRestrictionInstruction) {
            $this->restrictPlayers($game, $seatIndex, $step->effect, $targets);

            return;
        }

        // 479.1 / 718.1 (task-204) — « *The equipped unit becomes a copy of that unit for as long as this
        // is attached to it* » ({@see NamedCopyInstruction}).
        if ($step->effect instanceof NamedCopyInstruction) {
            $this->copyWhileAttached($game, $step->effect, $sourceInstanceId);

            return;
        }

        // 479.2.a (task-185) — « *I gain that tag* » : la SOURCE, si elle est encore sur le Board
        // (359.3.e.6), gagne le tag ({@see GainTagInstruction} `#pourquoi`).
        if ($step->effect instanceof GainTagInstruction) {
            $source = $sourceInstanceId === null || $game->locationOf($sourceInstanceId) === null
                ? null
                : $game->findCard($sourceInstanceId);
            $source?->gainTag($step->effect->tag);

            return;
        }

        // <a id="inscrire"></a>
        // 391.4 — le pas n'agit sur RIEN : il inscrit une capacité que le plateau portera, et que
        // deux autres moments liront. Traité par son TYPE comme le `conditional` et la désignation
        // au-dessus, et jamais par un `effectId` fantôme — une inscription n'est pas une Game Action
        // ({@see DelayedInstruction} `#pas-un-effet`).
        if ($step->effect instanceof DelayedInstruction) {
            // 359.3.e.14 — « *when **it** dies* » : l'objet lié est la cible d'un pas ANTÉRIEUR,
            // que `chosenFor()` vient de résoudre. Il est passé RÉSOLU en instance plutôt que par
            // son rang : le pas qui l'a désigné n'existera plus quand l'entrée partira (393).
            // 812.1.b.1 (task-158) — `DelayedInstruction` `#sauf-si` : le `[Text]` l'a remplacée.
            if ($step->effect->unless?->isSatisfiedBy($game, $seatIndex, $sourceInstanceId, $facts) === true) {
                return;
            }

            // 359.3.f.3.a / 359.3.f.3.b (task-209) — le lieu que l'effet retardé nommera, NOTÉ maintenant : celui du
            // fait qui a fait partir cette capacité (« *the battlefield she held* »), ou à défaut celui de la source
            // à la création (`DelayedAbility` `#le-lieu-note`).
            $noted = $step->effect->referencesItsLocation()
                ? $facts->at() ?? ($sourceInstanceId === null ? null : $game->locationOf($sourceInstanceId))
                : null;

            // 391.2 / 359.3.e.11 (task-228) — « *play THAT MANY* » : le compte des tués, pris MAINTENANT
            // (`DelayedInstruction` `#le-compte-note`). Zéro n'inscrit rien : jouer zéro objet ne fait rien.
            if ($step->effect->countsKilledAt !== null) {
                $count = $this->killedAt($game, $multi[$step->effect->countsKilledAt] ?? []);

                if ($count < 1 || $address === null) {
                    return;
                }

                $address = new EffectAddress(
                    $address->cardId,
                    $address->section,
                    $address->abilityIndex,
                    [...$address->choices, DelayedAbility::countKey($index) => $count],
                    $address->reflexiveBranch,
                    $address->delayedStep,
                );
            }

            $this->inscribe($game, $seatIndex, $step->effect, $index, $address, $targets, $noted);

            return;
        }

        // <a id="la-borne-est-relue"></a>
        // 758.1 — la Might de la cible est RELUE ici, et c'est le premier occupant de cette règle
        // dans ce moteur (`#la-borne-est-relue-pourquoi`).
        if ($step->requirement?->mightBound !== null
            && !$this->stillWithinItsBound($game, $step, $chosen, $targets, $sourceInstanceId)
        ) {
            return;
        }

        // <a id="lensemble-du-lieu-designe"></a>
        // 198.2 / 199.1 (task-157) — « *Give friendly units THERE +1 [M]* » : l'ensemble est borné à
        // la Location de l'objet qu'un rang antérieur a désigné (`TargetRequirement`
        // `#au-lieu-dun-designe`), relue ICI. Un désigné qui a quitté le Board n'a plus de Location
        // (359.3.e.12) : le pas lié est ignoré, la 359.3.e.14.a.
        $eachLocation = null;
        $eachRank = $step->eachRequirement?->atLocationOfStep;

        if ($eachRank !== null) {
            $designatedThere = $targets[$eachRank] ?? null;
            $eachLocation = $designatedThere === null ? null : $game->locationOfDesignated($designatedThere);

            if ($eachLocation === null) {
                return;
            }
        }

        // <a id="le-montant-derive"></a>
        // 359.3.f.4 — le montant que la carte fait LIRE, résolu ICI et une seule fois : la règle
        // écrit « *checked on execution of the referencing instruction* », donc ni à la pose ni à
        // chaque membre d'un `each` (`#lu-une-fois`).
        // <a id="les-tues-dun-rang"></a>
        // 359.3.e.14 / 388.1 / 142.4.b (task-186) — « *for each unit this kills* » : les désignées du rang
        // dont les dégâts marqués sont létaux à cet instant — la lecture de « *If this kills it* »
        // (`BoundObjectHasLethalDamage`), posée sur chacune ({@see DerivedAmount} `#les-tues-dun-rang`).
        if ($step->derivedAmount?->killedAtStep !== null) {
            $killed = 0;
            foreach ($multi[$step->derivedAmount->killedAtStep] ?? [] as $designated) {
                $card = $game->findCard($designated);
                $killed += $card !== null && (new BoundObjectHasLethalDamage($this->might))->isSatisfiedBy($game, $seatIndex, $designated) ? 1 : 0;
            }

            if ($killed === 0) {
                return;
            }

            $step = $step->withResolvedAmount((int) $step->derivedAmount->factor * $killed);
        }

        if ($step->derivedAmount !== null && !$step->derivedAmount->readsModifiedObject) {
            // <a id="lu-par-cible"></a>
            // 355.10.d — l'instruction décrit N objets ET sa condition parle de CELUI qu'elle
            // affecte (« *it* », 359.3.e.14) : le nombre n'est alors pas un fait du pas mais un
            // fait de chaque membre, donc il se lit une fois par membre. L'écart avec la ligne
            // du dessous n'est pas un choix — une condition de plateau ou de source rend la même
            // réponse à chaque membre, et la relire N fois poserait N fois la même question.
            //
            // **Zéro occupant au corpus** : les six cartes fusionnées désignent une cible unique.
            // La branche est écrite parce que la grammaire SAIT l'écrire — un `determiner: each`
            // porte un `bindingId` comme n'importe quelle cible — et que sans elle le sujet
            // vaudrait `null`, c'est-à-dire « la condition est fausse » sans que rien ne le dise.
            //
            // 418 — une STAT liée n'y passe PAS, et c'est la même règle lue à l'endroit : ce
            // qu'elle nomme est **celui qui frappe** et non un membre de l'ensemble visé, donc
            // « *deal damage equal to its Might to each enemy unit* » lirait la Might de chaque
            // victime au lieu de celle du frappeur ({@see DerivedAmount} `#par-membre`).
            if ($step->eachRequirement !== null && $step->derivedAmount->readsEachAffectedObject()) {
                $this->eachOf($game, $seatIndex, $step, $step->eachRequirement, $sourceInstanceId, $purpose, $facts, $eachLocation, $targets);

                return;
            }

            $read = $this->derived(
                $game,
                $seatIndex,
                $step->derivedAmount,
                $sourceInstanceId,
                // `DerivedAmount` `#lobjet-du-fait` (task-211) — l'objet que le fait nommait, porté par l'identité.
                $step->derivedAmount->readsEventObject
                    ? $identity->instanceId
                    : $this->conditionSubject($step->derivedAmount, $targets, $sourceInstanceId),
                $facts,
                $targets,
            );

            if ($read === null) {
                // 359.3.f.2.a — le référent n'a rien rendu (« *will return "null" and all
                // instructions related to it will be ignored* »), donc le pas est ignoré au lieu
                // d'être exécuté sur un nombre inventé. C'est la 359.3.e.6 lue depuis l'autre bout.
                return;
            }

            $step = $step->withResolvedAmount($read);
        }

        // 355.10.d — l'instruction décrit un ENSEMBLE, donc elle s'applique à chacun de ses membres
        // (`#chacun`). Le reste du chemin est celui d'un pas ordinaire, une fois par objet.
        if ($step->eachRequirement !== null) {
            // 808.1.d.3 (task-222) — la Location notée voyage seule (`#ici-apres-la-mort`), jamais le fait entier : les
            // lecteurs de faits par membre gardent la lecture d'avant.
            $this->eachOf($game, $seatIndex, $step, $step->eachRequirement, $sourceInstanceId, $purpose, atLocation: $eachLocation, chosen: $targets, notedSourceLocation: $facts->at());

            return;
        }

        // 412.1 — le ou les sièges RESPONSABLES de la Game Action, qui ne sont pas toujours le
        // contrôleur de la résolution ({@see EffectStep} `#qui-accomplit`). Résolus ici, une fois,
        // et passés à la place du contrôleur aux effets que la 412.1 laisse accomplir par un autre
        // — partout ailleurs la liste tient le seul contrôleur.
        // <a id="jusqu-a-n-est-un-each-sur-les-designees"></a>
        // 355.13 — une clause « *up to N* » a fait désigner de zéro à N objets à l'étape 2, et
        // l'instruction s'applique à **chacun** : c'est l'exécution d'un `each` (`#chacun`) sur une
        // population que le contrôleur a choisie au lieu d'une que le filtre décrit. Zéro objet
        // fait donc exactement ce que le texte dit — rien, sans erreur —, et le pas n'est pas
        // « ignoré » au sens de la 359.3.e.6 : il n'avait aucune cible à perdre.
        // 434 (task-168) — les DEUX désignations se lisent ensemble (`#echanger`).
        if ($step->effect instanceof ModifierInstruction && $step->effect->swapsTheTwo) {
            $this->swap($game, $step, $step->effect, $multi[$step->boundToStep ?? $index] ?? [], $sourceInstanceId);

            return;
        }

        $designated = $step->requirement?->maximum === null
            ? [$chosen]
            : ($multi[$step->boundToStep ?? $index] ?? []);

        // <a id="n-des-crees"></a>
        // 359.3.e.14 / 355.10.d (task-170) — « *ready TWO OF THEM* » : jusqu'à `amount` des objets
        // que le rang lié a CRÉÉS (`RiftboundEffectCompiler` `#n-des-tokens-crees`), identiques, donc
        // les premiers.
        if ($step->atMostOfBound !== null && $step->boundToStep !== null) {
            $designated = array_slice($multi[$step->boundToStep] ?? [], 0, $step->atMostOfBound);
        }

        // <a id="la-somme-relue"></a>
        // 355.11.b — « *If the group of targets no longer collectively fulfill the targeting
        // restriction as the spell or ability resolves* », son contrôleur choisit un sous-ensemble
        // qui la remplit. **La boucle d'`execute()` s'arrête AVANT ce point** (task-175) et le
        // sous-ensemble est demandé ; un groupe qui ne tiendrait toujours pas ici (un appel direct,
        // sans item pour porter la question) est IGNORÉ en entier (359.3.e.6), jamais réduit à la
        // place du joueur (ADR 0006).
        if ($step->requirement?->constrainsTheGroup() === true
            && !$this->groupStillHolds($game, $step->requirement, $designated)
        ) {
            return;
        }

        // 479.1 (task-181) — « *They become copies of me* » : chaque objet du rang lié devient la copie
        // de la source (`CopyInstruction`, `CopyOf` `#la-copie-est-une-caracteristique-derivee`).
        if ($step->effect instanceof CopyInstruction) {
            $this->becomeCopies(
                $game,
                array_merge(...array_map(static fn (int $rank): array => $multi[$rank] ?? [], $step->effect->ofSteps)),
                // 479.1 (task-186) — `CopyInstruction` `#une-autre-source` : l'objet qu'un rang a désigné.
                $step->effect->sourceStep === null ? $sourceInstanceId : ($targets[$step->effect->sourceStep] ?? null),
            );

            return;
        }

        // 421.1 / 197 (task-181) — « *play a Sprite THERE* » : la case est la Location que le Move du
        // fait a quittée, une coordonnée du FAIT comme celle d'en dessous (`CreatedToken`
        // `#la-ou-le-move-est-parti`). Un fait sans origine fait ignorer l'instruction (359.3.e.6).
        if ($step->token?->atTheMoveOrigin === true) {
            $there = $facts->movedFrom();

            if ($there !== null) {
                $this->createTokens(
                    $game,
                    $seatIndex,
                    $step,
                    str_starts_with($there, ZoneId::Base->value . ':') ? PlayLocation::base() : PlayLocation::fromId($there),
                );
            }

            return;
        }

        // 383.4.c / 383.4.d (task-208) — « *play a … token THERE* » sous une conquête ou une tenue : le Battlefield objet
        // du fait (`CreatedToken` `#la-ou-le-fait-a-eu-lieu`). Parti du Board : l'instruction est ignorée (359.3.e.6).
        if ($step->token?->atTheEventBattlefield === true) {
            $there = self::battlefieldIndexOfInstance($game, $identity->instanceId);

            if ($there !== null) {
                $this->createTokens($game, $seatIndex, $step, PlayLocation::battlefield($there));
            }

            return;
        }

        // 355.5 / 440.2.c (task-210) — « *Play three … tokens THERE* » : le Battlefield qu'un rang antérieur a désigné
        // (`CreatedToken` `#au-battlefield-designe`). Parti du Board : l'instruction est ignorée (359.3.e.6).
        if ($step->token?->atTheDesignatedBattlefieldOfStep !== null) {
            $there = self::battlefieldIndexOfInstance($game, $targets[$step->token->atTheDesignatedBattlefieldOfStep] ?? null);

            if ($there !== null) {
                $this->createTokens($game, $seatIndex, $step, PlayLocation::battlefield($there));
            }

            return;
        }

        // 421.1 / 383.4.a — « *moved WITH IT* » : la destination est une coordonnée du FAIT, que
        // seul ce rang connaît ({@see EffectStep} `#avec-lobjet-du-fait`).
        if ($step->movesWithEventObject) {
            $this->moveWithEventObject($game, $step, $chosen, $sourceInstanceId, $identity, $facts, $seatIndex);

            return;
        }

        // 421.1 — « *Move me to its location and it to my original location* » ({@see EffectStep}
        // `#echanger-avec-la-source`).
        if ($step->exchangesWithSource) {
            $this->exchangeWithSource($game, $chosen, $sourceInstanceId, $seatIndex);

            return;
        }

        // 421.1 (task-192) — « *move each to the other's location* » ({@see EffectStep} `#echanger-deux-designes`).
        if ($step->exchangesWithStep !== null) {
            $this->exchangeTwoDesignated($game, $step, $chosen, $targets[$step->exchangesWithStep] ?? null, $seatIndex);

            return;
        }

        // 448.1 / 355.15 — « *at its destination* » : la Location de l'objet qu'un AUTRE rang a
        // désigné ({@see EffectStep} `#la-ou-est-lobjet-designe`).
        if ($step->movesToLocationOfStep !== null) {
            $this->moveToWhereTheDesignatedIs($game, $step, $chosen, $sourceInstanceId, $targets[$step->movesToLocationOfStep] ?? null, $seatIndex, $facts);

            return;
        }

        // 417.5 (task-175) — plusieurs cartes désignées recyclées EN MÊME TEMPS : celles d'un Trash
        // entrent sous le Main Deck de leur propriétaire en un acte, ordre aléatoire (`#recycler-une-cible`).
        if ($step->effect === ExecutableEffect::Recycle && $step->boundToStep === null
            && $step->requirement !== null && count($designated) > 1
        ) {
            $this->recycleTargets($game, $designated);

            return;
        }

        // 417.5 / 417.1.c (task-182) — « *Choose up to 3 cards from opponents' trashes. Their owners
        // recycle them* » (`Disposal Order`) : le recyclage REDIT les cartes que le rang lié a
        // désignées, toutes ensemble, chacune sous le Main Deck de son propriétaire.
        if ($step->effect === ExecutableEffect::Recycle && $step->boundToStep !== null
            && count($multi[$step->boundToStep] ?? []) > 1
        ) {
            $this->recycleTargets($game, $multi[$step->boundToStep]);

            return;
        }

        foreach ($this->responsibleSeats($game, $seatIndex, $step, $targets, $identity) as $seat) {
            foreach ($designated as $object) {
                // 370.1.b / 355.9 (task-197) — `#remplacer-ce-qui-me-choisit`.
                if ($this->replacedForTheChosen($game, $step, $object, [...$targets, ...$multi])) {
                    continue;
                }

                // 370.1.b / 355.9 / 372 (task-207) — `#amplifier-un-moins`.
                $amplified = $this->amplifiedForTheChosen($game, $seatIndex, $step, $object, [...$targets, ...$multi], $address);

                $this->apply($game, $seat, $amplified, $object, $sourceInstanceId, $purpose, $address, $index, $facts);
            }
        }
    }

    /**
     * <a id="remplacer-ce-qui-me-choisit"></a>
     * **370.1.b / 370.1.c / 355.9 — l'instruction qualifiante est-elle REMPLACÉE par la carte qu'elle vise ?**
     * (`Gangplank, Naval`, task-197, {@see ChosenReplacement} `#remplacer-ce-qui-me-choisit`).
     *
     * Avant que l'instruction n'agisse (370.1.c) : un Stun, un modificateur de Might négatif ou un retour en main
     * dont l'objet est sur le Board et figure parmi les désignations de l'item (« *a spell or ability that chooses
     * me* », 355.9) ; la carte porte un Replacement de cette instruction, actif (828.1.c pour une Dependent
     * Ability). L'instruction ne s'exécute pas, et le `+N [M]` est posé à sa place, la source du Replacement
     * étant la carte elle-même. Un plateau monté sans corpus ne remplace rien.
     *
     * @param array<int|string, mixed> $designations les désignations de l'item, tous rangs confondus
     */
    private function replacedForTheChosen(Boardgame $game, EffectStep $step, ?string $object, array $designations): bool
    {
        $instruction = match (true) {
            $step->effect === ExecutableEffect::Stun => ChosenInstruction::Stun,
            $step->effect === ExecutableEffect::Return => ChosenInstruction::ReturnToHand,
            $step->effect instanceof ModifierInstruction && $step->effect->layer === EffectLayer::Arithmetic
                && $step->effect->operation === ModifierOperation::Decrease => ChosenInstruction::MightReduced,
            default => null,
        };
        $card = $object === null || $instruction === null || $this->printed === null ? null : $game->findCard($object);

        if ($card === null || !$card->zone()->isOnBoard() || !in_array($object, self::flattened($designations), true)) {
            return false;
        }

        foreach ($this->printed->chosenReplacements($card->cardId) as $replacement) {
            if ($replacement->replaces($instruction) && (!$replacement->requiresEmpowered || $card->isEmpowered())) {
                $game->addActiveEffect(new ActiveEffect(
                    $card->instanceId,
                    $card->instanceId,
                    EffectLayer::Arithmetic,
                    ModifierOperation::Increase,
                    $replacement->mightIncrease,
                    $replacement->duration,
                ));

                return true;
            }
        }

        return false;
    }

    /**
     * <a id="amplifier-un-moins"></a>
     * **370.1.b / 370.1.c / 355.9 / 372 — l'instruction qualifiante est-elle AMPLIFIÉE par une passive de son
     * contrôleur ?** (`Mel, Newly Awakened`, task-207, {@see MightReductionAmplifier} `#amplifier-un-moins`).
     *
     * Avant que l'instruction n'agisse (370.1.c) : un modificateur de Might négatif (479.4) dont l'objet est une
     * Unit du Board et figure parmi les désignations de l'item (« *a unit it chooses* », 355.9 — un membre d'un
     * `each` n'a pas été choisi). Le montant devient le montant imprimé plus chaque amplificateur actif des objets
     * que le contrôleur de l'item contrôle ({@see MightReductionAmplification} `#deux-sources-deux-remplacements`),
     * et c'est CE montant que le snapshotting de la 479.4.b borne ensuite (`#snapshot`). Le pas est rendu tel quel
     * partout ailleurs, et sur un plateau monté sans corpus.
     *
     * @param array<int|string, mixed> $designations les désignations de l'item, tous rangs confondus
     */
    private function amplifiedForTheChosen(
        Boardgame $game,
        int $seatIndex,
        EffectStep $step,
        ?string $object,
        array $designations,
        ?EffectAddress $address,
    ): EffectStep {
        $card = $object === null || $this->printed === null ? null : $game->findCard($object);

        if ($card === null || !$step->effect instanceof ModifierInstruction
            || $step->effect->layer !== EffectLayer::Arithmetic || $step->effect->operation !== ModifierOperation::Decrease
            || $step->derivedAmount?->readsModifiedObject === true || !$card->zone()->isOnBoard()
            || !in_array('unit', $this->printed->cardTypesOf($card), true)
            || !in_array($object, self::flattened($designations), true)
        ) {
            return $step;
        }

        $additional = (new MightReductionAmplification($this->printed))
            ->additionalFor($game, $seatIndex, byAbility: $address?->abilityIndex !== null);

        return $additional === 0 ? $step : $step->withResolvedAmount((int) $step->amount + $additional);
    }

    /**
     * @param array<int|string, mixed> $designations
     *
     * @return list<string>
     */
    private static function flattened(array $designations): array
    {
        $flat = [];

        foreach ($designations as $each) {
            foreach (is_array($each) ? $each : [$each] as $one) {
                if (is_string($one)) {
                    $flat[] = $one;
                }
            }
        }

        return $flat;
    }

    /**
     * <a id="qui-accomplit-cette-action"></a>
     * **412.1** — le ou les sièges qui accomplissent ce pas, le contrôleur par défaut.
     *
     * ```
     * 412.1.   Game Actions may be the responsibility of up to one player. The player that
     *          performs the Game Action is responsible for it.
     * 303.2.a. If one or more game actions … are activated simultaneously, then Turn Order is
     *          referenced to organize the sequence of actions, starting with the current Turn
     *          Player.
     * ```
     *
     * **Une liste et non un entier, pour une seule des trois formes** : « *each player channels 1
     * rune* » (`The Papertree`) est le seul rôle du corpus dont le responsable ne soit pas unique,
     * et la 303.2.a dit l'ORDRE — le Turn Player d'abord. Les deux autres rendent un siège chacune,
     * donc la boucle ne coûte rien à ce qui existait.
     *
     * **Le propriétaire se relit sur la `CardInstance` et jamais sur la zone** : la 127.1 en fait
     * une propriété que le changement de zone ne touche pas, donc `Retreat` peut rendre l'unité à
     * la main avant de demander à son propriétaire de channeler. Un objet introuvable retombe sur
     * le contrôleur, la stance d'`actingSeat()` — un aveu, jamais une exception.
     *
     * @param array<int, string> $targets 355.15 — les cibles figées, clefées par le rang du pas
     *
     * @return list<int>
     */
    private function responsibleSeats(
        Boardgame $game,
        int $seatIndex,
        EffectStep $step,
        array $targets,
        EventIdentity $identity = new EventIdentity(),
    ): array {
        if ($step->byEachSeat) {
            $turnPlayer = $game->turnPlayerIndex();

            return [$turnPlayer, 1 - $turnPlayer];
        }

        if ($step->ownerOfStep !== null) {
            $chosen = $targets[$step->ownerOfStep] ?? null;
            $card = $chosen === null ? null : $game->findCard($chosen);

            return [$card?->ownerIndex() ?? $seatIndex];
        }

        return [$step->actingSeat($seatIndex, $targets, $identity)];
    }

    /**
     * **359.3.e.11 (task-228) — combien des objets désignés à un rang l'instruction a réellement TUÉS** : ceux qui
     * ont rejoint un Trash (429.2.a). Un token tué y passe avant de cesser d'exister et reste noté (186.1,
     * `Boardgame` `#les-tokens-qui-ont-cesse`) ; un objet dont la mort a été remplacée, ou qui avait quitté le Board
     * avant ce rang (359.3.e.6), ne compte pas (`DelayedInstruction` `#le-compte-note`).
     *
     * @param list<string> $designated
     */
    private function killedAt(Boardgame $game, array $designated): int
    {
        $killed = 0;

        foreach ($designated as $instanceId) {
            $card = $game->findCard($instanceId);

            if ($card !== null && $card->zone() === ZoneId::Trash && $game->locationOf($instanceId) === null) {
                ++$killed;
            }
        }

        return $killed;
    }

    /**
     * <a id="inscrire-comment"></a>
     * **391.4 — inscrire la capacité retardée**, avec la RECETTE de ce qu'elle applique.
     *
     * ```
     * 391.4. The time that the Delayed Passive Ability applies will be recognized in the effect
     *        that initiates it.
     * ```
     *
     * **L'adresse vient de l'effet qui résout et le rang de cette boucle** : les deux ensemble
     * suffisent à retrouver le nœud plus tard ({@see \App\Plugin\Riftbound\Game\Delayed\DelayedAbility}
     * `#la-recette`), et c'est pourquoi rien de compilé n'est stocké.
     *
     * **Une adresse absente LÈVE**, la stance du `default` de `performEngineStep()` : un appelant
     * interne qui fabriquerait un pas `delayed` sans dire d'où il vient inscrirait une entrée que
     * personne ne saurait relire — c'est-à-dire une capacité muette, pire qu'un plantage.
     *
     * @param array<int, string> $targets 355.15 — les cibles figées, clefées par le rang du pas
     */
    private function inscribe(
        Boardgame $game,
        int $seatIndex,
        DelayedInstruction $instruction,
        int $index,
        ?EffectAddress $address,
        array $targets,
        ?string $notedLocation = null,
    ): void {
        // 359.3.e.14 — le rang que l'inscription REGARDE, résolu en instance ici : le pas qui l'a
        // désigné n'existera plus quand l'entrée partira (393, {@see DelayedInstruction}
        // `#le-rang-surveille`).
        $boundTo = $instruction->watchesStep === null ? null : ($targets[$instruction->watchesStep] ?? null);

        // 359.3.e.14 — et le rang que l'effet retardé VISE, résolu de la même façon et au même
        // instant : une capacité retardée se recompile seule, donc ses `bindings` partent vides et
        // la liaison ne résoudrait plus rien ({@see DelayedInstruction} `#le-rang-vise`).
        // **Une cible partie rend `null` et l'entrée est inscrite quand même** : ce qu'elle vise a
        // pu disparaître, et la 359.3.e.6 fera ignorer l'instruction au moment venu — à la
        // différence de ce que la capacité SURVEILLE, sans quoi elle ne partirait jamais.
        $appliesTo = $instruction->appliesToStep === null
            ? null
            : ($targets[$instruction->appliesToStep] ?? null);

        $address ??= throw new \LogicException(
            'Rule 391.4: a delayed ability cannot be inscribed without the address of the effect that initiates it.',
        );

        if ($instruction->bound && $boundTo === null) {
            // 359.3.e.14.a — la liaison est morte : l'objet désigné a quitté le plateau entre le
            // pas qui l'a choisi et celui-ci. Inscrire l'entrée quand même la rendrait MUETTE —
            // elle surveillerait un objet que rien ne nomme —, donc rien n'est inscrit, ce qui est
            // exactement le résultat de la 359.3.e.6.
            return;
        }

        $game->addDelayedAbility(
            $seatIndex,
            $address,
            $index,
            $instruction->window,
            $instruction->quantifier,
            $instruction->bound ? $boundTo : null,
            $appliesTo,
            $notedLocation,
            // 391.2 (task-211) — `DelayedInstruction` `#n-fois` : le compte devient ce qu'il reste.
            $instruction->times,
        );
    }

    /**
     * <a id="chacun"></a>
     * **355.10.d — appliquer l'instruction à CHAQUE objet qu'elle décrit** (task-56).
     *
     * ```
     * 355.10.d.   It is programmatically selected based on its characteristics rather than chosen
     *             by the spell or ability's controller.
     * 355.10.d.1. This exception applies solely to objects for which no choice is ever possible.
     * ```
     *
     * **Aucune attente, aucun mistargeting.** Rien n'a été choisi (355.10.d), donc rien n'a pu
     * devenir illégal : la 359.3.e décrit ce qui arrive à une instruction dont les **cibles** ne
     * sont plus valides, et celle-ci n'en a aucune. Un ensemble **vide** fait donc exactement ce que
     * le texte dit — rien, sans erreur ({@see AffectedObjects} `#vide`).
     *
     * **L'ensemble est lu UNE fois, puis appliqué**, et le cas est réel : « *Kill all gear* » retire
     * du plateau ce qu'il vient d'énumérer, donc une itération paresseuse sauterait un objet sur
     * deux. Chaque application revérifie de toute façon que son objet est encore là
     * (`#ignorees`) — ce que ce moteur fait pour toute cible depuis la task-16 —, donc un objet
     * qu'un membre précédent aurait fait partir est simplement ignoré.
     *
     * **`$seatIndex` est le contrôleur de l'item**, jamais le joueur du tour : c'est lui que
     * « friendly » et « enemy » désignent (355.9.b, `TargetController` `#relatif`).
     *
     * @param array<int, string> $chosen 355.15 — les cibles figées de l'item
     */
    private function eachOf(
        Boardgame $game,
        int $seatIndex,
        EffectStep $step,
        TargetRequirement $requirement,
        ?string $sourceInstanceId,
        ?ResourcePurpose $purpose = null,
        EventFacts $facts = new EventFacts(),
        ?string $atLocation = null,
        // 355.15 (task-157) — la table figée, pour une borne qui compare à un objet désigné.
        array $chosen = [],
        ?string $notedSourceLocation = null,
    ): void {
        // 808.1.d.3 (task-222) — « *kill all other Bombs you control HERE* » sous un `[Deathknell]` : la source est au
        // Trash, donc « *here* » est la Location que sa mort a notée (`RiftboundTargetView` `#ici-apres-la-mort`) —
        // la population se balaie aux Battlefields et se borne à ce lieu-là, la forme de `#lensemble-dun-lieu`.
        $noted = $notedSourceLocation ?? $facts->at();

        if ($requirement->atSourceLocation && $atLocation === null && $sourceInstanceId !== null
            && $game->locationOfDesignated($sourceInstanceId) === null
            && $noted !== null && str_starts_with($noted, ZoneId::Battlefield->value . ':')
        ) {
            $requirement = $requirement->atANotedLocation();
            $atLocation = $noted;
        }

        $affected = $this->affected->matching($game, $seatIndex, $requirement, $sourceInstanceId, $chosen);

        // 355.10.b — l'ensemble est borné au Battlefield que le contrôleur vient de nommer
        // (`#lensemble-dun-lieu`). Le filtre est posé APRÈS le balayage et non dedans : la
        // contrainte décrit des OBJETS (355.9) et le lieu est une réponse de partie, donc la porter
        // dans `TargetRequirement` aurait mis un fait de partie dans une valeur de compilation.
        if ($atLocation !== null) {
            $affected = array_values(array_filter(
                $affected,
                static fn (CardInstance $card): bool => $game->locationOf($card->instanceId) === $atLocation,
            ));
        }

        // 370.1.a.2 / 415 (task-232) — « *Exhaust ALL friendly units* » (`Unchecked Power`) : UNE instruction, donc UN
        // acte d'épuisement, compté sur son dernier cri pour le siège qui agit (`Exhaust` `#un-acte`).
        if ($step->effect === ExecutableEffect::Exhaust) {
            Exhaust::act($game, array_values(array_filter(
                $affected,
                static fn (CardInstance $card): bool => $card->zone()->isOnBoard(),
            )), $seatIndex);

            return;
        }

        foreach ($affected as $card) {
            $applied = $step;

            // 359.3.f.4 / 355.10.d — `#lu-par-cible` : la condition parle du membre, donc elle se
            // lit sur LUI et le nombre peut différer d'un membre à l'autre.
            // 433.1 — un DOUBLE se lit aussi par membre, mais **plus bas** : c'est `modify()` qui a
            // la cible et le résolveur de couches sous la main (`#le-double`), donc le laisser
            // passer ici n'est pas un oubli mais le seul endroit où la Might soit lisible.
            if ($step->derivedAmount !== null && !$step->derivedAmount->readsModifiedObject) {
                $read = $this->derived(
                    $game,
                    $seatIndex,
                    $step->derivedAmount,
                    $sourceInstanceId,
                    $card->instanceId,
                    $facts,
                    $chosen,
                );

                if ($read === null) {
                    // 359.3.f.2.a — rien à lire pour CE membre : il est ignoré, les autres non.
                    continue;
                }

                $applied = $step->withResolvedAmount($read);
            }

            $this->apply($game, $seatIndex, $applied, $card->instanceId, $sourceInstanceId, $purpose);
        }
    }

    /**
     * <a id="le-sujet-dune-condition"></a>
     * **359.3.e.14 / 359.3.f.1** — l'objet dont la condition d'un montant parle, ou `null`.
     *
     * Les trois réponses sont celles que {@see DerivedAmount} `#le-sujet-dune-condition` décrit :
     * la cible figée d'un pas ANTÉRIEUR (355.15), la SOURCE de la capacité, ou rien du tout quand
     * la condition interroge le plateau (« *if you control 7 or more runes* ») ou le tour (304).
     *
     * @param array<int, string> $targets 355.15 — les cibles figées, clefées par le rang du pas
     */
    private function conditionSubject(DerivedAmount $derived, array $targets, ?string $sourceInstanceId): ?string
    {
        if ($derived->readsSource) {
            return $sourceInstanceId;
        }

        return $derived->subjectStep === null ? null : ($targets[$derived->subjectStep] ?? null);
    }

    /**
     * Le pas appliqué à **un** objet — celui qu'on a désigné, ou l'un de ceux qu'un `each` décrit.
     *
     * Extraite de `perform()` par la task-56, sans qu'une ligne de son corps ne change : c'est
     * exactement ce que ce moteur faisait déjà, appelé une fois de plus par membre de l'ensemble.
     * Elle ne reçoit **pas** la table de cibles — la cible lui arrive résolue, ce qui est ce qui
     * permet à un `each` de la lui donner N fois.
     */
    private function apply(
        Boardgame $game,
        int $seatIndex,
        EffectStep $step,
        ?string $chosen,
        ?string $sourceInstanceId,
        // 377.2.b — la borne d'usage du `[Add]` que ce pas porte, `null` partout ailleurs.
        ?ResourcePurpose $purpose = null,
        // 479.3.a (task-169) — l'adresse et le rang d'une capacité ACCORDÉE (`#accordee`).
        ?EffectAddress $address = null,
        int $index = 0,
        // 359.3.f.3.b (task-209) — la charge utile de l'item, où une capacité retardée porte le lieu NOTÉ
        // (`#le-lieu-dun-retarde`).
        EventFacts $facts = new EventFacts(),
    ): void {
        // 475 / 479.4 — un effet de couche ne « s'effectue » pas, il commence à s'appliquer
        // (`#modifier`). Le `instanceof` plutôt qu'un `case` de plus : les deux natures
        // d'instruction sont deux types, et un `match` sur l'une ne peut pas voir l'autre.
        if ($step->effect instanceof ModifierInstruction) {
            $this->modify($game, $step, $step->effect, $chosen, $sourceInstanceId, $address, $index, $seatIndex);

            return;
        }

        // `CompiledInstruction` a DEUX implémentations et pas trois (`#pourquoi-deux`) : celle
        // au-dessus, et le vocabulaire fermé des Game Actions. Une troisième serait du code moteur
        // qui s'est trompé, jamais un joueur qui a mal cliqué — d'où la `LogicException`, la
        // distinction que ce dépôt tient partout.
        $effect = $step->effect;

        if (!$effect instanceof ExecutableEffect) {
            throw new \LogicException(sprintf(
                'Rule 340.1: instruction "%s" is neither a Game Action nor a layered effect.',
                $effect->label(),
            ));
        }

        match ($effect) {
            // 414 — 414.4 avec son Burn Out, que `TurnDraw` séquence pour n'importe quel siège.
            ExecutableEffect::Draw => $this->draw->forSeat($game, $seatIndex, (int) $step->amount),

            // 735 — un tour de plus, pour le siège qui ACCOMPLIT (412.1), inséré dans la file que le
            // plateau porte ({@see Boardgame::insertAdditionalTurn()}, schéma 1.61).
            ExecutableEffect::TakeAdditionalTurn => $game->insertAdditionalTurn($seatIndex),

            // 431 — 431.4.b : « Players may also Channel runes when Game Effects direct them to do
            // so ». 431.2.a fait entrer les runes prêtes, la 431.2 laisse la carte stipuler
            // l'inverse ({@see EffectStep} `#letat-dentree-dune-rune`), et la 431.3 borne à ce que
            // le Rune Deck porte. Le siège est celui qui ACCOMPLIT l'action (412.1) : le contrôleur
            // par défaut, le PROPRIÉTAIRE de l'unité rendue pour « *its owner channels* » —
            // `perform()` a résolu lequel.
            // 431.4.b / 370.1.b (task-232) — par le point d'interception du Channel (`Channel` `#le-point-dinterception`).
            ExecutableEffect::Channel => $this->channel->forSeat(
                $game,
                $seatIndex,
                (int) $step->amount,
                $step->entersExhausted,
            ),

            // 441 — les N cartes du dessus du Main Deck partent au Trash, Burn Out compris
            // (441.4). Le siège est celui qui ACCOMPLIT l'action (412.1) : le contrôleur pour
            // « *When **you** play me, [Burn 2]* », le joueur DÉSIGNÉ pour « *They [Burn 1]* »
            // (`Blade Twirler`) — `perform()` a résolu lequel ({@see EffectStep} `#qui-accomplit`).
            ExecutableEffect::Burn => $this->burn($game, $seatIndex, $step, $index),

            // 730.1 — « *increase the value of XP marked on the Player* ». Le siège est celui du
            // CONTRÔLEUR de l'item qui résout, jamais le joueur du tour : c'est lui que la 823.1.c.1
            // nomme (« *my controller* »), et c'est déjà l'argument que reçoit cette méthode.
            ExecutableEffect::GainXp => $game->player($seatIndex)->addXp((int) $step->amount),

            // 194.1.c — « *Spells, Triggered Abilities and Activated Abilities that instruct them
            // to gain one or more points* ». Le siège est celui du CONTRÔLEUR de l'item qui résout,
            // ce que le compilateur a vérifié sur le champ `source` du nœud
            // (`RiftboundEffectCompiler` `#qui-gagne-le-point`) — ou le joueur DÉSIGNÉ quand la
            // carte en nomme un (412.1, « *choose an opponent. **They** score 1 point* »). La victoire, elle, reste constatée
            // par la 194.2 (« *in a cleanup* ») et par elle seule : ce pas ne finit aucune partie,
            // et il n'appelle rien de la 318 — la même frontière que la 321, qu'un test tient sur
            // le fichier lui-même.
            ExecutableEffect::GainPoint => $game->player($seatIndex)->addPoints((int) $step->amount),
            // 195 — la partie se termine sur le plateau, et `conclude` la constate
            // (`ExecutableEffect` `#par-conclude`).
            ExecutableEffect::WinGame => $game->winGame($seatIndex),

            // 425 — le seul handler de ce `match` dont la RÈGLE dise qu'il ne fait rien d'autre que
            // rendre une information publique (425.1.b) : rien ne bouge de zone (425.1.a.2), rien
            // n'est marqué, et le geste est un cri (`ExecutableEffect` `#ne-fait-rien`).
            ExecutableEffect::Reveal => $this->reveal($game, $seatIndex, $step, $index),

            // 437.1 — **inatteignable, et écrit quand même** : `execute()` s'arrête AVANT ce pas
            // (`#suspendre`), donc le geste appartient à la réponse (`RiftboundPlayCardAction::
            // chooseDiscard()`, un Recycle par carte désignée). Le `case` existe pour que le
            // `match` reste exhaustif : l'y omettre rendrait la prochaine addition muette.
            ExecutableEffect::Predict => throw new \LogicException(
                'Rule 437.1: predict suspends the resolution, it is never performed by the loop.',
            ),

            ExecutableEffect::Exhaust => $this->setExhausted($game, $step, $chosen, true, $seatIndex),
            ExecutableEffect::Ready => $this->readyTarget($game, $step, $chosen, $sourceInstanceId),
            ExecutableEffect::DealDamage => $this->dealDamage($game, $seatIndex, $step, $chosen, $sourceInstanceId),
            ExecutableEffect::Heal => $this->heal($game, $step, $chosen),
            ExecutableEffect::Kill => $this->kill($game, $step, $chosen, $sourceInstanceId),
            // 428.4.a — « *only … when Game Effects direct them to do so* » : ce bras EST la seule
            // direction que ce moteur connaisse.
            ExecutableEffect::Banish => $this->banish($game, $step, $chosen, $sourceInstanceId),
            // 439 / 439.7.b (task-179) — `ExecutableEffect` `#replace` : la source (« *replace THIS* »)
            // ou l'objet du fait (« *replace THAT battlefield* »), et un pas sans jeton est le Swap
            // Back. Un objet parti, ou qui n'est pas un lieu, ignore l'instruction (359.3.e.6).
            ExecutableEffect::Replace => $this->replace($game, $seatIndex, $step, $step->onSource ? $sourceInstanceId : $chosen),
            ExecutableEffect::Buff => $this->buff($game, $seatIndex, $step, $chosen, $sourceInstanceId),
            ExecutableEffect::Attach => $this->attach($game, $seatIndex, $step, $chosen, $sourceInstanceId),
            // 436.1 — détacher de son Top-Most COURANT (« *detach it* ») ; le Top-Most nommé passe
            // par `#lier-deux-designes`, avant ce `match`.
            ExecutableEffect::Detach => $this->onBoard($game, $step, $chosen)?->attachTo(null),
            ExecutableEffect::Empower => $this->empower($game, $seatIndex, $step, $chosen, $sourceInstanceId),
            ExecutableEffect::Disempower => $this->disempower($game, $step, $chosen, $sourceInstanceId),
            ExecutableEffect::Stun => $this->stun($game, $seatIndex, $step, $chosen),

            // 426.1 — l'item ciblé quitte la Chain et sa carte va au Trash (426.1.a.1), ou au
            // Bannissement s'il avait été joué pour son `[Flow]` (829.1.b.1). Une cible disparue
            // est ignorée (359.3.e.6), donc le booléen rendu n'est pas lu.
            ExecutableEffect::Counter => $this->counter->perform(
                $game,
                (string) ($step->targetInstanceId ?? $chosen),
                $step->requirement?->includesAbilities === true,
            ),
            ExecutableEffect::Return => $this->returnToHand($game, $step, $chosen, $sourceInstanceId),
            // 451 — la forme DÉRIVÉE seulement : `execute()` s'arrête avant ce pas quand la carte
            // ne dit pas où (`#suspendre`), et c'est `moveToChosenLocation()` que la réponse
            // appelle. Le refus est bruyant plutôt que muet, la stance du `Predict` ci-dessus.
            ExecutableEffect::Move => match (true) {
                // 144.4.b (task-160) — « *to or from its base* » depuis un Battlefield : la Base, sans
                // question (`#vers-ou-depuis-sa-base`).
                $step->movesToOrFromBase => $this->moveToBase($game, $step, $chosen, $sourceInstanceId, null, $seatIndex),
                // 451.1 (task-169) — « *to YOUR base* » (`EffectStep` `#vers-ta-base`).
                $step->movesToControllersBase => $this->moveToBase($game, $step, $chosen, $sourceInstanceId, $seatIndex, $seatIndex),
                $step->choosesLocation => throw new \LogicException(
                    'Rule 451.1: a Move with no written Destination suspends, it is never performed by the loop.',
                ),
                // 359.3.f.1 — « *to here* » : la seconde destination DÉRIVÉE, relue sur la source
                // au moment de l'exécution (`#ici-est-la-destination`).
                $step->derivesDestinationFromSource() => $this->moveToSourceLocation(
                    $game,
                    $step,
                    $chosen,
                    $sourceInstanceId,
                    $facts,
                    $seatIndex,
                ),
                // 466.2.c — « *there* » : la TROISIÈME destination dérivée, relue sur le Showdown
                // courant au moment de l'exécution (`#la-ou-lon-defend`).
                $step->movesToDefendedBattlefield => $this->moveToDefendedBattlefield(
                    $game,
                    $step,
                    $chosen,
                    $sourceInstanceId,
                    $seatIndex,
                    $facts,
                ),
                default => $this->moveToBase($game, $step, $chosen, $sourceInstanceId, null, $seatIndex),
            },

            // 440 — le descripteur a été résolu à la COMPILATION (`CreatedToken`), donc il ne reste
            // ici que le geste et la CASE. Les trois lectures de la 440.2 sont celles du `move`
            // juste au-dessus, dans le même ordre et pour les mêmes raisons
            // (`RiftboundEffectCompiler` `#ou-le-token-arrive`).
            ExecutableEffect::CreateObject => match (true) {
                // 440.2.b.1 — la case est une question : `execute()` s'arrête avant ce pas, et
                // c'est `createTokenAtChosenLocation()` que la réponse appelle. Bruyant plutôt que
                // muet, la stance du `Predict` et du `Move` ci-dessus.
                $step->choosesLocation => throw new \LogicException(
                    'Rule 440.2.b.1: a Create with no written Location suspends, it is never performed by the loop.',
                ),
                // 359.3.f.1 — « *here* » : la Location de la SOURCE, relue à l'exécution
                // (`#ici-est-la-case`).
                $step->derivesDestinationFromSource() => $this->createTokenHere(
                    $game,
                    $seatIndex,
                    $step,
                    $sourceInstanceId,
                ),
                // 440.2.b — rien n'est spécifié, ou la carte écrit la Base : la zone que le type
                // appelle (359.2.d).
                default => $this->createTokens($game, $seatIndex, $step, PlayLocation::base()),
            },

            // 430.1 — voir `EffectStep` `#resource` : le nombre est `$step->amount`, la ressource
            // et son domaine (`null` pour de l'Energy) sont les deux champs que ce seul effet
            // porte. `RiftboundEffectCompiler::addResourceCredit()` a déjà validé le couple, donc
            // le constructeur d'`AddAbility` ne peut pas lever ici.
            ExecutableEffect::AddResource => $this->addWithItsBonus(
                $game,
                $seatIndex,
                // 377.2.b — la borne voyage avec le crédit : un `[Add]` fléché écrit dans une
                // POCHE et jamais dans le pool libre ({@see CompiledEffect} `#la-poche`).
                new AddAbility((string) $step->resource, $step->domain, (int) $step->amount, $purpose),
                $sourceInstanceId,
            ),

            // 423 — **inatteignable, et bruyant plutôt que muet.** `execute()` s'arrête avant
            // d'appeler `perform()` sur une instruction qui fait choisir (`#suspendre`), et le
            // geste est fait par la réponse (`PlayCard::discard()`), une carte à la fois. Un
            // appelant interne qui passerait un pas de défausse ici défausserait une carte que
            // personne n'a désignée — exactement le choix pré-fait que la 423.1.a interdit.
            // 425.3.a — la SECONDE forme, et la seule qui arrive ici : « *Choose a card from it,
            // and they discard that card* ». La carte a été désignée à l'étape 2 (355.5, 355.12),
            // donc rien n'est demandé et le geste s'exécute comme n'importe quel autre. Le siège est
            // celui qui ACCOMPLIT l'action (412.1) — le propriétaire de la main, pas le contrôleur
            // de la résolution ({@see EffectStep} `#designee-ou-choisie`).
            // 423.1 — la TROISIÈME forme, et la seconde qui arrive ici : « *Each player discards
            // their hand* ». Il n'y a rien à choisir (423.1.a), donc rien à demander et rien à
            // suspendre ({@see EffectStep} `#la-main-entiere`).
            ExecutableEffect::Discard => $step->discardsWholeHand
                ? $this->discardWholeHand($game, $seatIndex)
                : $this->discardChosen($game, $seatIndex, $step, $chosen),

            // 420.3 — **inatteignable, et bruyant plutôt que muet**, la stance du `Predict` et du
            // `Discard` ci-dessus : `execute()` s'arrête AVANT ce pas (`#jouer-sarrete-aussi`), et
            // le geste est fait par `PlayCard`. Le `case` existe pour que le `match` reste
            // exhaustif.
            ExecutableEffect::Play => throw new \LogicException(
                'Rule 420.3: playing a card is a Process of Play, it is never performed by the loop.',
            ),

            // 417 — « *Then recycle the rest* » : ce qui reste des N cartes regardées
            // (`#recycler-le-reste`).
            // 417 / 425.3.a (task-154) — « *recycle THAT card* » : la carte que le rang lié a
            // désignée dans une main révélée (`#recycler-la-carte-designee`).
            ExecutableEffect::Recycle => match (true) {
                // 417.1.a / 355.10.d (task-213) — « *recycle ME* » (`Elnuk Herd`) : la source, sous le Main Deck de
                // son propriétaire, par le geste d'un objet du Board désigné ; partie du Board, rien (359.3.e.6).
                $step->onSource => $this->recycleTheSource($game, $sourceInstanceId, $index),
                $step->boundToStep !== null => $this->recycleDesignated($game, $chosen),
                // 417.1 (task-156) — une carte DÉSIGNÉE à l'étape 2 (`#recycler-une-cible`).
                $step->requirement !== null => $this->recycleTarget($game, $chosen),
                // 417.1.b / 355.10.d (task-210) — un membre d'un ENSEMBLE de runes (« *recycle all your runes* »,
                // `RiftboundEffectCompiler` `#recycler-ses-runes`), recyclé comme une rune désignée.
                $step->eachRequirement !== null => $this->recycleTarget($game, $chosen),
                default => $this->recycleTheRest($game, $seatIndex, $step, $chosen, $index),
            },

            // 108 / 124 — la carte change de zone (`#changer-de-zone`).
            ExecutableEffect::PlaceInZone => $this->placeInZone($game, $seatIndex, $step, $chosen, $sourceInstanceId),

            // 189 — le contrôleur de l'objet devient le siège qui ACCOMPLIT l'action (412.1) : le
            // contrôleur de la résolution, ou le joueur DÉSIGNÉ quand la carte en nomme un
            // (`ExecutableEffect` `#le-nouveau-controleur-est-lacteur`). `responsibleSeats()` a déjà
            // résolu lequel, donc ce handler n'a personne à deviner.
            ExecutableEffect::GainControl => $this->setController($game, $step, $chosen, $sourceInstanceId, $seatIndex),

            // 189 / 127.1 — et le même verbe à l'envers : le contrôle revient au PROPRIÉTAIRE, la
            // seule association qu'un changement de contrôle n'ait jamais touchée
            // (`ExecutableEffect` `#lose-control`). Le siège qui accomplit ne décide de rien ici —
            // ce qu'on rend est écrit sur l'objet.
            ExecutableEffect::LoseControl => $this->setController($game, $step, $chosen, $sourceInstanceId, null),

            // 457 — l'objet retourne à la Base de son CONTRÔLEUR, qu'un `gain_control` du rang
            // précédent vient parfois de changer. Ce n'est PAS un Move (458) : aucun
            // `move_completed`, et aucune des lectures d'après-déplacement
            // ({@see \App\Plugin\Riftbound\Game\Action\Recall} `#ce-nest-pas-un-move`).
            ExecutableEffect::Recall => $this->recallTarget($game, $step, $chosen, $sourceInstanceId),

            // 702.2.b — `ExecutableEffect` `#spend-buff` : il n'existe qu'en coût qui DÉSIGNE, payé
            // par `payCostGate()`. Une instruction nue est refusée à la compilation, donc y arriver
            // serait du code moteur qui a perdu le fil.
            ExecutableEffect::SpendBuff => throw new \LogicException(
                'Rule 702.2.b: a buff is spent as a designating cost, never as a bare instruction.',
            ),

            // 438.1.b.1 — un Prevent Value posé sur l'unité, pour le tour (`ExecutableEffect` `#prevent`).
            ExecutableEffect::PreventDamage => $this->preventOn($game, $step, $chosen, $sourceInstanceId),
        };
    }

    /**
     * <a id="un-cri-par-acte"></a>
     * **441.1 — les N cartes du dessus du Main Deck partent au Trash, puis le fait est crié UNE
     * fois.**
     *
     * ```
     * 441.1.a. "When you burn" abilities or other Triggered Abilities that trigger on burning are
     *          executed after burning has occurred.
     * ```
     *
     * **Un cri par ACTE et non par carte** — la forme du Reveal (`GameEvent::Reveal`
     * `#une-fois-pour-n-cartes`) et pour la même raison : la 441.2 décrit **une** action qui
     * déplace X cartes, donc X événements feraient partir X fois une écoutante qui ne compare aucun
     * identifiant. `Forgotten Relic` écrit « *when you burn a unit **this way*** », c'est-à-dire
     * une lecture des cartes **de cet acte** : elles voyagent en participants.
     *
     * **Un Burn Out au milieu ne coupe pas l'acte en deux** (441.4) : le règlement décrit un Burn
     * interrompu par un Burn Out, pas deux Burns, donc l'événement unique porte les cartes des deux
     * segments (`Burn` `#la-forme-de-la-pioche`).
     *
     * **Un deck ET un trash vides ne crient rien** : sans carte déplacée, un événement dirait
     * qu'un Burn a eu lieu là où rien n'a bougé — l'aveu que `EmittedEvent` `#a-quoi` refuse
     * partout ailleurs, et la stance du Reveal sur un deck vide.
     *
     * **Le Burn Out qu'il a pu provoquer n'est PAS un événement de plus** : `burn_out` n'est écouté
     * par aucune carte du corpus, et en inventer un serait la machinerie sans entrée que ce dossier
     * refuse. La partie peut en revanche être **finie** à la sortie (432.3.c.1), ce dont `Burn`
     * s'est déjà chargé.
     *
     */
    private function burn(Boardgame $game, int $seatIndex, EffectStep $step, int $index): void
    {
        $burned = $this->burnAsCost($game, $seatIndex, (int) $step->amount);

        // 388.1 (task-198) — « *When you burn a unit THIS WAY* » : les cartes de ce rang, notées sur l'item
        // qui résout (`ChainItem` `#les-cartes-brulees`).
        if ($burned !== []) {
            $game->topChainItem()?->recordBurned($index, array_map(static fn (CardInstance $card): string => $card->instanceId, $burned));
        }
    }

    /**
     * **441.1 / 441.1.a — brûler N cartes et le crier une fois**, pour un effet comme pour un coût de base
     * (`PlayCard` `#bruler-pour-payer`, task-197) : un seul site, donc un seul cri.
     */
    /** @return list<CardInstance> les cartes brûlées */
    public function burnAsCost(Boardgame $game, int $seatIndex, int $amount): array
    {
        $burned = $this->burn->perform($game, $seatIndex, $amount)['burned'];

        if ($burned === []) {
            return [];
        }

        $game->emit(new EmittedEvent(
            GameEvent::Burn,
            $seatIndex,
            null,
            array_map(static fn (CardInstance $card): string => $card->instanceId, $burned),
        ));

        return $burned;
    }

    /**
     * **425.1 — présenter les N cartes du dessus du Main Deck, et rien d'autre.**
     *
     * ```
     * 425.1.     Revealing is the act of presenting a card to all players from a zone that one or
     *            more players do not have access to the information of.
     * 425.1.a.2. Cards remain in the zone they are being Revealed from.
     * 425.1.b.   Unless otherwise described, Revealed cards do nothing else beyond become
     *            temporarily known information to all players.
     * ```
     *
     * **Le dessus du deck est la FIN de la liste**, lue à l'envers — la même lecture que
     * `RiftboundPredictChoice::topOf()`, et la seule qui rende « la carte du dessus d'abord ».
     * `array_slice` avec une longueur plus grande que le deck rend ce qu'il y a, ce qui est la
     * réponse : on présente ce qu'on a.
     *
     * **Un deck vide ne crie pas.** Un événement dont la liste de participants serait vide dirait
     * « une révélation a eu lieu » là où rien n'a été présenté — l'aveu que `EmittedEvent`
     * `#a-quoi` refuse partout ailleurs.
     */
    /** 355.9.a / 199.1 (task-208) — la position du Battlefield dont la carte est cette instance, ou `null`. */
    private static function battlefieldIndexOfInstance(Boardgame $game, ?string $instanceId): ?int
    {
        foreach ($instanceId === null ? [] : $game->battlefields() as $index => $battlefield) {
            if ($battlefield->card->instanceId === $instanceId) {
                return $index;
            }
        }

        return null;
    }

    private function reveal(Boardgame $game, int $seatIndex, EffectStep $step, int $index): void
    {
        if ($step->amount === null) {
            $this->revealHand($game, $seatIndex);

            return;
        }

        $deck = $game->player($seatIndex)->mainDeck->cards();

        // UN événement pour les N cartes (`GameEvent::Reveal` `#une-fois-pour-n-cartes`), par le passage
        // obligé ({@see RevealFromDeck} `#le-passage-oblige`) : la 425.3 décrit UNE action.
        $top = array_reverse(array_slice($deck, -max(1, (int) $step->amount)));
        $this->revealFromDeck->reveal($game, $seatIndex, $top, $index);
    }

    /**
     * <a id="changer-de-zone"></a>
     * **108 / 124 — envoyer la carte désignée dans la zone que l'instruction nomme** (task-129).
     *
     * Le geste et le propriétaire de la zone d'arrivée vivent dans {@see PlaceInZone} ; ce qui se
     * décide ICI est **quelle carte**, et il y a deux réponses (`CardPlacement`
     * `#deux-facons-de-nommer-la-carte`) :
     *
     * - celle qu'un `reveal` vient de présenter, restée sur le dessus du Main Deck (425.1.a.2) —
     *   `Pakaa Protector` et `Ravenbloom Conservatory`, lues par `topOfMainDeck()` comme la
     *   condition qui les précède ;
     * - celle que la 355.9.a a fait DÉSIGNER, partout ailleurs.
     *
     * **Le siège lu est celui qui ACCOMPLIT** (412.1) et non le contrôleur de la résolution : c'est
     * ce que `responsibleSeats()` a déjà résolu quand ce bras s'exécute, donc « le dessus de SON
     * deck » suit le joueur que la carte nomme. Une carte absente laisse l'instruction ignorée
     * (359.3.e.2), le `null` que `#ignorees` traite partout ailleurs, et le booléen rendu par le
     * geste n'est pas lu pour la même raison que celui de {@see ReturnToHand}.
     */
    private function placeInZone(
        Boardgame $game,
        int $seatIndex,
        EffectStep $step,
        ?string $chosen,
        ?string $sourceInstanceId,
    ): void {
        $placement = $step->placement;

        if ($placement === null) {
            // `EffectStep` `#coherence` le refuse à la construction : ce bras dit que le contrat a
            // été contourné, jamais qu'une carte est mal écrite.
            throw new \LogicException('Rule 124: a place_in_zone step carries a destination.');
        }

        // 428.3 (task-186) — « *put each in its trash* » : ce que la source a banni, chacune dans la
        // zone de SON propriétaire ({@see CardPlacement} `#bannies-avec-moi`).
        if ($placement->eachBanishedWithTheSource) {
            if ($sourceInstanceId === null || $this->printed === null) {
                return;
            }

            foreach (BanishedWithTheSource::banishedBy($game, $sourceInstanceId, $this->printed, $placement->banishedType) as $banished) {
                $this->placeInZone->perform($game, $banished, $placement->destination);
            }

            return;
        }

        if ($placement->fromTopOfMainDeck) {
            $top = $this->topOfMainDeck($game, $seatIndex);
            $card = $top === null ? null : $game->findCard($top);
        } else {
            // `#deux-cibles` — les deux façons de nommer l'objet, et jamais `$chosen` seul : un
            // appelant interne pose l'instance sur le pas (`targetInstanceId`).
            //
            // **`actedUpon()` ne convient PAS ici**, et c'est ce qui distingue ce handler des dix
            // autres : il borne sa réponse au Board (359.3.e.2), or la carte d'un changement de
            // zone est le plus souvent AILLEURS — au Trash (108.2.d), en main (108.7) ou sur le
            // dessus du Main Deck. La garde qui reste est la seule qui ait un sens pour elle :
            // **exister encore**, ce que `findCard()` répond.
            $card = $game->findCard((string) ($step->targetInstanceId ?? ($step->onSource ? $sourceInstanceId : $chosen)));
        }

        // 385.2 / 359.3.f.2.a — « *return THIS from your trash* » : une source qui n'est plus dans la
        // zone que la phrase nomme n'est pas trouvée ({@see CardPlacement} `#la-source-depuis-sa-zone`).
        if ($card !== null && $placement->sourceOrigin === TargetZone::Trash && $card->zone() !== ZoneId::Trash) {
            $card = null;
        }

        if ($card !== null) {
            $this->placeInZone->perform($game, $card, $placement->destination);
        }
    }

    /**
     * <a id="le-dessus-du-deck"></a>
     * **414.1 / 425.3 — la carte du dessus du Main Deck de ce siège**, ou `null` s'il est vide.
     *
     * La convention « *le dessus est la fin de la liste* » vit chez {@see Draw} et n'est pas
     * recopiée ici : cette méthode lit la même zone par le même bout, et un `null` sur un deck vide
     * fait répondre `false` à la condition — ce qui est ce que la 359.3.e.6 demande d'une
     * instruction dont l'objet n'existe pas.
     */
    private function topOfMainDeck(Boardgame $game, int $seatIndex): ?string
    {
        $cards = $game->player($seatIndex)->mainDeck->cards();

        return $cards === [] ? null : $cards[count($cards) - 1]->instanceId;
    }

    /**
     * <a id="recycler-le-reste"></a>
     * **417 / 425.4.a — recycler ce qui RESTE des N cartes qu'un regard a ouvertes.**
     *
     * ```
     * 417.5. If 2 or more cards are Recycled to the Main Deck simultaneously, they are placed on
     *        the bottom of that deck in a random order.
     * ```
     *
     * **Le compte se DÉDUIT, il n'est stocké nulle part** (⚖️ n°3 de la task-99) : le pas porte N,
     * les cartes regardées sont toujours les N premières du dessus, et la seule chose qui ait pu
     * bouger entre le regard et ce rang est la carte qu'on a **prise** — la 340.1 interdisant
     * qu'autre chose se produise pendant une résolution. `$chosen` est cette carte quand elle
     * existe, posée par la réponse à son propre rang (355.15), donc « le reste » vaut `N - 1`
     * quand on a pioché et `N` quand on a décliné. Un `lookedAt[]` sur le plateau aurait été une
     * seconde vérité à tenir d'accord avec l'ordre du deck.
     *
     * **Le dessus d'abord**, la lecture de `RiftboundPredictChoice::topOf()` : `Recycle::toMainDeck()`
     * mélange de toute façon dès qu'il y en a deux (417.5), mais l'ordre lu reste celui du regard —
     * ce que le journal et un test peuvent alors dire sans ambiguïté.
     */
    private function recycleTheRest(
        Boardgame $game,
        int $seatIndex,
        EffectStep $step,
        ?string $chosen,
        int $index,
    ): void {
        $player = $game->player($seatIndex);
        // 425.4.a (task-189) — le lot REGARDÉ au rang d'avant, moins la carte prise : le préfixe restant
        // plus les cartes qu'un regard de la 370.1.b a déjà recyclées, qui restent « *among them* »
        // ({@see LookBeforeReveal} `#le-lot-regarde`). Sans regard, c'est le préfixe de `amount - 1`.
        // **Seulement quand une carte a été PRISE du lot** : c'est la seule forme où un lot préexiste à la
        // révélation (le « *reveal one from among them* » remplit la table de cibles de CE rang). Le
        // « *Otherwise, recycle it* » d'un lot RÉVÉLÉ (`Apprentice Smith`) recycle la carte du dessus telle
        // que la révélation l'a montrée, après le regard — les marques du rang d'avant ne la décrivent pas.
        $item = $chosen === null ? null : $game->topChainItem();
        $rest = LookBeforeReveal::lotOf($player->mainDeck, $item, $index - 1, (int) $step->amount, $chosen);

        if ($rest === []) {
            return;
        }

        foreach ($rest as $card) {
            $player->mainDeck->remove($card->instanceId);
        }

        $this->recycle->toMainDeck($game, $player, $rest, 'look_and_take');
    }

    /**
     * <a id="recycler-la-carte-designee"></a>
     * **417.1 / 425.3.a — « *Choose a non-unit card from it, and recycle that card* »** (`Sabotage`,
     * task-154) : la carte désignée quitte la main de son PROPRIÉTAIRE pour le fond de son Main Deck
     * (417.1 : « *the bottom of the corresponding deck* »), par la Game Action unique du recyclage.
     * Une carte qui n'est plus dans une main est ignorée (359.3.e.6).
     *
     * <a id="recycler-le-sort-joue"></a>
     * **Ou dans un Trash** (task-161, `Kai'Sa, Evolutionary`) : « *play a spell from your trash …
     * Then recycle it* » — le sort a résolu et il est retourné au Trash de son propriétaire (359.3.d)
     * quand la résolution extérieure reprend (`PlayCard` `#un-sort-joue-en-resolution`) ; non joué,
     * il n'en est jamais parti. Le texte nomme la carte, et c'est là qu'elle est.
     */
    private function recycleDesignated(Boardgame $game, ?string $chosen): void
    {
        foreach ($game->players() as $player) {
            foreach ([$player->hand, $player->trash] as $zone) {
                $card = $chosen === null ? null : $zone->find($chosen);

                if ($card !== null) {
                    $zone->remove($card->instanceId);
                    $this->recycle->toMainDeck($game, $player, [$card], 'designated');

                    return;
                }
            }
        }
    }

    /**
     * <a id="recycler-du-board"></a>
     * **417.1 / 417.1.c — un objet du Board recyclé sous le Main Deck de son propriétaire**
     * (task-164, le coût de `Rumble, Hotheaded`) : il quitte sa Base ou son Battlefield, puis passe
     * par la Game Action unique du recyclage, qui crie `recycle` (417.1). Un objet qui n'est plus sur
     * le Board n'est pas recyclé (359.3.e.6).
     */
    /**
     * <a id="la-might-notee-avant-le-depart"></a>
     * **808.1.d.3 / 359.3.e.12 (task-203) — les rangs dont une condition relit la Might APRÈS le départ**
     * (`Death from Below`, « *Kill a unit … Then, if it HAD 3 [M] or less* ») : lus une fois sur l'effet,
     * comme `$readControllers`, et sur les seules conditions qui les relisent
     * ({@see SubjectNotedMightIs} `#la-note-du-rang`) — aucun autre Kill ne note rien.
     *
     * @return list<int>
     */
    private static function notedMightRanks(CompiledEffect $effect): array
    {
        $ranks = [];

        foreach ($effect->steps as $step) {
            if ($step->effect instanceof ConditionalInstruction && $step->effect->condition instanceof SubjectNotedMightIs) {
                $ranks[] = $step->effect->condition->rank;
            }

            // 711 (task-218) — « *a unit with less Might than that unit HAD* » (`MightBound` `#la-might-notee`).
            if ($step->requirement?->mightBound?->ofNotedStep !== null) {
                $ranks[] = $step->requirement->mightBound->ofNotedStep;
            }
        }

        return $ranks;
    }

    /**
     * `#la-might-notee-avant-le-depart` — la Might COURANTE (710) de l'objet de ce rang, notée sur l'item qui
     * résout AVANT qu'il parte, la stance de `recycleFromTheBoard()` (`ChainItem` `#la-might-notee`). Un
     * objet déjà parti n'a rien à noter (359.3.e.12) : la condition répondra non.
     */
    private function noteMightBeforeDeparture(Boardgame $game, EffectStep $step, int $index, ?string $chosen): void
    {
        $card = $this->onBoard($game, $step, $chosen);
        $might = $card === null ? null : (new DepartureNote($this->might))->mightOf($game, $card);

        if ($might !== null) {
            $game->topChainItem()?->recordNotedMight($index, $might);
        }
    }

    /**
     * <a id="recycler-la-source"></a>
     * **417.1.a / 355.10.d — « *recycle me* »** (task-213, `Elnuk Herd`) : la source de la capacité, recyclée
     * du Board comme un objet désigné (`#recycler-du-board`). Une source qui n'est plus sur le Board n'est
     * plus l'objet que la capacité nommait (359.3.e.6) : rien ne se passe.
     */
    private function recycleTheSource(Boardgame $game, ?string $sourceInstanceId, int $stepIndex): void
    {
        $card = $sourceInstanceId === null ? null : $game->findCard($sourceInstanceId);

        if ($card !== null) {
            $this->recycleFromTheBoard($game, $card, $stepIndex);
        }
    }

    private function recycleFromTheBoard(Boardgame $game, CardInstance $card, int $stepIndex): void
    {
        // 808.1.d.3 (task-165) — la Might de l'unité est NOTÉE avant qu'elle parte, sur l'item qui
        // résout : c'est ce que relit une remise « *by the Might of the unit you recycled* »
        // (`ChainItem` `#la-might-notee`, schéma 1.69).
        $might = (new DepartureNote($this->might))->mightOf($game, $card);

        if ($might !== null) {
            $game->topChainItem()?->recordNotedMight($stepIndex, $might);
        }

        foreach ($game->players() as $player) {
            if ($player->base->remove($card->instanceId) !== null) {
                $this->recycle->toMainDeck($game, $game->player($card->ownerIndex()), [$card], 'designated');

                return;
            }
        }

        foreach ($game->battlefields() as $battlefield) {
            if ($battlefield->units->remove($card->instanceId) !== null) {
                $this->recycle->toMainDeck($game, $game->player($card->ownerIndex()), [$card], 'designated');

                return;
            }
        }
    }

    /**
     * <a id="recycler-une-cible"></a>
     * **417.1 — la carte désignée retourne sous le deck de son PROPRIÉTAIRE** (task-156, `Sigil of
     * the Storm`, `Forge of the Future`).
     *
     * ```
     * 417.1.b. Runes are Recycled to the Rune Deck.
     * 417.1.c. Each player Recycles cards to their own Main Deck and Rune Deck, regardless of which
     *          player is instructed to perform the Recycle action.
     * ```
     *
     * Une rune du Board part sous le Rune Deck (161.2.b) ; une carte d'un Trash sous le Main Deck,
     * par la Game Action unique (`Recycle::toMainDeck()`). Une carte qui n'est plus où elle a été
     * désignée est ignorée (359.3.e.6). Plusieurs désignations d'un Trash partent EN UN ACTE, dans
     * l'ordre aléatoire de la 417.5 (task-175, `recycleTargets()`).
     */
    /**
     * `#recycler-une-cible` au pluriel — les runes une à une (une seule forme du corpus en désigne
     * plusieurs, et aucune n'en recycle deux d'un même propriétaire), les cartes d'un Trash en UN acte
     * par propriétaire : la 417.5 les place dans un ordre ALÉATOIRE, tiré de la graine de la partie.
     *
     * @param list<string|null> $designated
     */
    private function recycleTargets(Boardgame $game, array $designated): void
    {
        $toMainDeck = [];

        foreach ($designated as $chosen) {
            foreach ($game->players() as $player) {
                $card = $chosen === null ? null : $player->trash->find($chosen);

                if ($card !== null) {
                    $player->trash->remove($card->instanceId);
                    $toMainDeck[$card->ownerIndex()][] = $card;

                    continue 2;
                }
            }

            $this->recycleTarget($game, $chosen);
        }

        foreach ($toMainDeck as $ownerIndex => $cards) {
            $this->recycle->toMainDeck($game, $game->player($ownerIndex), $cards, 'designated');
        }
    }

    private function recycleTarget(Boardgame $game, ?string $chosen): void
    {
        foreach ($game->players() as $player) {
            $rune = $chosen === null ? null : $player->base->find($chosen);

            if ($rune !== null) {
                $player->base->remove($rune->instanceId);
                $this->recycle->runeToRuneDeck($game, $game->player($rune->ownerIndex()), $rune);

                return;
            }

            $card = $chosen === null ? null : $player->trash->find($chosen);

            if ($card !== null) {
                $player->trash->remove($card->instanceId);
                $this->recycle->toMainDeck($game, $game->player($card->ownerIndex()), [$card], 'designated');

                return;
            }
        }
    }

    /**
     * <a id="la-branche-reflexe"></a>
     * **425 / 417.1.b / 388.1.b / 389.1 — le dessus du Rune Deck est révélé, recyclé, et son domaine
     * pose sa branche** ({@see ReflexiveTriggerInstruction}).
     *
     * La rune est présentée (425.1, un cri `reveal`), passe sous le Rune Deck de son propriétaire
     * (417.1.b — elle y était déjà : le dessus devient le fond) et son domaine imprimé désigne la
     * branche (355.10.d). La branche devient un item Pending de la MÊME capacité, au même contrôleur
     * (191.5.a), posé au-dessus de l'item qui résout : la 402.2 fait finir cette résolution d'abord,
     * et `PlayCard::resolveTopItem()` retire l'item qui résout PAR SON IDENTITÉ
     * (`PlayCard` `#la-branche-au-dessus`). Deck vide, domaine sans branche : rien n'est posé
     * (359.3.e.11).
     *
     * @param array<int, string|list<string>> $targets 355.15 — les cibles figées (`#lobjet-du-pas-precedent`)
     */
    private function createReflexiveBranch(
        Boardgame $game,
        int $seatIndex,
        ReflexiveTriggerInstruction $reflexive,
        int $index,
        array $targets = [],
    ): void {
        $origin = $game->topChainItem()
            ?? throw new \LogicException('Rule 389.1: a reflexive trigger is created by a resolving ability.');

        // `ReflexiveTriggerInstruction` `#sans-condition` (task-199) — 388.2 : la branche est toujours posée.
        if ($reflexive->always) {
            // 359.3.e.14 (task-207) — `ReflexiveTriggerInstruction` `#lobjet-du-pas-precedent` : l'objet que le rang
            // antérieur a désigné devient l'objet de l'item. Rien de désigné (la prise déclinée, 437.1.a) : l'item
            // n'aurait aucun objet, et son instruction serait ignorée (359.3.e.6) — rien n'est posé.
            if ($reflexive->carriesStep !== null) {
                $carried = $targets[$reflexive->carriesStep] ?? null;

                if (!is_string($carried) || $game->findCard($carried) === null) {
                    return;
                }

                $this->pushBranches($game, $origin, [0], new EventIdentity($origin->identity->seat, $carried));

                return;
            }

            $this->pushBranches($game, $origin, [0]);

            return;
        }

        // `ReflexiveTriggerInstruction` `#quand-ils-le-font` (task-208) — 391.5 : déclenchée par le jeu que le rang
        // a provoqué, sur l'objet que ce jeu affecte. Rien de joué : la condition n'est pas remplie.
        if ($reflexive->playedAtStep !== null) {
            $carried = $targets[(int) $reflexive->carriesStep] ?? null;

            if ($origin->choice(ChainItem::playedKey($reflexive->playedAtStep)) !== true
                || !is_string($carried) || $game->findCard($carried) === null
            ) {
                return;
            }

            $this->pushBranches($game, $origin, [0], new EventIdentity($origin->identity->seat, $carried));

            return;
        }

        // `ReflexiveTriggerInstruction` `#le-type-du-defausse` (task-181) — rien n'est révélé : les
        // types de la carte notée à la défausse désignent la ou les branches.
        if ($reflexive->discardedAtStep !== null) {
            $this->createBranchesByDiscardedType($game, $origin, $reflexive);

            return;
        }

        // `ReflexiveTriggerInstruction` `#le-type-du-brule` (task-198) — les cartes que CETTE résolution a
        // brûlées : leur type choisit la branche, la Might imprimée de la carte voyage sur sa charge utile.
        if ($reflexive->burnedAtStep !== null) {
            $this->createBranchesByBurnedType($game, $origin, $reflexive);

            return;
        }

        // `ReflexiveTriggerInstruction` `#les-tags-du-revele` (task-191) — la carte que CETTE résolution
        // a révélée, lue par la liaison de pas.
        if ($reflexive->revealedAtStep !== null) {
            $revealed = StepBinding::revealedCard($origin, $reflexive->revealedAtStep);
            $card = $revealed === null ? null : $game->findCard($revealed);
            $tags = $card === null ? [] : ($this->printed?->tagsOf($card) ?? []);
            $this->pushBranches($game, $origin, $reflexive->branchesForTags($tags));

            return;
        }

        $player = $game->player($seatIndex);
        $deck = $player->runeDeck->cards();
        $top = $deck[count($deck) - 1] ?? null;

        if ($top === null) {
            return;
        }

        $this->revealFromDeck->reveal($game, $seatIndex, [$top], $index);

        if ($reflexive->recyclesRevealed) {
            $player->runeDeck->remove($top->instanceId);
            $this->recycle->runeToRuneDeck($game, $game->player($top->ownerIndex()), $top);
        }

        $branch = null;

        foreach ($this->printed?->domainsOf($top) ?? [] as $domain) {
            $branch ??= $reflexive->branchFor($domain);
        }

        if ($branch === null || $origin->kind !== ChainItemKind::Ability || $origin->sourceAbilityIndex === null) {
            return;
        }

        $game->pushChainItem(new ChainItem(
            instanceId: $origin->instanceId,
            controllerIndex: $origin->controllerIndex,
            kind: ChainItemKind::Ability,
            sourceAbilityIndex: $origin->sourceAbilityIndex,
            sourceAbilitySection: $origin->sourceAbilitySection,
            facts: $origin->facts,
            identity: $origin->identity,
            borrowedCardId: $origin->borrowedCardId,
            reflexiveBranch: $branch,
        ));
    }

    /**
     * 389.1 — chaque branche désignée devient un item Pending de la MÊME capacité, posé au-dessus de
     * l'item qui résout.
     *
     * @param list<int> $branches
     */
    private function pushBranches(
        Boardgame $game,
        ChainItem $origin,
        array $branches,
        ?EventIdentity $identity = null,
    ): void {
        // 389.1 (task-207) — un SORT pose sa branche sans rang de capacité (`ChainItem` `#la-branche-dun-sort`) : elle
        // est adressée par la carte du sort, qui part au Trash à la fin de cette résolution et que l'item y retrouve.
        $bySpell = $origin->kind === ChainItemKind::Spell;

        if (!$bySpell && ($origin->kind !== ChainItemKind::Ability || $origin->sourceAbilityIndex === null)) {
            return;
        }

        foreach ($branches as $branch) {
            $game->pushChainItem(new ChainItem(
                instanceId: $origin->instanceId,
                controllerIndex: $origin->controllerIndex,
                kind: ChainItemKind::Ability,
                sourceAbilityIndex: $bySpell ? null : $origin->sourceAbilityIndex,
                sourceAbilitySection: $origin->sourceAbilitySection,
                facts: $origin->facts,
                identity: $identity ?? $origin->identity,
                borrowedCardId: $bySpell ? null : $origin->borrowedCardId,
                reflexiveBranch: $branch,
            ));
        }
    }

    /**
     * `ReflexiveTriggerInstruction` `#le-type-du-defausse` — une branche par type de la carte que la
     * défausse du rang a notée, chacune un item Pending posé au-dessus de l'item qui résout (389.1).
     * Aucune carte notée (une main vide, 423.1.a) : rien n'est posé (359.3.e.11).
     */
    /** `ReflexiveTriggerInstruction` `#le-type-du-brule` — une branche par carte brûlée dont le type la désigne. */
    private function createBranchesByBurnedType(Boardgame $game, ChainItem $origin, ReflexiveTriggerInstruction $reflexive): void
    {
        if ($origin->kind !== ChainItemKind::Ability || $origin->sourceAbilityIndex === null) {
            return;
        }

        foreach ($origin->burnedAt((int) $reflexive->burnedAtStep) as $instanceId) {
            $card = $game->findCard($instanceId);

            if ($card === null) {
                continue;
            }

            foreach ($reflexive->branchesForTypes($this->printed?->cardTypesOf($card) ?? []) as $branch) {
                $game->pushChainItem(new ChainItem(
                    instanceId: $origin->instanceId,
                    controllerIndex: $origin->controllerIndex,
                    kind: ChainItemKind::Ability,
                    sourceAbilityIndex: $origin->sourceAbilityIndex,
                    sourceAbilitySection: $origin->sourceAbilitySection,
                    // 711 — « *equal to the burned card's Might* » : au Trash, la Might IMPRIMÉE.
                    facts: $origin->facts->with(EventFact::Might, $this->printed?->mightOf($card) ?? 0),
                    identity: $origin->identity,
                    borrowedCardId: $origin->borrowedCardId,
                    reflexiveBranch: $branch,
                ));
            }
        }
    }

    private function createBranchesByDiscardedType(
        Boardgame $game,
        ChainItem $origin,
        ReflexiveTriggerInstruction $reflexive,
    ): void {
        $types = [];

        foreach ($origin->discardedAt((int) $reflexive->discardedAtStep) as $instanceId) {
            $card = $game->findCard($instanceId);
            $types = [...$types, ...($card === null ? [] : $this->printed?->cardTypesOf($card) ?? [])];
        }

        if ($origin->kind !== ChainItemKind::Ability || $origin->sourceAbilityIndex === null) {
            return;
        }

        foreach ($reflexive->branchesForTypes(array_values(array_unique($types))) as $branch) {
            $game->pushChainItem(new ChainItem(
                instanceId: $origin->instanceId,
                controllerIndex: $origin->controllerIndex,
                kind: ChainItemKind::Ability,
                sourceAbilityIndex: $origin->sourceAbilityIndex,
                sourceAbilitySection: $origin->sourceAbilitySection,
                facts: $origin->facts,
                identity: $origin->identity,
                borrowedCardId: $origin->borrowedCardId,
                reflexiveBranch: $branch,
            ));
        }
    }

    /**
     * `NamedCopyInstruction` — le porteur de la source devient la copie de l'unité qu'elle a choisie, la copie
     * TENUE par la source (`CopyOf` `#tant-que-attache`). Rien quand la source n'est plus attachée, quand rien
     * n'a été choisi ou quand l'unité choisie n'est plus sur le Board (359.3.e.6).
     */
    private function copyWhileAttached(Boardgame $game, NamedCopyInstruction $copy, ?string $sourceInstanceId): void
    {
        $source = $sourceInstanceId === null ? null : $game->findCard($sourceInstanceId);
        $bearerId = $source?->attachedToInstanceId();
        $bearer = $bearerId === null ? null : $game->findCard($bearerId);
        $chosenId = $source?->namedBy($copy->namedBy)?->value;
        $chosen = $chosenId === null ? null : $game->findCard($chosenId);

        if ($source === null || $bearer === null || $chosen === null
            || !$source->zone()->isOnBoard() || !$bearer->zone()->isOnBoard() || !$chosen->zone()->isOnBoard()
        ) {
            return;
        }

        $own = $bearer->copyOf !== null ? $bearer->copyOf->ownMight : $this->printed?->mightOf($bearer);
        $game->replaceCard($bearer->becomingACopyOf($chosen->cardId, $own, $source->instanceId));
    }

    /**
     * `CopyInstruction` — chaque objet encore sur le Board devient la copie de la source : son `cardId`
     * devient celui de la source (les traits que la source a REÇUS, 479.1.c, si elle est déjà une
     * copie), et il garde sa propre Might (479.1.b.1). Une source introuvable, un objet parti :
     * l'instruction est ignorée pour lui (359.3.e.6).
     *
     * @param list<string|null> $objects
     */
    private function becomeCopies(Boardgame $game, array $objects, ?string $sourceInstanceId): void
    {
        $source = $sourceInstanceId === null ? null : $game->findCard($sourceInstanceId);

        if ($source === null) {
            return;
        }

        foreach ($objects as $instanceId) {
            $object = $instanceId === null ? null : $game->findCard($instanceId);

            if ($object === null || !$object->zone()->isOnBoard()) {
                continue;
            }

            $own = $object->copyOf !== null ? $object->copyOf->ownMight : $this->printed?->mightOf($object);
            $game->replaceCard($object->becomingACopyOf($source->cardId, $own));
        }
    }

    /**
     * <a id="une-main-presentee"></a>
     * **425.3.a — présenter la main COURANTE d'un joueur, et rien d'autre.**
     *
     * ```
     * 425.3.a. … When instructed to reveal their hand, that player reveals the cards currently in
     *          their hand.
     * ```
     *
     * Le siège reçu est celui qui ACCOMPLIT l'action (412.1) — le joueur désigné, que
     * `perform()` a résolu depuis `actorStep` —, donc la main lue est bien la sienne et non celle
     * du contrôleur de la résolution.
     *
     * **Une main vide ne crie pas**, la stance du deck vide juste au-dessus : un événement dont les
     * participants seraient vides dirait qu'une révélation a eu lieu là où rien n'a été présenté.
     * C'est un cas réel et non théorique — une main peut être vide au tour où le sort résout, et la
     * carte reste jouable (425.1.b ne demande rien d'autre que de montrer).
     *
     * **Rien n'est stocké** (425.1.a.2, 425.1.b) : les cartes restent dans la main, et ce que le
     * pas suivant désigne se relit de cette même main (`RiftboundTargetView::inTheZone()`).
     */
    private function revealHand(Boardgame $game, int $seatIndex): void
    {
        $hand = $game->player($seatIndex)->hand->cards();

        if ($hand === []) {
            return;
        }

        $game->emit(new EmittedEvent(
            GameEvent::Reveal,
            $seatIndex,
            null,
            array_map(static fn (CardInstance $card): string => $card->instanceId, $hand),
        ));
    }

    /**
     * <a id="defausser-la-main-entiere"></a>
     * **423.1 — envoyer au Trash toutes les cartes d'une main** (task-127).
     *
     * ```
     * 423.1.   Discarding is the act of a player sending one or more cards from their hand to
     *          their Trash.
     * 423.1.a. The player who is performing the discard chooses which card(s) … to discard.
     * ```
     *
     * **Aucune question n'est posée**, et c'est la 423.1.a lue à l'endroit : elle donne le choix
     * *desquelles*, or « toutes » n'en laisse aucun — « une question à réponse unique ne se pose
     * pas » (`.agent/moteur.md`). C'est ce qui distingue cette forme du « *Discard 2* » de la
     * 423.5, qui suspend la résolution.
     *
     * **La main est COPIÉE avant la boucle** : `Discard::fromHand()` retire de la zone qu'on
     * parcourrait, et une main vidée à moitié serait exactement le genre de défaut qu'aucun test
     * ne verrait sur une main d'une carte.
     *
     * **Le siège est celui qui ACCOMPLIT** (412.1) : `responsibleSeats()` a déjà résolu le rôle —
     * chaque joueur pour `Invert Timelines` —, donc cette méthode ne lit aucun rôle.
     */
    private function discardWholeHand(Boardgame $game, int $seatIndex): void
    {
        foreach ($game->player($seatIndex)->hand->cards() as $card) {
            $this->discard->fromHand($game, $seatIndex, $card->instanceId);
        }
    }

    /**
     * <a id="defausser-une-carte-designee"></a>
     * **423.1 / 425.3.a — défausser la carte qu'un pas ANTÉRIEUR a désignée.**
     *
     * La seule forme de `discard` que cette boucle exécute ({@see EffectStep} `#designee-ou-choisie`) :
     * l'autre s'arrête et se répond une carte à la fois. Le siège est celui qui accomplit l'action
     * (412.1), c'est-à-dire le propriétaire de la main.
     *
     * **Une désignation morte est IGNORÉE** (359.3.e.6, 359.3.e.14.a) et une carte qui a quitté la
     * main aussi : `Discard::fromHand()` lève sur une carte absente, ce qui serait juste pour un
     * joueur qui désigne ce qu'il ne tient pas et faux ici — rien ne s'est produit entre la
     * désignation et ce rang que le contrôleur ait décidé, la 340.1 interdisant qu'autre chose
     * arrive pendant la résolution. Le contrôle est donc posé avant l'appel, la stance de
     * `#ignorees`.
     */
    private function discardChosen(Boardgame $game, int $seatIndex, EffectStep $step, ?string $chosen): void
    {
        $instanceId = $step->targetInstanceId ?? $chosen;

        if ($instanceId === null || $game->player($seatIndex)->hand->find($instanceId) === null) {
            return;
        }

        $this->discard->fromHand($game, $seatIndex, $instanceId);
    }

    /**
     * **479.4 / 710** — l'effet commence à s'appliquer à sa cible, et il y restera.
     *
     * ```
     * 710. Units on the board are evaluated according to their current Might. Example: A unit with
     *      a base Might of 3 is targeted by a spell that reads "A unit gets +3 [M] this turn." As
     *      that spell resolves, its Might changes from 3 to 6, and it becomes Mighty. When that
     *      effect expires at the end of the turn, it will no longer be Mighty.
     * ```
     *
     * Rien n'est calculé ici, et c'est le point : la 710 décrit une Might qui **change de valeur**
     * au fil de la partie, donc l'écrire au moment de la résolution serait figer le nombre qu'elle
     * décrit comme variable. Ce qui est écrit est l'effet ; ce qui le lit est le `LayersResolver`.
     *
     * **Une cible qui a quitté le plateau est ignorée** (`#ignorees`, 359.3.e.2/359.3.e.6) —
     * poser un effet sur une carte qui n'est plus là serait poser un effet que la 124.1 fait
     * tomber au ménage suivant, en le laissant croire appliqué entre-temps.
     *
     * <a id="snapshot"></a>
     * ## 479.4.b — « *to a minimum of 1* » se LIMITE ici, et une fois pour toutes
     *
     * ```
     * 479.4.b. When an arithmetic effect from a source that is not a passive ability has a
     *          limitation that applies, it is limited at the time of its application, and is
     *          "remembered" at that limited level for the duration of its effect. This process is
     *          called "snapshotting." Example: If an effect gives a unit "-4 [M] to a min of 1 this
     *          turn" choosing a unit with 2 [M], then the effect will generate -1 [M] this turn.
     * ```
     *
     * C'est le SEUL endroit du moteur où un montant se calcule au lieu d'être recopié, et c'est ce
     * que la règle demande : « *at the time of its application* » désigne exactement cet instant —
     * l'effet commence à s'appliquer, la 710 dit que la Might y est celle du moment, et la valeur
     * limitée est ensuite « *remembered* ». Ce qui est stocké est donc un `ActiveEffect`
     * **ordinaire** dont le montant est déjà borné : aucun champ de plus, aucun schéma qui monte
     * (⚖️ n°1 de la task-92, option A).
     *
     * **Ce que l'alternative aurait coûté** : garder X et la borne sur l'effet et re-limiter à
     * chaque lecture n'est pas un snapshot mais une **relecture** — une unité renforcée après coup
     * verrait la baisse regrandir, ce que la 479.4.b interdit mot pour mot.
     *
     * **UN SNAPSHOT PAR CIBLE** (⚖️ n°3, option A) : un `each` passe par `apply()` une fois par
     * membre (`#each`), donc chaque unité est lue à **sa** Might sans qu'une ligne ne soit écrite
     * pour elle — deux unités à 2 et 5 sous « *-3 to a minimum of 1* » reçoivent -1 et -3.
     *
     * **Une cible DÉJÀ au plancher reçoit un effet à `0`** (⚖️ n°2, option A) et non pas rien : le
     * fait a eu lieu — la carte a résolu sur elle —, la 479.4.c écrit « *by 0 instead* » pour le cas
     * voisin, un effet à zéro n'entre dans aucune somme et expire comme les autres. Ne rien poser
     * ferait qu'un « *give -2* » ne laisserait aucune trace.
     *
     * **Une cible qui n'est pas une Unit compte pour une Might de 0** (`UnitMight` `#null`) : la
     * borne la ramène à un effet à `0`, c'est-à-dire à la même réponse que le plancher. Aucun nœud
     * du corpus ne vise autre chose qu'une unité, et lire `null` comme « je ne sais pas » aurait
     * demandé un refus que la compilation a déjà passé.
     */
    private function modify(
        Boardgame $game,
        EffectStep $step,
        ModifierInstruction $instruction,
        ?string $chosen,
        ?string $sourceInstanceId,
        // 479.3.a (task-169) — l'adresse d'une capacité ACCORDÉE (`#accordee`).
        ?EffectAddress $address = null,
        int $index = 0,
        // 479.4 (task-223) — le siège dont l'effet réduit, celui que « *When YOU reduce the Might…* » écoute.
        ?int $seatIndex = null,
    ): void {
        // <a id="une-passive-sur-soi"></a>
        // 355.10.d — « *I get +2 [M] this turn* » ne désigne PERSONNE : son objet est la SOURCE
        // ({@see ModifierInstruction} `#sa-propre-source`), donc la même lecture que pour un `kill`
        // ou un `empower` qui se nomment — `actedUpon()`, le lecteur partagé
        // (`EffectStep` `#la-quatrieme`). `onBoard()` seul ne lisait que `$chosen`, or aucune cible
        // n'est figée pour un pas qui n'en demande aucune : l'effet n'était **jamais posé**, en
        // silence. Trouvé par la mesure CPU de la task-119 — 145 activations de `Vi, Hotheaded` et
        // zéro effet au plateau —, et le défaut est ANTÉRIEUR : il vaut pour les 103 nœuds
        // `modifier:increase` que la task-56 avait rendus lisibles.
        $target = $this->actedUpon($game, $step, $chosen, $sourceInstanceId)
            // 829 (task-198) — « *give a spell IN YOUR TRASH [Flow]* » : la cible est une carte du Trash,
            // et elle doit y être encore (359.3.e.6, `AlternateCostKeyword` `#la-septieme-famille`).
            ?? ($instruction->keyword instanceof AlternateCostKeyword ? $this->inATrash($game, $chosen) : null);

        if ($target === null) {
            return;
        }

        if ($instruction->cardTypes !== []) {
            $this->poseTheType($game, $step, $instruction, $target, $sourceInstanceId);

            return;
        }

        if ($instruction->keywordsOfSource) {
            $this->grantTheSourceKeywords($game, $instruction, $target, $sourceInstanceId);

            return;
        }

        if ($instruction->grantedAbility !== null) {
            // <a id="accordee"></a>
            // 479.3.a (task-169) — la capacité accordée est ADRESSÉE par la carte dont l'effet résout
            // et le rang de ce pas ({@see \App\Plugin\Riftbound\Game\Chain\AbilitySection}
            // `#accordee`) ; seul l'effet d'une carte en porte, le compilateur refusant les autres.
            // 391.2 (task-218) — ou par le rang de l'effet RETARDÉ qui l'accorde, et celui de son inscription dans
            // l'effet de la carte ou d'une capacité (`GrantedAbilityIndex` `#deux-adresses`).
            if ($address === null || ($address->abilityIndex !== null && $address->delayedStep === null)) {
                throw new \LogicException('Rule 479.3.a: a granted ability is addressed by the step of a card effect.');
            }

            $game->addActiveEffect(new ActiveEffect(
                $sourceInstanceId,
                $target->instanceId,
                EffectLayer::Ability,
                ModifierOperation::GrantAbility,
                0,
                $instruction->duration,
                grantedCardId: $address->cardId,
                grantedIndex: $address->delayedStep === null
                    ? $index
                    : GrantedAbilityIndex::ofDelayedStep($address->abilityIndex, $address->delayedStep, $index),
            ));

            return;
        }

        $amount = $this->amountFor($game, $step, $instruction, $target);

        $game->addActiveEffect(new ActiveEffect(
            $sourceInstanceId,
            $target->instanceId,
            $instruction->layer,
            $instruction->operation,
            // 479.4.b — le montant SNAPSHOTTÉ quand la carte écrit une limitation (`#snapshot`),
            // le X imprimé sinon. Rien d'autre n'est calculé ici, et c'est le point de `#modifier`.
            // 433.1 — et la Might COURANTE de la cible quand c'est un DOUBLE (`#le-double`), lue au
            // MÊME instant et par le même résolveur : la 433.1.a et la 479.4.b décrivent toutes
            // deux un montant arrêté « *at the time of its application* ».
            $amount,
            $instruction->duration,
            // 479.3 — le mot-clef accordé, `null` sur la couche Arithmetic. Rien n'est décidé ici :
            // l'effet est recopié tel que le compilateur l'a lu, et `ActiveEffect` `#coherence`
            // refuse une combinaison que le résolveur ne saurait pas lire.
            $instruction->keyword,
            // 144 — la troisième sorte, recopiée comme les deux autres : l'exécuteur ne décide
            // rien, et `ActiveEffect` `#coherence` refuse une combinaison illisible.
            $instruction->permission,
            // 479.3.b (task-214) — un X relu sur un autre mot-clef de la cible (`ActiveEffect` `#la-valeur-dun-autre-mot-clef`).
            valueOf: $instruction->valueOf,
        ));

        $this->criesTheReduction($game, $instruction, $target, $amount, $seatIndex);
    }

    /**
     * **479.4 — un effet a RÉDUIT la Might d'une unité** (task-223) : `GameEvent::MightReduced` `#une-might-reduite`,
     * crié pour une baisse arithmétique d'au moins 1 sur une unité du Board, avec son montant et sa Location. Un effet
     * posé à `0` (le plancher de la 479.4.b) ne réduit rien ; un siège inconnu (aucun effet n'en a sans contrôleur) ne
     * crie rien.
     */
    private function criesTheReduction(
        Boardgame $game,
        ModifierInstruction $instruction,
        CardInstance $target,
        int $amount,
        ?int $seatIndex,
    ): void {
        if ($seatIndex === null || $amount < 1 || $instruction->layer !== EffectLayer::Arithmetic
            || $instruction->operation !== ModifierOperation::Decrease || !$target->zone()->isOnBoard()
        ) {
            return;
        }

        $facts = EventFacts::none()->with(EventFact::ReducedBy, $amount);
        $where = $game->locationOf($target->instanceId);

        $game->emit(new EmittedEvent(
            GameEvent::MightReduced,
            $seatIndex,
            $target->instanceId,
            facts: $where === null ? $facts : $facts->with(EventFact::At, $where),
        ));
    }

    /**
     * **479.3.a — « *give a friendly unit MY keywords* »** (`ModifierInstruction`
     * `#les-mots-clefs-de-la-source`) : un `grant_keyword` par mot-clef que la source a À CET
     * INSTANT (359.3.f.4), sa valeur sommée recopiée. Une source introuvable n'accorde rien
     * (359.3.f.2.a) ; un plateau monté sans corpus non plus (`$printed` nul, la stance de
     * `#un-plateau-monte`).
     */
    private function grantTheSourceKeywords(
        Boardgame $game,
        ModifierInstruction $instruction,
        CardInstance $target,
        ?string $sourceInstanceId,
    ): void {
        $source = $sourceInstanceId === null ? null : $game->findCard($sourceInstanceId);

        if ($source === null || $this->printed === null) {
            return;
        }

        foreach ((new KeywordsResolver($this->printed))->grantableKeywordsOf($game, $source) as [$keyword, $amount]) {
            $game->addActiveEffect(new ActiveEffect(
                $sourceInstanceId,
                $target->instanceId,
                EffectLayer::Ability,
                ModifierOperation::GrantKeyword,
                $amount,
                $instruction->duration,
                $keyword,
            ));
        }
    }

    /**
     * **479.4.b — de combien cette baisse descend RÉELLEMENT cette cible-ci** (`#snapshot`).
     *
     * L'exemple de la règle est la formule : « *-4 [M] to a min of 1* » sur une unité à 2 rend -1,
     * c'est-à-dire `min(X, Might − minimum)`, ramené à `0` quand la cible est déjà au plancher ou
     * dessous (⚖️ n°2). Le `max(0, …)` n'est pas une prudence : la 479.4.c refuse un montant négatif
     * et `ActiveEffect` **lève** dessus, donc l'écrire ici est la borne que la règle pose.
     *
     * La Might lue est la **courante**, toutes couches comprises (478) — c'est ce que « *at the time
     * of its application* » désigne, et la 710 dit qu'il n'y en a pas d'autre à lire.
     */
    /**
     * <a id="lu-une-fois"></a>
     * **359.3.f.4 — le nombre qu'un montant DÉRIVÉ vaut sur CE plateau**, ou `null` quand son
     * référent n'a rien rendu (359.3.f.2.a).
     *
     * ```
     * 359.3.f.4. Some references are to information that is dependent on the game state at the time
     *            the instruction is being executed… This information is checked on execution of the
     *            referencing instruction.
     * ```
     *
     * **Le SECOND endroit du moteur où un montant se calcule**, à côté du snapshot de la 479.4.b
     * (`#snapshot`), et les deux le font au même instant pour la même raison : la 710 décrit une
     * Might qui change, donc l'écrire plus tôt serait figer ce que la règle décrit comme variable.
     *
     * **Il est lu UNE fois par pas, jamais par membre d'un `each`** — à l'inverse exact du snapshot,
     * qui est par CIBLE (⚖️ n°3 de la task-92). L'écart n'est pas un choix : la 479.4.b limite un
     * effet *à sa cible*, la 359.3.f.4 lit une information *de l'instruction*. « *Deal damage equal
     * to my Might to each enemy unit* » inflige le même nombre à tout le monde.
     *
     * **Les deux formes lisent deux choses distinctes** ({@see DerivedAmount} `#deux-formes`) : la
     * Might COURANTE de la source, par le résolveur de couches — donc la même valeur que le reste
     * du moteur —, ou un COMPTE, par le **même** énumérateur que les objets d'un `each`
     * (`AffectedObjects` `#le-meme-evaluateur`). Une seconde façon de dire « quelles unités amies
     * sont Mighty » aurait fini par ne plus coïncider avec la première.
     *
     * @param array<int, string> $targets
     */
    /**
     * <a id="le-nombre-dun-arret"></a>
     * **437.1 / 359.3.f.4 (task-224) — le NOMBRE d'une instruction qui s'arrête pour demander**, relu à l'instant
     * de l'arrêt : l'imprimé, ou la recette dérivée (« *[Predict] equal to its Power cost* », `The Empyrean`).
     * L'arrêt se pose AVANT que `perform()` ne résolve le montant (`#suspendre`), donc celui qui le pose demande le
     * nombre ici, par le même lecteur. `null` quand la recette n'a rien à lire : l'instruction est ignorée
     * (359.3.e.6).
     *
     * @param array<int, string> $targets
     */
    public function amountAtTheStop(
        Boardgame $game,
        int $seatIndex,
        EffectStep $step,
        ?string $sourceInstanceId,
        EventFacts $facts,
        array $targets = [],
    ): ?int {
        if ($step->derivedAmount === null || $step->derivedAmount->readsModifiedObject) {
            return $step->amount;
        }

        return $this->derived($game, $seatIndex, $step->derivedAmount, $sourceInstanceId, null, $facts, $targets);
    }

    /**
     * @param array<int, string> $targets
     */
    private function derived(
        Boardgame $game,
        int $seatIndex,
        DerivedAmount $derived,
        ?string $sourceInstanceId,
        ?string $subject = null,
        EventFacts $facts = new EventFacts(),
        // 355.15 (task-164) — la table figée, pour un compte borné au lieu d'un désigné
        // (`DerivedAmountShape` `#la-ou-est-la-cible`).
        array $targets = [],
    ): ?int {
        // 359.3.e — le « *instead* » de la carte : un des deux nombres imprimés, choisi par une
        // question posée au plateau AU MOMENT de l'exécution ({@see DerivedAmount}
        // `#le-instead-nest-pas-un-replacement`). Jamais `null` : les deux nombres existent, donc
        // le pas s'exécute quoi qu'il arrive — un sujet manquant rend la condition fausse et la
        // carte applique ce qu'elle imprime d'abord ({@see \App\Plugin\Riftbound\Game\Effect\Condition\SubjectHasState}
        // `#un-sujet-absent-repond-non`).
        if ($derived->condition !== null) {
            return $derived->condition->isSatisfiedBy($game, $seatIndex, $subject, $facts)
                ? $derived->ifTrue
                : $derived->ifFalse;
        }

        if ($derived->aggregatesHighest) {
            // {@see DerivedAmount} `#la-plus-haute` — une forme que seul le site du COÛT lit.
            throw new \LogicException('Rule 356.4.a: the highest stat of a population is read at the cost site only.');
        }

        if ($derived->fact !== null) {
            // {@see DerivedAmount} `#le-nombre-du-fait` — le nombre que le fait a NOTÉ.
            return $facts->count($derived->fact);
        }

        if ($derived->shownOffRank !== null && $derived->stat !== null) {
            // 832.1.d.1 — {@see DerivedAmount} `#la-note-de-lobjet-montre` : la NOTE, jamais l'objet ; rien de
            // montré à ce rang ne rend rien, et l'instruction est ignorée (359.3.e.6).
            return $facts->shownOffAt($derived->shownOffRank)?->stat($derived->stat);
        }

        if ($derived->playerStat !== null) {
            // 194 / 740.1.a — une ressource du contrôleur de la résolution (`#une-ressource-du-joueur`) ;
            // 190.2 (task-171) — les AUTRES lieux qu'il contrôle ({@see PlayerStat} `#les-autres-battlefields`).
            return ($derived->factor ?? 1) * $derived->playerStat->valueFor($game, $seatIndex, $sourceInstanceId);
        }

        if ($derived->keywordValue !== null) {
            // 807.1.b.2 — la valeur sommée du mot-clef de la SOURCE, relue ici (359.3.f.4) ; une
            // source qui a quitté le Board ne rend rien (359.3.f.2.a), l'instruction est ignorée.
            // 355.15 (task-214) — ou celle du DÉSIGNÉ d'un pas antérieur (`DerivedAmount` `#la-valeur-dune-liaison`).
            $holder = $derived->subjectStep !== null ? $subject : $sourceInstanceId;
            $source = $holder === null ? null : $game->findCard($holder);

            return $source === null || !$source->zone()->isOnBoard()
                ? null
                : $this->might->keywordValueOf($game, $source, $derived->keywordValue);
        }

        if ($derived->lotSize !== null && $derived->lotKeyword !== null) {
            // 425 — le lot révélé est le PRÉFIXE du Main Deck du contrôleur, relu ICI (359.3.f.4).
            $count = $this->pool?->countWithKeyword($game, $seatIndex, $derived->lotSize, $derived->lotKeyword);

            return $count === null ? null : (int) $derived->factor * $count;
        }

        if ($derived->population !== null) {
            $members = $this->affected->matching($game, $seatIndex, $derived->population, $sourceInstanceId);
            $rank = $derived->population->atLocationOfStep;

            if ($rank !== null) {
                // `DerivedAmountShape` `#la-ou-est-la-cible` — « *there* » : la Location du désigné,
                // relue ICI (359.3.f.4). Un désigné qui a quitté le Board n'en a plus (359.3.e.12),
                // et le pas est ignoré plutôt que chiffré sur un lieu inventé (359.3.f.2.a).
                $there = isset($targets[$rank]) ? $game->locationOfDesignated($targets[$rank]) : null;

                if ($there === null) {
                    return null;
                }

                $members = array_filter(
                    $members,
                    static fn (CardInstance $card): bool => $game->locationOf($card->instanceId) === $there,
                );
            }

            // 355.9 (task-180) — `DerivedAmount` `#la-couverture-des-tags` : ce qui se compte est le
            // nombre de tags de la liste que les membres portent À EUX TOUS, chacun une fois.
            if ($derived->coveredTags !== []) {
                $carried = [];

                foreach ($members as $member) {
                    $carried = [...$carried, ...($this->printed?->tagsOf($member) ?? [])];
                }

                return (int) $derived->factor * count(array_intersect($derived->coveredTags, $carried));
            }

            return (int) $derived->factor * count($members);
        }

        // 359.3.f.1 — « *my* » désigne la source de la capacité, « *its* » l'objet DÉSIGNÉ qui
        // frappe (418) : la règle met les deux mots dans la même phrase et leur donne deux
        // référents, et c'est la recette qui dit lequel ({@see DerivedAmount}
        // `#la-might-de-celui-qui-frappe`). Le sujet est déjà résolu en instance par
        // `conditionSubject()`, qui lit le rang dans la table figée de la 355.15.
        $referent = $derived->readsItsSubject() || $derived->readsEventObject ? $subject : $sourceInstanceId;

        // 359.3.f.2.a — un objet qui a quitté le Board n'a plus de Might à rendre, et la règle fait
        // alors ignorer l'instruction plutôt que d'infliger un nombre inventé. C'est ce qui rend
        // « le frappeur est mort entre la désignation et la résolution » silencieux et juste.
        $object = $referent === null ? null : $game->findCard($referent);

        if ($object !== null && $derived->stat === DerivedStat::EnergyCost) {
            // <a id="le-cout-de-la-defaussee"></a>
            // 359.3.e.13 — la carte a CHANGÉ de zone (une défausse, 423.1), et la règle permet de
            // lire ce qu'elle imprimait avant : son Energy, « *Ignore its Power cost* ».
            return $this->printed?->printedCostOf($object)->energy;
        }

        if ($derived->stat === DerivedStat::MarkedDamage) {
            // 418.1.b / 418.1.c (task-194) — les dégâts MARQUÉS sur cet objet, lus maintenant ; hors du Board
            // il n'en porte plus (124.1), et l'instruction est ignorée (359.3.f.2.a).
            return $object === null || $game->locationOf($object->instanceId) === null ? null : $object->damage();
        }

        return $object === null ? null : $this->might->of($game, $object);
    }

    /**
     * <a id="un-type-pose"></a>
     * **479.2.a / 148 — « *It becomes a unit gear with Might equal to its Energy cost until you choose another gear
     * with me* »** (task-220, `Lady of Clockwork`) : les types et la Base Might posés sur l'objet
     * ({@see BecameType} `#sur-lobjet`), la Base Might arrêtée ici (206 : le coût IMPRIMÉ, lu par le pas).
     *
     * **La pose précédente de la MÊME source tombe d'abord** (`BecameType` `#la-pose-suivante`) : un objet qu'elle
     * avait fait unité redevient ce qu'il imprime, et s'il est alors un gear non-unité à un Battlefield, le ménage
     * qui suit le rappelle (149.3, `#le-gear-qui-cesse-detre-une-unite`). Une pose sans source connue ne
     * retire rien.
     */
    private function poseTheType(
        Boardgame $game,
        EffectStep $step,
        ModifierInstruction $instruction,
        CardInstance $target,
        ?string $sourceInstanceId,
    ): void {
        if ($sourceInstanceId !== null) {
            foreach ($game->allZones() as $zone) {
                foreach ($zone->cards() as $card) {
                    if ($card->becameType()?->sourceInstanceId === $sourceInstanceId) {
                        $card->becomeType(null);
                    }
                }
            }
        }

        $target->becomeType(new BecameType(
            $instruction->cardTypes,
            $this->amountFor($game, $step, $instruction, $target),
            $sourceInstanceId,
        ));
    }

    /**
     * <a id="le-double"></a>
     * **Le nombre que CET effet de couche pose sur CETTE cible-ci** — trois lectures, une place.
     *
     * ```
     * 433.1.   Doubling is the act of increasing a numeric attribute by an amount equal to that
     *          attribute's current value.
     * 433.1.a. This creates an effect that modulates that attribute by that specific amount for the
     *          duration specified by the Game Effect …
     * 479.4.b. … it is limited at the time of its application, and is "remembered" at that limited
     *          level for the duration of its effect.
     * ```
     *
     * | Ce que la carte écrit | Le nombre posé |
     * |---|---|
     * | « *+2 [M] this turn* » | le X imprimé |
     * | « *-4 [M] to a min of 1* » (479.4.b) | `min(X, Might − minimum)`, borné à zéro (`#snapshot`) |
     * | « *Double my Might this turn* » (433) | la Might COURANTE de la cible |
     *
     * **Les trois se lisent au MÊME instant**, et c'est ce qui les met ici plutôt qu'ailleurs : la
     * 433.1.a et la 479.4.b emploient les mêmes mots pour dire la même chose — le montant est
     * arrêté quand l'effet s'applique, puis « *remembered* ». Un Double lu dans `derived()`
     * (`#lu-une-fois`) aurait été lu **une fois par pas**, donc un `each` aurait doublé toutes ses
     * unités de la Might de la première ; ici chaque cible passe par `apply()` (`#each`), donc
     * chacune est lue à la sienne sans qu'une ligne soit écrite pour elle.
     *
     * **Une cible qui n'est pas une Unit double `0`** ({@see UnitMight} `#null`) : la 433.1 lit
     * « *that attribute's current value* », et un objet sans Might n'en a aucune à doubler. Un
     * effet à `0` est posé quand même, la stance du plancher de `#snapshot` — le fait a eu lieu.
     */
    private function amountFor(
        Boardgame $game,
        EffectStep $step,
        ModifierInstruction $instruction,
        CardInstance $target,
    ): int {
        if ($step->derivedAmount?->readsModifiedObject === true && $step->derivedAmount->keywordValue !== null) {
            // 433.1 / 814.2 (task-211) — la valeur SOMMÉE du mot-clef de la cible (`DerivedAmount` `#la-valeur-doublee`),
            // `0` quand elle ne le porte pas : doubler zéro pose zéro, et le fait a eu lieu.
            return $this->might->keywordValueOf($game, $target, $step->derivedAmount->keywordValue);
        }

        if ($step->derivedAmount?->readsModifiedObject === true) {
            return max(0, $this->might->of($game, $target) ?? 0);
        }

        return $instruction->minimum === null
            ? (int) $step->amount
            : $this->snapshotted($game, $target, (int) $step->amount, $instruction->minimum);
    }

    private function snapshotted(Boardgame $game, CardInstance $target, int $amount, int $minimum): int
    {
        return max(0, min($amount, ($this->might->of($game, $target) ?? 0) - $minimum));
    }

    /**
     * 415 / 416 — marquer un Game Object du plateau comme dépensé ou disponible.
     *
     * Déjà dans l'état demandé : rien à faire, et c'est la 359.3.e.6 (`#ignorees`), pas un oubli.
     */
    private function setExhausted(Boardgame $game, EffectStep $step, ?string $chosen, bool $exhausted, ?int $by = null): void
    {
        $card = $this->onBoard($game, $step, $chosen);

        if ($card !== null && $exhausted) {
            // 415 (task-211) — l'instruction `exhaust` d'une carte crie par le point de passage ({@see Exhaust}) ; le
            // siège qui accomplit est celui de l'item (412.1, `Exhaust` `#le-siege-qui-agit`, task-232).
            Exhaust::apply($game, $card, $by);

            return;
        }

        $card?->setExhausted($exhausted);
    }

    /**
     * 416 — l'instruction `ready` d'une carte, par le MÊME point de passage que la 416.3.a.
     *
     * Elle ne partage pas `setExhausted()` avec `Exhaust` (415) alors que les deux ne posaient
     * qu'un booléen : seul le Readying est un fait que le corpus écoute, donc seul lui a une Game
     * Action à traverser. Les faire passer tous deux par `Ready` aurait demandé un drapeau, et
     * un drapeau qui décide d'un CRI est exactement ce qu'un point de passage unique évite.
     *
     * **Le siège crié est le CONTRÔLEUR de l'objet redressé** (416.3.a, `Ready`
     * `#le-siege-est-le-controleur`) et jamais celui qui a joué l'effet — une carte peut redresser
     * une unité qu'elle ne contrôle pas, et c'est à son contrôleur que le fait arrive.
     */
    private function readyTarget(Boardgame $game, EffectStep $step, ?string $chosen, ?string $sourceInstanceId): void
    {
        // <a id="ready-me-et-buff-me"></a>
        // 355.10.d — « *ready me* » (`onSource`, task-56) se lit sur la SOURCE, par le lecteur partagé
        // `actedUpon()`. **Il lisait `onBoard()` seul, donc la table des cibles** : aucune ne l'est pour
        // un pas qui ne demande rien, et la capacité résolvait sans rien redresser, en silence — le
        // défaut que la task-119 a trouvé sur `modify()`, trouvé ici par la task-151 (`Wildclaw
        // Shaman`, « *buff me and ready me* »), et qui touchait tout `ready me` / `buff me` du corpus.
        $card = $this->actedUpon($game, $step, $chosen, $sourceInstanceId);

        if ($card !== null) {
            // 416 — un redressement par EFFET (`Ready` `#un-readying-sans-effet`).
            $this->ready->apply($game, $card, $card->controllerIndex(), byAnEffect: true);
        }
    }

    /**
     * 418.1.b — « *mark the specified amount of Damage on the Unit* ».
     *
     * 418.1.e/418.1.e.1 : seuls les **Valid Damage** sont infligés, c'est-à-dire un entier positif
     * supérieur ou égal à 1. Un `Deal 0` n'est donc pas « infliger zéro » mais « ne rien infliger »,
     * et la nuance comptera dès qu'un trigger écoutera « quand je subis des dégâts ».
     */
    private function dealDamage(
        Boardgame $game,
        int $seatIndex,
        EffectStep $step,
        ?string $chosen,
        ?string $sourceInstanceId,
    ): void {
        // <a id="715-4-est-structurelle"></a>
        // 715.4 — « *If no damage was Dealt, then Bonus Damage will not apply* » : la garde de la
        // 418.1.e est lue AVANT le Bonus, donc un `Deal 0` ne demande rien et n'ajoute rien. La
        // règle est tenue par l'ordre des deux lignes et pas par une seconde question.
        if ((int) $step->amount < 1) {
            return;
        }

        // 355.10.d — « *We deal damage … to each other* » frappe la source de la capacité en
        // second, et aucun choix n'y est possible ({@see ExecutableEffect} `#frapper-sa-propre-source`).
        // `actedUpon()` est le lecteur partagé des deux formes, donc ce handler n'a pas sa propre
        // façon de résoudre une cible.
        $target = $this->actedUpon($game, $step, $chosen, $sourceInstanceId);

        if ($target === null) {
            return;
        }

        // <a id="le-bonus-est-par-cible"></a>
        // 713 / 715.2 — « *the amount of Damage dealt to **each** target is increased by Bonus
        // Damage individually and separately* » : la question est posée ICI, une fois par objet
        // blessé, parce qu'un `each` et une clause « *up to N* » repassent par `apply()` par membre
        // (`#each`). La poser une fois par pas aurait chiffré un Bonus de LIEU (`Void Gate`) sur la
        // Location d'une seule des cibles ({@see \App\Plugin\Riftbound\Game\Damage\BonusDamage}).
        $bonus = ($this->bonusDamage?->forDeal($game, $seatIndex, $sourceInstanceId, $target) ?? 0)
            + $this->ownBonusDamage($game, $seatIndex, $step, $sourceInstanceId);

        // 438.1.a.1 / 418.6 — le Prevent s'applique au TOTAL, Bonus compris, et ces dégâts viennent
        // d'un sort ou d'une capacité. Zéro n'est pas un dégât (438.4).
        $dealt = $this->prevention?->passing($game, $target, (int) $step->amount + $bonus, true, $seatIndex)
            ?? (int) $step->amount + $bonus;

        if ($dealt > 0) {
            // 142.4.c (task-193) — le contrôleur de l'item a marqué ces dégâts (`CardInstance` `#marque-par`).
            $target->markDamage($dealt, $seatIndex);
            // 418 (task-157) — `GameEvent` `#des-degats-infliges`.
            $game->emit(new EmittedEvent(GameEvent::DamageDealt, $seatIndex, $target->instanceId));
        }
    }

    /**
     * **438.1.b.1 — « *Prevent the next X damage that would be dealt to it this turn* »** : un
     * `ActiveEffect` de sorte `prevent` sur l'unité (`ModifierOperation` `#prevent`), qui expire à la
     * 317.2.c. Une cible partie est ignorée (359.3.e.6).
     */
    private function preventOn(Boardgame $game, EffectStep $step, ?string $chosen, ?string $sourceInstanceId): void
    {
        $target = $this->actedUpon($game, $step, $chosen, $sourceInstanceId);

        if ($target === null || (int) $step->amount < 1) {
            return;
        }

        $game->addActiveEffect(new ActiveEffect(
            $sourceInstanceId,
            $target->instanceId,
            EffectLayer::Ability,
            ModifierOperation::Prevent,
            (int) $step->amount,
            EffectDuration::ThisTurn,
        ));
    }

    /**
     * <a id="le-controle-qui-change"></a>
     * **189 — écrire le contrôleur d'un objet du Board**, et rien d'autre.
     *
     * ```
     * 189.   Control is the association between a Game Object and the player who has the ability to
     *        use it or make decisions for it.
     * 127.1. The Owner of a card is the player whose deck it started the game in. Ownership never
     *        changes.
     * ```
     *
     * **Un seul handler pour les deux verbes**, et ce qui les sépare est un argument : `gain_control`
     * passe le siège qui ACCOMPLIT (412.1), `lose_control` passe `null` et l'objet retrouve son
     * PROPRIÉTAIRE (127.1). Les écrire en deux méthodes aurait recopié la même lecture de cible pour
     * un `?? ownerIndex()` de différence.
     *
     * **`actedUpon()` et non `onBoard()`** : `Glowstone` écrit « *they gain control of **this*** »,
     * donc l'objet peut être la SOURCE de la capacité (355.10.d) et non une cible désignée — le
     * défaut que `kill()` `#le-kill-peut-nommer-sa-source` a payé une fois.
     *
     * **RIEN D'AUTRE N'EST ÉCRIT, et c'est tout l'intérêt** : la garnison d'un Battlefield est une
     * liste d'instances dont le camp se lit sur `controllerIndex()` (740.1.a), donc « friendly », les
     * passives amies, le Contested (190.3.a, « *or otherwise becomes present there* »), les
     * désignations de Combat (466.2.c.3.a, reposées par le ménage de la 323.2) et la perte d'un lieu sans
     * unité (190.4.c, 323.5) se RELISENT au passage suivant. **Aucun schéma ne monte** — le champ
     * était déjà stocké.
     *
     * **Aucun fait n'est crié**, et c'est mesuré plutôt qu'oublié : `GameEvent` n'en porte aucun
     * pour la 189, et **aucune carte du corpus n'écoute un changement de contrôle** — en émettre un
     * serait un émetteur sans écouteur, ce qu'`UnemittedEventTest` mesure dans l'autre sens.
     *
     * **Un objet parti est ignoré** (`#ignorees`) : `actedUpon()` rend `null` et rien n'est écrit,
     * ce que la 359.3.e.6 fait de toute instruction dont l'objet a disparu.
     *
     * @param int|null $toSeat 412.1 — le siège qui accomplit, ou `null` pour rendre au propriétaire
     */
    private function setController(
        Boardgame $game,
        EffectStep $step,
        ?string $chosen,
        ?string $sourceInstanceId,
        ?int $toSeat,
    ): void {
        // <a id="le-controle-dun-sort"></a>
        // 191.3 (task-162) — « *Gain control of a spell* » (`Mystic Reversal`) : la carte est sur la
        // Chain, et c'est son ITEM qui porte le contrôleur que la résolution lira
        // (`ChainItem` `#le-controleur-change`). Un sort sorti de la Chain est ignoré (359.3.e.6).
        if ($step->requirement?->onChain === true) {
            $spell = null;

            foreach ($game->chain()->items() as $item) {
                $spell = $item->instanceId === $chosen && $item->kind === ChainItemKind::Spell ? $item : $spell;
            }

            if ($spell !== null && $toSeat !== null) {
                $spell->transferControl($toSeat);
                $game->chain()->zone->find((string) $chosen)?->setController($toSeat);
            }

            return;
        }

        $card = $this->actedUpon($game, $step, $chosen, $sourceInstanceId);

        if ($card !== null && $step->controlsWhileSourceOnBoard) {
            // <a id="tant-que-la-source"></a>
            // 391.5.b / 479.2.a (task-169) — « *until I leave the board* » : une source déjà partie a
            // fermé la fenêtre avant qu'elle s'ouvre, donc rien ne change de mains. Sinon l'effet
            // porte le siège d'AVANT, que le ménage rendra (`#rendre-le-controle`, 323.3).
            $source = $sourceInstanceId === null ? null : $game->findCard($sourceInstanceId);

            if ($source === null || !$source->zone()->isOnBoard()) {
                return;
            }

            $game->addActiveEffect(new ActiveEffect(
                $sourceInstanceId,
                $card->instanceId,
                EffectLayer::Trait,
                ModifierOperation::GainControl,
                $card->controllerIndex(),
                EffectDuration::WhileSourceOnBoard,
            ));
        }

        $card?->setController($toSeat ?? $card->ownerIndex());
    }

    /**
     * <a id="rappeler"></a>
     * **457 — l'objet retourne à la Base de son CONTRÔLEUR**, et ce n'est pas un Move (458).
     *
     * Le geste entier vit dans {@see \App\Plugin\Riftbound\Game\Action\Recall}, partagé avec les
     * deux routines de ménage (323.6, 468.1.a.2) et le Replacement de mort de la 370 : ce handler
     * n'est que la façon pour une **carte** de le demander.
     *
     * **La Base lue est celle du contrôleur COURANT**, donc celle que le `gain_control` du rang
     * précédent vient d'écrire — c'est exactement ce que « *Take control of it **and** recall it* »
     * demande, et ce que l'ordre du texte (359.3.d) rend vrai sans une ligne.
     *
     * **Le siège qui accomplit ne décide de rien** (`ExecutableEffect` `#lacteur-ne-change-pas-la-base`) :
     * la 457 nomme la Base de l'objet, pas celle de l'acteur.
     *
     * **`false` est un fait et non un défaut** : l'objet n'était sur aucune zone du Board, donc il
     * n'y a rien à renvoyer à une Base et la 359.3.e.6 fait ignorer l'instruction.
     */
    private function recallTarget(
        Boardgame $game,
        EffectStep $step,
        ?string $chosen,
        ?string $sourceInstanceId,
    ): void {
        $card = $this->actedUpon($game, $step, $chosen, $sourceInstanceId);

        if ($card !== null) {
            $this->recall->toBase($game, $card);
        }
    }

    /**
     * 419.1 — « *Damage being cleared from Units is Healing* ».
     *
     * Sans quantité, tous les dégâts partent : voir `ExecutableEffect::needsAmount()` pour
     * pourquoi l'absence est ici une instruction et non une donnée manquante.
     */
    private function heal(Boardgame $game, EffectStep $step, ?string $chosen): void
    {
        $this->onBoard($game, $step, $chosen)?->healDamage($step->amount);
    }

    /**
     * **429.1.a.1 — l'Active Kill** : la cible va au Trash, et sa mort est annoncée avant.
     *
     * Une seule ligne parce que les deux gestes vivent dans `Kill`, partagés avec le Kill passif de
     * la 429.1.a.2 — voir `Kill` `#deux-appelants` pour pourquoi ils ne peuvent pas être écrits
     * deux fois.
     *
     * **Une cible qui a quitté le plateau est ignorée** (`#ignorees`) : `actedUpon()` rend `null`
     * et rien ne part. C'est la 359.3.e.2 comme partout ailleurs ici, et non un `if` de prudence.
     *
     * <a id="le-kill-peut-nommer-sa-source"></a>
     * **⚠️ Et il lit `actedUpon()` depuis la task-57**, c'est-à-dire la QUATRIÈME façon d'`EffectStep`
     * de porter l'objet : la 816.1.b écrit « *kill **this*** », donc l'objet n'est pas une cible
     * mais la source elle-même (355.10.d). Lire `onBoard()` ici rendait `null` sur un pas
     * `onSource` — la capacité résolvait **sans rien tuer**, en silence, ce qui est exactement le
     * genre de perte que `#ignorees` ne doit jamais couvrir.
     */
    private function kill(Boardgame $game, EffectStep $step, ?string $chosen, ?string $sourceInstanceId): void
    {
        $card = $this->actedUpon($game, $step, $chosen, $sourceInstanceId);

        if ($card !== null) {
            $this->kill->byInstruction($game, $card);
        }
    }

    /**
     * <a id="bannir"></a>
     * **428 — la carte désignée part au Bannissement**, et le jumeau de `kill()` à UN mot près.
     *
     * Ce mot est le filtre : `actedUpon()` n'accepte qu'un objet **du Board** (359.3.e.5), ce qui
     * est juste pour un Kill (429.2.a) et faux pour un Banish — la 428.1 écrit « *from any other
     * zone* », et « *Banish this* » vise une carte qui est sur la **Chain**. La résolution passe
     * donc par `cardToPlay()`, l'autre lecteur de ce dossier qui cherche **hors** du Board, plutôt
     * que par une troisième lecture (`#la-carte-a-jouer`).
     *
     * **Le `null` est un aveu** : la carte a quitté le jeu entre le choix (355.5) et ce rang, ce que
     * la 359.3.e.6 fait ignorer.
     */
    private function banish(Boardgame $game, EffectStep $step, ?string $chosen, ?string $sourceInstanceId): void
    {
        $instanceId = $step->onSource
            ? $sourceInstanceId
            : ($step->targetInstanceId ?? $chosen);
        $card = $instanceId === null ? null : $game->findCard($instanceId);

        if ($card !== null) {
            // 428.3 / 396 (task-170) — l'objet dont la capacité bannit : « *banished with this* ».
            $this->banish->byInstruction($game, $card, $sourceInstanceId);
        }
    }

    /**
     * **427.1.b — poser un compteur de Buff sur la cible**, ou ne rien faire si elle en a un.
     *
     * Une ligne, parce que le geste et son cri vivent dans `Buff` — et le **booléen** qu'il rend
     * est ignoré ici pour une raison de règle : la 427.1.c dit qu'une unité déjà buffée « *can
     * still be chosen* », donc ne pas la buffer n'est **pas** un échec de l'instruction. Ce que
     * l'absence produit est l'absence du déclenchement (`Buff` `#rien-est-un-fait`), pas un refus.
     *
     * **Une cible qui a quitté le plateau est ignorée** (`#ignorees`, 359.3.e.2), comme partout
     * ici : un compteur posé sur une carte qui n'est plus là serait un compteur que la 705 vient
     * d'emporter.
     */
    private function buff(Boardgame $game, int $seatIndex, EffectStep $step, ?string $chosen, ?string $sourceInstanceId): void
    {
        // 355.10.d — « *buff me* » : la source, `#ready-me-et-buff-me`.
        $card = $this->actedUpon($game, $step, $chosen, $sourceInstanceId);

        if ($card !== null) {
            $this->buff->place($game, $seatIndex, $card);
        }
    }

    /**
     * **435 / 818.1.b — attacher la SOURCE au porteur qui vient d'être désigné.**
     *
     * C'est le seul handler de cette classe qui lise **deux** objets, et les deux viennent
     * d'endroits différents : le porteur est la cible de la 355.8 (`attachTo`, 818.1.b.1), la carte
     * attachée est la **source** de l'instruction (`target: {determiner: self}`, 818.1.b). C'est
     * aussi le seul usage de `$sourceInstanceId` par une Game Action — le docblock d'`execute()`
     * disait « *les sept Game Actions ne le regardent jamais* », et cette huitième le regarde.
     *
     * <a id="deux-absences"></a>
     * ## Deux absences, deux raisons, et la même issue
     *
     * La cible peut avoir quitté le plateau (359.3.e.2, `#ignorees`) ; la source aussi — un gear
     * dont le `[Equip]` résout après qu'un Kill l'a emporté. Les deux rendent `null` ici et
     * l'instruction est **ignorée**, ce que la 359.3.e.5 laisse faire. La seconde n'est pas un cas
     * de bord théorique : une capacité activée résout sur la Chain (376), donc son coût est payé
     * avant que sa source ne soit hors d'atteinte d'un sort adverse.
     *
     * **Le booléen d'`Attach::perform()` est ignoré ici**, pour la raison qui fait ignorer celui de
     * `Buff::place()` : la 435.1.g dit qu'attacher à son porteur courant « *will not have any
     * effect* », donc ne rien faire n'est **pas** un échec de l'instruction. Ce que l'absence
     * produit est l'absence du cri (`GameEvent::Attached` `#pas-si-deja-attache`), pas un refus.
     */
    private function attach(
        Boardgame $game,
        int $seatIndex,
        EffectStep $step,
        ?string $chosen,
        ?string $sourceInstanceId,
    ): void {
        // 819.1.c / 821.1.c — les deux bouts, dans le sens que le pas déclare
        // ({@see EffectStep} `#la-polarite-de-l-attache`). L'objet DÉSIGNÉ est le porteur chez la
        // 819 et ce qui s'attache chez la 821 ; les deux gardes sont les mêmes des deux côtés —
        // un bout qui a quitté le Board fait ne rien faire (359.3.e.2), jamais une attache
        // partielle.
        $designated = $this->onBoard($game, $step, $chosen);
        $source = $sourceInstanceId === null ? null : $game->findCard($sourceInstanceId);

        if ($source === null || !$source->zone()->isOnBoard()) {
            return;
        }

        $topMost = $step->attachesChosen ? $source : $designated;
        $attached = $step->attachesChosen ? $designated : $source;

        if ($topMost === null || $attached === null) {
            return;
        }

        $this->attach->perform($game, $seatIndex, $attached, $topMost);
    }

    /**
     * <a id="lier-deux-designes"></a>
     * **435 / 436 — attacher ou détacher la carte désignée au rang lié, et le Top-Most désigné à un
     * autre rang** (`Angle Shot`, task-164 — {@see EffectStep} `#entre-deux-designes`).
     *
     * Attacher passe par le point de passage unique ({@see \App\Plugin\Riftbound\Game\Action\Attach}),
     * qui porte la 435.1.f (détacher d'abord de l'ancien Top-Most) et la 435.1.g. Détacher ne
     * touche QUE le lien avec CE Top-Most : 436.1.a.1, une carte qui n'y est pas attachée ne bouge
     * pas. La carte détachée reste où est le Top-Most (436.4) — un Gear laissé à un Battlefield est
     * rappelé au ménage suivant (436.4.a, 149.3). Un bout qui a quitté le Board
     * fait ignorer l'instruction (359.3.e.2), jamais une attache partielle.
     */
    private function linkDesignated(
        Boardgame $game,
        int $seatIndex,
        EffectStep $step,
        ?string $chosen,
        ?string $topMostInstanceId,
    ): void {
        $card = $this->onBoard($game, $step, $chosen);
        $topMost = $topMostInstanceId === null ? null : $game->findCard($topMostInstanceId);

        if ($card === null || $topMost === null || !$topMost->zone()->isOnBoard()) {
            return;
        }

        if ($step->effect === ExecutableEffect::Attach) {
            $this->attach->perform($game, $seatIndex, $card, $topMost);

            return;
        }

        if ($card->attachedToInstanceId() === $topMost->instanceId) {
            $card->attachTo(null);
        }
    }

    /**
     * **442 / 827.1.b.1 — rendre Empowered l'objet que l'instruction désigne**, qui est le plus
     * souvent sa propre SOURCE.
     *
     * C'est le second handler de cette classe à lire `$sourceInstanceId` après `attach()`, et le
     * premier à le lire **au lieu** d'une cible plutôt qu'en plus d'une : la 827.1.b.1 dit que la
     * source d'un `[Empower]` n'est pas une cible, donc le pas ne porte aucune `requirement` et
     * `$chosen` y vaut `null` (`EffectStep` `#la-quatrieme`).
     *
     * **Les deux formes passent par le même geste**, et c'est ce qui rend la branche petite : la
     * 442.1 empowere « *one or more Game Objects* », donc un nœud qui nomme un autre objet reste
     * un ciblage ordinaire de la 355.8 — trois cartes du corpus l'écrivent, et aucune ne compile
     * aujourd'hui pour une raison qui n'a rien à voir avec cet effet.
     *
     * **Une source ou une cible qui a quitté le plateau est ignorée** (359.3.e.2, `#ignorees`),
     * comme partout ici — et la 442.2 le redit du côté de l'état : « *a state for Game Objects **on
     * the board*** », donc poser le statut hors du Board serait poser ce que `moveTo()` vient de
     * retirer.
     *
     * **Le booléen d'`Empower::perform()` est ignoré ici**, pour la raison qui fait ignorer celui
     * de `Buff::place()` : la 442.1.c dit « *nothing additional happens* », donc ne rien faire
     * n'est pas un échec de l'instruction. Ce que l'absence produit est l'absence du cri
     * (`GameEvent::BecameEmpowered` `#pas-si-deja-empowered`).
     */
    private function empower(
        Boardgame $game,
        int $seatIndex,
        EffectStep $step,
        ?string $chosen,
        ?string $sourceInstanceId,
    ): void {
        $object = $step->onSource
            ? $game->findCard((string) $sourceInstanceId)
            : $this->onBoard($game, $step, $chosen);

        if ($object === null || !$object->zone()->isOnBoard()) {
            return;
        }

        $this->empower->perform($game, $seatIndex, $object);
    }

    /**
     * **443 — retirer le statut Empowered de l'objet que l'instruction DÉSIGNE** (task-195), la
     * jumelle d'`empower()` : la source quand le pas la nomme, sinon la cible ou la liaison
     * (359.3.e.14). Un objet hors du Board est ignoré (359.3.e.2), et un objet qui n'est pas Empowered
     * ne change pas (443.1.a.1) — le booléen de la Game Action est ignoré pour la même raison que celui
     * d'`Empower::perform()`. Aucun cri : la 443 ne nomme aucun fait (`Disempower`).
     */
    private function disempower(Boardgame $game, EffectStep $step, ?string $chosen, ?string $sourceInstanceId): void
    {
        $object = $step->onSource
            ? $game->findCard((string) $sourceInstanceId)
            : $this->onBoard($game, $step, $chosen);

        if ($object === null || !$object->zone()->isOnBoard()) {
            return;
        }

        (new Disempower())->perform($object);
    }

    /**
     * **424 — rendre Stunned l'unité que l'instruction DÉSIGNE** (task-70).
     *
     * <a id="stun-ne-lit-pas-la-source"></a>
     * ## Le seul handler binaire de cette classe qui ne reçoive PAS `$sourceInstanceId`
     *
     * `empower()` le lit parce que la 827.1.c.1 écrit « *Empower **this*** » sur 64 nœuds du
     * corpus ; aucun nœud `stun` n'écrit sa propre source (`ExecutableEffect`
     * `#stun-ne-nomme-pas-sa-source`, mesuré : 0 sur 28). `EffectStep::assertCoherent()` refuse donc
     * déjà un `onSource` sur cet effet — `mayNameItsSource()` répond `false` —, et le passer ici
     * serait un paramètre qu'aucune branche ne peut lire. Le jour où une carte l'écrira, c'est
     * `actedUpon()` qui remplacera cette ligne, comme pour `return` et `move`.
     *
     * **Une cible qui a quitté le plateau est ignorée** (359.3.e.2, `#ignorees`), comme partout
     * ici — et la 424.1 le redit du côté du geste : « *selecting one or more Units **on the
     * Board*** », donc stunner hors du Board serait poser ce que `moveTo()` vient de retirer
     * (124.1).
     *
     * **Le booléen de `Stun::perform()` est ignoré ici**, pour la raison qui fait ignorer celui de
     * `Buff::place()` et d'`Empower::perform()` : la 424.1.a.1 rend la désignation légale sur une
     * unité déjà Stunned, donc ne rien faire n'est pas un échec de l'instruction. Ce que l'absence
     * produit est l'absence du cri (`GameEvent::UnitStunned` `#pas-si-deja-stunnee`), et le
     * règlement nomme lui-même la carte que ça change.
     */
    private function stun(Boardgame $game, int $seatIndex, EffectStep $step, ?string $chosen): void
    {
        $unit = $this->onBoard($game, $step, $chosen);

        if ($unit === null) {
            return;
        }

        $this->stun->perform($game, $seatIndex, $unit);
    }

    /**
     * La cible, **si elle est encore là**.
     *
     * 359.3.e.2 : une cible qui a changé de zone n'est plus légale, et 359.3.e.5 la laisse
     * simplement non affectée. `findCard()` rendant `null` couvre les deux — la carte n'existe
     * plus, ou elle a quitté le plateau — et l'instruction est ignorée (`#ignorees`).
     *
     * Les deux origines d'une cible se lisent ici dans l'ordre que `EffectStep` `#deux-cibles`
     * décrit : l'instance qu'un appelant interne portait sur le pas, sinon le choix de la 355 que
     * le `ChainItem` a figé. Elles ne coexistent jamais — la construction du pas le refuse.
     */
    /**
     * **124.1 — renvoyer l'objet désigné dans la main de son propriétaire** (task-53).
     *
     * Une ligne, parce que le geste et son cri vivent dans `ReturnToHand` — et le **booléen** qu'il
     * rend est ignoré ici, pour la raison qui fait ignorer celui de `Buff::place()` : ne rien faire
     * n'est pas un échec de l'instruction, c'est une cible qui a quitté le plateau et que la
     * 359.3.e.5 laisse simplement non affectée.
     *
     * **La source est lue comme celle d'un `empower`** (`#la-quatrieme`) : la 355.10.d fait de
     * « *return ME to my owner's hand* » un objet programmatiquement désigné plutôt qu'une cible,
     * donc le pas ne porte aucune `requirement` et `$chosen` y vaut `null`.
     */
    private function returnToHand(
        Boardgame $game,
        EffectStep $step,
        ?string $chosen,
        ?string $sourceInstanceId,
    ): void {
        $card = $this->actedUpon($game, $step, $chosen, $sourceInstanceId);

        // 391.5.a / 391.5.c.1 (task-185) — « *Banish it. When they hold, return it to their hand* »
        // (`Ashe, Focused`) : l'objet du fait d'une capacité retardée LIÉE est dans la zone où sa
        // génératrice l'a mis — le Bannissement —, et c'est de là qu'il rentre en main (108.7 / 127.1,
        // `ReturnToHand` `#le-proprietaire`). Hors de cette zone, le pas s'ignore (359.3.e.6).
        if ($card === null && $step->onEventObject && is_string($chosen)) {
            $linked = $game->findCard($chosen);
            $card = $linked?->zone() === ZoneId::Banishment ? $linked : null;
        }

        if ($card !== null) {
            $this->returnToHand->perform($game, $card);
        }
    }

    /**
     * **451 — déplacer l'objet désigné vers la Base de SON contrôleur** (task-53).
     *
     * <a id="la-destination-se-derive"></a>
     * ## La destination n'est pas portée par le pas, et c'est ce qui la rend sûre
     *
     * `EffectStep` ne gagne aucun champ : la seule forme que le compilateur accepte écrit
     * `toZone: {zoneId: base, owner: {role: controller_of_binding, targetBindingId: <sa propre
     * cible>}}` — ou, quand l'instruction nomme sa source, `owner: {role: controller}`, qui désigne
     * le même siège puisque l'objet EST la source. Dans les deux cas la destination est une
     * **fonction de l'objet déplacé**, donc elle se relit ici plutôt que de voyager.
     *
     * C'est le régime du Might Bonus appliqué à un pas (`LayersResolver` `#might-bonus`) : ce qui se
     * dérive ne se range pas. Le champ arrivera avec la **seconde** destination — un Battlefield
     * lié —, que `RiftboundEffectCompiler::moveDestination()` refuse aujourd'hui par son nom.
     *
     * **Le booléen de `byInstruction()` est ignoré**, comme partout ici : un objet qui n'est plus
     * sur une Location du Board (448.1) est une instruction que la 359.3.e.5 laisse tomber.
     */
    /**
     * <a id="vers-ou-depuis-sa-base"></a>
     * **144.4.a / 144.4.b — « *Move a friendly unit to or from its base* » rentre-t-il SANS question ?**
     * (task-160, `Unforgiven`, {@see EffectStep} `#vers-ou-depuis-sa-base`). Oui quand l'unité
     * désignée n'est PAS à sa Base : elle y rentre. À sa Base, la question de la 451.1 se pose,
     * bornée aux Battlefields. Une cible partie (359.3.e.6) ne pose rien non plus : le pas s'ignore.
     *
     * @param string|list<string>|null $chosen
     */
    private function goesBackToItsBase(Boardgame $game, EffectStep $step, string|array|null $chosen): bool
    {
        if (!$step->movesToOrFromBase) {
            return false;
        }

        $instanceId = is_array($chosen) ? ($chosen[0] ?? null) : $chosen;
        $card = is_string($instanceId) ? $game->findCard($instanceId) : null;
        $where = $card === null ? null : $game->locationOf($card->instanceId);

        return $where === null || $where !== ZoneId::Base->value . ':' . $card?->controllerIndex();
    }

    private function moveToBase(
        Boardgame $game,
        EffectStep $step,
        ?string $chosen,
        ?string $sourceInstanceId,
        ?int $baseSeat = null,
        // 204.4 (task-229) — le siège qui cause le Move, le contrôleur de la résolution (`StandardMove` `#la-taxe-par-effet`).
        ?int $causedBy = null,
    ): void {
        $card = $this->actedUpon($game, $step, $chosen, $sourceInstanceId);

        if ($card !== null) {
            $this->standardMove->byInstruction($game, $card, PlayLocation::base(), $baseSeat, $causedBy);
        }
    }

    /**
     * <a id="ici-est-la-destination"></a>
     * **359.3.f.1 — « *move an enemy unit **to here*** » : la destination est la Location de la
     * SOURCE**, relue au moment de l'exécution (task-83 T2).
     *
     * ```
     * 359.3.f.1. "Here" refers to the Location of the source of the effect.
     * ```
     *
     * Le troisième jumeau de `moveToBase()`, et il passe par le **même** `byInstruction()` :
     * Contested (452), le Showdown (453), le Combat (454), la 455 et le cri `move_completed` sont
     * gratuits pour les trois (`StandardMove` `#la-meme-machinerie`). Ce qui change est d'où vient
     * la `PlayLocation` — la Base de l'objet déplacé là-bas, une case NOMMÉE dans la 451.1, la
     * Location de la source ici.
     *
     * **Elle se relit et ne voyage pas** : la source peut avoir bougé entre la finalisation et la
     * résolution, et c'est son lieu de MAINTENANT que la règle nomme
     * ({@see EffectStep} `#la-destination-se-derive`).
     *
     * **Une source qui n'est à aucun Battlefield fait laisser tomber l'instruction** (359.3.e.5),
     * et c'est la seule lecture sûre : `PlayLocation` ne sait nommer que « la Base » sans dire
     * DE QUI (355.2.a), donc une source à une Base rendrait « la Base de l'objet déplacé » — un
     * lieu que la carte n'a pas écrit. Aucune des quatre cartes du corpus n'y tombe : les trois
     * qui compilent déclenchent sur un fait de Battlefield.
     */
    private function moveToSourceLocation(
        Boardgame $game,
        EffectStep $step,
        ?string $chosen,
        ?string $sourceInstanceId,
        EventFacts $facts = new EventFacts(),
        ?int $causedBy = null,
    ): void {
        $card = $this->actedUpon($game, $step, $chosen, $sourceInstanceId);
        // <a id="le-lieu-dun-retarde"></a>
        // 359.3.f.3.b / 393 (task-209) — une capacité RETARDÉE n'a pas de source : « *this battlefield* » est le lieu
        // que sa capacité génératrice a NOTÉ, voyagé jusqu'ici sous la clef de fait `at` (`DelayedAbility`
        // `#le-lieu-note`). Une source, elle, se relit maintenant (359.3.f.2).
        $here = $sourceInstanceId === null ? $facts->at() : $game->locationOf($sourceInstanceId);

        if ($card === null
            || $here === null
            || !str_starts_with($here, ZoneId::Battlefield->value . ':')
        ) {
            return;
        }

        $this->standardMove->byInstruction($game, $card, PlayLocation::fromId($here), causedBy: $causedBy, cause: $facts);
    }

    /**
     * <a id="avec-lobjet-du-fait"></a>
     * **421.1 / 383.4.a — « *When a friendly unit moves from my location, I may be moved WITH IT* »**
     * (`Stealthy Pursuer`, task-154) : la destination est la Location où se trouve l'objet du fait,
     * relue à l'exécution par le même `byInstruction()` que les trois autres destinations dérivées.
     *
     * **Deux façons de n'avoir rien à faire, et les deux sont la 359.3.e.6** : l'objet du fait n'est
     * plus à aucune Location (il est mort entre-temps), ou l'objet déplacé y est DÉJÀ — la 448.1
     * demande un changement de position.
     */
    private function moveWithEventObject(
        Boardgame $game,
        EffectStep $step,
        ?string $chosen,
        ?string $sourceInstanceId,
        EventIdentity $identity,
        EventFacts $facts = new EventFacts(),
        ?int $causedBy = null,
    ): void {
        $card = $this->actedUpon($game, $step, $chosen, $sourceInstanceId);
        // 383.4.a (task-181) — la Location que le fait a NOTÉE l'emporte : c'est là qu'il est arrivé
        // (« *that battlefield* », `Vex, Mocking`), l'objet a pu bouger ou périr depuis. À défaut,
        // là où l'objet se trouve maintenant (« *with it* », `Stealthy Pursuer`).
        $there = $facts->at()
            ?? ($identity->instanceId === null ? null : $game->locationOf($identity->instanceId));

        if ($card === null || $there === null || $game->locationOf($card->instanceId) === $there) {
            return;
        }

        // 107.1.a — `locationOf()` nomme une Base par son siège, `PlayLocation` par « la sienne » :
        // une unité AMIE (le seul occupant) rentre dans la Base de son contrôleur, qui est celle-là.
        $this->standardMove->byInstruction(
            $game,
            $card,
            str_starts_with($there, ZoneId::Base->value . ':') ? PlayLocation::base() : PlayLocation::fromId($there),
            causedBy: $causedBy,
            cause: $facts,
        );
    }

    /**
     * **421.1 — deux Moves, la source puis le désigné** (`Tideturner`, `EffectStep`
     * `#echanger-avec-la-source`). Les deux Locations sont lues AVANT le premier Move ; rien ne
     * bouge quand l'un des deux a quitté le Board ou qu'ils partagent déjà la même (359.3.e.6,
     * 448.1). Chaque Move passe par `byInstruction()`, donc chacun crie son `move_completed` (455).
     */
    private function exchangeWithSource(Boardgame $game, ?string $chosen, ?string $sourceInstanceId, ?int $causedBy = null): void
    {
        $me = $sourceInstanceId === null ? null : $game->findCard($sourceInstanceId);
        $it = $chosen === null ? null : $game->findCard($chosen);
        $mine = $me === null ? null : $game->locationOf($me->instanceId);
        $theirs = $it === null ? null : $game->locationOf($it->instanceId);

        if ($me === null || $it === null || $mine === null || $theirs === null || $mine === $theirs) {
            return;
        }

        $this->standardMove->byInstruction($game, $me, self::playLocationOf($theirs), causedBy: $causedBy);
        $this->standardMove->byInstruction($game, $it, self::playLocationOf($mine), causedBy: $causedBy);
    }

    /**
     * **421.1 — deux désignés échangent leurs Locations** (`Smoke and Mirrors`, `EffectStep`
     * `#echanger-deux-designes`) : la forme de `exchangeWithSource()` entre deux objets désignés, les deux
     * Locations lues AVANT le premier Move ; rien ne bouge quand l'un a quitté le Board, qu'ils partagent
     * la même, ou qu'aucun des deux ne porte le mot-clef exigé (359.3.f.2, lu à l'exécution).
     */
    private function exchangeTwoDesignated(Boardgame $game, EffectStep $step, ?string $first, ?string $second, ?int $causedBy = null): void
    {
        $one = $first === null ? null : $game->findCard($first);
        $other = $second === null ? null : $game->findCard($second);
        $here = $one === null ? null : $game->locationOf($one->instanceId);
        $there = $other === null ? null : $game->locationOf($other->instanceId);

        if ($one === null || $other === null || $here === null || $there === null || $here === $there) {
            return;
        }

        $keyword = $step->exchangeRequires;

        if ($keyword !== null) {
            $keywords = new KeywordsResolver($this->printed ?? throw new \LogicException('Rule 816.3: no reader of printed keywords.'));

            if (!$keywords->has($game, $one, $keyword) && !$keywords->has($game, $other, $keyword)) {
                return;
            }
        }

        $this->standardMove->byInstruction($game, $one, self::playLocationOf($there), causedBy: $causedBy);
        $this->standardMove->byInstruction($game, $other, self::playLocationOf($here), causedBy: $causedBy);
    }

    /** 107.1.a — une Base se nomme « la sienne » : les deux objets sont amis, donc c'est la même. */
    private static function playLocationOf(string $location): PlayLocation
    {
        return str_starts_with($location, ZoneId::Base->value . ':') ? PlayLocation::base() : PlayLocation::fromId($location);
    }

    /**
     * <a id="la-ou-est-lobjet-designe"></a>
     * **448.1 — « *Move an enemy unit. Then choose another enemy unit at its destination* »**
     * (`Dragon's Rage`, task-154) : la destination est la Location de l'objet désigné au rang
     * cité, relue à l'exécution. Rien à faire quand l'un des deux n'est plus sur le Board, ou quand
     * l'objet déplacé y est DÉJÀ (359.3.e.6, 448.1).
     */
    private function moveToWhereTheDesignatedIs(
        Boardgame $game,
        EffectStep $step,
        ?string $chosen,
        ?string $sourceInstanceId,
        ?string $designated,
        ?int $causedBy = null,
        EventFacts $facts = new EventFacts(),
    ): void {
        $card = $this->actedUpon($game, $step, $chosen, $sourceInstanceId);
        $there = $designated === null ? null : $game->locationOfDesignated($designated);

        if ($card === null || $there === null || $game->locationOf($card->instanceId) === $there) {
            return;
        }

        // 107.1.a — une Base se nomme « la sienne » : l'objet déplacé et l'objet désigné sont tous
        // deux ennemis, donc ils partagent le contrôleur dont cette Base est la sienne (487, Duel).
        $this->standardMove->byInstruction(
            $game,
            $card,
            str_starts_with($there, ZoneId::Base->value . ':') ? PlayLocation::base() : PlayLocation::fromId($there),
            causedBy: $causedBy,
            cause: $facts,
        );
    }

    /**
     * <a id="un-siege-deplace-le-sien"></a>
     * **412.1 / 355.10.e / 421.1 — « *Then, choose an opponent. They move a unit they control to the same
     * battlefield* »** (`Call to Battle`, task-192) : l'objet qu'un AUTRE siège a désigné en résolution
     * va là où est l'objet désigné au rang `$designated` (`#la-ou-est-lobjet-designe`) — la case où le
     * premier Move vient de l'envoyer. Le même `byInstruction()` que tout Move par instruction.
     *
     * **La case de la SOURCE** (« *to my battlefield* », `Angler Wyrm`, task-231) est l'autre destination de ce geste,
     * lue par `moveDesignatedToTheSource()` : le pas porte `derivesLocationFromSource` au lieu d'un rang.
     */
    public function moveDesignatedByASeat(Boardgame $game, CardInstance $card, ?string $designated, ?int $causedBy = null): void
    {
        $there = $designated === null ? null : $game->locationOfDesignated($designated);

        if ($there === null || $game->locationOf($card->instanceId) === null || $game->locationOf($card->instanceId) === $there) {
            return;
        }

        $this->standardMove->byInstruction($game, $card, self::playLocationOf($there), causedBy: $causedBy);
    }

    /**
     * **359.3.f.1 (task-231) — « *Choose an opponent. They must move a unit they control TO MY BATTLEFIELD* »**
     * (`Angler Wyrm`) : le jumeau de `moveDesignatedByASeat()` dont la destination est la Location de la SOURCE, relue
     * maintenant (`#un-siege-deplace-le-sien`). Une source qui n'est sur aucun Battlefield — à la Base, ou partie —
     * rend l'instruction IGNORÉE (359.3.e.6, ⚖️ n°3 en A : l'information est indisponible), et une unité déjà là n'a
     * aucun Move à faire (448.1). Le Move est causé par le contrôleur de la capacité (`$causedBy`), comme pour `Call to
     * Battle` : Contested (452) et le cri `move_completed` suivent `byInstruction()`.
     */
    public function moveDesignatedToTheSource(Boardgame $game, CardInstance $card, ?string $sourceInstanceId, ?int $causedBy = null): void
    {
        $there = $sourceInstanceId === null ? null : $game->locationOf($sourceInstanceId);

        if ($there === null || !str_starts_with($there, ZoneId::Battlefield->value . ':')
            || $game->locationOf($card->instanceId) === null || $game->locationOf($card->instanceId) === $there
        ) {
            return;
        }

        $this->standardMove->byInstruction($game, $card, PlayLocation::fromId($there), causedBy: $causedBy);
    }

    /**
     * <a id="la-ou-lon-defend"></a>
     * **466.2.c — « *When you defend at a battlefield, you may move me **there*** » : la
     * destination est le Battlefield du Showdown COURANT**, relue au moment de l'exécution
     * (task-125).
     *
     * ```
     * 466.2.c.   … units at that battlefield gain the Attacker or Defender designation …
     * 359.3.e.6. Instructions that can't be followed because of illegal targets … are Ignored.
     * 448.1.     A Permanent changing its position from any space on the Board to another space on
     *            the Board is a Move …
     * ```
     *
     * Le quatrième jumeau de `moveToBase()`, par le **même** `byInstruction()` : Contested (452),
     * le Showdown (453), le Combat (454), la 455 et le cri `move_completed` sont gratuits
     * (`StandardMove` `#la-meme-machinerie`).
     *
     * <a id="rien-nest-stocke-de-la-defense"></a>
     * **Rien n'est stocké, et c'est pourquoi aucun schéma ne monte** : la désignation est criée par
     * le ménage de la 323.2, *dans* le Showdown qu'elle décrit, et ce Showdown est encore ouvert
     * quand la capacité déclenchée résout — la Chain se vide avant que la 468 ne l'emporte. Le lieu
     * se relit donc du plateau, exactement comme « *here* » se relit sur la source.
     *
     * **Deux façons de n'avoir rien à faire, et les deux sont la 359.3.e.6** : plus aucun Showdown
     * (l'objet à déplacer n'a plus de « *there* »), et un objet DÉJÀ là — la 448.1 demande un
     * changement de position, donc « bouger » vers sa propre case n'est pas un Move.
     */
    private function moveToDefendedBattlefield(
        Boardgame $game,
        EffectStep $step,
        ?string $chosen,
        ?string $sourceInstanceId,
        ?int $causedBy = null,
        EventFacts $facts = new EventFacts(),
    ): void {
        $card = $this->actedUpon($game, $step, $chosen, $sourceInstanceId);
        $showdown = $game->showdown();

        if ($card === null || $showdown === null) {
            return;
        }

        $there = PlayLocation::battlefield($showdown->battlefieldIndex);

        if ($game->locationOf($card->instanceId) === $there->id()) {
            return;
        }

        $this->standardMove->byInstruction($game, $card, $there, causedBy: $causedBy, cause: $facts);
    }

    /**
     * <a id="lobjet-du-pas"></a>
     * **L'objet sur lequel l'instruction d'un rang agit**, pour les appelants qui ne sont pas cette
     * boucle.
     *
     * Elle rend `null` pour un rang qui n'existe pas et pour un objet qui a quitté le Board, ce que
     * `#ignorees` traite partout de la même façon (359.3.e.5). Elle reste **privée** : ce que les
     * couches au-dessus demandent est la liste des cases, jamais l'unité
     * ({@see self::destinationsForStep()}).
     *
     * @param array<int, string> $targets 355.15 — les cibles figées, clefées par le rang du pas
     */
    private function objectOfStep(
        Boardgame $game,
        CompiledEffect $effect,
        int $stepIndex,
        array $targets,
        ?string $sourceInstanceId,
        EventIdentity $identity = new EventIdentity(),
    ): ?CardInstance {
        $step = $effect->steps[$stepIndex] ?? null;

        if ($step === null) {
            return null;
        }

        return $this->actedUpon($game, $step, $this->chosenFor($step, $stepIndex, $targets, $identity), $sourceInstanceId);
    }

    /**
     * <a id="les-autres-unites-amies"></a>
     * **355.5 / 740.1.a — « *choose ANOTHER friendly unit* »** (task-204, {@see NamingVocabulary::OtherFriendlyUnit}) :
     * les unités du Board que `$seatIndex` contrôle, sauf la source et l'objet auquel elle est attachée, dans
     * l'ordre du Board (la Base, puis chaque Battlefield). Le SEUL lecteur de cette population : l'arrêt qui
     * décide s'il y a lieu de demander (`PlayCard` `#nommer`), la garde qui refuse une réponse hors liste
     * (`PlayCard::name()`) et l'énumérateur qui l'offre (`RiftboundNamingChoice`) — jamais deux listes.
     *
     * @return list<CardInstance>
     */
    public function otherFriendlyUnits(Boardgame $game, CardInstance $source, int $seatIndex): array
    {
        $zones = [$game->player($seatIndex)->base];

        foreach ($game->battlefields() as $battlefield) {
            $zones[] = $battlefield->units;
        }

        $units = [];

        foreach ($zones as $zone) {
            foreach ($zone->cards() as $card) {
                if ($card->instanceId === $source->instanceId || $card->instanceId === $source->attachedToInstanceId()
                    || $card->controllerIndex() !== $seatIndex
                    || !in_array('unit', $this->printed?->cardTypesOf($card) ?? [], true)
                ) {
                    continue;
                }

                $units[] = $card;
            }
        }

        return $units;
    }

    /**
     * <a id="ou-ce-pas-peut-envoyer"></a>
     * **448.1 / 451.1 — les Locations que le Move de ce rang peut viser**, ou `[]` quand il n'y a
     * rien à déplacer.
     *
     * **Le seul lecteur de cette question dans tout le moteur**, et c'est ce qui le justifie :
     * TROIS couches la posent — l'énumérateur qui offre les cases
     * ({@see \App\Plugin\Riftbound\Service\GameSetup\RiftboundLocationChoice}), l'arrêt qui
     * décide s'il y a lieu de demander (`PlayCard` `#la-location-demandee`) et la garde qui refuse
     * une case hors liste (`PlayCard::moveToLocation()`). Trois lectures séparées auraient dû
     * rendre le même verdict à l'octet près, avec la même résolution de `boundToStep` et la même
     * lecture d'origine — `#jamais-deux-listes` posé sur une liste de cases.
     *
     * **Le `[]` est un aveu et jamais une erreur** : l'objet a quitté le Board entre l'annonce et
     * ce rang (359.3.e.5), ou il n'est sur aucune Location (448.1). L'appelant en tire une
     * inaction, ce que la 359.3.e.6 appelle « ignorée ».
     *
     * @param array<int, string> $targets 355.15 — les cibles figées, clefées par le rang du pas
     *
     * @return list<PlayLocation>
     */
    public function destinationsForStep(
        Boardgame $game,
        CompiledEffect $effect,
        int $stepIndex,
        array $targets,
        ?string $sourceInstanceId,
        int $seatIndex = 0,
    ): array {
        $step = $effect->steps[$stepIndex] ?? null;

        // <a id="deux-questions-de-destination"></a>
        // 355.2.a contre 448.1 — deux questions et deux listes, et c'est le PAS qui dit laquelle.
        // Un Move part d'une Location du Board et peut viser un Battlefield qu'on ne contrôle pas ;
        // un Play n'a AUCUNE origine sur le Board — sa carte est au Trash ou en main — et ne vise
        // que ce que la 355.2.a autorise ({@see \App\Plugin\Riftbound\Game\Play\PlayDestinations}
        // `#pourquoi-une-classe`). C'est aussi pourquoi la carte n'est pas cherchée par
        // `objectOfStep()`, dont le filtre « sur le Board » (359.3.e.5) répondrait `null`.
        $playStep = $step?->limitedPlayStep();

        if ($playStep !== null) {
            $card = $this->cardToPlay($game, $playStep, $stepIndex, $targets, $sourceInstanceId);
            $play = $playStep->play ?? throw new \LogicException('Rule 420.3: a play step carries its terms.');

            // 412.1 — les cases se lisent pour le siège qui JOUE, et « *its owner plays it* » en
            // fait le propriétaire de la carte : la 355.2.a nomme « *the CONTROLLER's base or a
            // Battlefield the controller controls* », donc les lire pour le contrôleur de la
            // résolution offrirait la Base d'en face ({@see \App\Plugin\Riftbound\Game\Play\LimitedPlay}
            // `#qui-joue`).
            return $card === null
                ? []
                : $this->playDestinations->forCard(
                    $game,
                    $play->byOwner ? $card->ownerIndex() : $seatIndex,
                    $card,
                    $play,
                    // 359.3.f.1 — « *play it here* » lit la Location de la SOURCE, donc elle voyage
                    // jusqu'à l'énumérateur comme elle voyage déjà jusqu'au `move` et au token.
                    $sourceInstanceId,
                    // 355.2.b (task-208) — « *to that battlefield* » : le Battlefield que le rang lié a désigné
                    // (`LimitedPlayDestination` `#le-battlefield-designe`), lu dans la table de la 355.15.
                    $play->locationOfStep === null
                        ? null
                        : self::battlefieldIndexOfInstance($game, $targets[$play->locationOfStep] ?? null),
                );
        }

        // <a id="la-troisieme-question"></a>
        // 440.2.b.1 — la TROISIÈME question de destination, et c'est la MÊME liste que la seconde :
        // « *any location on the Board that they can be played to* » renvoie à la 355.2.a. Ce qui
        // change est qu'aucun objet n'existe encore, donc rien à typer et rien à chercher
        // ({@see \App\Plugin\Riftbound\Game\Play\PlayDestinations} `#aucune-instance-nexiste-encore`).
        if ($step?->effect === ExecutableEffect::CreateObject && $step->choosesLocation) {
            // 830.1.b (task-222) — un token `[Deploy]` (le Bomb, 187.12) : chaque Battlefield, jamais la Base.
            return $this->playDestinations->forToken(
                $game,
                $seatIndex,
                $step->token !== null && $this->playDestinations->tokenDeploys($step->token, $seatIndex),
            );
        }

        // <a id="la-quatrieme-question"></a>
        // 355.10.b — la QUATRIÈME question de destination, et la première qui n'en soit pas une :
        // « *Deal 3 to all enemy units at a battlefield* » ne déplace rien et ne crée rien, elle
        // nomme le LIEU où sa population se trouve (« *TARGETS a battlefield, but not any units* »).
        // La liste n'est donc ni celle du Move (448.1, qui part d'une origine) ni celle du Play
        // (355.2.a, qui se borne aux cases du contrôleur) mais **tous les Battlefields du Board**,
        // contrôlés ou non — la carte ne restreint rien, et restreindre à sa place offrirait moins
        // qu'elle.
        if ($step?->choosesLocation === true && $step->eachRequirement?->atBattlefield === true) {
            return array_map(
                static fn (int $index): PlayLocation => PlayLocation::battlefield($index),
                array_keys($game->battlefields()),
            );
        }

        $object = $this->objectOfStep($game, $effect, $stepIndex, $targets, $sourceInstanceId);

        if ($object === null) {
            return [];
        }

        $destinations = $this->standardMove->destinationsByInstruction($game, $object);

        // <a id="a-un-battlefield-seulement"></a>
        // 355.10.b — « *to a different **battlefield*** » (`Imposing Challenger`) : la carte borne
        // les réponses, et ce que la 448.1 offre en plus est la **Base**. La retirer est le seul
        // endroit où cette borne se lit — celui qui répond à « où ce Move peut-il envoyer ? », donc
        // l'offre, l'arrêt et la garde à la fois (`#ou-ce-pas-peut-envoyer`).
        if ($step?->destinationHoldsAFellow === true) {
            // <a id="la-ou-sont-les-siens"></a>
            // 451.1 / 198.1 (task-168) — « *to a location where there's a unit with the same
            // controller* » (`Temptation`) : une Location — un Battlefield ou la Base de ce
            // contrôleur — où une AUTRE de ses unités se trouve déjà, lue sur le Board de l'instant.
            $destinations = array_values(array_filter(
                $destinations,
                fn (PlayLocation $location): bool => $this->holdsAFellowOf($game, $location, $object),
            ));
        }

        if ($step?->destinationIsOpen === true) {
            // <a id="un-battlefield-open"></a>
            // 170.11.c (task-169) — « *open* » : aucune unité présente, aucun contrôleur.
            $destinations = array_values(array_filter(
                $destinations,
                static fn (PlayLocation $location): bool => $location->battlefieldIndex !== null
                    && $game->battlefieldAt($location->battlefieldIndex)->units->cards() === []
                    && $game->battlefieldAt($location->battlefieldIndex)->controllerIndex() === null,
            ));
        }

        $filter = $step?->destinationFilter;

        if ($filter !== null) {
            // `EffectStep` `#le-filtre-de-destination` (task-192) — « *a battlefield you control* »,
            // « *an occupied enemy battlefield* » : ce que la carte dit du Battlefield, relu pour le siège
            // de la résolution ; la Base n'en est jamais un (198.1).
            $destinations = array_values(array_filter(
                $destinations,
                static fn (PlayLocation $location): bool => $location->battlefieldIndex !== null
                    && $filter->admits($game, $location->battlefieldIndex, $seatIndex),
            ));
        }

        return $step?->destinationIsBattlefield === true
            ? array_values(array_filter(
                $destinations,
                static fn (PlayLocation $location): bool => $location->battlefieldIndex !== null,
            ))
            : $destinations;
    }

    /** `#la-ou-sont-les-siens` — une autre unité contrôlée par le contrôleur de `$moved` est-elle là ? */
    private function holdsAFellowOf(Boardgame $game, PlayLocation $location, CardInstance $moved): bool
    {
        $seat = $moved->controllerIndex();
        $there = $location->battlefieldIndex === null
            ? $game->player($seat)->base->cards()
            : $game->battlefieldAt($location->battlefieldIndex)->units->cards();

        foreach ($there as $card) {
            if ($card->instanceId !== $moved->instanceId && $card->controllerIndex() === $seat
                && in_array('unit', $this->playDestinations->cardTypesOf($card), true)
            ) {
                return true;
            }
        }

        return false;
    }

    /**
     * <a id="lensemble-dun-lieu"></a>
     * **355.10.b — l'ensemble dont le Battlefield vient d'être NOMMÉ par le contrôleur.**
     *
     * ```
     * 355.10.b. e.g., "Kill all units at a battlefield" TARGETS a battlefield, but not any units.
     * 355.10.d. It is programmatically selected based on its characteristics rather than chosen by
     *           the spell or ability's controller.
     * ```
     *
     * Le QUATRIÈME geste du même arrêt, et le seul qui n'envoie ni ne fasse naître rien : la case
     * nommée **borne une population**, puis le pas s'applique à chacun de ses membres exactement
     * comme un `each` ordinaire (`#chacun`). C'est `eachOf()` qui l'exécute, avec le MÊME
     * énumérateur que tous les autres — une seconde façon de dire « les unités ennemies d'ici »
     * aurait fini par ne plus coïncider avec la première.
     *
     * **Le lieu n'est stocké nulle part** : il vit dans la réponse, qui fait le geste, et
     * `resumeResolution()` repart au rang suivant — la stance de `createTokenAtChosenLocation()` et
     * de `moveToChosenLocation()`. Le porter sur le plateau aurait demandé un champ pour un fait
     * qui ne survit pas à son propre pas.
     */
    public function applyEachAtChosenLocation(
        Boardgame $game,
        int $seatIndex,
        CompiledEffect $effect,
        int $stepIndex,
        ?string $sourceInstanceId,
        PlayLocation $location,
    ): void {
        $step = $effect->steps[$stepIndex] ?? throw new \LogicException(sprintf(
            'Rule 355.10.b: step %d does not exist, so no set is bounded there.',
            $stepIndex,
        ));

        $requirement = $step->eachRequirement ?? throw new \LogicException(
            'Rule 355.10.d: a set bounded to one battlefield is described by an each requirement.',
        );

        $this->eachOf($game, $seatIndex, $step, $requirement, $sourceInstanceId, atLocation: $location->id());
    }

    /**
     * <a id="la-case-dun-token"></a>
     * **440.2.b.1 — le token dont la case vient d'être NOMMÉE par le contrôleur.**
     *
     * Le jumeau de {@see self::moveToChosenLocation()} pour l'autre geste que l'arrêt de la 451.1
     * sert : là une unité du Board part ailleurs, ici un objet naît (440.1). Le geste appartient à
     * la **réponse** et pas à la boucle, et `resumeResolution()` repart au rang **suivant**.
     *
     * **Aucune vérification de liste ici** : la garde vit chez l'appelant
     * (`PlayCard::moveToLocation()`), qui confronte la case reçue à `destinationsForStep()` avant
     * d'appeler — le lecteur unique, comme pour un Move.
     */
    public function createTokenAtChosenLocation(
        Boardgame $game,
        int $seatIndex,
        CompiledEffect $effect,
        int $stepIndex,
        PlayLocation $destination,
    ): void {
        $step = $effect->steps[$stepIndex] ?? throw new \LogicException(sprintf(
            'Rule 440.2.b.1: step %d does not exist, so no object is created there.',
            $stepIndex,
        ));

        // `#n-tokens` — le compte d'une recette se lit ICI, à la réponse : la boucle s'est arrêtée
        // avant ce rang, donc rien ne l'a encore résolu (359.3.f.4).
        if ($step->derivedAmount !== null) {
            $item = $game->topChainItem();
            $read = $this->derived($game, $seatIndex, $step->derivedAmount, $item?->instanceId, null, new EventFacts(), []);
            $step = $step->withResolvedAmount($read ?? 0);
        }

        foreach ($this->createTokens($game, $seatIndex, $step, $destination) as $ordinal => $created) {
            $this->noteCreated($game, $stepIndex, $created, $step, $ordinal);
        }
    }

    /**
     * <a id="ici-est-la-case"></a>
     * **359.3.f.1 — « *play a … token here* » : la Location de la SOURCE, relue à l'exécution.**
     *
     * Le jumeau de `moveToSourceLocation()`, et la même borne : une source qui n'est à aucun
     * Battlefield fait **ignorer** l'instruction (359.3.e.6) plutôt que poser le token à la Base —
     * « la Base » sans dire de qui n'est pas ce que la carte a écrit, et poser d'office
     * appliquerait PLUS que la carte. Une source morte entre le déclenchement et la résolution
     * (808.1.d) y tombe exactement de la même façon.
     */
    private function createTokenHere(
        Boardgame $game,
        int $seatIndex,
        EffectStep $step,
        ?string $sourceInstanceId,
    ): void {
        $here = $sourceInstanceId === null ? null : $game->locationOf($sourceInstanceId);

        if ($here === null || !str_starts_with($here, ZoneId::Battlefield->value . ':')) {
            return;
        }

        $this->createTokens($game, $seatIndex, $step, PlayLocation::fromId($here));
    }

    /**
     * <a id="n-tokens"></a>
     * **440 / 359.3.f.4 — autant d'objets que le pas en dit** (`Arise!`, task-170 —
     * `RiftboundEffectCompiler` `#des-tokens-comptes`) : un pas sans nombre en crée UN, un nombre
     * résolu (le compte de la recette, lu à ce rang) en crée autant, zéro aucun.
     *
     * @return list<string> les instances créées, dans l'ordre
     */
    private function createTokens(Boardgame $game, int $seatIndex, EffectStep $step, PlayLocation $location): array
    {
        $created = [];

        for ($i = 0; $i < ($step->amount ?? 1); ++$i) {
            // 370.1.c (task-209) — chaque création peut être remplacée par elle-même plus ses copies
            // (`CreateToken` `#le-site-de-creation`) : toutes sont rendues, dans l'ordre.
            foreach ($this->createToken->create($game, $seatIndex, $this->describedToken($step), $location) as $card) {
                $created[] = $card->instanceId;
            }
        }

        return $created;
    }

    /**
     * <a id="le-token-cite"></a>
     * **359.3.e.14 — « *Play a 2 [M] Sand Soldier unit token. You may pay [Y] to ready **it*** »**
     * (`Guards!`, task-168) : une instruction suivante cite l'objet que ce rang vient de CRÉER. Ce
     * n'est ni une cible (440.2 crée sans désigner) ni la source, donc le rang lié n'a rien dans la
     * table figée de l'étape 2 : l'instance créée y est NOTÉE, sur une clef de travail de l'item qui
     * résout ({@see ChainItem::createdKey()}), et `RiftboundTargetChoice::designationsOn()` la rend au rang du
     * `create_token` — la table que lisent les reprises d'après une question (le « *you may pay* »
     * en est une). Seul un descripteur `cited` est noté : aucun autre token n'écrit rien.
     */
    private function noteCreated(Boardgame $game, int $index, string $created, EffectStep $step, int $ordinal = 0): void
    {
        if ($step->token?->cited === true) {
            $game->topChainItem()?->replaceWorkingChoice(ChainItem::createdKey($index, $ordinal), $created);
        }
    }

    /**
     * **440.3 — l'objet que ce pas décrit**, jamais nul : {@see EffectStep} `#coherence` refuse un
     * `create_object` sans descripteur, et ce garde est le doublon d'exécution de ce refus.
     */
    private function describedToken(EffectStep $step): CreatedToken
    {
        return $step->token ?? throw new \LogicException(
            'Rule 440.3: a Create instruction reached execution without a described object.',
        );
    }

    /**
     * <a id="le-montant-a-repartir"></a>
     * **715.3 — le montant à RÉPARTIR** : l'imprimé plus le Bonus Damage, appliqué UNE fois au
     * total et jamais par cible (« *the Bonus Damage applies to the amount of Damage that will be
     * Split* »). Le Bonus se chiffre relativement à la première cible, qui dit la Location d'un
     * Bonus de lieu : toutes celles d'un « *here* » la partagent.
     */
    /**
     * @param array<int, string|list<string>> $targets
     */
    public function splitTotal(
        Boardgame $game,
        int $seatIndex,
        EffectStep $step,
        ?string $sourceInstanceId,
        CardInstance $first,
        // 355.15 (task-186) — la table figée, pour un montant DÉRIVÉ (`RiftboundEffectCompiler`
        // `#un-split-derive`) : la Might de celui qui frappe, relue à cet instant (359.3.f.4).
        array $targets = [],
    ): int {
        $printed = (int) $step->amount;

        if ($step->derivedAmount !== null) {
            $single = [];
            foreach ($targets as $rank => $chosen) {
                $one = is_string($chosen) ? $chosen : ($chosen[0] ?? null);
                if (is_string($one)) {
                    $single[$rank] = $one;
                }
            }

            $printed = $this->derived(
                $game,
                $seatIndex,
                $step->derivedAmount,
                $sourceInstanceId,
                $this->conditionSubject($step->derivedAmount, $single, $sourceInstanceId),
                new EventFacts(),
                $single,
            ) ?? 0;
        }

        return max(0, $printed + ($this->bonusDamage?->forDeal($game, $seatIndex, $sourceInstanceId, $first) ?? 0)
            + $this->ownBonusDamage($game, $seatIndex, $step, $sourceInstanceId));
    }

    /**
     * <a id="le-bonus-du-sort"></a>
     * **713 / 715.1 (task-194) — le Bonus Damage que le sort accorde à son propre Deal** (`EffectStep`
     * `#son-bonus-de-degats`, `Consuming Curse`) : un compte du Trash du contrôleur, lu MAINTENANT (359.3.f.4)
     * par le balayage qui sait lire une zone, le nom comparé à celui de la source. `0` sans Bonus écrit, ou sur
     * un plateau monté à la main (aucune lecture des caractéristiques imprimées).
     */
    private function ownBonusDamage(Boardgame $game, int $seatIndex, EffectStep $step, ?string $sourceInstanceId): int
    {
        $bonus = $step->bonusDamage;

        if ($bonus === null || $bonus->population === null || $this->printed === null) {
            return 0;
        }

        $counted = (new BoardPopulation($this->printed))->matching($game, $seatIndex, $sourceInstanceId, $bonus->population);

        return (int) $bonus->factor * count($counted ?? []);
    }

    /**
     * **355.14.e / 418 — infliger une répartition figée**, cible par cible, sans rajouter de Bonus :
     * la 715.3 l'a déjà mis dans le total (`#le-montant-a-repartir`).
     *
     * @param array<string, int> $amounts instance → montant
     */
    public function dealSplit(Boardgame $game, array $amounts, int $seatIndex = 0): void
    {
        foreach ($amounts as $instanceId => $amount) {
            $target = $game->findCard($instanceId);

            // 359.3.e.6 — une cible partie est ignorée ; 418.1.e — zéro n'inflige rien.
            if ($target !== null && $target->zone()->isOnBoard() && $amount > 0) {
                // 438 — une répartition est un dégât de sort ou de capacité comme un autre (418.6).
                $dealt = $this->prevention?->passing($game, $target, $amount, true, $seatIndex) ?? $amount;

                if ($dealt > 0) {
                    $target->markDamage($dealt, $seatIndex);
                    // 418 (task-157) — `GameEvent` `#des-degats-infliges`.
                    $game->emit(new EmittedEvent(GameEvent::DamageDealt, $seatIndex, $target->instanceId));
                }
            }
        }
    }

    /**
     * **428.4.a — bannir une carte qu'une prise de lot va jouer** (`Reinforce`, task-145,
     * {@see \App\Plugin\Riftbound\Game\Play\PlayCard} `#bannir-dans-le-lot`) : la même Game
     * Action que le pas `banish`, annonce comprise, pour qu'un seul site crie la 428.5.
     */
    public function banishForPlay(Boardgame $game, CardInstance $card): bool
    {
        return $this->banish->byInstruction($game, $card);
    }

    /**
     * <a id="la-carte-a-jouer"></a>
     * **420.3 — la carte que ce pas fait jouer**, ou `null` quand il n'y en a plus.
     *
     * Le pendant d'`actedUpon()` pour un pas qui joue, et l'unique différence est le filtre : une
     * carte à jouer est **hors** du Board par construction (420.1.a, 420.3), donc y exiger
     * `zone()->isOnBoard()` rendrait `null` à tous les coups.
     *
     * **Le `null` est un aveu et jamais une erreur** : la carte désignée à l'étape 2 a pu quitter
     * sa zone entre la finalisation et ce rang, et la 420.3.c dit alors « *nothing happens and
     * resolution continues* » — le même traitement que la 359.3.e.6 réserve à une cible disparue.
     *
     * **Ce site est le SEUL lecteur**, comme `destinationsForStep()` l'est pour les cases : la
     * garde d'exécution et l'énumérateur passent tous deux par lui.
     *
     * @param array<int, string> $targets 355.15 — les cibles figées, clefées par le rang du pas
     */
    public function cardToPlay(
        Boardgame $game,
        EffectStep $step,
        int $stepIndex,
        array $targets,
        ?string $sourceInstanceId,
    ): ?CardInstance {
        if ($step->byEachSeat && $step->boundToStep !== null && !isset($targets[$step->boundToStep])) {
            // 420.3 / 303.2.a — « *each player plays THOSE cards* » (`Promising Future`, task-150) :
            // la carte est celle que le siège ATTENDU a gardée (`PlayCard` `#chaque-siege-joue`),
            // relue dans les choix de l'item qui résout — l'énumérateur de cases et la politique
            // CPU la trouvent ainsi sans une ligne de plus.
            $suspended = $game->suspendedResolution();
            $held = $suspended === null
                ? null
                : $game->topChainItem()?->choice(PoolSelection::heldKey($step->boundToStep, $suspended->seatIndex));

            return is_string($held) && $held !== '' ? $game->findCard($held) : null;
        }

        $instanceId = $step->onSource
            ? $sourceInstanceId
            : ($step->targetInstanceId ?? $this->chosenFor($step, $stepIndex, $targets));

        return $instanceId === null ? null : $game->findCard($instanceId);
    }

    /**
     * <a id="la-destination-quon-demande"></a>
     * **451.1 — le Move dont la destination vient d'être NOMMÉE par le contrôleur.**
     *
     * Le jumeau de `moveToBase()`, et il passe par le **même** `byInstruction()` : Contested (452),
     * le Showdown (453), le Combat (454), la 455 et le cri `move_completed` sont gratuits pour les
     * deux (`StandardMove` `#la-meme-machinerie`). Ce qui change est d'où vient la `PlayLocation` —
     * dérivée de l'objet là-bas, désignée ici.
     *
     * **Le geste appartient à la RÉPONSE et pas à la boucle**, la stance de la 423.1.a et de la
     * 437.1 : `execute()` s'est arrêté à ce rang, la réponse fait le Move, et `resumeResolution()`
     * repart au rang **suivant**. Reprendre au même rang le reposerait.
     *
     * **Le booléen de `byInstruction()` est ignoré**, comme partout ici : une unité qui a quitté le
     * Board entre la question et la réponse est une instruction que la 359.3.e.5 laisse tomber.
     *
     * @param array<int, string>       $targets      355.15 — les cibles figées, clefées par le rang du pas
     * @param array<int, list<string>> $designations 355.13 — toutes les désignations, par rang
     */
    public function moveToChosenLocation(
        Boardgame $game,
        CompiledEffect $effect,
        int $stepIndex,
        array $targets,
        ?string $sourceInstanceId,
        PlayLocation $destination,
        // 355.13 (task-169) — les désignations du rang quand il en porte plusieurs (`#n-objets-une-case`).
        array $designations = [],
        int $seatIndex = 0,
    ): void {
        $many = $designations[$stepIndex] ?? [];

        if (count($many) > 1) {
            $this->moveEachToChosenLocation($game, $effect, $stepIndex, $targets, $sourceInstanceId, $destination, $many, $seatIndex);

            return;
        }

        $card = $this->objectOfStep($game, $effect, $stepIndex, $targets, $sourceInstanceId);
        $gate = $effect->steps[$stepIndex]->destinationGate ?? null;

        // `EffectStep` `#la-condition-de-la-destination` (task-192) — « *if my Might is greater than the
        // total Might of enemy units THERE* » : lue sur la case nommée, juste avant le Move (359.3.f.2).
        if ($card !== null && $gate !== null && !$gate->holds($game, $this->might, $card, $destination, $seatIndex)) {
            return;
        }

        if ($card !== null) {
            $this->standardMove->byInstruction($game, $card, $destination, causedBy: $seatIndex);
        }
    }

    /**
     * <a id="n-objets-une-case"></a>
     * **355.13 / 451.1 — « *move ANY NUMBER of your units to an open battlefield* »** (`Bard,
     * Mercurial`, task-169) : UNE case pour tous les objets du rang. La légalité de chacun est lue
     * AVANT le premier déplacement — la case était open quand elle a été nommée, et le premier arrivé
     * ne la ferme pas pour les suivants ; un objet pour lequel elle n'est pas une destination légale
     * (parti du Board, déjà là) est ignoré seul (359.3.e.6).
     *
     * @param array<int, string> $targets
     * @param list<string>       $many
     */
    private function moveEachToChosenLocation(
        Boardgame $game,
        CompiledEffect $effect,
        int $stepIndex,
        array $targets,
        ?string $sourceInstanceId,
        PlayLocation $destination,
        array $many,
        int $seatIndex = 0,
    ): void {
        $legal = [];

        foreach ($many as $instanceId) {
            $targets[$stepIndex] = $instanceId;
            $reachable = array_map(
                static fn (PlayLocation $location): string => $location->id(),
                $this->destinationsForStep($game, $effect, $stepIndex, $targets, $sourceInstanceId),
            );
            $card = $game->findCard($instanceId);

            if ($card !== null && in_array($destination->id(), $reachable, true)) {
                $legal[] = $card;
            }
        }

        // 204.4 (task-229) — « *one or more units* » : UNE cause, un paiement (`StandardMove` `#un-paiement-par-cause`).
        // Le premier Move qui a lieu vers une case taxée couvre les suivants ; un premier Move refusé n'en couvre aucun.
        $cover = null;

        foreach ($legal as $card) {
            $moved = $this->standardMove->byInstruction($game, $card, $destination, causedBy: $seatIndex, cause: $cover);

            if ($moved && $cover === null && $destination->battlefieldIndex !== null) {
                $cover = EventFacts::none()->with(EventFact::AppliedCostPaid, $destination->id());
            }
        }
    }

    /**
     * `CostGatedInstruction` `#un-montant-choisi` — le `then` d'une porte au montant CHOISI, chaque
     * pas avec X pour montant (204.3.a : « *deal THAT MUCH damage* »). X vient d'être payé.
     *
     * @param array<int, string> $targets
     */
    public function performWithAmount(
        Boardgame $game,
        int $seatIndex,
        CompiledEffect $effect,
        int $stepIndex,
        array $targets,
        ?string $sourceInstanceId,
        int $amount,
        EventIdentity $identity = new EventIdentity(),
    ): void {
        $step = $effect->steps[$stepIndex] ?? null;

        if ($step === null || !$step->effect instanceof CostGatedInstruction || !$step->effect->chosenAmount) {
            throw new \LogicException(sprintf('Rule 204.3.a: step %d does not buy with a chosen amount.', $stepIndex));
        }

        foreach ($step->effect->then as $paid) {
            $this->perform($game, $seatIndex, $paid->withResolvedAmount($amount), $stepIndex, $targets, $sourceInstanceId, purpose: $effect->purpose, identity: $identity);
        }
    }

    /**
     * **383.3.a.3 — ce que le paiement DÉBLOQUE**, exécuté au rang du `cost_gated` lui-même.
     *
     * <a id="le-then-dun-cout"></a>
     * Le pendant exact de {@see self::moveToChosenLocation()} pour le quatrième arrêt : la réponse
     * fait son geste, et c'est `resumeResolution()` qui repart au rang **suivant**. Le `then` vit
     * dans l'instruction plutôt qu'aux rangs d'après, sans quoi décliner reprendrait sur ce qu'on
     * vient de refuser de payer ({@see CostGatedInstruction} `#pourquoi-un-pas`).
     *
     * **Les pas nichés lisent la table de cibles au rang du `cost_gated`**, comme les branches d'un
     * `conditional` : ils ne peuvent porter qu'une **liaison** (359.3.e.14), une cible neuve étant
     * refusée à la compilation. Le rang passé est donc celui de la porte, et il ne sert qu'à ceux
     * qui ont une liaison — c'est-à-dire à eux tous.
     *
     * **Décliner n'a AUCUNE méthode ici**, et l'absence est le contrat : la 359.3.e.6 dit que
     * l'instruction est ignorée, donc il n'y a rien à faire — la réponse referme la question et le
     * moteur reprend au rang suivant.
     *
     * @param array<int, string> $targets 355.15 — les cibles figées, telles que la boucle les lit
     */
    public function payCostGate(
        Boardgame $game,
        int $seatIndex,
        CompiledEffect $effect,
        int $stepIndex,
        array $targets,
        ?string $sourceInstanceId,
        EventIdentity $identity = new EventIdentity(),
        // 391 (task-166) — l'adresse de l'effet, pour une inscription derrière la porte
        // (`RiftboundEffectCompiler` `#une-inscription-derriere-une-porte`).
        ?EffectAddress $address = null,
        // 204.4.b (task-229) — le fait du déclencheur, jusqu'au `then` : un Move qu'il instruit lit la taxe que le
        // Move déclencheur a payée (`StandardMove` `#un-paiement-par-cause`).
        EventFacts $facts = new EventFacts(),
    ): void {
        $step = $effect->steps[$stepIndex] ?? null;

        if ($step === null || !$step->effect instanceof CostGatedInstruction) {
            // Inatteignable depuis la réponse, qui ne s'ouvre que sur un arrêt posé par cette
            // boucle : y arriver serait du code moteur qui a perdu le fil. Bruyant plutôt que poli.
            throw new \LogicException(sprintf(
                'Rule 383.3.a.3: step %d is not a cost gate, so nothing was paid for.',
                $stepIndex,
            ));
        }

        // <a id="payer-en-designant"></a>
        // **355.12 / 429 — le coût qui DÉSIGNE se paie ICI, sur la cible du rang** (task-117). Elle
        // a été choisie à l'étape 2 avec les autres cibles de l'item, donc il n'y a rien à demander
        // — seulement à faire, avant ce que le paiement débloque.
        //
        // **Une cible partie du Board est une instruction IGNORÉE** (359.3.e.5, 359.3.e.6), et le
        // `then` ne s'exécute pas : le coût n'a pas pu être payé, donc « *If you do* » est faux.
        // C'est la réponse de `#ignorees` partout ailleurs, lue pour un coût plutôt que pour un
        // effet.
        if (!$this->payTheDesignation($game, $seatIndex, $effect, $stepIndex, $targets, $sourceInstanceId, $identity)) {
            return;
        }

        foreach ($step->effect->then as $paid) {
            $this->perform($game, $seatIndex, $paid, $stepIndex, $targets, $sourceInstanceId, $address, $facts, purpose: $effect->purpose, identity: $identity);
        }
    }

    /**
     * <a id="payer-la-designation"></a>
     * **355.12 — la moitié DÉSIGNANTE d'une porte, payée seule** : `true` quand le `then` peut suivre
     * (rien à payer par désignation, ou l'objet a payé), `false` quand l'objet est parti (359.3.e.6).
     *
     * Publique pour le second chemin qui en a besoin (task-166) : un `then` qui JOUE une carte n'est
     * pas un pas de la boucle ({@see \App\Plugin\Riftbound\Game\Play\PlayCard} `#accepter-un-cout-qui-designe`),
     * donc le Process of Play le prend APRÈS ce paiement — « *recycle a unit to play a Mech* ».
     *
     * @param array<int, string> $targets
     */
    public function payTheDesignation(
        Boardgame $game,
        int $seatIndex,
        CompiledEffect $effect,
        int $stepIndex,
        array $targets,
        ?string $sourceInstanceId,
        EventIdentity $identity = new EventIdentity(),
    ): bool {
        $step = $effect->steps[$stepIndex] ?? null;
        $designated = $step?->effect instanceof CostGatedInstruction ? $step->effect->designates : null;

        // <a id="n-objets-pour-un-cout"></a>
        // 355.12 / 355.13 (task-196) — « *kill 3 other friendly units and/or gear* » : un coût qui désigne
        // N objets EXACTEMENT les paie tous ou ne paie rien — un objet parti du Board (359.3.e.6) rend le
        // coût impayable, donc « *to score* » ne suit pas. Les N sont les ordinaux du rang, lus sur
        // l'item qui résout (`ChainItem::designationsAt()`).
        if ($designated === ExecutableEffect::Kill && $step->requirement?->minimum !== null) {
            return $this->killAllDesignated($game, $step->requirement->minimum, $stepIndex);
        }

        // 428.1 / 355.10.a (task-198) — une carte désignée dans un TRASH : elle doit y être encore
        // (359.3.e.6), et `actedUpon()` ne lit que le Board (`#bannir`).
        if ($designated === ExecutableEffect::Banish) {
            $instanceId = $this->chosenFor($step, $stepIndex, $targets, $identity);
            $card = $instanceId === null ? null : $game->findCard($instanceId);

            return $card !== null && $card->zone() === ZoneId::Trash
                && $this->banish->byInstruction($game, $card, $sourceInstanceId);
        }

        if ($designated !== null) {
            $card = $this->objectOfStep($game, $effect, $stepIndex, $targets, $sourceInstanceId, $identity);

            if ($card === null) {
                return false;
            }

            // 702.2.b — « *you may spend a buff to …* » (`Wildclaw Shaman`, task-151) : le MÊME geste
            // que le coût additionnel de carte (`PlayCard::spendBuffForCost()`). Une unité qui a
            // perdu son buff depuis l'étape 2 ne paie rien (702.2.b.1), et le `then` ne s'exécute
            // pas : « *If you do* » serait faux.
            if ($designated === ExecutableEffect::SpendBuff) {
                if (!$this->buff->spend($game, $seatIndex, $card)) {
                    return false;
                }

                $designated = null;
            }

            // 443.1.a.1 (task-197) — « *you may disempower something you control to …* » (`Profiteer`) : un
            // objet qui n'est plus Empowered à la résolution ne paie rien (le geste « *will do nothing* »),
            // et le `then` ne s'exécute pas (`RiftboundEffectCompiler` `#desempouvoir-pour-payer`).
            if ($designated === ExecutableEffect::Disempower) {
                if (!$card->zone()->isOnBoard() || !(new Disempower())->perform($card)) {
                    return false;
                }

                $designated = null;
            }

            match ($designated) {
                null => null,
                // 429.1.a.1 — l'Active Kill, le MÊME geste que `kill()` : deux appels de `Kill`
                // divergeraient sur la carte qui les départage.
                ExecutableEffect::Kill => $this->kill->byInstruction($game, $card),
                // 456 / `ReturnToHand` — « *return a unit you control here to its owner's hand* »
                // (`Emperor's Dais`, task-126). C'est le MÊME geste que le handler `return`, pour
                // la raison qui fait partager `Kill` : deux appels divergeraient sur la carte qui
                // les départage. **Ce n'est PAS la 457**, malgré le `kind` que la grammaire écrit —
                // voir `RiftboundEffectCompiler` `#deux-familles-et-un-nom-qui-ment`.
                ExecutableEffect::Return => $this->returnToHand->perform($game, $card),
                // 417.1 / 417.1.c (task-164) — un objet du Board recyclé sous le Main Deck de son
                // PROPRIÉTAIRE (`#recycler-du-board`).
                ExecutableEffect::Recycle => $this->recycleFromTheBoard($game, $card, $stepIndex),
                // Aucun autre genre n'est compilé (`RiftboundEffectCompiler` `#designer-plutot-que-payer`),
                // donc y arriver serait du code moteur qui a perdu le fil. Bruyant plutôt que poli.
                default => throw new \LogicException(sprintf(
                    'Rule 357.2: "%s" is not a cost this engine knows how to pay by designating.',
                    $designated->value,
                )),
            };
        }

        return true;
    }

    /** `#n-objets-pour-un-cout` — tue les `$count` objets désignés à ce rang, ou n'en tue aucun. */
    private function killAllDesignated(Boardgame $game, int $count, int $stepIndex): bool
    {
        $cards = [];

        foreach ($game->topChainItem()?->designationsAt($stepIndex) ?? [] as $instanceId) {
            $card = $game->findCard($instanceId);

            if ($card === null || $game->locationOf($card->instanceId) === null) {
                return false;
            }

            $cards[] = $card;
        }

        if (count($cards) !== $count) {
            return false;
        }

        foreach ($cards as $card) {
            $this->kill->byInstruction($game, $card);
        }

        return true;
    }

    /**
     * `ForEachInstruction` `#n-questions-a-un-rang` — les membres de la population de ce rang, relus
     * MAINTENANT, relativement au contrôleur de la résolution (740.1.a), dans l'ordre du balayage.
     *
     * @return list<CardInstance>
     */
    public function forEachMembers(
        Boardgame $game,
        int $seatIndex,
        CompiledEffect $effect,
        int $stepIndex,
        ?string $sourceInstanceId,
    ): array {
        $step = $effect->steps[$stepIndex] ?? null;

        if ($step === null || !$step->effect instanceof ForEachInstruction) {
            throw new \LogicException(sprintf('Rule 355.10.d: step %d is not a "for each".', $stepIndex));
        }

        return $this->affected->matching($game, $seatIndex, $step->effect->population, $sourceInstanceId);
    }

    /**
     * **702.2.b puis le `then` — un membre de « *for each … you may spend its buff to …* » accepté**
     * (task-151). Le buff est dépensé SUR le membre ; sans buff, rien n'est payé (702.2.b.1) et rien
     * n'est débloqué. Le `then` lit le membre à ce rang (`boundToStep`), la liaison de la grammaire.
     *
     * @param array<int, string> $targets
     */
    public function performForEach(
        Boardgame $game,
        int $seatIndex,
        CompiledEffect $effect,
        int $stepIndex,
        CardInstance $member,
        array $targets,
        ?string $sourceInstanceId,
        EventIdentity $identity = new EventIdentity(),
    ): void {
        $step = $effect->steps[$stepIndex] ?? null;

        if ($step === null || !$step->effect instanceof ForEachInstruction) {
            throw new \LogicException(sprintf('Rule 355.10.d: step %d is not a "for each".', $stepIndex));
        }

        if (!$this->buff->spend($game, $seatIndex, $member)) {
            return;
        }

        $targets[$stepIndex] = $member->instanceId;

        foreach ($step->effect->then as $paid) {
            $this->perform($game, $seatIndex, $paid, $stepIndex, $targets, $sourceInstanceId, purpose: $effect->purpose, identity: $identity);
        }
    }

    /**
     * {@see EachSeatMayInstruction} `#pour-chaque-adversaire-qui-la-fait` — le « oui » d'UN siège : ce
     * qu'il fait à son nom, puis, quand il n'est pas le contrôleur, ce qu'il rapporte au contrôleur.
     *
     * @param array<int, string> $targets
     */
    public function performEachSeatMay(
        Boardgame $game,
        int $seatIndex,
        int $controllerIndex,
        CompiledEffect $effect,
        int $stepIndex,
        array $targets,
        ?string $sourceInstanceId,
        EventIdentity $identity = new EventIdentity(),
    ): void {
        $step = $effect->steps[$stepIndex] ?? null;

        if ($step === null || !$step->effect instanceof EachSeatMayInstruction) {
            throw new \LogicException(sprintf('Rule 383.3.a.3: step %d is not an "each player may".', $stepIndex));
        }

        foreach ($step->effect->then as $done) {
            $this->perform($game, $seatIndex, $done, $stepIndex, $targets, $sourceInstanceId, purpose: $effect->purpose, identity: $identity);
        }

        if ($seatIndex === $controllerIndex) {
            return;
        }

        foreach ($step->effect->forEachOpponentWhoDid as $earned) {
            $this->perform($game, $controllerIndex, $earned, $stepIndex, $targets, $sourceInstanceId, purpose: $effect->purpose, identity: $identity);
        }
    }

    /**
     * <a id="lunless-subi"></a>
     * **« *… unless its controller …* » décliné** (task-145) : ce que la porte inversée fait SUBIR,
     * exécuté au nom du contrôleur de la résolution ({@see CostGatedInstruction}
     * `#un-unless-est-une-porte-inversee`).
     *
     * @param array<int, string> $targets
     */
    public function performGatedEffect(
        Boardgame $game,
        int $seatIndex,
        CompiledEffect $effect,
        int $stepIndex,
        array $targets,
        ?string $sourceInstanceId,
        EventIdentity $identity = new EventIdentity(),
    ): void {
        foreach ($this->punitiveGate($effect, $stepIndex)->then as $suffered) {
            $this->perform($game, $seatIndex, $suffered, $stepIndex, $targets, $sourceInstanceId, purpose: $effect->purpose, identity: $identity);
        }
    }

    /**
     * `CostGatedInstruction` `#sinon` (task-200) — la porte DÉCLINÉE exécute sa branche « *Otherwise* », au nom
     * du contrôleur de la résolution, sur la même table de cibles.
     *
     * @param array<int, string> $targets
     */
    public function performDeclinedGate(
        Boardgame $game,
        int $seatIndex,
        CompiledEffect $effect,
        int $stepIndex,
        array $targets,
        ?string $sourceInstanceId,
        EventIdentity $identity = new EventIdentity(),
    ): void {
        $gate = ($effect->steps[$stepIndex] ?? null)?->effect;

        foreach ($gate instanceof CostGatedInstruction ? $gate->otherwise : [] as $otherwise) {
            $this->perform($game, $seatIndex, $otherwise, $stepIndex, $targets, $sourceInstanceId, purpose: $effect->purpose, identity: $identity);
        }
    }

    /**
     * **« *… unless its controller HAS YOU DRAW 2* » accepté** (task-145) : les instructions du
     * prix, faites par le contrôleur de la résolution (« *you* »).
     *
     * @param array<int, string> $targets
     */
    public function performGatedPrice(
        Boardgame $game,
        int $seatIndex,
        CompiledEffect $effect,
        int $stepIndex,
        array $targets,
        ?string $sourceInstanceId,
        EventIdentity $identity = new EventIdentity(),
    ): void {
        foreach ($this->punitiveGate($effect, $stepIndex)->price as $paid) {
            $this->perform($game, $seatIndex, $paid, $stepIndex, $targets, $sourceInstanceId, purpose: $effect->purpose, identity: $identity);
        }
    }

    /**
     * 189 — le CONTRÔLEUR de l'objet que ce rang a désigné (« *its controller* »), ou `null` quand
     * il a quitté le jeu.
     *
     * @param array<int, string> $targets
     */
    public function controllerOfTargetAt(Boardgame $game, ?int $stepIndex, array $targets): ?int
    {
        $instanceId = $stepIndex === null ? null : ($targets[$stepIndex] ?? null);
        $card = $instanceId === null ? null : $game->findCard($instanceId);

        return $card?->controllerIndex();
    }

    /**
     * **054.1 — poser le droit retiré sur les joueurs que l'instruction nomme**
     * ({@see PlayerRestrictionInstruction} `#qui`). Un objet parti rend son contrôleur illisible,
     * et l'instruction est alors ignorée (359.3.e.6).
     *
     * @param array<int, string> $targets
     */
    private function restrictPlayers(
        Boardgame $game,
        int $seatIndex,
        PlayerRestrictionInstruction $instruction,
        array $targets,
    ): void {
        if ($instruction->opponents) {
            foreach ($game->players() as $index => $player) {
                if ($index !== $seatIndex) {
                    $player->restrict($instruction->restriction);
                }
            }

            return;
        }

        $controller = $this->controllerOfTargetAt($game, $instruction->ofStep, $targets);

        if ($controller !== null) {
            $game->player($controller)->restrict($instruction->restriction);
        }
    }

    /**
     * **428.1 / 420.1.a — bannir le dessus du Main Deck du siège qui résout**, puis l'autoriser à jouer chaque carte
     * bannie depuis le Bannissement ({@see BanishFromDeckTopInstruction} `#pourquoi`). Un deck vide ne bannit rien
     * (428.5 : rien à placer), et ce n'est pas un Burn Out — la 432 ne le nomme que pour une pioche ou un Burn.
     */
    private function banishFromDeckTop(
        Boardgame $game,
        int $seatIndex,
        BanishFromDeckTopInstruction $instruction,
        ?string $sourceInstanceId,
        int $index = 0,
    ): void {
        $top = array_slice(array_reverse($game->player($seatIndex)->mainDeck->cards()), 0, $instruction->count);

        foreach ($top as $card) {
            $this->banish->byInstruction($game, $card, $sourceInstanceId);

            if ($instruction->permitsPlayUntilEndingPhase) {
                // `moveTo()` vient d'effacer le champ : il s'écrit APRÈS le passage au Bannissement.
                $card->permitPlayFromBanishment($seatIndex);
            }
        }

        // <a id="le-rang-retient-la-bannie"></a>
        // 420.1.a / 383.3.a.3 (task-211) — « *Banish the top card of your Main Deck. You may play IT, ignoring its
        // Energy cost* » (`Clocktower Guardian`) : la carte bannie n'est connue qu'ICI, et le pas suivant la nomme.
        // Le rang la RETIENT sur l'item qui résout, comme la prise d'un lot (`PlayCard` `#bannir-dans-le-lot`) :
        // `cardToPlay()` la lit alors dans la table de la 355.15 sans qu'un champ de plus soit stocké. Une seule
        // carte est retenue — « *it* » n'en nomme qu'une ; un deck vide ne retient rien, et le jeu est ignoré.
        $item = $game->topChainItem();
        $key = ChainItem::TARGET_CHOICE_PREFIX . ':' . $index;

        if (count($top) === 1 && $item !== null && $item->choice($key) === null) {
            $item->choose($key, $top[0]->instanceId);
        }
    }

    /**
     * **425.1 / 206 / 414.1.a / 417.1.c — chaque joueur révèle le dessus de SON Main Deck**, dans l'ordre du tour
     * (412.1 : chacun accomplit sa révélation), puis le contrôleur pioche la sienne si elle porte le coût imprimé
     * extrême du lot (une égalité compte), et chaque autre carte est recyclée par son propriétaire
     * ({@see EachPlayerRevealsInstruction} `#pourquoi`). Un deck vide ne révèle rien ; un contrôleur qui n'a rien
     * révélé ne pioche rien. Sans lecteur de caractéristiques (un plateau monté à la main), rien ne se compare, donc
     * rien ne se pioche — moins que la carte, jamais plus.
     */
    private function eachPlayerReveals(Boardgame $game, int $seatIndex, EachPlayerRevealsInstruction $instruction, int $index): void
    {
        $revealed = [];
        $count = count($game->players());

        for ($offset = 0; $offset < $count; ++$offset) {
            $seat = ($game->turnPlayerIndex() + $offset) % $count;
            $top = array_slice(array_reverse($game->player($seat)->mainDeck->cards()), 0, $instruction->count);
            $this->revealFromDeck->reveal($game, $seat, $top, $index);

            foreach ($top as $card) {
                $revealed[$seat] = $card;
            }
        }

        $costs = array_map(function (CardInstance $card) use ($instruction): ?int {
            $cost = $this->printed?->printedCostOf($card);

            return $cost === null ? null : ($instruction->energy ? $cost->energy : $cost->power + $cost->anyPower);
        }, $revealed);
        $known = array_filter($costs, static fn (?int $cost): bool => $cost !== null);
        $extreme = $known === [] ? null : ($instruction->lowest ? min($known) : max($known));

        if (isset($revealed[$seatIndex]) && $extreme !== null && $costs[$seatIndex] === $extreme) {
            // 414.1.a — la carte révélée est restée au dessus (425.1.a.2) : la pioche la prend.
            $this->draw->forSeat($game, $seatIndex, 1);
            unset($revealed[$seatIndex]);
        }

        foreach ($revealed as $seat => $card) {
            // 417.1.c — la carte quitte le dessus de son deck pour en rejoindre le dessous, chez son propriétaire.
            $game->player($seat)->mainDeck->remove($card->instanceId);
            $this->recycle->toMainDeck($game, $game->player($card->ownerIndex()), [$card], 'reveal');
        }
    }

    private function punitiveGate(CompiledEffect $effect, int $stepIndex): CostGatedInstruction
    {
        $gate = ($effect->steps[$stepIndex] ?? null)?->effect;

        if (!$gate instanceof CostGatedInstruction || !$gate->punitive) {
            throw new \LogicException(sprintf('Rule 383.3.a.3: step %d is not an "unless".', $stepIndex));
        }

        return $gate;
    }

    /**
     * **383.3.a.3 — ce que le OUI exécute** : le pas marqué lui-même, à son propre rang.
     *
     * Le pendant exact de {@see self::payCostGate()} pour le « you may » nu, à une chose près qui
     * est toute la différence entre les deux : il n'y a **rien à débloquer**, donc rien à parcourir
     * — le pas EST ce que la question demandait ({@see EffectStep} `#le-you-may-est-un-drapeau`).
     * Sa cible est celle que la 355.12 a fait choisir à la finalisation, lue au rang du pas comme
     * partout ailleurs.
     *
     * **Décliner n'a AUCUNE méthode ici**, et l'absence est le contrat : la 359.3.e.6 fait ignorer
     * l'instruction, donc il n'y a rien à faire — la réponse referme la question et le moteur
     * reprend au rang suivant.
     *
     * @param array<int, string> $targets 355.15 — les cibles figées, telles que la boucle les lit
     */
    public function performOptionalStep(
        Boardgame $game,
        int $seatIndex,
        CompiledEffect $effect,
        int $stepIndex,
        array $targets,
        ?string $sourceInstanceId,
        EventIdentity $identity = new EventIdentity(),
        // 383.4.a (task-181) — la charge utile du fait, pour un « *you may move me to THAT
        // battlefield* » (`#avec-lobjet-du-fait`).
        EventFacts $facts = new EventFacts(),
    ): void {
        $step = $effect->steps[$stepIndex] ?? null;

        if ($step === null || !$step->isOptional()) {
            // Inatteignable depuis la réponse, qui ne s'ouvre que sur un arrêt posé par cette
            // boucle : y arriver serait du code moteur qui a perdu le fil. Bruyant plutôt que poli.
            throw new \LogicException(sprintf(
                'Rule 383.3.a.3: step %d is not an optional instruction, so nothing was accepted.',
                $stepIndex,
            ));
        }

        $this->perform($game, $seatIndex, $step, $stepIndex, $targets, $sourceInstanceId, $effect->address, $facts, purpose: $effect->purpose, identity: $identity);
    }

    /**
     * L'objet sur lequel l'instruction agit — **la source quand elle se nomme, la cible sinon**.
     *
     * C'est la branche d'`empower()` extraite, parce que trois effets la partagent désormais et que
     * la recopier une troisième fois ferait diverger trois lectures d'un même champ
     * (`EffectStep` `#la-quatrieme`). Elle rend `null` pour un objet qui a quitté le Board, ce que
     * `#ignorees` traite partout de la même façon.
     */
    /** 108.2 — la carte désignée, si elle est dans un Trash ; `null` sinon (359.3.e.6). */
    private function inATrash(Boardgame $game, ?string $chosen): ?CardInstance
    {
        $card = $chosen === null ? null : $game->findCard($chosen);

        return $card !== null && $card->zone() === ZoneId::Trash ? $card : null;
    }

    private function actedUpon(
        Boardgame $game,
        EffectStep $step,
        ?string $chosen,
        ?string $sourceInstanceId,
    ): ?CardInstance {
        $card = $step->onSource
            ? $game->findCard((string) $sourceInstanceId)
            : $this->onBoard($game, $step, $chosen);

        return $card !== null && $card->zone()->isOnBoard() ? $card : null;
    }

    /**
     * <a id="la-borne-est-relue-pourquoi"></a>
     * **758.1 — la cible tient-elle ENCORE sous la borne de Might que la clause exigeait ?**
     *
     * ```
     * 758.1.     If a Game Object becomes untargetable, or otherwise becomes an illegal target for
     *            a spell or ability, after becoming its target and before it resolves, the spell or
     *            ability will mistarget on resolution.
     * 710.       Units on the board are evaluated according to their current Might.
     * 359.3.e.6. … the instruction is ignored.
     * ```
     *
     * **C'est le premier occupant de la 758.1 de ce moteur**, et `RiftboundTargetView`
     * `#untargetable` disait exactement pourquoi il n'y en avait pas : les deux sources
     * d'Untargetability du corpus sont des passives que rien ne fait bouger entre le choix et la
     * résolution. Une Might, si — un `+2 [M] this turn` joué en Reaction dans la fenêtre de la
     * 359.3.c fait sortir la cible de « *3 [M] or less* ».
     *
     * **Une cible ABSENTE rend `true`**, et ce n'est pas un laisser-passer : le chemin ordinaire la
     * traite déjà (`onBoard()` rend `null`, l'instruction est ignorée par la 359.3.e.6). Répondre
     * `false` ici ferait dire « mistarget » là où le moteur dit déjà « cible partie », c'est-à-dire
     * deux façons d'écrire un même refus.
     *
     * **Le référent est relu lui aussi** (359.3.f.1) : « *with less Might than me* » compare à la
     * Might COURANTE de la source, pas à celle qu'elle avait à la finalisation — la 710 ne connaît
     * qu'une Might, celle de maintenant.
     *
     * @param array<int, string> $targets 355.15 — les cibles figées, clefées par le rang du pas
     */
    private function stillWithinItsBound(
        Boardgame $game,
        EffectStep $step,
        ?string $chosen,
        array $targets,
        ?string $sourceInstanceId,
    ): bool {
        $requirement = $step->requirement;
        $bound = $requirement?->mightBound;

        // 355.9.b / 758.1 (task-231) — `TargetRequirement` `#une-des-clauses` : une alternative doit ENCORE admettre la
        // cible, sa Might relue maintenant (710) ; un « *unit gear* » sorti de sa borne tient par sa clause gear.
        if ($requirement !== null && $requirement->anyOfClauses !== []) {
            $target = $this->onBoard($game, $step, $chosen);
            $types = $target === null ? null : $this->printed?->cardTypesOf($target);

            return $target === null || $types === null || array_filter(
                $requirement->anyOfClauses,
                fn (TargetClause $clause): bool => $clause->admits(
                    $types,
                    $this->might->of($game, $target),
                    $target->zone() === ZoneId::Battlefield,
                ),
            ) !== [];
        }

        if ($requirement === null || $bound === null) {
            return true;
        }

        $target = $this->onBoard($game, $step, $chosen);

        if ($target === null) {
            return true;
        }

        $referent = match (true) {
            $bound->constant !== null => null,
            $bound->ofSource => $sourceInstanceId,
            default => $targets[$bound->ofStep] ?? null,
        };

        $bounded = $referent === null ? null : $game->findCard($referent);

        return $requirement->admitsMight(
            $this->might->of($game, $target),
            $bounded === null ? null : $this->might->of($game, $bounded),
        );
    }

    /**
     * `#la-somme-relue` — les désignés encore sur le Board tiennent-ils la somme, et au même lieu ?
     * Un désigné parti ne compte plus (359.3.e.2) ; ceux qui restent peuvent avoir changé de
     * Battlefield tant qu'ils sont tous au même (355.11.b).
     *
     * @param list<string|null> $designated
     */
    public function groupStillHolds(Boardgame $game, TargetRequirement $requirement, array $designated): bool
    {
        $total = 0;
        $locations = [];
        $controllers = [];

        foreach ($designated as $instanceId) {
            $card = $instanceId === null ? null : $game->findCard($instanceId);

            if ($card === null || !$card->zone()->isOnBoard()) {
                continue;
            }

            $total += $this->might->of($game, $card);
            $locations[(string) $game->locationOf($card->instanceId)] = true;
            $controllers[$card->controllerIndex()] = true;
        }

        // 355.11.b (task-181) — un contrôle qui a changé défait aussi le groupe
        // (`TargetRequirement` `#le-meme-controleur-du-groupe`).
        // 355.11 (task-225) — une restriction de lieu SEULE (`Bellows Breath`) ne borne aucune somme.
        return ($requirement->totalMightAtMost === null || $total <= $requirement->totalMightAtMost)
            && (!$requirement->sameLocation || count($locations) <= 1)
            && (!$requirement->sameController || count($controllers) <= 1);
    }

    /**
     * <a id="echanger"></a>
     * **434 — échanger la Might de deux objets** (`Switcheroo`, task-168).
     *
     * ```
     * 434.1.b. … determine the difference between these values and then apply an Increase for that
     *          amount to the lower value of the two attributes, and a Decrease of that amount to the
     *          higher value of the two attributes.
     * 434.1.c. If both attributes are the same numeric value, Swapping has no effect.
     * ```
     *
     * La différence est lue sur la Might COURANTE (710) au moment d'appliquer et retenue
     * (479.4.b) : deux `ActiveEffect` ordinaires de la durée écrite, aucun schéma. Un échange suppose
     * DEUX objets : si l'un a quitté le Board (359.3.e.2), il n'y a plus rien à échanger et
     * l'instruction est ignorée (359.3.e.6) plutôt qu'appliquée à moitié.
     *
     * @param list<string> $designated
     */
    private function swap(
        Boardgame $game,
        EffectStep $step,
        ModifierInstruction $instruction,
        array $designated,
        ?string $sourceInstanceId,
    ): void {
        $cards = array_values(array_filter(array_map(
            fn (string $id): ?CardInstance => $this->onBoard($game, $step, $id),
            $designated,
        )));

        if (count($cards) !== 2) {
            return;
        }

        $mights = [$this->might->of($game, $cards[0]) ?? 0, $this->might->of($game, $cards[1]) ?? 0];
        $difference = abs($mights[0] - $mights[1]);

        if ($difference === 0) {
            return;
        }

        [$lower, $higher] = $mights[0] < $mights[1] ? [$cards[0], $cards[1]] : [$cards[1], $cards[0]];

        foreach ([[$lower, ModifierOperation::Increase], [$higher, ModifierOperation::Decrease]] as [$card, $operation]) {
            $game->addActiveEffect(new ActiveEffect(
                $sourceInstanceId,
                $card->instanceId,
                EffectLayer::Arithmetic,
                $operation,
                $difference,
                $instruction->duration,
            ));
        }
    }

    /**
     * `#lissue-dune-instruction` — **359.3.e.6 avant l'action** : un rang qui DÉSIGNE un objet du Board, dont
     * l'objet a quitté le Board depuis le choix (359.3.e.2), est IGNORÉ ; tout autre rang est exécuté jusqu'à
     * preuve du contraire. Une cible restée sur le Board mais sortie de sa Location (« *at a battlefield* » puis
     * déplacée en Base) n'est PAS relue ici — l'écart de la task-225 nommé `#ignoree-ou-niee`.
     */
    private function outcomeBefore(Boardgame $game, EffectStep $step, ?string $chosen): InstructionOutcome
    {
        // 355.9.a.2 — un « *spell* » désigné n'est jamais sur le Board, même quand la clause ne borne pas la zone
        // (`Riposte`, « *a spell that chooses …* ») : il n'est pas lu ici.
        $designatesOnTheBoard = $step->requirement?->admitsALocationBound() === true
            && !in_array('spell', $step->requirement->cardTypeIds, true)
            && !$step->onSource && $step->boundToStep === null;

        return $designatesOnTheBoard && $chosen !== null && $this->onBoard($game, $step, $chosen) === null
            ? InstructionOutcome::Ignored
            : InstructionOutcome::Executed;
    }

    /**
     * `#lissue-dune-instruction` — **359.3.e.14.b après l'action** : un Kill dont l'objet est encore sur le
     * Board est NIÉ (« *the event its execution generates is replaced or skipped* » — sa mort a été remplacée,
     * 370.1.c).
     */
    private function outcomeAfter(
        Boardgame $game,
        EffectStep $step,
        ?string $chosen,
        InstructionOutcome $before,
    ): InstructionOutcome {
        if ($before !== InstructionOutcome::Executed || $step->effect !== ExecutableEffect::Kill || $chosen === null) {
            return $before;
        }

        return $this->onBoard($game, $step, $chosen) === null ? $before : InstructionOutcome::Negated;
    }

    private function onBoard(Boardgame $game, EffectStep $step, ?string $chosen): ?CardInstance
    {
        $card = $game->findCard((string) ($step->targetInstanceId ?? $chosen));

        return $card !== null && $card->zone()->isOnBoard() ? $card : null;
    }

    /**
     * <a id="ladd-et-son-bonus"></a>
     * **430 / 363 — l'`[Add]` d'un objet, puis ce que les passives du Board y ajoutent** (`Chem-Baroness`,
     * task-170, {@see ResourceBonus} `#une-analogie-nommee`) : chaque passive amie dont la population
     * admet la SOURCE de l'`[Add]` et dont la condition tient au moment de l'`[Add]` crédite son
     * supplément, sous la même borne d'usage (377.2.b).
     */
    private function addWithItsBonus(Boardgame $game, int $seatIndex, AddAbility $adds, ?string $sourceInstanceId): void
    {
        $this->addAbilities->add($game, $seatIndex, $adds);

        $source = $sourceInstanceId === null ? null : $game->findCard($sourceInstanceId);

        if ($source === null || $this->printed === null) {
            return;
        }

        foreach ($this->bonusSources($game, $seatIndex) as $object) {
            // 136.2.c (task-190) — N exemplaires du texte, N suppléments (`TextCopies` `#la-source-unique`).
            $copies = TextCopies::of($game, $object, $this->printed);

            foreach (TextCopies::repeat($this->printed->resourceBonuses($object->cardId), $copies) as $bonus) {
                if ($this->bonusReaches($game, $bonus, $object, $source)) {
                    $this->addAbilities->add($game, $seatIndex, new AddAbility($bonus->resource, $bonus->domain, $bonus->amount, $adds->purpose));
                }
            }
        }
    }

    /**
     * 363 — les objets du Board de ce siège qui peuvent porter une passive (Base, Legend Zone,
     * garnisons) — la collecte de `BonusDamage::sources()`, bornée au camp de la passive (740.1.a).
     *
     * @return list<CardInstance>
     */
    private function bonusSources(Boardgame $game, int $seatIndex): array
    {
        $player = $game->player($seatIndex);
        $objects = [...$player->base->cards(), ...$player->legendZone->cards()];

        foreach ($game->battlefields() as $battlefield) {
            foreach ($battlefield->units->cards() as $unit) {
                if ($unit->controllerIndex() === $seatIndex) {
                    $objects[] = $unit;
                }
            }
        }

        return $objects;
    }

    /** `#ladd-et-son-bonus` — la population nomme-t-elle cette source, et la condition tient-elle ? */
    private function bonusReaches(Boardgame $game, ResourceBonus $bonus, CardInstance $holder, CardInstance $source): bool
    {
        if ($bonus->tokenCardId !== null && $source->cardId !== $bonus->tokenCardId) {
            return false;
        }

        if (($bonus->source->controller !== null
                && !$bonus->source->controller->admits($holder->controllerIndex(), $source->controllerIndex()))
            || !$bonus->source->admitsTags($this->printed?->tagsOf($source) ?? [])
        ) {
            return false;
        }

        if ($bonus->source->cardTypeIds !== [] && !$bonus->source->admitsTypes($this->printed?->cardTypesOf($source) ?? [])) {
            return false;
        }

        return $bonus->condition === null
            || $bonus->condition->isSatisfiedBy($game, $holder->controllerIndex(), $holder->instanceId);
    }
}
