<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Cleanup;

use App\Plugin\Riftbound\Game\Action\Kill;
use App\Plugin\Riftbound\Game\Action\ZoneTransfer;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Combat\CombatOpening;
use App\Plugin\Riftbound\Game\Combat\Showdown;
use App\Plugin\Riftbound\Game\Layers\AlternateCostKeyword;
use App\Plugin\Riftbound\Game\Layers\EffectDuration;
use App\Plugin\Riftbound\Game\Layers\KeywordsResolver;
use App\Plugin\Riftbound\Game\Layers\ModifierOperation;
use App\Plugin\Riftbound\Game\Layers\PrintedCharacteristics;
use App\Plugin\Riftbound\Game\Layers\TriggeredKeyword;
use App\Plugin\Riftbound\Game\Layers\VictoryScore;
use App\Plugin\Riftbound\Game\Trigger\EmittedEvent;
use App\Plugin\Riftbound\Game\Trigger\EventFact;
use App\Plugin\Riftbound\Game\Trigger\EventFacts;
use App\Plugin\Riftbound\Game\Trigger\GameEvent;
use App\Plugin\Riftbound\Game\TurnState;
use App\Plugin\Riftbound\Game\Zone;
use App\Plugin\Riftbound\Game\ZoneId;

/**
 * **Le Cleanup** (règles 318-324) — la routine centrale qui transforme « les effets se sont
 * appliqués » en « le Board est cohérent ». Fonction pure d'un `Boardgame`, comme le moteur de tour
 * (`RiftboundTurnEngine` `#pure`) : aucun dépôt, aucune session, aucun snapshot.
 *
 * <a id="pas-une-phase"></a>
 * ## Ce n'est pas une position du tour, et c'est tranché
 *
 * La 319 en fait une **Outstanding Task** rendue telle après chaque transition, chaque ajout à la
 * Chain, chaque entrée sur le Board et chaque Move — donc plusieurs dizaines de fois par tour, à
 * l'intérieur des phases. `Phase` reste à six cases (arbitrage Raulnet du 2026-08-12, sur relecture
 * de la règle) ; le septième emplacement de la maquette du thème est une erreur de spec de design,
 * à remonter à `docs/getdesign.md`.
 *
 * <a id="les-quatorze"></a>
 * ## Le contenu d'un Cleanup est la liste ORDONNÉE des quatorze sous-étapes de la 323
 *
 * `sequence()` les suit dans la numérotation du règlement, y compris celles qui n'ont encore rien à
 * constater. **Une étape vide reste nommée** : un Cleanup qui sauterait de 323.1 à 323.4 aurait
 * l'air complet, et le jour où le Combat arrive personne ne saurait plus où ses constats vont.
 * C'est le même arbitrage que les deux tâches vides du tour (`TurnTaskId::hasProducer()`).
 *
 * | 323 | Étiquette du règlement | Ici |
 * |---|---|---|
 * | 323.1 | 1. | **écrite** — le Victory Check (474), qui n'est plus vérifié « là où on y pense » |
 * | 323.2 | 2. | **écrite (task-06)** — désignations Attacker/Defender, dont elle est le seul écrivain |
 * | 323.3 | 3. | **écrite** — l'inventaire des Lethal Damage (142.4) que 808.1.d.2 et 3a consomment |
 * | 808.1.d.2 | — | **écrite** — les déclenchements de mort partent AVANT le Kill ; l'ancienne étape « 3a » de la 323, retirée par la révision 2026-10-09, le disait aussi (ADR 0140) |
 * | 323.4 | 3a. | **écrite** — les Units à Lethal Damage vont au Trash de leur propriétaire |
 * | 323.5 | 4. | **écrite (task-06)** — perte de contrôle d'un Battlefield inoccupé (190.4.c) |
 * | 323.6 | 5. | **écrite pour ce qu'elle peut constater** — voir `recallMisplaced()` |
 * | 323.7 / 323.8 / 323.9 | 6. à 7a. | **dérivées (task-06)** — le Staged est un nom, pas une marque (`stageShowdowns()` `#staging-derive`) |
 * | 323.10 | 8. | **écrite (task-06)** — Contested retiré, et rappliqué par la 323.10.a |
 * | 323.11 / 323.12 | 9. / 10. | **vides et elles doivent le rester** — la condition est dérivable, `RiftboundTurnEngine` la lit (`beginStagedShowdown()` `#ne-fait-rien-et-cest-la-regle`) |
 * | 323.13 | 10a. | **écrite (task-06), atteignable (task-225)** — un Showdown devient un Combat Showdown, `#la-promotion` |
 *
 * **Une quinzième passe suit les quatorze, et elle n'a pas de numéro dans la 323** :
 * `observeMight()` (709, task-25), le détecteur de transition qui crie `became_mighty`. Elle est
 * ici parce que la 319 fait du Cleanup le seul point de passage de tout changement d'état, et
 * **après** tout le reste parce que la 323.2 et la 3d encadrent la valeur qu'elle lit
 * (`observeMight()` `#la-derniere-passe`). Elle ne constate rien au sens de la 322 : elle
 * **compare**, et son rapport est un événement.
 *
 * <a id="deux-exclusions"></a>
 * ## Les deux exclusions mutuelles sont dans la STRUCTURE, pas en garde-fous épars
 *
 * ```
 * 320.   While a Cleanup is occurring, Chain Items cannot be Finalized or Resolved.
 * 320.1. New Pending Items can be added, but Finalized Items cannot be executed and Priority and
 *        Focus are not passed or awarded.
 * 321.   Similarly, while Chain Items are Resolving, a Cleanup cannot occur.
 * 321.1. If an event occurs during the Resolution of a Chain Item that qualifies for a Cleanup,
 *        that Cleanup will be made an Outstanding Task.
 * ```
 *
 * - **320 tient parce que cette classe ne connaît pas `ChainProcess`.** Il n'y a pas d'appel à
 *   finaliser, à résoudre ni à `grantPriorityTo()` à écrire de travers : la seule chose qu'un
 *   Cleanup fasse à la Chain est d'y **poser** de quoi la nourrir, ce que la 320.1 autorise
 *   explicitement — et il le fait par un **événement** plutôt que par un item, si bien que même la
 *   pose est hors de portée (`deathTriggers()` `#par-evenement`) ;
 * - **321 tient parce que `EffectExecutor` ne connaît pas cette classe.** Une résolution exécute
 *   ses effets « *in their entirety* » (340.1, `EffectExecutor` `#atomique`) et c'est
 *   `PlayCard::resolveTopItem()` qui rend le Cleanup Outstanding **après** — ce qui est la 321.1
 *   mot pour mot ;
 * - **et le ré-entrant est traité comme la 322 le demande** : un appelant qui rendrait un Cleanup
 *   Outstanding pendant qu'un Cleanup court n'en démarre pas un second en pile, il fait faire un
 *   tour de plus à la boucle (`#point-fixe`). 322.1 : « *These new Cleanups are themselves
 *   Outstanding Tasks.* »
 *
 * <a id="point-fixe"></a>
 * ## Le point fixe (322), et le plafond qui LÈVE
 *
 * « *repeating until a Cleanup occurs with no new change in the game's state* ». La boucle
 * recommence tant que le rapport dit qu'elle a constaté quelque chose. Son plafond n'est **pas un
 * seuil de jeu** — ce dépôt n'en choisit aucun — c'est un détecteur de défaut : un Cleanup qui ne
 * converge pas est un bug de règle, et un bug de règle doit se voir bruyamment plutôt que geler la
 * partie dans une boucle infinie.
 *
 * <a id="ne-decide-rien"></a>
 * ## Il ne décide RIEN
 *
 * Quand un constat exige un choix — ordonner les Deathknell simultanés d'un même siège (382,
 * 808.2.a), choisir le Battlefield où un Showdown commence (323.11) — le Cleanup pose la tâche et
 * rend la main ; c'est l'orchestration (task-07) qui demandera. L'ordre **entre** sièges, lui, est
 * une dérivation (383.3.d.1) et il est écrit, dans `RiftboundTriggerDetector` `#ordre`. L'ordre
 * **intra**-siège reste déterministe et arbitraire : c'est l'écart nommé de `.agent/roadmap.md`, et
 * il n'a toujours aucune paire de capacités du corpus pour le rendre observable.
 */
final class Cleanup
{
    /**
     * Le plafond d'itérations de la 322 (`#point-fixe`).
     *
     * Trente-deux et pas huit : il faut qu'aucun plateau **légal** ne l'atteigne, sans quoi le
     * garde-fou deviendrait lui-même un bug. Chaque tour de boucle qui recommence a constaté
     * quelque chose, et ce qu'un Cleanup constate est borné par le nombre d'objets du plateau —
     * une partie de Duel n'en pose pas trente-deux d'un coup.
     */
    public const MAX_ITERATIONS = 32;

    /**
     * **708 — le seuil qui rend une Unit Mighty**, « *5 or greater* ».
     *
     * Une constante et non un littéral parce que la 708 et la 709 le lisent toutes les deux —
     * l'une pour un état, l'autre pour un franchissement — et que `observeMight()` en a besoin des
     * deux côtés de sa comparaison. Ce n'est **pas** un seuil choisi au sens de
     * `resources/deck-baseline/` : c'est un nombre que le règlement imprime.
     */
    private const MIGHTY = 5;

    /**
     * **466.2.c.3 — le marqueur qu'une unité gagne, et l'événement qui le crie.**
     *
     * Une table plutôt qu'un `if` sur deux valeurs, pour la raison qui vaut partout ici : les deux
     * désignations de `Showdown` sont un vocabulaire fermé, donc la correspondance se déclare une
     * fois et un troisième marqueur ne pourrait pas se faufiler sans événement (un accès à une clef
     * absente lève, là où un `else` l'aurait rangé du côté du Defender en silence).
     *
     * @var array<string, GameEvent>
     */
    private const DESIGNATION_EVENTS = [
        Showdown::ATTACKER => GameEvent::GainsAttackerDesignation,
        Showdown::DEFENDER => GameEvent::GainsDefenderDesignation,
    ];

    /**
     * 320 — un Cleanup court-il déjà ?
     *
     * La seule raison pour laquelle cette classe n'est pas `readonly` : c'est l'état qui distingue
     * « un Cleanup devient Outstanding » de « un Cleanup de plus démarre maintenant », et c'est la
     * 322.1 qui les sépare.
     */
    private bool $running = false;

    /** 830.3 (task-222) — construit au premier besoin, depuis `$printed` (`#deploy-reste`). */
    private ?KeywordsResolver $keywords = null;

    public function __construct(
        private readonly UnitMight $might,
        private readonly Kill $kill,
        // 740.3.a (task-157) — qui rappelle TOUTES les unités d'un Combat à égalité
        // (`#legalite-remplacee`). `null` chez les montages à la main des tests : le 3d rappelle
        // alors les seuls Attackers, le défaut de la 468.1.a.2.
        private readonly ?PrintedCharacteristics $printed = null,
        // 468.5.c (task-202) — le point de passage d'un changement de zone : le retrait d'une carte
        // cachée vers le Trash y passe comme toute autre arrivée ({@see ZoneTransfer} `#vers-le-trash`).
        private readonly ZoneTransfer $zones = new ZoneTransfer(),
    ) {
    }

