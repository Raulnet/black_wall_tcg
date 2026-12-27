<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Simulation;

use App\Core\Game\Entity\Game;
use App\Core\Simulation\Entity\SimulationCampaign;
use App\Plugin\CyberpunkTCG\CyberpunkGame;
use App\Plugin\CyberpunkTCG\Native\Measure\MeasureVocabulary;
use App\Plugin\CyberpunkTCG\Schema\CyberpunkJsonSchema;
use App\Plugin\CyberpunkTCG\Schema\CyberpunkJsonSchemaValidator;
use App\Plugin\CyberpunkTCG\Simulation\CyberpunkCampaignSynthesis;
use App\Plugin\CyberpunkTCG\Simulation\CyberpunkSimulationCampaign;
use App\Plugin\CyberpunkTCG\Simulation\SynthesisRows;
use App\Plugin\CyberpunkTCG\Simulation\SynthesisValues;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * Cyberpunk E14/1.2, E16/1.1, E16/3.1 — the synthesis written by hand, `document/engine/synthesis-example.json`, holds its schema, its
 * order, its sums and its configuration; each guard refuses the synthesis that breaks it, at its path; and two
 * syntheses compare count by count.
 */
final class CyberpunkCampaignSynthesisTest extends KernelTestCase
{
    private const string PLUGIN = __DIR__.'/../../../../src/Plugin/CyberpunkTCG/';

    private const string BBG = '$.opponents[bbg]';

    public function test_the_example_holds(): void
    {
        self::assertSame([], self::violations(self::example()));
    }

    public function test_the_schema_uses_only_the_keywords_the_validator_evaluates(): void
    {
        self::assertSame([], CyberpunkJsonSchema::unsupportedKeywords(CyberpunkCampaignSynthesis::schema()));
    }

    public function test_the_vocabularies_are_those_of_the_engine_and_of_the_configuration(): void
    {
        $synthesis = CyberpunkCampaignSynthesis::schema()['$defs'];
        $configuration = CyberpunkSimulationCampaign::schema();
        $variant = $synthesis['Variant']['properties'];
        unset($variant['position']);

        self::assertSame(MeasureVocabulary::ACTIONS, $synthesis['Kind']['properties']['kind']['enum']);
        self::assertSame(MeasureVocabulary::ACTIONS, $synthesis['SearchedChoice']['properties']['kind']['enum']);
        self::assertSame($configuration['$defs']['Signature'], $synthesis['Signature']);
        self::assertSame($configuration['$defs']['List'], $synthesis['List']);
        self::assertSame($configuration['$defs']['Variant']['properties'], $variant);
    }

    public function test_the_cards_and_the_shapes_of_the_example_are_those_of_the_corpus(): void
    {
        $written = (string) file_get_contents(self::PLUGIN.'Cards/cards.json');
        $corpus = json_decode($written, true, 512, \JSON_THROW_ON_ERROR);
        $types = array_column($corpus['cards'], 'card_type', 'slug');
        foreach (['first', 'second'] as $position) {
            $grains = self::example()['opponents'][0][$position]['openingHand'];
            $shapes = [];
            foreach ($grains['hands'] as $hand) {
                $held = array_count_values(array_map(static fn (string $of): string => $types[$of], $hand['hand']));
                $shape = \sprintf('%d/%d/%d', $held['Unit'] ?? 0, $held['Gear'] ?? 0, $held['Program'] ?? 0);
                foreach (['kept', 'mulliganed', 'received'] as $fate) {
                    $shapes[$shape][$fate] = ($shapes[$shape][$fate] ?? 0) + $hand[$fate]['games'];
                }
            }
            $written = [];
            foreach ($grains['shapes'] as $row) {
                self::assertSame(6, $row['units'] + $row['gears'] + $row['programs']);
                $written[\sprintf('%d/%d/%d', $row['units'], $row['gears'], $row['programs'])] = [
                    'kept' => $row['kept']['games'],
                    'mulliganed' => $row['mulliganed']['games'],
                    'received' => $row['received']['games'],
                ];
            }
            self::assertEquals($shapes, $written);
        }
    }

