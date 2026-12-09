<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Turn;

use App\Plugin\CyberpunkTCG\Game\Request\Turn\Board;
use App\Plugin\CyberpunkTCG\Game\State\CardInstance;
use App\Plugin\CyberpunkTCG\Game\State\GameState;
use App\Plugin\CyberpunkTCG\Game\State\Readiness;
use App\Plugin\CyberpunkTCG\Game\State\ZoneKind;

/**
 * The consequence of `sell_for_turn` — 8.11, 11.12, cyberpunk E8/2.7, kit B4: the card revealed leaves the hand and
 * enters the Eddies area READY (11.12.1.1) and FACE UP (ADR 0667 — not face down as 11.12.1.1 prints), last of its
 * list; `soldThisTurn` keeps it (8.11.1), and it pays from this turn on (ADR 0689, `Pay`). It costs nothing. The Main
 * Phase request stays open: the offer, read again, no longer holds a sale.
 *
 * **The flip at the end of its player's turn is fiche 2.10's.** The kit (B4) turns it face down at once: ADR 0667
 * prevails, the gap is named for E9.
 */
final class SellForTurn
{
    public static function consequence(GameState $state, int $seat, string $cardId): Played
    {
        $owner = $state->seat($seat);
        $card = Board::card($owner, ZoneKind::Hand, $cardId) ?? throw new \LogicException(sprintf(
            '%s is not in the hand of seat %d: the offer of `sell_for_turn` names a card of the hand.',
            $cardId,
            $seat,
        ));
        $hand = array_values(array_filter(
            $owner->cards(ZoneKind::Hand),
            static fn (CardInstance $one): bool => $one->id !== $cardId,
        ));
        $sold = $card->withFaceUp(true)->withReadiness(Readiness::Ready);
        $owner = $owner->withCards(ZoneKind::Hand, $hand)
            ->withCards(ZoneKind::Eddies, [...$owner->cards(ZoneKind::Eddies), $sold])
            ->withTurnActions($cardId, $owner->calledThisTurn);

        return new Played($state->withSeat($owner));
    }
}