    /**
     * 319 — un Cleanup devient Outstanding, et il est effectué immédiatement, jusqu'au point fixe.
     *
     * **Le déclencheur ne change pas ce qui est fait** (`CleanupTrigger` `#ce-qu-il-ne-dit-pas`) :
     * il est là pour dire d'où l'on vient, ce que le rapport porte et qu'un journal peut lire.
     */
    public function becomesOutstanding(Boardgame $game, CleanupTrigger $trigger): CleanupReport
    {
        return $this->perform($game, $trigger);
    }

    /**
     * 324 — un **Special Cleanup** : les mêmes étapes, plus celles que la sous-section insère.
     *
     * @see SpecialCleanup pour où elles s'insèrent, et pourquoi la 324.2 ne les rejoue pas
     */
    public function invokeSpecial(Boardgame $game, SpecialCleanup $special): CleanupReport
    {
        return $this->perform($game, $special);
    }

    /**
     * 322 / 322.1 — un Cleanup rendu Outstanding **pendant** un Cleanup est un tour de boucle de
     * plus, jamais un second Cleanup imbriqué.
     *
     * Le rapport rendu dans ce cas porte `iterations: 0`, qui se lit comme ce qu'il est : cet appel
     * n'a rien effectué lui-même, il a été absorbé par celui qui court.
     */
    private function perform(Boardgame $game, CleanupTrigger|SpecialCleanup $invokedBy): CleanupReport
    {
        // 186.1 (task-222) — un token qui a cessé d'exister n'est plus gardé une fois que rien ne le nomme
        // (`Boardgame` `#les-tokens-qui-ont-cesse`).
        $game->forgetCeasedTokens();

        if ($this->running) {
            return new CleanupReport($invokedBy, iterations: 0);
        }

        $this->running = true;

        try {
            return $this->toFixedPoint($game, $invokedBy);
        } finally {
            $this->running = false;
        }
    }

    /**
     * La boucle de la 322, et le seul endroit d'où l'on sort avec un rapport.
     *
     * **La 324.2 est ici et nulle part ailleurs** : les étapes insérées d'un Special Cleanup ne
     * tournent qu'au premier tour, les suivants étant des Cleanups ordinaires.
     */
    private function toFixedPoint(Boardgame $game, CleanupTrigger|SpecialCleanup $invokedBy): CleanupReport
    {
        $special = $invokedBy instanceof SpecialCleanup ? $invokedBy : null;
        $concluded = false;
        $killed = $deaths = $healed = $recalled = $pools = $contested = $replaced = [];
        $promoted = false;

        for ($iteration = 1; ; $iteration++) {
            if ($iteration > self::MAX_ITERATIONS) {
                throw new \RuntimeException(sprintf(
                    'Rule 322: a Cleanup invoked by "%s" never reached its fixed point in %d iterations.',
                    $invokedBy->value,
                    self::MAX_ITERATIONS,
                ));
            }

            // 324.2 — les étapes insérées appartiennent au PREMIER tour seulement.
            $pass = $this->sequence($game, $invokedBy, $iteration === 1 ? $special : null);

            $concluded = $concluded || $pass->concluded;
            $killed = [...$killed, ...$pass->killed];
            $deaths = [...$deaths, ...$pass->deathTriggers];
            $healed = [...$healed, ...$pass->healed];
            $recalled = [...$recalled, ...$pass->recalled];
            $pools = [...$pools, ...$pass->poolsEmptied];
            $contested = [...$contested, ...$pass->contested];
            $replaced = [...$replaced, ...$pass->replaced];
            $promoted = $promoted || $pass->promoted;

            // 196 — « When a player wins the game, the game ends. » Rien ne se constate après.
            if ($pass->concluded || !$pass->changedAnything()) {
                return new CleanupReport(
                    $invokedBy,
                    $iteration,
                    $concluded,
                    $killed,
                    $deaths,
                    $healed,
                    $recalled,
                    $pools,
                    $contested,
                    $replaced,
                    $promoted,
                );
            }
        }
    }

    /**
     * **Un** Cleanup : les quatorze sous-étapes de la 323 dans l'ordre (`#les-quatorze`), plus les
     * insertions d'un Special Cleanup à la place que sa numérotation leur donne.
     *
     * Les 3c/3d/3e de la 317.2 s'insèrent **entre 3a et 4**, et l'ordre compte : soigner après
     * avoir tué (et non l'inverse) est ce qui fait qu'une unité à Lethal Damage meurt vraiment en
     * fin de tour.
     */
    private function sequence(
        Boardgame $game,
        CleanupTrigger|SpecialCleanup $invokedBy,
        ?SpecialCleanup $special,
    ): CleanupReport {
        // 323.1 — et 196 : si elle conclut, il n'y a plus rien à constater.
        if ($this->victoryCheck($game)) {
            return new CleanupReport($invokedBy, concluded: true);
        }

        $this->assignCombatDesignations($game);               // 323.2

        $lethal = $this->outstandingBoardState($game);        // 323.3
        // 371.2.a (task-160) — une mort dont la question de Replacement est OUVERTE est en suspens :
        // ni tuée, ni remplacée, et pas un progrès du point fixe (`Kill` `#la-mort-en-suspens`).
        $lethal = array_values(array_filter(
            $lethal,
            fn (CardInstance $card): bool => !$this->kill->isHeld($game, $card),
        ));
        // 370.1.c — AVANT la 808.1.d.2 : un Replacement s'applique « *before any qualifying event has
        // actually occurred* », et l'annonce de la 808.1.d.2 EST ce que la règle fait de l'événement.
        $replaced = $this->replaceDeaths($game, $lethal);     // 370.1.c
        $lethal = $this->without($lethal, $replaced);
        $deaths = $this->deathTriggers($game, $lethal);       // 808.1.d.2
        $killed = $this->killLethallyDamaged($game, $lethal); // 323.4 — 3a
        $this->dropEffectsOnAbsentObjects($game);             // 323.3 (fin) — 124.1
        $this->returnControlOfAbsentSources($game);           // 323.3 (fin) — 391.5.b
        $orphaned = $this->detachFromAbsentTopMost($game);    // 323.3 (fin) — 719.5
        $this->revertCopiesNoLongerHeld($game);               // 718.1 / 479.1 (task-204)

        $healed = $pools = [];
        // 3c — le MÊME soin dans les deux Special Cleanups, et la 143.3.b le dit ainsi : les
        // dégâts sont effacés « *at two specific times* », la fin de tour (317.2.b) et un Combat
        // Cleanup (468.1.a.1). Une seule ligne pour les deux, parce que c'est une seule règle.
        if ($special !== null) {
            $healed = $this->healAllUnits($game);             // 3c  — 317.2.b / 468.1.a.1
        }
        if ($special === SpecialCleanup::EndOfTurn) {
            $this->expireThisTurnEffects($game);              // 3d  — 317.2.c
            $pools = $this->emptyRunePools($game);            // 3e  — 317.2.d
        }
        if ($special === SpecialCleanup::Combat) {
            $recalled = $this->recallRepelledAttackers($game); // 3d  — 468.1.a.2
        }

        $this->loseUnoccupiedBattlefields($game);             // 323.5
        $recalled = [...$recalled ?? [], ...$this->recallMisplaced($game, $orphaned)]; // 323.6
        $this->stageShowdowns($game);                         // 323.7
        $this->stageCombats($game);                           // 323.8
        $this->unstageEmptiedCombats($game);                  // 323.9
        $contested = $this->removeContested($game);           // 323.10
        $this->beginStagedShowdown($game);                    // 323.11
        $this->beginStagedCombat($game);                      // 323.12
        $promoted = $this->showdownBecomesCombat($game);      // 323.13
        $this->observeMight($game);                           // 709 — la dernière passe

        return new CleanupReport(
            $invokedBy,
            killed: $killed,
            deathTriggers: $deaths,
            healed: $healed,
            recalled: $recalled,
            poolsEmptied: $pools,
            contested: $contested,
            replaced: $replaced,
            promoted: $promoted,
        );
    }

    /**
     * **323.1 / 474** — « *If a player has points greater than or equal to the Victory Score, and
     * more points than any opponent, that player wins.* »
     *
     * <a id="siege"></a>
     * **La conclusion n'a pas changé, son SIÈGE a changé.** Elle vivait dans `ScoreHolds` et dans
     * `BurnOut`, appelée « là où on y pense » ; elle est ici, première sous-étape, appelée de
     * partout. `Boardgame::checkVictoryCondition()` reste l'implémentation — la task-05 devait la
     * faire *passer* par ici, pas en écrire une seconde.
     *
     * <a id="deux-exceptions"></a>
     * **Deux règles gagnent la partie SANS Cleanup, et elles sont réelles** (lues, pas supposées) :
     *
     * ```
     * 194.2.    A player wins the game if, in a cleanup, they have points greater than or equal to
     *           the Victory Score and more points than any other player.
     * 195.      A player also wins the game if an effect instructs them to do so, or if they are
     *           the only player remaining in the game.
     * 432.3.c.1 The player wins immediately, without needing to wait for a cleanup to occur.
     * ```
     *
     * La 432.3.c.1 est celle qui compte ici, parce que c'est **le seul chemin par lequel une partie
     * de ce moteur se termine** : sans Combat, aucun Battlefield ne change de mains, donc les
     * points ont une source unique (432.2.c) et une fin de partie est toujours une suite de Burn
     * Out. `BurnOut::forPlayer()` garde donc son appel direct, et il cite la règle qui l'y
     * autorise. La 195 est déjà écrite ailleurs (`Boardgame::concede()`).
     */
    private function victoryCheck(Boardgame $game): bool
    {
        if ($game->isGameOver()) {
            return false;
        }

        $game->checkVictoryCondition($this->victoryScore($game));

        return $game->isGameOver();
    }

    /**
     * **194.3.a — le Victory Score COURANT** (task-159, {@see VictoryScore} `#le-score-courant`), que
     * la 323.1 compare et que le Final Point d'un Conquer (473.1.b, `CombatProcess`) relit par ici.
     * Celui du Mode quand le Cleanup est monté sans corpus.
     */
    public function victoryScore(Boardgame $game): int
    {
        return $this->printed === null ? $game->victoryScore : (new VictoryScore($this->printed))->of($game);
    }

