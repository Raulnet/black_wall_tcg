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
 * **The example of the chains** (cyberpunk E17/1.4, `document/engine/combos.md`): `chains-example.json` carries what
 * three real games did — their plays, the facts that link them, read in their traces by hand — and the rows two of them give.
 * The engine finds the same facts and the same rows (E17/2.8), held by a test of `native/cyberpunk`; and the rows are derived
 * again here, from those facts alone.
 */
final class ChainsExampleTest extends TestCase
{
    private const string DOCUMENT = __DIR__ . '/../../../../src/Plugin/CyberpunkTCG/document/engine/';

    private const string TRACKED = __DIR__ . '/../../../../native/cyberpunk/tests/';

    private const array FORMS = ['equipped', 'played', 'targeted', 'triggered'];

    private const string MEREDITH = 'meredith-stout-stone-cold-corpo';

    private const string RIVER = 'river-ward-detective-on-the-hunt';

    private const string ZETATECH = 'zetatech-faceplate';

    /** What the engine noted while it played the three games: every play, every link with its step, every card brought. */
    public function testTheEngineFindsEveryLinkOfTheExampleAndNoOther(): void
    {
        $noted = self::json(self::TRACKED . 'campaign-links-vector.json')['games'];
        $written = array_map(static function (array $game): array {
            foreach (['deck', 'opponent'] as $seat) {
                foreach (array_keys($game[$seat]['turns']) as $turn) {
                    $read = ['lead' => 0, 'attackUnits' => 0, 'possibleSteals' => 0];
                    $game[$seat]['turns'][$turn] = array_diff_key($game[$seat]['turns'][$turn], $read);
                }
            }

            return array_diff_key($game, ['winner' => 0, 'counted' => 0]);
        }, self::games());

        self::assertEquals($written, $noted);
        self::assertSame([[1, 3], [9, 3], [11, 2]], array_map(
            static fn (array $game): array => [\count($game['deck']['links']), \count($game['opponent']['links'])],
            $noted,
        ));
    }

    public function testTheEngineCountsTheRowsOfTheExample(): void
    {
        $expected = self::json(self::DOCUMENT . 'chains-example.json')['combos'];

        self::assertSame($expected, self::synthesis()['opponents'][0]['first']['combos']);
    }

    public function testTheSchemaTakesTheExampleInFormat30(): void
    {
        self::assertSame([], CyberpunkJsonSchema::unsupportedKeywords(CyberpunkCampaignSynthesis::schema()));
        self::assertSame([], self::refused(self::synthesis()));
    }

    /** ADR 0911: 3.0 is another major version, a synthesis in 2.0 stays readable under the same schema. */
    public function testASynthesisOfCombosIsStillValid(): void
    {
        $before = self::json(self::TRACKED . 'campaign-format-2-0.json')['synthesis'];

        self::assertSame('2.0', $before['format']);
        self::assertSame([], self::refused($before));
        self::assertSame(
            self::json(self::DOCUMENT . 'combos-example.json'),
            $before['opponents'][0]['first']['combos'],
            'the example of the combos is what the engine wrote then',
        );
    }

    /** @param \Closure(array<string, mixed>): array<string, mixed> $break changes one row */
    #[DataProvider('broken')]
    public function testTheSchemaRefusesAnotherForm(\Closure $break): void
    {
        $synthesis = self::synthesis();
        $row = &$synthesis['opponents'][0]['first']['combos']['deck']['chains']['suites'][0];
        $row = $break($row);

        self::assertNotSame([], self::refused($synthesis));
    }

    /** @return iterable<string, array{\Closure}> */
    public static function broken(): iterable
    {
        yield 'a chain without its links' => [static fn (array $row): array => array_diff_key($row, ['links' => 0])];
        yield 'a chain that nothing links' => [static fn (array $row): array => ['links' => []] + $row];
        yield 'a link outside the closed list' => [static fn (array $row): array => [
            'links' => [['from' => 1, 'to' => 0, 'form' => 'paid']],
        ] + $row];
        yield 'a chain of one card' => [static fn (array $row): array => ['cards' => [self::RIVER]] + $row];
        yield 'a chain that does not say what it opened' => [
            static fn (array $row): array => array_diff_key($row, ['opens' => 0]),
        ];
    }

