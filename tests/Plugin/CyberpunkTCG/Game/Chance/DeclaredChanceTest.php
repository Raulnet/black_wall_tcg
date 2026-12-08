<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Game\Chance;

use App\Plugin\CyberpunkTCG\Game\Chance\DeclaredChance;
use App\Plugin\CyberpunkTCG\Game\Chance\DeclaredOrder;
use App\Plugin\CyberpunkTCG\Game\Chance\DrawList;
use App\Plugin\CyberpunkTCG\Game\Chance\PositionOrder;
use App\Plugin\CyberpunkTCG\Game\Chance\RefusedDraw;
use App\Plugin\CyberpunkTCG\Game\Chance\UndeclaredDraw;
use App\Plugin\CyberpunkTCG\Game\State\GameState;
use App\Tests\Plugin\CyberpunkTCG\Game\State\States;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/** The chance of a game without a seed (fiche 2.1, ADR 0665): what the declaration says, rank by rank. */
final class DeclaredChanceTest extends TestCase
{
    private static function seedless(int $rank = 0): GameState
    {
        return States::placed(null)->withRandomDraws($rank);
    }

    public function test_it_gives_the_declared_order_and_the_declared_integer(): void
    {
        $chance = new DeclaredChance(new DrawList([new PositionOrder([2, 0, 1]), 1, 17]));

        $shuffled = $chance->shuffle(self::seedless(), ['a', 'b', 'c']);
        self::assertSame(['c', 'a', 'b'], $shuffled->value);
        self::assertSame([0, 1], [$shuffled->rank, $shuffled->state->randomDraws]);

        $player = $chance->between($shuffled->state, 0, 1);
        self::assertSame([1, 2], [$player->value, $player->state->randomDraws]);
        self::assertSame(17, $chance->between($player->state, 1, 20)->value);
    }

    public function test_it_returns_the_state_as_the_seeded_source_would(): void
    {
        $drawn = (new DeclaredChance(new DrawList([0])))->between(self::seedless(), 0, 1);

        self::assertSame(self::seedless(1)->toArray(), $drawn->state->toArray());
    }

    public function test_a_rank_taken_back_meets_its_draw_again(): void
    {
        $chance = new DeclaredChance(new DrawList([new PositionOrder([1, 0]), new PositionOrder([0, 1])]));
        $later = $chance->shuffle($chance->shuffle(self::seedless(), ['x', 'y'])->state, ['x', 'y'])->state;

        self::assertSame(['y', 'x'], $chance->shuffle($later->withRandomDraws(0), ['x', 'y'])->value);
    }

    public function test_an_undeclared_rank_throws_with_its_rank(): void
    {
        try {
            (new DeclaredChance(new DrawList([0, 1])))->between(self::seedless(2), 0, 1);
            self::fail('An undeclared draw was drawn.');
        } catch (UndeclaredDraw $undeclared) {
            self::assertSame(2, $undeclared->rank);
            self::assertStringContainsString('Draw 2', $undeclared->getMessage());
        }
    }

    /** @return iterable<string, array{list<int>}> */
    public static function notPermutations(): iterable
    {
        yield 'an index twice' => [[0, 0, 1]];
        yield 'an index past the list' => [[0, 1, 3]];
        yield 'a negative index' => [[-1, 0, 1]];
        yield 'too short — a top alone is the declaration of 2.4, not a permutation' => [[2]];
        yield 'too long' => [[0, 1, 2, 2]];
    }

    /** @param list<int> $positions */
    #[DataProvider('notPermutations')]
    public function test_an_order_that_is_not_a_permutation_is_refused_with_its_rank(array $positions): void
    {
        $chance = new DeclaredChance(new DrawList([0, new PositionOrder($positions)]));

        try {
            $chance->shuffle(self::seedless(1), ['a', 'b', 'c']);
            self::fail('An order that is not a permutation was kept.');
        } catch (RefusedDraw $refused) {
            self::assertSame(1, $refused->rank);
            self::assertStringContainsString('not a permutation of the 3 items', $refused->getMessage());
        }
    }

    public function test_the_order_a_declaration_resolves_is_checked_too(): void
    {
        $byLetter = new class () implements DeclaredOrder {
            public function positions(array $items, int $rank): array
            {
                return [(int) array_search('c', $items, true)];
            }
        };

        $this->expectException(RefusedDraw::class);
        (new DeclaredChance(new DrawList([$byLetter])))->shuffle(self::seedless(), ['a', 'b', 'c']);
    }

    public function test_an_integer_out_of_range_or_of_the_other_kind_is_refused(): void
    {
        $chance = new DeclaredChance(new DrawList([2, new PositionOrder([0]), 1]));

        foreach ([[0, 'gives 2'], [1, 'gives an order']] as [$rank, $why]) {
            try {
                $chance->between(self::seedless($rank), 0, 1);
                self::fail(sprintf('Draw %d was kept.', $rank));
            } catch (RefusedDraw $refused) {
                self::assertSame($rank, $refused->rank);
                self::assertStringContainsString($why, $refused->getMessage());
            }
        }

        $this->expectExceptionMessage('Draw 2: the declaration gives the integer 1; the game shuffles a list.');
        $chance->shuffle(self::seedless(2), ['a']);
    }

    public function test_a_game_with_a_seed_does_not_read_a_declaration(): void
    {
        $this->expectException(RefusedDraw::class);
        $this->expectExceptionMessage('the game has the seed 7');
        (new DeclaredChance(new DrawList([0])))->between(States::placed(7), 0, 1);
    }
}
