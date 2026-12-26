<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Simulation\Values;

use App\Plugin\CyberpunkTCG\Schema\CyberpunkJsonSchema;
use App\Plugin\CyberpunkTCG\Simulation\Values\CyberpunkValuesReading;
use App\Plugin\CyberpunkTCG\Simulation\Values\DeclaredValues;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Cyberpunk E16/3.2 — the values read from a synthesis. Every number expected of `synthesis-example.json` is worked
 * out by hand beside it; those of the played campaign were recomputed by a second program, outside the repository.
 */
final class CyberpunkValuesReadingTest extends TestCase
{
    private const string ROOT = __DIR__ . '/../../../../../';

    private const string EXAMPLE = 'src/Plugin/CyberpunkTCG/document/engine/synthesis-example.json';

    private const string PLAYED = 'native/cyberpunk/tests/campaign-values-vector.json';

    private const string BEFORE = 'native/cyberpunk/tests/campaign-format-1-0.json';

    /** The variant « both hands kept, the deck first »: two games, from two seeds. */
    private const int KEPT_FIRST = 0;

    public function test_the_schema_uses_only_the_keywords_its_validator_checks(): void
    {
        self::assertSame([], CyberpunkJsonSchema::unsupportedKeywords(self::schema()));
    }

    public function test_what_is_read_holds_its_schema_with_a_pool_and_without(): void
    {
        foreach ([self::example(), self::played()] as $synthesis) {
            foreach ([[], [self::shorter()], [self::before()]] as $others) {
                foreach ([null, 'yyr'] as $oneDeck) {
                    $read = self::read($synthesis, $others, $oneDeck);

                    self::assertSame([], CyberpunkJsonSchema::validate($read, self::schema()));
                }
            }
        }
        $read['levels']['all']['games'] = '8';
        self::assertNotSame([], CyberpunkJsonSchema::validate($read, self::schema()));
        $read = self::read(self::example());
        $read['levels']['all']['deck']['values'][0]['points'][0]['raw']['mean'] = '1.5';
        self::assertNotSame([], CyberpunkJsonSchema::validate($read, self::schema()));
    }

    /**
     * Turn 1, two games, one per seed. €$ 3 and 5: mean 1.5, spread √(5/2 − 1.5²) = 0.5, margin 1.96 × 0.5 ÷ √(2 − 1);
     * the reference is 2, so 75 %, 25 and 49. Cards 7 and 7 on 7, one Gig each on 1: 100 %, no spread.
     */
    public function test_a_value_is_a_percentage_of_its_baseline(): void
    {
        $deck = self::read(self::example())['levels']['byVariant'][self::KEPT_FIRST]['deck'];

        self::assertPoint([1.5, 0.5, 0.98], self::point($deck, 'value_resource')['raw']);
        self::assertPoint([75, 25, 49], self::point($deck, 'value_resource')['percent']);
        self::assertPoint([100, 0, 0], self::point($deck, 'value_card')['percent']);
        self::assertPoint([100, 0, 0], self::point($deck, 'value_gig')['percent']);
        self::assertPoint([100, 0, 0], self::point($deck, 'value_gig_share')['percent']);
        self::assertPoint([100 / 7, 0, 0], self::point($deck, 'value_gig_victory')['percent']);
    }

    /**
     * The opponent plays second there: €$ 8 on 2 × 4; cards 15 on 2 × 7, spread 0.5 ÷ 7; Gigs 3 on 2 × 1, spread 0.5;
     * 3 of the 4 Gigs in play; 1.5 of the 7 that win.
     */
    public function test_the_opponent_has_its_own_curve_against_the_references_of_its_position(): void
    {
        $opponent = self::read(self::example())['levels']['byVariant'][self::KEPT_FIRST]['opponent'];

        self::assertPoint([100, 0, 0], self::point($opponent, 'value_resource')['percent']);
        self::assertPoint([750 / 7, 50 / 7, 98 / 7], self::point($opponent, 'value_card')['percent']);
        self::assertPoint([150, 50, 98], self::point($opponent, 'value_gig')['percent']);
        self::assertPoint([75, 25, 49], self::point($opponent, 'value_gig_share')['percent']);
        self::assertPoint([150 / 7, 50 / 7, 98 / 7], self::point($opponent, 'value_gig_victory')['percent']);
    }

