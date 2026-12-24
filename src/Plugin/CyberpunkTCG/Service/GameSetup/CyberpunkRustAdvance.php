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
 * `advance()` of a Cyberpunk session the Rust engine plays — cyberpunk E12/4.1:
 * [one step per call](CyberpunkSessionAdvance.php#un-pas), in the same order, with the same snapshot and the same line,
 * the imposed step, the offer, the CPU's choice and its judgement all asked to the service before anything is written.
 *
 * <a id="le-detail"></a>
 * **The `detail` of the step is still written by PHP**: it is what the projection of that rank serves
 * ([`CyberpunkStepReplay`](CyberpunkStepReplay.php#rederive)), taken again from the two states stored, and empty when PHP
 * does not find the state the Rust left. The route `step` replaces it (E12/4.2); nothing of it is stored.
 */
final readonly class CyberpunkRustAdvance
{
    public function __construct(
        private CyberpunkSessionState $states,
        private CyberpunkRustEngine $engine,
        private DecisionJournal $journal,
        private CyberpunkStepReplay $steps,
    ) {
    }

    public function advance(GameSession $session): ?AdvancedStep
    {
        $state = CyberpunkStatePayload::of($this->states->latestSnapshot($session));
        $taken = $this->engine->advance($state);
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

        return $seat->isHuman() ? null : $this->cpu($session, $state, $offer, $seat);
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

    /** @param array{request: array<string, mixed>, legalActions: list<array<string, mixed>>} $offer */
    private function cpu(
        GameSession $session,
        CyberpunkStatePayload $state,
        array $offer,
        GameSessionSeat $seat,
    ): AdvancedStep {
        $index = $seat->getPosition();
        $decision = $this->engine->decide($state, $index, (string) $seat->getBehaviour());
        $answered = $this->engine->answer($state, $index, $decision['actionId']);
        if (null === $answered->state) {
            throw new NativeGameEngineFailed(sprintf(
                'The CPU policy `%s` answered off its offer, nothing was written: %s',
                $decision['decidedBy'],
                $answered->reason,
            ));
        }
        $snapshot = $this->states->store($session, $answered->state);
        $row = CyberpunkRustDecisionRow::accepted($offer, $answered->fact, SeatController::Cpu, $decision['decidedBy']);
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

    /** @return array<string, mixed> [the step as the human seat sees it](#le-detail) */
    private function detail(GameSession $session, GameSnapshot $snapshot): array
    {
        $state = CyberpunkSessionState::read($snapshot);

        return $this->steps->of($session, $snapshot, $state, CyberpunkSeats::human($session)) ?? [];
    }
}
