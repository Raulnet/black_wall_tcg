<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Simulation;

use App\Plugin\CyberpunkTCG\Schema\CyberpunkJsonSchema;
use App\Plugin\CyberpunkTCG\Schema\CyberpunkJsonSchemaValidator;
use App\Plugin\CyberpunkTCG\Simulation\CyberpunkCampaignSynthesis;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;

/**
 * **The example of the counters** (cyberpunk E17/1.5, `document/engine/counters.md`): `counters-example.json` carries what
 * the three games of `chains-example.json` did to the rival, read in their traces by hand, the acts that count and those
 * that do not. The engine notes none of it yet (E17/2.9): the rows are derived again here, from those facts alone.
 */
final class CountersExampleTest extends TestCase
{
    private const string DOCUMENT = __DIR__ . '/../../../../src/Plugin/CyberpunkTCG/document/engine/';

    private const string TRACKED = __DIR__ . '/../../../../native/cyberpunk/tests/';

    /** What one unit taken is worth, in the order of the targets: the scale of the values, and nothing for a chain. */
    private const array POINTS = ['chain' => 0, 'power' => 1, 'gigs' => 5, 'eddies' => 5, 'cards' => 5, 'tempo' => 1];

    public function testTheSchemaTakesTheExampleInFormat32(): void
    {
        self::assertSame([], CyberpunkJsonSchema::unsupportedKeywords(CyberpunkCampaignSynthesis::schema()));
        self::assertSame([], self::refused(self::synthesis()));
    }

    /** ADR 0911: a minor version. What was written before is valid, and nothing in it says it has no counter. */
    #[TestWith(['campaign-combos-vector.json', '3.0'])]
    #[TestWith(['campaign-starts-vector.json', '3.1'])]
    #[TestWith(['campaign-format-2-0.json', '2.0'])]
    public function testASynthesisWrittenBeforeIsStillValid(string $file, string $format): void
    {
        $before = self::json(self::TRACKED . $file)['synthesis'];

        self::assertSame($format, $before['format']);
        self::assertSame([], self::refused($before));
    }

    /** @param \Closure(array<string, mixed>): array<string, mixed> $break changes the line of the blocker */
    #[DataProvider('broken')]
    public function testTheSchemaRefusesAnotherForm(\Closure $break): void
    {
        $synthesis = self::synthesis();
        $lines = &$synthesis['opponents'][0]['first']['combos']['deck']['counters']['lines'];
        $lines[\count($lines) - 1] = $break($lines[\count($lines) - 1]);

        self::assertNotSame([], self::refused($synthesis));
    }

    /** @return iterable<string, array{\Closure}> */
    public static function broken(): iterable
    {
        $reduced = static fn (string $target, int $total): array => [
            'reduced' => [['target' => $target, 'total' => $total, 'inWins' => 0]],
        ];
        yield 'a counter that does not say what it reduced' => [
            static fn (array $line): array => array_diff_key($line, ['reduced' => 0]),
        ];
        yield 'a counter that reduced nothing' => [static fn (array $line): array => ['reduced' => []] + $line];
        yield 'a target reduced by zero' => [static fn (array $line): array => $reduced('gigs', 0) + $line];
        yield 'a target outside the closed list' => [static fn (array $line): array => $reduced('credit', 1) + $line];
        yield 'a fourth form' => [static fn (array $line): array => ['form' => 'dissuade'] + $line];
        yield 'the rival card named' => [static fn (array $line): array => $line + ['against' => 'royce']];
    }

    #[TestWith(['deck'])]
    #[TestWith(['opponent'])]
    public function testTheRowsAreTheCountersOfTheTwoGames(string $seat): void
    {
        $counters = [];
        foreach (self::games() as $rank => $game) {
            if ($game['counted']) {
                foreach (self::countersOf($game, $seat) as $name => $counter) {
                    $won = $game['winner'] === $seat;
                    $counters[$name] = self::sum($counters[$name] ?? null, $counter, $won, $rank);
                }
            }
        }
        ksort($counters, \SORT_STRING);

        self::assertEquals(
            ['lines' => array_values($counters), 'others' => ['distinct' => 0, 'plays' => 0, 'taken' => 0]],
            self::example()[$seat],
        );
    }

    /**
     * An act of the rival's turn is in the seat's next turn, or in its last one when the game ends before that turn
     * (`counters.md#fenetre`). The opponent plays second: its turn after the rival's turn `n` is its own turn `n`.
     */
    public function testAnActOfTheRivalsTurnIsInTheNextTurn(): void
    {
        $placed = [];
        foreach (self::games() as $rank => $game) {
            self::assertSame([], array_column($game['deck']['acts'], 'rivalTurn'));
            foreach ($game['opponent']['acts'] as $act) {
                if (isset($act['rivalTurn'])) {
                    self::assertSame(min($act['rivalTurn'], \count($game['opponent']['turns'])), $act['turn']);
                    $placed[] = [$rank, $act['step'], $act['rivalTurn'], $act['turn']];
                }
            }
        }

        self::assertSame([[0, 99, 3, 3], [1, 393, 6, 5]], $placed);
    }

