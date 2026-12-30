<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Playbook\Tables;

use App\Plugin\CyberpunkTCG\Playbook\PlayIndex;
use App\Plugin\CyberpunkTCG\Simulation\Values\Study\Markdown;

/**
 * The counts of the index of the plays in the page of the published book (cyberpunk E18/2.4,
 * `document/playbook/README.md#index-des-plays`).
 *
 * @phpstan-import-type Index from PlayIndex
 * @phpstan-import-type Pool from PlayIndex
 */
final class IndexTable
{
    private const array LENGTHS = [1 => 'd\'une carte', 'de deux cartes', 'de trois cartes', 'de quatre cartes'];

    /** @param Index $index */
    public static function of(array $index): string
    {
        $plays = array_map(static fn (array $pool): int => \count($pool['plays']), $index['pools']);
        $several = array_filter($plays, static fn (int $count): bool => 1 < $count);
        $largest = max([0, ...$plays]);
        $ofCards = self::pools($index);
        $most = max([0, ...$ofCards]);
        $lengths = array_count_values(array_map(
            static fn (array $pool): int => \count($pool['cards']),
            $index['pools'],
        ));
        $rows = [
            ['Cartes', (string) \count($index['cards'])],
            ['Pools', (string) \count($plays)],
        ];
        foreach (self::LENGTHS as $length => $name) {
            $rows[] = ['— '.$name, (string) ($lengths[$length] ?? 0)];
        }

        return Markdown::table(['L\'index', ''], [
            ...$rows,
            ['Plays', (string) array_sum($plays)],
            ['Pools d\'un seul play', (string) (\count($plays) - \count($several))],
            ['Pools de plusieurs plays', (string) \count($several)],
            ['— leurs plays', (string) array_sum($several)],
            ['Plays du plus grand pool', (string) $largest],
            ['Pools de la carte qui en a le plus', (string) $most],
            ['Taille du fichier, en octets', (string) \strlen(PlayIndex::text($index))],
        ])."\n\n".\sprintf(
            'Le plus grand pool : %s. La carte qui a le plus de pools : %s.',
            self::largest($index['pools'], $largest),
            '`'.implode('`, `', array_keys($ofCards, $most, true)).'`',
        );
    }

    /**
     * @param Index $index
     *
     * @return array<string, int> how many pools each card has
     */
    private static function pools(array $index): array
    {
        return array_map(count(...), array_column($index['cards'], 'pools', 'card'));
    }

    /**
     * Every one of that size: a tie is not settled.
     *
     * @param list<Pool> $pools
     */
    private static function largest(array $pools, int $most): string
    {
        $largest = array_filter($pools, static fn (array $pool): bool => $most === \count($pool['plays']));

        return implode(' ; ', array_map(
            static fn (array $pool): string => '`'.implode('`, `', $pool['cards']).'`',
            $largest,
        ));
    }
}
