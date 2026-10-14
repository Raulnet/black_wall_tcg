<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Play;

use App\Plugin\Riftbound\Exception\TurnRuleViolationException;
use App\Plugin\Riftbound\Game\Action\Banish;
use App\Plugin\Riftbound\Game\Action\Buff;
use App\Plugin\Riftbound\Game\Action\CreateToken;
use App\Plugin\Riftbound\Game\Action\Discard;
use App\Plugin\Riftbound\Game\Action\Disempower;
use App\Plugin\Riftbound\Game\Action\Draw;
use App\Plugin\Riftbound\Game\Action\Exhaust;
use App\Plugin\Riftbound\Game\Action\Kill;
use App\Plugin\Riftbound\Game\Action\LeaveChain;
use App\Plugin\Riftbound\Game\Action\PlaceInZone;
use App\Plugin\Riftbound\Game\Action\Recycle;
use App\Plugin\Riftbound\Game\Action\ReturnToHand;
use App\Plugin\Riftbound\Game\Action\RevealFromDeck;
use App\Plugin\Riftbound\Game\Action\ZoneTransfer;
use App\Plugin\Riftbound\Game\Battlefield;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Chain\AbilitySection;
use App\Plugin\Riftbound\Game\Chain\ChainItem;
use App\Plugin\Riftbound\Game\Chain\ChainItemKind;
use App\Plugin\Riftbound\Game\Chain\ChainProcess;
use App\Plugin\Riftbound\Game\Cleanup\Cleanup;
use App\Plugin\Riftbound\Game\Cleanup\CleanupTrigger;
use App\Plugin\Riftbound\Game\Damage\BonusDamage;
use App\Plugin\Riftbound\Game\Effect\CompiledEffect;
use App\Plugin\Riftbound\Game\Effect\CostGatedInstruction;
use App\Plugin\Riftbound\Game\Effect\EachSeatKeepsInstruction;
use App\Plugin\Riftbound\Game\Effect\EachSeatMayInstruction;
use App\Plugin\Riftbound\Game\Effect\EffectExecutor;
use App\Plugin\Riftbound\Game\Effect\EffectStep;
use App\Plugin\Riftbound\Game\Effect\ExecutableEffect;
use App\Plugin\Riftbound\Game\Effect\ForEachInstruction;
use App\Plugin\Riftbound\Game\Effect\NamedChoice;
use App\Plugin\Riftbound\Game\Effect\NameInstruction;
use App\Plugin\Riftbound\Game\Effect\NamingVocabulary;
use App\Plugin\Riftbound\Game\Effect\NewChoicesInstruction;
use App\Plugin\Riftbound\Game\Effect\PlacementDestination;
use App\Plugin\Riftbound\Game\Effect\PoolCandidates;
use App\Plugin\Riftbound\Game\Effect\PoolRest;
use App\Plugin\Riftbound\Game\Effect\PoolSelection;
use App\Plugin\Riftbound\Game\Player;
use App\Plugin\Riftbound\Game\RefusalCode;
use App\Plugin\Riftbound\Game\Replacement\LookBeforeReveal;
use App\Plugin\Riftbound\Game\Trigger\EmittedEvent;
use App\Plugin\Riftbound\Game\Trigger\EventFact;
use App\Plugin\Riftbound\Game\Trigger\EventFacts;
use App\Plugin\Riftbound\Game\Trigger\GameEvent;
use App\Plugin\Riftbound\Game\Zone;
use App\Plugin\Riftbound\Game\ZoneId;

/**
 * **Le Process of Play** (règle 353) — jouer une carte, du moment où elle quitte sa zone d'origine
 * (420.1.a, `#deux-zones`) jusqu'à celui où elle est **Played** (350.1). Fonction pure d'un
 * `Boardgame`, comme tout ce qui vit sous `Game/` : aucun corpus, aucune base, aucune session.
 *
 * <a id="six"></a>
 * ## Les six étapes, et où elles sont écrites
 *
 * | Étape | Règle | Ici |
 * |---|---|---|
 * | 1. la carte va sur la Chain | 354 | `begin()` |
 * | 2. faire les choix | 355 | `begin()` pour la Location (355.2) et les coûts additionnels optionnels (356.2.b.1), `RiftboundTargetChoice` pour les cibles (355.5) |
 * | 3. déterminer le Total Cost | 356 | `complete()`, par {@see CostResolver::totalFor()} — voir `#la-356` |
 * | 4. payer | 357 | `complete()` |
 * | 5. vérifier la légalité | 358 | `begin()` et `complete()` — voir `#avant` |
 * | 6. finir de finaliser, puis la catégorie de Play | 359 | `complete()`, puis `resolveTopItem()` pour un sort |
 * | *défaire les cinq premières* | 445.2.a → 358.5 | `withdraw()` — voir `#deux-lectures-de-358-5` |
 *
 * <a id="la-356"></a>
 * ## L'étape 3 a cessé d'être chez l'appelant (task-42, tranche 1)
 *
 * Cette table écrivait « *l'appelant : c'est du corpus* » pour la 356, et c'était exact tant que le
 * Total Cost **était** le coût imprimé. La 356.2 y ajoute des **coûts additionnels** dont le montant
 * est écrit par le règlement (805.1.b : `[1][C]`) et dont la déclaration est un choix du joueur
 * (356.2.b.1, « *in step 2* ») : ni l'un ni l'autre ne demande un corpus, donc les deux se lisent
 * d'ici. `complete()` additionne, `assertCovers()` et `pay()` lisent le **total**, et l'appelant
 * continue de ne fournir que l'imprimé ({@see AdditionalCost} `#la-356-existe-enfin`).
 *
 * **La déclaration est relue sur l'ITEM et jamais repassée en argument**, pour la raison exacte qui
 * fait déjà relire la Location (`#ou-il-entre`) : quand la 445 coupe le pas en deux, le second ne
 * sait plus ce que le premier a déclaré. Un `pay()` qui recalculerait le coût depuis le corpus
 * rendrait l'imprimé — et une unité annoncée avec Accelerate entrerait épuisée après avoir été
 * payée au prix fort.
 *
 * <a id="un-pas"></a>
 * ## Combien de pas, et pourquoi ça dépend de la carte
 *
 * Le critère tranché de la tranche est qu'**un pas se termine là où une fenêtre d'opportunité
 * s'ouvre**, et c'est la seule chose qui décide du découpage ici :
 *
 * | Ce qu'on joue | Les pas | Pourquoi |
 * |---|---|---|
 * | une **unité** | `begin()` + `complete()` = **un** | 337.1.a (finaliser ne passe pas Priority) et 337.2 (elle résout dès sa finalisation) : aucune fenêtre |
 * | un **sort** | `begin()` + `complete()`, puis N passes, puis `resolveTopItem()` | 359.3 la fait *linger*, et 359.3.c donne aux autres joueurs l'occasion de réagir |
 *
 * `begin()` et `complete()` sont deux méthodes pour une autre raison, qui n'est pas une frontière
 * de pas : la 445 peut demander une décision entre les deux. Tant que le Rune Pool ne couvre pas
 * le Total Cost, le plateau garde un **Pending Chain Item** dans l'intervalle et l'état est
 * Closed — ce que la 354.1 dit mot pour mot —, et son contrôleur tape ses runes (445.2.c). Quand
 * le pool couvre, les deux appels se suivent sans qu'un snapshot les sépare.
 *
 * **Cette classe n'active plus aucune rune** depuis la sous-tranche 5.1.3 de la task-19, et elle a
 * perdu sa dépendance à `AddAbilities` avec : payer est un retrait du pool (445.1, `#depuis-le-pool`),
 * taper est un geste que quelqu'un fait.
 *
 * <a id="337-2"></a>
 * ## Deux moments qu'il ne faut pas confondre : jouer, et lire ce que ça a déclenché
 *
 * `begin()` **émet** `card_played` (420.1 : jouer une carte, c'est la poser sur la Chain). Rien ne
 * **lit** cet événement ici : c'est la couche session qui draine la file à la fin du pas, une fois
 * que `complete()` a fait entrer le permanent sur le plateau — ce que la 383.4.a.2 exige mot pour
 * mot (« *These Triggered Abilities are put on the Chain as Pending Items **after** the Permanent
 * these effects correspond to is finalized and enters the board* »).
 *
 * **Il reste un cas où les deux moments sont séparés par un snapshot** : quand la 445 demande au
 * joueur *comment* il paie, le pas s'arrête entre `begin()` et `complete()`, et le déclenchement
 * détecté à ce moment-là se pose **au-dessus** de la carte qui attend encore. La Chain porte alors
 * `[carte Pending, capacité Pending]`, et c'est ce qui a rendu la 337.2 observable : elle dit
 * « *that item* resolves immediately », pas « le plus récent ». `complete()` appelle donc
 * `resolveImmediate()` et non `resolve()` — sans quoi une unité payée en deux temps ferait quitter
 * la Chain à la **capacité** en croyant l'y faire quitter à elle-même, sans qu'une ligne ne plante.
 *
 * <a id="avant"></a>
 * ## La 358.5 dit « défaire », et ce moteur vérifie avant
 *
 * « *If any of the above checks fail, the actions taken in this process are undone and the action
 * is cancelled.* » Défaire suppose une transaction sur le plateau que rien ici ne fournit — et
 * qu'il vaudrait mieux ne pas fabriquer pour l'occasion. Les vérifications sont donc faites **avant
 * la mutation qu'elles condamneraient** : le timing (358.4) avant de poser l'item, la couverture du
 * coût (358.2) avant d'activer la moindre carte. Le résultat observable est le même — l'action est
 * refusée et le plateau n'a pas bougé — et le chemin y arrive sans état intermédiaire illégal.
 *
 * <a id="deux-lectures-de-358-5"></a>
 * **Et `withdraw()` en est la SECONDE lecture, sans contredire la première** (sous-tranche 5.1.5 de
 * la task-19). Ce que le paragraphe ci-dessus refuse de fabriquer est une transaction *au milieu*
 * d'un processus à moitié fait — payer trois runes puis découvrir qu'un contrôle échoue. Ce que la
 * 445.2.a demande est autre chose et de borné : la carte est sur la Chain, **Pending**, et rien
 * n'a été payé, la 445.1 faisant du paiement un retrait du Rune Pool qui n'a pas eu lieu. Il n'y a
 * donc qu'un état à défaire, celui que `begin()` a écrit, et `withdraw()` le défait champ pour
 * champ. Ses propres gardes sont posées avant toute mutation, comme les autres.
 *
 * <a id="suspendue"></a>
 * ## Une résolution peut désormais S'ARRÊTER pour demander (420.3, 423.1.a)
 *
 * `resolveTopItem()` ne va plus forcément jusqu'au bout : une instruction qui fait choisir dans une
 * main l'arrête (`EffectExecutor` `#suspendre`), et le plateau retient où — l'item, le siège, le
 * rang, et combien de désignations restent dues ({@see SuspendedResolution}). Trois choses ne
 * bougent pas, et ce sont elles qui gardent la 340.1 vraie :
 *
 * - **aucune fenêtre ne s'ouvre** : personne ne reçoit Priority (312.1.b), l'adversaire ne peut
 *   rien faire, et la Chain garde son item ;
 * - **aucun Cleanup ne court** — la 321 l'interdit pendant une Resolution, donc la suspension ne
 *   rend rien Outstanding ;
 * - **le tour reste gelé** (336) : la Chain n'est pas vide, donc aucune tâche du tour ne l'est.
 *
 * Ce qui suit est `discard()` (la réponse, une carte à la fois) puis `resumeResolution()` (le pas
 * du moteur qui rejoue la suite). Les deux sont séparés parce que répondre est une décision de
 * joueur et reprendre n'en est pas une — la découpe des pas de la task-02, appliquée telle quelle.
 *
 * <a id="hors"></a>
 * ## Ce que la 353 demande et qui n'est pas écrit
 *
 * - **355.3** (les modes à puces) — aucune carte exécutable du corpus n'en porte.
 *   `AwaitingKind::Target` a son producteur depuis la task-16 et `Choice` depuis la tranche 7b,
 *   mais **par la 423.1.a** et non par la 355.3, qui reste sans producteur ;
 * - **356.1, 356.3 à 356.5** — les autres modificateurs de coût : les remises (356.4), les
 *   augmentations (356.3) et les coûts additionnels **obligatoires** (356.2.a.1, dont le surcoût de
 *   `[Deflect]` de la 356.2.a.2). Seule la 356.2.b — l'additionnel **optionnel** — a un producteur
 *   (`AdditionalCost`, task-42 tranche 1) ;
 * - **357.2** — les coûts non standard (« kill a friendly unit »). Même dépendance ;
 * - **358.3** — « l'issue ne crée pas d'état illégal ». Le seul état illégal représentable dans ce
 *   moteur suppose des unités **à** un Battlefield, que rien ne sait ranger (task-06) ;
 * - **359.2.a/359.2.b** — les passives deviennent actives, le texte s'exécute de haut en bas. La
 *   tranche joue précisément les unités **sans texte**, ce qui rend ces deux lignes vraies par
 *   vacuité — et fausses le jour où la liste s'allonge. Nommé dans `.agent/roadmap.md`.
 */
final readonly class PlayCard
{
    public function __construct(
        private ChainProcess $chain,
        private Cleanup $cleanup,
        private EffectExecutor $effects,
        // 359.3.d / 426.1.a.1 — le site unique de la sortie de Chain, partagé avec le contre
        // (`LeaveChain` `#un-seul-site`).
        private LeaveChain $leaveChain,
        private Discard $discardAction,
        private AmbushPermission $ambush,
        // 355.2.b / 363 — les Locations qu'une PASSIVE rend valides, lues au même endroit que
        // celles d'`[Ambush]` et par le même genre de lecteur ({@see PlayPermissions}
        // `#un-seul-lecteur`) : l'offre et cette garde ne peuvent pas diverger.
        private PlayPermissions $playPermissions,
        // 357.2 — les deux gestes que la 356.7 range hors des ressources et que ce moteur sait
        // faire. Ils sont injectés plutôt qu'écrits ici pour la raison qui fait déjà passer le
        // Cleanup par `Kill` : une mort annoncée (429.1.a.1.b) et un compteur retiré (702.2.b) ont
        // chacun UNE implémentation, et un second site divergerait sur son cri.
        private Kill $kill,
        private Buff $buff,
        // 356 — l'étape 3 en entier, et le MÊME site que l'offre interroge
        // ({@see CostResolver} `#un-seul-site`). Injecté plutôt qu'appelé statiquement parce
        // qu'il lit le corpus par `PrintedCharacteristics`, ce que `Game/` ne fait jamais seul.
        private CostResolver $costs,
        // 417 / 437.1 — le geste d'une PRÉDICTION, injecté pour la raison qui injecte déjà
        // `Discard` : recycler vers le Main Deck a un point de passage unique, et un second site
        // divergerait sur l'ordre aléatoire de la 417.5. En QUEUE parce que c'est l'ordre
        // d'arrivée, et que rien ici ne se lit par position.
        private Recycle $recycleAction,
        // 414.1 — le geste d'une PIOCHE, injecté pour la raison qui injecte déjà `Recycle` : la
        // 425.4.a fait prendre une carte NOMMÉE parmi celles qu'un regard a ouvertes, et le cri de
        // la 414.1 a un point de passage unique ({@see Draw} `#une-carte-nommee`).
        private Draw $drawAction,
        // 359.2.c/d — ce que le JEU écrit de l'état d'entrée, le texte de la carte et les passives
        // amies ({@see EntryStateResolver} `#deux-sites-un-service`). Injecté plutôt qu'appelé
        // depuis la couche 0 parce que `CreateToken` pose la MÊME question sur un autre chemin, et
        // que deux balayages divergeraient sur ce que « *friendly* » atteint.
        private EntryStateResolver $entryStates,
        // 355.2.a / 420.3 — où une carte jouée PAR UN EFFET peut entrer, et ce que le corpus dit
        // de sa sorte (task-88). Injecté pour la raison qui injecte déjà `CostResolver` : il lit
        // le corpus par `PrintedCharacteristics`, ce que `Game/` ne fait jamais seul (§7.3).
        private PlayDestinations $playDestinations,
        // 443 — le troisième geste de la 357.2 que ce moteur sait faire (task-102). Injecté comme
        // les deux autres, et pour une raison de moins : il ne crie rien, donc rien ne pourrait
        // diverger — mais c'est une Game Action, et `Game/Action/` est le seul endroit où une Game
        // Action s'écrit ({@see \App\Plugin\Riftbound\Game\Action\Disempower}). En QUEUE pour
        // la raison de `Recycle` : c'est l'ordre d'arrivée, et rien ici ne se lit par position.
        private Disempower $disempower,
        // 445.1 — l'arithmétique du paiement, extraite par la task-134 pour la partager avec la
        // Game Action Hide (422.2), qui paie du même pool sans être un acte de jeu (811.1.c.1).
        // En QUEUE pour la raison de `Recycle` : c'est l'ordre d'arrivée, et rien ici ne se lit par
        // position.
        private RunePoolPayment $payments,
        // 425 / 437.1 — le lecteur UNIQUE de la population d'un lot regardé (task-136) et le geste
        // d'un « *Put 1 into your hand* » (124) : les deux entrent ensemble parce qu'ils servent la
        // même réponse, et aucun autre chemin de cette classe ne les appelle.
        private PoolCandidates $poolCandidates,
        private PlaceInZone $placeInZoneAction,
        // 713 / 391.4 — la fenêtre qui accorde du Bonus Damage à « *the next spell you play this
        // turn* » se consomme ICI, à côté de la remise de la 356.4 et pour la même raison : l'offre
        // chiffre sans jouer. Le seuil de `.agent/conventions.md` était déjà dépassé avant elle, et
        // ce que compte ce constructeur reste le vocabulaire fermé des gestes du Process of Play
        // ({@see \App\Plugin\Riftbound\Game\Effect\EffectExecutor} `#pourquoi-deux`).
        //
        // **`null` est le régime d'un plateau monté à la main** : aucune fenêtre n'y est inscrite,
        // donc il n'y a rien à consommer — la stance de `Kill::$replacements`.
        private ?BonusDamage $bonusDamage = null,
        // 412.1 / 355.10.e (task-154) — la population que chaque siège désigne en résolution
        // ({@see EachSeatDesignation}). `null` dans un montage à la main : aucune carte n'y demande
        // « *each player kills one of their units* », et y arriver sans lui LÈVE.
        private ?EachSeatDesignation $eachSeat = null,
        // 420.3 / 355.8 (task-161) — un SORT que la résolution fait jouer peut-il être posé
        // ({@see LimitedSpellReader}). `null` dans un montage à la main : rien n'y est joué.
        private ?LimitedSpellReader $limitedSpells = null,
        // 751 / 753.2 (task-162) — ce qu'il reste à refaire sur un item dont les cibles sont défaites
        // ({@see NewChoicesReader}). `null` dans un montage à la main : rien n'y refait de choix.
        private ?NewChoicesReader $newChoices = null,
        // 425 (task-189) — le passage obligé de toute révélation depuis un deck
        // ({@see RevealFromDeck} `#le-passage-oblige`). Construit par défaut dans un montage à la main.
        private RevealFromDeck $revealFromDeck = new RevealFromDeck(),
        // 428 (task-213) — le geste d'un coût « *Banish a … from your trash* » ({@see ActivationBanish}). Construit par
        // défaut dans un montage à la main, la stance de `RevealFromDeck`.
        private Banish $banishAction = new Banish(new ZoneTransfer()),
    ) {
    }

    /**
     * **Étapes 1 et 2** (354, 355) — la carte quitte sa zone pour la Chain et fait ses choix.
     *
     * L'item est **Pending** en sortant d'ici (354.2) : le plateau est en Closed State et la 337.1
     * fait de son contrôleur celui qu'on attend, jusqu'à ce que `complete()` finisse le travail.
     *
     * <a id="deux-zones"></a>
     * **« Sa zone » et non « sa main »** (sous-tranche 5.1.4 de la task-19) : la 354 écrit « *from
     * its **current zone*** », la 420.1.a borne les origines par défaut à deux — la main et la
     * Champion Zone — et la 108.3.d le redit du côté de la zone (« *The Chosen Champion can be
     * played from here as normal, following the rules of Playing a Card* »). La zone trouvée est
     * inscrite sur l'item (`ChainItem` `#origin`) parce que c'est elle que la reprise devra rendre.
     *
     * <a id="declares"></a>
     * **La moitié 356.2.b de l'étape 2** — « *declares their intention to pay the additional cost
     * in step 2* ». Les coûts déclarés sont inscrits sur l'item comme la Location, sous leur propre
     * identifiant ({@see AdditionalCost} `#declare-jamais-derive`), et la 355.15 les fige avec elle.
     *
     * @param list<AdditionalCost> $declaredCosts 356.2.b.1 — ce que ce siège déclare payer en plus
     * @param list<AdditionalCost> $offeredCosts  805.2 / 356.2.b — ce que la CARTE offre, résolu par
     *                                            le corpus hors de cette couche (`#offerts`)
     * @param list<FormProvenance> $provenances        356.2.b.1 / 356.1.a (task-206) — d'OÙ vient la forme que
     *                                                 ce siège déclare (`#la-provenance`)
     * @param list<FormProvenance> $offeredProvenances celle que l'OFFRE portait pour cette forme
     * @param bool $imposesTheSourceLocation 355.2.b (task-206) — la forme déclarée impose la Location du lieu qui
     *                                       l'offre (`#la-location-imposee`)
     * @param non-empty-list<int>|null $repeatInstances 820.1.c.2 (task-206) — les instances de `[Repeat]` déclarées
     *
     * @throws TurnRuleViolationException 420.1.a (la carte n'est ni en main ni en Champion Zone),
     *                                    355.2.a (Location invalide), 338.1.a.2 (timing en Closed
     *                                    State), 356.2.b (un coût additionnel que la carte n'offre
     *                                    pas)
     */
    public function begin(
        Boardgame $game,
        int $seatIndex,
        string $instanceId,
        ChainItemKind $kind,
        PlayLocation $location,
        bool $isReaction = false,
        bool $ambushes = false,
        bool $isNonUnitGear = false,
        array $declaredCosts = [],
        array $offeredCosts = [],
        ?AlternatePlayCost $alternateCost = null,
        bool $fromTrash = false,
        bool $limited = false,
        bool $fromBanishment = false,
        bool $fromFacedown = false,
        bool $fromPool = false,
        bool $carriesOptionalAdditionalCost = false,
        array $provenances = [],
        array $offeredProvenances = [],
        bool $imposesTheSourceLocation = false,
        ?array $repeatInstances = null,
        ?int $imposedBattlefield = null,
        // 204.2 (task-220) — le X d'un « *pay any amount* » que la forme déclare (`AdditionalCost` `#un-montant-choisi`).
        ?int $chosenAmount = null,
        // 832.1.c.2 (task-224) — la carte a `[Show Off]` : le cri d'un PERMANENT attend la décision (`#le-cri-attend-le-montre`).
        bool $carriesShowOff = false,
        // 355.10.c / 420.4.a (task-230) — le play paiera un coût de carte qui DÉSIGNE un objet : le cri d'un PERMANENT
        // attend cet objet (`#le-cri-attend-lobjet-du-cout`).
        bool $criesAfterItsCostObject = false,
    ): ChainItem {
        [$card, $origin] = $this->fromOrigin(
            $game,
            $seatIndex,
            $instanceId,
            $fromTrash,
            $fromBanishment,
            $fromFacedown,
            $fromPool,
            // 420.3 / 355.10.a (task-199) — une Limited Action joue la carte que sa clause a désignée, d'un
            // Trash qui peut être celui d'EN FACE (`#le-trash-dun-autre`).
            $fromTrash && $limited,
        );
        // 420.3.a — « *This treats Play as a **Limited Action*** » : la 338.1.a.2 borne les
        // Discretionary Actions (353) et non celles-ci. Un effet qui joue une carte le fait
        // forcément en Closed State — la Chain porte l'item qui résout —, donc lire le timing ici
        // refuserait toutes les cartes de la 420.3 et aucune autre (`#la-limited-action`).
        if (!$limited) {
            $this->assertTiming($game, $isReaction);
        }

        // <a id="un-droit-retire-a-un-joueur"></a>
        // 054.1 (schéma 1.54, task-145) — le refus DOUBLÉ du droit retiré à ce joueur : l'offre ne
        // porte pas la carte (`RiftboundPlayableCards` `#un-droit-retire`), mais une liste peut être
        // contournée, une règle non. Il vaut aussi pour une Limited Action (420.3.a) : « *can't
        // play cards* » ne distingue pas la façon dont on joue. `Game/` ne lit pas le corpus, donc
        // la classification qui compte — « est-ce un sort ? » — vient de la SORTE de Chain Item.
        $forbidden = $game->player($seatIndex)->forbiddenToPlay($kind === ChainItemKind::Spell ? ['spell'] : []);

        if ($forbidden !== null) {
            throw new TurnRuleViolationException(
                sprintf('Rule 054.1: seat %d may not play this card this turn (%s).', $seatIndex, $forbidden->value),
                '054.1',
                RefusalCode::ActionNotOffered,
            );
        }

        // 054.1 / 762 (task-204) — le sort que la source d'en face a NOMMÉ (`PermissionRestrictions`
        // `#le-sort-nomme`) : refusé ici aussi, l'offre pouvant être contournée.
        if ($kind === ChainItemKind::Spell && $this->playPermissions->forbidsTheNamedSpell($game, $seatIndex, $card)) {
            throw new TurnRuleViolationException(
                sprintf('Rule 054.1: seat %d may not play a spell with the name an opposing card named.', $seatIndex),
                '054.1',
                RefusalCode::ActionNotOffered,
            );
        }
        // 811.1.d.1 — le Battlefield où la carte était cachée, lu AVANT qu'elle ne quitte sa zone :
        // c'est lui que la Location doit nommer, gear compris (811.1.d.1.a). `null` partout ailleurs.
        // 811.1.d.1 levée (task-218) — « *(even from face down)* » : une fenêtre de ce siège rend à la carte cachée
        // les Locations d'une carte jouée depuis la main (`PlayPermissions::liftsFacedownLocation()`).
        $facedownAt = $fromFacedown && !$this->playPermissions->liftsFacedownLocation($game, $seatIndex, $card)
            ? $this->facedownBattlefieldOf($game, $instanceId)
            : null;
        $this->assertLocation(
            $game,
            $seatIndex,
            $location,
            $ambushes,
            $isNonUnitGear,
            $card->cardId,
            $facedownAt,
            // 355.2.b (task-206) — le lieu dont la passive a été payée : la Location qu'il impose (`#la-location-imposee`).
            // 355.2.b (task-208) — ou le Battlefield qu'un effet DÉSIGNE pour ce jeu (`LimitedPlayDestination`
            // `#le-battlefield-designe`).
            $imposesTheSourceLocation ? $this->imposedBattlefield($game, $instanceId, $provenances) : $imposedBattlefield,
            $card,
        );
        $this->assertDeclaredCosts($instanceId, $declaredCosts, $offeredCosts);
        // 356.2.b.1 / 356.1.a (task-206) — la provenance de la forme, vérifiée à l'étape 2 (`#la-provenance`).
        $this->assertProvenances($game, $instanceId, $provenances, $offeredProvenances);

        // 354.1 — poser l'item ferme l'état ; 328 pose le carton dans la Non-Board Zone qu'est la
        // Chain, et l'item à côté de lui (`Chain` docblock `#deux-collections`).
        // La carte est retirée de la zone où on vient de la TROUVER, jamais d'une zone nommée
        // d'avance : c'est la même lecture qui décide du refus et du retrait (`#deux-zones`).
        // <a id="la-421-4-au-play"></a>
        // 422.4 — « *If a facedown card **would change zones**, its owner reveals it* ». Jouer EST
        // un changement de zone (354, la carte part pour la Chain), donc le cri part ici, **AVANT**
        // le déplacement : la règle écrit « *would* », et la carte est encore face cachée à
        // l'instant où elle est présentée. La forme est celle du Cleanup (`Cleanup` `#la-421-4`) et
        // celle du Reveal de la 425 — source `null`, la carte en participant, siège du
        // **PROPRIÉTAIRE** (127.1) —, parce que c'est le même fait.
        //
        // **Ce n'est PAS redondant avec la 328**, qui pose le carton face visible sur la Chain une
        // ligne plus bas : la 328 décrit l'état APRÈS, la 422.4 est le fait du passage. C'est ce
        // second qu'une carte peut écouter.
        if ($fromFacedown) {
            $game->emit(new EmittedEvent(GameEvent::Reveal, $card->ownerIndex(), null, [$instanceId]));
        }

        $origin->remove($instanceId);
        $card->moveTo(ZoneId::Chain);
        // <a id="qui-joue-controle"></a>
        // 191.2 / 191.4 (task-161) — « *When a player Plays … a Card …, they are established as that
        // Game Object's Controller* » : le siège qui joue, pas le propriétaire. Les deux ne
        // diffèrent que pour une carte jouée depuis la zone d'un AUTRE (`Blind Fury`, le Bannissement
        // de l'adversaire — `PoolSelection` `#le-lot-dun-autre`) ; partout ailleurs l'écriture ne
        // change rien.
        $card->setController($seatIndex);
        $game->chain()->zone->add($card);

        // 829.1.c.1 — POUR QUOI la carte est jouée, à côté de D'OÙ elle vient : c'est ce champ
        // seul qui décidera de sa sortie de Chain (829.1.b.1), l'origine ne le disant pas
        // ({@see AlternatePlayCost} `#pourquoi-un-champ`).
        // <a id="le-fait-du-cout-declare"></a>
        // 356.4.f.1 — « *An optional additional cost was "paid" if the player made the DECISION to
        // pay it* ». Le fait est posé sur l'item **et** crié avec `card_played` (schéma 1.53,
        // {@see \App\Plugin\Riftbound\Game\Effect\Condition\AdditionalCostWasPaid}
        // `#deux-lecteurs-un-fait`) : l'effet du sort lui-même le lit à sa résolution, une
        // déclenchée de POSE le lit alors que l'item a déjà quitté la Chain (337.2).
        //
        // **La clef est ABSENTE quand la carte n'écrit aucun coût additionnel optionnel**, et
        // `false` quand le contrôleur l'a décliné : « la question ne se posait pas » et « il a dit
        // non » sont deux réponses, et seule la seconde se compte.
        $facts = $carriesOptionalAdditionalCost
            ? EventFacts::none()->with(EventFact::AdditionalCostPaid, in_array(AdditionalCost::Card, $declaredCosts, true))
            : EventFacts::none();

        $item = new ChainItem(
            $instanceId,
            $seatIndex,
            $kind,
            origin: $origin->id,
            alternateCost: $alternateCost,
            facts: $facts,
            provenances: $provenances,
        );
        $item->choose('location', $location->id());

        // 356.2.b.1 — la déclaration est un choix de l'étape 2, au même titre que la Location, et
        // la 355.15 la fige avec elle (`#declares`). C'est aussi ce que la 356.4.f.1 appelle
        // « payé » : la décision, pas le paiement, qui aura lieu à l'étape 4.
        foreach ($declaredCosts as $declared) {
            $item->choose($declared->value, true);
        }

        // 820.1.c.2 / 820.3 (task-206) — QUELLES instances de `[Repeat]` sont payées, quand il y en a plusieurs
        // (`ChainItem` `#les-instances-de-repeat`) : la résolution exécute une fois de plus par instance.
        if ($repeatInstances !== null && in_array(AdditionalCost::Repeat, $declaredCosts, true)) {
            $item->choose(ChainItem::REPEAT_INSTANCES, $repeatInstances);
        }

        // 204.2 / 355.15 (task-220) — le X déclaré, figé avec la forme (`ChainItem` `#le-montant-choisi`) : le
        // compilateur en tire les désignations de « *that many* », le Total Cost son `[A]` × X.
        if ($chosenAmount !== null && in_array(AdditionalCost::Amount, $declaredCosts, true)) {
            $item->choose(ChainItem::CHOSEN_AMOUNT, $chosenAmount);
        }

        $game->pushChainItem($item);

        // 420.4.a — **l'événement a lieu à la RÉSOLUTION**, pas à la pose : « *Any such triggered
        // abilities trigger when the act of playing the card has been COMPLETED by the resolution
        // of the card* », et la 420.4.a.1 le dit dans l'autre sens — « *If a game effect prevents
        // the resolution of the card—for example, because the card was countered—abilities that
        // trigger on playing cards will not trigger* ». Un permanent résout dès sa finalisation
        // (337.2), donc le cri part ici pour lui et **rien ne bouge** ; un sort attend
        // `resolveTopItem()` (`#419-4-a`).
        //
        // ⚠️ **Ce cri-là ne porte AUCUNE Energy**, et c'est la lettre de la 420.4.a : un permanent
        // résout à sa **finalisation**, donc le fait est crié ici, à la POSE, avant que l'étape 4
        // n'ait payé quoi que ce soit. La clef est donc absente plutôt que fausse — « non
        // mesuré », et non « zéro » ({@see \App\Plugin\Riftbound\Game\Trigger\EventFacts}
        // `#absente`). Aucune carte du corpus ne la demande : les dix nœuds `resource_spent`
        // écrivent tous « *when you play a **spell*** ».
        // <a id="le-cri-attend-le-montre"></a>
        // 832.1.c.2 / 832.1.d.1 (task-224) — une carte à `[Show Off]` décide à l'étape 2, APRÈS cette pose : le cri
        // d'un permanent part donc quand la décision est prise ({@see self::announcePermanentPlayed()}), pour porter
        // le fait `shown_off` que sa déclenchée de pose relit. Rien d'autre ne bouge : aucun autre fait ne naît
        // entre la pose et la réponse, et une reprise (445.2.a) avant la réponse ne crie rien — personne n'a joué.
        // <a id="le-cri-attend-lobjet-du-cout"></a>
        // 355.10.c / 420.4.a (task-230) — de même, un permanent dont le play PAIE un coût de carte qui désigne un objet
        // (« *return a friendly gear* », `Spirit of the Forge`, `Legion Quartermaster`) ne crie qu'une fois l'objet
        // désigné à l'étape 4 ({@see self::cryOnceTheCostObjectIsDesignated()}) : le cri porte alors le fait
        // `paid_designation` que la déclenchée de pose relit (`EventFact` `#lobjet-du-cout-paye`). Le play se complète
        // à la finalisation (420.4.a), donc rien n'avance qu'on aurait crié trop tôt.
        if ($kind->resolvesOnFinalize() && !$carriesShowOff && !$criesAfterItsCostObject) {
            $this->announcePermanentPlayed($game, $item);
        }

        $this->cleanup->becomesOutstanding($game, CleanupTrigger::PendingItemAdded);
        $this->cleanup->becomesOutstanding($game, CleanupTrigger::StateChanged);

        return $item;
    }

    /**
     * **420.4.a — le cri `card_played` d'un PERMANENT**, posé à la pose (`#419-4-a`) — ou, pour une carte à
     * `[Show Off]`, quand l'étape 2 a décidé (`#le-cri-attend-le-montre`). La charge utile est celle de l'item
     * ({@see ChainItem::playFacts()}), donc le fait `shown_off` y est dès qu'une instance a répondu.
     */
    public function announcePermanentPlayed(Boardgame $game, ChainItem $item): void
    {
        $seatIndex = $item->controllerIndex;
        $instanceId = (string) $item->instanceId;
        $location = PlayLocation::fromId((string) $item->choice('location'));
        $facts = $item->playFacts();
        // 420.1.a / 811 — D'OÙ elle part, porté par le fait et **jamais sérialisé**
        // ({@see EmittedEvent} `#lorigine-ne-se-stocke-pas`) : l'item aura quitté la Chain
        // (359.2) quand le détecteur drainera la file, donc le relire là serait toujours `null`.
        // 811.1.d.2 / 811.1.d.5 (task-175) — un permanent joué depuis sa face cachée : sa déclenchée de
        // pose borne ses choix au Battlefield où il était caché (`ChainItem` `#le-battlefield-cache`).
        $hiddenAt = $item->hiddenAt();
        // <a id="la-ou-le-permanent-est-joue"></a>
        // 359.3.f.1 / 383.1 (task-187) — la Location où le permanent est JOUÉ, notée par le fait
        // (`EventFact` `#la-ou-le-fait-est-arrive`) : « *When a player plays a unit HERE* »
        // (`Valley of Idols`) et « *The first time a player plays a non-token unit HERE each
        // turn* » (`Star Spring`) la relisent, la seconde sur les faits PASSÉS du tour, où le
        // plateau ne dit plus où l'unité est arrivée.
        $index = $location->battlefieldIndex();
        $playedAt = $facts->with(
            EventFact::At,
            $index === null ? ZoneId::Base->value . ':' . $seatIndex : ZoneId::Battlefield->value . ':' . $index,
        );
        $game->emit(new EmittedEvent(
            GameEvent::CardPlayed,
            $seatIndex,
            $instanceId,
            // 356.4.f.1 — la DÉCISION de l'étape 2, portée par le fait jusqu'à la déclenchée de
            // pose qui la lit (`#le-fait-du-cout-declare`). Vide quand la carte n'écrit aucun
            // coût additionnel optionnel.
            facts: $hiddenAt === null ? $playedAt : $playedAt->with(EventFact::HiddenAt, $hiddenAt),
            playedFrom: $item->origin,
        ));
    }

    /**
     * **402.1 — déclarer l'activation d'une capacité**, la SECONDE porte du même Process of Play.
     *
     * <a id="un-seul-processus"></a>
     * ## Pourquoi ce n'est pas un `ActivateAbility` à côté (⚖️ n°1 de la task-29, option A)
     *
     * La 400 le dit en une phrase et c'est tout l'argument : « *Playing or activating **Abilities**
     * follows the same steps of playing cards.* » Les 402-407 rejouent les 354-359 étape pour
     * étape — poser un Pending Item (402.1 / 354), faire les choix (403 / 355), déterminer le coût
     * (404 / 356), payer (405 / 357), vérifier la légalité (406 / 358), finaliser (407 / 359) — et
     * la 377.3.b.1 renvoie explicitement à la 399 pour l'exécuter.
     *
     * Un second processus aurait donc dû recopier six étapes pour n'en changer qu'une, et il aurait
     * divergé **là où ça se voit** : les fenêtres. La 407.4 (« *Other players have an opportunity
     * to play Reactions before the resolution of spells and abilities* ») est la 359.3.c mot pour
     * mot, et la task-12 a déjà payé une fois pour n'avoir qu'un seul énumérateur.
     *
     * <a id="rien-ne-bouge"></a>
     * ## Ce que cette méthode fait de MOINS que `begin()`, et chaque ligne est une règle
     *
     * | `begin()` | `activate()` | Règle |
     * |---|---|---|
     * | la carte quitte sa zone pour la Chain | **rien ne bouge** | 377.3.a.1, 402.1 |
     * | l'item porte l'`origin` de la carte | `origin: null` | 420.1.a n'a pas de sujet |
     * | l'item porte une Location (355.2) | aucune | la source est déjà quelque part |
     * | `card_played` est émis (420.1) | **rien n'est émis** | 377.2.a |
     *
     * **La dernière ligne est la plus facile à écrire de travers.** La 420.1 fait de « poser la
     * carte sur la Chain » le moment où elle est jouée, donc l'événement part ici ; la 377.2.a dit
     * l'inverse pour une capacité — « *If "using" or "playing" an Activated Ability is part of a
     * trigger condition, that condition is fulfilled when the Activated Ability **resolves*** ».
     * Émettre à la déclaration ferait partir un déclencheur sur une activation qu'une reprise
     * (405.2 → 358.5) vient d'annuler. Aucun émetteur n'est écrit ici pour autant :
     * `ability_activated` reste dans `UnemittedEvent`, et sa place est la résolution.
     *
     * <a id="timing"></a>
     * ## Le timing est CELUI DE LA CAPACITÉ et pas celui d'une carte
     *
     * La 381 borne les deux moitiés — « *All Activated Abilities can only be activated on the
     * _Controlling Player's Turn_ and during an **Open State*** » — et elle ne suffit pas : un
     * Showdown Open est un Open State (310), donc la 381 seule y laisserait activer. Les 145.2
     * (Units) et 151.2 (Gear) ferment cette porte du même mot, « *and not during a Showdown* »,
     * et c'est pour ça que les trois sont lues ici et pas seulement la 381.
     *
     * **Les exceptions sont les DEUX mot-clefs permissifs, et elles ne lèvent pas la même chose**
     * (tranche 3). La 806.1.c.2 et la 813.1.c.2 nomment les capacités activées dans une clause à
     * elles — « *This can be activated during showdowns / during Closed States on any player's
     * turn* » —, donc `$permission` dit **laquelle** est invoquée et `assertActivationTiming()`
     * vérifie que le moment la justifie. Ce n'est pas un court-circuit : un `[Action]` nu reste
     * refusé sur une Chain non vide (338.1.a.2), ce qu'un booléen aurait laissé passer
     * (`ActivationPermission` `#pas-un-booleen`).
     *
     * <a id="restriction"></a>
     * ## La condition d'usage se lit en DERNIER, et l'ordre est celui de la portée
     *
     * La 377.2.b (« *that condition must be true in order to activate the ability in question* »)
     * porte sur **cette capacité-ci**, là où la 380 borne la source et la 381 le moment. Les trois
     * refus suivent donc le même ordre décroissant de portée qu'`assertActivationTiming()` applique
     * déjà entre ses propres bornes : un joueur dont ce n'est pas le tour doit lire « ce n'est pas
     * ton tour », pas « cette unité est déjà Empowered ».
     *
     * **Elle arrive en ARGUMENT et n'est pas relue d'un artefact**, comme `$ambushes`,
     * `$nonStandardCosts` et `$isNonUnitGear` avant elle : `Game/` est une fonction pure d'un
     * plateau et ne lit aucun corpus (§7.3). Ce qui l'identifie vit au compilateur
     * (`RiftboundEffectCompiler` `#restriction-lue`), ce qui la **satisfait** vit sur l'objet
     * ({@see ActivationRestriction::satisfiedBy()}) — et c'est la MÊME fonction que l'offre appelle,
     * donc les deux ne peuvent pas diverger (`RiftboundMoveView` `#retenue`).
     *
     * @param int $abilityIndex laquelle des capacités de la source (`ChainItem` `#quelle-capacite`)
     *
     * @throws TurnRuleViolationException 380 (la source n'est pas sur le Board du siège), 381 /
     *                                    145.2 / 151.2 (le moment, quand la permission invoquée
     *                                    n'ouvre aucune des deux fenêtres), 377.2.b (la condition
     *                                    d'usage de la capacité n'est pas vraie)
     */
    public function activate(
        Boardgame $game,
        int $seatIndex,
        string $instanceId,
        int $abilityIndex,
        ?ActivationPermission $permission = null,
        ?ActivationRestriction $restriction = null,
        // 479.3 (task-149) — la carte dont le TEXTE est joué quand la source l'EMPRUNTE
        // (`ChainItem` `#la-capacite-empruntee`), `null` sinon. Elle arrive en argument comme la
        // permission : `Game/` ne lit aucun corpus (§7.3).
        ?string $borrowedCardId = null,
        // 377.2.b / 136.2.c (task-190) — combien d'exemplaires la source porte (`RiftboundActivation`
        // `#les-exemplaires`) : une valeur, comme la restriction elle-même (§7.3).
        int $copies = 1,
        // 442.1.c.1 (task-200) — la borne d'Empower de la source (`RiftboundActivation` `$empowerBound`).
        int $empowerBound = 1,
        // 479.3.a (task-200) — la liste où le rang se lit (`RiftboundActivation` `#accordee-par-un-effet`).
        AbilitySection $section = AbilitySection::RulesText,
        // 206.1 (task-205) — l'Energy du coût de BASE de la capacité (`EventFact::BaseEnergyCost`) : une
        // valeur, comme la restriction (§7.3) ; `null` n'en pose aucune.
        ?int $baseEnergyCost = null,
        // 818.1.c.3 (task-219) — la forme du coût déclarée (`ChainItem` `#la-forme-du-cout`), `null` pour un coût à
        // une forme.
        ?int $costForm = null,
    ): ChainItem {
        $source = $this->sourceOnBoard($game, $seatIndex, $instanceId);
        $this->assertBattlefieldAbilityControl($game, $seatIndex, $source, $restriction);
        $this->assertActivationTiming($game, $seatIndex, $permission);
        $this->assertUseRestriction($game, $source, $restriction, $abilityIndex, $copies, $empowerBound);

        // 377.2.b (task-165) — l'usage borné à une fois par tour s'inscrit AU registre dès
        // l'activation (`ActivationRestriction` `#une-fois-par-tour`).
        if ($restriction === ActivationRestriction::OncePerTurn || $restriction === ActivationRestriction::OncePerOwnTurn) {
            $game->turnLedger()->recordAbilityUse($instanceId, $abilityIndex);
        }

        // 402.1 — « *this Chain Item will not have a card representing it* », donc AUCUNE zone
        // n'est touchée : la source reste où elle est, et c'est ce qui rend l'état Closed lisible
        // sans carton (« *players need to take note that it is now a Closed State* », 377.3.a.1).
        $item = new ChainItem(
            $instanceId,
            $seatIndex,
            ChainItemKind::Ability,
            sourceAbilityIndex: $abilityIndex,
            awaitsController: true,
            borrowedCardId: $borrowedCardId,
            sourceAbilitySection: $section,
            facts: $baseEnergyCost === null ? new EventFacts() : (new EventFacts())->with(EventFact::BaseEnergyCost, $baseEnergyCost),
        );

        // 818.1.c.3 / 355.15 (task-219) — la forme du coût, un choix de la déclaration (`ChainItem` `#la-forme-du-cout`).
        if ($costForm !== null) {
            $item->choose(ChainItem::COST_FORM, $costForm);
        }

        $game->pushChainItem($item);

        $this->cleanup->becomesOutstanding($game, CleanupTrigger::PendingItemAdded);
        $this->cleanup->becomesOutstanding($game, CleanupTrigger::StateChanged);

        return $item;
    }

    /**
     * **Étapes 4, 5 et 6** (357, 358, 359), puis la 337.2 pour un permanent — la carte est
     * **Played**.
     *
     * <a id="deux-issues"></a>
     * ## Deux issues, et c'est la 337.2 qui décide laquelle
     *
     * | La carte est | Ce qui se passe ici | Ce qui reste |
     * |---|---|---|
     * | un **permanent** (351.1) | 337.2 la fait résoudre dès sa finalisation : elle entre sur le plateau | rien — un seul pas |
     * | un **sort** (351.2) | 359.3 : elle *lingers* sur la Chain, Finalized | la fenêtre de 359.3.c, puis `resolveTopItem()` |
     *
     * D'où le `null` : un sort n'est arrivé **nulle part**, il attend sur la Chain. C'est aussi ce
     * qui fait que jouer un sort prend trois pas là où une unité en prend un — le critère de
     * découpe étant la fenêtre d'opportunité, et un sort en ouvrant une.
     *
     * <a id="depuis-le-pool"></a>
     * **Le paiement n'a plus qu'une implémentation, et elle lit le Rune Pool** (sous-tranche 5.1.3
     * de la task-19). Cette méthode recevait une `PaymentOption` — les runes à activer — et les
     * activait elle-même ; c'était le serveur qui décidait *lesquelles*, ce que le ⚖️ de 5.1
     * refuse. Les capacités `[Add]` sont désormais activées par qui les possède, avant ou après la
     * pose (445.2.c, 357.1.a), et la 445.1 dit ce qu'il reste ici : « *Paying a resource is the act
     * of removing that resource from your Rune Pool* ».
     *
     * <a id="gear"></a>
     * **`$isNonUnitGear` — la SEULE chose que ce moteur ait besoin de savoir d'un Gear** (359.2.d),
     * et elle arrive en argument comme le `CardCost` et `$ambushes` avant elle : `Game/` est une
     * fonction pure d'un plateau et ne lit aucun corpus. `ChainItemKind::Permanent` couvre l'unité
     * **et** le Gear parce que la 337.2 les met dans la même phrase ; ce qui les sépare est
     * 359.2.c contre 359.2.d, et c'est ce booléen qui le porte
     * (`RiftboundPlayableCard` `#non-unit-gear` dit pourquoi il ne monte aucun schéma).
     *
     * @param CardCost $cost 356 — le coût **IMPRIMÉ** (`CardCost` `#source`) : les additionnels que
     *                             l'étape 2 a déclarés s'y ajoutent ici même (`#la-356`), et ne sont
     *                             donc jamais à additionner par l'appelant
     * @param list<ActivationCost> $nonStandardCosts 357.2 — ce que la SOURCE paie avec elle-même,
     *                                               vide pour une carte (`#deux-familles`)
     * @param int $xpCost 357.2 / 730.2 — l'XP que le CONTRÔLEUR dépense, `0` pour une carte et pour
     *                    toute capacité qui n'en demande pas. Il arrive **à côté** des trois autres
     *                    coûts non standard parce que la 731 en fait une ressource du joueur et non
     *                    un Game Object (`ActivationCosts` `#lxp-nest-pas-un-cout-de-soi`)
     * @param int $deflectSurcharge 356.2.a.2 / 809.1.c — le Power que les cibles CHOISIES imposent
     *                              en plus, de n'importe quel domaine (809.1.c.1). Il arrive en
     *                              argument comme `$isNonUnitGear` et pour la même raison : la
     *                              Deflect Value est **imprimée sur la carte visée**, donc du
     *                              corpus, que `Game/` ne lit pas (`RiftboundDeflectCost` `#qui`)
     * @param CompiledEffect|null $immediateAbilityEffect 337.2 / 430.2 (task-51) — non-`null`
     *                            **uniquement** pour une capacité **activée** dont l'effet compilé
     *                            n'ADD que des ressources (`ExecutableEffect::AddResource`
     *                            `#pas-runes`) : elle résout dès sa finalisation, sans fenêtre,
     *                            comme une Unit ou un Gear — voir `ChainProcess`
     *                            `#ability-resolvesimmediately`. C'est un fait de ce que la
     *                            capacité *fait* (compilé par `RiftboundActivateAction`, qui seul
     *                            lit le corpus), jamais relu ici (§7.3)
     *
     * @return CardInstance|null l'instance telle qu'elle est arrivée sur le plateau — le journal a
     *                           besoin de la carte, pas d'un booléen — ou `null` pour un sort, qui
     *                           n'a encore rien résolu, **ou pour une capacité** (`$immediateAbilityEffect`),
     *                           dont la source ne bouge pas (377.3.a.1)
     *
     * @throws TurnRuleViolationException 358.2 — le Rune Pool ne couvre pas le coût, ou 415.4 /
     *                                    702.2.b.1 — un coût non standard ne peut pas être complété
     */
    public function complete(
        Boardgame $game,
        int $seatIndex,
        CardCost $cost,
        bool $ambushes = false,
        array $nonStandardCosts = [],
        int $xpCost = 0,
        bool $isNonUnitGear = false,
        int $deflectSurcharge = 0,
        ?CompiledEffect $immediateAbilityEffect = null,
        ?CardCost $writtenAdditional = null,
        ?LimitedPlayCost $limitedCost = null,
        ?Payable $payable = null,
        ?CardAdditionalCost $cardAdditional = null,
    ): ?CardInstance {
        $item = $game->chain()->oldestPending()
            ?? throw new \LogicException('Rule 337.1: there is no Pending Chain Item to finish playing.');

        // 822.3 — « *before Finalization completes* », donc AVANT le paiement comme avant la
        // finalisation : ce moteur ne sait pas défaire un paiement à moitié fait (`#avant`), et
        // dépenser des runes pour une pose que la règle refuse serait exactement ça.
        $this->assertAmbushStillGrants($game, $item, $ambushes, $cardAdditional);

        // **Étape 3 (356)** — le Total Cost, et il est déterminé ICI plutôt que reçu : l'imprimé
        // arrive du corpus, les additionnels se lisent sur l'item qui les a déclarés à l'étape 2
        // (`#la-356`). Une seule addition pour tous les lecteurs (`AdditionalCost` `#un-seul-calcul`).
        // 356.2.a.2 / 809.1.c — le coût additionnel OBLIGATOIRE, à côté des optionnels et sans ordre
        // imposé entre les deux (356.2 : « *in any order* »). Un obligatoire ne se DÉCLARE pas — il
        // s'applique —, donc il n'a rien à lire sur l'item : il découle des cibles que la 355.8 vient
        // de faire choisir, et l'appelant l'a calculé pour cette raison (`AdditionalCost`
        // `#pourquoi-pas-grantable` distingue les deux familles).
        $total = $this->costs->totalFor(
            $game,
            $seatIndex,
            $cost,
            $game->chain()->zone->find($item->sourceInstanceId()),
            $item,
            $deflectSurcharge,
            // 820.1.c — le montant qu'un `[Repeat]` déclaré écrit sur sa carte. Il arrive comme la
            // Deflect Value juste au-dessus et pour la même raison : c'est du corpus, que ce moteur
            // ne lit pas ({@see AdditionalCost} `#qui-ecrit-le-montant`).
            $writtenAdditional,
            // 356.1.b / 356.4.a — ce qu'une instruction de la 420.3 change au prix, `null` pour
            // toute carte jouée par son contrôleur ({@see LimitedPlayCost}).
            $limitedCost,
            // 420.1.a — la zone d'où la carte est partie, relue sur l'item qui la porte
            // (`#origin`) : c'est ce qu'une remise « *from anywhere other than your hand* »
            // interroge ({@see PlayOriginRequirement}).
            $item->origin,
            // 356.2 — le coût additionnel que la CARTE écrit, quand l'étape 2 l'a DÉCLARÉ
            // ({@see CardAdditionalCost}). Il arrive en argument comme la Deflect Value et le
            // montant d'un `[Repeat]`, et pour la même raison : c'est du corpus, que `Game/` ne lit
            // pas (§7.3). Un coût OBLIGATOIRE n'arrive jamais ici — il est déjà dans `$cost`,
            // qu'un appelant a chiffré avec lui ({@see \App\Plugin\Riftbound\Service\GameSetup\RiftboundPlayableCard}
            // `#le-cout-additionnel-a-payer`).
            $cardAdditional,
        );

        // 358.2 avant 357 — voir `#avant` : ce moteur ne sait pas défaire un paiement à moitié fait.
        // Les DEUX familles de la 356.7 sont vérifiées avant qu'aucune ne soit payée, pour cette
        // raison-là exactement : un `exhaust` réussi suivi d'un `spend_buff` refusé laisserait la
        // source épuisée pour rien (`#deux-familles`).
        // 356.4 (task-168) — « *cost [1] or [A] less* » : la répartition que le pool du siège couvre,
        // fixée AVANT la 358.2 pour que le montant payé et celui noté sur l'item soient le même
        // (`CardCost` `#un-ou-l-autre-en-moins`).
        $total = $total->settledBy(
            $game->player($seatIndex)->spendableEnergy($payable),
            $game->player($seatIndex)->spendablePower($payable),
        );
        $this->assertCovers($game, $seatIndex, $total, $payable);
        $this->assertNonStandardCostsPayable($game, $seatIndex, $item, $nonStandardCosts);
        $this->assertXpPayable($game, $seatIndex, $xpCost);
        $this->pay($game, $seatIndex, $total, $payable);
        // 356.7 / 445.1 — ce que ce play a RÉELLEMENT retiré du pool, noté sur l'item parce que la
        // 358.2 fait bouger le prix : le recalculer à la résolution répondrait autre chose
        // ({@see ChainItem} `#lenergie-payee`). C'est ce que « *if you spent [4] or more* »
        // interroge, et le seul endroit qui le sache.
        $item->recordEnergyPaid($total->energy);
        // 391 — la fenêtre qui a remisé ce coût a servi (`CostResolver` `#consommer-une-fenetre`).
        // Ici et pas dans `totalFor()` : l'offre chiffre sans jouer, et une fenêtre `first` dépensée
        // en affichant un prix disparaîtrait pour une carte que personne n'a posée.
        $this->costs->consumeDelayedDiscounts(
            $game,
            $seatIndex,
            $game->chain()->zone->find($item->sourceInstanceId()),
            $item->origin,
        );
        // 383.3.e / 420.4.b (task-219) — la remise OFFERTE que l'étape 2 a déclarée a servi : son usage du tour est noté
        // ici, au chemin qui paie (`CostResolver` `#la-remise-declaree`).
        // 415.4 (task-219) — et la source que la remise fait payer d'elle-même s'épuise (`CostModifier`
        // `#une-remise-qui-se-paie`), criée par le point de passage (`Exhaust`).
        // <a id="la-remise-qui-se-paie"></a>
        // 144.3.c / 370.1.a.2 (task-232) — « *exhaust me AND three friendly units* » est UN coût : les trois désignations
        // n'ont pas crié de taille (`#lacte-du-cout`), la source épuisée la dernière porte celle des quatre (`Exhaust`
        // `#un-acte`).
        foreach ($this->costs->recordDeclaredDiscount($game, $item) as [$source, $actSize]) {
            Exhaust::apply($game, $source, actSize: $actSize);
            $this->cleanup->becomesOutstanding($game, CleanupTrigger::StatusChanged);
        }
        // 713 / 391.4 — et la fenêtre qui accorde du BONUS DAMAGE a servi elle aussi, au même
        // endroit et pour la même raison : « *the **next spell you play** this turn* » se dépense
        // en jouant une carte, pas en regardant un prix ni en blessant quelqu'un
        // ({@see \App\Plugin\Riftbound\Game\Damage\BonusDamage} `#au-play-et-non-au-deal`).
        $this->bonusDamage?->grantDelayedTo(
            $game,
            $seatIndex,
            $game->chain()->zone->find($item->sourceInstanceId()),
            $item,
        );
        $this->payNonStandard($game, $seatIndex, $item, $nonStandardCosts);

        // 730.2 — la dépense elle-même, APRÈS que les trois familles ont été vérifiées : `#avant`
        // vaut pour elle comme pour les deux autres. Elle ne rend aucune Task Outstanding — l'XP
        // n'est pas un Game Object (731), donc ni la 319.7 ni la 319.6 n'ont de sujet.
        if ($xpCost > 0) {
            $game->player($seatIndex)->spendXp($xpCost);
        }

        // 359.1 / 329.3, puis 337.2 : une unité résout dès sa finalisation, sans étape 2. Une
        // capacité qui n'Add que des ressources (task-51) suit le même chemin — `$resolvesImmediately`
        // le dit à `finalize()` sans que `ChainItemKind` ait à le savoir (`#ability-resolvesimmediately`).
        $this->chain->finalize($game, resolvesImmediately: $immediateAbilityEffect !== null);
        $this->cleanup->becomesOutstanding($game, CleanupTrigger::ItemFinalized);

        if (!$item->kind->resolvesOnFinalize() && $immediateAbilityEffect === null) {
            // 359.2.b (task-156) — la conséquence d'un coût additionnel ne voyage qu'avec un PERMANENT
            // ({@see CardAdditionalCost} `#la-consequence-dun-permanent`) : celle d'un sort est dans
            // son effet, gardée par le fait `additional_cost_paid`. Une autre forme serait un pas
            // que personne n'exécuterait.
            if ($cardAdditional?->consequence !== null) {
                throw new \LogicException('Rule 359.3.d: a spell carries its consequence in its own effect.');
            }

            // 359.3 / 359.3.c — le sort reste sur la Chain et l'étape 2 s'ouvre : `finalize()` a
            // déjà accordé Priority (337.4). Le pas s'arrête ici, parce que c'est exactement là
            // qu'une fenêtre d'opportunité s'ouvre.
            $this->cleanup->becomesOutstanding($game, CleanupTrigger::StateChanged);

            return null;
        }

        // 337.2 — « *that item* resolves immediately » : celui qu'on vient de finaliser, et pas le
        // plus récent. Voir `#337-2`.
        $this->chain->resolveImmediate($game, $item);
        $this->cleanup->becomesOutstanding($game, CleanupTrigger::ItemRemoved);

        // 401.2 / 430.2 — une capacité n'est pas une carte : sa source reste où elle est
        // (377.3.a.1), donc rien n'entre sur le Board pour elle. `EffectExecutor::execute()` fait
        // le crédit lui-même (`ExecutableEffect::AddResource`), et il ne peut jamais s'ARRÊTER ici
        // — un `AddResource` ne cible rien et ne choisit rien dans une main (`#formes-sures`).
        if ($immediateAbilityEffect !== null) {
            $suspendedAt = $this->effects->execute($game, $seatIndex, $immediateAbilityEffect);

            if ($suspendedAt !== null) {
                throw new \LogicException(
                    'Rule 430.1: an AddResource-only ability cannot suspend its own resolution.',
                );
            }

            $card = null;
        } else {
            $card = $this->enterTheBoard($game, $seatIndex, $item, $isNonUnitGear, $cardAdditional?->entersReady === true);
            $this->executeAdditionalConsequence($game, $seatIndex, $card, $cardAdditional);
        }

        $this->cleanup->becomesOutstanding($game, CleanupTrigger::BoardChanged);
        // 340.2 — la Chain est vide, on repart en Open State.
        $this->cleanup->becomesOutstanding($game, CleanupTrigger::StateChanged);

        return $card;
    }

    /**
     * **445.2.a → 358.5** — le siège renonce à payer, et **l'acte de jouer la carte est défait**.
     *
     * ```
     * 445.2.a. If the instruction to Pay resources is part of paying costs for a card or ability,
     *          choosing not to pay those resources will cause the act of playing the card or
     *          ability to be undone.
     * 358.5.   If any of the above checks fail, the actions taken in this process are undone and
     *          the action is cancelled.
     * ```
     *
     * C'est `begin()` à l'envers, et rien de plus : la carte quitte la Chain et sa zone (328), elle
     * **revient à `origin`** (420.1.a — la main ou la Champion Zone, `ChainItem` `#origin`), et
     * l'item part avec ses `choices`. La 355.15 interdit de *changer* un choix, pas d'annuler
     * l'acte qui le portait — sans item, il n'y a plus de choix.
     *
     * <a id="ce-quil-ne-fait-pas"></a>
     * ## Ce qu'il ne fait pas, et chaque ligne est une façon de se tromper
     *
     * - **il n'émet aucun événement.** Aucune entrée du dictionnaire ne dit « une carte a quitté la
     *   Chain », et `card_played` a **déjà** été émis à la pose (420.1) : la carte *a été* jouée
     *   puis l'acte défait, ce que le journal raconte et qu'un second événement brouillerait ;
     * - **il ne touche ni Priority ni Focus** au-delà de ce que `Boardgame::removeChainItem()` fait
     *   déjà (340.2, la Chain vidée). Poser un item Pending n'avait rien passé (337.1.a), donc
     *   défaire n'a rien à rendre — dans une fenêtre de Reactions, retirer la Reaction rend la
     *   Chain à ce qu'elle était et la parole reste où elle était ;
     * - **il ne relit pas le coût.** Renoncer à payer ne demande pas de savoir combien il fallait ;
     * - **il ne rend aucune rune.** C'est la couche session qui le fait (`WithdrawnPlay`
     *   `#pourquoi-un-objet`), parce que ce qu'une carte a ajouté vient du corpus.
     *
     * <a id="au-dessus"></a>
     * ## Ce qui est posé AU-DESSUS part avec elle
     *
     * Le cas est atteignable : une carte posée à pool vide peut avoir, un pas plus tard, une
     * capacité déclenchée par sa propre pose posée au-dessus d'elle (`#337-2`). Les trois issues
     * ont été pesées et une seule tient — refuser la reprise ferait une **impasse** (une carte
     * devenue impayable ne se reprendrait plus, donc le tour ne finirait jamais), reprendre la
     * carte en laissant la capacité ferait piocher pour un sort repris, donc une pioche infinie à
     * qui repose et reprend. La 358.5 lue à la lettre dit l'issue : « *the actions taken in this
     * process are undone* », et le déclenchement est une conséquence de la pose (420.1).
     *
     * **Un item d'une autre sorte au-dessus est un état que ce moteur ne sait pas produire** :
     * pendant une attente de paiement, seul le contrôleur agit (312.1.b), son offre n'a que des
     * capacités `[Add]` — qui résolvent hors Chain (430.2) — et cette reprise, et aucun événement
     * n'est émis entre les deux. D'où une `LogicException` plutôt qu'un refus.
     *
     * @return WithdrawnPlay la carte, la zone où elle est rentrée, et ce qui est parti avec elle
     *
     * @throws TurnRuleViolationException 358.5 — il n'y a rien de ce siège à défaire
     */
    public function withdraw(Boardgame $game, int $seatIndex, string $instanceId): WithdrawnPlay
    {
        // `#avant` — tout ce qui suit est vérifié avant la moindre mutation.
        $item = $this->withdrawable($game, $seatIndex, $instanceId);
        $above = $this->abilitiesAbove($game, $item);
        $isActivation = $item->kind === ChainItemKind::Ability;
        $origin = $isActivation ? null : ($item->origin ?? throw new \LogicException(sprintf(
            'Rule 420.1.a: chain item "%s" is a card and must name the zone it came from.',
            $instanceId,
        )));
        $zone = $origin === null ? null : $this->originZone($game, $seatIndex, $origin, $item);

        foreach ([...$above, $item] as $undone) {
            $game->removeChainItem($undone);
        }

        // 832.1.c.2 (task-224) — une question de `[Show Off]` posée par cet item tombe avec lui : personne n'a joué.
        if ($game->suspendedResolution()?->stage === SuspensionStage::ShowOff) {
            $game->clearSuspendedResolution();
        }

        // <a id="rien-a-rendre"></a>
        // **Une activation reprise ne rend AUCUNE carte**, et c'est la symétrie exacte de ce que
        // son `activate()` n'a pas fait : rien n'a quitté sa zone (377.3.a.1), donc la 358.5
        // (« *the actions taken in this process are undone* ») n'a qu'un item à retirer. Le seul
        // acte réversible qui reste est le paiement, et il vit à côté — `RiftboundPaymentAction`
        // rend les runes sous la garde par ressource d'`AddAbilities` `#undo`, la même pour une
        // carte et pour une capacité (⚖️ n°2).
        $card = $isActivation
            ? $this->sourceOnBoard($game, $seatIndex, $instanceId)
            : ($game->chain()->zone->remove($instanceId)
                ?? throw new \LogicException(sprintf(
                    'Rule 328: card "%s" is not on the Chain it was played to.',
                    $instanceId,
                )));

        if ($origin !== null && $zone !== null) {
            $card->moveTo($origin);
            $zone->add($card);
        }

        $this->cleanup->becomesOutstanding($game, CleanupTrigger::ItemRemoved);
        // 340.2 / 310.1 — la Chain a peut-être rouvert l'état.
        $this->cleanup->becomesOutstanding($game, CleanupTrigger::StateChanged);

        return new WithdrawnPlay($card, $origin ?? $card->zone(), $above);
    }

    /**
     * **340 / 359.3.d** — l'item le plus récent résout : ses effets s'exécutent, puis la carte va au
     * **Trash de son propriétaire**.
     *
     * Le pas que la fenêtre de Reactions précède, et le premier endroit de ce moteur où quelque
     * chose du texte d'une carte s'exécute réellement.
     *
     * <a id="ordre-resolution"></a>
     * **L'exécution a lieu avant que l'item ne quitte la Chain**, et l'ordre est celui de la règle :
     * la 340.1 fait de l'exécution *la* résolution (« *the item resolves: execute its game effects
     * in their entirety* »), et la 359.3.d met la carte au Trash « *and then* ». Aujourd'hui les
     * deux ordres seraient indiscernables — rien n'observe la Chain pendant une résolution — et ils
     * cesseront de l'être avec le premier trigger qui écoute « quand un sort résout ».
     *
     * **Le propriétaire, pas le contrôleur** (359.3.d : « *the Trash of the **owning** player* »).
     * La distinction est vide tant que rien ne change de contrôleur (189), et l'écrire juste coûte
     * un appel.
     *
     * <a id="capacite"></a>
     * ## Une capacité résout **sans qu'aucune carte ne bouge**
     *
     * La 383.3 pose une Triggered Ability sur la Chain « *like an Activated Ability* », et la 401
     * en fait un item de plein droit : sa **source** reste où elle est (`ChainItem` `#zone`). Rien
     * ne part au Trash, rien n'entre sur le plateau — seuls ses effets s'exécutent (340.1). D'où le
     * `null` rendu, qui n'est pas un échec mais l'absence de carte déplacée.
     *
     * @param CompiledEffect|null $effect ce que l'item exécute, résolu par le corpus hors de cette
     *                                    couche ; `null` quand il n'a rien à exécuter
     * @param array<int, string|list<string>> $targets 355.15 — les cibles figées à l'étape 2,
     *                                    telles que `ChainItem::$choices` les porte — une par rang,
     *                                    ou de zéro à N sur une clause « *up to* » (355.13). Elles arrivent d'à côté
     *                                    plutôt que d'être relues ici pour la raison de
     *                                    `TargetRequirement` `#pourquoi-pas-l-instance` : le format
     *                                    des clefs de choix appartient au Process of Play, pas à
     *                                    l'exécution
     *
     * @param int $fromStep le rang où (re)prendre l'exécution — `0` pour une résolution qui
     *                      commence, le rang **suivant** une question répondue pour une reprise
     *                      (`#suspendue`)
     *
     * @return CardInstance|null la carte telle qu'elle est arrivée au Trash, `null` quand l'item
     *                           était une capacité et qu'aucune carte n'a changé de zone — **et
     *                           `null` aussi quand la résolution s'est suspendue** (`#suspendue`),
     *                           ce que l'appelant distingue en lisant
     *                           `Boardgame::suspendedResolution()`
     */
    public function resolveTopItem(
        Boardgame $game,
        ?CompiledEffect $effect,
        array $targets = [],
        int $fromStep = 0,
    ): ?CardInstance {
        // `Boardgame` `#litem-qui-resout` (task-207) — une branche réflexe Pending peut être en tête.
        $item = ($fromStep > 0 ? $game->resolvingChainItem() : $game->topChainItem())
            ?? throw new \LogicException('Rule 340.1: there is no Chain Item to resolve.');

        if ($effect !== null) {
            if ($this->executeFrom($game, $item, $effect, $targets, $fromStep)) {
                // 321 — « *A cleanup cannot occur during a Resolution* », et une résolution
                // suspendue en est une : rien ne devient Outstanding ici, la Chain garde son item,
                // et le tour reste gelé (336). Le seul changement d'état est l'attente elle-même.
                return null;
            }

            $this->cleanup->becomesOutstanding($game, CleanupTrigger::BoardChanged);
        }

        // La résolution est allée jusqu'au bout : plus rien n'attend. Effacé ici plutôt que dans la
        // seule branche de reprise, pour que la propriété « une suspension ne survit jamais à
        // l'item qui l'a posée » soit vraie par construction.
        //
        // **Sur une PILE, « celle de cet item » est ce qui compte** (schéma 1.49) : une frame
        // PARQUÉE en tête appartient à la résolution qui a JOUÉ ce sort (420.3), pas à lui, donc
        // la dépiler ferait perdre celle-là ({@see Boardgame::clearFinishedResolution()}
        // `#la-frame-de-litem-qui-finit`).
        $game->clearFinishedResolution();

        // `ChainProcess` `#la-branche-au-dessus` — l'item qui a RÉSOLU sort, par son identité.
        $this->chain->resolve($game, $item);
        $this->cleanup->becomesOutstanding($game, CleanupTrigger::ItemRemoved);

        // 420.4.a — **le cri d'un SORT part ici**, parce que « *the act of playing the card* » est
        // « *completed by the resolution of the card* » (`#419-4-a`). Il part AVANT la sortie de
        // Chain, comme il partait avant à la pose : ce qui change est le moment, jamais l'ordre
        // relatif à ce que l'item fait.
        if ($item->kind === ChainItemKind::Spell) {
            // task-98 — 356.7 / 445.1 : l'Energy que CE play a retirée du pool, notée à l'étape 4
            // et relue ici. Un sort résout après avoir été payé, donc la clef est toujours posée —
            // à la différence du cri d'un permanent, qui part à la pose (`#419-4-a`).
            $energy = $item->energyPaid();
            $game->emit(new EmittedEvent(
                GameEvent::CardPlayed,
                // 420.4.a / 191.3 (task-162) — celui qui l'a JOUÉ, même si un autre la contrôle
                // désormais (`ChainItem` `#le-controleur-change`).
                $item->playedByIndex(),
                $item->instanceId,
                // 356.4.f.1 — la charge utile de l'ITEM, plus l'Energy payée : le fait du coût
                // additionnel a été posé à la POSE (`#le-fait-du-cout-declare`) et voyage avec le
                // reste jusqu'à la déclenchée qui le lit.
                // 832.1.d.1 (task-224) — et le fait `shown_off`, dérivé des clefs de l'étape 2 (`ChainItem` `#lobjet-montre`).
                facts: $energy === null
                    ? $item->playFacts()
                    : $item->playFacts()->with(EventFact::EnergySpent, $energy),
                // 420.1.a / 811 — la même origine qu'à la pose d'un permanent, lue sur l'item qui
                // résout et qui n'aura plus de Chain au moment du drain (`#lorigine-ne-se-stocke-pas`).
                playedFrom: $item->origin,
            ));
        }

        // 377.2.a (task-171) — « *use an activated ability* » se remplit à la RÉSOLUTION
        // (`GameEvent::AbilityActivated` `#une-activee-a-resolu`) ; un `[Add]` ne passe pas par ici
        // (430.2, `#pas-un-add`).
        if ($item->isAnActivation() && $item->instanceId !== null) {
            $this->emitActivatedAbility($game, $item);
        }

        // 383.3 / 401 — voir `#capacite` : la source ne quitte pas sa zone.
        $card = $item->kind === ChainItemKind::Ability ? null : $this->leavesChain($game, $item);

        // 340.2 — la Chain est vide, on repart en Open State.
        $this->cleanup->becomesOutstanding($game, CleanupTrigger::StateChanged);

        return $card;
    }

    /**
     * 377.2.a — le cri d'une capacité activée qui a résolu, la source en `sourceInstanceId` et le fait
     * `of_gear` quand elle est un gear (`EventFact::OfGear`). Une source qui a quitté le Board reste
     * nommée (377.3.a.1 : l'item ne dépend plus d'elle) et n'est un gear que si on la retrouve. La
     * charge utile de l'ITEM voyage avec — le coût de base posé à l'activation (206.1, task-205).
     */
    private function emitActivatedAbility(Boardgame $game, ChainItem $item): void
    {
        $source = $game->findCard((string) $item->instanceId);
        $facts = $source !== null && in_array('gear', $this->playDestinations->cardTypesOf($source), true)
            ? $item->facts->with(EventFact::OfGear, true)
            : $item->facts;

        $game->emit(new EmittedEvent(GameEvent::AbilityActivated, $item->controllerIndex, $item->instanceId, facts: $facts));
    }

    /**
     * Déroule les instructions à partir de `$fromStep`, et dit si l'une d'elles a **arrêté** la
     * résolution pour demander (`#suspendue`).
     *
     * <a id="quatre-vingt-deux-quatre"></a>
     * ## La 423.4 s'applique ICI, et une seule fois
     *
     * « *a player must Discard as many cards as possible from their hand. If instructed to discard
     * more cards than they have in their hand, further discard instructions are negated.* »
     *
     * Le nombre de désignations dues est donc **borné par la main au moment où la question se
     * pose** — et une instruction que la main ne peut pas honorer du tout n'arrête rien : la boucle
     * passe au rang suivant, ce que la règle appelle « ignorée ». C'est aussi ce qui rend vraie
     * l'invariant dont dépendent les deux couches au-dessus : **une attente `choice` a toujours au
     * moins une candidate** (`RiftboundDiscardChoice` `#main-vide`, `ChoiceView`).
     *
     * Le bornage est exact et ne peut pas vieillir : la 340.1 interdit que quoi que ce soit d'autre
     * se produise pendant la résolution, et chaque réponse retire exactement une carte de cette
     * main-là. Recompter à chaque réponse dirait donc la même chose, pour un second lecteur de la
     * même règle.
     *
     * **Une boucle et pas une récursion**, parce qu'un texte peut porter deux instructions de
     * défausse (359.3.d, « Discard 1, then discard 1 ») et que la seconde doit être atteinte par le
     * même chemin que la première.
     *
     * @param array<int, string|list<string>> $targets
     *
     * @return bool `true` quand la résolution est suspendue et que le plateau le porte
     */
    private function executeFrom(
        Boardgame $game,
        ChainItem $item,
        CompiledEffect $effect,
        array $targets,
        int $fromStep,
    ): bool {
        // 355.13 — les quatre helpers ci-dessous reprennent UN pas et lisent un « *it* » : ils
        // veulent donc UNE cible par rang, là où `execute()` reçoit les désignations entières
        // ({@see \App\Plugin\Riftbound\Game\Effect\EffectExecutor} `#un-rang-n-objets`). La
        // réduction est faite ici, une fois, plutôt que dans chacun d'eux.
        $single = [];
        foreach ($targets as $rank => $chosen) {
            $first = is_string($chosen) ? $chosen : ($chosen[0] ?? null);

            if ($first !== null) {
                $single[$rank] = $first;
            }
        }

        $step = $fromStep;

        while (true) {
            // `$item->instanceId` est la SOURCE : la carte du Chain Item, ou celle dont la
            // capacité résout (383.3, la source ne bouge pas). Seuls les effets qui survivent à
            // leur exécution la regardent (`ActiveEffect` `#source`).
            $suspendedAt = $this->effects->execute(
                $game,
                $item->controllerIndex,
                $effect,
                $targets,
                $step,
                $item->instanceId,
                // task-98 — la charge utile du fait qui a fait partir cette capacité (383),
                // vide sur tout item qu'un joueur a joué lui-même ({@see ChainItem} `#les-faits`) ;
                // 832.1.d.1 (task-224) — plus ce que l'étape 2 a montré (`ChainItem` `#lobjet-montre`).
                $item->playFacts(),
                // schéma 1.52 — et son IDENTITÉ : qui a accompli l'action (412.1) et à quoi elle
                // est arrivée (383.4.a). Vide pour la même population que `facts`
                // ({@see ChainItem} `#lidentite-du-fait`).
                $item->identity,
            );

            if ($suspendedAt === null) {
                return false;
            }

            // 370.1.c (task-189) — la boucle s'est arrêtée AVANT un pas qui révèle le dessus d'un deck,
            // parce qu'un Replacement fait regarder d'abord (`#regarder-avant-de-reveler`). Un deck vide
            // ne pose aucune question : le même rang repart, et il révèle ce qu'il y a.
            if ($effect->steps[$suspendedAt]->revealsTheTopOfADeck()
                && $this->revealFromDeck->lookFirst($game, $item->controllerIndex, $suspendedAt) !== null
            ) {
                $revealing = $effect->steps[$suspendedAt];

                if ($this->opensALook($game, $item, $item->controllerIndex, $revealing, $suspendedAt)) {
                    return true;
                }

                $step = $suspendedAt;

                continue;
            }

            // <a id="le-sous-ensemble"></a>
            // **355.11.b (task-175) — le groupe ne tient plus sa restriction** : `execute()` s'est
            // arrêté AVANT le pas (`EffectExecutor` `#la-somme-relue`). Le rang est défait, ses cibles
            // d'origine gardées (`ChainItem::subsetKey()`), et le contrôleur en rechoisit un
            // sous-ensemble par la question de cible (`SuspensionStage` `#le-sous-ensemble`). Une
            // réponse unique ne se pose pas : le sous-ensemble est alors pris d'office et le MÊME rang
            // repart, sans arrêt.
            // 355.11 (task-225) — un groupe borné par son LIEU peut aussi s'arrêter pour une autre raison (une
            // répartition, 355.14.e : `Alpha Strike`) : c'est le groupe défait qui fait l'arrêt, pas sa seule forme.
            $grouped = $effect->steps[$suspendedAt]->requirement;
            $boundRank = $effect->steps[$suspendedAt]->boundToStep ?? $suspendedAt;
            if ($grouped?->constrainsTheGroup() === true
                && !$this->effects->groupStillHolds($game, $grouped, (array) ($targets[$boundRank] ?? []))
            ) {
                if ($this->openSubset($game, $item, $suspendedAt)) {
                    return true;
                }

                $targets[$suspendedAt] = self::designationsAt($item, $suspendedAt);
                unset($single[$suspendedAt]);

                if ($targets[$suspendedAt] !== []) {
                    $single[$suspendedAt] = $targets[$suspendedAt][0];
                }

                $step = $suspendedAt;

                continue;
            }

            // <a id="le-cout-en-resolution"></a>
            // **383.3.a.3 — le QUATRIÈME arrêt, lu en premier parce qu'il ne compte AUCUNE carte.**
            // Ce qu'on demande est un oui/non sur un coût (`SuspensionStage` `#resolution-cost`),
            // donc `remaining` y vaut 1 — une décision, prise une fois — et la borne `min(amount,
            // zone)` des deux arrêts de zone privée n'aurait rien à lire.
            //
            // **Il s'ouvre TOUJOURS, même quand le coût est payable**, exactement comme celui de la
            // 383.3.a (`#toujours-ouvert`) : la décision EST la question, et payer d'office
            // déciderait *oui* à la place du contrôleur. Il s'ouvre même quand le coût n'est PAS
            // payable — décliner reste une réponse, et le contrôleur n'a rien d'autre à faire d'un
            // pool vide en pleine résolution (⚖️ n°3 : il tape par la 445.2.c).
            // <a id="une-question-par-membre"></a>
            // **383.3.a.3 (task-151) — « *For each friendly unit, you may …* »** : la question du
            // PREMIER membre qui n'a pas répondu, au même `stage` qu'une porte de coût
            // ({@see ForEachInstruction} `#n-questions-a-un-rang`). Plus aucun membre : le rang est
            // fait, et la boucle repart au suivant sans qu'aucun arrêt n'ait existé.
            if ($effect->steps[$suspendedAt]->effect instanceof ForEachInstruction) {
                if ($this->nextForEachMember($game, $item, $effect, $suspendedAt) === null) {
                    $step = $suspendedAt + 1;

                    continue;
                }

                $game->suspendResolution(new SuspendedResolution(
                    $item->waitingKey(),
                    $item->controllerIndex,
                    $suspendedAt,
                    1,
                    SuspensionStage::ResolutionCost,
                ));

                return true;
            }

            // 383.3.a.3 / 412.1 (task-171) — la question du PREMIER siège qui n'a pas répondu, au
            // siège qui décide ({@see EachSeatMayInstruction} `#un-oui-par-siege`). Tous ont
            // répondu : le rang est fait, la boucle repart au suivant.
            if ($effect->steps[$suspendedAt]->effect instanceof EachSeatMayInstruction) {
                $seat = EachSeatMayInstruction::nextSeat($game, $item, $suspendedAt);

                if ($seat === null) {
                    $step = $suspendedAt + 1;

                    continue;
                }

                $game->suspendResolution(new SuspendedResolution(
                    $item->waitingKey(),
                    $seat,
                    $suspendedAt,
                    1,
                    SuspensionStage::ResolutionCost,
                ));

                return true;
            }

            if ($effect->steps[$suspendedAt]->effect instanceof CostGatedInstruction
                // 383.3.a.3 — le « *you may* » NU s'arrête au MÊME `stage` et pose la MÊME
                // question (`RiftboundResolutionCost` `#une-question-deux-formes`) ; ce qui change
                // est qu'aucun coût n'est servi.
                || $effect->steps[$suspendedAt]->isOptional()
            ) {
                $gate = $effect->steps[$suspendedAt]->effect;

                if ($gate instanceof CostGatedInstruction && $gate->punitive) {
                    // <a id="la-question-a-lautre-siege"></a>
                    // **« *unless ITS CONTROLLER …* »** (task-145, ⚖️ n°2) : la question va au
                    // contrôleur de l'objet que le rang payeur a désigné (189), lu MAINTENANT. Un
                    // objet parti ne demande rien — ce qui aurait été subi porte sur lui, et la
                    // 359.3.e.6 l'ignore ({@see CostGatedInstruction} `#un-unless-est-une-porte-inversee`).
                    $payer = $this->effects->controllerOfTargetAt($game, $gate->payerStep, $single);

                    if ($payer === null) {
                        $step = $suspendedAt + 1;

                        continue;
                    }

                    $game->suspendResolution(new SuspendedResolution(
                        $item->waitingKey(),
                        $payer,
                        $suspendedAt,
                        1,
                        SuspensionStage::ResolutionCost,
                    ));

                    return true;
                }

                $game->suspendResolution(new SuspendedResolution(
                    $item->waitingKey(),
                    // 412.1 — « *When a player plays a unit here, **THEY** may pay [1] …* » : la
                    // question va au siège qui a produit le FAIT et non au contrôleur du
                    // Battlefield (190.2), et le paiement vient donc de SON pool. C'est
                    // `actingSeat()` mot pour mot, la lecture que `#choisir-un-joueur` fait déjà
                    // d'une défausse posée à l'autre siège ({@see EffectStep}
                    // `#le-siege-du-fait-accomplit`).
                    $effect->steps[$suspendedAt]->actingSeat($item->controllerIndex, $single, $item->identity),
                    $suspendedAt,
                    1,
                    SuspensionStage::ResolutionCost,
                ));

                return true;
            }

            // <a id="jouer-nest-pas-une-question"></a>
            // **420.3 — le CINQUIÈME arrêt, et le seul qui ne demande RIEN à personne.** La boucle
            // s'y arrête parce que le geste est un Process of Play entier (354-359) que
            // `EffectExecutor` ne peut pas appeler sans faire de deux collaborateurs un cycle
            // ({@see \App\Plugin\Riftbound\Game\Effect\ExecutableEffect} `#play`), pas parce
            // qu'une question serait due. `limitedPlay()` joue et rend `false` : la boucle repart
            // au rang suivant sans qu'aucun `SuspendedResolution` n'ait existé. Il ne rend `true`
            // que quand la 355.2.a offre PLUSIEURS cases, et c'est alors l'arrêt `Location` de la
            // 451.1 qui se pose — le même, avec un second énumérateur.
            // <a id="le-lot-avant-le-play"></a>
            // **425 / 437.1 — le SEPTIÈME arrêt, lu AVANT le `play` dont il décide la carte**
            // (task-136). Un pas qui désigne dans un lot est un `play` ou un `place_in_zone` ;
            // laisser `isLimitedPlay()` répondre d'abord ferait jouer une carte que personne n'a
            // désignée, ce que la 355.9.a interdit (`#le-lot-est-une-question`).
            // <a id="ouvrir-le-split"></a>
            // 355.14.e — le DIXIÈME arrêt ({@see SuspensionStage::Split}) : la répartition se décide
            // ici, en résolution, entre les cibles figées à la finalisation (355.14.b).
            if ($effect->steps[$suspendedAt]->splitsItsAmount) {
                if ($this->openSplit($game, $item, $effect->steps[$suspendedAt], $suspendedAt, $targets[$suspendedAt] ?? [], $targets)) {
                    return true;
                }

                $step = $suspendedAt + 1;

                continue;
            }

            // 412.1 / 355.10.e — « *Each player kills one of their units* » : le ONZIÈME arrêt,
            // posé à chaque siège tour à tour (`#chaque-siege-designe`).
            if ($effect->steps[$suspendedAt]->asksEachSeat()) {
                if ($this->openEachSeatDesignation($game, $item, $effect->steps[$suspendedAt], $suspendedAt, false)) {
                    return true;
                }

                $step = $suspendedAt + 1;

                continue;
            }

            // 762 / 763 (task-204) — le contrôleur NOMME une valeur (`#nommer`).
            if ($effect->steps[$suspendedAt]->effect instanceof NameInstruction) {
                if ($this->openNaming($game, $item, $effect->steps[$suspendedAt], $suspendedAt, $single)) {
                    return true;
                }

                $step = $suspendedAt + 1;

                continue;
            }

            // 751 (task-162) — les cibles d'un item finalisé se refont (`#nouveaux-choix`).
            if ($effect->steps[$suspendedAt]->effect instanceof NewChoicesInstruction) {
                if ($this->openNewChoices($game, $item, $effect->steps[$suspendedAt]->effect, $suspendedAt, $single)) {
                    return true;
                }

                $step = $suspendedAt + 1;

                continue;
            }

            // 432.1.c — « *reveal UNTIL you reveal a unit. Play it* » : le lot n'est pas une
            // question, sa prise est déterminée (`#reveler-jusqua`).
            if ($effect->steps[$suspendedAt]->fromPool?->revealsUntil() === true) {
                if ($this->revealUntil($game, $item, $effect, $suspendedAt, $single)) {
                    return true;
                }

                $step = $suspendedAt + 1;

                continue;
            }

            if ($effect->steps[$suspendedAt]->selectsFromPool()) {
                if ($this->openPoolSelection($game, $item, $effect->steps[$suspendedAt], $suspendedAt)) {
                    return true;
                }

                $step = $suspendedAt + 1;

                continue;
            }

            if ($effect->steps[$suspendedAt]->isLimitedPlay()) {
                if ($this->limitedPlay($game, $item, $effect, $suspendedAt, $single)) {
                    return true;
                }

                $step = $suspendedAt + 1;

                continue;
            }

            // 451.1 — le TROISIÈME arrêt, et le seul qui ne compte AUCUNE carte : ce qu'on
            // demande est une **case** du Board (448.1), donc `remaining` y vaut 1 — une
            // destination, une fois. Il est lu en premier parce que sa borne n'est pas celle des
            // deux autres : `min(amount, zone)` n'aurait aucun sens pour une Location, un `move`
            // ne portant pas d'`amount` (`SuspensionStage` `#location`).
            // <a id="une-case-pour-un-token"></a>
            // 440.2.b.1 — le MÊME arrêt pour un SIXIÈME geste, et il se lit **avant** le Move parce
            // qu'il ne pose pas la question dans les mêmes conditions : la 355.10.d.2 a ici un
            // occupant (un contrôleur sans Battlefield n'a que la Base), donc `createTokenLocation()`
            // crée et rend `false` — la boucle repart au rang suivant sans qu'aucun
            // `SuspendedResolution` n'ait existé. C'est la forme de `limitedPlay()` mot pour mot.
            if ($effect->steps[$suspendedAt]->effect === ExecutableEffect::CreateObject
                && $effect->steps[$suspendedAt]->choosesLocation
            ) {
                if ($this->createTokenLocation($game, $item, $effect, $suspendedAt, $single)) {
                    return true;
                }

                $step = $suspendedAt + 1;

                continue;
            }

            if ($effect->steps[$suspendedAt]->choosesLocation) {
                if (!$this->openChosenLocation($game, $item, $effect, $suspendedAt, $single)) {
                    $step = $suspendedAt + 1;

                    continue;
                }

                return true;
            }

            // 417.6 (task-156) — « *recycle 3 from your trash* » : l'exécuteur ne s'arrête ici que
            // quand le Trash en porte PLUS que le nombre (417.4), donc tout le nombre est dû.
            if ($effect->steps[$suspendedAt]->recyclesFromTrash) {
                $game->suspendResolution(new SuspendedResolution(
                    $item->sourceInstanceId(),
                    $item->controllerIndex,
                    $suspendedAt,
                    (int) $effect->steps[$suspendedAt]->amount,
                    SuspensionStage::TrashChoice,
                ));

                return true;
            }

            // 437.1 — le SECOND arrêt de zone privée, et il ne se borne pas sur la même zone :
            // la 437.4 dit « *as many as possible* » du **Main Deck** là où la 423.4 le dit de la
            // main, et la 437.4.a interdit que regarder provoque un Burn Out. Le `stage` posé est
            // ce qui décidera *quel énumérateur* répond (`SuspensionStage` `#predict`).
            $predicts = $effect->steps[$suspendedAt]->effect->looksAtTheTopOfTheDeck();
            // 412.1 / 423.1.a — « *Choose a player. **They** discard 1* » : la question est posée
            // au siège DÉSIGNÉ et non au contrôleur, parce que la règle lui donne le choix des
            // cartes (« *may use Private Information to do so* »). C'est la première question de
            // ce moteur adressée à l'autre siège en pleine résolution ; tout le reste — le bornage
            // de la 423.4, l'énumérateur, l'attente — suit ce siège-là sans une ligne de plus.
            $actingSeat = $effect->steps[$suspendedAt]->actingSeat($item->controllerIndex, $single);
            $player = $game->player($actingSeat);

            // 423.5 — « *Discard X* » : le nombre vient de l'instruction, jamais de ce moteur.
            // 423.4 — et il est borné par ce que la main peut honorer (`#quatre-vingt-deux-quatre`).
            // 437.1 / 359.3.f.4 (task-224) — un nombre DÉRIVÉ se lit à l'arrêt (`EffectExecutor` `#le-nombre-dun-arret`) :
            // « *[Predict] equal to its Power cost* » ; 0 ne s'ouvre pas (437.1.a « *any number* », ⚖️ n°5).
            $due = min(
                (int) $this->effects->amountAtTheStop(
                    $game,
                    $item->controllerIndex,
                    $effect->steps[$suspendedAt],
                    $item->instanceId,
                    $item->playFacts(),
                ),
                $predicts ? $player->mainDeck->count() : $player->hand->count(),
            );

            if ($due <= 0) {
                $step = $suspendedAt + 1;

                continue;
            }

            $game->suspendResolution(new SuspendedResolution(
                $item->sourceInstanceId(),
                $actingSeat,
                $suspendedAt,
                $due,
                $predicts ? SuspensionStage::Predict : SuspensionStage::Resolution,
            ));

            return true;
        }
    }

    /**
     * **204.3.a / 445.1 — « *Pay any amount of [A]* » : X est payé, puis ce qu'il achète s'exécute
     * avec X pour montant** (`Bullet Time`, task-158 — {@see CostGatedInstruction} `#un-montant-choisi`).
     *
     * @param array<int, string> $targets
     *
     * @throws TurnRuleViolationException
     */
    public function payChosenAmount(Boardgame $game, int $seatIndex, CompiledEffect $effect, array $targets, int $amount): void
    {
        [$item, $suspended] = $this->assertResolutionCostIsOpen($game, $seatIndex);
        $gate = ($effect->steps[$suspended->stepIndex] ?? null)?->effect;

        if (!$gate instanceof CostGatedInstruction || !$gate->chosenAmount || $amount < 1) {
            throw new TurnRuleViolationException(
                'Rule 204.3.a: this instruction does not ask for an amount.',
                '204.3.a',
                RefusalCode::ActionNotOffered,
            );
        }

        $cost = new CardCost(0, 0, anyPower: $amount);
        $player = $game->player($seatIndex);
        $for = Payable::other($game->showdown() !== null);

        if (!$cost->coveredBy($player->spendableEnergy($for), $player->spendablePower($for))) {
            throw new TurnRuleViolationException(
                'Rule 445.1: the Rune Pool does not hold this amount.',
                '445.1',
                RefusalCode::CostNotPayable,
            );
        }

        $this->pay($game, $seatIndex, $cost, $for);
        $this->effects->performWithAmount(
            $game,
            $seatIndex,
            $effect,
            $suspended->stepIndex,
            $targets,
            $item->instanceId,
            $amount,
            $item->identity,
        );
        $game->answerSuspendedResolution();
    }

    /**
     * <a id="rescost-oui"></a>
     * **383.3.a.3 — le contrôleur ACCEPTE, donc le « *you may* » s'exécute** (task-81, task-83).
     *
     * **Deux formes, un geste** : sans coût, le pas MARQUÉ s'exécute (383.3.a.3 nue) ; avec un
     * coût, il est payé puis son `then` s'exécute. `cost` à `null` dit « rien à payer » et jamais
     * « un coût de zéro » ({@see \App\Plugin\Riftbound\Service\GameSetup\RiftboundResolutionCost}
     * `#deux-formes`).
     *
     * Le paiement est celui de la 383.3.a **mot pour mot** — les trois colonnes de la 356.7,
     * vérifiées toutes avant qu'une seule soit payée (`#les-trois-colonnes`) — et ce qui change est
     * ce qui suit : la résolution **reprend à SON PROPRE rang** avec le rang payé, pour que le
     * `then` du pas s'exécute (`EffectExecutor` `#un-cout-paye-nest-pas-un-rang-de-plus`).
     *
     * **La question est marquée RÉPONDUE et la reprise se fait ailleurs**, exactement comme pour la
     * 451.1 : répondre est un geste de joueur, reprendre est un pas du moteur. Les enchaîner ferait
     * qu'un seul `POST /action` traverse ce que la 340.1 découpe.
     *
     * @param array<int, string> $targets 355.15 — les cibles figées, telles que la boucle les lit
     *
     * @throws TurnRuleViolationException 383.3.a.3 — rien n'attend, pas ce siège, ou le coût n'est
     *                                    pas payable dans l'une de ses trois colonnes
     */
    public function acceptResolutionCost(
        Boardgame $game,
        int $seatIndex,
        CompiledEffect $effect,
        array $targets,
        ?ActivationCosts $cost,
    ): void {
        [$item, $suspended] = $this->assertResolutionCostIsOpen($game, $seatIndex);

        // <a id="lusage-a-lacceptation"></a>
        // 383.3.e.2.a (task-232) — « *Once each turn, when …, you MAY …* » : la capacité est ACCOMPLIE quand son
        // contrôleur accepte, donc son usage du tour s'inscrit ici, au registre que l'oreille compte
        // (`TriggerListener` `#a-lacceptation`) ; décliner n'inscrit rien (383.3.e.2.b), et un second fait du même tour
        // repose la question.
        if ($effect->usesTheTurnOnAcceptance && $item->instanceId !== null && $item->sourceAbilityIndex !== null) {
            $game->turnLedger()->recordAbilityUse($item->instanceId, $item->sourceAbilityIndex);
        }

        $gate = ($effect->steps[$suspended->stepIndex] ?? null)?->effect;

        // `#une-question-par-membre` — accepter dépense le buff DU membre demandé et exécute ce
        // qu'il débloque ; la réponse est figée (355.15) et la reprise revient à ce rang.
        if ($gate instanceof ForEachInstruction) {
            $member = $this->nextForEachMember($game, $item, $effect, $suspended->stepIndex)
                ?? throw new \LogicException('Rule 383.3.a.3: a "for each" is open with no member to ask.');
            $item->choose(ForEachInstruction::choiceKey($suspended->stepIndex, $member->instanceId), 'accepted');
            $this->effects->performForEach(
                $game,
                $item->controllerIndex,
                $effect,
                $suspended->stepIndex,
                $member,
                $targets,
                $item->instanceId,
                $item->identity,
            );
            $game->answerSuspendedResolution();

            return;
        }

        // `EachSeatMayInstruction` `#un-oui-par-siege` (task-171) — le « oui » du siège demandé.
        if ($gate instanceof EachSeatMayInstruction) {
            $item->choose(EachSeatMayInstruction::choiceKey($suspended->stepIndex, $seatIndex), 'accepted');
            $this->effects->performEachSeatMay(
                $game,
                $seatIndex,
                $item->controllerIndex,
                $effect,
                $suspended->stepIndex,
                $targets,
                $item->instanceId,
                $item->identity,
            );
            $game->answerSuspendedResolution();

            return;
        }

        if ($gate instanceof CostGatedInstruction && $gate->punitive) {
            $this->payTheUnlessPrice($game, $seatIndex, $item, $effect, $suspended->stepIndex, $targets, $gate);
            $game->answerSuspendedResolution();

            return;
        }

        // 383.3.a.3 — le « *you may* » NU : rien à payer, donc le pas MARQUÉ s'exécute tel quel
        // ({@see \App\Plugin\Riftbound\Game\Effect\EffectExecutor::performOptionalStep()}). Un coût
        // absent n'est pas un coût nul : il n'y a aucune colonne de la 356.7 à vérifier.
        if ($cost === null) {
            // 420.3 — un « *you may play …* » accepté n'est pas exécuté par la boucle : le geste
            // est un Process of Play entier, et il peut poser une SECONDE question au même rang
            // ({@see LimitedPlay} `#deux-questions-un-rang`). `limitedPlay()` répond `true` quand
            // c'est le cas, et le plateau porte alors l'arrêt `Location` **à la place** de
            // celui-ci — donc rien n'est marqué répondu, sans quoi la reprise sauterait la case.
            // <a id="accepter-ouvre-le-lot"></a>
            // **425 — accepter un « *you may reveal the top N* » MONTRE le lot et pose la question
            // suivante** (task-136), la QUATRIÈME fois qu'un rang porte deux arrêts à la suite.
            // Lue avant le `play` pour la raison de `#le-lot-avant-le-play` : la carte n'est pas
            // encore désignée.
            if (($effect->steps[$suspended->stepIndex] ?? null)?->selectsFromPool() === true) {
                if (!$this->openPoolSelection(
                    $game,
                    $item,
                    $effect->steps[$suspended->stepIndex],
                    $suspended->stepIndex,
                    true,
                )) {
                    $game->answerSuspendedResolution();
                }

                return;
            }

            if (($effect->steps[$suspended->stepIndex] ?? null)?->isLimitedPlay() === true) {
                // 355.12 (task-166) — « *recycle a unit TO play a Mech* » : la porte DÉSIGNE, donc son
                // coût se paie sur l'objet du rang AVANT le Process of Play, et un objet parti fait
                // tomber le « *If you do* » (`EffectExecutor` `#payer-la-designation`).
                if (!$this->effects->payTheDesignation($game, $seatIndex, $effect, $suspended->stepIndex, $targets, $item->instanceId, $item->identity)
                    || !$this->limitedPlay($game, $item, $effect, $suspended->stepIndex, $targets)
                ) {
                    $game->answerSuspendedResolution();
                }

                return;
            }

            // <a id="accepter-ouvre-la-436"></a>
            // **425.4.a — accepter un « *you may reveal one from among them* » POSE la question
            // suivante**, et c'est la seconde fois qu'un rang porte deux arrêts à la suite (la
            // première est le `play` juste au-dessus, {@see LimitedPlay} `#deux-questions-un-rang`).
            // Ce qui a été décidé est *oui* ; ce qui reste est **laquelle** (437.1), et l'arrêt qui
            // la pose est celui de la prédiction — les candidates sont les cartes du dessus du Main
            // Deck, servies au seul siège attendu (108.2.a).
            //
            // **Rien n'est marqué répondu** : l'arrêt `Predict` REMPLACE celui-ci au même rang, et
            // c'est la réponse à *cette* question-là qui rendra la main à la reprise. Marquer ici
            // ferait sauter le pas au rang suivant sans qu'aucune carte n'ait été prise.
            if (($effect->steps[$suspended->stepIndex] ?? null)?->revealsFromAmongTheTop() === true) {
                // 370.1.c / 425.1.a.2 (task-189) — la carte révélée « *from among them* » l'est DEPUIS le
                // Main Deck, donc un regard précède l'instruction : il s'ouvre ici, à la place de cette
                // question, et la désignation suit une fois les regards faits (`#apres-le-regard`).
                $among = $effect->steps[$suspended->stepIndex];

                if ($this->opensALook($game, $item, $seatIndex, $among, $suspended->stepIndex, true)) {
                    return;
                }

                $game->clearSuspendedResolution();
                $game->suspendResolution(new SuspendedResolution(
                    $item->sourceInstanceId(),
                    $seatIndex,
                    $suspended->stepIndex,
                    1,
                    SuspensionStage::Predict,
                ));

                return;
            }

            // <a id="accepter-ouvre-la-449"></a>
            // **451.1 — accepter un « *you may move …* » POSE la question suivante**, et c'est la
            // TROISIÈME fois qu'un rang porte deux arrêts à la suite (task-125, ⚖️ n°1) : après le
            // `play` de la 88 ({@see LimitedPlay} `#deux-questions-un-rang`) et le regard de la
            // 425.4.a juste au-dessus. Ce qui a été décidé est *oui* ; ce qui reste est **où**, et
            // l'arrêt qui le demande est celui de la 451.1 — les cases que la 448.1 laisse viser
            // depuis l'origine courante, publiques comme tout le Board (107.1.d).
            //
            // **Rien n'est marqué répondu quand la question s'ouvre** : l'arrêt `Location` REMPLACE
            // celui-ci au même rang, et c'est la réponse à *cette* question-là qui rendra la main à
            // la reprise. `openChosenLocation()` rend `false` quand il n'y a aucune case — l'objet
            // a quitté le Board (359.3.e.5), ou il n'est sur aucune Location —, et l'instruction est
            // alors ignorée (359.3.e.6), exactement comme un `play` sans case.
            if (($effect->steps[$suspended->stepIndex] ?? null)?->choosesLocation === true) {
                if (!$this->openChosenLocation($game, $item, $effect, $suspended->stepIndex, $targets, true)) {
                    $game->answerSuspendedResolution();
                }

                return;
            }

            // <a id="accepter-un-cout-qui-designe"></a>
            // **355.12 — un coût qui DÉSIGNE ne sert aucun `cost`, et pourtant il en est un**
            // (task-117). L'objet a été choisi à l'étape 2, donc le Rune Pool n'a rien à couvrir ;
            // ce qu'accepter fait est de tuer la cible (429) **puis** d'exécuter le `then`, ce que
            // `payCostGate()` fait déjà — le pas n'est pas un « you may » NU, il a un `then`.
            if (($effect->steps[$suspended->stepIndex] ?? null)?->effect instanceof CostGatedInstruction) {
                $this->effects->payCostGate(
                    $game,
                    $seatIndex,
                    $effect,
                    $suspended->stepIndex,
                    $targets,
                    $item->instanceId,
                    $item->identity,
                    $item->effectAddress($game),
                    $item->playFacts(),
                );
                $game->answerSuspendedResolution();

                return;
            }

            $this->effects->performOptionalStep(
                $game,
                $seatIndex,
                $effect,
                $suspended->stepIndex,
                $targets,
                $item->instanceId,
                $item->identity,
                $item->facts,
            );
            $game->answerSuspendedResolution();

            return;
        }

        $player = $game->player($seatIndex);

        // 377.2.b — une poche fléchée n'admet ni un coût de base (383.3.b) ni un « you may » en
        // résolution (383.3.a.3) : ce n'est ni jouer ni activer. Une borne de MOMENT peut les
        // admettre, d'où le `Payable::other()` plutôt qu'un `null`.
        $for = Payable::other($game->showdown() !== null);

        // `CardCost` `#un-seul-lecteur` — la MÊME arithmétique que celle de l'offre
        // (`RiftboundOptionalBaseCost::poolCovers()`), et depuis la task-126 elle compte le `[A]`
        // d'un coût composite (135.2.e.5) que la lecture du seul domaine laissait passer.
        if (!$cost->resources->coveredBy($player->spendableEnergy($for), $player->spendablePower($for))) {
            // L'offre ne porte `rescost:accept:` que si le coût est payable, donc y arriver quand même
            // est un contournement de la liste — le refus est posé par la RÈGLE, comme partout.
            throw new TurnRuleViolationException(
                'Rule 445.1: the Rune Pool does not hold this cost.',
                '445.1',
                RefusalCode::CostNotPayable,
            );
        }

        $this->assertNonStandardCostsPayable($game, $seatIndex, $item, $cost->nonStandard);
        $this->assertXpPayable($game, $seatIndex, $cost->xp);

        $this->pay($game, $seatIndex, $cost->resources, $for);
        $this->payNonStandard($game, $seatIndex, $item, $cost->nonStandard);

        // 730.2 — la dépense, comme dans `complete()` : aucune Task Outstanding, l'XP n'étant pas
        // un Game Object (731).
        if ($cost->xp > 0) {
            $player->spendXp($cost->xp);
        }

        // 420.3 — la même bifurcation que pour le « you may » nu, un coût plus tôt : le `then`
        // d'une porte de coût peut être un `play` (`Flame Chompers`, ogn-006-298 — « *you may pay
        // [Fury] to play me* »), et jouer une carte n'est pas un pas de la boucle. Le coût de la
        // 383.3.a.3 vient d'être payé du pool ; celui de la carte, s'il en reste un, se paie dans
        // le Process of Play — deux paiements, deux règles.
        // 425 — et la même bifurcation pour un lot : « *you may EXHAUST ME to reveal the top 2* »
        // (`Void Burrower`, sfd-187-221) paie d'abord, montre ensuite, et demande enfin laquelle
        // (`#accepter-ouvre-le-lot`). Le pas qui désigne vit dans le `then` de la porte, d'où
        // `poolSelectionStep()` — la forme de `limitedPlayStep()` mot pour mot.
        $pool = ($effect->steps[$suspended->stepIndex] ?? null)?->poolSelectionStep();

        if ($pool !== null) {
            if (!$this->openPoolSelection($game, $item, $pool, $suspended->stepIndex, true)) {
                $game->answerSuspendedResolution();
            }

            return;
        }

        if (($effect->steps[$suspended->stepIndex] ?? null)?->isLimitedPlay() === true) {
            if (!$this->limitedPlay($game, $item, $effect, $suspended->stepIndex, $targets)) {
                $game->answerSuspendedResolution();
            }

            return;
        }

        $this->effects->payCostGate(
            $game,
            $seatIndex,
            $effect,
            $suspended->stepIndex,
            $targets,
            $item->instanceId,
            $item->identity,
            $item->effectAddress($game),
            $item->playFacts(),
        );
        $game->answerSuspendedResolution();
    }

    /**
     * <a id="rescost-non"></a>
     * **383.3.a.3 / 359.3.e.6 — le contrôleur DÉCLINE, donc l'instruction est ignorée.**
     *
     * ```
     * 359.3.e.6. Instructions that can't be followed because of illegal targets … are
     *            considered Ignored.
     * ```
     *
     * <a id="pas-un-retrait"></a>
     * ## Ce n'est PAS la 383.3.a.2, et la nuance est toute la différence entre les deux arrêts
     *
     * Décliner un coût de **base** retire la capacité de la Chain et la déclare « *to have not
     * triggered* » ; décliner ici ne retire **rien** — la carte résout, et ce qui suit le `then`
     * s'exécute. Confondre les deux ferait perdre tout le texte qui vient après un « you may » que
     * le contrôleur refuse, ce qui est exactement ce que la 359.3.e.6 interdit
     * ({@see SuspensionStage} `#pourquoi-pas-optionalcost`).
     *
     * **Rien n'est rendu au joueur** : les runes qu'il aurait tapées pendant l'attente restent
     * tapées, leur produit reste au pool jusqu'à la 316.3. Les rendre serait la reprise de la
     * 445.2.a, qui ne concerne pas ce geste.
     *
     * @param array<int, string> $targets 355.15 — les cibles figées, lues par l'instruction SUBIE
     *                                    d'un « *unless* » (`#refuser-le-prix`)
     *
     * @throws TurnRuleViolationException
     */
    public function declineResolutionCost(
        Boardgame $game,
        int $seatIndex,
        ?CompiledEffect $effect = null,
        array $targets = [],
    ): void {
        [$item, $suspended] = $this->assertResolutionCostIsOpen($game, $seatIndex);
        $gate = ($effect?->steps[$suspended->stepIndex] ?? null)?->effect;

        // `#une-question-par-membre` — décliner fige la réponse de CE membre ; les suivants seront
        // demandés à la reprise.
        if ($gate instanceof ForEachInstruction && $effect !== null) {
            $member = $this->nextForEachMember($game, $item, $effect, $suspended->stepIndex)
                ?? throw new \LogicException('Rule 383.3.a.3: a "for each" is open with no member to ask.');
            $item->choose(ForEachInstruction::choiceKey($suspended->stepIndex, $member->instanceId), 'declined');
        }

        if ($gate instanceof EachSeatMayInstruction) {
            $item->choose(EachSeatMayInstruction::choiceKey($suspended->stepIndex, $seatIndex), 'declined');
        }

        // `CostGatedInstruction` `#sinon` (task-200) — « *Otherwise, counter it* » : décliner exécute la branche.
        if ($gate instanceof CostGatedInstruction && !$gate->punitive && $gate->otherwise !== [] && $effect !== null) {
            $this->effects->performDeclinedGate(
                $game,
                $item->controllerIndex,
                $effect,
                $suspended->stepIndex,
                $targets,
                $item->instanceId,
                $item->identity,
            );
        }

        if ($gate instanceof CostGatedInstruction && $gate->punitive && $effect !== null) {
            // <a id="refuser-le-prix"></a>
            // **« *unless* » décliné : l'instruction est SUBIE** (task-145) — la porte inversée
            // exécute son `then` au nom du CONTRÔLEUR de la résolution, jamais du payeur qui vient
            // de refuser ({@see CostGatedInstruction} `#un-unless-est-une-porte-inversee`).
            $this->effects->performGatedEffect(
                $game,
                $item->controllerIndex,
                $effect,
                $suspended->stepIndex,
                $targets,
                $item->instanceId,
                $item->identity,
            );
        }

        // **Rien d'autre**, et c'est le contrat : la 359.3.e.6 fait ignorer l'instruction, donc le
        // `then` ne s'exécute pas et `resumeResolution()` repart au rang SUIVANT — le même chemin
        // que toute autre réponse de résolution.
        $game->answerSuspendedResolution();
    }

    /**
     * <a id="payer-le-prix"></a>
     * **« *unless its controller pays [2]* » ACCEPTÉ : le payeur paie, et l'instruction est
     * SAUTÉE** (task-145, ⚖️ n°2). Les ressources viennent du pool du PAYEUR (445.1) — le siège qui
     * répond —, les instructions du prix (« *has you draw 2* ») sont faites par le CONTRÔLEUR de la
     * résolution, que la carte nomme « *you* ».
     *
     * @param array<int, string> $targets
     *
     * @throws TurnRuleViolationException
     */
    private function payTheUnlessPrice(
        Boardgame $game,
        int $seatIndex,
        ChainItem $item,
        CompiledEffect $effect,
        int $stepIndex,
        array $targets,
        CostGatedInstruction $gate,
    ): void {
        if ($gate->cost !== null) {
            $player = $game->player($seatIndex);
            $for = Payable::other($game->showdown() !== null);

            if (!$gate->cost->resources->coveredBy($player->spendableEnergy($for), $player->spendablePower($for))) {
                throw new TurnRuleViolationException(
                    'Rule 445.1: the Rune Pool does not hold this cost.',
                    '445.1',
                    RefusalCode::CostNotPayable,
                );
            }

            $this->pay($game, $seatIndex, $gate->cost->resources, $for);
        }

        $this->effects->performGatedPrice(
            $game,
            $item->controllerIndex,
            $effect,
            $stepIndex,
            $targets,
            $item->instanceId,
            $item->identity,
        );
    }

    /**
     * Le contrôle de siège des deux réponses ci-dessus, écrit une fois.
     *
     * **Doublon volontaire du contrôle de la couche session**, la stance
     * d'`assertOptionalCostIsOpen()` : une liste peut être contournée, une règle non.
     *
     * @return array{0: ChainItem, 1: SuspendedResolution}
     *
     * @throws TurnRuleViolationException
     */
    private function assertResolutionCostIsOpen(Boardgame $game, int $seatIndex): array
    {
        $suspended = $game->suspendedResolution();

        if ($suspended === null || !$suspended->stage->asksForACost() || $suspended->isAnswered()) {
            throw new TurnRuleViolationException(
                'Rule 383.3.a.3: no resolution is waiting for a cost to be decided.',
                '383.3.a.3',
                RefusalCode::NobodyIsAwaited,
            );
        }

        if ($suspended->seatIndex !== $seatIndex) {
            throw new TurnRuleViolationException(sprintf(
                'Rule 383.3.a.3: seat %d controls this resolution, not seat %d.',
                $suspended->seatIndex,
                $seatIndex,
            ), '383.3.a.3', RefusalCode::NotYourSeat);
        }

        $item = $game->topChainItem()
            ?? throw new \LogicException(
                'Rule 383.3.a.3: a resolution is suspended on a cost with no Chain Item to resolve.',
            );

        return [$item, $suspended];
    }

    /**
     * <a id="cout-de-base"></a>
     * **383.3.b.1 — le COÛT DE BASE d'une capacité déclenchée, ouvert à son contrôleur.**
     *
     * ```
     * 383.3.b.1. The cost must be paid in order to finalize the Triggered Ability to the Chain.
     * 423.1.a.   The player who is performing the action chooses which cards to send to their
     *            Trash, and may use Private Information to do so.
     * 423.4.     … a player must Discard as many cards as possible from their hand.
     * ```
     *
     * Rend `true` quand la question est ouverte et que le plateau la porte, `false` quand il n'y
     * avait rien à demander — la capacité se finalise alors comme n'importe quelle autre.
     *
     * <a id="impayable"></a>
     * ## Une main trop petite RETIRE la capacité, elle ne la rabote pas
     *
     * C'est la seule chose que ce coût fait autrement qu'une défausse de résolution, et la
     * différence est une règle et non une nuance : la 423.4 fait **ignorer** une instruction de
     * défausse qu'une main ne peut pas honorer, la 383.3.b.1 fait **échouer la finalisation** d'un
     * coût qu'on ne peut pas payer. Un marchand qui bouge la main vide ne pioche donc pas — sa
     * capacité quitte la Chain sans avoir résolu, et rien ne s'exécute.
     *
     * La borne est `min()` chez la 423.4 et une **comparaison** ici, ce qui est exactement l'écart
     * entre « payer ce qu'on peut » et « payer ou renoncer ».
     *
     * @throws \LogicException si une autre suspension est déjà ouverte — la 321 et la 337.1
     *                         l'excluent ({@see SuspensionStage} `#jamais-les-deux`)
     */
    public function openBaseCost(Boardgame $game, ChainItem $item, CompiledEffect $baseCost): bool
    {
        if ($game->hasOpenQuestion()) {
            throw new \LogicException(sprintf(
                'Rule 383.3.b.1: chain item "%s" cannot open its base cost while another question is open.',
                $item->instanceId,
            ));
        }

        // Une seule instruction, et le compilateur le garantit : la 383.3.b ne parle que du coût
        // « *at the beginning of the effect* » (`RiftboundEffectCompiler` `#cout-de-base`).
        $due = (int) $baseCost->steps[0]->amount;

        if ($due <= 0) {
            return false;
        }

        if ($game->player($item->controllerIndex)->hand->count() < $due) {
            // 383.3.b.1 — voir `#impayable`. L'item quitte la Chain **sans être finalisé** : la 329
            // n'a que deux statuts, donc un item qui ne peut pas passer le premier n'y reste pas.
            $this->withdrawPendingAbility($game, $item);

            return false;
        }

        $game->suspendResolution(new SuspendedResolution(
            $item->sourceInstanceId(),
            $item->controllerIndex,
            // Le rang du nœud de COÛT, c'est-à-dire 0 : la 383.3.b n'en décrit qu'un
            // ({@see SuspensionStage::BaseCost}).
            0,
            $due,
            SuspensionStage::BaseCost,
        ));

        return true;
    }

    /**
     * <a id="bruler-pour-payer"></a>
     * **383.3.b.1 / 441.3.a — le coût de base « *[Burn N]* »**, payé sans rien demander (task-197).
     *
     * Le contrôleur de la capacité brûle N cartes du dessus de son Main Deck (441.1) : le MÊME geste qu'un
     * Burn d'effet, crié une fois après le dernier déplacement (441.1.a), Burn Out compris (441.4) — un
     * coût qui se paie toujours, donc jamais un retrait ({@see \App\Plugin\Riftbound\Game\Effect\EffectExecutor::burnAsCost()}).
     */
    public function payBurnedBaseCost(Boardgame $game, ChainItem $item, int $amount): void
    {
        $this->effects->burnAsCost($game, $item->controllerIndex, $amount);
    }

    /**
     * <a id="epuiser-la-source"></a>
     * **204.1.c / 383.3.b.1 — le coût de base « *exhaust me to …* »**, payé sans rien demander (task-212, `Titanic
     * Shrine`).
     *
     * ```
     * 204.1.c.   When Costs within Instructions appear as the first part of the effect in triggered abilities, the
     *            cost is taken to be the base cost of the triggered ability. It must be paid to finalize the triggered
     *            ability.
     * 415.1.c.   If a Game Object that is already exhausted is instructed to exhaust, nothing additional happens.
     * ```
     *
     * La désignation est triviale — « *me* » est la source —, donc aucune question ne s'ouvre, la stance de
     * `#recycler-la-source`. Une source déjà épuisée ne PAIE rien (415.1.c : rien ne se produit, donc le coût n'est pas
     * accompli), une source qui a quitté le Board non plus : la capacité est RETIRÉE (`#impayable`). Payé, l'épuisement
     * passe par le point unique (`Exhaust` `#le-jumeau-de-ready`), qui crie `unit_exhausted`.
     *
     * @return bool `true` quand le coût est payé et que la capacité peut être finalisée
     */
    public function payExhaustedSourceBaseCost(Boardgame $game, ChainItem $item): bool
    {
        $card = $game->findCard($item->sourceInstanceId());

        if ($card !== null && $card->zone()->isOnBoard() && Exhaust::apply($game, $card)) {
            return true;
        }

        $this->withdrawPendingAbility($game, $item);

        return false;
    }

    /**
     * <a id="tuer-la-source"></a>
     * **383.3.b / 383.3.b.1 — le coût de base « *kill this to …* »**, payé sans rien demander (task-228, `Dockside
     * Lock-Up`).
     *
     * La forme de `#epuiser-la-source` : « *this* » est la source, donc aucune question ne s'ouvre. La mort passe par la
     * Kill Instruction (`Kill::byInstruction()`, 429.1.a.1 — un Deathknell part, un Replacement intercepte et le coût
     * reste payé, 357.2.a). Une source qui a quitté le Board ne peut pas être tuée : la capacité est RETIRÉE
     * (`#impayable`). Payé, rien n'est conditionné à ce que la suite trouvera un objet (⚖️ n°2 de la task-228).
     *
     * @return bool `true` quand le coût est payé et que la capacité peut être finalisée
     */
    public function payKilledSourceBaseCost(Boardgame $game, ChainItem $item): bool
    {
        $card = $game->findCard($item->sourceInstanceId());

        if ($card !== null && $game->locationOf($card->instanceId) !== null) {
            $this->kill->byInstruction($game, $card);
            // 319.6 — 429.1.a.1, la source a quitté le Board et a pu vider une Location.
            $this->cleanup->becomesOutstanding($game, CleanupTrigger::BoardChanged);

            return true;
        }

        $this->withdrawPendingAbility($game, $item);

        return false;
    }

    /**
     * <a id="recycler-la-source"></a>
     * **383.3.b.1 / 417.3 — le coût de base « *Recycle me* »**, payé sans rien demander (task-149).
     *
     * ```
     * 383.3.b.   … "recycle me" is taken as the base cost of the triggered ability.
     * 383.3.b.1. The cost must be paid in order to finalize the Triggered Ability to the Chain.
     * 417.3.     When Recycling is listed as a Cost, the action must be able to be completed for
     *            the cost to be paid.
     * ```
     *
     * La désignation est TRIVIALE — « *me* » est la source —, donc aucune question ne s'ouvre et
     * le paiement se fait dans le pas de finalisation. La carte est cherchée dans le Trash de
     * CHAQUE siège : la mort l'a posée chez son propriétaire (429.2), qui n'est pas forcément le
     * contrôleur de la capacité. Une carte qui n'y est plus — un Replacement l'a recallée (808.1.d.1),
     * un autre effet l'a déplacée entre-temps — ne peut pas être recyclée, et la capacité est
     * RETIRÉE comme un coût de défausse impayable (`#impayable`).
     *
     * @return bool `true` quand le coût est payé et que la capacité peut être finalisée
     */
    public function payRecycledSourceBaseCost(Boardgame $game, ChainItem $item): bool
    {
        foreach ($game->players() as $owner) {
            $card = $owner->trash->remove($item->sourceInstanceId());

            if ($card !== null) {
                // 417.1 — « *on the bottom of its OWNER's Main Deck* ».
                $this->recycleAction->toMainDeck($game, $owner, [$card], 'base_cost');

                return true;
            }
        }

        $this->withdrawPendingAbility($game, $item);

        return false;
    }

    /**
     * <a id="cout-optionnel"></a>
     * **383.3.a — le « *you may* » de tête, ouvert à son contrôleur** (task-52, tranche 1).
     *
     * ```
     * 383.3.a. If a Triggered Ability says "you may" … as the first part of its Effect, the
     *          controller of the Ability chooses whether or not to perform the Triggered Ability
     *          during finalization.
     * ```
     *
     * <a id="toujours-ouvert"></a>
     * ## Il s'ouvre TOUJOURS, et c'est ce qui le distingue de la 445
     *
     * `openBaseCost()` rend `false` quand il n'y a rien à demander, et `PlayCard::complete()` paie
     * une carte **sans insérer de pas** dès que le pool couvre : dans les deux cas personne n'a de
     * décision à prendre. Ici la décision **est** la question — la 383.3.a la confie au contrôleur,
     * donc un pool qui couvre ne referme rien. Cette méthode ne rend donc pas de booléen : elle
     * ouvre, toujours (⚖️ n°3 de la task-52).
     *
     * **Aucune vérification de payabilité n'est faite ici non plus**, et c'est la seconde
     * différence avec la 383.3.b.1 : un coût de base obligatoire qu'on ne peut pas payer RETIRE la
     * capacité (`#impayable`), alors qu'un coût optionnel qu'on ne peut pas payer laisse le
     * contrôleur décliner — et il pourra taper ses runes d'ici là (445.2.c). Retirer la capacité
     * ici lui volerait ce tap.
     *
     * `stepIndex` y vaut **0**, le rang du nœud de coût : la 383.3.b ne parle que du coût « *at the
     * beginning of the effect* », et le corpus n'en écrit qu'un par capacité. `remaining` y vaut
     * **1** — une décision, prise une fois.
     *
     * @throws \LogicException si une autre question est déjà ouverte ({@see SuspensionStage}
     *                        `#jamais-les-deux`)
     */
    public function openOptionalBaseCost(Boardgame $game, ChainItem $item, ?int $askedSeat = null): void
    {
        if ($game->hasOpenQuestion()) {
            throw new \LogicException(sprintf(
                'Rule 383.3.a: chain item "%s" cannot ask for an optional cost while another question is open.',
                $item->instanceId,
            ));
        }

        $game->suspendResolution(new SuspendedResolution(
            $item->sourceInstanceId(),
            // 412.1 — le contrôleur, SAUF quand ce que le coût débloque est accompli par le siège
            // du FAIT ({@see \App\Plugin\Riftbound\Service\GameSetup\RiftboundOptionalBaseCost}
            // `#a-qui-la-question`). Le paiement suit la question, donc il vient de SON pool.
            $askedSeat ?? $item->controllerIndex,
            0,
            1,
            SuspensionStage::OptionalCost,
        ));
    }

    /**
     * <a id="show-off"></a>
     * **832.1.c.2 / 355.1 — l'arrêt de `[Show Off]`, pour l'instance `$rank`** (task-224, {@see SuspensionStage}
     * `#show-off`) : l'item est Pending, la question va à son CONTRÔLEUR (832.1.c.2 : « *made by the controller of
     * the chain item with Show Off* »), `remaining` vaut 1 — une décision, prise une fois.
     *
     * @throws \LogicException si une autre question est déjà ouverte ({@see SuspensionStage} `#jamais-les-deux`)
     */
    public function openShowOff(Boardgame $game, ChainItem $item, int $rank): void
    {
        if ($game->hasOpenQuestion()) {
            throw new \LogicException(sprintf(
                'Rule 832.1.c.2: chain item "%s" cannot ask to show off while another question is open.',
                $item->instanceId,
            ));
        }

        $game->suspendResolution(new SuspendedResolution(
            $item->sourceInstanceId(),
            $item->controllerIndex,
            $rank,
            1,
            SuspensionStage::ShowOff,
        ));
    }

    /**
     * <a id="montrer"></a>
     * **832.1.c / 832.1.d.1 / 355.15 — le contrôleur montre (une note) ou décline (`null`)** : la réponse est
     * FIGÉE sur l'item (`ChainItem` `#lobjet-montre`), et la question se referme. Ce qui suit — l'instance
     * suivante, les modes, les cibles, le paiement, ou le cri d'un permanent — est le travail de l'appelant :
     * répondre est un geste de joueur, et la note vient du service qui a énuméré l'offre (ADR 0065), jamais d'une
     * lecture de corpus d'ici.
     *
     * **Rien ne bouge** : révéler ne déplace aucune carte (425.1.a.2), désigner parmi ses objets non plus, et
     * « *pick* » n'est pas « *choose* » (355.7) — aucun cri `chosen`, aucune clef `target:`.
     *
     * @throws TurnRuleViolationException 832.1.c.2 — rien n'attend, ou pas ce siège
     */
    public function answerShowOff(Boardgame $game, int $seatIndex, ?ShownOffNote $note): ChainItem
    {
        $suspended = $game->suspendedResolution();

        if ($suspended === null || $suspended->stage !== SuspensionStage::ShowOff || $suspended->isAnswered()) {
            throw new TurnRuleViolationException(
                'Rule 832.1.c.2: no chain item is waiting for a Show Off decision.',
                '832.1.c.2',
                RefusalCode::NobodyIsAwaited,
            );
        }

        if ($suspended->seatIndex !== $seatIndex) {
            throw new TurnRuleViolationException(sprintf(
                'Rule 832.1.c.2: seat %d controls this chain item, not seat %d.',
                $suspended->seatIndex,
                $seatIndex,
            ), '832.1.c.2', RefusalCode::NotYourSeat);
        }

        $item = $game->chain()->oldestPending();

        if ($item === null || $item->identityKey() !== $suspended->instanceId) {
            throw new \LogicException('Rule 832.1.c.2: the chain item that asked to show off is no longer the oldest Pending item.');
        }

        $item->recordShownOff($suspended->stepIndex, $note);
        $game->clearSuspendedResolution();

        return $item;
    }

    /**
     * <a id="oui"></a>
     * **383.3.a — le contrôleur paie, donc la capacité se finalisera.**
     *
     * Le retrait est le **même** que celui d'une carte ou d'une capacité activée ({@see
     * PlayCard::pay()} un cran plus bas dans ce fichier) : la 445.1 ne connaît qu'une façon de
     * vider un Rune Pool, et en écrire une seconde pour ce moment-là ferait deux arithmétiques à
     * tenir d'accord.
     *
     * **La question se referme ici et la finalisation se fait AILLEURS**, comme pour la 423.1.a
     * (`#une-carte-a-la-fois`) : répondre est un pas du joueur, finaliser est un pas du moteur.
     * Les enchaîner ferait qu'un seul `POST /action` traverse la fenêtre de la 359.3.c.
     *
     * <a id="les-trois-colonnes"></a>
     * ## Les TROIS colonnes de la 356.7 se paient ici, dans l'ordre du règlement (task-81)
     *
     * ```
     * 356.7. Costs may be Energy costs, Power costs, or non-standard costs.
     * 357.1. In total, pay the combined Energy cost (if any) and Power cost (if any).
     * 357.2. In addition, pay any non-standard Cost summed in step 3 in any order.
     * ```
     *
     * **Tout est VÉRIFIÉ avant qu'une seule colonne soit payée**, et c'est `#deux-familles` mot
     * pour mot : la 358.2 demande que *tous* les coûts aient été payés, et ce moteur ne sait pas
     * défaire un paiement à moitié fait. Vider le pool puis découvrir que la source est déjà
     * épuisée coûterait des runes pour une capacité qui ne se finaliserait pas.
     *
     * **Les deux gardes non standard sont RÉUTILISÉES telles quelles** — `assertNonStandardCosts
     * Payable()` et `assertXpPayable()`, les mêmes que le Process of Play d'une carte et d'une
     * activation. Une seconde arithmétique pour ce moment-là serait deux façons de refuser un
     * `exhaust`, à tenir d'accord pour rien.
     *
     * @throws TurnRuleViolationException 383.3.a / 337.1 — rien n'attend, pas ce siège, ou le coût
     *                                    n'est pas payable dans l'une de ses trois colonnes
     */
    public function payOptionalBaseCost(Boardgame $game, int $seatIndex, ActivationCosts $cost): void
    {
        $item = $this->assertOptionalCostIsOpen($game, $seatIndex);

        $player = $game->player($seatIndex);

        // 377.2.b — une poche fléchée n'admet ni un coût de base (383.3.b) ni un « you may » en
        // résolution (383.3.a.3) : ce n'est ni jouer ni activer. Une borne de MOMENT peut les
        // admettre, d'où le `Payable::other()` plutôt qu'un `null`.
        $for = Payable::other($game->showdown() !== null);

        // `CardCost` `#un-seul-lecteur` — la MÊME arithmétique que celle de l'offre
        // (`RiftboundOptionalBaseCost::poolCovers()`). Depuis la task-126 un coût optionnel peut
        // porter un `[A]` (135.2.e.5), que la lecture à la main du domaine seul ne voyait pas.
        if (!$cost->resources->coveredBy($player->spendableEnergy($for), $player->spendablePower($for))) {
            // L'offre ne propose « payer » que si le coût est payable ({@see PendingOptionalCost}
            // `#trois-colonnes-un-booleen`), donc y arriver quand même est un contournement de la
            // liste — le refus est posé par la RÈGLE, comme partout où une liste peut être évitée.
            throw new TurnRuleViolationException(
                'Rule 445.1: the Rune Pool does not hold this optional cost.',
                '445.1',
                RefusalCode::CostNotPayable,
            );
        }

        $this->assertNonStandardCostsPayable($game, $seatIndex, $item, $cost->nonStandard);
        $this->assertXpPayable($game, $seatIndex, $cost->xp);

        $this->pay($game, $seatIndex, $cost->resources, $for);
        $this->payNonStandard($game, $seatIndex, $item, $cost->nonStandard);
        // 730.2 — la dépense elle-même, comme dans `complete()` : elle ne rend aucune Task
        // Outstanding, l'XP n'étant pas un Game Object (731).
        if ($cost->xp > 0) {
            $game->player($seatIndex)->spendXp($cost->xp);
        }

        $game->answerSuspendedResolution();
    }

    /**
     * <a id="non"></a>
     * **383.3.a.2 — le contrôleur décline, donc la capacité N'A PAS déclenché.**
     *
     * ```
     * 383.3.a.2. If the controller chooses not to perform the Triggered Ability, it is removed from
     *            the chain and is considered to have not triggered.
     * ```
     *
     * <a id="pas-une-reprise"></a>
     * ## Ce n'est PAS un `unplay:` (445.2.a → 358.5), et la nuance est une règle
     *
     * La reprise défait un **acte de jeu** : elle rend la carte à sa zone d'origine, ramène les
     * runes dont le produit est encore au pool, et retire ce qui avait été posé au-dessus. Ici
     * personne n'a joué quoi que ce soit — la 383.3 pose l'item toute seule, `awaitsController` vaut
     * `false`, et il n'y a **aucun acte à défaire**. Ce que la 383.3.a.2 décrit est un **retrait**,
     * exactement celui qu'une cible introuvable produit déjà (`#retiree`).
     *
     * **Rien ne revient au joueur**, et c'est ce que la règle dit : les runes qu'il aurait tapées
     * pendant l'attente restent tapées, leur produit reste au pool jusqu'à la 316.3. Les rendre
     * serait la reprise de la 445.2.a, qui n'a rien à voir avec ce geste.
     *
     * **La question se referme AVANT le retrait** : `withdrawPendingAbility()` rend deux Cleanups
     * Outstanding (319), et la 321 en interdit un tant qu'une question est ouverte.
     *
     * @return ChainItem la capacité retirée, pour que le pas dise ce qu'il a défait
     *
     * @throws TurnRuleViolationException 383.3.a / 337.1 — rien n'attend, ou pas ce siège
     */
    public function declineOptionalBaseCost(Boardgame $game, int $seatIndex): ChainItem
    {
        $item = $this->assertOptionalCostIsOpen($game, $seatIndex);

        $game->clearSuspendedResolution();
        $this->withdrawPendingAbility($game, $item);

        return $item;
    }

    /**
     * Le contrôle de siège des deux réponses ci-dessus, écrit une fois.
     *
     * **Doublon volontaire du contrôle de la couche session**, pour la raison que `discard()` donne
     * déjà : une liste peut être contournée, une règle non. La 383.3.a nomme « *the controller of
     * the Ability* », et c'est le contrôleur de l'item Pending (337.1).
     *
     * @throws TurnRuleViolationException
     */
    private function assertOptionalCostIsOpen(Boardgame $game, int $seatIndex): ChainItem
    {
        $suspended = $game->suspendedResolution();

        if ($suspended === null
            || $suspended->stage !== SuspensionStage::OptionalCost
            || $suspended->isAnswered()
        ) {
            throw new TurnRuleViolationException(
                'Rule 383.3.a: no triggered ability is waiting for an optional cost to be decided.',
                '383.3.a',
                RefusalCode::NobodyIsAwaited,
            );
        }

        if ($suspended->seatIndex !== $seatIndex) {
            throw new TurnRuleViolationException(sprintf(
                'Rule 383.3.a: seat %d controls this ability, not seat %d.',
                $suspended->seatIndex,
                $seatIndex,
            ), '383.3.a', RefusalCode::NotYourSeat);
        }

        $item = $game->chain()->oldestPending();

        if ($item === null || $item->identityKey() !== $suspended->instanceId) {
            throw new \LogicException(sprintf(
                'Rule 383.3.a: chain item "%s" is no longer the oldest Pending item.',
                $suspended->instanceId,
            ));
        }

        return $item;
    }

    /**
     * <a id="cible-declenchee"></a>
     * **355.5.b / 355.8 — la CIBLE d'une capacité déclenchée, demandée à son contrôleur**
     * (task-40, tranche 3).
     *
     * ```
     * 355.5.b. This does not include making choices for Triggered Abilities … The target will be
     *          chosen when the ability triggers.
     * 355.8.   In order to put a spell or ability on the chain, valid choices must be made for all
     *          targets.
     * ```
     *
     * Le pendant exact d'`openBaseCost()` un cran plus tôt dans le Process of Play : la 355 est
     * l'étape **2**, la 357 l'étape **4** (`RiftboundTargetChoice` `#ou-dans-l-ordre`). L'item reste
     * **Pending** dans les deux cas, et c'est `RiftboundPlayCardAction::pendingAbility()` qui
     * referme puis finalise ({@see SuspensionStage} `#deux-axes`).
     *
     * **`remaining` vaut 1 et jamais le nombre de rangs restants.** La 355.8 demande une désignation
     * par instruction, et *combien* il en reste se dérive — `RiftboundTargetChoice::outstanding()`
     * compare les clefs déjà posées aux instructions recompilées. Un compteur stocké serait une
     * seconde vérité à tenir d'accord avec cette dérivation, et il se tromperait au premier
     * `resolveObviousChoices()` qui en trancherait deux d'un coup (355.10.d.2).
     *
     * @param int $stepIndex le rang que la dérivation vient de rendre, recopié pour que le pas et
     *                       le journal disent à quelle instruction on a répondu
     *
     * @throws \LogicException si une autre question est déjà ouverte ({@see SuspensionStage}
     *                        `#jamais-les-deux`)
     */
    public function openTriggeredTarget(Boardgame $game, ChainItem $item, int $stepIndex): void
    {
        if ($game->hasOpenQuestion()) {
            throw new \LogicException(sprintf(
                'Rule 355.5.b: chain item "%s" cannot ask for a target while another question is open.',
                $item->instanceId,
            ));
        }

        $game->suspendResolution(new SuspendedResolution(
            // 393 / 355.5.b — une capacité RETARDÉE n'a aucune source et CIBLE quand même à son
            // étape 2 (`Targon's Peak`, « *ready 2 runes* ») : depuis le schéma 1.94 la frame la nomme
            // par son IDENTITÉ (`ChainItem` `#lidentite-dun-retarde`), `null` seulement pour un item
            // relu d'un état 1.93 — l'item se retrouve alors par sa RECETTE, et `oldestPending()` le
            // rend sans elle ({@see SuspendedResolution} `#sans-source`, schéma 1.56).
            $item->identityKey(),
            $item->controllerIndex,
            $stepIndex,
            1,
            SuspensionStage::Target,
        ));
    }

    /**
     * <a id="nommer"></a>
     * **762 / 763 — la résolution s'arrête : son contrôleur NOMME une valeur** (task-204, schéma 1.90,
     * {@see SuspensionStage::Naming}). Rien n'est demandé quand la source a quitté le Board (359.3.e.6 :
     * il n'y aurait personne pour s'en souvenir), ni quand le vocabulaire des unités amies est vide —
     * la question n'aurait aucune réponse. Les deux autres vocabulaires (le corpus, la 763.1) ne le sont
     * jamais. `remaining` vaut 1 : une valeur, une fois. **Le siège interrogé est celui qui nomme** (760, task-228) :
     * le joueur qu'un pas antérieur a désigné (« *Choose an opponent. They guess …* »), sinon le contrôleur.
     *
     * @param array<int, string> $targets 355.15 — les cibles figées, telles que la boucle les lit
     */
    private function openNaming(Boardgame $game, ChainItem $item, EffectStep $step, int $stepIndex, array $targets): bool
    {
        $naming = $step->effect;

        if (!$naming instanceof NameInstruction) {
            throw new \LogicException('Rule 762: the step does not name anything.');
        }

        $source = $game->findCard($item->sourceInstanceId());

        if ($source === null || !$source->zone()->isOnBoard()) {
            return false;
        }

        if ($naming->vocabulary === NamingVocabulary::OtherFriendlyUnit
            && $this->effects->otherFriendlyUnits($game, $source, $item->controllerIndex) === []
        ) {
            return false;
        }

        $game->suspendResolution(new SuspendedResolution(
            $item->sourceInstanceId(),
            // 760 / 412.1 (task-228) — « *They guess a card type* » : le siège que le pas désigne, sinon le contrôleur
            // (`RiftboundEffectCompiler` `#lautre-siege-nomme`).
            $step->actingSeat($item->controllerIndex, $targets),
            $stepIndex,
            1,
            SuspensionStage::Naming,
        ));

        return true;
    }

    /**
     * **762 / 763 — le contrôleur a nommé `$value`**, et la SOURCE s'en souvient
     * (`CardInstance` `#ce-qui-a-ete-nomme`), sous la clef de la capacité qui nomme
     * ({@see NameInstruction} `#un-arret-trois-moments`). La réponse ne reprend pas : c'est
     * `resumeResolution()` qui repartira au rang suivant, au pas d'après.
     *
     * L'appartenance de la valeur au vocabulaire est vérifiée par le service qui l'énumère — `Game/` ne
     * lit pas le corpus (§7.3) ; une unité amie se revérifie ici, sur le Board.
     *
     * @throws TurnRuleViolationException 762 / 337.1 — rien n'attend, pas ce siège, ou une unité hors de la liste
     */
    public function name(Boardgame $game, int $seatIndex, CompiledEffect $effect, string $value): NamedChoice
    {
        $suspended = $game->suspendedResolution();

        if ($suspended === null || $suspended->isAnswered() || !$suspended->stage->asksForAName()) {
            throw new TurnRuleViolationException('Rule 762: no resolution is waiting for a value to be named.', '762', RefusalCode::NobodyIsAwaited);
        }

        if ($suspended->seatIndex !== $seatIndex) {
            throw new TurnRuleViolationException(sprintf('Rule 762: seat %d is resolving this effect, not seat %d.', $suspended->seatIndex, $seatIndex), '762', RefusalCode::NotYourSeat);
        }

        $item = $game->topChainItem()
            ?? throw new \LogicException('Rule 340.1: there is no Chain Item to resolve.');
        $naming = $effect->steps[$suspended->stepIndex]->effect ?? null;

        if (!$naming instanceof NameInstruction) {
            throw new \LogicException('Rule 762: the suspended step does not name anything.');
        }

        $source = $game->findCard($item->sourceInstanceId());

        if ($naming->vocabulary === NamingVocabulary::OtherFriendlyUnit && ($source === null || !in_array(
            $value,
            array_map(static fn (CardInstance $unit): string => $unit->instanceId, $this->effects->otherFriendlyUnits($game, $source, $seatIndex)),
            true,
        ))) {
            throw new TurnRuleViolationException(sprintf('Rule 355.5: "%s" is not another friendly unit.', $value), '355.5', RefusalCode::ActionNotOffered);
        }

        $choice = new NamedChoice($naming->vocabulary, $value);
        $source?->name(self::namingKey($item, $naming), $choice);
        $game->answerSuspendedResolution();

        return $choice;
    }

    /** `#nommer` — la clef de la capacité qui nomme : celle que l'instruction désigne, sinon celle de l'item. */
    public static function namingKey(ChainItem $item, NameInstruction $naming): string
    {
        return $naming->forAbility ?? NamedChoice::keyOf($item->sourceAbilitySection, $item->sourceAbilityIndex ?? 0);
    }

    /**
     * <a id="mode-ouvert"></a>
     * **355.3 — la question du MODE, posée sur un item encore Pending.**
     *
     * Le jumeau exact d'`openTriggeredTarget()`, à la règle près : l'item reste Pending (329), son
     * contrôleur répond, et `pendingAbility()` reprend au pas suivant là où il s'était interrompu.
     * `remaining` vaut **1** parce qu'une liste à puces se tranche d'un coup — la 355.3 fait choisir
     * « *the appropriate choices* » et le corpus n'en écrit qu'une par capacité.
     *
     * **Il ne s'auto-répond jamais**, à l'inverse de la 445 quand le pool couvre et de la 355.10.d.2
     * sur une cible unique : le schéma CardAst exige au moins deux modes, donc il y a toujours
     * quelque chose à décider. Un `choice` à un seul mode n'existe pas et
     * {@see \App\Plugin\Riftbound\Game\Effect\ModeQuestion} le refuse à la construction.
     */
    public function openMode(Boardgame $game, ChainItem $item, int $stepIndex, ?int $seatIndex = null): void
    {
        if ($game->hasOpenQuestion()) {
            throw new \LogicException(sprintf(
                'Rule 355.3: chain item "%s" cannot ask for a mode while another question is open.',
                $item->instanceId,
            ));
        }

        // 355.3 / 487 — `$seatIndex` nomme l'ADVERSAIRE quand le texte lui pose la question
        // (« *Each other player chooses* », task-148, `ModeQuestion` `#a-un-autre-siege`) : la 97 a
        // ouvert l'arrêt à un autre siège que le contrôleur, et c'est lui qu'`awaitedSeat()` rend.
        $game->suspendResolution(new SuspendedResolution(
            $item->sourceInstanceId(),
            $seatIndex ?? $item->controllerIndex,
            $stepIndex,
            1,
            SuspensionStage::Mode,
        ));
    }

    /**
     * <a id="retiree"></a>
     * **Une capacité Pending qui ne peut PAS être finalisée quitte la Chain**, et les deux causes
     * que ce moteur connaît le disent chacune de son côté :
     *
     * | Cause | Ce que la règle écrit |
     * |---|---|
     * | le coût de base est impayable (383.3.b.1) | « *The cost **must** be paid in order to finalize…* » |
     * | aucune cible légale (355.8) | « *In order to put a spell **or ability** on the chain, valid choices **must** be made for all targets.* » |
     *
     * **Ce qu'elle devient est écrit par la 383.3.a.2**, la seule règle du dossier qui dise ce
     * qu'on fait d'une capacité déclenchée non finalisée : « *it is **removed from the chain** and
     * considered to have not triggered* ». Elle vise le refus d'un « *you may* », et c'est le même
     * état de plateau — un item posé par la 383.3 qui ne passera pas l'étape de finalisation ; la
     * 358.5 dit la même chose depuis l'autre bout (« *the actions taken in this process are undone
     * and the action is cancelled* »).
     *
     * <a id="pas-la-359-3-e-6"></a>
     * **Ce n'est PAS la 359.3.e.6**, et confondre les deux appliquerait la moitié d'une carte : la
     * 359.3.e.6 ignore une *instruction* dont la cible est devenue illégale **entre** le choix et
     * la résolution, donc l'item résout et ses AUTRES instructions s'exécutent. Ici rien n'a pu
     * être choisi, donc la 355.8 interdit la mise sur la Chain elle-même et rien ne résout — un
     * « *when I attack, deal 1 to an enemy unit here, then draw 1* » ne piocherait pas.
     *
     * Les deux Cleanups sont ceux de la 319 : la Chain a changé (`StateChanged`) et un item l'a
     * quittée (`ItemRemoved`).
     */
    public function withdrawPendingAbility(Boardgame $game, ChainItem $item): void
    {
        // 340.2 / 346.1 — le retrait passe par `ChainProcess` et non par `removeChainItem()` nu :
        // vider la Chain retire Priority à tout le monde, donc quelqu'un doit la reprendre quand un
        // Showdown reste ouvert ({@see ChainProcess::withdraw()} `#le-troisieme-gel`).
        $this->chain->withdraw($game, $item);
        $this->cleanup->becomesOutstanding($game, CleanupTrigger::ItemRemoved);
        $this->cleanup->becomesOutstanding($game, CleanupTrigger::StateChanged);
    }

    /**
     * **423.1.a — le contrôleur désigne UNE carte de sa main, et elle part au Trash.**
     *
     * <a id="une-carte-a-la-fois"></a>
     * La réponse à la question qu'une résolution suspendue pose (`#suspendue`). Une carte par
     * appel, parce que c'est le grain de la règle — « *chooses which cards* », une désignation à la
     * fois — et parce que c'est ce qui rend chaque choix lisible dans le journal, exactement comme
     * une cible (`RiftboundTargetChoice` `#marque`).
     *
     * **Elle ne reprend PAS la résolution**, et c'est la découpe des pas de la task-02 appliquée
     * telle quelle : répondre est un pas du joueur, reprendre est un pas du moteur. Les enchaîner
     * ici ferait qu'un seul `POST /action` exécuterait la suite d'un texte de carte, ce que
     * `RiftboundAdvanceSession` doit rythmer.
     *
     * @throws TurnRuleViolationException 423.1 / 337.1 — rien n'attend, ou pas ce siège
     */
    public function discard(Boardgame $game, int $seatIndex, string $instanceId): CardInstance
    {
        $suspended = $game->suspendedResolution();

        if ($suspended === null || $suspended->isAnswered()) {
            throw new TurnRuleViolationException(
                'Rule 423.1.a: no resolution is waiting for a card to be discarded.',
                '423.1.a',
                RefusalCode::NobodyIsAwaited,
            );
        }

        if ($suspended->seatIndex !== $seatIndex) {
            // Doublon volontaire du contrôle de siège de la couche session, pour la raison que
            // `RiftboundTargetChoice` donne déjà : une liste peut être contournée, une règle non.
            // 423.1.a nomme « *the player who is performing the action* », et c'est le contrôleur
            // de l'item qui résout (337.1).
            throw new TurnRuleViolationException(sprintf(
                'Rule 423.1.a: seat %d is resolving this effect, not seat %d.',
                $suspended->seatIndex,
                $seatIndex,
            ), '423.1.a', RefusalCode::NotYourSeat);
        }

        $card = $this->discardAction->fromHand($game, $seatIndex, $instanceId);

        // 388.1.b (task-181) — la carte défaussée est NOTÉE sur l'item qui résout, à son rang : un
        // Reflexive Trigger la relit pour choisir sa branche (`ChainItem` `#la-carte-defaussee`).
        $game->topChainItem()?->choose(
            ChainItem::DISCARDED_PREFIX . ':' . $suspended->stepIndex . ':' . $card->instanceId,
            $card->instanceId,
        );

        $game->answerSuspendedResolution();

        return $card;
    }

    /**
     * <a id="predire"></a>
     * **437.1 — le contrôleur désigne UNE carte du dessus de son Main Deck, et elle est recyclée.**
     *
     * ```
     * 437.1.   Predicting a card is the act of looking at a single card from the top of the Main
     *          Deck and choosing whether or not to Recycle it.
     * 417.1.   … takes one or more cards from a specific zone and then puts it on the bottom of
     *          the corresponding deck.
     * ```
     *
     * Le jumeau de `discard()` : même grain (une carte par appel, 437.1 disant « *a single card* »),
     * même refus inter-sièges doublé, et **elle ne reprend pas la résolution** non plus.
     *
     * **Ce que la carte recyclée devient rend la question suivante juste sans un mot de code** :
     * elle part au FOND du deck (417.1), donc les `remaining - 1` cartes du dessus sont exactement
     * celles qu'il reste à regarder — c'est pour ça que rien n'est stocké
     * ({@see \App\Plugin\Riftbound\Service\GameSetup\RiftboundPredictChoice} `#rien-nest-stocke`).
     *
     * **Le hasard de la 417.5 ne s'applique pas** : elle ne parle que de deux cartes ou plus
     * recyclées *simultanément*, et une prédiction en désigne une à la fois.
     *
     * @throws TurnRuleViolationException 437.1 / 337.1 — rien n'attend, ou pas ce siège
     */
    public function recyclePredicted(Boardgame $game, int $seatIndex, string $instanceId): CardInstance
    {
        $suspended = $this->assertPredicting($game, $seatIndex);
        $player = $game->player($suspended->seatIndex);

        $card = $player->mainDeck->remove($instanceId)
            ?? throw new TurnRuleViolationException(
                sprintf('Rule 437.1: "%s" is not on top of the Main Deck.', $instanceId),
                '437.1',
                RefusalCode::ActionNotOffered,
            );

        $this->recycleAction->toMainDeck($game, $player, [$card], 'predict');
        $game->answerSuspendedResolution();

        return $card;
    }

    /**
     * <a id="ouvrir-le-cout"></a>
     * **417.3 / 423 — le coût à DÉSIGNATIONS d'une capacité ACTIVÉE s'ouvre et demande.**
     *
     * ```
     * 417.3.   When Recycling is listed as a Cost, the action must be able to be completed for the
     *          cost to be paid.
     * 417.6.   "Recycle X from [Zone]." … X cards of the instructed player's choice …
     * 423.1.a. The player performing the discard chooses which card(s) are discarded …
     * ```
     *
     * **UN arrêt pour DEUX composantes possibles** (⚖️ n°1 de la task-114, option A) : un coût peut
     * demander une défausse (423, la main) et un recyclage (417.6, le Trash), et `remaining` porte
     * leur somme. Laquelle une réponse paie se **dérive** de ce nombre
     * ({@see \App\Plugin\Riftbound\Service\GameSetup\RiftboundActivationCostChoice}
     * `#la-composante`), donc aucun champ de plus ne voyage et aucun schéma ne monte.
     *
     * <a id="pas-de-branche-impayable"></a>
     * ## Elle n'a AUCUNE branche « impayable », et c'est la 403.3 qui la lui retire
     *
     * `openBaseCost()` en a une — une capacité déclenchée dont la main est trop courte est
     * **retirée** de la Chain (383.3.b.1) — parce que personne ne l'avait offerte : elle est partie
     * toute seule. Une capacité activée, elle, a été **déclarée** par son contrôleur, et la 403.3
     * l'a écartée de l'offre bien avant que l'item existe
     * ({@see \App\Plugin\Riftbound\Service\GameSetup\RiftboundActivations} `#completable`). Ce
     * qui reste ici est la garde doublée d'{@see self::assertRecyclePayable()}, pour qui
     * contournerait la liste — la stance des deux gardes d'`assertLocation()`.
     *
     * **Le `stepIndex` vaut 0** pour la raison qui le met à 0 chez `openBaseCost()` : le coût n'est
     * pas une instruction de l'effet, c'est ce qui précède le « : » (404.1.a), et le corpus n'en
     * écrit qu'un par capacité — un second est refusé par son nom à la compilation.
     *
     * @throws \LogicException si une autre question est déjà ouverte (321 / 337.1)
     */
    public function openActivationCost(Boardgame $game, ChainItem $item, ActivationCosts $costs, ?int $questions = null): void
    {
        if ($game->hasOpenQuestion()) {
            throw new \LogicException(sprintf(
                'Rule 417.3: chain item "%s" cannot open its cost while another question is open.',
                $item->instanceId,
            ));
        }

        // 355.13 (task-156) — un Kill « *any number* » demande autant de fois qu'il y a de
        // candidates au moment d'ouvrir ({@see ActivationKill} `#any-number`) : c'est l'appelant, qui
        // voit le plateau par le lecteur de cibles, qui les compte.
        $questions ??= $costs->questionCount();

        if ($questions < 1) {
            throw new \LogicException(sprintf(
                'Rule 417.3: chain item "%s" has no cost designation to ask for.',
                $item->instanceId,
            ));
        }

        $game->suspendResolution(new SuspendedResolution(
            $item->sourceInstanceId(),
            $item->controllerIndex,
            0,
            // 423.5 / 417.6 — UN arrêt pour les deux composantes, et leur SOMME en `remaining` :
            // c'est ce nombre qui dit laquelle est encore due, donc rien d'autre n'a besoin d'être
            // stocké et aucun schéma ne monte
            // ({@see \App\Plugin\Riftbound\Service\GameSetup\RiftboundActivationCostChoice}
            // `#la-composante`).
            $questions,
            SuspensionStage::ActivationCost,
        ));
    }

    /**
     * <a id="recycler-pour-payer"></a>
     * **417.6 — le contrôleur désigne UNE carte de son Trash, et elle est recyclée pour payer.**
     *
     * Le jumeau de {@see self::recyclePredicted()} à deux différences près, et les deux se lisent
     * dans la règle :
     *
     * - **la zone est PUBLIQUE** (108.2.d), donc l'offre qui a conduit ici n'a masqué personne ;
     * - **ce n'est pas une cible** — la 417.6 écrit « *does not target the recycled cards* » —,
     *   donc rien n'est figé dans `ChainItem::$choices` (355.15) et aucune restriction de ciblage
     *   ne s'applique. Ce qui a été réemployé est le **balayage** d'une zone hors Board, jamais la
     *   table de cibles ({@see ActivationRecycle} `#une-zone-est-une-population`).
     *
     * **Une carte à la fois**, comme une défausse (423.5 lue pour la 417.6) : « *Recycle 3* » pose
     * trois questions successives, et le hasard de la 417.5 ne s'applique donc à aucune — elle ne
     * parle que de deux cartes ou plus recyclées *simultanément*.
     *
     * @throws TurnRuleViolationException 417.3 / 337.1 — rien n'attend, pas ce siège, ou pas cette carte
     */
    public function recycleForCost(Boardgame $game, int $seatIndex, string $instanceId): CardInstance
    {
        $suspended = $this->assertPayingActivationCost($game, $seatIndex);
        $player = $game->player($suspended->seatIndex);

        $card = $player->trash->remove($instanceId)
            ?? throw new TurnRuleViolationException(
                sprintf('Rule 417.6: "%s" is not in this seat\'s trash.', $instanceId),
                '417.6',
                RefusalCode::ActionNotOffered,
            );

        // 417.1.c — « *each player recycles to their own decks* », et le propriétaire est ici le
        // contrôleur : la compilation refuse toute autre `owner.role`.
        $this->recycleAction->toMainDeck($game, $player, [$card], 'activation_cost');
        $game->answerSuspendedResolution();

        return $card;
    }

    /**
     * <a id="bannir-pour-payer"></a>
     * **428 / 357.2 — le contrôleur désigne UNE carte de son Trash, et elle est bannie pour payer** (task-213,
     * `Iron Revenant`). Le jumeau de {@see self::recycleForCost()} au geste près : le retrait est la garde de zone,
     * et la carte part au Bannissement de son propriétaire (428.2) — le contrôleur, la compilation refusant tout
     * autre Trash.
     */
    public function banishForCost(Boardgame $game, int $seatIndex, string $instanceId): CardInstance
    {
        $suspended = $this->assertPayingActivationCost($game, $seatIndex);
        $player = $game->player($suspended->seatIndex);

        $card = $player->trash->find($instanceId)
            ?? throw new TurnRuleViolationException(
                sprintf('Rule 428.1: "%s" is not in this seat\'s trash.', $instanceId),
                '428.1',
                RefusalCode::ActionNotOffered,
            );

        $this->banishAction->byInstruction($game, $card);
        $game->answerSuspendedResolution();

        return $card;
    }

    /**
     * <a id="defausser-pour-payer"></a>
     * **423.1.a — le contrôleur désigne UNE carte de sa main, et elle est défaussée pour payer.**
     *
     * ```
     * 423.1.a. The player performing the discard chooses which card(s) are discarded, and may use
     *          Private Information to do so.
     * ```
     *
     * Le jumeau exact de {@see self::recycleForCost()} à deux différences près, et les deux se
     * lisent dans la règle :
     *
     * - **la zone est PRIVÉE** (108.7), donc l'offre qui a conduit ici est masquée pour l'autre
     *   siège — la forme de la 423.1.a mot pour mot
     *   ({@see \App\Plugin\Riftbound\Service\GameSetup\RiftboundActivationCostChoice}
     *   `#le-masquage-suit-la-zone`) ;
     * - **la carte va au TRASH** et non sous le deck (423.1), donc le geste est celui de la
     *   défausse de résolution ; ce qui change est le MOMENT — l'item est Pending (329), personne
     *   n'a résolu.
     *
     * **Le retrait EST la garde de zone** : une carte du Trash n'est pas dans la main, donc une
     * réponse aiguillée à tort est refusée ici plutôt que défaussée en silence. C'est ce qui
     * permet à `Game/` de ne pas relire le corpus pour savoir quelle composante est due (§7.3).
     *
     * **Une carte à la fois** (423.5) : « *Discard 2* » pose deux questions successives.
     *
     * @throws TurnRuleViolationException 417.3 / 337.1 — rien n'attend, pas ce siège, ou pas cette carte
     */
    public function discardForCost(Boardgame $game, int $seatIndex, string $instanceId): CardInstance
    {
        $suspended = $this->assertPayingActivationCost($game, $seatIndex);

        // 423.1 — le MÊME geste que la défausse de résolution, et c'est ce qui rend la garde de
        // zone gratuite : `fromHand()` refuse une carte qui n'est pas dans cette main (423.1) et
        // crie la 423.1.b comme partout ailleurs, donc rien n'est recopié ici.
        $card = $this->discardAction->fromHand($game, $suspended->seatIndex, $instanceId);
        $game->answerSuspendedResolution();

        return $card;
    }

    /**
     * <a id="tuer-pour-payer"></a>
     * **429.1.a / 357.2 — le contrôleur désigne UN objet ami du Board, et il meurt pour payer**
     * (task-149, `Malzahar, Fanatic`, {@see ActivationKill}).
     *
     * Le troisième jumeau de {@see self::recycleForCost()} : la zone est le BOARD (107.1.d,
     * publique), et le geste est la Kill Instruction (429), donc une mort qu'un Replacement
     * intercepterait passe par le point d'interception unique (`Kill::byInstruction()`) — un coût
     * PAYÉ sans que l'objet meure, ce que la 370.1.a.1 rend exact.
     *
     * **La garde est ce que l'offre a déjà dit** — sur le Board, contrôlé par le siège qui paie
     * (740.1.a « *friendly* ») —, doublée pour qui contournerait la liste.
     *
     * @throws TurnRuleViolationException 417.3 / 337.1 — rien n'attend, pas ce siège, ou pas cet objet
     */
    public function killForCost(
        Boardgame $game,
        int $seatIndex,
        string $instanceId,
        bool $countsTowardDiscount = false,
        bool $notesItsLocation = false,
    ): CardInstance {
        $suspended = $this->assertPayingActivationCost($game, $seatIndex);
        $card = $game->findCard($instanceId);

        if ($card === null
            || $game->locationOf($instanceId) === null
            || $card->controllerIndex() !== $suspended->seatIndex
        ) {
            throw new TurnRuleViolationException(
                sprintf('Rule 429.1.a: "%s" is not a friendly object on the board.', $instanceId),
                '429.1.a',
                RefusalCode::ActionNotOffered,
            );
        }

        // 356.4.f (task-156) — « *for each killed this way* » : la mort est inscrite sur l'item de
        // CARTE, que le Total Cost relira (`ChainItem` `#tues-pour-payer`). Inscrite AVANT le Kill,
        // qui peut être remplacé (357.2.a : un coût remplacé reste payé).
        if ($countsTowardDiscount) {
            $game->chain()->oldestPending()?->recordKilledForAdditionalCost($instanceId);
        }

        // 355.2.b / 822.3.a (task-185) — `ChainItem` `#le-lieu-du-tue` : où l'objet était, lu AVANT le
        // Kill, pour la garde de la 822.3 à la finalisation.
        if ($notesItsLocation) {
            $game->chain()->oldestPending()?->recordKilledLocationForAdditionalCost((string) $game->locationOf($instanceId));
        }

        // 357.2 / 355.10.c (task-191) — `ChainItem` `#lobjet-du-cout` : l'objet désigné pour payer, que
        // la liaison de pas relira ({@see \App\Plugin\Riftbound\Game\Effect\StepBinding}).
        $first = $this->recordsTheFirstCostObject($game, $instanceId);

        $this->kill->byInstruction($game, $card);
        $this->cryOnceTheCostObjectIsDesignated($game, $first);
        $game->answerSuspendedResolution();

        return $card;
    }

    /**
     * <a id="depenser-pour-payer"></a>
     * **702.2.b — le contrôleur désigne UNE unité buffée amie, et son buff est dépensé pour payer**
     * (task-151, {@see ActivationSpendBuff}).
     *
     * Le jumeau de {@see self::killForCost()} : même arrêt, même garde de siège, et la Game Action
     * est le point de passage unique de la 702.2.b (`Buff::spend()`), qui crie `buff_spent`. Une
     * unité sans buff ne paie rien (702.2.b.1), donc elle est refusée plutôt que « dépensée » pour
     * rien.
     *
     * @throws TurnRuleViolationException 417.3 / 702.2.b — rien n'attend, pas ce siège, ou pas cette unité
     */
    public function spendBuffForCost(Boardgame $game, int $seatIndex, string $instanceId, bool $countsTowardDiscount = false): CardInstance
    {
        $suspended = $this->assertPayingActivationCost($game, $seatIndex);
        $card = $game->findCard($instanceId);

        if ($card === null
            || $game->locationOf($instanceId) === null
            || $card->controllerIndex() !== $suspended->seatIndex
            || !$card->isBuffed()
        ) {
            throw new TurnRuleViolationException(
                sprintf('Rule 702.2.b: "%s" is not a buffed friendly unit on the board.', $instanceId),
                '702.2.b',
                RefusalCode::ActionNotOffered,
            );
        }

        // 356.4.f / 702.2.b (task-160) — « *for each buff you spend* » : le buff dépensé est inscrit
        // sur l'item de CARTE, que le Total Cost relira (`ChainItem` `#buffs-depenses-pour-payer`).
        if ($countsTowardDiscount) {
            $game->chain()->oldestPending()?->recordBuffSpentForAdditionalCost($instanceId);
        }

        $this->buff->spend($game, $suspended->seatIndex, $card);
        $game->answerSuspendedResolution();

        return $card;
    }

    /**
     * <a id="epuiser-pour-payer"></a>
     * **415.4 — le contrôleur désigne UN objet ami PRÊT, et il est épuisé pour payer** (task-156,
     * `Meditation`, {@see ActivationExhaust}).
     *
     * Le jumeau de {@see self::spendBuffForCost()} : même arrêt, même garde de siège. Un objet déjà
     * épuisé ne paie rien (415.1.b), donc il est refusé plutôt qu'« épuisé » pour rien — l'exemple
     * de la 415.4 est ce texte mot pour mot. Le geste est celui de `payNonStandard()` sur la source :
     * la 415 ne nomme aucun événement.
     *
     * @throws TurnRuleViolationException 417.3 / 415.4 — rien n'attend, pas ce siège, ou pas cet objet
     */
    public function exhaustForCost(Boardgame $game, int $seatIndex, string $instanceId): CardInstance
    {
        $suspended = $this->assertPayingActivationCost($game, $seatIndex);
        $card = $game->findCard($instanceId);

        if ($card === null
            || $game->locationOf($instanceId) === null
            || $card->controllerIndex() !== $suspended->seatIndex
            || $card->isExhausted()
        ) {
            throw new TurnRuleViolationException(
                sprintf('Rule 415.4: "%s" is not a ready friendly object on the board.', $instanceId),
                '415.4',
                RefusalCode::ActionNotOffered,
            );
        }

        // 357.2 / 355.10.c (task-191) — `ChainItem` `#lobjet-du-cout`.
        $first = $this->recordsTheFirstCostObject($game, $instanceId);
        // 415.3.a / 415.4 (task-211) — un coût d'Exhaust, crié par le point de passage (`Exhaust`).
        // <a id="lacte-du-cout"></a>
        // 144.3.c / 370.1.a.2 (task-232) — une désignation de la remise DÉCLARÉE qui épuise aussi sa source n'est pas la
        // fin de l'acte : la source, épuisée à la finalisation, en porte la taille (`#la-remise-qui-se-paie`). Toute
        // autre désignation est un acte de 1 — aucun coût du corpus ne fait désigner plus d'une unité à épuiser hors
        // de cette remise (`rad-150`, `rad-035`, `unl-045`, `rad-114` : « *exhaust A …* »).
        Exhaust::apply($game, $card, endsAct: !$this->exhaustsWithItsDiscountSource($game));
        $this->cryOnceTheCostObjectIsDesignated($game, $first);
        $this->cleanup->becomesOutstanding($game, CleanupTrigger::StatusChanged);
        $game->answerSuspendedResolution();

        return $card;
    }

    /**
     * <a id="rendre-pour-payer"></a>
     * **124 / 356.2.a.1 — le contrôleur désigne UN objet ami du Board, et il retourne dans la main
     * de son propriétaire** (task-165, `Legion Quartermaster`, {@see ActivationReturn}).
     *
     * Le jumeau de {@see self::exhaustForCost()} : même arrêt, même garde de siège, et la Game Action
     * est le point de passage unique du *bounce* ({@see ReturnToHand}), qui crie `returned`.
     *
     * **L'objet rendu est NOTÉ** (task-230) comme un objet épuisé ou tué pour payer (`ChainItem` `#lobjet-du-cout`,
     * le troisième genre) : « *the Energy cost of the gear you returned* » (`Spirit of the Forge`) le relit depuis la
     * déclenchée de pose, par le cri qui attend cet objet (`#le-cri-attend-lobjet-du-cout`).
     *
     * @throws TurnRuleViolationException 417.3 / 124 — rien n'attend, pas ce siège, ou pas cet objet
     */
    public function returnForCost(Boardgame $game, int $seatIndex, string $instanceId): CardInstance
    {
        $suspended = $this->assertPayingActivationCost($game, $seatIndex);
        $card = $game->findCard($instanceId);

        if ($card === null
            || $game->locationOf($instanceId) === null
            || $card->controllerIndex() !== $suspended->seatIndex
        ) {
            throw new TurnRuleViolationException(
                sprintf('Rule 124: "%s" is not a friendly object on the board.', $instanceId),
                '124',
                RefusalCode::ActionNotOffered,
            );
        }

        // 357.2 / 355.10.c (task-230) — `ChainItem` `#lobjet-du-cout` : le gear rendu est noté AVANT de quitter le
        // Board, comme l'objet épuisé ou tué pour payer — « *the gear you returned* » (`Spirit of the Forge`).
        $first = $this->recordsTheFirstCostObject($game, $instanceId);
        (new ReturnToHand(new ZoneTransfer()))->perform($game, $card);
        $this->cryOnceTheCostObjectIsDesignated($game, $first);
        $this->cleanup->becomesOutstanding($game, CleanupTrigger::StatusChanged);
        $game->answerSuspendedResolution();

        return $card;
    }

    /**
     * `ChainItem` `#lobjet-du-cout` — note l'objet désigné pour payer sur l'item en finalisation, et rend cet item
     * quand c'est le PREMIER objet que son paiement désigne (la clef n'est écrite qu'une fois), `null` sinon.
     */
    /** `#lacte-du-cout` — l'item qui paie a-t-il DÉCLARÉ une remise (356.2.b.1) dont la source s'épuise avec lui ? */
    private function exhaustsWithItsDiscountSource(Boardgame $game): bool
    {
        $item = $game->chain()->oldestPending();

        return $item !== null && $item->sourceAbilityIndex === null
            && $item->choice(AdditionalCost::Discount->value) === true
            && $this->costs->declaredDiscountExhaustsItsSource($game, $item);
    }

    private function recordsTheFirstCostObject(Boardgame $game, string $instanceId): ?ChainItem
    {
        $item = $game->chain()->oldestPending();

        if ($item === null) {
            return null;
        }

        $first = $item->choice(ChainItem::PAID_DESIGNATION) === null;
        $item->recordPaidDesignation($instanceId);

        return $first ? $item : null;
    }

    /**
     * `#le-cri-attend-lobjet-du-cout` (task-230) — le cri `card_played` d'un PERMANENT dont le play a désigné son
     * premier objet de coût, avec le fait `paid_designation` (`ChainItem::playFacts()`). Une capacité activée n'est
     * pas un play (420), et une carte à `[Show Off]` a déjà crié à sa décision (`#le-cri-attend-le-montre`).
     */
    private function cryOnceTheCostObjectIsDesignated(Boardgame $game, ?ChainItem $item): void
    {
        if ($item === null || !$item->kind->resolvesOnFinalize() || $item->hasDecidedShowOff(0)) {
            return;
        }

        $this->announcePermanentPlayed($game, $item);
    }

    /**
     * <a id="recycler-du-trash"></a>
     * **417.6 — le contrôleur désigne UNE carte de son Trash, et elle est recyclée** (task-156,
     * `Dr. Mundo, Expert`, {@see SuspensionStage::TrashChoice}).
     *
     * Le jumeau de {@see self::recycleForCost()} en RÉSOLUTION : même zone publique (108.2.d), même
     * Game Action (`Recycle::toMainDeck()`), et la garde est ce que l'offre a déjà dit. Une carte à
     * la fois (423.5 lue pour la 417.6) ; la 417.5 mélangerait les trois — ici chacune arrive sous la
     * précédente, l'écart de `EffectExecutor` `#recycler-une-cible`.
     *
     * @throws TurnRuleViolationException 417.6 / 337.1 — rien n'attend, pas ce siège, ou pas cette carte
     */
    public function recycleFromTrash(Boardgame $game, int $seatIndex, string $instanceId): CardInstance
    {
        $suspended = $game->suspendedResolution();

        if ($suspended === null || $suspended->isAnswered() || !$suspended->stage->asksForACardInTrash()) {
            throw new TurnRuleViolationException(
                'Rule 417.6: no resolution is waiting for a card of a trash to be recycled.',
                '417.6',
                RefusalCode::NobodyIsAwaited,
            );
        }

        if ($suspended->seatIndex !== $seatIndex) {
            throw new TurnRuleViolationException(
                sprintf('Rule 417.6: seat %d is not the one recycling from its trash.', $seatIndex),
                '417.6',
                RefusalCode::NotYourSeat,
            );
        }

        $player = $game->player($seatIndex);
        $card = $player->trash->remove($instanceId)
            ?? throw new TurnRuleViolationException(
                sprintf('Rule 417.6: "%s" is not in the trash of seat %d.', $instanceId, $seatIndex),
                '417.6',
                RefusalCode::ActionNotOffered,
            );

        $this->recycleAction->toMainDeck($game, $game->player($card->ownerIndex()), [$card], 'from_trash');
        $game->answerSuspendedResolution();

        return $card;
    }

    /**
     * **359.2.b / 356.4.f.1 — « *If you do, draw 1* », exécuté quand le permanent résout** (task-156,
     * {@see CardAdditionalCost} `#la-consequence-dun-permanent`).
     *
     * `$cardAdditional` n'arrive ici que DÛ — déclaré à l'étape 2 (355.15) ou obligatoire —, donc sa
     * présence EST la réponse à « *if you do* » ; aucun fait n'est relu. Le compilateur ne laisse
     * passer qu'une conséquence qui ne désigne rien, donc elle ne peut pas s'arrêter : un arrêt ici
     * serait une résolution sans item à reprendre, d'où la `LogicException`.
     */
    private function executeAdditionalConsequence(
        Boardgame $game,
        int $seatIndex,
        CardInstance $card,
        ?CardAdditionalCost $cardAdditional,
    ): void {
        if ($cardAdditional?->consequence === null) {
            return;
        }

        $suspendedAt = $this->effects->execute(
            $game,
            $seatIndex,
            $cardAdditional->consequence,
            sourceInstanceId: $card->instanceId,
        );

        if ($suspendedAt !== null) {
            throw new \LogicException('Rule 359.2.b: an additional cost consequence cannot suspend.');
        }
    }

    /**
     * **417.3 / 337.1** — un coût d'activation attend-il bien ce siège ?
     *
     * La copie d'{@see self::assertPredicting()}, avec sa règle, et le garde des DEUX composantes :
     * ce qu'elle vérifie est l'arrêt et le siège, jamais la zone — celle-ci est vérifiée par le
     * RETRAIT chez chaque appelant (`#defausser-pour-payer`).
     *
     * @throws TurnRuleViolationException
     */
    private function assertPayingActivationCost(Boardgame $game, int $seatIndex): SuspendedResolution
    {
        $suspended = $game->suspendedResolution();

        if ($suspended === null
            || $suspended->isAnswered()
            || !$suspended->stage->paysAnActivationCost()
        ) {
            throw new TurnRuleViolationException(
                'Rule 417.3: no ability is waiting for a card to pay its cost.',
                '417.3',
                RefusalCode::NobodyIsAwaited,
            );
        }

        if ($suspended->seatIndex !== $seatIndex) {
            throw new TurnRuleViolationException(sprintf(
                'Rule 417.3: seat %d is activating this ability, not seat %d.',
                $suspended->seatIndex,
                $seatIndex,
            ), '417.3', RefusalCode::NotYourSeat);
        }

        return $suspended;
    }

    /**
     * **417.3 / 403.3 — ce Trash porte-t-il de quoi payer ?**, la garde doublée de l'offre.
     *
     * Elle prend les cartes déjà filtrées par la contrainte, pour la raison qui la met chez
     * {@see ActivationRecycle::payableWith()} : `Game/` ne lit aucun corpus (§7.3), donc le
     * balayage vit dehors et les deux appelants lui posent la même question sur la même liste.
     *
     * @param list<CardInstance> $eligible
     *
     * @throws TurnRuleViolationException
     */
    public function assertRecyclePayable(?ActivationRecycle $recycle, array $eligible): void
    {
        if ($recycle === null || $recycle->payableWith($eligible)) {
            return;
        }

        throw new TurnRuleViolationException(sprintf(
            'Rule 417.3: this trash holds %d of the %d cards this cost recycles.',
            count($eligible),
            $recycle->amount,
        ), '417.3', RefusalCode::CostNotPayable);
    }

    /**
     * **403.3 — cette MAIN porte-t-elle de quoi payer ?**, la garde doublée de l'offre.
     *
     * Le jumeau exact de la précédente, et il cite la **403.3** là où elle cite la 417.3 : le
     * règlement n'écrit la phrase « *the action must be able to be completed for the cost to be
     * paid* » que pour le recyclage, donc une défausse impayable tombe sous la règle générale
     * ({@see ActivationDiscard} `#quatre-cent-deux-trois`). **La 423.4 ne s'applique pas** — elle
     * borne une instruction, jamais un coût.
     *
     * @param list<CardInstance> $eligible
     *
     * @throws TurnRuleViolationException
     */
    public function assertDiscardPayable(?ActivationDiscard $discard, array $eligible): void
    {
        if ($discard === null || $discard->payableWith($eligible)) {
            return;
        }

        throw new TurnRuleViolationException(sprintf(
            'Rule 403.3: this hand holds %d of the %d cards this cost discards.',
            count($eligible),
            $discard->amount,
        ), '403.3', RefusalCode::CostNotPayable);
    }

    /**
     * <a id="prendre-ce-quon-revele"></a>
     * **425.1.a.1 / 414.1 — la carte désignée parmi les regardées est PRÉSENTÉE, puis PRISE.**
     *
     * ```
     * 425.1.    Revealing is the act of presenting a card to all players from a zone that one or
     *           more players do not have access to the information of.
     * 425.1.a.2. Cards remain in the zone they are being Revealed from.
     * 414.1.    Drawing a card takes a single card from a zone and adds it to the player's Hand.
     * ```
     *
     * Le jumeau de `recyclePredicted()` : même garde (la 437.1 nomme le joueur qui exécute, donc le
     * contrôleur de l'item qui résout), même zone, **autre geste**. Les deux cris partent dans
     * l'ordre du texte — « *reveal … and draw it* » —, sans quoi une écoutante de « *when you
     * reveal* » entendrait une carte déjà en main.
     *
     * @throws TurnRuleViolationException 437.1 / 337.1 — rien n'attend, pas ce siège, ou cette
     *                                    carte n'est pas sur le dessus
     */
    public function takeRevealed(Boardgame $game, int $seatIndex, string $instanceId): CardInstance
    {
        $suspended = $this->assertPredicting($game, $seatIndex);
        $player = $game->player($suspended->seatIndex);

        $looked = $player->mainDeck->find($instanceId)
            ?? throw new TurnRuleViolationException(
                sprintf('Rule 425.4.a: "%s" is not among the cards being looked at.', $instanceId),
                '425.4.a',
                RefusalCode::ActionNotOffered,
            );

        // 425.1.a.2 — présentée AVANT de bouger, et depuis la zone où elle est encore — par le passage
        // obligé de toute révélation depuis un deck ({@see RevealFromDeck} `#le-passage-oblige`).
        $this->revealFromDeck->reveal($game, $player->index, [$looked], $suspended->stepIndex);
        // 425.1 / 388.2 (task-191) — `ChainItem` `#la-carte-revelee` : la carte que CETTE résolution
        // révèle, relue par « *Then if you revealed …, do this:* » ({@see \App\Plugin\Riftbound\Game\Effect\StepBinding}).
        $game->topChainItem()?->recordRevealed($suspended->stepIndex, $instanceId);

        $card = $this->drawAction->named($game, $player, $instanceId)
            ?? throw new \LogicException('Rule 414.1: the card was on top a line ago.');

        $game->answerSuspendedResolution();

        return $card;
    }

    /**
     * **437.1.a — « *any number of them* » : le contrôleur garde ce qu'il a vu et la question se ferme.**
     *
     * La seule réponse de ce moteur qui ne désigne rien et referme quand même. Elle est une
     * **réponse** et pas une absence de geste : le journal la consigne dans la même offre que les
     * `choice:`, donc « il n'avait rien à recycler » et « il a choisi de ne rien recycler » restent
     * distinguables après coup.
     *
     * @throws TurnRuleViolationException 437.1 / 337.1 — rien n'attend, ou pas ce siège
     */
    public function keepPredicted(Boardgame $game, int $seatIndex): void
    {
        $this->assertPredicting($game, $seatIndex);
        $game->keepTheRestOfTheSuspendedResolution();
    }

    /**
     * <a id="regarder-avant-de-reveler"></a>
     * **369.1 / 370.1.b / 370.1.c — le regard qu'un Replacement fait précéder une révélation** (task-189,
     * `Void Hatchling`) : la résolution s'arrête AVANT que le site lise les cartes qu'il présentera, sous
     * l'arrêt `predict` de la 437.1 (une carte, garder ou recycler), et la marque `looking` du rang dit à
     * l'énumérateur et à la réponse que c'est un regard et non une prédiction
     * ({@see LookBeforeReveal} `#les-marques`). La reprise revient au même site (`#apres-le-regard`).
     *
     * **Un deck vide ne demande rien** : il n'y a pas de carte du dessus à regarder, la source est notée
     * `kept` et la suivante est demandée — la révélation, elle, ne présentera rien. Rend `true` quand une
     * question est posée.
     */
    private function opensALook(
        Boardgame $game,
        ChainItem $item,
        int $revealer,
        EffectStep $step,
        int $rank,
        bool $replacesTheOpenQuestion = false,
    ): bool {
        while (($source = $this->revealFromDeck->lookFirst($game, $revealer, $rank)) !== null) {
            if (LookBeforeReveal::deckOf($game, $revealer, $step)->count() === 0) {
                $item->choose(LookBeforeReveal::key($rank, $source), LookBeforeReveal::KEPT);

                continue;
            }

            if ($replacesTheOpenQuestion) {
                $game->clearSuspendedResolution();
            }

            $item->choose(LookBeforeReveal::key($rank, $source), LookBeforeReveal::LOOKING);
            $game->suspendResolution(new SuspendedResolution(
                $item->sourceInstanceId(),
                $revealer,
                $rank,
                1,
                SuspensionStage::Predict,
            ));

            return true;
        }

        return false;
    }

    /**
     * **370.1.b / 417 — la carte regardée est recyclée** : elle quitte le dessus du deck d'où le pas
     * révélera (le Rune Deck d'un Reflexive Trigger, 417.1.b) pour son fond, par la Game Action unique
     * du recyclage, et la marque retient laquelle (`LookBeforeReveal` `#le-lot-regarde`).
     *
     * @throws TurnRuleViolationException 437.1 / 337.1 — rien n'attend, pas ce siège, ou pas la carte du dessus
     */
    public function recycleLooked(Boardgame $game, int $seatIndex, string $instanceId, ?EffectStep $step): CardInstance
    {
        $suspended = $this->assertPredicting($game, $seatIndex);
        $item = $game->topChainItem()
            ?? throw new \LogicException('Rule 340.1: a look is open with no item resolving.');
        $deck = LookBeforeReveal::deckOf($game, $suspended->seatIndex, $step);
        $cards = $deck->cards();
        $top = $cards[count($cards) - 1] ?? null;

        if ($top === null || $top->instanceId !== $instanceId) {
            throw new TurnRuleViolationException(
                sprintf('Rule 370.1.b: "%s" is not the top card being looked at.', $instanceId),
                '370.1.b',
                RefusalCode::ActionNotOffered,
            );
        }

        $deck->remove($top->instanceId);
        $owner = $game->player($top->ownerIndex());

        if ($deck === $game->player($suspended->seatIndex)->runeDeck) {
            $this->recycleAction->runeToRuneDeck($game, $owner, $top);
        } else {
            $this->recycleAction->toMainDeck($game, $owner, [$top], 'look');
        }

        LookBeforeReveal::answer($item, $suspended->stepIndex, $top->instanceId);
        $game->answerSuspendedResolution();

        return $top;
    }

    /** **370.1.b — la carte regardée est gardée** : rien ne bouge, la marque le retient. */
    public function keepLooked(Boardgame $game, int $seatIndex): void
    {
        $suspended = $this->assertPredicting($game, $seatIndex);
        $item = $game->topChainItem()
            ?? throw new \LogicException('Rule 340.1: a look is open with no item resolving.');

        LookBeforeReveal::answer($item, $suspended->stepIndex, null);
        $game->keepTheRestOfTheSuspendedResolution();
    }

    /**
     * <a id="le-lot-est-une-question"></a>
     * **425 / 437.1 — le pas DÉSIGNE dans un lot : ou bien il pose la question, ou bien il passe**
     * (task-136).
     *
     * ```
     * 425.1.     Revealing is the act of presenting a card to all players …
     * 420.3.c.   If there are no eligible cards to Play when instructed to Play in this manner,
     *            then nothing happens and resolution continues.
     * ```
     *
     * **Deux sorties, et la seconde n'est pas un silence** : quand aucune carte du lot n'est
     * désignable — le deck est vide, ou le geste est un `play` et le lot ne porte aucune carte jouable
     * ({@see \App\Plugin\Riftbound\Game\Effect\PoolCandidates} `#moins-que-la-carte`) —, il n'y a
     * rien à demander, **mais « *the rest* » reste dû** : la carte écrit « *Then recycle the rest* »
     * hors de son « *you may* ».
     *
     * **La révélation a lieu ICI et pas au rang d'avant** (425.1.a.2) : le regard est FOLDÉ dans ce
     * pas ({@see \App\Plugin\Riftbound\Game\Effect\PoolSelection} `#un-seul-rang`), donc l'instant
     * où les cartes deviennent publiques est celui où la question s'ouvre — après la porte de tête,
     * jamais avant. Un « you may » décliné ne montre rien à personne, ce que la 425.1 exige.
     *
     * @return bool `true` quand la question est posée et que le plateau porte l'arrêt
     */
    private function openPoolSelection(
        Boardgame $game,
        ChainItem $item,
        EffectStep $step,
        int $stepIndex,
        bool $replacesTheOpenQuestion = false,
    ): bool {
        $pool = $step->fromPool ?? throw new \LogicException(
            'Rule 437.1: this step does not select a card from a looked-at pool.',
        );

        if ($pool->holdsForLater) {
            return $this->openHeldPoolSelection($game, $item, $step, $pool, $stepIndex, $replacesTheOpenQuestion);
        }

        $seatIndex = $item->controllerIndex;

        if ($pool->public) {
            // 370.1.c (task-189) — un regard précède la révélation du lot (`#regarder-avant-de-reveler`),
            // posé par le siège qui RÉVÈLE : le propriétaire du deck (`PoolSelection` `#le-lot-dun-autre`).
            $revealer = $pool->deckOf($game, $seatIndex);

            if ($this->opensALook($game, $item, $revealer, $step, $stepIndex, $replacesTheOpenQuestion)) {
                return true;
            }

            $this->revealThePool($game, $seatIndex, $pool, $stepIndex);
        }

        if ($this->poolCandidates->forStep($game, $seatIndex, $step, $item) === []) {
            // 420.3.c — rien à désigner, et la résolution continue ; « *the rest* » reste dû.
            $this->takeTheRestOfThePool($game, $seatIndex, $pool, null);

            return false;
        }

        if ($replacesTheOpenQuestion) {
            // `Boardgame::suspendResolution()` refuse d'en empiler deux : l'arrêt du « you may »
            // vient d'être répondu et cède la place, au MÊME rang
            // ({@see LimitedPlay} `#deux-questions-un-rang`).
            $game->clearSuspendedResolution();
        }

        $game->suspendResolution(new SuspendedResolution(
            $item->sourceInstanceId(),
            $seatIndex,
            $stepIndex,
            // 355.13 — « *You may play ONE* » : une carte, une fois. Ce n'est pas la 423.5.
            1,
            SuspensionStage::Predict,
        ));

        return true;
    }

    /**
     * <a id="chaque-siege-regarde"></a>
     * **437.1 / 303.2.a — « *EACH player looks at the top 5 of their Main Deck, chooses one* »**
     * (`Promising Future`, task-150, ⚖️ n°1 option A) : la question est posée à CHAQUE siège, sur
     * SON deck, dans l'ordre du tour à partir du Turn Player, un siège à la fois et au MÊME rang
     * ({@see LimitedPlay} `#deux-questions-un-rang` — une frame à la fois, jamais deux).
     *
     * Un siège qui a déjà répondu porte sa clef ({@see PoolSelection::heldKey()}) ; un siège dont
     * le lot n'a rien de désignable recycle tout et répond « rien » (420.3.c). `false` quand plus
     * personne n'a de question.
     */
    private function openHeldPoolSelection(
        Boardgame $game,
        ChainItem $item,
        EffectStep $step,
        PoolSelection $pool,
        int $stepIndex,
        bool $replacesTheOpenQuestion,
    ): bool {
        foreach ($this->seatsInTurnOrder($game, $game->turnPlayerIndex()) as $seatIndex) {
            if (array_key_exists(PoolSelection::heldKey($stepIndex, $seatIndex), $item->choices())) {
                continue;
            }

            if ($this->poolCandidates->forStep($game, $seatIndex, $step, $item) === []) {
                // 420.3.c — rien à désigner pour ce siège : le lot part au fond, et il n'a rien à
                // jouer au rang suivant.
                $this->takeTheRestOfThePool($game, $seatIndex, $pool, null);
                $item->choose(PoolSelection::heldKey($stepIndex, $seatIndex), '');

                continue;
            }

            if ($replacesTheOpenQuestion) {
                $game->clearSuspendedResolution();
            }

            // 108.2.a — la question est posée au siège qui REGARDE, et c'est son siège qui la porte
            // (`SuspendedResolution::$seatIndex`, task-97) : le masquage et la politique CPU suivent.
            $game->suspendResolution(new SuspendedResolution(
                $item->sourceInstanceId(),
                $seatIndex,
                $stepIndex,
                1,
                SuspensionStage::Predict,
            ));

            return true;
        }

        return false;
    }

    /**
     * **437.1 — la carte GARDÉE est désignée, le reste part au fond** (`#chaque-siege-regarde`), puis
     * la question passe au siège suivant.
     *
     * @return bool `true` quand un autre siège a désormais la question
     */
    private function holdFromPool(
        Boardgame $game,
        int $seatIndex,
        ChainItem $item,
        EffectStep $step,
        PoolSelection $pool,
        int $stepIndex,
        ?string $instanceId,
    ): bool {
        if ($instanceId === null) {
            // « *chooses one* » n'est pas un « you may » : l'offre ne porte aucun `keep`, et la
            // garde double la liste.
            throw new TurnRuleViolationException(
                'Rule 437.1: this instruction is not optional, so a card must be chosen.',
                '437.1',
                RefusalCode::ActionNotOffered,
            );
        }

        $admitted = array_map(
            static fn (CardInstance $card): string => $card->instanceId,
            $this->poolCandidates->forStep($game, $seatIndex, $step, $item),
        );

        if (!in_array($instanceId, $admitted, true)) {
            throw new TurnRuleViolationException(
                sprintf('Rule 437.1: "%s" is not among the cards being looked at.', $instanceId),
                '437.1',
                RefusalCode::ActionNotOffered,
            );
        }

        $this->takeTheRestOfThePool($game, $seatIndex, $pool, $instanceId);
        $item->choose(PoolSelection::heldKey($stepIndex, $seatIndex), $instanceId);

        if ($this->openHeldPoolSelection($game, $item, $step, $pool, $stepIndex, true)) {
            return true;
        }

        $game->answerSuspendedResolution();

        return false;
    }

    /**
     * **303.2.a — les sièges dans l'ordre du tour, en partant de `$first`.**
     *
     * @return list<int>
     */
    private function seatsInTurnOrder(Boardgame $game, int $first): array
    {
        $count = count($game->players());
        $seats = [];

        for ($i = 0; $i < $count; ++$i) {
            $seats[] = ($first + $i) % $count;
        }

        return $seats;
    }

    /**
     * **355.14.e — ouvrir la répartition, ou la trancher quand elle n'a qu'une réponse.**
     *
     * Les cibles sont celles de la 355.14.b, relues vivantes : une cible partie cesse d'en être une
     * (359.3.e.6). Une seule cible prend TOUT (355.10.d.2), aucune n'en prend rien ; plusieurs
     * ouvrent l'arrêt avec `remaining` = le montant à répartir, Bonus de la 715.3 compris
     * ({@see EffectExecutor::splitTotal()}).
     *
     * **⚠️ Plus de cibles que de dégâts (355.14.h) n'a AUCUN occupant** — un montant constant de
     * N fait désigner au plus N cibles (355.14.c), et rien ne réduit le montant. Le geste de la
     * 355.14.h (le contrôleur choisit lesquelles cessent d'être des cibles) n'est donc pas écrit :
     * les premières désignées sont gardées, un aveu nommé plutôt qu'une question sans occupant.
     *
     * @param string|list<string>             $designated
     * @param array<int, string|list<string>> $targets
     *
     * @return bool `true` quand la question est posée et que le plateau porte l'arrêt
     */
    private function openSplit(
        Boardgame $game,
        ChainItem $item,
        EffectStep $step,
        int $stepIndex,
        string|array $designated,
        array $targets = [],
    ): bool {
        $alive = $this->aliveSplitTargets($game, is_string($designated) ? [$designated] : $designated);

        if ($alive === []) {
            return false;
        }

        $total = $this->effects->splitTotal($game, $item->controllerIndex, $step, $item->instanceId, $alive[0], $targets);

        // 359.3.f.2.a / 418.1.e — rien à répartir (un frappeur parti, une Might à zéro) : rien n'est infligé.
        if ($total < 1) {
            return false;
        }

        // <a id="moins-de-degats-que-de-cibles"></a>
        // 355.14.h / 355.14.h.1 (task-186) — plus de cibles que de dégâts : c'est le CONTRÔLEUR qui
        // dit lesquelles cessent d'être des cibles, en gardant autant de cibles que de dégâts. La
        // question est celle de la répartition elle-même (`splitCeiling()`) : chaque cible gardée
        // reçoit 1, et celles qui ne reçoivent rien quand le montant est épuisé ont cessé d'être
        // des cibles. Elle ne gardait jusqu'ici que les premières désignées, sans rien demander.
        if (count($alive) === 1) {
            $this->effects->dealSplit($game, [$alive[0]->instanceId => $total], $item->controllerIndex);

            return false;
        }

        $game->suspendResolution(new SuspendedResolution(
            $item->sourceInstanceId(),
            $item->controllerIndex,
            $stepIndex,
            $total,
            SuspensionStage::Split,
        ));

        return true;
    }

    /**
     * <a id="repartir"></a>
     * **355.14.e / 355.14.f — une cible reçoit son montant**, et la dernière prend le reste.
     *
     * Le montant est FIGÉ dans la table de l'item (`split:{rang}:{instance}`, 355.15), et
     * `remaining` décroît de ce montant. Chaque cible encore sans montant doit pouvoir en recevoir
     * au moins 1 (355.14.g), donc un montant qui en priverait une est refusé. Quand il n'en reste
     * qu'une, elle reçoit le reste sans question, et TOUTE la répartition est infligée d'un coup —
     * la 340.1 n'ouvre aucune fenêtre entre deux réponses.
     *
     * @param array<int, string|list<string>> $targets les désignations figées, rang par rang
     *
     * @throws TurnRuleViolationException
     */
    public function assignSplit(
        Boardgame $game,
        int $seatIndex,
        ChainItem $item,
        CompiledEffect $effect,
        array $targets,
        string $instanceId,
        int $amount,
    ): void {
        $suspended = $game->suspendedResolution();

        if ($suspended === null || $suspended->isAnswered() || !$suspended->stage->asksForASplit()) {
            throw new TurnRuleViolationException(
                'Rule 355.14.e: no resolution is waiting for damage to be split.',
                '355.14.e',
                RefusalCode::NobodyIsAwaited,
            );
        }

        if ($suspended->seatIndex !== $seatIndex) {
            throw new TurnRuleViolationException(sprintf(
                'Rule 355.14.e: seat %d controls this split, not seat %d.',
                $suspended->seatIndex,
                $seatIndex,
            ), '355.14.e', RefusalCode::NotYourSeat);
        }

        $rank = $suspended->stepIndex;
        $unassigned = $this->unassignedSplitTargets($game, $item, $rank, $targets[$rank] ?? []);
        $ceiling = self::splitCeiling($suspended->remaining, count($unassigned));

        if (!in_array($instanceId, array_map(static fn (CardInstance $card): string => $card->instanceId, $unassigned), true)
            || $amount < 1
            || $amount > $ceiling
        ) {
            throw new TurnRuleViolationException(
                sprintf('Rule 355.14.f: %d damage to "%s" is not a valid part of this split.', $amount, $instanceId),
                '355.14.f',
                RefusalCode::ActionNotOffered,
            );
        }

        $item->choose(self::splitKey($rank, $instanceId), $amount);
        $left = $suspended->remaining - $amount;
        $rest = array_values(array_filter(
            $unassigned,
            static fn (CardInstance $card): bool => $card->instanceId !== $instanceId,
        ));

        $game->clearSuspendedResolution();

        if (count($rest) === 1 && $left > 0) {
            // 355.10.d.2 — la dernière n'a qu'une réponse : le reste.
            $item->choose(self::splitKey($rank, $rest[0]->instanceId), $left);
            $left = 0;
        }

        if ($left === 0) {
            // 355.14.h (task-186) — un montant épuisé : les cibles restées sans part ont cessé
            // d'être des cibles (`#moins-de-degats-que-de-cibles`), et tout est infligé d'un coup.
            $this->effects->dealSplit($game, $this->splitAmountsOf($item, $rank), $item->controllerIndex);
        }

        $game->suspendResolution(new SuspendedResolution(
            $suspended->instanceId,
            $seatIndex,
            $rank,
            $left,
            SuspensionStage::Split,
        ));
    }

    /**
     * Les cibles de ce rang encore SANS montant, vivantes, dans l'ordre de leur désignation.
     *
     * @param string|list<string> $designated
     *
     * @return list<CardInstance>
     */
    public function unassignedSplitTargets(Boardgame $game, ChainItem $item, int $rank, string|array $designated): array
    {
        return array_values(array_filter(
            $this->aliveSplitTargets($game, is_string($designated) ? [$designated] : $designated),
            static fn (CardInstance $card): bool => $item->choice(self::splitKey($rank, $card->instanceId)) === null,
        ));
    }

    /**
     * **355.14.f / 355.14.g / 355.14.h.1 — la plus grosse part qu'une cible puisse recevoir** : ce qui
     * reste, moins 1 pour chaque autre cible qui en recevra encore — et il n'y en a pas plus que de
     * dégâts restants (`#moins-de-degats-que-de-cibles`). Lue par la validation ET par l'offre.
     */
    public static function splitCeiling(int $remaining, int $unassigned): int
    {
        return $remaining - (min($unassigned, $remaining) - 1);
    }

    public static function splitKey(int $rank, string $instanceId): string
    {
        return sprintf('split:%d:%s', $rank, $instanceId);
    }

    /**
     * @param list<string> $designated
     *
     * @return list<CardInstance>
     */
    private function aliveSplitTargets(Boardgame $game, array $designated): array
    {
        $alive = [];

        foreach ($designated as $instanceId) {
            $card = $game->findCard($instanceId);

            if ($card !== null && $card->zone()->isOnBoard()) {
                $alive[] = $card;
            }
        }

        return $alive;
    }

    /** @return array<string, int> */
    private function splitAmountsOf(ChainItem $item, int $rank): array
    {
        $prefix = sprintf('split:%d:', $rank);
        $amounts = [];

        foreach ($item->choices() as $key => $value) {
            if (str_starts_with((string) $key, $prefix) && is_int($value)) {
                $amounts[substr((string) $key, strlen($prefix))] = $value;
            }
        }

        return $amounts;
    }

    /**
     * <a id="chaque-siege-designe"></a>
     * **412.1 / 355.10.e / 303.2.a — « *Each player kills one of their units* »** (`Cull the Weak`,
     * task-154) : la question est posée à CHAQUE siège, dans l'ordre du tour à partir du Turn
     * Player, un siège à la fois et au MÊME rang (la forme de `#chaque-siege-regarde`).
     *
     * Un siège qui a répondu porte sa clef ({@see EachSeatDesignation::key()}) ; un siège qui ne
     * contrôle rien d'éligible répond « rien » sans qu'on lui demande (359.3.e.11). Quand plus
     * personne n'a de question, les objets désignés meurent ENSEMBLE (429) et `false` est rendu.
     *
     * @return bool `true` quand un siège a la question et que le plateau porte l'arrêt
     */
    private function openEachSeatDesignation(
        Boardgame $game,
        ChainItem $item,
        EffectStep $step,
        int $stepIndex,
        bool $replacesTheOpenQuestion,
    ): bool {
        // `EachSeatKeepsInstruction` `#garder-le-reste` (task-162) — chaque siège GARDE, le reste subit.
        if ($step->effect instanceof EachSeatKeepsInstruction) {
            return $this->openEachSeatKeeping($game, $item, $step->effect, $stepIndex, $replacesTheOpenQuestion);
        }

        $requirement = $step->eachSeatDesignates
            ?? throw new \LogicException('Rule 412.1: this step is not designated by each player.');
        $eachSeat = $this->eachSeat
            ?? throw new \LogicException('Rule 412.1: no reader of what each player may designate.');
        $order = $this->seatsInTurnOrder($game, $this->firstOfEachSeat($game, $item, $step));

        // 359.3.e.6 (task-231, ⚖️ n°3 en A) — « *to my battlefield* » quand la source n'est sur AUCUN Battlefield (à la
        // Base, ou partie) : l'information est indisponible, l'instruction est IGNORÉE, et personne n'est interrogé.
        if ($step->effect === ExecutableEffect::Move && $step->derivesLocationFromSource
            && !str_starts_with((string) $game->locationOf($item->sourceInstanceId()), ZoneId::Battlefield->value . ':')
        ) {
            return false;
        }

        // `EffectStep` `#les-autres-choisissent` (task-161) — « *each OTHER player* » : le contrôleur
        // ne désigne rien.
        // `EffectStep` `#les-adversaires-designent` (task-185) — « *each OPPONENT* », « *the defender* » ;
        // `#le-controleur-exempte` — « *If you paid my additional cost, you don't kill a unit this way* »,
        // lu sur la charge utile du fait qui a fait partir la capacité.
        if ($step->othersChooseForTheController || $step->onlyOpponentsDesignate
            || $step->controllerExemptWhen?->isSatisfiedBy($game, $item->controllerIndex, $item->sourceInstanceId(), $item->facts) === true
        ) {
            $order = array_values(array_filter(
                $order,
                static fn (int $seat): bool => $seat !== $item->controllerIndex,
            ));
        }

        foreach ($order as $seatIndex) {
            if (array_key_exists(EachSeatDesignation::key($stepIndex, $seatIndex), $item->choices())) {
                continue;
            }

            $viewpoint = self::eachSeatViewpoint($item, $step, $stepIndex, $game);

            if ($eachSeat->candidates($game, $seatIndex, $requirement, ...$viewpoint) === []) {
                $item->choose(EachSeatDesignation::key($stepIndex, $seatIndex), '');

                continue;
            }

            if ($replacesTheOpenQuestion) {
                $game->clearSuspendedResolution();
            }

            $game->suspendResolution(new SuspendedResolution(
                $item->sourceInstanceId(),
                $seatIndex,
                $stepIndex,
                1,
                SuspensionStage::EachSeatChoice,
            ));

            return true;
        }

        // 429 — une instruction, un instant : les objets désignés meurent ensemble, dans l'ordre
        // des sièges, une fois le dernier passé. Un objet parti entre-temps est ignoré (359.3.e.6).
        // 124.1 — ou retournent ensemble à la main de leur propriétaire (`Whirlwind`, task-155).
        foreach ($order as $seatIndex) {
            $designated = $item->choice(EachSeatDesignation::key($stepIndex, $seatIndex));
            $card = is_string($designated) && $designated !== '' ? $game->findCard($designated) : null;

            // 423.1.a / 412.1 (task-198) — « *Each player discards 1* » (`Minah Swiftfoot`) : chaque siège
            // défausse la carte qu'il a désignée dans SA main, si elle y est encore (359.3.e.6).
            if ($step->effect === ExecutableEffect::Discard) {
                if ($card !== null && $game->player($seatIndex)->hand->find($card->instanceId) !== null) {
                    $this->discardAction->fromHand($game, $seatIndex, $card->instanceId);
                }

                continue;
            }

            if ($card === null || $game->locationOf($card->instanceId) === null) {
                continue;
            }

            // 359.3.f.1 (task-231) — « *They must move a unit they control to my battlefield* » (`Angler Wyrm`).
            if ($step->effect === ExecutableEffect::Move && $step->derivesLocationFromSource) {
                $this->effects->moveDesignatedToTheSource($game, $card, $item->sourceInstanceId(), $item->controllerIndex);

                continue;
            }

            // 421.1 (task-192) — « *They move a unit they control to the same battlefield* » (`Call to
            // Battle`, `EffectExecutor` `#un-siege-deplace-le-sien`).
            if ($step->effect === ExecutableEffect::Move && $step->movesToLocationOfStep !== null) {
                $designatedThere = $item->choice('target:' . $step->movesToLocationOfStep);
                $this->effects->moveDesignatedByASeat($game, $card, is_string($designatedThere) ? $designatedThere : null, $item->controllerIndex);

                continue;
            }

            $step->effect === ExecutableEffect::Return
                ? (new ReturnToHand(new ZoneTransfer()))->perform($game, $card)
                : $this->kill->byInstruction($game, $card);
        }

        return false;
    }

    /**
     * <a id="chaque-siege-garde"></a>
     * **412.1 / 355.10.e / 303.2.a — « *Each player chooses 2 units, … Recycle the rest* »**
     * (`Divine Judgment`, `Cataclysmic Duel`, task-162) : la question de CHAQUE siège, dans l'ordre du
     * tour à partir du Turn Player, une population puis l'autre, un objet à la fois
     * ({@see EachSeatDesignation::keepingQuestion()}). Quand plus personne n'a de question, le
     * complément subit l'action du pas, ENSEMBLE (`#le-reste-ensemble`) et `false` est rendu.
     *
     * @return bool `true` quand un siège a la question et que le plateau porte l'arrêt
     */
    private function openEachSeatKeeping(
        Boardgame $game,
        ChainItem $item,
        EachSeatKeepsInstruction $keeps,
        int $stepIndex,
        bool $replacesTheOpenQuestion,
    ): bool {
        $eachSeat = $this->eachSeat
            ?? throw new \LogicException('Rule 412.1: no reader of what each player may designate.');
        $question = $eachSeat->keepingQuestion($game, $item, $keeps, $stepIndex);

        if ($question !== null) {
            if ($replacesTheOpenQuestion) {
                $game->clearSuspendedResolution();
            }

            $game->suspendResolution(new SuspendedResolution(
                $item->sourceInstanceId(),
                $question['seatIndex'],
                $stepIndex,
                $question['remaining'],
                SuspensionStage::EachSeatChoice,
            ));

            return true;
        }

        $this->performOnTheRest($game, $item, $stepIndex, $keeps->rest, $eachSeat->theRest($game, $item, $keeps, $stepIndex));

        // 417.5.a (task-175) — des runes de domaines différents attendent l'ordre de leur propriétaire
        // (`#lordre-des-runes`) : l'arrêt REMPLACE celui de la dernière garde, au même rang.
        return $this->openRuneOrder($game, $item, $stepIndex, $replacesTheOpenQuestion);
    }

    /**
     * <a id="le-reste-ensemble"></a>
     * **429 / 417 — le complément subit l'action, en UNE instruction** (`#chaque-siege-garde`).
     *
     * Un `kill` passe par la mort par instruction, objet après objet dans l'ordre des sièges (la forme
     * de `#chaque-siege-designe`). Un `recycle` rend chaque carte sous le deck de son PROPRIÉTAIRE
     * (417.1.c) : les runes sous le Rune Deck (417.1.b, 161.2.b), le reste — le Board et la main —
     * sous le Main Deck, EN UNE FOIS par propriétaire (417.5, l'ordre aléatoire d'un seul acte).
     * **Les runes d'un propriétaire suivent la 417.5.a** (task-175) : de domaines différents, elles
     * restent à la Base et leur ORDRE est demandé (`#lordre-des-runes`) ; d'un seul domaine, elles
     * passent sous le Rune Deck dans l'ordre de la Base — aucune différence observable, aucune question
     * (⚖️ n°2, option A).
     *
     * @param list<CardInstance> $rest
     */
    private function performOnTheRest(Boardgame $game, ChainItem $item, int $stepIndex, ExecutableEffect $action, array $rest): void
    {
        $eachSeat = $this->eachSeat
            ?? throw new \LogicException('Rule 412.1: no reader of what each player may designate.');

        if ($action === ExecutableEffect::Kill) {
            foreach ($rest as $card) {
                if ($game->locationOf($card->instanceId) !== null) {
                    $this->kill->byInstruction($game, $card);
                }
            }

            return;
        }

        $toMainDeck = [];
        $runes = [];

        foreach ($rest as $card) {
            $zone = null;

            foreach ($game->allZones() as $candidate) {
                if ($candidate->contains($card->instanceId)) {
                    $zone = $candidate;

                    break;
                }
            }

            if ($zone === null) {
                continue;
            }

            if ($eachSeat->isRune($card)) {
                $runes[$card->ownerIndex()][] = $card;

                continue;
            }

            $zone->remove($card->instanceId);
            $toMainDeck[$card->ownerIndex()][] = $card;
        }

        foreach ($toMainDeck as $ownerIndex => $cards) {
            $this->recycleAction->toMainDeck($game, $game->player($ownerIndex), $cards, 'each_seat_keeps');
        }

        foreach ($runes as $ownerIndex => $owned) {
            if ($eachSeat->sameDomains($owned)) {
                $this->recycleRunes($game, $owned);

                continue;
            }

            $item->replaceWorkingChoice(
                self::runeOrderKey($stepIndex, $ownerIndex),
                array_map(static fn (CardInstance $rune): string => $rune->instanceId, $owned),
            );
        }
    }

    /**
     * <a id="lordre-des-runes"></a>
     * **417.5.a — « *in the order of their owner's choosing* »** (task-175, schéma 1.70) : les runes
     * d'un propriétaire, de domaines différents, attendent à sa Base sous la clef de travail du rang
     * ({@see self::runeOrderKey()}) ; il désigne celle qui passe sous son Rune Deck, puis la suivante
     * passe SOUS elle. Dès que celles qui restent sont d'un seul domaine, elles suivent sans question.
     * Les propriétaires sont interrogés dans l'ordre des sièges ; `false` quand personne n'a plus rien
     * à ordonner.
     */
    private function openRuneOrder(Boardgame $game, ChainItem $item, int $stepIndex, bool $replacesTheOpenQuestion): bool
    {
        $eachSeat = $this->eachSeat
            ?? throw new \LogicException('Rule 412.1: no reader of what each player may designate.');

        foreach ($game->players() as $ownerIndex => $player) {
            $waiting = self::runesWaiting($game, $item, $stepIndex, $ownerIndex);

            if ($waiting === []) {
                continue;
            }

            if ($eachSeat->sameDomains($waiting)) {
                $this->recycleRunes($game, $waiting);
                $item->replaceWorkingChoice(self::runeOrderKey($stepIndex, $ownerIndex), null);

                continue;
            }

            if ($replacesTheOpenQuestion) {
                $game->clearSuspendedResolution();
            }

            $game->suspendResolution(new SuspendedResolution(
                $item->sourceInstanceId(),
                $ownerIndex,
                $stepIndex,
                count($waiting) - 1,
                SuspensionStage::RuneOrder,
            ));

            return true;
        }

        return false;
    }

    /**
     * **417.5.a — le propriétaire désigne la rune qui passe sous son Rune Deck maintenant**
     * (`#lordre-des-runes`), et la question passe à la suivante, ou se referme.
     *
     * @throws TurnRuleViolationException 417.5.a / 337.1 — rien n'attend, pas ce siège, ou pas cette rune
     */
    public function orderRecycledRune(Boardgame $game, int $seatIndex, string $instanceId): CardInstance
    {
        $suspended = $game->suspendedResolution();
        $item = $game->topChainItem();

        if ($suspended === null || $item === null || $suspended->isAnswered() || !$suspended->stage->asksForARuneOrder()) {
            throw new TurnRuleViolationException('Rule 417.5.a: no recycled runes are waiting for their order.', '417.5.a', RefusalCode::NobodyIsAwaited);
        }

        if ($suspended->seatIndex !== $seatIndex) {
            throw new TurnRuleViolationException(sprintf('Rule 417.5.a: seat %d does not own these runes.', $seatIndex), '417.5.a', RefusalCode::NotYourSeat);
        }

        $waiting = self::runesWaiting($game, $item, $suspended->stepIndex, $seatIndex);
        $rune = null;

        foreach ($waiting as $candidate) {
            $rune = $candidate->instanceId === $instanceId ? $candidate : $rune;
        }

        if ($rune === null) {
            throw new TurnRuleViolationException(sprintf('Rule 417.5.a: "%s" is not a rune waiting to be recycled.', $instanceId), '417.5.a', RefusalCode::ActionNotOffered);
        }

        $this->recycleRunes($game, [$rune]);
        $left = array_values(array_filter(
            array_map(static fn (CardInstance $card): string => $card->instanceId, $waiting),
            static fn (string $id): bool => $id !== $instanceId,
        ));
        $item->replaceWorkingChoice(self::runeOrderKey($suspended->stepIndex, $seatIndex), $left === [] ? null : $left);

        if (!$this->openRuneOrder($game, $item, $suspended->stepIndex, true)) {
            $game->keepTheRestOfTheSuspendedResolution();
        }

        return $rune;
    }

    /**
     * `#lordre-des-runes` — les runes de ce propriétaire qui attendent encore, dans l'ordre retenu ;
     * une rune partie entre-temps est ignorée (359.3.e.6).
     *
     * @return list<CardInstance>
     */
    public static function runesWaiting(Boardgame $game, ChainItem $item, int $stepIndex, int $ownerIndex): array
    {
        $ids = $item->choice(self::runeOrderKey($stepIndex, $ownerIndex));
        $runes = [];

        foreach (is_array($ids) ? $ids : [] as $id) {
            $rune = is_string($id) ? $game->player($ownerIndex)->base->find($id) : null;

            if ($rune !== null) {
                $runes[] = $rune;
            }
        }

        return $runes;
    }

    /** `#lordre-des-runes` — la clef de travail des runes d'un propriétaire à ce rang. */
    public static function runeOrderKey(int $stepIndex, int $ownerIndex): string
    {
        return sprintf('rune_order:%d:%d', $stepIndex, $ownerIndex);
    }

    /**
     * 417.1.b / 161.2.b — ces runes passent sous le Rune Deck de leur propriétaire, dans cet ordre.
     *
     * @param list<CardInstance> $runes
     */
    private function recycleRunes(Boardgame $game, array $runes): void
    {
        foreach ($runes as $rune) {
            foreach ($game->allZones() as $zone) {
                if ($zone->contains($rune->instanceId)) {
                    $zone->remove($rune->instanceId);

                    break;
                }
            }

            $this->recycleAction->runeToRuneDeck($game, $game->player($rune->ownerIndex()), $rune);
        }
    }

    /**
     * `EffectStep` `#les-autres-choisissent` — d'où se lit la population d'un siège qui désigne : son
     * propre point de vue, ou celui du contrôleur du sort sans les objets déjà désignés à ce rang.
     *
     * 359.3.f.1 (task-185) — « *one of their units HERE* » (`Atakhan`) : la source dont la Location
     * borne la population, quand la clause le dit ({@see EachSeatDesignation} `#ici`).
     *
     * 355.4.a / 448.1 (task-192) — « *move a unit they control to the same battlefield* » (`Call to
     * Battle`) : une unité déjà à la destination n'a pas de Move légal, donc elle n'est pas offerte
     * (`awayFrom`, la Location de l'objet que le rang de destination a désigné).
     *
     * @return array{describedFor: int|null, alreadyChosen: list<string>, nearSource: string|null, awayFrom: string|null}
     */
    public static function eachSeatViewpoint(ChainItem $item, EffectStep $step, int $stepIndex, ?Boardgame $game = null): array
    {
        $nearSource = $step->eachSeatDesignates?->atSourceLocation === true ? $item->sourceInstanceId() : null;
        $there = $step->movesToLocationOfStep === null
            ? null
            : $item->choice(ChainItem::TARGET_CHOICE_PREFIX . ':' . $step->movesToLocationOfStep);
        $awayFrom = is_string($there) ? $game?->locationOfDesignated($there) : null;

        // 359.3.f.1 (task-231) — « *to my battlefield* » (`Angler Wyrm`) : une unité déjà à la case de la SOURCE n'a pas
        // de Move légal (448.1), la stance de « *the same battlefield* ».
        if ($step->effect === ExecutableEffect::Move && $step->eachSeatDesignates !== null && $step->derivesLocationFromSource) {
            $awayFrom = $game?->locationOf($item->sourceInstanceId());
        }

        return $step->othersChooseForTheController
            ? [
                'describedFor' => $item->controllerIndex,
                'alreadyChosen' => EachSeatDesignation::chosenAt($item->choices(), $stepIndex),
                'nearSource' => $nearSource,
                'awayFrom' => $awayFrom,
            ]
            : ['describedFor' => null, 'alreadyChosen' => [], 'nearSource' => $nearSource, 'awayFrom' => $awayFrom];
    }

    /**
     * **303.2.a — le premier siège à désigner** : le Turn Player, sauf « *Starting with the next
     * player* » (`Whirlwind`), qui part du joueur qui SUIT le contrôleur (`EffectStep`
     * `#en-partant-du-suivant`).
     */
    private function firstOfEachSeat(Boardgame $game, ChainItem $item, EffectStep $step): int
    {
        return $step->startsWithNextPlayer
            ? ($item->controllerIndex + 1) % count($game->players())
            : $game->turnPlayerIndex();
    }

    /**
     * **412.1 — le siège attendu désigne l'objet qu'il tue** (`#chaque-siege-designe`), puis la
     * question passe au siège suivant ; le dernier fait mourir l'ensemble.
     *
     * @return bool `true` quand un autre siège a désormais la question
     *
     * @throws TurnRuleViolationException 412.1 — rien n'attend, pas ce siège, ou pas cet objet
     */
    public function designateForEachSeat(
        Boardgame $game,
        int $seatIndex,
        EffectStep $step,
        string $instanceId,
    ): bool {
        $suspended = $game->suspendedResolution();

        if ($suspended === null || $suspended->isAnswered() || !$suspended->stage->asksEachSeatToChoose()) {
            throw new TurnRuleViolationException(
                'Rule 412.1: no resolution is waiting for each player to designate.',
                '412.1',
                RefusalCode::NobodyIsAwaited,
            );
        }

        if ($suspended->seatIndex !== $seatIndex) {
            throw new TurnRuleViolationException(sprintf(
                'Rule 412.1: seat %d is designating, not seat %d.',
                $suspended->seatIndex,
                $seatIndex,
            ), '412.1', RefusalCode::NotYourSeat);
        }

        // `#chaque-siege-garde` (task-162) — la réponse d'un siège qui GARDE.
        if ($step->effect instanceof EachSeatKeepsInstruction) {
            return $this->keepForEachSeat($game, $seatIndex, $step->effect, $suspended->stepIndex, $instanceId);
        }

        $requirement = $step->eachSeatDesignates
            ?? throw new \LogicException('Rule 412.1: this step is not designated by each player.');
        $eachSeat = $this->eachSeat
            ?? throw new \LogicException('Rule 412.1: no reader of what each player may designate.');
        $item = $game->topChainItem()
            ?? throw new \LogicException('Rule 340.1: there is no Chain Item to resolve.');
        $admitted = array_map(
            static fn (CardInstance $card): string => $card->instanceId,
            $eachSeat->candidates(
                $game,
                $seatIndex,
                $requirement,
                ...self::eachSeatViewpoint($item, $step, $suspended->stepIndex, $game),
            ),
        );

        // 412.1 — « *each player MAY* » : répondre « rien » est une réponse (`EffectStep`
        // `#chaque-siege-peut`), la clef vide que la 359.3.e.11 écrit déjà pour un siège sans objet.
        if ($step->eachSeatMay) {
            $admitted[] = '';
        }

        if (!in_array($instanceId, $admitted, true)) {
            throw new TurnRuleViolationException(
                sprintf('Rule 412.1: "%s" is not an object this player controls and may designate.', $instanceId),
                '412.1',
                RefusalCode::ActionNotOffered,
            );
        }

        $item->choose(EachSeatDesignation::key($suspended->stepIndex, $seatIndex), $instanceId);

        if ($this->openEachSeatDesignation($game, $item, $step, $suspended->stepIndex, true)) {
            return true;
        }

        $game->answerSuspendedResolution();

        return false;
    }

    /**
     * <a id="nouveaux-choix"></a>
     * **751 / 752.1 / 753 — les choix de l'item désigné sont défaits, puis TOUS refaits par son
     * contrôleur** ({@see NewChoicesInstruction} `#un-arret-par-rang`).
     *
     * Les choix d'origine sont gardés sur l'item qui RÉSOUT (`formerKey()`) pour être repris si
     * l'instruction est niée (753.2) ; le lecteur du plugin prend d'office une réponse unique. Quand
     * plus rien n'est à demander, toutes les cibles crient `chosen` (754) — rien ne crie sur une
     * instruction niée — et `false` est rendu. Un item sorti de la Chain n'est plus refait (359.3.e.6).
     *
     * @param array<int, string|list<string>> $targets 355.15 — les cibles figées de l'item qui résout
     *
     * @return bool `true` quand une question reste et que le plateau porte l'arrêt
     */
    private function openNewChoices(
        Boardgame $game,
        ChainItem $item,
        NewChoicesInstruction $instruction,
        int $stepIndex,
        array $targets,
    ): bool {
        $reader = $this->newChoices
            ?? throw new \LogicException('Rule 751: no reader of what a new choice may be.');
        $named = $targets[$instruction->ofStep] ?? null;
        $subject = null;

        foreach (is_string($named) ? $game->chain()->items() : [] as $candidate) {
            if ($candidate->instanceId === $named && $candidate !== $item && !$candidate->isPending()) {
                $subject = $candidate;
            }
        }

        if ($subject === null) {
            return false;
        }

        // 752.1 (task-175) — les MODES se refont aussi : ils partent avec les cibles, et le lecteur
        // repose d'office ceux qui n'ont qu'une réponse (`RiftboundTargetChoice` `#refaire-le-mode`).
        $former = [...$subject->forgetTargets(), ...$subject->forgetModes()];
        $item->choose(NewChoicesInstruction::subjectKey($stepIndex), $subject->instanceId);
        $item->choose(NewChoicesInstruction::formerKey($stepIndex), $former);

        $settled = $reader->settle($game, $subject, $former);

        if ($settled === NewChoicesSettlement::Asking) {
            $game->suspendResolution(new SuspendedResolution(
                $item->sourceInstanceId(),
                $subject->controllerIndex,
                $stepIndex,
                1,
                SuspensionStage::NewChoices,
            ));

            return true;
        }

        if ($settled === NewChoicesSettlement::Made) {
            self::announceNewTargets($game, $subject);
        }

        return false;
    }

    /**
     * `#le-sous-ensemble` — le rang est défait et la question posée, ou `false` quand le lecteur a
     * pris la seule réponse possible d'office.
     */
    private function openSubset(Boardgame $game, ChainItem $item, int $rank): bool
    {
        $reader = $this->newChoices
            ?? throw new \LogicException('Rule 355.11.b: no reader of what a subset may be.');

        $item->choose(ChainItem::subsetKey($rank), $item->forgetTargetsAt($rank));

        if (!$reader->settleSubset($game, $item, $rank)) {
            return false;
        }

        $game->suspendResolution(new SuspendedResolution(
            $item->sourceInstanceId(),
            $item->controllerIndex,
            $rank,
            1,
            SuspensionStage::Subset,
        ));

        return true;
    }

    /**
     * Les désignations d'un rang, dans l'ordre de leurs ordinaux (355.13).
     *
     * @return list<string>
     */
    private static function designationsAt(ChainItem $item, int $rank): array
    {
        $found = [];

        foreach ($item->choices() as $key => $value) {
            $key = (string) $key;
            $prefix = ChainItem::TARGET_CHOICE_PREFIX . ':';

            if (!is_string($value) || !str_starts_with($key, $prefix)) {
                continue;
            }

            [$at, $ordinal] = ChainItem::rankAndOrdinal(substr($key, strlen($prefix)));

            if ($at === $rank) {
                $found[$ordinal] = $value;
            }
        }

        ksort($found);

        return array_values($found);
    }

    /**
     * **754 — chaque cible des nouveaux choix crie `chosen`**, la forme de la finalisation (`ChainProcess`
     * `#le-choix-est-un-fait`) — « *even if it previously targeted the same Game Object* ».
     */
    public static function announceNewTargets(Boardgame $game, ChainItem $subject): void
    {
        $facts = EventFacts::none()->with(EventFact::CauseKind, $subject->kind->value);

        foreach ($subject->chosenTargets() as $chosen) {
            $where = $game->locationOf($chosen);
            $game->emit(new EmittedEvent(
                GameEvent::Chosen,
                $subject->controllerIndex,
                $chosen,
                facts: $where === null ? $facts : $facts->with(EventFact::ChosenAt, $where),
            ));
        }
    }

    /**
     * **412.1 — le siège attendu garde un objet** (`#chaque-siege-garde`) ; la question passe à la
     * suivante, et la dernière fait subir le reste.
     *
     * @throws TurnRuleViolationException 412.1 — pas un objet que ce siège peut garder ici
     */
    private function keepForEachSeat(
        Boardgame $game,
        int $seatIndex,
        EachSeatKeepsInstruction $keeps,
        int $stepIndex,
        string $instanceId,
    ): bool {
        $eachSeat = $this->eachSeat
            ?? throw new \LogicException('Rule 412.1: no reader of what each player may designate.');
        $item = $game->topChainItem()
            ?? throw new \LogicException('Rule 340.1: there is no Chain Item to resolve.');
        $question = $eachSeat->keepingQuestion($game, $item, $keeps, $stepIndex);
        $admitted = array_map(
            static fn (CardInstance $card): string => $card->instanceId,
            $question['candidates'] ?? [],
        );

        if ($question === null || $question['seatIndex'] !== $seatIndex || !in_array($instanceId, $admitted, true)) {
            throw new TurnRuleViolationException(
                sprintf('Rule 412.1: "%s" is not an object this player may keep here.', $instanceId),
                '412.1',
                RefusalCode::ActionNotOffered,
            );
        }

        $kept = EachSeatKeepsInstruction::keptAt($item->choices(), $stepIndex, $seatIndex, $question['population']);
        $item->choose(
            EachSeatKeepsInstruction::keptKey($stepIndex, $seatIndex, $question['population'], count($kept)),
            $instanceId,
        );

        if ($this->openEachSeatKeeping($game, $item, $keeps, $stepIndex, true)) {
            return true;
        }

        $game->answerSuspendedResolution();

        return false;
    }

    /**
     * <a id="reveler-jusqua"></a>
     * **432.1.c / 425 / 420.3 — « *Reveal cards from the top of your Main Deck until you reveal a
     * unit. Play it, ignoring its cost, and recycle the rest.* »** (`Dazzling Aurora`, task-154).
     *
     * Le lot est présenté (425.1), le reste part au fond (417.5, AVANT la prise pour la raison de
     * `#le-reste-du-lot`), puis la carte qui a arrêté la révélation est jouée par le Process of Play
     * de la 420.3. **Aucune question n'est posée** : la seule candidate du lot est la dernière
     * carte révélée, et une question à réponse unique ne se pose pas. Un deck sans unité est révélé
     * en entier puis recyclé, et le `play` est ignoré (432.1.c.1).
     *
     * @param array<int, string> $targets 355.15 — les cibles figées, telles que la boucle les lit
     *
     * @return bool `true` quand la carte jouée demande une case (355.2.a) et que le plateau porte l'arrêt
     */
    private function revealUntil(
        Boardgame $game,
        ChainItem $item,
        CompiledEffect $effect,
        int $stepIndex,
        array $targets,
    ): bool {
        $step = $effect->steps[$stepIndex];
        $pool = $step->fromPool ?? throw new \LogicException('Rule 432.1.c: this step reveals no pool.');
        $seatIndex = $item->controllerIndex;

        // 370.1.c (task-189) — « *reveal until* » est UN événement (`LookBeforeReveal` `#les-marques`) :
        // un regard le précède, puis le lot se lit sur le deck tel qu'il est devenu.
        if ($this->opensALook($game, $item, $pool->deckOf($game, $seatIndex), $step, $stepIndex)) {
            return true;
        }

        $this->revealThePool($game, $seatIndex, $pool, $stepIndex);
        $taken = $this->poolCandidates->forStep($game, $seatIndex, $step, $item)[0] ?? null;
        $this->takeTheRestOfThePool($game, $seatIndex, $pool, $taken?->instanceId);

        if ($taken === null) {
            return false;
        }

        $item->choose(ChainItem::TARGET_CHOICE_PREFIX . ':' . $stepIndex, $taken->instanceId);
        $targets[$stepIndex] = $taken->instanceId;

        return $this->limitedPlay($game, $item, $effect, $stepIndex, $targets);
    }

    /**
     * **425.1 — présenter les N cartes du lot**, un cri pour toutes (la forme de
     * `EffectExecutor::reveal()`, dont c'est la même action).
     */
    private function revealThePool(Boardgame $game, int $seatIndex, PoolSelection $pool, int $rank): void
    {
        // Le dessus du deck est la FIN de la liste, lue à l'envers : le MÊME ordre de REGARD que
        // `EffectExecutor::reveal()` et que les candidates de l'énumérateur
        // ({@see \App\Plugin\Riftbound\Game\Effect\PoolCandidates} `#le-dessus-dabord`).
        // `PoolSelection` `#le-lot-dun-autre` — c'est le propriétaire du deck qui révèle (425.1).
        $deck = $pool->deckOf($game, $seatIndex);
        $size = $this->poolCandidates->sizeOf($game, $seatIndex, $pool);
        // Un deck vide ne crie pas ({@see RevealFromDeck} `#une-fois-pour-n-cartes`).
        $this->revealFromDeck->reveal($game, $deck, $this->poolCandidates->lookedAt($game, $deck, $size), $rank);
    }

    /**
     * <a id="le-reste-du-lot"></a>
     * **417 / 414 — ce que la carte fait des cartes du lot qu'on n'a PAS prises.**
     *
     * ```
     * 417.5. If 2 or more cards are Recycled to the Main Deck simultaneously, they are placed on
     *        the bottom of that deck in a random order.
     * ```
     *
     * **Il est appelé AVANT que la carte prise quitte le deck**, et c'est ce qui rend « le reste »
     * exact : le lot est le préfixe des N cartes du dessus, donc retirer la prise d'abord ferait
     * entrer dans le compte une (N+1)ᵉ carte que personne n'a regardée
     * ({@see \App\Plugin\Riftbound\Game\Effect\PoolCandidates} `#jamais-deux-listes`).
     */
    private function takeTheRestOfThePool(
        Boardgame $game,
        int $seatIndex,
        PoolSelection $pool,
        ?string $taken,
    ): void {
        // `PoolSelection` `#le-lot-dun-autre` — le reste retourne au deck d'où il vient (417.1.c).
        $player = $game->player($pool->deckOf($game, $seatIndex));
        $rest = $this->poolCandidates->rest($game, $seatIndex, $pool, $taken);

        if ($rest === []) {
            return;
        }

        if ($pool->rest === PoolRest::Draw) {
            // 414.1 — « *Draw any you did not play this way* » (`Void Rush`). Une par une et par
            // leur nom : ce ne sont pas « les N du dessus », ce sont CELLES du lot.
            foreach ($rest as $card) {
                $this->drawAction->named($game, $player, $card->instanceId);
            }

            return;
        }

        // 124 (task-200) — « *Put the rest into your trash* » (`PoolRest` `#au-trash`).
        if ($pool->rest === PoolRest::Trash) {
            foreach ($rest as $card) {
                $this->placeInZoneAction->perform($game, $card, PlacementDestination::Trash);
            }

            return;
        }

        foreach ($rest as $card) {
            $player->mainDeck->remove($card->instanceId);
        }

        $this->recycleAction->toMainDeck($game, $player, $rest, 'pool_selection');
    }

    /**
     * <a id="repondre-au-lot"></a>
     * **425 / 437.1 — la carte du lot est DÉSIGNÉE, ou aucune** (task-136).
     *
     * Le geste appartient à la RÉPONSE et jamais à la boucle, la stance de la 423.1.a et de la
     * 437.1 : `execute()` s'est arrêté à ce rang, cette méthode fait ce que la carte dit, et
     * `resumeResolution()` repart au rang **suivant**.
     *
     * **L'ordre est celui du texte, à une exception près qui est un fait de zone** : « *the rest* »
     * part d'abord, parce qu'il se lit sur le lot **entier** (`#le-reste-du-lot`) et que jouer la
     * carte l'en retire. Le résultat observable est le même — les cartes non prises vont au fond du
     * deck ou en main, la prise part où la carte l'envoie —, et l'inverse aurait compté une carte
     * que personne n'a regardée.
     *
     * @param array<int, string> $targets 355.15 — les cibles figées, telles que la boucle les lit
     *
     * @return bool `true` quand une question reste ouverte au même rang (la case d'un `play`,
     *              355.2.a), `false` quand la résolution peut reprendre
     *
     * @throws TurnRuleViolationException
     */
    public function takeFromPool(
        Boardgame $game,
        int $seatIndex,
        ChainItem $item,
        CompiledEffect $effect,
        array $targets,
        ?string $instanceId,
    ): bool {
        $suspended = $this->assertPredicting($game, $seatIndex);
        $step = ($effect->steps[$suspended->stepIndex] ?? null)?->poolSelectionStep()
            ?? throw new \LogicException('Rule 437.1: no step of this effect selects a card from a pool.');
        $pool = $step->fromPool ?? throw new \LogicException('Rule 437.1: a pool step carries its terms.');

        if ($pool->holdsForLater) {
            return $this->holdFromPool($game, $seatIndex, $item, $step, $pool, $suspended->stepIndex, $instanceId);
        }

        $deck = $game->player($pool->deckOf($game, $seatIndex))->mainDeck;

        if ($instanceId !== null && $deck->find($instanceId) === null) {
            // La garde de ZONE, la stance de `takeRevealed()` : une liste peut être contournée,
            // une règle non.
            throw new TurnRuleViolationException(
                sprintf('Rule 437.1: "%s" is not among the cards being looked at.', $instanceId),
                '437.1',
                RefusalCode::ActionNotOffered,
            );
        }

        // `PoolSelection` `#une-borne-de-might` (task-158) — la garde double la liste : une carte hors
        // de la borne n'est pas prenable, même désignée à la main.
        if ($instanceId !== null && $pool->mightBound !== null && !in_array(
            $instanceId,
            array_map(static fn (CardInstance $card): string => $card->instanceId, $this->poolCandidates->forStep($game, $seatIndex, $step, $item)),
            true,
        )) {
            throw new TurnRuleViolationException(
                sprintf('Rule 355.9: "%s" is beyond the Might this instruction allows.', $instanceId),
                '355.9',
                RefusalCode::ActionNotOffered,
            );
        }

        // 425.1 / 388.1 (task-191) — `ChainItem` `#la-carte-revelee` : la carte que CETTE résolution
        // révèle, relue par une condition « *if you revealed X* » ({@see \App\Plugin\Riftbound\Game\Effect\StepBinding}).
        if ($instanceId !== null && $step->effect === ExecutableEffect::Reveal) {
            $item->recordRevealed($suspended->stepIndex, $instanceId);
        }

        // <a id="le-reste-attend-le-sort"></a>
        // 420.3 / 359.3 (task-175) — un SORT pris dans le lot se joue par la frame PARQUÉE, et « *then
        // recycle the rest* » vient APRÈS sa résolution : le reste est retenu par son nom et ne part
        // qu'à la reprise (`#reprendre`), ou tout de suite si le sort n'a pas pu être joué.
        $picked = $instanceId === null ? null : $game->findCard($instanceId);
        $waits = $picked !== null && $step->effect === ExecutableEffect::Play
            && !$this->playDestinations->isPermanent($game, $picked);

        if ($waits) {
            $item->replaceWorkingChoice(self::poolRestKey($suspended->stepIndex), array_map(
                static fn (CardInstance $card): string => $card->instanceId,
                $this->poolCandidates->rest($game, $seatIndex, $pool, $instanceId),
            ));
        } else {
            $this->takeTheRestOfThePool($game, $seatIndex, $pool, $instanceId);
        }

        if ($instanceId === null) {
            if (!$pool->optional) {
                // 355.13 lue à l'envers : « *Put 1 into your hand* » n'est pas un « you may », donc
                // l'offre ne porte aucun `keep` — la garde double la liste, comme partout ici.
                throw new TurnRuleViolationException(
                    'Rule 124: this instruction is not optional, so no card may be left behind.',
                    '124',
                    RefusalCode::ActionNotOffered,
                );
            }

            // 437.1.a lue pour ce geste — « aucune » est une réponse, et tout le lot est parti.
            $game->answerSuspendedResolution();

            return false;
        }

        if ($step->effect === ExecutableEffect::Draw) {
            // 414.1 — « *Draw one* » (`Called Shot`, task-167) : la carte désignée est PIOCHÉE, et
            // l'événement `draw` crie (`RiftboundEffectCompiler` `#piocher-dans-un-lot`).
            $this->drawAction->named($game, $game->player($pool->deckOf($game, $seatIndex)), $instanceId);
            $game->answerSuspendedResolution();

            return false;
        }

        if ($step->effect === ExecutableEffect::PlaceInZone) {
            // 124 — « *Put 1 into your hand* » : la carte change de zone, et rien d'autre.
            $card = $game->findCard($instanceId);
            $placement = $step->placement ?? throw new \LogicException(
                'Rule 124: a place_in_zone step carries a destination.',
            );

            if ($card !== null) {
                $this->placeInZoneAction->perform($game, $card, $placement->destination);
            }

            $game->answerSuspendedResolution();

            return false;
        }

        // 355.15 — le rang RETIENT la carte prise, donc `cardToPlay()` et l'énumérateur de cases la
        // trouvent sans qu'aucun champ de `Boardgame` ne bouge.
        $item->choose(ChainItem::TARGET_CHOICE_PREFIX . ':' . $suspended->stepIndex, $instanceId);
        $targets[$suspended->stepIndex] = $instanceId;

        // <a id="bannir-dans-le-lot"></a>
        // 428 / 420.1.a — « *banish a unit from among them, THEN play it* » (`Reinforce`, task-145) :
        // la carte quitte le dessus du Main Deck pour le Bannissement de son propriétaire (428.2),
        // par la MÊME Game Action que le pas lié de la task-94, et c'est de là que `limitedPlay()`
        // la jouera — la quatrième origine ({@see LimitedPlay} `#la-quatrieme-origine`).
        $card = $game->findCard($instanceId);

        if ($step->play?->fromBanishment === true && $card !== null) {
            $this->effects->banishForPlay($game, $card);
        }

        // 420.3 — le geste est un Process of Play entier, et il peut poser une SECONDE question au
        // même rang (355.2.a). `limitedPlay()` rend `true` quand c'est le cas, et le plateau porte
        // alors l'arrêt `Location` **à la place** de celui-ci.
        if ($this->limitedPlay($game, $item, $effect, $suspended->stepIndex, $targets)) {
            return true;
        }

        // 420.3.c — le sort n'a pas pu être joué : le reste part maintenant.
        $this->takeTheWaitingRest($game, $item, $seatIndex, $pool, $suspended->stepIndex);
        $game->answerSuspendedResolution();

        return false;
    }

    /** `#le-reste-attend-le-sort` — la clef de travail qui retient le reste d'un lot à ce rang. */
    public static function poolRestKey(int $stepIndex): string
    {
        return sprintf('pool_rest:%d', $stepIndex);
    }

    /**
     * `#le-reste-attend-le-sort` — le reste retenu part, par la carte (recyclé ou pioché, 417 / 414),
     * les cartes qui ne sont plus dans le deck ignorées (359.3.e.6).
     */
    private function takeTheWaitingRest(Boardgame $game, ChainItem $item, int $seatIndex, PoolSelection $pool, int $stepIndex): void
    {
        $ids = $item->choice(self::poolRestKey($stepIndex));

        if (!is_array($ids)) {
            return;
        }

        $item->replaceWorkingChoice(self::poolRestKey($stepIndex), null);
        $player = $game->player($pool->deckOf($game, $seatIndex));
        $rest = [];

        foreach ($ids as $id) {
            $card = is_string($id) ? $player->mainDeck->find($id) : null;

            if ($card !== null) {
                $rest[] = $card;
            }
        }

        if ($rest === []) {
            return;
        }

        if ($pool->rest === PoolRest::Draw) {
            foreach ($rest as $card) {
                $this->drawAction->named($game, $player, $card->instanceId);
            }

            return;
        }

        // 124 (task-200) — `PoolRest` `#au-trash`, le même geste qu'au rang de la prise.
        if ($pool->rest === PoolRest::Trash) {
            foreach ($rest as $card) {
                $this->placeInZoneAction->perform($game, $card, PlacementDestination::Trash);
            }

            return;
        }

        foreach ($rest as $card) {
            $player->mainDeck->remove($card->instanceId);
        }

        $this->recycleAction->toMainDeck($game, $player, $rest, 'pool_selection');
    }

    /**
     * L'arrêt de prédiction ouvert pour CE siège, ou un refus.
     *
     * Le doublon volontaire de la garde de `discard()`, pour la raison qu'elle donne : une liste
     * peut être contournée, une règle non. La 437.1 nomme le joueur qui exécute, c'est-à-dire le
     * contrôleur de l'item qui résout (337.1).
     *
     * @throws TurnRuleViolationException
     */
    private function assertPredicting(Boardgame $game, int $seatIndex): SuspendedResolution
    {
        $suspended = $game->suspendedResolution();

        if ($suspended === null
            || $suspended->isAnswered()
            || !$suspended->stage->asksForACardOnTopOfTheDeck()
        ) {
            throw new TurnRuleViolationException(
                'Rule 437.1: no resolution is waiting for a card to be predicted.',
                '437.1',
                RefusalCode::NobodyIsAwaited,
            );
        }

        if ($suspended->seatIndex !== $seatIndex) {
            throw new TurnRuleViolationException(sprintf(
                'Rule 437.1: seat %d is resolving this effect, not seat %d.',
                $suspended->seatIndex,
                $seatIndex,
            ), '437.1', RefusalCode::NotYourSeat);
        }

        return $suspended;
    }

    /**
     * <a id="la-location-demandee"></a>
     * **451.1 — la résolution s'arrête pour faire NOMMER la destination du Move.**
     *
     * ```
     * 451.1. The source of the Move will provide details on any restrictions on legality for
     *        Destination.
     * 448.1. A Permanent changing its position from any space on the Board to another space on the
     *        Board is a Move …
     * ```
     *
     * Rend `false` quand il n'y a **rien à demander**, et les deux façons d'y tomber sont la même
     * règle lue deux fois : l'objet a quitté le Board entre l'annonce et ce rang (359.3.e.5), ou
     * il n'est sur aucune Location (448.1). L'appelant passe alors au rang suivant, ce que la
     * 359.3.e.6 appelle « ignorée » — exactement le traitement que `moveToBase()` réserve déjà à
     * une cible disparue.
     *
     * **Aucune destination n'est tranchée d'office**, et ce n'est pas une omission : en Duel la
     * question a toujours au moins deux réponses (`StandardMove` `#ou-un-effet-peut-lenvoyer`),
     * donc la 355.10.d.2 — « une question à réponse unique ne se pose pas » — n'a ici aucun
     * occupant. La borne est écrite quand même, pour le jour où un filtre de destination ne
     * laissera qu'une case.
     *
     * @param array<int, string> $targets 355.15 — les cibles figées, telles que la boucle les lit
     */
    private function openChosenLocation(
        Boardgame $game,
        ChainItem $item,
        CompiledEffect $effect,
        int $stepIndex,
        array $targets,
        bool $replacesTheOpenQuestion = false,
    ): bool {
        if ($this->effects->destinationsForStep(
            $game,
            $effect,
            $stepIndex,
            $targets,
            $item->instanceId,
            $item->controllerIndex,
        ) === []) {
            return false;
        }

        if ($replacesTheOpenQuestion) {
            // 383.3.a.3 → 451.1 — le « you may » vient d'être accepté, et sa frame pose ENCORE sa
            // question : `suspendResolution()` refuse d'empiler là-dessus (`Boardgame`
            // `#le-refus-a-retreci`), donc elle se dépile ICI et jamais plus tôt. Un chemin sans
            // case doit pouvoir la marquer RÉPONDUE pour que la reprise reparte au rang suivant
            // (359.3.e.6) — la dépiler d'avance lui retirerait ce qu'elle a à répondre.
            $game->clearSuspendedResolution();
        }

        $game->suspendResolution(new SuspendedResolution(
            // 393 (task-228) — `waitingKey()` : la source, ou l'IDENTITÉ d'un item retardé, qui n'en a aucune
            // (`RiftboundEffectCompiler` `#leffet-dun-declencheur-retarde` : seule la case d'un token y passe).
            $item->waitingKey(),
            $item->controllerIndex,
            $stepIndex,
            // 448.1 — une destination, une fois. Ce n'est pas un compte de cartes : le `remaining`
            // des deux autres arrêts vient d'un « *Discard X* » (423.5) que la 451 n'écrit pas.
            1,
            SuspensionStage::Location,
        ));

        return true;
    }

    /**
     * **451 — le contrôleur a nommé la case, et le Move a lieu.**
     *
     * La réponse **fait le geste**, la stance de `discard()` et de `recyclePredicted()` : c'est
     * `resumeResolution()` qui repartira au rang suivant, au pas d'après. Répondre est un geste de
     * joueur, reprendre est un pas du moteur, et les enchaîner ferait exécuter la suite d'un texte
     * de carte dans un `POST /action`.
     *
     * **La légalité est revérifiée ici**, la stance d'`assertSatisfiable()` mot pour mot : une
     * liste peut être contournée, une règle non. La destination doit appartenir à ce que la 448.1
     * laisse viser depuis l'origine COURANTE de l'unité.
     *
     * @param array<int, string>       $targets      355.15 — les cibles figées, comme pour une reprise
     * @param array<int, list<string>> $designations 355.13 — toutes les désignations, par rang
     *
     * @throws TurnRuleViolationException 451.1 / 448.1 — rien n'attend, pas ce siège, ou une case
     *                                    que la 448.1 n'autorise pas
     */
    public function moveToLocation(
        Boardgame $game,
        int $seatIndex,
        CompiledEffect $effect,
        array $targets,
        PlayLocation $destination,
        // 355.13 (task-169) — toutes les désignations, par rang (`EffectExecutor` `#n-objets-une-case`).
        array $designations = [],
    ): void {
        $suspended = $this->assertNamingALocation($game, $seatIndex);
        $item = $game->topChainItem()
            ?? throw new \LogicException('Rule 340.1: there is no Chain Item to resolve.');
        $played = $effect->steps[$suspended->stepIndex] ?? null;

        if ($played !== null && $played->isLimitedPlay() && $played->byEachSeat && $played->boundToStep !== null) {
            // `#chaque-siege-joue` — la carte dont la case est demandée est celle que CE siège a gardée.
            $targets[$played->boundToStep] = (string) $item->choice(PoolSelection::heldKey($played->boundToStep, $seatIndex));
        }

        if ($played?->play?->eachBanishedWithTheSource === true || ($played !== null && self::playsEachDesignated($played))) {
            // `#chaque-carte-bannie`, `#chaque-carte-designee` — la carte dont la case est demandée est celle que le rang joue.
            $targets[$suspended->stepIndex] = (string) $item->choice(self::banishedPlayingKey($suspended->stepIndex));
        }

        $legal = array_map(
            static fn (PlayLocation $location): string => $location->id(),
            $this->effects->destinationsForStep(
                $game,
                $effect,
                $suspended->stepIndex,
                $targets,
                $item->instanceId,
                $item->controllerIndex,
            ),
        );

        if (!in_array($destination->id(), $legal, true)) {
            throw new TurnRuleViolationException(sprintf(
                'Rule 448.1: "%s" is not a Location this Move may reach.',
                $destination->id(),
            ), '448.1', RefusalCode::ActionNotOffered);
        }

        // <a id="deux-gestes-une-case"></a>
        // 451.1 contre 355.2.a — le MÊME arrêt sert deux gestes, et c'est le PAS qui dit lequel :
        // un Move envoie un objet du Board ailleurs, un Play fait ENTRER une carte qui n'y est pas
        // encore ({@see \App\Plugin\Riftbound\Game\Effect\EffectExecutor}
        // `#deux-questions-de-destination`). Réemployer l'arrêt plutôt que d'en poser un neuvième
        // est ce qui donne au navigateur, à la politique CPU et au journal la question de la
        // task-73 sans une ligne de plus : la réponse est un `location:{rang}:{id}` des deux côtés.
        $step = $effect->steps[$suspended->stepIndex] ?? null;

        if ($step !== null && $step->isLimitedPlay()) {
            if ($step->play?->eachBanishedWithTheSource === true) {
                // `#chaque-carte-bannie` — la question passe ensuite à la carte suivante, au même rang.
                $this->playByEffect($game, $item, $effect, $suspended->stepIndex, $targets, $destination);

                if (!$this->limitedPlayEachBanished($game, $item, $effect, $suspended->stepIndex, $targets)) {
                    $game->answerSuspendedResolution();
                }

                return;
            }

            if (self::playsEachDesignated($step)) {
                // `#chaque-carte-designee` — la question passe ensuite à la désignation suivante, au même rang.
                $this->playByEffect($game, $item, $effect, $suspended->stepIndex, $targets, $destination);

                if (!$this->limitedPlayEachDesignated($game, $item, $effect, $suspended->stepIndex, $targets)) {
                    $game->answerSuspendedResolution();
                }

                return;
            }

            if ($step->byEachSeat && $step->boundToStep !== null) {
                // `#chaque-siege-joue` — la question passe ensuite au siège suivant, au même rang.
                $this->playByEffect($game, $item, $effect, $suspended->stepIndex, $targets, $destination);

                if (!$this->limitedPlayByEachSeat($game, $item, $effect, $suspended->stepIndex, $targets)) {
                    $game->answerSuspendedResolution();
                }

                return;
            }

            $this->playByEffect($game, $item, $effect, $suspended->stepIndex, $targets, $destination);
            $game->answerSuspendedResolution();

            return;
        }

        // 440.2.b.1 — le TROISIÈME geste du même arrêt : un objet NAÎT à la case nommée (440.1), là
        // où un Move en déplace un et où un Play en fait entrer un. Trois gestes, une question, un
        // identifiant (`#deux-gestes-une-case`).
        if ($step !== null && $step->effect === ExecutableEffect::CreateObject) {
            $this->effects->createTokenAtChosenLocation(
                $game,
                $item->controllerIndex,
                $effect,
                $suspended->stepIndex,
                $destination,
            );
            $game->answerSuspendedResolution();

            return;
        }

        // 355.10.b — le QUATRIÈME geste du même arrêt, et le seul qui ne bouge ni ne crée rien :
        // « *Deal 3 to all enemy units at a battlefield* » borne un ENSEMBLE au lieu nommé, puis
        // s'applique à chacun de ses membres ({@see \App\Plugin\Riftbound\Game\Effect\EffectExecutor}
        // `#lensemble-dun-lieu`). Quatre gestes, une question, un identifiant (`#deux-gestes-une-case`).
        if ($step?->eachRequirement?->atBattlefield === true) {
            $this->effects->applyEachAtChosenLocation(
                $game,
                $item->controllerIndex,
                $effect,
                $suspended->stepIndex,
                // `$item->instanceId` est la SOURCE, la lecture d'`executeFrom()` mot pour mot :
                // une capacité RETARDÉE n'en a aucune (393) et `sourceInstanceId()` lèverait.
                $item->instanceId,
                $destination,
            );
            $game->answerSuspendedResolution();

            return;
        }

        $this->effects->moveToChosenLocation(
            $game,
            $effect,
            $suspended->stepIndex,
            $targets,
            $item->instanceId,
            $destination,
            $designations,
            $item->controllerIndex,
        );
        $game->answerSuspendedResolution();
    }

    /**
     * L'arrêt de destination ouvert pour CE siège, ou un refus.
     *
     * Le doublon volontaire de la garde de `discard()` et d'`assertPredicting()`, pour la raison
     * qu'elles donnent : une liste peut être contournée, une règle non. La 451.1 fait porter la
     * destination par la source du Move, donc par le contrôleur de l'item qui résout (337.1).
     *
     * @throws TurnRuleViolationException
     */
    private function assertNamingALocation(Boardgame $game, int $seatIndex): SuspendedResolution
    {
        $suspended = $game->suspendedResolution();

        if ($suspended === null || $suspended->isAnswered() || !$suspended->stage->asksForALocation()) {
            throw new TurnRuleViolationException(
                'Rule 451.1: no resolution is waiting for a Destination to be named.',
                '451.1',
                RefusalCode::NobodyIsAwaited,
            );
        }

        if ($suspended->seatIndex !== $seatIndex) {
            throw new TurnRuleViolationException(sprintf(
                'Rule 451.1: seat %d is resolving this effect, not seat %d.',
                $suspended->seatIndex,
                $seatIndex,
            ), '451.1', RefusalCode::NotYourSeat);
        }

        return $suspended;
    }

    /**
     * <a id="chaque-siege-joue"></a>
     * **420.3 / 303.2.a — « *Starting with the next player, each player plays those cards* »**
     * (`Promising Future`, task-150, ⚖️ n°1 option A) : chaque siège joue la carte QU'IL a gardée
     * au rang lié ({@see \App\Plugin\Riftbound\Game\Effect\PoolSelection} `#garder-pour-plus-tard`),
     * dans l'ordre du tour à partir du joueur qui SUIT le contrôleur
     * ({@see EffectStep} `#en-partant-du-suivant`).
     *
     * **Un siège à la fois, au MÊME rang** : le siège est marqué joué ({@see PoolSelection::playedKey()})
     * AVANT que sa case soit demandée, donc la reprise après la réponse passe au suivant — la stance de
     * `#deux-questions-un-rang`. La case est demandée au siège qui JOUE (355.2.a, « *the
     * controller's base* »), qui est le propriétaire de la carte.
     *
     * @param array<int, string> $targets
     *
     * @return bool `true` quand un siège a une case à nommer
     */
    private function limitedPlayByEachSeat(
        Boardgame $game,
        ChainItem $item,
        CompiledEffect $effect,
        int $stepIndex,
        array $targets,
    ): bool {
        $step = $effect->steps[$stepIndex];
        $held = $step->boundToStep ?? throw new \LogicException('Rule 420.3: each player plays the card THEY kept.');
        $first = $step->startsWithNextPlayer ? $item->controllerIndex + 1 : $game->turnPlayerIndex();

        foreach ($this->seatsInTurnOrder($game, $first % count($game->players())) as $seatIndex) {
            if (array_key_exists(PoolSelection::playedKey($stepIndex, $seatIndex), $item->choices())) {
                continue;
            }

            $item->choose(PoolSelection::playedKey($stepIndex, $seatIndex), true);
            $card = $item->choice(PoolSelection::heldKey($held, $seatIndex));

            if (!is_string($card) || $card === '') {
                // 420.3.c — ce siège n'a rien gardé : rien à jouer, la résolution continue.
                continue;
            }

            $targets[$held] = $card;
            $instance = $game->findCard($card);

            // 420.3 / 359.3 (task-175) — un SORT gardé se joue par la frame PARQUÉE ; la reprise
            // repart au MÊME rang pour le siège suivant (`#reprendre`).
            if ($instance !== null && !$this->playDestinations->isPermanent($game, $instance)) {
                if ($this->playSpellByEffect($game, $item, $step, $stepIndex, $instance, $seatIndex)) {
                    return true;
                }

                continue;
            }

            $destinations = $this->effects->destinationsForStep($game, $effect, $stepIndex, $targets, $item->instanceId, $seatIndex);

            if ($destinations === []) {
                continue;
            }

            if (count($destinations) === 1) {
                $this->playByEffect($game, $item, $effect, $stepIndex, $targets, $destinations[0]);

                continue;
            }

            $game->clearSuspendedResolution();
            $game->suspendResolution(new SuspendedResolution(
                $item->sourceInstanceId(),
                $seatIndex,
                $stepIndex,
                1,
                SuspensionStage::Location,
            ));

            return true;
        }

        return false;
    }

    /**
     * <a id="chaque-carte-bannie"></a>
     * **420.3 / 428.3 / 398 — « *Play all units banished with this* »** (`The Zero Drive`, task-170) :
     * chaque carte que la SOURCE de la résolution a bannie (`CardInstance` `#banni-par`) est jouée
     * à son tour, au MÊME rang, par le Process of Play limité — la boucle de `#chaque-siege-joue`
     * posée sur les cartes. Chacune est marquée jouée AVANT que sa case soit demandée, donc la reprise
     * après la réponse passe à la suivante ; une carte à une seule case entre sans question
     * (355.10.d.2) ; une carte qui n'a plus de case est passée (420.3.c).
     *
     * **L'ordre est celui des Bannissements** (siège 0 puis 1, ordre de la zone) : la règle n'en écrit
     * aucun et les cartes jouées résolvent chacune sur-le-champ (337.2), donc l'ordre ne change que
     * l'ordre des déclenchements de pose. Écart nommé.
     *
     * @param array<int, string> $targets
     *
     * @return bool `true` quand une carte a une case à nommer
     */
    private function limitedPlayEachBanished(
        Boardgame $game,
        ChainItem $item,
        CompiledEffect $effect,
        int $stepIndex,
        array $targets,
    ): bool {
        foreach ($game->players() as $player) {
            foreach ($player->banishment->cards() as $card) {
                $played = self::banishedPlayedKey($stepIndex, $card->instanceId);

                if ($card->banishedBy() === null || $card->banishedBy() !== $item->instanceId
                    || array_key_exists($played, $item->choices())
                    || !in_array('unit', $this->playDestinations->cardTypesOf($card), true)
                ) {
                    continue;
                }

                $item->replaceWorkingChoice($played, true);
                $item->replaceWorkingChoice(self::banishedPlayingKey($stepIndex), $card->instanceId);
                $targets[$stepIndex] = $card->instanceId;
                $destinations = $this->effects->destinationsForStep($game, $effect, $stepIndex, $targets, $item->instanceId, $item->controllerIndex);

                if ($destinations === []) {
                    continue;
                }

                if (count($destinations) === 1) {
                    $this->playByEffect($game, $item, $effect, $stepIndex, $targets, $destinations[0]);

                    continue;
                }

                $game->clearSuspendedResolution();
                $game->suspendResolution(new SuspendedResolution(
                    $item->sourceInstanceId(),
                    $item->controllerIndex,
                    $stepIndex,
                    1,
                    SuspensionStage::Location,
                ));

                return true;
            }
        }

        return false;
    }

    /** `#chaque-carte-bannie` — la clef de travail qui marque cette carte jouée à ce rang. */
    public static function banishedPlayedKey(int $stepIndex, string $instanceId): string
    {
        return sprintf('banished_played:%d:%s', $stepIndex, $instanceId);
    }

    /** `#chaque-carte-bannie` — la clef de travail qui retient la carte dont la case est demandée. */
    public static function banishedPlayingKey(int $stepIndex): string
    {
        return sprintf('banished_playing:%d', $stepIndex);
    }

    /**
     * <a id="chaque-carte-designee"></a>
     * **420.3 / 355.13 — « *Play UP TO 3 units and/or gear from your trash, each with …, ignoring their costs* »**
     * (`Remember the Fallen`, task-231, ⚖️ n°2 en A) : UNE désignation « jusqu'à N » à la finalisation (355.13, zéro
     * permis ; le sous-ensemble légal de la 355.11.b.1), puis chaque carte désignée jouée à son tour, dans l'ordre de
     * ses ordinaux — l'ordre où le contrôleur l'a désignée —, au MÊME rang, par le Process of Play limité (420.3.b).
     * La case de chacune est demandée au moment de SON jeu (355.2.a) : un gear joué entre deux unités peut changer ce
     * qui est légal. C'est la boucle de `#chaque-carte-bannie` posée sur les désignations.
     *
     * **La file survit au snapshot par les clefs de `#chaque-carte-bannie`** (`banished_played:{rang}:{instance}`,
     * `banished_playing:{rang}`, schéma 1.74) : leur forme dit « la carte qu'un rang joue », et une carte du Trash y
     * entre aussi bien qu'une carte bannie — aucun schéma ne monte (`#schema-231`). Écart nommé : le préfixe garde le
     * nom de son premier occupant.
     *
     * Une carte désignée qui a quitté le Trash entre-temps est passée (359.3.e.6 / 420.3.c), une carte sans case
     * aussi ; une carte à une seule case entre sans question (355.10.d.2).
     *
     * @param array<int, string> $targets
     *
     * @return bool `true` quand une carte a une case à nommer
     */
    private function limitedPlayEachDesignated(
        Boardgame $game,
        ChainItem $item,
        CompiledEffect $effect,
        int $stepIndex,
        array $targets,
    ): bool {
        foreach (self::designationsAt($item, $stepIndex) as $instanceId) {
            $played = self::banishedPlayedKey($stepIndex, $instanceId);

            if (array_key_exists($played, $item->choices()) || $game->findCard($instanceId)?->zone() !== ZoneId::Trash) {
                continue;
            }

            $item->replaceWorkingChoice($played, true);
            $item->replaceWorkingChoice(self::banishedPlayingKey($stepIndex), $instanceId);
            $targets[$stepIndex] = $instanceId;
            $destinations = $this->effects->destinationsForStep($game, $effect, $stepIndex, $targets, $item->instanceId, $item->controllerIndex);

            if ($destinations === []) {
                continue;
            }

            if (count($destinations) === 1) {
                $this->playByEffect($game, $item, $effect, $stepIndex, $targets, $destinations[0]);

                continue;
            }

            $game->clearSuspendedResolution();
            $game->suspendResolution(new SuspendedResolution(
                $item->sourceInstanceId(),
                $item->controllerIndex,
                $stepIndex,
                1,
                SuspensionStage::Location,
            ));

            return true;
        }

        return false;
    }

    /** `#chaque-carte-designee` — ce rang joue-t-il CHACUNE de plusieurs cartes désignées dans une zone ? */
    public static function playsEachDesignated(?EffectStep $step): bool
    {
        $requirement = $step?->requirement;

        return $step !== null && $requirement !== null && $step->play !== null && !$step->byEachSeat
            && $step->fromPool === null && $step->play->eachBanishedWithTheSource !== true
            && $requirement->maximum !== null && $requirement->maximum > 1 && $requirement->zone !== null;
    }

    /**
     * <a id="la-limited-action"></a>
     * **420.3 — le pas JOUE une carte : ou bien il le fait, ou bien il demande la case.**
     *
     * ```
     * 420.3.   Game effects may result in cards being played as part of their resolution.
     * 420.3.a. This treats Play as a Limited Action.
     * 420.3.c. If there are no eligible cards to Play when instructed to Play in this manner, then
     *          nothing happens and resolution continues.
     * 337.2.   If, after finalizing the Chain Item, that item is a Unit, Gear … it resolves
     *          immediately.
     * ```
     *
     * ## Trois sorties, et la 420.3.c en couvre deux
     *
     * | Ce qu'on trouve | Sortie |
     * |---|---|
     * | aucune carte, ou une carte que le Board n'accueille pas (un sort, ⚖️ n°1) | `false` — « *nothing happens* » |
     * | une seule case (359.2.d, un Gear ; une Base sans Battlefield contrôlé) | on joue, `false` |
     * | plusieurs cases (355.2.a) | on suspend sur `Location`, `true` |
     *
     * **Une question à réponse unique ne se pose pas**, la 355.10.d.2 lue pour une Location : c'est
     * la même borne qu'`openChosenLocation()` écrit sans occupant pour un Move, et elle en a un
     * ici — un Gear non-Unit n'entre qu'à la Base (359.2.d).
     *
     * **La suspension REMPLACE celle du « you may »** quand il y en avait une : les deux questions
     * vivent au même rang et sont **séquentielles**, jamais ouvertes ensemble
     * ({@see LimitedPlay} `#deux-questions-un-rang`). C'est ce qui autorise un `optional` autour
     * d'un `play` là où `optionalInto()` refuse un `optional` autour d'une défausse.
     *
     * @param array<int, string> $targets 355.15 — les cibles figées, telles que la boucle les lit
     *
     * @return bool `true` quand une case reste à nommer et que le plateau porte l'arrêt
     */
    private function limitedPlay(
        Boardgame $game,
        ChainItem $item,
        CompiledEffect $effect,
        int $stepIndex,
        array $targets,
    ): bool {
        if (($effect->steps[$stepIndex] ?? null)?->byEachSeat === true) {
            return $this->limitedPlayByEachSeat($game, $item, $effect, $stepIndex, $targets);
        }

        if (($effect->steps[$stepIndex] ?? null)?->play?->eachBanishedWithTheSource === true) {
            return $this->limitedPlayEachBanished($game, $item, $effect, $stepIndex, $targets);
        }

        if (self::playsEachDesignated($effect->steps[$stepIndex] ?? null)) {
            return $this->limitedPlayEachDesignated($game, $item, $effect, $stepIndex, $targets);
        }

        // 359.3 (task-161) — un SORT n'entre sur aucune case : il est posé sur la Chain et la
        // résolution extérieure PARQUE (`#un-sort-joue-en-resolution`).
        $step = ($effect->steps[$stepIndex] ?? null)?->limitedPlayStep();
        $card = $step === null
            ? null
            : $this->effects->cardToPlay($game, $step, $stepIndex, $targets, $item->instanceId);

        if ($card !== null && !$this->playDestinations->isPermanent($game, $card)) {
            return $this->playSpellByEffect($game, $item, $step, $stepIndex, $card);
        }

        $destinations = $this->effects->destinationsForStep(
            $game,
            $effect,
            $stepIndex,
            $targets,
            $item->instanceId,
            $item->controllerIndex,
        );

        // 811.1.d.5 — « *causes you to play a UNIT* » (`#au-battlefield-cache`).
        if ($card !== null && in_array('unit', $this->playDestinations->cardTypesOf($card), true)) {
            $destinations = self::hiddenBound($item, $destinations);
        }

        if ($destinations === []) {
            // 420.3.c — aucune carte éligible, ou une carte que le Board n'accueille pas : « *nothing
            // happens and resolution continues* ». C'est le même silence que la 359.3.e.6 réserve à
            // une cible disparue, et il est exact plutôt que commode.
            return false;
        }

        if (count($destinations) === 1) {
            $this->playByEffect($game, $item, $effect, $stepIndex, $targets, $destinations[0]);

            return false;
        }

        // 355.2.a — plusieurs cases, donc une question. L'arrêt précédent (le « you may » de la
        // 383.3.a.3) a été répondu et doit être effacé avant : `Boardgame::suspendResolution()`
        // refuse d'en empiler deux, et c'est ce refus qui garantit qu'une seule question est
        // ouverte à la fois.
        $game->clearSuspendedResolution();
        $game->suspendResolution(new SuspendedResolution(
            $item->sourceInstanceId(),
            $item->controllerIndex,
            $stepIndex,
            // 448.1 / 355.2.a — une case, une fois. Ce n'est pas un compte de cartes.
            1,
            SuspensionStage::Location,
        ));

        return true;
    }

    /**
     * <a id="un-sort-joue-en-resolution"></a>
     * **420.3 / 359.3 — une résolution JOUE un sort** (`Kai'Sa, Evolutionary`, task-161 ;
     * ADR 0070, la frame parquée).
     *
     * ```
     * 420.3.b. Treat all steps of Play as normal, except as noted by the game effect creating this
     *          Limited Play Effect.
     * 420.3.c. If there are no eligible cards to Play …, then nothing happens and resolution continues.
     * 359.3.   (un sort finalisé reste sur la Chain jusqu'à sa résolution)
     * ```
     *
     * Le sort est POSÉ (étape 1, 354) par le siège qui joue, depuis la zone que l'instruction a
     * ouverte, et l'item reste **Pending** : ses choix d'étape 2 (355) et son paiement (356-358)
     * suivent le Process of Play ordinaire, par les mêmes énumérateurs qu'une carte de la main — les
     * termes de la 420.3.b se REDÉRIVENT de cette frame (`RiftboundPlayableCards` `#les-termes-dune-frame`),
     * jamais stockés. La résolution extérieure **parque** en attendant la SORTIE de Chain du sort
     * (`SuspendedResolution` `#parquee`), puis reprend au rang suivant — « *Then recycle it* » voit
     * la carte là où sa résolution l'a mise.
     *
     * **Rien n'est posé quand rien ne peut l'être** (420.3.c) : un texte inexécutable, un sort sans
     * cible légale (355.8) ou un pool qui ne couvre pas le reste dû (358.2) laissent la résolution
     * continuer, la stance de `playByEffect()`.
     *
     * @return bool `true` quand le sort est posé et la résolution extérieure parquée
     */
    private function playSpellByEffect(
        Boardgame $game,
        ChainItem $item,
        EffectStep $step,
        int $stepIndex,
        CardInstance $card,
        ?int $seat = null,
    ): bool {
        $play = $step->play ?? throw new \LogicException('Rule 420.3: this step does not play a card.');
        $seatIndex = $seat ?? ($play->byOwner ? $card->ownerIndex() : $item->controllerIndex);
        // 420.1.a / 425 (task-175) — la sixième origine d'un sort : le dessus du Main Deck, que le lot
        // a regardé (`#la-sixieme`) ; le Bannissement quand la carte y a été bannie d'abord.
        $fromPool = !$play->fromBanishment && $game->player($card->ownerIndex())->mainDeck->contains($card->instanceId);

        if ($this->limitedSpells === null || !$this->limitedSpells->playable($game, $seatIndex, $card)) {
            return false;
        }

        $from = match (true) {
            $play->fromBanishment => ZoneId::Banishment,
            $fromPool => ZoneId::MainDeck,
            default => ZoneId::Trash,
        };

        // 356 / 358.2 — le prix, par son calcul unique (`LimitedSpellPrice`, que l'offre d'un lot lit aussi).
        if (!(new LimitedSpellPrice($this->costs, $this->playDestinations))->covered($game, $seatIndex, $card, $play, $from)) {
            // 358.2 / 420.3.c — voir `#le-paiement` : rien n'est joué, et rien n'a bougé.
            return false;
        }

        // La question qui a mené ici (le « *you may* » de la 383.3.a.3) est répondue : elle cède la
        // place à la frame parquée, au MÊME rang. Une frame parquée d'une AUTRE résolution reste.
        $game->clearFinishedResolution();

        // <a id="note-le-jeu"></a>
        // 391.3.a (task-168) — le rang a JOUÉ sa carte, et « *Recycle that spell after you play it* »
        // le lit ({@see \App\Plugin\Riftbound\Game\Effect\Condition\LimitedPlayWasMade}). Noté au
        // moment où le sort est posé, sur l'item qui résout : un « *you may* » décliné ou un sort
        // impayable (420.3.c) ne passent jamais ici.
        $item->replaceWorkingChoice(ChainItem::playedKey($stepIndex), true);

        $this->begin(
            $game,
            $seatIndex,
            $card->instanceId,
            ChainItemKind::Spell,
            PlayLocation::fromId(PlayLocation::BASE),
            fromTrash: !$play->fromBanishment && !$fromPool,
            limited: true,
            fromBanishment: $play->fromBanishment,
            fromPool: $fromPool,
        );

        $game->parkResolution(SuspendedResolution::awaitingSpell(
            $item->sourceInstanceId(),
            $item->controllerIndex,
            $stepIndex,
            $card->instanceId,
        ));

        return true;
    }

    /**
     * <a id="au-battlefield-cache"></a>
     * **811.1.d.5 (task-175) — « *If a hidden spell or a play effect of a hidden permanent causes you to
     * play a unit, you must choose to play that unit at that battlefield.* »** La case n'est pas une
     * question : c'est le Battlefield où la carte était cachée (`ChainItem` `#le-battlefield-cache`),
     * pour un token comme pour une carte jouée par l'effet (`Sprite Call`). Une liste vide reste vide
     * (420.3.c : rien d'éligible).
     *
     * @param list<PlayLocation> $destinations
     *
     * @return list<PlayLocation>
     */
    private static function hiddenBound(ChainItem $item, array $destinations): array
    {
        $at = $item->hiddenAt();

        return $at === null || $destinations === [] ? $destinations : [PlayLocation::fromId($at)];
    }

    /**
     * <a id="la-case-dun-token"></a>
     * **440.2.b.1 — le pas CRÉE un objet : ou bien il le fait, ou bien il demande la case.**
     *
     * ```
     * 440.2.b.1.  Permanents will be Created at any location on the Board that they can be played to.
     * 355.10.d.2. … objects that are the only valid choice at the moment …
     * ```
     *
     * Le jumeau de `limitedPlay()`, et **deux sorties au lieu de trois** : la liste de la 355.2.a
     * n'est jamais vide pour un token (la Base y est toujours), donc la 420.3.c n'a ici aucun
     * équivalent.
     *
     * | Ce qu'on trouve | Sortie |
     * |---|---|
     * | une seule case (un contrôleur sans Battlefield contrôlé) | on crée, `false` |
     * | plusieurs cases (355.2.a) | on suspend sur `Location`, `true` |
     *
     * **La 355.10.d.2 a ici un occupant, et c'est ce qui distingue ce geste du Move** : un Move a
     * toujours au moins deux destinations en Duel (`openChosenLocation()` `#la-location-demandee`),
     * un Create n'en a qu'une tant qu'aucun Battlefield n'est contrôlé — c'est-à-dire pendant tout
     * le début d'une partie.
     *
     * **N tokens sont N questions** (⚖️ n°3 de la task-96) : un `repeat` de la 135.2.b est déroulé
     * en N pas à la compilation (task-82), donc chacun repasse ici avec son propre rang et sa
     * propre réponse — « *You may play them to different locations* » (`Vanguard Armory`) est la
     * lettre, et aucune ligne n'a été écrite pour elle.
     *
     * @param array<int, string> $targets 355.15 — les cibles figées, telles que la boucle les lit
     *
     * @return bool `true` quand une case reste à nommer et que le plateau porte l'arrêt
     */
    private function createTokenLocation(
        Boardgame $game,
        ChainItem $item,
        CompiledEffect $effect,
        int $stepIndex,
        array $targets,
    ): bool {
        $destinations = self::hiddenBound($item, $this->effects->destinationsForStep(
            $game,
            $effect,
            $stepIndex,
            $targets,
            $item->instanceId,
            $item->controllerIndex,
        ));

        if (count($destinations) <= 1) {
            // 355.10.d.2 — une question à réponse unique ne se pose pas. `[]` est inatteignable
            // (la Base est toujours offerte) et retomberait sur la même inaction que la 359.3.e.6.
            if ($destinations !== []) {
                $this->effects->createTokenAtChosenLocation(
                    $game,
                    $item->controllerIndex,
                    $effect,
                    $stepIndex,
                    $destinations[0],
                );
            }

            return false;
        }

        $game->suspendResolution(new SuspendedResolution(
            // 393 (task-228) — un item RETARDÉ n'a pas de source et se nomme par son identité (`waitingKey()`).
            $item->waitingKey(),
            $item->controllerIndex,
            $stepIndex,
            // 440.2.b.1 — une case, une fois. Ce n'est pas un compte de cartes.
            1,
            SuspensionStage::Location,
        ));

        return true;
    }

    /**
     * <a id="jouer-par-effet"></a>
     * **420.3.b — le Process of Play en entier, sur la carte que l'étape 2 a désignée.**
     *
     * « *Treat all steps of Play as normal, except as noted by the game effect* », donc les mêmes
     * `begin()` et `complete()` que le chemin du joueur — c'est `#jamais-deux-listes` posé sur un
     * processus : une seconde façon de jouer une carte divergerait sur `card_played` (420.4.a),
     * sur l'état d'entrée (359.2.c, task-85) et sur la fenêtre de la 391.4 (task-86), qui sont
     * tous gratuits ici pour cette raison exacte.
     *
     * <a id="ce-qui-change"></a>
     * ## Ce que « *except as noted* » recouvre, et rien de plus
     *
     * - **le TIMING** (420.3.a) : une Limited Action n'est pas bornée par la 338.1.a.2, et la Chain
     *   n'est jamais vide ici — l'item qui résout y est ;
     * - **le PRIX** (356.1.b, 356.4.a) : `$play->cost`, appliqué par le site unique du Total Cost ;
     * - **rien d'autre** : aucun coût additionnel déclaré (356.2.b — personne n'a rien déclaré),
     *   aucun `[Ambush]` (822.1.b est une permission de Discretionary Action), aucun coût
     *   alternatif (829.1.c.1 — le Flow est un autre chemin).
     *
     * <a id="le-paiement"></a>
     * ## Le paiement est celui du Rune Pool (445.1), et c'est un ÉCART nommé au ⚖️ n°3
     *
     * Ce que le pool ne couvre pas n'est **pas joué** : la 358.2 refuse de payer ce qu'on n'a pas,
     * et la 420.3.c fait continuer la résolution. Le contrôleur a tapé ses runes avant (445.2.c),
     * comme pour le coût de la 383.3.a que `acceptResolutionCost()` paie **du pool** lui aussi. Ce
     * moteur ne tape aucune source à la place d'un joueur, et le faire ici serait la seule fois.
     *
     * **Le refus est un silence et jamais une exception** : `complete()` lèverait une
     * `TurnRuleViolationException` par la 358.2, ce qui ferait échouer le `POST /action` du siège
     * qui résout un texte qu'il n'a pas écrit. La question est donc posée AVANT toute mutation, ce
     * qui est `#avant` mot pour mot.
     *
     * @param array<int, string> $targets 355.15 — les cibles figées, telles que la boucle les lit
     */
    private function playByEffect(
        Boardgame $game,
        ChainItem $item,
        CompiledEffect $effect,
        int $stepIndex,
        array $targets,
        PlayLocation $destination,
    ): void {
        $step = ($effect->steps[$stepIndex] ?? null)?->limitedPlayStep() ?? throw new \LogicException(sprintf(
            'Rule 420.3: chain item "%s" has no step %d that plays a card.',
            $item->instanceId,
            $stepIndex,
        ));
        $play = $step->play ?? throw new \LogicException(
            'Rule 420.3: this step does not play a card.',
        );

        $card = $this->effects->cardToPlay($game, $step, $stepIndex, $targets, $item->instanceId);

        if ($card === null) {
            // 420.3.c — la carte a quitté sa zone entre la finalisation et ce rang.
            return;
        }

        // 412.1 — « *its OWNER plays it* » : le siège responsable de l'acte, qui peut être
        // l'adversaire du contrôleur de la résolution ({@see LimitedPlay} `#qui-joue`).
        $seatIndex = $play->byOwner ? $card->ownerIndex() : $item->controllerIndex;
        // 808.1.d.3 (task-166) — « *by the Might of the unit you recycled* » : la Might NOTÉE sur
        // l'item qui résout devient la remise, comme l'offre la lit (`RiftboundPlayableCards`,
        // `LimitedPlayCost` `#une-remise-notee`) — pour le chiffrage ET pour le paiement.
        $terms = $play->cost->reductionNotedAt === null
            ? $play->cost
            : $play->cost->withNotedMight($item->notedMight($play->cost->reductionNotedAt));
        $total = $this->costs->totalFor(
            $game,
            $seatIndex,
            $this->playDestinations->printedCostOf($card),
            $card,
            limited: $terms,
            // 420.3 / 428 — une Limited Action joue depuis le Trash, ou depuis le Bannissement
            // quand un pas LIÉ vient d'y mettre la carte (`#la-quatrieme-origine`). Ni l'une ni
            // l'autre n'est la main, ce qu'une remise de la 420.1.a interroge.
            playedFrom: match (true) {
                $play->fromBanishment => ZoneId::Banishment,
                // 425 — la SIXIÈME origine : la carte est encore sur le dessus du Main Deck, que le
                // regard du même rang vient d'ouvrir (`#la-sixieme`).
                $play->fromPool => ZoneId::MainDeck,
                default => ZoneId::Trash,
            },
        );

        $player = $game->player($seatIndex);
        // 377.2.b — une carte que la 420.3 fait jouer reste un PLAY (420.3.a), donc une poche
        // « *only to play spells* » l'admet exactement comme celle qu'on joue de sa main.
        $payable = Payable::playing($this->playDestinations->cardTypesOf($card), $game->showdown() !== null);

        if (!$total->coveredBy($player->spendableEnergy($payable), $player->spendablePower($payable))) {
            // 358.2 / 420.3.c — voir `#le-paiement` : rien n'est joué, et rien n'a bougé.
            return;
        }

        $this->begin(
            $game,
            $seatIndex,
            $card->instanceId,
            ChainItemKind::Permanent,
            $destination,
            isNonUnitGear: $this->playDestinations->isNonUnitGear($card),
            // 420.1.a — la troisième origine, ouverte parce que l'instruction l'a NOMMÉE
            // (`#la-troisieme`). Elle l'est sans condition ici : la zone que la clause désigne a
            // déjà borné les candidates ({@see TargetZone}), et une carte de la main y passe par
            // les deux zones par défaut.
            fromTrash: true,
            limited: true,
            // 425 — la SIXIÈME origine, ouverte par le REGARD du même rang et par lui seul.
            fromPool: $play->fromPool,
            // 428 / 420.1.a — la QUATRIÈME, ouverte par le `banish` du pas lié et par lui seul
            // (`#la-quatrieme`, {@see LimitedPlay} `#la-quatrieme-origine`).
            fromBanishment: $play->fromBanishment,
            // 355.2.b (task-208) — `LimitedPlayDestination` `#le-battlefield-designe`.
            imposedBattlefield: $play->destination === LimitedPlayDestination::DesignatedBattlefield
                ? $destination->battlefieldIndex
                : null,
        );

        // 391.5 (task-208) — le rang a JOUÉ sa carte, ce que « *When they do* » écoute (`ReflexiveTriggerInstruction`
        // `#quand-ils-le-font`) : la note de `#note-le-jeu`, posée pour un permanent comme pour un sort.
        $item->replaceWorkingChoice(ChainItem::playedKey($stepIndex), true);

        // 337.2 — un permanent résout dès sa finalisation, donc ce seul appel pose la carte sur le
        // Board et referme l'item. La résolution extérieure n'a rien perdu : son propre item est
        // resté sur la Chain, sous celui-ci (`#au-dessus`).
        $this->complete(
            $game,
            $seatIndex,
            $this->playDestinations->printedCostOf($card),
            isNonUnitGear: $this->playDestinations->isNonUnitGear($card),
            limitedCost: $terms,
        );
    }

    /**
     * <a id="reprendre"></a>
     * **340.1 — la résolution reprend là où la question l'avait arrêtée**, au rang SUIVANT.
     *
     * « Suivant », parce que l'instruction qui a demandé est **faite** : ses cartes sont parties au
     * Trash une par une à mesure qu'on les désignait (`discard()`). Reprendre à son propre rang la
     * reposerait, et la boucle ne finirait jamais.
     *
     * **L'effet est recompilé par l'appelant** et non relu d'un snapshot, pour la raison que
     * `RiftboundPlayCardAction::resolve()` donne déjà : une compilation est une fonction pure d'un
     * `cardId`. Ce que le plateau porte est le seul morceau qu'aucun calcul ne retrouve — le rang
     * où l'on s'était arrêté.
     *
     * @param array<int, string> $targets 355.15 — les cibles figées, comme pour une résolution qui
     *                                    commence : une reprise n'en refait aucun choix
     *
     * @param array<int, string|list<string>> $targets 355.15 — les cibles figées, de zéro à N par
     *                                                  rang sur une clause « *up to* » (355.13)
     *
     * @throws \LogicException quand rien n'est suspendu, ou quand il reste une question à poser
     */
    public function resumeResolution(Boardgame $game, ?CompiledEffect $effect, array $targets = []): ?CardInstance
    {
        $suspended = $game->suspendedResolution()
            ?? throw new \LogicException('Rule 340.1: no resolution is suspended, so none can resume.');

        if (!$suspended->isAnswered()) {
            throw new \LogicException(sprintf(
                'Rule 423.1.a: chain item "%s" still owes %d discard(s) before its resolution can resume.',
                $suspended->instanceId,
                $suspended->remaining,
            ));
        }

        // Effacée AVANT de reprendre : `resolveTopItem()` peut se suspendre à nouveau sur une
        // seconde instruction du même texte (« Discard 1, then discard 1 »), et
        // `Boardgame::suspendResolution()` refuse d'en empiler deux.
        $game->clearSuspendedResolution();

        $resumedItem = $game->resolvingChainItem();

        if ($resumedItem !== null && LookBeforeReveal::awaitsReveal($resumedItem, $suspended->stepIndex)) {
            return $this->afterTheLook($game, $resumedItem, $effect, $targets, $suspended->stepIndex);
        }

        // `#une-question-par-membre` — un « *for each* » reprend à SON rang : la boucle s'y arrête
        // et demande le membre suivant, ou repart au rang d'après quand tous ont répondu.
        $resumed = $effect?->steps[$suspended->stepIndex] ?? null;
        $again = $resumed?->effect instanceof ForEachInstruction
            // 383.3.a.3 (task-171) — le siège suivant répond au MÊME rang (`EachSeatMayInstruction`).
            || $resumed?->effect instanceof EachSeatMayInstruction
            // 355.11.b (task-175) — le sous-ensemble choisi, le MÊME rang s'exécute sur lui
            // (`#le-sous-ensemble`).
            || $suspended->stage->asksForASubset()
            // 420.3 / 303.2.a (task-175) — « *each player plays those cards* » : le sort d'un siège est
            // sorti de la Chain, le siège suivant joue au MÊME rang (`#chaque-siege-joue`).
            || ($suspended->isParked() && $resumed?->byEachSeat === true && $resumed->isLimitedPlay());

        // `#le-reste-attend-le-sort` — le sort du lot a résolu : « *then recycle the rest* ».
        $pool = $resumed?->poolSelectionStep()?->fromPool;
        $item = $game->resolvingChainItem();

        if ($suspended->isParked() && $pool !== null && $item !== null) {
            $this->takeTheWaitingRest($game, $item, $suspended->seatIndex, $pool, $suspended->stepIndex);
        }

        return $this->resolveTopItem($game, $effect, $targets, $suspended->stepIndex + ($again ? 0 : 1));
    }

    /**
     * <a id="apres-le-regard"></a>
     * **370.1.b — le regard est répondu : la révélation reprend AU MÊME SITE**, pas au rang suivant
     * (task-189). Le site se lit sur le pas, et il y en a trois :
     *
     * - un lot REGARDÉ (« *you may reveal one from among them* », 425.4.a) : le « oui » a déjà été donné,
     *   donc la désignation s'ouvre — après le regard suivant s'il en reste un ;
     * - un lot MONTRÉ (`#le-lot-est-une-question`), nu ou derrière un coût : il s'ouvre, puisque le « oui »
     *   ou le paiement qui y menait a déjà eu lieu ; rejouer le rang reposerait la question de la porte ;
     * - partout ailleurs (un lot du dessus, la rune d'un Reflexive Trigger, « *until* ») le rang est REJOUÉ :
     *   le pas n'a rien fait avant de s'arrêter, et la boucle redemande le regard suivant ou révèle.
     *
     * @param array<int, string|list<string>> $targets
     */
    private function afterTheLook(
        Boardgame $game,
        ChainItem $item,
        ?CompiledEffect $effect,
        array $targets,
        int $rank,
    ): ?CardInstance {
        $step = $effect?->steps[$rank] ?? throw new \LogicException('Rule 370.1.b: a look resumes with no step.');

        if ($step->revealsFromAmongTheTop()) {
            if (!$this->opensALook($game, $item, $item->controllerIndex, $step, $rank)) {
                $game->suspendResolution(new SuspendedResolution(
                    $item->sourceInstanceId(),
                    $item->controllerIndex,
                    $rank,
                    1,
                    SuspensionStage::Predict,
                ));
            }

            return null;
        }

        $pool = $step->poolSelectionStep();

        if ($pool !== null && $pool->fromPool?->revealsUntil() !== true) {
            return $this->openPoolSelection($game, $item, $pool, $rank)
                ? null
                : $this->resolveTopItem($game, $effect, $targets, $rank + 1);
        }

        return $this->resolveTopItem($game, $effect, $targets, $rank);
    }

    /**
     * `#une-question-par-membre` — le membre à demander maintenant, ou `null` quand tous ont répondu
     * (ou qu'aucun n'existe). La population est relue à chaque appel ({@see ForEachInstruction}).
     */
    public function nextForEachMember(Boardgame $game, ChainItem $item, CompiledEffect $effect, int $stepIndex): ?CardInstance
    {
        return ForEachInstruction::nextMember(
            $this->effects->forEachMembers($game, $item->controllerIndex, $effect, $stepIndex, $item->instanceId),
            $item,
            $stepIndex,
        );
    }

    /**
     * 337.1 / 358.5 — l'item que ce siège peut défaire, ou le refus qui dit qu'il n'y en a pas.
     *
     * Les trois façons de se tromper rendent le **même** code (`RefusalCode` `#codes` : le code dit
     * ce qui n'allait pas, la règle dit qui a refusé), parce qu'elles ont la même réponse d'écran :
     * il n'y a rien à reprendre. Aucune n'est atteignable sans contourner l'offre, qui ne porte que
     * l'item de la 337.1.
     *
     * @throws TurnRuleViolationException
     */
    private function withdrawable(Boardgame $game, int $seatIndex, string $instanceId): ChainItem
    {
        $item = $game->chain()->oldestPending();

        if (
            $item === null
            || $item->controllerIndex !== $seatIndex
            || $item->instanceId !== $instanceId
            // 383.3 — une capacité déclenchée n'a aucun acte de jeu à défaire : personne ne l'a
            // jouée, donc il n'y a rien qu'un joueur puisse reprendre.
            //
            // <a id="reprise-activation"></a>
            // **La borne est `awaitsController` et non plus `kind`** (task-29, ⚖️ n°2) : depuis la
            // 402.1, une capacité peut avoir été DÉCLARÉE par un joueur (377.3.a), et la 405.2 lui
            // rend alors le même droit qu'à une carte — renoncer défait l'acte (358.5). Lire le
            // `kind` ici refuserait la reprise d'une activation au motif que c'est une capacité,
            // c'est-à-dire au motif exact qui la rend reprenable.
            || ($item->kind === ChainItemKind::Ability && !$item->awaitsController)
        ) {
            throw new TurnRuleViolationException(
                sprintf(
                    'Rule 358.5: seat %d has no Pending Chain Item "%s" whose play can be undone.',
                    $seatIndex,
                    $instanceId,
                ),
                '358.5',
                RefusalCode::NothingToWithdraw,
            );
        }

        return $item;
    }

    /**
     * 358.5 — les capacités déclenchées posées au-dessus de cet item, qui partent avec lui.
     *
     * Voir `#au-dessus` pour pourquoi elles partent, et pourquoi tout ce qui n'est pas une capacité
     * y lève : ce serait un état que ce moteur ne sait pas produire, pas un joueur en tort.
     *
     * @return list<ChainItem> du plus ancien au plus récent, l'ordre de la Chain
     */
    private function abilitiesAbove(Boardgame $game, ChainItem $item): array
    {
        $above = [];
        $found = false;

        foreach ($game->chain()->items() as $candidate) {
            if ($candidate === $item) {
                $found = true;

                continue;
            }
            if (!$found) {
                continue;
            }

            if ($candidate->kind !== ChainItemKind::Ability) {
                throw new \LogicException(sprintf(
                    'Rule 312.1.b: chain item "%s" was put above a Pending card, which nothing can do.',
                    $candidate->instanceId,
                ));
            }

            $above[] = $candidate;
        }

        return $above;
    }

    /**
     * 420.1.a — la zone où une carte reprise rentre, celle-là même d'où elle était partie.
     *
     * **La 108.3.c ne s'y oppose pas** : « *cannot be returned to this zone by normal means* » vise
     * les moyens ordinaires, et défaire un Process of Play n'en est pas un — c'est la 358.5. La
     * 108.3.c.1 (« *only if there is not a card already in this zone* ») est, elle, **vraie par
     * construction** : la carte vient d'en sortir et rien ne peuple cette zone entre-temps. Elle
     * est écrite quand même, en `LogicException` d'une ligne, parce que le jour où quelque chose
     * l'y remettrait il vaut mieux planter que superposer deux champions.
     */
    private function originZone(Boardgame $game, int $seatIndex, ZoneId $origin, ChainItem $item): Zone
    {
        $player = $game->player($seatIndex);

        return match ($origin) {
            ZoneId::Hand => $player->hand,
            ZoneId::ChampionZone => $this->emptyChampionZone($player),
            // 829.1.b.1 — une REPRISE n'est pas une sortie après finalisation : la 445.2.a défait
            // un acte de jeu (358.5), donc la carte revient d'où elle venait, et jamais au
            // Bannissement.
            ZoneId::Trash => $player->trash,
            // 428 / 358.5 — la quatrième origine (`#la-quatrieme`). Elle n'a **aucun occupant** :
            // seul un permanent est joué depuis le Bannissement (⚖️ n°1 de la task-88), et un
            // permanent résout dès sa finalisation (337.2), donc son item n'est jamais Pending et
            // aucune reprise ne le défait. Elle est écrite parce que le `match` LÈVE : l'omettre
            // ferait planter le jour où un sort y passera, ce que la pile de continuations ouvrira.
            ZoneId::Banishment => $player->banishment,
            // 811.1.b / 358.5 — la CINQUIÈME origine (`#la-cinquieme`), et la seule dont la zone
            // dépende d'un CHOIX de l'item : la 107.3.a associe une Facedown Zone à CHAQUE
            // Battlefield, donc « la Facedown Zone » n'existe pas — c'est celle du lieu où la
            // 811.1.d.1 a forcé la Location (355.15). La 107.3.b (une occupation maximale d'une
            // carte) est **vraie par construction** : la carte vient d'en sortir, et la 811.1.b
            // interdit d'en cacher une seconde là tant que celle-ci y était.
            ZoneId::FacedownZone => $this->facedownZoneOf($game, $seatIndex, $item),
            // 425 / 358.5 — la SIXIÈME origine (`#la-sixieme`), et elle n'a **aucun occupant** pour
            // la raison exacte du Bannissement : seul un permanent est joué depuis un lot regardé,
            // et un permanent résout dès sa finalisation (337.2), donc son item n'est jamais Pending
            // et aucune reprise ne le défait. Écrite parce que le `match` LÈVE.
            ZoneId::MainDeck => $player->mainDeck,
            // La stance du `default` de `performEngineStep()`. Elle était **binaire** jusqu'à la
            // task-65 — tout ce qui n'était pas la Champion Zone revenait en MAIN —, donc une
            // troisième origine y aurait rendu une carte à une zone d'où elle n'était pas partie :
            // une carte de plus en main, sans une erreur.
            default => throw new \LogicException(sprintf(
                'Rule 420.1.a: zone "%s" is not an origin a play can be undone to.',
                $origin->value,
            )),
        };
    }

    /**
     * **107.3.a / 811.1.d.1 — à QUEL Battlefield cette carte est cachée**, ou `null`.
     *
     * Lu sur le plateau et **avant** que la carte ne quitte sa zone : c'est ce lieu-là que la
     * Location devra nommer, et l'item le portera ensuite dans ses `choices` (355.15), ce qui rend
     * une reprise exacte (`#la-facedown-dun-item`).
     */
    private function facedownBattlefieldOf(Boardgame $game, string $instanceId): ?int
    {
        foreach ($game->battlefields() as $index => $battlefield) {
            if ($battlefield->facedownZone->find($instanceId) !== null) {
                return $index;
            }
        }

        return null;
    }

    /**
     * <a id="la-facedown-dun-item"></a>
     * **811.1.d.1 / 107.3.a — la Facedown Zone du Battlefield que l'item NOMME.**
     *
     * Une Facedown Zone par Battlefield (107.3.a), donc la question « *laquelle ?* » a une réponse
     * et une seule : celle de la Location que la 811.1.d.1 a **forcée** à l'étape 2 et que la
     * 355.15 a figée sur l'item. La relire là plutôt que de chercher la zone vide du plateau est ce
     * qui rend une reprise exacte quand deux lieux sont contrôlés.
     *
     * **La 107.3.c est revérifiée**, et ce n'est pas redondant : perdre le contrôle du lieu entre
     * la pose et la reprise est un état que le Cleanup produit (190.4.c, 323.5), et y rendre la
     * carte violerait la règle en silence.
     */
    private function facedownZoneOf(Boardgame $game, int $seatIndex, ChainItem $item): Zone
    {
        $location = $item->choice('location');
        $index = is_string($location) ? PlayLocation::fromId($location)->battlefieldIndex : null;

        if ($index === null) {
            throw new \LogicException(sprintf(
                'Rule 811.1.d.1: chain item "%s" comes from a Facedown Zone and must name its Battlefield.',
                $item->instanceId,
            ));
        }

        $battlefield = $game->battlefieldAt($index);

        if ($battlefield->controllerIndex() !== $seatIndex) {
            throw new \LogicException(sprintf(
                'Rule 107.3.c: seat %d no longer controls battlefield %d, so nothing returns to its Facedown Zone.',
                $seatIndex,
                $index,
            ));
        }

        return $battlefield->facedownZone;
    }

    /**
     * 108.3.c.1 — la Champion Zone, et seulement si rien ne l'occupe.
     */
    private function emptyChampionZone(Player $player): Zone
    {
        if ($player->championZone->count() !== 0) {
            throw new \LogicException(
                'Rule 108.3.c.1: the Champion Zone already holds a card, so nothing can be returned to it.',
            );
        }

        return $player->championZone;
    }

    /**
     * **359.3.d / 829.1.b.1 — la carte quitte la Chain.**
     *
     * Le corps a été extrait dans {@see LeaveChain} par la task-72, sans qu'une ligne change : la
     * 426.1.a.1 lui a donné un **second** appelant (`Game/Action/Counter`), et `EffectExecutor` ne
     * peut pas appeler cette classe-ci — c'est elle qui dépend de lui. La promesse « *un seul
     * site* » du docblock d'origine est donc tenue par l'extraction plutôt que rompue par une
     * seconde écriture (`LeaveChain` `#un-seul-site`).
     */
    private function leavesChain(Boardgame $game, ChainItem $item): ?CardInstance
    {
        return $this->leaveChain->perform($game, $item);
    }

    /**
     * 359.2 — le permanent quitte la Chain et devient un Game Object. **Épuisé ou prêt : la 359.2
     * a deux alinéas, et ce sont deux cartes différentes.**
     *
     * ```
     * 359.2.c. If it is a Unit, it enters the Board exhausted at the Location that was chosen.
     * 359.2.d. If it is a Non-Unit Gear, it enters the Board Ready at the player's Base.
     * 149.1.   Gear enter play Ready.
     * ```
     *
     * « Épuisé » n'est pas une pénalité de cette tranche, c'est la règle : une unité jouée ne peut
     * rien faire du tour où elle arrive, ce qui est ce qui donne sa valeur à l'Awaken Phase. **Un
     * Gear, lui, entre prêt**, et la 149.1 le redit hors de tout Process of Play — c'est une
     * *Intrinsic Property* du Gear et pas une conséquence de la façon dont il est arrivé. La
     * conséquence pratique est immédiate : son `[Equip]` (818.1.b) demande de l'épuiser, donc un
     * Gear qui entrerait épuisé ne pourrait jamais équiper le tour où on le pose.
     *
     * <a id="pas-de-contested"></a>
     * **Et il n'applique JAMAIS Contested** (190.3.a.1), ce que la garde ci-dessous dit en une
     * ligne : la règle parle des « *Units moving to or being played to a battlefield* ». Elle est
     * écrite alors même que la 149.2 rend le cas inatteignable par l'offre, pour la raison qui
     * fait déjà vivre `applyContested()` en dessous — le jour où un effet posera un Gear ailleurs
     * qu'à la Base (149.2, « *unless an effect specifies otherwise* »), l'oubli serait silencieux
     * et staggerait un Combat que personne n'a déclaré.
     *
     * <a id="entre-pret"></a>
     * ## Une TROISIÈME façon d'entrer prêt — `[Accelerate]` (805.6, 359.2.d)
     *
     * ```
     * 805.1.b. … "As you play me, you may pay [1][C] as an additional cost. If you do, I enter ready."
     * 805.6.   Accelerate generates a delayed replacement effect that replaces a unit entering the
     *          board exhausted with it entering ready. It does not enter exhausted and then become
     *          ready.
     * ```
     *
     * Le mécanisme est celui du Gear, au mot près : **un seul `setExhausted()`**, jamais un
     * épuisement suivi d'un redressement. La 805.6.a en fait une propriété observable et pas un
     * détail d'écriture — « *will not interact with, or trigger, abilities that are affected by
     * units becoming ready* » —, donc passer par la 416 aurait fait crier un `unit_readied` que la
     * règle interdit ({@see AdditionalCost} `#jamais-un-ready`).
     *
     * **Il se lit sur l'ITEM et pas en argument**, exactement comme la Location juste en dessous, et
     * la 805.2.b en donne la raison de règle : « *Even if the unit **loses** the accelerate keyword
     * during the finalization process, as long as the cost was paid, that unit will still enter
     * ready.* » Une relecture du corpus à la finalisation aurait obéi au mot-clef ; la déclaration
     * de l'étape 2 obéit à la décision, ce que la 356.4.f.1 appelle « payé ».
     *
     * <a id="ou-il-entre"></a>
     * **Il entre où l'étape 2 l'a dit** (355.2), et pas à la Base par défaut. Le choix a été figé
     * dans l'item par `begin()` et la 355.15 interdit de le rejouer ; le relire ici plutôt que de le
     * repasser en argument est ce qui garantit qu'un paiement en deux temps (445) fasse entrer
     * l'unité là où elle avait été annoncée, et non là où le pas suivant la croirait annoncée.
     *
     * Une Location illégale ne peut pas arriver jusqu'ici : `assertLocation()` l'a refusée avant que
     * la carte ne quitte la main, ce que la 358.5 demande dans l'autre sens (`#avant`).
     */
    private function enterTheBoard(
        Boardgame $game,
        int $seatIndex,
        ChainItem $item,
        bool $isNonUnitGear = false,
        bool $paidToEnterReady = false,
    ): CardInstance {
        $card = $game->chain()->zone->remove($item->sourceInstanceId())
            ?? throw new \LogicException(sprintf(
                'Rule 328: card "%s" is not on the Chain it was played to.',
                $item->instanceId,
            ));

        $location = PlayLocation::fromId(is_string($item->choice('location'))
            ? $item->choice('location')
            : PlayLocation::BASE);

        // 187.9 / 369.3 (task-184) — `#le-lieu-ajoute`.
        if (!$isNonUnitGear) {
            $location = $this->addedEntryLocation($game, $seatIndex, $card) ?? $location;
        }

        // 369.3 (task-183) — « *If you do, I enter ready* » : le remplacement qu'un coût de CARTE payé
        // arme, la forme d'`[Accelerate]` (805.6) écrite par la carte ({@see CardAdditionalCost} `#entrer-pret`).
        $card->setExhausted(
            !$paidToEnterReady && !$this->entersReady($game, $seatIndex, $card, $item, $isNonUnitGear, $location),
        );

        if ($location->battlefieldIndex === null) {
            $card->moveTo(ZoneId::Base);
            $game->player($seatIndex)->base->add($card);

            return $card;
        }

        // 141.1.a.1 — l'autre Location d'une unité sur le Board. Même geste que
        // `StandardMove::relocate()`, et c'est la même zone : deux façons d'y arriver, un seul
        // endroit où une unité se trouve.
        $card->moveTo(ZoneId::Battlefield);
        $battlefield = $game->battlefieldAt($location->battlefieldIndex);
        $battlefield->units->add($card);

        // 190.3.a.1 — « *Units moving to or **being played to** a battlefield apply Contested
        // status if … that Unit's controller does not already control that battlefield.* » Écrit
        // alors que la 355.2.a **rend cette condition fausse par construction** — on ne joue qu'à un
        // Battlefield qu'on contrôle déjà, donc `applyContested()` sort par sa propre garde. Trois
        // lignes contre le jour où la 355.2.b accordera une Location qu'on ne contrôle pas, où
        // l'oubli serait silencieux : la 323.8 ne staggerait aucun Combat.
        //
        // 190.3.a.1 — « *Units moving to or being played to a battlefield* » : un Gear n'en est
        // pas une, et il ne conteste rien (`#pas-de-contested`).
        if (!$isNonUnitGear) {
            $battlefield->applyContested($seatIndex);
        }

        return $card;
    }

    /**
     * <a id="le-lieu-ajoute"></a>
     * **187.9 / 369.3 — « *As you play me, add the Baron Pit battlefield token to the board if it's not
     * there already. If you do, I enter there* »** (task-184, `Baron Nashor`).
     *
     * ```
     * 186.   Tokens are Created on the board or the Chain and cannot exist elsewhere.
     * 127.1. … a card's Owner is the player who brought it into the game, either … or Created
     *        during the process of play.
     * 190.2.b. A Battlefield is Controlled by a specific player or Controlled by no one.
     * 369.3. Replacement Effects that apply to a unit as it enters the Board …
     * ```
     *
     * Un Replacement d'ENTRÉE : la Location choisie à l'étape 2 (355.2.a) est remplacée par celle
     * du jeton que la carte AJOUTE, au seul instant où elle entre — l'unité n'est jamais ailleurs
     * entre-temps, et Contested (190.3.a.1, « *being played to* ») s'applique sur le jeton comme
     * sur tout Battlefield. Le jeton naît sans contrôleur (190.2.b), possédé par le siège qui le crée
     * (127.1), et reste jusqu'à la fin de la partie (`Boardgame` `#un-lieu-ajoute`).
     *
     * **« *If you do* » est lu à la lettre** (`EntryLocationTokenShape` `#si-tu-le-fais`) : un jeton
     * déjà sur le Board n'est pas ajouté, et l'unité entre alors là où son contrôleur l'a jouée.
     */
    private function addedEntryLocation(Boardgame $game, int $seatIndex, CardInstance $card): ?PlayLocation
    {
        $tokenCardId = $this->playDestinations->entryLocationTokenOf($card);

        if ($tokenCardId === null || $game->battlefieldIndexOfCard($tokenCardId) !== null) {
            return null;
        }

        $token = new CardInstance(
            CreateToken::instanceIdFor($game->nextTokenOrdinal(), $tokenCardId),
            $tokenCardId,
            $seatIndex,
            $seatIndex,
            ZoneId::BattlefieldZone,
            isToken: true,
        );

        return PlayLocation::battlefield($game->addBattlefield(new Battlefield($token)));
    }

    /**
     * <a id="etat-dentree"></a>
     * **L'ÉTAT D'ENTRÉE, décidé en un seul endroit** (359.2.c, 359.2.d, 805.6).
     *
     * ```
     * 359.2.c. If it is a Unit, it enters the Board exhausted at the Location that was chosen.
     * 359.2.d. If it is a Non-Unit Gear, it enters the Board Ready at the player's Base.
     * 805.6.   [Accelerate] … does not enter exhausted and then become ready.
     * ```
     *
     * <a id="trois-lectures"></a>
     * ## QUATRE lectures, et un SEUL `setExhausted()`
     *
     * | Ce qui décide | Règle | Depuis |
     * |---|---|---|
     * | la **sorte** de la carte — Unit épuisée, Gear non-Unit prêt | 359.2.c/d | l'origine |
     * | un **coût déclaré** à l'étape 2 — `[Accelerate]` | 805 | task-42 |
     * | le **texte de la carte** — « *I enter ready* », « *This enters exhausted* » | 359.2.c/d remplacée | task-85 T1 |
     * | une **passive amie** — « *Other friendly units enter ready* » | 363 / 740.1.a | task-85 T2 |
     *
     * Elles sont résumées ici plutôt qu'appliquées l'une après l'autre, et la 805.6 dit pourquoi en
     * toutes lettres : « *does not enter exhausted **and then** become ready* ». Deux appels
     * successifs feraient exister un instant où la carte est épuisée, donc un redressement que
     * personne n'a écrit et qu'un déclenchement pourrait entendre.
     *
     * <a id="un-seul-etat"></a>
     * ## Un CONFLIT entre deux sources n'a aucun occupant, et il est nommé plutôt que tranché
     *
     * Les trois disent « prêt » sauf une — un Gear « *This enters exhausted* » sous une passive qui
     * ferait entrer les gears prêts. Ce serait la 370.2 (un remplacement par événement) et l'ordre
     * de la 478, où le contrôleur choisit. **Aucune carte du corpus ne le produit** — mesuré à la
     * task-85 —, donc trancher sans occupant écrirait une règle que rien n'exerce : l'exception
     * dit ce qui manquerait le jour où une carte l'écrira.
     *
     * <a id="les-faits-et-la-case"></a>
     * **Les faits de l'item et la case voyagent jusqu'au lecteur** (task-230, `EntryStateResolver`
     * `#les-faits-de-litem`, `#la-destination`) : ce que la finalisation a noté (832.1.d.1, « *if you showed off* »)
     * et la Location où la carte entre (« *to battlefields you control* ») sont connus ici avant la pose, et nulle
     * part ailleurs.
     *
     * @param bool $isNonUnitGear 359.2.d — la seule sorte que la règle fasse entrer prête
     */
    private function entersReady(
        Boardgame $game,
        int $seatIndex,
        CardInstance $card,
        ChainItem $item,
        bool $isNonUnitGear,
        PlayLocation $location,
    ): bool {
        // 805 — le remplacement que la déclaration de l'étape 2 a armé (`#entre-pret`). Un COÛT et
        // non un état écrit : c'est le joueur qui l'a décidé en payant.
        $declaredReady = false;

        foreach (AdditionalCost::declaredOn($item) as $declared) {
            $declaredReady = $declaredReady || $declared->entersReady();
        }

        // 359.2.c/d remplacée par ce que le JEU écrit — le texte de la carte (sa condition relue
        // ICI, à l'instant de l'entrée) et les passives amies, lus par le seul service que
        // `CreateToken` partage ({@see EntryStateResolver} `#deux-sites-un-service`).
        $written = $this->entryStates->writtenFor(
            $game,
            $seatIndex,
            $card,
            isToken: false,
            facts: $item->playFacts(),
            destination: $location,
        );

        if ($written === null) {
            // 359.2.c / 359.2.d — le défaut de la règle, lu sur la sorte de Chain Item.
            return $isNonUnitGear || $declaredReady;
        }

        // 370.2 / 478 — le texte REMPLACE le défaut de sorte, donc les deux ne se contredisent
        // jamais : c'est exactement ce qu'un remplacement fait. Seul un coût PAYÉ peut dire
        // l'inverse de ce que la carte écrit, et ce cas n'a aucun occupant (`#un-seul-etat`).
        if ($declaredReady && !$written) {
            throw new \LogicException(sprintf(
                'Rule 370.2: card "%s" was played for a declared cost that makes it enter ready '
                .'while its own text makes it enter exhausted; the 478 order has no producer.',
                $card->cardId,
            ));
        }

        return $written;
    }

    /**
     * 445.1 — payer, ce qui veut dire : **retirer du Rune Pool**, et rien d'autre.
     *
     * ```
     * 445.1.  Paying a resource is the act of removing that resource from your Rune Pool.
     * ```
     *
     * <a id="qui-tape"></a>
     * **Ce n'est pas ici qu'on active une rune** (sous-tranche 5.1.3). La 357.1.a autorise le
     * contrôleur à activer des capacités `[Add]` *pendant* cette étape et la 445.2.c à n'importe
     * quel moment où on lui demande de payer — mais c'est bien **lui** qui les active, par les
     * Commands de la 164.2, et le pas de moteur qu'un tap constitue est écrit ailleurs
     * (`RiftboundPaymentAction` pour un joueur, `RiftboundDiscretionaryAction` `#tape-puis-pose`
     * pour une machine). Ce qui transite par le pool reste donc indiscernable de ce qui y flottait
     * déjà, ce qui est exactement ce que la 445.1 décrit.
     *
     * <a id="menage-ailleurs"></a>
     * **Le Cleanup de chaque activation n'est pas posé ici** (sous-tranche 5.1.1 de la task-19), et
     * ce n'est pas un oubli : `AddAbilities` `#menage` le pose lui-même, pour les 319.6 et 319.7 et
     * au bon grain — donc du côté du geste, là où il est vrai des deux chemins.
     */
    private function pay(Boardgame $game, int $seatIndex, CardCost $cost, ?Payable $for = null): void
    {
        // 445.1 — l'arithmétique vit dans {@see RunePoolPayment} `#un-seul-payeur` depuis la
        // task-134 : la Game Action Hide (422.2) paie du même pool dans le même ordre sans être un
        // acte de jeu (811.1.c.1), et deux copies auraient divergé sur l'ordre de trois ressources.
        // `assertCovers()` a posé la couverture une ligne plus haut (`#elle-ne-verifie-rien`).
        $this->payments->spend($game->player($seatIndex), $cost, $for);
    }

    /**
     * 358.2 — « *Check that all costs were paid* », posée **avant** de payer (voir `#avant`).
     *
     * @throws TurnRuleViolationException
     */
    private function assertCovers(Boardgame $game, int $seatIndex, CardCost $cost, ?Payable $for = null): void
    {
        $player = $game->player($seatIndex);

        // `CardCost` `#un-seul-lecteur` — la MÊME arithmétique que celle qui décide si le pas va
        // jusqu'au bout (`RiftboundPlayableCards::poolCoversPending()`). Deux lectures du pool
        // divergeraient sur le troisième composant, c'est-à-dire sur un refus au milieu d'une pose
        // que l'offre venait d'autoriser.
        if (!$cost->coveredBy($player->spendableEnergy($for), $player->spendablePower($for))) {
            throw new TurnRuleViolationException(
                'Rule 358.2: this payment does not cover the card\'s Total Cost.',
                '358.2',
                RefusalCode::CostNotPayable,
            );
        }
    }

    /**
     * **420.1.a** — la carte, et la zone d'où elle part.
     *
     * ```
     * 420.1.a. By default, a player can only Play cards from their hand or their Chosen Champion
     *          zone.
     * ```
     *
     * <a id="deux-et-pas-toutes"></a>
     * **Une liste de DEUX zones par DÉFAUT et jamais une recherche dans toutes**, et c'est le
     * « *By default* » de la règle qui l'impose : la Facedown Zone d'une carte `[Hidden]` (811.1.d)
     * ne s'ouvre que par un texte de carte, avec ses propres restrictions. Une boucle sur les zones
     * du joueur la ferait entrer en silence, sans ces restrictions — le contraire de ce que ce
     * moteur fait quand il ne sait pas.
     *
     * <a id="la-troisieme"></a>
     * ## La TROISIÈME zone est CONDITIONNELLE, et c'est ce qui la garde sûre (task-65)
     *
     * Le Trash n'entre que si l'appelant l'ouvre (`$fromTrash`), et l'appelant ne l'ouvre que pour
     * une carte que l'offre y a nommée : un sort à `[Flow]` (829.1.b), ou une carte qu'un effet
     * rejoue. **Une carte au Trash n'est jamais jouable parce qu'elle y est** — c'est un texte qui
     * l'autorise, exactement comme le « *By default* » de la 420.1.a l'écrit. Ouvrir la zone
     * inconditionnellement aurait rendu jouable tout un cimetière, ce que la règle ne dit nulle part.
     *
     * **Le refus a donc son propre code** (`not_playable_from_trash`) : « *cette carte n'est ni en
     * main ni en Champion Zone* » et « *elle est au Trash, et rien ne t'autorise à l'en jouer* » ne
     * demandent pas le même travail au joueur, et le second est le seul qu'un `[Flow]` puisse
     * rendre faux.
     *
     * **L'ordre est celui de la règle** — la main, la Champion Zone, puis le Trash — et il n'a
     * aucune conséquence : un identifiant d'instance ne peut pas être dans deux zones.
     *
     * @return array{CardInstance, Zone} la carte, et la zone où elle a été trouvée — c'est
     *                               celle-là qu'il faut vider
     *
     * @throws TurnRuleViolationException
     */
    private function fromOrigin(
        Boardgame $game,
        int $seatIndex,
        string $instanceId,
        bool $fromTrash = false,
        bool $fromBanishment = false,
        bool $fromFacedown = false,
        bool $fromPool = false,
        bool $fromAnyTrash = false,
    ): array {
        $player = $game->player($seatIndex);

        $zones = [$player->hand, $player->championZone];

        if ($fromPool) {
            // <a id="la-sixieme"></a>
            // 420.1.a / 425 — la SIXIÈME origine, et elle n'est ouverte ni par l'offre ni par une
            // clause de zone : c'est le REGARD du même rang qui l'ouvre, et lui seul
            // ({@see \App\Plugin\Riftbound\Game\Effect\PoolSelection} `#le-lot-est-un-prefixe`).
            // La carte est encore sur le dessus du Main Deck — la 425.1.a.2 l'y a laissée —, donc
            // l'y chercher est la seule lecture exacte.
            $zones[] = $player->mainDeck;
        }

        if ($fromFacedown) {
            // <a id="la-cinquieme"></a>
            // 811.1.b / 420.1.a — la CINQUIÈME origine, aussi conditionnelle que le Trash : la
            // 420.1.a ne l'ouvre à personne « *by default* », et ce qui l'ouvre est le texte du
            // mot-clef `[Hidden]` sur une carte que l'offre a nommée (cachée à un tour ANTÉRIEUR,
            // 811.1.b). Les Facedown Zones des Battlefields que ce siège CONTRÔLE, et elles
            // seules : la 107.3.c interdit d'en occuper une autre, donc y chercher serait chercher
            // là où la carte de ce siège ne peut pas être.
            foreach ($game->battlefields() as $battlefield) {
                if ($battlefield->controllerIndex() === $seatIndex) {
                    $zones[] = $battlefield->facedownZone;
                }
            }
        }

        if ($fromTrash) {
            // 829.1.b / 420.1.a — voir `#la-troisieme`.
            $zones[] = $player->trash;
        }

        if ($fromAnyTrash) {
            // <a id="le-trash-dun-autre"></a>
            // 420.3 / 355.10.a (task-199) — « *Choose a unit in THEIR trash and play it* » (`Kharox`) : une
            // Limited Action joue la carte que sa clause a DÉSIGNÉE, et la désignation a borné la zone —
            // le Trash d'un autre joueur compris, zone publique (108.2.d). Lu après le sien, la stance du
            // Bannissement ci-dessous ; l'offre d'un `[Flow]` n'ouvre jamais que le sien (`#la-troisieme`).
            foreach ($game->players() as $owner) {
                if ($owner->index !== $seatIndex) {
                    $zones[] = $owner->trash;
                }
            }
        }

        if ($fromBanishment) {
            // <a id="la-quatrieme"></a>
            // 428 / 420.1.a — la QUATRIÈME origine, et la plus conditionnelle des deux qui le
            // soient : le Bannissement n'est une origine pour PERSONNE (428.4.a), et ce qui
            // l'ouvre est le `banish` que le pas précédent vient d'exécuter sur cette carte
            // ({@see LimitedPlay} `#la-quatrieme-origine`) — ou, depuis la task-210, la permission qu'un effet a
            // posée sur la carte bannie et que l'OFFRE a lue (`CardInstance` `#jouable-depuis-le-bannissement`).
            // 428.1 / 108.6.a (task-161) — la carte est au Bannissement de son PROPRIÉTAIRE, qui
            // n'est pas toujours le siège qui joue (`Blind Fury` joue la carte d'en face,
            // `PoolSelection` `#le-lot-dun-autre`) : chaque Bannissement est lu, le sien d'abord.
            $zones[] = $player->banishment;

            foreach ($game->players() as $owner) {
                if ($owner->index !== $seatIndex) {
                    $zones[] = $owner->banishment;
                }
            }
        }

        foreach ($zones as $zone) {
            $card = $zone->find($instanceId);

            if ($card !== null) {
                return [$card, $zone];
            }
        }

        if ($player->trash->find($instanceId) !== null) {
            throw new TurnRuleViolationException(
                sprintf('Rule 420.1.a: seat %d may not play "%s" from their Trash.', $seatIndex, $instanceId),
                '420.1.a',
                RefusalCode::NotPlayableFromTrash,
            );
        }

        throw new TurnRuleViolationException(
            sprintf(
                'Rule 420.1.a: seat %d holds no card "%s" in hand or Champion Zone to play.',
                $seatIndex,
                $instanceId,
            ),
            '420.1.a',
            RefusalCode::NotInHand,
        );
    }

    /**
     * 358.4 / 331.1.a / 338.1.a.2 — a-t-on la permission de jouer ça **maintenant** ?
     *
     * En Closed State, seule une carte avec `[Reaction]` (813) peut être jouée. Ce refus est
     * atteignable dès cette tranche : le plateau est Closed pendant qu'un paiement attend une
     * réponse, et un siège qui poste alors « jouer une autre carte » demande exactement ça.
     *
     * @throws TurnRuleViolationException
     */
    /**
     * **357.2 / 358.2 — les coûts non standard peuvent-ils tous être payés ?**
     *
     * <a id="deux-familles"></a>
     * ## Vérifier les DEUX familles avant d'en payer une seule
     *
     * C'est `#avant` appliqué à la 356.7 : la 358.2 demande que *tous* les coûts aient été payés, et
     * ce moteur ne sait pas défaire un paiement à moitié fait. Épuiser la source puis découvrir
     * qu'elle n'a pas de compteur à dépenser la laisserait épuisée **pour rien** — le seul état
     * intermédiaire illégal que cette classe refuse de produire.
     *
     * **Chaque coût cite la règle qui le rend incomplétable**, et elles ne disent pas la même
     * chose : la 415.4 (« *the Action must be able to be completed for the cost to be paid* ») pour
     * un épuisement, la 702.2.b.1 pour un compteur absent. `Kill` n'a pas de garde — un objet sur le
     * Board peut toujours mourir (429.1.a.1).
     *
     * **Aucun de ces refus n'est atteignable depuis l'offre** : `RiftboundActivations`
     * `#completable` pose exactement les mêmes questions avant d'offrir la capacité. Ils sont écrits
     * pour qui contournerait la liste, comme les deux gardes de `assertLocation()` `#deux-gardes`.
     *
     * @param list<ActivationCost> $costs
     *
     * @throws TurnRuleViolationException
     */
    private function assertNonStandardCostsPayable(
        Boardgame $game,
        int $seatIndex,
        ChainItem $item,
        array $costs,
    ): void {
        if ($costs === []) {
            return;
        }

        $source = $this->sourceOnBoard($game, $seatIndex, $item->sourceInstanceId());

        foreach ($costs as $cost) {
            $payable = match ($cost) {
                // 415.4 / 415.1.b — un objet déjà épuisé ne peut pas l'être une seconde fois.
                ActivationCost::Exhaust => !$source->isExhausted(),
                // 702.2.b.1 — « *A buff cannot be spent from a Unit that does not have a buff.* »
                ActivationCost::SpendBuff => $source->isBuffed(),
                // 429.1.a.1 — rien n'empêche un objet du Board de mourir.
                ActivationCost::Kill => true,
                // 428.2 — rien n'empêche un objet du Board d'être banni.
                ActivationCost::Banish => true,
                // 443.1.a.1 — « *will do nothing* » sur un objet qui n'est pas Empowered, donc le
                // coût ne serait pas payé (`ActivationCost` `#completable`).
                ActivationCost::Disempower => $source->isEmpowered(),
            };

            if (!$payable) {
                throw new TurnRuleViolationException(
                    sprintf(
                        'Rule %s: "%s" cannot pay the %s cost of this ability.',
                        $cost->rule(),
                        $item->instanceId,
                        $cost->value,
                    ),
                    $cost->rule(),
                    RefusalCode::CostNotPayable,
                );
            }
        }
    }

    /**
     * **730.2 — le solde d'XP couvre-t-il ce que la capacité demande ?**
     *
     * ```
     * 730.2. To Spend XP, reduce the value of XP marked on the Player.
     * 358.2. … a player cannot pay a cost they cannot afford.
     * ```
     *
     * La question est posée au **JOUEUR** et non à la source, parce que l'XP est marqué sur lui
     * (729.1) et n'est pas un Game Object (731) — c'est la seule des quatre formes de la 357.2 que
     * ce moteur paie qui ne se lise pas sur un objet du Board.
     *
     * **Ce refus n'est pas atteignable depuis l'offre** : `RiftboundActivations` `#completable`
     * pose exactement la même question avant d'offrir la capacité. Il est écrit pour qui
     * contournerait la liste, comme les trois autres.
     *
     * @throws TurnRuleViolationException
     */
    private function assertXpPayable(Boardgame $game, int $seatIndex, int $xpCost): void
    {
        if ($xpCost <= 0) {
            return;
        }

        $player = $game->player($seatIndex);

        if ($player->xp() < $xpCost) {
            throw new TurnRuleViolationException(
                sprintf('Rule 730.2: seat %d cannot spend %d XP with %d marked.', $seatIndex, $xpCost, $player->xp()),
                '730.2',
                RefusalCode::CostNotPayable,
            );
        }
    }

    /**
     * **357.2 — payer les coûts non standard, « *in any order* ».**
     *
     * L'ordre du texte est suivi et il ne décide de rien : les trois coûts visent la **source** et
     * sont indépendants (`ActivationCosts` `#in-any-order`). `Kill` est le seul qui retire l'objet
     * du Board, et il peut donc arriver n'importe où dans la liste sans gêner les deux autres —
     * `Poro Snax` (sfd-046-221) écrit d'ailleurs « *Exhaust, Kill this* » dans cet ordre-là.
     *
     * **La 429.1.a.1 passe par `Kill::byInstruction()`** et jamais par un `moveTo()` écrit ici :
     * c'est la même implémentation que le Kill d'un sort et que celui du Cleanup, avec l'annonce de
     * la 429.1.a.1.b sans laquelle un Deathknell ne partirait jamais.
     *
     * @param list<ActivationCost> $costs
     */
    private function payNonStandard(Boardgame $game, int $seatIndex, ChainItem $item, array $costs): void
    {
        if ($costs === []) {
            return;
        }

        $source = $this->sourceOnBoard($game, $seatIndex, $item->sourceInstanceId());

        foreach ($costs as $cost) {
            match ($cost) {
                // 415.3.a (task-211) — `Resplendent Rostrum` : son propre coût fait partir « *when I become exhausted* ».
                ActivationCost::Exhaust => Exhaust::apply($game, $source),
                ActivationCost::SpendBuff => $this->buff->spend($game, $seatIndex, $source),
                ActivationCost::Kill => $this->kill->byInstruction($game, $source),
                // 428.2 (task-170) — « *Banish this* » : la source part au Bannissement de son
                // propriétaire, sans provenance (`CardInstance` `#banni-par` : un coût, pas « *with this* »).
                ActivationCost::Banish => $this->effects->banishForPlay($game, $source),
                // 443.1 — le statut part, et RIEN n'est crié : la 443 ne nomme aucun événement
                // ({@see \App\Plugin\Riftbound\Game\Action\Disempower}
                // `#la-441-a-lenvers-sauf-sur-un-point`). Le booléen rendu est ignoré ici pour la
                // raison qui l'ignore chez `Buff::spend()` : la garde d'au-dessus a déjà répondu.
                ActivationCost::Disempower => $this->disempower->perform($source),
            };
        }

        // 319.7 / 319.6 — un statut a changé, et un Kill a pu vider une Location.
        $this->cleanup->becomesOutstanding($game, CleanupTrigger::StatusChanged);
        $this->cleanup->becomesOutstanding($game, CleanupTrigger::BoardChanged);
    }

    /**
     * **356.2.b / 805.2 — un coût additionnel déclaré doit être un coût que la CARTE offre.**
     *
     * <a id="offerts"></a>
     * ## Ce que la carte offre arrive en argument, comme `carriesAmbush` avant lui
     *
     * `Game/` est une fonction pure d'un plateau et ne lit aucun corpus (§7.3) : « cette carte
     * porte-t-elle `[Accelerate]` » est une question d'artefact, donc elle est **résolue dehors** et
     * passée ici — la troisième fois après le `CardCost` (356), `$ambushes` (822.1.a) et
     * `$isNonUnitGear` (359.2.d).
     *
     * **C'est le second garde de `#deux-gardes` appliqué à un coût.** L'offre n'énumère la forme
     * accélérée que pour une carte qui l'imprime *et* dont le pool peut payer le total
     * (`RiftboundPlayableCards` `#accelerate`), donc ce refus n'est atteignable qu'en contournant la
     * liste — un `play:{i}:base:accelerate` fabriqué à la main sur un sort, ou sur une unité sans le
     * mot-clef. Une liste peut être contournée, une règle non.
     *
     * **Il ne vérifie PAS la payabilité**, et c'est délibéré : `assertCovers()` la pose une étape
     * plus loin sur le **total** (358.2), et poser deux fois la même question donnerait deux codes
     * pour un seul défaut. Celui-ci répond à « ce coût existe-t-il sur cette carte », l'autre à
     * « ce pool le couvre-t-il ».
     *
     * @param list<AdditionalCost> $declared
     * @param list<AdditionalCost> $offered
     *
     * @throws TurnRuleViolationException
     */
    private function assertDeclaredCosts(string $instanceId, array $declared, array $offered): void
    {
        foreach ($declared as $cost) {
            if (in_array($cost, $offered, true)) {
                continue;
            }

            throw new TurnRuleViolationException(sprintf(
                'Rule 356.2.b: card "%s" offers no "%s" additional cost to declare.',
                $instanceId,
                $cost->value,
            ), $cost->rule(), RefusalCode::AdditionalCostNotOffered);
        }
    }

    /**
     * <a id="la-provenance"></a>
     * **356.2.b.1 / 356.1.a / 366.2.a — la provenance d'une forme, vérifiée à l'étape 2** (task-206,
     * {@see FormProvenance} `#verifiee-a-letape-2`).
     *
     * ```
     * 356.2.b.1. Some Optional Costs specified by Passive Abilities on the card being played or another
     *            card are Non-Mandatory, and must be paid only if the player made the choice to pay them
     *            in step 2.
     * ```
     *
     * Deux refus, et chacun garde un mensonge différent hors de la Chain :
     *
     * | Ce qui ne tient pas | Le refus |
     * |---|---|
     * | l'identifiant déclare une provenance que l'offre ne portait pas pour CETTE forme (ou l'inverse) | 356.2.b.1, `additional_cost_not_offered` |
     * | l'objet du Board qui offre la forme n'y est plus | 356.2.b.1, `additional_cost_not_offered` — une passive hors du Board ne spécifie rien (366.1) |
     *
     * **`Game/` ne relit pas la passive** : il ne lit aucun corpus. Ce qu'il vérifie est ce qu'il sait lire —
     * que la forme déclarée est celle que l'offre a servie, et que son objet est encore sur le Board. Posé
     * AVANT le retrait de la carte de sa zone, comme `assertDeclaredCosts()` : rien n'est à défaire.
     *
     * @param list<FormProvenance> $declared
     * @param list<FormProvenance> $offered
     *
     * @throws TurnRuleViolationException
     */
    private function assertProvenances(Boardgame $game, string $instanceId, array $declared, array $offered): void
    {
        if (FormProvenance::idsOf($declared) !== FormProvenance::idsOf($offered)) {
            throw new TurnRuleViolationException(sprintf(
                'Rule 356.2.b.1: card "%s" is not offered under the form provenance "%s".',
                $instanceId,
                implode(',', FormProvenance::idsOf($declared)),
            ), '356.2.b.1', RefusalCode::AdditionalCostNotOffered);
        }

        foreach ($declared as $provenance) {
            $source = $provenance->sourceInstanceId === null ? null : $game->findCard($provenance->sourceInstanceId);

            if ($provenance->sourceInstanceId !== null && ($source === null || !$source->zone()->isOnBoard())) {
                throw new TurnRuleViolationException(sprintf(
                    'Rule 356.2.b.1: the Board object "%s" that offered this form to "%s" is no longer on the Board.',
                    $provenance->sourceInstanceId,
                    $instanceId,
                ), '356.2.b.1', RefusalCode::AdditionalCostNotOffered);
            }
        }
    }

    /**
     * `#la-location-imposee` — le Battlefield dont la carte est l'objet du Board qui offre la forme, ou une levée :
     * un coût qui impose son lieu sans qu'un lieu l'offre ne désigne rien (355.2.b).
     *
     * @param list<FormProvenance> $provenances
     *
     * @throws TurnRuleViolationException
     */
    private function imposedBattlefield(Boardgame $game, string $instanceId, array $provenances): int
    {
        foreach ($provenances as $provenance) {
            foreach ($game->battlefields() as $index => $battlefield) {
                if ($battlefield->card->instanceId === $provenance->sourceInstanceId) {
                    return $index;
                }
            }
        }

        throw new TurnRuleViolationException(
            sprintf('Rule 355.2.b: no battlefield offered the cost "%s" declares.', $instanceId),
            '355.2.b',
            RefusalCode::IllegalLocation,
        );
    }

    private function assertTiming(Boardgame $game, bool $isReaction): void
    {
        if ($game->chainIsEmpty() || $isReaction) {
            return;
        }

        throw new TurnRuleViolationException(
            'Rule 338.1.a.2: a Chain exists, so only a card with Reaction can be played.',
            '338.1.a.2',
            RefusalCode::NotAReaction,
        );
    }

    /**
     * **380 — « *Can primarily be activated while on the Board* »**, et le siège doit la contrôler.
     *
     * <a id="deux-zones-de-source"></a>
     * **TROIS zones** et non une, à la différence d'`AddAbilities::onBoard()` qui ne regarde que la
     * Base :
     *
     * | Zone | Règle | Ce qui l'y met |
     * |---|---|---|
     * | la Base | 107.1.c | la 359.2.c, au bout du Process of Play |
     * | un Battlefield | 107.1.d / 141.1.a.1 | le Standard Move (144), ou la 355.2.a |
     * | la **Legend Zone** | 107.4 / 107.4.c | le montage (104), et rien d'autre n'en sort (107.4.d) |
     *
     * La 146.1 donne à une Unit une **Location** qui est « *the Base or Battlefield it currently
     * occupies* », et la 145.2 n'y met aucune condition de lieu. `Renata Glasc, Mastermind` le dit
     * depuis la carte — « *Use my abilities only while I'm at a battlefield* » — donc une source
     * qu'on ne chercherait qu'à la Base serait introuvable au moment exact où son texte l'autorise.
     *
     * **La troisième a été trouvée par la MESURE** (`RiftboundActivations` `#la-troisieme-zone`) :
     * sur les huit cartes qu'`exhaust:self` ouvre, deux sont des Legends, et un Legend n'arrive
     * jamais par une main.
     *
     * La main est hors d'atteinte **par construction** et pas par une garde : elle n'est pas une
     * zone du Board (107.1, 108.7), donc une capacité activée d'une carte en main ne peut pas être
     * trouvée ici. C'est la 380 tenue par la forme de la recherche.
     *
     * @throws TurnRuleViolationException
     */
    private function sourceOnBoard(Boardgame $game, int $seatIndex, string $instanceId): CardInstance
    {
        $player = $game->player($seatIndex);
        $card = $player->base->find($instanceId);

        if ($card !== null) {
            return $card;
        }

        foreach ($game->battlefields() as $battlefield) {
            foreach ($battlefield->unitsOf($seatIndex) as $unit) {
                if ($unit->instanceId === $instanceId) {
                    return $unit;
                }
            }
        }

        // 190.6.c (task-215) — le carton d'un Battlefield, pour son contrôleur ou pour le joueur du tour : une
        // capacité d'un lieu peut nommer celui qui l'utilise (`#la-capacite-dun-lieu`).
        foreach ($game->battlefields() as $battlefield) {
            if ($battlefield->card->instanceId === $instanceId
                && ($battlefield->controllerIndex() === $seatIndex || $game->turnPlayerIndex() === $seatIndex)
            ) {
                return $battlefield->card;
            }
        }

        // 107.4 — la TROISIÈME zone du Board, et la seule dont un objet ne sorte jamais (107.4.d).
        // Elle est lue ici comme dans l'offre parce que `RiftboundMoveView` `#retenue` l'exige : une
        // liste peut être contournée, une règle non, mais les deux doivent regarder le même Board.
        $legend = $player->legendZone->find($instanceId);

        if ($legend !== null) {
            return $legend;
        }

        throw new TurnRuleViolationException(
            sprintf(
                'Rule 380: seat %d controls no Game Object "%s" on the Board to activate.',
                $seatIndex,
                $instanceId,
            ),
            '380',
            RefusalCode::CardNotOnBoard,
        );
    }

    /**
     * <a id="la-capacite-dun-lieu"></a>
     * **190.6.a / 190.6.c — qui peut activer la capacité d'un Battlefield** (task-215) : son contrôleur (190.6.a),
     * ou — quand la capacité nomme chaque joueur (« *Each player may use this ability once on their turn* »,
     * `Black Market`) — le joueur du tour, qu'il contrôle le lieu ou non (190.6.c, 304). Toute autre source passe.
     *
     * @throws TurnRuleViolationException
     */
    private function assertBattlefieldAbilityControl(
        Boardgame $game,
        int $seatIndex,
        CardInstance $source,
        ?ActivationRestriction $restriction,
    ): void {
        foreach ($game->battlefields() as $battlefield) {
            if ($battlefield->card->instanceId !== $source->instanceId) {
                continue;
            }

            $eachPlayer = $restriction === ActivationRestriction::OncePerOwnTurn && $game->turnPlayerIndex() === $seatIndex;

            if ($battlefield->controllerIndex() !== $seatIndex && !$eachPlayer) {
                throw new TurnRuleViolationException(
                    sprintf('Rule 190.6.a: seat %d does not control the abilities of battlefield "%s".', $seatIndex, $source->instanceId),
                    '190.6.a',
                    RefusalCode::CardNotOnBoard,
                );
            }

            if ($restriction === ActivationRestriction::OncePerOwnTurn && $game->turnPlayerIndex() !== $seatIndex) {
                throw new TurnRuleViolationException(
                    sprintf('Rule 190.6.c: seat %d may use battlefield "%s" only on their own turn.', $seatIndex, $source->instanceId),
                    '190.6.c',
                    RefusalCode::WrongTurnPosition,
                );
            }
        }
    }

    /**
     * **377.2.b** — la condition d'usage de la capacité, sur la source qui la porte (`#restriction`).
     *
     * <a id="un-seul-predicat"></a>
     * **Le prédicat est celui de l'offre, mot pour mot** : `RiftboundActivations` `#restriction`
     * range une activation dans la liste des grisées avec la MÊME fonction, donc ce refus n'est
     * atteignable qu'en contournant la liste — la stance de `#deux-gardes` et de tous les
     * `assertLegal*` de ce dossier. Une seconde lecture de l'état ferait deux verdicts à tenir
     * d'accord à l'octet près, ce que `AddAbility::stillInPool()` `#encore-la` a déjà payé une fois.
     *
     * **`null` n'est pas un aveu ici** : une capacité sans condition d'usage en porte `null`, et une
     * forme que le compilateur ne sait pas lire ne compile **pas** — elle n'atteint donc jamais
     * cette méthode (`RiftboundEffectCompiler` `#restriction-lue`).
     *
     * @throws TurnRuleViolationException
     */
    private function assertUseRestriction(
        Boardgame $game,
        CardInstance $source,
        ?ActivationRestriction $restriction,
        int $abilityIndex = 0,
        int $copies = 1,
        int $empowerBound = 1,
    ): void {
        if ($restriction === null || $restriction->satisfiedBy($game, $source, $abilityIndex, $copies, $empowerBound)) {
            return;
        }

        $message = sprintf(
            'Rule %s: "%s" does not meet the use restriction "%s" of this ability.',
            $restriction->rule(),
            $source->instanceId,
            $restriction->value,
        );

        // Un `throw` PAR code et non un `match` qui en porterait deux : le recensement des refus
        // lit les `throw` et n'y reconnaît qu'un code **littéral**, le premier de ses arguments
        // (`ActivationRestriction` `#le-code-est-au-site`). La seconde case (812.1.c, task-144) a
        // donc son propre site, et la première garde le sien.
        if ($restriction === ActivationRestriction::Legion) {
            throw new TurnRuleViolationException($message, $restriction->rule(), RefusalCode::NoOtherCardFinalized);
        }

        if ($restriction === ActivationRestriction::AtABattlefield) {
            throw new TurnRuleViolationException($message, $restriction->rule(), RefusalCode::SourceNotAtABattlefield);
        }

        if ($restriction === ActivationRestriction::OncePerTurn || $restriction === ActivationRestriction::OncePerOwnTurn) {
            throw new TurnRuleViolationException($message, $restriction->rule(), RefusalCode::AbilityAlreadyUsedThisTurn);
        }

        throw new TurnRuleViolationException($message, $restriction->rule(), RefusalCode::CardAlreadyEmpowered);
    }

    /**
     * **381 + 145.2 / 151.2** — le moment d'une activation, en trois bornes que le règlement écrit
     * séparément (`#timing`).
     *
     * L'ordre des trois refus est celui de leur PORTÉE et non du hasard : le tour d'abord (une
     * activation hors de son tour n'a rien à voir avec l'état), le Showdown ensuite (la borne que
     * la 381 seule ne pose pas), l'état Closed en dernier. Chacun cite la règle qui refuse.
     *
     * @throws TurnRuleViolationException
     */
    private function assertActivationTiming(
        Boardgame $game,
        int $seatIndex,
        ?ActivationPermission $permission,
    ): void {
        // 813.1.c.2 — « *This can be activated during **Closed States** on any player's turn* ».
        // La 310.2 fait d'une Chain non vide un Closed State, et c'est la SEULE des deux
        // permissions qui l'ouvre : la 338.1.a.2 y réserve la légalité à `[Reaction]`.
        if ($permission === ActivationPermission::Reaction && !$game->chainIsEmpty()) {
            return;
        }

        // 806.1.c.2 — « *This can be activated during **showdowns** on any player's turn* », que la
        // 813.1.b accorde aussi à une Reaction. Chain vide exigée : voir juste au-dessus.
        if ($permission !== null && $game->showdown() !== null && $game->chainIsEmpty()) {
            return;
        }

        // 806.2 / 813.2 — « *not restricted to showdowns … **inclusive of all other timings** and
        // options available to the ability as written … or **by default*** ». Une permission
        // AJOUTE une fenêtre, elle n'en retire aucune : ce qui suit est donc la fenêtre par
        // défaut, et elle reste ouverte à une capacité qui porte un mot-clef. C'est ce qui fait
        // que la vérification est un AIGUILLAGE et jamais un court-circuit — une `[Action]` sur
        // une Chain non vide tombe ici et se fait refuser en `not_a_reaction`, ce qu'un `return`
        // anticipé aurait laissé passer.
        if ($game->turnPlayerIndex() !== $seatIndex) {
            throw new TurnRuleViolationException(
                sprintf('Rule 381: seat %d may only activate abilities on their own turn.', $seatIndex),
                '381',
                RefusalCode::NotYourSeat,
            );
        }

        // 145.2 / 151.2 — « *and not during a Showdown* ». La 381 ne suffit pas : un Showdown Open
        // est un Open State (310), donc elle laisserait passer ce que ces deux-là refusent.
        if ($game->showdown() !== null) {
            throw new TurnRuleViolationException(
                'Rules 145.2/151.2: an Activated Ability cannot be used during a Showdown.',
                '145.2',
                RefusalCode::NotDuringShowdown,
            );
        }

        // 381 — « *during an Open State* » : la 310.2 fait d'une Chain non vide un Closed State.
        if (!$game->chainIsEmpty()) {
            throw new TurnRuleViolationException(
                'Rule 381: an Activated Ability can only be activated during an Open State.',
                '381',
                RefusalCode::NotAReaction,
            );
        }
    }

    /**
     * 355.2.a — la Base, ou un Battlefield que ce siège **contrôle**.
     *
     * <a id="deux-gardes"></a>
     * **Le second garde, et il vérifie autre chose que le premier.** `RiftboundPlayableCards`
     * n'énumère que des Locations valides, donc ce refus n'est atteignable que par qui contourne la
     * liste — un client en retard d'un pas, dont le Battlefield vient de changer de mains au
     * Cleanup (190.4.c). C'est exactement la répartition que
     * `RiftboundDiscretionaryAction` `#deux-controles` décrit : une liste peut être contournée, une
     * règle non.
     *
     * Il cite la 355.2.a, qui est bien celle qui refuse, et rend `IllegalLocation` — le même code
     * que `StandardMove` rend pour la 144.4, parce que c'est le même défaut : une destination que
     * la règle n'offre pas.
     *
     * @throws TurnRuleViolationException
     */
    private function assertLocation(
        Boardgame $game,
        int $seatIndex,
        PlayLocation $location,
        bool $ambushes,
        bool $isNonUnitGear,
        string $cardId,
        ?int $facedownAt = null,
        ?int $imposedAt = null,
        // 391.4 (task-218) — la carte jouée, que les fenêtres « *the next unit you play* » décrivent
        // (`PlayPermissions` `#trois-origines`).
        ?CardInstance $played = null,
    ): void {
        // 054.1 / 054.2 — « *Can't beats Can* », et c'est le SEUL refus de cette méthode qui se
        // pose avant la Base : le « *only* » de `Perched Grimwyrm` retire ce que la 355.2.a donnait
        // sans condition ({@see PlayPermissions} `#la-054`). Le troisième garde du geste, comme les
        // deux autres — l'offre ne porte plus cette case, donc elle n'est atteignable que par qui
        // contourne la liste.
        if ($this->playPermissions->forbids($game, $seatIndex, $cardId, !$isNonUnitGear, $location)) {
            throw new TurnRuleViolationException(sprintf(
                'Rule 054.1: a card on the board forbids playing "%s" to "%s".',
                $cardId,
                $location->id(),
            ), '054.1', RefusalCode::IllegalLocation);
        }

        // <a id="la-811-1-d-1"></a>
        // 811.1.d.1 — « *A hidden permanent must be played to that battlefield* », et la
        // 811.1.d.1.a ajoute « *This includes hidden gear, and **overrides the normal restriction**
        // that gear have in only being allowed to be played to base* ». Les deux refus qui suivent
        // sont donc écartés pour cette origine — le 149.2 parce que la règle le nomme, le 355.2.a
        // parce que la 107.3.c garantissait déjà le contrôle du lieu quand la carte y a été cachée.
        // La 054.1 ci-dessus, elle, s'applique : « *Can't beats Can* » précède tout accord.
        // <a id="la-location-imposee"></a>
        // 355.2.b (task-206) — « *Such locations become Valid for the purposes of Playing the Unit* » : un coût qu'un
        // lieu offre et qu'on a payé rend son lieu valide ET l'impose (« *they play it to this battlefield* »,
        // `Dragon Roost`). La forme de la 811.1.d.1 juste en dessous, posée APRÈS la 054.1.
        if ($imposedAt !== null && $location->battlefieldIndex !== $imposedAt) {
            throw new TurnRuleViolationException(sprintf(
                'Rule 355.2.b: the paid cost imposes battlefield %d, not "%s".',
                $imposedAt,
                $location->id(),
            ), '355.2.b', RefusalCode::IllegalLocation);
        }

        if ($imposedAt !== null) {
            return;
        }

        if ($facedownAt !== null) {
            if ($location->battlefieldIndex === $facedownAt) {
                return;
            }

            throw new TurnRuleViolationException(sprintf(
                'Rule 811.1.d.1: a card hidden at battlefield %d must be played there, not to "%s".',
                $facedownAt,
                $location->id(),
            ), '811.1.d.1', RefusalCode::IllegalLocation);
        }

        // <a id="le-gear-deploye"></a>
        // 830.1.b / 830.1.b.1 (task-222) — « *This may be played … to any battlefield* », « *including enemy occupied
        // and open battlefields* », ET « *Play … this only to a battlefield* » : la Base est refusée, chaque Battlefield
        // du Board est valide sans condition de contrôle. C'est l'« *unless an effect specifies otherwise* » de la
        // 149.2, lu sur le mot-clef de la carte jouée ; la 054.1 au-dessus s'applique toujours. Le troisième garde de
        // l'offre (`RiftboundPlayableCards`), atteignable seulement par qui contourne la liste.
        if ($isNonUnitGear && $played !== null && $this->playDestinations->carriesDeploy($played)) {
            if ($location->battlefieldIndex !== null && isset($game->battlefields()[$location->battlefieldIndex])) {
                return;
            }

            throw new TurnRuleViolationException(sprintf(
                'Rule 830.1.b: a gear with [Deploy] can only be played to a battlefield, not to "%s".',
                $location->id(),
            ), '830.1.b', RefusalCode::IllegalLocation);
        }

        if ($location->isBase()) {
            return;
        }

        // 149.2 — « *Gear can only be played to a player's Base unless an effect specifies
        // otherwise.* » Le refus est posé AVANT celui de la 355.2.a, parce qu'ils ne disent pas la
        // même chose : la 355.2.a refuserait un Battlefield que ce siège ne contrôle pas, ce qui
        // laisserait passer un Gear posé sur un Battlefield qu'il contrôle. Un troisième garde
        // comme les deux autres (`#deux-gardes`) — l'offre n'énumère que la Base pour un Gear, donc
        // il n'est atteignable que par qui contourne la liste.
        //
        // **La 149.3 est le FILET et non le garde** : elle rappelle « *for any reason* » un Gear
        // non attaché trouvé à un Battlefield pendant un Cleanup (`Cleanup::recallMisplaced()`),
        // donc la règle prévoit elle-même que ce moteur puisse s'y tromper. Le refus explicite
        // reste préférable — un rappel corrige un état, il n'apprend rien à l'appelant.
        if ($isNonUnitGear) {
            throw new TurnRuleViolationException(sprintf(
                'Rule 149.2: a non-Unit Gear can only be played to its controller\'s Base, not to "%s".',
                $location->id(),
            ), '149.2', RefusalCode::IllegalLocation);
        }

        $battlefield = $game->battlefields()[$location->battlefieldIndex] ?? null;

        if ($battlefield !== null && $battlefield->controllerIndex() === $seatIndex) {
            return;
        }

        // 355.2.b / 822.1.b — la permission qu'un mot-clef ajoute : « *Such locations become Valid
        // for the purposes of Playing the Unit.* » Elle est demandée APRÈS le contrôle de la
        // 355.2.a et jamais à sa place, ce que la 822.1.c exige (« *adds options to locations that
        // are valid* ») — un mot-clef qui remplacerait la liste retirerait la Base à qui le porte.
        if ($ambushes && $this->ambush->grants($game, $seatIndex, $location)) {
            return;
        }

        // 355.2.b / 363 — le MÊME alinéa, accordé cette fois par une passive et non par un
        // mot-clef : « *I can be played to a battlefield where there are enemy units* »
        // (`Rengar, Trophy Hunter`, que la 822.1.d cite) ou « *Friendly units can be played to an
        // occupied battlefield…* » (`Arachnoid Horror`). Elle est demandée APRÈS la 355.2.a et
        // après Ambush, et jamais à leur place : la 822.1.d dit « *expands the normal
        // permissions* », donc les trois s'ajoutent.
        if ($this->playPermissions->grants($game, $seatIndex, $cardId, $location, $played)) {
            return;
        }

        throw new TurnRuleViolationException(sprintf(
            'Rule 355.2.a: seat %d does not control %s, so a Unit cannot enter there.',
            $seatIndex,
            $battlefield === null ? 'that Battlefield' : sprintf('Battlefield "%s"', $battlefield->card->cardId),
        ), '355.2.a', RefusalCode::IllegalLocation);
    }

    /**
     * **822.3 — la Location d'Ambush est relue AVANT que la finalisation ne s'achève.**
     *
     * ```
     * 822.3.   If there are no units at the location chosen before Finalization completes for any
     *          reason, then it is no longer a valid location by Ambush's reasoning and cannot be
     *          played there.
     * 822.3.a. Other effects and permissions may still enable this Unit to be able to be played to
     *          the selected location, but Ambush's permission will not be valid.
     * ```
     *
     * <a id="822-3"></a>
     * ## Ce n'est pas un DÉTECTEUR de départ, c'est la même question posée plus tard
     *
     * « *for any reason* » : la règle ne demande pas de guetter un Move, elle demande que la
     * permission soit **encore vraie** à la finalisation. Un guetteur d'événement se serait tu sur
     * les autres façons de vider un Battlefield — un Kill (429), un Recall (459), la 323.4 d'un
     * Cleanup —, et c'est pourquoi le contrôle passe par le **même** `AmbushPermission::grants()`
     * que l'offre et que `assertLocation()` (`AmbushPermission` `#un-seul-lecteur`).
     *
     * **La 822.3.a est ce qui décide de la FORME du refus** : « *Other effects and permissions may
     * still enable this Unit* ». Ce n'est donc pas « cette Location est morte » mais « *Ambush* ne
     * la donne plus » — le contrôle redemande donc la 355.2.a d'abord, et une unité posée sur un
     * Battlefield qu'on a conquis entre-temps est finalisée sans encombre.
     *
     * **Le moment compte, et il est nommé** : entre l'annonce (355.2, l'étape 2) et la finalisation
     * (358), il y a le Total Cost (356) et le paiement (357, 445) — c'est-à-dire un intervalle où un
     * humain peut taper des runes pendant qu'un Cleanup vide le Battlefield. C'est **le seul** endroit
     * du Process of Play où une Location choisie peut cesser d'être valide, et la 822.3 est la seule
     * règle qui le dise.
     *
     * @throws TurnRuleViolationException
     */
    private function assertAmbushStillGrants(
        Boardgame $game,
        ChainItem $item,
        bool $ambushes,
        ?CardAdditionalCost $cardAdditional = null,
    ): void {
        if (!$ambushes) {
            return;
        }

        $location = PlayLocation::fromId(is_string($item->choice('location'))
            ? $item->choice('location')
            : PlayLocation::BASE);

        // 355.2.a — **la Base est toujours valide, et Ambush n'y est pour rien.** La 822.3 ne parle
        // que d'une Location « *valid by Ambush's reasoning* » ; une unité qui porte le mot-clef et
        // qu'on pose chez soi n'en emprunte aucune, donc il n'y a rien à revérifier.
        //
        // **Cette ligne manquait, et c'est la MESURE qui l'a trouvée** (2026-08-25) : la première
        // partie CPU vs CPU d'un deck à `[Ambush]` s'est arrêtée sur « *no longer controls Units at
        // "base"* », parce que la politique pose à la Base (`RiftboundPlayableCard` `#locations` :
        // la Base est première) et qu'aucun test n'avait joué une unité Ambush ailleurs qu'à un
        // Battlefield. C'est le pendant exact de la première ligne d'`assertLocation()`.
        if ($location->isBase()) {
            return;
        }

        $battlefield = $game->battlefields()[$location->battlefieldIndex] ?? null;

        // 822.3.a — la 355.2.a ensuite : si le siège contrôle ce Battlefield, Ambush n'a plus rien
        // à autoriser et la 822.3 ne le concerne pas.
        if ($battlefield !== null && $battlefield->controllerIndex() === $item->controllerIndex) {
            return;
        }

        if ($this->ambush->grants($game, $item->controllerIndex, $location)) {
            return;
        }

        // 822.3.a / 355.2.b (task-185) — « *You may play me to its battlefield (even if you don't have
        // other units there)* » : la permission que la carte écrit garde la case de l'objet tué pour
        // payer (`CardAdditionalCost` `#vers-le-lieu-du-tue`).
        if ($cardAdditional?->permitsTheKilledLocation === true
            && $item->killedLocationForAdditionalCost() === $location->id()
        ) {
            return;
        }

        throw new TurnRuleViolationException(sprintf(
            'Rule 822.3: seat %d no longer controls Units at "%s", so Ambush no longer makes it a valid Location.',
            $item->controllerIndex,
            $location->id(),
        ), '822.3', RefusalCode::IllegalLocation);
    }
}
