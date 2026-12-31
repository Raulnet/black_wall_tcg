<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Simulation;

use App\Plugin\CyberpunkTCG\Simulation\Combos\ComboLinks;

/**
 * The guard of what a chain brings in (cyberpunk E18/2.5, `document/engine/combos.md#gains`): eight sums on the line of a
 * chain, the eight or none, written when they are asked and only then; and, weighed by the points of the synthesis, the
 * value of that line, to the unit. The schema can say neither. It reads rows their schema accepts.
 */
final class SynthesisGains
{
    public const string PART = 'gains';

    /** What each reading brings the seat, then the other one, in the order they are written, by its key in `points`. */
    public const array CHAIN = [
        'eddies' => ['eddiesGained', 'rivalEddiesGained'],
        'cards' => ['cardsGained', 'rivalCardsGained'],
        'gigs' => ['gigsGained', 'rivalGigsGained'],
        'power' => ['powerGained', 'rivalPowerGained'],
    ];

    private const array NOTHING = ['total' => 0, 'inWins' => 0];

    /** @param array<string, mixed> $configuration */
    public static function isAsked(array $configuration): bool
    {
        return \in_array(self::PART, $configuration['synthesis'], true);
    }

    /**
     * @param array<string, mixed> $chains        the chains of a seat
     * @param array<string, mixed> $configuration
     *
     * @return iterable<string, string>
     */
    public static function unanswered(array $chains, array $configuration, string $path): iterable
    {
        $asked = self::isAsked($configuration);
        foreach ($chains['suites'] as $row) {
            $written = self::written($row);
            if ($asked && [] === $written) {
                yield self::at($path, $row) => 'ce qu\'elle rapporte est demandé, pas compté';
            } elseif (!$asked && [] !== $written) {
                yield self::at($path, $row) => 'ce qu\'elle rapporte est compté sans être demandé';
            }
        }
    }

    /**
     * @param array<string, mixed> $chains the chains of a seat
     * @param array<string, int>   $points what one of each reading is worth
     *
     * @return iterable<string, string>
     */
    public static function violations(array $chains, array $points, string $path): iterable
    {
        foreach ($chains['suites'] as $row) {
            $written = self::written($row);
            if ([] === $written) {
                continue;
            }
            $missing = array_diff(array_merge(...array_values(self::CHAIN)), array_keys($written));
            if ([] !== $missing) {
                yield self::at($path, $row) => \sprintf(
                    'les huit sommes de ce qu\'elle rapporte, ou aucune : il manque %s',
                    implode(', ', $missing),
                );
            } elseif (0 === $row['games'] && self::gained($written)) {
                yield self::at($path, $row) => 'des gains sans partie';
            } elseif (self::weighed($row, $points) != $row['value']) {
                yield self::at($path, $row) => 'ce qu\'elle rapporte, pesé par `points`, ne redonne pas sa value';
            }
        }
    }

    /** @param array<string, array{total: int, inWins: int}> $written */
    private static function gained(array $written): bool
    {
        foreach ($written as $sum) {
            if (self::NOTHING != $sum) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param array<string, mixed> $row
     * @param array<string, int>   $points
     *
     * @return array{total: int, inWins: int}
     */
    private static function weighed(array $row, array $points): array
    {
        $value = self::NOTHING;
        foreach (self::CHAIN as $reading => [$own, $rival]) {
            foreach (['total', 'inWins'] as $part) {
                $value[$part] += $points[$reading] * ($row[$own][$part] - $row[$rival][$part]);
            }
        }

        return $value;
    }

    /**
     * @param array<string, mixed> $row
     *
     * @return array<string, array{total: int, inWins: int}> those of the eight sums it carries
     */
    private static function written(array $row): array
    {
        return array_intersect_key($row, array_flip(array_merge(...array_values(self::CHAIN))));
    }

    /** @param array<string, mixed> $row */
    private static function at(string $path, array $row): string
    {
        return \sprintf('%s.suites[%s]', $path, ComboLinks::name($row));
    }
}
