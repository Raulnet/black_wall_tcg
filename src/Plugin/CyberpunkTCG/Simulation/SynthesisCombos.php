<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Simulation;

use App\Plugin\CyberpunkTCG\Simulation\Combos\ComboDefinition;
use App\Plugin\CyberpunkTCG\Simulation\Combos\ComboLinks;

/**
 * The guard of the chains of a synthesis (cyberpunk E15/3.3, E17/2.5, 2.8, `document/engine/combos.md#gardes`): they are
 * written when they are asked and only then, each card after the first is linked to one before it, no row counts more than
 * what holds it, a seat keeps at most `limit` rows and none without a value but the named ones and the starts of the others, and nothing
 * worth a place is put aside while one is left. It reads rows their schema accepts, in an order {@see SynthesisRows} holds.
 */
final class SynthesisCombos
{
    public const string PART = 'combos';

    public const array SEATS = ['deck', 'opponent'];

    /** The turns after the first card its last one may be played at. */
    private const int WIDEST = 3;

    /** @param array<string, mixed> $configuration */
    public static function isAsked(array $configuration): bool
    {
        return \in_array(self::PART, $configuration['synthesis'], true);
    }

    /**
     * Written when they are asked, as chains, and only then.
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
        if (!$asked) {
            return;
        }
        $former = false;
        foreach (self::SEATS as $seat) {
            if (ComboDefinition::Chain !== ComboDefinition::of($position['combos'][$seat])) {
                yield $path.'.'.$seat => 'des combos d\'un format d\'avant, pas des chaînes';
                $former = true;

                continue;
            }
            $chains = $position['combos'][$seat][ComboDefinition::Chain->key()];
            $at = \sprintf('%s.%s.%s.starts', $path, $seat, ComboDefinition::Chain->key());
            yield from SynthesisNamedPlays::unanswered(
                $chains,
                $seat,
                $configuration,
                \sprintf('%s.%s.%s', $path, $seat, ComboDefinition::Chain->key()),
            );
            yield from SynthesisGains::unanswered(
                $chains,
                $configuration,
                \sprintf('%s.%s.%s', $path, $seat, ComboDefinition::Chain->key()),
            );
            yield from SynthesisStarts::unanswered($chains, $configuration, $at);
            yield from SynthesisRivalPlays::unanswered($chains, $configuration, $at);
        }
        if (!$former) {
            yield from SynthesisCounters::unanswered($position['combos'], $configuration, $path);
            yield from SynthesisJourneys::unanswered($position['combos'], $configuration, $path);
            yield from SynthesisAfter::unanswered($position['combos'], $configuration, $path);
        }
    }

    /**
     * The combos of a former format are not checked again: nothing writes them any more.
     *
     * @param array<string, mixed> $position
     *
     * @return iterable<string, string>
     */
    public static function violations(array $position, string $path): iterable
    {
        foreach (self::SEATS as $seat) {
            $chains = $position['combos'][$seat][ComboDefinition::Chain->key()] ?? null;
            if (null === $chains) {
                continue;
            }
            $at = \sprintf('%s.%s.%s', $path, $seat, ComboDefinition::Chain->key());
            yield from self::chains($chains, $position['combos']['limit'], $at);
            yield from SynthesisNamedPlays::violations($chains, $at);
            yield from SynthesisGains::violations($chains, $position['combos']['points'], $at);
            yield from SynthesisStarts::violations($chains, $position['games'], $at.'.starts');
            $games = array_column($chains['suites'], 'games');
            if ([] !== $games && max($games) > $position['games']) {
                yield $at => 'une chaîne jouée dans plus de parties que la position n\'en a';
            }
        }
        yield from SynthesisCounters::violations($position['combos'], $position['games'], $path);
        yield from SynthesisJourneys::violations($position['combos'], $position['games'], $path);
        yield from SynthesisAfter::violations($position['combos'], $path);
    }

    /**
     * @param array<string, mixed> $chains
     *
     * @return iterable<string, string>
     */
    private static function chains(array $chains, int $limit, string $path): iterable
    {
        $games = [];
        foreach ($chains['suites'] as $row) {
            $games[ComboLinks::name($row)] = $row['games'];
        }
        $starts = [];
        foreach ($chains['suites'] as $row) {
            $at = \sprintf('%s.suites[%s]', $path, ComboLinks::name($row));
            yield from self::row($row, $at);
            yield from self::linked($row, $at);
            if (\count($row['cards']) > 2) {
                $start = ComboLinks::name(ComboLinks::start($row));
                $starts[$start] = true;
                if ($row['games'] > ($games[$start] ?? 0)) {
                    yield $at => 'son début manque, ou a moins de parties qu\'elle';
                }
            }
        }
        yield from self::kept($chains['suites'], $starts, $limit, $path);
        $full = $limit <= \count(array_filter($chains['suites'], self::isWorth(...)));
        foreach ($chains['others'] as $rank => $others) {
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
     * Each card after the first linked to one before it, the links in their order, between two cards of the row; and what
     * it opened, no more often than it was played.
     *
     * @param array<string, mixed> $row
     *
     * @return iterable<string, string>
     */
    private static function linked(array $row, string $path): iterable
    {
        $places = array_map(ComboLinks::order(...), $row['links']);
        $sorted = $places;
        sort($sorted);
        if ($sorted !== $places) {
            yield $path.'.links' => 'pas dans l\'ordre de la carte la plus tardive, de l\'autre, puis de la forme';
        }
        $last = \count($row['cards']) - 1;
        foreach ($places as [$later, $earlier]) {
            if ($later === $earlier || $later > $last) {
                yield $path.'.links' => 'un lien d\'une carte à elle-même, ou vers une carte qu\'elle n\'a pas';
            }
        }
        if ([] !== array_diff(range(1, $last), array_column($places, 0))) {
            yield $path.'.links' => 'une carte que rien ne lie à une carte d\'avant';
        }
        foreach ($row['opens'] as $opened) {
            if ($opened['games'] > $row['games'] || $opened['wins'] > min($opened['games'], $row['wins'])) {
                yield \sprintf('%s.opens[%s]', $path, $opened['card']) => 'plus de parties ou de victoires que sa chaîne';
            }
        }
    }

    /**
     * The `limit` greatest positive values, every length together, the order of the rows between two equal ones; any
     * other row is there because it is named, or as a start only.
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
            $name = ComboLinks::name($row);
            if (!isset($starts[$name]) && !SynthesisNamedPlays::isMarked($row)) {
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
        foreach (['powerPlayed', 'eddiesSpent', 'rivalPowerDefeated', 'gigsStolen'] as $sum) {
            if ($row[$sum]['inWins'] > $row[$sum]['total']) {
                yield $path.'.'.$sum => 'plus dans les victoires que dans toutes les parties';
            }
        }
        yield from self::window($row, $path);
        yield from self::ways($row, $path.'.ways');
    }

    /**
     * Where a chain or a counter was played: its turns, its lists and its examples.
     *
     * @param array<string, mixed> $row
     *
     * @return iterable<string, string>
     */
    public static function window(array $row, string $path): iterable
    {
        foreach (['startTurn', 'gap'] as $sum) {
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
            yield $path => 'plus de parties ou de victoires que sa chaîne';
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
                yield $at => 'ne contient pas les cartes de sa chaîne, dans des tours qui se suivent';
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
