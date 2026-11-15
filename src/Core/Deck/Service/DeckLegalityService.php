<?php

declare(strict_types=1);

namespace App\Core\Deck\Service;

use App\Core\Contract\DeckLegalityInterface;
use App\Core\Game\Entity\Game;
use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;

/**
 * Le point d'entrée générique de la légalité d'un deck : il trouve le plugin du jeu qui sait juger
 * une construction — la forme exacte de `DeckChainsService` et de `CardCatalogService` (ADR 0194).
 *
 * **Deux réponses distinctes, jamais confondues** : `provider()` rend `null` quand le jeu n'a pas de
 * fournisseur — « ce jeu ne sait pas répondre » —, et le fournisseur sinon, dont une checklist vide
 * serait une réponse du jeu. Rendre une checklist vide à la place de `null` ferait lire « aucune
 * contrainte violée », donc « ce deck est légal », à un jeu qui ne sait rien en dire.
 *
 * Le service rend **le fournisseur** et non sa checklist, comme `CardCatalogService` : l'appelant lui
 * passe les sections qu'il a déjà chargées, et le format quand il en nomme un.
 *
 * **Deux fournisseurs pour un même jeu : le premier répond**, en silence — ce que font les autres
 * services de contrat optionnel, et que leurs tests tiennent.
 */
final readonly class DeckLegalityService
{
    /**
     * @param iterable<DeckLegalityInterface> $providers un par jeu qui sait juger un deck, tagué par
     *                                                   l'`AutoconfigureTag` du contrat
     */
    public function __construct(
        #[AutowireIterator('app.deck_legality')]
        private iterable $providers,
    ) {
    }

    /** Ce jeu sait-il juger la construction d'un deck ? */
    public function supports(?Game $game): bool
    {
        return $this->provider($game) !== null;
    }

    /** Le fournisseur de légalité de ce jeu, ou `null` : ce jeu ne sait pas répondre. */
    public function provider(?Game $game): ?DeckLegalityInterface
    {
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
