<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Simulation;

use App\Plugin\CyberpunkTCG\Simulation\Combos\ComboLinks;

/**
 * The guard of the plays a campaign was named (cyberpunk E17/2.4, `document/engine/combos.md#gardes-nommes`): each has its
 * marked line on the side of the studied deck, no other line is marked, and only a named play or one of its starts may have
 * no game — which then counts nothing at all.
 */
final class SynthesisNamedPlays
{
    /** The mark of a line, absent from any other. */
    public const string MARK = 'named';

    /** The only seat a play is named for: the studied deck has access to it, nothing says the opponent has. */
    private const string SEAT = 'deck';

    private const array SUMS = [
        'value', 'startTurn', 'gap', 'powerPlayed', 'eddiesSpent', 'rivalPowerDefeated', 'gigsStolen',
    ];

    /**
     * @param array<string, mixed> $chains        the chains of a seat
     * @param array<string, mixed> $configuration
     *
     * @return iterable<string, string>
     */
    public static function unanswered(array $chains, string $seat, array $configuration, string $path): iterable
    {
        $asked = self::SEAT === $seat ? NamedPlays::names($configuration) : [];
        $marked = array_map(ComboLinks::name(...), array_filter($chains['suites'], self::isMarked(...)));
        foreach (array_diff($asked, $marked) as $name) {
            yield \sprintf('%s.suites[%s]', $path, $name) => 'nommée, pas écrite ou pas marquée';
        }
        foreach (array_diff($marked, $asked) as $name) {
            yield \sprintf('%s.suites[%s]', $path, $name) => 'marquée sans être nommée';
        }
    }

    /**
     * @param array<string, mixed> $chains the chains of a seat
     *
     * @return iterable<string, string>
     */
    public static function violations(array $chains, string $path): iterable
    {
        $free = [];
        foreach (array_filter($chains['suites'], self::isMarked(...)) as $row) {
            for ($one = $row; [] !== $one['cards']; $one = ComboLinks::start($one)) {
                $free[ComboLinks::name($one)] = true;
            }
        }
        foreach ($chains['suites'] as $row) {
            $name = ComboLinks::name($row);
            $at = \sprintf('%s.suites[%s]', $path, $name);
            if (0 === $row['games'] && !isset($free[$name])) {
                yield $at => 'aucune partie, sans être nommée ni le début d\'une chaîne nommée';
            }
            if ((0 === $row['games']) !== (0 === $row['opponentLists'])
                || (0 === $row['games'] && self::counts($row))) {
                yield $at => 'des comptes sans partie, ou des parties sans liste adverse';
            }
        }
        foreach ($chains[SynthesisStarts::PART] ?? [] as $start) {
            $name = ComboLinks::name($start);
            if (0 === $start['games'] && !isset($free[$name])) {
                yield \sprintf('%s.starts[%s]', $path, $name) => 'aucune partie, sans être le début d\'une chaîne nommée';
            }
        }
    }

    /** @param array<string, mixed> $row */
    public static function isMarked(array $row): bool
    {
        return isset($row[self::MARK]);
    }

    /**
     * Whether a row says something of the games it has not. Its wins, its ways, its examples and its openings are held to its
     * games by {@see SynthesisCombos}.
     *
     * @param array<string, mixed> $row
     */
    private static function counts(array $row): bool
    {
        foreach (self::SUMS as $sum) {
            if (['total' => 0, 'inWins' => 0] != $row[$sum]) {
                return true;
            }
        }

        return isset($row[SynthesisCounters::PART]) || 0 !== $row['ways']['distinct'];
    }
}
