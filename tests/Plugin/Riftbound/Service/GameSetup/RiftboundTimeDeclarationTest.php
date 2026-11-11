<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Core\Session\Entity\GameSession;
use App\Core\Session\Entity\SeatController;
use App\Core\Session\Entity\SessionStatus;
use App\Core\Session\Exception\SessionActionRefusedException;
use App\Core\Session\SeatRequest;
use App\Core\Session\Service\GameSessionPlayService;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\RefusalCode;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundStartGameSession;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundTimeDeclaration;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * E3/3.3 — l'action de session `declare_time_reached`, de bout en bout sur une partie CPU contre CPU en base : le temps
 * déclaré au tour 5 du siège 0, le siège 0 finit, trois tours supplémentaires, la fin 408.2.b — la session est
 * `finished`, son vainqueur est celui de deux points d'écart, sinon nul (la nulle). Refusée deux fois, et hors d'une
 * partie en cours. Et aucune heure système sur le chemin (test par source).
 *
 * La partie SANS déclaration est le garde de `PlayedGameClockStaysInertTest` : jouée jusqu'à sa fin, horloge inerte à
 * chaque snapshot.
 */
final class RiftboundTimeDeclarationTest extends KernelTestCase
{
    use PlayedSessionFixture;

    private const STEPS = 5000;

    public function testTimeDeclaredOnTurnFiveOfSeatZeroEndsTheGameAfterThreeMoreTurns(): void
    {
        $play = $this->play();
        $session = $this->sessionAtTurn(5);
        $board = $this->board($session);
        self::assertSame(0, $board->turnPlayerIndex(), 'le tour 5 est celui du siège 0');

        $snapshot = $play->apply($session, RiftboundTimeDeclaration::ACTION, 1);
        $declared = Boardgame::fromArray($snapshot->getState())->clock();
        self::assertSame(5, $declared->timeReachedTurn());
        self::assertSame(0, $declared->timeReachedSeat(), 'le Turn Player, quel que soit le siège qui déclare');
        self::assertNull($declared->additionalTurnsRemaining());

        for ($i = 0; $i < self::STEPS && $play->advance($session) !== null; ++$i) {
        }

        $final = $this->board($session);
        self::assertSame(SessionStatus::Finished, $session->getStatus());
        self::assertTrue($final->isGameOver());
        self::assertSame(8, $final->turnNumber(), 'le siège 0 finit le tour 5, puis les tours 6, 7 et 8');
        self::assertSame('overtime_408_2_b', $final->clock()->endedBy());
        self::assertSame(0, $final->clock()->additionalTurnsRemaining());
        [$zero, $one] = [$final->player(0)->points(), $final->player(1)->points()];
        $expected = abs($zero - $one) >= 2 ? ($zero > $one ? 0 : 1) : null;
        self::assertSame($expected, $final->winnerIndex(), sprintf('points %d-%d', $zero, $one));
        self::assertSame($expected, $session->getWinnerIndex());
    }

    public function testTimeIsDeclaredOnlyOnce(): void
    {
        $play = $this->play();
        $session = $this->sessionAtTurn(2);
        $play->apply($session, RiftboundTimeDeclaration::ACTION, 0);

        try {
            $play->apply($session, RiftboundTimeDeclaration::ACTION, 1);
            self::fail('a second declaration is refused');
        } catch (SessionActionRefusedException $e) {
            self::assertSame(RefusalCode::ActionNotOffered->value, $e->refusalCode);
            self::assertStringContainsString('already declared', $e->getMessage());
        }
    }

    public function testTimeIsNotDeclaredOutsideAGameInProgress(): void
    {
        $session = $this->freshSession();
        self::assertSame(SessionStatus::Setup, $session->getStatus(), 'la 117 est due');

        $this->expectException(SessionActionRefusedException::class);
        $this->expectExceptionMessage('game in progress');
        $this->play()->apply($session, RiftboundTimeDeclaration::ACTION, 0);
    }

    public function testAnUnknownOvertimeRuleIsNotADeclaration(): void
    {
        self::assertNull(RiftboundTimeDeclaration::ruleOf('declare_time_reached:wall_clock'));
        self::assertNull(RiftboundTimeDeclaration::ruleOf('pass'));
        self::assertNotNull(RiftboundTimeDeclaration::ruleOf(RiftboundTimeDeclaration::ACTION));
    }

    /**
     * ⚖️ E3-4 : déclarée, jamais mesurée. Aucune lecture de l'heure sur le chemin de la déclaration — `Service/GameSetup/`,
     * `Game/Clock/`, le contrôleur de `/action`. Rien n'y lisait l'heure avant la 3.3 : la liste des exceptions est vide.
     */
    public function testNoSystemTimeIsReadOnTheDeclarationPath(): void
    {
        $root = \dirname(__DIR__, 5);
        $files = [
            ...(glob($root . '/src/Plugin/Riftbound/Service/GameSetup/*.php') ?: []),
            ...(glob($root . '/src/Plugin/Riftbound/Game/Clock/*.php') ?: []),
            $root . '/src/Api/GameSessionActionController.php',
        ];
        self::assertGreaterThan(50, count($files));

        $pattern = '/\b(?:time|microtime|hrtime|date|gmdate|strtotime|mktime|gettimeofday)\s*\(|DateTime|ClockInterface'
            . '|Component\\\\Clock|\bnew\s+\\\\?Clock\b|\bClock::|\bnow\s*\(/';
        foreach ($files as $file) {
            self::assertSame(0, preg_match($pattern, (string) file_get_contents($file), $match), sprintf(
                '%s lit l’heure : « %s »',
                basename($file),
                $match[0] ?? '',
            ));
        }
    }

    private function sessionAtTurn(int $turn): GameSession
    {
        $session = $this->freshSession();
        $play = $this->play();
        for ($i = 0; $i < self::STEPS; ++$i) {
            $board = $this->board($session);
            if ($session->getStatus() === SessionStatus::InProgress && $board->turnNumber() === $turn) {
                return $session;
            }
            self::assertNotNull($play->advance($session), sprintf('la partie atteint le tour %d', $turn));
        }

        self::fail(sprintf('turn %d never reached', $turn));
    }

    private function freshSession(): GameSession
    {
        $start = static::getContainer()->get(RiftboundStartGameSession::class);
        \assert($start instanceof RiftboundStartGameSession);
        $game = $this->riftboundGame();
        [$zero, $one] = $this->importedDecks($game);

        return $start->start($game, [
            0 => new SeatRequest(0, SeatController::Cpu, $zero, 'deck_plan'),
            1 => new SeatRequest(1, SeatController::Cpu, $one, 'deck_plan'),
        ], 38, sprintf('m-clock-3-3:%s', uniqid()))->session;
    }

    private function board(GameSession $session): Boardgame
    {
        $last = $session->getSnapshots()->last();
        self::assertNotFalse($last);

        return Boardgame::fromArray($last->getState());
    }

    private function play(): GameSessionPlayService
    {
        $play = static::getContainer()->get(GameSessionPlayService::class);
        \assert($play instanceof GameSessionPlayService);

        return $play;
    }
}
