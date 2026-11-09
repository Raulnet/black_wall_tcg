<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Game\Decision\Belief;

use App\Plugin\Riftbound\Game\Decision\Belief\SeatPublicFacts;
use PHPUnit\Framework\TestCase;

/**
 * **La Might courante et l'état des runes d'un siège** (task E3/1.1, `SeatPublicFacts.php#might-et-runes`) : « non
 * servi » (`null`) et « zéro » sont deux réponses, sur chaque champ et chaque aide, et aucune aide ne rend une somme
 * partielle.
 */
final class SeatPublicFactsMightAndRunesTest extends TestCase
{
    public function testNothingServedReadsNullAndNotZero(): void
    {
        $seat = $this->seat(['u1' => null, 'u2' => null], ['r1' => null], ['u1' => 0, 'u2' => 0], ['ogn-rune']);

        self::assertNull($seat->unitMight['u1']);
        self::assertNull($seat->runeStates['r1']);
        self::assertNull($seat->mightAt(0));
        self::assertNull($seat->readyRunes());
    }

    public function testZeroIsAFactAndNotAnAbsence(): void
    {
        $seat = $this->seat(['u1' => 0], ['r1' => 'exhausted'], ['u1' => 1], ['ogn-rune']);

        self::assertSame(0, $seat->unitMight['u1']);
        self::assertSame(0, $seat->mightAt(1));
        self::assertSame(0, $seat->readyRunes());
        // un lieu où ce siège n'a aucune unité : 0, un fait — rien n'y est inconnu
        self::assertSame(0, $seat->mightAt(0));
    }

    public function testTheHelpersSumWhatIsServed(): void
    {
        $seat = $this->seat(
            ['u1' => 3, 'u2' => 2, 'u3' => 5, 'base1' => 4],
            ['r1' => 'ready', 'r2' => 'exhausted', 'r3' => 'ready'],
            ['u1' => 0, 'u2' => 0, 'u3' => 1],
            ['ogn-a', 'ogn-a', 'ogn-b'],
        );

        self::assertSame(5, $seat->mightAt(0));
        self::assertSame(5, $seat->mightAt(1));
        self::assertSame(2, $seat->readyRunes());
        self::assertSame([0, 1], $seat->battlefieldIndexes());
    }

    /** Une seule Might inconnue rend la somme du lieu inconnue : jamais 3 à la place de « 3 + ? ». */
    public function testAPartialSumIsRefused(): void
    {
        $seat = $this->seat(
            ['u1' => 3, 'u2' => null, 'u3' => 5],
            ['r1' => 'ready', 'r2' => null],
            ['u1' => 0, 'u2' => 0, 'u3' => 1],
            ['ogn-a', 'ogn-a'],
        );

        self::assertNull($seat->mightAt(0));
        self::assertSame(5, $seat->mightAt(1));
        self::assertNull($seat->readyRunes());
    }

    /** Une rune de `runes` sans état servi : le compte des prêtes est inconnu, pas plus petit. */
    public function testARuneWithoutAStateMakesTheCountUnknown(): void
    {
        $seat = $this->seat([], ['r1' => 'ready'], [], ['ogn-a', 'ogn-b']);

        self::assertNull($seat->readyRunes());
    }

    /** 415.2 / 416.2 — une rune est prête ou épuisée, rien d'autre. */
    public function testAStateOffTheRulesIsRefused(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $this->seat([], ['r1' => 'tapped'], [], ['ogn-a']);
    }

    public function testAPlacedUnitWithoutAMightEntryIsRefused(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $this->seat([], [], ['u1' => 0], []);
    }

    /**
     * @param array<string, int|null>    $might
     * @param array<string, string|null> $states
     * @param array<string, int>         $placed
     * @param list<string>               $runes
     */
    private function seat(array $might, array $states, array $placed, array $runes): SeatPublicFacts
    {
        /** @var array<string, 'ready'|'exhausted'|null> $states */
        return new SeatPublicFacts(4, 30, 10, [], [], [], $runes, [], [], [], [], [], 0, 0, $might, $states, $placed);
    }
}
