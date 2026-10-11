<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Effect;

use App\Plugin\Riftbound\Game\Delayed\DelayedQuantifier;
use App\Plugin\Riftbound\Game\Delayed\DelayedWindow;
use App\Plugin\Riftbound\Game\Effect\Condition\BoardPredicate;
use App\Plugin\Riftbound\Game\Play\CostModifier;
use App\Plugin\Riftbound\Game\Play\TargetRequirement;
use App\Plugin\Riftbound\Game\Trigger\GameEvent;

/**
 * **391 — le pas qui POSE une capacité retardée**, et qui ne fait rien d'autre.
 *
 * ```
 * 391.    Delayed Abilities are a type of Ability that specifies a window of applicability during
 *         which they are active.
 * 391.4.  Delayed Passive Abilities are Passive Abilities that are applicable only during a
 *         specified window of time. The time that the Delayed Passive Ability applies will be
 *         recognized in the effect that initiates it.
 * ```
 *
 * <a id="pas-un-effet"></a>
 * ## Une TROISIÈME nature d'instruction, et le motif est celui du `modifier`
 *
 * {@see CompiledInstruction} `#pourquoi-deux` disait « une Game Action, ou un effet de couche, et
 * pas davantage ». Une capacité retardée n'est ni l'un ni l'autre : elle ne touche à rien au moment
 * où elle s'exécute — elle **inscrit** une capacité que le plateau portera, et c'est un autre
 * moment qui la lira. C'est mot pour mot la raison qui a donné sa porte à
 * {@see ModifierInstruction} (« *il ne fait rien au plateau, il pose un effet qui s'y appliquera* »),
 * poussée d'un cran : celle-ci ne pose même pas d'effet, elle pose une **attente**.
 *
 * <a id="deux-charges"></a>
 * ## TROIS charges utiles, exclusives, et le compilateur refuse tout le reste par son NOM
 *
 * | ce que la carte écrit | ce que ce pas porte | qui le lit |
 * |---|---|---|
 * | « *Units you play this turn enter ready* » | `$entersReady` + `$applies` | {@see \App\Plugin\Riftbound\Game\Play\EntryStateResolver} (359.2.c/d remplacée) |
 * | « *the next spell you play this turn costs 5 less* » | `$costModifier` | {@see \App\Plugin\Riftbound\Game\Play\CostResolver} (356.4) |
 * | « *When it dies this turn, play a Gold gear token* » | `$event` + `$triggered` | {@see \App\Plugin\Riftbound\Service\GameSetup\RiftboundTriggerDetector} (391.2, 393) |
 * | « *The next time it dies this turn, recall it exhausted instead* » | `$replacement` | {@see \App\Plugin\Riftbound\Game\Replacement\DeathReplacements} (391.3, 370.1.c) |
 * | « *You can hide cards ignoring costs this turn* » | `$hidesIgnoringCosts` | {@see \App\Plugin\Riftbound\Game\Play\CostResolver} (422.2.a, 356.1.b) |
 * | « *you may play a gear … from hand this turn, ignoring its Energy cost* » | `$waivesEnergyCost` + `$applies` | {@see \App\Plugin\Riftbound\Game\Play\CostResolver} (356.1.b.2) |
 * | « *Give the next spell you play this turn [Repeat] equal to its cost* » | `$grantsRepeatAtItsCost` + `$applies` | {@see \App\Plugin\Riftbound\Game\Play\CostResolver} (820.1.c, 206) |
 * | « *the next unit you play this turn has [Accelerate]* » | `$grantsAccelerate` + `$applies` | {@see \App\Plugin\Riftbound\Game\Play\CostResolver} (805.1.b) |
 * | « *the next unit you play this turn can be played to any battlefield* » | `$grantsPermission` + `$applies` | {@see \App\Plugin\Riftbound\Game\Play\PlayPermissions} (355.2.b) |
 *
 * Les deux premières sont des **passives retardées** (391.4) ; la troisième est le **déclencheur**
 * retardé de la 391.2, écrit par la task-90 ; la quatrième est le **Replacement** retardé de la
 * 391.3, écrit par la task-142 — son point d'interception (370.1.c) existe depuis la task-120.
 *
 * <a id="pourquoi-le-declencheur-porte-son-effet"></a>
 * ## Pourquoi le déclencheur porte un `CompiledEffect` et les deux passives non
 *
 * Parce que ce qu'il pose EST un Chain Item, et qu'un Chain Item résout des **pas**. Les deux
 * passives n'exécutent rien — elles répondent à « comment cet objet entre-t-il ? » et « combien
 * coûte cette carte ? » —, donc leur charge est traduite dans le vocabulaire de leur lecteur
 * (`#pourquoi-pas-des-pas`). Ce n'est pas une seconde vérité stockée : cette instruction est
 * elle-même **recompilée** à chaque lecture depuis l'adresse que le plateau porte
 * ({@see \App\Plugin\Riftbound\Game\Delayed\DelayedAbility} `#la-recette`), donc rien de
 * compilé n'atteint jamais un snapshot.
 *
 * <a id="pourquoi-pas-des-pas"></a>
 * ## Pourquoi une charge TYPÉE et pas une `list<EffectStep>`
 *
 * Parce qu'aucun de ses deux lecteurs n'exécute quoi que ce soit. `EntryStateResolver` répond à
 * « *comment cet objet entre-t-il ?* » et `CostResolver` à « *combien coûte cette carte ?* » : ce
 * sont des **lectures**, faites hors de toute résolution, et leur passer des pas exécutables aurait
 * demandé un exécuteur là où il n'y a personne à exécuter. Le compilateur traduit donc
 * `appliedEffect` dans le vocabulaire du lecteur — un booléen d'état d'entrée, un
 * {@see CostModifier} — et refuse tout ce qu'aucun des deux ne sait lire.
 *
 * **`$applies` décrit la carte JOUÉE, pas une cible** (355.9.b) : rien n'est désigné, donc la 355.8
 * n'a aucun occupant ici et `needsTarget()` répond `false`.
 */
