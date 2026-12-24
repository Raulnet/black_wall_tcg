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
 * **A readable refusal is read from the view of the rank it was tried in**, for the seat refused
 * ([`CyberpunkRefusalText`](CyberpunkRefusalText.php#ce-qui-est-lu), E12/4.3): one `view` per rank that carries a refusal,
 * kept with the lines. The names of the seats are written at each reading.
 */
final readonly class CyberpunkRustJournal
{
    private const array SENT = ['sequence', 'seat', 'kind', 'rule', 'actionId', 'alternatives', 'detail', 'outcome'];

    public function __construct(
        private GameSnapshotRepository $snapshots,
        private CyberpunkRustReader $reader,
        private CyberpunkRustJournalWindow $window,
        private CyberpunkPrintedCards $cards,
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
        $known = $this->known($session, $rows, $stamps, $forSeat);
        $served = [];
        foreach ($keys as $index => $key) {
            $row = $rows[$index];
            if (null !== $key) {
                $reason = self::isReadable($row, $forSeat) ? CyberpunkRefusalText::readable(
                    (string) $row['refusedReason'],
                    $known[$stamps[$row['sequence']]],
                    $this->cards,
                    $seats,
                ) : $row['refusedReason'];
                $row = $this->line($row, $lines[$key], $reason, $seats);
            }
            $served[] = [...$row, 'name' => $seats[$row['seat']] ?? null];
        }

        return $served;
    }

    /** @param array<string, mixed> $row a refusal, read by its seat: without a seat, the engine's sentence is served */
    private static function isReadable(array $row, ?int $forSeat): bool
    {
        return null !== $row['refusedReason'] && null !== $forSeat;
    }

    /**
     * [What the seat sees](#le-refus) of the cards of each rank that carries a refusal of its own.
     *
     * @param list<array<string, mixed>> $rows
     * @param array<int, string>         $stamps
     *
     * @return array<string, array<string, array{card: string, seat: int, zone: string, seen: bool}>> by stamp
     */
    private function known(GameSession $session, array $rows, array $stamps, ?int $forSeat): array
    {
        $asked = [];
        foreach ($rows as $row) {
            if ($forSeat === $row['seat'] && self::isReadable($row, $forSeat) && isset($stamps[$row['sequence']])) {
                $asked[$stamps[$row['sequence']]] = $row['sequence'];
            }
        }
        $read = function (array $states, array $window) use ($asked, $forSeat): array {
            $known = [];
            foreach ($window as $stamp) {
                $state = $states[$asked[$stamp]];
                $known[$stamp] = CyberpunkRefusalText::known($state, $this->reader->view($state, $forSeat)['state']);
            }

            return $known;
        };

        return [] === $asked ? [] : $this->window->lines($session, 'refused.' . $forSeat, $asked, $read);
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
     * @param array<string, mixed> $row    the line stored
     * @param array<string, mixed> $line   what the service returns of it
     * @param string|null          $reason the refusal as the seat reads it
     * @param array<int, string>   $seats
     *
     * @return array<string, mixed>
     */
    private function line(array $row, array $line, ?string $reason, array $seats): array
    {
        $effect = $row['detail']['effect'] ?? null;
        $words = new CyberpunkServedWords($this->cards, $seats);
        $named = [];
        foreach ($line['pieces'] as $piece) {
            $named[] = $words->of($piece, $effect);
        }
        // the source of the effect asking follows the pieces of the answer
        $source = null === $effect ? null : array_pop($named);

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
}