    public function test_a_campaign_that_asks_nothing_counts_games_and_wins_alone(): void
    {
        $synthesis = self::without();
        foreach (['first', 'second'] as $position) {
            $synthesis['opponents'][0][$position] = [
                ...$synthesis['opponents'][0][$position],
                'actions' => null,
                'measures' => null,
                'openingHand' => null,
            ];
        }
        $synthesis['opponents'][0]['variants'] = null;

        self::assertSame([], self::violations($synthesis, ['synthesis' => []]));
        self::assertContains(self::BBG.'.first.actions', array_column(self::violations($synthesis), 'path'));
    }

    /** @return iterable<string, array{list<int|string>, mixed, string}> where, what is written, the path refused */
    public static function broken(): iterable
    {
        $first = ['opponents', 0, 'first'];
        yield 'another format' => [['format'], '2.0', '$.format'];
        yield 'the format before the values' => [['format'], '1.0', '$.format'];
        yield 'a percentage' => [[...$first, 'wins'], 0.5, '$.opponents[0].first.wins'];
        yield 'a key of its own' => [[...$first, 'winRate'], 50, '$.opponents[0].first.winRate'];
        yield 'a hand of five cards' => [
            [...$first, 'openingHand', 'hands', 0, 'hand'],
            ['cyberpsychosis', 'cyberpsychosis', 'mantis-blades', 'mantis-blades', 'mantis-blades'],
            '$.opponents[0].first.openingHand.hands[0].hand',
        ];
        yield 'the games of the campaign' => [['games'], 9, '$.games'];
        yield 'more wins than games' => [[...$first, 'draws'], 3, self::BBG.'.first'];
        yield 'a turn that is missing' => [[...$first, 'actions', 2, 'turn'], 3, self::BBG.'.first.actions[3]'];
        yield 'a turn more games reach than the one before' => [
            [...$first, 'actions', 1, 'games'],
            3,
            self::BBG.'.first.actions[2]',
        ];
        yield 'a kind chosen more than offered' => [
            [...$first, 'actions', 1, 'kinds', 2, 'chosen'],
            5,
            self::BBG.'.first.actions[1].kinds[roll_gig]',
        ];
        yield 'a card chosen more than its kind' => [
            [...$first, 'actions', 1, 'kinds', 1, 'chosen'],
            3,
            self::BBG.'.first.actions[1].kinds[play_unit]',
        ];
        yield 'a kind out of order' => [
            [...$first, 'actions', 1, 'kinds', 0, 'kind'],
            'steal_gig',
            self::BBG.'.first.actions[1].kinds[play_unit]',
        ];
        yield 'a measure larger in the wins' => [
            [...$first, 'measures', 'gigsStolen', 'inWins'],
            10,
            self::BBG.'.first.measures.gigsStolen',
        ];
        yield 'a hand of no game' => [
            [...$first, 'openingHand', 'hands', 0, 'kept', 'games'],
            2,
            self::BBG.'.first.openingHand.hands',
        ];
        yield 'a card no hand gives that count' => [
            [...$first, 'openingHand', 'presence', 0, 'kept', 'games'],
            2,
            self::BBG.'.first.openingHand.presence[6th-street-recruits]',
        ];
        yield 'a pair without its outcome' => [
            ['opponents', 0, 'variants', 'gaps', 0, 'bothWon'],
            0,
            self::BBG.'.variants.gaps[0]',
        ];
        yield 'an imposed first player at the other position' => [
            ['opponents', 0, 'variants', 'gaps', 0, 'from', 'position'],
            'second',
            self::BBG.'.variants',
        ];
    }

