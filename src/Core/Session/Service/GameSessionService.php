<?php

declare(strict_types=1);

namespace App\Core\Session\Service;

use App\Core\Contract\GameSessionSetupInterface;
use App\Core\Game\Entity\Game;
use App\Core\Session\Exception\UnsupportedGameSessionException;
use App\Core\Session\SeatBehaviour;
use App\Core\Session\SeatRequest;
use App\Core\Session\StartedSession;
use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;

/**
 * Le point d'entrée générique du démarrage d'une partie : il trouve le plugin qui possède le
 * jeu et lui passe la main.
 *
 * Même forme que `DeckAnalyseService` et pour la même raison — le Core ne nomme aucun jeu, il
 * itère sur les implémentations taguées et demande à chacune si elle supporte celui-ci. Ajouter
 * un jeu, c'est ajouter une implémentation ; aucune ligne d'ici ne bouge.
 *
 * Il ne fait **rien d'autre**. Pas de transaction, pas de validation de sièges, pas de valeur
 * par défaut : ces trois choses supposent de savoir ce qu'est une partie dans ce jeu-là.
 */
final readonly class GameSessionService
{
    /**
     * @param iterable<GameSessionSetupInterface> $setups un par jeu, tagué par
     *                                                    l'`AutoconfigureTag` de l'interface
     */
    public function __construct(
        #[AutowireIterator('app.game_session_setup')]
        private iterable $setups,
    ) {
    }

    /**
     * @param array<int, SeatRequest> $seats
     *
     * @throws UnsupportedGameSessionException
     * @throws \App\Core\Session\Exception\SessionSetupRefusedException
     */
    public function start(Game $game, array $seats, int $seed, string $matchId): StartedSession
    {
        return $this->setupFor($game)->start($game, $seats, $seed, $matchId);
    }

    /**
     * Les comportements qu'un siège CPU peut recevoir dans ce jeu.
     *
     * @return list<SeatBehaviour>
     *
     * @throws UnsupportedGameSessionException
     */
    public function seatBehaviours(Game $game): array
    {
        return $this->setupFor($game)->seatBehaviours();
    }

    /**
     * Le comportement qu'un siège CPU de ce jeu reçoit quand l'appelant n'en nomme pas.
     *
     * @throws UnsupportedGameSessionException
     */
    public function defaultSeatBehaviour(Game $game): string
    {
        return $this->setupFor($game)->defaultSeatBehaviour();
    }

    /**
     * Vrai quand ce jeu sait démarrer une partie.
     *
     * La question a un sens réel ici et n'est pas une précaution : deux des trois jeux chargés
     * n'ont qu'un règlement, aucun code, et un écran qui leur proposerait un bouton « jouer »
     * mentirait. Un jeu sans implémentation n'est pas une erreur, c'est un jeu en attente.
     */
    public function supports(Game $game): bool
    {
        foreach ($this->setups as $setup) {
            if ($setup->supports($game)) {
                return true;
            }
        }

        return false;
    }

    /** @throws UnsupportedGameSessionException */
    private function setupFor(Game $game): GameSessionSetupInterface
    {
        foreach ($this->setups as $setup) {
            if ($setup->supports($game)) {
                return $setup;
            }
        }

        throw new UnsupportedGameSessionException(sprintf(
            'No plugin can start a game of "%s".',
            (string) $game->getSlug(),
        ));
    }
}
