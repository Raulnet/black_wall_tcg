<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\State\Effect;

/**
 * When a trigger an effect created fires (a `delayed` node of the CardAst): the ids of
 * `Resources/Dictionary/durations.json` of category `timing` that a `delayed` node carries in the corpus — « the next
 * time … this turn », « at the end of this turn », « at the end of your turn » (8.16.1). A test holds each case to be
 * an id of that category.
 */
enum DelayedTiming: string
{
    case NextTimeThisTurn = 'next_time_this_turn';
    case EndOfThisTurn = 'end_of_this_turn';
    case EndOfYourTurn = 'end_of_your_turn';

    /** The most turns after the one it was created in that it may still wait: « your » turn may be the next but one. */
    public function turnsAtMost(): int
    {
        return self::EndOfYourTurn === $this ? 2 : 0;
    }
}
