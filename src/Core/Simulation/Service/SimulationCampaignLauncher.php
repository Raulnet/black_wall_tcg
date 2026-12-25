<?php

declare(strict_types=1);

namespace App\Core\Simulation\Service;

use App\Core\Game\Entity\Game;
use App\Core\Simulation\Entity\SimulationCampaign;
use App\Core\Simulation\Native\NativeGameEngineFailed;
use App\Core\Simulation\Native\NativeGameEngineUnavailable;
use App\Core\Simulation\PlayedCampaign;
use App\Core\Simulation\SimulationCampaignRefused;
use App\Core\Simulation\SimulationCampaignStatus;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Ce qui STOCKE une campagne : il la crée, la lance et la rejoue ; la jouer est au plugin
 * ({@see SimulationCampaignService}). Le Core y écrit l'état, et le reste sans le lire.
 *
 * <a id="etats"></a>
 * **Une campagne se lance une fois** : `created`, puis `running` avec les réglages de la machine, puis `finished` avec
 * sa synthèse, ou `failed` sans elle. Un processus tué pendant la campagne la laisse `running`.
 */
final readonly class SimulationCampaignLauncher
{
    public function __construct(
        private SimulationCampaignService $campaigns,
        private EntityManagerInterface $manager,
    ) {
    }

    /**
     * La campagne écrite, sans être lancée.
     *
     * @param array<string, mixed> $configuration
     *
     * @throws SimulationCampaignRefused rien n'est écrit
     */
    public function create(Game $game, array $configuration, int $seed): SimulationCampaign
    {
        $violations = $this->campaigns->violations($game, $configuration) ?? throw self::without($game);
        if ([] !== $violations) {
            throw new SimulationCampaignRefused($violations);
        }
        $campaign = new SimulationCampaign($game, $configuration, $seed);
        $this->manager->persist($campaign);
        $this->manager->flush();

        return $campaign;
    }

    /**
     * Joue une campagne créée et stocke ce qu'elle rend. Une exception la laisse `failed`, sa cause non stockée.
     *
     * @param float $timeout l'attente acceptée, en secondes
     *
     * @throws SimulationCampaignRefused
     * @throws NativeGameEngineUnavailable
     * @throws NativeGameEngineFailed
     */
    public function run(SimulationCampaign $campaign, float $timeout): PlayedCampaign
    {
        if (SimulationCampaignStatus::Created !== $campaign->getStatus()) {
            throw new \LogicException(sprintf('La campagne %d a déjà été lancée.', (int) $campaign->getId()));
        }
        $game = $campaign->getGame();
        try {
            $campaign
                ->setSettings($this->campaigns->settings($game) ?? throw self::without($game))
                ->setStatus(SimulationCampaignStatus::Running);
            $this->manager->flush();
            $played = $this->play($campaign, $timeout);
            $campaign
                ->setGames($played->games)
                ->setSynthesis($played->synthesis)
                ->setStatus(SimulationCampaignStatus::Finished);
        } catch (\Throwable $failure) {
            $campaign->setStatus(SimulationCampaignStatus::Failed);
            throw $failure;
        } finally {
            $this->manager->flush();
        }

        return $played;
    }

    /**
     * La même configuration et la même graine, jouées de nouveau : **rien n'est écrit**, et la campagne stockée ne
     * change pas. À l'appelant de comparer ({@see PlayedCampaign::gives()}).
     *
     * @throws SimulationCampaignRefused la configuration stockée ne se joue plus
     * @throws NativeGameEngineUnavailable
     * @throws NativeGameEngineFailed
     */
    public function play(SimulationCampaign $campaign, float $timeout): PlayedCampaign
    {
        $game = $campaign->getGame();

        return $this->campaigns->play($game, $campaign->getConfiguration(), $campaign->getSeed(), $timeout)
            ?? throw self::without($game);
    }

    private static function without(Game $game): \InvalidArgumentException
    {
        return new \InvalidArgumentException(
            sprintf('Le jeu « %s » n\'a pas de campagnes.', (string) $game->getSlug()),
        );
    }
}
