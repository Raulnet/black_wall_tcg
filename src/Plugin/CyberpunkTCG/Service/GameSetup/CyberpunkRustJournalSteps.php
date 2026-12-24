<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Service\GameSetup;

use App\Core\Session\Entity\GameSession;
use App\Core\Session\Entity\GameSnapshot;
use App\Repository\GameSnapshotRepository;
use App\Repository\SessionDecisionRepository;

/**
 * [`projection.journalSteps`](CyberpunkJournalSteps.php#les-pas-imposes) of a session the Rust engine plays — cyberpunk
 * E12/4.2: the same walk from the rank read to the origin, a rollback jumping to the rank it copies, but no rank taken
 * again twice: [the window](CyberpunkRustJournalWindow.php#une-fenetre) asks the service for the imposed ranks never read.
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