    /** What each of the two readings of an ordinary attack counts, on the three games. */
    public function testTheAttacksWouldBeMostOfTheCounters(): void
    {
        $acts = $left = [];
        foreach (self::games() as $game) {
            foreach (['deck', 'opponent'] as $seat) {
                array_push($acts, ...$game[$seat]['acts']);
                array_push($left, ...$game[$seat]['left']);
            }
        }
        $stealing = array_column($left, 'gigs');

        self::assertSame([11, 27, 28], [\count($acts), \count($stealing), array_sum($stealing)]);
        self::assertSame(
            ['attack' => 28, 'swap' => 7, 'power_until_end_of_turn' => 1, 'unit_without_power' => 1, 'spend' => 1],
            array_replace(array_flip(['attack', 'swap']), array_count_values(array_column($left, 'what'))),
        );
        $targets = array_count_values(array_column(array_merge(...array_column($acts, 'reduced')), 'target'));
        self::assertEquals(['power' => 9, 'tempo' => 2], $targets);
    }

    /** The chains that are counters too: every one of the three games, and none with a value. */
    public function testTheChainsWithTwoCategories(): void
    {
        $marked = [];
        foreach (self::games() as $rank => $game) {
            foreach (['deck', 'opponent'] as $seat) {
                foreach (self::chainsOf($game[$seat]) as [$ranks, $start, $end]) {
                    $steps = array_column(array_filter(
                        $game[$seat]['acts'],
                        static fn (array $act): bool => \in_array($act['play'], $ranks, true)
                            && $act['turn'] >= $start && $act['turn'] <= $end,
                    ), 'step');
                    if ([] !== $steps) {
                        $value = self::value($game, $seat, $start, $end);
                        $marked[] = compact('rank', 'seat') + ['plays' => $ranks] + compact('value', 'steps');
                        self::assertLessThanOrEqual(0, $value);
                    }
                }
            }
        }

        self::assertSame(self::example()['chains'], $marked);
    }

    /** What the document says each of Raulnet's three examples takes, in points. */
    #[TestWith(['blocker', 'defend', 5])]
    #[TestWith(['maxtac', 'control', 4])]
    #[TestWith(['overwatch', 'attack', 6])]
    public function testRaulnetsExamplesTakeWhatTheySay(string $case, string $form, int $taken): void
    {
        $row = self::example()['cases'][$case];
        [$counter] = $row['counters'] ?? [$row];

        self::assertSame($form, $counter['form']);
        self::assertSame($taken, $counter['taken']['total']);
        self::assertSame($taken, array_sum(array_map(
            static fn (array $reduced): int => $reduced['total'] * self::POINTS[$reduced['target']],
            $counter['reduced'],
        )));
        $play = self::example()['plays'][$case];
        self::assertSame($row['cards'] ?? [$row['card']], $play['cards']);
        self::assertSame(
            [['form' => $form, 'targets' => array_column($counter['reduced'], 'target')]],
            $play['counters'],
        );
        self::assertSame(isset($row['cards']) ? ['chain', 'counter'] : ['counter'], $play['categories']);
    }

    /**
     * The counters of a seat in one game, each at the play that took the most.
     *
     * @param array<string, mixed> $game
     *
     * @return array<string, array<string, mixed>>
     */
    private static function countersOf(array $game, string $seat): array
    {
        $plays = self::plays($game[$seat]);
        $made = [];
        foreach ($game[$seat]['acts'] as $act) {
            $made[$act['play'] . ' ' . $act['form']][] = $act;
        }
        $counters = [];
        foreach ($made as $acts) {
            $reduced = array_fill_keys(array_keys(self::POINTS), 0);
            foreach (array_merge(...array_column($acts, 'reduced')) as ['target' => $target, 'amount' => $amount]) {
                $reduced[$target] += $amount;
            }
            $reduced = array_filter($reduced);
            $taken = 0;
            foreach ($reduced as $target => $amount) {
                $taken += $amount * self::POINTS[$target];
            }
            ['card' => $card, 'turn' => $start] = $plays[$acts[0]['play']];
            $end = max(array_column($acts, 'turn'));
            self::assertLessThanOrEqual(3, $end - $start);
            $name = implode(' ', [$card, $acts[0]['form'], ...array_keys($reduced)]);
            if ($taken > ($counters[$name]['taken'] ?? 0)) {
                $counters[$name] = ['card' => $card, 'form' => $acts[0]['form'], 'reduced' => $reduced,
                    'taken' => $taken, 'value' => self::value($game, $seat, $start, $end),
                    'startTurn' => $start, 'gap' => $end - $start];
            }
        }

        return $counters;
    }

