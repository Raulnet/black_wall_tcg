<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Service\GameSetup;

use App\Core\Session\Entity\DecisionOutcome;
use App\Core\Session\Entity\GameSession;
use App\Core\Session\Entity\GameSnapshot;
use App\Core\Session\Entity\SessionDecision;
use App\Core\Session\Exception\SessionActionRefusedException;
use App\Plugin\CyberpunkTCG\Game\Engine\Concession;
use App\Plugin\CyberpunkTCG\Game\Fact\Fact;
use App\Plugin\CyberpunkTCG\Game\State\GameState;
use App\Repository\GameSnapshotRepository;
use App\Repository\SessionDecisionRepository;

/**
 * `projection.step` — what wrote the rank read, rederived at every reading and never stored (cyberpunk E8/4.2).
 *
 * <a id="rederive"></a>
 * **What the state forgets — the two d20, the ranks of the draws — is rederived, not stored**: the chance of a game
 * is a pure function of its seed (or its declaration) and of `randomDraws` (fiche 2.1), so taking again the step of
 * the rank before (`Referee::advance()`) gives the same `StepTaken`, byte for byte. The contract of the state stays
 * 1.0 (`.agent/database.md`: « *on ne stocke que ce que rien ne redérive* ») and `GET /state?sequence=N` serves the
 * step of any rank, so the screen can play it again. The step taken again is checked against the stored state: it is
 * served only when it leaves exactly that state.
 *
 * Rank 0 is `origin`, a rank copied by `/rollback` is `rollback` (a rank taken back moves nothing), a rank an accepted
 * line wrote is that `answer` (`CyberpunkStepView`) or, for the line of a concession, `concession` (E8/4.6), every
 * other rank the imposed step that wrote it. `null` when
 * none of them leaves the state read — never a guess.
 *
 * **Read by a seat**, the step is masked by [`CyberpunkSeatMask::step()`](CyberpunkSeatMask.php#pas): what `/advance`
 * returned to that seat, byte for byte (`CyberpunkSessionAdvance#masque`).
 */
final readonly class CyberpunkStepReplay
{
    public function __construct(
        private GameSnapshotRepository $snapshots,
        private SessionDecisionRepository $decisions,
        private CyberpunkSessionEngine $engine,
        private CyberpunkCards $cards,
    ) {
    }

    /** @return array<string, mixed>|null */
    public function of(GameSession $session, GameSnapshot $snapshot, GameState $state, ?int $forSeat): ?array
    {
        $sequence = $snapshot->getSequence();
        if (0 === $sequence) {
            return ['kind' => 'origin'];
        }
        if (null !== $snapshot->getRolledBackFrom()) {
            return ['kind' => 'rollback', 'from' => $snapshot->getRolledBackFrom()];
        }
        $previous = $this->snapshots->findOneBySequence($session, $sequence - 1);
        if (null === $previous) {
            return null;
        }
        $before = CyberpunkSessionState::read($previous);
        $row = $this->row($snapshot);
        if (CyberpunkDecisionRow::CONCESSION === $row?->getKind()) {
            $view = self::conceded($row, $before, $state);
        } elseif (null !== $row) {
            $view = $this->answer($session, $row, $before, $state);
        } else {
            $view = $this->imposed($session, $before, $state);
        }
        if (null !== $view) {
            $view = CyberpunkDesignationNames::step($view, $before, $forSeat, $session, $this->cards);
        }
        if (null === $view || null === $forSeat) {
            return $view;
        }

        return CyberpunkSeatMask::step($view, $before, $state, $forSeat, $this->cards->abilities());
    }

    /**
     * The answer of the line, played again from the state before it (`Referee::answer()`): what it paid and the
     * effects it skipped are not stored either (E8/2.7). Served only when it leaves exactly the state read.
     *
     * @return array<string, mixed>|null
     */
    private function answer(GameSession $session, SessionDecision $row, GameState $before, GameState $state): ?array
    {
        $fact = Fact::fromArray((array) $row->getDetail()['fact']);
        try {
            $again = $this->engine->referee($session, $before)->answer($before, $fact->seat, $fact->action->id);
        } catch (SessionActionRefusedException) {
            return null;
        }
        if (null === $again->fact || $again->state->toArray() !== $state->toArray()) {
            return null;
        }

        return CyberpunkStepPowers::add(
            CyberpunkStepView::answer($fact, $row->getDecidedBy(), $before, $state, $again->paid, $again->skipped),
            $state,
            $this->cards->reader(),
            $before,
        );
    }

    /**
     * A rank a concession wrote ([`CyberpunkSessionConcede`](CyberpunkSessionConcede.php#concession)): the act taken
     * again from the state before it (`Engine\Concession::of()`), served only when it leaves exactly the state read.
     *
     * @return array<string, mixed>|null
     */
    private static function conceded(SessionDecision $row, GameState $before, GameState $state): ?array
    {
        try {
            $again = Concession::of($before, $row->getSeatIndex());
        } catch (\LogicException) {
            return null;
        }

        return $again->toArray() === $state->toArray()
            ? CyberpunkStepView::conceded($row->getSeatIndex(), $state)
            : null;
    }

    /** @return array<string, mixed>|null */
    private function imposed(GameSession $session, GameState $before, GameState $state): ?array
    {
        try {
            $step = $this->engine->referee($session, $before)->advance($before);
        } catch (SessionActionRefusedException) {
            return null; // a seedless session whose declaration is not found: nothing to take again
        }
        if (null === $step || $step->state->toArray() !== $state->toArray()) {
            return null;
        }

        return CyberpunkStepView::imposed($step, $before);
    }

    private function row(GameSnapshot $snapshot): ?SessionDecision
    {
        if (null === $snapshot->getId()) {
            return null;
        }

        return $this->decisions->findOneBy(['snapshot' => $snapshot, 'outcome' => DecisionOutcome::Accepted]);
    }
}
