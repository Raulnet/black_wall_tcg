<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Service\GameSetup;

use App\Core\Session\Entity\GameSession;
use App\Core\Session\Entity\GameSnapshot;
use App\Repository\GameSnapshotRepository;
use App\Repository\SessionDecisionRepository;

/**
 * <a id="les-pas-imposes"></a>
 * **`projection.journalSteps` — the lines of the imposed steps, up to the rank read** (cyberpunk E9/5.24.2, ADR 0835,
 * E12/4.2): the shuffles, the draws, the d20 of the setup and the Ready Step, recomposed from the snapshots and never
 * stored. **No line is written in `session_decisions`**: an imposed step is no decision (`.agent/database.md`); the
 * decisions stay served by `GET /journal`, and the screen ranges both by rank.
 *
 * **The walk goes back from the rank read to the origin**, a rank copied by `/rollback` jumping to the rank it copies: the
 * ranks given up are not read. [The window](CyberpunkRustJournalWindow.php#une-fenetre) asks the service for the imposed
 * ranks never read.
 *
 * Each line is `{sequence, seat, name, turn, step, text}`: the rank of the step, the seat it is about (`null` for both,
 * `name` then `null`), its [name](CyberpunkSeatNames.php#le-nom), the turn of the state it left, the step and its sentence
 * in French (`document/engine/http.md#journal`). **A line is a count, never a card**: nothing in it is hidden to a seat.
 * The lines are the same for every reader; the name of the seat is written at each reading.
 */
final readonly class CyberpunkRustJournalSteps
{
    public function __construct(
        private GameSnapshotRepository $snapshots,
        private SessionDecisionRepository $decisions,
        private CyberpunkRustReader $reader,
        private CyberpunkRustJournalWindow $window,
    ) {
    }

    /** @return list<array{sequence: int, seat: int|null, name: string|null, turn: int, step: string, text: string}> */
    public function of(GameSession $session, GameSnapshot $snapshot): array
    {
        $ranks = $this->snapshots->ranksOf($session);
        $stamps = CyberpunkRustJournalWindow::stamps($ranks);
        $copied = array_column($ranks, 'rolledBackFrom', 'sequence');
        $asked = [];
        foreach ($this->imposed($session, $copied, $snapshot->getSequence()) as $rank) {
            $asked[$stamps[$rank]] = $rank;
        }
        $read = function (array $states, array $keys) use ($session, $asked): array {
            $lines = array_fill_keys($keys, []);
            $stamps = array_flip($asked);
            $ranks = array_values(array_map(static fn (string $key): int => $asked[$key], $keys));
            foreach ($this->reader->journal($session, $states, [], $ranks, null)['steps'] as $line) {
                $lines[$stamps[$line['sequence']]][] = $line;
            }

            return $lines;
        };
        $lines = $this->window->lines($session, 'steps', $asked, $read);
        $names = CyberpunkSeatNames::of($session);
        $served = [];
        foreach (array_keys($asked) as $key) {
            foreach ($lines[$key] as $line) {
                $served[] = [
                    'sequence' => $line['sequence'],
                    'seat' => $line['seat'],
                    'name' => null === $line['seat'] ? null : ($names[$line['seat']] ?? null),
                    'turn' => $line['turn'],
                    'step' => $line['step'],
                    'text' => $line['text'],
                ];
            }
        }

        return $served;
    }

    /**
     * @param array<int, int|null> $copied the rank each rank copies, `null` for a rank played
     *
     * @return list<int> the ranks a rule wrote on the line of the rank `$from`, from the origin
     */
    private function imposed(GameSession $session, array $copied, int $from): array
    {
        $answered = array_flip($this->decisions->writtenRanks($session));
        $imposed = [];
        for ($rank = $from; 0 < $rank; $rank = $copied[$rank] ?? $rank - 1) {
            if (!\array_key_exists($copied[$rank] ?? $rank - 1, $copied)) {
                break; // a rank missing: nothing to read what follows it against, never the case in a game
            }
            if (!isset($copied[$rank]) && !isset($answered[$rank])) {
                $imposed[] = $rank;
            }
        }

        return array_reverse($imposed);
    }
}
