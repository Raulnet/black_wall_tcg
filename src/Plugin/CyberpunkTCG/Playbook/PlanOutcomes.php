<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Playbook;

use App\Plugin\CyberpunkTCG\Simulation\SynthesisJourneys;
use App\Plugin\CyberpunkTCG\Simulation\SynthesisRows;

/**
 * What a plan became once its line is known (cyberpunk E18/3.1, `document/playbook/README.md#plan-issues`): the line
 * held, each DRIFT, the BREAK and what followed it, and the games that ended first. They add up to the games of the
 * plan.
 *
 * <a id="le-seul-ajout"></a>
 * **What followed a BREAK is the synthesis's own**, added; `onLine` alone is new: the step that came too late was the
 * one the line waited for, or the card that joined the old plan again is one of its cards.
 *
 * @phpstan-type Games array{games: int, wins: int}
 */
final class PlanOutcomes
{
    /**
     * @param non-empty-list<array<string, mixed>> $rows the journey of the plan, a row by campaign and by signature
     * @param array<string, mixed>|null            $next the step its line goes on with, `null` when no plan goes
     *     further
     *
     * @return array<string, mixed>
     */
    public static function of(array $rows, ?array $next): array
    {
        $followed = self::by(array_merge(...array_column($rows, 'followed')), ['pool', 'intention']);
        $kept = [];
        $drifts = [];
        foreach ($followed as $of) {
            if (null !== $next && self::same($next, $of[0])) {
                $kept = $of;
            } else {
                $drifts[] = self::step($of[0]) + self::weighed($of);
            }
        }

        return [
            'held' => null === $next ? null : self::weighed($kept),
            'drifts' => $drifts,
            'break' => self::broken(array_column($rows, 'interrupted'), $next),
            'gameOver' => self::games(array_column($rows, 'gameOver')),
        ];
    }

    /**
     * @param array<string, mixed> $row
     *
     * @return array{pool: list<string>, intention: array<string, mixed>|null}
     */
    public static function step(array $row): array
    {
        return ['pool' => $row['pool'], 'intention' => $row['intention']];
    }

    /**
     * @param array<array<string, mixed>> $rows
     *
     * @return Games
     */
    public static function games(array $rows): array
    {
        return [
            'games' => (int) array_sum(array_column($rows, 'games')),
            'wins' => (int) array_sum(array_column($rows, 'wins')),
        ];
    }

    /**
     * @param array<string, mixed> $one
     * @param array<string, mixed> $other
     */
    public static function same(array $one, array $other): bool
    {
        return SynthesisJourneys::name($one) === SynthesisJourneys::name($other);
    }

    /**
     * @param list<array<string, mixed>> $issues
     * @param array<string, mixed>|null  $next
     *
     * @return array<string, mixed> without `after` when nothing was broken, or when a campaign did not count it
     */
    private static function broken(array $issues, ?array $next): array
    {
        $issues = array_values(array_filter($issues, static fn (array $issue): bool => 0 < $issue['games']));
        $after = array_column($issues, 'after');
        $break = self::games($issues);
        if ([] === $issues || \count($after) !== \count($issues)) {
            return $break;
        }

        return $break + ['after' => [
            'opened' => array_map(
                static fn (array $of): array => self::opened($of, $next),
                self::by(array_merge(...array_column($after, 'opened')), ['pool', 'intention']),
            ),
            'notOpened' => self::games(array_column($after, 'notOpened')),
            'rejoined' => array_map(
                static fn (array $of): array => self::rejoined($of, $next),
                self::by(array_merge(...array_column($after, 'rejoined')), ['card', 'from']),
            ),
            'notRejoined' => self::games(array_column($after, 'notRejoined')),
        ]];
    }

    /**
     * @param non-empty-list<array<string, mixed>> $rows
     * @param array<string, mixed>|null            $next
     *
     * @return array<string, mixed>
     */
    private static function opened(array $rows, ?array $next): array
    {
        return self::step($rows[0]) + self::weighed($rows) + ['gaps' => self::gaps($rows)]
            + (null !== $next && self::same($next, $rows[0]) ? ['onLine' => true] : []);
    }

    /**
     * @param non-empty-list<array<string, mixed>> $rows
     * @param array<string, mixed>|null            $next
     *
     * @return array<string, mixed>
     */
    private static function rejoined(array $rows, ?array $next): array
    {
        $card = $rows[0]['card'] ?? null;
        $bridges = array_column($rows, 'bridge');

        return ['from' => $rows[0]['from']]
            + (null === $card ? [] : ['card' => $card])
            + self::weighed($rows)
            + ['gaps' => self::gaps($rows), 'afterOpened' => self::games(array_column($rows, 'afterOpened'))]
            + ['bridge' => [
                'none' => (int) array_sum(array_column($bridges, 'none')),
                'cards' => array_map(static fn (array $of): array => [
                    'card' => $of[0]['card'],
                    'games' => (int) array_sum(array_column($of, 'games')),
                ], self::by(array_merge(...array_column($bridges, 'cards')), ['card'])),
            ]]
            + (\in_array($card, $next['pool'] ?? [], true) ? ['onLine' => true] : []);
    }

    /**
     * @param list<array<string, mixed>> $rows
     *
     * @return list<array{turns: int, games: int, wins: int}>
     */
    private static function gaps(array $rows): array
    {
        return array_map(
            static fn (array $of): array => ['turns' => $of[0]['turns']] + self::games($of),
            self::by(array_merge(...array_column($rows, 'gaps')), ['turns']),
        );
    }

    /**
     * @param list<array<string, mixed>> $rows none when nobody held the line
     *
     * @return array<string, mixed>
     */
    private static function weighed(array $rows): array
    {
        $values = array_column($rows, 'value');

        return self::games($rows) + ['value' => [
            'total' => (int) array_sum(array_column($values, 'total')),
            'inWins' => (int) array_sum(array_column($values, 'inWins')),
        ]];
    }

    /**
     * Those of one name together, in the order of a synthesis.
     *
     * @param array<array<string, mixed>> $rows
     * @param list<string>                $keys
     *
     * @return list<non-empty-list<array<string, mixed>>>
     */
    private static function by(array $rows, array $keys): array
    {
        $names = $by = [];
        foreach ($rows as $row) {
            $parts = SynthesisRows::name($row, $keys);
            $name = json_encode($parts, \JSON_THROW_ON_ERROR);
            $names[$name] = $parts;
            $by[$name][] = $row;
        }
        uksort($by, static fn (string $one, string $other): int
            => SynthesisRows::compare($names[$one], $names[$other]));

        return array_values($by);
    }
}
