<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Playbook;

use App\Plugin\CyberpunkTCG\Simulation\Combos\ComboLinks;

/**
 * **The journeys of one seat, derived from the facts of its games** (`document/playbook/README.md#parcours`): the
 * reading of the contract the example is held to. The engine counts none before E18/2.1.
 *
 * @phpstan-type Step array{pool: list<string>, intention: mixed}
 * @phpstan-type Time array{ranks: list<int>, step: Step, from: int, to: int, value: int}
 */
final class JourneysOfGames
{
    /** The last own turn of a window is the third after that of its first card. */
    public const int WINDOW = 3;

    /** @var array<string, array<string, mixed>> */
    private array $rows = [];

    /** @var array<string, mixed> the games without a step */
    private array $none = ['games' => 0, 'wins' => 0];

    /** @param list<array<string, mixed>> $named the plays named to the campaign, each with its intention */
    public function __construct(private readonly array $named, private readonly string $seat)
    {
    }

    /**
     * @param array<string, mixed>       $game
     * @param list<array<string, mixed>> $acts what its cards took from the other seat
     */
    public function add(array $game, array $acts): void
    {
        $won = $game['winner'] === $this->seat;
        $steps = $this->steps($game, $acts);
        if ([] === $steps) {
            self::count($this->none, $won);
        }
        for ($length = 1; $length <= \count($steps); ++$length) {
            $this->addStart($game, \array_slice($steps, 0, $length), $steps[$length] ?? null, $won);
        }
    }

    /** @return array<string, mixed> */
    public function none(): array
    {
        return $this->none;
    }

    /** @return list<array<string, mixed>> by their steps, a start before what it starts */
    public function rows(): array
    {
        $names = static fn (array $row): array => array_map(self::name(...), $row['steps']);
        $rows = array_values($this->rows);
        usort($rows, static function (array $one, array $other) use ($names): int {
            [$first, $second] = [$names($one), $names($other)];
            foreach ($first as $place => $name) {
                if ($name !== ($second[$place] ?? null)) {
                    return isset($second[$place]) ? strcmp($name, $second[$place]) : 1;
                }
            }

            return \count($first) <=> \count($second);
        });

        return array_map(static fn (array $row): array => ['followed' => array_values($row['followed'])] + $row, $rows);
    }

    /**
     * @param array<string, mixed> $game
     * @param non-empty-list<Time> $steps
     * @param Time|null            $next  the step that came after them, whenever it did
     */
    private function addStart(array $game, array $steps, ?array $next, bool $won): void
    {
        $zero = ['total' => 0, 'inWins' => 0];
        $issue = ['games' => 0, 'wins' => 0];
        $name = implode(' > ', array_map(static fn (array $time): string => self::name($time['step']), $steps));
        $started = array_map(static fn (array $time): array => $time['step'] + ['startTurn' => $zero], $steps);
        $this->rows[$name] ??= ['steps' => $started] + $issue
            + ['value' => $zero, 'gap' => $zero, 'opponentLists' => 1, 'examples' => []]
            + ['followed' => [], 'interrupted' => $issue, 'gameOver' => $issue];
        $row = &$this->rows[$name];
        [$from, $to] = [$steps[0]['from'], max(array_column($steps, 'to'))];
        self::count($row, $won);
        self::sum($row['value'], self::value($game, $this->seat, $from, $to), $won);
        self::sum($row['gap'], $to - $from, $won);
        if (\count($row['examples']) < 3) {
            $row['examples'][] = $game['rank'];
        }
        foreach ($steps as $place => $time) {
            self::sum($row['steps'][$place]['startTurn'], $time['from'], $won);
        }

        $closing = $steps[\count($steps) - 1]['from'] + self::WINDOW;
        if (null === $next || $next['from'] > $closing) {
            // None of these games ends during the turn a window closes with: the number of its turns is enough here.
            self::count($row[\count($game[$this->seat]['turns']) > $closing ? 'interrupted' : 'gameOver'], $won);

            return;
        }
        $followed = &$row['followed'][self::name($next['step'])];
        $followed ??= $next['step'] + $issue + ['value' => $zero];
        self::count($followed, $won);
        self::sum($followed['value'], self::value($game, $this->seat, $from, max($to, $next['to'])), $won);
    }

    /**
     * The longest named play from each card; not one all of whose cards are in a longer one; the same step once.
     *
     * @param array<string, mixed>       $game
     * @param list<array<string, mixed>> $acts
     *
     * @return list<Time> by the place of their first card
     */
    public function steps(array $game, array $acts): array
    {
        $longest = [];
        foreach ($this->times($game, $acts) as $time) {
            $root = $time['ranks'][0];
            if (!isset($longest[$root]) || self::order($time) < self::order($longest[$root])) {
                $longest[$root] = $time;
            }
        }
        ksort($longest);
        $steps = [];
        foreach ($longest as $time) {
            foreach ($longest as $other) {
                if (\count($other['ranks']) > \count($time['ranks'])
                    && [] === array_diff($time['ranks'], $other['ranks'])) {
                    continue 2;
                }
            }
            $steps[self::name($time['step'])] ??= $time;
        }

        return array_values($steps);
    }

