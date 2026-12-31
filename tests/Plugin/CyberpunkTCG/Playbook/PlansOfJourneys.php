<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Playbook;

/**
 * **The game plans of one position, derived from the journeys its campaigns wrote** (`document/playbook/README.md#plan`):
 * the reading of the contract the example is held to, and that {@see DeckPlansTest} holds the derivation to.
 *
 * @phpstan-type Told array{campaign: string, signature: string, journeys: array<string, mixed>}
 */
final class PlansOfJourneys
{
    /**
     * @param non-empty-list<Told> $told       what each campaign wrote, by campaign, then by signature
     * @param bool                 $generalist whether these are all the opponents, and not one signature
     *
     * @return array<string, mixed> the answer of the position
     */
    public static function of(array $told, bool $generalist = false): array
    {
        $rows = $others = [];
        $none = ['games' => 0, 'wins' => 0];
        $all = $none;
        foreach ($told as ['campaign' => $campaign, 'signature' => $signature, 'journeys' => $journeys]) {
            self::add($none, $journeys['none']);
            self::add($all, $journeys['none']);
            foreach ($journeys['rows'] as $row) {
                $rows[self::name($row['steps'])][] = ['campaign' => $campaign, 'signature' => $signature] + $row;
                if (1 === \count($row['steps'])) {
                    self::add($all, $row);
                }
            }
            foreach ($journeys['others'] as $other) {
                $others[$other['length']] ??= ['length' => $other['length'], 'games' => 0];
                $others[$other['length']]['games'] += $other['plays'];
            }
        }
        ksort($others);
        $plans = array_map(static fn (array $of): array => self::sum($of, $generalist), $rows);
        uksort($plans, static fn (string $one, string $other): int
            => self::rank($plans[$one]) <=> self::rank($plans[$other]));
        $answers = [];
        foreach ($plans as $name => $plan) {
            $answers[] = self::judged($plan, $rows[$name], array_values($plans));
        }

        return ['answer' => 'weighed', 'campaigns' => array_values(array_unique(array_column($told, 'campaign')))]
            + $all + ['none' => $none, 'plans' => $answers, 'others' => array_values($others)];
    }

    /** @param array<array<string, mixed>> $steps */
    public static function name(array $steps): string
    {
        return implode(' > ', array_map(JourneysOfGames::name(...), $steps));
    }

    /**
     * @param array<string, mixed> $plan
     *
     * @return list<mixed> the greatest total value first, then the shortest, then the order of the steps, where a
     *                     shorter pool comes before those that begin like it
     */
    private static function rank(array $plan): array
    {
        return [-$plan['value']['total'], \count($plan['steps']), array_map(
            static fn (array $step): string => implode("\x01", $step['pool'])."\x00".json_encode($step['intention']),
            $plan['steps'],
        )];
    }

    /**
     * @param non-empty-list<array<string, mixed>> $rows the same journey, a row by campaign and by signature
     *
     * @return array<string, mixed> all a plan holds but what its line decides
     */
    private static function sum(array $rows, bool $generalist): array
    {
        $signatures = array_values(array_unique(array_column($rows, 'signature')));
        sort($signatures, \SORT_STRING);
        $steps = [];
        foreach ($rows[0]['steps'] as $place => $step) {
            $turns = array_map(static fn (array $row): array => $row['steps'][$place]['startTurn'], $rows);
            $steps[] = ['startTurn' => self::total($turns)] + $step;
        }
        $games = [];
        foreach ($rows as $row) {
            foreach ($row['examples'] as $rank) {
                $games[$row['campaign']][] = $rank;
            }
        }
        $examples = [];
        foreach ($games as $campaign => $ranks) {
            sort($ranks);
            foreach ($ranks as $rank) {
                $examples[] = ['campaign' => (string) $campaign, 'rank' => $rank];
            }
        }

        return ['steps' => $steps]
            + ($generalist ? ['signatures' => $signatures] : [])
            + ['campaigns' => array_values(array_unique(array_column($rows, 'campaign')))]
            + self::games($rows)
            + ['value' => self::total(array_column($rows, 'value')), 'gap' => self::total(array_column($rows, 'gap'))]
            + ['examples' => \array_slice($examples, 0, 3)];
    }

    /**
     * @param array<string, mixed>       $plan
     * @param list<array<string, mixed>> $rows  its journeys
     * @param list<array<string, mixed>> $plans every one of the position, in its order: the first that goes on is the line
     *
     * @return array<string, mixed>
     */
    private static function judged(array $plan, array $rows, array $plans): array
    {
        $length = \count($plan['steps']);
        $line = null;
        foreach ($plans as $other) {
            if (\count($other['steps']) > $length
                && self::name(\array_slice($other['steps'], 0, $length)) === self::name($plan['steps'])) {
                $line = array_map(self::step(...), $other['steps']);
                break;
            }
        }
        $next = $line[$length] ?? null;
        $branches = [];
        foreach (array_merge(...array_column($rows, 'followed')) as $followed) {
            $branches[JourneysOfGames::name($followed)][] = $followed;
        }
        ksort($branches, \SORT_STRING);
        $kept = null === $next ? [] : $branches[JourneysOfGames::name($next)] ?? [];
        if (null !== $next) {
            unset($branches[JourneysOfGames::name($next)]);
        }

        return $plan + ['line' => $line, 'outcomes' => [
            'held' => null === $next ? null : self::weighed($kept),
            'drifts' => array_map(
                static fn (array $of): array => self::step($of[0]) + self::weighed($of),
                array_values($branches),
            ),
            'break' => self::broken(array_column($rows, 'interrupted'), $next),
            'gameOver' => self::games(array_column($rows, 'gameOver')),
        ]];
    }

