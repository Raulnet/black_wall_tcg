<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Service\GameSetup;

use App\Core\Session\AdvancedStep;
use App\Core\Session\Entity\GameSession;
use App\Core\Session\Entity\GameSessionSeat;
use App\Core\Session\Entity\GameSnapshot;
use App\Core\Session\Entity\SeatController;
use App\Core\Session\Exception\SessionActionRefusedException;
use App\Core\Session\Service\DecisionJournal;
use App\Plugin\OnePieceCardGame\Game\Declared\DeclarationRefused;
use App\Plugin\OnePieceCardGame\Game\Declared\Undeclared;
use App\Plugin\OnePieceCardGame\Game\LiveGame;
use App\Plugin\OnePieceCardGame\Game\Policy\PolicyName;
use App\Plugin\OnePieceCardGame\Game\Policy\SeatPolicy;
use App\Plugin\OnePieceCardGame\Game\Procedure\ImposedStep;
use App\Plugin\OnePieceCardGame\Game\Referee;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\StatePolicy;

/**
 * `GameSessionPlayInterface::advance()` for One Piece (one-piece E5/4.4): ONE step of the game that nobody has to ask
 * for — an imposed step, or the answer of a CPU seat.
 *
 * <a id="le-pas-impose"></a>
 * **An imposed step writes ONE snapshot and no journal line.** Before the first turn (turn 0) a step is ONE procedure
 * of the setup — `shuffle_and_designate`, `opening_hands`, `life_and_first_turn`: three snapshots, the requests to the
 * seats between them (ADR 0369). From the first turn on, a step is the whole run of imposed steps up to the next
 * request or the end (`Referee::step()` repeated): the phases, the effects resolving, the battle steps.
 *
 * <a id="le-cpu"></a>
 * **A request pending for a CPU seat is answered by its policy** (`OnePieceCpuAnswer`): one fact, one snapshot, one
 * journal line (`controller: cpu`, `decided_by` the policy's full name, the offer as alternatives). **The policy's
 * chance is the Draft's** — `PolicyChance(seed, seat, picks)` —, its counter read from the state the seat answers on
 * and written into the state its fact gives (`policyPicks`, `State/StatePolicy`, ADR 0372): the same seed plays the
 * same game as `onepiece:game:draft`, and a state taken back by `/rollback` resumes the CPU on the same draws.
 * A request for a HUMAN seat: nothing, `null` — `project()` says who is awaited.
 *
 * <a id="declaree"></a>
 * **A declared session** (`OnePieceDeclaredGames`, one-piece E5/5.4, ADR 0495 — its declaration persisted and read
 * back by any process, E5/5.6, ADR 0498) advances on the referee that draws on its declaration, and its CPU seats
 * answer by their declared policy (`decided_by: declared`), whatever their behaviour column says; a draw or an answer the declaration does not hold is refused
 * (`undeclared`, `declaration_refused`) and writes nothing.
 */
