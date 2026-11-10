<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Game\Clock;

use App\Plugin\Riftbound\Game\Boardgame;
use App\Tests\Plugin\Riftbound\Service\GameSetup\PlayedSessionFixture;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * E3/1.6 — aucune partie n'a de temps déclaré, et rien dans le moteur ne compte (la 3.3 le fera) : une partie CPU
 * contre CPU jouée jusqu'à sa fin écrit une horloge INERTE dans chacun de ses snapshots, du premier au dernier.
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