    /**
     * **323.2** — assigner ou retirer les désignations **Attacker** et **Defender** si un Combat
     * est en cours (323.2.a à 323.2.c).
     *
     * ```
     * 323.2.a. If there are Units present at the Battlefield the Combat is taking place at, but do
     *          not have a designation, they gain the same designation as their Controller now.
     * 323.2.b. If there are Units present … but have the opposite designation of their controller,
     *          they lose that designation, and gain the same designation as their controller now.
     * 323.2.c. If there are Units at locations other than the Battlefield that the Combat is taking
     *          place at, but have either Attacker or Defender designations, they lose those now.
     * ```
     *
     * **Écrite par la task-06, et elle est le SEUL écrivain des désignations d'unités.**
     * `CombatProcess::open()` ne pose que celles des *joueurs* (466.2.c.1/c.2) ; celles des unités
     * viennent d'ici, à chaque Cleanup, ce qui est exactement ce que la 466.2.c.3.a demande — une
     * unité qui arrive après l'ouverture gagne sa désignation « *during the Cleanup phase following
     * the action that caused it to become present* ». Deux écrivains auraient divergé sur ce cas-là,
     * et sur lui seul.
     *
     * **La 323.2.c est la moitié qu'on oublie** : elle nettoie *ailleurs*, ce qui est ce qui fait
     * qu'une unité rappelée à sa Base (468.1.a.2) ou morte ne reste pas Attacker. Elle tourne donc
     * même quand il n'y a **pas** de Combat, et c'est voulu : la 468.7.a efface en bloc à la fin
     * d'un Combat, celle-ci rattrape tout ce qui sort du Battlefield pendant.
     *
     * <a id="elle-crie-la-transition"></a>
     * ## Elle CRIE depuis le 2026-08-26 (task-40, tranche 1), et sur la transition seule
     *
     * ```
     * 383.4.e.     Attack Triggers … trigger when a Unit or Player gains the Attacker designation
     *              for the FIRST TIME during a combat.
     * 383.4.e.2.a. These triggers will only have their condition checked once per combat, despite a
     *              Unit being able to gain and lose the Attacker designation multiple times in the
     *              same combat.
     * ```
     *
     * **« La première fois » est DÉRIVÉE et non mémorisée** (⚖️ n°2 de la task-40, option A) : cette
     * méthode étant le seul écrivain, une unité qui gagne un marqueur qu'elle **n'avait pas** est
     * une unité qui le gagne pour la première fois de ce Combat. Le raisonnement complet, et le seul
     * cas qu'il ne couvre pas, sont sur `GameEvent::GainsAttackerDesignation`
     * `#la-transition-est-la-premiere-fois`.
     *
     * **Le point fixe de la 322 se tait tout seul, et sans une ligne pour ça** : la seconde passe
     * relit un marqueur déjà posé, donc `$had` est vrai et rien ne part. C'est la même garde
     * structurelle qu'`observeMight()` `#ne-fait-pas-boucler`.
     *
     * **La 323.2.b crie aussi**, et il faut le vouloir : une unité qui portait la désignation
     * **opposée** la perd et gagne la bonne, donc elle gagne bel et bien celle-ci pour la première
     * fois. Le cas n'a pas de producteur aujourd'hui (rien ne change de contrôleur, 189) et le
     * lecteur est écrit du bon côté plutôt que d'être à reprendre le jour où il en aura un.
     *
     * **Le siège est le CONTRÔLEUR de l'unité** (189, 466.2.c.3) et non l'Attacker du Combat : la
     * 141.1.a.1 met les unités des deux joueurs au même endroit, donc c'est le contrôle qui décide
     * de quel côté une unité est désignée — et c'est ce qu'un `reference.role: controller` compare.
     */
    private function assignCombatDesignations(Boardgame $game): void
    {
        $showdown = $game->showdown();
        $combat = $showdown !== null && $showdown->isCombat() ? $showdown : null;
        // 383.4.e.2.a (task-227) — les désignations que CETTE passe pose forment un acte (`EmittedEvent` `#un-acte`) :
        // les unités arrivées par une même action, désignées ensemble.
        $act = null;

        foreach ($game->battlefields() as $index => $battlefield) {
            foreach ($battlefield->units->cards() as $unit) {
                $wanted = $combat !== null && $index === $combat->battlefieldIndex
                    ? $combat->designationOf($unit->controllerIndex())
                    : null;

                // 323.2.a et 323.2.b en un geste : on retire ce qui n'est pas la désignation
                // voulue, on pose celle qui l'est. Les deux sous-règles ne diffèrent que par l'état
                // de départ, et distinguer les cas produirait deux chemins pour un seul résultat.
                foreach ([Showdown::ATTACKER, Showdown::DEFENDER] as $designation) {
                    if ($designation !== $wanted) {
                        $unit->removeStatusMarker($designation);
                    }
                }

                if ($wanted === null) {
                    continue;
                }

                // 383.4.e / 383.4.f — la TRANSITION, et elle seule (`#elle-crie-la-transition`).
                $had = in_array($wanted, $unit->statusMarkers(), true);
                $unit->addStatusMarker($wanted);

                if (!$had) {
                    $game->emit(new EmittedEvent(
                        self::DESIGNATION_EVENTS[$wanted],
                        $unit->controllerIndex(),
                        $unit->instanceId,
                        // 359.3.f.1 (task-227) — la Location du fait, que « *attack HERE* » compare à celle de la source
                        // (`TriggerListener` `#un-jeu-ici`) : la clef existe, aucun schéma.
                        facts: EventFacts::none()->with(EventFact::At, ZoneId::Battlefield->value . ':' . $index),
                        act: $act ??= $game->newAct(),
                    ));
                }
            }
        }

        // 323.2.c — hors des Battlefields : les Bases, le Trash, partout où une unité désignée a pu
        // atterrir. Le Battlefield du Combat est déjà traité ci-dessus.
        foreach ($game->players() as $player) {
            foreach ($player->zones() as $zone) {
                foreach ($zone->cards() as $card) {
                    $card->removeStatusMarker(Showdown::ATTACKER);
                    $card->removeStatusMarker(Showdown::DEFENDER);
                }
            }
        }
    }

    /**
     * **323.3** — « *Handle outstanding board state* », que les déclenchements de mort (808.1.d.2) et la 3a
     * consomment.
     *
     * L'inventaire est fait **une fois** et partagé par les deux, ce qui n'est pas une économie
     * mais la règle : la 808.1.d.2 dit « *The trigger will be added to the chain as a Pending Item
     * before the card … is moved to the trash due to a Kill instruction or a Cleanup* » et la 323.4 « *All Units that have Lethal Damage marked on them are
     * killed* » — **le même ensemble**, constaté avant que l'un ou l'autre n'agisse. Le recalculer
     * entre les deux ferait dépendre le Kill de ce que les déclenchements ont changé, ce que la
     * 808.1.d.3 interdit précisément en demandant de *noter* l'état avant de bouger la carte.
     *
     * ```
     * 142.4.a. Lethal Damage is the amount of marked Damage that will cause a unit to die in a
     *          cleanup.
     * 142.4.b. Lethal Damage for a Unit is a non-zero amount greater than or equal to that Unit's
     *          Might.
     * ```
     *
     * **Le « non-zero » n'est pas décoratif** : la 142.4.b le dit avec son propre exemple — « *A
     * unit has 0 [M]. In order to have lethal damage marked on it, it must have at least 1 damage
     * marked on it.* » Une unité à 0 Might et 0 dégât ne meurt donc pas d'exister.
     *
     * **Écarté nommément : la 142.4.c**, « *Some effects may alter this amount* » (la passive
     * d'`Elder Dragon`). Ce sont des effets continus, donc un `LayersResolver`, qui n'existe pas —
     * et c'est exactement ce que `UnitMight` `#pourquoi-une-couture` réserve.
     *
     * @return list<CardInstance>
     */
    private function outstandingBoardState(Boardgame $game): array
    {
        $lethal = [];

        foreach ($this->onBoard($game) as $card) {
            // {@see LethalDamage} `#un-seul-lecteur` — la même définition que « *If this kills
            // it* » lit à l'exécution (task-144).
            if (LethalDamage::isMarkedOn($this->might, $game, $card)) {
                $lethal[] = $card;
            }
        }

        return $lethal;
    }

    /**
     * **370.1.c — les morts que quelque chose REMPLACE**, retirées de l'inventaire avant que
     * 808.1.d.2 ne les annonce et que 3a ne les exécute.
     *
     * ```
     * 370.1.a.1. Modifying or replacing an event is the same as modifying or replacing that Game
     *            Action.
     * 370.1.c.   Replacement Effects are applied before any qualifying event has actually occurred.
     * ```
     *
     * **Le Cleanup ne décide de rien ici non plus** (`#ne-decide-rien`) : il pose la
     * question au point d'interception unique ({@see Kill} `#linterception`), qui la partage avec
     * la Kill Instruction de la 429.1.a.1 — une unité tuée par un texte et une unité que ses Lethal
     * Damage emportent meurent du même événement, donc le même Replacement doit les atteindre.
     *
     * <a id="le-point-fixe-termine"></a>
     * **Le point fixe termine, et ce n'est pas une garde mais une conséquence de la 363.** Un
     * Replacement appliqué laisse le plateau changé (`$replaced` le dit à la 322), donc un tour de
     * boucle de plus a lieu ; à ce tour-là, ou bien l'unité n'a plus de Lethal Damage (un « *heal
     * it* », ou le 3c d'un Combat Cleanup), ou bien la source du Replacement a quitté le Board
     * (`Zhonya's Hourglass` se tue elle-même) et la mort a enfin lieu. Un Replacement qui ne ferait
     * ni l'un ni l'autre bouclerait jusqu'à `MAX_ITERATIONS`, qui LÈVE — et le corpus n'en porte
     * aucun, ce que la task-120 a mesuré carte par carte.
     *
     * @param list<CardInstance> $lethal
     *
     * @return list<string>
     */
    private function replaceDeaths(Boardgame $game, array $lethal): array
    {
        $replaced = [];

        foreach ($lethal as $card) {
            if ($this->kill->isReplaced($game, $card)) {
                $replaced[] = $card->instanceId;
            }
        }

        return $replaced;
    }

    /**
     * L'inventaire de la 323.3 moins ce que la 370 vient de retirer.
     *
     * @param list<CardInstance> $lethal
     * @param list<string>       $replaced
     *
     * @return list<CardInstance>
     */
    private function without(array $lethal, array $replaced): array
    {
        if ($replaced === []) {
            return $lethal;
        }

        return array_values(array_filter(
            $lethal,
            static fn (CardInstance $card): bool => !in_array($card->instanceId, $replaced, true),
        ));
    }

    /**
     * **808.1.d.2 / 808** — les capacités qui se déclenchent sur leur propre mort partent
     * **avant** le Kill.
     *
     * ```
     * 808.1.d.2.  The trigger will be added to the chain as a Pending Item before the card with an
     *             ability that triggers on its own death is moved to the trash.
     * ```
     *
     * <a id="par-evenement"></a>
     * **Il émet un événement, il ne pose pas d'item** — et ce n'est pas un contournement, c'est la
     * seule répartition possible et elle sert deux règles à la fois :
     *
     * - **quelle carte a un Deathknell est une donnée du CORPUS**, que `Game/` ne lit jamais. Ce
     *   qui sait répondre est `RiftboundEffectCompiler::listeners()`, donc `RiftboundTriggerDetector`,
     *   qui vit dans `Service/` parce qu'il a besoin d'une base. Un Cleanup qui l'appellerait ferait
     *   entrer un dépôt dans le moteur pur ;
     * - **la 320.1 laisse ajouter des Pending Items pendant un Cleanup, pas les finaliser.** Émettre
     *   plutôt que poser rend ça structurel : le détecteur pose l'item après le pas, la FEPR le
     *   finalise au pas suivant, et rien de cette classe ne peut toucher à la Chain.
     *
     * **L'événement porte l'objet mort** (`sourceInstanceId`), ce qui est la note que la 808.1.d.3
     * demande de prendre avant de déplacer la carte — et c'est ce que le détecteur relit
     * (`RiftboundTriggerDetector` `#look-back`).
     *
     * **Écarté nommément : la 808.1.d.1**, le Deathknell retiré de la Chain quand la mort a été
     * remplacée (un Zhonya's Hourglass). Rien ne remplace un Kill dans ce moteur — les Replacement
     * Effects sont refusés à la compilation (`unsupported_ability: replacement`).
     *
     * @param list<CardInstance> $lethal
     *
     * @return list<string>
     */
    private function deathTriggers(Boardgame $game, array $lethal): array
    {
        $announced = [];

        foreach ($lethal as $card) {
            // 429.1.a.1.b / 808.1.d.2 — la MÊME annonce que le Kill actif, et c'est le point du
            // partage : `Kill` porte l'unique implémentation des deux gestes, et le Kill passif
            // n'est plus que l'ordre dans lequel il les enchaîne (`Kill` `#deux-appelants`).
            $this->kill->announce($game, $card);
            $announced[] = $card->instanceId;
        }

        return $announced;
    }

