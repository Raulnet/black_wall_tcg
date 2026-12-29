<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Simulation;

use App\Plugin\CyberpunkTCG\Schema\CyberpunkJsonSchemaValidator;
use App\Plugin\CyberpunkTCG\Simulation\Combos\ComboLinks;
use App\Plugin\CyberpunkTCG\Simulation\CyberpunkCampaignSynthesis;
use App\Plugin\CyberpunkTCG\Simulation\SynthesisCombos;
use App\Plugin\CyberpunkTCG\Simulation\SynthesisRows;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;

/**
 * **The issues of the starts of the chains** (cyberpunk E17/2.1, `document/engine/combos.md#issues`):
 * `chain-starts-example.json` carries those of the chains of `chains-example.json`, in the same two games. They are derived
 * again here from the facts of these games alone, and are the ones the engine counts.
 */
final class ChainStartsExampleTest extends TestCase
{
    private const string DOCUMENT = __DIR__ . '/../../../../src/Plugin/CyberpunkTCG/document/engine/';

    private const string TRACKED = __DIR__ . '/../../../../native/cyberpunk/tests/';

    private const string RIVER = 'river-ward-detective-on-the-hunt';

    public function testTheEngineCountsTheIssuesOfTheExample(): void
    {
        $counted = self::vector()['synthesis']['opponents'][0]['first']['combos'];
        $example = self::json(self::DOCUMENT . 'chain-starts-example.json');

        foreach (SynthesisCombos::SEATS as $seat) {
            self::assertSame($example[$seat], $counted[$seat]['chains']['starts']);
        }
    }

    /** Asking them adds their key and the format, and moves nothing else. */
    public function testItIsTheSynthesisOfTheChainsAndTheirIssues(): void
    {
        $with = self::vector()['synthesis'];
        $without = self::json(self::TRACKED . 'campaign-combos-vector.json')['synthesis'];
        self::assertSame(['3.1', '3.0'], [$with['format'], $without['format']]);
        $with['format'] = '3.0';
        foreach (['first', 'second'] as $position) {
            foreach (SynthesisCombos::SEATS as $seat) {
                unset($with['opponents'][0][$position]['combos'][$seat]['chains']['starts']);
            }
        }

        self::assertSame($without, $with);
    }

    #[TestWith(['deck', 5])]
    #[TestWith(['opponent', 0])]
    public function testTheIssuesAreThoseOfTheTwoGames(string $seat, int $starts): void
    {
        $rows = self::json(self::DOCUMENT . 'chain-starts-example.json')[$seat];
        self::assertCount($starts, $rows);
        foreach ($rows as $row) {
            $expected = ['cards' => $row['cards'], 'links' => $row['links'], 'games' => 0, 'wins' => 0]
                + ['followed' => [], 'interrupted' => ['games' => 0, 'wins' => 0], 'gameOver' => ['games' => 0, 'wins' => 0]];
            foreach (self::games() as $game) {
                if ($game['counted']) {
                    self::add($expected, self::issue($game, $seat, $row), $game['winner'] === $seat);
                }
            }

            self::assertEquals($row, self::listed($expected), ComboLinks::name($row));
        }
    }

    public function testItsSynthesisHolds(): void
    {
        self::assertSame([], self::violations(self::vector()));
    }

    /** @param \Closure(list<array<string, mixed>>): list<array<string, mixed>> $break changes the starts of the deck */
    #[DataProvider('broken')]
    public function testABrokenCountIsRefused(\Closure $break, string $said): void
    {
        $vector = self::vector();
        $starts = &$vector['synthesis']['opponents'][0]['first']['combos']['deck']['chains']['starts'];
        $starts = $break($starts);

        self::assertStringContainsString($said, implode("\n", self::violations($vector)));
    }

