<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Service\Native;

use App\Core\Session\Entity\GameSession;
use App\Core\Session\Entity\GameSessionSeat;
use App\Core\Session\Entity\GameSnapshot;
use App\Core\Session\Entity\SeatController;
use App\Core\Session\Entity\SessionDecision;
use App\Core\Session\Service\DiscardedDecisionJournal;
use App\Plugin\CyberpunkTCG\Game\Declared\Declaration;
use App\Plugin\CyberpunkTCG\Game\Engine\Referee;
use App\Plugin\CyberpunkTCG\Game\Fact\FactLog;
use App\Plugin\CyberpunkTCG\Game\Request\Offer;
use App\Plugin\CyberpunkTCG\Game\State\GameState;
use App\Plugin\CyberpunkTCG\Game\State\GameStateVersion;
use App\Plugin\CyberpunkTCG\Service\GameSetup\CyberpunkCards;
use App\Plugin\CyberpunkTCG\Service\GameSetup\CyberpunkDecisionRow;
use App\Plugin\CyberpunkTCG\Service\GameSetup\CyberpunkJournal;
use App\Plugin\CyberpunkTCG\Service\GameSetup\CyberpunkJournalSteps;
use App\Plugin\CyberpunkTCG\Service\GameSetup\CyberpunkProjection;
use App\Plugin\CyberpunkTCG\Service\GameSetup\CyberpunkSeatNames;
use App\Plugin\CyberpunkTCG\Service\GameSetup\CyberpunkSeats;
use App\Plugin\CyberpunkTCG\Service\GameSetup\CyberpunkSessionEngine;
use App\Plugin\CyberpunkTCG\Service\GameSetup\CyberpunkStepReplay;

/**
 * One game of the corpus, seen by its seats — cyberpunk E12/1.3.
 *
 * <a id="la-partie-en-memoire"></a>
 * **The session is one the database never held**: its seats, a snapshot per rank (one per imposed step and per answer,
 * as `CyberpunkSessionState::write()` writes them) and a line per answer (`CyberpunkDecisionRow::of()`), the entities
 * of the Core, read through three readers in memory. `CyberpunkProjection` and `CyberpunkJournal` are THE classes of
 * the screen, unchanged: the corpus calls them, it computes nothing of a view.
 */
