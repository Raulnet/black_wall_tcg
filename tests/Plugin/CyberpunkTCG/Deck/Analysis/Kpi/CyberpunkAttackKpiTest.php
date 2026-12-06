<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Deck\Analysis\Kpi;

use App\Core\Math\Hypergeometric;
use App\Plugin\CyberpunkTCG\Deck\Analysis\CyberpunkDeckPopulation;
use App\Plugin\CyberpunkTCG\Deck\Analysis\Kpi\CyberpunkAttackKpi;
use App\Plugin\CyberpunkTCG\Deck\Analysis\Kpi\CyberpunkKpiTable;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * `attackers`, `steal_power` and `reactions` on a main deck written by hand — cyberpunk E5/2.7. Twenty cards: 4 Units
 * of cost 3 and power 10, 2 Units of cost 2 with `{Adrenaline}`, 3 Programs with `{Quick}`, a filler; a Legend with
 * `{Go Solo}` of cost 5.
 */
final class CyberpunkAttackKpiTest extends TestCase
{
    /** @return iterable<string, array{int, int}> */
    public static function powers(): iterable
    {
        yield 'power 0 steals nothing (9.20.1.1)' => [0, 0];
        yield 'power 1 steals one' => [1, 1];
        yield 'power 9 steals one' => [9, 1];
        yield 'power 10 steals two (9.20.1.2)' => [10, 2];
        yield 'power 15 steals two' => [15, 2];
        yield 'power 20 steals three' => [20, 3];
    }

    #[DataProvider('powers')]
    public function testTheGigsAUnitSteals(int $power, int $steals): void
    {
        self::assertSame($steals, CyberpunkAttackKpi::steals($power));
    }

    public function testOnTurnOneOnlyAnAdrenalineUnitAttacks(): void
    {
        $bySeat = (new CyberpunkAttackKpi())->attackers(self::deck())['by_seat'];
        $none = (new Hypergeometric())->none(20, 2, 7);

        self::assertSame(CyberpunkKpiTable::round(1.0 - $none), $bySeat['first']['by_turn'][1]);
        self::assertSame(CyberpunkKpiTable::round(1.0 - $none), $bySeat['second']['by_turn'][1]);
    }

    public function testOnTurnTwoAUnitSeenOnTurnOneUnderItsCeilingAttacks(): void
    {
        $hypergeometric = new Hypergeometric();
        $bySeat = (new CyberpunkAttackKpi())->attackers(self::deck())['by_seat'];

        // First seat: ceiling 2 on turn 1, so the cost-3 Units are not affordable yet; the Adrenaline ones are.
        $first = 1.0 - $hypergeometric->none(20, 2, 7) * $hypergeometric->none(13, 2, 1);
        // Second seat: ceiling 4 on turn 1, every Unit is affordable.
        $second = 1.0 - $hypergeometric->none(20, 6, 7) * $hypergeometric->none(13, 2, 1);

        self::assertSame(CyberpunkKpiTable::round($first), $bySeat['first']['by_turn'][2]);
        self::assertSame(CyberpunkKpiTable::round($second), $bySeat['second']['by_turn'][2]);
    }

    public function testTheAttackersPayloadNamesItsReadingAndTheGoSoloLegend(): void
    {
        $payload = (new CyberpunkAttackKpi())->attackers(self::deck());

        self::assertSame('static_on_cards_seen', $payload['reading']);
        self::assertSame(6, $payload['units']);
        self::assertSame('quick-unit', $payload['adrenaline_units'][0]['card_id']);
        self::assertSame(
            [['card_id' => 'solo', 'name' => 'solo', 'cost' => 5, 'first_turn' => ['first' => 2, 'second' => 2]]],
            $payload['go_solo_legends'],
        );
    }

    public function testStealPowerAndReactions(): void
    {
        $kpi = new CyberpunkAttackKpi();
        $steal = $kpi->stealPower(self::deck());
        $reactions = $kpi->reactions(self::deck());

        self::assertSame([['steals' => 1, 'copies' => 2], ['steals' => 2, 'copies' => 4]], $steal['by_steals']);
        self::assertSame(4, $steal['two_or_more']['copies']);
        self::assertSame(3, $reactions['quick']['copies']);
        self::assertSame(0, $reactions['blocker']['copies']);
        self::assertTrue($steal['printed_power_only']);
    }

    private static function deck(): CyberpunkDeckPopulation
    {
        $quick = ['status' => 'complete', 'lines' => [[
            'genre' => 'program_effect', 'status' => 'parsed',
            'ability' => ['quick' => true, 'effects' => [AstCardOf::instruction('draw')]],
        ]]];

        return AstCardOf::population([
            AstCardOf::card('big-unit', 4, AstCardOf::effects([]), 'Unit', 3, 10),
            AstCardOf::card('quick-unit', 2, AstCardOf::keyword('adrenaline'), 'Unit', 2, 4),
            AstCardOf::card('quick-program', 3, $quick),
            AstCardOf::filler(11),
        ], [AstCardOf::card('solo', 1, AstCardOf::keyword('go_solo'), 'Legend', 5)]);
    }
}