    /** @return iterable<string, array{\Closure, string}> */
    public static function broken(): iterable
    {
        $first = static fn (array $change): \Closure => static fn (array $starts): array => array_replace_recursive(
            $starts,
            [$change],
        );

        yield 'a start that is missing' => [
            static fn (array $starts): array => \array_slice($starts, 0, -1),
            'pas une ligne par début d\'une chaîne écrite',
        ];
        yield 'an issue too many' => [$first(['gameOver' => ['games' => 1]]), 'ses issues ne font pas ses parties'];
        yield 'more games than the position' => [$first(['games' => 3]), 'plus de parties que la position'];
        yield 'not the games of its chain' => [
            static fn (array $starts): array => array_replace_recursive($starts, [1 => [
                'games' => 2, 'interrupted' => ['games' => 1],
            ]]),
            'pas les parties et les victoires de sa ligne',
        ];
        yield 'a card that came later, forgotten' => [
            static function (array $starts): array {
                $starts[0]['followed'][0]['then'] = [];

                return $starts;
            },
            'ses issues ne font pas les parties et les victoires de ' . self::RIVER,
        ];
        yield 'a later card with another value' => [
            $first(['followed' => [['then' => [['value' => ['total' => 4]]]]]]),
            'plus que sa ligne de `followed`',
        ];
        yield 'a rival turn that holds more than its row' => [
            $first(['followed' => [['rivalTurn' => ['games' => 2, 'wins' => 0, 'value' => ['total' => 0, 'inWins' => 0]]]]]),
            'rivalTurn plus que sa ligne',
        ];
        yield 'a link of the start in a branch' => [
            static function (array $starts): array {
                $starts[1]['followed'][0]['links'] = [['from' => 1, 'to' => 0, 'form' => 'equipped']];

                return $starts;
            },
            'pas des liens entre la carte qui suit et celles du début',
        ];
        yield 'two starts swapped' => [
            static fn (array $starts): array => [$starts[1], $starts[0], ...\array_slice($starts, 2)],
            'ne suit pas la précédente',
        ];
        yield 'a branch without its value' => [
            static function (array $starts): array {
                unset($starts[0]['followed'][0]['value']);

                return $starts;
            },
            'aucune branche de anyOf',
        ];
        yield 'what the rival played, not asked' => [
            $first(['interrupted' => ['counter' => ['none' => 0, 'cards' => []]]]),
            'le contre d\'une issue compté sans être demandé',
        ];
    }

    public function testTheyAreWrittenWhenAskedAndOnlyThen(): void
    {
        $asked = self::vector();
        unset($asked['synthesis']['opponents'][0]['second']['combos']['opponent']['chains']['starts']);
        self::assertStringContainsString('chains.starts demandé, pas compté', implode("\n", self::violations($asked)));

        $asked = self::vector();
        $asked['synthesis']['format'] = '3.0';
        self::assertStringContainsString('le format 3.1', implode("\n", self::violations($asked)));

        $unasked = self::vector();
        $unasked['configuration']['synthesis'] = ['measures', 'combos'];
        $said = implode("\n", self::violations($unasked));
        self::assertStringContainsString('le format 3.1', $said);
        self::assertStringContainsString('chains.starts compté sans être demandé', $said);
    }

    /**
     * What one game says of a start: the first of its times that something followed, or the first of all.
     *
     * @param array<string, mixed> $game
     * @param array<string, mixed> $start
     *
     * @return array{closed: bool, next: ?array<string, mixed>, branches: array<string, array<string, mixed>>}|null
     */
    private static function issue(array $game, string $seat, array $start): ?array
    {
        $plays = [];
        foreach ($game[$seat]['turns'] as $rank => $turn) {
            foreach ($turn['plays'] as $card) {
                $plays[] = ['card' => $card, 'turn' => $rank + 1];
            }
        }
        $read = null;
        foreach (self::times($plays, $game[$seat]['links'], $start) as $ranks) {
            $from = $plays[$ranks[0]]['turn'];
            // Neither game ends during the third turn after a first time: its last turn needs no other fact here.
            $read ??= ['closed' => \count($game[$seat]['turns']) >= $from + 3, 'next' => null, 'branches' => []];
            for ($next = max(0, ...$ranks) + 1; $next < \count($plays) && $plays[$next]['turn'] <= $from + 3; ++$next) {
                $links = self::between($game[$seat]['links'], $plays, [...$ranks, $next]);
                $links = array_values(array_filter(
                    $links,
                    static fn (array $link): bool => \count($ranks) === max($link['from'], $link['to']),
                ));
                if ([] === $links) {
                    continue;
                }
                $branch = ['card' => $plays[$next]['card'], 'links' => $links];
                $read['branches'][self::named($branch)] = $branch;
                $read['next'] ??= $branch + ['value' => self::value($game, $seat, $from, $plays[$next]['turn'])];
            }
        }

        return $read;
    }

    /**
     * Its times, by the place of its first card, then of the second, then of the third.
     *
     * @param list<array{card: string, turn: int}> $plays
     * @param list<array<string, mixed>>           $links
     * @param array<string, mixed>                 $start
     *
     * @return list<list<int>>
     */
    private static function times(array $plays, array $links, array $start): array
    {
        $times = [[]];
        foreach ($start['cards'] as $card) {
            $longer = [];
            foreach ($times as $ranks) {
                for ($next = [] === $ranks ? 0 : max($ranks) + 1; $next < \count($plays); ++$next) {
                    if ($card === $plays[$next]['card']
                        && $plays[$next]['turn'] <= $plays[$ranks[0] ?? $next]['turn'] + 3) {
                        $longer[] = [...$ranks, $next];
                    }
                }
            }
            $times = $longer;
        }

        return array_values(array_filter(
            $times,
            static fn (array $ranks): bool => self::between($links, $plays, $ranks) === $start['links'],
        ));
    }

