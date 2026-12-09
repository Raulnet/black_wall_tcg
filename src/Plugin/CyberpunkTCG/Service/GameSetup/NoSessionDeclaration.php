<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Service\GameSetup;

use App\Core\Session\Entity\GameSession;
use App\Plugin\CyberpunkTCG\Game\Declared\Declaration;

/**
 * No declaration is stored anywhere yet ([the branching point](CyberpunkSessionDeclarations.php#le-branchement)): a
 * session without a seed is refused when it advances, until the fiche 4.5 stores one.
 */
final readonly class NoSessionDeclaration implements CyberpunkSessionDeclarations
{
    public function declarationOf(GameSession $session): ?Declaration
    {
        return null;
    }
}
