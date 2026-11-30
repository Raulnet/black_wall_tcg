<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Service\GameSetup\Step;

/**
 * The closing measure of one-piece E5/5.2 summed over the records of the seventy games (`ClosureSurvey::record()`):
 * the ranks and the `partial` ranks of each genre, the `partial` ranks of each family with the fiche that framed it,
 * each cause and its cards, the journal lines without a template by key — and every `partial` rank named.
 */
final class ClosureMeasure
{
    /**
     * @param array<string, array<string, mixed>> $records
     *
     * @return array<string, mixed>
     */
    public static function of(array $records): array
    {
        $measure = ['ranks' => 0, 'partial' => 0, 'plainPartial' => 0, 'lines' => 0, 'untemplated' => [],
            'genres' => [], 'families' => [], 'named' => []];
        foreach ($records as $record) {
            foreach ($record['genres'] as $genre => [$ranks, $partial]) {
                $measure['genres'][$genre] ??= ['ranks' => 0, 'partial' => 0];
                $measure['genres'][$genre]['ranks'] += $ranks;
                $measure['genres'][$genre]['partial'] += $partial;
                [$measure['ranks'], $measure['partial']] = [$measure['ranks'] + $ranks, $measure['partial'] + $partial];
            }
            [$measure['plainPartial'], $measure['lines']] = [$measure['plainPartial'] + $record['plain'],
                $measure['lines'] + $record['lines']];
            foreach ($record['untemplated'] as $key => $count) {
                $measure['untemplated'][$key] = ($measure['untemplated'][$key] ?? 0) + $count;
            }
            foreach ($record['partials'] as [$at, $genre, $family, $cause, $card]) {
                $measure['families'] = self::named($measure['families'], $family, $cause, $card);
                $measure['named'][] = ['at' => $at, 'genre' => $genre, 'family' => $family, 'cause' => $cause,
                    'card' => $card, 'fiche' => PartialCause::FICHES[$family]];
            }
        }
        ksort($measure['genres']);
        arsort($measure['untemplated']);
        uasort($measure['families'], static fn (array $one, array $other): int => $other['partial']
            <=> $one['partial']);

        return $measure;
    }

    /**
     * @param array<string, mixed> $measure
     *
     * @return list<string> the genres no rank of which is `partial`, in order
     */
    public static function served(array $measure): array
    {
        return array_keys(array_filter($measure['genres'], static fn (array $one): bool => 0 === $one['partial']));
    }

    /**
     * <a id="garde"></a> The guard of `ClosureSurvey`: what the measure breaks of the tracked list `$tracked` — a genre
     * listed and `partial` again, a genre listed and no longer played, a genre served in full and not listed. None:
     * `[]`.
     *
     * @param array<string, mixed> $measure
     * @param list<string>         $tracked
     *
     * @return list<string>
     */
    public static function guard(array $measure, array $tracked): array
    {
        $failures = [];
        foreach ($tracked as $genre) {
            $one = $measure['genres'][$genre] ?? null;
            if (null === $one) {
                $failures[] = $genre . ': listed, no rank of this genre any more — rewrite the list (WRITE=1)';
            } elseif (0 < $one['partial']) {
                $failures[] = sprintf(
                    '%s: served without `partial`, %d of its %d ranks `partial` again',
                    $genre,
                    $one['partial'],
                    $one['ranks'],
                );
            }
        }
        foreach (array_diff(self::served($measure), $tracked) as $genre) {
            $failures[] = $genre . ': served without `partial` now, not listed — rewrite the list (WRITE=1)';
        }

        return $failures;
    }

    /**
     * The measure as the fiche publishes it: the genres, the families, their causes and cards, the lines.
     *
     * @param array<string, mixed> $measure
     */
    public static function markdown(array $measure): string
    {
        $out = sprintf(
            "%d ranks, %d `partial` (%d without the artefacts), %d journal lines, %d without a template\n\n"
            . "| genre | ranks | `partial` |\n|---|---|---|\n",
            $measure['ranks'],
            $measure['partial'],
            $measure['plainPartial'],
            $measure['lines'],
            array_sum($measure['untemplated']),
        );
        foreach ($measure['genres'] as $genre => $one) {
            $out .= sprintf("| `%s` | %d | %d |\n", $genre, $one['ranks'], $one['partial']);
        }
        $out .= "\n| family | fiche | cause | `partial` | cards |\n|---|---|---|---|---|\n";
        foreach ($measure['families'] as $family => $one) {
            $causes = $one['causes'];
            uasort($causes, static fn (array $a, array $b): int => $b['partial'] <=> $a['partial']);
            foreach ($causes as $cause => $detail) {
                $cards = [];
                foreach ($detail['cards'] as $card => $count) {
                    $cards[] = $card . ' ' . $count;
                }
                $out .= sprintf(
                    "| %s (%d) | %s | `%s` | %d | %s |\n",
                    $family,
                    $one['partial'],
                    $one['fiche'],
                    $cause,
                    $detail['partial'],
                    implode(', ', $cards),
                );
            }
        }
        $out .= "\n| key without a template | lines |\n|---|---|\n";
        foreach ($measure['untemplated'] as $key => $count) {
            $out .= sprintf("| `%s` | %d |\n", $key, $count);
        }

        return $out;
    }

    /** @param array<string, mixed> $data */
    public static function write(array $data, string $path): void
    {
        if (!is_dir(dirname($path))) {
            mkdir(dirname($path), 0o777, true);
        }
        file_put_contents($path, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES
            | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR) . "\n");
    }

    /**
     * @param array<string, array<string, mixed>> $families
     *
     * @return array<string, array<string, mixed>>
     */
    private static function named(array $families, string $family, string $cause, string $card): array
    {
        $families[$family] ??= ['fiche' => PartialCause::FICHES[$family], 'partial' => 0, 'causes' => []];
        ++$families[$family]['partial'];
        $families[$family]['causes'][$cause] ??= ['partial' => 0, 'cards' => []];
        ++$families[$family]['causes'][$cause]['partial'];
        $cards = $families[$family]['causes'][$cause]['cards'];
        $cards[$card] = ($cards[$card] ?? 0) + 1;
        arsort($cards);
        $families[$family]['causes'][$cause]['cards'] = $cards;

        return $families;
    }
}
