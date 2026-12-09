<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Service\GameSetup;

use App\Core\Session\Entity\GameSession;
use App\Plugin\CyberpunkTCG\Game\Declared\Declaration;

/**
 * Where the declaration of a session without a seed is found — the branching point of a declared game in the arbiter
 * (cyberpunk E8/4.2, ADR 0665).
 *
 * <a id="le-branchement"></a>
 * A session whose origin has no seed draws from its declaration (`Referee::for($origin, $declared)`, through
 * `DeclaredGame::of()`) and its CPU seats answer what it declares (`DeclaredAnswers::next()`, `decided_by` =
 * `declared`). Nothing persists a declaration yet: the fiche 4.5 stores it, behind the gate reserved to the tests, and
 * replaces the only implementation, `NoSessionDeclaration`.
 */
interface CyberpunkSessionDeclarations
{
    /** The declaration of this session, or `null` when none is stored. */
    public function declarationOf(GameSession $session): ?Declaration;
}