    /**
     * @param Time $time
     *
     * @return list<mixed>
     */
    public static function order(array $time): array
    {
        return [-\count($time['ranks']), -$time['value'], $time['to'], $time['ranks']];
    }

    /**
     * @param array<string, mixed>       $game
     * @param list<array<string, mixed>> $acts
     *
     * @return list<Time> each time a named play was played
     */
    public function times(array $game, array $acts): array
    {
        $plays = self::plays($game[$this->seat]);
        $acted = [];
        foreach ($acts as $act) {
            $acted[$act['play']] = max($acted[$act['play']] ?? 0, $act['turn']);
        }

        $times = [];
        foreach ($this->named as $play) {
            $pool = array_values(array_unique($play['cards']));
            sort($pool, \SORT_STRING);
            foreach (self::ranks($plays, $game[$this->seat]['links'], $play) as $ranks) {
                $last = $ranks[\count($ranks) - 1];
                $to = 1 === \count($ranks) ? $acted[$last] ?? null : $plays[$last]['turn'];
                if (null === $to) {
                    continue;
                }
                $from = $plays[$ranks[0]]['turn'];
                $times[] = [
                    'ranks' => $ranks,
                    'step' => ['pool' => $pool, 'intention' => $play['intention']],
                    'from' => $from,
                    'to' => $to,
                    'value' => self::value($game, $this->seat, $from, $to),
                ];
            }
        }

        return $times;
    }

    /**
     * @param array<string, mixed> $seat
     *
     * @return list<array{card: string, turn: int}> what it played, in order
     */
    public static function plays(array $seat): array
    {
        $plays = [];
        foreach ($seat['turns'] as $rank => $turn) {
            foreach ($turn['plays'] as $card) {
                $plays[] = ['card' => $card, 'turn' => $rank + 1];
            }
        }

        return $plays;
    }

    /**
     * @param list<array{card: string, turn: int}> $plays
     * @param list<array<string, mixed>>           $links
     * @param array<string, mixed>                 $play
     *
     * @return list<list<int>> where its cards were played in its order and its window, with its links and no other
     */
    public static function ranks(array $plays, array $links, array $play): array
    {
        $times = [[]];
        foreach ($play['cards'] as $card) {
            $longer = [];
            foreach ($times as $ranks) {
                for ($next = [] === $ranks ? 0 : max($ranks) + 1; $next < \count($plays); ++$next) {
                    if ($card === $plays[$next]['card']
                        && $plays[$next]['turn'] <= $plays[$ranks[0] ?? $next]['turn'] + self::WINDOW) {
                        $longer[] = [...$ranks, $next];
                    }
                }
            }
            $times = $longer;
        }

        return array_values(array_filter(
            $times,
            static fn (array $ranks): bool => self::between($links, $plays, $ranks) === $play['links'],
        ));
    }

    /**
     * What links these cards, each link made by the turn of its later card.
     *
     * @param list<array<string, mixed>>           $links
     * @param list<array{card: string, turn: int}> $plays
     * @param list<int>                            $ranks
     *
     * @return list<array{from: int, to: int, form: string}>
     */
    private static function between(array $links, array $plays, array $ranks): array
    {
        $place = array_flip($ranks);
        $between = [];
        foreach ($links as $link) {
            if (isset($place[$link['from']], $place[$link['to']])
                && $link['turn'] === $plays[max($link['from'], $link['to'])]['turn']) {
                $between[] = ['from' => $place[$link['from']], 'to' => $place[$link['to']], 'form' => $link['form']];
            }
        }
        usort(
            $between,
            static fn (array $one, array $other): int => ComboLinks::order($one) <=> ComboLinks::order($other),
        );

        return $between;
    }

    /** @param array<string, mixed> $game */
    public static function value(array $game, string $seat, int $from, int $to): int
    {
        $lead = static function (string $side, int $turn) use ($game): int {
            $leads = array_column($game[$side]['turns'], 'lead');

            return $turn < 1 ? 0 : $leads[min($turn, \count($leads)) - 1];
        };
        [$rival, $later] = 'deck' === $seat ? ['opponent', 0] : ['deck', 1];

        return $lead($seat, $to) - $lead($seat, $from - 1)
            - ($lead($rival, $to + $later) - $lead($rival, $from - 1 + $later));
    }

    /** @param array<string, mixed> $step */
    public static function name(array $step): string
    {
        return implode(' ', $step['pool']).' '.json_encode($step['intention'], \JSON_THROW_ON_ERROR);
    }

    /** @param array<string, mixed> $into */
    private static function count(array &$into, bool $won): void
    {
        ++$into['games'];
        $into['wins'] += (int) $won;
    }

    /** @param array{total: int, inWins: int} $into */
    private static function sum(array &$into, int $amount, bool $won): void
    {
        $into['total'] += $amount;
        $into['inWins'] += $won ? $amount : 0;
    }
}
