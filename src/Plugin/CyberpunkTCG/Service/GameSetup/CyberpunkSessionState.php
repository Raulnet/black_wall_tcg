<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Service\GameSetup;

use App\Core\Session\Entity\GameSession;
use App\Core\Session\Entity\GameSnapshot;
use App\Core\Session\Exception\SessionActionRefusedException;
use App\Core\Session\Service\GameSessionLifecycle;
use App\Repository\GameSnapshotRepository;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Where a Cyberpunk session's state is read from and written to — cyberpunk E8/4.2.
 *
 * <a id="reprendre"></a>
 * **Every request starts from the latest snapshot**, sent to the engine as it is stored: nothing is held between
 * two requests, so a game resumed from the base after any step goes on exactly as it would have. A payload of a version
 * the engine does not read is a refusal, never a guess (`unreadable_state`).
 *
 * **One step, one snapshot** (`store()`), its phase column `setup` until the first turn
 * (`CyberpunkSessionSetup::BEFORE_THE_FIRST_TURN`). `settle()` flushes, then — the first turn begun — crosses the
 * Core's `begin_play` transition, whose guard asks `CyberpunkSessionLifecycle` again: the status is `setup` during the
 * setup and `in_progress` from the snapshot that begins turn 1. **The game ended** (its `result`, E8/2.10),
 * it crosses `conclude` the same way, `winner_index` the winner's seat — `null` for a tie (1.13.1, 1.17.1).
 */
final readonly class CyberpunkSessionState
{
    public function __construct(
        private GameSnapshotRepository $snapshots,
        private GameSessionLifecycle $lifecycle,
        private EntityManagerInterface $entityManager,
    ) {
    }

    public function latestSnapshot(GameSession $session): GameSnapshot
    {
        return $this->snapshots->findLatest($session) ?? throw new SessionActionRefusedException(
            'This session has no state.',
            'ADR 0662',
            CyberpunkRefusal::EngineDefect->value,
        );
    }

    public function store(GameSession $session, CyberpunkStatePayload $state): GameSnapshot
    {
        $snapshot = (new GameSnapshot())
            ->setSequence($this->snapshots->nextSequenceFor($session))
            ->setState($state->payload)
            ->setSchemaVersion($state->version)
            ->setTurnNumber($state->turn())
            ->setPhase($state->phase() ?? CyberpunkSessionSetup::BEFORE_THE_FIRST_TURN);
        $session->addSnapshot($snapshot);
        $this->entityManager->persist($snapshot);

        return $snapshot;
    }

    /** The step written, then the transitions its state opens: its turn and its result are read in its JSON. */
    public function settle(GameSession $session, CyberpunkStatePayload $state): void
    {
        $this->entityManager->flush();
        if (0 < $state->turn() && $this->lifecycle->canBeginPlay($session)) {
            $this->lifecycle->beginPlay($session);
        }
        $result = $state->result();
        if (null !== $result && $this->lifecycle->canConclude($session)) {
            $this->lifecycle->conclude($session, $result['winner']);
        }
    }

    /** A refused answer is written without a snapshot: its line alone. */
    public function flush(): void
    {
        $this->entityManager->flush();
    }
}
