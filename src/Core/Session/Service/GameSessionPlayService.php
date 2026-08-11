<?php

declare(strict_types=1);

namespace App\Core\Session\Service;

use App\Core\Contract\GameSessionPlayInterface;
use App\Core\Game\Entity\Game;
use App\Core\Session\AdvancedStep;
use App\Core\Session\Entity\GameSession;
use App\Core\Session\Entity\GameSnapshot;
use App\Core\Session\Exception\UnsupportedGameSessionException;
use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;

/**
 * Le point d'entrée générique de la **lecture** et de l'**action** sur une partie en cours.
 *
 * Même forme que `GameSessionService`, `DeckAnalyseService` et `GameSessionGuard`, et pour la
 * troisième fois la même raison : le Core ne nomme aucun jeu, il itère sur les implémentations
 * taguées et demande à chacune si elle supporte celui-ci. Ajouter un jeu, c'est ajouter une
 * implémentation ; aucune ligne d'ici ne bouge.
 *
 * Il ne fait **rien d'autre**. Pas de masquage, pas de validation d'action, pas de valeur par
 * défaut : les trois supposent de savoir ce qu'est une partie dans ce jeu-là.
 */
final readonly class GameSessionPlayService
{
    /**
     * @param iterable<GameSessionPlayInterface> $plays un par jeu, tagué par l'`AutoconfigureTag`
     *                                                  de l'interface
     */
    public function __construct(
        #[AutowireIterator('app.game_session_play')]
        private iterable $plays,
    ) {
    }

    /**
     * @return array<string, mixed>
     *
     * @throws UnsupportedGameSessionException
     */
    public function project(GameSession $session, GameSnapshot $snapshot, ?int $forSeat = null): array
    {
        return $this->playFor($this->gameOf($session))->project($session, $snapshot, $forSeat);
    }

    /**
     * @throws UnsupportedGameSessionException
     * @throws \App\Core\Session\Exception\SessionActionRefusedException
     */
    public function apply(GameSession $session, string $actionId, int $bySeat): GameSnapshot
    {
        return $this->playFor($this->gameOf($session))->apply($session, $actionId, $bySeat);
    }

    /**
     * Fait avancer la partie d'un pas — un seul, cf. `GameSessionPlayInterface::advance()`.
     *
     * @throws UnsupportedGameSessionException
     * @throws \App\Core\Session\Exception\SessionActionRefusedException
     */
    public function advance(GameSession $session): ?AdvancedStep
    {
        return $this->playFor($this->gameOf($session))->advance($session);
    }

    /**
     * Vrai quand ce jeu sait rendre une partie jouable.
     *
     * La question a un sens réel, comme pour le montage : deux des trois jeux chargés n'ont qu'un
     * règlement, et un écran qui leur afficherait un plateau mentirait.
     */
    public function supports(Game $game): bool
    {
        foreach ($this->plays as $play) {
            if ($play->supports($game)) {
                return true;
            }
        }

        return false;
    }

    /** @throws UnsupportedGameSessionException */
    private function gameOf(GameSession $session): Game
    {
        $game = $session->getGame();
        if ($game === null) {
            throw new UnsupportedGameSessionException('This session is attached to no game.');
        }

        return $game;
    }

    /** @throws UnsupportedGameSessionException */
    private function playFor(Game $game): GameSessionPlayInterface
    {
        foreach ($this->plays as $play) {
            if ($play->supports($game)) {
                return $play;
            }
        }

        throw new UnsupportedGameSessionException(sprintf(
            'No plugin can play a game of "%s".',
            (string) $game->getSlug(),
        ));
    }
}
