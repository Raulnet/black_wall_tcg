<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Simulation;

use App\Plugin\CyberpunkTCG\Schema\CyberpunkJsonSchema;
use App\Plugin\CyberpunkTCG\Schema\CyberpunkJsonSchemaValidator;
use App\Plugin\CyberpunkTCG\Simulation\CyberpunkCampaignSynthesis;
use App\Plugin\CyberpunkTCG\Simulation\SynthesisCombos;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;

/**
 * **The example of the issues of a start** (cyberpunk E17/1.1, `document/engine/combos.md#issues`): `starts-example.json`
 * was written by hand on the two games of `combos-example.json`, whose combos were linked on paper. It is held to the
 * schema, to the combos it belongs to and to its own sums; and the engine, given those links on paper, finds its issues
 * (E17/2.1) and the `counter` of each (E17/2.2), whose cards it marks besides with the counters they made, which the
 * example does not. What it counts of the chains is in {@see ChainStartsExampleTest} and {@see RivalPlaysExampleTest}.
 */
final class StartsExampleTest extends TestCase
{
    private const string DOCUMENT = __DIR__ . '/../../../../src/Plugin/CyberpunkTCG/document/engine/';

    private const string VECTOR = __DIR__ . '/../../../../native/cyberpunk/tests/campaign-format-2-0.json';

    private const string PAPER = __DIR__ . '/../../../../native/cyberpunk/tests/campaign-paper-starts-vector.json';

    public function testTheSchemaTakesTheExampleInFormat21(): void
    {
        self::assertSame([], CyberpunkJsonSchema::unsupportedKeywords(CyberpunkCampaignSynthesis::schema()));
        self::assertSame([], self::refused(self::synthesis()));
    }

    #[TestWith(['deck'])]
    #[TestWith(['opponent'])]
    public function testTheEngineFindsItsIssues(string $seat): void
    {
        $issue = static fn (array $one): array => ['games' => $one['games'], 'wins' => $one['wins'], 'counter' => [
            'none' => $one['counter']['none'],
            'cards' => array_map(
                static fn (array $card): array => ['card' => $card['card'], 'games' => $card['games']],
                $one['counter']['cards'],
            ),
        ]];
        $written = static fn (array $row): array => [
            'cards' => $row['cards'],
            'games' => $row['games'],
            'wins' => $row['wins'],
            'followed' => array_map(static fn (array $one): array => [
                'card' => $one['card'],
                ...$issue($one),
                'value' => $one['value'],
            ], $row['followed']),
            'interrupted' => $issue($row['interrupted']),
            'gameOver' => $issue($row['gameOver']),
        ];
        $counted = self::json(self::PAPER)[$seat];

        self::assertEquals(array_map($written, array_values(self::starts($seat))), array_map($written, $counted));
    }

    /** ADR 0911: a synthesis in 2.0 has no `starts`, and stays valid. */
    public function testASynthesisWithoutThemIsStillValid(): void
    {
        $before = self::json(self::VECTOR)['synthesis'];

        self::assertSame('2.0', $before['format']);
        self::assertSame([], self::refused($before));
    }

    /** @param \Closure(array<string, mixed>): array<string, mixed> $break changes one start */
    #[DataProvider('broken')]
    public function testTheSchemaRefusesAnotherForm(\Closure $break): void
    {
        $synthesis = self::synthesis();
        $start = &$synthesis['opponents'][0]['first']['combos']['deck']['graph']['starts'][0];
        $start = $break($start);

        self::assertNotSame([], self::refused($synthesis));
    }

    /** @return iterable<string, array{\Closure}> */
    public static function broken(): iterable
    {
        yield 'a start of four cards' => [static fn (array $start): array => [
            'cards' => array_fill(0, 4, $start['cards'][0]),
        ] + $start];
        yield 'a start without a card' => [static fn (array $start): array => ['cards' => []] + $start];
        yield 'an issue outside the closed list' => [static fn (array $start): array => $start + ['drift' => 1]];
        yield 'an issue that is not written' => [static fn (array $start): array => array_diff_key($start, [
            'interrupted' => 0,
        ])];
        yield 'a start followed without a value' => [static function (array $start): array {
            unset($start['followed'][0]['value']);

            return $start;
        }];
        yield 'an issue without its counter' => [static function (array $start): array {
            unset($start['gameOver']['counter']);

            return $start;
        }];
    }

    #[TestWith(['deck', 14, 4])]
    #[TestWith(['opponent', 11, 2])]
    public function testItsRowsAreTheStartsOfTheCombosWritten(string $seat, int $starts, int $ofOneCard): void
    {
        $expected = [];
        foreach (self::suites($seat) as $suite) {
            for ($length = 1; $length < \count($suite['cards']); ++$length) {
                $expected[implode('/', \array_slice($suite['cards'], 0, $length))] = true;
            }
        }
        $rows = self::starts($seat);

        self::assertCount($starts, $rows);
        self::assertCount($ofOneCard, array_filter($rows, static fn (array $row): bool => 1 === \count($row['cards'])));
        self::assertEqualsCanonicalizing(array_keys($expected), array_keys($rows));
        $sorted = array_column($rows, 'cards');
        usort($sorted, static function (array $one, array $other): int {
            foreach ($one as $rank => $card) {
                $order = strcmp($card, $other[$rank] ?? '');
                if (0 !== $order) {
                    return $order;
                }
            }

            return \count($one) <=> \count($other);
        });
        self::assertSame($sorted, array_column($rows, 'cards'));
    }

