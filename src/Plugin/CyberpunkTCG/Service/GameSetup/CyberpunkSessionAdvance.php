<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Service\GameSetup;

use App\Core\Session\AdvancedStep;
use App\Core\Session\Entity\GameSession;
use App\Core\Session\Entity\GameSessionSeat;
use App\Core\Session\Entity\SeatController;
use App\Core\Session\Exception\SessionActionRefusedException;
use App\Core\Session\Service\DecisionJournal;
use App\Plugin\CyberpunkTCG\Game\Chance\RefusedDraw;
use App\Plugin\CyberpunkTCG\Game\Chance\UndeclaredDraw;
use App\Plugin\CyberpunkTCG\Game\Declared\DeclaredAnswers;
use App\Plugin\CyberpunkTCG\Game\Engine\Referee;
use App\Plugin\CyberpunkTCG\Game\Engine\StepTaken;
use App\Plugin\CyberpunkTCG\Game\Policy\CpuBehaviour;
use App\Plugin\CyberpunkTCG\Game\Policy\NoPolicyForRequest;
use App\Plugin\CyberpunkTCG\Game\Policy\UnknownCpuBehaviour;
use App\Plugin\CyberpunkTCG\Game\Request\ActionVerdict;
use App\Plugin\CyberpunkTCG\Game\Request\Offer;
use App\Plugin\CyberpunkTCG\Game\State\GameState;

/**
 * `advance()` of a Cyberpunk session — ONE step per call (`GameSessionPlayInterface` `#un-pas`), cyberpunk E8/4.2.
 *
 * <a id="un-pas"></a>
 * From the latest snapshot ([`CyberpunkSessionState`](CyberpunkSessionState.php#reprendre)), in this order:
 *
 * 1. **an imposed step** (`Referee::advance()`, not `settle()`): one snapshot, **no** `session_decisions` line,
 *    `decidedBy` null; its `detail` is what the state forgets ([`CyberpunkStepView`](CyberpunkStepView.php#forme));
 * 2. **a request open to a CPU seat**: its answer — the declared one for a seedless session
 *    ([the branching point](CyberpunkSessionDeclarations.php#le-branchement), `declared`), otherwise
 *    `CpuBehaviour::fromName($behaviour)->profile()->answer($offer)` — judged by `Referee::answer()` like any
 *    gesture:
 *    a fact, one snapshot, one line (`controller: cpu`, `decided_by` the policy, the offer as alternatives);
 * 3. **a request open to a human seat, or the game ended** (1.13, 1.17, a concession during the setup included):
 *    nothing, `null` — `project()` says which.
 *    Every request of the turn is played since E8/2.10
 *    ([ce qui se joue](../../Game/Turn/TurnAnswers.php#ce-qui-se-joue)): a CPU seat is asked the Main Phase too, and
 *    `baseline` plays its turn one answer per call, `pass_turn` last.
 *
 * A CPU answer its own offer refuses is a defect of the engine and throws; a declared answer the offer refuses is a
 * refused line and a `422` (`declaration_refused`).
 *
 * <a id="masque"></a>
 * **The `detail` of a step is masked for the human seat of the session** (fiche 4.3,
 * [`CyberpunkSeatMask::step()`](CyberpunkSeatMask.php#pas)): the Core serves it as it is to the caller of `/advance`,
 * who holds that seat whenever the game has a human (`.agent/routing.md`), and the cards the CPU drew would otherwise
 * be named there. A game without a human keeps it whole, as its projection without a seat does.
 */
