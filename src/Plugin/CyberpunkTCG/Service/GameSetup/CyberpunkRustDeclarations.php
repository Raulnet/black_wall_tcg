<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Service\GameSetup;

use App\Core\Session\Entity\DecisionOutcome;
use App\Core\Session\Entity\GameSession;
use App\Core\Session\Exception\SessionActionRefusedException;
use App\Plugin\CyberpunkTCG\Repository\CyberpunkDeclarationRowRepository;
use App\Repository\SessionDecisionRepository;

/**
 * What a session without a seed sends the Rust engine — cyberpunk E12/4.4: its declaration as its line stores it
 * (`Entity/CyberpunkDeclarationRow`), and how many answers a seat has given
 * since it begins.
 *
 * <a id="le-branchement"></a>
 * **A session without a seed draws from its declaration, and its CPU seats answer what it declares** (`decided_by` =
 * `declared`, ADR 0665). The line is written beside the session by `CyberpunkDeclaredGames::start()` (the `test`
 * environment only) or by the copy door of the e2e (`CyberpunkE2eFixtures`), and read in any environment: the server of
 * the e2e plays in `dev` a session the copy door wrote. A session with neither is refused (`undeclared`), never played
 * from a guess.
 *
 * <a id="la-ligne-vivante"></a>
 * **The facts of a session are its accepted lines on the line of the latest snapshot**, in their order: walking down from
 * the latest rank, a snapshot copied by `/rollback` (`rolled_back_from`) jumps to the rank it copies, so the lines of the
 * ranks it abandoned are not facts any more. Refused lines are never facts, nor
 * [the line of a concession](CyberpunkRustDecisionRow.php#concession).
 */
final readonly class CyberpunkRustDeclarations
{
    public function __construct(
        private CyberpunkDeclarationRowRepository $rows,
        private SessionDecisionRepository $decisions,
    ) {
    }

    /**
     * @return array<string, mixed>|null `null` for a session with a seed
     *
     * @throws SessionActionRefusedException a session with neither a seed nor a declaration
     */
    public function of(GameSession $session): ?array
    {
        if (null !== $session->getRngSeed()) {
            return null;
        }

        return $this->find($session) ?? throw new SessionActionRefusedException(
            'This session has no seed and no declaration: its draws have no source (ADR 0665).',
            'ADR 0665',
            CyberpunkRefusal::Undeclared->value,
        );
    }

    /**
     * What a reading sends: a session whose declaration is not found is still read, its steps `null`.
     *
     * @return array<string, mixed>|null
     */
    public function find(GameSession $session): ?array
    {
        return null !== $session->getRngSeed() ? null : $this->rows->findOfSession($session)?->getDeclaration();
    }

    /**
     * The rank of the seat's next declared answer: its facts [on the live line](#la-ligne-vivante)
     * since the snapshot 0, where the stored declaration begins.
     */
    public function answered(GameSession $session, int $seat): int
    {
        $live = self::liveSequences($session);
        $answered = 0;
        foreach ($this->decisions->journalOf($session) as $row) {
            if (DecisionOutcome::Accepted === $row->getOutcome() && isset($live[$row->getSequence()])
                && $seat === ($row->getDetail()['fact']['seat'] ?? null)) {
                ++$answered;
            }
        }

        return $answered;
    }

    /** @return array<int, true> the ranks on the line of the latest snapshot, keyed by rank */
    private static function liveSequences(GameSession $session): array
    {
        $copied = [];
        $latest = 0;
        foreach ($session->getSnapshots() as $snapshot) {
            $copied[$snapshot->getSequence()] = $snapshot->getRolledBackFrom();
            $latest = max($latest, $snapshot->getSequence());
        }
        $live = [];
        for ($sequence = $latest; 0 < $sequence;) {
            $from = $copied[$sequence] ?? null;
            if (null !== $from) {
                $sequence = $from;
                continue;
            }
            $live[$sequence] = true;
            --$sequence;
        }

        return $live;
    }
}
