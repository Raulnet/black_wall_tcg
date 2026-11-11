<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Game\Clock;

use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\Clock\ModeClock;
use App\Plugin\Riftbound\Game\OvertimeRule;
use PHPUnit\Framework\TestCase;

/**
 * E3/1.6 — le plateau porte l'horloge du mode (schéma 1.107, ADR 0170) : inerte à la création, inerte à la relecture
 * d'un 1.106, et aucune heure système nulle part. E3/3.3 (schéma 1.108, ADR 0173) : l'aller-retour d'un 1.108 déclaré à
 * l'identique, et un 1.107 déclaré relu sous la règle standard, non terminé.
 */
final class BoardgameClockTest extends TestCase
{
    private const SOURCES = __DIR__ . '/../../../../../src/Plugin/Riftbound/Game';

    public function testTheSchemaIsTheOneThatCarriesTheClock(): void
    {
        self::assertSame('1.108', $this->payload($this->game())['schemaVersion']);
    }

    public function testANewGameHasAnInertClockAndWritesIt(): void
    {
        $game = $this->game();

        self::assertTrue($game->clock()->isInert());
        self::assertSame(['inert' => true], $this->payload($game)['clock']);
    }

    /** Un payload 1.106 n'a pas de clef `clock` : il se relit « aucune horloge », lecture EXACTE. */
    public function testA106PayloadReadsAsAnInertClock(): void
    {
        $payload = $this->payload($this->game());
        unset($payload['clock']);
        $payload['schemaVersion'] = '1.106';

        $read = Boardgame::fromArray($payload);

        self::assertEquals(ModeClock::inert(), $read->clock());
        self::assertSame(['inert' => true], $this->payload($read)['clock']);
    }

    public function testA108PayloadWithADeclaredClockRoundTripsIdentically(): void
    {
        $payload = $this->payload($this->game());
        $payload['clock'] = [
            'timeReachedTurn' => 5,
            'timeReachedSeat' => 1,
            'additionalTurnsRemaining' => 2,
            'overtimeRule' => 'single_elimination_408_4',
            'endedBy' => null,
        ];
        $json = json_encode($payload, JSON_THROW_ON_ERROR);

        $read = Boardgame::fromArray(json_decode($json, true, 512, JSON_THROW_ON_ERROR));

        self::assertSame($json, json_encode($read, JSON_THROW_ON_ERROR));
        self::assertTrue($read->clock()->isOvertime());
        self::assertSame(2, $read->clock()->additionalTurnsRemaining());
        self::assertSame(OvertimeRule::SingleElimination408_4, $read->clock()->overtimeRule());
    }

    public function testA107DeclaredClockReadsUnderTheStandardRuleAndUnended(): void
    {
        $payload = $this->payload($this->game());
        $payload['clock'] = ['timeReachedTurn' => 5, 'timeReachedSeat' => 1, 'additionalTurnsRemaining' => 0];

        $read = Boardgame::fromArray($payload);

        self::assertSame(OvertimeRule::Standard408_2, $read->clock()->overtimeRule());
        self::assertNull($read->clock()->endedBy());
        self::assertFalse($read->clock()->isSuddenDeath());
        self::assertSame([
            'timeReachedTurn' => 5,
            'timeReachedSeat' => 1,
            'additionalTurnsRemaining' => 0,
            'overtimeRule' => 'standard_408_2',
            'endedBy' => null,
        ], $this->payload($read)['clock']);
    }

    public function testAnUnknownClockKeyIsRefused(): void
    {
        $payload = $this->payload($this->game());
        $payload['clock'] = ['inert' => true, 'remainingSeconds' => 600];

        $this->expectException(\InvalidArgumentException::class);

        Boardgame::fromArray($payload);
    }

    public function testAClockDeclaredBySeatOutsideTheGameIsRefused(): void
    {
        $payload = $this->payload($this->game());
        $payload['clock'] = ['timeReachedTurn' => 5, 'timeReachedSeat' => 2, 'additionalTurnsRemaining' => null];

        $this->expectException(\InvalidArgumentException::class);

        Boardgame::fromArray($payload);
    }

    /**
     * ⚖️ E3-4 : déclarée, jamais mesurée. Aucune lecture de l'heure dans `Game/Clock/` ni dans `Boardgame`, commentaires
     * compris. Le motif vise les APPELS et les types d'horloge : `Lady of Clockwork` (un nom de carte cité par un
     * docblock de `Boardgame`) et le segment de namespace `Game\Clock\` n'en sont pas.
     */
    public function testNoSystemTimeIsReadAnywhereNearTheClock(): void
    {
        $files = [self::SOURCES . '/Boardgame.php', ...(glob(self::SOURCES . '/Clock/*.php') ?: [])];
        self::assertGreaterThanOrEqual(2, count($files));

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

    private function game(): Boardgame
    {
        return Boardgame::newDuel('m-clock', 'Alice', 'Bo', rngSeed: 42, firstPlayerIndex: 0);
    }

    /** @return array<string, mixed> */
    private function payload(Boardgame $game): array
    {
        /** @var array<string, mixed> */
        return json_decode(json_encode($game, JSON_THROW_ON_ERROR), true, 512, JSON_THROW_ON_ERROR);
    }
}
