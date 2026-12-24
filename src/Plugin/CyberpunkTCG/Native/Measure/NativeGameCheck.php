<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Native\Measure;

/**
 * The guard of the native engine on the measure (cyberpunk E11/5.1): the report written from what it played
 * ({@see Measurement}), against the tracked one.
 *
 * <a id="la-comparaison"></a>
 * **The whole file is compared to the byte**, its two sections since E12/4.5. A difference is NAMED, in two ways,
 * because the tables that go pair by pair do not hold everything the report says:
 *
 * 1. the row of a setup or of a game differs: each column that differs, with its two values;
 * 2. no row differs but something else does — a plan, an action, an effect skipped under another card: the lines that
 *    differ, which name it. `--seed=N` on each engine then shows one game.
 *
 * No engine is asked: two texts are read.
 */
final readonly class NativeGameCheck
{
    private const string GAMES = '<a id="partie-entiere"></a>';

    /** What the rows of each table are called, by the anchor above it. */
    private const array TABLES = ['mise en place ' => '<a id="paires"></a>', '' => '<a id="parties"></a>'];

    /** Lines named before the rest is only counted. */
    private const int LINES = 20;

    /**
     * @param string $tracked the tracked report
     * @param string $played  the one the native engine gives
     *
     * @return list<string> the differences, none when the two are the same to the byte
     */
    public static function differences(string $tracked, string $played): array
    {
        if ($tracked === $played) {
            return [];
        }
        if (!str_contains($tracked, self::GAMES)) {
            return ['le rapport suivi ne porte aucune section des parties entières'];
        }
        $differences = [];
        foreach (self::TABLES as $what => $anchor) {
            foreach (self::rowsThatDiffer(self::rows($tracked, $anchor), self::rows($played, $anchor)) as $row) {
                $differences[] = $what . $row;
            }
        }

        return $differences ?: self::linesThatDiffer(explode("\n", $tracked), explode("\n", $played));
    }

    /**
     * @param array<string, array<string, string>> $tracked
     * @param array<string, array<string, string>> $played
     *
     * @return list<string>
     */
    private static function rowsThatDiffer(array $tracked, array $played): array
    {
        $differences = [];
        foreach ($tracked + $played as $game => $row) {
            if (!isset($tracked[$game], $played[$game])) {
                $differences[] = $game . (isset($tracked[$game])
                    ? ' : dans le rapport suivi, non jouée'
                    : ' : jouée, absente du rapport suivi');
                continue;
            }
            $columns = [];
            foreach (array_diff_assoc($played[$game], $row) as $column => $value) {
                $columns[] = sprintf('%s %s au lieu de %s', $column, $value, $row[$column] ?? 'rien');
            }
            if ([] !== $columns) {
                $differences[] = $game . ' : ' . implode(', ', $columns);
            }
        }

        return $differences;
    }

    /**
     * @param list<string> $tracked
     * @param list<string> $played
     *
     * @return list<string>
     */
    private static function linesThatDiffer(array $tracked, array $played): array
    {
        $differences = [];
        for ($line = 0, $last = max(\count($tracked), \count($played)); $line < $last; ++$line) {
            [$old, $new] = [$tracked[$line] ?? 'rien', $played[$line] ?? 'rien'];
            if ($old !== $new) {
                $differences[] = sprintf('ligne %d : « %s » au lieu de « %s »', $line + 1, $new, $old);
            }
        }
        $more = \count($differences) - self::LINES;

        return $more > 0
            ? [...\array_slice($differences, 0, self::LINES), sprintf('et %d autres lignes', $more)]
            : $differences;
    }

    /** @return array<string, array<string, string>> the cells of each row by column, by the name of the game */
    private static function rows(string $report, string $anchor): array
    {
        $rows = [];
        $columns = null;
        foreach (explode("\n", (string) strstr($report, $anchor)) as $line) {
            if (!str_starts_with($line, '| ')) {
                if ([] !== $rows) {
                    break;
                }
                continue;
            }
            $cells = explode(' | ', trim($line, '| '));
            if (null === $columns) {
                $columns = $cells;
                continue;
            }
            $name = sprintf(
                '%s contre %s, graine %s',
                trim($cells[0], '`'),
                trim($cells[1] ?? '', '`'),
                $cells[2] ?? '',
            );
            $rows[$name] = array_combine(
                \array_slice($columns, 0, \count($cells)),
                \array_slice($cells, 0, \count($columns)),
            );
        }

        return $rows;
    }
}
