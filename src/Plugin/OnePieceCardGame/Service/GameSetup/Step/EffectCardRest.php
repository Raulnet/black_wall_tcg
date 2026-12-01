<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Service\GameSetup\Step;

use App\Plugin\OnePieceCardGame\Game\State\CardInstance;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\NoZone;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;

/**
 * Whether an imposed rank of an effect changed NOTHING but what its card moves say (one-piece E5/4.20,
 * [`EffectCards`](EffectCards.php#en-entier)) — the state after equal to the state before, but for:
 *
 * - `resolution` and `pending` (what the effect is at, what it asks: E5/4.19, E5/4.23), with no K.O. waiting for its
 *   replacement before or after (E5/4.27) and the cards held in no zone unchanged (E5/4.26) — but the one card of a
 *   `[Déclenchement]` « Play this card » that its own effect, new to the rank, plays on its owner's field
 *   ([`#joue`](#joue), E5/5.2.6);
 * - the game's draw counter (`draws`), which a shuffle moves (3.2.4, [`ZoneOrder`](ZoneOrder.php#melange));
 * - the places of the cards — a card that stays where it was is the same card, but a Life card turned face up or down
 *   (3.10.2.1) —, which the moves say and `StepMoves::covers()` checks;
 * - the DON!! a card that leaves the field held, rested (6.5.5.4), and the DON!! the effect moves by a route
 *   [`EffectDons`](EffectDons.php#routes) serves (E5/4.22) — nothing else of the DON!!;
 * - the effects in progress, those before less what ends with a card that leaves the field (`ActiveEffects::leaving()`),
 *   then those the rank POSES at their end ([`EffectValues`](EffectValues.php#pose), E5/4.21) — none that ends;
 * - the orientation of a card of the field that stays, which `rest` and `ready` say and `StepTally` checks (E5/4.21).
 *
 * Everything else — the battle, the turn, the phase, the result, a seat's own marks — must be the same.
 *
 * <a id="joue"></a>
 * **The card of a `[Déclenchement]` played by its own effect** (10.1.5.3, 3.7.5): held in no zone before, alone, and
 * after in the Character or Stage area of its owner, an outcome of its `trigger` window new to the rank — the card
 * belongs to no zone while its effect is activated, and that effect is what places it.
 */
final class EffectCardRest
{
    /** @param list<string> $departing the cards that left the field in the rank */
    public static function alone(GameState $before, GameState $after, array $departing): bool
    {
        [$was, $is] = [$before->resolution, $after->resolution];
        if (null !== $was->knockOut || null !== $is->knockOut
            || ($was->outside != $is->outside && !self::played($before, $after))) {
            return false;
        }
        $aside = ['resolution' => true, 'pending' => true, 'seats' => true, 'effects' => true, 'draws' => true];
        if (array_diff_key($before->toArray(), $aside) !== array_diff_key($after->toArray(), $aside)) {
            return false;
        }
        if (null === EffectValues::posed($before, $after, $departing)
            || null === EffectDons::of($before, $after, $departing)) {
            return false;
        }
        foreach ([0, 1] as $seat) {
            $aside = ['zones' => true, 'don' => true];
            [$one, $other] = [$before->seat($seat)->toArray(), $after->seat($seat)->toArray()];
            if (array_diff_key($one, $aside) !== array_diff_key($other, $aside)
                || !self::cards($before, $after, $seat)) {
                return false;
            }
        }

        return true;
    }

    /** [Above](#joue) — whether the one card held in no zone before is played on the field by its own effect. */
    public static function played(GameState $before, GameState $after): bool
    {
        [$was, $is] = [$before->resolution, $after->resolution];
        if (1 !== count($was->outside) || [] !== $is->outside) {
            return false;
        }
        $card = $was->outside[0]->id;
        $place = StepPlaces::of($after)[$card] ?? null;
        $field = [ZoneKind::Character->value, ZoneKind::Stage->value];
        if (null === $place || NoZone::seatOf($was->outside[0]) !== $place['seat']
            || !in_array($place['zone'], $field, true)) {
            return false;
        }
        foreach (array_slice($is->outcomes, count($was->outcomes)) as $outcome) {
            if ($outcome->card === $card && EffectWindow::Trigger->value === $outcome->window) {
                return true;
            }
        }

        return false;
    }

    /** Each card of `$seat` that stayed in its zone the same — a Life card but for its face, a field card its side. */
    private static function cards(GameState $before, GameState $after, int $seat): bool
    {
        foreach (ZoneKind::cardZones() as $zone) {
            $was = [];
            foreach ($before->seat($seat)->zone($zone)->cards as $card) {
                $was[$card->id] = $card;
            }
            foreach ($after->seat($seat)->zone($zone)->cards as $card) {
                $old = $was[$card->id] ?? null;
                if (null !== $old && !self::same($old, $card, $zone)) {
                    return false;
                }
            }
        }

        return true;
    }

    private static function same(CardInstance $old, CardInstance $card, ZoneKind $zone): bool
    {
        $card = ZoneKind::Life === $zone ? $card->withFaceUp($old->faceUp) : $card;
        $card = null !== $card->orientation && null !== $old->orientation ? $card->withOrientation($old->orientation)
            : $card;

        return $card->toArray() === $old->toArray();
    }
}
