<?php

declare(strict_types=1);

namespace App\Core\Simulation\Service;

use App\Core\Contract\NativeGameEngineInterface;
use App\Core\Game\Entity\Game;
use App\Core\Simulation\Native\NativeGameAnswer;
use App\Core\Simulation\Native\NativeGameEngineUnavailable;
use App\Core\Simulation\Native\NativeGameRoute;
use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;

/**
 * Le point d'entrée générique des moteurs natifs : il trouve celui du jeu et lui pose la question, de la forme de
 * `DeckChainsService`. Ses trois réponses sont celles du contrat ({@see NativeGameEngineInterface}, « trois
 * réponses »), et il n'en remplace aucune : pas de repli sur un autre moteur quand celui du jeu ne répond pas.
 */
final readonly class NativeGameEngineService
{
    /** @param iterable<NativeGameEngineInterface> $engines un par jeu qui a un moteur natif, tagué par le contrat */
    public function __construct(
        #[AutowireIterator('app.native_game_engine')]
        private iterable $engines,
    ) {
    }

    /** Ce jeu a-t-il un moteur natif ? Ne dit pas s'il répond. */
    public function supports(Game $game): bool
    {
        return null !== $this->resolve($game);
    }

    /**
     * La réponse du moteur natif de ce jeu, ou `null` quand le jeu n'en a pas.
     *
     * @param array<string, mixed> $request
     *
     * @throws NativeGameEngineUnavailable le jeu en a un, et il ne répond pas
     */
    public function ask(Game $game, NativeGameRoute $route, array $request): ?NativeGameAnswer
    {
        return $this->resolve($game)?->ask($route, $request);
    }

    private function resolve(Game $game): ?NativeGameEngineInterface
    {
        foreach ($this->engines as $engine) {
            if ($engine->supports($game)) {
                return $engine;
            }
        }

        return null;
    }
}
