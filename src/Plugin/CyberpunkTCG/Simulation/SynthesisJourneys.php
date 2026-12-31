<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Simulation;

use App\Plugin\CyberpunkTCG\Playbook\PlayIndex;

/**
 * The guard of the journeys of a seat (cyberpunk E18/2.1, `document/playbook/README.md#parcours`): written for both seats
 * when they are asked and only then, each step one of the plays the campaign was named, each start of a journey beside it
 * with at least its games, each game in one issue, and every game of the position in a first step or in `none`. It reads
 * rows their schema accepts, in an order {@see SynthesisRows} holds.
 */
final class SynthesisJourneys
{
    public const string PART = 'journeys';

    /** @param array<string, mixed> $configuration */
    public static function isAsked(array $configuration): bool
    {
        return \in_array(self::PART, $configuration['synthesis'], true);
    }

    /**
     * @param array<string, mixed> $combos        those of a position
     * @param array<string, mixed> $configuration
     *
     * @return iterable<string, string>
     */
    public static function unanswered(array $combos, array $configuration, string $path): iterable
    {
        $asked = self::isAsked($configuration);
        $plays = $asked ? NamedPlays::all($configuration) : [];
        $steps = $asked ? self::named($configuration) : [];
        foreach (SynthesisCombos::SEATS as $seat) {
            $at = \sprintf('%s.%s.%s', $path, $seat, self::PART);
            $journeys = $combos[$seat][self::PART] ?? null;
            if ($asked !== isset($journeys)) {
                yield $at => $asked ? 'demandé, pas compté' : 'compté sans être demandé';
            }
            if (null === $journeys || !$asked) {
                continue;
            }
            if (\count($plays) !== $journeys['named']) {
                yield $at.'.named' => \sprintf('%d, la configuration en nomme %d', $journeys['named'], \count($plays));
            }
            $told = [];
            foreach ($journeys['rows'] as $row) {
                foreach ([...$row['steps'], ...$row['followed']] as $step) {
                    $told[self::name($step)] = true;
                }
            }
            foreach (array_keys(array_diff_key($told, $steps)) as $name) {
                yield \sprintf('%s.rows[%s]', $at, $name) => 'un pas qu\'aucun play nommé ne fait';
            }
        }
    }

    /**
     * @param array<string, mixed> $configuration
     *
     * @return array<string, true> the steps its named plays make, by their name
     */
    public static function named(array $configuration): array
    {
        $steps = [];
        foreach (NamedPlays::all($configuration) as $play) {
            $step = ['pool' => PlayIndex::pool($play['cards']), 'intention' => $play['intention'] ?? null];
            $steps[self::name($step)] = true;
        }

        return $steps;
    }

    /**
     * @param array<string, mixed> $combos those of a position
     * @param int                  $games  the games of the position
     *
     * @return iterable<string, string>
     */
    public static function violations(array $combos, int $games, string $path): iterable
    {
        foreach (SynthesisCombos::SEATS as $seat) {
            $journeys = $combos[$seat][self::PART] ?? null;
            if (null === $journeys) {
                continue;
            }
            $at = \sprintf('%s.%s.%s', $path, $seat, self::PART);
            $rows = [];
            foreach ($journeys['rows'] as $row) {
                $rows[self::steps($row['steps'])] = $row;
            }
            $started = $journeys['none']['games'];
            foreach ($rows as $name => $row) {
                $started += 1 === \count($row['steps']) ? $row['games'] : 0;
                yield from self::row($row, $rows, \sprintf('%s.rows[%s]', $at, $name));
            }
            yield from self::cut($journeys, $combos['limit'], $at);
            foreach ($journeys['others'] as $others) {
                $started += 1 === $others['length'] ? $others['plays'] : 0;
            }
            if ($started !== $games) {
                yield $at => \sprintf(
                    'ses premiers pas et `none` font %d parties, la position en a %d',
                    $started,
                    $games,
                );
            }
            if ($journeys['none']['wins'] > $journeys['none']['games']) {
                yield $at.'.none' => 'plus de victoires que de parties';
            }
        }
    }

