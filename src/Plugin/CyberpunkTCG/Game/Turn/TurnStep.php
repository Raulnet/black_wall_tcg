<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Turn;

use App\Plugin\CyberpunkTCG\Game\Engine\ImposedStep;
use App\Plugin\CyberpunkTCG\Game\State\PhaseStep;

/**
 * The imposed steps of the turn — cyberpunk E8/2.6, the Start Phase (8.6), one per thing the screen animates
 * (`cp-anim-kit.html`, B2 « début du tour, roll in »). Each cites the rules it applies.
 *
 * - `check_seven_gigs` (1.11.1, 8.6.1, 1.10, 1.10.1) — the turn begun: the turns begun with both fixer areas empty
 *   counted, then seven Gigs or more in the turn player's Gig area win. B2 2.2.
 * - `start_of_turn_effects` (8.6.2) — the effects « until your next turn » end (8.6.2.1, E8/2.15), then the lines
 *   « At the start of your turn » of the turn player's pieces in play become pending (8.6.2.2, E8/2.18). B2 has no
 *   beat for it.
 * - `ready` (8.6.3, 7.7.4) — every spent card of the turn player's Legends area, field and Eddies area readied, but
 *   on turn 1 the two Legends of 7.7.4. B2 2.5.
 * - `draw` (8.6.4, 8.6.4.1, 1.14) — one card from the top of the deck, or the loss on an empty deck; then, a Gig left
 *   in the fixer area, the turn player is asked to roll one in (8.6.5.1). B2 2.7, then the request of 2.8.
 * - `open_main_phase` (8.8) — after the « roll in » answered (8.6.5.2, 8.6.5.3, `RollIn`) or an empty fixer area, the
 *   Main Phase begins and its request is open. B2 2.11.
 *
 * The steps of an attack (E8/2.9, B6, B7, B8 — [`AttackSteps`](AttackSteps.php)), in the Main Phase, leaving no
 * `phaseStep` (the attack's own step is `Attack::$step`):
 *
 * - `open_react_step` (9.6, 9.7) — the attack declared goes on to the React Step, the defending player asked. B6
 *   « React Step ».
 * - `fight` (9.16, 11.4, 11.6, 9.17, 9.24) — the powers compared, the losers defeated, the attack over. B6 « clash »,
 *   « destroy ».
 * - `open_steal_step` (9.20, 9.20.1) — the number of Gigs to steal read, the attacking player asked. B8 « Steal Step ».
 * - `steal` (11.5.1.6, 9.20.2, 9.24, 1.11, 1.13) — the dice chosen moved together, the attack over, or the game won in
 *   overtime. B8 « dieMove ».
 *
 * The steps of the End of Turn check (8.1.1, E8/2.10, B10 — [`EndOfTurnSteps`](EndOfTurnSteps.php#la-fin-du-tour)),
 * after `pass_turn` (8.9):
 *
 * - `end_of_turn_triggers` (8.16, 8.16.1) — taken only when a trigger is due at the end of this turn: the triggers
 *   written in words of the turn player's pieces (« At the end of your turn », E8/2.18) and those effects created
 *   (E8/2.17), all pending at once (10.16.2), resolved before the next step (contract 1.8).
 * - `end_of_turn_effects` (8.16, 8.16.2) — the effects of « this turn » end (E8/2.15), the created triggers whose
 *   moment cannot come lapse. B10 2.13, 2.14.
 * - `lose_lag` (11.3.2) — every Unit of both fields loses the Lag. B10 2.15.
 * - `reset_turn_actions` (8.11.1, 11.12.1.1, 11.14.2) — the card sold this turn turned face down (ADR 0667), the sale
 *   and the call of both seats available again.
 * - `begin_overtime` (8.17, 1.11.1, 1.11.2) — only when two turns in a row began with both fixer areas empty and
 *   overtime has not begun: it begins, and seven Gigs already there win.
 * - `begin_turn` (8.18) — the Rival's turn begins, in its Start Phase with no step taken. B10 2.17.
 *
 * Turn 1 begins by `begin_first_turn` (8.2.1), every later turn by `begin_turn`, both writing the turn, the active seat
 * and the Start Phase with no step taken ([`StartPhaseSteps`](StartPhaseSteps.php)).
 */
enum TurnStep: string implements ImposedStep
{
    case CheckSevenGigs = 'check_seven_gigs';
    case StartOfTurnEffects = 'start_of_turn_effects';
    case Ready = 'ready';
    case Draw = 'draw';
    case OpenMainPhase = 'open_main_phase';
    case OpenReactStep = 'open_react_step';
    case Fight = 'fight';
    case OpenStealStep = 'open_steal_step';
    case Steal = 'steal';
    case EndOfTurnTriggers = 'end_of_turn_triggers';
    case EndOfTurnEffects = 'end_of_turn_effects';
    case LoseLag = 'lose_lag';
    case ResetTurnActions = 'reset_turn_actions';
    case BeginOvertime = 'begin_overtime';
    case BeginTurn = 'begin_turn';

    public function rules(): array
    {
        return match ($this) {
            self::CheckSevenGigs => ['1.11.1', '8.6.1', '1.10', '1.10.1'],
            self::StartOfTurnEffects => ['8.6.2'],
            self::Ready => ['8.6.3', '7.7.4'],
            self::Draw => ['8.6.4', '8.6.4.1', '1.14'],
            self::OpenMainPhase => ['8.8'],
            self::OpenReactStep => ['9.6', '9.7'],
            self::Fight => ['9.16', '11.4', '11.6', '9.17', '9.24'],
            self::OpenStealStep => ['9.20', '9.20.1'],
            self::Steal => ['11.5.1.6', '9.20.2', '9.24', '1.11', '1.13'],
            self::EndOfTurnTriggers => ['8.16', '8.16.1'],
            self::EndOfTurnEffects => ['8.16', '8.16.1', '8.16.2'],
            self::LoseLag => ['11.3.2'],
            self::ResetTurnActions => ['8.11.1', '11.12.1.1', '11.14.2'],
            self::BeginOvertime => ['8.17', '1.11.1', '1.11.2'],
            self::BeginTurn => ['8.18'],
        };
    }

    /** What the state keeps of this step once taken (`GameState::$phaseStep`): `null` when a phase begins with it. */
    public function leaves(): ?PhaseStep
    {
        return PhaseStep::tryFrom($this->value);
    }
}
