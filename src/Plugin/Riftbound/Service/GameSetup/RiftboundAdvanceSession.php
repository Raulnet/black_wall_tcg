<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Core\Session\AdvancedStep;
use App\Core\Session\Entity\GameSession;
use App\Core\Session\Entity\GameSessionSeat;
use App\Core\Session\Entity\SeatController;
use App\Core\Session\RecordedDecision;
use App\Core\Session\Service\SessionDecisionRecorder;
use App\Plugin\Riftbound\Game\AwaitingKind;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\Combat\CombatProcess;
use App\Plugin\Riftbound\Game\Combat\CombatTaskId;
use App\Plugin\Riftbound\Game\Decision\Payment\MostRunesReadyPolicy;
use App\Plugin\Riftbound\Game\Decision\Payment\PaymentPolicy;
use App\Plugin\Riftbound\Game\Decision\Reaction\PassAlwaysPolicy;
use App\Plugin\Riftbound\Game\Decision\Reaction\ReactionPolicy;
use App\Plugin\Riftbound\Game\Decision\Showdown\PassFocusAlwaysPolicy;
use App\Plugin\Riftbound\Game\Decision\Showdown\ShowdownPolicy;
use App\Plugin\Riftbound\Game\Turn\RiftboundTurnEngine;
use App\Plugin\Riftbound\Game\Turn\TurnTaskId;
use App\Plugin\Riftbound\Game\Turn\TurnTaskOutcome;

/**
 * Faire avancer une partie **d'un pas**, et rendre la main.
 *
 * <a id="un-pas"></a>
 * **Un pas par appel, et c'est le protocole entier.** Cette méthode bouclait autrefois jusqu'à ce
 * que la partie attende un humain, si bien qu'une réponse portait plusieurs décisions déjà prises :
 * l'écran ne pouvait montrer que leur résultat cumulé, et le mulligan de la machine arrivait tout
 * fait. Le navigateur redemande maintenant, et **c'est lui qui rythme sans jamais décider** — il
 * ne choisit pas ce qui se passe, seulement quand le montrer.
 *
 * Ce qui rend ça possible sans inventer une seconde structure : **chaque pas écrit son propre
 * snapshot**. La suite des états d'une partie est donc déjà le flux que l'écran anime et que le
 * replay rejouera, ce qui est précisément l'`events[]` que `docs/getdesign.md` §12.12 réserve — et
 * refuse de voir dupliqué.
 *
 * **Trois natures de pas, dans l'ordre où les règles les posent** :
 *
 * | | Règle | Journalisé ? |
 * |---|---|---|
 * | un siège CPU doit son Mulligan | 117 | oui — quelqu'un a choisi |
 * | une tâche est imposée au moteur | 315-317 | **non** — personne n'a choisi |
 * | un siège CPU doit payer une carte | 444 | oui, `decided_by` = la politique de paiement |
 * | un siège CPU passe sa Main Phase | 305 | oui — voir `#passe` |
 *
 * La deuxième ligne est la seule décision de conception de cette classe : channeler deux runes
 * n'est pas une décision, `alternatives` y serait vide et `controller` mentirait. Ces pas-là
 * existent comme snapshots, et un snapshot est déjà un historique complet.
 *
 * <a id="ne-joue-pas"></a>
 * **Un siège CPU ne joue aucune carte, et il faut le dire plutôt que de le laisser deviner.** La
 * 353 est ouverte depuis cette tranche et la Main Phase d'une machine offre désormais plusieurs
 * actions ; elle passe quand même. Choisir *quoi* jouer est une décision de profil d'IA, qui n'a
 * ni `CardScorer` ni `HeuristicWeight` derrière elle (`.agent/ai.md`), et la trancher ici
 * fabriquerait une stratégie que rien ne mesure — ce que ce dépôt refuse ailleurs. La politique de
 * paiement existe donc **avant** ce qui la déclenchera, ce qui est le contrat des deux moitiés :
 * une attente que le moteur sait produire pour un humain a un répondeur nommé pour une machine.
 * Nommé dans `.agent/roadmap.md`, débloqué par la task-07.
 *
 * **Elle s'arrête net devant un humain, et ce n'est pas un échec** : c'est le résultat. `null` veut
 * dire « la partie attend quelqu'un, ou n'attend plus rien » — l'écran lit alors `awaiting` dans la
 * projection pour savoir laquelle des deux.
 */
