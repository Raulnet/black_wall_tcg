<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\State;

/**
 * The cards no area holds — cyberpunk E8/2.17, 4.14.2: a Program being played is « *outside of your hand, field,
 * trash, or any other game area until you finish resolving its effects* ». Its effects hold it: a card that is in no
 * area of either seat and is the source, in no area (`EffectSource::$zone` `null`), of an effect pending or resolving
 * is in the game (1.7.3), face up (4.14.1). Nothing is stored for it beyond those sources.
 */
final class HeldCards
{
    /** @return array<string, CardInstance> by identity */
    public static function of(GameState $state): array
    {
        $inAreas = [];
        foreach ($state->seats as $seat) {
            foreach ($seat->allCards() as $card) {
                $inAreas[$card->id] = true;
            }
        }
        $held = [];
        foreach ($state->effects->instances() as $effect) {
            $source = $effect->source;
            if (null === $source->zone && !isset($inAreas[$source->id])) {
                $held[$source->id] = new CardInstance($source->id, $source->card, $source->owner, true);
            }
        }

        return $held;
    }
}
