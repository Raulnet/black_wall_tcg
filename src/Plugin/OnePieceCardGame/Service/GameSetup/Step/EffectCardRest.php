<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Service\GameSetup\Step;

use App\Plugin\OnePieceCardGame\Game\State\CardInstance;
use App\Plugin\OnePieceCardGame\Game\State\DonState;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;

/**
 * Whether an imposed rank of an effect changed NOTHING but what its card moves say (one-piece E5/4.20,
 * [`EffectCards`](EffectCards.php#en-entier)) — the state after equal to the state before, but for:
 *
 * - `resolution` and `pending` (what the effect is at, what it asks: E5/4.19, E5/4.23), with no K.O. waiting for its
 *   replacement before or after (E5/4.27) and the cards held in no zone unchanged (E5/4.26);
 * - the game's draw counter (`draws`), which a shuffle moves (3.2.4, [`ZoneOrder`](ZoneOrder.php#melange));
 * - the places of the cards — a card that stays where it was is the same card, but a Life card turned face up or down
 *   (3.10.2.1) —, which the moves say and `StepMoves::covers()` checks;
 * - the DON!! a card that leaves the field held, rested (6.5.5.4), and nothing else of the DON!!;
 * - the effects in progress, those before less what ends with a card that leaves the field (`ActiveEffects::leaving()`),
 *   then those the rank POSES at their end ([`EffectValues`](EffectValues.php#pose), E5/4.21) — none that ends;
 * - the orientation of a card of the field that stays, which `rest` and `ready` say and `StepTally` checks (E5/4.21).
 *
 * Everything else — the battle, the turn, the phase, the result, a seat's own marks — must be the same.
 */
final class EffectCardRest
{
    /** @param list<string> $departing the cards that left the field in the rank */
    public static function alone(GameState $before, GameState $after, array $departing): bool
    {
        [$was, $is] = [$before->resolution, $after->resolution];
        if (null !== $was->knockOut || null !== $is->knockOut || $was->outside != $is->outside) {
            return false;
        }
        $aside = ['resolution' => true, 'pending' => true, 'seats' => true, 'effects' => true, 'draws' => true];
        if (array_diff_key($before->toArray(), $aside) !== array_diff_key($after->toArray(), $aside)) {
            return false;
        }
        if (null === EffectValues::posed($before, $after, $departing)) {
            return false;
        }
        foreach ([0, 1] as $seat) {
            $aside = ['zones' => true, 'don' => true];
            [$one, $other] = [$before->seat($seat)->toArray(), $after->seat($seat)->toArray()];
            if (array_diff_key($one, $aside) !== array_diff_key($other, $aside)
                || !self::dons($before, $after, $seat, $departing) || !self::cards($before, $after, $seat)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Each DON!! of `$seat` the same, or given to a card that left and rested.
     *
     * @param list<string> $departing
     */
    private static function dons(GameState $before, GameState $after, int $seat, array $departing): bool
    {
        [$was, $is] = [$before->seat($seat)->dons, $after->seat($seat)->dons];
        if (count($was) !== count($is)) {
            return false;
        }
        foreach ($was as $index => $don) {
            $now = $is[$index];
            $rested = DonState::Given === $don->state && in_array($don->holder, $departing, true)
                && DonState::Rested === $now->state && null === $now->holder && $don->id === $now->id;
            if (!$rested && $don->toArray() !== $now->toArray()) {
                return false;
            }
        }

        return true;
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