final readonly class RiftboundAdvanceSession
{
    /**
     * La nature d'un pas que les règles imposent, par opposition aux valeurs d'`AwaitingKind` qui
     * nomment ce qu'on attend de **quelqu'un**. Aucune attente ne lui correspond, justement : rien
     * n'était attendu, la règle a agi.
     */
    public const TASK_KIND = 'turn_task';

    /**
     * Ce qu'on inscrit dans `decided_by` quand un siège CPU passe une Main Phase qui lui offrait
     * autre chose — voir `#passe`.
     */
    public const NEVER_PLAYS = 'never_plays_a_card';

    public function __construct(
        private RiftboundSessionWriter $writer,
        private RiftboundTurnEngine $engine,
        private RiftboundCpuMulligan $cpuMulligan,
        private RiftboundMulliganActions $mulliganActions,
        private RiftboundSeatOffer $seatOffer,
        private SessionDecisionRecorder $decisions,
        private RiftboundPaymentActions $paymentActions,
        private RiftboundPlayCardAction $playCard,
        private RiftboundTriggerDetector $triggers,
        private CombatProcess $combat,
        private PaymentPolicy $paymentPolicy = new MostRunesReadyPolicy(),
        private ReactionPolicy $reactionPolicy = new PassAlwaysPolicy(),
        private ShowdownPolicy $showdownPolicy = new PassFocusAlwaysPolicy(),
    ) {
    }

    public function advance(GameSession $session): ?AdvancedStep
    {
        $latest = $this->writer->latest($session);
        if ($latest === null) {
            return null;
        }

        $board = Boardgame::fromArray($latest->getState());

        // 117 d'abord : rien du tour n'existe avant que le montage soit fini (118), et le moteur
        // le dit lui-même en ne rendant aucune tâche tant que la file n'est pas vide.
        $mulliganSeat = $board->seatsAwaitingMulligan()[0] ?? null;
        if ($mulliganSeat !== null) {
            $seatRow = $this->cpuSeat($session, $mulliganSeat);

            return $seatRow === null ? null : $this->mulligan($session, $board, $mulliganSeat, $seatRow);
        }

        // 337.3 — **avant toute résolution** : « if there are still Pending Items, return to step
        // 1 ». Une capacité déclenchée est Pending et n'attend personne (`#declenchements`), donc
        // c'est ici que le moteur la finalise, et la fenêtre de la 359.3.c s'ouvre ensuite.
        $finalized = $this->playCard->pendingAbility($board);
        if ($finalized !== null) {
            return $this->engineStep($session, $board, $finalized);
        }

        // 339.1/340 — tout le monde a passé : la Chain doit résoudre, et c'est le moteur qui le
        // fait. Lu avant les tâches du tour parce que la 336 donne le sol au processus FEPR tant
        // que la Chain n'est pas vide — `RiftboundTurnEngine::outstanding()` n'en rend d'ailleurs
        // aucune dans cet état.
        if ($this->playCard->readyToResolve($board)) {
            return $this->resolveChain($session, $board);
        }

        // 335 — un Showdown ou un Combat en cours **gèle le tour**, donc ses Steps sont lus avant
        // les tâches de la phase (et `RiftboundTurnEngine::outstanding()` rend `null` tant qu'il y
        // en a un). Même place et même raison que les deux branches de Chain juste au-dessus : ce
        // qui a le sol passe avant ce qui l'attend.
        $combatTask = $this->combat->outstanding($board);
        if ($combatTask !== null) {
            return $this->combatStep($session, $board, $combatTask);
        }

        $task = $this->engine->outstanding($board);
        if ($task !== null) {
            return $this->task($session, $board, $task);
        }

        $awaited = $this->engine->awaitedSeat($board);
        if ($awaited === null) {
            // Partie finie (472). Il n'y a rien à faire et personne à attendre.
            return null;
        }

        $seatRow = $this->cpuSeat($session, $awaited);
        if ($seatRow === null) {
            // §45-46 — le **Smart Pass**, la seule chose qu'un siège humain laisse faire au moteur.
            // La condition entière vit dans `RiftboundSeatOffer` `#smart-pass` ; ici il ne reste que
            // la moitié qui regarde la session, exactement comme `advanceable()`.
            return $this->seatOffer->smartPasses($board, $awaited)
                ? $this->smartPass($session, $board, $awaited)
                : null;
        }

        // L'ordre est celui de l'état de la Chain, le même que celui de la projection :
        // 444 (un item Pending, un devoir) avant 338.1 (la fenêtre) avant 305 (finir la phase, qui
        // exige justement que la Chain soit vide).
        return match (true) {
            $board->chain()->oldestPending() !== null => $this->payCard($session, $board, $awaited),
            !$board->chainIsEmpty() => $this->passReaction($session, $board, $awaited),
            // 347.2 — la fenêtre du Showdown, lue après la Chain pour la raison que la projection
            // donne : un Showdown Closed (310.4) est d'abord une fenêtre de Reactions.
            $board->showdown() !== null => $this->passFocus($session, $board, $awaited),
            default => $this->pass($session, $board, $awaited),
        };
    }

    /**
     * **340 / 359.3.d** — la Chain résout, et le sort exécute enfin ses effets.
     *
     * **Aucune ligne de journal**, comme toute tâche imposée : personne n'a choisi de résoudre.
     * 339.1 l'a rendu obligatoire au moment où le dernier joueur a passé, et cette passe-là, elle,
     * est consignée.
     */
    private function resolveChain(GameSession $session, Boardgame $board): AdvancedStep
    {
        return $this->engineStep($session, $board, $this->playCard->resolve($board));
    }

    /**
     * Un pas que le moteur fait seul sur la Chain — **aucune ligne de journal**, comme toute tâche
     * imposée : personne n'a choisi de finaliser une capacité ni de résoudre.
     *
     * <a id="declenchements"></a>
     * **La détection tourne ici aussi, et c'est ce qui rend les chaînes de déclenchements
     * possibles** : une capacité qui résout peut produire un fait qu'une autre écoute. Aucune du
     * corpus d'aujourd'hui ne le fait — `draw` n'émet rien — et l'appel est écrit quand même,
     * parce qu'un pas qui n'en drainerait pas la file laisserait l'événement mourir en silence,
     * ce qui est précisément le défaut que cette tranche existe pour rendre impossible.
     */
    private function engineStep(GameSession $session, Boardgame $board, TurnTaskOutcome $outcome): AdvancedStep
    {
        $triggered = $this->triggers->detect($board);
        $snapshot = $this->writer->write($session, $board);
        $this->writer->commit($session, $board);

        return new AdvancedStep(
            snapshot: $snapshot,
            actionId: $outcome->actionId,
            kind: self::TASK_KIND,
            rule: $outcome->rule,
            seatIndex: $outcome->seatIndex,
            detail: [
                'phase' => $outcome->phase->value,
                'step' => $outcome->step?->value,
                ...$outcome->detail,
                ...($triggered === [] ? [] : ['triggered' => $triggered]),
            ],
        );
    }

    /**
     * **§45-46 / 338.1.b — le Smart Pass : le moteur passe pour un humain qui n'a rien à répondre.**
     *
     * <a id="smart-pass"></a>
     * **Aucune ligne de journal**, et c'est le contrat qui l'impose plutôt qu'une économie :
     * `alternatives` porterait un seul élément et `controller` dirait « Human » d'un geste que le
     * joueur n'a pas fait. `.agent/database.md` tranche exactement ce cas — « une tâche imposée par
     * les règles n'y figure pas » — donc le pas s'écrit comme une tâche : un snapshot, pas une
     * décision. C'est aussi ce qui garde la table lisible : y compter des passes que personne n'a
     * choisies fausserait toute mesure d'un comportement de siège.
     *
     * **Il passe par `engineStep()` et non par `passReaction()`**, alors que les deux appellent la
     * même règle. La différence n'est pas technique : `passReaction()` consigne une **décision** de
     * machine, celle-ci n'en consigne aucune, et confondre les deux ferait apparaître un
     * `decided_by` sur un siège humain.
     *
     * La fuite d'information du §47 — « il a continué tout de suite, donc il n'avait rien » — est
     * **sans objet ici** : ce moteur ne connaît que le solo contre un CPU, qui ne lit pas les
     * délais. Elle se rouvrira avec un PvP, et pas avant (`.agent/roadmap.md`).
     */
    private function smartPass(GameSession $session, Boardgame $board, int $seat): AdvancedStep
    {
        return $this->engineStep($session, $board, $this->playCard->passPriority($board, $seat));
    }

    /**
     * **338.1.b / 359.3.c** — un siège CPU dans la fenêtre de Reactions : il passe.
     *
     * La moitié « répondeur » de `AwaitingKind::Reaction`, écrite dans le commit qui ouvre la
     * fenêtre — sans elle, la première partie où un humain joue un sort contre une machine resterait
     * bloquée. `PassAlwaysPolicy` `#aveu` dit pourquoi son nom est un aveu et non une stratégie.
     *
     * **`alternatives` porte désormais ce que la fenêtre offrait vraiment**, cartes `[Reaction]`
     * comprises (338.1.a) — et la machine passe quand même. C'est le même aveu que la Main Phase
     * (`#ne-joue-pas`) : choisir *quelle* réponse jouer est une décision de profil d'IA, sans
     * `CardScorer` derrière elle. La différence avec l'état d'avant est que le journal peut enfin le
     * dire — « il pouvait répondre et n'a pas répondu » se lit, là où une liste à un élément faisait
     * passer une limite du moteur pour une absence d'option.
     */
    /**
     * **463-466 — un Step de Combat**, que personne n'a demandé.
     *
     * Aucune ligne de journal, comme toute tâche imposée : ouvrir un Combat, assigner des dégâts et
     * résoudre ne sont des décisions de personne (465.1, 466.2 : « *the following Tasks become
     * Outstanding* »). Ce qui EST une décision — passer le Focus — a son propre chemin ci-dessous et
     * sa propre ligne.
     */
    private function combatStep(GameSession $session, Boardgame $board, CombatTaskId $task): AdvancedStep
    {
        $phase = $board->currentPhase();
        $step = $board->currentStep();
        $detail = $this->combat->perform($board, $task);

        $snapshot = $this->writer->write($session, $board);
        $this->writer->commit($session, $board);

        return new AdvancedStep(
            snapshot: $snapshot,
            actionId: $task->value,
            kind: self::TASK_KIND,
            rule: $task->rule(),
            seatIndex: $board->turnPlayerIndex(),
            detail: ['phase' => $phase->value, 'step' => $step?->value, ...$detail],
        );
    }

    /**
     * **347.2 — un siège CPU passe le Focus**, la moitié « répondeur » de l'attente `showdown`.
     *
     * Le pendant exact de `passReaction()` pour l'autre fenêtre, et il est écrit dans le même commit
     * que l'offre humaine pour la raison du contrat des deux moitiés : sans lui, la première partie
     * CPU qui ouvrirait un Showdown ne se terminerait jamais.
     */
    private function passFocus(GameSession $session, Boardgame $board, int $seat): AdvancedStep
    {
        $alternatives = $this->seatOffer->showdownActions($this->seatOffer->of($board, $seat));
        $phase = $board->currentPhase();
        $step = $board->currentStep();

        $this->combat->passFocus($board, $seat);

        $snapshot = $this->writer->write($session, $board);
        $detail = ['phase' => $phase->value, 'step' => $step?->value];

        $this->decisions->record($session, $snapshot, new RecordedDecision(
            seatIndex: $seat,
            controller: SeatController::Cpu,
            kind: AwaitingKind::Showdown->value,
            rule: '347.2',
            actionId: RiftboundTurnActions::PASS_FOCUS,
            decidedBy: $this->showdownPolicy->name(),
            alternatives: $alternatives,
            detail: $detail,
        ));
        $this->writer->commit($session, $board);

        return new AdvancedStep(
            snapshot: $snapshot,
            actionId: RiftboundTurnActions::PASS_FOCUS,
            kind: AwaitingKind::Showdown->value,
            rule: '347.2',
            seatIndex: $seat,
            decidedBy: $this->showdownPolicy->name(),
            detail: $detail,
        );
    }

    private function passReaction(GameSession $session, Boardgame $board, int $seat): AdvancedStep
    {
        $alternatives = $this->seatOffer->reactionActions($this->seatOffer->of($board, $seat));
        $outcome = $this->playCard->passPriority($board, $seat);
        $snapshot = $this->writer->write($session, $board);

        $detail = ['phase' => $outcome->phase->value, 'step' => $outcome->step?->value, ...$outcome->detail];

        $this->decisions->record($session, $snapshot, new RecordedDecision(
            seatIndex: $seat,
            controller: SeatController::Cpu,
            kind: AwaitingKind::Reaction->value,
            rule: $outcome->rule,
            actionId: $outcome->actionId,
            decidedBy: $this->reactionPolicy->name(),
            alternatives: $alternatives,
            detail: $detail,
        ));
        $this->writer->commit($session, $board);

        return new AdvancedStep(
            snapshot: $snapshot,
            actionId: $outcome->actionId,
            kind: AwaitingKind::Reaction->value,
            rule: $outcome->rule,
            seatIndex: $seat,
            decidedBy: $this->reactionPolicy->name(),
            detail: $detail,
        );
    }

    /**
     * Rule 444, prise par un siège CPU — **la moitié « répondeur » de l'attente `pay`**.
     *
     * Elle n'a pas de producteur en partie CPU aujourd'hui, puisqu'aucune machine ne joue de carte
     * (`#ne-joue-pas`), et elle est écrite quand même : le contrat de la task-07 veut que toute
     * attente offerte à un humain ait un répondeur nommé dans le même commit, sans quoi la première
     * partie CPU qui l'atteindrait resterait bloquée.
     */
    private function payCard(GameSession $session, Boardgame $board, int $seat): AdvancedStep
    {
        $offer = $this->seatOffer->of($board, $seat);
        /** @var array{runes: list<array<string, mixed>>, floating: list<array<string, mixed>>, adds: list<array<string, mixed>>} $base */
        $base = $offer['base'];

        $options = $this->playCard->pendingOptions($board, $seat, $base);
        if ($options === []) {
            // Un item Pending dont aucun paiement ne couvre le coût. Aucune règle de cette tranche
            // ne mène là — rien ne touche au plateau entre la pose de l'item et son paiement — donc
            // c'est du code moteur qui a perdu le fil, et un refus poli le ferait remonter au
            // navigateur comme si un joueur avait mal cliqué.
            throw new \LogicException('Rule 444: a Pending Chain Item has no way to be paid for.');
        }

        $outcome = $this->playCard->pay($board, $seat, $this->paymentPolicy->choose($options), $base);
        // Un drain qui ne trouve rien aujourd'hui, et qui est écrit quand même : `card_played` a
        // été émis au pas précédent (celui du `play:`) et déjà lu là-bas. Il est ici parce qu'un
        // pas qui ne draine pas la file laisse mourir en silence tout ce que son travail émettra —
        // et payer un coût finira par en émettre (`PlayCard` `#337-2`).
        $triggered = $this->triggers->detect($board);
        $snapshot = $this->writer->write($session, $board);

        $this->decisions->record($session, $snapshot, new RecordedDecision(
            seatIndex: $seat,
            controller: SeatController::Cpu,
            kind: AwaitingKind::Pay->value,
            rule: $outcome->rule,
            actionId: $outcome->actionId,
            decidedBy: $this->paymentPolicy->name(),
            alternatives: $this->paymentActions->forOptions($options),
            detail: $outcome->detail,
        ));
        $this->writer->commit($session, $board);

        return new AdvancedStep(
            snapshot: $snapshot,
            actionId: $outcome->actionId,
            kind: AwaitingKind::Pay->value,
            rule: $outcome->rule,
            seatIndex: $seat,
            decidedBy: $this->paymentPolicy->name(),
            detail: [...$outcome->detail, ...($triggered === [] ? [] : ['triggered' => $triggered])],
        );
    }

    /**
     * Le siège s'il doit décider **sans qu'on le lui demande**, `null` si c'est à un humain de
     * répondre — ou si le siège n'existe pas, ce qui laisse la partie en attente plutôt que de la
     * faire décider par personne.
     */
    private function cpuSeat(GameSession $session, int $index): ?GameSessionSeat
    {
        $seat = $session->getSeat($index);

        return $seat === null || $seat->isHuman() ? null : $seat;
    }

    private function mulligan(GameSession $session, Boardgame $board, int $seat, GameSessionSeat $seatRow): AdvancedStep
    {
        $step = $this->cpuMulligan->decide($board, $seat, $seatRow->getBehaviour(), $seatRow->getDeck());
        $snapshot = $this->writer->write($session, $board);

        $this->decisions->record($session, $snapshot, new RecordedDecision(
            seatIndex: $seat,
            controller: SeatController::Cpu,
            kind: AwaitingKind::Mulligan->value,
            rule: (string) AwaitingKind::Mulligan->rule(),
            actionId: $step->actionId,
            decidedBy: $step->decidedBy,
            // Les alternatives de la main d'**avant** — `CpuMulliganStep` dit pourquoi la taille
            // est mesurée en amont plutôt que relue ici.
            alternatives: $this->mulliganActions->forHandSize($step->handSize),
            detail: $step->detail(),
        ));
        $this->writer->commit($session, $board);

        return new AdvancedStep(
            snapshot: $snapshot,
            actionId: $step->actionId,
            kind: AwaitingKind::Mulligan->value,
            rule: (string) AwaitingKind::Mulligan->rule(),
            seatIndex: $seat,
            decidedBy: $step->decidedBy,
            detail: $step->detail(),
        );
    }

    /**
     * Une tâche que les règles imposent — **aucune ligne de journal**.
     *
     * `decidedBy` reste nul, et c'est ce qui permet à un appelant de distinguer les deux natures de
     * pas sans connaître le vocabulaire de Riftbound : personne n'a répondu, parce qu'il n'y avait
     * rien à quoi répondre.
     */
    private function task(GameSession $session, Boardgame $board, TurnTaskId $task): AdvancedStep
    {
        $outcome = $this->engine->perform($board, $task);
        // **Après le travail de la tâche, avant son snapshot** (`RiftboundTriggerDetector`
        // `#quand`). Le Scoring Step est celui qui compte : c'est là que la 469.2 émet ses `held`,
        // et c'est le seul fait de ce moteur qui se produise tout seul, chaque tour, sans que
        // personne joue quoi que ce soit.
        $triggered = $this->triggers->detect($board);
        $snapshot = $this->writer->write($session, $board);
        $this->writer->commit($session, $board);

        return new AdvancedStep(
            snapshot: $snapshot,
            actionId: $outcome->actionId,
            kind: self::TASK_KIND,
            rule: $outcome->rule,
            seatIndex: $outcome->seatIndex,
            detail: [
                // La phase où la tâche a eu lieu, et non celle où la partie se trouve maintenant :
                // « la Draw Phase a pioché Yasuo » plutôt que « la Main Phase a pioché Yasuo ».
                'phase' => $outcome->phase->value,
                'step' => $outcome->step?->value,
                ...$outcome->detail,
                // Narration, jamais une action rejouable : personne n'a décidé ce départ (§50).
                ...($triggered === [] ? [] : ['triggered' => $triggered]),
            ],
            endsTurn: $outcome->endsTurn,
        );
    }

    /**
     * Rule 305, prise par un siège CPU.
     *
     * <a id="passe"></a>
     * **`decided_by` a cessé de mentir, et c'est cette tranche qui l'y obligeait.**
     * `only_legal_action` disait quelque chose de vrai tant que passer était la seule chose qu'une
     * Main Phase offrait : rien n'avait été décidé, donc nommer une stratégie aurait laissé croire
     * le contraire. Depuis la 353, la même phase offre des cartes à jouer — la valeur serait un nom
     * faux, et une mesure comparerait des stratégies là où elle n'en compare aucune. Elle n'est
     * donc écrite que lorsqu'elle reste exacte : **une seule action ouverte**.
     *
     * L'autre cas porte le nom de ce qui a réellement répondu, qui est aujourd'hui « une machine
     * qui ne joue jamais de carte » (`#ne-joue-pas`). C'est un aveu, pas une stratégie, et il
     * disparaîtra du corpus des parties le jour où un profil d'IA remplira ce champ.
     */
    private function pass(GameSession $session, Boardgame $board, int $seat): AdvancedStep
    {
        $alternatives = $this->seatOffer->legalActions($this->seatOffer->of($board, $seat));
        $decidedBy = count($alternatives) === 1
            ? RiftboundTurnActions::FORCED
            : self::NEVER_PLAYS;

        $outcome = $this->engine->pass($board, $seat);
        $snapshot = $this->writer->write($session, $board);

        $detail = ['phase' => $outcome->phase->value, 'step' => $outcome->step?->value];

        $this->decisions->record($session, $snapshot, new RecordedDecision(
            seatIndex: $seat,
            controller: SeatController::Cpu,
            kind: AwaitingKind::Discretionary->value,
            rule: $outcome->rule,
            actionId: $outcome->actionId,
            decidedBy: $decidedBy,
            alternatives: $alternatives,
            detail: $detail,
        ));
        $this->writer->commit($session, $board);

        return new AdvancedStep(
            snapshot: $snapshot,
            actionId: $outcome->actionId,
            kind: AwaitingKind::Discretionary->value,
            rule: $outcome->rule,
            seatIndex: $seat,
            decidedBy: $decidedBy,
            detail: $detail,
        );
    }
}