    #[TestWith(['deck'])]
    #[TestWith(['opponent'])]
    public function testTheIssuesOfAStartAddUpToItsGames(string $seat): void
    {
        $suites = self::suites($seat);
        foreach (self::starts($seat) as $name => $row) {
            $issues = [...$row['followed'], $row['interrupted'], $row['gameOver']];
            self::assertSame($row['games'], array_sum(array_column($issues, 'games')), $name);
            self::assertSame($row['wins'], array_sum(array_column($issues, 'wins')), $name);
            if (\count($row['cards']) > 1) {
                self::assertSame($suites[$name]['games'], $row['games'], $name);
                self::assertSame($suites[$name]['wins'], $row['wins'], $name);
            }
            foreach ($issues as $issue) {
                $counter = $issue['counter'];
                self::assertLessThanOrEqual($issue['games'], $issue['wins'], $name);
                self::assertLessThanOrEqual($issue['games'], $counter['none'], $name);
                foreach ($counter['cards'] as $card) {
                    self::assertLessThanOrEqual($issue['games'] - $counter['none'], $card['games'], $name);
                }
                self::assertSame([] === $counter['cards'], $counter['none'] === $issue['games'], $name);
                self::assertSorted(array_column($counter['cards'], 'card'), $name);
            }
            self::assertSorted(array_column($row['followed'], 'card'), $name);
        }
    }

    /** `combos.md#fois-suivie`: a start that has no suite in a game has no combo longer than it in that game either. */
    #[TestWith(['deck'])]
    #[TestWith(['opponent'])]
    public function testNoStartIsInterruptedWhereOneOfItsCombosWasPlayed(string $seat): void
    {
        $suites = self::suites($seat);
        foreach (self::starts($seat) as $name => $row) {
            $followed = array_sum(array_column($row['followed'], 'games'));
            foreach ($suites as $suite) {
                if (\array_slice($suite['cards'], 0, -1) === $row['cards']) {
                    self::assertGreaterThanOrEqual($suite['games'], $followed, $name);
                }
            }
            foreach ($row['followed'] as $issue) {
                $suite = $suites[$name . '/' . $issue['card']] ?? null;
                if (null === $suite) {
                    continue;
                }
                self::assertLessThanOrEqual($suite['games'], $issue['games'], $name);
                if ($suite['games'] === $issue['games']) {
                    self::assertLessThanOrEqual($suite['value']['total'], $issue['value']['total'], $name);
                }
            }
        }
    }

    /** The rows the document works out by hand, and its count of the issues. */
    public function testTheRowsOfTheDocument(): void
    {
        $starts = self::starts('deck');
        $river = $starts['river-ward-detective-on-the-hunt'];
        self::assertSame(
            [['mantis-blades', -10, 0], ['meredith-stout-stone-cold-corpo', 15, 6]],
            array_map(static fn (array $issue): array => [
                $issue['card'], $issue['value']['total'], \count($issue['counter']['cards']),
            ], $river['followed']),
        );
        $broken = $starts['6th-street-recruits/zetatech-faceplate'];
        self::assertSame([['zetatech-faceplate', 33]], array_map(
            static fn (array $issue): array => [$issue['card'], $issue['value']['total']],
            $broken['followed'],
        ));
        self::assertSame(
            ['alt-cunningham-soulkiller-architect', 'maman-brigitte-spirit-of-death'],
            array_column($broken['interrupted']['counter']['cards'], 'card'),
        );
        $over = $starts['zetatech-faceplate'];
        self::assertSame(13, $over['followed'][0]['value']['total']);
        self::assertSame(1, $over['gameOver']['games']);
        self::assertCount(3, $over['gameOver']['counter']['cards']);

        $count = static fn (string $seat): array => array_reduce(
            self::starts($seat),
            static fn (array $sums, array $row): array => [
                $sums[0] + array_sum(array_column($row['followed'], 'games')),
                $sums[1] + $row['interrupted']['games'],
                $sums[2] + $row['gameOver']['games'],
            ],
            [0, 0, 0],
        );
        self::assertSame([[18, 3, 2], [14, 1, 0]], [$count('deck'), $count('opponent')]);
    }

    /** @param list<string> $cards */
    private static function assertSorted(array $cards, string $name): void
    {
        $sorted = array_unique($cards);
        sort($sorted, \SORT_STRING);
        self::assertSame($sorted, $cards, $name);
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

    /** @return array<string, mixed> the synthesis of the two games, with their starts */
    private static function synthesis(): array
    {
        $synthesis = self::json(self::VECTOR)['synthesis'];
        $synthesis['format'] = '2.1';
        foreach (SynthesisCombos::SEATS as $seat) {
            $graph = &$synthesis['opponents'][0]['first']['combos'][$seat]['graph'];
            $graph['starts'] = array_values(self::starts($seat));
            unset($graph);
        }

        return $synthesis;
    }

    /** @return array<string, array<string, mixed>> the starts of a seat, by their cards */
    private static function starts(string $seat): array
    {
        return self::named(self::json(self::DOCUMENT . 'starts-example.json')[$seat]);
    }

    /** @return array<string, array<string, mixed>> its combos, by their cards */
    private static function suites(string $seat): array
    {
        return self::named(self::json(self::DOCUMENT . 'combos-example.json')[$seat]['graph']['suites']);
    }

    /**
     * @param list<array<string, mixed>> $rows
     *
     * @return array<string, array<string, mixed>>
     */
    private static function named(array $rows): array
    {
        return array_combine(array_map(static fn (array $row): string => implode('/', $row['cards']), $rows), $rows);
    }

    /** @return array<string, mixed> */
    private static function json(string $file): array
    {
        return json_decode((string) file_get_contents($file), true, 512, \JSON_THROW_ON_ERROR);
    }
}
