<?php

declare(strict_types=1);

namespace App\Core\Session\Service;

use App\Core\Contract\GameSessionConcedeInterface;
use App\Core\Game\Entity\Game;
use App\Core\Session\Entity\GameSession;
use App\Core\Session\Entity\GameSnapshot;
use App\Core\Session\Exception\UnsupportedGameSessionException;
use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;

/**
 * Le point d'entrée générique de la concession (`GameSessionConcedeInterface`) : la forme de
 * `GameSessionPlayService` et de `DeckChainsService`, le Core itère sur les implémentations taguées et demande à
 * chacune si elle supporte ce jeu. Il ne fait **rien d'autre** : ni garde de règle, ni état, ni journal.
 */
final readonly class GameSessionConcedeService
{
    /**
     * @param iterable<GameSessionConcedeInterface> $concessions un par jeu qui sait concéder, tagué par
     *                                                           l'`AutoconfigureTag` du contrat
     */
    public function __construct(
        #[AutowireIterator('app.game_session_concede')]
        private iterable $concessions,
    ) {
    }

    /**
     * Vrai quand ce jeu sait concéder une partie — faux est une réponse, jamais une panne
     * (`GameSessionConcedeInterface#deux-reponses`).
     */
    public function supports(Game $game): bool
    {
        return null !== $this->concessionFor($game);
    }

    /**
     * @throws UnsupportedGameSessionException                           ce jeu ne sait pas concéder
     * @throws \App\Core\Session\Exception\SessionActionRefusedException la règle du jeu refuse
     */
    public function concede(GameSession $session, int $bySeat): GameSnapshot
    {
        $game = $session->getGame() ?? throw new UnsupportedGameSessionException('This session is attached to no game.');
        $concession = $this->concessionFor($game) ?? throw new UnsupportedGameSessionException(sprintf(
            'A game of "%s" cannot be conceded.',
            (string) $game->getSlug(),
        ));

        return $concession->concede($session, $bySeat);
    }

    private function concessionFor(Game $game): ?GameSessionConcedeInterface
    {
        foreach ($this->concessions as $concession) {
            if ($concession->supports($game)) {
                return $concession;
            }
        }

        return null;
    }
}
