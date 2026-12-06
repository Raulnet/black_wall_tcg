<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Deck\Interaction\Reading;

use App\Plugin\CyberpunkTCG\Deck\Analysis\CyberpunkPopulationCard;
use App\Plugin\CyberpunkTCG\Deck\Interaction\CyberpunkInteractionProvision;

/**
 * What a card's PRINTED characteristics provide — cyberpunk E5/2.9, ADR 0598: each classification (`tag:{TAG}`, in
 * capitals as card text prints a tag, 3.13.1.2), its color (`color:{color}`, 3.20) and its type — a Gear is equipped
 * when played (4.10, `type:gear_equipped`), and a card of a type is a card of that type played (11.7). A Gear gives
 * its tags to no other card (FAQ Q32): a characteristic is the card's own.
 */
final class CyberpunkCharacteristicProvisions
{
    /** @return list<CyberpunkInteractionProvision> */
    public static function of(CyberpunkPopulationCard $card): array
    {
        $provisions = [];
        foreach ($card->tags as $tag) {
            $provisions[] = self::provision('tag:'.mb_strtoupper($tag), 'tag', $tag);
        }
        if (null !== $card->color) {
            $provisions[] = self::provision('color:'.mb_strtolower($card->color->value), 'color', $card->color->value);
        }
        $type = mb_strtolower($card->type);
        if ('gear' === $type) {
            $provisions[] = self::provision('type:gear_equipped', 'type', $card->type);
        }
        if (\in_array($type, ['unit', 'gear', 'program'], true)) {
            $provisions[] = self::provision('type:'.$type.'_played', 'type', $card->type);
        }

        return $provisions;
    }

    private static function provision(string $key, string $form, string $printed): CyberpunkInteractionProvision
    {
        return new CyberpunkInteractionProvision($key, CyberpunkInteractionProvision::CHARACTERISTIC, $form, $printed);
    }
}
