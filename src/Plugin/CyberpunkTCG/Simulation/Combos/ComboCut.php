<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Simulation\Combos;

/**
 * The cut of `document/engine/combos.md#limite`, the one the engine makes: the `limit` greatest positive values, every
 * length together, then the starts of the kept ones.
 *
 * <a id="toute-synthese"></a>
 * **It changes nothing in a synthesis of format 2.0**, already cut so. One of format 1.3 kept `limit` rows of EACH length,
 * worthless ones included, and every start: whatever the cut keeps is in it, with the same numbers, so it gives the rows
 * the engine would write today.
 *
 * @phpstan-type Suite array{cards: list<string>, value: array{total: int, inWins: int}, ...}
 */
final class ComboCut
{
    /**
     * @param list<Suite> $suites the rows of a family, in their order
     *
     * @return list<Suite> those kept, in the same order
     */
    public static function of(array $suites, int $limit): array
    {
        $worth = array_filter($suites, static fn (array $row): bool => $row['value']['total'] > 0);
        uasort($worth, static fn (array $one, array $two): int => $two['value']['total'] <=> $one['value']['total']);
        $kept = \array_slice($worth, 0, $limit, true);
        $starts = [];
        foreach ($kept as $row) {
            for ($length = \count($row['cards']) - 1; $length > 1; --$length) {
                $starts[ComboKey::of(\array_slice($row['cards'], 0, $length))] = true;
            }
        }

        return array_values(array_filter(
            $suites,
            static fn (array $row, int $rank): bool => isset($kept[$rank]) || isset($starts[ComboKey::of($row['cards'])]),
            \ARRAY_FILTER_USE_BOTH,
        ));
    }
}
