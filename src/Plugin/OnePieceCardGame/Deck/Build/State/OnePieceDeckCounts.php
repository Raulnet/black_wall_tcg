<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Deck\Build\State;

/**
 * The two counts of the deck panel — one-piece E2/3.5, design spec §4: cards by cost, cards by Counter value.
 *
 * **Counts of the list, not measures** (the measures of a deck are E3, not open): copies counted, every bucket present
 * even at zero, no threshold. Cost buckets are `0` … `9` and `10+` (the catalogue's buttons, §3); Counter buckets are
 * `none`, `1000`, `2000` — the only values the corpus prints. A card without a cost (a Leader misplaced in the deck)
 * falls in no cost bucket and is counted in `withoutCost`, so the buckets plus it always make the deck's size. A
 * Counter value outside the three buckets is refused: the vocabulary grew, and a bucket must be named for it.
 */
final class OnePieceDeckCounts
{
    private const COST_TOP = 10;

    private const COUNTERS = [1000, 2000];

    /**
     * @param list<OnePieceDeckLine> $lines the deck's lines (never the Leader's)
     *
     * @return array{
     *     byCost: list<array{bucket: string, count: int}>,
     *     withoutCost: int,
     *     byCounter: list<array{bucket: string, count: int}>
     * }
     */
    public static function of(array $lines): array
    {
        $cost = array_fill(0, self::COST_TOP + 1, 0);
        $counter = ['none' => 0] + array_fill_keys(array_map('strval', self::COUNTERS), 0);
        $withoutCost = 0;
        foreach ($lines as $line) {
            $value = $line->entry->cost;
            if ($value === null) {
                $withoutCost += $line->quantity;
            } else {
                $cost[min(max(0, $value), self::COST_TOP)] += $line->quantity;
            }
            $counter[self::counterBucket($line)] += $line->quantity;
        }

        return [
            'byCost' => array_map(
                static fn (int $bucket, int $count): array => [
                    'bucket' => $bucket === self::COST_TOP ? self::COST_TOP . '+' : (string) $bucket,
                    'count' => $count,
                ],
                array_keys($cost),
                $cost,
            ),
            'withoutCost' => $withoutCost,
            'byCounter' => array_map(
                static fn (string|int $bucket, int $count): array => ['bucket' => (string) $bucket, 'count' => $count],
                array_keys($counter),
                $counter,
            ),
        ];
    }

    private static function counterBucket(OnePieceDeckLine $line): string
    {
        $value = $line->entry->counter;
        if ($value === null || $value === 0) {
            return 'none';
        }
        if (!\in_array($value, self::COUNTERS, true)) {
            throw new \UnexpectedValueException(sprintf(
                'Counter %d of %s has no bucket (none, 1000, 2000).',
                $value,
                $line->entry->number,
            ));
        }

        return (string) $value;
    }
}
