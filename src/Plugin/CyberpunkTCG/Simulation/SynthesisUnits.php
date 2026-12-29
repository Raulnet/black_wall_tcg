<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Simulation;

use App\Plugin\CyberpunkTCG\Simulation\Combos\ComboDefinition;
use App\Plugin\CyberpunkTCG\Simulation\Combos\ComboLinks;

/**
 * The guard of the number of Units and of the possible steals (cyberpunk E17/2.10, `document/values/README.md#units`): beside the
 * power of a turn, on the line of a chain and on a counter, written when they are asked and only then, everywhere at once;
 * and what the power they are read from allows (9.20.1.1, 9.20.1.2). It reads rows their schema accepts.
 */
final class SynthesisUnits
{
    public const string PART = 'units';

    /** On the row of a turn, beside `attackPower`. */
    public const array TURN = ['attackUnits', 'possibleSteals'];

    /** On the line of a chain: what each side gained over its window, up or down. */
    public const array CHAIN = ['unitsGained', 'rivalUnitsGained', 'stealsGained', 'rivalStealsGained'];

    /** On a counter, alone or on a chain. */
    public const array COUNTER = ['unitsRemoved', 'stealsRemoved'];

    /** A Unit steals one Gig more for each of these (9.20.1.2). */
    private const int STEP = 10;

    /** The targets a Unit's power is counted under. */
    private const array POWERS = ['power', 'tempo'];

    /** @param array<string, mixed> $configuration */
    public static function isAsked(array $configuration): bool
    {
        return \in_array(self::PART, $configuration['synthesis'], true);
    }

    /**
     * Whether the configuration asks lines they can be written on: those of the values, or those of the chains.
     *
     * @param array<string, mixed> $configuration
     */
    public static function hasLines(array $configuration): bool
    {
        return \in_array('values', $configuration['synthesis'], true) || SynthesisCombos::isAsked($configuration);
    }

    /**
     * @param array<string, mixed> $synthesis
     * @param array<string, mixed> $configuration
     *
     * @return iterable<string, string>
     */
    public static function unanswered(array $synthesis, array $configuration): iterable
    {
        $asked = self::isAsked($configuration);
        foreach (self::rows($synthesis) as [$path, $keys, $row]) {
            foreach ($keys as $key) {
                if ($asked !== isset($row[$key])) {
                    yield $path.'.'.$key => $asked ? 'demandé, pas compté' : 'compté sans être demandé';
                }
            }
        }
    }

    /**
     * @param array<string, mixed> $synthesis
     *
     * @return iterable<string, string>
     */
    public static function violations(array $synthesis): iterable
    {
        foreach (self::rows($synthesis) as [$path, $keys, $row]) {
            if ([] !== array_diff($keys, array_keys($row))) {
                continue;
            }
            $broken = match ($keys) {
                self::TURN => self::turn($row),
                self::CHAIN => self::chain($row),
                default => self::counter($row),
            };
            if (null !== $broken) {
                yield $path => $broken;
            }
        }
    }

    /**
     * Each Unit steals ⌊P / 10⌋ + 1 Gigs, and none at power 0: more than its tenth of a power, and one more than it at most.
     *
     * @param array<string, mixed> $row
     */
    private static function turn(array $row): ?string
    {
        [$units, $steals, $power] = [$row['attackUnits']['sum'], $row['possibleSteals']['sum'], $row['attackPower']['sum']];

        return self::STEP * $steals < $power || self::STEP * $steals > $power + self::STEP * $units
            ? 'des vols possibles que ces Units et cette Power ne font pas'
            : null;
    }

    /** @param array<string, mixed> $row */
    private static function chain(array $row): ?string
    {
        foreach (self::CHAIN as $key) {
            if (0 === $row['games'] && ['total' => 0, 'inWins' => 0] != $row[$key]) {
                return 'des Units ou des vols gagnés sans partie';
            }
        }

        return null;
    }

    /**
     * A steal removed is one that some power gave: never more of them than of the power taken or kept from attacking.
     *
     * @param array<string, mixed> $row
     */
    private static function counter(array $row): ?string
    {
        $powers = array_filter(
            $row['reduced'],
            static fn (array $one): bool => \in_array($one['target'], self::POWERS, true),
        );
        $taken = self::split([
            'total' => array_sum(array_column($powers, 'total')),
            'inWins' => array_sum(array_column($powers, 'inWins')),
        ]);
        foreach (self::COUNTER as $key) {
            if (min(self::split($row[$key])) < 0) {
                return 'plus dans les victoires que dans toutes les parties';
            }
        }
        foreach (self::split($row['stealsRemoved']) as $of => $steals) {
            if ($steals > $taken[$of]) {
                return 'plus de vols retirés que de Power prise';
            }
        }

        return null;
    }

    /**
     * @param array{total: int, inWins: int} $sum
     *
     * @return array{int, int} in the wins, then in the other games
     */
    private static function split(array $sum): array
    {
        return [$sum['inWins'], $sum['total'] - $sum['inWins']];
    }

    /**
     * Every row that carries them.
     *
     * @param array<string, mixed> $synthesis
     *
     * @return iterable<array{string, list<string>, array<string, mixed>}> its path, their keys there, the row
     */
    private static function rows(array $synthesis): iterable
    {
        foreach ($synthesis['opponents'] as $opponent) {
            $path = \sprintf('$.opponents[%s]', $opponent['signature']);
            foreach ($opponent['values'] ?? [] as $rank => $values) {
                foreach (SynthesisValues::SEATS as $seat) {
                    foreach (SynthesisValues::MOMENTS as $moment) {
                        foreach ($values[$seat][$moment] as $row) {
                            $at = \sprintf('%s.values[%d].%s.%s[%d]', $path, $rank, $seat, $moment, $row['turn']);
                            yield [$at, self::TURN, $row];
                        }
                    }
                }
            }
            foreach (['first', 'second'] as $position) {
                foreach (SynthesisCombos::SEATS as $seat) {
                    $of = $opponent[$position]['combos'][$seat] ?? [];
                    yield from self::beside($of, \sprintf('%s.%s.combos.%s', $path, $position, $seat));
                }
            }
        }
    }

    /**
     * The rows of a seat's chains and counters.
     *
     * @param array<string, mixed> $seat
     *
     * @return iterable<array{string, list<string>, array<string, mixed>}>
     */
    private static function beside(array $seat, string $path): iterable
    {
        $key = ComboDefinition::Chain->key();
        foreach ($seat[$key]['suites'] ?? [] as $chain) {
            $at = \sprintf('%s.%s.suites[%s]', $path, $key, ComboLinks::name($chain));
            yield [$at, self::CHAIN, $chain];
            foreach ($chain[SynthesisCounters::PART] ?? [] as $rank => $mark) {
                yield [\sprintf('%s.%s[%d]', $at, SynthesisCounters::PART, $rank), self::COUNTER, $mark];
            }
        }
        foreach ($seat[SynthesisCounters::PART]['lines'] ?? [] as $line) {
            $at = \sprintf('%s.%s.lines[%s/%s]', $path, SynthesisCounters::PART, $line['card'], $line['form']);
            yield [$at, self::COUNTER, $line];
        }
    }
}
