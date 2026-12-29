<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Simulation;

use App\Plugin\CyberpunkTCG\Simulation\Combos\ComboLinks;

/**
 * The guard of the issues of the starts (cyberpunk E17/2.1, `document/engine/combos.md#gardes-issues`): written when they
 * are asked and only then, one row per start of a written chain, each game of a start in one issue; and a written chain has
 * the games its card followed first and those it came later in, no more and no less. It reads rows their schema accepts, in
 * an order {@see SynthesisRows} holds. A named play nobody played has its starts too, and no issue of them says so.
 */
final class SynthesisStarts
{
    public const string PART = 'starts';

    /** @param array<string, mixed> $configuration */
    public static function isAsked(array $configuration): bool
    {
        return \in_array(self::PART, $configuration['synthesis'], true);
    }

    /**
     * @param array<string, mixed> $chains the chains of a seat
     * @param array<string, mixed> $configuration
     *
     * @return iterable<string, string>
     */
    public static function unanswered(array $chains, array $configuration, string $path): iterable
    {
        $asked = self::isAsked($configuration);
        if ($asked !== isset($chains[self::PART])) {
            yield $path => $asked ? 'demandé, pas compté' : 'compté sans être demandé';
        }
    }

    /**
     * @param array<string, mixed> $chains the chains of a seat
     * @param int                  $games  the games of its position
     *
     * @return iterable<string, string>
     */
    public static function violations(array $chains, int $games, string $path): iterable
    {
        if (!isset($chains[self::PART])) {
            return;
        }
        $suites = $expected = $found = $held = [];
        foreach ($chains['suites'] as $row) {
            $suites[ComboLinks::name($row)] = $row;
            for ($start = ComboLinks::start($row); [] !== $start['cards']; $start = ComboLinks::start($start)) {
                $expected[ComboLinks::name($start)] = true;
            }
        }
        foreach ($chains[self::PART] as $row) {
            $name = ComboLinks::name($row);
            $found[$name] = true;
            yield from self::start($row, $suites[$name] ?? null, $games, \sprintf('%s[%s]', $path, $name));
            foreach (self::played($row) as $branch => $score) {
                $held[$branch] = $score;
            }
        }
        if ([] !== array_diff_key($expected, $found) || [] !== array_diff_key($found, $expected)) {
            yield $path => 'pas une ligne par début d\'une chaîne écrite';
        }
        foreach ($suites as $name => $row) {
            if (self::score($row) !== ($held[$name] ?? [0, 0])) {
                yield \sprintf('%s[%s]', $path, ComboLinks::name(ComboLinks::start($row))) => \sprintf(
                    'ses issues ne font pas les parties et les victoires de %s',
                    $name,
                );
            }
        }
    }

    /**
     * @param array<string, mixed>      $start
     * @param array<string, mixed>|null $suite its own row in `suites`, when it is a chain
     *
     * @return iterable<string, string>
     */
    private static function start(array $start, ?array $suite, int $games, string $path): iterable
    {
        $issues = [...$start['followed'], $start['interrupted'], $start['gameOver']];
        $sum = [array_sum(array_column($issues, 'games')), array_sum(array_column($issues, 'wins'))];
        if ($sum !== self::score($start)) {
            yield $path => 'ses issues ne font pas ses parties et ses victoires';
        }
        if (null !== $suite && self::score($start) !== self::score($suite)) {
            yield $path => 'pas les parties et les victoires de sa ligne dans `suites`';
        }
        if ($start['games'] > $games) {
            yield $path => 'joué dans plus de parties que la position n\'en a';
        }
        foreach (['interrupted', 'gameOver'] as $issue) {
            if ($start[$issue]['wins'] > $start[$issue]['games']) {
                yield $path.'.'.$issue => 'plus de victoires que de parties';
            }
            yield from SynthesisRivalPlays::violations($start[$issue], $path.'.'.$issue);
        }
        $length = \count($start['cards']);
        foreach ($start['followed'] as $branch) {
            $at = \sprintf('%s.followed[%s]', $path, self::named($branch));
            yield from self::branch($branch, $length, $at);
            yield from SynthesisRivalPlays::violations($branch, $at);
            foreach ($branch['then'] as $later) {
                $then = \sprintf('%s.then[%s]', $at, self::named($later));
                yield from self::branch($later, $length, $then);
                if (!self::isWithin($later, $branch) || self::named($later) === self::named($branch)) {
                    yield $then => 'plus que sa ligne de `followed`, ou cette ligne elle-même';
                }
            }
        }
    }

    /**
     * Each of its links between its card and one of the start, in their order; and what was played in the rival turn no more
     * than all of it.
     *
     * @param array<string, mixed> $branch
     *
     * @return iterable<string, string>
     */
    private static function branch(array $branch, int $length, string $path): iterable
    {
        if ($branch['wins'] > $branch['games']) {
            yield $path => 'plus de victoires que de parties';
        }
        $places = array_map(ComboLinks::order(...), $branch['links']);
        $sorted = $places;
        sort($sorted);
        $touching = array_filter($places, static fn (array $place): bool => $length === $place[0] && $place[1] < $length);
        if ($sorted !== $places || \count($touching) !== \count($places)) {
            yield $path.'.links' => 'pas des liens entre la carte qui suit et celles du début, dans leur ordre';
        }
        if (isset($branch['rivalTurn']) && !self::isWithin($branch['rivalTurn'], $branch)) {
            yield $path.'.rivalTurn' => 'plus que sa ligne';
        }
    }

    /**
     * No more games nor wins than another count of the same value, and that value when they are the same games.
     *
     * @param array<string, mixed> $part
     * @param array<string, mixed> $whole
     */
    private static function isWithin(array $part, array $whole): bool
    {
        return $part['wins'] <= min($part['games'], $whole['wins'])
            && $part['games'] - $part['wins'] <= $whole['games'] - $whole['wins']
            && ($part['games'] !== $whole['games'] || $part['value'] === $whole['value']);
    }

    /**
     * @param array<string, mixed> $start
     *
     * @return array<string, array{int, int}> the games and the wins of each chain it became, by its name: the ones its card
     *                                        followed first, and the ones it came later in
     */
    private static function played(array $start): array
    {
        $played = [];
        foreach ($start['followed'] as $branch) {
            foreach ([$branch, ...$branch['then']] as $one) {
                $name = ComboLinks::name(ComboLinks::longer($start, $one));
                [$games, $wins] = $played[$name] ?? [0, 0];
                $played[$name] = [$games + $one['games'], $wins + $one['wins']];
            }
        }

        return $played;
    }

    /**
     * @param array<string, mixed> $row
     *
     * @return array{int, int}
     */
    private static function score(array $row): array
    {
        return [$row['games'], $row['wins']];
    }

    /** @param array<string, mixed> $branch */
    private static function named(array $branch): string
    {
        return $branch['card'].' | '.ComboLinks::of($branch['links']);
    }
}
