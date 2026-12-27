<?php

declare(strict_types=1);

namespace App\MessageHandler;

use App\Core\Simulation\Message\PlaySimulationCampaign;
use App\Core\Simulation\Repository\SimulationCampaignRepository;
use App\Core\Simulation\Service\SimulationCampaignLauncher;
use App\Core\Simulation\Service\SimulationCampaignTracker;
use App\Core\Simulation\SimulationCampaignStatus;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Symfony\Component\Messenger\Exception\UnrecoverableMessageHandlingException;

/**
 * Joue une campagne qu'une requête a lancée.
 *
 * <a id="deux-fois"></a>
 * **Un message rendu deux fois est sans danger** : celui d'un processus tué revient après le `redeliver_timeout` du
 * transport, et la campagne, restée `running`, se rejoue de sa graine ; finie ou échouée, il ne fait rien.
 *
 * <a id="echec"></a>
 * **Un échec ne se retente pas** : la campagne est `failed`, et la lancer de nouveau est en créer une autre. Sa cause
 * part avec le message dans le transport `failed` (`messenger:failed:show`), seul endroit qui la garde.
 */
#[AsMessageHandler]
final readonly class PlaySimulationCampaignHandler
{
    /** Une heure, en secondes, comme `cyberpunk:campaign:launch` par défaut ; moins que le `redeliver_timeout`. */
    private const float PATIENCE = 3600.0;

    public function __construct(
        private SimulationCampaignRepository $campaigns,
        private SimulationCampaignLauncher $launcher,
        private SimulationCampaignTracker $tracker,
    ) {
    }

    public function __invoke(PlaySimulationCampaign $message): void
    {
        $campaign = $this->campaigns->find($message->campaignId);
        if (SimulationCampaignStatus::Running !== $campaign?->getStatus()) {
            return;
        }
        try {
            $this->launcher->carryOut($campaign, self::PATIENCE, $this->tracker->follow($campaign));
        } catch (\Throwable $failure) {
            throw new UnrecoverableMessageHandlingException(
                sprintf('Campagne %d : %s', $message->campaignId, $failure->getMessage()),
                previous: $failure,
            );
        }
    }
}
