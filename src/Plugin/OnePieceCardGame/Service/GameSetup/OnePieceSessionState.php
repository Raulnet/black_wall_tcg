<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Service\GameSetup;

use App\Core\Session\Entity\GameSession;
use App\Core\Session\Entity\GameSnapshot;
use App\Core\Session\Exception\SessionActionRefusedException;
use App\Core\Session\Service\GameSessionLifecycle;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\GameStateVersion;
use App\Plugin\OnePieceCardGame\Game\State\OtherArtefacts;
use App\Repository\GameSnapshotRepository;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Reading the state of a game from its last snapshot, writing the next one, and crossing what the new state lets
 * cross — the three gestures every path of a One Piece game played through the Core's routes shares (E5/4.4).
 *
 * <a id="relire"></a>
 * **Every request starts again from the database**: the state is the last snapshot re-read by
 * `GameStateVersion::resume()`, never a game kept in memory. Nothing else is needed to go on — the game's chance is in
 * the state (`draws`), the log of facts is history the snapshots already are, and the payment buffer of a human seat
 * is its own line, re-read beside the state (`OnePiecePayments`, ADR 0363) — a CPU pays in one gesture (ADR 0224).
 *
 * <a id="commit"></a>
 * **The order of `commit()` is its subject**: the guards of `begin_play` and `conclude` re-read the last snapshot FROM
 * THE DATABASE (`OnePieceSessionLifecycle`), so they are asked after the flush. The game begins when its first turn
 * does (5.2.1.8) and ends with its outcome (1.2.1), the winner written by the Core's own path.
 */
final readonly class OnePieceSessionState
{
    public function __construct(
        private GameSnapshotRepository $snapshots,
        private GameSessionLifecycle $lifecycle,
        private EntityManagerInterface $entityManager,
    ) {
    }

    /**
     * @return array{0: GameSnapshot, 1: GameState}
     *
     * @throws SessionActionRefusedException
     */
    public function latest(GameSession $session): array
    {
        $snapshot = $this->snapshots->findLatest($session) ?? throw new SessionActionRefusedException(
            'This session has no state.',
            'ADR 0364',
            OnePieceRefusal::EngineDefect->value,
        );
        try {
            return [$snapshot, GameStateVersion::resume($snapshot->getSchemaVersion(), $snapshot->getState())];
        } catch (OtherArtefacts $other) {
            throw new SessionActionRefusedException(
                $other->getMessage(),
                'ADR 0366',
                OnePieceRefusal::OtherArtefacts->value,
            );
        }
    }

    /** The next snapshot — not flushed: the caller records its decision first, then `commit()`s both. */
    public function write(GameSession $session, GameState $state): GameSnapshot
    {
        $snapshot = (new GameSnapshot())
            ->setSequence($this->snapshots->nextSequenceFor($session))
            ->setState($state->toArray())
            ->setSchemaVersion(GameStateVersion::CURRENT)
            ->setTurnNumber($state->turn)
            ->setPhase($state->phase->value ?? OnePieceSessionSetup::BEFORE_THE_FIRST_TURN);
        $session->addSnapshot($snapshot);
        $this->entityManager->persist($snapshot);

        return $snapshot;
    }

    /** [Above](#commit) — everything written, then what the state now allows crossed. */
    public function commit(GameSession $session, GameState $state): void
    {
        $this->entityManager->flush();
        if (0 < $state->turn && $this->lifecycle->canBeginPlay($session)) {
            $this->lifecycle->beginPlay($session);
        }
        if (null !== $state->outcome && $this->lifecycle->canConclude($session)) {
            $this->lifecycle->conclude($session, $state->outcome->winner);
        }
    }
}
