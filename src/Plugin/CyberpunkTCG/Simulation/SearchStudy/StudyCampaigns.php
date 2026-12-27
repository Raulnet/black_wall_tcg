<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Simulation\SearchStudy;

use App\Core\Game\Entity\Game;
use App\Core\Simulation\Repository\SimulationCampaignRepository;
use App\Core\Simulation\SimulationCampaignStatus;
use Doctrine\ORM\EntityManagerInterface;

/**
 * The finished campaigns of the study of the search in the database, found again by what they played ({@see StudyPlan}):
 * that is how an interrupted study resumes, and which campaigns its tables read.
 */
final readonly class StudyCampaigns
{
    public function __construct(
        private SimulationCampaignRepository $campaigns,
        private EntityManagerInterface $manager,
    ) {
    }

    /**
     * The oldest campaign that played exactly this configuration, `null` when none has.
     *
     * @param array<string, mixed> $configuration
     */
    public function played(Game $game, StudyPlan $plan, StudyScenario $scenario, array $configuration): ?int
    {
        $found = null;
        foreach ($this->campaigns->summaries($game) as $summary) {
            // Newest first: the last one seen is the oldest.
            if (
                SimulationCampaignStatus::Finished === $summary['status']
                && $configuration == $summary['configuration']
                && $scenario === $plan->scenarioOf($summary)
            ) {
                $found = $summary['id'];
            }
        }

        return $found;
    }

    /**
     * For each list and each scenario, the campaign that plays the most opponents, the oldest of equals. Syntheses weigh
     * megabytes: they are read one at a time and let go.
     *
     * @return array<string, array<string, StudyCampaign>> by list, then by scenario; a campaign not played has no key
     */
    public function read(Game $game, StudyPlan $plan): array
    {
        $chosen = [];
        foreach ($this->campaigns->summaries($game) as $summary) {
            $scenario = SimulationCampaignStatus::Finished === $summary['status'] ? $plan->scenarioOf($summary) : null;
            if (null === $scenario) {
                continue;
            }
            $deck = $summary['configuration']['deck'];
            $opponents = \count($summary['configuration']['opponents']['lists']);
            if ($opponents >= ($chosen[$deck][$scenario->value]['opponents'] ?? 0)) {
                $chosen[$deck][$scenario->value] = ['id' => $summary['id'], 'opponents' => $opponents];
            }
        }

        return array_map(
            fn (array $scenarios): array => array_map(fn (array $of): StudyCampaign => $this->one($of['id']), $scenarios),
            $chosen,
        );
    }

    private function one(int $id): StudyCampaign
    {
        $campaign = $this->campaigns->find($id) ?? throw new \LogicException(sprintf('No campaign %d.', $id));
        $synthesis = $campaign->getSynthesis()
            ?? throw new \LogicException(sprintf('Campaign %d is finished without a synthesis.', $id));
        $this->manager->detach($campaign);

        return StudyCampaign::of($synthesis);
    }
}
