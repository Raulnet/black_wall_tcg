<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Service\GameSetup;

use App\Core\Session\Entity\GameSession;
use App\Core\Session\Entity\GameSnapshot;
use App\Core\Session\Exception\SessionActionRefusedException;
use App\Core\Session\Service\DecisionJournal;

/**
 * A seat concedes in a session the Rust engine plays — cyberpunk E12/4.2:
 * [the same act](CyberpunkSessionConcede.php#concession), the same snapshot, the same line, the state conceded asked to
 * the service before anything is written.
 *
 * <a id="refus"></a>
 * **[Its two refusals](CyberpunkSessionConcede.php#refus) are the session's sentences**: a game over is the service's
 * answer (`422 game_over`, its rule); a game not begun is the session's own (8.2.1), which the service would accept.
 */
final readonly class CyberpunkRustConcede
{
    public function __construct(
        private CyberpunkSessionState $states,
        private CyberpunkRustReader $reader,
        private DecisionJournal $journal,
    ) {
    }

    /** @throws SessionActionRefusedException */
    public function concede(GameSession $session, int $bySeat): GameSnapshot
    {
        $latest = $this->states->latestSnapshot($session);
        $state = CyberpunkStatePayload::of($latest);
        if (null === $state->result() && 0 === $state->turn()) {
            throw $this->refused($session, $latest, $bySeat, '8.2.1', sprintf(
                'The game has not begun: the first turn starts after the setup (8.2.1), seat %d cannot concede yet.',
                $bySeat,
            ), CyberpunkRefusal::GameNotStarted);
        }
        $over = $this->reader->concede($state, $bySeat);
        if (\is_string($over)) {
            $winner = $state->result()['winner'] ?? null;
            throw $this->refused($session, $latest, $bySeat, $over, sprintf(
                'The game is over (%s, %s): seat %d has nothing to concede (1.16).',
                $state->result()['cause'] ?? '',
                null === $winner ? 'a tie' : 'seat ' . $winner . ' won',
                $bySeat,
            ), CyberpunkRefusal::GameOver);
        }
        $snapshot = $this->states->store($session, $over);
        $controller = CyberpunkSeats::at($session, $bySeat)->getController();
        $this->journal->record($session, $snapshot, CyberpunkRustDecisionRow::concession($bySeat, $controller));
        $this->states->settle($session, $over);

        return $snapshot;
    }

    /** The refusal, its line written first. */
    private function refused(
        GameSession $session,
        GameSnapshot $latest,
        int $seat,
        string $rule,
        string $reason,
        CyberpunkRefusal $code,
    ): SessionActionRefusedException {
        $controller = CyberpunkSeats::at($session, $seat)->getController();
        $row = CyberpunkRustDecisionRow::concession($seat, $controller, $rule);
        $this->journal->refuse($session, $latest->getSequence(), $row, $reason, $code->value);
        $this->states->flush();

        return new SessionActionRefusedException($reason, $rule, $code->value);
    }
}
