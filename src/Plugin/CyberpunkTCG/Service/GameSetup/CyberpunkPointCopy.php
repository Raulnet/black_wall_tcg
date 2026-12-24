<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Service\GameSetup;

use App\Core\Game\Entity\Game;
use App\Core\Session\Entity\GameSession;
use App\Core\Session\Entity\GameSessionSeat;
use App\Core\Session\Entity\GameSnapshot;
use App\Core\Session\Entity\SessionStatus;
use App\Core\Session\Fixture\E2eFixtureCopy;
use App\Core\Session\SeatRequest;
use App\Plugin\CyberpunkTCG\Entity\CyberpunkDeclarationRow;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Writes a named point of a recorded fixture game as a new game — cyberpunk E8/4.5, what the copy door of the e2e
 * writes once it has checked its database ([la porte](CyberpunkE2eFixtures.php#porte-de-copie)), and what a test
 * writes to start from a point without playing what precedes it.
 *
 * <a id="reprise-au-point"></a>
 * **The session** has no seed, the plugin's mode, and the status the point's state says (`setup` before the first
 * turn, `in_progress` after); its seats are the ones resolved by the Core; **the point is its rank 0**
 * (`E2eFixtureCopy#un-point-une-session`) and no `session_decisions` line is written. **Its declaration is resumed at
 * the point**: the origin is rebuilt from the seats' decks (the list order), the declaration is followed from it to the
 * point and the answers already given are taken off, by the engine that plays the sessions
 * ([`CyberpunkDeclaredEngine`](CyberpunkDeclaredEngine.php#reprise-au-point)). The line keeps that origin beside the
 * declaration, the snapshot 0 not being it ([la ligne](../../Entity/CyberpunkDeclarationRow.php#la-ligne)): the next draw
 * is the point's `randomDraws`, a seat's next answer the first one left. Nothing is drawn from chance and nothing is
 * stored but the copy. A point the declaration does not pass through is refused.
 */
final readonly class CyberpunkPointCopy
{
    public function __construct(
        private CyberpunkDeclaredEngine $engine,
        private EntityManagerInterface $entityManager,
    ) {
    }

    /** @param list<SeatRequest> $seats */
    public function write(Game $game, array $seats, E2eFixtureCopy $copy): GameSession
    {
        $point = $copy->point;
        $state = new CyberpunkStatePayload($point['schemaVersion'], $point['state']);
        $start = $this->engine->atPoint($seats, $copy->declaration, $state);
        $storedOrigin = $start->isAtOrigin() ? null : [
            'schemaVersion' => $start->origin->version,
            'state' => $start->origin->payload,
        ];

        return $this->entityManager->wrapInTransaction(function () use (
            $game,
            $seats,
            $point,
            $start,
            $storedOrigin
        ): GameSession {
            $session = (new GameSession())
                ->setGame($game)
                ->setMode(CyberpunkSessionSetup::MODE)
                ->setRngSeed(null)
                ->setStatus(self::status($start->state))
                ->setWinnerIndex($start->state->result()['winner'] ?? null);
            foreach ($seats as $seat) {
                $session->addSeat((new GameSessionSeat())
                    ->setPosition($seat->position)
                    ->setController($seat->controller)
                    ->setBehaviour($seat->behaviour)
                    ->setDisplayName($seat->displayName)
                    ->setDeck($seat->deck)
                    ->setUser($seat->user));
            }
            $this->entityManager->persist($session);
            foreach ($session->getSeats() as $seat) {
                $this->entityManager->persist($seat);
            }
            $snapshot = (new GameSnapshot())
                ->setSequence(0)
                ->setState($point['state'])
                ->setSchemaVersion($point['schemaVersion'])
                ->setTurnNumber($point['turnNumber'])
                ->setPhase($point['phase'] ?? CyberpunkSessionSetup::BEFORE_THE_FIRST_TURN);
            $session->addSnapshot($snapshot);
            $this->entityManager->persist($snapshot);
            $this->entityManager->persist(new CyberpunkDeclarationRow($session, $start->declaration, $storedOrigin));
            $this->entityManager->flush();

            return $session;
        });
    }

    /**
     * Before the first turn the game is in its setup; from turn 1 it is in progress, and finished once its state has a
     * result (1.13, E8/2.10) — its winner the session's (`null` for a draw).
     */
    private static function status(CyberpunkStatePayload $state): SessionStatus
    {
        if (null !== $state->result()) {
            return SessionStatus::Finished;
        }

        return 0 === $state->turn() ? SessionStatus::Setup : SessionStatus::InProgress;
    }
}
