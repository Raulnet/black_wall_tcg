<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Core\Session\Entity\GameSession;
use App\Core\Session\Entity\GameSnapshot;
use App\Core\Session\Entity\SeatController;
use App\Core\Session\Exception\SessionActionRefusedException;
use App\Core\Session\RecordedDecision;
use App\Core\Session\Service\SessionDecisionRecorder;
use App\Plugin\Riftbound\Exception\TurnRuleViolationException;
use App\Plugin\Riftbound\Game\Action\PerformMulligan;
use App\Plugin\Riftbound\Game\AwaitingKind;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\Chain\ChainProcess;
use App\Plugin\Riftbound\Game\Combat\CombatProcess;
use App\Plugin\Riftbound\Game\RefusalCode;
use App\Plugin\Riftbound\Game\Turn\RiftboundTurnEngine;
use App\Plugin\Riftbound\Game\Turn\TurnTaskOutcome;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Rejouer une action légale sur une partie en base — **le chemin siège par siège**, celui qu'un
 * humain emprunte.
 *
 * <a id="iso"></a>
 * **Le même moteur que le simulateur, aux deux extrémités près.** Une vraie partie fait
 * `snapshot → Boardgame::fromArray() → règle → Boardgame → snapshot` ; le simulateur fait
 * `Boardgame → règle → Boardgame`, sans lire ni écrire. Le milieu est le **même objet** —
 * `PerformMulligan` pour la 117, `RiftboundTurnEngine` pour tout ce qui suit la 118 — et pas deux
 * implémentations qui se ressemblent. C'est la contrainte iso de
 * `document/deck-analyse/limits.md#iso` : sans elle, une mesure et une partie répondraient
 * différemment à la même question et rien ne le dirait.
 *
 * **Trois attentes ont un producteur, et cette classe les sert toutes les trois.** La 117 tant que
 * le montage n'est pas fini ; la 410.1 ensuite — la 305, les deux capacités de la 164.2, et
 * désormais la 353, jouer une carte ; et la **444** quand une carte en cours de jeu peut être payée
 * de plusieurs façons. Rien d'autre : quand le moteur a une tâche imposée à faire (channeler,
 * piocher), il n'attend personne, et une action postée là est refusée plutôt qu'acceptée sans effet.
 * `RiftboundAdvanceSession` est ce qui fait avancer ces pas-là.
 *
 * <a id="delegue"></a>
 * **Ce qu'elle ne fait pas elle-même : les règles.** Chaque famille d'action vit dans un service qui
 * résout ce que le corpus dit et appelle le moteur pur — `RiftboundAddAbilityAction` pour la 429.2,
 * `RiftboundPlayCardAction` pour la 353, `RiftboundMoveAction` pour la 144, `PerformMulligan` pour
 * la 117. Ce qui reste ici est le chemin de session : lire l'état, refuser au bon siège, consigner,
 * écrire un snapshot.
 *
 * <a id="douze"></a>
 * **Douze dépendances, au-delà des dix de `.agent/conventions.md`, et c'est écrit plutôt que
 * découpé.** Le seuil est un garde-fou de lisibilité et il signale d'ordinaire une classe qui
 * *accumule de la logique* ; celle-ci n'en accumule aucune — chaque dépendance est un exécuteur de
 * règle qu'elle **appelle sans rien décider**, et le compte suit mécaniquement le nombre de familles
 * d'actions que le moteur sait jouer. Le découpage qui les réduirait est un dispatcher intermédiaire
 * (« les exécuteurs de la Main Phase »), qui ajouterait une indirection sans retirer une
 * responsabilité : le `match` d'identifiants doit bien vivre quelque part, et l'avoir ici est ce qui
 * rend lisible d'un coup d'œil **toutes** les façons de jouer un pas. À rouvrir si une dépendance
 * arrive un jour pour autre chose qu'une famille d'actions.
 *
 * <a id="refus"></a>
 * **Un refus est consigné avant d'être levé.** C'est le changement de contrat le plus visible ici :
 * une action illégale produisait un `422` et aucune trace, si bien que le journal d'une partie ne
 * racontait que ce qui avait réussi. Il porte désormais la tentative, la règle qui l'a refusée et
 * ce qui était ouvert à ce moment-là — un siège qui butte trois fois sur la même règle est un
 * défaut d'interface, et il fallait pouvoir le lire. La ligne est écrite **et flushée** avant que
 * l'exception ne parte : une exception qui remonte annule le reste, donc consigner après aurait
 * consigné dans le vide.
 */
