<?php

declare(strict_types=1);

namespace App\Core\Deck\Service;

use App\Core\Contract\PlaybookInterface;
use App\Core\Game\Entity\Game;
use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;

/**
 * Le point d'entrée générique du livre d'un jeu : il trouve le plugin qui le sert, la forme de `DeckLegalityService`.
 * `null` dit « ce jeu ne sert pas de livre », jamais « son livre est vide ».
 */
final readonly class PlaybookService
{
    /** @param iterable<PlaybookInterface> $providers un par jeu qui sert un livre, tagué par le contrat */
    public function __construct(
        #[AutowireIterator('app.playbook')]
        private iterable $providers,
    ) {
    }

    public function provider(Game $game): ?PlaybookInterface
    {
        foreach ($this->providers as $provider) {
            if ($provider->supports($game)) {
                return $provider;
            }
        }

        return null;
    }
}
