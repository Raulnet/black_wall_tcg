<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Simulation;

use App\Plugin\CyberpunkTCG\Schema\CyberpunkJsonSchemaValidator;
use App\Plugin\CyberpunkTCG\Simulation\CyberpunkCampaignSynthesis;
use App\Plugin\CyberpunkTCG\Simulation\CyberpunkSimulationCampaign;
use App\Plugin\CyberpunkTCG\Simulation\SynthesisRows;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Cyberpunk E14/3.1, E16/3.1 — a synthesis the Rust engine PLAYED holds the plugin's guard, with its values and without.
 * The first three files are written, and held to the byte, by the engine's own test (`native/cyberpunk/src/campaign/tests.rs`):
 * no service is asked here. The last is a synthesis in format 1.0, as a database may still hold one.
 */
final class CyberpunkCampaignPlayedTest extends TestCase
{
    private const string VECTORS = __DIR__ . '/../../../../native/cyberpunk/tests/';

    private const string PLAYED = 'campaign-vector.json';

    private const string VALUED = 'campaign-values-vector.json';

    private const string SEARCHED = 'campaign-search-vector.json';

    private const string BEFORE = 'campaign-format-1-0.json';

    /** @return iterable<string, array{string, string, int}> the file, its format, its games */
    public static function syntheses(): iterable
    {
        yield 'without values' => [self::PLAYED, '1.1', 36];
        yield 'with its values' => [self::VALUED, '1.1', 36];
        yield 'with its searches' => [self::SEARCHED, '1.2', 4];
        yield 'stored before the values' => [self::BEFORE, '1.0', 2];
    }

    #[DataProvider('syntheses')]
    public function test_the_synthesis_the_engine_plays_holds_its_schema_its_order_its_sums_and_its_configuration(
        string $file,
        string $format,
        int $games,
    ): void {
        ['configuration' => $configuration, 'synthesis' => $synthesis] = self::read($file);

        self::assertSame(
            [],
            (new CyberpunkJsonSchemaValidator())->validate($configuration, CyberpunkSimulationCampaign::schema()),
        );
        self::assertSame([], self::violations($synthesis, $configuration));
        self::assertSame([$format, $games], [$synthesis['format'], $synthesis['games']]);
    }

    public function test_one_count_moved_is_seen(): void
    {
        ['configuration' => $configuration, 'synthesis' => $synthesis] = self::read(self::PLAYED);
        ++$synthesis['opponents'][0]['first']['wins'];

        self::assertNotSame([], self::violations($synthesis, $configuration));
    }

    public function test_one_reading_moved_is_seen(): void
    {
        ['configuration' => $configuration, 'synthesis' => $synthesis] = self::read(self::VALUED);
        ++$synthesis['opponents'][0]['values'][0]['deck']['ownTurnEnd'][0]['eddies']['squares'];

        self::assertNotSame([], self::violations($synthesis, $configuration));
    }

    /** @return iterable<string, array{list<int|string>, mixed, string}> where, what is written, the path refused */
    public static function brokenSearch(): iterable
    {
        $seat = ['opponents', 0, 'first', 'search', 'deck'];
        $path = '$.opponents[rry].first.search.deck';
        $schema = '$.opponents[0].first.search.deck';
        yield 'a seat that searched and is not counted' => [$seat, null, $path];
        yield 'an unknown seat' => [
            ['opponents', 0, 'first', 'search', 'both'],
            null,
            '$.opponents[0].first.search.both',
        ];
        yield 'a mean' => [
            [...$seat, 'choices', 0, 'chosen', 'estimates'],
            0.5,
            $schema . '.choices[0].chosen.estimates',
        ];
        yield 'a request that is none' => [
            [...$seat, 'requests', 0, 'request'],
            'react_play',
            $schema . '.requests[0].request',
        ];
        yield 'another budget' => [[...$seat, 'requests', 0, 'playouts'], 1, $path . '.requests[main_phase]'];
        yield 'a decision without its choice' => [[...$seat, 'requests', 0, 'decisions'], 1, $path . '.choices'];
        yield 'a search the choices do not have' => [
            ['opponents', 0, 'first', 'actions', 0, 'kinds'],
            [],
            $path . '.choices[0/go_first/null]',
        ];
        yield 'an effect no choice decided' => [
            [...$seat, 'optionalEffects', 0, 'card'],
            'a-card',
            $path . '.optionalEffects[a-card].applied.chosen',
        ];
        yield 'the format without a search' => [['format'], '1.1', '$.format'];
    }

