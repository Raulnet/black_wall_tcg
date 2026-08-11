<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Turn;

use App\Plugin\Riftbound\Game\Phase;
use App\Plugin\Riftbound\Game\Step;

/**
 * What one step of a turn actually did — the engine's answer to "and then?".
 *
 * **It describes, it does not instruct.** The screen animates from this and the journal quotes
 * from it, but neither may act on it: what is legal next comes from `outstanding()` and
 * `awaitedSeat()`, read from the state that this step produced. An outcome that told the caller
 * what to do next would be a second source of truth about the turn, drifting from the first.
 *
 * `$phase` and `$step` are where the task ran, **not where the game now sits**. A reader wants to
 * hear "the Draw Phase drew Yasuo" rather than "the Main Phase drew Yasuo", and the state that
 * comes back alongside already says where things stand now.
 */
final readonly class TurnTaskOutcome
{
    /**
     * @param string              $actionId `TurnTaskId::value`, or `pass` for rule 305
     * @param string              $rule     the rule that made this happen
     * @param int                 $seatIndex the seat it happened for — the Turn Player, always,
     *                                      until something outside a turn's own structure acts
     * @param array<string,mixed> $detail   what it did, in the shape the action returned
     * @param bool                $endsTurn whether rule 317.3 has just handed the turn over
     */
    public function __construct(
        public string $actionId,
        public string $rule,
        public int $seatIndex,
        public Phase $phase,
        public ?Step $step,
        public array $detail = [],
        public bool $endsTurn = false,
    ) {
    }
}