    #[TestWith(['deck', 12, 9])]
    #[TestWith(['opponent', 5, 0])]
    public function testTheRowsAreTheChainsOfTheTwoGames(string $seat, int $played, int $written): void
    {
        $chains = [];
        foreach (self::games() as $game) {
            if ($game['counted']) {
                foreach (self::chainsOf($game, $seat) as $name => $chain) {
                    $chains[$name] = self::sum($chains[$name] ?? null, $chain, $game['winner'] === $seat);
                }
            }
        }
        $rows = self::json(self::DOCUMENT . 'chains-example.json')['combos'][$seat]['chains'];

        self::assertCount($played, $chains);
        self::assertCount($written, $rows['suites']);
        $names = [];
        foreach ($rows['suites'] as $row) {
            $names[] = $name = self::named($row['cards'], $row['links']);
            foreach (['games', 'wins', 'value', 'startTurn', 'gap', 'opens'] as $key) {
                self::assertSame($chains[$name][$key], $row[$key], $name . ' ' . $key);
            }
            self::assertGreaterThan(0, $row['value']['total'], $name);
        }
        self::assertSame($names, array_values(array_unique($names)));
        $unwritten = array_diff_key($chains, array_flip($names));
        self::assertSame([], array_filter($unwritten, static fn (array $chain): bool => $chain['value']['total'] > 0));
        $lost = array_sum(array_map(static fn (array $chain): int => $chain['value']['total'], $unwritten));
        self::assertSame(
            [\count($unwritten), $lost],
            [array_sum(array_column($rows['others'], 'distinct')), array_sum(array_column($rows['others'], 'value'))],
        );
    }

    /**
     * What the combos of `combos-example.json` counted, and what is left of it: cards linked on paper, few in the game.
     *
     * @param list<string> $offTheIndex
     */
    #[TestWith(['deck', 54, 11, 21, 9, ['royce-don-t-call-me-simon live-with-the-aftermath']])]
    #[TestWith(['opponent', 649, 5, 22, 0, []])]
    public function testMostOfTheCombosAreNoChains(
        string $seat,
        int $combos,
        int $left,
        int $written,
        int $writtenLeft,
        array $offTheIndex,
    ): void {
        $old = $new = [];
        foreach (self::games() as $game) {
            if ($game['counted']) {
                $old += self::combosOf($game[$seat]);
                $new += self::cardsOf(self::chainsOf($game, $seat));
            }
        }
        $rows = self::json(self::DOCUMENT . 'combos-example.json')[$seat]['graph']['suites'];
        $rows = array_flip(array_map(static fn (array $row): string => implode(' ', $row['cards']), $rows));

        self::assertSame([], array_diff_key($rows, $old), 'the combos are recounted as the engine counted them');
        self::assertCount($combos, $old);
        self::assertCount($left, array_intersect_key($old, $new));
        self::assertCount($written, $rows);
        self::assertCount($writtenLeft, array_intersect_key($rows, $new));
        self::assertSame($offTheIndex, array_keys(array_diff_key($new, $old)), 'a real link the index ignores is kept');
    }

    /** The case Raulnet asked about: it was a combo of the third game, and it is no chain. */
    public function testMeredithAndThreeTimesRiverWardIsNoChain(): void
    {
        $game = self::games()[2];
        self::assertSame([3, false], [$game['rank'], $game['counted']]);
        $asked = implode(' ', [self::MEREDITH, self::RIVER, self::RIVER, self::RIVER]);
        $chains = self::chainsOf($game, 'deck');
        $cards = self::cardsOf($chains);

        self::assertArrayHasKey($asked, self::combosOf($game['deck']));
        self::assertArrayNotHasKey($asked, $cards);
        self::assertArrayNotHasKey(self::MEREDITH . ' ' . self::RIVER, $cards);
        self::assertArrayNotHasKey(self::RIVER . ' ' . self::RIVER, $cards);
        $equipped = ['from' => 1, 'to' => 0, 'form' => 'equipped'];
        self::assertArrayHasKey(self::named([self::MEREDITH, self::ZETATECH], [$equipped]), $chains);
        $played = ['from' => 0, 'to' => 1, 'form' => 'played'];
        self::assertArrayHasKey(self::named([self::RIVER, self::ZETATECH], [$played]), $chains);
        self::assertArrayHasKey(self::named([self::RIVER, self::ZETATECH], [$equipped]), $chains, 'the bearer is read');
    }

