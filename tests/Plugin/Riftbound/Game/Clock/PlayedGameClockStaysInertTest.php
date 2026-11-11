<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Game\Clock;

use App\Plugin\Riftbound\Game\Boardgame;
use App\Tests\Plugin\Riftbound\Service\GameSetup\PlayedSessionFixture;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * E3/1.6, E3/3.3 — une partie où personne ne déclare le temps ne voit jamais son horloge, bien que le moteur compte
 * désormais chaque fin de tour : une partie CPU contre CPU jouée jusqu'à sa fin écrit une horloge INERTE dans chacun de
 * ses snapshots, du premier au dernier. C'est le garde de `game:measure` identique graine par graine.
 */
final class PlayedGameClockStaysInertTest extends KernelTestCase
{
    use PlayedSessionFixture;

    /** Une borne, jamais atteinte : une partie Lux / Garen se conclut en quelques centaines de pas. */
    private const STEPS = 5000;

    public function testEverySnapshotOfAFinishedGameCarriesAnInertClock(): void
    {
        $session = $this->playedSession(self::STEPS);
        $snapshots = $session->getSnapshots();
        self::assertGreaterThan(1, count($snapshots));

        foreach ($snapshots as $snapshot) {
            $state = $snapshot->getState();
            self::assertSame(Boardgame::SCHEMA_VERSION, $snapshot->getSchemaVersion());
            self::assertSame(['inert' => true], $state['clock'] ?? null, sprintf('snapshot %d', $snapshot->getSequence()));
            self::assertTrue(Boardgame::fromArray($state)->clock()->isInert());
        }

        $last = $snapshots->last();
        self::assertNotFalse($last);
        self::assertTrue(Boardgame::fromArray($last->getState())->isGameOver(), 'la partie se conclut');
    }
}
