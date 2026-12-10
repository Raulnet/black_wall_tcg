<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Service\GameSetup;

use App\Core\Session\Entity\GameSession;
use App\Core\Session\Exception\SessionActionRefusedException;
use App\Plugin\CyberpunkTCG\Game\Declared\DeclarationRefused;
use App\Plugin\CyberpunkTCG\Game\Declared\DeclaredAnswers;
use App\Plugin\CyberpunkTCG\Game\Declared\DeclaredGame;
use App\Plugin\CyberpunkTCG\Game\Engine\Referee;
use App\Plugin\CyberpunkTCG\Game\State\GameState;
use App\Repository\GameSnapshotRepository;

/**
 * The engine a session plays with, composed at every request from what is stored — cyberpunk E8/4.2.
 *
 * <a id="deux-sources"></a>
 * **A session with a seed** draws from it: `Referee::for($state)`, the seed being in every state (ADR 0665). **A
 * session without a seed** draws from its declaration
 * ([the branching point](CyberpunkSessionDeclarations.php#le-branchement)):
 * `DeclaredGame::of($origin, $declaration)`, the origin read from snapshot 0, gives the `Referee` and the declared
 * answers. A game copied at a point keeps its origin beside its declaration
 * ([la ligne](../../Entity/CyberpunkDeclarationRow.php#la-ligne)). A seedless session with no declaration stored is
 * refused (`undeclared`), never played from a guess. Either way the referee reads the cards of the tracked corpus
 * ([`CyberpunkCards`](CyberpunkCards.php)) for the offers of the turn (E8/2.6).
 */
final readonly class CyberpunkSessionEngine
{
    public function __construct(
        private GameSnapshotRepository $snapshots,
        private CyberpunkSessionDeclarations $declarations,
        private CyberpunkCards $cards,
    ) {
    }

    public function referee(GameSession $session, GameState $state): Referee
    {
        return null !== $state->seed
            ? Referee::for($state, null, $this->cards->reader(), $this->cards->abilities())
            : $this->declared($session)->referee;
    }

    /** The declared answers of a seedless session; `null` with a seed, whose CPU seats answer by a policy. */
    public function declaredAnswers(GameSession $session, GameState $state): ?DeclaredAnswers
    {
        return null !== $state->seed ? null : $this->declared($session)->answers;
    }

    /**
     * The origin of the session: its snapshot 0 (ADR 0669) — or, for a game copied at a point (cyberpunk E8/4.5), the
     * origin stored with its declaration, the snapshot 0 being the point.
     */
    public function origin(GameSession $session): GameState
    {
        $stored = $this->declarations->originOf($session);
        if (null !== $stored) {
            return $stored;
        }
        $snapshot = $this->snapshots->findOneBySequence($session, 0) ?? throw new SessionActionRefusedException(
            'This session has no snapshot 0.',
            'ADR 0669',
            CyberpunkRefusal::EngineDefect->value,
        );

        return CyberpunkSessionState::read($snapshot);
    }

    private function declared(GameSession $session): DeclaredGame
    {
        $declaration = $this->declarations->declarationOf($session) ?? throw new SessionActionRefusedException(
            'This session has no seed and no declaration: its draws have no source (ADR 0665).',
            'ADR 0665',
            CyberpunkRefusal::Undeclared->value,
        );
        try {
            return DeclaredGame::of(
                $this->origin($session),
                $declaration,
                $this->cards->reader(),
                $this->cards->abilities(),
            );
        } catch (DeclarationRefused $refused) {
            throw new SessionActionRefusedException(
                $refused->getMessage(),
                'ADR 0665',
                CyberpunkRefusal::DeclarationRefused->value,
            );
        }
    }
}
