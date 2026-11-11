<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Core\Session\Entity\GameSession;
use App\Core\Session\Entity\GameSnapshot;
use App\Core\Session\Entity\SeatController;
use App\Core\Session\Entity\SessionStatus;
use App\Core\Session\Exception\SessionActionRefusedException;
use App\Core\Session\RecordedDecision;
use App\Core\Session\Service\DecisionJournal;
use App\Plugin\Riftbound\Exception\TurnRuleViolationException;
use App\Plugin\Riftbound\Game\Action\PerformMulligan;
use App\Plugin\Riftbound\Game\AwaitingKind;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\Clock\ModeClock;
use App\Plugin\Riftbound\Game\OvertimeRule;
use App\Plugin\Riftbound\Game\RefusalCode;
use App\Plugin\Riftbound\Game\Replacement\ReplacementChoiceRequired;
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
 * le montage n'est pas fini ; la 411.1 ensuite — la 305, les deux capacités de la 164.2, et
 * désormais la 353, jouer une carte ; et la **445** quand une carte en cours de jeu peut être payée
 * de plusieurs façons — à laquelle on répond depuis la sous-tranche 5.1.2 en **tapant ses runes**
 * (445.2.c) autant qu'en nommant un rang. Rien d'autre : quand le moteur a une tâche imposée à faire (channeler,
 * piocher), il n'attend personne, et une action postée là est refusée plutôt qu'acceptée sans effet.
 * `RiftboundAdvanceSession` est ce qui fait avancer ces pas-là.
 *
 * <a id="delegue"></a>
 * **Ce qu'elle ne fait pas elle-même : les règles.** Chaque famille d'action vit dans un service qui
 * résout ce que le corpus dit et appelle le moteur pur — `RiftboundDiscretionaryAction` pour la
 * Main Phase entière (305, 164.2, 353, 144), `RiftboundPlayCardAction` pour les deux fenêtres,
 * `PerformMulligan` pour la 117. Ce qui reste ici est le chemin de session : lire l'état, refuser au
 * bon siège, consigner, écrire un snapshot.
 *
 * <a id="douze"></a>
 * **Douze dépendances, au-delà des dix de `.agent/conventions.md`, et c'est écrit plutôt que
 * découpé.** Le seuil est un garde-fou de lisibilité et il signale d'ordinaire une classe qui
 * *accumule de la logique* ; celle-ci n'en accumule aucune — chaque dépendance est un exécuteur de
 * règle qu'elle **appelle sans rien décider**, et le compte suit mécaniquement le nombre de familles
 * d'actions que le moteur sait jouer.
 *
 * **Ce chiffre a été faux pendant une tranche, et le corriger a coûté un découpage utile.** La
 * task-06 y avait ajouté `moveAction` et `combat` sans reprendre le paragraphe : la classe était à
 * **treize** sous un docblock qui disait douze. La task-07 en a retiré deux — `addAbility` et
 * `moveAction` sont partis avec `RiftboundDiscretionaryAction`, et le dispatcher que ce paragraphe
 * refusait comme « une indirection sans responsabilité » en a gagné une vraie entre-temps : un
 * siège **CPU** joue les mêmes identifiants depuis la task-07, et la seule alternative était de les
 * recopier. Le refus valait tant qu'il n'y avait qu'un appelant ; il ne vaut plus.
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
        private RiftboundStateWriter $writer,
        private RiftboundMulliganActions $mulliganActions,
        private RiftboundSeatOffer $seatOffer,
        private PerformMulligan $mulligan,
        private RiftboundTurnEngine $engine,
        private DecisionJournal $decisions,
        private EntityManagerInterface $entityManager,
        private RiftboundDiscretionaryAction $discretionaryAction,
        private RiftboundPlayCardAction $playCard,
        private RiftboundPaymentAction $paymentAction,
        private RiftboundTriggerDetector $triggers,
        // DOUZIÈME dépendance, et `.agent/conventions.md` en veut dix : le dépassement est reconduit
        // plutôt qu'aggravé en silence. C'est l'ÉNUMÉRATEUR des ordres de la 383.3.d, et le chemin humain doit vérifier
        // contre la MÊME liste que celle qu'un siège CPU consulte (`#jamais-deux-listes`). Deux
        // énumérations d'une permutation finiraient par ne plus offrir les mêmes rangs.
        private RiftboundOrderTriggersActions $orderActions,
        // TREIZIÈME, et le dépassement est reconduit pour la raison qui l'a déjà justifié douze
        // fois : c'est l'EXÉCUTEUR de la 338.1, et un siège CPU le traverse désormais aussi
        // ({@see RiftboundReactionAction} `#un-seul-site`). Le recopier là-bas aurait donné deux
        // façons de jouer une Reaction, ce que la stratégie du projet refuse — analyse, simulation
        // et parties réelles ne se comparent que si elles traversent le même service.
        private RiftboundReactionAction $reactionAction,
        // QUATORZIÈME, et le dépassement est reconduit pour la raison qui l'a déjà justifié treize
        // fois : c'est l'EXÉCUTEUR de la 347, et un siège CPU le traverse désormais aussi
        // ({@see RiftboundShowdownAction} `#un-seul-site`). Le recopier là-bas aurait donné deux
        // façons de jouer dans un Showdown, ce que la stratégie du projet refuse.
        private RiftboundShowdownAction $showdownAction,
        // task-160 — la question d'un Replacement OPTIONNEL (371.2.a) : l'énumérateur de ses réponses
        // et leur exécuteur, lus par le routeur ET par le chemin CPU (`#jamais-deux-listes`).
        private RiftboundReplacementChoice $replacementChoice,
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

        $overtime = RiftboundTimeDeclaration::ruleOf($actionId);
        if ($overtime !== null) {
            return $this->declareTime($session, $board, $overtime);
        }

        $mulliganSeat = $board->seatsAwaitingMulligan()[0] ?? null;
        if ($mulliganSeat !== null) {
            return $this->mulligan($session, $latest, $board, $mulliganSeat, $actionId, $bySeat);
        }

        return $this->performOrAsk($session, $latest, $actionId, $bySeat, false);
    }

    /**
     * <a id="le-temps-declare"></a>
     * **Le temps atteint, DÉCLARÉ à la partie** (⚖️ E3-4, task 3.3 — {@see RiftboundTimeDeclaration}) : une action de
     * SESSION et non une décision de siège — n'importe quel siège qui tient la partie la poste, à tout moment d'une
     * partie `in_progress`, et une seule fois. Elle écrit `ModeClock::timeReachedAt(tour courant, Turn Player)` et un
     * snapshot, et rien d'autre : le compte des tours et la fin sont au moteur (`Boardgame::endTurnOnTheClock()`).
     * **Elle n'entre pas au journal**, ni acceptée ni refusée : personne n'a choisi parmi une offre du jeu (le genre
     * d'attente qu'une ligne porterait serait faux), et le fait déclaré est dans l'état.
     *
     * @throws SessionActionRefusedException
     */
    private function declareTime(GameSession $session, Boardgame $board, OvertimeRule $rule): GameSnapshot
    {
        $refusal = match (true) {
            $session->getStatus() !== SessionStatus::InProgress => sprintf(
                'Time is declared on a game in progress, not on a game in "%s".',
                $session->getStatus()->value,
            ),
            !$board->clock()->isInert() => sprintf(
                'Time was already declared reached, on turn %d.',
                (int) $board->clock()->timeReachedTurn(),
            ),
            default => null,
        };
        if ($refusal !== null) {
            throw new SessionActionRefusedException($refusal, $rule->rules()[0], RefusalCode::ActionNotOffered->value);
        }

        $board->declareTime(ModeClock::timeReachedAt($board->turnNumber(), $board->turnPlayerIndex(), $rule));
        $snapshot = $this->writer->write($session, $board);
        $this->writer->commit($session, $board);

        return $snapshot;
    }

    /**
     * <a id="rejouer-un-geste"></a>
     * **371.2.a (task-160) — le geste qu'une question de Replacement a interrompu, REJOUÉ** par ce
     * même chemin (`ReplacementChoices` `#rejouer-le-pas`), ou `null` quand aucun n'attend.
     *
     * @throws SessionActionRefusedException
     */
    public function replay(GameSession $session): ?GameSnapshot
    {
        $latest = $this->writer->latest($session);
        $replay = $latest === null
            ? null
            : Boardgame::fromArray($latest->getState())->replacementChoices()->takeReplay();

        return $latest === null || $replay === null
            ? null
            : $this->performOrAsk($session, $latest, $replay['actionId'], $replay['seatIndex'], true);
    }

    /**
     * <a id="un-geste-interrompu"></a>
     * **371.2.a — le geste rencontre un Replacement OPTIONNEL sans décision** : il est abandonné, et
     * l'état d'avant lui est réécrit avec la question — qui PORTE le geste, pour qu'il soit rejoué une
     * fois la décision prise. Quand rien ne pourrait payer, « décliné » est retenu et le geste rejoué
     * aussitôt ({@see RiftboundReplacementChoice} `#une-offre-doit-etre-vraie`).
     *
     * @throws SessionActionRefusedException
     */
    private function performOrAsk(
        GameSession $session,
        GameSnapshot $latest,
        string $actionId,
        int $bySeat,
        bool $replaying,
    ): GameSnapshot {
        $declined = [];

        while (true) {
            $board = $this->fresh($latest, $replaying, $declined);

            try {
                return $this->discretionary($session, $latest, $board, $actionId, $bySeat);
            } catch (ReplacementChoiceRequired $required) {
                if (array_key_exists($required->instanceId, $declined)) {
                    throw new \LogicException(
                        'Rule 371.2.a: a replayed gesture met a replacement it had decided.',
                        0,
                        $required,
                    );
                }

                $board = $this->fresh($latest, $replaying, $declined);

                if ($this->replacementChoice->pose($board, $required, $actionId, $bySeat)) {
                    $snapshot = $this->writer->write($session, $board);
                    $this->writer->commit($session, $board);

                    return $snapshot;
                }

                // 372 (task-175) — la décision retenue sans question : `false`, ou la clef du seul
                // Replacement obligatoire (`RiftboundReplacementChoice::decisionWithoutQuestion()`).
                $declined[$required->instanceId] = $board->replacementChoices()->consume($required->instanceId) ?? false;
            }
        }
    }

    /**
     * L'état d'avant le geste — sans le `replay` qu'on est en train de rejouer, avec les morts déjà
     * déclinées sans question.
     *
     * @param array<string, bool|string|array{applies: true|string, kills: string}> $declined
     */
    private function fresh(GameSnapshot $latest, bool $replaying, array $declined): Boardgame
    {
        $board = Boardgame::fromArray($latest->getState());

        if ($replaying) {
            $board->replacementChoices()->takeReplay();
        }

        foreach ($declined as $instanceId => $decision) {
            $board->replacementChoices()->decide($instanceId, $decision);
        }

        return $board;
    }

    /**
     * Rule 117 — le Mulligan d'un siège, décidé par la personne qui l'occupe.
     *
     * **Le refus inter-sièges est ici et nulle part ailleurs.** La projection vidait sa liste
     * d'actions pour qui n'est pas attendu, mais ce n'était qu'un affichage — et elle n'en sert
     * même plus depuis la sous-tranche 5.5 de la task-19 (`RiftboundSessionProjection`
     * `#plus-de-legalactions`), le client composant l'identifiant qu'il envoie. Sans ce contrôle,
     * un joueur répondrait à la place de son adversaire.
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
     * Rules 411.1 et 445 — ce qu'un siège décide de son propre chef, ou parce qu'il doit finir de
     * jouer une carte.
     *
     * **Deux attentes, un seul chemin**, et ce qui les sépare est une question au plateau : un
     * **Pending Chain Item** veut dire qu'une carte est en cours de jeu et que son contrôleur doit
     * la payer (337.1, 445) ; sinon la Main Phase est ouverte et la 411.1 s'applique. La ligne est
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
                // 423.1.a — « *the player who is performing the action* » : une cinquième règle
                // derrière le même code, exactement ce que `RefusalCode` `#codes` décrit.
                AwaitingKind::Choice => [
                    sprintf('Rule 423.1.a: seat %d is resolving this effect, not seat %d.', $awaited, $bySeat),
                    '423.1.a',
                ],
                // 383.3.d — « *the player that controls the Abilities* » : une sixième règle
                // derrière le même code, exactement ce que `RefusalCode` `#codes` décrit.
                AwaitingKind::OrderTriggers => [
                    sprintf('Rule 383.3.d: seat %d controls these triggers, not seat %d.', $awaited, $bySeat),
                    '383.3.d',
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
                // 423.1.a — le siège dit *quelle carte* il défausse, et la résolution reprendra au
                // pas suivant (`RiftboundPlayCardAction` `#detail-de-defausse`).
                // 355.3 / 423.1.a — DEUX questions sous un même genre depuis la task-58, et
                // l'identifiant les sépare : `mode:` répond d'un rang de branche (355.3),
                // `choice:` d'une carte de la main (423.1.a). Le genre est le même parce que la
                // question l'est — « le contrôleur désigne » —, et le préfixe parce que ce qu'on
                // désigne ne l'est pas (`RiftboundModeActions` `#mode-et-pas-choice`).
                // 451.1 — TROIS préfixes sous un même genre depuis la task-73, et la règle est
                // toujours celle-ci : le genre suit la QUESTION (« le contrôleur désigne »), le
                // préfixe suit ce qu'on désigne — un rang de branche (`mode:`), une case du Board
                // (`location:`), une carte (`choice:` et `predict:`).
                // 383.3.a.3 — QUATRE préfixes sous un même genre depuis la task-81, et la règle
                // ne bouge pas : le genre suit la QUESTION, le préfixe suit ce qu'on désigne — et
                // ici on ne désigne **rien**, on répond oui ou non à un coût (`rescost:`).
                AwaitingKind::Choice => match (true) {
                    // 371.2.a (task-160) — la question d'un Replacement optionnel, et les taps de la
                    // 445.2.c qu'elle laisse faire pour payer (`RiftboundReplacementChoice` `#deux-verbes`).
                    $board->replacementChoices()->question() !== null
                        => $this->replacementAnswer($board, $bySeat, $actionId),
                    str_starts_with($actionId, 'mode:') => $this->modeChoice($board, $bySeat, $actionId, $offer),
                    str_starts_with($actionId, RiftboundLocationChoice::LOCATION . ':')
                        => $this->locationChoice($board, $bySeat, $actionId, $offer),
                    str_starts_with($actionId, RiftboundResolutionCost::RESOLUTION_COST . ':')
                        => $this->playCard->decideResolutionCost($board, $bySeat, $actionId),
                    // 355.14.e (task-145) — CINQ préfixes : une part d'une répartition (`split:`).
                    str_starts_with($actionId, RiftboundSplitChoice::SPLIT . ':')
                        => $this->playCard->chooseSplit($board, $bySeat, $actionId),
                    // 762 / 763 (task-204) — SIX préfixes : une valeur nommée (`name:`).
                    str_starts_with($actionId, RiftboundNamingChoice::NAME . ':')
                        => $this->playCard->chooseName($board, $bySeat, $actionId),
                    // 832.1.c (task-224) — SEPT préfixes : un objet montré, ou le refus de montrer (`show_off:`).
                    str_starts_with($actionId, RiftboundShowOffChoice::SHOW_OFF . ':')
                        => $this->showOffChoice($board, $bySeat, $actionId, $offer),
                    default => $this->playCard->chooseDiscard($board, $bySeat, $actionId),
                },
                // 383.3.d — le siège dit dans quel ORDRE ses capacités gagnent la Chain, et le
                // placement reprend là où il s'était arrêté
                // (`RiftboundTriggerDetector` `#l-ecart-est-ferme`).
                AwaitingKind::OrderTriggers => $this->orderTriggers($board, $actionId),
                // 355.8 — le siège dit *quoi* il vise, et le Process of Play reprend là où il en
                // était (`RiftboundPlayCardAction` `#apres-la-cible`).
                AwaitingKind::Target => $this->targetChoice($board, $bySeat, $actionId, $offer),
                AwaitingKind::Pay => $this->payment($board, $bySeat, $actionId, $offer),
                AwaitingKind::Reaction => $this->reactionAction($board, $bySeat, $actionId, $offer),
                AwaitingKind::Showdown => $this->showdownAction($board, $bySeat, $actionId, $offer),
                // 411.1 — la Main Phase entière, dans le service que le chemin CPU appelle aussi
                // (`RiftboundDiscretionaryAction` `#un-seul-site`).
                default => $this->discretionaryAction->perform($board, $bySeat, $actionId, $offer),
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
     * | une **résolution suspendue** | `choice` — le contrôleur désigne une carte de sa main | 420.3 / 423.1.a |
     * | un item **Pending** | `pay` — un devoir, pas un droit | 337.1 / 445 |
     * | non vide, tout Finalized | `reaction` — la fenêtre est ouverte | 359.3.c / 338.1 |
     * | vide | `discretionary` — la Main Phase | 411.1 |
     */
    private function awaitedKind(Boardgame $board): AwaitingKind
    {
        return match (true) {
            // 371.2.a (task-160) — plus profonde que tout ce que le pas rejoué pourrait ouvrir
            // (`RiftboundTurnEngine::awaitedSeat()`).
            $board->replacementChoices()->question() !== null => AwaitingKind::Choice,
            // 423.1.a — AVANT tout le reste : une résolution suspendue est plus profonde qu'un item
            // Pending, la 340.1 ne laissant rien d'autre se produire à l'intérieur d'une résolution
            // (`RiftboundTurnEngine` `#suspendue`).
            $this->playCard->pendingChoices($board) !== [] => AwaitingKind::Choice,
            // 451.1 — la MÊME profondeur : c'est une résolution suspendue, et les deux arrêts
            // s'excluent par construction (`SuspensionStage` `#jamais-les-deux`), donc l'ordre
            // entre ces deux lignes ne décide de rien.
            $this->playCard->pendingLocations($board) !== [] => AwaitingKind::Choice,
            // 383.3.a.3 — la MÊME profondeur encore : une résolution arrêtée sur un coût. La
            // lecture est celle de la projection, sans quoi l'écran et le routeur ne diraient pas
            // la même chose du même plateau.
            $this->playCard->pendingResolutionCosts($board) !== [] => AwaitingKind::Choice,
            // 355.14.e (task-145) — la MÊME profondeur : une résolution arrêtée sur une répartition.
            $this->playCard->pendingSplits($board) !== [] => AwaitingKind::Choice,
            // 762 / 763 (task-204) — la MÊME profondeur : une résolution arrêtée sur un nommage.
            $this->playCard->pendingNamings($board) !== [] => AwaitingKind::Choice,
            // 832.1.c.2 (task-224) — l'arrêt de `[Show Off]`, la lecture de la projection.
            $this->playCard->pendingShowOffs($board) !== [] => AwaitingKind::Choice,
            // 383.3.d — après la suspension et AVANT la Chain : ces capacités n'y sont pas encore
            // (`RiftboundTurnEngine` `#ordre-des-declenchements`).
            $board->pendingTriggers()->awaitedSeat() !== null => AwaitingKind::OrderTriggers,
            // 355.3 avant 355.5 : les deux alinéas de l'étape 2, dans l'ordre du règlement. Le même
            // que la projection et qu'`awaitedSeat()`, sans quoi l'écran et le routeur ne diraient
            // pas la même chose du même plateau (`RiftboundModeChoice` `#avant-la-cible`).
            $this->playCard->pendingModes($board) !== [] => AwaitingKind::Choice,
            // 355.8 — l'étape 2 du Process of Play, donc AVANT la 445 qui est l'étape 4
            // (`RiftboundTargetChoice` `#ou-dans-l-ordre`).
            $this->playCard->pendingTargets($board) !== [] => AwaitingKind::Target,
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
     * ## Le corps a déménagé dans `RiftboundReactionAction` (task-74), et il le fallait
     *
     * Il était ici tant qu'**un seul** chemin exécutait ces identifiants : celui d'un humain. Un
     * siège CPU en joue désormais aussi, et sa politique choisit dans la **même** liste
     * ({@see \App\Plugin\Riftbound\Game\Decision\Reaction\ReactionView} `#masquage`) — donc les deux
     * portes traversent le même exécuteur, sous la doctrine que {@see RiftboundDiscretionaryAction}
     * `#un-seul-site` a écrite pour la 411.1 à la task-07. Rien n'a changé de comportement ; le
     * raisonnement complet (le Process of Play de la 338.1.a.4, les deux contrôles et ce qu'ils
     * disent) vit avec le code, dans {@see RiftboundReactionAction} `#fenetre` et `#deux-controles`.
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
        return $this->reactionAction->perform($board, $seat, $actionId, $offer);
    }

    /**
     * <a id="les-reponses-sans-objet"></a>
     * **Les réponses SANS OBJET que cette attente peut entendre** — `awaiting.detail.answers`
     * (task-172, {@see AnswerVerb} `#le-contrat`).
     *
     * **Le même site que la validation, et c'est tout le contrat** : la liste lue est celle
     * qu'`alternatives()` consigne au journal et contre laquelle chaque exécuteur de ce genre
     * vérifie l'appartenance — le routeur de la 371.2.a, `decideResolutionCost()`, `chooseTarget()`,
     * `chooseDiscard()`, `assertLegalPayment()`. Recalculer à côté ferait servir un verbe que
     * `POST /action` refuserait. Seuls trois genres portent une telle réponse (`choice`, `target`,
     * `pay`) ; les autres rendent `[]` sans rien énumérer.
     *
     * @param array{base: array<string, mixed>, plays: list<RiftboundPlayableCard>} $offer l'offre du
     *        siège ATTENDU, que la projection tient déjà
     *
     * @return array{}|array{answers: non-empty-list<string>, amount?: array{min: int, max: int}}
     */
    public function answers(Boardgame $board, int $seat, array $offer, AwaitingKind $kind): array
    {
        if (!in_array($kind, [AwaitingKind::Choice, AwaitingKind::Target, AwaitingKind::Pay], true)) {
            return [];
        }

        return AnswerVerb::project($this->alternatives($board, $seat, $offer, $kind));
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
            // 423.1.a — les cartes qu'il n'a PAS jetées, ce qui est ce qui rend la mesure lisible :
            // « il en avait cinq en main et a pris la première » se lit, là où une liste à un
            // élément confondrait un choix avec une réponse imposée.
            // 355.3 / 423.1.a — DEUX questions sous un même genre : les modes déclinés quand un
            // mode est ouvert, les cartes non jetées sinon. La lecture suit celle de la projection,
            // sans quoi le journal consignerait comme « déclinée » une carte que personne n'a
            // offerte.
            // 451.1 — et les cases qu'il n'a PAS prises, troisième lecture du même genre. Elle
            // suit celle de la projection, sans quoi le journal consignerait comme « déclinée »
            // une case que personne n'a offerte.
            // 383.3.a.3 — et le geste qu'il n'a PAS pris, quatrième lecture du même genre : « il
            // pouvait payer et a renoncé » se distingue de « rien ne pouvait payer », parce que
            // l'offre ne porte `rescost:accept:` que si les trois colonnes sont payables.
            // 371.2.a en TÊTE, l'ordre du routeur ci-dessus (task-172) : cette liste est aussi celle
            // dont l'écran tire ses réponses sans objet (`#les-reponses-sans-objet`), donc elle doit
            // être celle que `replacementAnswer()` valide.
            AwaitingKind::Choice => match (true) {
                $board->replacementChoices()->question() !== null
                    => $this->replacementChoice->outstanding($board)['actions'] ?? [],
                $this->playCard->pendingModes($board) !== [] => $this->playCard->pendingModes($board),
                $this->playCard->pendingLocations($board) !== [] => $this->playCard->pendingLocations($board),
                $this->playCard->pendingResolutionCosts($board) !== []
                    => $this->playCard->pendingResolutionCosts($board),
                $this->playCard->pendingSplits($board) !== [] => $this->playCard->pendingSplits($board),
                $this->playCard->pendingNamings($board) !== [] => $this->playCard->pendingNamings($board),
                $this->playCard->pendingShowOffs($board) !== [] => $this->playCard->pendingShowOffs($board),
                default => $this->playCard->pendingChoices($board),
            },
            // 383.3.d — les ordres qu'il n'a PAS pris, ce qui est ce qui rend l'aveu mesurable :
            // « il en avait deux et a gardé celui de l'offre » se lit, là où une liste à un élément
            // confondrait un choix avec une réponse imposée.
            AwaitingKind::OrderTriggers => $this->orderActions->forBatch($board->pendingTriggers()),
            AwaitingKind::Target => $this->playCard->pendingTargets($board),
            // 445.2.c — les taps du contrôleur de l'item, par le seul énumérateur qui les
            // connaisse. Les rangs `pay:{n}` sont partis en sous-tranche 5.1.3.
            AwaitingKind::Pay => $this->seatOffer->paymentActions($offer),
            AwaitingKind::Reaction => $this->seatOffer->reactionActions($offer),
            AwaitingKind::Showdown => $this->seatOffer->showdownActions($offer),
            default => $this->seatOffer->legalActions($offer),
        };
    }

    /**
     * **347 / 308.1.a — les deux gestes d'un Showdown** : jouer une carte à permission Action, ou
     * passer le Focus.
     *
     * <a id="le-corps-a-demenage"></a>
     * ## Le corps a déménagé dans `RiftboundShowdownAction` (task-115), et il le fallait
     *
     * Il était ici tant qu'**un seul** chemin exécutait ces identifiants : celui d'un humain. Un
     * siège CPU en joue désormais aussi, et sa politique choisit dans la **même** liste
     * ({@see \App\Plugin\Riftbound\Game\Decision\Showdown\ShowdownView} `#masquage`) — donc les
     * deux portes traversent le même exécuteur, sous la doctrine que
     * {@see RiftboundReactionAction} `#un-seul-site` a écrite pour la 338.1 à la task-74. Rien n'a
     * changé de comportement ; le raisonnement complet (le Process of Play de la 347.1.a, les deux
     * contrôles et ce qu'ils disent, l'écart de la 347.1.b) vit avec le code, dans
     * {@see RiftboundShowdownAction} `#fenetre`, `#deux-controles` et
     * `#la-347-1-b-nest-posee-que-sur-un-play`.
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
        return $this->showdownAction->perform($board, $seat, $actionId, $offer);
    }

    /**
     * **832.1.c (task-224)** — le siège montre un objet ou décline, et l'étape 2 reprend jusqu'au pool s'il couvre :
     * la base de runes est lue comme pour un mode.
     *
     * @param array{base: array<string, mixed>, plays: list<RiftboundPlayableCard>} $offer
     *
     * @throws TurnRuleViolationException|SessionActionRefusedException
     */
    private function showOffChoice(Boardgame $board, int $seat, string $actionId, array $offer): TurnTaskOutcome
    {
        /** @var array{runes: list<array<string, mixed>>, floating: list<array<string, mixed>>, adds: list<array<string, mixed>>} $base */
        $base = $offer['base'];

        return $this->playCard->chooseShowOff($board, $seat, $actionId, $base);
    }

    /**
     * **355.3 — le siège dit QUEL mode il prend**, et le Process of Play reprend là où il en était.
     *
     * Le jumeau de `targetChoice()` ci-dessous, à la question près : les deux répondent à un choix
     * de l'étape 2 et laissent l'item dans le même état, donc les deux traversent la même
     * continuation (`RiftboundPlayCardAction` `#apres-une-reponse`).
     *
     * @param array<string, mixed> $offer
     */
    private function modeChoice(Boardgame $board, int $seat, string $actionId, array $offer): TurnTaskOutcome
    {
        /** @var array{runes: list<array<string, mixed>>, floating: list<array<string, mixed>>, adds: list<array<string, mixed>>} $base */
        $base = $offer['base'];

        return $this->playCard->chooseMode($board, $seat, $actionId, $base);
    }

    /**
     * **Rule 451.1** — le siège dit **où** l'unité que l'effet déplace se rend.
     *
     * L'`$offer` n'est pas lu, à la différence du mode et du paiement : une destination ne se
     * compose d'aucune rune et l'appartenance à l'offre est vérifiée par l'énumérateur lui-même
     * (`RiftboundLocationChoice::locationFor()`), qui possède la liste. Le paramètre reste dans la
     * signature parce que `applyFor()` dispatche toutes les réponses de la même façon.
     *
     * @param array{base: array<string, mixed>, plays: list<RiftboundPlayableCard>} $offer
     *
     * @throws TurnRuleViolationException|SessionActionRefusedException
     */
    private function locationChoice(Boardgame $board, int $seat, string $actionId, array $offer): TurnTaskOutcome
    {
        unset($offer);

        return $this->playCard->chooseLocation($board, $seat, $actionId);
    }

    /**
     * **Rule 355.8** — le siège dit quelle cible vise l'instruction en cours.
     *
     * La deuxième Decision Request du Process of Play, et la première dans l'ordre des étapes : la
     * 355 est l'étape 2, la 357 l'étape 4. Comme le paiement, ce **n'est pas une fenêtre** —
     * personne d'autre ne peut agir, l'état est Closed (354.1) et l'adversaire n'a pas Priority
     * (312.1.b) — c'est un DEVOIR que la 337.1 impose au contrôleur de l'item.
     *
     * Le refus inter-sièges est déjà pris plus haut par `awaitedSeat()` ; `chooseTarget()` le
     * reprend quand même, pour la raison qui fait doubler tous les contrôles de ce chantier — une
     * liste peut être contournée, une règle non.
     *
     * @param array{base: array<string, mixed>, plays: list<RiftboundPlayableCard>} $offer
     *
     * @throws TurnRuleViolationException|SessionActionRefusedException
     */
    private function targetChoice(Boardgame $board, int $seat, string $actionId, array $offer): TurnTaskOutcome
    {
        /** @var array{runes: list<array<string, mixed>>, floating: list<array<string, mixed>>, adds: list<array<string, mixed>>} $base */
        $base = $offer['base'];

        return $this->playCard->chooseTarget($board, $seat, $actionId, $base);
    }

    /**
     * **383.3.d — le siège dit dans quel ORDRE ses capacités gagnent la Chain**, et elles y vont.
     *
     * L'appartenance est contrôlée sur la liste unique que `RiftboundOrderTriggersActions` énumère
     * — la même que la projection sert en `awaiting.detail` et que le journal consigne en
     * `alternatives`. Ce qui suit est de la règle et vit dans `RiftboundTriggerDetector::resume()`.
     *
     * <a id="pas-un-pas-de-tour"></a>
     * **Le `Phase`/`Step` rendus sont ceux du plateau et non un moment nommé**, comme pour un
     * `choice:` : ordonner des déclenchements n'avance aucune position du tour (315-317) — le tour
     * est gelé tant que quelque chose attend (336), et ce que ce geste produit est un ou plusieurs
     * items de Chain.
     *
     * @throws SessionActionRefusedException
     */
    private function orderTriggers(Boardgame $board, string $actionId): TurnTaskOutcome
    {
        $offers = $this->orderActions->forBatch($board->pendingTriggers());
        $triggered = $this->triggers->resume($board, $this->orderActions->ranksFor($actionId, $offers));

        return new TurnTaskOutcome(
            actionId: $actionId,
            rule: (string) AwaitingKind::OrderTriggers->rule(),
            seatIndex: $board->turnPlayerIndex(),
            phase: $board->currentPhase(),
            step: $board->currentStep(),
            detail: ['triggered' => $triggered],
        );
    }

    /**
     * **371.2.a / 445.2.c — une réponse à la question d'un Replacement optionnel** : `replace:` la
     * tranche, `add:` tape une rune pour pouvoir payer. L'appartenance est vérifiée sur la liste
     * unique que {@see RiftboundReplacementChoice::outstanding()} énumère.
     *
     * @throws TurnRuleViolationException|SessionActionRefusedException
     */
    private function replacementAnswer(Boardgame $board, int $seat, string $actionId): TurnTaskOutcome
    {
        // 372 (task-175) — une candidate de la question d'ORDRE est une désignation (`choice:`), et c'est
        // la question du Replacement qui y répond (`RiftboundReplacementChoice` `#lordre-des-remplacements`).
        if (!str_starts_with($actionId, RiftboundReplacementChoice::PREFIX . ':')
            && !str_starts_with($actionId, RiftboundChoiceActions::CHOICE . ':')
        ) {
            $offered = array_column($this->replacementChoice->outstanding($board)['actions'] ?? [], 'id');

            if (!in_array($actionId, $offered, true)) {
                throw new SessionActionRefusedException(
                    sprintf('"%s" is not a legal answer to this replacement right now.', $actionId),
                    '371.2.a',
                    RefusalCode::ActionNotOffered->value,
                );
            }

            /** @var array{runes: list<array<string, mixed>>, floating: list<array<string, mixed>>, adds: list<array<string, mixed>>} $base */
            $base = $this->seatOffer->of($board, $seat)['base'];

            return $this->paymentAction->perform($board, $seat, $actionId, $base);
        }

        return $this->replacementChoice->answer($board, $seat, $actionId);
    }

    /**
     * Rule 445 — le siège paie la carte qu'il est en train de jouer, **et il a deux façons de le
     * faire** depuis la sous-tranche 5.1.2 : taper une rune (445.2.c) ou nommer un rang.
     *
     * L'appartenance est contrôlée ici, sur la liste unique que `RiftboundSeatOffer`
     * `#deux-reponses` assemble — la même que la projection sert et que le journal consigne.
     * Ce qui suit est de la règle et vit dans `RiftboundPaymentAction`.
     *
     * @param array{base: array<string, mixed>, plays: list<RiftboundPlayableCard>} $offer
     *
     * @throws TurnRuleViolationException|SessionActionRefusedException
     */
    private function payment(Boardgame $board, int $seat, string $actionId, array $offer): TurnTaskOutcome
    {
        /** @var array{runes: list<array<string, mixed>>, floating: list<array<string, mixed>>, adds: list<array<string, mixed>>} $base */
        $base = $offer['base'];

        $this->seatOffer->assertLegalPayment($actionId, $offer);

        return $this->paymentAction->perform($board, $seat, $actionId, $base);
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
