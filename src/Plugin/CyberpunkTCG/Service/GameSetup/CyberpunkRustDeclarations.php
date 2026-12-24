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
 * (`Entity/CyberpunkDeclarationRow`), without building the engine's `Declaration`, and how many answers a seat has given
 * since it begins. [The branching point](CyberpunkSessionDeclarations.php#le-branchement) of the PHP engine reads the
 * same line.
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
     * The rank of the seat's next declared answer: its facts [on the live line](CyberpunkFacts.php#le-journal-des-faits)
     * since the snapshot 0, where the stored declaration begins.
     */
    public function answered(GameSession $session, int $seat): int
    {
        $live = CyberpunkFacts::liveSequences($session);
        $answered = 0;
        foreach ($this->decisions->journalOf($session) as $row) {
            if (DecisionOutcome::Accepted === $row->getOutcome() && isset($live[$row->getSequence()])
                && $seat === ($row->getDetail()['fact']['seat'] ?? null)) {
                ++$answered;
            }
        }

        return $answered;
    }
}
