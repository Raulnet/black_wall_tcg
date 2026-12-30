<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Playbook;

use App\Core\Game\Entity\Game;
use App\Core\Simulation\Entity\SimulationCampaign;
use App\Core\Simulation\Repository\SimulationCampaignRepository;
use App\Core\Simulation\SimulationCampaignStatus;
use Doctrine\ORM\EntityManagerInterface;

/**
 * The finished campaigns of one scenario, as {@see PlayLibrary} reads them (cyberpunk E17/3.1): the first stored first. A
 * synthesis weighs megabytes, so they come one at a time and are let go. One that never finished has nothing to say, and
 * is passed over; any other is given, {@see LibraryCampaign::refusal() refused} there if it must be.
 */
final readonly class StoredLibraryCampaigns
{
    public function __construct(
        private SimulationCampaignRepository $campaigns,
        private EntityManagerInterface $manager,
    ) {
    }

    /** @return iterable<SimulationCampaign> */
    public function ofScenario(Game $game, string $scenario): iterable
    {
        $ids = [];
        foreach ($this->campaigns->summaries($game) as $summary) {
            if (SimulationCampaignStatus::Finished === $summary['status'] && $scenario === $summary['scenario']) {
                $ids[] = $summary['id'];
            }
        }
        sort($ids);
        foreach ($ids as $id) {
            $campaign = $this->campaigns->find($id) ?? throw new \LogicException(\sprintf('No campaign %d.', $id));
            yield $campaign;
            $this->manager->detach($campaign);
        }
    }
}