    /**
     * **323.4 (3a) / 142.4 / 429** — les Units à Lethal Damage sont **Killed** et placées dans le
     * Trash de leur **propriétaire**.
     *
     * ```
     * 429.2.   When a permanent is killed it is placed directly in the trash from its place of
     *          origin.
     * 429.2.a. It is only considered Killed if its origin was any zone on the board.
     * 429.2.b. This is not a subset of Move.
     * 429.4.   Killing can also be the result of resolving a Cleanup.
     * ```
     *
     * **« Directement », donc aucun Move**, ce qui a une conséquence qu'il vaut mieux avoir lue :
     * la 319.8 (« after a Move is completed ») ne s'applique pas ici. Ce qui rend le Cleanup suivant
     * Outstanding est la 319.6 — des Game Objects ont quitté le Board — et le point fixe de la 322
     * s'en charge sans qu'un appel soit à écrire.
     *
     * Le propriétaire et non le contrôleur : 429.2 dit « *the trash* » et la 127.1 en fait celui du
     * propriétaire. La distinction est vide tant que rien ne change de contrôleur (189), et l'écrire
     * juste coûte un appel — même arbitrage que `PlayCard::toTrash()`.
     *
     * `CardInstance::moveTo()` efface les dégâts au passage (124.1), ce qui est la règle et non un
     * ménage : la carte au Trash est un **nouvel** objet.
     *
     * @param list<CardInstance> $lethal
     *
     * @return list<string>
     */
    private function killLethallyDamaged(Boardgame $game, array $lethal): array
    {
        $killed = [];

        foreach ($lethal as $card) {
            if ($this->kill->toTrash($game, $card)) {
                $killed[] = $card->instanceId;
            }
        }

        return $killed;
    }

    /**
     * **3c / 317.2.b** — « *Heal all Units.* », inséré par l'Ending Special Cleanup.
     *
     * ```
     * 419.1. Damage being cleared from Units is Healing.
     * ```
     *
     * **Elle a perdu son excuse avec la task-04 et elle n'a pas encore de quoi se voir.**
     * `CardInstance::$damage` existe (418.1.b), donc soigner est enfin *écrivable* ; ce qui manque
     * est ce qui blesserait, puisque rien n'inflige de dégâts en partie réelle tant que la 355.8
     * n'a pas de producteur. Elle est écrite maintenant parce qu'elle est la moitié qui **borne**
     * les dégâts dans le temps : sans elle, la première carte qui en infligerait les accumulerait
     * de tour en tour, et le défaut se lirait comme une unité qui meurt sans raison.
     *
     * **Après le Kill (3a) et pas avant**, ce que la numérotation du règlement impose : soigner
     * d'abord ferait survivre à la fin du tour exactement les unités que la 323.4 vient de tuer.
     *
     * @return list<string>
     */
    private function healAllUnits(Boardgame $game): array
    {
        $healed = [];

        foreach ($this->onBoard($game) as $card) {
            if ($card->damage() === 0) {
                continue;
            }

            $card->healDamage();
            $healed[] = $card->instanceId;
        }

        return $healed;
    }

    /**
     * **3d / 317.2.c** — « *All "this turn" effects expire simultaneously.* »
     *
     * <a id="apres-le-soin"></a>
     * ## Elle a un corps depuis le 2026-08-25, et sa PLACE décide d'un comportement
     *
     * Elle était nommée et vide parce que rien n'en créait ; la tranche 2 de la task-23 lui donne
     * son producteur — le `modifier` arithmétique à durée (475-482, `ActiveEffect`) — et le geste
     * tient en une ligne, parce que « simultanément » est porté par la forme
     * (`Boardgame::expireActiveEffects()`).
     *
     * **Ce qui compte est son rang dans la numérotation**, et la question qu'il tranche est réelle :
     * une unité de 3 Might imprimés, sous un `+2 [M] this turn`, avec **4 dégâts** marqués —
     * meurt-elle à la fin du tour ?
     *
     * | Sous-étape | Ce qu'elle voit | Effet |
     * |---|---|---|
     * | 3a (323.4) | Might **5**, 4 dégâts | 4 < 5 : la 142.4.b n'est pas atteinte, l'unité vit |
     * | 3c (317.2.b) | 4 dégâts | tous effacés (419.1) |
     * | **3d** (317.2.c) | l'effet | il expire, la Might redescend à 3 |
     *
     * Elle **survit**, et la raison est que le règlement expire **après** avoir tué et soigné. Le
     * seul ordre qui la tuerait est 3d avant 3a, que la numérotation exclut — et la 322 ne rattrape
     * rien, puisque le 3c a effacé les dégâts avant que l'effet ne tombe. Le même plateau au milieu
     * d'un tour est le cas symétrique et il tient tout seul : un Cleanup ordinaire n'insère aucune
     * 3d (317.2.c est une insertion de l'**Ending** Special Cleanup), donc l'unité reste à 5 Might
     * tant que le tour dure. Un test le tient au pas près.
     *
     * **Elle ne rend rien**, à la différence de la 3c et de la 3e : un effet expiré ne se raconte
     * pas dans le rapport parce qu'il ne se raconte pas non plus dans le journal — ce qu'un joueur
     * observe est la Might qui redescend, et le résolveur la lui rend sans qu'on ait à l'écrire.
     *
     * <a id="le-3d-a-deux-regles"></a>
     * ## Le 3d porte DEUX règles, et c'est le règlement qui les met au même endroit
     *
     * ```
     * 317.2.c.   Insert "3d. All 'this turn' effects expire simultaneously."
     * 424.1.a.2. Stunned Units lose the Stunned status during step 3d of the end of turn cleanup.
     * ```
     *
     * La seconde **nomme le pas** de la première, donc les deux gestes vivent dans la même méthode
     * — un second `if ($special === SpecialCleanup::EndOfTurn)` dans l'appelant aurait fabriqué un
     * pas que le règlement ne distingue pas, et l'ADR 0008 fait d'une **fenêtre d'opportunité** le
     * seul critère de découpe : aucune ne s'ouvre entre les deux.
     *
     * **Ce n'est PAS la même mécanique pour autant**, et le nom du champ le dit : un Stun n'est pas
     * un `ActiveEffect` de la 475-482 (la 424.1.c garde la Might entière, {@see
     * \App\Plugin\Riftbound\Game\CardInstance} `#pourquoi-ici-aussi`). Deux règles, deux siège de
     * donnée, un seul pas — exactement le partage de `#effets-tombes`.
     *
     * **Il balaie TOUT le Board et pas seulement les Battlefields** : la 424.1 stunne « *Units on
     * the Board* », et une unité rappelée à sa Base par la 3d d'un Combat Cleanup (468.1.a.2) y est
     * encore. Le raisonnement de `CombatProcess::clearDesignations()`, un cran plus étroit — un
     * statut ne survit pas hors du Board (124.1), donc les zones hors Board n'ont rien à balayer.
     *
     * **Et il n'a lieu qu'à la fin de TOUR** : la 424.1.a.2 écrit « *the end of turn cleanup* », et
     * l'appelant ne l'invoque que sous `SpecialCleanup::EndOfTurn`. Un Combat Cleanup (468.1) a lui
     * aussi un 3d — le rappel des Repelled Attackers — et il ne dé-stunne rien : une unité stunnée
     * au premier Combat d'un tour l'est encore au second.
     */
    private function expireThisTurnEffects(Boardgame $game): void
    {
        $game->expireActiveEffects(EffectDuration::ThisTurn);

        // 391 / 317.2.c — la TROISIÈME chose que ce pas fait tomber, et la seule qui ne soit posée
        // sur aucun objet : une capacité RETARDÉE à fenêtre « *this turn* »
        // ({@see \App\Plugin\Riftbound\Game\Delayed\DelayedAbility} `#pourquoi-stocke`). Elle
        // est ici pour la raison qui y met déjà le Stun — le règlement met les trois gestes au même
        // pas (`#le-3d-a-deux-regles`) —, et elle reste une mécanique DISTINCTE : ce que la fenêtre
        // borne est une capacité, jamais une couche de la 475-482.
        $game->expireDelayedAbilities();

        // 054.1 / 317.2.c — la QUATRIÈME chose que ce pas fait tomber (schéma 1.54) : un droit
        // retiré à un JOUEUR « *this turn* » ({@see \App\Plugin\Riftbound\Game\PlayerRestriction}).
        foreach ($game->players() as $player) {
            $player->clearRestrictions();
        }

        // 424.1.a.2 — voir `#le-3d-a-deux-regles`. Aucun événement n'accompagne le retrait : la 424
        // n'en nomme que pour la pose (`CardInstance::clearStun()`).
        foreach ($this->onBoard($game) as $card) {
            $card->clearStun();
        }
    }

    /**
     * **124.1 / 323.3** — un objet qui n'est plus sur le Board ne porte plus rien.
     *
     * ```
     * 124.1.     Whenever a Game Object changes zones to or from a Non-Board Zone, all Temporary
     *            Modifications of all kinds cease to be tracked on it in all capacities.
     * 359.3.e.12 …
     * ```
     *
     * <a id="effets-tombes"></a>
     * ## Pourquoi ici, et pas dans `CardInstance::moveTo()`
     *
     * C'est **la même règle** que `moveTo()` applique aux dégâts, et son docblock annonçait
     * celle-ci : « *Only damage is cleared … the rest joins it when it gets a producer.* » Un effet
     * actif est ce producteur. Ce qui l'empêche d'y vivre est que la 124.1 porte sur une liste du
     * **plateau** et qu'une `CardInstance` ne le connaît pas (§7.3) — lui passer le `Boardgame`
     * pour ça donnerait à l'objet le plus fin du moteur une dépendance sur le plus gros.
     *
     * Le ménage est le bon siège et non un pis-aller : la 319 le rend Outstanding après **chaque**
     * Move, résolution et transition, donc aucun objet ne peut franchir la ligne sans qu'un Cleanup
     * suive. Un seul site de retrait au lieu d'un par appelant de `moveTo()`, et la même garantie.
     *
     * **Elle ne change rien à la VALEUR lue entre-temps** : le résolveur rend l'imprimée dès que
     * l'objet quitte le Board (711, `LayersResolver` `#hors-board`), donc ce retrait-ci ne corrige
     * pas une lecture fausse — il empêche un effet de **ressusciter** si l'objet revenait, un
     * `instanceId` survivant à un changement de zone dans ce moteur.
     *
     * **Placée juste après le Kill de la 3a**, pour que ce que le ménage vient de tuer soit nettoyé
     * dans la même passe plutôt qu'à l'itération suivante de la 322. Elle est **idempotente**, donc
     * elle n'entre pas dans le rapport et ne peut pas relancer la boucle du point fixe.
     */
    private function dropEffectsOnAbsentObjects(Boardgame $game): void
    {
        $absent = [];

        foreach ($game->activeEffects() as $effect) {
            $card = $game->findCard($effect->targetInstanceId);

            if ($card !== null && $card->zone()->isOnBoard()) {
                continue;
            }

            // 829 / 124.1 (task-198) — un `[Flow]` accordé vit sur une carte du TRASH, et la 124.1 ne le
            // fait cesser que quand elle en sort ({@see AlternateCostKeyword} `#la-septieme-famille`).
            if ($card !== null && $card->zone() === ZoneId::Trash && $effect->keyword instanceof AlternateCostKeyword) {
                continue;
            }

            $absent[$effect->targetInstanceId] = true;
        }

        foreach (array_keys($absent) as $instanceId) {
            $game->dropActiveEffectsOn($instanceId);
        }
    }

