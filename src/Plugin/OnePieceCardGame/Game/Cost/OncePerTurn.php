<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Cost;

use App\Plugin\OnePieceCardGame\Game\Card\Node;
use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\State\EffectResolution;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\StateResolution;

/**
 * 10.2.13 — `[Une fois par tour]`: « un effet ne peut être activé et résolu qu'une fois pendant ce tour ».
 *
 * <a id="la-memoire"></a>
 * **What the state keeps** (`EffectResolution::$activated`): one `{card, effect}` per restricted effect activated this
 * turn — by EFFECT and by CARD (10.2.13.2: two cards with the same effect each activate it once), one entry for an
 * effect with two windows (it is one effect). Written when the effect is activated, BEFORE its cost is paid — a cost
 * that could not be paid in full still uses it (10.2.13.5), and a cost that moves the card itself (« You may trash this
 * Character: ») makes it a new card that forgets it (10.2.13.4, 3.1.6, `leaving()`) —; an effect whose cost or optional action
 * (ADR 0251) its player declined is not activated (8.3.1.4), neither activated nor resolved, and does not use it
 * (10.2.13.1, 10.2.13.3): the next opening asks again; emptied at the end of the turn (`turnEnds()`,
 * the turn of 10.2.13.1), and for one card when it leaves the field: it comes back as a new card, which may activate
 * it again (10.2.13.4, 3.1.6). A Leader never leaves its area.
 */
#[Draft]
final class OncePerTurn
{
    public static function restricts(Node $effect): bool
    {
        foreach ($effect->nodes('restrictions') as $restriction) {
            if ('once_per_turn' === $restriction->string('keyword')) {
                return true;
            }
        }

        return false;
    }

    public static function used(GameState $state, string $cardId, string $effect): bool
    {
        return in_array(['card' => $cardId, 'effect' => $effect], $state->resolution->activated, true);
    }

    /** The effect activated: remembered when it is restricted, the state unchanged otherwise. */
    public static function activated(GameState $state, string $cardId, Node $effect): GameState
    {
        $id = (string) $effect->id();
        if (!self::restricts($effect) || self::used($state, $cardId, $id)) {
            return $state;
        }

        return self::replaced($state, [...$state->resolution->activated, ['card' => $cardId, 'effect' => $id]]);
    }

    /**
     * ADR 0272 — a protection limited « once per turn » (`Resolve/KoGuards`) consumed: remembered like an effect
     * restricted `[Once Per Turn]`, forgotten the same way (10.2.13.1, 10.2.13.4).
     */
    public static function consumed(GameState $state, string $cardId, string $effect): GameState
    {
        return self::used($state, $cardId, $effect)
            ? $state
            : self::replaced($state, [...$state->resolution->activated, ['card' => $cardId, 'effect' => $effect]]);
    }

    /** 10.2.13.4 — the card left the field: what it activated is forgotten. */
    public static function leaving(GameState $state, string $cardId): GameState
    {
        $kept = array_values(array_filter(
            $state->resolution->activated,
            static fn (array $entry): bool => $entry['card'] !== $cardId,
        ));

        return count($kept) === count($state->resolution->activated) ? $state : self::replaced($state, $kept);
    }

    /** 10.2.13.1 — the turn ends: every restricted effect may be activated again next turn. */
    public static function turnEnds(GameState $state): GameState
    {
        return [] === $state->resolution->activated ? $state : self::replaced($state, []);
    }

    /** @param list<array{card: string, effect: string}> $activated */
    private static function replaced(GameState $state, array $activated): GameState
    {
        $resolution = $state->resolution;

        return StateResolution::replaced(
            $state,
            new EffectResolution(
                $resolution->queue,
                $resolution->current,
                $resolution->outcomes,
                $resolution->outside,
                $activated,
                $resolution->knockOut,
                $resolution->revealed,
            ),
        );
    }
}
