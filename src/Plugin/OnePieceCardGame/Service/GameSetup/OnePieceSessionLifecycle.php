<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Service\GameSetup;

use App\Core\Contract\GameSessionLifecycleInterface;
use App\Core\Game\Entity\Game;
use App\Core\Session\Entity\GameSession;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\GameStateVersion;
use App\Plugin\OnePieceCardGame\OnePieceGame;
use App\Repository\GameSnapshotRepository;

/**
 * The lifecycle of a One Piece game, as far as the routes need it to answer (one-piece E5/4.4): the two questions the
 * Core's workflow asks before it crosses `begin_play` and `conclude`, read on the LAST snapshot in the database.
 *
 * - **The game begins with its first turn** (5.2.1.8, « Le premier joueur lance la partie en commençant son tour »):
 *   while the state is at turn 0, the setup of 5.2.1 is not over.
 * - **It is over with its outcome** (1.2.1): a defeat, a double defeat or a concession written in the state.
 *
 * A guard answers, it does not act: it reads, writes nothing, plays nothing (`GameSessionLifecycleInterface`).
 */
final readonly class OnePieceSessionLifecycle implements GameSessionLifecycleInterface
{
    public function __construct(private GameSnapshotRepository $snapshots)
    {
    }

    public function supports(Game $game): bool
    {
        return OnePieceGame::SLUG === $game->getSlug();
    }

    public function blockersToBeginPlay(GameSession $session): array
    {
        $state = $this->latest($session);
        if (null === $state) {
            return ['This session has no state.'];
        }

        return 0 === $state->turn ? ['The setup is not over: no turn has begun (5.2.1.8).'] : [];
    }

    public function blockersToConclude(GameSession $session): array
    {
        $state = $this->latest($session);
        if (null === $state) {
            return ['This session has no state.'];
        }

        return null === $state->outcome ? ['The game is not over: no player has won nor lost (1.2.1).'] : [];
    }

    private function latest(GameSession $session): ?GameState
    {
        $snapshot = $this->snapshots->findLatest($session);

        return null === $snapshot ? null : GameStateVersion::read($snapshot->getSchemaVersion(), $snapshot->getState());
    }
}