    /**
     * Seven games reached the turn: four first (€$ 7, squares 13, each worth 50 %) and three second (€$ 13, squares
     * 57, each worth 25 %). Sum 675, squares 68 125. The four variants share their two seeds: 7 ÷ 4 seeds.
     */
    public function test_a_level_that_mixes_positions_averages_the_percentages_of_its_games(): void
    {
        $level = self::read(self::example())['levels']['all'];
        $point = self::point($level['deck'], 'value_resource');
        $spread = sqrt(68_125 / 7 - (675 / 7) ** 2);

        self::assertSame([8, 7, 4], [$level['games'], $point['games'], $point['repeats']]);
        self::assertPoint([675 / 7, $spread, 1.96 * $spread / sqrt(7 / 4 - 1)], $point['percent']);
    }

    /** By position the two variants share the seeds; four games of two seeds first, three of them second. */
    public function test_the_levels_gather_the_lines_they_name(): void
    {
        $levels = self::read(self::example())['levels'];

        self::assertSame(['bbg'], array_column($levels['byOpponent'], 'signature'));
        self::assertSame($levels['all'], array_diff_key($levels['byOpponent'][0], ['signature' => true]));
        self::assertSame(['first', 'second'], array_column($levels['byPosition'], 'position'));
        self::assertSame([4, 4], array_column($levels['byPosition'], 'games'));
        self::assertSame([2, 2, 2, 2], array_column($levels['byVariant'], 'games'));
        foreach ([[4, 2, 87.5], [3, 2, 325 / 3]] as $rank => [$games, $repeats, $percent]) {
            $point = self::point($levels['byPosition'][$rank]['deck'], 'value_resource');
            self::assertSame([$games, $repeats], [$point['games'], $point['repeats']]);
            self::assertEqualsWithDelta($percent, $point['percent']['mean'], 1e-4);
        }
    }

    public function test_without_a_pool_the_power_stays_raw_and_nothing_is_aggregated(): void
    {
        $read = self::read(self::example());
        $deck = $read['levels']['byVariant'][self::KEPT_FIRST]['deck'];

        self::assertSame(self::pool(0, 0), $read['pool']);
        self::assertPoint([1.5, 1.5, 2.94], self::point($deck, 'value_power')['raw']);
        self::assertNull(self::point($deck, 'value_power')['percent']);
        self::assertNull($deck['aggregated'][0]['percent']);
        self::assertSame([2, 1], [$deck['aggregated'][0]['games'], $deck['aggregated'][0]['repeats']]);
        self::assertSame([], self::reference($read, 'value_power')['first']);
    }

    /**
     * The mark of the example, first at turn 1, is 3 ÷ 4 = 0.75; the other campaign's, two games only, 3 ÷ 2 = 1.5. The
     * reference is their mean, 1.125, whatever each played: pooling the six games would say 1.
     */
    public function test_the_power_is_situated_against_the_mean_of_the_marks_of_the_pool(): void
    {
        $read = self::read(self::example(), [self::shorter()]);
        $deck = $read['levels']['byVariant'][self::KEPT_FIRST]['deck'];

        self::assertSame(self::pool(2, 2), $read['pool']);
        self::assertSame(
            ['turn' => 1, 'amount' => 1.125, 'campaigns' => 2, 'marks' => 2],
            self::reference($read, 'value_power')['first'][0],
        );
        $percent = 100 * 1.5 / 1.125;
        self::assertPoint([$percent, $percent, 1.96 * $percent], self::point($deck, 'value_power')['percent']);
        self::assertPoint(
            [(75 + 100 + $percent + 100) / 4, (25 + $percent) / 4, (49 + 1.96 * $percent) / 4],
            $deck['aggregated'][0]['percent'],
        );
    }

