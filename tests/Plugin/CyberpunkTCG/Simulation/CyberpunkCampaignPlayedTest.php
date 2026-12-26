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
 * The two files are written, and held to the byte, by the engine's own test (`native/cyberpunk/src/campaign/tests.rs`):
 * no service is asked here. The third is a synthesis in format 1.0, as a database may still hold one.
 */
final class CyberpunkCampaignPlayedTest extends TestCase
{
    private const string VECTORS = __DIR__ . '/../../../../native/cyberpunk/tests/';

    private const string PLAYED = 'campaign-vector.json';

    private const string VALUED = 'campaign-values-vector.json';

    private const string BEFORE = 'campaign-format-1-0.json';

    /** @return iterable<string, array{string, string, int}> the file, its format, its games */
    public static function syntheses(): iterable
    {
        yield 'without values' => [self::PLAYED, '1.1', 36];
        yield 'with its values' => [self::VALUED, '1.1', 36];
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
