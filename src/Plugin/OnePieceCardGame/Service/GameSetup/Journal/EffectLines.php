<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Service\GameSetup\Journal;

use App\Plugin\OnePieceCardGame\Game\State\EffectOutcome;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Service\GameSetup\Step\StepMove;
use App\Plugin\OnePieceCardGame\Service\GameSetup\Step\StepMoveKind;

/**
 * The line of ONE `effect` move (one-piece E5/4.19) — « une ligne par effet résolu », the card that acts and the window
 * that opened it:
 *
 * - `executed` writes `effect.resolve`, or `effect.nothing` when its rank changed nothing else and the effect is over
 *   (`StepMove::$nothing`, [`EffectSteps#seul`](../Step/EffectSteps.php#seul)) — « rien ne se passe »;
 * - `skipped` writes `effect.skipped`: the engine did not execute it, which is no rule;
 * - `not_activated` and an effect waiting for its cost (`outcome: null`) write nothing — nothing resolved.
 *
 * `params`: `number` (the card's, which `JournalCardNames` names in the language served) and `window`, the engine's
 * identifier, whose label the text fills in (`JournalText`). The line names the seat of the effect.
 */
final class EffectLines
{
    /** @param list<GameState> $states where the card's number is read: the state before the rank, then after it */
    public static function of(int $sequence, int $turn, StepMove $move, array $states): ?JournalEntry
    {
        if (StepMoveKind::Effect !== $move->kind) {
            return null;
        }
        $key = match ($move->fields['outcome']) {
            EffectOutcome::EXECUTED => $move->nothing ? JournalKey::EffectNothing : JournalKey::EffectResolve,
            EffectOutcome::SKIPPED => JournalKey::EffectSkipped,
            default => null,
        };
        $number = self::number((string) $move->fields['card'], $states);
        if (null === $key || null === $number) {
            return null;
        }
        $params = ['number' => $number, 'window' => (string) $move->fields['window']];

        return JournalEntry::of($sequence, $turn, (int) $move->fields['seat'], $key, $params);
    }

    /** @param list<GameState> $states */
    private static function number(string $card, array $states): ?string
    {
        foreach ($states as $state) {
            foreach ($state->seats as $seat) {
                $found = $seat->cardsById()[$card] ?? null;
                if (null !== $found) {
                    return $found->cardNumber;
                }
            }
            foreach ($state->resolution->outside as $outside) {
                if ($card === $outside->id) {
                    return $outside->cardNumber;
                }
            }
        }

        return null;
    }
}