    /** ADR 0910, point 3: nobody had any Power, the 0 % counts among the four. */
    public function test_a_null_reference_reads_zero_percent_and_enters_the_mean(): void
    {
        $powerless = self::example();
        foreach ($powerless['opponents'][0]['values'] as &$row) {
            foreach ($row['deck']['ownTurnEnd'] as &$line) {
                $line['attackPower'] = ['sum' => 0, 'squares' => 0];
            }
        }
        unset($row, $line);
        $deck = self::read($powerless, [$powerless])['levels']['byVariant'][self::KEPT_FIRST]['deck'];

        self::assertPoint([0, 0, 0], self::point($deck, 'value_power')['percent']);
        self::assertPoint([(75 + 100 + 0 + 100) / 4, 25 / 4, 49 / 4], $deck['aggregated'][0]['percent']);
    }

    /** No campaign of the pool has a deck second at turn 1: the opponent has no mark to be situated against. */
    public function test_a_turn_no_campaign_of_the_pool_reached_has_no_percentage(): void
    {
        $synthesis = self::shorter();
        $synthesis['opponents'][0]['values'] = \array_slice($synthesis['opponents'][0]['values'], 0, 1);
        $opponent = self::read($synthesis, [$synthesis])['levels']['all']['opponent'];

        self::assertPoint([1, 1, 1.96], self::point($opponent, 'value_power')['raw']);
        self::assertNull(self::point($opponent, 'value_power')['percent']);
        self::assertNull($opponent['aggregated'][0]['percent']);
        self::assertNotNull(self::point($opponent, 'value_resource')['percent']);
    }

    public function test_a_campaign_without_its_values_has_none_and_does_not_join_the_pool(): void
    {
        self::assertNull((new CyberpunkValuesReading(new DeclaredValues()))->read(self::before()));
        self::assertSame(
            self::pool(0, 0, 1),
            self::read(self::example(), [self::before()])['pool'],
        );
        self::assertSame(
            self::pool(2, 2, 1),
            self::read(self::example(), [self::before(), self::shorter()])['pool'],
        );
    }

    /**
     * ADR 0910, point 29. Three opponents, one per signature: four marks, each deck's own mean at its own position over
     * its own games, recomputed here from the lines of the synthesis.
     */
    public function test_one_deck_is_situated_among_itself_and_its_opponents(): void
    {
        $read = self::read(self::played(), [], 'yyr');

        self::assertSame(self::pool(4, 1, kind: 'deck_and_opponents'), $read['pool']);
        foreach (['first' => 'second', 'second' => 'first'] as $position => $other) {
            foreach (self::reference($read, 'value_power')[$position] as $row) {
                $marks = [self::mark(self::played()['opponents'], 'deck', $position, $row['turn'])];
                foreach (self::played()['opponents'] as $opponent) {
                    $marks[] = self::mark([$opponent], 'opponent', $other, $row['turn']);
                }
                $marks = array_filter($marks, static fn (?float $mark): bool => null !== $mark);

                self::assertSame([1, \count($marks)], [$row['campaigns'], $row['marks']]);
                self::assertEqualsWithDelta(array_sum($marks) / \count($marks), $row['amount'], 1e-4);
            }
        }
        self::assertNotNull($read['levels']['all']['deck']['aggregated'][4]['percent']);
    }

    /** Two campaigns of the deck add their games: the same ones twice move no mark. */
    public function test_a_second_campaign_of_the_same_deck_weighs_in_its_marks_not_beside_them(): void
    {
        $once = self::read(self::played(), [], 'yyr');
        $twice = self::read(self::played(), [self::played()], 'yyr');

        self::assertSame(self::pool(4, 2, kind: 'deck_and_opponents'), $twice['pool']);
        self::assertSame(
            array_column(self::reference($once, 'value_power')['first'], 'amount'),
            array_column(self::reference($twice, 'value_power')['first'], 'amount'),
        );
    }

    /** Their readings are added in the synthesis: no list has its own mark, and nothing is guessed. */
    public function test_two_opponents_of_one_signature_leave_no_pool(): void
    {
        $synthesis = self::played();
        $synthesis['opponents'][1]['lists'][] = 'another_ggy';
        $read = self::read($synthesis, [], 'yyr');

        self::assertSame(self::pool(0, 0, 0, 'deck_and_opponents', ['ggy']), $read['pool']);
        self::assertSame([], self::reference($read, 'value_power')['first']);
        self::assertNull($read['levels']['all']['deck']['aggregated'][4]['percent']);
        self::assertSame(self::pool(2, 2), self::read($synthesis, [$synthesis])['pool']);
    }