    /**
     * <a id="rendre-le-controle"></a>
     * **391.5.b / 479.2.a — « *You control it until I leave the board* »** (`Akshan, Mischievous`,
     * task-169) : un effet de durée `while_source_on_board` dont la source n'est plus sur le Board a
     * vécu sa fenêtre. Il est retiré, et un changement de contrôle RENDU au siège qu'il porte
     * (`ModifierOperation` `#gain-control`). La 323.6, deux sous-étapes plus bas, rappelle ensuite
     * l'objet s'il est dans une Base qui n'est plus celle de son contrôleur — dans la même passe.
     *
     * Le siège d'un Cleanup et non de chaque `moveTo()`, pour la raison de `#effets-tombes` : la 319
     * en fait suivre chaque Move, résolution et transition.
     */
    private function returnControlOfAbsentSources(Boardgame $game): void
    {
        foreach ($game->activeEffects() as $effect) {
            if ($effect->duration !== EffectDuration::WhileSourceOnBoard) {
                continue;
            }

            $source = $effect->sourceInstanceId === null ? null : $game->findCard($effect->sourceInstanceId);

            if ($source !== null && $source->zone()->isOnBoard()) {
                continue;
            }

            $game->replaceActiveEffect($effect, null);

            if ($effect->operation === ModifierOperation::GainControl) {
                $game->findCard($effect->targetInstanceId)?->setController($effect->amount);
            }
        }
    }

    /**
     * <a id="la-copie-qui-ne-tient-plus"></a>
     * **718.1 / 479.1 — « *for as long as this is attached to it* »** (task-204, `CopyOf` `#tant-que-attache`) :
     * un objet dont la copie est TENUE par un attaché qui ne lui est plus attaché — détaché, parti, attaché
     * ailleurs — redevient ce qu'il était. Lu après le détachement de la 719.5, pour qu'un porteur mort ou un
     * gear parti rendent la copie au même Cleanup. Toutes les zones : une copie partie du Board avec son gear
     * redevient elle-même là où elle est.
     */
    private function revertCopiesNoLongerHeld(Boardgame $game): void
    {
        foreach ($game->allZones() as $zone) {
            foreach ($zone->cards() as $card) {
                $holderId = $card->copyOf?->whileAttachedBy;

                if ($holderId === null) {
                    continue;
                }

                $holder = $game->findCard($holderId);

                if ($holder === null || $holder->attachedToInstanceId() !== $card->instanceId || !$holder->zone()->isOnBoard()) {
                    $game->replaceCard($card->revertingTheCopy());
                }
            }
        }
    }

    /**
     * **719.5** — les cartes attachées à un Top-Most qui a quitté le Board se **Détachent**.
     *
     * ```
     * 719.5. When a Top-Most Card changes zones from a board zone to a non-board zone, all Attached
     *        cards Detach from it, remaining in their current zones.
     * ```
     *
     * <a id="detaches"></a>
     * ## La jumelle exacte de `#effets-tombes`, à un mot près
     *
     * Même partage, même siège, même raison : la moitié qui porte sur l'objet lui-même vit dans
     * `CardInstance::moveTo()` (`#detache`) et celle qui porte sur les **autres** objets vit ici,
     * parce qu'une `CardInstance` ne connaît pas le plateau (§7.3). Et la même garantie de la 319 :
     * un Cleanup suit chaque Move, résolution et transition, donc aucun Top-Most ne franchit la
     * ligne sans que ses attachés soient vus.
     *
     * **Le mot qui diffère est « *remaining* »** : la 124.1 **efface** ce qu'elle trouve, la 719.5
     * ne fait que **couper le lien**. Un gear dont l'unité vient de mourir reste exactement où il
     * était, sur le Board, détaché — et c'est la 323.6 qui décidera plus tard de le rappeler à sa
     * Base, puisqu'il est devenu un « *Unattached non-Unit Gear at a Battlefield* ». Les deux
     * étapes se lisent donc dans cet ordre et pas dans l'autre : détacher avant la 323.6 est ce qui
     * fait qu'un gear orphelin rentre chez lui **dans la même passe**, au lieu d'attendre
     * l'itération suivante du point fixe de la 322.
     *
     * **Placée juste après la 124.1**, à côté du Kill de la 3a qu'elle suit : ce que le ménage vient
     * de tuer est précisément ce dont les attachés doivent se détacher. Elle est **idempotente**,
     * donc elle n'entre pas dans le rapport et ne peut pas relancer la boucle du point fixe.
     *
     * **Un Top-Most INTROUVABLE compte comme absent**, et c'est délibéré : un `instanceId` que
     * `findCard()` ne rend plus est une carte qui a quitté toutes les zones, donc l'attache pend
     * dans le vide. La lire comme « toujours attaché » ferait survivre un Might Bonus à une carte
     * que plus rien ne décrit.
     *
     * @return list<string> ce qui vient d'être détaché — la population de la 149.3, que la 323.6
     *                      lit deux sous-étapes plus bas (`recallMisplaced()` `#ce-que-la-719-5-vient-de-detacher`)
     */
    private function detachFromAbsentTopMost(Boardgame $game): array
    {
        $absent = [];

        foreach ($game->allZones() as $zone) {
            foreach ($zone->cards() as $card) {
                $topMostId = $card->attachedToInstanceId();
                if ($topMostId === null) {
                    continue;
                }

                $topMost = $game->findCard($topMostId);

                if ($topMost !== null && $topMost->zone()->isOnBoard()) {
                    continue;
                }

                $absent[$topMostId] = true;
            }
        }

        $detached = [];
        foreach (array_keys($absent) as $instanceId) {
            // Pris AVANT de couper : `attachedTo()` retrouve les attachés par leur lien, donc la
            // liste est vide une fois le lien coupé. Même précaution que
            // `StandardMove::relocate()`, et pour la même raison.
            foreach ($game->attachedTo($instanceId) as $card) {
                $detached[] = $card->instanceId;
            }

            // 719.5 — « *remaining in their current zones* » : on coupe le lien et rien d'autre.
            $game->detachAllFrom($instanceId);
        }

        return $detached;
    }

    /**
     * **3e / 317.2.d** — « *Each player's Rune Pool empties. Any unspent Energy and Power are
     * lost.* »
     *
     * **Chaque joueur, pas le joueur du tour**, et c'est la seule chose que cette étape avait déjà
     * corrigée avant de venir ici : les deux sièges perdent leur Energy et leur Power non dépensés
     * à la fin de **chaque** tour, pas seulement celui dont c'était le tour.
     *
     * Elle rend la liste des sièges vidés plutôt qu'un compte, et pour la raison que la 166.3
     * donne : Energy et Power n'ont aucun marqueur physique, donc la seule façon de relire une
     * partie et de savoir ce qu'un joueur avait à dépenser est de l'avoir écrit au moment où il
     * l'a perdu.
     *
     * @return list<int>
     */
    private function emptyRunePools(Boardgame $game): array
    {
        $emptied = [];

        foreach ($game->players() as $player) {
            $player->clearExpiringResources();
            $emptied[] = $player->index;
        }

        return $emptied;
    }

    /**
     * **3d / 468.1.a.2** — « *Recall Attackers present at the Battlefield if Defenders are still
     * present.* », inséré par le Combat Special Cleanup.
     *
     * <a id="apres-le-kill"></a>
     * **Sa place dans la numérotation décide de l'issue des combats**, et c'est une leçon payée :
     * écrite d'abord dans `CombatProcess` *avant* le Cleanup, elle rappelait l'attaquant alors que
     * le défenseur avait des dégâts létaux mais n'était pas encore mort — donc **tout** assaut
     * victorieux était traité comme repoussé et aucun Conquer n'avait lieu. La règle insère cette
     * étape en **3d**, c'est-à-dire après 3a (323.4, le Kill) : « des Defenders encore présents »
     * veut dire *survivants*, pas *pas encore ramassés*. Même famille d'erreur que le 3c de fin de
     * tour, qui doit soigner après avoir tué.
     *
     * C'est aussi pourquoi elle vit ici et non dans `CombatProcess` : une étape insérée d'un
     * Cleanup doit tourner **dans** la séquence de la 323, à sa place, ou sa place ne veut rien
     * dire. Elle lit `Boardgame::showdown()` pour savoir qui est Attacker, comme la 323.2.
     *
     * Un Recall n'est pas un Move (458) : il ne déclenche rien (458.1) et ne peut pas être empêché
     * (458.3). Les dégâts survivent au trajet (460.1), ce que la 124.1 garantit déjà — Base et
     * Battlefield sont toutes deux sur le Board.
     *
     * @return list<string>
     */
    private function recallRepelledAttackers(Boardgame $game): array
    {
        $showdown = $game->showdown();
        $attacker = $showdown?->attackerIndex();
        $defender = $showdown?->defenderIndex();

        if ($showdown === null || $attacker === null || $defender === null) {
            return [];
        }

        $battlefield = $game->battlefieldAt($showdown->battlefieldIndex);
        if ($battlefield->unitsOf($defender, $this->printed) === []) {
            return [];
        }

        // <a id="legalite-remplacee"></a>
        // 740.3.a / 370.1.b — des Defenders restent : c'est une ÉGALITÉ, et une passive de
        // l'attaquant peut remplacer ce rappel par celui de TOUTES les unités de ce Battlefield
        // (`Symbol of the Solari`, {@see \App\Plugin\Riftbound\Service\GameSetup\CombatTieReplacementShape}).
        // Appliquée une fois, sur l'unique événement du 3d (370.2).
        $recalledSeats = $this->recallsAll($game, $attacker) ? [$attacker, $defender] : [$attacker];

        $recalled = [];
        foreach ($recalledSeats as $seat) {
            foreach ($battlefield->unitsOf($seat, $this->printed) as $unit) {
                $battlefield->units->remove($unit->instanceId);
                $unit->moveTo(ZoneId::Base);
                $game->player($seat)->base->add($unit);
                $recalled[] = $unit->instanceId;
            }
        }

        return $recalled;
    }

    /**
     * **740.3.a — l'attaquant contrôle-t-il un objet dont la passive rappelle toutes les unités ?**
     * Lu sur le Board — Bases et Battlefields —, la définition de carte répondant (119).
     */
    private function recallsAll(Boardgame $game, int $attacker): bool
    {
        if ($this->printed === null) {
            return false;
        }

        $cards = [];
        foreach ($game->players() as $player) {
            $cards = [...$cards, ...$player->base->cards()];
        }
        foreach ($game->battlefields() as $battlefield) {
            $cards = [...$cards, ...$battlefield->units->cards()];
        }

        foreach ($cards as $card) {
            if ($card->controllerIndex() === $attacker && $this->printed->recallsAllUnitsOnATie($card->cardId)) {
                return true;
            }
        }

        return false;
    }

