<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Simulation;

/**
 * The guard of the combos of a synthesis (cyberpunk E15/3.3, `document/engine/combos.md#gardes`): they are written when they
 * are asked and only then, no row counts more than what holds it, and nothing is put aside while places are left. It
 * reads rows their schema accepts, in an order {@see SynthesisRows} holds.
 */
final class SynthesisCombos
{
    public const string PART = 'combos';

    public const array SEATS = ['deck', 'opponent'];

    public const array FAMILIES = ['graph', 'outside'];

    /** The turns after the first card its last one may be played at. */
    private const int WIDEST = 3;

    /** @param array<string, mixed> $configuration */
    public static function isAsked(array $configuration): bool
    {
        return \in_array(self::PART, $configuration['synthesis'], true);
    }

    /**
     * @param array<string, mixed> $position
     *
     * @return iterable<string, string>
     */
    public static function violations(array $position, string $path): iterable
    {
        foreach (self::SEATS as $seat) {
            foreach (self::FAMILIES as $family) {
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
        $written = [];
        foreach ($family['suites'] as $row) {
            $at = \sprintf('%s.suites[%s]', $path, implode('/', $row['cards']));
            yield from self::row($row, $at);
            $length = \count($row['cards']);
            $written[$length] = ($written[$length] ?? 0) + 1;
            if ($length > 2) {
                $start = implode('/', \array_slice($row['cards'], 0, -1));
                $starts[$start] = $length - 1;
                if ($row['games'] > ($games[$start] ?? 0)) {
                    yield $at => 'son début manque, ou a moins de parties qu\'elle';
                }
            }
        }
        $lengths = array_count_values($starts);
        foreach ($family['others'] as $rank => $others) {
            $at = \sprintf('%s.others[%d]', $path, $others['length']);
            if ($others['length'] !== $rank + 2) {
                yield $at => 'pas une ligne par longueur : 2, 3, puis 4';
            }
            $length = $others['length'];
            if (($written[$length] ?? 0) - ($lengths[$length] ?? 0) > $limit) {
                yield $at => \sprintf('plus de %d suites écrites qui ne sont le début d\'aucune', $limit);
            }
            if ($others['distinct'] > 0 && ($written[$length] ?? 0) < $limit) {
                yield $at => 'des suites écartées alors qu\'il reste des places';
            }
            if ($others['plays'] < $others['distinct'] || (0 === $others['distinct'] && 0 !== $others['value'])) {
                yield $at => 'des suites écartées sans partie, ou une value sans suite';
            }
        }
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
