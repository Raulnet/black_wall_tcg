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
 * **The older lines are asked by page** ([`#page`](#page), one-piece E5/4.34, ADR 0426): the same walk, from the rank
 * and past the lines a [`JournalCursor`](JournalCursor.php#curseur) names; every reading serves the cursor of the
 * page before it, `null` once the origin is reached.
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

    /** The lines of a page asked for when the reader scrolls up (one-piece E5/4.34, ADR 0426 — 20, option A). */
    public const int PAGE = 20;

    public function __construct(
        private GameSnapshotRepository $snapshots,
        private SessionDecisionRepository $decisions,
        private JournalText $text,
        private JournalCardNames $cards,
        private OnePieceEngine $engine,
    ) {
    }

    public function reading(GameSession $session, GameSnapshot $snapshot, GameState $state): JournalReading
    {
        return $this->walk($session, $snapshot, $state, 0, self::LIMIT);
    }

    /**
     * <a id="page"></a>
     * **A page** (one-piece E5/4.34): the `$size` lines that precede the `skip` most recent lines of the journal read
     * at rank `sequence`, the most recent last — the same walk as `reading()`, from the rank of the cursor: it reads
     * the snapshots of its own ranks (and of the lines it skips), never the rest of the game. `null` when the cursor
     * names no rank of this session.
     */
    public function page(GameSession $session, JournalCursor $cursor, int $size = self::PAGE): ?JournalReading
    {
        $snapshot = $this->snapshots->findOneBySequence($session, $cursor->sequence);
        if (null === $snapshot) {
            return null;
        }
        $state = GameStateVersion::read($snapshot->getSchemaVersion(), $snapshot->getState());
        $page = $this->walk($session, $snapshot, $state, $cursor->skip, $size);

        return new JournalReading($page->lines, $page->snapshotsRead + 1, $page->before);
    }

    /**
     * The lines of a reading as served: each card named in the language served, each sentence translated.
     *
     * @return list<array<string, mixed>>
     */
    public function served(GameSession $session, JournalReading $reading): array
    {
        $lines = $reading->lines;
        $game = $session->getGame();
        if (null !== $game) {
            $lines = $this->cards->named($game, $lines, $this->text->locale());
        }

        return array_map($this->text->line(...), $lines);
    }

    /**
     * The walk back from `$snapshot` ([`#lecture`](#lecture)) until it holds `$skip + $size` lines or reaches the
     * origin; the `$skip` most recent are dropped, the `$size` before them kept.
     */
    private function walk(
        GameSession $session,
        GameSnapshot $snapshot,
        GameState $state,
        int $skip,
        int $size,
    ): JournalReading {
        $names = self::names($session);
        $lines = [];
        $read = 0;
        while (0 !== $snapshot->getSequence() && count($lines) < $skip + $size) {
            $copied = $snapshot->getRolledBackFrom();
            $previous = $this->rank($session, $copied ?? $snapshot->getSequence() - 1);
            ++$read;
            $before = GameStateVersion::read($previous->getSchemaVersion(), $previous->getState());
            if (null === $copied) {
                $row = $this->row($snapshot);
                $fact = null === $row ? null : StepFact::of($row);
                $moves = StepMoves::of($before, $state, $fact, $this->engine->readers()->power, $this->engine->texts());
                $written = RankLines::of($snapshot->getSequence(), $before, $moves, $fact, $names, $state);
                $lines = [...$written, ...$lines];
            }
            [$snapshot, $state] = [$previous, $before];
        }
        $kept = array_slice($lines, 0, max(0, count($lines) - $skip));
        $served = array_slice($kept, -$size);
        $older = 0 !== $snapshot->getSequence() || count($kept) > count($served);

        return new JournalReading($served, $read, $older ? self::cursor($lines, count($kept) - count($served)) : null);
    }

    /**
     * The cursor of the page before ([`JournalCursor`](JournalCursor.php#curseur)): the rank of the oldest line
     * served, and how many lines of that rank are already served — or skipped, which a reader holds as well.
     *
     * @param list<JournalEntry> $lines every line the walk recomposed, oldest first
     */
    private static function cursor(array $lines, int $oldest): ?JournalCursor
    {
        if (!isset($lines[$oldest])) {
            return null;
        }
        $sequence = $lines[$oldest]->sequence;
        $held = 0;
        for ($index = $oldest; isset($lines[$index]) && $lines[$index]->sequence === $sequence; ++$index) {
            ++$held;
        }

        return new JournalCursor($sequence, $held);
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
