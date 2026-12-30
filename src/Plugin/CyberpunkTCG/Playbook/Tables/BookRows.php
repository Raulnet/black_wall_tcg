<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Playbook\Tables;

use App\Plugin\CyberpunkTCG\Simulation\CampaignCombos;

/**
 * What the tables of the published book read of a playbook (cyberpunk E17/5.1, `document/playbook/book.md`): the
 * answers somebody weighed, and the games behind them. It derives nothing.
 */
final class BookRows
{
    /**
     * @param array<string, mixed> $row a play or a start of a playbook
     *
     * @return iterable<array{string, string, array<string, mixed>}> the opponent signature, the position, the answer
     */
    public static function weighed(array $row): iterable
    {
        foreach ($row['matchups'] as $matchup) {
            foreach (CampaignCombos::POSITIONS as $position) {
                if ('weighed' === $matchup[$position]['answer']) {
                    yield [$matchup['signature'], $position, $matchup[$position]];
                }
            }
        }
    }

    /**
     * @param list<array<string, mixed>> $rows
     *
     * @return int how many were weighed in one matchup and one position at least
     */
    public static function countWeighed(array $rows): int
    {
        return \count(array_filter($rows, static function (array $row): bool {
            foreach (self::weighed($row) as $_) {
                return true;
            }

            return false;
        }));
    }

    /**
     * @param array<string, mixed> $playbook
     *
     * @return int the games that weigh this list, whether it was studied there or the opponent
     */
    public static function games(array $playbook): int
    {
        return array_sum(array_map(array_sum(...), self::cells($playbook)));
    }

    /**
     * @param array<string, mixed> $playbook
     *
     * @return array<string, array<string, int>> its games, by opponent signature then by position
     */
    public static function cells(array $playbook): array
    {
        $cells = [];
        foreach ($playbook['matchups'] as $matchup) {
            foreach (CampaignCombos::POSITIONS as $position) {
                $cells[$matchup['signature']][$position] = array_sum(
                    array_column($matchup[$position]['campaigns'], 'games'),
                );
            }
        }

        return $cells;
    }

    /** @param array<string, mixed> $row */
    public static function isChain(array $row): bool
    {
        return 1 !== \count($row['cards']);
    }
}
