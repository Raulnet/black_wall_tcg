<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Service\GameSetup\Step;

use App\Core\Session\Entity\DecisionOutcome;
use App\Core\Session\Entity\GameSession;
use App\Core\Session\Entity\GameSnapshot;
use App\Core\Session\Entity\SessionDecision;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\GameStateVersion;
use App\Plugin\OnePieceCardGame\Service\GameSetup\OnePieceEngine;
use App\Repository\GameSnapshotRepository;
use App\Repository\SessionDecisionRepository;

/**
 * `projection.step` (one-piece E5/4.6, ADR 0365 point 2): what wrote the rank read, and its moves in order —
 * recomputed at every reading, never stored.
 *
 * <a id="forme"></a>
 * `{sequence, kind, seat, moves}`, and `partial: true` when the moves are only the difference of two states
 * ([`StepMoves`](StepMoves.php)):
 *
 * - `kind`: the kind of the fact that wrote the rank (`choose_turn_order`, `mulligan`, `play_card`…, the journal
 *   line's), `imposed` for a step the rules imposed (no line — `AdvancedStep` is not stored, the kind of step is
 *   recognised in the two states), `origin` at rank 0, `rollback` for a rank copied by `/rollback`
 *   (`rolled_back_from`);
 * - `seat`: the fact's seat, null for every other kind;
 * - a declined `[Déclenchement]` is served `imposed`, with no seat, to every reader but the seat asked — what a simple
 *   damage's rank says ([`TriggerSteps`](TriggerSteps.php#secret), E5/4.26);
 * - `moves`: empty for `origin` and `rollback` — a rank taken back animates nothing.
 *
 * The previous rank is the snapshot of sequence − 1, the journal line the accepted one written for THIS snapshot,
 * both read through the Core's repositories without touching the Core. The power the Damage step compares is read by
 * the engine's reader (`OnePieceEngine::readers()`, [`StepMoves`](StepMoves.php#puissance), E5/4.16).
 */
final readonly class OnePieceStep
{
    public function __construct(
        private GameSnapshotRepository $snapshots,
        private SessionDecisionRepository $decisions,
        private OnePieceEngine $engine,
    ) {
    }

    /** @return array<string, mixed> */
    public function of(GameSession $session, GameSnapshot $snapshot, GameState $state, ?int $forSeat): array
    {
        $sequence = $snapshot->getSequence();
        if (0 === $sequence) {
            return self::frame($sequence, 'origin', null, []);
        }
        if (null !== $snapshot->getRolledBackFrom()) {
            return self::frame($sequence, 'rollback', null, []);
        }
        $previous = $this->snapshots->findOneBySequence($session, $sequence - 1)
            ?? throw new \LogicException(sprintf('Rank %d has no previous rank.', $sequence));
        $before = GameStateVersion::read($previous->getSchemaVersion(), $previous->getState());
        $row = $this->row($snapshot);
        $fact = null === $row ? null : StepFact::of($row);
        $moves = StepMoves::of($before, $state, $fact, $this->engine->readers()->power, $this->engine->texts());
        [$kind, $seat] = TriggerSteps::served($fact, $forSeat);
        $step = self::frame($sequence, $kind, $seat, $moves->served(new StepNames($forSeat)));

        return $moves->partial ? [...$step, 'partial' => true] : $step;
    }

    private function row(GameSnapshot $snapshot): ?SessionDecision
    {
        if (null === $snapshot->getId()) {
            return null;
        }

        return $this->decisions->findOneBy(['snapshot' => $snapshot, 'outcome' => DecisionOutcome::Accepted]);
    }

    /**
     * @param list<array<string, mixed>> $moves
     *
     * @return array{sequence: int, kind: string, seat: int|null, moves: list<array<string, mixed>>}
     */
    private static function frame(int $sequence, string $kind, ?int $seat, array $moves): array
    {
        return ['sequence' => $sequence, 'kind' => $kind, 'seat' => $seat, 'moves' => $moves];
    }
}
