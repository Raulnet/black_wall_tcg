<?php

declare(strict_types=1);

namespace App\Core\Deck\Service;

use App\Core\Contract\DeckChainsInterface;
use App\Core\Deck\Entity\Deck;
use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;

/**
 * Le point d'entrée générique des chaînes d'un deck : il trouve le plugin du jeu de ce deck et
 * lui pose la question — exactement la forme de `DeckAnalyseService`, sans la persistance.
 *
 * **Rien n'est stocké, et c'est la différence avec l'analyse.** Les vingt-sept KPI sont écrits
 * dans `deck_analyses` parce qu'un historique de versions répond à « le chiffre a-t-il bougé, et
 * à cause de quoi » ; une chaîne se dérive de l'index d'interactions et de la liste, donc elle est
 * toujours celle d'aujourd'hui et une version d'hier ne répondrait à aucune question que le diff
 * de `{slug}.playbook.json` ne réponde déjà mieux.
 *
 * **Deux réponses distinctes, jamais confondues** : `supports()` dit si le jeu sait répondre,
 * `chains()` dit ce qu'il répond. Un jeu sans chaînes et un deck sans chaîne rendraient tous deux
 * une liste vide et disent le contraire l'un de l'autre — c'est le même piège que
 * `CardLegalityResolver` évite en demandant d'abord si le format existe.
 */
final readonly class DeckChainsService
{
    /**
     * @param iterable<DeckChainsInterface> $providers un par jeu qui sait dériver des chaînes,
     *                                                 tagué par l'`AutoconfigureTag` du contrat
     */
    public function __construct(
        #[AutowireIterator('app.deck_chains')]
        private iterable $providers,
    ) {
    }

    /** Le jeu de ce deck sait-il dériver des chaînes ? */
    public function supports(Deck $deck): bool
    {
        return $this->resolve($deck) !== null;
    }

    /**
     * Les chaînes de ce deck, ou `null` quand son jeu n'en dérive pas.
     *
     * `null` et `[]` ne se remplacent pas : le premier est « ce jeu n'a pas cette capacité », le
     * second serait « ce deck n'a aucune chaîne », qui est une réponse d'étude.
     *
     * @return array<string, mixed>|null
     */
    public function chains(Deck $deck): ?array
    {
        return $this->resolve($deck)?->chains($deck);
    }

    private function resolve(Deck $deck): ?DeckChainsInterface
    {
        $game = $deck->getGame();
        if ($game === null) {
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
