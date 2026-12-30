<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Playbook\Tables;

use App\Plugin\CyberpunkTCG\Simulation\Values\Study\Markdown;

/**
 * The counters of one card, ranked by what they took (cyberpunk E17/5.1, ADR 0958), the steals they removed beside. A
 * row is a card, a form and its targets: what `document/engine/counters.md#identite` adds up, and nothing else.
 *
 * @phpstan-type Counter array{
 *     card: string, form: string, targets: string, lists: array<string, true>, games: int, taken: int, steals: int|null
 * }
 * @phpstan-type Row array{
 *     form: string, reduced: list<array{target: string}>, games: int, taken: array{total: int},
 *     stealsRemoved?: array{total: int}
 * }
 */
final class CounterTables
{
    public const int SHOWN = 15;

    /** @param list<array<string, mixed>> $playbooks */
    public static function ranked(array $playbooks): string
    {
        return Markdown::table(
            ['Counter', 'Forme', 'Réduit', 'Listes', 'Parties', 'Pris', 'Pris par partie', 'Vols retirés'],
            array_map(
                static fn (array $of): array => [
                    ...self::name($of),
                    (string) \count($of['lists']),
                    ...self::cells($of),
                ],
                \array_slice(self::counters($playbooks), 0, self::SHOWN),
            ),
            3,
        );
    }

    /**
     * The first of each list: across lists, those of more games come first.
     *
     * @param list<array<string, mixed>> $playbooks
     */
    public static function first(array $playbooks): string
    {
        $rows = [];
        foreach ($playbooks as $playbook) {
            $first = self::counters([$playbook])[0] ?? null;
            if (null !== $first) {
                $rows[] = ['`'.$playbook['deck']['list'].'`', ...self::name($first), ...self::cells($first)];
            }
        }

        return Markdown::table(
            ['Liste', 'Counter', 'Forme', 'Réduit', 'Parties', 'Pris', 'Pris par partie', 'Vols retirés'],
            $rows,
            4,
        );
    }

    /** @param list<array<string, mixed>> $playbooks */
    public static function count(array $playbooks): int
    {
        return \count(self::counters($playbooks));
    }

    /**
     * @param list<array<string, mixed>> $playbooks
     *
     * @return list<Counter> the one that took the most first
     */
    private static function counters(array $playbooks): array
    {
        $counters = [];
        foreach (self::rows($playbooks) as [$list, $card, $row]) {
            $targets = implode(', ', array_column($row['reduced'], 'target'));
            $name = $card.' '.$row['form'].' '.$targets;
            $of = $counters[$name] ?? null;
            $steals = null === $of ? 0 : $of['steals'];
            $counters[$name] = [
                'card' => $card,
                'form' => $row['form'],
                'targets' => $targets,
                'lists' => [$list => true] + ($of['lists'] ?? []),
                'games' => ($of['games'] ?? 0) + $row['games'],
                'taken' => ($of['taken'] ?? 0) + $row['taken']['total'],
                // One campaign that did not count them, and their sum would say less than what was played.
                'steals' => null === $steals || !isset($row['stealsRemoved'])
                    ? null
                    : $steals + $row['stealsRemoved']['total'],
            ];
        }
        ksort($counters);
        uasort($counters, static fn (array $one, array $other): int => $other['taken'] <=> $one['taken']);

        return array_values($counters);
    }

    /**
     * @param list<array<string, mixed>> $playbooks
     *
     * @return iterable<array{string, string, Row}> the list, the card, and what it took in one matchup
     *                                              and one position, a form and its targets at a time
     */
    private static function rows(array $playbooks): iterable
    {
        foreach ($playbooks as $playbook) {
            foreach ($playbook['plays'] as $play) {
                foreach (BookRows::isChain($play) ? [] : BookRows::weighed($play) as [, , $answer]) {
                    foreach ($answer['counters'] as $row) {
                        yield [$playbook['deck']['list'], $play['cards'][0], $row];
                    }
                }
            }
        }
    }

    /**
     * @param Counter $of
     *
     * @return list<string>
     */
    private static function name(array $of): array
    {
        return ['`'.$of['card'].'`', '`'.$of['form'].'`', '`'.$of['targets'].'`'];
    }

    /**
     * @param Counter $of
     *
     * @return list<string>
     */
    private static function cells(array $of): array
    {
        return [
            (string) $of['games'],
            (string) $of['taken'],
            Markdown::number($of['taken'] / $of['games']),
            (string) ($of['steals'] ?? '—'),
        ];
    }
}
