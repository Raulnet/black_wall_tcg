<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Coverage;

use App\Plugin\OnePieceCardGame\Game\Draft;

/**
 * The TRACKED ledger of the engine, `resources/engine-coverage/one_piece.json` (fiche 4.2): restricted to the cards of
 * the deck lists of the repository, by card its state and its remainders, and the count by state — of distinct cards
 * and of copies — in total, by group (real lists, demonstrations) and by deck.
 *
 * <a id="les-memes-octets"></a>
 * **No clock, no path in it**, every map sorted: two writings give the same bytes, and a change of the engine or of
 * an artefact that moves a card shows as a diff. `diff()` names each card that moved — the guard `--check`. No
 * threshold: a state that moves is the result, never a failure of the guard's own.
 */
#[Draft]
final readonly class EngineLedger
{
    public const string FILE = 'resources/engine-coverage/one_piece.json';

    public function __construct(private StaticCoverage $coverage)
    {
    }

    /**
     * @param array<string, array<string, int>> $decks list name → card number → copies
     *
     * @return array<string, mixed>
     */
    public function build(array $decks): array
    {
        $cards = [];
        foreach ($decks as $name => $copies) {
            foreach ($copies as $number => $count) {
                $cards[$number] ??= $this->coverage->card($number)->toArray();
                $cards[$number]['decks'][$name] = $count;
            }
        }
        ksort($cards, SORT_STRING);
        $groups = [];
        foreach (array_keys($decks) as $name) {
            $groups[DeckCopies::group($name)][$name] = $decks[$name];
        }
        ksort($groups, SORT_STRING);

        return [
            'game' => 'one_piece',
            'states' => array_map(static fn (CardState $state): string => $state->value, CardState::cases()),
            'total' => self::count($decks, $cards),
            'groups' => array_map(static fn (array $group): array => self::count($group, $cards), $groups),
            'decks' => array_map(static fn (array $copies): array => self::count([$copies], $cards), $decks),
            'cards' => $cards,
        ];
    }

    /** @param array<string, mixed> $ledger */
    public static function json(array $ledger): string
    {
        return json_encode(
            $ledger,
            JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR,
        ) . "\n";
    }

    /**
     * What moved between the tracked ledger and the one built now, card by card, then the counts; empty when equal.
     *
     * @param array<mixed>         $tracked
     * @param array<string, mixed> $built
     *
     * @return list<string>
     */
    public static function diff(array $tracked, array $built): array
    {
        $before = is_array($tracked['cards'] ?? null) ? $tracked['cards'] : [];
        $after = is_array($built['cards'] ?? null) ? $built['cards'] : [];
        $numbers = array_unique([...array_keys($before), ...array_keys($after)]);
        sort($numbers, SORT_STRING);
        $moved = [];
        foreach ($numbers as $number) {
            $line = self::moved((string) $number, $before[$number] ?? null, $after[$number] ?? null);
            if (null !== $line) {
                $moved[] = $line;
            }
        }
        foreach (['states', 'total', 'groups', 'decks'] as $key) {
            if (($tracked[$key] ?? null) !== ($built[$key] ?? null)) {
                $moved[] = sprintf('les comptes `%s` ont bougé', $key);
            }
        }

        return $moved;
    }

    private static function moved(string $number, mixed $before, mixed $after): ?string
    {
        $state = static fn (mixed $row): string => is_array($row) && is_string($row['state'] ?? null)
            ? $row['state']
            : '?';

        return match (true) {
            $before === $after => null,
            null === $before => sprintf('carte %s : absente du fichier suivi (%s)', $number, $state($after)),
            null === $after => sprintf('carte %s : n\'est plus dans les listes (%s)', $number, $state($before)),
            $state($before) !== $state($after) => sprintf(
                'carte %s : %s → %s',
                $number,
                $state($before),
                $state($after),
            ),
            default => sprintf('carte %s : ses restes ou ses decks ont changé (%s)', $number, $state($after)),
        };
    }

    /**
     * @param array<array-key, array<string, int>> $decks
     * @param array<string, array<string, mixed>>  $cards
     *
     * @return array<string, mixed> the distinct cards and the copies of these decks, by state
     */
    private static function count(array $decks, array $cards): array
    {
        $names = array_map(static fn (CardState $state): string => $state->value, CardState::cases());
        $states = array_fill_keys($names, 0);
        $distinct = $states;
        $copies = $states;
        $seen = [];
        foreach ($decks as $deck) {
            foreach ($deck as $number => $count) {
                $state = (string) $cards[$number]['state'];
                $copies[$state] += $count;
                if (!isset($seen[$number])) {
                    $seen[$number] = true;
                    ++$distinct[$state];
                }
            }
        }

        return ['cards' => count($seen), 'byState' => $distinct, 'copies' => array_sum($copies),
            'copiesByState' => $copies];
    }
}
