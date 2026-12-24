<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Native\Measure;

/**
 * The summary tables of the whole games' section, cyberpunk E12/4.5: the issues, the lengths, the actions and the
 * steps of the attack, each read from the {@see NativeGameRun} and nothing else. Split from {@see NativeGameReport}
 * to keep both under the size of a class (`.agent/conventions.md`).
 */
final class NativeGameReportTables
{
    /**
     * @param list<NativeGameRun> $runs
     *
     * @return list<string>
     */
    public static function issues(array $runs): array
    {
        $lines = [
            '<a id="issues"></a>',
            '## Les issues',
            '',
            '| Cause | Règle | Siège 0 | Siège 1 | Égalité | Total |',
            '|---|---|---:|---:|---:|---:|',
        ];
        foreach (MeasureVocabulary::ENDS as $end => $rule) {
            $ended = array_filter($runs, static fn (NativeGameRun $run): bool => $end === $run->cause);
            $lines[] = sprintf(
                '| `%s` | %s | %d | %d | %d | %d |',
                $end,
                $rule,
                count(array_filter($ended, static fn (NativeGameRun $run): bool => 0 === $run->winner)),
                count(array_filter($ended, static fn (NativeGameRun $run): bool => 1 === $run->winner)),
                count(array_filter($ended, static fn (NativeGameRun $run): bool => null === $run->winner)),
                count($ended),
            );
        }
        $firstWins = array_filter($runs, static fn (NativeGameRun $run): bool => $run->winner === $run->firstPlayer);
        $seatZeroFirst = array_filter($runs, static fn (NativeGameRun $run): bool => 0 === $run->firstPlayer);

        return [...$lines, '', sprintf(
            'Le premier joueur (7.5.2) gagne **%d parties sur %d** ; le siège 0 joue premier dans %d.',
            count($firstWins),
            count($runs),
            count($seatZeroFirst),
        )];
    }

    /**
     * @param list<NativeGameRun> $runs
     *
     * @return list<string>
     */
    public static function lengths(array $runs): array
    {
        $lines = [
            '<a id="durees"></a>',
            '## Les durées',
            '',
            '| Mesure | Min | Médiane | Max | Total |',
            '|---|---:|---:|---:|---:|',
            self::spread('tour de fin', array_map(static fn (NativeGameRun $run): int => $run->turn, $runs)),
            self::spread('faits (réponses acceptées)', array_map(
                static fn (NativeGameRun $run): int => $run->facts,
                $runs,
            )),
            self::spread('pas imposés', array_map(
                static fn (NativeGameRun $run): int => array_sum($run->steps),
                $runs,
            )),
            self::spread('Gigs volés au combat', array_map(
                static fn (NativeGameRun $run): int => $run->stolen,
                $runs,
            )),
            self::spread('Gigs volés par un effet', array_map(
                static fn (NativeGameRun $run): int => $run->touched['steal'] ?? 0,
                $runs,
            )),
            self::spread('dés touchés par un effet', array_map(
                static fn (NativeGameRun $run): int => array_sum($run->touched),
                $runs,
            )),
            self::spread('effets sautés', array_map(
                static fn (NativeGameRun $run): int => $run->skippedCount(),
                $runs,
            )),
            self::spread('effets exécutés', array_map(
                static fn (NativeGameRun $run): int => $run->executedCount(),
                $runs,
            )),
            self::spread('remplacements appliqués', array_map(
                static fn (NativeGameRun $run): int => $run->replaced,
                $runs,
            )),
            self::spread('attaques en Lag (Adrenaline, Go Solo)', array_map(
                static fn (NativeGameRun $run): int => $run->lagged,
                $runs,
            )),
            self::spread('état final (octets)', array_map(
                static fn (NativeGameRun $run): int => $run->endBytes,
                $runs,
            )),
            self::spread('suite des faits (octets)', array_map(
                static fn (NativeGameRun $run): int => $run->factsBytes,
                $runs,
            )),
        ];

        return $lines;
    }

    /**
     * @param list<NativeGameRun> $runs
     *
     * @return list<string>
     */
    public static function actions(array $runs): array
    {
        $lines = [
            '<a id="actions"></a>',
            '## Les actions et les pas de l\'attaque',
            '',
            '| Action ou pas | Min | Médiane | Max | Total |',
            '|---|---:|---:|---:|---:|',
        ];
        foreach (MeasureVocabulary::ACTIONS as $kind) {
            $lines[] = self::spread('`' . $kind . '`', array_map(
                static fn (NativeGameRun $run): int => $run->actions[$kind] ?? 0,
                $runs,
            ));
        }
        foreach (MeasureVocabulary::STEPS as $step) {
            $lines[] = self::spread('pas `' . $step . '`', array_map(
                static fn (NativeGameRun $run): int => $run->steps[$step] ?? 0,
                $runs,
            ));
        }

        return $lines;
    }

    /** @param list<int> $values */
    private static function spread(string $label, array $values): string
    {
        sort($values);
        $count = count($values);
        $median = 0 === $count ? 0 : ($values[intdiv($count - 1, 2)] + $values[intdiv($count, 2)]) / 2;

        return sprintf(
            '| %s | %s | %s | %s | %s |',
            $label,
            self::number([] === $values ? 0 : min($values)),
            self::number($median),
            self::number([] === $values ? 0 : max($values)),
            self::number(array_sum($values)),
        );
    }

    private static function number(int|float $value): string
    {
        return number_format($value, is_float($value) && floor($value) !== $value ? 1 : 0, ',', ' ');
    }
}
