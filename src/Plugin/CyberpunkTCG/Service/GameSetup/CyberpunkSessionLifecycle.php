<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Service\GameSetup;

use App\Core\Contract\GameSessionLifecycleInterface;
use App\Core\Game\Entity\Game;
use App\Core\Session\Entity\GameSession;
use App\Plugin\CyberpunkTCG\CyberpunkGame;
use App\Plugin\CyberpunkTCG\Game\State\GameStateVersion;
use App\Repository\GameSnapshotRepository;

/**
 * What the Core's session workflow asks a Cyberpunk game — cyberpunk E8/4.2, what the routes need to answer.
 *
 * <a id="les-gardes"></a>
 * **`begin_play`** is blocked while the latest state is at turn 0: the setup ends when the first turn begins (8.2.1),
 * which `advance()` writes, then crosses. **`conclude`** is always blocked: the engine plays the Start Phase and stops
 * at the Main Phase it does not play yet (E8/2.6), where no player can have won. Both read the latest snapshot and
 * write nothing.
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
        $snapshot = $this->snapshots->findLatest($session);
        if (null === $snapshot) {
            return ['This session has no state.'];
        }
        $state = GameStateVersion::read($snapshot->getSchemaVersion(), $snapshot->getState());

        return 0 === $state->turn ? ['The setup is not over: the first turn has not begun (8.2.1).'] : [];
    }

    public function blockersToConclude(GameSession $session): array
    {
        return ['The game is not over: the engine plays no Main Phase yet, nobody can win (cyberpunk E8/2.6).'];
    }
}
