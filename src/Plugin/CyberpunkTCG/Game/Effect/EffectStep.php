<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Effect;

use App\Plugin\CyberpunkTCG\Game\Engine\ImposedStep;

/**
 * <a id="les-pas"></a>
 * The imposed steps of the effects — cyberpunk E8/2.12, taken one at a time by `/advance` and a declared game, before
 * any step of the phase while an effect is pending or resolving (10.11.1), and leaving no `phaseStep`. Each cites the
 * rules it applies; the kit (`cp-anim-kit.html`, B6) animates `A.pending()` then `A.resolvePending()`.
 *
 * - `ask_effect_order` (10.12, 10.13) — the seat whose effects come first has several pending: `order_effects` is
 *   asked. One alone resolves without a request.
 * - `open_effect` (10.11.3, 10.2, 10.16.1.1) — the one pending effect of that seat starts resolving
 *   (`effects.resolving`), its head condition checked now: false, it does nothing (10.3.3).
 * - `open_replacement` (10.24, 10.25, 10.28) — an action meets a replacement (E8/2.21): it resolves first, in its
 *   place, the gesture or the instruction that would do the action waiting; `revealed.action` is that action.
 * - `ask_replacement_order` (10.28, 10.28.1, 10.28.2) — an action meets several replacements of the same kind
 *   (E8/2.23.4): `order_replacements` is asked of the affected player, the replacement chosen opening next.
 * - `ask_choice` (2.1.1, 10.31, 10.31.2, 10.31.3) — the next instruction needs a choice first: `optional_effect`,
 *   `choose_number`, `choose_targets` asked, the answer resuming it.
 * - `resolve_instruction` (10.2, 10.2.1, 10.3.3, 10.6, 10.7) — the next instruction done, or passed over: its condition
 *   false, its link unmet, no legal choice.
 * - `finish_effect` (10.11.3, 10.2.5) — no instruction left: the effect stops resolving.
 * - `resume_main_phase` (10.11.1, 8.10) — nothing pending any more in the Main Phase: its request is open again.
 * - `resume_react_step` (9.11, 9.7) — nothing pending any more in a React Step (a {CALL} of a Legend called as a
 *   reaction, E8/2.13): the defending player's `react` is open again.
 */
enum EffectStep: string implements ImposedStep
{
    case AskEffectOrder = 'ask_effect_order';
    case OpenEffect = 'open_effect';
    case OpenReplacement = 'open_replacement';
    case AskReplacementOrder = 'ask_replacement_order';
    case AskChoice = 'ask_choice';
    case ResolveInstruction = 'resolve_instruction';
    case FinishEffect = 'finish_effect';
    case ResumeMainPhase = 'resume_main_phase';
    case ResumeReactStep = 'resume_react_step';

    public function rules(): array
    {
        return match ($this) {
            self::AskEffectOrder => ['10.12', '10.13'],
            self::OpenEffect => ['10.11.3', '10.2', '10.16.1.1'],
            self::OpenReplacement => ['10.24', '10.25', '10.28'],
            self::AskReplacementOrder => ['10.28', '10.28.1', '10.28.2'],
            self::AskChoice => ['2.1.1', '10.31', '10.31.2', '10.31.3'],
            self::ResolveInstruction => ['10.2', '10.2.1', '10.3.3', '10.6', '10.7'],
            self::FinishEffect => ['10.11.3', '10.2.5'],
            self::ResumeMainPhase => ['10.11.1', '8.10'],
            self::ResumeReactStep => ['9.11', '9.7'],
        };
    }
}
