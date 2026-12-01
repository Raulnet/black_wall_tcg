<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Procedure;

use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\State\CitesRule;
use App\Plugin\OnePieceCardGame\Game\State\GameState;

/**
 * A step the rules IMPOSE, with no choice — the second contract a rule fiche fills, beside `FactApplier`.
 *
 * <a id="contrat"></a>
 * Shuffling, drawing the opening hands, placing the Life, starting a turn: no seat decides them, so they are NOT
 * facts (ADR 0224: a fact is an action of a seat). They are redone, identically, after every fact by `Advance`, which
 * is what makes a replay of the facts alone rebuild them.
 *
 * - **Pure**: the result depends on the state only (and on fixed data such as the corpus); its only chance is the
 *   game's `Draws`, at the rank the state carries — the state's seed through `Chance`, or the declaration of a game
 *   without a seed (`Declared/DeclaredDraws`, ADR 0495).
 * - **It says when it applies** by returning null when the state is not the one its rule starts from. Two procedures
 *   never apply to the same state: the state, not an order of the list, says which step comes.
 * - **It moves the state forward**, so that it no longer applies to what it returns — or `Advance` would loop.
 * - **It may write the request** the step reaches (`GameState::withPending()`).
 * - **It cites the rule it writes** (`rule()`), which `RuleCitationTest` checks exists.
 */
#[Draft]
interface Procedure extends CitesRule
{
    /** The state after this step, or null when the state is not the one its rule starts from. */
    public function next(GameState $state): ?GameState;
}