    /** @return iterable<string, array{list<int|string>, mixed, string}> where, what is written, the path refused */
    public static function brokenValues(): iterable
    {
        $row = ['opponents', 0, 'values', 0];
        $written = '$.opponents[0].values[0]';
        $named = self::BBG.'.values[keep/keep/deck/first]';
        $first = [...$row, 'deck', 'ownTurnEnd', 0];
        yield 'values that are null' => [['opponents', 0, 'values'], null, '$.opponents[0].values'];
        yield 'an unknown moment' => [[...$row, 'deck', 'turnStart'], [], $written.'.deck.turnStart'];
        yield 'an unknown seat' => [[...$row, 'both'], [], $written.'.both'];
        yield 'a mean' => [[...$first, 'eddies', 'mean'], 2, $written.'.deck.ownTurnEnd[0].eddies.mean'];
        yield 'a sum that is not whole' => [
            [...$first, 'eddies', 'sum'],
            1.5,
            $written.'.deck.ownTurnEnd[0].eddies.sum',
        ];
        yield 'squares no game can make' => [
            [...$first, 'eddies', 'sum'],
            5,
            $named.'.deck.ownTurnEnd[1].eddies',
        ];
        yield 'squares of another parity' => [
            [...$first, 'eddies', 'squares'],
            6,
            $named.'.deck.ownTurnEnd[1].eddies',
        ];
        yield 'Gigs that are nobody\'s' => [
            [...$first, 'gigs'],
            ['sum' => 1, 'squares' => 1],
            $named.'.deck.ownTurnEnd[1].gigs',
        ];
        yield 'other Gigs in play for the other seat' => [
            [...$first, 'gigsInPlay'],
            ['sum' => 2, 'squares' => 4],
            $named.'.deck.ownTurnEnd[1].gigsInPlay',
        ];
        yield 'fewer games than the other seat' => [[...$first, 'games'], 1, $named.'.deck.ownTurnEnd[1]'];
        yield 'more games than the variant' => [[...$first, 'games'], 3, $named.'.deck.ownTurnEnd[1]'];
        yield 'an end of turn that is missing' => [[...$first, 'turn'], 2, $named.'.deck'];
        yield 'an end the other seat has not' => [[...$row, 'deck', 'rivalTurnEnd'], [], $named];
        yield 'a turn 0 for the one who plays first' => [
            [...$row, 'deck', 'rivalTurnEnd', 0, 'turn'],
            0,
            $named.'.deck',
        ];
        yield 'the games of a variant' => [[...$row, 'games'], 3, self::BBG.'.values'];
        yield 'values of an imposed first player at the other position' => [
            [...$row, 'variant', 'position'],
            'second',
            self::BBG.'.values',
        ];
    }

    /** @param list<int|string> $where */
    #[DataProvider('broken')]
    #[DataProvider('brokenValues')]
    public function test_a_broken_synthesis_is_refused_at_its_path(array $where, mixed $written, string $path): void
    {
        $synthesis = self::example();
        $at = &$synthesis;
        foreach ($where as $key) {
            $at = &$at[$key];
        }
        $at = $written;
        unset($at);

        self::assertContains($path, array_column(self::violations($synthesis), 'path'));
    }

    public function test_a_seat_or_a_moment_that_is_missing_is_refused(): void
    {
        $seat = $moment = self::example();
        unset($seat['opponents'][0]['values'][0]['opponent'], $moment['opponents'][0]['values'][0]['deck']['ownTurnEnd']);

        $row = '$.opponents[0].values[0]';
        self::assertSame([$row.'.opponent'], array_column(self::violations($seat), 'path'));
        self::assertSame([$row.'.deck.ownTurnEnd'], array_column(self::violations($moment), 'path'));
    }

    public function test_the_values_are_written_when_they_are_asked_and_only_then(): void
    {
        $asked = self::configuration()['synthesis'];
        $others = ['synthesis' => array_values(array_diff($asked, ['values']))];
        $refused = [self::BBG.'.values'];

        self::assertSame([], self::violations(self::without(), $others));
        self::assertSame($refused, array_column(self::violations(self::without()), 'path'));
        self::assertSame($refused, array_column(self::violations(self::example(), $others), 'path'));
    }