    /**
     * **323.5 (4)** — « *Players lose control of any controlled Battlefields without their Units
     * occupying them if the turn is in an Open State and there is no Showdown or Combat ongoing
     * there.* »
     *
     * **Écrite par la task-06**, et c'est `Battlefield::$units` qui l'a débloquée : la condition
     * « *their Units occupying them* » était vraie pour tout le monde tant qu'aucune zone ne portait
     * les unités présentes, si bien que cette étape aurait retiré le contrôle de **tous** les
     * battlefields à chaque Cleanup. Une étape vide était alors strictement plus juste qu'une étape
     * écrite ; elle ne l'est plus.
     *
     * **La 190.4.c la redit depuis l'autre bout**, avec la même double garde : « *If a player has no
     * Units at a Battlefield and the turn is in an Open state, they lose Control of that Battlefield
     * in the following cleanup **unless there is a Combat or Showdown ongoing there**.* » Les deux
     * exceptions sont dans la règle et pas des précautions — la 190.4.b interdit tout changement de
     * contrôle pendant un Combat, et l'Open State est ce qui distingue « le plateau est stabilisé »
     * de « une résolution est en cours ».
     *
     * Le Showdown et le Combat **en cours** n'ont pas encore de producteur (tranche 2), donc la
     * seconde garde ne refuse rien aujourd'hui — c'est un état faux faute de producteur, pas une
     * donnée manquante, ce qui est exactement la nuance que `recallMisplaced()` documente.
     */
    private function loseUnoccupiedBattlefields(Boardgame $game): void
    {
        if ($game->turnState()->isClosed()) {
            return;
        }

        foreach ($game->battlefields() as $battlefield) {
            $controller = $battlefield->controllerIndex();

            if ($controller === null || $battlefield->unitsOf($controller, $this->printed) !== []) {
                continue;
            }

            $battlefield->setController(null);
        }
    }

    /**
     * <a id="le-gear-qui-cesse-detre-une-unite"></a>
     * **149.3 / 152.2 — le SECOND producteur d'un gear non-unité à un Battlefield** (task-220, `Lady of Clockwork`) :
     * un gear devenu unité par un effet (479.2.a, `BecameType`) a pu marcher à un Battlefield (152.2 : « *A Gear that is
     * a Unit can move to a Battlefield* ») ; quand la pose suivante de la même source le rend à ses types imprimés, il
     * est un « *unattached non-Unit Gear … at a Battlefield* » et la 149.3 le rappelle. Le critère est le TYPE COURANT,
     * lu par le lecteur unique (`PrintedCharacteristics::cardTypesOf()`), et jamais un balayage de ce que la garnison
     * imprime : un gear attaché reste la population de la 719.5 (`#ce-que-la-719-5-vient-de-detacher`). Sans lecteur de
     * caractéristiques (un montage de test à la main), rien n'est rappelé à ce titre.
     */
    private function ceasedToBeAUnit(CardInstance $card): bool
    {
        if ($this->printed === null || $card->attachedToInstanceId() !== null) {
            return false;
        }

        $types = $this->printed->cardTypesOf($card);

        return in_array('gear', $types, true) && !in_array('unit', $types, true);
    }

    /**
     * <a id="deploy-reste"></a>
     * **830.1.b.3 / 459.1 — « *Non-Unit Gear with Deploy are not recalled from Battlefields in step 5 of a Cleanup* »**
     * (task-222) : l'« *unless an effect would indicate otherwise* » de la 323.6, que la 459.1 écrit dans sa population
     * même (« *non-Unit Gear **without deploy*** »). C'est l'exception à l'élargissement de la task-220
     * (`#le-gear-qui-cesse-detre-une-unite`) et à la 719.5 (un Equipment `[Deploy]` détaché reste aussi).
     *
     * Le mot-clef COURANT (830.3 : une caractéristique) par `KeywordsResolver::has()`, donc à travers les couches : un gear
     * qui gagnerait Deploy par un accord y échapperait aussi. Sans lecteur de caractéristiques (un montage de test à la
     * main), rien n'y échappe.
     */
    private function deploys(Boardgame $game, CardInstance $card): bool
    {
        if ($this->printed === null) {
            return false;
        }

        $this->keywords ??= new KeywordsResolver($this->printed);

        return $this->keywords->has($game, $card, TriggeredKeyword::Deploy);
    }

    /**
     * **323.6 (5)** — rappeler ce qui est mal placé, et retirer les cartes **Hidden** des
     * Battlefields qu'un autre contrôle.
     *
     * ```
     * 323.6. Recall all Unattached non-Unit Gear and non-Unit Runes at Battlefields, and all
     *        Permanents and Runes in Bases other than their controller's. Remove all Hidden cards
     *        from all Battlefields that are not controlled by the same player and place them in
     *        their owner's Trash.
     * ```
     *
     * **Trois constats, et les TROIS sont écrits depuis le 2026-08-26** (task-38) — le partage
     * tient à ce que le plateau porte, pas à ce que la règle demande :
     *
     * | Ce que la 323.6 demande | Ici |
     * |---|---|
     * | rappeler un **Gear non-Unit non attaché** à un Battlefield | **écrit (task-38)** — voir `#le-gear-orphelin` |
     * | rappeler ce qui est dans la Base **d'un autre** | **écrit** — une carte de la Base du siège N que N ne contrôle pas |
     * | retirer les Hidden d'un Battlefield qu'un autre contrôle | **écrit** — `Battlefield::facedownZone` existe |
     *
     * Les deux derniers ne constatent rien aujourd'hui — rien ne change de contrôleur (189) et rien
     * ne peuple une `FacedownZone` (la mécanique Hide de la 811.1.c n'est pas écrite) — et c'est
     * la différence avec la 323.5 ci-dessus : ici la condition est **fausse** faute de producteur,
     * là elle serait **vraie** faute de donnée. La première se laisse écrire, la seconde non.
     *
     * <a id="le-gear-orphelin"></a>
     * ## Le premier constat était NOMMÉ et non écrit, et `detachFromAbsentTopMost()` le PROMETTAIT
     *
     * Ce docblock disait « *rien ne s'y range (task-06)* », ce qui était exact tant qu'un Gear ne
     * pouvait pas atteindre le Board. Il le peut depuis la task-38 (149.2, 359.2.d), et il y a
     * **deux** façons d'en trouver un à un Battlefield alors même que la 149.2 ne l'y laisse pas
     * poser :
     *
     * - **son porteur a marché** (719.3.a) — `StandardMove::relocate()` emmène les attachés, donc
     *   le gear est réellement dans `Battlefield::$units`, **attaché** : la 323.6 dit
     *   « *Unattached* » et ne le regarde pas ;
     * - **puis son porteur est mort** (719.5) — `detachFromAbsentTopMost()` coupe le lien deux
     *   sous-étapes plus haut, « *remaining in their current zones* », et le gear devient
     *   exactement le « *unattached non-Unit Gear at a Battlefield* » de la règle.
     *
     * Le docblock de cette méthode-là l'écrivait déjà mot pour mot — « *c'est la 323.6 qui décidera
     * plus tard de le rappeler à sa Base* » — et **rien ne le faisait**. La promesse est tenue ici,
     * et l'ordre des deux sous-étapes est ce qui la rend gratuite : détacher avant la 323.6 fait
     * rentrer le gear orphelin **dans la même passe**, sans attendre l'itération suivante du point
     * fixe de la 322.
     *
     * <a id="pas-la-might"></a>
     * ## « Non-Unit » ne se lit PAS par la Might, et l'avoir essayé est le renseignement
     *
     * La première rédaction demandait `UnitMight::of() === null`, en s'appuyant sur le `#null` de
     * cette interface — « *`null` veut dire « ce n'est pas une Unit », jamais « je ne sais pas »* ».
     * Elle a fait **rougir onze tests** : ce `null` est exact du **corpus**, et la moitié du dépôt
     * monte ses plateaux sur des identifiants que `DeclaredCharacteristics` ne décrit pas. Une
     * garnison entière est partie à la Base.
     *
     * Ce que ça apprend vaut plus que la ligne : le `#null` d'`UnitMight` est sûr **là où il est
     * lu**, parce que la 323.4 en tire « *ne la tue pas* » — un défaut d'information y produit une
     * inaction. Ici il aurait produit une **action**, donc le même `null` change de camp. Un aveu
     * ne se recycle pas d'un appelant à l'autre sans relire ce qu'il fait faire.
     *
     * <a id="ce-que-la-719-5-vient-de-detacher"></a>
     * ## La population est celle que la 719.5 vient de détacher, et le moteur la CONNAÎT
     *
     * Il n'y a pas à demander son type à une carte : il y a à se souvenir de la sous-étape
     * précédente. `detachFromAbsentTopMost()` (719.5) rend désormais **ce qu'elle a détaché**, et
     * c'est exactement la population de la 149.3 — un objet qui était attaché n'est pas l'unité
     * que la 141.1.a.1 met là, il n'y était que par la 719.3.a (« *all Attached cards change
     * locations with it* »).
     *
     * **L'ordre des deux sous-étapes rend le lien gratuit**, et le docblock de `#detaches`
     * l'écrivait déjà mot pour mot avant qu'un lecteur existe : détacher à la 3 et rappeler à la 5
     * fait rentrer le gear orphelin **dans la même passe**, sans attendre l'itération suivante du
     * point fixe de la 322 — qu'un `recalled` non vide relancerait de toute façon.
     *
     * **Ce que ça couvre exactement, et c'est mesuré** : la 149.3 dit « *for any reason* », et ce
     * moteur n'a **qu'une** raison de poser un Gear à un Battlefield — un porteur qui y a marché
     * (719.3.a) puis qui est parti (719.5). L'autre que la règle prévoit, « *unless an effect
     * specifies otherwise* » (149.2), n'a aucun producteur : aucun effet compilé ne pose un Gear
     * ailleurs qu'à la Base, et `PlayCard::assertLocation()` refuse le geste direct. La couverture
     * est donc **complète pour les producteurs qui existent**, et le jour où un effet en ajoute un,
     * c'est ici que la population devra s'élargir.
     *
     * **Les Runes non-Unit de la même phrase sont écartées et comptées** : rien n'en pose à un
     * Battlefield (la 164 les met à la Base, la 417.1.b au fond du Rune Deck) et rien n'en attache,
     * donc la condition est **fausse faute de producteur** — le régime des deux constats voisins.
     *
     * **Un attaché qui serait une UNIT est écarté par la même mesure** : la 149.3 dit « non-Unit »,
     * et le seul mécanisme d'attache de ce moteur est `[Equip]` (818.1.b, « *the card **with
     * Equip*** »), que les **quarante** porteurs du corpus impriment sur un Gear. Aucune unité ne
     * peut donc figurer dans cette population aujourd'hui.
     *
     * « Rappeler » (`Recall`) n'est pas « détruire » : la carte retourne à la Base de son
     * contrôleur, ce qui est un déplacement de Board à Board, donc sans effacement de dégâts
     * (124.1). Les Hidden, eux, vont au Trash de leur **propriétaire**, ce que la règle dit.
     *
     * @param list<string> $orphaned ce que la 719.5 vient de détacher (`#ce-que-la-719-5-vient-de-detacher`)
     *
     * @return list<string>
     */
    private function recallMisplaced(Boardgame $game, array $orphaned): array
    {
        $recalled = [];

        foreach ($game->players() as $player) {
            foreach ($player->base->cards() as $card) {
                if ($card->controllerIndex() === $player->index) {
                    continue;
                }

                $player->base->remove($card->instanceId);
                $game->player($card->controllerIndex())->base->add($card);
                $recalled[] = $card->instanceId;
            }
        }

        foreach ($game->battlefields() as $battlefield) {
            // 149.3 / 323.6 — « *If an unattached non-Unit Gear is at a Battlefield … it is
            // recalled to its controller's Base* ». Voir `#le-gear-orphelin` : la population est
            // celle que la 719.5 vient de détacher, et jamais un balayage de la garnison.
            foreach ($battlefield->units->cards() as $card) {
                if (!in_array($card->instanceId, $orphaned, true) && !$this->ceasedToBeAUnit($card)) {
                    continue;
                }

                // 830.1.b.3 / 459.1 (task-222) — `#deploy-reste`.
                if ($this->deploys($game, $card)) {
                    continue;
                }

                $battlefield->units->remove($card->instanceId);
                $card->moveTo(ZoneId::Base);
                $game->player($card->controllerIndex())->base->add($card);
                $recalled[] = $card->instanceId;
            }

            foreach ($battlefield->facedownZone->cards() as $card) {
                if ($battlefield->controllerIndex() === $card->controllerIndex()) {
                    continue;
                }

                // <a id="la-421-4"></a>
                // **422.4 — « *If a facedown card **would change zones**, its owner reveals it* »**,
                // et c'est le seul cri de cette routine qui ne dise pas une mort.
                //
                // Il est posé **AVANT** le déplacement, parce que la règle écrit « *would* » : la
                // carte est encore face cachée à l'instant où elle est présentée, ce qui est le
                // moment que la 425.1 décrit. L'inverse crierait la révélation d'une carte déjà au
                // Trash, où elle est publique de toute façon (108.2.d) — donc un fait sans objet.
                //
                // **Le siège est le PROPRIÉTAIRE** (127.1) et non le contrôleur du lieu : la règle
                // nomme « *its owner* », et c'est aussi son Trash qui la reçoit une ligne plus bas.
                // La forme est celle du Reveal de la 425 — source `null`, la carte en **participant**
                // ({@see GameEvent::Reveal} `#une-fois-pour-n-cartes`) —, parce que c'est le même
                // fait : une carte devient temporairement connue sans quitter la zone qui la porte.
                //
                // **Aucune ligne de journal n'est écrite**, et c'est la doctrine et non une
                // économie : un Cleanup ne décide rien (`#ne-decide-rien`), donc `alternatives`
                // serait vide et `controller` mentirait (`.agent/database.md`). Le pas s'écrit en
                // snapshot comme les treize autres sous-étapes.
                $game->emit(new EmittedEvent(GameEvent::Reveal, $card->ownerIndex(), null, [$card->instanceId]));

                $battlefield->facedownZone->remove($card->instanceId);
                // 107.3.e — une Facedown Zone n'est pas une Location : rien n'y est crié au départ.
                $this->zones->into($game, $card, ZoneId::Trash, $game->player($card->ownerIndex())->trash);
                $recalled[] = $card->instanceId;
            }
        }

        return $recalled;
    }