    /** The deck met as its own opponent is one deck of the pool; met alone, there is no pool. */
    public function test_the_deck_met_as_its_own_opponent_counts_once(): void
    {
        $synthesis = self::played();
        $synthesis['opponents'][0]['lists'] = ['yyr'];

        self::assertSame(3, self::read($synthesis, [], 'yyr')['pool']['members']);
        $synthesis['opponents'] = [$synthesis['opponents'][0]];
        self::assertSame(self::pool(0, 0, kind: 'deck_and_opponents'), self::read($synthesis, [], 'yyr')['pool']);
    }

    /** One game alone has no spread; two games of one seed have no margin. */
    public function test_a_point_too_small_says_so(): void
    {
        $level = self::read(self::example())['levels']['byVariant'][1];
        self::assertSame('opponent', $level['variant']['first']);
        $alone = self::point($level['deck'], 'value_resource');
        self::assertSame(1, $alone['games']);
        self::assertSame(['mean' => 100.0, 'spread' => null, 'margin' => null], $alone['percent']);

        $twoLists = self::shorter();
        $twoLists['opponents'][0]['values'] = \array_slice($twoLists['opponents'][0]['values'], 0, 1);
        $twoLists['opponents'][0]['lists'][] = 'another_bbg';
        $point = self::point(self::read($twoLists)['levels']['all']['deck'], 'value_resource');
        self::assertSame([2, 2], [$point['games'], $point['repeats']]);
        self::assertSame(['mean' => 75.0, 'spread' => 25.0, 'margin' => null], $point['percent']);
    }

    /** A share whose total was not the same in every game: its spread cannot be known from sums. */
    public function test_a_share_of_a_moving_total_keeps_its_mean_and_loses_its_spread(): void
    {
        $synthesis = self::example();
        $synthesis['opponents'][0]['values'][0]['deck']['ownTurnEnd'][0]['gigsInPlay'] = ['sum' => 4, 'squares' => 10];
        $deck = self::read($synthesis)['levels']['byVariant'][self::KEPT_FIRST]['deck'];

        self::assertPoint([50, null, null], self::point($deck, 'value_gig_share')['percent']);
    }

    /** The rival's turn: every reading, raw, from the turn 0 of the player who goes second. */
    public function test_the_detail_carries_the_hand_and_the_ends_of_the_rival_turns(): void
    {
        $levels = self::read(self::example())['levels'];
        $deck = $levels['byVariant'][self::KEPT_FIRST]['deck'];

        self::assertSame(['handSize', 'gigsInPlay'], array_column($deck['ownTurnEnd'], 'reading'));
        self::assertPoint([5.5, 0.5, 0.98], $deck['ownTurnEnd'][0]['points'][0]['raw']);
        self::assertCount(6, $deck['rivalTurnEnd']);
        self::assertSame('gigs', $deck['rivalTurnEnd'][4]['reading']);
        self::assertPoint([0.5, 0.5, 0.98], $deck['rivalTurnEnd'][4]['points'][0]['raw']);
        self::assertSame([0, 1], array_column($levels['all']['deck']['rivalTurnEnd'][0]['points'], 'turn'));
    }

    /**
     * @param array{float, float, float} $deck
     * @param array{float, float, float} $opponent
     */
    #[DataProvider('playedPoints')]
    public function test_a_played_campaign_reads_as_a_second_program_does(
        string $value,
        array $deck,
        array $opponent,
    ): void {
        $all = self::read(self::played())['levels']['all'];
        $point = self::point($all['deck'], $value, 5);

        self::assertSame([36, 34, 12], [$all['games'], $point['games'], $point['repeats']]);
        self::assertPoint($deck, $point['percent']);
        self::assertPoint($opponent, self::point($all['opponent'], $value, 5)['percent']);
    }

    /** @return iterable<string, array{string, array{float, float, float}, array{float, float, float}}> */
    public static function playedPoints(): iterable
    {
        yield '€$' => ['value_resource', [93.0147, 6.2066, 8.9844], [75.0, 11.7851, 16.3333]];
        yield 'cards' => ['value_card', [136.3636, 17.7762, 25.7321], [120.202, 12.8763, 17.8457]];
        yield 'Gigs' => ['value_gig', [129.4118, 23.8797, 34.5673], [80.5556, 27.6832, 38.3669]];
        yield 'share' => ['value_gig_share', [69.5752, 13.1303, 19.0068], [42.0062, 14.9664, 20.7424]];
        yield 'victory' => ['value_gig_victory', [92.437, 17.057, 24.6909], [57.5397, 19.7737, 27.4049]];
    }

