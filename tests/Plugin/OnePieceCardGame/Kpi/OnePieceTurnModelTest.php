<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Kpi;

use App\Plugin\OnePieceCardGame\Kpi\OnePieceSeat;
use App\Plugin\OnePieceCardGame\Kpi\OnePieceTurnModel;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * `OnePieceTurnModel` against the two tables of `game-model.md#tables` and `#epuisement` (one-piece E3/2.2).
 */
final class OnePieceTurnModelTest extends TestCase
{
    /** Turn => [seen first, seen second, DON!! first, DON!! second], copied from game-model.md#tables. */
    private const TABLE = [
        1 => [5, 6, 1, 2], 2 => [6, 7, 3, 4], 3 => [7, 8, 5, 6], 4 => [8, 9, 7, 8], 5 => [9, 10, 9, 10],
        6 => [10, 11, 10, 10], 7 => [11, 12, 10, 10], 8 => [12, 13, 10, 10], 9 => [13, 14, 10, 10],
        10 => [14, 15, 10, 10],
    ];

    public function test_the_two_tables_turn_by_turn(): void
    {
        $model = new OnePieceTurnModel();
        foreach (self::TABLE as $turn => [$seenFirst, $seenSecond, $donFirst, $donSecond]) {
            self::assertSame($seenFirst, $model->cardsSeen(OnePieceSeat::First, $turn), "seen first $turn");
            self::assertSame($seenSecond, $model->cardsSeen(OnePieceSeat::Second, $turn), "seen second $turn");
            self::assertSame($donFirst, $model->donAvailable(OnePieceSeat::First, $turn), "DON first $turn");
            self::assertSame($donSecond, $model->donAvailable(OnePieceSeat::Second, $turn), "DON second $turn");
        }
    }

    public function test_don_stay_capped_at_ten_beyond_the_table(): void
    {
        $model = new OnePieceTurnModel();
        foreach ([11, 20, 40] as $turn) {
            self::assertSame(10, $model->donAvailable(OnePieceSeat::First, $turn));
            self::assertSame(10, $model->donAvailable(OnePieceSeat::Second, $turn));
        }
    }

    /**
     * @return iterable<string, array{OnePieceSeat, int}>
     */
    public static function refusedTurns(): iterable
    {
        yield 'turn 0, first' => [OnePieceSeat::First, 0];
        yield 'turn 0, second' => [OnePieceSeat::Second, 0];
        yield 'turn -1' => [OnePieceSeat::First, -1];
    }

    #[DataProvider('refusedTurns')]
    public function test_a_turn_below_one_is_refused_for_cards_seen(OnePieceSeat $seat, int $turn): void
    {
        $this->expectException(\InvalidArgumentException::class);
        (new OnePieceTurnModel())->cardsSeen($seat, $turn);
    }

    #[DataProvider('refusedTurns')]
    public function test_a_turn_below_one_is_refused_for_don(OnePieceSeat $seat, int $turn): void
    {
        $this->expectException(\InvalidArgumentException::class);
        (new OnePieceTurnModel())->donAvailable($seat, $turn);
    }

    public function test_deck_size_and_exhaustion_for_a_life_of_two_to_six(): void
    {
        $model = new OnePieceTurnModel();
        foreach (range(2, 6) as $life) {
            self::assertSame(45 - $life, $model->deckAfterSetup($life));
            self::assertSame(46 - $life, $model->exhaustionTurn(OnePieceSeat::First, $life));
            self::assertSame(45 - $life, $model->exhaustionTurn(OnePieceSeat::Second, $life));
        }
    }

    public function test_a_negative_life_is_refused(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        (new OnePieceTurnModel())->deckAfterSetup(-1);
    }
}
