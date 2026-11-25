<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Service\GameSetup\Step;

use App\Plugin\OnePieceCardGame\Game\State\BattleStep;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\Phase;

/**
 * The fact `block` (7.1.2, one-piece E5/4.14) — read in the two states, never in the engine. The attacked seat answers
 * the `block` request of the battle's Block step, the seat that is not active.
 *
 * <a id="bloquer"></a>
 * **A blocker designated** (10.1.4.1, 7.1.2.2) serves TWO moves, in that order, by the kinds of the attack (E5/4.13):
 * `rest {seat, cards}` — the blocker rested, « en épuisant cette carte » —, then `attack {attacker, target}` — the
 * attack now aims at it, « prend la place de la carte attaquée ». The two states must read as a block: the battle at
 * its Block step before, with a target; the same attacker after, a target that changed. Both cards are of the field,
 * public: served by identity to every reader. `StepTally` checks the orientation and the target.
 *
 * <a id="ne-pas-bloquer"></a>
 * **No blocker** (« Ne pas bloquer ») serves NO move: the same attacker and the same target after, nothing else moved —
 * its line says it. The Block step skipped (no card can block, `Battle/BlockStep`) writes no fact: nothing to serve.
 *
 * What follows a block — an effect « when you block » (7.1.2.2, `[On Block]`) — is written by the following ranks,
 * which stay `partial`; while it resolves, `battle.blocked` is served as the state has it.
 */
final class BlockSteps
{
    /** @return list<StepMove>|null the moves of a `block` fact, null when the two states are not it */
    public static function fact(GameState $before, GameState $after, StepFact $fact): ?array
    {
        if ('block' !== $fact->kind || Phase::Main !== $before->phase || Phase::Main !== $after->phase
            || $after->turn !== $before->turn || null === $before->activeSeat || $fact->seat === $before->activeSeat) {
            return null;
        }
        [$was, $is] = [$before->battle, $after->battle];
        if (null === $was || BattleStep::Block !== $was->step || null === $was->target || null === $is?->target
            || $is->attacker !== $was->attacker) {
            return null;
        }
        if ($is->target === $was->target) {
            return [];
        }

        return [
            StepMove::plain(StepMoveKind::Rest, ['seat' => $fact->seat, 'cards' => [$is->target]]),
            StepMove::plain(StepMoveKind::Attack, ['attacker' => $is->attacker, 'target' => $is->target]),
        ];
    }
}
