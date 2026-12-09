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
 * `null` before the first step of a phase, and in a phase that takes no imposed step (the Main Phase). The End of
 * Turn check (fiche 2.10) adds its own values here.
 */
enum PhaseStep: string
{
    case CheckSevenGigs = 'check_seven_gigs';
    case StartOfTurnEffects = 'start_of_turn_effects';
    case Ready = 'ready';
    case Draw = 'draw';

    /** The phase this step belongs to. */
    public function phase(): Phase
    {
        return Phase::Start;
    }
}
