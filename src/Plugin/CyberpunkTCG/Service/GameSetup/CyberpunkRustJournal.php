<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Service\GameSetup;

use App\Core\Session\Entity\GameSession;
use App\Core\Simulation\Native\NativeGameEngineFailed;
use App\Repository\GameSnapshotRepository;

/**
 * [The journal served to one seat](CyberpunkJournal.php#le-journal-par-siege) for a session the Rust engine plays —
 * cyberpunk E12/4.2: the masked keys of each line are the service's, asked [by window](CyberpunkRustJournalWindow.php#une-fenetre);
 * the keys copied, `text`, `name` and the readable refusal are written here.
 *
 * <a id="le-refus"></a>
 * **A readable refusal still reads the stored state by the PHP engine**
 * ([`CyberpunkRefusalText`](CyberpunkRefusalText.php)), on refused lines only: the texts are fiche E12/4.3.
 */
final readonly class CyberpunkRustJournal
{
    private const array SENT = ['sequence', 'seat', 'kind', 'rule', 'actionId', 'alternatives', 'detail', 'outcome'];

    public function __construct(
        private GameSnapshotRepository $snapshots,
        private CyberpunkRustReader $reader,
        private CyberpunkRustJournalWindow $window,
        private CyberpunkCards $cards,
    ) {
    }

    /**
     * @param list<array<string, mixed>> $rows the lines in the order of the journal, as the Core describes them
     *
     * @return list<array<string, mixed>>
     */
    public function serve(GameSession $session, array $rows, ?int $forSeat): array
    {
        $stamps = CyberpunkRustJournalWindow::stamps($this->snapshots->ranksOf($session));
        $sent = [];
        $asked = [];
        $keys = [];
        foreach ($rows as $index => $row) {
            if (null !== $forSeat && 'accepted' !== $row['outcome'] && $forSeat !== $row['seat']) {
                continue; // a refusal is served to its own seat (ADR 0822)
            }
            $keys[$index] = null;
            if (isset($stamps[$row['sequence']])) {
                $line = array_intersect_key($row, array_flip(self::SENT));
                $keys[$index] = $stamps[$row['sequence']] . ':' . hash('xxh128', serialize($line));
                $sent[$keys[$index]] = $line;
                $asked[$keys[$index]] = $row['sequence'];
            }
        }
        $lines = $this->window->lines(
            $session,
            'rows.' . ($forSeat ?? 'all'),
            $asked,
            fn (array $states, array $window): array => self::byKey($window, $this->reader->journal(
                $session,
                $states,
                array_map(static fn (string $key): array => $sent[$key], $window),
                [],
                $forSeat,
            )['rows']),
        );
        $seats = CyberpunkSeatNames::of($session);
        $served = [];
        foreach ($keys as $index => $key) {
            $row = $rows[$index];
            $line = null === $key ? $row : $this->line($session, $row, $lines[$key], $forSeat, $seats);
            $served[] = [...$line, 'name' => $seats[$row['seat']] ?? null];
        }

        return $served;
    }

    /**
     * @param list<string>               $keys
     * @param list<array<string, mixed>> $lines
     *
     * @return array<string, array<string, mixed>>
     */
    private static function byKey(array $keys, array $lines): array
    {
        return \count($keys) === \count($lines)
            ? array_combine($keys, $lines)
            : throw new NativeGameEngineFailed('The Rust engine did not return every line of the journal it was asked.');
    }

    /**
     * @param array<string, mixed> $row   the line stored
     * @param array<string, mixed> $line  what the service returns of it
     * @param array<int, string>   $seats
     *
     * @return array<string, mixed>
     */
    private function line(GameSession $session, array $row, array $line, ?int $forSeat, array $seats): array
    {
        $effect = $row['detail']['effect'] ?? null;
        $words = new CyberpunkServedWords($this->cards, $seats);
        $named = [];
        foreach ($line['pieces'] as $piece) {
            $named[] = $words->of($piece, $effect);
        }
        // the source of the effect asking follows the pieces of the answer
        $source = null === $effect ? null : array_pop($named);
        $reason = $this->reason($session, $row, $forSeat, $seats);

        return [
            ...$row,
            'actionId' => $line['actionId'],
            'alternatives' => $line['alternatives'],
            'detail' => $line['detail'],
            'refusedReason' => $reason,
            'text' => CyberpunkJournalText::say($row, $reason, $named, $source, $line['hand']),
            'publicBy' => $line['publicBy'],
            'masked' => $line['masked'] || str_contains((string) $reason, 'a hidden card'),
            'turn' => $line['turn'],
        ];
    }

    /**
     * [The refusal as the seat reads it](#le-refus).
     *
     * @param array<string, mixed> $row
     * @param array<int, string>   $seats
     */
    private function reason(GameSession $session, array $row, ?int $forSeat, array $seats): ?string
    {
        if (null === $row['refusedReason'] || null === $forSeat) {
            return $row['refusedReason'];
        }
        $snapshot = $this->snapshots->findOneBySequence($session, $row['sequence']);

        return null === $snapshot ? $row['refusedReason'] : CyberpunkRefusalText::readable(
            (string) $row['refusedReason'],
            CyberpunkSessionState::read($snapshot),
            $forSeat,
            $this->cards->abilities(),
            $this->cards->corpus(),
            $seats,
        );
    }
}
