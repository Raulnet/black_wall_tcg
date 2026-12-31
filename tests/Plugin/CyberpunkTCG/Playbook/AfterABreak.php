<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Playbook;

/**
 * **What follows a BREAK, for one seat, derived from the facts of its games**
 * (`document/playbook/README.md#suite-break`): the reading of the contract the example, and what the
 * engine counts (`AfterABreakPlayedTest`), are held to.
 *
 * @phpstan-import-type Step from JourneysOfGames
 * @phpstan-import-type Time from JourneysOfGames
 *
 * @phpstan-type Again array{rank: int, from: string, to: int, order: list<mixed>}
 */
final class AfterABreak
{
    /** @var array<string, mixed> */
    private array $interrupted = ['games' => 0, 'wins' => 0];

    public function __construct(private readonly JourneysOfGames $told, private readonly string $seat)
    {
    }

    /** @return array<string, mixed> an issue of a synthesis, with its rows in their order */
    public function interrupted(): array
    {
        $issue = $this->interrupted;
        foreach (['opened', 'rejoined'] as $fact) {
            if (isset($issue['after'])) {
                ksort($issue['after'][$fact], \SORT_STRING);
                $issue['after'][$fact] = array_map(self::listed(...), array_values($issue['after'][$fact]));
            }
        }

        return $issue;
    }

    /**
     * The journey that starts with these many steps, if this game broke it.
     *
     * @param array<string, mixed>       $game
     * @param list<array<string, mixed>> $acts
     */
    public function addJourney(array $game, array $acts, int $length): void
    {
        $steps = $this->told->steps($game, $acts);
        $closing = $steps[$length - 1]['from'] + JourneysOfGames::WINDOW;
        $next = $steps[$length] ?? null;
        if (\count($game[$this->seat]['turns']) <= $closing || (null !== $next && $next['from'] <= $closing)) {
            return;
        }
        $returns = [];
        foreach ($this->told->times($game, $acts) as $time) {
            foreach (['start' => $steps[0], 'left' => $steps[$length - 1]] as $from => $old) {
                if ($time['from'] > $closing && $time['step'] === $old['step']) {
                    $returns[] = self::again($time['ranks'][0], $from, $time['to'], JourneysOfGames::order($time));
                }
            }
        }
        $this->add($game, $closing, $next, $returns, $steps[$length - 1]['ranks']);
    }

    /**
     * The start of a chain, if this game broke it: played, and at none of its times followed.
     *
     * @param array<string, mixed>       $game
     * @param list<array<string, mixed>> $acts
     * @param array<string, mixed>       $start
     */
    public function addStart(array $game, array $acts, array $start): void
    {
        $plays = JourneysOfGames::plays($game[$this->seat]);
        $times = JourneysOfGames::ranks($plays, $game[$this->seat]['links'], $start);
        foreach ($times as $ranks) {
            $followed = array_filter(
                $this->linked($game, $ranks),
                static fn (int $rank): bool => $rank > max(0, ...$ranks)
                    && $plays[$rank]['turn'] <= $plays[$ranks[0]]['turn'] + JourneysOfGames::WINDOW,
            );
            if ([] !== $followed) {
                return;
            }
        }
        $closing = [] === $times ? \PHP_INT_MAX : $plays[$times[0][0]]['turn'] + JourneysOfGames::WINDOW;
        if (\count($game[$this->seat]['turns']) <= $closing) {
            return;
        }
        $returns = [];
        foreach ($times as $ranks) {
            if ($plays[$ranks[0]]['turn'] > $closing) {
                $returns[] = self::again($ranks[0], 'start', $plays[max(0, ...$ranks)]['turn'], $ranks);
            }
        }
        $new = array_filter(
            $this->told->steps($game, $acts),
            static fn (array $step): bool => $step['from'] > $closing && !\in_array($step['ranks'], $times, true),
        );
        $this->add($game, $closing, array_shift($new), $returns, $times[0]);
    }