    public function test_the_format_before_the_values_is_still_read_and_never_answers_them(): void
    {
        $old = [...self::without(), 'format' => '1.0'];
        $others = ['synthesis' => ['actions', 'measures', 'opening_hand', 'variants']];

        self::assertSame([], self::violations($old, $others));
        self::assertSame(['$.format', self::BBG.'.values'], array_column(self::violations($old), 'path'));
    }

    /** The table of `document/engine/synthesis.md#le-tour`. */
    public function test_the_turn_of_a_player_gives_the_turn_of_the_game(): void
    {
        $turns = static fn (bool $first, string $moment): array => array_map(
            static fn (int $turn): int => SynthesisValues::gameTurn($first, $moment, $turn),
            [0, 1, 2, 3],
        );

        self::assertSame([1, 3, 5], \array_slice($turns(true, 'ownTurnEnd'), 1));
        self::assertSame([2, 4, 6], \array_slice($turns(true, 'rivalTurnEnd'), 1));
        self::assertSame([2, 4, 6], \array_slice($turns(false, 'ownTurnEnd'), 1));
        self::assertSame([1, 3, 5, 7], $turns(false, 'rivalTurnEnd'));
    }

    public function test_the_seats_the_moments_and_the_readings_are_those_of_the_schema(): void
    {
        $schema = CyberpunkCampaignSynthesis::schema()['$defs'];

        self::assertSame(['variant', 'games', ...SynthesisValues::SEATS], $schema['ValuedVariant']['required']);
        self::assertSame(SynthesisValues::MOMENTS, $schema['SeatValues']['required']);
        self::assertSame(['turn', 'games', ...SynthesisValues::READINGS], $schema['ValueTurn']['required']);
    }

    public function test_a_row_written_twice_is_refused(): void
    {
        $synthesis = self::example();
        $hands = &$synthesis['opponents'][0]['first']['openingHand']['hands'];
        array_unshift($hands, $hands[0]);
        unset($hands);

        self::assertStringContainsString('deux fois', self::violations($synthesis)[0]['message']);
    }

    /** @return iterable<string, array{array<string, mixed>, string}> what the configuration asks instead */
    public static function asked(): iterable
    {
        yield 'another list' => [['opponents' => ['lists' => ['yyr']]], '$.opponents'];
        yield 'another signature' => [['opponents' => ['signature' => 'yyr']], '$.opponents'];
        yield 'more seeds' => [['seeds' => 3], self::BBG];
        yield 'fewer parts' => [['synthesis' => ['actions', 'opening_hand', 'variants']], self::BBG.'.first.measures'];
        yield 'other variants' => [
            ['variants' => [
                ['deckHand' => 'keep', 'opponentHand' => 'mulligan', 'first' => 'deck'],
                ...\array_slice(self::configuration()['variants'], 1),
            ]],
            self::BBG.'.variants.gaps',
        ];
    }

    /** @param array<string, mixed> $change */
    #[DataProvider('asked')]
    public function test_a_synthesis_answers_its_configuration(array $change, string $path): void
    {
        self::assertContains($path, array_column(self::violations(self::example(), $change), 'path'));
    }

    public function test_the_order_the_configuration_lists_its_variants_in_changes_nothing(): void
    {
        self::assertSame([], self::violations(
            self::example(),
            ['variants' => array_reverse(self::configuration()['variants'])],
        ));
    }

