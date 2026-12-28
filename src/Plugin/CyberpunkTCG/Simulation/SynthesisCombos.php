<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Simulation;

/**
 * The guard of the combos of a synthesis (cyberpunk E15/3.3, E17/2.5, `document/engine/combos.md#gardes`): they are written
 * when they are asked and only then, no row counts more than what holds it, a family keeps at most `limit` rows and none
 * without a value but the starts of the others, and nothing worth a place is put aside while one is left. It reads rows
 * their schema accepts, in an order {@see SynthesisRows} holds.
 */
final class SynthesisCombos
{
    public const string PART = 'combos';

    /** The suites outside the graph, a family of `combos` that is counted only when it is asked beside it. */
    public const string OUTSIDE = 'outside';

    public const array SEATS = ['deck', 'opponent'];

    /** The linked suites: the combos themselves. */
    public const string GRAPH = 'graph';

    /** The turns after the first card its last one may be played at. */
    private const int WIDEST = 3;

    /** @param array<string, mixed> $configuration */
    public static function isAsked(array $configuration): bool
    {
        return \in_array(self::PART, $configuration['synthesis'], true);
    }

    /**
     * Whether the configuration asks the suites outside the graph without the combos they are a family of.
     *
     * @param array<string, mixed> $configuration
     */
    public static function isOutsideAlone(array $configuration): bool
    {
        return \in_array(self::OUTSIDE, $configuration['synthesis'], true) && !self::isAsked($configuration);
    }

    /**
     * Each part written when it is asked, and only then.
     *
     * @param array<string, mixed> $position
     * @param array<string, mixed> $configuration
     *
     * @return iterable<string, string>
     */
    public static function unanswered(array $position, array $configuration, string $path): iterable
    {
        $asked = self::isAsked($configuration);
        if ($asked !== isset($position['combos'])) {
            yield $path => $asked ? 'demandé, pas compté' : 'compté sans être demandé';

            return;
        }
        $outside = \in_array(self::OUTSIDE, $configuration['synthesis'], true);
        foreach ($asked ? self::SEATS : [] as $seat) {
            if ($outside !== isset($position['combos'][$seat][self::OUTSIDE])) {
                $at = \sprintf('%s.%s.%s', $path, $seat, self::OUTSIDE);
                yield $at => $outside ? 'demandé, pas compté' : 'compté sans être demandé';
            }
        }
    }

    /**
     * @param array<string, mixed> $position
     *
     * @return iterable<string, string>
     */
    public static function violations(array $position, string $path): iterable
    {
        foreach (self::SEATS as $seat) {
            foreach (array_intersect([self::GRAPH, self::OUTSIDE], array_keys($position['combos'][$seat])) as $family) {
                $at = \sprintf('%s.%s.%s', $path, $seat, $family);
                yield from self::family($position['combos'][$seat][$family], $position['combos']['limit'], $at);
                $games = array_column($position['combos'][$seat][$family]['suites'], 'games');
                if ([] !== $games && max($games) > $position['games']) {
                    yield $at => 'une suite jouée dans plus de parties que la position n\'en a';
                }
            }
        }
    }

    /**
     * @param array<string, mixed> $family
     *
     * @return iterable<string, string>
     */
    private static function family(array $family, int $limit, string $path): iterable
    {
        $games = [];
        foreach ($family['suites'] as $row) {
            $games[implode('/', $row['cards'])] = $row['games'];
        }
        $starts = [];
        foreach ($family['suites'] as $row) {
            $at = \sprintf('%s.suites[%s]', $path, implode('/', $row['cards']));
            yield from self::row($row, $at);
            if (\count($row['cards']) > 2) {
                $start = implode('/', \array_slice($row['cards'], 0, -1));
                $starts[$start] = true;
                if ($row['games'] > ($games[$start] ?? 0)) {
                    yield $at => 'son début manque, ou a moins de parties qu\'elle';
                }
            }
        }
        yield from self::kept($family['suites'], $starts, $limit, $path);
        $full = $limit <= \count(array_filter($family['suites'], self::isWorth(...)));
        foreach ($family['others'] as $rank => $others) {
            $at = \sprintf('%s.others[%d]', $path, $others['length']);
            if ($others['length'] !== $rank + 2) {
                yield $at => 'pas une ligne par longueur : 2, 3, puis 4';
            }
            if (!$full && $others['value'] > 0) {
                yield $at => 'une value écartée alors qu\'il reste des places';
            }
            if ($others['plays'] < $others['distinct'] || (0 === $others['distinct'] && 0 !== $others['value'])) {
                yield $at => 'des suites écartées sans partie, ou une value sans suite';
            }
        }
    }

