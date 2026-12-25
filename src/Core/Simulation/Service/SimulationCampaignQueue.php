<?php

declare(strict_types=1);

namespace App\Core\Simulation\Service;

use App\Core\Simulation\Entity\SimulationCampaign;
use App\Core\Simulation\Message\PlaySimulationCampaign;
use App\Core\Simulation\SimulationCampaignAlreadyLaunched;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Messenger\MessageBusInterface;

/**
 * Lance une campagne **sans attendre sa fin** : elle la prend et confie son jeu au transport `simulations`
 * (`config/packages/messenger.yaml`), qu'un autre processus consomme (`make campaign-worker`).
 *
 * L'état et le message s'écrivent dans la même transaction, le transport étant une table de la même base : jamais une
 * campagne `running` dont aucun message ne parle.
 */
final readonly class SimulationCampaignQueue
{
    public function __construct(
        private SimulationCampaignLauncher $launcher,
        private EntityManagerInterface $manager,
        private MessageBusInterface $bus,
    ) {
    }

    /** @throws SimulationCampaignAlreadyLaunched */
    public function launch(SimulationCampaign $campaign): void
    {
        $this->manager->getConnection()->transactional(function () use ($campaign): void {
            $this->launcher->claim($campaign);
            $this->bus->dispatch(new PlaySimulationCampaign((int) $campaign->getId()));
        });
    }
}