    public function test_two_syntheses_compare_count_by_count(): void
    {
        $one = self::example();
        $other = self::example();
        self::assertSame(SynthesisRows::counts($one), SynthesisRows::counts($other));

        $other['opponents'][0]['first']['measures']['gigsStolen']['total'] = 12;
        array_shift($other['opponents'][0]['first']['actions'][1]['kinds']);
        $before = SynthesisRows::counts($one);
        $after = SynthesisRows::counts($other);

        self::assertSame(['opponents[bbg].first.measures.gigsStolen.total' => 12], array_diff_assoc($after, $before));
        self::assertSame([
            'opponents[bbg].first.actions[1].kinds[pass_turn].offered' => 9,
            'opponents[bbg].first.actions[1].kinds[pass_turn].chosen' => 4,
            'opponents[bbg].first.actions[1].kinds[pass_turn].games' => 4,
            'opponents[bbg].first.actions[1].kinds[pass_turn].wins' => 2,
        ], array_diff_key($before, $after));
        $gap = 'opponents[bbg].variants.gaps[keep/keep/deck/first/mulligan/keep/deck/first]';
        self::assertSame(1, $before[$gap.'.toOnly']);
    }

    public function test_every_count_of_the_example_has_a_path_of_its_own(): void
    {
        $integers = 0;
        $example = self::example();
        array_walk_recursive($example, static function (mixed $value) use (&$integers): void {
            $integers += (int) \is_int($value);
        });
        $named = 0;
        foreach (['first', 'second'] as $position) {
            $named += \count($example['opponents'][0][$position]['actions']);
            $named += 3 * \count($example['opponents'][0][$position]['openingHand']['shapes']);
        }

        foreach ($example['opponents'][0]['values'] as $row) {
            foreach (SynthesisValues::SEATS as $seat) {
                $named += array_sum(array_map(\count(...), $row[$seat]));
            }
        }

        self::assertCount($integers - $named, SynthesisRows::counts($example));
    }

    public function test_it_is_read_from_the_database_as_it_was_written(): void
    {
        $manager = static::getContainer()->get(EntityManagerInterface::class);
        \assert($manager instanceof EntityManagerInterface);
        $manager->getConnection()->beginTransaction();
        try {
            $game = $manager->getRepository(Game::class)->findOneBy(['slug' => CyberpunkGame::SLUG]);
            self::assertNotNull($game);
            $campaign = (new SimulationCampaign($game, self::configuration(), 7))->setSynthesis(self::example());
            $manager->persist($campaign);
            $manager->flush();
            $manager->clear();
            $reread = $manager->find(SimulationCampaign::class, $campaign->getId());

            self::assertSame(self::example(), $reread?->getSynthesis());
        } finally {
            $manager->getConnection()->rollBack();
        }
    }

    /**
     * @param array<string, mixed> $synthesis
     * @param array<string, mixed> $change what the configuration asks instead
     *
     * @return list<array{path: string, schema: string, message: string, type?: string}>
     */
    private static function violations(array $synthesis, array $change = []): array
    {
        $configuration = [...self::configuration(), ...$change];
        $validator = new CyberpunkJsonSchemaValidator();
        self::assertSame([], $validator->validate($configuration, CyberpunkSimulationCampaign::schema()));

        return (new CyberpunkCampaignSynthesis($validator))->violations($synthesis, $configuration);
    }

    /** @return array<string, mixed> the configuration `document/engine/synthesis.md` prints */
    private static function configuration(): array
    {
        $document = (string) file_get_contents(self::PLUGIN.'document/engine/synthesis.md');
        self::assertSame(1, preg_match('/^```json\n(.+?)^```$/ms', $document, $match));

        return json_decode($match[1], true, 512, \JSON_THROW_ON_ERROR);
    }

    /** @return array<string, mixed> the example of a campaign that does not ask `values` */
    private static function without(): array
    {
        $synthesis = self::example();
        unset($synthesis['opponents'][0]['values']);

        return $synthesis;
    }

    /** @return array<string, mixed> */
    private static function example(): array
    {
        $written = (string) file_get_contents(self::PLUGIN.'document/engine/synthesis-example.json');

        return json_decode($written, true, 512, \JSON_THROW_ON_ERROR);
    }
}