    /**
     * The `limit` greatest positive values, every length together, the order of the rows between two equal ones; any
     * other row is there as a start only.
     *
     * @param list<array<string, mixed>> $rows
     * @param array<string, true> $starts
     *
     * @return iterable<string, string>
     */
    private static function kept(array $rows, array $starts, int $limit, string $path): iterable
    {
        $worth = array_filter($rows, self::isWorth(...));
        uasort($worth, static fn (array $one, array $other): int => $other['value']['total'] <=> $one['value']['total']);
        foreach (array_diff_key($rows, \array_slice($worth, 0, $limit, true)) as $row) {
            $name = implode('/', $row['cards']);
            if (!isset($starts[$name])) {
                yield \sprintf('%s.suites[%s]', $path, $name) => self::isWorth($row)
                    ? \sprintf('au-delà des %d premières, et le début d\'aucune', $limit)
                    : 'une value nulle ou négative, et le début d\'aucune';
            }
        }
    }

    /** @param array<string, mixed> $row */
    private static function isWorth(array $row): bool
    {
        return $row['value']['total'] > 0;
    }

    /**
     * @param array<string, mixed> $row
     *
     * @return iterable<string, string>
     */
    private static function row(array $row, string $path): iterable
    {
        if ($row['wins'] > $row['games']) {
            yield $path => 'plus de victoires que de parties';
        }
        foreach (['startTurn', 'gap', 'powerPlayed', 'eddiesSpent', 'rivalPowerDefeated', 'gigsStolen'] as $sum) {
            if ($row[$sum]['inWins'] > $row[$sum]['total']) {
                yield $path.'.'.$sum => 'plus dans les victoires que dans toutes les parties';
            }
        }
        if ($row['gap']['total'] > self::WIDEST * $row['games']) {
            yield $path.'.gap' => 'plus de trois tours d\'écart par partie';
        }
        if ($row['startTurn']['total'] < $row['games']) {
            yield $path.'.startTurn' => 'un départ avant le tour 1';
        }
        $examples = $row['examples'];
        sort($examples);
        if ($examples !== $row['examples'] || \count($examples) !== min(3, $row['games'])) {
            yield $path.'.examples' => 'pas ses trois premiers rangs, croissants';
        }
        if ($row['opponentLists'] > $row['games']) {
            yield $path.'.opponentLists' => 'plus de listes que de parties';
        }
        if (isset($row['ways'])) {
            yield from self::ways($row, $path.'.ways');
        }
    }

    /**
     * @param array<string, mixed> $row
     *
     * @return iterable<string, string>
     */
    private static function ways(array $row, string $path): iterable
    {
        ['distinct' => $distinct, 'most' => $most] = $row['ways'];
        $games = array_sum(array_column($most, 'games'));
        if (\count($most) !== min(3, $distinct) || $distinct - \count($most) > $row['games'] - $games) {
            yield $path => 'plus de façons que de parties, ou pas les trois plus jouées';
        }
        if ($games > $row['games'] || array_sum(array_column($most, 'wins')) > $row['wins']) {
            yield $path => 'plus de parties ou de victoires que sa combo';
        }
        $before = \PHP_INT_MAX;
        foreach ($most as $rank => $way) {
            $at = \sprintf('%s.most[%d]', $path, $rank);
            if ($way['games'] > $before || $way['wins'] > $way['games']) {
                yield $at => 'plus jouée que la précédente, ou plus de victoires que de parties';
            }
            if ([] === $way['turns'][0] || [] === $way['turns'][\count($way['turns']) - 1]) {
                yield $at => 'un tour vide au début ou à la fin';
            }
            if (!self::holds($way['turns'], $row['cards'])) {
                yield $at => 'ne contient pas les cartes de sa combo, dans des tours qui se suivent';
            }
            $before = $way['games'];
        }
    }

    /**
     * Each card in a turn that is not before the one of the card before it, the first card at the first turn and the
     * last one at the last: taking every card at its earliest turn finds such a reading when there is one.
     *
     * @param list<list<string>> $turns
     * @param list<string> $cards
     */
    private static function holds(array $turns, array $cards): bool
    {
        $last = \count($turns) - 1;
        $at = 0;
        foreach ($cards as $rank => $card) {
            if ($rank === \count($cards) - 1) {
                $at = $last;
            }
            while ($at <= $last && !\in_array($card, $turns[$at], true)) {
                ++$at;
            }
            if ($at > $last || (0 === $rank && 0 !== $at)) {
                return false;
            }
            unset($turns[$at][array_search($card, $turns[$at], true)]);
        }

        return true;
    }
}
