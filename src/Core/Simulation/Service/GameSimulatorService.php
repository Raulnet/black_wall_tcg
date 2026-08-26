<?php

declare(strict_types=1);

namespace App\Core\Simulation\Service;

use App\Core\Contract\GameSimulatorInterface;
use App\Core\Game\Entity\Game;
use App\Core\Session\Exception\UnsupportedGameSessionException;
use App\Core\Simulation\SimulatedMatch;
use App\Core\Simulation\SimulationRequest;
use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;

/**
 * Le point d'entrée générique de la **simulation** — dérouler une manche sans rien écrire.
 *
 * Même forme que `GameSessionPlayService`, `GameSessionService`, `DeckAnalyseService` et
 * `DeckChainsService`, et pour la cinquième fois la même raison : le Core ne nomme aucun jeu, il
 * itère sur les implémentations taguées et demande à chacune si elle supporte celui-ci. Ajouter un
 * jeu, c'est ajouter une implémentation ; aucune ligne d'ici ne bouge.
 *
 * Il ne fait **rien d'autre** — pas de boucle sur des graines, pas de comptage de victoires, pas de
 * moyenne. Les trois supposent de savoir ce qu'on mesure, et c'est la question de l'appelant
 * ({@see \App\Core\Optimizer\Service\GeneticOptimizer} en compte les victoires,
 * `riftbound:game:simulate` en publie le débit).
 */
final readonly class GameSimulatorService
{
    /**
     * @param iterable<GameSimulatorInterface> $simulators un par jeu, tagué par l'`AutoconfigureTag`
     *                                                     de l'interface
     */
    public function __construct(
        #[AutowireIterator('app.game_simulator')]
        private iterable $simulators,
    ) {
    }

    /**
     * @throws UnsupportedGameSessionException
     */
    public function simulate(SimulationRequest $request): SimulatedMatch
    {
        return $this->simulatorFor($request->game)->simulate($request);
    }

    /**
     * Vrai quand ce jeu sait dérouler une manche sans base.
     *
     * La question a un sens réel, comme pour le montage et la lecture : deux des trois jeux chargés
     * n'ont qu'un règlement, et leur demander une issue de partie en inventerait une.
     */
    public function supports(Game $game): bool
    {
        foreach ($this->simulators as $simulator) {
            if ($simulator->supports($game)) {
                return true;
            }
        }

        return false;
    }

    /** @throws UnsupportedGameSessionException */
    private function simulatorFor(Game $game): GameSimulatorInterface
    {
        foreach ($this->simulators as $simulator) {
            if ($simulator->supports($game)) {
                return $simulator;
            }
        }

        throw new UnsupportedGameSessionException(sprintf(
            'No plugin can simulate a game of "%s".',
            (string) $game->getSlug(),
        ));
    }
}