final readonly class RiftboundApplySessionAction
{
    public function __construct(
        private RiftboundSessionWriter $writer,
        private RiftboundMulliganActions $mulliganActions,
        private RiftboundSeatOffer $seatOffer,
        private PerformMulligan $mulligan,
        private RiftboundTurnEngine $engine,
        private SessionDecisionRecorder $decisions,
        private EntityManagerInterface $entityManager,
        private RiftboundAddAbilityAction $addAbility,
        private RiftboundPlayCardAction $playCard,
        private RiftboundPaymentActions $paymentActions,
        private RiftboundTriggerDetector $triggers,
        private RiftboundMoveAction $moveAction,
        private CombatProcess $combat,
    ) {
    }

    /**
     * @throws SessionActionRefusedException
     */
    public function apply(GameSession $session, string $actionId, int $bySeat): GameSnapshot
    {
        $latest = $this->writer->latest($session);
        if ($latest === null) {
            throw new SessionActionRefusedException(
                'This session has no state to act on.',
                '110',
                RefusalCode::SessionHasNoState->value,
            );
        }

        $board = Boardgame::fromArray($latest->getState());

        $mulliganSeat = $board->seatsAwaitingMulligan()[0] ?? null;
        if ($mulliganSeat !== null) {
            return $this->mulligan($session, $latest, $board, $mulliganSeat, $actionId, $bySeat);
        }

        return $this->discretionary($session, $latest, $board, $actionId, $bySeat);
    }

    /**
     * Rule 117 — le Mulligan d'un siège, décidé par la personne qui l'occupe.
     *
     * **Le refus inter-sièges est ici et pas seulement dans la projection.** `legalActions` vide la
     * liste pour qui n'est pas attendu, mais ce n'est qu'un affichage : sans ce contrôle, un joueur
     * qui devine l'identifiant répondrait à la place de son adversaire.
     */
    private function mulligan(
        GameSession $session,
        GameSnapshot $latest,
        Boardgame $board,
        int $seat,
        string $actionId,
        int $bySeat,
    ): GameSnapshot {
        $handSize = $board->player($seat)->hand->count();
        $alternatives = $seat === $bySeat ? $this->mulliganActions->forHandSize($handSize) : [];

        if ($seat !== $bySeat) {
            $this->refuse(
                $session,
                $latest,
                $bySeat,
                $actionId,
                AwaitingKind::Mulligan,
                $alternatives,
                sprintf('Rule 117: seat %d is deciding, not seat %d.', $seat, $bySeat),
                '117',
                RefusalCode::NotYourSeat->value,
            );
        }

        try {
            $decision = $this->mulliganActions->decisionFor($actionId, $handSize);
        } catch (SessionActionRefusedException $e) {
            $this->refuse(
                $session,
                $latest,
                $bySeat,
                $actionId,
                AwaitingKind::Mulligan,
                $alternatives,
                $e->getMessage(),
                $e->rule,
                $e->refusalCode,
            );
        }

        $outcome = $this->mulligan->apply($board, $seat, $decision);
        $snapshot = $this->writer->write($session, $board);

        // `decidedBy` reste nul : personne n'a répondu pour ce siège, c'est le sens de la colonne.
        // Les alternatives sont celles de la main d'**avant**, mesurée plus haut : après coup elle
        // est revenue à quatre et la liste serait identique par coïncidence, jusqu'au jour où une
        // décision changera la taille d'une main.
        $this->decisions->record($session, $snapshot, new RecordedDecision(
            seatIndex: $seat,
            controller: SeatController::Human,
            kind: AwaitingKind::Mulligan->value,
            rule: (string) AwaitingKind::Mulligan->rule(),
            actionId: $actionId,
            alternatives: $alternatives,
            detail: ['setAside' => $outcome->setAsideCardIds, 'drawn' => $outcome->drawnCardIds],
        ));
        $this->writer->commit($session, $board);

        return $snapshot;
    }

    /**
     * Rules 410.1 et 444 — ce qu'un siège décide de son propre chef, ou parce qu'il doit finir de
     * jouer une carte.
     *
     * **Deux attentes, un seul chemin**, et ce qui les sépare est une question au plateau : un
     * **Pending Chain Item** veut dire qu'une carte est en cours de jeu et que son contrôleur doit
     * la payer (337.1, 444) ; sinon la Main Phase est ouverte et la 410.1 s'applique. La ligne est
     * exactement celle qu'`awaitedSeat()` lit dans le même ordre — un devoir avant un droit
     * (`RiftboundTurnEngine` `#devoir`).
     *
     * **Le moteur revérifie derrière l'énumération, et il vérifie autre chose.**
     * `RiftboundSeatOffer` répond « cet identifiant est-il dans la liste », `pass()` répond « le
     * tour est-il à une position où la 305 s'applique, et pour ce siège », `PlayCard` répond « ce
     * paiement couvre-t-il ce coût » (358.2). La seconde question est celle qu'un client en retard
     * d'un pas rate.
     */
    private function discretionary(
        GameSession $session,
        GameSnapshot $latest,
        Boardgame $board,
        string $actionId,
        int $bySeat,
    ): GameSnapshot {
        $awaited = $this->engine->awaitedSeat($board);

        if ($awaited === null) {
            // Soit la partie est finie, soit une tâche imposée par les règles attend le moteur et
            // pas un joueur. Le dire est plus honnête que d'accepter l'action et de n'en rien
            // faire — et c'est `advance()` qu'il faut appeler dans le second cas.
            $this->refuse(
                $session,
                $latest,
                $bySeat,
                $actionId,
                AwaitingKind::None,
                [],
                'This game is waiting for nothing a seat can answer right now.',
                '303',
                RefusalCode::NobodyIsAwaited->value,
            );
        }

        $offer = $this->seatOffer->of($board, $awaited);
        $kind = $this->awaitedKind($board);
        $alternatives = $awaited === $bySeat ? $this->alternatives($board, $awaited, $offer, $kind) : [];

        if ($awaited !== $bySeat) {
            // Un seul code (`NotYourSeat`) et trois règles, ce que `RefusalCode` `#codes` prévoit
            // explicitement : le code dit CE QUI n'allait pas, le `rule` dit QUI a refusé. Ici les
            // trois refus sont bien distincts — un devoir de finir de payer (337.1), le droit
            // exclusif d'agir qu'est Priority (312.1), et la phase du joueur actif (316.5.b).
            [$message, $rule] = match ($kind) {
                AwaitingKind::Pay => [
                    sprintf('Rule 337.1: seat %d is finishing playing a card, not seat %d.', $awaited, $bySeat),
                    '337.1',
                ],
                AwaitingKind::Reaction => [
                    sprintf('Rule 312.1: seat %d holds Priority on this Chain, not seat %d.', $awaited, $bySeat),
                    '312.1',
                ],
                // 313.1 — dans un Showdown, c'est le Focus qui ouvre le droit d'agir, et la 313.4
                // interdit d'agir sans lui. Une quatrième règle derrière le même code, exactement
                // ce que `RefusalCode` `#codes` décrit.
                AwaitingKind::Showdown => [
                    sprintf('Rule 313.1: seat %d holds Focus in this Showdown, not seat %d.', $awaited, $bySeat),
                    '313.1',
                ],
                default => [
                    sprintf('Rule 316.5.b: the Main Phase belongs to seat %d, not seat %d.', $awaited, $bySeat),
                    '316.5.b',
                ],
            };

            $this->refuse(
                $session,
                $latest,
                $bySeat,
                $actionId,
                $kind,
                $alternatives,
                $message,
                $rule,
                RefusalCode::NotYourSeat->value,
            );
        }

        try {
            $outcome = match ($kind) {
                AwaitingKind::Pay => $this->payment($board, $bySeat, $actionId, $offer),
                AwaitingKind::Reaction => $this->reactionAction($board, $bySeat, $actionId, $offer),
                AwaitingKind::Showdown => $this->showdownAction($board, $bySeat, $actionId, $offer),
                default => $this->mainPhaseAction($board, $bySeat, $actionId, $offer),
            };
        } catch (SessionActionRefusedException|TurnRuleViolationException $e) {
            $this->refuse(
                $session,
                $latest,
                $bySeat,
                $actionId,
                $kind,
                $alternatives,
                $e->getMessage(),
                $e->rule,
                $e->refusalCode,
            );
        }

        // **Après l'action, avant le snapshot** (`RiftboundTriggerDetector` `#quand`). Ce qu'un
        // siège vient de faire peut avoir déclenché quelque chose — jouer une carte, au premier
        // chef — et la file d'événements ne survit pas à un snapshot.
        //
        // **Ce qui part n'est PAS une décision**, donc rien de plus n'entre au journal (§50) : la
        // ligne ci-dessous consigne ce que le siège a choisi, et `detail.triggered` raconte ce qui
        // s'en est suivi. Un déclenchement n'a ni `alternatives` ni `controller` — personne n'a
        // choisi — et lui en fabriquer serait exactement ce que `.agent/database.md` refuse aux
        // tâches imposées.
        $triggered = $this->triggers->detect($board);

        $snapshot = $this->writer->write($session, $board);

        $this->decisions->record($session, $snapshot, new RecordedDecision(
            seatIndex: $bySeat,
            controller: SeatController::Human,
            kind: $kind->value,
            rule: $outcome->rule,
            actionId: $outcome->actionId,
            alternatives: $alternatives,
            detail: array_merge(
                ['phase' => $outcome->phase->value, 'step' => $outcome->step?->value],
                $outcome->detail,
                $triggered === [] ? [] : ['triggered' => $triggered],
            ),
        ));
        $this->writer->commit($session, $board);

        return $snapshot;
    }

    /**
     * **Ce qu'on attend de ce siège, lu sur l'état de la Chain** — et l'ordre de lecture est celui
     * de `RiftboundTurnEngine::awaitedSeat()` `#ordre`, répété ici parce qu'il doit l'être :
     * l'énumération, l'exécution et la projection répondent à la même question, et trois lectures
     * qui divergeraient produiraient une action offerte que le serveur refuse.
     *
     * | La Chain | Attente | Règle |
     * |---|---|---|
     * | un item **Pending** | `pay` — un devoir, pas un droit | 337.1 / 444 |
     * | non vide, tout Finalized | `reaction` — la fenêtre est ouverte | 359.3.c / 338.1 |
     * | vide | `discretionary` — la Main Phase | 410.1 |
     */
    private function awaitedKind(Boardgame $board): AwaitingKind
    {
        return match (true) {
            $board->chain()->oldestPending() !== null => AwaitingKind::Pay,
            !$board->chainIsEmpty() => AwaitingKind::Reaction,
            // 308.1.a / 347 — un Showdown ouvert. Après la Chain, comme dans la projection et pour
            // la même raison : un Showdown Closed (310.4) est d'abord une fenêtre de Reactions.
            $board->showdown() !== null => AwaitingKind::Showdown,
            default => AwaitingKind::Discretionary,
        };
    }

    /**
     * **338.1** — les deux gestes de la fenêtre de Reactions, depuis la task-12.
     *
     * <a id="fenetre"></a>
     * ## Le même Process of Play, et c'est la seule façon correcte de l'écrire
     *
     * 338.1.a.4 : « *The Card or Activated Ability will be added to the chain as a Pending Item,
     * **following the steps of playing a card*** ». Jouer une Reaction n'est donc pas un chemin
     * voisin de la 353 mais **le** chemin, appelé depuis un autre état — d'où `$this->playCard->
     * play()` ici comme en Main Phase, avec l'offre filtrée par la 813.1.c.1
     * (`RiftboundSeatOffer` `#filtre`).
     *
     * **Deux contrôles et pas un, comme en Main Phase, et ils ne disent pas la même chose.**
     * `assertExecutable()` répond « ce moteur sait-il tout exécuter » (340.1) avant l'appartenance,
     * pour la raison que `mainPhaseAction()` donne déjà : un `action_not_offered` sur une carte
     * parfaitement payable laisserait croire au joueur que c'est son Rune Pool qui manque.
     * `assertLegalReaction()` répond ensuite « était-elle offerte ici », et c'est là que
     * `[Reaction]` tranche — avec `PlayCard::assertTiming()` derrière, qui refuse en
     * `not_a_reaction` (338.1.a.2) quiconque contournerait la liste.
     *
     * @param array{base: array<string, mixed>, plays: list<RiftboundPlayableCard>} $offer
     *
     * @throws TurnRuleViolationException|SessionActionRefusedException
     */
    private function reactionAction(
        Boardgame $board,
        int $seat,
        string $actionId,
        array $offer,
    ): TurnTaskOutcome {
        if ($actionId === ChainProcess::PASS_PRIORITY) {
            return $this->playCard->passPriority($board, $seat);
        }

        $play = RiftboundTurnActions::parsePlay($actionId);
        if ($play !== null) {
            $this->playCard->assertExecutable($board, $seat, $play);
        }

        $this->seatOffer->assertLegalReaction($actionId, $offer);

        /** @var array{runes: list<array<string, mixed>>, floating: list<array<string, mixed>>, adds: list<array<string, mixed>>} $base */
        $base = $offer['base'];

        // `assertLegalReaction()` n'a laissé passer que `pass` (traité plus haut) et un `play:`, donc
        // `$play` ne peut plus être nul. Une `LogicException` plutôt qu'un refus : ce serait
        // l'énumération et l'exécution qui auraient cessé d'être d'accord, pas un joueur en tort.
        return $this->playCard->play(
            $board,
            $seat,
            $play ?? throw new \LogicException('Rule 338.1: the reaction window offered an action nothing plays.'),
            $base,
        );
    }

    /**
     * Ce qui était ouvert au moment de la décision — le champ `alternatives` du journal.
     *
     * @param array{base: array<string, mixed>, plays: list<RiftboundPlayableCard>} $offer
     *
     * @return list<array<string, mixed>>
     */
    private function alternatives(Boardgame $board, int $seat, array $offer, AwaitingKind $kind): array
    {
        /** @var array{runes: list<array<string, mixed>>, floating: list<array<string, mixed>>, adds: list<array<string, mixed>>} $base */
        $base = $offer['base'];

        return match ($kind) {
            AwaitingKind::Pay => $this->paymentActions->forOptions($this->playCard->pendingOptions($board, $seat, $base)),
            AwaitingKind::Reaction => $this->seatOffer->reactionActions($offer),
            AwaitingKind::Showdown => $this->seatOffer->showdownActions($offer),
            default => $this->seatOffer->legalActions($offer),
        };
    }

    /**
     * **347 / 308.1.a — les deux gestes d'un Showdown** : jouer une carte à permission Action, ou
     * passer le Focus.
     *
     * Même forme que `reactionAction()`, et le parallèle est celui des règles : 347.1.a dit « *the
     * card or activated ability will start a Chain as normal* » exactement comme la 338.1.a.4 le
     * dit pour la fenêtre de Reactions. Un seul Process of Play, trois portes d'entrée.
     *
     * @param array{base: array<string, mixed>, plays: list<RiftboundPlayableCard>} $offer
     *
     * @throws TurnRuleViolationException|SessionActionRefusedException
     */
    private function showdownAction(
        Boardgame $board,
        int $seat,
        string $actionId,
        array $offer,
    ): TurnTaskOutcome {
        $phase = $board->currentPhase();
        $step = $board->currentStep();

        if ($actionId === RiftboundTurnActions::PASS_FOCUS) {
            $this->combat->passFocus($board, $seat);

            return new TurnTaskOutcome(
                actionId: RiftboundTurnActions::PASS_FOCUS,
                rule: '347.2',
                seatIndex: $seat,
                phase: $phase,
                step: $step,
            );
        }

        $play = RiftboundTurnActions::parsePlay($actionId);
        if ($play !== null) {
            $this->playCard->assertExecutable($board, $seat, $play);
        }

        $this->seatOffer->assertLegalInShowdown($actionId, $offer);

        /** @var array{runes: list<array<string, mixed>>, floating: list<array<string, mixed>>, adds: list<array<string, mixed>>} $base */
        $base = $offer['base'];

        // 347.1.b — « *When that Chain closes, Focus passes to the next Player* », donc la séquence
        // de passes de la 347.2.a recommence. Posé AVANT de jouer, parce que jouer peut résoudre
        // dans le même geste (337.2) et refermer la fenêtre.
        $board->showdown()?->somethingWasPlayed();

        return $this->playCard->play(
            $board,
            $seat,
            $play ?? throw new \LogicException('Rule 347.1: the showdown offered an action nothing plays.'),
            $base,
        );
    }

    /**
     * L'action discrétionnaire elle-même : la 305, l'une des deux capacités de la 164.2, ou la 353.
     *
     * **L'ordre de lecture des identifiants n'est pas indifférent** : `play:` est testé avant
     * `add:` parce que ce sont deux règles distinctes et que le préfixe le dit — jouer une carte de
     * la main (353) n'est pas activer la capacité d'une carte du plateau (429.2). Ce qui n'est ni
     * l'un ni l'autre est la 305, la seule action qui n'a pas de carte.
     *
     * @param array{base: array<string, mixed>, plays: list<RiftboundPlayableCard>} $offer
     *
     * @throws TurnRuleViolationException|SessionActionRefusedException
     */
    private function mainPhaseAction(Boardgame $board, int $seat, string $actionId, array $offer): TurnTaskOutcome
    {
        $play = RiftboundTurnActions::parsePlay($actionId);

        // 340.1 — **avant** le contrôle d'appartenance, et c'est tout l'intérêt. Une carte que ce
        // moteur ne sait pas exécuter n'est pas dans la liste, donc `assertLegal()` la refuserait
        // déjà — mais par `ActionNotOffered`, qui ne dit que « elle n'y était pas ». Le joueur qui
        // clique une carte parfaitement payable mérite de savoir que c'est le MOTEUR qui ne suit
        // pas, pas son Rune Pool. Voir `RefusalCode::EffectNotExecutable` `#tout-ou-rien`.
        if ($play !== null) {
            $this->playCard->assertExecutable($board, $seat, $play);
        }

        $this->seatOffer->assertLegal($actionId, $offer);

        /** @var array{runes: list<array<string, mixed>>, floating: list<array<string, mixed>>, adds: list<array<string, mixed>>} $base */
        $base = $offer['base'];

        if ($play !== null) {
            return $this->playCard->play($board, $seat, $play, $base);
        }

        // 144 — lu avant `add:`, comme `play:` : trois préfixes, trois règles, et l'ordre de lecture
        // dit lesquelles. Un Move déplace un objet DÉJÀ sur le plateau sans toucher la Chain
        // (446.3.c), là où la 429.2 active une capacité et la 353 fait entrer une carte.
        $move = RiftboundTurnActions::parseMove($actionId);
        if ($move !== null) {
            return $this->moveAction->perform($board, $seat, $move['instanceId'], $move['destination']);
        }

        $add = RiftboundTurnActions::parse($actionId);

        return $add === null
            ? $this->engine->pass($board, $seat)
            : $this->addAbility->perform($board, $seat, $add['verb'], $add['instanceId'], $base);
    }

    /**
     * Rule 444 — le siège dit comment il paie la carte qu'il est en train de jouer.
     *
     * @param array{base: array<string, mixed>, plays: list<RiftboundPlayableCard>} $offer
     *
     * @throws TurnRuleViolationException|SessionActionRefusedException
     */
    private function payment(Boardgame $board, int $seat, string $actionId, array $offer): TurnTaskOutcome
    {
        /** @var array{runes: list<array<string, mixed>>, floating: list<array<string, mixed>>, adds: list<array<string, mixed>>} $base */
        $base = $offer['base'];

        $option = $this->paymentActions->optionFor(
            $actionId,
            $this->playCard->pendingOptions($board, $seat, $base),
        );

        return $this->playCard->pay($board, $seat, $option, $base);
    }

    /**
     * Consigne la tentative, l'écrit vraiment, puis refuse.
     *
     * **Le `flush()` est la moitié de la méthode.** L'exception qui part d'ici traverse le
     * contrôleur jusqu'à un `422`, et rien ne persistera derrière elle : une ligne laissée dans
     * l'unité de travail serait perdue au premier `clear()`. Elle part donc en base tout de suite,
     * ce qui est sans risque — aucun snapshot n'a été écrit, il n'y a pas d'état à moitié appliqué
     * qu'un `flush()` pourrait figer.
     *
     * **`$code` traverse sans être traduit.** Un refus qui remonte du moteur garde le sien : le
     * réécrire en fonction de l'endroit où il a été rattrapé ferait dire à l'API autre chose qu'à
     * la règle. Les refus que cette classe lève elle-même nomment le leur au
     * point de refus, jamais dans ce puits — voir `RefusalCode`.
     *
     * @param list<array<string,mixed>> $alternatives
     * @param string                    $code          une valeur de `RefusalCode`, opaque au Core
     *
     * @throws SessionActionRefusedException
     */
    private function refuse(
        GameSession $session,
        GameSnapshot $latest,
        int $bySeat,
        string $actionId,
        AwaitingKind $kind,
        array $alternatives,
        string $message,
        string $rule,
        string $code,
    ): never {
        $this->decisions->refuse($session, $latest->getSequence(), new RecordedDecision(
            seatIndex: $bySeat,
            controller: SeatController::Human,
            kind: $kind->value,
            rule: $rule,
            actionId: $actionId,
            alternatives: $alternatives,
        ), $message, $code);

        $this->entityManager->flush();

        throw new SessionActionRefusedException($message, $rule, $code);
    }
}
