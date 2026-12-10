<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Ability;

/**
 * <a id="dimensions"></a>
 * What a line of ability can carry that the engine must know how to execute — cyberpunk E8/1.6, the axes of
 * {@see Capability} and of the engine's register (`Coverage\EngineCoverage`). Each value is an identifier of the
 * CardAst, never a card:
 *
 * - `genre` — the genre of the line (`triggered`, `program_effect`, …, {@see LineGenre});
 * - `trigger` — a keyword trigger (`play`, `attack`, `call`, `defeated`) or the timing of a trigger written in words
 *   (`when`, `first_time_each_turn`, `end_of_your_turn`, …), an effect's `delayed` included;
 * - `event` — a verb of the event a trigger or a condition awaits (`steal`, `win_fight`, …);
 * - `keyword` — a keyword effect the line carries alone (`blocker`, `go_solo`, `adrenaline`), and `quick` (11.30);
 * - `node` — a node that is not an instruction: `choice` (10.31), `delayed`;
 * - `condition` — the test of a condition (`control`, `compare`, `is`, …);
 * - `verb` — the verb of an instruction (`draw`, `defeat`, …), cost changes included;
 * - `duration` — the duration of an instruction (`this_turn`, …, 10.23) or its `while`.
 */
enum Dimension: string
{
    case Genre = 'genre';
    case Trigger = 'trigger';
    case Event = 'event';
    case Keyword = 'keyword';
    case Node = 'node';
    case Condition = 'condition';
    case Verb = 'verb';
    case Duration = 'duration';
}
