<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Service\GameSetup;

use App\Core\Contract\GameSessionJournalInterface;
use App\Core\Game\Entity\Game;
use App\Core\Session\Entity\GameSession;
use App\Core\Simulation\Native\NativeGameEngineFailed;
use App\Plugin\CyberpunkTCG\CyberpunkGame;

/**
 * <a id="le-journal-par-siege"></a>
 * **The journal of a Cyberpunk game served to ONE seat** — cyberpunk E9/4.3, ADR 0730: each line of
 * `session_decisions`, as the Core describes it, [masked for that seat](#masque) and given its
 * [sentence](CyberpunkJournalText.php#phrases). Nothing is written: the journal stored stays whole, the mask is a
 * reading: the masked keys of each line are the engine's, asked
 * [by window](CyberpunkRustJournalWindow.php#une-fenetre); the keys copied, `text`, `name` and the readable refusal are
 * written here.
 * `$forSeat` `null` is a caller who is no seat: every line served whole, sentence included (ADR 0683).
 *
 * <a id="un-refus-a-son-siege"></a>
 * **A refused line is served to the seat refused only** (ADR 0822): the other seat does not receive it at all. The
 * lines served keep the ranks stored (`sequence`), never renumbered: a seat's journal may skip a rank.
 *
 * <a id="le-nom"></a>
 * **Each line served adds `name`**, the [name of the seat](CyberpunkSeatNames.php#le-nom) that acted (cyberpunk
 * E9/5.24.2, ADR 0836), the same for every reader: the screen writes it in place of « Vous » / « Adv. ». The lines of
 * the imposed steps are not here: an imposed step is no decision, the projection serves them
 * ([`CyberpunkRustJournalSteps`](CyberpunkRustJournalSteps.php#les-pas-imposes), ADR 0835).
 *
 * **A line a search decided adds `search`** (cyberpunk E15/4.2): its budget and what it tried,
 * [`CyberpunkJournalSearch`](CyberpunkJournalSearch.php#forme).
 *
 * **`GET /api/sessions/{id}/journal` reaches it** through the Core's optional contract `GameSessionJournalInterface`,
 * with the seat of the user (ADR 0819).
 *
 * <a id="masque"></a>
 * **One line as ONE seat reads it** (`document/engine/http.md#journal`): the action public, nothing hidden to that seat,
 * every key of the Core's line kept. What is masked:
 *
 * - `alternatives` — the offer, served to the seat **it asked** only, as the projection serves `legalActions`, its
 *   pieces named as they were served; `null` to the other seat (the cards a Rival could play, sell or discard are its
 *   hand);
 * - `actionId`, `detail.fact.designates`, `detail.fact.actionId` — a card hidden to the seat by its place;
 * - `detail.effect` — when its source is hidden, its `source` by place, its `card` and `text` `null`: the printed
 *   text would name the card, and the sentence says an option of it by its rank; and every other value that IS the identity of a hidden card by its place;
 * - a **refused** line: `refusedReason` [readable](CyberpunkRefusalText.php#un-refus-lisible), each card named for it.
 *
 * Every reading adds `publicBy`, the rule that makes the action public (`1.16` for a concession; `null` for a refused
 * line, which made nothing public), `masked`, whether anything of the line was withheld or named by place for this
 * seat, and `turn`, the turn of the state the line was given in (`0` during the setup, 7.4; cyberpunk E9/5.24).
 *
 * <a id="une-ligne"></a>
 * **A line is read against the two states around it**: an accepted answer against the state it was given in and the
 * state it wrote; a refused one against the state it was tried in. **A card is hidden to the seat when it sees it in
 * neither**: a card the answer reveals (played, sold, called, discarded) is seen after it, a card the answer hides again
 * (sent back to a hand) was seen before it.
 *
 * <a id="le-refus"></a>
 * **A readable refusal is read from the view of the rank it was tried in**, for the seat refused
 * ([`CyberpunkRefusalText`](CyberpunkRefusalText.php#ce-qui-est-lu), E12/4.3): one `view` per rank that carries a refusal,
 * kept with the lines. The names of the seats are written at each reading.
 */
final readonly class CyberpunkJournal implements GameSessionJournalInterface
{
    private const array SENT = ['sequence', 'seat', 'kind', 'rule', 'actionId', 'alternatives', 'detail', 'outcome'];

    public function __construct(
        private CyberpunkRustReader $reader,
        private CyberpunkRustJournalWindow $window,
        private CyberpunkPrintedCards $cards,
        private CyberpunkJournalSearch $searches,
    ) {
    }

    public function supports(Game $game): bool
    {
        return CyberpunkGame::SLUG === $game->getSlug();
    }

    /**
     * @param list<array<string, mixed>> $rows the lines in the order of the journal, as the Core describes them
     *
     * @return list<array<string, mixed>>
     */
    public function serve(GameSession $session, array $rows, ?int $forSeat): array
    {
        $stamps = $this->window->stampsOf($session);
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

        return $this->searches->on($session, $served, $forSeat);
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