    /**
     * @param array<string, mixed> $game
     * @param Time|null            $new     the first new step after the BREAK
     * @param list<Again>          $returns the times the old plan was played again
     * @param list<int>            $left    the cards it was left with
     */
    private function add(array $game, int $closing, ?array $new, array $returns, array $left): void
    {
        $won = $game['winner'] === $this->seat;
        $plays = JourneysOfGames::plays($game[$this->seat]);
        $value = fn (int $to): int => JourneysOfGames::value($game, $this->seat, $closing + 1, $to);
        foreach ($this->linked($game, $left) as $rank) {
            if ($plays[$rank]['turn'] > $closing) {
                $returns[] = self::again($rank, 'left', $plays[$rank]['turn']);
            }
        }
        self::count($this->interrupted, $won);
        $none = ['games' => 0, 'wins' => 0];
        $this->interrupted['after'] ??= ['opened' => [], 'notOpened' => $none]
            + ['rejoined' => [], 'notRejoined' => $none];
        $after = &$this->interrupted['after'];
        if (null === $new) {
            self::count($after['notOpened'], $won);
        } else {
            $row = &$after['opened'][JourneysOfGames::name($new['step'])];
            $row ??= $new['step'] + self::row();
            self::played($row, $new['from'] - $closing, $value($new['to']), $won);
        }
        if ([] === $returns) {
            self::count($after['notRejoined'], $won);

            return;
        }
        // By the place of its first card; the same card makes the whole return first.
        $place = static fn (array $one): array => [$one['rank'], 'start' !== $one['from'], $one['order']];
        usort($returns, static fn (array $one, array $other): int => $place($one) <=> $place($other));
        ['rank' => $rank, 'from' => $from, 'to' => $to] = $returns[0];
        $which = ['from' => $from] + ('left' === $from ? ['card' => $plays[$rank]['card']] : []);
        // `start` before `left`, then by the card.
        $row = &$after['rejoined'][('start' === $from ? '0' : '1').($which['card'] ?? '')];
        $row ??= $which + self::row() + ['afterOpened' => $none, 'bridge' => ['none' => 0, 'cards' => []]];
        self::played($row, $plays[$rank]['turn'] - $closing, $value($to), $won);
        if (null !== $new && $new['ranks'][0] < $rank) {
            self::count($row['afterOpened'], $won);
        }
        self::cross($row['bridge'], \array_slice($plays, 0, $rank), $closing);
    }

    /**
     * @param array<string, mixed>                 $bridge
     * @param list<array{card: string, turn: int}> $before what was played before the first card of the return
     */
    private static function cross(array &$bridge, array $before, int $closing): void
    {
        $since = array_filter($before, static fn (array $play): bool => $play['turn'] > $closing);
        $bridge['none'] += [] === $since ? 1 : 0;
        foreach (array_unique(array_column($since, 'card')) as $card) {
            $bridge['cards'][$card] ??= ['card' => $card, 'games' => 0];
            ++$bridge['cards'][$card]['games'];
        }
    }

    /**
     * @param array<string, mixed> $game
     * @param list<int>            $ranks
     *
     * @return list<int> the cards played with a real link, made in time, to one of these
     */
    private function linked(array $game, array $ranks): array
    {
        $plays = JourneysOfGames::plays($game[$this->seat]);
        $linked = [];
        foreach ($game[$this->seat]['links'] as $link) {
            [$first, $second] = [min($link['from'], $link['to']), max($link['from'], $link['to'])];
            if (\in_array($first, $ranks, true) && !\in_array($second, $ranks, true)
                && $link['turn'] === $plays[$second]['turn']) {
                $linked[] = $second;
            }
        }

        return $linked;
    }

    /**
     * @param list<mixed> $order which of two times that start with the same card is read
     *
     * @return Again
     */
    private static function again(int $rank, string $from, int $to, array $order = []): array
    {
        return ['rank' => $rank, 'from' => $from, 'to' => $to, 'order' => $order];
    }

    /** @return array<string, mixed> */
    private static function row(): array
    {
        return ['games' => 0, 'wins' => 0, 'value' => ['total' => 0, 'inWins' => 0], 'gaps' => []];
    }

    /** @param array<string, mixed> $row */
    private static function played(array &$row, int $turns, int $value, bool $won): void
    {
        self::count($row, $won);
        $row['value']['total'] += $value;
        $row['value']['inWins'] += $won ? $value : 0;
        $row['gaps'][$turns] ??= ['turns' => $turns, 'games' => 0, 'wins' => 0];
        self::count($row['gaps'][$turns], $won);
    }

    /** @param array<string, mixed> $into */
    private static function count(array &$into, bool $won): void
    {
        ++$into['games'];
        $into['wins'] += (int) $won;
    }

    /**
     * @param array<string, mixed> $row
     *
     * @return array<string, mixed>
     */
    private static function listed(array $row): array
    {
        ksort($row['gaps']);
        $row['gaps'] = array_values($row['gaps']);
        if (isset($row['bridge'])) {
            ksort($row['bridge']['cards'], \SORT_STRING);
            $row['bridge']['cards'] = array_values($row['bridge']['cards']);
        }

        return $row;
    }
}
