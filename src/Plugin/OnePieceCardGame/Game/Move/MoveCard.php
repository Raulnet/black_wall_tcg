<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Move;

use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\State\CardInstance;
use App\Plugin\OnePieceCardGame\Game\State\CardZone;
use App\Plugin\OnePieceCardGame\Game\State\Orientation;
use App\Plugin\OnePieceCardGame\Game\State\SeatState;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;

/**
 * One card of a seat moved from one of its card zones to another — the move playing a card, discarding a sixth
 * Character's predecessor and replacing a Stage share.
 *
 * - **Where it lands**: on TOP of the trash (3.5.2, index 0), last in any other zone.
 * - **How**: ACTIVE in an oriented zone (3.7.5, 3.8.4 — « redressées, sauf indication contraire »), with no
 *   orientation elsewhere (4.4.1); face down, the zone fixing the face; `arrivedOnTurn` = the turn given (3.7.4 reads
 *   it).
 * - **Its DON!!**: every DON!! the card held is placed in the cost area, RESTED (6.5.5.4) — by
 *   `DonFollowsCard::leaving()`, the one writing of that rule, so that a card leaving the field never leaves a holder
 *   behind.
 *
 * A card that is not in the zone named THROWS: this class moves, the rule that calls it has judged.
 */
#[Draft]
final class MoveCard
{
    public static function to(SeatState $seat, string $cardId, ZoneKind $from, ZoneKind $to, int $turn): SeatState
    {
        $source = $seat->zone($from)->cards;
        $found = array_values(array_filter($source, static fn (CardInstance $card): bool => $card->id === $cardId));
        $card = $found[0] ?? throw new \LogicException(sprintf(
            'Card %s is not in seat %d\'s %s zone.',
            $cardId,
            $seat->seat,
            $from->value,
        ));
        $moved = $card->withOrientation($to->isOriented() ? Orientation::Active : null)
            ->withFaceUp(false)
            ->withArrivedOnTurn($turn);
        $kept = array_values(array_filter($source, static fn (CardInstance $other): bool => $other->id !== $cardId));
        $target = $seat->zone($to)->cards;
        $landed = ZoneKind::Trash === $to ? [$moved, ...$target] : [...$target, $moved];
        $after = $seat->withZone(new CardZone($from, $kept))->withZone(new CardZone($to, $landed));

        return DonFollowsCard::leaving($after, $cardId);
    }
}
