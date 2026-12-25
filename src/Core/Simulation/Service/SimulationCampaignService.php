<?php

declare(strict_types=1);

namespace App\Core\Simulation\Service;

use App\Core\Contract\SimulationCampaignInterface;
use App\Core\Game\Entity\Game;
use App\Core\Simulation\Entity\SimulationCampaign;
use App\Core\Simulation\Repository\SimulationCampaignRepository;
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
