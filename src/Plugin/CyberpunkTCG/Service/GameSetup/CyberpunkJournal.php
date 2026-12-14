<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Service\GameSetup;

use App\Core\Session\Entity\GameSession;
use App\Core\Session\Entity\GameSnapshot;
use App\Plugin\CyberpunkTCG\Game\State\GameState;
use App\Repository\GameSnapshotRepository;

/**
 * <a id="le-journal-par-siege"></a>
 * **The journal of a Cyberpunk game served to ONE seat** — cyberpunk E9/4.3, ADR 0730: each line of
 * `session_decisions`, as the Core describes it, [masked for that seat](CyberpunkJournalLine.php#masque) and given its
 * [sentence](CyberpunkJournalText.php#phrases). Nothing is written: the journal stored stays whole, the mask is a
 * reading, rederived each time from the snapshots around each line ([a line](CyberpunkJournalSight.php#une-ligne)).
 * `$forSeat` `null` is a caller who is no seat: every line served whole, sentence included (ADR 0683).
 *
 * **Not yet reached by `GET /journal`**: the Core's route crosses no plugin, and the contract that would let it hand
 * its lines here with the reader's seat is the Core's to decide (cyberpunk E9/4.3, « Livrée »). `serve()` has the
 * shape that contract would call.
 */
final readonly class CyberpunkJournal
{
    public function __construct(private GameSnapshotRepository $snapshots, private CyberpunkCards $cards)
    {
    }

    /**
     * @param list<array<string, mixed>> $rows the lines in the order of the journal, as the Core describes them
     *
     * @return list<array<string, mixed>>
     */
    public function serve(GameSession $session, array $rows, ?int $forSeat): array
    {
        /** @var array<int, GameSnapshot> $snapshots */
        $snapshots = [];
        foreach ($this->snapshots->findBy(['session' => $session]) as $snapshot) {
            $snapshots[$snapshot->getSequence()] = $snapshot;
        }
        /** @var array<int, GameState> $states */
        $states = [];
        $read = static function (int $sequence) use ($snapshots, &$states): ?GameState {
            if (!isset($states[$sequence]) && isset($snapshots[$sequence])) {
                $states[$sequence] = CyberpunkSessionState::read($snapshots[$sequence]);
            }

            return $states[$sequence] ?? null;
        };
        $abilities = $this->cards->abilities();
        $corpus = $this->cards->corpus();

        return array_map(static function (array $row) use ($read, $forSeat, $abilities, $corpus): array {
            $sequence = (int) $row['sequence'];
            $after = $read($sequence);
            if (null === $after) {
                return $row; // a line without its rank: nothing to read it against, never the case in a game
            }
            $before = 'accepted' === $row['outcome'] ? ($read($sequence - 1) ?? $after) : $after;
            $sight = CyberpunkJournalSight::of($before, $after, $forSeat, $abilities, $corpus);

            return CyberpunkJournalLine::serve($row, $sight, $abilities, $corpus);
        }, $rows);
    }
}