final readonly class OnePieceSessionAdvance
{
    /** The longest run of imposed steps a request may take — `Procedure/Advance`'s own limit. */
    private const int LIMIT = 10000;

    public function __construct(
        private OnePieceEngine $engine,
        private OnePieceSessionState $states,
        private DecisionJournal $journal,
        private OnePiecePayments $payments,
    ) {
    }

    /** @throws SessionActionRefusedException */
    public function advance(GameSession $session): ?AdvancedStep
    {
        try {
            return $this->advanced($session);
        } catch (Undeclared|DeclarationRefused $exception) { // a session without a seed (ADR 0495)
            throw OnePieceCpuAnswer::declaration($exception);
        }
    }

    /**
     * @throws SessionActionRefusedException
     * @throws Undeclared|DeclarationRefused  a draw of a session without a seed, which its declaration does not hold
     */
    private function advanced(GameSession $session): ?AdvancedStep
    {
        $state = $this->states->latest($session)[1];
        $referee = $this->engine->referee($session);
        $step = $referee->step($state);
        if (null !== $step) {
            return $this->imposed($session, $referee, $state, $step);
        }
        if (null !== $state->outcome) {
            return null;
        }
        $pending = $state->pending ?? throw new SessionActionRefusedException(
            'No request is pending and the game is not over: the engine has not finished advancing.',
            'ADR 0364',
            OnePieceRefusal::EngineDefect->value,
        );
        $seat = self::seat($session, $pending->seat);

        return $seat->isHuman() ? null : $this->cpu($session, $referee, $state, $seat);
    }

    private function imposed(GameSession $session, Referee $referee, GameState $state, ImposedStep $step): AdvancedStep
    {
        $steps = [$step];
        $next = $step->state;
        while (0 < $state->turn && null !== ($more = $referee->step($next)) && count($steps) < self::LIMIT) {
            $steps[] = $more;
            $next = $more->state;
        }
        $snapshot = $this->written($session, $state, $next);
        $this->states->commit($session, $next);

        return new AdvancedStep(
            snapshot: $snapshot,
            actionId: 'imposed:' . $step->name(),
            kind: 'imposed',
            rule: $step->procedure->rule(),
            seatIndex: $next->pending->seat ?? $next->activeSeat ?? $next->firstPlayer ?? 0,
            detail: ['steps' => array_map(
                static fn (ImposedStep $one): array => ['procedure' => $one->name(), 'rule' => $one->procedure->rule()],
                $steps,
            )],
            endsTurn: $next->turn !== $state->turn,
        );
    }

    /** @throws SessionActionRefusedException */
    private function cpu(GameSession $session, Referee $referee, GameState $state, GameSessionSeat $seat): AdvancedStep
    {
        $index = $seat->getPosition();
        $policy = $this->policy($session, $seat);
        $game = new LiveGame($state);
        $offer = $referee->offer($game) ?? throw new \LogicException('A pending request has an offer.');
        $chance = StatePolicy::chance($state, $index);
        $againstCpu = !self::seat($session, 1 - $index)->isHuman(); // ADR 0481, point 2
        $decision = OnePieceCpuAnswer::answer($referee, $game, $offer, $policy, $chance, $againstCpu);
        $fact = $decision->fact();
        $after = StatePolicy::picked($decision->game->state, $decision->chance);
        $snapshot = $this->written($session, $state, $after);
        $row = OnePieceDecisionRow::of(
            $state,
            $fact,
            $decision->answers[0],
            SeatController::Cpu,
            $policy->name()->value,
            $offer,
            ['answers' => $decision->answers],
        );
        $this->journal->record($session, $snapshot, $row);
        $this->states->commit($session, $after);

        return new AdvancedStep(
            snapshot: $snapshot,
            actionId: $decision->answers[0],
            kind: $fact->kind->value,
            rule: $fact->kind->rule(),
            seatIndex: $index,
            decidedBy: $policy->name()->value,
            detail: $row->detail,
            endsTurn: $after->turn !== $state->turn,
        );
    }

    /**
     * The policy of a CPU seat: the declared one of a declared session ([above](#declaree)),
     * else the one its behaviour names.
     *
     * @throws SessionActionRefusedException
     */
    private function policy(GameSession $session, GameSessionSeat $seat): SeatPolicy
    {
        $declared = $this->engine->declared($session);
        if (null !== $declared) {
            return $declared->answers($seat->getPosition());
        }
        $name = PolicyName::tryFrom((string) $seat->getBehaviour());
        if (null === $name || PolicyName::Declared === $name) {
            throw new SessionActionRefusedException(
                sprintf(
                    'The CPU at seat %d plays "%s", which One Piece does not offer.',
                    $seat->getPosition(),
                    $seat->getBehaviour(),
                ),
                'ADR 0365',
                OnePieceRefusal::UnknownBehaviour->value,
            );
        }

        return $name->policy();
    }

    /**
     * The next snapshot, and the DON!! a human seat engaged ahead of any card carried onto it while its turn and Main
     * phase last ([`OnePiecePayments`](OnePiecePayments.php#d-avance), one-piece E5/4.29) — not flushed.
     */
    private function written(GameSession $session, GameState $before, GameState $after): GameSnapshot
    {
        $snapshot = $this->states->write($session, $after);
        $sequence = $snapshot->getSequence();
        $this->payments->carry($session, $sequence - 1, $sequence, $before, $after);

        return $snapshot;
    }

    private static function seat(GameSession $session, int $position): GameSessionSeat
    {
        foreach ($session->getSeats() as $seat) {
            if ($seat->getPosition() === $position) {
                return $seat;
            }
        }

        throw new \LogicException(sprintf('This session has no seat %d.', $position));
    }
}
