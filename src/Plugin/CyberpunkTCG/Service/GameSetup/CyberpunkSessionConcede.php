<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Service\GameSetup;

use App\Core\Contract\GameSessionConcedeInterface;
use App\Core\Game\Entity\Game;
use App\Core\Session\Entity\GameSession;
use App\Core\Session\Entity\GameSnapshot;
use App\Core\Session\Exception\SessionActionRefusedException;
use App\Core\Session\Service\DecisionJournal;
use App\Plugin\CyberpunkTCG\CyberpunkGame;

/**
 * `POST /api/sessions/{id}/concede` for Cyberpunk (cyberpunk E8/4.6, ADR 0425): a seat concedes (1.16) — asked or
 * not, during its turn or the Rival's.
 *
 * <a id="concession"></a>
 * **Accepted, it is the act of the engine** (`document/engine/http.md#concede`) on the latest state, asked before
 * anything is written: one snapshot (the state frozen where it stood, `result` = the Rival the winner by `concession`,
 * the request closed), one line ([its form](CyberpunkRustDecisionRow.php#concession)), the session concluded with its
 * winner. **The concession is not a fact** (E8/2.10): it is no answer to a request, so a replay of the facts never meets
 * it; the game conceded reads back from its snapshot, and the step of that rank is
 * [taken again](CyberpunkRustStep.php#rederive). One Piece records its concession as a fact of its log; here the
 * engine's own reading wins.
 *
 * <a id="refus"></a>
 * **Refused, it is a line and no snapshot**, like a refused answer, then a `422`: the game is over (`game_over`, the
 * rule of its end, which the engine answers), or it has not begun (`game_not_started`, 8.2.1), which the engine would
 * accept — the Core's workflow concludes only a session in progress, and a concession during the setup would leave a
 * session `setup` with a finished state.
 */
final readonly class CyberpunkSessionConcede implements GameSessionConcedeInterface
{
    public function __construct(
        private CyberpunkSessionState $states,
        private CyberpunkRustReader $reader,
        private DecisionJournal $journal,
    ) {
    }

    public function supports(Game $game): bool
    {
        return CyberpunkGame::SLUG === $game->getSlug();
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
