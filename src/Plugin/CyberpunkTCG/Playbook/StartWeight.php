<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Playbook;

use App\Plugin\CyberpunkTCG\Simulation\Combos\ComboLinks;
use App\Plugin\CyberpunkTCG\Simulation\SynthesisCounters;
use App\Plugin\CyberpunkTCG\Simulation\SynthesisRivalPlays;
use App\Plugin\CyberpunkTCG\Simulation\SynthesisRows;

/**
 * What a start became in one matchup, once its line is known (cyberpunk E17/3.2, `document/playbook/README.md#debut`): the
 * line held, each DRIFT, the BREAK, and the games that ended first.
 *
 * <a id="un-drift"></a>
 * **A DRIFT is what followed the start, less the games where the line came afterwards** (`document/engine/combos.md#ensuite`):
 * exact, branch by branch, for the games, the wins and the value.
 *
 * <a id="son-contre"></a>
 * **Its reply is not**: the synthesis tells what the rival played up to the FIRST card that followed, whatever came next,
 * so it is the one of the whole branch and carries its own games.
 *
 * @phpstan-type Node array{cards: list<string>, links: list<array{from: int, to: int, form: string}>}
 */
final class StartWeight
{
    /**
     * @param Node              $start
     * @param Node|null         $line      the play of the greatest value from this start, `null` when none was played
     * @param list<DeckMatchup> $campaigns those of the matchup
     * @param bool              $held      whether to write `heldDrifts`, the DRIFTs the line came after in every game
     *
     * @return array<string, mixed> its answer
     */
    public static function of(array $start, ?array $line, array $campaigns, bool $held = false): array
    {
        $name = ComboLinks::name($start);
        $wrote = array_values(array_filter($campaigns, static fn (DeckMatchup $of): bool => isset($of->starts[$name])));
        if ([] === $wrote) {
            return PlayWeight::UNWRITTEN;
        }
        $rows = array_map(static fn (DeckMatchup $of): array => $of->starts[$name], $wrote);
        $next = null === $line ? null : self::next($start, $line);

        return ['answer' => 'weighed', 'campaigns' => PlayWeight::ids($wrote)]
            + PlayWeight::sums($rows, ['games', 'wins'])
            + ['line' => $line, 'outcomes' => null === $next ? null : self::outcomes($rows, $next, $wrote, $held)];
    }

    /**
     * @param Node $start
     * @param Node $line
     *
     * @return Node|null the line up to the card that follows the start, `null` when the start is the whole of it
     */
    private static function next(array $start, array $line): ?array
    {
        $next = null;
        while (\count($line['cards']) > \count($start['cards'])) {
            $next = $line;
            /** @var Node $line */
            $line = ComboLinks::start($line);
        }

        return $next;
    }

    /**
     * @param non-empty-list<array<string, mixed>> $rows  the start, a row by campaign
     * @param Node                                 $next
     * @param list<DeckMatchup>                    $wrote the campaigns of these rows
     *
     * @return array<string, mixed>
     */
    private static function outcomes(array $rows, array $next, array $wrote, bool $held): array
    {
        $card = $next['cards'][\count($next['cards']) - 1];
        $kept = self::branch(['card' => $card, 'links' => ComboLinks::ofLast($next)]);
        $first = $came = $drifts = [];
        foreach (array_merge(...array_column($rows, 'followed')) as $followed) {
            $branch = self::branch($followed);
            $then = array_values(array_filter(
                $followed['then'],
                static fn (array $row): bool => $kept === self::branch($row),
            ));
            if ($kept === $branch) {
                $first[] = $followed;
            } else {
                $drifts[$branch][] = ['row' => $followed, 'then' => $then];
                array_push($came, ...$then);
            }
        }
        usort($drifts, static fn (array $one, array $other): int => SynthesisRows::compare(
            SynthesisRows::name($one[0]['row'], ['card', 'links']),
            SynthesisRows::name($other[0]['row'], ['card', 'links']),
        ));

        return [
            'held' => [
                'games' => self::total([...$first, ...$came], 'games'),
                'wins' => self::total([...$first, ...$came], 'wins'),
                'value' => self::held(ComboLinks::name($next), $wrote),
                'counter' => self::reply($first),
            ],
            'drifts' => array_values(array_filter(array_map(self::drift(...), $drifts))),
        ] + ($held ? ['heldDrifts' => self::heldDrifts($drifts)] : []) + [
            'break' => self::ending(array_column($rows, 'interrupted')),
            'gameOver' => self::ending(array_column($rows, 'gameOver')),
        ];
    }

