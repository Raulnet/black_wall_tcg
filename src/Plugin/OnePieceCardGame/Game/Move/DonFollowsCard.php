<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Move;

use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\State\DonCard;
use App\Plugin\OnePieceCardGame\Game\State\DonState;
use App\Plugin\OnePieceCardGame\Game\State\SeatState;

/**
 * 6.5.5.4 — « Quand une carte ayant reçu une carte DON!! est déplacée vers une autre zone, toutes les cartes DON!! qui
 * lui ont été données sont placées dans la zone de Coût et sont épuisées. »
 *
 * <a id="les-don-suivent-la-carte"></a>
 * **The one function every move of a card off its Leader or Character area calls** — a K.O. (fiche 2.5), the trash of
 * a Character for a sixth one (3.7.6.1, fiche 2.3), any effect that moves a card (wave 3): every DON!! whose holder is
 * that card goes to the cost area, rested. The caller moves the card and calls this on the seat that owns it, in
 * either order: the DON!! only read their holder's identity. A card that holds no DON!! leaves the seat unchanged.
 *
 * A move that forgets it leaves a holder off the field, which `GameStateInvariants` reports (6.5.5.1, 6.5.5.4).
 */
#[Draft]
final class DonFollowsCard
{
    public static function leaving(SeatState $seat, string $cardId): SeatState
    {
        return $seat->withDons(array_map(
            static fn (DonCard $don): DonCard => $cardId === $don->holder ? $don->withState(DonState::Rested) : $don,
            $seat->dons,
        ));
    }
}
