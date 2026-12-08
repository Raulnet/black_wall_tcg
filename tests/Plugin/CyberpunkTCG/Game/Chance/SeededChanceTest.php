<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Game\Chance;

use App\Plugin\CyberpunkTCG\Game\Chance\SeededChance;
use App\Plugin\CyberpunkTCG\Game\Chance\UndeclaredDraw;
use App\Plugin\CyberpunkTCG\Game\State\GameState;
use App\Tests\Plugin\CyberpunkTCG\Game\State\States;
use PHPUnit\Framework\TestCase;

/** The chance of a game with a seed (fiche 2.1): a pure function of the seed and of the rank of the draw. */
final class SeededChanceTest extends TestCase
{
    /** @return list<string> */
    private static function deck(): array
    {
        return array_map(static fn (int $n): string => sprintf('s0-m%02d', $n), range(1, 40));
    }

    public function test_same_seed_and_same_rank_give_the_same_result(): void
    {
        $chance = new SeededChance();
        $state = States::placed(7)->withRandomDraws(5);

        self::assertSame(
            $chance->shuffle($state, self::deck())->value,
            $chance->shuffle(States::placed(7)->withRandomDraws(5), self::deck())->value,
        );
        self::assertSame($chance->between($state, 1, 1000)->value, $chance->between($state, 1, 1000)->value);
    }

    public function test_the_result_is_pinned_byte_for_byte(): void
    {
        $chance = new SeededChance();
        $state = States::placed(7);
        $first = $chance->shuffle($state, range(0, 9));
        $second = $chance->between($first->state, 1, 20);

        self::assertSame([0, 8, 6, 2, 1, 7, 4, 9, 3, 5], $first->value);
        self::assertSame(10, $second->value);
    }

    public function test_a_draw_advances_the_counter_by_one_and_names_its_rank(): void
    {
        $chance = new SeededChance();
        $first = $chance->shuffle(States::placed(7), self::deck());
        $second = $chance->between($first->state, 0, 1);

        self::assertSame([0, 1], [$first->rank, $first->state->randomDraws]);
        self::assertSame([1, 2], [$second->rank, $second->state->randomDraws]);
        self::assertSame(
            States::placed(7)->withRandomDraws(2)->toArray(),
            $second->state->toArray(),
            'a draw changes nothing in the state but its counter',
        );
    }

    public function test_two_successive_draws_do_not_share_a_stream(): void
    {
        $chance = new SeededChance();
        $first = $chance->shuffle(States::placed(7), self::deck());
        $second = $chance->shuffle($first->state, self::deck());
        self::assertNotSame($first->value, $second->value);

        $state = States::placed(7);
        $values = [];
        for ($draw = 0; $draw < 32; ++$draw) {
            $drawn = $chance->between($state, 1, 1_000_000);
            $values[] = $drawn->value;
            $state = $drawn->state;
        }
        self::assertCount(32, array_unique($values));
    }

    public function test_two_seeds_give_two_orders(): void
    {
        $chance = new SeededChance();

        self::assertNotSame(
            $chance->shuffle(States::placed(7), self::deck())->value,
            $chance->shuffle(States::placed(8), self::deck())->value,
        );
    }

    public function test_a_shuffle_is_a_permutation_of_its_input(): void
    {
        $chance = new SeededChance();
        $items = ['a', 'b', 'b', 'c', 'c', 'c'];
        $state = States::placed(3);
        for ($draw = 0; $draw < 20; ++$draw) {
            $drawn = $chance->shuffle($state, $items);
            $sorted = $drawn->value;
            sort($sorted);
            self::assertSame($items, $sorted);
            $state = $drawn->state;
        }
        self::assertSame([], $chance->shuffle($state, [])->value);
    }

    public function test_a_draw_in_a_range_reaches_both_ends_and_never_leaves_it(): void
    {
        $chance = new SeededChance();
        $state = States::placed(11);
        $seen = [];
        for ($draw = 0; $draw < 400; ++$draw) {
            $drawn = $chance->between($state, 1, 20);
            $seen[$drawn->value] = true;
            $state = $drawn->state;
        }
        ksort($seen);

        self::assertSame(range(1, 20), array_keys($seen));
        self::assertSame(1, $chance->between($state, 1, 1)->value);
    }

    public function test_a_state_re_read_or_taken_back_continues_on_the_same_draws(): void
    {
        $chance = new SeededChance();
        $first = $chance->shuffle(States::placed(7), self::deck());
        $second = $chance->shuffle($first->state, self::deck());

        $reRead = GameState::fromArray(json_decode((string) json_encode($first->state->toArray()), true));
        self::assertSame($second->value, $chance->shuffle($reRead, self::deck())->value);

        $later = $chance->between($second->state, 0, 1)->state;
        self::assertSame($second->value, $chance->shuffle($later->withRandomDraws(1), self::deck())->value);
    }

    public function test_a_game_without_a_seed_draws_nothing_from_a_seed(): void
    {
        try {
            (new SeededChance())->between(States::placed(null)->withRandomDraws(3), 0, 1);
            self::fail('A game without a seed has drawn from a seed.');
        } catch (UndeclaredDraw $undeclared) {
            self::assertSame(3, $undeclared->rank);
            self::assertStringContainsString('Draw 3', $undeclared->getMessage());
        }
    }

    public function test_an_empty_range_is_refused(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        (new SeededChance())->between(States::placed(7), 2, 1);
    }
}
