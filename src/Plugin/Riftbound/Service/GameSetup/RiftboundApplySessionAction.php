<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Core\Deck\Entity\Deck;
use App\Core\Session\Entity\GameSession;
use App\Core\Session\Entity\GameSnapshot;
use App\Core\Session\Entity\SeatController;
use App\Core\Session\Exception\SessionActionRefusedException;
use App\Core\Session\RecordedDecision;
use App\Core\Session\Service\GameSessionLifecycle;
use App\Core\Session\Service\SessionDecisionRecorder;
use App\Plugin\Riftbound\Game\Action\MulliganOutcome;
use App\Plugin\Riftbound\Game\Action\PerformMulligan;
use App\Plugin\Riftbound\Game\AwaitingKind;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundDeckCompositionBuilder;
use App\Repository\GameSnapshotRepository;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Rejouer une action légale sur une partie en base — **le chemin siège par siège**, celui qu'un
 * humain emprunte.
 *
 * <a id="iso"></a>
 * **Le même service que le simulateur, aux deux extrémités près.** Une vraie partie fait
 * `snapshot → Boardgame::fromArray() → PerformMulligan → Boardgame → snapshot` ; le simulateur
 * fait `Boardgame → PerformMulligan → Boardgame`, sans lire ni écrire. Le milieu est le **même
 * objet**, pas deux implémentations qui se ressemblent, et c'est la contrainte iso de
 * `document/deck-analyse/limits.md#iso` : sans elle, une mesure et une partie répondraient
 * différemment à la même question et rien ne le dirait.
 *
 * **Une action écrit un snapshot, elle ne modifie pas le précédent.** L'histoire d'une partie est
 * la suite de ses états, donc une décision est un état de plus — c'est ce qui rend `?sequence=N`
 * capable de rendre un état antérieur, et c'est la condition du replay. Réécrire le snapshot
 * courant ferait de la partie un état mutable dont on ne pourrait rien rejouer.
 *
 * **Le franchissement de la 118 est demandé, pas décidé ici.** Ce service constate qu'il n'y a
 * plus de siège en attente et appelle `GameSessionLifecycle::beginPlay()` ; la garde revérifie
 * derrière lui, en relisant le snapshot qui vient d'être écrit. Ce n'est pas une redondance :
 * c'est la différence entre « l'appelant croit que » et « la règle dit que », et c'est le seul
 * intérêt d'avoir déclaré la machine.
 */
