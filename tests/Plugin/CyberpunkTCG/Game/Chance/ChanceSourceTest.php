<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Game\Chance;

use App\Plugin\CyberpunkTCG\Game\Chance\Chance;
use App\Plugin\CyberpunkTCG\Game\Chance\ChanceSource;
use App\Plugin\CyberpunkTCG\Game\Chance\DeclaredChance;
use App\Plugin\CyberpunkTCG\Game\Chance\DrawList;
use App\Plugin\CyberpunkTCG\Game\Chance\PositionOrder;
use App\Plugin\CyberpunkTCG\Game\Chance\SeededChance;
use App\Plugin\CyberpunkTCG\Game\State\GameState;
use App\Tests\Plugin\CyberpunkTCG\Game\State\States;
use PHPUnit\Framework\TestCase;

/** The source is chosen once, by the seed; the engine reads the port and does not know which (fiche 2.1). */
final class ChanceSourceTest extends TestCase
{
    public function test_a_seed_draws_from_itself_and_a_seedless_game_from_its_declaration(): void
    {
        self::assertInstanceOf(SeededChance::class, ChanceSource::for(7));
        self::assertInstanceOf(DeclaredChance::class, ChanceSource::for(null, new DrawList([])));
    }

    public function test_a_seed_with_a_declaration_or_neither_is_refused(): void
    {
        foreach ([[7, new DrawList([])], [null, null]] as [$seed, $declared]) {
            try {
                ChanceSource::for($seed, $declared);
                self::fail('A game was given two sources of chance, or none.');
            } catch (\InvalidArgumentException $refused) {
                self::assertStringContainsString('ADR 0665', $refused->getMessage());
            }
        }
    }

    /**
     * The seeded game draws; the declared game declares what it drew. The same caller, which only knows the port,
     * then reaches the same values and the same counter — the state differs by its seed alone.
     */
    public function test_a_declared_game_replays_what_a_seeded_game_drew(): void
    {
        $seeded = self::setUpDraws(ChanceSource::for(7), States::placed(7));
        $declaration = new DrawList([
            new PositionOrder(self::positionsOf($seeded['values'][0])),
            $seeded['values'][1],
        ]);
        $declared = self::setUpDraws(ChanceSource::for(null, $declaration), States::placed(null));

        self::assertSame($seeded['values'], $declared['values']);
        self::assertSame(2, $declared['state']->randomDraws);
        $expected = $seeded['state']->toArray();
        $expected['seed'] = null;
        self::assertSame($expected, $declared['state']->toArray());
    }

    /** @return array{values: array{0: list<string>, 1: int}, state: GameState} a shuffle (7.6), then 7.5.1 */
    private static function setUpDraws(Chance $chance, GameState $state): array
    {
        $deck = $chance->shuffle($state, ['d1', 'd2', 'd3', 'd4']);
        $player = $chance->between($deck->state, 0, 1);

        return ['values' => [$deck->value, $player->value], 'state' => $player->state];
    }

    /**
     * @param list<string> $order
     *
     * @return list<int>
     */
    private static function positionsOf(array $order): array
    {
        return array_map(static fn (string $card): int => (int) substr($card, 1) - 1, $order);
    }
}
