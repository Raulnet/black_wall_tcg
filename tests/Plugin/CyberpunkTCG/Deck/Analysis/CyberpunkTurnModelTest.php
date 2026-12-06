<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Deck\Analysis;

use App\Plugin\CyberpunkTCG\Deck\Analysis\CyberpunkSeat;
use App\Plugin\CyberpunkTCG\Deck\Analysis\CyberpunkTurn;
use App\Plugin\CyberpunkTCG\Deck\Analysis\CyberpunkTurnModel;
use App\Tests\Plugin\CyberpunkTCG\Deck\TrackedCorpus;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The turn model of the deck analysis — cyberpunk E5/2.2. Every table below is written by hand, on ten turns and for
 * both seats, from the rules cited beside it; the kept-Legends ceiling is the one `game-model.md#budget` publishes.
 */
final class CyberpunkTurnModelTest extends TestCase
{
    /**
     * Each row: turn => [cards seen, Legends €$, Eddies €$, ceiling].
     *
     * - cards seen: 6 (7.9.1) + one draw per turn (8.6.4), the first player drawing on his first turn (ADR 0593);
     * - Legends: 3 each paying 1 €$ (5.7.2), readied every Start Phase (8.6.3); the first player's two left-most
     *   Legends do not ready on his starting turn (7.7.4), so 1 on his turn 1;
     * - Eddies: one sale per turn (8.11.1, ADR 0580), each sold card ready at once (11.12.1.1) and paying 1 €$
     *   (5.8.1.3) — T on turn T.
     *
     * @return iterable<string, array{CyberpunkSeat, array<int, array{int, int, int, int}>}>
     */
    public static function keptLegends(): iterable
    {
        yield 'first' => [CyberpunkSeat::First, [
            1 => [7, 1, 1, 2],
            2 => [8, 3, 2, 5],
            3 => [9, 3, 3, 6],
            4 => [10, 3, 4, 7],
            5 => [11, 3, 5, 8],
            6 => [12, 3, 6, 9],
            7 => [13, 3, 7, 10],
            8 => [14, 3, 8, 11],
            9 => [15, 3, 9, 12],
            10 => [16, 3, 10, 13],
        ]];
        yield 'second' => [CyberpunkSeat::Second, [
            1 => [7, 3, 1, 4],
            2 => [8, 3, 2, 5],
            3 => [9, 3, 3, 6],
            4 => [10, 3, 4, 7],
            5 => [11, 3, 5, 8],
            6 => [12, 3, 6, 9],
            7 => [13, 3, 7, 10],
            8 => [14, 3, 8, 11],
            9 => [15, 3, 9, 12],
            10 => [16, 3, 10, 13],
        ]];
    }

    /**
     * @param array<int, array{int, int, int, int}> $expected
     */
    #[DataProvider('keptLegends')]
    public function testTheKeptLegendsTableOfASeat(CyberpunkSeat $seat, array $expected): void
    {
        self::assertSame($expected, $this->rows((new CyberpunkTurnModel())->table($seat)));
    }

    /**
     * A Legend gone to the field on turn D: on turn D its €$ still counts, one Legend fewer pays from D + 1
     * (ADR 0581, ADR 0582). The cards seen and the Eddies do not move.
     *
     * @return iterable<string, array{CyberpunkSeat, int, array<int, array{int, int, int, int}>}>
     */
    public static function oneLegendGone(): iterable
    {
        // The first player, the Legend leaving on his turn 1: his one readied Legend pays on turn 1 (7.7.4), then 2.
        yield 'first, gone on turn 1' => [CyberpunkSeat::First, 1, [
            1 => [7, 1, 1, 2],
            2 => [8, 2, 2, 4],
            3 => [9, 2, 3, 5],
            4 => [10, 2, 4, 6],
            5 => [11, 2, 5, 7],
            6 => [12, 2, 6, 8],
            7 => [13, 2, 7, 9],
            8 => [14, 2, 8, 10],
            9 => [15, 2, 9, 11],
            10 => [16, 2, 10, 12],
        ]];
        yield 'first, gone on turn 3' => [CyberpunkSeat::First, 3, [
            1 => [7, 1, 1, 2],
            2 => [8, 3, 2, 5],
            3 => [9, 3, 3, 6],
            4 => [10, 2, 4, 6],
            5 => [11, 2, 5, 7],
            6 => [12, 2, 6, 8],
            7 => [13, 2, 7, 9],
            8 => [14, 2, 8, 10],
            9 => [15, 2, 9, 11],
            10 => [16, 2, 10, 12],
        ]];
        yield 'second, gone on turn 3' => [CyberpunkSeat::Second, 3, [
            1 => [7, 3, 1, 4],
            2 => [8, 3, 2, 5],
            3 => [9, 3, 3, 6],
            4 => [10, 2, 4, 6],
            5 => [11, 2, 5, 7],
            6 => [12, 2, 6, 8],
            7 => [13, 2, 7, 9],
            8 => [14, 2, 8, 10],
            9 => [15, 2, 9, 11],
            10 => [16, 2, 10, 12],
        ]];
        // Gone on the last turn of the horizon: the loss would start on turn 11, outside it (ADR 0589).
        yield 'second, gone on turn 10' => [CyberpunkSeat::Second, 10, [
            1 => [7, 3, 1, 4],
            2 => [8, 3, 2, 5],
            3 => [9, 3, 3, 6],
            4 => [10, 3, 4, 7],
            5 => [11, 3, 5, 8],
            6 => [12, 3, 6, 9],
            7 => [13, 3, 7, 10],
            8 => [14, 3, 8, 11],
            9 => [15, 3, 9, 12],
            10 => [16, 3, 10, 13],
        ]];
    }

