<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Game\Decision\Scoring;

use App\Plugin\Riftbound\Game\Decision\Scoring\BattlefieldReadings;
use App\Plugin\Riftbound\Game\Decision\Scoring\StateReading;
use App\Tests\Plugin\Riftbound\Ast\Index\Classification\RulebookNumbers;
use PHPUnit\Framework\TestCase;

/**
 * Task E3/1.2 — `StateReading` scindé (⚖️ E3-3) et `BattlefieldReadings`, le grain du lieu et son agrégat. Aucun test
 * ne compare deux lieux entre eux : chaque assertion porte sur un lieu, ou sur la somme.
 */
final class BattlefieldReadingsTest extends TestCase
{
    public function testStateReadingHasEightCasesOneKeyPerNatureAndNoOnBoard(): void
    {
        self::assertSame(
            [
                'points', 'hand', 'might', 'base_units', 'battlefield_units', 'battlefield_might',
                'battlefield_hidden', 'battlefield_deployed_gear',
            ],
            array_keys(StateReading::uniform()),
        );
        self::assertNotContains('on_board', array_keys(StateReading::uniform()));
        self::assertSame(array_fill(0, 8, 1.0), array_values(StateReading::uniform()));
    }

    /**
     * Chaque règle citée est une ligne du règlement (le `grep` par numéro) ; celles dont la règle mère est une entrée
     * de `RULES_INDEX.md` le sont aussi — 106, 109 et 194 n'y ont pas d'entrée (l'index nomme 105, 107 et 193).
     */
    public function testEveryReadingCitesARuleOfTheRulebook(): void
    {
        $indexed = RulebookNumbers::indexed();
        $expected = [
            'points' => '194', 'hand' => '108.7', 'might' => '143.2', 'base_units' => '106',
            'battlefield_units' => '109', 'battlefield_might' => '143.2', 'battlefield_hidden' => '811.1.b',
            'battlefield_deployed_gear' => '830.1.b',
        ];
        foreach (StateReading::cases() as $reading) {
            self::assertSame($expected[$reading->value], $reading->rule(), $reading->value);
            self::assertTrue(RulebookNumbers::existsInRulebook($reading->rule()), $reading->rule());
        }
        foreach (['108', '143', '811', '830'] as $parent) {
            self::assertContains($parent, $indexed);
        }
    }

    public function testFlatIsTheSumOfTheDifferencesAtEachBattlefield(): void
    {
        $readings = new BattlefieldReadings(1, [
            0 => self::place(units: 2, might: 5, hidden: 0, gear: 1),
            1 => self::place(units: -1, might: -3, hidden: -1, gear: 0),
        ]);

        $sum = [];
        foreach ([0, 1] as $battlefield) {
            foreach ($readings->at($battlefield) as $key => $value) {
                $sum[$key] = ($sum[$key] ?? 0) + $value;
            }
        }

        $flat = $readings->flat();
        self::assertSame(1.0, $flat['base_units']);
        unset($flat['base_units']);
        self::assertSame(array_map(floatval(...), $sum), $flat);
        self::assertSame(
            ['base_units', 'battlefield_units', 'battlefield_might', 'battlefield_hidden', 'battlefield_deployed_gear'],
            array_keys($readings->flat()),
        );
    }

    /** Je tiens un champ avec 3 de Might, lui l'autre avec 5 : −2 de Might, 0 unité d'écart. */
    public function testIHoldOneWithThreeHeHoldsTheOtherWithFive(): void
    {
        $readings = new BattlefieldReadings(0, [
            0 => self::place(units: 1, might: 3, hidden: 0, gear: 0),
            1 => self::place(units: -1, might: -5, hidden: 0, gear: 0),
        ]);

        self::assertSame(-2.0, $readings->flat()['battlefield_might']);
        self::assertSame(0.0, $readings->flat()['battlefield_units']);
        self::assertSame(3, $readings->at(0)['battlefield_might']);
    }

    public function testAHiddenCardOnHisSideAloneReadsMinusOne(): void
    {
        $readings = new BattlefieldReadings(0, [
            0 => self::place(units: 0, might: 0, hidden: 0, gear: 0),
            1 => self::place(units: 0, might: 0, hidden: -1, gear: 0),
        ]);

        self::assertSame(-1.0, $readings->flat()['battlefield_hidden']);
        self::assertSame(-1, $readings->at(1)['battlefield_hidden']);
    }

    public function testAPlaceMissingOneNatureIsRefused(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new BattlefieldReadings(0, [0 => ['battlefield_units' => 1, 'battlefield_might' => 2, 'battlefield_hidden' => 0]]);
    }

    public function testAnUnknownPlaceIsRefused(): void
    {
        $this->expectException(\OutOfRangeException::class);

        (new BattlefieldReadings(0, []))->at(0);
    }

    /** @return array<string, int> */
    private static function place(int $units, int $might, int $hidden, int $gear): array
    {
        return [
            'battlefield_units' => $units,
            'battlefield_might' => $might,
            'battlefield_hidden' => $hidden,
            'battlefield_deployed_gear' => $gear,
        ];
    }
}