    /**
     * @param list<array<string, mixed>> $issues
     * @param array<string, mixed>|null  $next   the step of the line that was waited for
     *
     * @return array<string, mixed>
     */
    private static function broken(array $issues, ?array $next): array
    {
        $issues = array_values(array_filter($issues, static fn (array $issue): bool => $issue['games'] > 0));
        $after = array_column($issues, 'after');
        $break = self::games($issues);
        if ([] === $issues || \count($after) !== \count($issues)) {
            return $break;
        }
        $opened = $rejoined = [];
        foreach (array_merge(...array_column($after, 'opened')) as $row) {
            $opened[JourneysOfGames::name($row)][] = $row;
        }
        foreach (array_merge(...array_column($after, 'rejoined')) as $row) {
            // `start` before `left`, then by the card.
            $rejoined[('start' === $row['from'] ? '0' : '1').($row['card'] ?? '')][] = $row;
        }
        ksort($opened, \SORT_STRING);
        ksort($rejoined, \SORT_STRING);
        $onLine = static fn (bool $is): array => $is ? ['onLine' => true] : [];

        return $break + ['after' => [
            'opened' => array_map(static fn (array $of): array => self::step($of[0])
                + $onLine(null !== $next && JourneysOfGames::name($next) === JourneysOfGames::name($of[0]))
                + self::weighed($of) + ['gaps' => self::gaps($of)], array_values($opened)),
            'notOpened' => self::games(array_column($after, 'notOpened')),
            'rejoined' => array_map(static fn (array $of): array
                => array_intersect_key($of[0], ['from' => 0, 'card' => 0])
                + $onLine(isset($of[0]['card']) && \in_array($of[0]['card'], $next['pool'] ?? [], true))
                + self::weighed($of) + ['gaps' => self::gaps($of)]
                + ['afterOpened' => self::games(array_column($of, 'afterOpened'))]
                + ['bridge' => self::bridge(array_column($of, 'bridge'))], array_values($rejoined)),
            'notRejoined' => self::games(array_column($after, 'notRejoined')),
        ]];
    }

    /**
     * @param list<array<string, mixed>> $rows
     *
     * @return list<array<string, mixed>>
     */
    private static function gaps(array $rows): array
    {
        $gaps = [];
        foreach (array_merge(...array_column($rows, 'gaps')) as $gap) {
            $gaps[$gap['turns']][] = $gap;
        }
        ksort($gaps);

        return array_map(
            static fn (int $turns, array $of): array => ['turns' => $turns] + self::games($of),
            array_keys($gaps),
            array_values($gaps),
        );
    }

    /**
     * @param list<array<string, mixed>> $bridges
     *
     * @return array<string, mixed>
     */
    private static function bridge(array $bridges): array
    {
        $cards = [];
        foreach (array_merge(...array_column($bridges, 'cards')) as $card) {
            $cards[$card['card']] ??= ['card' => $card['card'], 'games' => 0];
            $cards[$card['card']]['games'] += $card['games'];
        }
        ksort($cards, \SORT_STRING);

        return ['none' => array_sum(array_column($bridges, 'none')), 'cards' => array_values($cards)];
    }

    /**
     * @param array<string, mixed> $row
     *
     * @return array<string, mixed>
     */
    private static function step(array $row): array
    {
        return ['pool' => $row['pool'], 'intention' => $row['intention']];
    }

    /**
     * @param list<array<string, mixed>> $rows
     *
     * @return array<string, mixed>
     */
    private static function weighed(array $rows): array
    {
        return self::games($rows) + ['value' => self::total(array_column($rows, 'value'))];
    }

    /**
     * @param list<array<string, mixed>> $rows
     *
     * @return array{games: int, wins: int}
     */
    private static function games(array $rows): array
    {
        $sum = ['games' => 0, 'wins' => 0];
        foreach ($rows as $row) {
            self::add($sum, $row);
        }

        return $sum;
    }

    /**
     * @param array<array<string, int>> $sums
     *
     * @return array{total: int, inWins: int}
     */
    private static function total(array $sums): array
    {
        return [
            'total' => (int) array_sum(array_column($sums, 'total')),
            'inWins' => (int) array_sum(array_column($sums, 'inWins')),
        ];
    }

    /**
     * @param array{games: int, wins: int} $into
     * @param array<string, mixed>          $row
     *
     * @param-out array{games: int, wins: int} $into
     */
    private static function add(array &$into, array $row): void
    {
        $into['games'] += (int) $row['games'];
        $into['wins'] += (int) $row['wins'];
    }
}
