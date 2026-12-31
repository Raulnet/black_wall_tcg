<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Playbook;

use App\Plugin\CyberpunkTCG\Simulation\SynthesisCounters;
use App\Plugin\CyberpunkTCG\Simulation\SynthesisGains;
use App\Plugin\CyberpunkTCG\Simulation\SynthesisRows;

/**
 * What a play weighs in one matchup, added over the campaigns that wrote its line and them alone (cyberpunk E17/3.2,
 * `document/playbook/README.md#pese`). A line nobody wrote is `unwritten`, which is not a zero.
 *
 * It ranks nothing: what a counter took and the steals it removed are written side by side.
 */
final class PlayWeight
{
    public const array UNWRITTEN = ['answer' => 'unwritten'];

    /** What a chain says of the Units, when the campaign counted them (`document/engine/combos.md#units`). */
    public const array UNITS = ['unitsGained', 'rivalUnitsGained', 'stealsGained', 'rivalStealsGained'];

    /** The same for a counter. */
    private const array REMOVED = ['unitsRemoved', 'stealsRemoved'];

    /**
     * @param string            $name      of a chain
     * @param list<DeckMatchup> $campaigns those of the matchup
     *
     * @return array<string, mixed> its answer
     */
    public static function chain(string $name, array $campaigns): array
    {
        $wrote = array_values(array_filter($campaigns, static fn (DeckMatchup $of): bool => isset($of->chains[$name])));
        if ([] === $wrote) {
            return self::UNWRITTEN;
        }
        $rows = array_map(static fn (DeckMatchup $of): array => $of->chains[$name], $wrote);
        $marks = array_values(array_merge(...array_column($rows, SynthesisCounters::PART)));

        return ['answer' => 'weighed', 'campaigns' => self::ids($wrote)]
            + self::sums($rows, ['games', 'wins', 'value', ...self::UNITS, ...SynthesisGains::keys()])
            // Every campaign counted the counters: a chain without a mark did none.
            + ([] === $marks ? [] : [SynthesisCounters::PART => array_map(
                self::counter(...),
                self::byCounter($marks),
            )]);
    }

    /**
     * A counter of one card, form by form: two forms may be of the same game, so their games are never added, and the
     * play itself has none.
     *
     * @param list<DeckMatchup> $campaigns those of the matchup
     *
     * @return array<string, mixed> its answer
     */
    public static function alone(string $card, array $campaigns): array
    {
        $lines = [];
        foreach ($campaigns as $of) {
            foreach ($of->alone[$card] ?? [] as $line) {
                $lines[] = $line + ['campaign' => $of->campaign];
            }
        }
        if ([] === $lines) {
            return self::UNWRITTEN;
        }

        return ['answer' => 'weighed', SynthesisCounters::PART => array_map(static fn (array $rows): array => [
            'form' => $rows[0]['form'],
            'reduced' => self::reduced($rows),
            'campaigns' => array_column($rows, 'campaign'),
        ] + self::sums($rows, ['games', 'wins', 'taken', 'value', ...self::REMOVED]), self::byCounter($lines))];
    }

    /**
     * @param non-empty-list<array<string, mixed>> $rows
     * @param list<string>                         $keys
     *
     * @return array<string, mixed> each sum, without the ones a row does not have: added, they would say less than was played
     */
    public static function sums(array $rows, array $keys): array
    {
        $sums = [];
        foreach ($keys as $key) {
            $terms = array_column($rows, $key);
            if (\count($terms) === \count($rows)) {
                $sums[$key] = \is_array($terms[0]) ? [
                    'total' => array_sum(array_column($terms, 'total')),
                    'inWins' => array_sum(array_column($terms, 'inWins')),
                ] : array_sum($terms);
            }
        }

        return $sums;
    }

    /**
     * Rows of counters, those of one form and of the same targets together.
     *
     * @param list<array<string, mixed>> $rows
     *
     * @return list<non-empty-list<array<string, mixed>>> in the order of a synthesis
     */
    public static function byCounter(array $rows): array
    {
        $by = [];
        foreach ($rows as $row) {
            $by[implode(' ', [$row['form'], ...array_column($row['reduced'], 'target')])][] = $row;
        }
        usort($by, static fn (array $one, array $other): int => SynthesisRows::compare(
            SynthesisRows::name($one[0], ['form', 'reduced']),
            SynthesisRows::name($other[0], ['form', 'reduced']),
        ));

        return $by;
    }

    /**
     * @param non-empty-list<array<string, mixed>> $rows of the same targets
     *
     * @return list<array<string, mixed>>
     */
    public static function reduced(array $rows): array
    {
        $reduced = [];
        foreach ($rows[0]['reduced'] as $rank => ['target' => $target]) {
            $terms = array_map(static fn (array $row): array => $row['reduced'][$rank], $rows);
            // What the rival did between two cards does not say the part of the games won.
            $reduced[] = ['target' => $target, 'total' => array_sum(array_column($terms, 'total'))]
                + (isset($terms[0]['inWins']) ? ['inWins' => array_sum(array_column($terms, 'inWins'))] : []);
        }

        return $reduced;
    }

    /**
     * @param list<DeckMatchup> $campaigns
     *
     * @return list<string>
     */
    public static function ids(array $campaigns): array
    {
        return array_map(static fn (DeckMatchup $of): string => $of->campaign, $campaigns);
    }

    /**
     * @param non-empty-list<array<string, mixed>> $rows the marks of a chain, of one form and of the same targets
     *
     * @return array<string, mixed>
     */
    private static function counter(array $rows): array
    {
        return ['form' => $rows[0]['form'], 'reduced' => self::reduced($rows)]
            + self::sums($rows, ['games', 'wins', 'taken', ...self::REMOVED]);
    }
}
