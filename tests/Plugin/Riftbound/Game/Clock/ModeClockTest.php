<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Game\Clock;

use App\Plugin\Riftbound\Game\Clock\ModeClock;
use App\Plugin\Riftbound\Game\GameMode;
use App\Plugin\Riftbound\Game\ModeParameters;
use App\Plugin\Riftbound\Game\OvertimeRule;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * E3/1.6 — {@see ModeClock}, l'horloge du mode : inerte et dite, ou un temps DÉCLARÉ et le compte des tours
 * supplémentaires lu de {@see ModeParameters} (ADR 0170). Rien ici n'appelle le moteur : la 3.3 le fera.
 */
final class ModeClockTest extends TestCase
{
    public function testAnInertClockSaysSo(): void
    {
        $clock = ModeClock::inert();

        self::assertTrue($clock->isInert());
        self::assertNull($clock->additionalTurnsRemaining());
        self::assertNull($clock->timeReachedTurn());
        self::assertNull($clock->timeReachedSeat());
        self::assertFalse($clock->isOvertime());
        self::assertFalse($clock->isExpired());
        self::assertSame(['inert' => true], $clock->toArray());
    }

    public function testAnInertClockNeverCountsDown(): void
    {
        $clock = ModeClock::inert();
        $mode = ModeParameters::of(GameMode::Duel1v1);

        for ($turn = 0; $turn < 10; ++$turn) {
            $clock = $clock->afterTurnEnded($mode);
        }

        self::assertTrue($clock->isInert());
        self::assertNull($clock->additionalTurnsRemaining());
        self::assertSame(['inert' => true], $clock->toArray());
    }

    public function testADeclaredTimeIsNotOvertimeBeforeTheDeclarantsTurnEnds(): void
    {
        $clock = ModeClock::timeReachedAt(7, 1);

        self::assertFalse($clock->isInert());
        self::assertSame(7, $clock->timeReachedTurn());
        self::assertSame(1, $clock->timeReachedSeat());
        self::assertNull($clock->additionalTurnsRemaining(), 'le compte ne commence qu’à la fin du tour du déclarant');
        self::assertFalse($clock->isOvertime());
        self::assertFalse($clock->isExpired());
    }

    /**
     * Le compte est celui de `ModeParameters::additionalTurns()`, sous chaque règle d'overtime : le premier
     * `afterTurnEnded()` clôt le tour du déclarant, puis chaque tour supplémentaire en retire un, et `isExpired()`
     * tombe exactement au dernier.
     */
    #[DataProvider('rules')]
    public function testTheCountIsTheModesAndExpiresExactlyOnIt(OvertimeRule $rule): void
    {
        $mode = ModeParameters::of(GameMode::Duel1v1, $rule);
        $clock = ModeClock::timeReachedAt(4, 0)->afterTurnEnded($mode);

        self::assertTrue($clock->isOvertime());
        self::assertSame($mode->additionalTurns(), $clock->additionalTurnsRemaining());

        for ($played = 1; $played <= $mode->additionalTurns(); ++$played) {
            self::assertFalse($clock->isExpired(), sprintf('%d tour(s) joué(s)', $played - 1));
            $clock = $clock->afterTurnEnded($mode);
            self::assertSame($mode->additionalTurns() - $played, $clock->additionalTurnsRemaining());
        }

        self::assertTrue($clock->isExpired());
        self::assertTrue($clock->isOvertime());
        self::assertSame($clock, $clock->afterTurnEnded($mode), 'une horloge expirée ne bouge plus');
    }

    /** @return iterable<string, array{OvertimeRule}> */
    public static function rules(): iterable
    {
        foreach (OvertimeRule::cases() as $rule) {
            yield $rule->value => [$rule];
        }
    }

    public function testADeclaredClockRoundTrips(): void
    {
        $mode = ModeParameters::of(GameMode::Duel1v1);
        foreach ([
            ModeClock::inert(),
            ModeClock::timeReachedAt(3, 0),
            ModeClock::timeReachedAt(3, 0)->afterTurnEnded($mode),
            ModeClock::timeReachedAt(9, 1)->afterTurnEnded($mode)->afterTurnEnded($mode),
        ] as $clock) {
            $array = $clock->toArray();
            self::assertEquals($clock, ModeClock::fromArray($array, 2));
            self::assertSame($array, ModeClock::fromArray($array, 2)->toArray());
        }

        self::assertSame(
            [
                'timeReachedTurn' => 3,
                'timeReachedSeat' => 0,
                'additionalTurnsRemaining' => $mode->additionalTurns(),
                'overtimeRule' => 'standard_408_2',
                'endedBy' => null,
            ],
            ModeClock::timeReachedAt(3, 0)->afterTurnEnded($mode)->toArray(),
        );
    }

    /** @param mixed $raw */
    #[DataProvider('unknownShapes')]
    public function testAnUnknownShapeIsRefused(mixed $raw): void
    {
        $this->expectException(\InvalidArgumentException::class);

        ModeClock::fromArray($raw, 2);
    }

    /** @return iterable<string, array{mixed}> */
    public static function unknownShapes(): iterable
    {
        yield 'null' => [null];
        yield 'liste vide' => [[]];
        yield 'inerte à faux' => [['inert' => false]];
        yield 'inerte et une clef de plus' => [['inert' => true, 'timeReachedTurn' => 1]];
        yield 'une clef inconnue' => [['timeReachedTurn' => 1, 'timeReachedSeat' => 0, 'additionalTurnsRemaining' => null, 'wallClock' => 1]];
        yield 'une clef manquante' => [['timeReachedTurn' => 1, 'timeReachedSeat' => 0]];
        yield 'un tour qui n’est pas un entier' => [['timeReachedTurn' => '1', 'timeReachedSeat' => 0, 'additionalTurnsRemaining' => null]];
        yield 'un tour zéro' => [['timeReachedTurn' => 0, 'timeReachedSeat' => 0, 'additionalTurnsRemaining' => null]];
        yield 'un siège hors de la partie' => [['timeReachedTurn' => 2, 'timeReachedSeat' => 2, 'additionalTurnsRemaining' => null]];
        yield 'un siège négatif' => [['timeReachedTurn' => 2, 'timeReachedSeat' => -1, 'additionalTurnsRemaining' => null]];
        yield 'un compte négatif' => [['timeReachedTurn' => 2, 'timeReachedSeat' => 0, 'additionalTurnsRemaining' => -1]];
        $declared = ['timeReachedTurn' => 2, 'timeReachedSeat' => 0, 'additionalTurnsRemaining' => 0];
        yield '1.108 : une règle inconnue' => [[...$declared, 'overtimeRule' => 'wall_clock', 'endedBy' => null]];
        yield '1.108 : une règle sans fait de fin' => [[...$declared, 'overtimeRule' => 'standard_408_2']];
        yield '1.108 : un fait de fin d’une autre règle' => [
            [...$declared, 'overtimeRule' => 'standard_408_2', 'endedBy' => 'sudden_death_408_4_c_3'],
        ];
        yield '1.108 : une fin avant le dernier tour' => [
            [...$declared, 'additionalTurnsRemaining' => 1, 'overtimeRule' => 'standard_408_2', 'endedBy' => 'overtime_408_2_b'],
        ];
    }

    public function testADeclarationOutsideTheGameIsRefused(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        ModeClock::timeReachedAt(0, 0);
    }
}
