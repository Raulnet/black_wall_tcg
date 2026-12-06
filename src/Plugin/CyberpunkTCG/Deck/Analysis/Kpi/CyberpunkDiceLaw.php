<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Deck\Analysis\Kpi;

/**
 * Exact laws of independent fair dice — cyberpunk E5/2.8. A die of N faces shows 1 to N, each with probability 1 / N
 * (7.2.1); its min value is 1 and its max value N (6.3.1 to 6.3.3). Nothing here is sampled or approximated: every law
 * is a sum over every outcome, by dynamic programming on the dice one by one.
 *
 * - {@see self::sum()} — the distribution of the sum (the Street Cred, 11.2.1), by convolution;
 * - {@see self::atLeast()} — P(for every requirement, at least `at_least` dice meet it), jointly;
 * - {@see self::pairs()} — P(two dice show the same value: a value-pair, 6.6) and the law of the number of distinct
 *   values.
 *
 * A requirement on one die is a closed array: `comparison` (`ge`, `gt`, `le`, `lt`, `eq` against `value`; `even`,
 * `odd`), `states` (`min`, `max`), `dice` (`d4`…: only these dice count), and `at_least`, the number of dice.
 */
final readonly class CyberpunkDiceLaw
{
    /**
     * @param list<int> $faces
     *
     * @return array<int, float> sum => probability, ascending
     */
    public function sum(array $faces): array
    {
        $law = [0 => 1.0];
        foreach ($faces as $n) {
            $next = [];
            foreach ($law as $total => $probability) {
                for ($value = 1; $value <= $n; ++$value) {
                    $next[$total + $value] = ($next[$total + $value] ?? 0.0) + $probability / $n;
                }
            }
            $law = $next;
        }
        ksort($law);

        return $law;
    }

    /**
     * @param list<int>                  $faces
     * @param list<array<string, mixed>> $requirements
     */
    public function atLeast(array $faces, array $requirements): float
    {
        $law = [self::key(array_fill(0, \count($requirements), 0)) => 1.0];
        foreach ($faces as $n) {
            $next = [];
            foreach ($law as $key => $probability) {
                $counts = array_map(intval(...), '' === $key ? [] : explode(',', (string) $key));
                for ($value = 1; $value <= $n; ++$value) {
                    $moved = self::key(self::count($counts, $requirements, $n, $value));
                    $next[$moved] = ($next[$moved] ?? 0.0) + $probability / $n;
                }
            }
            $law = $next;
        }

        return $law[self::key(array_map(self::needed(...), $requirements))] ?? 0.0;
    }

    /**
     * @param list<int> $faces
     *
     * @return array{pair: float, distinct: array<int, float>}
     */
    public function pairs(array $faces): array
    {
        $law = ['0|0' => 1.0];
        foreach ($faces as $n) {
            $next = [];
            foreach ($law as $key => $probability) {
                [$mask, $pair] = array_map(intval(...), explode('|', (string) $key));
                for ($value = 1; $value <= $n; ++$value) {
                    $bit = 1 << ($value - 1);
                    $moved = ($mask | $bit).'|'.(($pair || ($mask & $bit)) ? 1 : 0);
                    $next[$moved] = ($next[$moved] ?? 0.0) + $probability / $n;
                }
            }
            $law = $next;
        }
        $pair = 0.0;
        $distinct = [];
        foreach ($law as $key => $probability) {
            [$mask, $paired] = array_map(intval(...), explode('|', (string) $key));
            $pair += $paired * $probability;
            $count = substr_count(decbin($mask), '1');
            $distinct[$count] = ($distinct[$count] ?? 0.0) + $probability;
        }
        ksort($distinct);

        return ['pair' => $pair, 'distinct' => $distinct];
    }

    /**
     * Does a die of N faces showing this value meet the requirement?
     *
     * @param array<string, mixed> $requirement
     */
    public static function meets(array $requirement, int $n, int $value): bool
    {
        $dice = \is_array($requirement['dice'] ?? null) ? $requirement['dice'] : [];
        if ([] !== $dice && !\in_array('d'.$n, $dice, true)) {
            return false;
        }
        foreach (\is_array($requirement['states'] ?? null) ? $requirement['states'] : [] as $state) {
            if (('min' === $state && 1 !== $value) || ('max' === $state && $n !== $value)) {
                return false;
            }
        }
        $than = \is_int($requirement['value'] ?? null) ? $requirement['value'] : 0;

        return match ($requirement['comparison'] ?? null) {
            null => true,
            'ge' => $value >= $than,
            'gt' => $value > $than,
            'le' => $value <= $than,
            'lt' => $value < $than,
            'eq' => $value === $than,
            'even' => 0 === $value % 2,
            'odd' => 1 === $value % 2,
            default => false,
        };
    }

    /** Does a number meet a comparison against `$than` (`ge`… `even`, `odd`)? */
    public static function compares(string $comparison, int $number, ?int $than): bool
    {
        return self::meets(['comparison' => $comparison, 'value' => $than], $number, $number);
    }

    /**
     * @param list<int>                  $counts
     * @param list<array<string, mixed>> $requirements
     *
     * @return list<int>
     */
    private static function count(array $counts, array $requirements, int $n, int $value): array
    {
        foreach ($requirements as $index => $requirement) {
            if (self::meets($requirement, $n, $value)) {
                $counts[$index] = min(self::needed($requirement), $counts[$index] + 1);
            }
        }

        return array_values($counts);
    }

    /** @param array<string, mixed> $requirement */
    private static function needed(array $requirement): int
    {
        return \is_int($requirement['at_least'] ?? null) ? max(1, $requirement['at_least']) : 1;
    }

    /** @param list<int> $counts */
    private static function key(array $counts): string
    {
        return implode(',', $counts);
    }
}
