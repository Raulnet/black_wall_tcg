<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Native\Measure;

use App\Plugin\CyberpunkTCG\Game\Measure\GameReport;
use App\Plugin\CyberpunkTCG\Game\Measure\GameRun;

/**
 * The guard of the native engine on the games of the measure (cyberpunk E11/5.1): what it played, against the section
 * of the whole games of the tracked report, which the PHP engine writes and `cyberpunk:game:measure --check` guards.
 *
 * <a id="la-comparaison"></a>
 * **The section is written again from the native games by the same {@see GameReport} and compared to the byte.** A
 * difference NAMES its games, in two ways, because the table of the games does not hold everything the section does:
 *
 * 1. the row of a game differs — read from the report alone, each column that differs with its two values;
 * 2. no row differs but a total does — an effect skipped under another card or genre is in neither the row nor the
 *    fingerprint, and a bridge that counts wrong moves the totals alone: the PHP engine plays the games again and each
 *    one it measures otherwise is named. **It names a failure, it never turns one into a success**; when it names
 *    none, the report is not the PHP engine's, and the message says so.
 *
 * The setup's section is not compared: only the PHP engine measures it.
 */
final readonly class NativeGameCheck
{
    public const string SECTION = '<a id="partie-entiere"></a>';

    private const string ROWS = '<a id="parties"></a>';

    /**
     * @param string                          $report    the tracked report, its text
     * @param list<MeasuredPair>              $pairs     the games played
     * @param list<GameRun>                   $runs      what the native engine gave, in the order of `$pairs`
     * @param \Closure(MeasuredPair): GameRun $reference one game measured on the PHP engine
     *
     * @return list<string> the differences, none when the section is the tracked one to the byte
     */
    public static function differences(string $report, array $pairs, array $runs, \Closure $reference): array
    {
        $tracked = strstr($report, self::SECTION);
        if (false === $tracked) {
            return ['le rapport suivi ne porte aucune section des parties entières'];
        }
        $played = (new GameReport($runs))->markdown();
        if ($tracked === $played) {
            return [];
        }

        return self::rowsThatDiffer(self::rows($tracked), self::rows($played))
            ?: self::gamesThatDiffer($pairs, $runs, $reference)
            ?: ['aucune partie ne diffère du moteur PHP : c\'est le rapport suivi qui n\'est plus le sien, voir '
                . '`make cyberpunk-game-measure-check` sans ENGINE'];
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
     * @param list<MeasuredPair>              $pairs
     * @param list<GameRun>                   $runs
     * @param \Closure(MeasuredPair): GameRun $reference
     *
     * @return list<string>
     */
    private static function gamesThatDiffer(array $pairs, array $runs, \Closure $reference): array
    {
        $differences = [];
        foreach ($pairs as $index => $pair) {
            $expected = $reference($pair)->toArray();
            $fields = array_keys(array_filter(
                $runs[$index]->toArray(),
                static fn (mixed $value, string $field): bool => \is_array($value)
                    ? $value != $expected[$field] // the order of the keys is no measure
                    : $value !== $expected[$field],
                \ARRAY_FILTER_USE_BOTH,
            ));
            if ([] !== $fields) {
                $differences[] = $pair->name() . ' : ' . implode(', ', $fields) . ' (comparés au moteur PHP)';
            }
        }

        return $differences;
    }

    /** @return array<string, array<string, string>> the cells of each game by column, by the name of the game */
    private static function rows(string $section): array
    {
        $rows = [];
        $columns = null;
        foreach (explode("\n", (string) strstr($section, self::ROWS)) as $line) {
            if (!str_starts_with($line, '| ')) {
                continue;
            }
            $cells = explode(' | ', trim($line, '| '));
            if (null === $columns) {
                $columns = $cells;
                continue;
            }
            $name = sprintf('%s contre %s, graine %s', trim($cells[0], '`'), trim($cells[1] ?? '', '`'), $cells[2] ?? '');
            $rows[$name] = array_combine(
                \array_slice($columns, 0, \count($cells)),
                \array_slice($cells, 0, \count($columns)),
            );
        }

        return $rows;
    }
}