    /**
     * **323.7 (6)** — « *Mark a Showdown as Staged at each Battlefield that Contested was applied
     * to.* » (323.7.a : il le reste tant que le Battlefield est Contested et porte des unités du
     * joueur qui a appliqué Contested.)
     *
     * <a id="staging-derive"></a>
     * **Elle ne marque rien, et c'est écrit plutôt que subi.** La 323.7 dit « marquer » et la
     * 323.7.a donne aussitôt la condition sous laquelle la marque *survit* — donc la marque n'est
     * que le nom de cette condition, et `Battlefield::showdownIsStaged()` la porte comme une
     * **dérivation** (`Battlefield` `#derive`). Même doctrine que `TurnState` : un champ stocké
     * pourrait contredire les unités présentes, une dérivation ne le peut pas.
     *
     * La méthode reste nommée pour la raison de `#les-quatorze` — c'est ici que le règlement met le
     * constat, et c'est ici qu'on doit venir le lire — et elle reste vide parce qu'un Cleanup qui
     * recopierait une dérivation dans un champ créerait la seconde source de vérité que tout le
     * reste de ce fichier évite. Les trois sous-étapes 323.7, 323.8 et 323.9 partagent ce sort.
     */
    private function stageShowdowns(Boardgame $game): void
    {
    }

    /**
     * **323.8 (7)** — « *Mark a Combat as Staged at each Battlefield that Contested was applied to
     * that have Units present controlled by opposing players.* » (323.9 pour sa persistance.)
     *
     * Dérivée comme 323.7 (`#staging-derive`) : `Battlefield::combatIsStaged()`. La 463 la reformule
     * sans le mot « marquer » — « *Combat is considered Staged if there are units controlled by two
     * opposing players at a Battlefield but the Steps of Combat have not been initiated* » — et
     * c'est cette formulation-là qui a tranché le ⚖️ n°1 de la task-06 : **la co-présence suffit,
     * aucune déclaration d'attaque n'existe en Duel.**
     */
    private function stageCombats(Boardgame $game): void
    {
    }

    /**
     * **323.9 (7a)** — « *If Units of two opposing players are no longer present at a Battlefield
     * that has a Combat Staged before it has opened, the Combat will cease being Staged.* »
     *
     * **Vraie sans une ligne**, et c'est le gain de la dérivation (`#staging-derive`) : un Combat
     * Staged qui n'est qu'un nom pour « deux camps sont là » cesse de l'être à l'instant où l'un
     * des deux part. La 463.2 en tire la conséquence — « *If Staged Combats stop being Staged before
     * the Steps of Combat are initiated, they are not resolved or executed* » — qu'une marque
     * stockée aurait fallu penser à effacer.
     */
    private function unstageEmptiedCombats(Boardgame $game): void
    {
    }

    /**
     * **323.10 (8)** — « *Remove Contested status from each Battlefield without Units controlled by
     * the player who applied Contested to that Battlefield and without a Showdown or Combat ongoing
     * there.* » (323.10.a : et un joueur dont les unités sont à un Battlefield non contesté qu'il
     * ne contrôle pas le conteste à son tour.)
     *
     * **Écrite par la task-06**, et c'est le manque nommé de la roadmap qui l'a débloquée : « *qui*
     * l'a appliqué n'est nulle part ». Il l'est maintenant — `Battlefield::contestedBy()` — et la
     * 190.3.b.1 dit la même chose une seconde fois, ce qui confirme que le nom était bien la donnée
     * manquante et pas une commodité : « *If a player who applied Contested status to a Battlefield
     * controls no Units there and there is no ongoing Showdown or Combat at that Battlefield, then
     * Contested status is removed in the following Cleanup.* »
     *
     * <a id="rebond"></a>
     * **La 323.10.a est ce qui fait de cette étape autre chose qu'un ménage.** Retirer Contested peut
     * aussitôt le faire **rappliquer par quelqu'un d'autre** : si l'attaquant est parti mais qu'un
     * troisième camp — ou l'ancien défenseur sur un battlefield qu'il ne contrôle pas — a des unités
     * là, c'est à lui de contester. Le rebond est réel et il change de contestataire, donc d'Attacker
     * au Combat suivant (466.2.c.1).
     *
     * Ce rebond est aussi ce qui fait que cette étape **participe au point fixe de la 322** : elle
     * modifie l'état, donc le Cleanup recommence — et c'est pourquoi elle rend un rapport plutôt que
     * `void`, à la différence de ses voisines dérivées.
     *
     * L'ordre des deux moitiés n'est pas indifférent : la 323.10.a dit « *If **as a result of** the
     * removal* », donc la réapplication se fait sur l'ensemble des battlefields après les retraits,
     * jamais entrelacée avec eux.
     *
     * @return list<string> les cardId des Battlefields dont le statut a bougé, dans un sens ou dans
     *                      l'autre — ce que le point fixe lit, et ce qu'un journal peut nommer
     */
    private function removeContested(Boardgame $game): array
    {
        $changed = [];

        foreach ($game->battlefields() as $battlefield) {
            $contester = $battlefield->contestedBy();

            if ($contester === null || $battlefield->unitsOf($contester, $this->printed) !== []) {
                continue;
            }

            $battlefield->clearContested();
            $changed[] = $battlefield->card->cardId;
        }

        // 323.10.a — le rebond (`#rebond`), sur tous les battlefields et après tous les retraits.
        foreach ($game->battlefields() as $battlefield) {
            if ($battlefield->isContested()) {
                continue;
            }

            foreach ($battlefield->occupyingSeats($this->printed) as $seatIndex) {
                if ($battlefield->controllerIndex() === $seatIndex) {
                    continue;
                }

                $battlefield->applyContested($seatIndex);
                $changed[] = $battlefield->card->cardId;

                break;
            }
        }

        return $changed;
    }

    /**
     * **323.11 (9)** — en Neutral Open State, si des Showdowns sont Staged à des Battlefields sans
     * Combat Staged, **le Turn Player en choisit un** et un Showdown y commence.
     *
     * <a id="ne-fait-rien-et-cest-la-regle"></a>
     * **Vide, et elle doit le rester** — c'est la contrainte que la task-05 avait écrite et que la
     * task-06 a tenue : *un Cleanup ne décide rien* (`#ne-decide-rien`). Elle ne pose même pas
     * d'Outstanding Task, parce qu'elle n'en a pas besoin : la condition entière est **dérivable du
     * plateau** (état Neutral Open, aucun Showdown en cours, au moins un Battlefield dont
     * `showdownIsStaged()` répond `true`), donc `RiftboundTurnEngine::outstanding()` la lit
     * directement — même mécanique que `TurnTaskId::MainRunePool`, dont l'Outstandingness est un
     * fait du plateau et non une position du tour.
     *
     * **Ce qui l'a rendue écrivable-en-restant-vide est ce qui a évité un cycle** : ouvrir un
     * Showdown est le travail de `CombatProcess`, qui a besoin du `Cleanup` (468.1) — si le Cleanup
     * l'appelait en retour, les deux se tiendraient l'un l'autre. La dérivation coupe le nœud.
     *
     * **Le choix de la 323.11, lui, est réel quand il y en a plusieurs** : un seul Battlefield
     * staged ne laisse aucune alternative et le moteur ouvre sans insérer de pas (même arbitrage que
     * la 445 à solution unique) ; deux ou plus font une Decision Request au Turn Player
     * (`AwaitingKind::Showdown`, 308.1.a).
     */
    private function beginStagedShowdown(Boardgame $game): void
    {
    }

    /**
     * **323.12 (10)** — en Neutral Open State, si des Combats sont Staged, le Turn Player choisit
     * un Battlefield et le Combat y commence.
     *
     * Vide pour la raison de 323.11 (`#ne-fait-rien-et-cest-la-regle`), et lue au même endroit —
     * la 463.1 dit d'ailleurs la même chose que la 323.12 : « *If more than one Battlefield has
     * Units controlled by opposing players at it at the same time, the Turn Player decides which
     * Combat to resolve first.* »
     *
     * **Le Combat passe AVANT le Showdown**, et l'ordre du règlement le dit : la 323.11 exclut
     * explicitement les Battlefields « *without a Combat staged* ». Là où les deux sont staged, c'est
     * le Combat qui commence — 344.1 le redit (« *a Showdown will be opened as the first step of
     * Combat* »), et 463.3 en tire la conséquence : le Showdown qu'on y ouvrirait s'ouvrirait
     * **en Combat Showdown**.
     */
    private function beginStagedCombat(Boardgame $game): void
    {
    }

