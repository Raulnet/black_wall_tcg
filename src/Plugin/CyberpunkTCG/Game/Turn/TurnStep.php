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
 * - `start_of_turn_effects` (8.6.2) — no effect resolves at the palier B (ADR 0692): a step without effect, named so
 *   that the palier C has its place. B2 has no beat for it.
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
 * The beginning of the turn itself is not one of them: turn 1 begins by `begin_first_turn` (8.2.1), the next turns
 * by the End of Turn check (8.18, fiche 2.10), both writing the turn, the active seat and the Start Phase with no step
 * taken ([`StartPhaseSteps`](StartPhaseSteps.php)).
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
        };
    }

    /** What the state keeps of this step once taken (`GameState::$phaseStep`): `null` when a phase begins with it. */
    public function leaves(): ?PhaseStep
    {
        return PhaseStep::tryFrom($this->value);
    }
}