final readonly class RiftboundApplySessionAction
{
    /** Rule 485 : un duel a deux sièges. La borne de `advance()`, pas une règle de plus. */
    private const MAX_SEATS = 2;

    public function __construct(
        private GameSnapshotRepository $snapshots,
        private RiftboundMulliganActions $mulliganActions,
        private PerformMulligan $mulligan,
        private GameSessionLifecycle $lifecycle,
        private SessionDecisionRecorder $decisions,
        private RiftboundSeatPolicyResolver $policies,
        private MulliganViewFactory $views,
        private RiftboundDeckCompositionBuilder $compositions,
        private EntityManagerInterface $entityManager,
    ) {
    }

    /**
     * @throws SessionActionRefusedException
     */
    public function apply(GameSession $session, string $actionId, int $bySeat): GameSnapshot
    {
        $latest = $this->snapshots->findLatest($session);
        if ($latest === null) {
            throw new SessionActionRefusedException('This session has no state to act on.', '110');
        }

        $board = Boardgame::fromArray($latest->getState());
        $seat = $board->seatsAwaitingMulligan()[0] ?? null;

        if ($seat !== null && $seat !== $bySeat) {
            // 117 fait décider chaque joueur pour lui-même, et « tenir un siège » n'est pas
            // « tenir celui qu'on attend ». Sans ce refus, un joueur répondrait à la place de son
            // adversaire — ce que rien d'autre n'empêche, `legalActions` ne vidant la liste que
            // dans la projection, jamais dans le moteur.
            throw new SessionActionRefusedException(
                sprintf('Rule 117: seat %d is deciding, not seat %d.', $seat, $bySeat),
                '117',
            );
        }

        if ($seat === null) {
            // La seule attente que ce moteur sache produire est la 117 ; tant que la pile et le
            // combat n'existent pas, une partie commencée n'attend rien de personne. Le dire est
            // plus honnête que d'accepter l'action et de ne rien en faire.
            throw new SessionActionRefusedException(
                'This game is waiting for nothing: rule 117 is done and no turn engine exists yet.',
                '118',
            );
        }

        $handSize = $board->player($seat)->hand->count();
        $decision = $this->mulliganActions->decisionFor($actionId, $handSize);
        $outcome = $this->mulligan->apply($board, $seat, $decision);

        $snapshot = $this->write($session, $board);
        // `decidedBy` reste nul : personne n'a répondu pour ce siège, c'est le sens de la colonne.
        $this->journal($session, $snapshot, $seat, SeatController::Human, $actionId, null, $handSize, $outcome);
        $this->commit($session, $board);

        return $snapshot;
    }

    /**
     * Fait décider les sièges CPU tant que la partie en attend un — et s'arrête net devant un
     * humain.
     *
     * **La boucle est bornée par le nombre de sièges, pas par une condition.** Chaque tour retire
     * un siège de la file de 117 (`PerformMulligan` refuse un second Mulligan), donc elle se
     * termine ; la borne explicite est là pour que le jour où une attente réapparaît sans se
     * consommer, ce soit une erreur bruyante plutôt qu'une requête qui ne rend jamais la main.
     *
     * Chaque décision écrit son propre snapshot. Deux mulligans CPU font donc deux états, pas un
     * état combiné : le replay doit pouvoir montrer chaque décision séparément, et un état qui en
     * porterait deux ne dirait plus laquelle a produit quoi.
     */
    public function advance(GameSession $session): ?GameSnapshot
    {
        $written = null;

        for ($guard = 0; $guard <= self::MAX_SEATS; $guard++) {
            $latest = $this->snapshots->findLatest($session);
            if ($latest === null) {
                return $written;
            }

            $board = Boardgame::fromArray($latest->getState());
            $seat = $board->seatsAwaitingMulligan()[0] ?? null;
            if ($seat === null) {
                $this->commit($session, $board);

                return $written;
            }

            $seatRow = $session->getSeat($seat);
            if ($seatRow === null || $seatRow->isHuman()) {
                // La partie attend quelqu'un : c'est le résultat, pas un échec.
                return $written;
            }

            $written = $this->decideFor($session, $board, $seat, $seatRow->getBehaviour(), $seatRow->getDeck());
        }

        throw new \LogicException('A CPU seat kept being awaited after every seat had decided.');
    }

    /**
     * Une décision de siège CPU : résoudre sa politique, lui montrer ce qu'un joueur verrait, et
     * appliquer ce qu'elle répond.
     *
     * **La politique lit une `MulliganView`, pas le plateau**, et c'est la même vue que le
     * simulateur construit. Le masquage n'a donc pas deux définitions — celle-ci ne serait pas
     * relue par les tests d'information, et l'IA finirait par voir l'ordre d'un deck sans que rien
     * ne le dise (`MulliganView`).
     */
    private function decideFor(
        GameSession $session,
        Boardgame $board,
        int $seat,
        ?string $behaviour,
        ?Deck $deck,
    ): GameSnapshot {
        if ($behaviour === null || $deck === null) {
            // Un siège CPU sans comportement est refusé à la création, et un siège sans deck ne
            // peut pas décrire sa propre main. Les deux laissent la partie en attente plutôt que
            // de faire décider un défaut inventé — l'attente se voit, un défaut non.
            throw new SessionActionRefusedException(
                sprintf('Seat %d cannot decide: it has %s.', $seat, $behaviour === null ? 'no behaviour' : 'no deck'),
                '117',
            );
        }

        $policy = $this->policies->resolve(
            $behaviour,
            $deck,
            $seat,
            onThePlay: $seat === $board->firstPlayerIndex(),
        );

        $view = $this->views->build($board, $seat, $this->compositions->build($deck), $board->firstPlayerIndex());
        $handSize = $board->player($seat)->hand->count();
        $decision = $policy->decide($view);
        $outcome = $this->mulligan->apply($board, $seat, $decision);

        $snapshot = $this->write($session, $board);
        // **`$policy->name()`, jamais `$behaviour`.** Le siège dit ce qu'on lui a demandé
        // (`deck_plan`), ceci dit ce qui a décidé — donc `unplayable_first_turn` quand le plan
        // manquait. C'est le seul endroit où le repli de `deck_plan` devient visible après coup.
        $this->journal(
            $session,
            $snapshot,
            $seat,
            SeatController::Cpu,
            // L'action, dans le vocabulaire du joueur — pas le nom de la politique, qui est déjà
            // le champ suivant. Sans ça, une décision de machine et une décision d'humain ne
            // seraient pas comparables dans le journal, ce qui est tout son intérêt.
            $this->mulliganActions->idFor($decision->handIndices),
            $policy->name(),
            $handSize,
            $outcome,
        );
        $this->commit($session, $board);

        return $snapshot;
    }

    /**
     * La décision, consignée à côté de l'état qu'elle a produit.
     *
     * **Les alternatives sont celles de la main d'avant**, calculées sur `$handSize` mesuré avant
     * que 117 ne touche à quoi que ce soit. Après coup la main est revenue à quatre et la liste
     * serait identique par coïncidence — jusqu'au jour où une décision changera la taille d'une
     * main, où elle deviendrait fausse sans que rien ne le dise.
     */
    private function journal(
        GameSession $session,
        GameSnapshot $snapshot,
        int $seat,
        SeatController $controller,
        string $actionId,
        ?string $decidedBy,
        int $handSize,
        MulliganOutcome $outcome,
    ): void {
        $this->decisions->record($session, $snapshot, new RecordedDecision(
            seatIndex: $seat,
            controller: $controller,
            kind: AwaitingKind::Mulligan->value,
            rule: (string) AwaitingKind::Mulligan->rule(),
            actionId: $actionId,
            decidedBy: $decidedBy,
            alternatives: $this->mulliganActions->forHandSize($handSize),
            detail: [
                'setAside' => $outcome->setAsideCardIds,
                'drawn' => $outcome->drawnCardIds,
            ],
        ));
    }

    /**
     * Écrit l'état et sa décision **ensemble**, puis seulement franchit la 118.
     *
     * **L'ordre est le sujet de cette méthode, pas une commodité.** La garde de `begin_play`
     * répond en relisant le dernier snapshot *depuis la base* — c'est ce qui la rend utile plutôt
     * que tautologique. L'interroger avant le `flush()` lui ferait donc lire l'état d'avant, où le
     * siège doit encore son mulligan : la transition serait refusée, la partie resterait en
     * `setup`, et rien n'aurait l'air cassé.
     *
     * `beginPlay()` fait son propre `flush()` ; celui-ci reste nécessaire et vient d'abord.
     */
    private function commit(GameSession $session, Boardgame $board): void
    {
        $this->entityManager->flush();

        if ($board->seatsAwaitingMulligan() === [] && $this->lifecycle->canBeginPlay($session)) {
            $this->lifecycle->beginPlay($session);
        }
    }

    /**
     * Le snapshot suivant, dont le numéro est lu en base et non compté sur la collection : un
     * snapshot supprimé ne doit pas céder son numéro à un nouveau, et la contrainte d'unicité
     * `(session_id, sequence)` transforme la course en erreur plutôt qu'en écrasement silencieux.
     *
     * **Il ne `flush()` pas**, et l'appelant le fait une fois, après avoir consigné la décision :
     * un état écrit sans la décision qui l'a produit — ou l'inverse — serait un journal qui ment
     * sur ce qui s'est passé.
     */
    private function write(GameSession $session, Boardgame $board): GameSnapshot
    {
        /** @var array<string, mixed> $state */
        $state = json_decode(json_encode($board, \JSON_THROW_ON_ERROR), true, 512, \JSON_THROW_ON_ERROR);

        $snapshot = (new GameSnapshot())
            ->setSequence($this->snapshots->nextSequenceFor($session))
            ->setState($state)
            ->setSchemaVersion(Boardgame::SCHEMA_VERSION)
            ->setTurnNumber($board->turnNumber())
            ->setPhase($board->currentPhase()->value)
        ;
        $session->addSnapshot($snapshot);

        $this->entityManager->persist($snapshot);

        return $snapshot;
    }
}
