<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Service\GameSetup;

use App\Core\Session\Entity\GameSession;

/**
 * The `search` of a line of the journal — cyberpunk E15/4.2: what a decision of `mcts` tried, ready to be written, so that
 * the screen neither reads an identifier nor counts anything.
 *
 * <a id="forme"></a>
 * `{playouts, offers}` for a line `mcts:{playouts}` decided, no key at all for any other. `playouts` is the budget, public.
 * `offers` is **`null` for the seat the offer was not made to** — the counts name the cards of a hand
 * ([the engine keeps them](../../document/engine/http.md#journal-scores)) —, else one entry per action offered, in the order of
 * the offer: `text`, the sentence the journal would write of it (a die to roll without its face);
 * `playouts`, `wins`, `draws`, `losses`, the counts as stored;
 * `played`, the action answered. Zero playouts is a count: an action never tried, or a copy
 * [united with another](../../document/engine/README.md#les-exemplaires-reunis).
 *
 * <a id="les-phrases"></a>
 * **The sentences are read against the state the offer was made in**, one `view` of the engine per search read, kept with
 * the lines of the journal ([the window](CyberpunkRustJournalWindow.php#ce-qui-est-garde)) under the names of the seats.
 */
final readonly class CyberpunkJournalSearch
{
    private const string DECIDED = '/^mcts:(\d+)$/';

    public function __construct(
        private CyberpunkRustReader $reader,
        private CyberpunkRustJournalWindow $window,
        private CyberpunkPrintedCards $cards,
    ) {
    }

    /**
     * @param list<array<string, mixed>> $served the lines this seat is served, already masked
     *
     * @return list<array<string, mixed>> the same, a line a search decided with its `search`
     */
    public function on(GameSession $session, array $served, ?int $forSeat): array
    {
        $readable = array_filter($served, static fn (array $row): bool => self::isReadable($row));
        $texts = [] === $readable ? [] : $this->texts($session, $readable, $forSeat);
        foreach ($served as $index => $row) {
            if (1 === preg_match(self::DECIDED, (string) $row['decidedBy'], $match)) {
                $offers = isset($readable[$index]) ? self::offers($row, $texts[$row['sequence']]) : null;
                $served[$index]['search'] = ['playouts' => (int) $match[1], 'offers' => $offers];
            }
        }

        return $served;
    }

    /** @param array<string, mixed> $row */
    private static function isReadable(array $row): bool
    {
        return 1 === preg_match(self::DECIDED, (string) $row['decidedBy'])
            && \is_array($row['detail']['scores'] ?? null)
            && \is_array($row['alternatives']);
    }

    /**
     * @param array<string, mixed>  $row
     * @param array<string, string> $texts by action offered
     *
     * @return list<array{text: string, playouts: int, wins: int, draws: int, losses: int, played: bool}>
     */
    private static function offers(array $row, array $texts): array
    {
        $offers = [];
        foreach ($row['alternatives'] as $offer) {
            $score = $row['detail']['scores'][$offer['id']] ?? null;
            if (null !== $score) {
                $offers[] = [
                    'text' => $texts[$offer['id']],
                    'playouts' => $score['score'],
                    'wins' => $score['wins'],
                    'draws' => $score['draws'],
                    'losses' => $score['losses'],
                    'played' => $offer['id'] === $row['actionId'],
                ];
            }
        }

        return $offers;
    }

    /**
     * @param array<int, array<string, mixed>> $rows
     *
     * @return array<int, array<string, string>> by rank, then by action offered
     */
    private function texts(GameSession $session, array $rows, ?int $forSeat): array
    {
        $seats = CyberpunkSeatNames::of($session);
        $stamps = $this->window->stampsOf($session);
        $lines = array_column($rows, null, 'sequence');
        $asked = [];
        foreach (array_keys($lines) as $sequence) {
            $asked[$stamps[$sequence] . ':' . hash('xxh128', serialize($seats))] = $sequence;
        }
        $kept = $this->window->lines(
            $session,
            'searches.' . ($forSeat ?? 'all'),
            $asked,
            function (array $states, array $keys) use ($asked, $lines, $seats, $forSeat): array {
                $texts = [];
                foreach ($keys as $key) {
                    $sequence = $asked[$key];
                    $texts[$key] = $this->sentences($lines[$sequence], $states[$sequence - 1], $seats, $forSeat);
                }

                return $texts;
            },
        );

        return array_combine(array_values($asked), array_map(
            static fn (string $key): array => $kept[$key],
            array_keys($asked),
        ));
    }

    /**
     * @param array<string, mixed> $row
     * @param array<int, string>   $seats
     *
     * @return array<string, string> the sentence of each action offered
     */
    private function sentences(array $row, CyberpunkStatePayload $state, array $seats, ?int $forSeat): array
    {
        $names = CyberpunkDesignationNames::of(
            $this->reader->view($state, $forSeat),
            $state,
            $seats,
            $this->cards,
            true,
        );
        $source = $row['detail']['effect']['source'] ?? null;
        $hand = \count($state->payload['seats'][$row['seat']]['zones']['hand']);
        $sentences = [];
        foreach ($row['alternatives'] as $offer) {
            $words = array_map(
                static fn (string $piece, string $word): string => self::word($offer['kind'], $piece, $word),
                $offer['designates'],
                $names->all($offer['designates']),
            );
            $sentences[$offer['id']] = CyberpunkJournalText::say(
                [...$row, 'actionId' => $offer['id']],
                null,
                $words,
                \is_string($source) ? $names->card($source) : null,
                $hand,
            );
        }

        return $sentences;
    }

    /** The word of a piece in the sentence of an action **not played yet**: a die to roll has no face to write. */
    private static function word(string $kind, string $piece, string $word): string
    {
        if ('roll_gig' === $kind) {
            return substr($piece, strrpos($piece, '-') + 1);
        }

        return str_ends_with($piece, '-gig') ? 'le ' . $word : $word;
    }
}
