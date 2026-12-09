<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Service\GameSetup;

use App\Core\Session\Entity\GameSession;
use App\Plugin\CyberpunkTCG\Entity\CyberpunkDeclarationRow;
use App\Plugin\CyberpunkTCG\Game\Declared\Declaration;
use App\Plugin\CyberpunkTCG\Game\State\GameState;
use App\Plugin\CyberpunkTCG\Game\State\GameStateVersion;
use App\Plugin\CyberpunkTCG\Repository\CyberpunkDeclarationRowRepository;

/**
 * The declaration of a seedless session, read from its line (`Entity/CyberpunkDeclarationRow`, cyberpunk E8/4.5) —
 * [the branching point](CyberpunkSessionDeclarations.php#le-branchement). Read in any environment: the server of the
 * e2e plays in `dev` a session the copy door wrote. Only a session without a seed is looked for; one with no line
 * answers `null`, which the arbiter refuses (`undeclared`).
 */
final readonly class CyberpunkStoredDeclarations implements CyberpunkSessionDeclarations
{
    public function __construct(private CyberpunkDeclarationRowRepository $rows)
    {
    }

    public function declarationOf(GameSession $session): ?Declaration
    {
        $row = $this->row($session);

        return null === $row ? null : Declaration::fromArray($row->getDeclaration());
    }

    public function originOf(GameSession $session): ?GameState
    {
        $origin = $this->row($session)?->getOrigin();

        return null === $origin ? null : GameStateVersion::read($origin['schemaVersion'], $origin['state']);
    }

    private function row(GameSession $session): ?CyberpunkDeclarationRow
    {
        if (null === $session->getId() || null !== $session->getRngSeed()) {
            return null;
        }

        return $this->rows->findOfSession($session);
    }
}
