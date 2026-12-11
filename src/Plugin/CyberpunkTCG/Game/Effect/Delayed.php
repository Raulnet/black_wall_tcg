<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Effect;

use App\Plugin\CyberpunkTCG\Game\State\Effect\DelayedTiming;
use App\Plugin\CyberpunkTCG\Game\State\Effect\DelayedTrigger;
use App\Plugin\CyberpunkTCG\Game\State\Effect\EffectInstance;
use App\Plugin\CyberpunkTCG\Game\State\GameState;

/**
 * <a id="les-declencheurs-crees"></a>
 * The triggers effects created, at the end of a turn — cyberpunk E8/2.17, 8.16.1, 10.16.1.
 *
 * - **They fire** at `end_of_turn_effects` (8.16.1, before 8.16.2 ends the effects of « this turn »): « at the end of
 *   this turn » at the end of the turn it was created in, « at the end of your turn » at the end of its controller's
 *   turn. Each becomes [an effect](../State/Effect/EffectInstance.php) of its controller, its `node` the place of the
 *   `delayed` node, its `bound` what the effect that created it bound — in the order they were created, pending like
 *   any other (10.13, 10.12) — and leaves `effects.delayed`: it fires once.
 * - **They lapse** without firing once their deadline has passed: « the next time … this turn » at the end of that
 *   turn — none is created yet, its event being the fiche 2.18's —, and any trigger whose moment cannot come any more.
 */
final class Delayed
{
    /**
     * The triggers whose moment is the end of this turn, made pending.
     *
     * @return array{GameState, list<array<string, mixed>>} the state, and each trigger fired with the effect it brings
     */
    public static function fired(GameState $state): array
    {
        $seat = (int) $state->activeSeat;
        $effects = $state->effects;
        $sequence = $effects->sequence;
        $pending = $effects->pending;
        $kept = [];
        $fired = [];
        foreach ($effects->delayed as $trigger) {
            if (!self::due($trigger, $state->turn, $seat)) {
                $kept[] = $trigger;
                continue;
            }
            $pending[] = new EffectInstance(
                ++$sequence,
                $trigger->controller,
                $trigger->source,
                $trigger->line,
                null,
                $trigger->at,
                $trigger->bound,
            );
            $fired[] = [...self::named($trigger), 'effect' => $sequence];
        }
        if ([] === $fired) {
            return [$state, []];
        }

        $effects = $effects->queued($pending, $effects->resolving, $sequence)->withDelayed($kept);

        return [$state->withEffects($effects), $fired];
    }

    /**
     * The triggers whose moment can no longer come, once the turn ends: gone, without firing.
     *
     * @return array{GameState, list<array<string, mixed>>}
     */
    public static function lapsed(GameState $state): array
    {
        $kept = [];
        $lapsed = [];
        foreach ($state->effects->delayed as $trigger) {
            $last = $trigger->turn + $trigger->timing->turnsAtMost();
            if ($state->turn >= $last) {
                $lapsed[] = self::named($trigger);
                continue;
            }
            $kept[] = $trigger;
        }
        if ([] === $lapsed) {
            return [$state, []];
        }

        return [$state->withEffects($state->effects->withDelayed($kept)), $lapsed];
    }

    private static function due(DelayedTrigger $trigger, int $turn, int $seat): bool
    {
        return match ($trigger->timing) {
            DelayedTiming::EndOfThisTurn => $trigger->turn === $turn,
            DelayedTiming::EndOfYourTurn => $trigger->controller === $seat,
            DelayedTiming::NextTimeThisTurn => false,
        };
    }

    /** @return array{card: string, printed: string, at: string, timing: string, controller: int} */
    private static function named(DelayedTrigger $trigger): array
    {
        return [
            'card' => $trigger->source->id,
            'printed' => $trigger->source->card,
            'at' => $trigger->at,
            'timing' => $trigger->timing->value,
            'controller' => $trigger->controller,
        ];
    }
}
