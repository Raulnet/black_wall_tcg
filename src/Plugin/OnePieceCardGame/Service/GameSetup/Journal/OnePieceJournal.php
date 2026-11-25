<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Service\GameSetup\Journal;

use App\Core\Session\Entity\DecisionOutcome;
use App\Core\Session\Entity\GameSession;
use App\Core\Session\Entity\GameSnapshot;
use App\Core\Session\Entity\SessionDecision;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\GameStateVersion;
use App\Plugin\OnePieceCardGame\Service\GameSetup\OnePieceEngine;
use App\Plugin\OnePieceCardGame\Service\GameSetup\Step\StepFact;
use App\Plugin\OnePieceCardGame\Service\GameSetup\Step\StepMoves;
use App\Repository\GameSnapshotRepository;
use App\Repository\SessionDecisionRepository;

/**
 * `projection.journal` (one-piece E5/4.7, ADR 0371): the last lines of the light journal up to the rank read, the most
 * recent last — recomposed at every reading, in the language served, never stored.
 *
 * <a id="lecture"></a>
 * **A reading walks back from the rank read**, rank by rank, each rank's lines computed from the previous rank's state,
 * its own and its accepted journal line ([`RankLines`](RankLines.php)), and stops as soon as it holds `LIMIT` lines or
 * reaches the origin: a rank may write several lines or none, so the bound is on the LINES, and the number of ranks
 * read follows from it — measured in the fiche.
 *
 * **A line that names a card carries its number**, and its name in the language served is added at this reading
 * ([`JournalCardNames`](JournalCardNames.php#cardname), E5/4.10) — as the subject, never stored.
 *
 * <a id="retour-arriere"></a>
 * **A rank copied by `/rollback` writes no line, and the walk continues from the rank it copies**
 * (`rolled_back_from`): after a rollback the journal is the one of the rank taken back — the ranks given up are not
 * read, and no line is served twice.
 */
final readonly class OnePieceJournal
{
    /** The lines the board's panel shows (six in the design). */
    public const int LIMIT = 6;

    public function __construct(
        private GameSnapshotRepository $snapshots,
        private SessionDecisionRepository $decisions,
        private JournalText $text,
        private JournalCardNames $cards,
        private OnePieceEngine $engine,
    ) {
    }

    /** @return list<array<string, mixed>> */
    public function of(GameSession $session, GameSnapshot $snapshot, GameState $state): array
    {
        $lines = $this->reading($session, $snapshot, $state)->lines;
        $game = $session->getGame();
        if (null !== $game) {
            $lines = $this->cards->named($game, $lines, $this->text->locale());
        }

        return array_map($this->text->line(...), $lines);
    }

    public function reading(GameSession $session, GameSnapshot $snapshot, GameState $state): JournalReading
    {
        $names = self::names($session);
        $lines = [];
        $read = 0;
        while (0 !== $snapshot->getSequence() && count($lines) < self::LIMIT) {
            $copied = $snapshot->getRolledBackFrom();
            $previous = $this->rank($session, $copied ?? $snapshot->getSequence() - 1);
            ++$read;
            $before = GameStateVersion::read($previous->getSchemaVersion(), $previous->getState());
            if (null === $copied) {
                $row = $this->row($snapshot);
                $fact = null === $row ? null : StepFact::of($row);
                $moves = StepMoves::of($before, $state, $fact, $this->engine->readers()->power);
                $written = RankLines::of($snapshot->getSequence(), $before, $moves, $fact, $names, $state);
                $lines = [...$written, ...$lines];
            }
            [$snapshot, $state] = [$previous, $before];
        }

        return new JournalReading(array_slice($lines, -self::LIMIT), $read);
    }

    private function rank(GameSession $session, int $sequence): GameSnapshot
    {
        return $this->snapshots->findOneBySequence($session, $sequence)
            ?? throw new \LogicException(sprintf('The journal reads rank %d, which does not exist.', $sequence));
    }

    private function row(GameSnapshot $snapshot): ?SessionDecision
    {
        if (null === $snapshot->getId()) {
            return null;
        }

        return $this->decisions->findOneBy(['snapshot' => $snapshot, 'outcome' => DecisionOutcome::Accepted]);
    }

    /**
     * The subject of each seat (option A, validated by Raulnet 2026-11-24): the name the game carries for it — the name
     * given at creation —, else `Player 1` / `Player 2`. The same for both seats and a spectator.
     *
     * @return array<int, string>
     */
    private static function names(GameSession $session): array
    {
        $names = [0 => 'Player 1', 1 => 'Player 2'];
        foreach ($session->getSeats() as $seat) {
            $names[$seat->getPosition()] = $seat->getDisplayName() ?? sprintf('Player %d', $seat->getPosition() + 1);
        }

        return $names;
    }
}
