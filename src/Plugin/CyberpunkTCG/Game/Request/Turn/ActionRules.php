<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Request\Turn;

use App\Plugin\CyberpunkTCG\Game\Request\ActionKind;
use App\Plugin\CyberpunkTCG\Game\Request\ActionVerdict;
use App\Plugin\CyberpunkTCG\Game\Request\LegalAction;
use App\Plugin\CyberpunkTCG\Game\State\GameState;

/**
 * The rules of some kinds of action of the turn, read from a state — cyberpunk E8/1.5.
 *
 * <a id="une-seule-definition"></a>
 * **One definition of legal, two uses**: `candidates()` names every action of these kinds the seat could send about
 * the pieces it sees, legal or not; `refusal()` is null exactly when the action is legal, and otherwise the FIRST
 * condition that fails, with its rule and its reason. The offer is the candidates without a refusal; the refusal of an
 * action outside the offer is the same function (`Offer::judge()`), so the offer and its refusals cannot disagree.
 */
interface ActionRules
{
    /** @return list<ActionKind> the kinds these rules judge */
    public function kinds(): array;

    /** @return list<LegalAction> every action of these kinds `$seat` could name at `$state`, legal or not */
    public function candidates(GameState $state, int $seat): array;

    /** Null when `$seat` may take `$action` at `$state`; else the refusal, its rule and its reason. */
    public function refusal(GameState $state, int $seat, LegalAction $action): ?ActionVerdict;
}
