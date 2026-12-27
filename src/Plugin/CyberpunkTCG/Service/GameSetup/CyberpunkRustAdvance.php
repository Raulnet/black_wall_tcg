<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Service\GameSetup;

use App\Core\Session\AdvancedStep;
use App\Core\Session\Entity\GameSession;
use App\Core\Session\Entity\GameSessionSeat;
use App\Core\Session\Entity\GameSnapshot;
use App\Core\Session\Entity\SeatController;
use App\Core\Session\Exception\SessionActionRefusedException;
use App\Core\Session\Service\DecisionJournal;
use App\Core\Simulation\Native\NativeGameEngineFailed;

/**
 * `advance()` of a Cyberpunk session — ONE step per call (`GameSessionPlayInterface` `#un-pas`), cyberpunk E8/4.2,
 * E12/4.1.
 *
 * <a id="un-pas"></a>
 * From the latest snapshot ([`CyberpunkSessionState`](CyberpunkSessionState.php#reprendre)), in this order:
 *
 * 1. **an imposed step** (the route `advance`): one snapshot, **no** `session_decisions` line, `decidedBy` null; its
 *    `detail` is what the state forgets ([below](#le-detail));
 * 2. **a request open to a CPU seat**: its answer (the route `decide`), judged by the route `answer` like any gesture: a
 *    fact, one snapshot, one line (`controller: cpu`, `decided_by` the policy, the offer as alternatives);
 * 3. **a request open to a human seat, or the game ended** (1.13, 1.17, a concession included): nothing, `null` —
 *    `project()` says which.
 *
 * The step, the offer, the CPU's choice and its judgement are all asked to the service before anything is written. A CPU
 * answer its own offer refuses is a failure of the engine and throws.
 *
 * <a id="une-partie-declaree"></a>
 * **A session without a seed** (E12/4.4) is advanced the same way, its declaration sent with each question that draws or
 * decides; a CPU seat answers what it declares (`declared`), nothing when it declares no more — the position is reached —,
 * and a declared answer the offer refuses is a refused line and a `422` (`declaration_refused`).
 *
 * <a id="le-detail"></a>
 * **The `detail` of the step is what the projection of that rank serves**
 * ([`CyberpunkRustStep`](CyberpunkRustStep.php), E12/4.2), as the human seat sees it — the Core serves it as it is to
 * the caller of `/advance`, who holds that seat whenever the game has a human (`.agent/routing.md`), and the cards the CPU
 * drew would otherwise be named there —, asked once the rank is written and
 * empty when the service does not find the state stored. Nothing of it is stored.
 */
final readonly class CyberpunkRustAdvance
{
    public function __construct(
        private CyberpunkSessionState $states,
        private CyberpunkRustEngine $engine,
        private CyberpunkRustDeclarations $declarations,
        private DecisionJournal $journal,
        private CyberpunkRustStep $steps,
    ) {
    }

    public function advance(GameSession $session): ?AdvancedStep
    {
        $state = CyberpunkStatePayload::of($this->states->latestSnapshot($session));
        $declared = $this->declarations->of($session);
        $taken = $this->engine->advance($state, $declared);
        if (null !== $taken) {
            return $this->imposed($session, $state, ...$taken);
        }
        $offer = $this->engine->offer($state);
        if (null === $offer) {
            return 0 < $state->turn() || null !== $state->result() ? null : throw new SessionActionRefusedException(
                'No request is open, no step is to take, and the first turn has not begun.',
                '7.4',
                CyberpunkRefusal::EngineDefect->value,
            );
        }
        $seat = CyberpunkSeats::at($session, (int) $offer['request']['seat']);

        return $seat->isHuman() ? null : $this->cpu($session, $state, $offer, $seat, $declared);
    }

    /** @param array<string, mixed> $step */
    private function imposed(
        GameSession $session,
        CyberpunkStatePayload $before,
        array $step,
        CyberpunkStatePayload $after,
    ): AdvancedStep {
        $snapshot = $this->states->store($session, $after);
        $this->states->settle($session, $after);

        return new AdvancedStep(
            snapshot: $snapshot,
            actionId: 'imposed:' . $step['step'],
            kind: 'imposed',
            rule: implode(', ', $step['rules']),
            seatIndex: $step['seat'] ?? $after->firstPlayer() ?? 0,
            detail: $this->detail($session, $snapshot),
            endsTurn: $after->turn() !== $before->turn(),
        );
    }

    /**
     * @param array{request: array<string, mixed>, legalActions: list<array<string, mixed>>} $offer
     * @param array<string, mixed>|null                                                      $declared
     */
    private function cpu(
        GameSession $session,
        CyberpunkStatePayload $state,
        array $offer,
        GameSessionSeat $seat,
        ?array $declared,
    ): ?AdvancedStep {
        $index = $seat->getPosition();
        $decision = null === $declared
            ? $this->engine->decide($state, $index, (string) $seat->getBehaviour())
            : $this->engine->declared($state, $index, $declared, $this->declarations->answered($session, $index));
        if (null === $decision) {
            return null; // a declared game that declares no more answer for this seat: the position is reached
        }
        $answered = $this->engine->answer($state, $index, $decision['actionId'], $declared);
        if (null === $answered->state) {
            $this->refused($session, $offer, $decision, $answered, null !== $declared);
        }
        $snapshot = $this->states->store($session, $answered->state);
        $row = CyberpunkRustDecisionRow::accepted(
            $offer,
            $answered->fact,
            SeatController::Cpu,
            $decision['decidedBy'],
            $decision['scores'] ?? null,
        );
        $this->journal->record($session, $snapshot, $row);
        $this->states->settle($session, $answered->state);

        return new AdvancedStep(
            snapshot: $snapshot,
            actionId: $decision['actionId'],
            kind: $row->kind,
            rule: $row->rule,
            seatIndex: $index,
            decidedBy: $decision['decidedBy'],
            detail: $this->detail($session, $snapshot),
        );
    }

    /**
     * A declared answer the offer refuses: its line, then a `422`. A policy's: a failure of the engine.
     *
     * @param array{request: array<string, mixed>, legalActions: list<array<string, mixed>>} $offer
     * @param array{actionId: string, decidedBy: string}                                     $decision
     */
    private function refused(
        GameSession $session,
        array $offer,
        array $decision,
        CyberpunkRustAnswered $answered,
        bool $declared,
    ): never {
        if (!$declared) {
            throw new NativeGameEngineFailed(sprintf(
                'The CPU policy `%s` answered off its offer, nothing was written: %s',
                $decision['decidedBy'],
                $answered->reason,
            ));
        }
        $row = CyberpunkRustDecisionRow::refused(
            (int) $offer['request']['seat'],
            SeatController::Cpu,
            $offer,
            $decision['actionId'],
            $answered->rule,
            $decision['decidedBy'],
        );
        $code = CyberpunkRefusal::DeclarationRefused->value;
        $rank = $this->states->latestSnapshot($session)->getSequence();
        $this->journal->refuse($session, $rank, $row, $answered->reason, $code);
        $this->states->flush();

        throw new SessionActionRefusedException($answered->reason, $answered->rule, $code);
    }

    /** @return array<string, mixed> [the step as the human seat sees it](#le-detail) */
    private function detail(GameSession $session, GameSnapshot $snapshot): array
    {
        return $this->steps->of($session, $snapshot, CyberpunkSeats::human($session)) ?? [];
    }
}
