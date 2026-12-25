<?php

declare(strict_types=1);

namespace App\Core\Simulation\Service;

use App\Core\Contract\SimulationScreenInterface;
use App\Core\Game\Entity\Game;
use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;

/**
 * Trouve ce qu'un jeu apporte aux écrans de ses campagnes, de la forme de `DeckBuilderService`. `null` : ce jeu n'a
 * pas ces écrans, ou pas de campagnes à y montrer.
 */
final readonly class SimulationScreenService
{
    /** @param iterable<SimulationScreenInterface> $providers un par jeu qui a ces écrans, tagué par le contrat */
    public function __construct(
        #[AutowireIterator('app.simulation_screen')]
        private iterable $providers,
        private SimulationCampaignService $campaigns,
    ) {
    }

    public function screen(Game $game): ?SimulationScreenInterface
    {
        if (!$this->campaigns->supports($game)) {
            return null;
        }
        foreach ($this->providers as $provider) {
            if ($provider->supports($game)) {
                return $provider;
            }
        }

        return null;
    }
}
