<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Coverage;

use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\State\EffectOutcome;

/**
 * Questions asked of a ledger built by `EngineLedger` — never written, recomputed from it (fiche 4.2):
 * - `missing()` — what is missing, at the grain of the CAPABILITY: by cause, the effects and the cards that miss it and
 *   their weight (the copies the lists play);
 * - `singletons()` — what is missing on ONE card only: where the unique mechanics live;
 * - `forAst()` — the cards with a remainder of cause `ast`, by weight, with the text not read: what the session that
 *   finishes the compiler reads, beside its own ledger (`make onepiece-ast-ledger ARGS="--card=…"`);
 * - `cards()` — every card not executable in full, with its remainders.
 */
#[Draft]
final class LedgerViews
{
    /**
     * @param array<string, mixed> $ledger
     *
     * @return list<array{cause: string, missing: string, effects: int, cards: int, weight: int, numbers: list<string>}>
     */
    public static function missing(array $ledger): array
    {
        $entries = [];
        foreach (self::rows($ledger) as $number => $row) {
            foreach (self::remainders($row) as $remainder) {
                $key = $remainder['cause'] . "\0" . $remainder['missing'];
                $entry = $entries[$key] ?? ['cause' => $remainder['cause'], 'missing' => $remainder['missing'],
                    'effects' => 0, 'cards' => 0, 'weight' => 0, 'numbers' => []];
                ++$entry['effects'];
                if (!in_array($number, $entry['numbers'], true)) {
                    $entry['numbers'][] = $number;
                    ++$entry['cards'];
                    $entry['weight'] += self::weight($row);
                }
                $entries[$key] = $entry;
            }
        }
        $entries = array_values($entries);
        usort($entries, static fn (array $a, array $b): int => [$a['cause'], $b['cards'], $b['weight'], $a['missing']]
            <=> [$b['cause'], $a['cards'], $a['weight'], $b['missing']]);

        return $entries;
    }

    /**
     * @param array<string, mixed> $ledger
     *
     * @return list<array{cause: string, missing: string, effects: int, cards: int, weight: int, numbers: list<string>}>
     */
    public static function singletons(array $ledger): array
    {
        $single = static fn (array $entry): bool => 1 === $entry['cards'];

        return array_values(array_filter(self::missing($ledger), $single));
    }

    /**
     * @param array<string, mixed> $ledger
     *
     * @return list<array{number: string, weight: int, state: string, ledger: string,
     *     remainders: list<array<string, mixed>>}>
     */
    public static function forAst(array $ledger): array
    {
        $cards = [];
        foreach (self::rows($ledger) as $number => $row) {
            $ast = array_values(array_filter(
                self::remainders($row),
                static fn (array $remainder): bool => EffectOutcome::CAUSE_AST === $remainder['cause'],
            ));
            if ([] !== $ast) {
                $cards[] = ['number' => $number, 'weight' => self::weight($row), 'state' => (string) $row['state'],
                    'ledger' => sprintf('make onepiece-ast-ledger ARGS="--card=%s"', $number), 'remainders' => $ast];
            }
        }
        usort($cards, static fn (array $a, array $b): int => [$b['weight'], $a['number']]
            <=> [$a['weight'], $b['number']]);

        return $cards;
    }

    /**
     * @param array<string, mixed> $ledger
     *
     * @return list<array{number: string, weight: int, state: string, remainders: list<array<string, mixed>>}>
     */
    public static function cards(array $ledger): array
    {
        $cards = [];
        foreach (self::rows($ledger) as $number => $row) {
            if ([] !== self::remainders($row)) {
                $cards[] = ['number' => $number, 'weight' => self::weight($row), 'state' => (string) $row['state'],
                    'remainders' => self::remainders($row)];
            }
        }

        return $cards;
    }

    /**
     * @param array<string, mixed> $ledger
     *
     * @return array<string, array<string, mixed>>
     */
    private static function rows(array $ledger): array
    {
        $cards = $ledger['cards'] ?? [];

        return is_array($cards) ? $cards : [];
    }

    /**
     * @param array<string, mixed> $row
     *
     * @return list<array<string, mixed>>
     */
    private static function remainders(array $row): array
    {
        $remainders = $row['remainders'] ?? [];

        return is_array($remainders) ? array_values($remainders) : [];
    }

    /** @param array<string, mixed> $row the copies the lists play, all decks together */
    private static function weight(array $row): int
    {
        $decks = $row['decks'] ?? [];

        return is_array($decks) ? (int) array_sum($decks) : 0;
    }
}