    /**
     * What links these plays, each link made by the turn of its later card.
     *
     * @param list<array<string, mixed>>           $links
     * @param list<array{card: string, turn: int}> $plays
     * @param list<int>                            $ranks
     *
     * @return list<array{from: int, to: int, form: string}>
     */
    private static function between(array $links, array $plays, array $ranks): array
    {
        $place = array_flip($ranks);
        $between = [];
        foreach ($links as $link) {
            if (isset($place[$link['from']], $place[$link['to']])
                && $link['turn'] === $plays[max($link['from'], $link['to'])]['turn']) {
                $between[] = ['from' => $place[$link['from']], 'to' => $place[$link['to']], 'form' => $link['form']];
            }
        }
        usort($between, static fn (array $one, array $other): int => ComboLinks::order($one) <=> ComboLinks::order($other));

        return $between;
    }

    /** @param array<string, mixed> $game */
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
     * @param array<string, mixed>      $row   the start, its branches by their names
     * @param array<string, mixed>|null $issue
     */
    private static function add(array &$row, ?array $issue, bool $won): void
    {
        if (null === $issue) {
            return;
        }
        $count = static function (array &$into) use ($won): void {
            ++$into['games'];
            $into['wins'] += (int) $won;
        };
        $count($row);
        if (null === $issue['next']) {
            $count($row[$issue['closed'] ? 'interrupted' : 'gameOver']);

            return;
        }
        ['card' => $card, 'links' => $links, 'value' => $value] = $issue['next'];
        $zero = ['games' => 0, 'wins' => 0, 'value' => ['total' => 0, 'inWins' => 0]];
        $valued = static function (array &$into) use ($count, $value, $won): void {
            $count($into);
            $into['value']['total'] += $value;
            $into['value']['inWins'] += $won ? $value : 0;
        };
        $name = self::named($issue['next']);
        $row['followed'][$name] ??= ['card' => $card, 'links' => $links] + $zero + ['then' => []];
        $valued($row['followed'][$name]);
        foreach (array_diff_key($issue['branches'], [$name => true]) as $other => $branch) {
            $row['followed'][$name]['then'][$other] ??= $branch + $zero;
            $valued($row['followed'][$name]['then'][$other]);
        }
    }

    /**
     * @param array<string, mixed> $row
     *
     * @return array<string, mixed> its branches in the order of a synthesis
     */
    private static function listed(array $row): array
    {
        $sorted = static function (array $branches): array {
            usort($branches, static fn (array $one, array $other): int => SynthesisRows::compare(
                SynthesisRows::name($one, ['card', 'links']),
                SynthesisRows::name($other, ['card', 'links']),
            ));

            return $branches;
        };
        foreach ($row['followed'] as $name => $branch) {
            $row['followed'][$name]['then'] = $sorted($branch['then']);
        }

        return ['followed' => $sorted($row['followed'])] + $row;
    }

    /** @param array<string, mixed> $branch */
    private static function named(array $branch): string
    {
        return $branch['card'] . ' ' . ComboLinks::of($branch['links']);
    }

    /**
     * @param array{configuration: array<string, mixed>, synthesis: array<string, mixed>} $vector
     *
     * @return list<string>
     */
    private static function violations(array $vector): array
    {
        $guard = new CyberpunkCampaignSynthesis(new CyberpunkJsonSchemaValidator());

        return array_map(
            static fn (array $fault): string => $fault['path'] . ' ' . $fault['message'],
            $guard->violations($vector['synthesis'], $vector['configuration']),
        );
    }

    /** @return array{configuration: array<string, mixed>, synthesis: array<string, mixed>} */
    private static function vector(): array
    {
        /** @var array{configuration: array<string, mixed>, synthesis: array<string, mixed>} $vector */
        $vector = self::json(self::TRACKED . 'campaign-starts-vector.json');

        return $vector;
    }

    /** @return list<array<string, mixed>> */
    private static function games(): array
    {
        return self::json(self::DOCUMENT . 'chains-example.json')['games'];
    }

    /** @return array<string, mixed> */
    private static function json(string $file): array
    {
        return json_decode((string) file_get_contents($file), true, 512, \JSON_THROW_ON_ERROR);
    }
}