    /**
     * **323.13 (10a)** — en Showdown Open State, un Combat Staged là où un Non-Combat Showdown est
     * en cours fait de ce Showdown un **Combat Showdown** : la **seconde** voie de la 466.1.
     *
     * ```
     * 466.1.       … or when the turn is in a Showdown Open State and a Combat is staged at the
     *              Battlefield where the current Showdown is ongoing.
     * 466.2.c.1.   The Attacker is the player whose unit(s) applied the Contested status.
     * 466.2.c.1.b. If a showdown was already ongoing when the combat opens, the player who has Focus
     *              maintains their Focus.
     * ```
     *
     * C'est une **mutation** là où ses deux voisines sont des dérivations : promouvoir un Showdown
     * n'est pas un constat qu'on peut relire, c'est un changement d'identité de la chose en cours. La
     * 462.1 la formule depuis le Combat — « *that Showdown will become a Combat Showdown and a Combat
     * will be initiated there* ».
     *
     * <a id="la-promotion"></a>
     * **Ce qu'elle fait, et ce qu'elle laisse** (task-225, `#t1-focus`) :
     *
     * - elle désigne les **joueurs** — l'Attacker est celui qui a appliqué Contested (466.2.c.1), pas
     *   nécessairement celui qui a ouvert le Showdown, le Defender l'autre siège présent (466.2.c.2) ;
     * - elle crie `combat_opened` par l'émetteur de la première voie ({@see CombatOpening}, ⚖️ n°1 de
     *   la task-225 tranché en A) ;
     * - elle **ne touche pas au Focus** (466.2.c.1.b) ;
     * - les désignations des **unités** restent à la 323.2, leur seul écrivain : la promotion est un
     *   changement d'état que la 322 compte (`CleanupReport::$promoted`), donc la boucle repasse et la
     *   323.2 désigne — et crie `gains_attacker_designation`, qu'un `[Disarm]` entend (466.2.d).
     *
     * <a id="inatteignable"></a>
     * **Elle est atteignable** : la 144.1.c interdit le Standard Move pendant un Showdown, mais un Move
     * par effet y existe (451 : « *Spells, Abilities, or other effects may cause a Move* » — « *When you
     * defend at a battlefield, you may move me there* », `EffectStep` 466.2.c), donc une unité adverse
     * peut arriver au Battlefield d'un Non-Combat Showdown ouvert, et le Combat s'y stage.
     */
    private function showdownBecomesCombat(Boardgame $game): bool
    {
        $showdown = $game->showdown();

        if ($showdown === null || $showdown->isCombat() || $game->turnState() !== TurnState::ShowdownOpen) {
            return false;
        }

        $battlefield = $game->battlefieldAt($showdown->battlefieldIndex);
        $attacker = $battlefield->contestedBy();

        if ($attacker === null || !$battlefield->combatIsStaged($this->printed)) {
            return false;
        }

        $defender = CombatOpening::defenderOf($battlefield, $attacker, $this->printed);

        if ($defender === null) {
            return false;
        }

        $showdown->becomesCombat();
        $showdown->designate($attacker, $defender);
        CombatOpening::announce($game, $battlefield, $attacker, asCombat: true);

        return true;
    }

    /**
     * **709 — les Might qui viennent de franchir 5 vers le haut**, et le seul détecteur de
     * TRANSITION de ce moteur.
     *
     * ```
     * 708. A Unit "is Mighty" as long as its Might is 5 or greater.
     * 709. A Unit "becomes Mighty" at the moment its Might changes from being less than 5 to
     *      being 5 or greater.
     * 710. Units on the board are evaluated according to their current Might.
     * ```
     *
     * <a id="pourquoi-ici"></a>
     * ## Pourquoi au Cleanup, et pas dans les quatre producteurs (⚖️ n°1, Raulnet 2026-08-25)
     *
     * Quatre choses font changer une Might depuis la task-23 — une désignation posée par la 323.2
     * qui active un `[Assault X]` (807.1.d.1), la résolution d'un `modifier` (479.4), la pose d'un
     * compteur de Buff (703) et un mot-clef accordé (479.3) —, et **elles n'ont aucun point de
     * passage commun**. C'est le motif exact pour lequel le refus a été reconduit trois fois
     * (`GameEvent::BecameMighty` `#became-mighty-relu`) : un cri écrit dans un seul handler
     * partirait pour un sort et se tairait pour un `[Assault 2]`.
     *
     * Le Cleanup est le seul candidat, et c'est la 319 qui le dit : il devient Outstanding **après
     * chaque Move, chaque résolution et chaque transition**, donc rien ne change sur le plateau
     * sans qu'un Cleanup suive. Il est aussi le seul endroit qui puisse comparer, un moteur qui
     * DÉRIVE la Might (475-482) n'ayant par construction rien d'autre à confronter que ce qu'il a
     * lu la fois d'avant.
     *
     * **L'objection instruite et sa réponse** : le fait se produit *avant* le Cleanup, donc la
     * capacité se pose un cran plus tard que la lettre de la 709. Sans effet observable — la 340.1
     * interdit qu'une capacité s'intercale dans une résolution, la 383.3 la pose sur la Chain
     * **après**, et la 319.5/319.7 rend un Cleanup Outstanding dans le même pas, avant que le
     * détecteur ne draine. La séquence observable est identique à la lettre.
     *
     * <a id="la-derniere-passe"></a>
     * ## Sa PLACE est prescrite : après tout le reste
     *
     * Deux raisons de règle, et elles pointent dans deux directions opposées — c'est ce qui ferme
     * la position :
     *
     * - la **323.2** pose les désignations qui rendent un `[Assault X]` actif, donc une Might lue
     *   avant elle serait celle d'avant le Combat, et le franchissement passerait inaperçu jusqu'au
     *   Cleanup suivant ;
     * - la **3d (317.2.c)** retire les `this turn`, donc une mémoire écrite avant elle porterait une
     *   valeur que le tour suivant a déjà perdue, et l'unité « redeviendrait » Mighty en n'ayant
     *   rien fait.
     *
     * <a id="ne-fait-pas-boucler"></a>
     * ## Elle ne fait PAS boucler le point fixe de la 322, et pour deux raisons
     *
     * D'abord parce que rien de ce qu'elle fait n'entre dans le rapport : `changedAnything()` lit
     * six listes, et une transition n'en remplit aucune. Ensuite parce que même si elle y entrait,
     * la **seconde passe relirait la même valeur** contre une mémoire qui vaut désormais cette
     * valeur — donc elle ne crierait pas. La garde contre un double cri est donc structurelle et
     * non conditionnelle, ce qui est exactement ce que la 322 demande d'une sous-étape.
     *
     * **Un événement en file n'est pas « quelque chose de constaté » au sens de la 322** : il est
     * consommé à la fin du **pas** par `RiftboundTriggerDetector`, jamais à la fin du Cleanup.
     *
     * <a id="la-premiere-ne-crie-pas"></a>
     * ## Une première observation écrit et ne crie pas
     *
     * `null` veut dire « aucun Cleanup n'a rien lu sur cet objet », donc il n'y a **rien qui ait
     * changé** : une unité qui entre sur le Board à 6 de Might imprimés ne « devient » pas Mighty,
     * elle l'est déjà (708), et la 709 ne parle que d'un changement. Un plateau relu depuis un
     * payload 1.18 tombe dans le même cas, et la lecture y est tout aussi exacte.
     *
     * Le coût est nommé et accepté : un objet posé à 4 puis porté à 5 **dans le même pas, avant
     * tout Cleanup**, ne serait pas vu. Ce cas n'existe pas — la 319 impose un Cleanup après la
     * résolution qui l'a posé, donc sa Might de 4 est toujours constatée d'abord.
     *
     * <a id="jamais-sur-une-baisse"></a>
     * ## Une baisse ne crie jamais, et la mémoire s'écrit quand même
     *
     * Aucune carte du corpus n'écoute « cesse d'être Mighty », et la 710 se contente de constater
     * (« *it will no longer be Mighty* »). Mais la mémoire suit la baisse, sans quoi une unité
     * retombée à 3 puis remontée à 5 ne crierait pas une seconde fois — ce que la 709 demande, son
     * seuil ne se franchissant que « *from being less than 5* ».
     *
     * <a id="seulement-les-units"></a>
     * ## Seulement des Units, seulement sur le Board
     *
     * La 709 ne parle que des Units et la 710 les borne au Board. Le filtre n'est pas une liste de
     * types écrite ici : `UnitMight::of()` rend `null` pour tout ce qui n'est pas une Unit
     * (`UnitMight` `#null`), et `onBoard()` porte la lecture de la 106-108. Un Gear, un
     * Battlefield, une Legend n'ont donc rien à traverser.
     *
     * **Le siège de l'événement est le CONTRÔLEUR de l'unité** (189), parce que c'est ce que les
     * quatre capacités filtrent — « *a unit **you control** becomes [Mighty]* », « *one of **your**
     * units* ». Prendre celui qui a causé le changement ferait partir la capacité du mauvais côté
     * quand un sort adverse buffe une unité amie, et il n'y a de toute façon personne à prendre :
     * un détecteur de transition ne sait pas *qui* a fait monter la valeur, seulement qu'elle a
     * monté.
     */
    private function observeMight(Boardgame $game): void
    {
        foreach ($this->onBoard($game) as $card) {
            $might = $this->might->of($game, $card);

            // 709/710 — `null` dit « ce n'est pas une Unit », donc il n'y a pas de seuil à franchir.
            if ($might === null) {
                continue;
            }

            $observed = $card->lastObservedMight();
            $card->noteMight($might);

            // `#la-premiere-ne-crie-pas` — rien n'a changé si rien n'avait été lu.
            if ($observed === null) {
                continue;
            }

            if ($observed >= self::MIGHTY || $might < self::MIGHTY) {
                continue;
            }

            $game->emit(new EmittedEvent(GameEvent::BecameMighty, $card->controllerIndex(), $card->instanceId));
        }
    }

    /**
     * Tous les Game Objects **sur le Board** (107), dans un ordre stable.
     *
     * La 106 est ce qui décide, pas une liste de zones écrite à la main : `ZoneId::isOnBoard()`
     * porte déjà la lecture des règles 107 et 108, y compris ses deux pièges (la Champion Zone est
     * hors Board, la Legend Zone dedans). Un battlefield lui-même n'est pas dans une zone — c'est
     * `Battlefield::$card` — et il est ajouté à part.
     *
     * @return list<CardInstance>
     */
    private function onBoard(Boardgame $game): array
    {
        $cards = [];

        foreach ($game->allZones() as $zone) {
            if (!$zone->id->isOnBoard()) {
                continue;
            }

            foreach ($zone->cards() as $card) {
                $cards[] = $card;
            }
        }

        foreach ($game->battlefields() as $battlefield) {
            $cards[] = $battlefield->card;
        }

        return $cards;
    }

}