    /**
     * The value of the start and of the next card of the line, on its own games: a campaign may have written the start and
     * not this chain, whose games are then known, and its value not.
     *
     * @param list<DeckMatchup> $wrote the campaigns that wrote the start
     *
     * @return array{games: int, total: int, inWins: int}
     */
    private static function held(string $name, array $wrote): array
    {
        $rows = array_values(array_filter(array_map(
            static fn (DeckMatchup $of): ?array => $of->chains[$name] ?? null,
            $wrote,
        )));
        $values = array_column($rows, 'value');

        return [
            'games' => self::total($rows, 'games'),
            'total' => self::total($values, 'total'),
            'inWins' => self::total($values, 'inWins'),
        ];
    }

    /**
     * @param non-empty-list<array{row: array<string, mixed>, then: list<array<string, mixed>>}> $of a branch by campaign
     *
     * @return array<string, mixed>|null `null` when the line was held in every one of its games
     */
    private static function drift(array $of): ?array
    {
        $rows = array_column($of, 'row');
        $left = self::less($rows, array_merge(...array_column($of, 'then')));
        if (0 === $left['games']) {
            return null;
        }
        $rival = self::less(
            array_column($rows, 'rivalTurn'),
            array_column(array_merge(...array_column($of, 'then')), 'rivalTurn'),
        );

        return ['card' => $rows[0]['card'], 'links' => LibraryPlays::links($rows[0]['links'])]
            + $left
            + (0 === $rival['games'] ? [] : ['rivalTurn' => $rival])
            + [SynthesisRivalPlays::KEY => self::reply($rows)];
    }

    /**
     * Those {@see drift()} has no game left for, whole: the games, the wins and the value of the branch itself
     * (`document/playbook/README.md#drift-tenu`). Their games are already in the line held.
     *
     * @param list<non-empty-list<array{row: array<string, mixed>, then: list<array<string, mixed>>}>> $drifts
     *
     * @return list<array<string, mixed>>
     */
    private static function heldDrifts(array $drifts): array
    {
        $held = [];
        foreach ($drifts as $of) {
            if (null === self::drift($of)) {
                $held[] = self::drift(array_map(static fn (array $one): array => ['then' => []] + $one, $of));
            }
        }

        return array_values(array_filter($held));
    }

    /**
     * @param list<array<string, mixed>> $rows
     * @param list<array<string, mixed>> $minus
     *
     * @return array{games: int, wins: int, value: array{total: int, inWins: int}}
     */
    private static function less(array $rows, array $minus): array
    {
        $values = [array_column($rows, 'value'), array_column($minus, 'value')];

        return [
            'games' => self::total($rows, 'games') - self::total($minus, 'games'),
            'wins' => self::total($rows, 'wins') - self::total($minus, 'wins'),
            'value' => [
                'total' => self::total($values[0], 'total') - self::total($values[1], 'total'),
                'inWins' => self::total($values[0], 'inWins') - self::total($values[1], 'inWins'),
            ],
        ];
    }

    /**
     * @param list<array<string, mixed>> $issues
     *
     * @return array<string, mixed>
     */
    private static function ending(array $issues): array
    {
        return [
            'games' => self::total($issues, 'games'),
            'wins' => self::total($issues, 'wins'),
            SynthesisRivalPlays::KEY => self::reply($issues),
        ];
    }

    /**
     * What the rival played meanwhile, on the games it was counted in.
     *
     * @param list<array<string, mixed>> $issues
     *
     * @return array<string, mixed>
     */
    private static function reply(array $issues): array
    {
        $replies = array_column($issues, SynthesisRivalPlays::KEY);
        $cards = [];
        foreach (array_merge(...array_column($replies, 'cards')) as $card) {
            $cards[$card['card']][] = $card;
        }
        ksort($cards, \SORT_STRING);

        return [
            'games' => self::total($issues, 'games'),
            'none' => self::total($replies, 'none'),
            'cards' => array_map(static function (array $of): array {
                $marks = array_values(array_merge(...array_column($of, SynthesisCounters::PART)));

                return ['card' => $of[0]['card'], 'games' => self::total($of, 'games')]
                    + ([] === $marks ? [] : [SynthesisCounters::PART => array_map(static fn (array $mark): array => [
                        'form' => $mark[0]['form'],
                        'reduced' => PlayWeight::reduced($mark),
                        'games' => self::total($mark, 'games'),
                    ], PlayWeight::byCounter($marks))]);
            }, array_values($cards)),
        ];
    }

    /** @param array<string, mixed> $row a branch: its card, then its links, in the order of a synthesis */
    private static function branch(array $row): string
    {
        return $row['card'].' '.ComboLinks::of($row['links']);
    }

    /** @param list<array<string, mixed>> $rows */
    private static function total(array $rows, string $key): int
    {
        return (int) array_sum(array_column($rows, $key));
    }
}
