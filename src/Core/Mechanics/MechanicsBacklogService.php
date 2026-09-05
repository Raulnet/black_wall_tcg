<?php

declare(strict_types=1);

namespace App\Core\Mechanics;

use App\Core\Contract\MechanicsBacklogInterface;
use App\Core\Game\Entity\Game;
use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;

/**
 * Le point d'entrée générique du backlog des mécaniques : il trouve le plugin d'un jeu et lui pose
 * la question — la forme exacte de `DeckChainsService`, dont il reprend la seule subtilité.
 *
 * **Deux réponses distinctes, jamais confondues** : `supports()` dit si le jeu sait répondre,
 * `backlog()` dit ce qu'il répond. Un jeu sans backlog et un jeu dont le moteur ne refuserait
 * plus rien rendraient tous deux une liste vide et disent le contraire l'un de l'autre — c'est le
 * piège que `CardLegalityResolver` évite en demandant d'abord si le format existe, et celui que
 * `app:mechanics:backlog` évite en refusant avec un code de sortie non nul plutôt qu'en écrivant
 * un rapport vide.
 *
 * **Rien n'est stocké et rien n'est mis en cache** : un backlog se dérive du corpus et du
 * compilateur, donc il est toujours celui d'aujourd'hui. Une version d'hier ne répondrait à
 * aucune question qu'un dossier de task ne réponde déjà mieux.
 */
final readonly class MechanicsBacklogService
{
    /**
     * @param iterable<MechanicsBacklogInterface> $providers un par jeu qui sait dériver un
     *                                                       backlog, tagué par l'`AutoconfigureTag`
     *                                                       du contrat
     */
    public function __construct(
        #[AutowireIterator('app.mechanics_backlog')]
        private iterable $providers,
    ) {
    }

    /** Ce jeu sait-il dériver un backlog de mécaniques ? */
    public function supports(Game $game): bool
    {
        return $this->resolve($game) !== null;
    }

    /**
     * Le backlog de ce jeu, ou `null` quand son plugin n'en dérive pas.
     *
     * `null` et `[]` ne se remplacent pas : le premier est « ce jeu n'a pas cette capacité », le
     * second serait « ce moteur ne refuse plus rien », qui est une réponse de mesure.
     *
     * @return list<array<string, mixed>>|null
     */
    public function backlog(Game $game): ?array
    {
        return $this->resolve($game)?->backlog($game);
    }

    private function resolve(Game $game): ?MechanicsBacklogInterface
    {
        foreach ($this->providers as $provider) {
            if ($provider->supports($game)) {
                return $provider;
            }
        }

        return null;
    }
}
