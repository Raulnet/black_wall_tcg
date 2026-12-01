<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Service\GameSetup;

use App\Core\Session\Entity\GameSession;
use App\Core\Session\Entity\GameSnapshot;
use App\Core\Session\Entity\SeatController;
use App\Core\Session\Exception\SessionActionRefusedException;
use App\Core\Session\Service\DecisionJournal;
use App\Plugin\OnePieceCardGame\Game\Declared\DeclarationRefused;
use App\Plugin\OnePieceCardGame\Game\Declared\Undeclared;
use App\Plugin\OnePieceCardGame\Game\LiveGame;
use App\Plugin\OnePieceCardGame\Game\PaymentBuffer;
use App\Plugin\OnePieceCardGame\Game\Request\ActionKind;
use App\Plugin\OnePieceCardGame\Game\Request\Offer;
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
 * `OnePieceRefusal`), then a `SessionActionRefusedException` the route turns into a `422`. Four refusals: the game is
 * over; the state is not at rest; the request waits for the other seat; the identifier is not in the offer. Every
 * payment the engine opens is served ([the buffer](OnePiecePayments.php#servi), one-piece E5/4.24).
 *
 * <a id="tampon"></a>
 * **A gesture of the payment buffer is neither a fact nor a rank** (ADR 0224, ADR 0363, one-piece E5/4.11): the buffer
 * is re-read from its line (`OnePiecePayments`), the answer judged against the offer of the game WITH it (its `pay`
 * request), and the line written — `play_card` opens it, `counter_event` too (ADR 0427, one-piece E5/4.30), and so do
 * `activate_effect` and the « Yes » (`apply_effect`) to a cost awaiting in the resolution (one-piece E5/4.24) —,
 * `engage_don`, `disengage_don`, `return_don` and a `choose_target` of the cost's cards overwrite it, `decline_play`,
 * `decline_cost` and a `choose_nothing` of the cost's cards delete it —; no snapshot, no journal line, and the LAST rank
 * is returned unchanged, its projection serving the buffer. `pay_cost` (or the last card of the cost chosen when no
 * DON!! is owed) makes the payment: one fact with its payment, its rank, its journal line written as a CPU's
 * ([below](#paye)), and the line deleted — one flush, one transaction.
 *
 * <a id="d-avance"></a>
 * **The DON!! engaged ahead of any card** (ADR 0424, one-piece E5/4.29, `OnePieceDonsAhead`): during the `main` of
 * the active seat — or the `counter` of the attacked seat (one-piece E5/4.30) — with no payment open, `engage_don` and
 * `disengage_don` are judged against the gestures that class offers and write the line only; a `give_don` that would
 * give one of them is refused; a `play_card` or a `counter_event` takes them first into the buffer it opens and pays
 * at once when they cover the cost — one fact, journalled as above.
 */
final readonly class OnePieceSessionAnswer
{
    public function __construct(
        private OnePieceEngine $engine,
        private OnePieceSessionState $states,
        private DecisionJournal $journal,
        private EntityManagerInterface $entityManager,
        private OnePiecePayments $payments,
    ) {
    }

    /** @throws SessionActionRefusedException */
    public function apply(GameSession $session, string $actionId, int $bySeat): GameSnapshot
    {
        [$latest, $state] = $this->states->latest($session);
        $referee = $this->engine->referee($session);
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
        [$buffer, $ahead] = $this->payments->current($session, $latest->getSequence());
        $game = new LiveGame($state, $buffer);
        $offer = $referee->offer($game);
        $code = $bySeat === $state->pending->seat ? OnePieceRefusal::NotOffered : OnePieceRefusal::NotYourSeat;
        if (null !== OnePieceDonsAhead::seatOf($state, $buffer) && self::aheadGesture($actionId)) {
            $rule = $state->pending->kind->rule(); // `main` (6.5.2) or `counter` (7.1.3.1)
            $next = $ahead->answer($state, $buffer, $bySeat, $actionId) ?? $refuse($rule, sprintf(
                '"%s" is not a DON!! seat %d may engage or take back ahead of a card (ADR 0424).',
                $actionId,
                $bySeat,
            ), $code, $offer);

            return $this->kept($session, $latest, $buffer, $next);
        }
        try {
            $ruling = $referee->answer($game, $bySeat, $actionId);
        } catch (Undeclared|DeclarationRefused $exception) { // a session without a seed (ADR 0495)
            $declaration = OnePieceCpuAnswer::declaration($exception);
            $code = OnePieceRefusal::from($declaration->refusalCode);
            $refuse($declaration->rule, $declaration->getMessage(), $code, $offer);
        }
        $action = $ruling->verdict->action
            ?? $refuse((string) $ruling->verdict->rule, (string) $ruling->verdict->reason, $code, $offer);
        if (!$ahead->allows($state, $action)) {
            $refuse('6.5.5.1', sprintf(
                '"%s" would give a DON!! engaged ahead of a card: take it back first (ADR 0424).',
                $actionId,
            ), OnePieceRefusal::NotOffered, $offer);
        }
        if (0 < $ruling->game->log->count()) {
            $paid = !$game->buffer->isEmpty();
            $left = $paid ? new OnePieceDonsAhead() : $ahead;

            return $this->accepted($session, $state, $ruling->game, $actionId, $paid ? null : $offer, $left);
        }
        return $this->gestured($session, $latest, $state, $ahead, $game, $ruling->game);
    }

    /**
     * A gesture of the buffer answered, from `$before` to `$after`: the line written, the last rank returned. A play
     * that OPENS the buffer takes the DON!! engaged ahead first, first engaged first, and pays at once when they cover
     * the cost ([the DON!! ahead](OnePieceDonsAhead.php#paie)); `decline_play` gives back those still engaged in it.
     */
    private function gestured(
        GameSession $session,
        GameSnapshot $latest,
        GameState $state,
        OnePieceDonsAhead $ahead,
        LiveGame $before,
        LiveGame $after,
    ): GameSnapshot {
        $open = $before->buffer;
        if (!$open->isEmpty()) {
            $back = new OnePieceDonsAhead($ahead->seat, array_values(array_intersect($ahead->dons, $open->resting)));

            return $this->kept($session, $latest, $after->buffer, $after->buffer->isEmpty() ? $back : $ahead);
        }
        $seat = (int) $after->buffer->for?->seat;
        $referee = $this->engine->referee($session);
        $used = [];
        foreach ($ahead->seat === $seat ? $ahead->dons : [] as $don) {
            $engaged = $referee->answer($after, $seat, ActionKind::EngageDon->value . ':' . $don);
            if (null !== $engaged->verdict->action) {
                [$after, $used[]] = [$engaged->game, $don];
            }
        }
        if ([] !== $used && $after->buffer->dueRest === count($used) && 0 === $after->buffer->dueReturn) {
            $paid = $referee->answer($after, $seat, ActionKind::PayCost->value);
            if (0 < $paid->game->log->count()) {
                $left = $ahead->without($used);

                return $this->accepted($session, $state, $paid->game, ActionKind::PayCost->value, null, $left);
            }
        }

        return $this->kept($session, $latest, $after->buffer, new OnePieceDonsAhead($ahead->seat, $used));
    }

    /** The line written, nothing else: no rank, no journal line — the last rank returned unchanged. */
    private function kept(
        GameSession $session,
        GameSnapshot $latest,
        PaymentBuffer $buffer,
        OnePieceDonsAhead $ahead,
    ): GameSnapshot {
        $this->payments->keep($session, $latest->getSequence(), $buffer, $ahead);
        $this->entityManager->flush();

        return $latest;
    }

    private static function aheadGesture(string $actionId): bool
    {
        return str_starts_with($actionId, ActionKind::EngageDon->value . ':')
            || str_starts_with($actionId, ActionKind::DisengageDon->value . ':');
    }

    /**
     * [Above](#accepte) — one fact, its rank, its journal line, the buffer's line rewritten with the DON!! engaged
     * ahead that rank still carries (`OnePieceDonsAhead::carried()`), or deleted.
     *
     * <a id="paye"></a>
     * **Paid through the buffer** (`$offer` null), its journal line is the one a CPU writes for the same answer: the
     * answer that opened the buffer as `action_id` (a play, an activation, an `apply_effect`), the offer of the same
     * state as alternatives (`main`, `counter`, the `choice` of the cost), and `detail.answers` — that answer, then the
     * gesture that paid (`pay_cost`, or the last card of the cost chosen); the gestures between them are no decision
     * (ADR 0224).
     */
    private function accepted(
        GameSession $session,
        GameState $before,
        LiveGame $game,
        string $actionId,
        ?Offer $offer,
        OnePieceDonsAhead $ahead,
    ): GameSnapshot {
        $fact = $game->log->facts[0] ?? throw new \LogicException('An accepted answer records one fact.');
        $extra = [];
        if (null === $offer) {
            $offer = $this->engine->referee($session)->offer(new LiveGame($before));
            $extra = ['answers' => [(string) $fact->answers, $actionId]];
            $actionId = (string) $fact->answers;
        }
        $snapshot = $this->states->write($session, $game->state);
        $left = $ahead->carried($before, $game->state);
        $this->payments->keep($session, $snapshot->getSequence(), new PaymentBuffer(), $left);
        $row = OnePieceDecisionRow::of($before, $fact, $actionId, SeatController::Human, null, $offer, $extra);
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
                $refused->offer?->request->kind->value ?? $refused->state->pending?->kind->value ?? 'none',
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
