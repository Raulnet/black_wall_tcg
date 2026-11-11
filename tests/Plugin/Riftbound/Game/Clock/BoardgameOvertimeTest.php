<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Game\Clock;

use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\Clock\ModeClock;
use App\Plugin\Riftbound\Game\Clock\OvertimeVerdict;
use App\Plugin\Riftbound\Game\GameMode;
use App\Plugin\Riftbound\Game\ModeParameters;
use App\Plugin\Riftbound\Game\OvertimeRule;
use PHPUnit\Framework\TestCase;

/**
 * E3/3.3 — l'horloge dans le moteur : le temps déclaré au tour 5 du siège 0, le siège 0 finit son tour, trois tours
 * supplémentaires, puis la fin — victoire à deux points d'écart, sinon nulle ; sous la variante à élimination directe,
 * le plus de points, sinon la mort subite jusqu'au point suivant. Le compte se lit de `ModeParameters`, jamais ici.
 */
final class BoardgameOvertimeTest extends TestCase
{
    public function testTheDeclarantFinishesThenThreeTurnsThenTheGameEnds(): void
    {
        $game = $this->gameAtTurn(5);
        self::assertSame(0, $game->turnPlayerIndex(), 'le tour 5 est celui du siège 0');
        $game->declareTime(ModeClock::timeReachedAt(5, 0));
        $this->points($game, 3, 1);

        $ended = $this->playUntilOver($game);

        self::assertSame(5 + $game->modeParameters()->additionalTurns(), $ended, 'la fin du tour 8 conclut');
        self::assertTrue($game->isGameOver());
        self::assertSame(0, $game->winnerIndex(), 'deux points d’écart');
        self::assertSame('overtime_408_2_b', $game->clock()->endedBy());
        self::assertSame(8, $game->turnNumber(), 'la partie ne passe pas au tour 9');
    }

    public function testALeadOfOneIsADraw(): void
    {
        $game = $this->gameAtTurn(5);
        $game->declareTime(ModeClock::timeReachedAt(5, 0));
        $this->points($game, 4, 5);

        $this->playUntilOver($game);

        self::assertTrue($game->isGameOver());
        self::assertNull($game->winnerIndex(), 'un point d’écart : nulle');
        self::assertSame('overtime_408_2_b', $game->clock()->endedBy());
        self::assertSame($game->clock()->toArray(), Boardgame::fromArray($this->roundTrip($game))->clock()->toArray());
    }

    public function testTheSingleEliminationVariantGivesTheGameToTheMostPoints(): void
    {
        $game = $this->gameAtTurn(5);
        $game->declareTime(ModeClock::timeReachedAt(5, 0, OvertimeRule::SingleElimination408_4));
        $this->points($game, 4, 5);

        $this->playUntilOver($game);

        self::assertSame(1, $game->winnerIndex());
        self::assertSame('overtime_408_4_c_1', $game->clock()->endedBy());
    }

    public function testATieUnderTheVariantIsSuddenDeathUntilTheNextPoint(): void
    {
        $game = $this->gameAtTurn(5);
        $game->declareTime(ModeClock::timeReachedAt(5, 0, OvertimeRule::SingleElimination408_4));
        $this->points($game, 4, 4);
        for ($i = 0; $i < 4; ++$i) {
            $game->endTurnOnTheClock();
            $game->advanceToNextTurn();
        }

        self::assertFalse($game->isGameOver(), 'la partie continue');
        self::assertTrue($game->clock()->isSuddenDeath());
        $game->endTurnOnTheClock();
        self::assertTrue($game->clock()->isSuddenDeath(), 'une fin de tour en mort subite ne change rien');

        $game->player(1)->addPoints(1);
        $game->checkVictoryCondition();

        self::assertTrue($game->isGameOver());
        self::assertSame(1, $game->winnerIndex(), 'le point suivant gagne');
        self::assertSame('sudden_death_408_4_c_3', $game->clock()->endedBy());
        self::assertFalse($game->clock()->isSuddenDeath());
    }

    public function testAClockArmedForALaterTurnDoesNotCountBefore(): void
    {
        $game = $this->gameAtTurn(1);
        $game->declareTime(ModeClock::timeReachedAt(3, 0));

        $game->endTurnOnTheClock();
        $game->advanceToNextTurn();
        $game->endTurnOnTheClock();

        self::assertNull($game->clock()->additionalTurnsRemaining(), 'les tours 1 et 2 ne comptent pas');
        $game->advanceToNextTurn();
        $game->endTurnOnTheClock();
        self::assertSame(3, $game->clock()->additionalTurnsRemaining(), 'la fin du tour 3 ouvre le compte');
    }

    public function testTimeIsDeclaredOnceAndNeverOnAFinishedTurn(): void
    {
        $game = $this->gameAtTurn(5);
        $game->declareTime(ModeClock::timeReachedAt(5, 0));

        $this->expectException(\LogicException::class);
        $game->declareTime(ModeClock::timeReachedAt(6, 1));
    }

    public function testAPastTurnIsRefused(): void
    {
        $game = $this->gameAtTurn(5);

        $this->expectException(\LogicException::class);
        $game->declareTime(ModeClock::timeReachedAt(4, 1));
    }

    public function testAnInertClockNeverEndsAGame(): void
    {
        $game = $this->gameAtTurn(1);
        for ($i = 0; $i < 30; ++$i) {
            $game->endTurnOnTheClock();
            $game->advanceToNextTurn();
        }

        self::assertFalse($game->isGameOver());
        self::assertTrue($game->clock()->isInert());
    }

    public function testTheVerdictReadsOnlyTheModeAndThePoints(): void
    {
        $standard = ModeParameters::of(GameMode::Duel1v1);
        $variant = ModeParameters::of(GameMode::Duel1v1, OvertimeRule::SingleElimination408_4);

        self::assertSame(1, OvertimeVerdict::of($standard, [2, 4])->winner);
        self::assertTrue(OvertimeVerdict::of($standard, [3, 4])->isDraw());
        self::assertTrue(OvertimeVerdict::of($standard, [0, 0])->isDraw());
        self::assertSame(0, OvertimeVerdict::of($variant, [5, 4])->winner);
        self::assertTrue(OvertimeVerdict::of($variant, [4, 4])->suddenDeath);
        self::assertNull(OvertimeVerdict::leaderOf([4, 4]));
    }

    private function gameAtTurn(int $turn): Boardgame
    {
        $game = Boardgame::newDuel('m-overtime', 'Alice', 'Bo', rngSeed: 42, firstPlayerIndex: 0);
        while ($game->turnNumber() < $turn) {
            $game->advanceToNextTurn();
        }

        return $game;
    }

    private function points(Boardgame $game, int $zero, int $one): void
    {
        $game->player(0)->addPoints($zero);
        $game->player(1)->addPoints($one);
    }

    /** Chaque fin de tour comme l'Expiration Step la fait : le compte, puis la passation si la partie continue. */
    private function playUntilOver(Boardgame $game): int
    {
        for ($i = 0; $i < 20; ++$i) {
            $ending = $game->turnNumber();
            $game->endTurnOnTheClock();
            if ($game->isGameOver()) {
                return $ending;
            }
            $game->advanceToNextTurn();
        }

        self::fail('the clock never ended the game');
    }

    /** @return array<string, mixed> */
    private function roundTrip(Boardgame $game): array
    {
        /** @var array<string, mixed> */
        return json_decode(json_encode($game, JSON_THROW_ON_ERROR), true, 512, JSON_THROW_ON_ERROR);
    }
}
