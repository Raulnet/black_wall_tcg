<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Service\GameSetup\Step;

use App\Plugin\OnePieceCardGame\Game\Battle\CurrentPower;
use App\Plugin\OnePieceCardGame\Game\Card\CompiledTexts;
use App\Plugin\OnePieceCardGame\Game\State\BattleStep;
use App\Plugin\OnePieceCardGame\Game\State\GameState;

/**
 * <a id="etape"></a>
 * **The battle's step crossed** (one-piece E5/5.2.2, ADR 0477): an imposed rank that starts at the Attack step
 * (7.1.1) or the Block step (7.1.2) and comes to rest at the Block step or the Counter step (7.1.3) — the same attacker,
 * the same target — serves `battle_step {step, from}`: the step reached and the step left, both read in the two states.
 * A rank from the Attack step to the Counter step crossed the Block step without a request (no `[Bloqueur]` to offer):
 * one move, the step reached.
 *
 * <a id="reste"></a>
 * **What else the rank did** is said by the readers that say it elsewhere, between the state before with the battle
 * of the state after (`$crossed`, the step reached and nothing else) and the state after: the effects at work in it —
 * one that opens, one that closes, one that leaves its outcome, the cards and the values it moves
 * ([`EffectCards`](EffectCards.php#en-entier)) — or the request posed alone ([`RequestSteps`](RequestSteps.php#demande)).
 * Their moves come first, `battle_step` last: an `[En attaquant]`, an `[Attaque adverse]` or a « when … attacks »
 * opens at the Attack step (7.1.1.3), an effect waiting at the Block step resolves there, and the step reached is
 * where the rank comes to rest. The `effect` moves are placed by `StepMoves` as everywhere ([`EffectSteps`](
 * EffectSteps.php#ordre)). Anything neither says leaves the rank `partial`.
 *
 * A rank that reaches the Damage step or the End of the battle is not this one: `DamageSteps` serves it, the steps it
 * crosses writing no move (ADR 0430). The change of step writes no journal line.
 */
final class BattleStepSteps
{
    private const array LEFT = [BattleStep::Attack, BattleStep::Block];

    private const array REACHED = [BattleStep::Block, BattleStep::Counter];

    /** @return list<StepMove>|null [above](#reste), null for a rank that is not a step of the battle crossed */
    public static function imposed(
        GameState $before,
        GameState $after,
        ?CompiledTexts $texts,
        ?CurrentPower $power = null,
    ): ?array {
        [$was, $is] = [$before->battle, $after->battle];
        if (null === $was || null === $is || $was->step === $is->step || !in_array($was->step, self::LEFT, true)
            || !in_array($is->step, self::REACHED, true) || $was->attacker !== $is->attacker
            || $was->target !== $is->target) {
            return null;
        }
        $crossed = $before->withBattle($is);
        $rest = EffectCards::imposed($crossed, $after, $texts, $power) ?? RequestSteps::imposed($crossed, $after);
        if (null === $rest) {
            return null;
        }

        return [...$rest, StepMove::plain(StepMoveKind::BattleStep, [
            'step' => $is->step->value,
            'from' => $was->step->value,
        ])];
    }
}
