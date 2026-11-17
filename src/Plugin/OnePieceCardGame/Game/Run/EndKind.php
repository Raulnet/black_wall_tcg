<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Run;

use App\Plugin\OnePieceCardGame\Game\Draft;

/**
 * How a game played by `DraftGame` stopped — four answers that never stand for one another.
 *
 * - `outcome`: the game is over, `GameState::$outcome` says who won and why (the rule processing writes it);
 * - `turn_limit`, `answer_limit`: the game did NOT end, a limit stopped it;
 * - `defect`: the engine failed — an action of its own offer refused, a request nobody can answer, a state with
 *   neither request nor end, an engine exception. A defect is never retried around.
 */
#[Draft]
enum EndKind: string
{
    case Outcome = 'outcome';
    case TurnLimit = 'turn_limit';
    case AnswerLimit = 'answer_limit';
    case Defect = 'defect';
}
