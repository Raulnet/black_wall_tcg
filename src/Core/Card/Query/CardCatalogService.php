<?php

declare(strict_types=1);

namespace App\Core\Card\Query;

use App\Core\Contract\CardCatalogInterface;
use App\Core\Game\Entity\Game;
use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;

/**
 * Le point d'entrée générique du catalogue de cartes : il trouve le plugin d'un jeu qui a son propre
 * catalogue — la forme exacte de `MechanicsBacklogService` et de `PlayGameService`.
 *
 * **Deux réponses distinctes, jamais confondues** : `catalog()` rend `null` quand le jeu n'a pas de
 * catalogue propre — l'appelant garde alors le chemin par défaut (`CardListFilter`) —, et le
 * fournisseur quand il en a un, dont une page vide est une réponse du jeu. Rendre un catalogue vide
 * à la place de `null` ferait lire « aucune carte » à un jeu qui sait seulement ne pas répondre.
 *
 * Le service rend **le fournisseur** et non chacune de ses réponses, à la différence des trois
 * précédents qui n'ont qu'une question à poser : la vue collection en pose six au même fournisseur,
 * et six méthodes nullables ne diraient rien de plus que ce `null` unique.
 *
 * **Deux fournisseurs pour un même jeu : le premier répond**, en silence — ce que font
 * `DeckChainsService`, `MechanicsBacklogService` et `PlayGameService`, dont les tests le tiennent.
 *
 * **Rien n'est stocké et rien n'est mis en cache.**
 */
final readonly class CardCatalogService
{
    /**
     * @param iterable<CardCatalogInterface> $providers un par jeu qui a son propre catalogue, tagué
     *                                                  par l'`AutoconfigureTag` du contrat
     */
    public function __construct(
        #[AutowireIterator('app.card_catalog')]
        private iterable $providers,
    ) {
    }

    /** Ce jeu a-t-il son propre catalogue de cartes ? */
    public function supports(Game $game): bool
    {
        return $this->catalog($game) !== null;
    }

    /** Le catalogue propre à ce jeu, ou `null` : ce jeu reste sur le chemin par défaut. */
    public function catalog(Game $game): ?CardCatalogInterface
    {
        foreach ($this->providers as $provider) {
            if ($provider->supports($game)) {
                return $provider;
            }
        }

        return null;
    }
}
