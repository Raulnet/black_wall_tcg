<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Core\Deck\Entity\Deck;
use App\Core\Session\Entity\GameSession;
use App\Core\Session\Entity\GameSnapshot;
use App\Core\Session\Exception\SessionActionRefusedException;
use App\Core\Session\Service\GameSessionLifecycle;
use App\Plugin\Riftbound\Game\Action\PerformMulligan;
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

        $decision = $this->mulliganActions->decisionFor($actionId, $board->player($seat)->hand->count());
        $this->mulligan->apply($board, $seat, $decision);

        $snapshot = $this->write($session, $board);
        $this->beginPlayIfReady($session, $board);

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
                $this->beginPlayIfReady($session, $board);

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
        $this->mulligan->apply($board, $seat, $policy->decide($view));

        $snapshot = $this->write($session, $board);
        $this->beginPlayIfReady($session, $board);

        return $snapshot;
    }

    private function beginPlayIfReady(GameSession $session, Boardgame $board): void
    {
        if ($board->seatsAwaitingMulligan() === [] && $this->lifecycle->canBeginPlay($session)) {
            $this->lifecycle->beginPlay($session);
        }
    }

    /**
     * Le snapshot suivant, dont le numéro est lu en base et non compté sur la collection : un
     * snapshot supprimé ne doit pas céder son numéro à un nouveau, et la contrainte d'unicité
     * `(session_id, sequence)` transforme la course en erreur plutôt qu'en écrasement silencieux.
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
        $this->entityManager->flush();

        return $snapshot;
    }
}
