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
use App\Plugin\CyberpunkTCG\Game\Engine\Concession;
use App\Plugin\CyberpunkTCG\Game\State\GameState;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * `POST /api/sessions/{id}/concede` for Cyberpunk (cyberpunk E8/4.6, ADR 0425): a seat concedes (1.16) — asked or
 * not, during its turn or the Rival's.
 *
 * <a id="concession"></a>
 * **Accepted, it is the act of the pure engine** (`Engine\Concession::of()`, E8/2.10) on the latest state: one
 * snapshot (the state frozen where it stood, `result` = the Rival the winner by `concession`, the request closed), one
 * line ([its form](CyberpunkDecisionRow.php#concession): `controller` the seat's, no offer, no fact), the session
 * concluded by `commit()` with its winner. **The concession is not a fact** (E8/2.10): it is no answer to a request,
 * so `CyberpunkFacts` leaves its line out and a replay of the facts never meets it; the game conceded reads back from
 * its snapshot, and the step of that rank is rederived by taking the act again (`CyberpunkStepReplay`). One Piece
 * records its concession as a fact of its log; here the engine's own reading wins.
 *
 * <a id="refus"></a>
 * **Refused, it is a line and no snapshot**, like a refused answer, then a `422`: the game is over (`game_over`, the
 * rule of its end), or it has not begun (`game_not_started`, 8.2.1) — the Core's workflow concludes only a session in
 * progress, and a concession during the setup would leave a session `setup` with a finished state.
 *
 * Under the setting `rust`, a session with a seed is conceded by [`CyberpunkRustConcede`](CyberpunkRustConcede.php) (E12/4.2).
 */
final readonly class CyberpunkSessionConcede implements GameSessionConcedeInterface
{
    public function __construct(
        private CyberpunkSessionState $states,
        private DecisionJournal $journal,
        private CyberpunkRustConcede $rust,
        #[Autowire(env: 'enum:' . CyberpunkSessionMotor::class . ':CYBERPUNK_SESSION_ENGINE')]
        private CyberpunkSessionMotor $motor,
    ) {
    }

    public function supports(Game $game): bool
    {
        return CyberpunkGame::SLUG === $game->getSlug();
    }

    /** @throws SessionActionRefusedException */
    public function concede(GameSession $session, int $bySeat): GameSnapshot
    {
        if ($this->motor->isRustFor($session->getRngSeed())) {
            return $this->rust->concede($session, $bySeat);
        }
        [$latest, $state] = $this->states->latest($session);
        $this->refuseWhenClosed($session, $latest, $state, $bySeat);
        $over = Concession::of($state, $bySeat);
        $snapshot = $this->states->write($session, $over);
        $controller = CyberpunkSeats::at($session, $bySeat)->getController();
        $this->journal->record($session, $snapshot, CyberpunkDecisionRow::concession($bySeat, $controller));
        $this->states->commit($session, $over);

        return $snapshot;
    }

    /** @throws SessionActionRefusedException */
    private function refuseWhenClosed(GameSession $session, GameSnapshot $latest, GameState $state, int $seat): void
    {
        $closed = self::closed($state, $seat);
        if (null === $closed) {
            return;
        }
        [$rule, $reason, $code] = $closed;
        $controller = CyberpunkSeats::at($session, $seat)->getController();
        $row = CyberpunkDecisionRow::concession($seat, $controller, $rule);
        $this->journal->refuse($session, $latest->getSequence(), $row, $reason, $code->value);
        $this->states->flush();

        throw new SessionActionRefusedException($reason, $rule, $code->value);
    }

    /** @return array{0: string, 1: string, 2: CyberpunkRefusal}|null the rule, the reason and the code of a refusal */
    private static function closed(GameState $state, int $seat): ?array
    {
        $result = $state->result;
        if (null !== $result) {
            return [$result->cause->rule(), sprintf(
                'The game is over (%s, %s): seat %d has nothing to concede (1.16).',
                $result->cause->value,
                null === $result->winner ? 'a tie' : 'seat ' . $result->winner . ' won',
                $seat,
            ), CyberpunkRefusal::GameOver];
        }
        if (0 === $state->turn) {
            return ['8.2.1', sprintf(
                'The game has not begun: the first turn starts after the setup (8.2.1), seat %d cannot concede yet.',
                $seat,
            ), CyberpunkRefusal::GameNotStarted];
        }

        return null;
    }
}
