<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Move;

use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\State\CardZone;
use App\Plugin\OnePieceCardGame\Game\State\SeatState;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;

/**
 * 4.5.1, 4.5.3 — « piocher X cartes »: X times, the top card of the deck (index 0) goes to the hand.
 *
 * The hand is unordered (3.4.2); the state keeps an order anyway, the order of the draws, each new card last.
 *
 * A draw from a deck that holds fewer than X cards THROWS: this class moves cards, it does not judge what is possible.
 * The caller does — the Draw phase never meets an empty deck, since the empty deck is a defeat the rule processing
 * reads before every step (9.2.1.2, `End/RuleProcessing`): a throw here is that processing skipped, a defect.
 */
#[Draft]
final class Draw
{
    public static function cards(SeatState $seat, int $count): SeatState
    {
        $deck = $seat->zone(ZoneKind::Deck)->cards;
        if ($count < 0 || $count > count($deck)) {
            throw new \LogicException(sprintf(
                'Seat %d cannot draw %d cards from a deck of %d (4.5.3).',
                $seat->seat,
                $count,
                count($deck),
            ));
        }
        $hand = [...$seat->zone(ZoneKind::Hand)->cards, ...array_slice($deck, 0, $count)];

        return $seat
            ->withZone(new CardZone(ZoneKind::Deck, array_slice($deck, $count)))
            ->withZone(new CardZone(ZoneKind::Hand, $hand));
    }
}