    /** The tree of the document: D triggers A again, and that branch is worth more than the one it extends. */
    public function testTheLastCardCanServeTheRoot(): void
    {
        $values = [];
        foreach (self::chainsOf(self::games()[2], 'deck') as $chain) {
            if (self::ZETATECH === $chain['cards'][0]) {
                $values[implode(' ', $chain['cards'])] = [$chain['value'], array_column($chain['links'], 'to')];
            }
        }
        [$zetatech, $river] = [self::ZETATECH, self::RIVER];

        self::assertEquals([
            "{$zetatech} {$river}" => [19, [0]],
            "{$zetatech} {$river} {$river}" => [19, [0, 0]],
            "{$zetatech} {$river} {$zetatech}" => [-3, [0, 2]],
            "{$zetatech} {$river} {$zetatech} {$river}" => [19, [0, 2, 0]],
        ], $values);
    }

    public function testEachFormHasItsFactInAGame(): void
    {
        $forms = [];
        foreach (self::games() as $game) {
            foreach (['deck', 'opponent'] as $seat) {
                array_push($forms, ...array_column($game[$seat]['links'], 'form'));
            }
        }

        self::assertEqualsCanonicalizing(self::FORMS, array_values(array_unique($forms)));
    }

    /**
     * The chains of a seat in one game, each at the window that is worth the most.
     *
     * @param array<string, mixed> $game
     *
     * @return array<string, array<string, mixed>>
     */
    private static function chainsOf(array $game, string $seat): array
    {
        $plays = self::plays($game[$seat]);
        $links = array_filter($game[$seat]['links'], static fn (array $link): bool => $link['turn']
            === $plays[max($link['from'], $link['to'])]['turn']);
        $found = self::grown($plays, static fn (int $one, int $other): bool => [] !== array_filter(
            $links,
            static fn (array $link): bool => $one === min($link['from'], $link['to'])
                && $other === max($link['from'], $link['to']),
        ));
        $roots = array_flip(array_column($found, 0));
        $chains = [];
        foreach ($found as $ranks) {
            $cards = array_map(static fn (int $rank): string => $plays[$rank]['card'], $ranks);
            $linked = self::between($links, $ranks);
            [$start, $end] = [$plays[$ranks[0]]['turn'], $plays[$ranks[\count($ranks) - 1]]['turn']];
            $chain = ['cards' => $cards, 'links' => $linked, 'startTurn' => $start, 'gap' => $end - $start,
                'value' => self::value($game, $seat, $start, $end)];
            $name = self::named($cards, $linked);
            $opens = ($chains[$name]['opens'] ?? []) + self::opened($game[$seat], $plays, $links, $ranks, $roots);
            $best = $chains[$name] ?? $chain;
            $order = static fn (array $one): array => [-$one['value'], $one['startTurn'], $one['gap']];
            $chains[$name] = ['opens' => $opens] + ($order($chain) < $order($best) ? $chain : $best);
        }

        return $chains;
    }

    /**
     * Every list of two to four plays, in order, within four turns, each after the first being linked to one before it.
     *
     * @param list<array{card: string, turn: int}> $plays
     * @param \Closure(int, int): bool             $linked
     *
     * @return list<list<int>>
     */
    private static function grown(array $plays, \Closure $linked): array
    {
        $found = [];
        $open = array_map(static fn (int $rank): array => [$rank], array_keys($plays));
        while ([] !== $open) {
            $ranks = array_shift($open);
            for ($next = max($ranks) + 1; $next < \count($plays) && \count($ranks) < 4; ++$next) {
                if ($plays[$next]['turn'] - $plays[$ranks[0]]['turn'] <= 3
                    && [] !== array_filter($ranks, static fn (int $rank): bool => $linked($rank, $next))) {
                    $found[] = $open[] = [...$ranks, $next];
                }
            }
        }

        return $found;
    }