    /**
     * @param array{float|int, float|int|null, float|int|null} $expected mean, spread, margin
     * @param array{mean: float, spread: float|null, margin: float|null} $statistics
     */
    private static function assertPoint(array $expected, array $statistics): void
    {
        foreach (array_combine(['mean', 'spread', 'margin'], $expected) as $key => $number) {
            if (null === $number) {
                self::assertNull($statistics[$key], $key);
            } else {
                self::assertNotNull($statistics[$key], $key);
                self::assertEqualsWithDelta($number, $statistics[$key], 1e-4, $key);
            }
        }
    }

    /**
     * @param array<string, mixed> $seat
     *
     * @return array<string, mixed>
     */
    private static function point(array $seat, string $value, int $turn = 1): array
    {
        return array_column(array_column($seat['values'], 'points', 'value')[$value], null, 'turn')[$turn];
    }

    /**
     * @param array<string, mixed> $read
     *
     * @return array<string, mixed>
     */
    private static function reference(array $read, string $value): array
    {
        return array_column($read['references'], null, 'value')[$value];
    }

    /**
     * @param array<string, mixed> $synthesis
     * @param list<array<string, mixed>> $others
     *
     * @return array<string, mixed>
     */
    private static function read(array $synthesis, array $others = [], ?string $oneDeck = null): array
    {
        $reading = new CyberpunkValuesReading(new DeclaredValues());

        return $reading->read($synthesis, $others, $oneDeck) ?? self::fail('no values');
    }

    /**
     * @param list<string> $shared
     *
     * @return array<string, mixed>
     */
    private static function pool(
        int $members,
        int $campaigns,
        int $without = 0,
        string $kind = 'studied_decks',
        array $shared = [],
    ): array {
        return [
            'kind' => $kind,
            'members' => $members,
            'campaigns' => $campaigns,
            'withoutValues' => $without,
            'sharedSignatures' => $shared,
        ];
    }

    /**
     * The mean Power of a seat at the end of its turn, over the rows where the studied deck holds a position.
     *
     * @param list<array<string, mixed>> $opponents
     */
    private static function mark(array $opponents, string $seat, string $deckPosition, int $turn): ?float
    {
        [$sum, $games] = [0, 0];
        foreach (array_merge(...array_column($opponents, 'values')) as $row) {
            foreach ($deckPosition === $row['variant']['position'] ? $row[$seat]['ownTurnEnd'] : [] as $line) {
                if ($turn === $line['turn']) {
                    $sum += $line['attackPower']['sum'];
                    $games += $line['games'];
                }
            }
        }

        return 0 === $games ? null : $sum / $games;
    }

    /** @return array<string, mixed> the example, without the variant « the deck changes its hand and plays first » */
    private static function shorter(): array
    {
        $synthesis = self::example();
        $synthesis['opponents'][0]['values'] = array_values(array_filter(
            $synthesis['opponents'][0]['values'],
            static fn (array $row): bool => 'mulligan' !== $row['variant']['deckHand']
                || 'deck' !== $row['variant']['first'],
        ));

        return $synthesis;
    }

    /** @return array<string, mixed> */
    private static function example(): array
    {
        return self::json(self::EXAMPLE);
    }

    /** @return array<string, mixed> */
    private static function played(): array
    {
        return self::json(self::PLAYED)['synthesis'];
    }

    /** @return array<string, mixed> */
    private static function before(): array
    {
        return self::json(self::BEFORE)['synthesis'];
    }

    /** @return array<string, mixed> */
    private static function schema(): array
    {
        return self::json('src/Plugin/CyberpunkTCG/Resources/Schema/ValuesReading.schema.json');
    }

    /** @return array<string, mixed> */
    private static function json(string $file): array
    {
        return json_decode((string) file_get_contents(self::ROOT . $file), true, 512, \JSON_THROW_ON_ERROR);
    }
}
