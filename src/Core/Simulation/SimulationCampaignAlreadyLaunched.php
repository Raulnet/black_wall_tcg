<?php

declare(strict_types=1);

namespace App\Core\Simulation;

use App\Core\Simulation\Entity\SimulationCampaign;

/** Une campagne se lance une fois, et celle-ci l'a été : une autre mesure est une autre campagne. */
final class SimulationCampaignAlreadyLaunched extends \LogicException
{
    public function __construct(SimulationCampaign $campaign)
    {
        parent::__construct(sprintf(
            'La campagne %d a déjà été lancée : elle est `%s`.',
            (int) $campaign->getId(),
            $campaign->getStatus()->value,
        ));
    }
}
