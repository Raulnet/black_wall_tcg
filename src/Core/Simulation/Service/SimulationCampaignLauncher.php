<?php

declare(strict_types=1);

namespace App\Core\Simulation\Service;

use App\Core\Game\Entity\Game;
use App\Core\Simulation\CampaignProgress;
use App\Core\Simulation\Entity\SimulationCampaign;
use App\Core\Simulation\Native\NativeGameEngineFailed;
use App\Core\Simulation\Native\NativeGameEngineUnavailable;
use App\Core\Simulation\PlayedCampaign;
use App\Core\Simulation\SimulationCampaignAlreadyLaunched;
use App\Core\Simulation\SimulationCampaignRefused;
use App\Core\Simulation\SimulationCampaignStatus;
use App\Core\Simulation\SimulationCampaignStored;
use App\Core\Simulation\SimulationScenarioRefused;
use Doctrine\ORM\EntityManagerInterface;
use Psr\EventDispatcher\EventDispatcherInterface;

/**
 * Ce qui STOCKE une campagne : il la crée, la lance et la rejoue ; la jouer est au plugin
 * ({@see SimulationCampaignService}). Le Core y écrit l'état, et le reste sans le lire.
 *
 * <a id="etats"></a>
 * **Une campagne se lance une fois** : `created`, puis `running`, puis `finished` avec sa synthèse, ou `failed` sans
 * elle. {@see claim()} la prend, {@see carryOut()} la joue : le même processus fait les deux ({@see run()}), ou un
 * autre fait le second ({@see SimulationCampaignQueue}). `running` sans réglages : prise, et aucun processus n'a
 * commencé. Un processus tué pendant la campagne la laisse `running`, avec la dernière progression qu'il a dite.
 *
 * <a id="progression"></a>
 * **Une progression se demande** ({@see CampaignProgress}) et ne se stocke que par qui la demande
 * ({@see SimulationCampaignTracker}) ; elle n'a de sens que pendant la campagne, dont la fin et l'échec l'effacent.
 *
 * <a id="stockee"></a>
 * **Une campagne finie s'annonce une fois écrite** ({@see SimulationCampaignStored}) : c'est là qu'un plugin range ce qu'il
 * dérive de sa synthèse.
 */
final readonly class SimulationCampaignLauncher
{
    public function __construct(
        private SimulationCampaignService $campaigns,
        private EntityManagerInterface $manager,
        private EventDispatcherInterface $events,
    ) {
    }

    /**
     * La campagne écrite, sans être lancée.
     *
     * @param array<string, mixed> $configuration
     *
     * @throws SimulationCampaignRefused rien n'est écrit
     * @throws SimulationScenarioRefused rien n'est écrit
     */
    public function create(
        Game $game,
        array $configuration,
        int $seed,
        ?string $scenario = null,
    ): SimulationCampaign {
        $violations = $this->campaigns->violations($game, $configuration) ?? throw self::without($game);
        if ([] !== $violations) {
            throw new SimulationCampaignRefused($violations);
        }
        $campaign = new SimulationCampaign($game, $configuration, $seed, $scenario);
        $this->manager->persist($campaign);
        $this->manager->flush();

        return $campaign;
    }

    /**
     * Prend une campagne créée et la joue, d'une traite.
     *
     * @param float $timeout l'attente acceptée, en secondes
     *
     * @throws SimulationCampaignAlreadyLaunched
     * @throws SimulationCampaignRefused
     * @throws NativeGameEngineUnavailable
     * @throws NativeGameEngineFailed
     */
    public function run(
        SimulationCampaign $campaign,
        float $timeout,
        ?CampaignProgress $progress = null,
    ): PlayedCampaign {
        $this->claim($campaign);

        return $this->carryOut($campaign, $timeout, $progress);
    }

    /**
     * `created` devient `running`, en une seule écriture : de deux lancements simultanés, un seul la prend.
     *
     * @throws SimulationCampaignAlreadyLaunched
     */
    public function claim(SimulationCampaign $campaign): void
    {
        $claimed = $this->manager->createQuery(sprintf(
            'UPDATE %s c SET c.status = :running WHERE c.id = :id AND c.status = :created',
            SimulationCampaign::class,
        ))->execute([
            'running' => SimulationCampaignStatus::Running,
            'id' => $campaign->getId(),
            'created' => SimulationCampaignStatus::Created,
        ]);
        $this->manager->refresh($campaign);
        if (1 !== $claimed) {
            throw new SimulationCampaignAlreadyLaunched($campaign);
        }
    }

    /**
     * Joue une campagne prise et stocke ce qu'elle rend. Une exception la laisse `failed`, sa cause non stockée.
     *
     * @throws SimulationCampaignRefused
     * @throws NativeGameEngineUnavailable
     * @throws NativeGameEngineFailed
     */
    public function carryOut(
        SimulationCampaign $campaign,
        float $timeout,
        ?CampaignProgress $progress = null,
    ): PlayedCampaign {
        if (SimulationCampaignStatus::Running !== $campaign->getStatus()) {
            throw new \LogicException(sprintf('La campagne %d n\'est pas lancée.', (int) $campaign->getId()));
        }
        $game = $campaign->getGame();
        try {
            // Rejouée après un processus tué, elle repart de rien.
            $campaign->setGames(null)->setProgress(null);
            $campaign->setSettings($this->campaigns->settings($game, $timeout) ?? throw self::without($game));
            $this->manager->flush();
            $played = $this->play($campaign, $timeout, $progress);
            $campaign
                ->setGames($played->games)
                ->setProgress(null)
                ->setSynthesis($played->synthesis)
                ->setStatus(SimulationCampaignStatus::Finished);
        } catch (\Throwable $failure) {
            $campaign->setGames(null)->setProgress(null)->setStatus(SimulationCampaignStatus::Failed);
            throw $failure;
        } finally {
            $this->manager->flush();
        }
        $this->events->dispatch(new SimulationCampaignStored($campaign));

        return $played;
    }

    /**
     * La même configuration et la même graine, jouées de nouveau : **rien n'est écrit**, et la campagne stockée ne
     * change pas. À l'appelant de comparer ({@see PlayedCampaign::gives()}).
     *
     * <a id="reglages"></a>
     * **Elle se joue sous les réglages qu'elle a recopiés**, même si la machine en a changé ; une campagne qui n'en a pas,
     * jamais lancée, prend ceux du moment.
     *
     * @throws SimulationCampaignRefused la configuration stockée ne se joue plus
     * @throws NativeGameEngineUnavailable
     * @throws NativeGameEngineFailed
     */
    public function play(
        SimulationCampaign $campaign,
        float $timeout,
        ?CampaignProgress $progress = null,
    ): PlayedCampaign {
        $game = $campaign->getGame();
        $settings = $campaign->getSettings()
            ?? $this->campaigns->settings($game, $timeout)
            ?? throw self::without($game);

        return $this->campaigns->play(
            $game,
            $campaign->getConfiguration(),
            $campaign->getSeed(),
            $settings,
            $timeout,
            $progress,
        ) ?? throw self::without($game);
    }

    private static function without(Game $game): \InvalidArgumentException
    {
        return new \InvalidArgumentException(
            sprintf('Le jeu « %s » n\'a pas de campagnes.', (string) $game->getSlug()),
        );
    }
}