    /**
     * @param array<string, mixed>                $row
     * @param array<string, array<string, mixed>> $rows every row of the seat, by its steps
     *
     * @return iterable<string, string>
     */
    private static function row(array $row, array $rows, string $path): iterable
    {
        $issues = [...$row['followed'], $row['interrupted'], $row['gameOver']];
        if (array_sum(array_column($issues, 'games')) !== $row['games']
            || array_sum(array_column($issues, 'wins')) !== $row['wins']) {
            yield $path => 'ses issues ne font pas ses parties et ses victoires';
        }
        foreach ([$row, ...$issues] as $score) {
            if ($score['wins'] > $score['games']) {
                yield $path => 'plus de victoires que de parties';
            }
        }
        $names = array_map(self::name(...), $row['steps']);
        $after = array_map(self::name(...), $row['followed']);
        if (array_unique($names) !== $names || [] !== array_intersect($names, $after)) {
            yield $path => 'le même pas deux fois dans une partie';
        }
        $start = \array_slice($row['steps'], 0, -1);
        if ([] !== $start && $row['games'] > ($rows[self::steps($start)]['games'] ?? 0)) {
            yield $path => 'son début manque, ou a moins de parties que lui';
        }
        foreach ($row['followed'] as $step) {
            // A step may also come after the window closed: the longer row has at least as many games.
            $longer = $rows[self::steps([...$row['steps'], $step])] ?? null;
            if (null !== $longer && $step['games'] > $longer['games']) {
                yield \sprintf('%s.followed[%s]', $path, self::name($step)) => 'plus de parties que sa propre ligne';
            }
        }
        yield from self::window($row, $path);
    }

    /**
     * Where it was played: its turns, its lists and its examples.
     *
     * @param array<string, mixed> $row
     *
     * @return iterable<string, string>
     */
    private static function window(array $row, string $path): iterable
    {
        $before = $row['games'];
        foreach ($row['steps'] as $place => ['startTurn' => $turn]) {
            if ($turn['total'] < $before || $turn['inWins'] > $turn['total']) {
                yield \sprintf('%s.steps[%d].startTurn', $path, $place) => 'avant le pas précédent, ou avant le tour 1';
            }
            $before = $turn['total'];
        }
        $gap = $row['gap'];
        if ($gap['inWins'] > $gap['total'] || $gap['total'] < $before - $row['steps'][0]['startTurn']['total']) {
            yield $path.'.gap' => 'moins de tours qu\'entre ses pas, ou plus dans les victoires que dans tout';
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
     * The `limit` most played rows, and nothing put aside while a place is left.
     *
     * @param array<string, mixed> $journeys
     *
     * @return iterable<string, string>
     */
    private static function cut(array $journeys, int $limit, string $path): iterable
    {
        $kept = array_column($journeys['rows'], 'games');
        $least = [] === $kept ? 0 : min($kept);
        if (\count($kept) > $limit) {
            yield $path.'.rows' => \sprintf('%d lignes, la limite est %d', \count($kept), $limit);
        }
        foreach ($journeys['others'] as $others) {
            $at = \sprintf('%s.others[%d]', $path, $others['length']);
            if (\count($kept) < $limit) {
                yield $at => 'des parcours écartés alors qu\'il reste des places';
            } elseif ($others['plays'] < $others['distinct'] || $others['plays'] > $others['distinct'] * $least) {
                yield $at => 'des parcours sans partie, ou plus joués qu\'une ligne gardée';
            }
        }
    }

    /** @param array<array<string, mixed>> $steps in the order they were played */
    public static function steps(array $steps): string
    {
        return implode(' > ', array_map(self::name(...), $steps));
    }

    /** @param array<string, mixed> $step its pool and its intention */
    public static function name(array $step): string
    {
        return implode('/', array_map(strval(...), SynthesisRows::name($step, ['pool', 'intention'])));
    }
}