    /**
     * @param array<int, array{int, int, int, int}> $expected
     */
    #[DataProvider('oneLegendGone')]
    public function testTheOneLegendGoneTableOfASeat(CyberpunkSeat $seat, int $goneOn, array $expected): void
    {
        self::assertSame($expected, $this->rows((new CyberpunkTurnModel())->table($seat, $goneOn)));
    }

    public function testOneTurnIsTheRowOfItsTable(): void
    {
        $turn = (new CyberpunkTurnModel())->turn(CyberpunkSeat::First, 4, 2);

        self::assertSame(CyberpunkSeat::First, $turn->seat);
        self::assertSame(
            [4, 10, 2, 4, 6],
            [$turn->turn, $turn->cardsSeen, $turn->legends, $turn->eddies, $turn->ceiling()],
        );
    }

    /**
     * @return iterable<string, array{int, ?int}>
     */
    public static function outsideTheHorizon(): iterable
    {
        yield 'turn 0' => [0, null];
        yield 'turn 11' => [11, null];
        yield 'turn -1' => [-1, null];
        yield 'Legend gone on turn 0' => [3, 0];
        yield 'Legend gone on turn 11' => [3, 11];
    }

    #[DataProvider('outsideTheHorizon')]
    public function testATurnOutsideOneToTenIsRefused(int $turn, ?int $goneOn): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('between 1 and 10 (ADR 0589)');

        (new CyberpunkTurnModel())->turn(CyberpunkSeat::Second, $turn, $goneOn);
    }

    public function testATableOutsideTheHorizonIsRefused(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        (new CyberpunkTurnModel())->table(CyberpunkSeat::First, 11);
    }

    public function testEveryCitedRuleIsInTheRulebook(): void
    {
        $corpus = new TrackedCorpus();

        $rule = static fn (string $number): string => (string) $corpus->rule($number);

        self::assertStringContainsString('Draw 6 cards', $rule(CyberpunkTurnModel::RULE_OPENING_HAND));
        self::assertStringContainsString('Draw 1', (string) $corpus->rule(CyberpunkTurnModel::RULE_DRAW));
        self::assertStringContainsString(
            'whether face-up or face-down',
            (string) $corpus->rule(CyberpunkTurnModel::RULE_LEGEND_PAYS),
        );
        self::assertStringContainsString(
            'does not have a Sell Tag',
            (string) $corpus->rule(CyberpunkTurnModel::RULE_NO_SELL_TAG),
        );
        self::assertStringContainsString('Ready all spent cards', $rule(CyberpunkTurnModel::RULE_READY));
        self::assertStringContainsString(
            "don’t ready on the starting turn",
            (string) $corpus->rule(CyberpunkTurnModel::RULE_FIRST_TURN),
        );
        self::assertStringContainsString('once per turn', (string) $corpus->rule(CyberpunkTurnModel::RULE_SELL_ONCE));
        self::assertStringContainsString('face-down and ready', $rule(CyberpunkTurnModel::RULE_SOLD_READY));
    }

    /**
     * @param list<CyberpunkTurn> $table
     *
     * @return array<int, array{int, int, int, int}>
     */
    private function rows(array $table): array
    {
        $rows = [];
        foreach ($table as $turn) {
            $rows[$turn->turn] = [$turn->cardsSeen, $turn->legends, $turn->eddies, $turn->ceiling()];
        }

        return $rows;
    }
}
