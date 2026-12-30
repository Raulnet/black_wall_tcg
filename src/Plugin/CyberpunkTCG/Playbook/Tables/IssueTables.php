<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Playbook\Tables;

use App\Plugin\CyberpunkTCG\Simulation\Values\Study\Markdown;

/**
 * What the starts of the book became (cyberpunk E17/5.1): the line held, a DRIFT, a BREAK, or the end of the game. **It
 * counts a start in a game, never a game**: one game plays several starts, and is in as many counts.
 */
final class IssueTables
{
    private const array NONE = ['held' => 0, 'drifts' => 0, 'break' => 0, 'gameOver' => 0];

    /** @param list<array<string, mixed>> $playbooks */
    public static function byList(array $playbooks): string
    {
        $rows = [];
        $all = self::NONE;
        foreach ($playbooks as $playbook) {
            $counts = self::counts($playbook['starts']);
            $all = self::sum($all, $counts);
            $rows[] = [
                '`'.$playbook['deck']['list'].'`',
                (string) BookRows::games($playbook),
                ...self::cells($counts),
            ];
        }

        return Markdown::table(
            ['Liste', 'Parties', 'Fois', 'Ligne tenue', 'DRIFT', 'BREAK', 'Fin de la partie'],
            [...$rows, ['**Les '.\count($playbooks).' listes**', '—', ...self::cells($all)]],
        );
    }

    /** @param list<array<string, mixed>> $playbooks */
    public static function byLength(array $playbooks): string
    {
        $starts = array_merge(...array_column($playbooks, 'starts'));
        $rows = [];
        foreach ([1 => 'une carte', 2 => 'deux cartes', 3 => 'trois cartes'] as $length => $name) {
            $rows[] = [$name, ...self::cells(self::counts(array_values(array_filter(
                $starts,
                static fn (array $start): bool => $length === \count($start['cards']),
            ))))];
        }

        return Markdown::table(['Début', 'Fois', 'Ligne tenue', 'DRIFT', 'BREAK', 'Fin de la partie'], $rows);
    }

    /**
     * How little is behind a line: a position is a start, against a signature, first or second.
     *
     * @param list<array<string, mixed>> $playbooks
     *
     * @return array{positions: int, once: int, single: int} those that have issues, those of one game, and those of
     *                                                       several games whose line was held in one of them only
     */
    public static function thin(array $playbooks): array
    {
        $thin = ['positions' => 0, 'once' => 0, 'single' => 0];
        foreach (array_merge(...array_column($playbooks, 'starts')) as $start) {
            foreach (BookRows::weighed($start) as [, , $answer]) {
                if (null !== $answer['outcomes']) {
                    ++$thin['positions'];
                    $thin['once'] += (int) (1 === $answer['games']);
                    $thin['single'] += (int) (1 < $answer['games'] && 1 === $answer['outcomes']['held']['games']);
                }
            }
        }

        return $thin;
    }

    /**
     * @param list<array<string, mixed>> $starts
     *
     * @return array{held: int, drifts: int, break: int, gameOver: int}
     */
    private static function counts(array $starts): array
    {
        $counts = self::NONE;
        foreach ($starts as $start) {
            foreach (BookRows::weighed($start) as [, , $answer]) {
                // A start that is already its whole line has no issue.
                if (null !== $answer['outcomes']) {
                    $counts = self::sum($counts, [
                        'held' => $answer['outcomes']['held']['games'],
                        'drifts' => array_sum(array_column($answer['outcomes']['drifts'], 'games')),
                        'break' => $answer['outcomes']['break']['games'],
                        'gameOver' => $answer['outcomes']['gameOver']['games'],
                    ]);
                }
            }
        }

        return $counts;
    }

    /**
     * @param array{held: int, drifts: int, break: int, gameOver: int} $one
     * @param array{held: int, drifts: int, break: int, gameOver: int} $other
     *
     * @return array{held: int, drifts: int, break: int, gameOver: int}
     */
    private static function sum(array $one, array $other): array
    {
        return [
            'held' => $one['held'] + $other['held'],
            'drifts' => $one['drifts'] + $other['drifts'],
            'break' => $one['break'] + $other['break'],
            'gameOver' => $one['gameOver'] + $other['gameOver'],
        ];
    }

    /**
     * @param array{held: int, drifts: int, break: int, gameOver: int} $counts
     *
     * @return list<string>
     */
    private static function cells(array $counts): array
    {
        $times = array_sum($counts);

        return [(string) $times, ...array_map(
            static fn (int $count): string => BookPage::share($count, $times),
            array_values($counts),
        )];
    }
}
