<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Request\Turn;

use App\Plugin\CyberpunkTCG\Game\Request\ActionVerdict;
use App\Plugin\CyberpunkTCG\Game\Request\LegalAction;
use App\Plugin\CyberpunkTCG\Game\State\CardInstance;
use App\Plugin\CyberpunkTCG\Game\State\SeatState;
use App\Plugin\CyberpunkTCG\Game\State\ZoneKind;

/**
 * What every rule of the turn reads of the areas the same way — a card of an area by its identity, and the number of
 * pieces an action designates.
 */
final class Board
{
    /** The card of this identity in this area of this seat, null when the area does not hold it. */
    public static function card(SeatState $seat, ZoneKind $zone, string $id): ?CardInstance
    {
        foreach ($seat->cards($zone) as $card) {
            if ($card->id === $id) {
                return $card;
            }
        }

        return null;
    }

    /**
     * The cards of an area that are not an equipped Gear: the Units and Legends of the field, the Legends of the
     * Legends area (11.9.1.3 puts a Gear in its holder's area).
     *
     * @return list<CardInstance>
     */
    public static function bodies(SeatState $seat, ZoneKind $zone): array
    {
        return array_values(array_filter(
            $seat->cards($zone),
            static fn (CardInstance $card): bool => null === $card->equippedTo,
        ));
    }

    /** The refusal of an action that does not designate as many pieces as its kind does, null when it does. */
    public static function arity(LegalAction $action, int $count): ?ActionVerdict
    {
        if ($count === count($action->designates)) {
            return null;
        }

        return ActionVerdict::refuse($action->kind->rule(), sprintf(
            '`%s` designates %d piece(s), not %d.',
            $action->kind->value,
            $count,
            count($action->designates),
        ));
    }
}
