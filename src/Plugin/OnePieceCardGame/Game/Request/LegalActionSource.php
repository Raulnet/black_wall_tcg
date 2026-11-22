<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Request;

use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\LiveGame;

/**
 * THE CONTRACT a rule fiche fills (waves 2 and 3): the legal actions ONE rule offers to the request it answers.
 *
 * <a id="le-contrat"></a>
 * - **The request is written by the rule's transition**, into the state (`GameState::withPending()`), when the step
 *   it implements reaches a choice; a source never writes a state.
 * - **A source answers one request kind** and returns the actions ITS rule allows for it, in any order: the
 *   attack declaration of 7.1.1.1 and the end of the Main phase of 6.5.2.1 are two sources of `main`, written by two
 *   fiches, and neither knows the other. `LegalActionSources` takes their union.
 * - **It returns only what its rule allows**, never what it prefers (ADR 0065), and may return nothing when its rule
 *   allows nothing at this state.
 * - **It reads the live game**, not the state alone, because the `pay` gestures depend on the payment buffer
 *   (ADR 0224); every other source reads `$game->state`.
 */
#[Draft]
interface LegalActionSource
{
    /** The one request kind this source offers answers to. */
    public function answers(): RequestKind;

    /**
     * The actions this source's rule allows the asked seat at this state — a selection in an order described once, as
     * a verified answer (`Arrangement`, ADR 0310), rather than one action per permutation.
     *
     * @return list<LegalAction|Arrangement>
     */
    public function actions(LiveGame $game): array;
}