final readonly class CyberpunkSessionAdvance
{
    public function __construct(
        private CyberpunkSessionState $states,
        private CyberpunkSessionEngine $engine,
        private CyberpunkFacts $facts,
        private DecisionJournal $journal,
        private CyberpunkCards $cards,
    ) {
    }

    public function advance(GameSession $session): ?AdvancedStep
    {
        try {
            return $this->advanced($session);
        } catch (UndeclaredDraw|RefusedDraw $draw) {
            throw new SessionActionRefusedException(
                $draw->getMessage(),
                'ADR 0665',
                CyberpunkRefusal::Undeclared->value,
            );
        }
    }

    private function advanced(GameSession $session): ?AdvancedStep
    {
        [, $state] = $this->states->latest($session);
        $referee = $this->engine->referee($session, $state);
        $step = $referee->advance($state);
        if (null !== $step) {
            return $this->imposed($session, $state, $step);
        }
        $offer = $referee->offer($state);
        if (null === $offer) {
            return 0 < $state->turn || null !== $state->result ? null : throw new SessionActionRefusedException(
                'No request is open, no step is to take, and the first turn has not begun.',
                '7.4',
                CyberpunkRefusal::EngineDefect->value,
            );
        }
        $seat = CyberpunkSeats::at($session, $offer->request->seat);

        return $seat->isHuman() ? null : $this->cpu($session, $referee, $state, $offer, $seat);
    }

    private function imposed(GameSession $session, GameState $state, StepTaken $step): AdvancedStep
    {
        $snapshot = $this->states->write($session, $step->state);
        $this->states->commit($session, $step->state);

        return new AdvancedStep(
            snapshot: $snapshot,
            actionId: 'imposed:' . $step->step->value,
            kind: 'imposed',
            rule: implode(', ', $step->step->rules()),
            seatIndex: $step->seat ?? $step->state->firstPlayer ?? 0,
            detail: $this->seen($session, CyberpunkStepView::imposed($step, $state), $state, $step->state),
            endsTurn: $step->state->turn !== $state->turn,
        );
    }

    private function cpu(
        GameSession $session,
        Referee $referee,
        GameState $state,
        Offer $offer,
        GameSessionSeat $seat,
    ): ?AdvancedStep {
        $choice = $this->choose($session, $state, $offer, $seat);
        if (null === $choice) {
            return null; // a declared game that declares no more answer for this seat: the position is reached
        }
        [$actionId, $decidedBy] = $choice;
        $index = $seat->getPosition();
        $answer = $referee->answer($state, $index, $actionId);
        $fact = $answer->fact ?? $this->refused($session, $offer, $actionId, $decidedBy, $answer->verdict);
        $snapshot = $this->states->write($session, $answer->state);
        $row = CyberpunkDecisionRow::of($fact, $offer, SeatController::Cpu, $decidedBy);
        $this->journal->record($session, $snapshot, $row);
        $this->states->commit($session, $answer->state);

        return new AdvancedStep(
            snapshot: $snapshot,
            actionId: $actionId,
            kind: $fact->kind->value,
            rule: $fact->rule(),
            seatIndex: $index,
            decidedBy: $decidedBy,
            detail: $this->seen(
                $session,
                CyberpunkStepPowers::add(CyberpunkStepView::answer(
                    $fact,
                    $decidedBy,
                    $state,
                    $answer->state,
                    $answer->paid,
                    $answer->skipped,
                ), $answer->state, $this->cards->reader(), $state),
                $state,
                $answer->state,
            ),
        );
    }

    /**
     * [The step as the human seat sees it](#masque), whole without one.
     *
     * @param array<string, mixed> $view
     *
     * @return array<string, mixed>
     */
    private function seen(GameSession $session, array $view, GameState $before, GameState $after): array
    {
        $human = CyberpunkSeats::human($session);
        $view = CyberpunkDesignationNames::step($view, $before, $human, $session, $this->cards);

        return null === $human ? $view : CyberpunkSeatMask::step($view, $before, $after, $human, $this->cards->abilities());
    }

    /** @return array{0: string, 1: string}|null the action and who decided it, `null` when nothing is declared */
    private function choose(GameSession $session, GameState $state, Offer $offer, GameSessionSeat $seat): ?array
    {
        $declared = $this->engine->declaredAnswers($session, $state);
        if (null !== $declared) {
            $log = $this->facts->of($session, $this->engine->origin($session));
            $actionId = $declared->next($log, $seat->getPosition());

            return null === $actionId ? null : [$actionId, DeclaredAnswers::DECIDED_BY];
        }
        try {
            $answer = CpuBehaviour::fromName((string) $seat->getBehaviour())->profile()->answer($offer);
        } catch (UnknownCpuBehaviour $unknown) {
            throw new SessionActionRefusedException(
                sprintf('The CPU at seat %d: %s', $seat->getPosition(), $unknown->getMessage()),
                'ADR 0663',
                CyberpunkRefusal::UnknownBehaviour->value,
            );
        } catch (NoPolicyForRequest $none) {
            throw new SessionActionRefusedException(
                $none->getMessage(),
                $offer->request->kind->rule(),
                CyberpunkRefusal::NoPolicy->value,
            );
        }

        return [$answer->actionId, $answer->decidedBy];
    }

    /** A declared answer the offer refuses: its line, then a `422`. A policy's: a defect of the engine. */
    private function refused(
        GameSession $session,
        Offer $offer,
        string $actionId,
        string $decidedBy,
        ActionVerdict $verdict,
    ): never {
        $reason = (string) $verdict->reason;
        if (DeclaredAnswers::DECIDED_BY !== $decidedBy) {
            throw new \LogicException(sprintf('The CPU policy `%s` answered off its offer: %s', $decidedBy, $reason));
        }
        [$latest] = $this->states->latest($session);
        $row = CyberpunkDecisionRow::refused(
            $offer->request->seat,
            SeatController::Cpu,
            $offer,
            $actionId,
            (string) $verdict->rule,
            $decidedBy,
        );
        $code = CyberpunkRefusal::DeclarationRefused->value;
        $this->journal->refuse($session, $latest->getSequence(), $row, $reason, $code);
        $this->states->flush();

        throw new SessionActionRefusedException($reason, (string) $verdict->rule, $code);
    }
}