final readonly class NativeViewGame
{
    private CyberpunkProjection $projection;
    private CyberpunkJournal $journal;
    public MemoryDecisions $decisions;

    /** @param array<int, SessionDecision> $lines the line of each rank an answer wrote */
    private function __construct(
        public GameSession $session,
        public MemorySnapshots $snapshots,
        private array $lines,
        ?Declaration $declaration,
        CyberpunkCards $cards,
        public int $last,
    ) {
        $this->decisions = $decisions = new MemoryDecisions($lines);
        $engine = new CyberpunkSessionEngine($snapshots, new MemoryDeclarations($declaration), $cards);
        $this->projection = new CyberpunkProjection(
            new CyberpunkStepReplay($snapshots, $decisions, $engine, $cards),
            $cards,
            new CyberpunkJournalSteps($snapshots, $decisions, $engine),
        );
        $this->journal = new CyberpunkJournal($snapshots, $cards);
    }

    /**
     * The game of the log played again up to its rank `$last`.
     *
     * @param array{0: GameSessionSeat, 1: GameSessionSeat} $seats
     * @param \Closure(Offer): ?string                      $decidedBy who answers the offer, `null` for a human
     */
    public static function play(
        Referee $referee,
        FactLog $log,
        int $last,
        array $seats,
        ?Declaration $declaration,
        CyberpunkCards $cards,
        \Closure $decidedBy,
    ): self {
        $session = (new GameSession())->setRngSeed($log->origin->seed);
        array_map($session->addSeat(...), $seats);
        $journal = new DiscardedDecisionJournal();
        $state = $log->origin;
        $ranks = [self::snapshot($session, $state, 0)];
        $lines = [];
        for ($rank = 1; $rank <= $last; ++$rank) {
            $step = $referee->advance($state);
            if (null !== $step) {
                $state = $step->state;
                $ranks[] = self::snapshot($session, $state, $rank);
                continue;
            }
            $offer = $referee->offer($state);
            $fact = $log->facts[\count($lines)] ?? null;
            if (null === $offer || null === $fact) {
                throw new \LogicException(sprintf('Rank %d: nothing to play.', $rank));
            }
            $state = $referee->answer($state, $fact->seat, $fact->action->id)->state;
            $ranks[] = $snapshot = self::snapshot($session, $state, $rank);
            $controller = $seats[$fact->seat]->getController();
            $line = CyberpunkDecisionRow::of($fact, $offer, $controller, $decidedBy($offer));
            $lines[$rank] = $journal->record($session, $snapshot, $line);
        }

        return new self($session, new MemorySnapshots($ranks), $lines, $declaration, $cards, $last);
    }

    public static function seat(int $position, SeatController $controller, ?string $name): GameSessionSeat
    {
        return (new GameSessionSeat())->setPosition($position)->setController($controller)->setDisplayName($name);
    }

    /** @return list<array{name: string, controller: string}> who sits, as the views name them */
    public function seats(): array
    {
        $names = CyberpunkSeatNames::of($this->session);

        return array_map(fn (int $position): array => [
            'name' => $names[$position],
            'controller' => CyberpunkSeats::at($this->session, $position)->getController()->value,
        ], [0, 1]);
    }

    /** @return array<string, mixed> the state of a rank, as its snapshot holds it */
    public function state(int $rank): array
    {
        return $this->snapshots->rank($rank)->getState();
    }

    /**
     * `CyberpunkProjection::project()` for a seat, or for no seat (`null`: the state whole), its `journalSteps` being
     * the lines of THIS rank only ([the window](MemorySnapshots.php#la-fenetre)): those of a whole game are the lines
     * of its ranks, one after the other (`steps()`).
     *
     * @return array<string, mixed>
     */
    public function view(int $rank, ?int $seat): array
    {
        $this->snapshots->from($rank - 1);

        return $this->projection->project($this->session, $this->snapshots->rank($rank), $seat);
    }

    /** @return list<array<string, mixed>> the imposed steps of the whole game, as its last rank serves them */
    public function steps(int $seat): array
    {
        $this->snapshots->from(0);

        return $this->projection->project($this->session, $this->snapshots->rank($this->last), $seat)['journalSteps'];
    }

    /**
     * <a id="les-lignes"></a>
     * The lines stored, as `GameSessionJournalController::describe()` hands them to the plugin — but for `at`, the
     * hour a line was written, which no engine can give again and which the plugin copies without reading it.
     *
     * @return list<array<string, mixed>>
     */
    public function rows(): array
    {
        return array_values(array_map(static fn (SessionDecision $line): array => [
            'sequence' => $line->getSequence(),
            'seat' => $line->getSeatIndex(),
            'controller' => $line->getController()->value,
            'kind' => $line->getKind(),
            'rule' => $line->getRule(),
            'actionId' => $line->getActionId(),
            'decidedBy' => $line->getDecidedBy(),
            'alternatives' => $line->getAlternatives(),
            'detail' => $line->getDetail(),
            'outcome' => $line->getOutcome()->value,
            'refusedReason' => $line->getRefusedReason(),
            'refusedCode' => $line->getRefusedCode(),
        ], $this->lines));
    }

    /** @return list<array<string, mixed>> the journal `CyberpunkJournal::serve()` gives this seat, or no seat */
    public function journal(?int $seat): array
    {
        $this->snapshots->from(0);

        return $this->journal->serve($this->session, $this->rows(), $seat);
    }

    private static function snapshot(GameSession $session, GameState $state, int $rank): GameSnapshot
    {
        $snapshot = (new GameSnapshot())
            ->setSession($session)
            ->setSequence($rank)
            ->setState($state->toArray())
            ->setSchemaVersion(GameStateVersion::CURRENT);
        // the projection asks a snapshot whether it was stored before looking for its line
        (new \ReflectionProperty(GameSnapshot::class, 'id'))->setValue($snapshot, $rank + 1);

        return $snapshot;
    }
}
