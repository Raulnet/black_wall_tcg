<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Playbook;

use App\Plugin\CyberpunkTCG\Simulation\Combos\ComboKey;

/**
 * The index of the plays (cyberpunk E18/2.4, `document/playbook/README.md#index-des-plays`): the plays of a library
 * under their cards, from a card to its pools and from a pool to its plays. It reads that library alone and no
 * campaign; the plays set aside for every deck are left out. {@see PlayPools} answers from it.
 *
 * The same library gives the same index, to the byte.
 *
 * @phpstan-type Link array{from: int, to: int, form: string}
 * @phpstan-type Intention array{categories: list<string>, counters?: list<array{form: string, targets: list<string>}>}
 * @phpstan-type IndexedPlay array{cards: list<string>, links: list<Link>, intention: Intention|null}
 * @phpstan-type Pool array{cards: list<string>, plays: list<IndexedPlay>}
 * @phpstan-type Index array{
 *     format: string,
 *     library: string,
 *     cards: list<array{card: string, pools: list<list<string>>}>,
 *     pools: list<Pool>,
 * }
 */
final class PlayIndex
{
    public const string FORMAT = '1.0';

    /**
     * @param array<string, mixed> $library its fingerprint and its plays
     *
     * @return Index
     */
    public static function of(array $library): array
    {
        $pools = [];
        foreach ($library['plays'] as $play) {
            if ('discarded' === $play['lifecycle']['state']) {
                continue;
            }
            $cards = self::pool($play['cards']);
            $key = ComboKey::of($cards);
            $pools[$key]['cards'] = $cards;
            $pools[$key]['plays'][] = [
                'cards' => $play['cards'],
                'links' => $play['links'],
                'intention' => self::intention($play),
            ];
        }
        // By their key, card by card, the shorter first: ComboKey#espace.
        ksort($pools, \SORT_STRING);

        return [
            'format' => self::FORMAT,
            'library' => $library['fingerprint'],
            'cards' => self::cards(array_column($pools, 'cards')),
            'pools' => array_values($pools),
        ];
    }

    /**
     * @param list<string> $cards in any order, repeated or not
     *
     * @return list<string> each once, in the order of the bytes: what names their pool
     */
    public static function pool(array $cards): array
    {
        $cards = array_values(array_unique($cards));
        sort($cards, \SORT_STRING);

        return $cards;
    }

    /**
     * The index as its file holds it: one card and one play a line, so that a diff shows the plays that move.
     *
     * @param Index $index
     */
    public static function text(array $index): string
    {
        $row = static fn (array $row): string => json_encode($row, LibraryCampaign::COMPACT);
        $lines = static fn (string $margin, array $rows): string => implode(",\n", array_map(
            static fn (string $row): string => $margin.$row,
            $rows,
        ));

        return \sprintf(
            "{\n \"format\": \"%s\",\n \"library\": \"%s\",\n \"cards\": [\n%s\n ],\n \"pools\": [\n%s\n ]\n}\n",
            $index['format'],
            $index['library'],
            $lines('  ', array_map($row, $index['cards'])),
            $lines('  ', array_map(static fn (array $pool): string => \sprintf(
                "{\"cards\":%s,\"plays\":[\n%s\n  ]}",
                $row($pool['cards']),
                $lines('   ', array_map($row, $pool['plays'])),
            ), $index['pools'])),
        );
    }

    /**
     * @param list<list<string>> $pools in their order
     *
     * @return list<array{card: string, pools: list<list<string>>}>
     */
    private static function cards(array $pools): array
    {
        $cards = [];
        foreach ($pools as $pool) {
            foreach ($pool as $card) {
                $cards[$card]['card'] = $card;
                $cards[$card]['pools'][] = $pool;
            }
        }
        ksort($cards, \SORT_STRING);

        return array_values($cards);
    }

    /**
     * @param array<string, mixed> $play
     *
     * @return Intention|null what the library noted, `null` when it says no category
     */
    private static function intention(array $play): ?array
    {
        if (!isset($play['categories'])) {
            return null;
        }

        return ['categories' => $play['categories']]
            + (isset($play['counters']) ? ['counters' => $play['counters']] : []);
    }
}
