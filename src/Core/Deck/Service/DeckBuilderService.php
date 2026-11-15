<?php

declare(strict_types=1);

namespace App\Core\Deck\Service;

use App\Core\Contract\DeckBuilderInterface;
use App\Core\Game\Entity\Game;
use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;

/**
 * Le point d'entrée générique du constructeur de deck : il trouve le plugin d'un jeu qui a son propre écran de
 * construction — la forme exacte de `CardCatalogService` et de `DeckLegalityService` (ADR 0197).
 *
 * **Deux réponses distinctes** : `builder()` rend `null` quand le jeu n'a pas de constructeur propre — l'appelant
 * garde alors le chemin par défaut, ou répond qu'il n'y a pas de constructeur —, et le fournisseur sinon.
 *
 * **Deux fournisseurs pour un même jeu : le premier répond**, en silence — ce que font les autres services de contrat
 * optionnel, et que leurs tests tiennent.
 */
final readonly class DeckBuilderService
{
    /**
     * @param iterable<DeckBuilderInterface> $providers un par jeu qui a son propre constructeur, tagué par
     *                                                  l'`AutoconfigureTag` du contrat
     */
    public function __construct(
        #[AutowireIterator('app.deck_builder')]
        private iterable $providers,
    ) {
    }

    /** Ce jeu a-t-il son propre constructeur de deck ? */
    public function supports(?Game $game): bool
    {
        return $this->builder($game) !== null;
    }

    /** Le constructeur propre à ce jeu, ou `null` : ce jeu n'en a pas à lui. */
    public function builder(?Game $game): ?DeckBuilderInterface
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