    /** @param list<int|string> $where */
    #[DataProvider('brokenSearch')]
    public function test_a_broken_count_of_a_search_is_refused_at_its_path(
        array $where,
        mixed $written,
        string $path,
    ): void {
        ['configuration' => $configuration, 'synthesis' => $synthesis] = self::read(self::SEARCHED);
        $at = &$synthesis;
        foreach ($where as $key) {
            $at = &$at[$key];
        }
        $at = $written;
        unset($at);

        self::assertContains($path, array_column(self::violations($synthesis, $configuration), 'path'));
    }

    /** The estimates of one choice, moved one by one: each limit is its own. */
    public function test_an_estimate_stays_within_its_playouts(): void
    {
        ['configuration' => $configuration, 'synthesis' => $synthesis] = self::read(self::SEARCHED);
        foreach (['won' => 1000, 'estimates' => 10_000_000, 'playouts' => 0] as $count => $written) {
            $broken = $synthesis;
            $broken['opponents'][0]['first']['search']['deck']['choices'][0]['chosen'][$count] = $written;
            $paths = array_column(self::violations($broken, $configuration), 'path');
            self::assertContains('$.opponents[rry].first.search.deck.choices[0/go_first/null].chosen', $paths, $count);
        }
    }

    public function test_a_search_is_written_for_the_seats_that_search_and_no_other(): void
    {
        ['configuration' => $configuration, 'synthesis' => $synthesis] = self::read(self::SEARCHED);
        $alone = [...$configuration, 'behaviours' => ['deck' => 'mcts', 'opponent' => 'baseline']];
        $none = [...$configuration, 'behaviours' => ['deck' => 'random', 'opponent' => 'baseline']];
        $first = '$.opponents[rry].first.search';

        self::assertContains($first . '.opponent', array_column(self::violations($synthesis, $alone), 'path'));
        $refused = array_column(self::violations($synthesis, $none), 'path');
        self::assertContains($first, $refused);
        self::assertContains('$.format', $refused);
        foreach (['first', 'second'] as $position) {
            $synthesis['opponents'][0][$position]['search']['opponent'] = null;
        }
        self::assertSame([], self::violations($synthesis, $alone));
    }

    /** Same games: the same counts under the same paths, and the values beside them. */
    public function test_the_values_move_no_other_count(): void
    {
        $without = SynthesisRows::counts(self::read(self::PLAYED)['synthesis']);
        $with = SynthesisRows::counts(self::read(self::VALUED)['synthesis']);
        $others = array_filter(
            $with,
            static fn (string $path): bool => !str_contains($path, '].values['),
            \ARRAY_FILTER_USE_KEY,
        );

        self::assertNotSame([], array_diff_key($with, $others));
        self::assertNotSame([], $others);
        self::assertSame($others, array_intersect_key($without, $others));
    }

    /**
     * ADR 0911: format 1.1 is compatible with 1.0 — every key a synthesis in 1.0 carries is in 1.1 at the same place,
     * with values of the same types.
     */
    public function test_every_key_of_the_format_before_is_at_the_same_place_in_the_current_one(): void
    {
        $before = self::places(self::read(self::BEFORE)['synthesis']);
        $now = self::places(self::read(self::PLAYED)['synthesis']);

        self::assertArrayHasKey('.opponents[].first.actions[].kinds[].cards[].offered', $before);
        foreach ($before as $place => $types) {
            self::assertSame([], array_diff_key($types, $now[$place] ?? []), $place);
        }
    }

    /**
     * @param array<mixed> $node
     *
     * @return array<string, array<string, true>> the types of the values, by their path without the rank of a row
     */
    private static function places(array $node, string $path = ''): array
    {
        $places = [];
        foreach ($node as $key => $value) {
            $at = $path . (\is_int($key) ? '[]' : '.' . $key);
            $places[$at][get_debug_type($value)] = true;
            foreach (\is_array($value) ? self::places($value, $at) : [] as $inner => $types) {
                $places[$inner] = ($places[$inner] ?? []) + $types;
            }
        }

        return $places;
    }

    /**
     * @param array<string, mixed> $synthesis
     * @param array<string, mixed> $configuration
     *
     * @return list<array{path: string, schema: string, message: string, type?: string}>
     */
    private static function violations(array $synthesis, array $configuration): array
    {
        return (new CyberpunkCampaignSynthesis(new CyberpunkJsonSchemaValidator()))
            ->violations($synthesis, $configuration);
    }

    /** @return array{configuration: array<string, mixed>, synthesis: array<string, mixed>} */
    private static function read(string $file): array
    {
        return json_decode((string) file_get_contents(self::VECTORS . $file), true, 512, \JSON_THROW_ON_ERROR);
    }
}
