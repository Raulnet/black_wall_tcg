<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\State;

use App\Plugin\OnePieceCardGame\Game\Draft;

/**
 * 10.1.5.3 — « la carte même dont l'effet [Déclenchement] est en cours d'activation n'appartient à aucune zone pendant
 * ce temps »: the state with a card put in no zone, or taken back out of it — the `with…` of
 * `EffectResolution::$outside`, kept out of that class for the reason `StateResolution` is out of `GameState` (its
 * count of public methods). It checks no rule: the card was taken out of its zone by the rule that calls it.
 */
#[Draft]
final class NoZone
{
    /** `$card`, already out of every zone, is now held in no zone. */
    public static function holding(GameState $state, CardInstance $card): GameState
    {
        $resolution = $state->resolution;

        return StateResolution::replaced($state, new EffectResolution(
            $resolution->queue,
            $resolution->current,
            $resolution->outcomes,
            [...$resolution->outside, $card],
            $resolution->activated,
            $resolution->knockOut,
            $resolution->revealed,
        ));
    }

    /** `$cardId` is no longer in no zone — the rule that calls it places it somewhere. */
    public static function released(GameState $state, string $cardId): GameState
    {
        $resolution = $state->resolution;
        $outside = array_values(array_filter(
            $resolution->outside,
            static fn (CardInstance $card): bool => $card->id !== $cardId,
        ));

        return StateResolution::replaced($state, new EffectResolution(
            $resolution->queue,
            $resolution->current,
            $resolution->outcomes,
            $outside,
            $resolution->activated,
            $resolution->knockOut,
            $resolution->revealed,
        ));
    }

    /** The seat a card in no zone belongs to, read from its identity (`s0-c12`, `NewGameState`). */
    public static function seatOf(CardInstance $card): int
    {
        return str_starts_with($card->id, 's1-') ? 1 : 0;
    }
}
