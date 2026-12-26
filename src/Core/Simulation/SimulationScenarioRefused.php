<?php

declare(strict_types=1);

namespace App\Core\Simulation;

use App\Core\Simulation\Entity\SimulationCampaign;

/** Le nom d'un scénario ne s'écrit pas ainsi : aucune campagne n'est créée. */
final class SimulationScenarioRefused extends \InvalidArgumentException
{
    public function __construct()
    {
        parent::__construct(sprintf(
            'Un scénario se nomme en 1 à %d caractères, sans blanc au début ni à la fin.',
            SimulationCampaign::SCENARIO_LENGTH,
        ));
    }
}
