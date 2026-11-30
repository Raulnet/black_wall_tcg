<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Service\GameSetup\Step;

use App\Plugin\OnePieceCardGame\Game\State\BattleStep;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Service\GameSetup\Step\StepFact;

/**
 * The GENRE of a rank (one-piece E5/5.2), read in the two states and the fact as `StepMoves::of()` reads them, never
 * in its answer — so that a genre served in full today is the same genre tomorrow whatever the moves say of it:
 *
 * - a fact's rank: `fact:` and the kind of the fact (`fact:give_don`);
 * - an imposed rank: `imposed:` and the first of what it did, in this order — `setup` (turn 0), `turn_start`, `phase`
 *   (the phase changed in the turn), `game_over`, `battle_end` (a battle before, none after), `damage` (from the
 *   Damage step), `battle_step` (the battle's step changed), `effect` (the resolution of the effects changed),
 *   `request` (only the request changed), `other`.
 */
final class StepGenre
{
    public static function of(GameState $before, GameState $after, ?StepFact $fact): string
    {
        if (null !== $fact) {
            return 'fact:' . $fact->kind;
        }

        return 'imposed:' . self::imposed($before, $after);
    }

    private static function imposed(GameState $before, GameState $after): string
    {
        $battle = $before->battle;

        return match (true) {
            0 === $before->turn => 'setup',
            $after->turn !== $before->turn => 'turn_start',
            $after->phase !== $before->phase => 'phase',
            null !== $after->outcome && null === $before->outcome => 'game_over',
            null !== $battle && null === $after->battle => 'battle_end',
            null !== $battle && BattleStep::Damage === $battle->step => 'damage',
            null !== $battle && $battle->step !== $after->battle?->step => 'battle_step',
            $before->resolution->toArray() !== $after->resolution->toArray() => 'effect',
            $before->pending?->toArray() !== $after->pending?->toArray() => 'request',
            default => 'other',
        };
    }
}