    /**
     * @param array<int, array{from: int, to: int, form: string, turn: ?int}> $links
     * @param list<int>                                                       $ranks
     *
     * @return list<array{from: int, to: int, form: string}>
     */
    private static function between(array $links, array $ranks): array
    {
        $place = array_flip($ranks);
        $between = [];
        foreach ($links as $link) {
            if (isset($place[$link['from']], $place[$link['to']])) {
                $between[] = ['from' => $place[$link['from']], 'to' => $place[$link['to']], 'form' => $link['form']];
            }
        }
        $order = static fn (array $link): array => [
            max($link['from'], $link['to']),
            min($link['from'], $link['to']),
            array_search($link['form'], self::FORMS, true),
        ];
        usort($between, static fn (array $one, array $other): int => $order($one) <=> $order($other));

        return $between;
    }

    /**
     * `combos.md#ouvre`: the roots this chain opened, cards its last play brought, played later without a link to it.
     *
     * @param array<string, mixed>                                            $side
     * @param list<array{card: string, turn: int}>                            $plays
     * @param array<int, array{from: int, to: int, form: string, turn: ?int}> $links
     * @param list<int>                                                       $ranks
     * @param array<int, int>                                                 $roots
     *
     * @return array<string, true>
     */
    private static function opened(array $side, array $plays, array $links, array $ranks, array $roots): array
    {
        $last = $ranks[\count($ranks) - 1];
        $opened = [];
        foreach ($side['brought'] as $brought) {
            $play = $brought['play'];
            if (isset($roots[$play]) && $play > $last && \in_array($brought['by'], $ranks, true)
                && \in_array($last, [$brought['by'], $brought['with']], true)
                && $brought['turn'] <= $plays[$last]['turn'] && $plays[$play]['turn'] - $brought['turn'] <= 3
                && [] === self::between(array_filter($links, static fn (array $link): bool => \in_array(
                    $play,
                    [$link['from'], $link['to']],
                    true,
                )), [...$ranks, $play])) {
                $opened[$plays[$play]['card']] = true;
            }
        }

        return $opened;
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
     * @param array<string, mixed>|null $sum
     * @param array<string, mixed>      $chain
     *
     * @return array<string, mixed>
     */
    private static function sum(?array $sum, array $chain, bool $won): array
    {
        $sum ??= ['games' => 0, 'wins' => 0, 'opens' => []]
            + array_fill_keys(['value', 'startTurn', 'gap'], ['total' => 0, 'inWins' => 0]);
        ++$sum['games'];
        $sum['wins'] += (int) $won;
        foreach (['value', 'startTurn', 'gap'] as $key) {
            $sum[$key]['total'] += $chain[$key];
            $sum[$key]['inWins'] += $won ? $chain[$key] : 0;
        }
        foreach (array_keys($chain['opens']) as $card) {
            $sum['opens'][] = ['card' => $card, 'games' => 1, 'wins' => (int) $won];
        }

        return $sum;
    }

    /**
     * The combos of format 2.0 that these plays make, linked by the pairs the example was asked with then.
     *
     * @param array<string, mixed> $side
     *
     * @return array<string, true>
     */
    private static function combosOf(array $side): array
    {
        $paper = [];
        foreach (self::json(self::TRACKED . 'campaign-format-2-0.json')['links'] as [$one, $other]) {
            $paper[$one][$other] = $paper[$other][$one] = true;
        }
        $plays = self::plays($side);
        $linked = static fn (int $one, int $other): bool => isset($paper[$plays[$one]['card']][$plays[$other]['card']]);
        $combos = [];
        foreach (self::grown($plays, $linked) as $ranks) {
            $combos[implode(' ', array_map(static fn (int $rank): string => $plays[$rank]['card'], $ranks))] = true;
        }

        return $combos;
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
     * @param array<string, array<string, mixed>> $chains
     *
     * @return array<string, true>
     */
    private static function cardsOf(array $chains): array
    {
        $cards = array_map(static fn (array $chain): string => implode(' ', $chain['cards']), $chains);

        return array_fill_keys($cards, true);
    }

    /**
     * @param list<string>                                  $cards
     * @param list<array{from: int, to: int, form: string}> $links
     */
    private static function named(array $cards, array $links): string
    {
        return implode(' ', $cards) . ' | ' . implode(', ', array_map(
            static fn (array $link): string => $link['form'] . ' ' . $link['from'] . '>' . $link['to'],
            $links,
        ));
    }

    /** @return array<string, mixed> the synthesis of the two games, as the engine returns it */
    private static function synthesis(): array
    {
        return self::json(self::TRACKED . 'campaign-combos-vector.json')['synthesis'];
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
