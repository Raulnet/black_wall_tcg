<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Playbook;

use App\Core\Simulation\Entity\SimulationCampaign;
use App\Plugin\CyberpunkTCG\Simulation\SynthesisJourneys;

/**
 * What tells a campaign from another when a playbook chooses its own (cyberpunk E18/2.7), without its synthesis, which
 * weighs megabytes.
 */
final readonly class PlayedCampaign
{
    /**
     * @param int|null $number     its row in the database, `null` when it is not stored
     * @param string   $id         the one the library cites it by
     * @param string   $deck       the list it studied
     * @param bool     $secondPass it asked the journeys, which the second pass of the series alone does
     */
    public function __construct(
        public ?int $number,
        public string $id,
        public string $deck,
        public int $seed,
        public bool $secondPass,
    ) {
    }

    /** @param SimulationCampaign $campaign one that may enter the library ({@see LibraryCampaign::refusal()}) */
    public static function of(SimulationCampaign $campaign): self
    {
        $configuration = $campaign->getConfiguration();

        return new self(
            $campaign->getId(),
            LibraryCampaign::cited($campaign)['id'],
            $configuration['deck'],
            $campaign->getSeed(),
            SynthesisJourneys::isAsked($configuration),
        );
    }
}
