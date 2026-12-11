<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Effect;

use App\Plugin\CyberpunkTCG\Game\State\CardInstance;
use App\Plugin\CyberpunkTCG\Game\State\GameState;
use App\Plugin\CyberpunkTCG\Game\State\HeldCards;
use App\Plugin\CyberpunkTCG\Game\State\ZoneKind;

/**
 * <a id="un-program-joue"></a>
 * A Program being played — cyberpunk E8/2.17, 4.14.2: « *After you pay a Program's cost, the card is considered
 * outside of your hand, field, trash, or any other game area until you finish resolving its effects* ». **No area
 * holds it**: its effects do, each pending or resolving with the card as its source in no area (`EffectSource::$seat`
 * and `$zone` `null`, which the contract 1.7 already carries) — a card that is in no area of either seat and is the
 * source of such an effect is in the game (1.7.3), face up, revealed to the Rival (4.14.1).
 *
 * **It enters its owner's trash, on top (5.9.4), once its last effect has finished** (« *After you resolve the program,
 * it enters your trash* »): `finish_effect` puts it there and serves `program` (`{card, printed, to}`).
 * « Bottom-deck it after you play it » (11.15.3, the link `after`) would send it under its owner's deck instead: both lines that print
 * it play a Program by an effect (`verb: play`), which no handler executes — the destination stays the trash.
 */
final class Held
{
    /** @return array<string, CardInstance> the cards no area holds ([`HeldCards`](../State/HeldCards.php)) */
    public static function cards(GameState $state): array
    {
        return HeldCards::of($state);
    }

    /**
     * 10.11.3: the effect resolving stops; 10.14.1: nobody resolves once nothing is pending; 4.14.2: a Program held by
     * no area and by no other effect enters its owner's trash.
     *
     * @return array{GameState, array<string, mixed>} the state, and what the step shows of the Program
     */
    public static function finished(GameState $state): array
    {
        $before = self::cards($state);
        $effects = $state->effects->queued($state->effects->pending, null);
        $state = $state->withEffects([] === $effects->pending ? $effects->resolvedBy(null) : $effects);
        $after = self::cards($state);
        foreach (array_diff_key($before, $after) as $card) {
            $owner = $state->seat($card->owner);
            $state = $state->withSeat($owner->withCards(ZoneKind::Trash, [$card, ...$owner->cards(ZoneKind::Trash)]));

            return [$state, ['program' => ['card' => $card->id, 'printed' => $card->card, 'to' => 'trash']]];
        }

        return [$state, []];
    }
}
