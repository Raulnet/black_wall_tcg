<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Simulation;

use App\Plugin\CyberpunkTCG\Simulation\SynthesisComparison;
use App\Plugin\CyberpunkTCG\Simulation\SynthesisRows;
use PHPUnit\Framework\TestCase;

/** Cyberpunk E14/4.1 — two syntheses side by side, on the documented example. */
final class SynthesisComparisonTest extends TestCase
{
    private const string EXAMPLE = __DIR__
        . '/../../../../src/Plugin/CyberpunkTCG/document/engine/synthesis-example.json';

    public function test_every_count_but_the_exact_hands_is_there_twice_under_its_path(): void
    {
        $synthesis = self::example();
        $expected = array_filter(
            SynthesisRows::counts($synthesis),
            static fn (string $path): bool => !str_contains($path, '.hands['),
            \ARRAY_FILTER_USE_KEY,
        );

        ['counts' => $counts, 'notCompared' => $not] = SynthesisComparison::of($synthesis, $synthesis);

        self::assertSame(array_map(static fn (int $count): array => [$count, $count], $expected), $counts);
        self::assertSame(['openingHand.hands'], $not);
    }

    public function test_a_row_only_one_has_counts_zero_in_the_other(): void
    {
        $one = $other = self::example();
        $other['opponents'][0]['signature'] = 'yyy';
        $signature = $one['opponents'][0]['signature'];
        $games = $one['opponents'][0]['first']['games'];

        $counts = SynthesisComparison::of($one, $other)['counts'];

        self::assertSame([$games, 0], $counts["opponents[{$signature}].first.games"]);
        self::assertSame([0, $games], $counts['opponents[yyy].first.games']);
        self::assertSame([$one['games'], $one['games']], $counts['games']);
    }

    public function test_a_part_only_one_counted_is_named_and_never_a_zero(): void
    {
        $one = $other = self::example();
        foreach ($other['opponents'] as &$opponent) {
            $opponent['variants'] = null;
            unset($opponent['values']);
            $opponent['first']['actions'] = $opponent['second']['actions'] = null;
        }
        unset($opponent);

        foreach ([[$one, $other], [$other, $one]] as [$left, $right]) {
            ['counts' => $counts, 'notCompared' => $not] = SynthesisComparison::of($left, $right);

            self::assertEqualsCanonicalizing(['actions', 'variants', 'values', 'openingHand.hands'], $not);
            self::assertSame([], preg_grep('/\.(actions|variants|values)\b/', array_keys($counts)));
            self::assertNotSame([], preg_grep('/\.measures\./', array_keys($counts)));
        }
    }

    public function test_a_part_neither_counted_is_not_missing(): void
    {
        $none = self::example();
        foreach ($none['opponents'] as &$opponent) {
            $opponent['variants'] = null;
            unset($opponent['values']);
            foreach (['first', 'second'] as $position) {
                foreach (['actions', 'measures', 'openingHand'] as $part) {
                    $opponent[$position][$part] = null;
                }
            }
        }
        unset($opponent);

        ['counts' => $counts, 'notCompared' => $not] = SynthesisComparison::of($none, $none);

        self::assertSame([], $not);
        self::assertSame(array_keys(SynthesisRows::counts($none)), array_keys($counts));
    }

    /** @return array<string, mixed> */
    private static function example(): array
    {
        return json_decode((string) file_get_contents(self::EXAMPLE), true, 512, \JSON_THROW_ON_ERROR);
    }
}