final readonly class DelayedInstruction implements CompiledInstruction
{
    /**
     * @param TargetRequirement|null $applies    355.9.b — ce que l'objet de l'événement doit être
     *                                           pour que l'entrée l'atteigne. **`null` seulement
     *                                           pour un déclencheur LIÉ** (359.3.e.14, « *when
     *                                           **it** dies* ») : l'objet est nommé, pas décrit
     * @param bool|null              $entersReady 359.2.c/d remplacée — l'état d'entrée que l'entrée
     *                                            écrit, `null` quand ce n'est pas sa charge utile
     * @param CostModifier|null      $costModifier 356.4 — la remise que l'entrée crée
     * @param GameEvent|null         $event        391.2 — le fait qui fera partir la capacité
     * @param CompiledEffect|null    $triggered    391.2 — l'effet que le Chain Item résoudra
     * @param bool                   $bound        359.3.e.14 — l'entrée surveille l'objet qu'un pas
     *                                             ANTÉRIEUR a désigné, et non une population
     */
    public function __construct(
        public DelayedWindow $window,
        public DelayedQuantifier $quantifier,
        public ?TargetRequirement $applies,
        public ?bool $entersReady = null,
        public ?CostModifier $costModifier = null,
        public ?GameEvent $event = null,
        public ?CompiledEffect $triggered = null,
        public bool $bound = false,
        public ?int $watchesStep = null,
        /**
         * <a id="le-rang-vise"></a>
         * **359.3.e.14 — le rang du pas dont l'objet désigné est ce que l'effet retardé VISE.**
         *
         * ```
         * 393. … regardless of whether the source of the Delayed Ability is still on the board …
         * ```
         *
         * « *Take control of an enemy unit … Lose control of **that unit** and recall it at end of
         * turn* » (`Hostile Takeover`) : ce que la capacité retardée fait porte sur l'objet que le
         * **SORT** a désigné, et une capacité retardée se **recompile seule** depuis sa recette —
         * ses `bindings` partent donc vides et la liaison ne résoudrait rien
         * ({@see \App\Plugin\Riftbound\Game\Delayed\DelayedAbility} `#la-recette`).
         *
         * **Il est DISTINCT de `$watchesStep`**, et les confondre ferait une capacité qui ne
         * partirait jamais : le premier dit ce que le DÉCLENCHEUR surveille (« *when **it** dies* »,
         * comparé à l'objet du fait), celui-ci ce que l'EFFET vise. `Hostile Takeover` surveille un
         * fait de PHASE — `ending_step_started`, qui ne concerne aucun objet — et vise une unité.
         *
         * **Le RANG voyage et jamais l'instance**, la stance de `$watchesStep` et de `$actorStep` :
         * l'inscription le résout une fois, au moment où la table de la 355.15 est encore là.
         */
        public ?int $appliesToStep = null,
        /**
         * <a id="le-bonus-dune-fenetre"></a>
         * **713 / 391.4 — le Bonus Damage qu'une fenêtre accorde à la carte qu'elle nomme.**
         *
         * ```
         * 713. Bonus Damage is an intrinsic property that can be granted to Deal actions …
         * ```
         *
         * La QUATRIÈME charge utile, et la troisième **passive** : « *The next spell you play this
         * turn deals 1 Bonus Damage* » (`Ravenborn Tome`) ne s'exécute pas — elle se **lit**, au
         * moment où le sort qu'elle a nommé blesse quelqu'un. Son lecteur est
         * {@see \App\Plugin\Riftbound\Game\Damage\BonusDamage} `#au-play-et-non-au-deal`, qui
         * la consomme au PLAY et la note sur le Chain Item.
         */
        public ?int $bonusDamage = null,
        /**
         * <a id="le-replacement-retarde"></a>
         * **391.3 / 370.1.b — ce qui arrive À LA PLACE de la mort de l'objet lié.**
         *
         * ```
         * 391.3. Delayed Replacements are Replacement Effects that can be recognized by specifying
         *        the effect they are replacing at a specific time, or "the [Nth] time" …
         * ```
         *
         * La CINQUIÈME charge utile, et la TROISIÈME sorte de la 391 : « *The next time it dies
         * this turn, recall it exhausted **instead*** » (`Highlander`) n'est ni une passive qui se
         * lit ni un déclencheur qui part — c'est un Replacement, donc un point d'interception AVANT
         * l'événement (370.1.c) que {@see \App\Plugin\Riftbound\Game\Action\Kill} `#linterception`
         * fournit depuis la task-120.
         *
         * **`$applies` est `null` et `$bound` est vrai** : l'objet est NOMMÉ (359.3.e.14), jamais
         * décrit — c'est ce que le `choose` du rang précédent a désigné.
         *
         * @var list<\App\Plugin\Riftbound\Game\Replacement\ReplacementInstruction>
         */
        public array $replacement = [],
        /**
         * <a id="sans-les-tokens"></a>
         * **185.2.a / 179 — la carte jouée ne doit PAS être un token** (« *your **non-token** units
         * cost [1] more* », `Vaults of Helia`, task-140). Un token se joue comme la carte de son type
         * (350.2), donc une fenêtre qui l'écarte doit le dire. Lu par le seul site du coût, et
         * seulement sur une charge utile de coût.
         */
        public bool $excludesTokens = false,
        /**
         * <a id="prevenir-une-categorie"></a>
         * **438 / 418.6 — « *Prevent all spell and ability damage this turn* »** (`Unyielding Spirit`,
         * task-151) : la SIXIÈME charge utile, lue au site des dégâts par
         * {@see \App\Plugin\Riftbound\Game\Damage\DamagePrevention} `#deux-formes`. Rien n'est
         * stocké de plus qu'une entrée retardée `each` / `ThisTurn` : la fenêtre EST la durée.
         */
        public bool $preventsSpellAndAbilityDamage = false,
        /**
         * <a id="sauf-si"></a>
         * **812.1.b.1 — « *[Legion] — Kill it now INSTEAD* »** (`Noxian Guillotine`, task-158) : la
         * condition sous laquelle l'inscription n'a PAS lieu, parce que le `[Text]` d'une Dependent
         * Ability l'a remplacée ({@see \App\Plugin\Riftbound\Service\GameSetup\LegionAbility}
         * `#kill-it-now-instead`). Lue à la résolution, au rang de l'inscription ; `null` pour toute
         * autre capacité retardée. Recompilée, jamais stockée.
         */
        public ?BoardPredicate $unless = null,
        /**
         * **371.2 — le coût d'un Replacement retardé OPTIONNEL** (« *you may pay [Fury] to recall it
         * exhausted instead* », `Unlicensed Armory`, task-160), `null` partout ailleurs. Recompilé,
         * jamais stocké : l'entrée porte une recette ({@see \App\Plugin\Riftbound\Game\Replacement\ReplacementCost}).
         */
        public ?\App\Plugin\Riftbound\Game\Replacement\ReplacementCost $replacementCost = null,
        /**
         * <a id="cacher-sans-payer"></a>
         * **422.2.a / 356.1.b — « *You can hide cards ignoring costs this turn* »** (`Guerilla Warfare`,
         * task-161) : la SEPTIÈME charge utile, et une permission de COÛT posée sur un JOUEUR — le
         * siège de l'entrée (740.1.a). Lue par le seul site du coût d'un Hide
         * ({@see \App\Plugin\Riftbound\Game\Play\CostResolver} `#cacher-sans-payer`), qui met la
         * composante de base à zéro. **`$applies` reste `null`** : la population est celle que la
         * 422.2.a rend cachable, et la décrire une seconde fois serait une vérité à tenir d'accord.
         * Recompilée, jamais stockée.
         */
        public bool $hidesIgnoringCosts = false,
        /**
         * <a id="jouer-sans-lenergie"></a>
         * **356.1.b.2 / 391.4 — « *you may play a gear with Energy cost no more than [7] from hand
         * this turn, ignoring its Energy cost* »** (`Jayce, Man of Progress`, task-166) : la
         * HUITIÈME charge utile, une permission de coût posée pour le tour et consommée par la
         * première carte jouée DEPUIS LA MAIN que `$applies` admet (type et coût imprimé, 206). Lue par
         * {@see \App\Plugin\Riftbound\Game\Play\CostResolver} `#jouer-sans-lenergie`, qui met à zéro la
         * seule composante d'Énergie de base — la Power reste due (356.1.b.2). Recompilée, jamais
         * stockée.
         */
        public bool $waivesEnergyCost = false,
        /**
         * <a id="un-repeat-a-son-cout"></a>
         * **820.1.c / 820.1.d / 206 / 801.3.a — « *Give the next spell you play this turn [Repeat]
         * equal to its cost* »** (`Temporal Portal`, task-166, ⚖️ n°1 option A) : la NEUVIÈME charge
         * utile. La carte admise reçoit un `[Repeat]` dont le coût est son propre coût IMPRIMÉ (206),
         * un coût additionnel OPTIONNEL offert à son jeu (820.1.d) ; l'entrée est consommée par le
         * premier sort joué que `$applies` admet, qu'il déclare la répétition ou non (« *the next
         * spell* »). Lue par {@see \App\Plugin\Riftbound\Game\Play\CostResolver::grantedRepeatCost()}.
         */
        public bool $grantsRepeatAtItsCost = false,
        /**
         * <a id="prevenir-le-prochain-degat"></a>
         * **438 / 438.1.b.2 / 438.7 / 391.3 — « *The next time that unit would be dealt damage this
         * turn, prevent it* »** (`Counter Strike`, task-170, ⚖️ n°1 option A) : la DIXIÈME charge
         * utile, un Replacement retardé (438.7) que le PREMIER dégât infligé à l'objet surveillé
         * consomme, quelle que soit sa quantité. Le nombre est la Prevent Value (438.1.b.1.a) :
         * un entier, ou `DamagePrevention::ALL` pour « *All* » (438.1.b.1.b) — « *prevent it* »
         * prévient tout ce dégât-là. Lue par {@see \App\Plugin\Riftbound\Game\Damage\DamagePrevention}
         * `#le-prochain-degat` ; l'objet est NOMMÉ (`$bound`), jamais décrit. Recompilée, jamais
         * stockée : l'entrée retardée existe depuis la 1.38.
         */
        public ?int $preventsNextDamage = null,
        /**
         * <a id="regarder-les-cartes-cachees"></a>
         * **128.4 / 129.4 — « *You can look at their facedown cards this turn* »** (`Scuttle Crab`,
         * task-181) : la ONZIÈME charge utile, une permission de LECTURE posée sur un JOUEUR — le
         * siège de l'entrée — pour le tour. Une carte face cachée est Private (129.4), donc seul son
         * contrôleur la lit (128.4) ; la carte écrit l'exception, bornée au tour. Lue par le seul site
         * qui sert une carte cachée ({@see \App\Plugin\Riftbound\Service\GameSetup\RiftboundBattlefieldView}
         * `#la-facedown-zone`). **`$applies` reste `null`** : la population est celle que la 129.4 rend
         * privée. Recompilée, jamais stockée.
         */
        public bool $looksAtFacedownCards = false,
        /**
         * <a id="par-un-adversaire"></a>
         * **391.5 / 383.4.d.2.b — « *When THEY hold* »** (task-185, `Ashe, Focused`) : le fait ne compte
         * que s'il est accompli par un ADVERSAIRE du contrôleur de l'entrée — en Duel, le joueur que
         * la capacité génératrice a désigné (355.9.a, `playerRole: opponent`). `false` : par qui que ce
         * soit. Posé seulement sur un déclencheur retardé.
         */
        public bool $byAnOpponent = false,
        /**
         * <a id="n-fois"></a>
         * **391.2 — « *The NEXT THREE TIMES you play a unit this turn, draw 1* »** (`Fanfare`, task-211) : le
         * nombre de faits qu'un déclencheur `first` attend avant d'être épuisé, `null` pour « *the next* »
         * seul (une fois). Recopié à l'inscription en compte RESTANT sur l'entrée du plateau
         * ({@see \App\Plugin\Riftbound\Game\Delayed\DelayedAbility} `#n-fois`), décrémenté à chaque départ.
         * Posé seulement sur un déclencheur retardé `first`.
         */
        public ?int $times = null,
        /**
         * <a id="un-accelerate-a-la-prochaine"></a>
         * **805 / 391.4 — « *the next unit you play this turn has [Accelerate]* »** (`Firelights' Hideout`,
         * task-215) : la DOUZIÈME charge utile, un mot-clef accordé à la PROCHAINE unité que `$applies` admet.
         * `[Accelerate]` ne sert qu'au jeu (805.2.a) : la passive OUVRE donc le coût additionnel optionnel de la
         * 805.1.b à cette unité, lue par l'offre et le paiement
         * ({@see \App\Plugin\Riftbound\Game\Play\CostResolver::grantsDelayedAccelerate()}), et l'entrée est
         * consommée par la première unité jouée qu'elle admet, qu'elle paie l'accélération ou non (« *the next
         * unit* »). Recompilée, jamais stockée.
         */
        public bool $grantsAccelerate = false,
        /**
         * <a id="une-permission-a-la-prochaine"></a>
         * **355.2.b / 391.4 — « *The next unit you play this turn (even from face down) can be played to any
         * battlefield* »** (`Last Caress`, task-218) : la TREIZIÈME charge utile, un droit de Location accordé à la
         * PROCHAINE unité que `$applies` admet. La même lecture « *la prochaine carte jouée* » que
         * `$grantsAccelerate` et `$grantsRepeatAtItsCost` ({@see \App\Plugin\Riftbound\Game\Delayed\NextPlayedCard}),
         * lue par {@see \App\Plugin\Riftbound\Game\Play\PlayPermissions} `#trois-origines` et consommée au jeu de
         * l'unité admise. Recompilée, jamais stockée.
         */
        public ?\App\Plugin\Riftbound\Game\Layers\GrantedPermission $grantsPermission = null,
        /**
         * **811.1.d.1 levée — « *(even from face down)* »** (`Last Caress`) : le droit de `$grantsPermission` vaut
         * aussi pour une carte jouée depuis une Facedown Zone, dont la Location est sinon FORCÉE au lieu où elle était
         * cachée. Posé seulement avec `$grantsPermission`.
         */
        public bool $evenFromFacedown = false,
        /**
         * <a id="le-compte-note"></a>
         * **391.2 / 359.3.e.11 (task-228) — le rang de l'effet englobant dont les objets TUÉS sont comptés**, `null`
         * partout ailleurs : « *Kill any number of friendly Bomb tokens. At end of turn, play THAT MANY Bomb tokens to
         * a single battlefield* » (`Hexplosive Minefield`). Le compte est pris à l'inscription — les désignées de ce
         * rang qui ont rejoint un Trash, c'est-à-dire ce que l'instruction a FAIT (⚖️ n°3 de la task-228, option A) —
         * et voyage dans l'adresse de l'entrée (`DelayedAbility::countKey()`) : la recompilation de l'effet
         * retardé ne peut plus le relire du plateau, le pas qui a tué a fini de résoudre (393). Zéro tué
         * n'inscrit rien (X = 0).
         */
        public ?int $countsKilledAt = null,
    ) {
        if ($waivesEnergyCost && $applies === null) {
            // `#jouer-sans-lenergie` — la permission décrit la carte qu'elle laisse jouer (355.9.b).
            throw new \LogicException('Rule 356.1.b.2: an energy waiver describes the card it lets be played.');
        }

        if ($excludesTokens && $costModifier === null) {
            // `#sans-les-tokens` — seul le site du coût lit ce champ.
            throw new \LogicException('Rule 185.2.a: only a delayed cost modifier sets tokens aside.');
        }

        $payloads = ($entersReady === null ? 0 : 1) + ($costModifier === null ? 0 : 1)
            + ($triggered === null ? 0 : 1) + ($bonusDamage === null ? 0 : 1)
            + ($replacement === [] ? 0 : 1) + ($preventsSpellAndAbilityDamage ? 1 : 0)
            + ($hidesIgnoringCosts ? 1 : 0) + ($waivesEnergyCost ? 1 : 0) + ($grantsRepeatAtItsCost ? 1 : 0)
            + ($preventsNextDamage === null ? 0 : 1) + ($looksAtFacedownCards ? 1 : 0) + ($grantsAccelerate ? 1 : 0)
            + ($grantsPermission === null ? 0 : 1);

        if ($evenFromFacedown && $grantsPermission === null) {
            // `#une-permission-a-la-prochaine` — « *even from face down* » qualifie un droit de Location, rien d'autre.
            throw new \LogicException('Rule 811.1.d.1: only a delayed play permission reaches a facedown card.');
        }

        if ($payloads !== 1) {
            // Du code moteur qui s'est trompé, jamais un joueur : le compilateur ne construit ce
            // pas qu'après avoir reconnu l'une des trois formes, et refusé toutes les autres.
            throw new \LogicException('Rule 391: a delayed ability carries exactly one payload.');
        }

        if (($event === null) !== ($triggered === null)) {
            // 391.2 — un déclencheur sans son fait, ou un fait sans son effet : les deux moitiés
            // arrivent ensemble ou la capacité ne partirait jamais / partirait à vide.
            throw new \LogicException('Rule 391.2: a delayed trigger carries both its event and its effect.');
        }

        if ($triggered === null && $replacement === [] && !$hidesIgnoringCosts && $preventsNextDamage === null
            && !$looksAtFacedownCards && $applies === null
        ) {
            // 391.4 — une passive retardée DÉCRIT la population qu'elle atteint (355.9.b) ; sans
            // elle, ses deux lecteurs ne sauraient de quel objet ils parlent. **Un Replacement
            // retardé fait exception** : la 391.3 NOMME son objet (359.3.e.14), et le décrire
            // remplacerait la mort de n'importe quelle unité amie.
            throw new \LogicException('Rule 391.4: a delayed passive ability describes what it applies to.');
        }

        if ($times !== null && ($triggered === null || $quantifier !== DelayedQuantifier::First || $times < 2)) {
            // `#n-fois` — un compte de faits se pose sur un déclencheur « *the next* », et compte au moins deux.
            throw new \LogicException('Rule 391.2: only a "next N times" delayed trigger counts its occurrences.');
        }

        if ($bound && $applies !== null) {
            // 383.4.a — un déclencheur surveille soit un objet NOMMÉ (359.3.e.14, « *when **it**
            // dies* »), soit une population DÉCRITE, jamais les deux. **Les deux à `null` est une
            // TROISIÈME réponse et non une absence** : l'événement ne nomme aucun objet — une phase
            // (317.1.a, 315.2.a.1), que `Targon's Peak` surveille.
            throw new \LogicException('Rule 383.4.a: a delayed trigger watches either a bound object or a described one.');
        }
    }

    public function rule(): string
    {
        return '391';
    }

    /**
     * Le nom que le journal, la couverture et un refus lisent — **le mot de la règle**, jamais ce
     * que la charge utile fera : ce qui s'exécute ici est une inscription, et deux cartes qui
     * inscrivent deux choses ouvrent le même chantier.
     */
    public function label(): string
    {
        return 'delayed';
    }

    /** L'inscription, sauf sous cette condition (`#sauf-si`). */
    public function unlessThat(BoardPredicate $condition): self
    {
        return new self(
            $this->window,
            $this->quantifier,
            $this->applies,
            $this->entersReady,
            $this->costModifier,
            $this->event,
            $this->triggered,
            $this->bound,
            $this->watchesStep,
            $this->appliesToStep,
            $this->bonusDamage,
            $this->replacement,
            $this->excludesTokens,
            $this->preventsSpellAndAbilityDamage,
            $condition,
            $this->replacementCost,
            $this->hidesIgnoringCosts,
            $this->waivesEnergyCost,
            $this->grantsRepeatAtItsCost,
            $this->preventsNextDamage,
            $this->looksAtFacedownCards,
            $this->byAnOpponent,
            $this->times,
            $this->grantsAccelerate,
            $this->grantsPermission,
            $this->evenFromFacedown,
            $this->countsKilledAt,
        );
    }

    /**
     * <a id="le-rang-surveille"></a>
     * **359.3.e.14 — le RANG du pas dont l'objet désigné est celui que l'entrée surveillera.**
     *
     * Il est posé par le compilateur et non par le lecteur de nœud : la table des liaisons est la
     * sienne, et le lecteur ne connaît qu'un `bindingId`. Ce n'est **pas** un
     * {@see EffectStep::$boundToStep} — celui-là dit « ce pas AGIT sur la cible d'un autre », et un
     * pas `delayed` n'agit sur rien (`needsTarget()` répond `false`, et {@see EffectStep} refuse un
     * lien sur un effet sans cible). Ici l'objet n'est pas visé, il est **regardé**.
     */
    public function watching(int $stepIndex): self
    {
        return new self(
            $this->window,
            $this->quantifier,
            $this->applies,
            $this->entersReady,
            $this->costModifier,
            $this->event,
            $this->triggered,
            $this->bound,
            $stepIndex,
            $this->appliesToStep,
            $this->bonusDamage,
            $this->replacement,
            $this->excludesTokens,
            replacementCost: $this->replacementCost,
            hidesIgnoringCosts: $this->hidesIgnoringCosts,
            waivesEnergyCost: $this->waivesEnergyCost,
            grantsRepeatAtItsCost: $this->grantsRepeatAtItsCost,
            preventsNextDamage: $this->preventsNextDamage,
            looksAtFacedownCards: $this->looksAtFacedownCards,
            byAnOpponent: $this->byAnOpponent,
            times: $this->times,
            grantsAccelerate: $this->grantsAccelerate,
            grantsPermission: $this->grantsPermission,
            evenFromFacedown: $this->evenFromFacedown,
            countsKilledAt: $this->countsKilledAt,
        );
    }

    /**
     * **359.3.e.14 — l'inscription VISE l'objet que ce rang a désigné** (`#le-rang-vise`).
     *
     * Le jumeau de `watching()`, et jamais le même champ : « surveillé » et « visé » sont deux
     * questions, et `Hostile Takeover` surveille une PHASE en visant une unité.
     */
    public function applyingTo(int $stepIndex): self
    {
        return new self(
            $this->window,
            $this->quantifier,
            $this->applies,
            $this->entersReady,
            $this->costModifier,
            $this->event,
            $this->triggered,
            $this->bound,
            $this->watchesStep,
            $stepIndex,
            $this->bonusDamage,
            $this->replacement,
            $this->excludesTokens,
            replacementCost: $this->replacementCost,
            hidesIgnoringCosts: $this->hidesIgnoringCosts,
            waivesEnergyCost: $this->waivesEnergyCost,
            grantsRepeatAtItsCost: $this->grantsRepeatAtItsCost,
            preventsNextDamage: $this->preventsNextDamage,
            looksAtFacedownCards: $this->looksAtFacedownCards,
            byAnOpponent: $this->byAnOpponent,
            times: $this->times,
            grantsAccelerate: $this->grantsAccelerate,
            grantsPermission: $this->grantsPermission,
            evenFromFacedown: $this->evenFromFacedown,
            countsKilledAt: $this->countsKilledAt,
        );
    }

    /**
     * **391.2 — cette inscription pose-t-elle une capacité qui PART, plutôt qu'une passive ?**
     *
     * Le seul prédicat de cette classe, et il est lu par le détecteur et par personne d'autre :
     * `EntryStateResolver` et `CostResolver` lisent leur propre charge (`$entersReady`,
     * `$costModifier`) et n'ont aucune question à poser sur les deux autres.
     */
    /**
     * **359.3.f.3 — l'effet retardé nomme-t-il un LIEU de sa source** (« *to this battlefield* », « *here* ») ?
     * (task-209, `Iascylla`). Une capacité retardée n'a aucune source quand elle résout (393) : le lieu se NOTE à
     * l'inscription ({@see \App\Plugin\Riftbound\Game\Delayed\DelayedAbility} `#le-lieu-note`), et seule une
     * entrée qui le lit en note un.
     */
    /** `#le-compte-note` — la même inscription, qui compte les tués du rang `$stepIndex` de l'effet englobant. */
    public function countingKilledAt(int $stepIndex): self
    {
        if ($this->triggered === null) {
            throw new \LogicException('Rule 391.2: only a delayed trigger plays a noted count of objects.');
        }

        return new self(
            $this->window,
            $this->quantifier,
            $this->applies,
            $this->entersReady,
            $this->costModifier,
            $this->event,
            $this->triggered,
            $this->bound,
            $this->watchesStep,
            $this->appliesToStep,
            $this->bonusDamage,
            $this->replacement,
            $this->excludesTokens,
            $this->preventsSpellAndAbilityDamage,
            $this->unless,
            $this->replacementCost,
            $this->hidesIgnoringCosts,
            $this->waivesEnergyCost,
            $this->grantsRepeatAtItsCost,
            $this->preventsNextDamage,
            $this->looksAtFacedownCards,
            $this->byAnOpponent,
            $this->times,
            $this->grantsAccelerate,
            $this->grantsPermission,
            $this->evenFromFacedown,
            $stepIndex,
        );
    }

    public function referencesItsLocation(): bool
    {
        foreach ($this->triggered->steps ?? [] as $step) {
            if ($step->derivesDestinationFromSource()) {
                return true;
            }
        }

        return false;
    }

    public function isTrigger(): bool
    {
        return $this->triggered !== null;
    }

    /** `false` — rien n'est désigné : `$applies` DÉCRIT une population (355.9.b, 355.10.d). */
    public function needsTarget(): bool
    {
        return false;
    }

    /** `false` — l'inscription ne regarde aucune main. */
    public function choosesFromHand(): bool
    {
        return false;
    }

    /** `false` — ni le dessus d'aucun deck. */
    public function looksAtTheTopOfTheDeck(): bool
    {
        return false;
    }

    /** `false` — une capacité retardée n'agit sur aucun objet, sa source comprise. */
    public function mayNameItsSource(): bool
    {
        return false;
    }

    /** `false` — une inscription ne porte aucun nombre ; le montant vit dans sa charge utile. */
    public function takesAmount(): bool
    {
        return false;
    }

    /** `false` — même raison. */
    public function needsAmount(): bool
    {
        return false;
    }
}
