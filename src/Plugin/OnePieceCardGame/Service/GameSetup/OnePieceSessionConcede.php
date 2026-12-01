<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Service\GameSetup;

use App\Core\Contract\GameSessionConcedeInterface;
use App\Core\Game\Entity\Game;
use App\Core\Session\Entity\GameSession;
use App\Core\Session\Entity\GameSnapshot;
use App\Core\Session\Entity\SeatController;
use App\Core\Session\Exception\SessionActionRefusedException;
use App\Core\Session\Service\DecisionJournal;
use App\Plugin\OnePieceCardGame\Game\Fact\FactKind;
use App\Plugin\OnePieceCardGame\Game\LiveGame;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\OnePieceGame;
use Doctrine\ORM\EntityManagerInterface;

/**
 * `POST /api/sessions/{id}/concede` for One Piece (one-piece E5/4.35, ADR 0425): a seat concedes (1.2.3) — asked or
 * not, at rest or while the game is advancing.
 *
 * <a id="accepte"></a>
 * **Accepted, it is the `concede` fact of `Referee::concede()`** on the last rank: its snapshot (the game over, the
 * opponent the winner, `game_over` and the lines `game.concede` then `game.victory` served by E5/4.28), its journal
 * line (`controller: human`, no offer: a concession answers none), the payment buffer's line deleted (ADR 0224 — a
 * payment in progress is lost with no fact), committed together; the session concluded by `commit()`.
 *
 * <a id="refuse"></a>
 * **Refused, it is a journal line and no snapshot**, like a refused answer: the game is over (`game_over`, the rule of
 * its end), or it has not begun (`game_not_started`, 5.2.1 — the setup is « avant de débuter une partie », and the
 * session cannot conclude before it plays).
 */
final readonly class OnePieceSessionConcede implements GameSessionConcedeInterface
{
    public function __construct(
        private OnePieceEngine $engine,
        private OnePieceSessionState $states,
        private DecisionJournal $journal,
        private OnePiecePayments $payments,
        private EntityManagerInterface $entityManager,
    ) {
    }

    public function supports(Game $game): bool
    {
        return OnePieceGame::SLUG === $game->getSlug();
    }

    /** @throws SessionActionRefusedException */
    public function concede(GameSession $session, int $bySeat): GameSnapshot
    {
        [$latest, $state] = $this->states->latest($session);
        if (null !== $state->outcome) {
            $this->refuse($session, $latest, $state, $bySeat, $state->outcome->rule(), sprintf(
                'The game is over: seat %d cannot concede it.',
                $bySeat,
            ), OnePieceRefusal::GameOver);
        }
        if (0 === $state->turn) {
            $this->refuse($session, $latest, $state, $bySeat, '5.2.1', sprintf(
                'The game has not begun (5.2.1.8): seat %d cannot concede it yet.',
                $bySeat,
            ), OnePieceRefusal::GameNotStarted);
        }
        $over = $this->engine->referee($session)->concede(new LiveGame($state), $bySeat);
        $fact = $over->log->facts[0] ?? throw new \LogicException('A concession records one fact.');
        $snapshot = $this->states->write($session, $over->state);
        $this->payments->drop($session);
        $row = OnePieceDecisionRow::of($state, $fact, FactKind::Concede->value, SeatController::Human, null, null);
        $this->journal->record($session, $snapshot, $row);
        $this->states->commit($session, $over->state);

        return $snapshot;
    }

    /** @throws SessionActionRefusedException */
    private function refuse(
        GameSession $session,
        GameSnapshot $latest,
        GameState $state,
        int $seat,
        string $rule,
        string $reason,
        OnePieceRefusal $code,
    ): never {
        $this->journal->refuse(
            $session,
            $latest->getSequence(),
            OnePieceDecisionRow::refused($seat, FactKind::Concede->value, $rule, FactKind::Concede->value, null),
            $reason,
            $code->value,
        );
        $this->entityManager->flush();

        throw new SessionActionRefusedException($reason, $rule, $code->value);
    }
}
