<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Service\GameSetup;

use App\Core\Session\Entity\GameSession;
use App\Core\Session\Entity\GameSnapshot;
use App\Core\Session\Entity\SeatController;
use App\Core\Session\Exception\SessionActionRefusedException;
use App\Core\Session\Service\DecisionJournal;
use App\Plugin\OnePieceCardGame\Game\LiveGame;
use App\Plugin\OnePieceCardGame\Game\Request\Offer;
use App\Plugin\OnePieceCardGame\Game\Request\RequestKind;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use Doctrine\ORM\EntityManagerInterface;

/**
 * `GameSessionPlayInterface::apply()` for One Piece (one-piece E5/4.4): the answer of a HUMAN seat, judged by the
 * engine (`Referee::answer()`, membership in the offer of the state — the only definition of legal).
 *
 * <a id="accepte"></a>
 * **Accepted, it is one fact**: its snapshot (the state the fact made, not advanced — the steps that follow are
 * `/advance`'s), its journal line (`controller: human`, `decided_by` null), committed together.
 *
 * <a id="refuse"></a>
 * **Refused, it is a journal line and no snapshot** (`outcome: refused`, the rule's message word for word, a code of
 * `OnePieceRefusal`), then a `SessionActionRefusedException` the route turns into a `422`. Five refusals: the game is
 * over; the state is not at rest; the request waits for the other seat; the identifier is not in the offer; and the
 * action would open the payment buffer — a human seat's payment is not served yet (ADR 0224, the buffer's own task
 * comes after this one), so a play or an activation that owes DON!! is refused by name rather than half-served.
 */
final readonly class OnePieceSessionAnswer
{
    public function __construct(
        private OnePieceEngine $engine,
        private OnePieceSessionState $states,
        private DecisionJournal $journal,
        private EntityManagerInterface $entityManager,
    ) {
    }

    /** @throws SessionActionRefusedException */
    public function apply(GameSession $session, string $actionId, int $bySeat): GameSnapshot
    {
        [$latest, $state] = $this->states->latest($session);
        $referee = $this->engine->referee();
        $refuse = fn (string $rule, string $reason, OnePieceRefusal $code, ?Offer $offer = null): never => $this->refuse(
            $session,
            $latest,
            new OnePieceRefused($bySeat, $state, $actionId, $rule, $reason, $code, $offer),
        );
        if (null !== $state->outcome) {
            $refuse($state->outcome->rule(), 'The game is over: no request is pending.', OnePieceRefusal::GameOver);
        }
        if (null !== $referee->step($state) || null === $state->pending) {
            $refuse(
                'ADR 0369',
                'The game is advancing: its imposed steps come first (`/advance`).',
                OnePieceRefusal::GameAdvancing,
            );
        }
        $game = new LiveGame($state);
        $offer = $referee->offer($game);
        $ruling = $referee->answer($game, $bySeat, $actionId);
        if (null === $ruling->verdict->action) {
            $code = $bySeat === $state->pending->seat ? OnePieceRefusal::NotOffered : OnePieceRefusal::NotYourSeat;
            $refuse((string) $ruling->verdict->rule, (string) $ruling->verdict->reason, $code, $offer);
        }
        if (0 === $ruling->game->log->count()) {
            $refuse(RequestKind::Pay->rule(), sprintf(
                '"%s" opens a payment of DON!!, which a human seat cannot make yet: the payment buffer is not served '
                . 'by the routes (ADR 0224).',
                $actionId,
            ), OnePieceRefusal::PaymentNotServed, $offer);
        }

        return $this->accepted($session, $state, $ruling->game, $actionId, $offer);
    }

    private function accepted(
        GameSession $session,
        GameState $before,
        LiveGame $game,
        string $actionId,
        ?Offer $offer,
    ): GameSnapshot {
        $fact = $game->log->facts[0] ?? throw new \LogicException('An accepted answer records one fact.');
        $snapshot = $this->states->write($session, $game->state);
        $row = OnePieceDecisionRow::of($before, $fact, $actionId, SeatController::Human, null, $offer);
        $this->journal->record($session, $snapshot, $row);
        $this->states->commit($session, $game->state);

        return $snapshot;
    }

    /** @throws SessionActionRefusedException */
    private function refuse(GameSession $session, GameSnapshot $latest, OnePieceRefused $refused): never
    {
        $this->journal->refuse(
            $session,
            $latest->getSequence(),
            OnePieceDecisionRow::refused(
                $refused->seat,
                $refused->state->pending?->kind->value ?? 'none',
                $refused->rule,
                $refused->actionId,
                $refused->seat === $refused->state->pending?->seat ? $refused->offer : null,
            ),
            $refused->reason,
            $refused->code->value,
        );
        $this->entityManager->flush();

        throw new SessionActionRefusedException($refused->reason, $refused->rule, $refused->code->value);
    }
}
