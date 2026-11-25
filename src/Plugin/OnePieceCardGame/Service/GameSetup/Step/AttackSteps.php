<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Service\GameSetup\Step;

use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\Phase;

/**
 * The two facts of an attack (7.1.1.1, 7.1.1.2, one-piece E5/4.13) — read in the two states, never in the engine. The
 * engine keeps two facts and two ranks (`Battle/BattleApplier`, « d'abord », « puis »): each is served on its own.
 *
 * <a id="declarer"></a>
 * **The fact `declare_attack`** (7.1.1.1) serves ONE move, `rest {seat, cards}`: the attacker, rested in its Leader or
 * Character area — the counterpart of `ready` (E5/4.8), a batch of one. The two states must read as a declaration: no
 * battle before, a battle after whose target is not chosen yet; the card is the battle's attacker. Its orientation is
 * checked by `StepTally`; anything else that moved makes the step `partial`.
 *
 * <a id="viser"></a>
 * **The fact `choose_attack_target`** (7.1.1.2) serves ONE move, `attack {attacker, target}`: the attack aims at this
 * card. Both are cards of the field, public — served by identity to every reader. The two states must read as an aim:
 * the same attacker before and after, no target before, one after; `StepTally` checks that the target the moves say is
 * the battle's target in the state after. What follows the target — a `[When Attacking]` effect, an effect « when your
 * opponent attacks », the Block step — is written by the following ranks, which stay `partial`.
 */
final class AttackSteps
{
    /** @return list<StepMove>|null the moves of a fact of an attack, null when the two states are not it */
    public static function fact(GameState $before, GameState $after, StepFact $fact): ?array
    {
        if (Phase::Main !== $before->phase || Phase::Main !== $after->phase || $after->turn !== $before->turn
            || $fact->seat !== $before->activeSeat) {
            return null;
        }

        return match ($fact->kind) {
            'declare_attack' => self::declared($before, $after, $fact->seat),
            'choose_attack_target' => self::aimed($before, $after),
            default => null,
        };
    }

    /** @return list<StepMove>|null [above](#declarer) */
    private static function declared(GameState $before, GameState $after, int $seat): ?array
    {
        $battle = $after->battle;
        if (null !== $before->battle || null === $battle || null !== $battle->target) {
            return null;
        }

        return [StepMove::plain(StepMoveKind::Rest, ['seat' => $seat, 'cards' => [$battle->attacker]])];
    }

    /** @return list<StepMove>|null [above](#viser) */
    private static function aimed(GameState $before, GameState $after): ?array
    {
        [$was, $is] = [$before->battle, $after->battle];
        if (null === $was || null !== $was->target || null === $is?->target || $is->attacker !== $was->attacker) {
            return null;
        }

        return [StepMove::plain(StepMoveKind::Attack, ['attacker' => $is->attacker, 'target' => $is->target])];
    }
}
