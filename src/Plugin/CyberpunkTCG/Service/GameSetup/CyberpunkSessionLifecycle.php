<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Service\GameSetup;

use App\Core\Contract\GameSessionLifecycleInterface;
use App\Core\Game\Entity\Game;
use App\Core\Session\Entity\GameSession;
use App\Plugin\CyberpunkTCG\CyberpunkGame;
use App\Plugin\CyberpunkTCG\Game\State\GameState;
use App\Plugin\CyberpunkTCG\Game\State\GameStateVersion;
use App\Repository\GameSnapshotRepository;

/**
 * What the Core's session workflow asks a Cyberpunk game — cyberpunk E8/4.2, what the routes need to answer.
 *
 * <a id="les-gardes"></a>
 * **`begin_play`** is blocked while the latest state is at turn 0: the setup ends when the first turn begins (8.2.1),
 * which `advance()` writes, then crosses. **`conclude`** is blocked while the latest state has no `result`: the game
 * ends at once (1.13, 1.17) on seven Gigs, an overtime win, an empty deck or a concession (E8/2.10). Both read the
 * latest snapshot and write nothing.
 */
final readonly class CyberpunkSessionLifecycle implements GameSessionLifecycleInterface
{
    public function __construct(private GameSnapshotRepository $snapshots)
    {
    }

    public function supports(Game $game): bool
    {
        return CyberpunkGame::SLUG === $game->getSlug();
    }

    public function blockersToBeginPlay(GameSession $session): array
    {
        $state = $this->latest($session);
        if (null === $state) {
            return ['This session has no state.'];
        }

        return 0 === $state->turn ? ['The setup is not over: the first turn has not begun (8.2.1).'] : [];
    }

    public function blockersToConclude(GameSession $session): array
    {
        $state = $this->latest($session);
        if (null === $state) {
            return ['This session has no state.'];
        }

        return null === $state->result ? ['The game is not over: no player has won nor lost (1.13, 1.17).'] : [];
    }

    private function latest(GameSession $session): ?GameState
    {
        $snapshot = $this->snapshots->findLatest($session);

        return null === $snapshot ? null : GameStateVersion::read($snapshot->getSchemaVersion(), $snapshot->getState());
    }
}
