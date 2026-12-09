<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Service\GameSetup;

use App\Core\Session\Entity\GameSession;
use App\Plugin\CyberpunkTCG\Game\Declared\Declaration;
use App\Plugin\CyberpunkTCG\Game\State\GameState;

/**
 * Where the declaration of a session without a seed is found — the branching point of a declared game in the arbiter
 * (cyberpunk E8/4.2, ADR 0665).
 *
 * <a id="le-branchement"></a>
 * A session whose origin has no seed draws from its declaration (`Referee::for($origin, $declared)`, through
 * `DeclaredGame::of()`) and its CPU seats answer what it declares (`DeclaredAnswers::next()`, `decided_by` =
 * `declared`). Its only implementation, `CyberpunkStoredDeclarations`, reads the line the fiche 4.5 persists beside
 * the session (`cyberpunk_declaration`), written by `CyberpunkDeclaredGames::start()` (the `test` environment only) or
 * by the copy door of the e2e (`CyberpunkE2eFixtures`).
 */
interface CyberpunkSessionDeclarations
{
    /** The declaration of this session, resumed at its snapshot 0, or `null` when none is stored. */
    public function declarationOf(GameSession $session): ?Declaration;

    /**
     * The origin this session's declaration is judged against when its snapshot 0 is NOT the origin — a game copied
     * at a point (cyberpunk E8/4.5); `null` otherwise, the snapshot 0 being the origin (ADR 0669).
     */
    public function originOf(GameSession $session): ?GameState;
}
