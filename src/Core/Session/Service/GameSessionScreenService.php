<?php

declare(strict_types=1);

namespace App\Core\Session\Service;

use App\Core\Contract\GameSessionScreenlessInterface;
use App\Core\Game\Entity\Game;
use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;

/**
 * Le point d'entrée générique de `GameSessionScreenlessInterface` : la forme de `GameSessionConcedeService`, le Core
 * itère sur les implémentations taguées et demande à chacune si elle supporte ce jeu. Il ne dit **que** si l'écran de
 * création s'offre ; démarrer une partie reste la question de `GameSessionService::supports()`.
 */
final readonly class GameSessionScreenService
{
    /**
     * @param iterable<GameSessionScreenlessInterface> $screenless un par jeu dont les parties n'ont pas encore
     *                                                             d'écran, tagué par l'`AutoconfigureTag` du contrat
     */
    public function __construct(
        #[AutowireIterator('app.game_session_screenless')]
        private iterable $screenless,
    ) {
    }

    /** Vrai sauf quand un plugin dit que les parties de ce jeu n'ont pas encore d'écran — sans fournisseur, vrai. */
    public function hasScreen(Game $game): bool
    {
        foreach ($this->screenless as $provider) {
            if ($provider->supports($game)) {
                return false;
            }
        }

        return true;
    }
}
