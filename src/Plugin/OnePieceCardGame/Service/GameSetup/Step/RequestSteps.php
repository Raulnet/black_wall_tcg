<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Service\GameSetup\Step;

use App\Plugin\OnePieceCardGame\Game\State\GameState;

/**
 * <a id="demande"></a>
 * **The imposed rank that only poses the next request** (one-piece E5/5.2.1, ADR 0475 point 1): between its two
 * states nothing differs but `pending` — no card moved, no DON!!, no battle step, no effect, no value, no turn, no
 * phase. Nothing happened on the board, and the rank says so: it is served in full by an EMPTY list of moves, without
 * `partial`. No kind of move names the request: the request is the state's own key, served beside the moves.
 *
 * Anything else that differs — a card, a counter of the state, the battle, the resolution — and this reading gives
 * nothing: the rank is said by another reading or stays `partial`.
 */
final class RequestSteps
{
    /** @return list<StepMove>|null the empty list when only the request changed, null otherwise */
    public static function imposed(GameState $before, GameState $after): ?array
    {
        $was = $before->toArray();
        $is = $after->toArray();
        if ($was['pending'] === $is['pending']) {
            return null;
        }
        unset($was['pending'], $is['pending']);

        return $was === $is ? [] : null;
    }
}
