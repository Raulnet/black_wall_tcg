<?php

declare(strict_types=1);

namespace App\Tests\Core\Simulation;

use App\Core\Game\Entity\Game;
use App\Core\Simulation\Entity\SimulationCampaign;
use App\Core\Simulation\Service\SimulationCampaignTracker;
use App\Core\Simulation\SimulationCampaignStatus as Status;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\TestCase;

/** Ce qu'un écran lit d'une progression, et le réglage qui la coupe. */
final class SimulationCampaignTrackerTest extends TestCase
{
    public function test_a_progress_is_read_while_the_campaign_runs_and_a_hole_is_no_zero(): void
    {
        $tracker = $this->tracker(5);
        $now = new \DateTimeImmutable();

        self::assertSame(
            ['games' => 0, 'at' => $now->format(\DateTimeInterface::ATOM), 'silent' => false],
            $tracker->read(Status::Running, 0, $now),
        );
        self::assertNull($tracker->read(Status::Running, null, null));
        self::assertNull($tracker->read(Status::Failed, 3, $now));
    }

    /** Trois rythmes de silence, trente secondes au moins. */
    public function test_a_progress_that_no_longer_speaks_is_silent(): void
    {
        $silent = fn (int $every, int $ago): ?bool => $this->tracker($every)
            ->read(Status::Running, 3, new \DateTimeImmutable("-{$ago} seconds"))['silent'] ?? null;

        self::assertSame([false, true], [$silent(5, 25), $silent(5, 35)]);
        self::assertSame([false, true], [$silent(60, 170), $silent(60, 190)]);
        // Coupée depuis, la dernière nouvelle vieillit comme une autre.
        self::assertTrue($silent(0, 35));
    }

    public function test_zero_asks_for_nothing(): void
    {
        $campaign = new SimulationCampaign(new Game(), [], 11);

        self::assertNull($this->tracker(0)->follow($campaign));
        self::assertSame(60, $this->tracker(60)->follow($campaign)?->every);
    }

    private function tracker(int $every): SimulationCampaignTracker
    {
        return new SimulationCampaignTracker($this->createStub(EntityManagerInterface::class), $every);
    }
}
