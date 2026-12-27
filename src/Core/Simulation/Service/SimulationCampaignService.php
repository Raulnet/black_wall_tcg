<?php

declare(strict_types=1);

namespace App\Core\Simulation\Service;

use App\Core\Contract\SimulationCampaignInterface;
use App\Core\Game\Entity\Game;
use App\Core\Simulation\CampaignProgress;
use App\Core\Simulation\Entity\SimulationCampaign;
use App\Core\Simulation\Native\NativeGameEngineFailed;
use App\Core\Simulation\Native\NativeGameEngineUnavailable;
use App\Core\Simulation\PlayedCampaign;
use App\Core\Simulation\Repository\SimulationCampaignRepository;
use App\Core\Simulation\SimulationCampaignRefused;
use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;

/**
 * Le point d'entrée générique des campagnes de simulations : il trouve le fournisseur du jeu, de la forme de
 * `DeckChainsService`. Partout, `null` dit « ce jeu n'a pas de campagnes », jamais « rien à signaler ».
 */
final readonly class SimulationCampaignService
{
    /** @param iterable<SimulationCampaignInterface> $providers un par jeu qui a des campagnes, tagué par le contrat */
    public function __construct(
        #[AutowireIterator('app.simulation_campaign')]
        private iterable $providers,
        private SimulationCampaignRepository $campaigns,
    ) {
    }

    public function supports(Game $game): bool
    {
        return null !== $this->resolve($game);
    }

    /** @return list<SimulationCampaign>|null une liste vide quand le jeu n'en a encore aucune */
    public function campaigns(Game $game): ?array
    {
        return $this->supports($game) ? $this->campaigns->forGame($game) : null;
    }

    /**
     * @param array<mixed> $configuration
     *
     * @return list<array{path: string, schema: string, message: string, type?: string}>|null une liste vide quand la
     *                                                                                        configuration est valide
     */
    public function violations(Game $game, array $configuration): ?array
    {
        return $this->resolve($game)?->violations($configuration);
    }

    /**
     * @return array<string, mixed>|null
     *
     * @throws NativeGameEngineUnavailable
     */
    public function settings(Game $game, float $timeout): ?array
    {
        return $this->resolve($game)?->settings($timeout);
    }

    /**
     * @param array<mixed> $settings
     *
     * @return list<array{path: string, schema: string, message: string, type?: string}>|null une liste vide quand les
     *                                                                                        réglages peuvent s'écrire
     */
    public function settingsViolations(Game $game, array $settings): ?array
    {
        return $this->resolve($game)?->settingsViolations($settings);
    }

    /**
     * @param array<string, mixed> $one   la synthèse d'une campagne de ce jeu
     * @param array<string, mixed> $other celle d'une autre
     *
     * @return array<string, mixed>|null
     */
    public function compare(Game $game, array $one, array $other): ?array
    {
        return $this->resolve($game)?->compare($one, $other);
    }

    /**
     * @param array<string, mixed> $synthesis la synthèse d'une campagne de ce jeu
     *
     * @return array<string, mixed>|null ce qui s'en montre d'un coup
     */
    public function shown(Game $game, array $synthesis): ?array
    {
        return $this->resolve($game)?->shown($synthesis);
    }

    /**
     * Joue la campagne et n'écrit rien : la stocker est à {@see SimulationCampaignLauncher}.
     *
     * @param array<string, mixed> $configuration
     * @param array<string, mixed> $settings
     *
     * @throws SimulationCampaignRefused
     * @throws NativeGameEngineUnavailable
     * @throws NativeGameEngineFailed
     */
    public function play(
        Game $game,
        array $configuration,
        int $seed,
        array $settings,
        float $timeout,
        ?CampaignProgress $progress = null,
    ): ?PlayedCampaign {
        return $this->resolve($game)?->play($configuration, $seed, $settings, $timeout, $progress);
    }

    private function resolve(Game $game): ?SimulationCampaignInterface
    {
        foreach ($this->providers as $provider) {
            if ($provider->supports($game)) {
                return $provider;
            }
        }

        return null;
    }
}
