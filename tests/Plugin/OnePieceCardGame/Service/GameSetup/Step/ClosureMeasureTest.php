<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Service\GameSetup\Step;

use PHPUnit\Framework\TestCase;

/**
 * One-piece E5/5.2 — the guard of the closing measure (`ClosureMeasure::guard()`) on records built here: green when
 * the tracked list is the measure's, red on each of the three ways the measure can break it.
 */
final class ClosureMeasureTest extends TestCase
{
    private const array TRACKED = ['fact:give_don', 'imposed:turn_start'];

    public function test_the_guard_is_green_when_the_list_is_the_measure_s(): void
    {
        $measure = self::measure(['fact:give_don' => [12, 0], 'imposed:turn_start' => [5, 0],
            'imposed:request' => [9, 9]]);

        self::assertSame(['fact:give_don', 'imposed:turn_start'], ClosureMeasure::served($measure));
        self::assertSame([], ClosureMeasure::guard($measure, self::TRACKED));
    }

    public function test_a_genre_served_in_full_and_partial_again_is_red(): void
    {
        $measure = self::measure(['fact:give_don' => [12, 1], 'imposed:turn_start' => [5, 0]]);

        self::assertSame(
            ['fact:give_don: served without `partial`, 1 of its 12 ranks `partial` again'],
            ClosureMeasure::guard($measure, self::TRACKED),
        );
    }

    public function test_a_genre_listed_and_no_longer_played_is_red(): void
    {
        $failures = ClosureMeasure::guard(self::measure(['fact:give_don' => [12, 0]]), self::TRACKED);

        self::assertSame(
            ['imposed:turn_start: listed, no rank of this genre any more — rewrite the list (WRITE=1)'],
            $failures,
        );
    }

    public function test_a_genre_served_in_full_and_not_listed_is_red(): void
    {
        $measure = self::measure(['fact:give_don' => [12, 0], 'imposed:turn_start' => [5, 0],
            'fact:block' => [3, 0]]);

        self::assertSame(
            ['fact:block: served without `partial` now, not listed — rewrite the list (WRITE=1)'],
            ClosureMeasure::guard($measure, self::TRACKED),
        );
    }

    public function test_the_records_of_two_games_add_up_and_each_partial_rank_is_named(): void
    {
        $record = static fn (string $at): array => [
            'genres' => ['fact:give_don' => [2, 0], 'imposed:request' => [3, 1]], 'plain' => 2,
            'partials' => [[$at, 'imposed:request', 'request', 'imposed:request · alone', '-']],
            'untemplated' => ['counter' => 1], 'lines' => 4,
        ];
        $measure = ClosureMeasure::of(['one' => $record('one, rank 3'), 'two' => $record('two, rank 5')]);

        self::assertSame([10, 2, 4, 8], [$measure['ranks'], $measure['partial'], $measure['plainPartial'],
            $measure['lines']]);
        self::assertSame(['fiche' => '4.6', 'partial' => 2, 'causes' => ['imposed:request · alone' => ['partial' => 2,
            'cards' => ['-' => 2]]]], $measure['families']['request']);
        self::assertSame(['two, rank 5', '4.6'], [$measure['named'][1]['at'], $measure['named'][1]['fiche']]);
        self::assertStringContainsString('| `imposed:request` | 6 | 2 |', ClosureMeasure::markdown($measure));
    }

    /**
     * @param array<string, array{int, int}> $genres
     *
     * @return array<string, mixed>
     */
    private static function measure(array $genres): array
    {
        return ['genres' => array_map(
            static fn (array $one): array => ['ranks' => $one[0], 'partial' => $one[1]],
            $genres,
        )];
    }
}