    /**
     * @param array<string, mixed>|null $sum
     * @param array<string, mixed>      $counter
     *
     * @return array<string, mixed>
     */
    private static function sum(?array $sum, array $counter, bool $won, int $rank): array
    {
        $added = static fn (?array $before, int $amount): array => [
            'total' => ($before['total'] ?? 0) + $amount,
            'inWins' => ($before['inWins'] ?? 0) + ($won ? $amount : 0),
        ];
        $row = ['card' => $counter['card'], 'form' => $counter['form'], 'reduced' => []];
        foreach (array_keys($counter['reduced']) as $place => $target) {
            $row['reduced'][] = ['target' => $target]
                + $added($sum['reduced'][$place] ?? null, $counter['reduced'][$target]);
        }
        $row += ['games' => ($sum['games'] ?? 0) + 1, 'wins' => ($sum['wins'] ?? 0) + (int) $won];
        foreach (['taken', 'value', 'startTurn', 'gap'] as $key) {
            $row[$key] = $added($sum[$key] ?? null, $counter[$key]);
        }

        return $row + ['opponentLists' => 1, 'examples' => [...$sum['examples'] ?? [], $rank]];
    }

    /**
     * The chains of a seat (`combos.md#chaine`), every occurrence, as the ranks of their plays and their first and last turns.
     *
     * @param array<string, mixed> $side
     *
     * @return list<array{list<int>, int, int}>
     */
    private static function chainsOf(array $side): array
    {
        $plays = self::plays($side);
        $linked = [];
        foreach ($side['links'] as ['from' => $from, 'to' => $to, 'turn' => $turn]) {
            if ($turn === $plays[max($from, $to)]['turn']) {
                $linked[min($from, $to)][max($from, $to)] = true;
            }
        }
        $found = [];
        $open = array_map(static fn (int $rank): array => [$rank], array_keys($plays));
        while ([] !== $open) {
            $ranks = array_shift($open);
            $start = $plays[$ranks[0]]['turn'];
            for ($next = max($ranks) + 1; $next < \count($plays) && \count($ranks) < 4; ++$next) {
                $served = array_filter($ranks, static fn (int $rank): bool => isset($linked[$rank][$next]));
                if ([] !== $served && $plays[$next]['turn'] - $start <= 3) {
                    $open[] = [...$ranks, $next];
                    $found[] = [[...$ranks, $next], $start, $plays[$next]['turn']];
                }
            }
        }

        return $found;
    }

    /**
     * `combos.md#moments`, for the first player and for the second.
     *
     * @param array<string, mixed> $game
     */
    private static function value(array $game, string $seat, int $start, int $end): int
    {
        $lead = static function (string $side, int $turn) use ($game): int {
            $leads = array_column($game[$side]['turns'], 'lead');

            return $turn < 1 ? 0 : $leads[min($turn, \count($leads)) - 1];
        };
        [$rival, $later] = 'deck' === $seat ? ['opponent', 0] : ['deck', 1];

        return $lead($seat, $end) - $lead($seat, $start - 1)
            - ($lead($rival, $end + $later) - $lead($rival, $start - 1 + $later));
    }

    /**
     * @param array<string, mixed> $side
     *
     * @return list<array{card: string, turn: int}>
     */
    private static function plays(array $side): array
    {
        $plays = [];
        foreach ($side['turns'] as $rank => $turn) {
            foreach ($turn['plays'] as $card) {
                $plays[] = ['card' => $card, 'turn' => $rank + 1];
            }
        }

        return $plays;
    }

    /**
     * The synthesis of the two games as E17/2.9 will write it, with Raulnet's three examples added to the deck's part.
     *
     * @return array<string, mixed>
     */
    private static function synthesis(): array
    {
        $synthesis = ['format' => '3.2'] + self::json(self::TRACKED . 'campaign-combos-vector.json')['synthesis'];
        $combos = &$synthesis['opponents'][0]['first']['combos'];
        $example = self::example();
        $combos['countersLimit'] = $example['countersLimit'];
        foreach (['deck', 'opponent'] as $seat) {
            $combos[$seat]['counters'] = $example[$seat];
        }
        ['blocker' => $blocker, 'maxtac' => $maxtac, 'overwatch' => $chain] = $example['cases'];
        array_push($combos['deck']['counters']['lines'], $blocker, $maxtac);
        $combos['deck']['chains']['suites'][] = $chain;

        return $synthesis;
    }

    /**
     * @param array<string, mixed> $synthesis
     *
     * @return list<array<string, string>>
     */
    private static function refused(array $synthesis): array
    {
        return (new CyberpunkJsonSchemaValidator())->validate($synthesis, CyberpunkCampaignSynthesis::schema());
    }

    /** @return array<int, array<string, mixed>> the facts of both examples, by the rank of their game */
    private static function games(): array
    {
        $acts = array_column(self::example()['games'], null, 'rank');
        $games = array_column(self::json(self::DOCUMENT . 'chains-example.json')['games'], null, 'rank');
        self::assertSame(array_keys($games), array_keys($acts));

        return array_replace_recursive($games, $acts);
    }

    /** @return array<string, mixed> */
    private static function example(): array
    {
        return self::json(self::DOCUMENT . 'counters-example.json');
    }

    /** @return array<string, mixed> */
    private static function json(string $file): array
    {
        return json_decode((string) file_get_contents($file), true, 512, \JSON_THROW_ON_ERROR);
    }
}
