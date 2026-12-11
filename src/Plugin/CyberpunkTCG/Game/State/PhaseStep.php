<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\State;

/**
 * The last imposed step taken in the phase under way — contract 1.3, cyberpunk E8/2.6. `GameState::$phaseStep`.
 *
 * 8.4.1 makes every action of the Start Phase mandatory and 8.6 takes them in order, but most of them leave nothing
 * the state could tell apart from their absence: a check of seven Gigs that does not win, start-of-turn effects that
 * the palier B does not resolve (ADR 0692), a Ready Step with nothing spent. The engine writes a snapshot per step and
 * resumes from the last one (fiche 4.2), so the state names the last step taken, and the next one is read from it
 * (`Turn\StartPhaseSteps`).
 *
 * - `check_seven_gigs` — 8.6.1 (1.10, 1.10.1), the turns begun with both fixer areas empty counted (1.11.1);
 * - `start_of_turn_effects` — 8.6.2, a step without effect at the palier B, named;
 * - `ready` — 8.6.3, but the two Legends of 7.7.4 on turn 1;
 * - `draw` — 8.6.4; the « roll in » of 8.6.5 is the seat's answer that follows, and leaves this value as it is.
 *
 * The End of Turn check (8.1.1, 8.16 → 8.18) — contract 1.4, cyberpunk E8/2.10 (`Turn\EndOfTurnSteps`):
 *
 * - `end_of_turn_triggers` — 8.16.1, contract 1.8 (cyberpunk E8/2.18): taken only on a turn whose end has a trigger
 *   due, its effects resolved before 8.16.2;
 * - `end_of_turn_effects` — 8.16.2, the effects of « this turn » ended;
 * - `lose_lag` — 11.3.2, every Unit of both fields loses the Lag;
 * - `reset_turn_actions` — the card sold this turn turned face down (ADR 0667), « Sell for Turn » and « Call a Legend »
 *   available again (8.11.1, 11.14.2);
 * - `begin_overtime` — 8.17, 1.11.1, 1.11.2, taken only on the turn whose end begins overtime.
 *
 * `null` before the first step of a phase, and in a phase that takes no imposed step (the Main Phase). The step that
 * begins the next turn (8.18) leaves none: it writes the Start Phase of the Rival, `null` again.
 */
enum PhaseStep: string
{
    case CheckSevenGigs = 'check_seven_gigs';
    case StartOfTurnEffects = 'start_of_turn_effects';
    case Ready = 'ready';
    case Draw = 'draw';
    case EndOfTurnTriggers = 'end_of_turn_triggers';
    case EndOfTurnEffects = 'end_of_turn_effects';
    case LoseLag = 'lose_lag';
    case ResetTurnActions = 'reset_turn_actions';
    case BeginOvertime = 'begin_overtime';

    /** The phase this step belongs to. */
    public function phase(): Phase
    {
        return match ($this) {
            self::CheckSevenGigs, self::StartOfTurnEffects, self::Ready, self::Draw => Phase::Start,
            default => Phase::End,
        };
    }
}
