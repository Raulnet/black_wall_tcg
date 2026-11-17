<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Turn;

use App\Plugin\OnePieceCardGame\Game\Card\CompiledEffect;
use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\Resolve\Gap;
use App\Plugin\OnePieceCardGame\Game\State\EffectDuration;
use App\Plugin\OnePieceCardGame\Game\State\GameState;

/**
 * 6.6.1.3 — « until the end of your opponent's next turn / End Phase » read literally ONLY when the effect is produced
 * during its own seat's turn (`State/EffectDuration`, a doubt named in fiche 3.6.5): then « the opponent's next turn »
 * is the next one, without a doubt. Produced during the opponent's turn, « next » reads two ways — this turn, or the
 * one after — and the effect is skipped before anything applies, cause `moteur`, named.
 */
#[Draft]
final class TurnDurations
{
    private const array OPPONENTS_NEXT = [EffectDuration::UntilEndOfOpponentsNextTurn,
        EffectDuration::UntilEndOfOpponentsNextEndPhase];

    public static function gap(GameState $state, int $seat, CompiledEffect $effect): ?Gap
    {
        if ($seat === $state->activeSeat) {
            return null;
        }
        foreach ($effect->instructions() as $instruction) {
            $duration = EffectDuration::tryFrom((string) $instruction->string('duration'));
            if (in_array($duration, self::OPPONENTS_NEXT, true)) {
                $missing = sprintf('durée sans règle `%s` hors du tour de son joueur', $duration->value);

                return Gap::engine($missing, $instruction->id());
            }
        }

        return null;
    }
}
