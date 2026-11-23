<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Game;

use App\Plugin\OnePieceCardGame\Game\Chance;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\NewGameState;
use PHPUnit\Framework\TestCase;

/**
 * E5-6: chance is a pure function of the seed and of the counter the state carries.
 */
final class ChanceTest extends TestCase
{
    public function test_the_same_seed_and_counter_give_the_same_draw(): void
    {
        $items = range(1, 50);

        [$one, $a] = Chance::shuffle($this->state(5), $items);
        [, $b] = Chance::shuffle($this->state(5), $items);

        self::assertSame($a, $b);
        self::assertNotSame($items, $a);
        self::assertSame(1, $one->draws);
    }

    public function test_the_counter_and_the_seed_each_change_the_draw(): void
    {
        $items = range(1, 50);
        [$after, $first] = Chance::shuffle($this->state(5), $items);
        [, $second] = Chance::shuffle($after, $items);
        [, $otherSeed] = Chance::shuffle($this->state(6), $items);

        self::assertNotSame($first, $second);
        self::assertNotSame($first, $otherSeed);
    }

    public function test_a_state_reread_from_its_json_continues_on_the_same_draws(): void
    {
        [$state] = Chance::shuffle($this->state(9), [1, 2, 3]);
        $reread = GameState::fromArray($state->toArray());

        self::assertSame(Chance::between($state, 0, 1000)[1], Chance::between($reread, 0, 1000)[1]);
        self::assertSame(2, Chance::between($reread, 0, 1)[0]->draws);
    }

    private function state(int $seed): GameState
    {
        $deck = array_fill(0, NewGameState::DECK_SIZE, 'X');

        return NewGameState::from($seed, 'no-artefacts', 'L', $deck, 'L', $deck);
    }
}
