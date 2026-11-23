<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Move;

use App\Plugin\OnePieceCardGame\Game\Battle\Battled;
use App\Plugin\OnePieceCardGame\Game\Cost\OncePerTurn;
use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\State\CardInstance;
use App\Plugin\OnePieceCardGame\Game\State\CardZone;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\Orientation;
use App\Plugin\OnePieceCardGame\Game\State\SeatState;
use App\Plugin\OnePieceCardGame\Game\State\StateEffects;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;

/**
 * One card of a seat moved from one of its card zones to another — the move playing a card, discarding a sixth
 * Character's predecessor and replacing a Stage share.
 *
 * - **Where it lands**: on TOP of the trash (3.5.2, index 0), last in any other zone.
 * - **How**: ACTIVE in an oriented zone (3.7.5, 3.8.4 — « redressées, sauf indication contraire »: RESTED when an
 *   instruction says so, « play … rested »), with no orientation elsewhere (4.4.1); face down, the zone fixing the
 *   face; `arrivedOnTurn` = the turn given (3.7.4 reads it).
 * - **Its DON!!**: every DON!! the card held is placed in the cost area, RESTED (6.5.5.4) — by
 *   `DonFollowsCard::leaving()`, the one writing of that rule, so that a card leaving the field never leaves a holder
 *   behind.
 *
 * - **Its effects** (`inGame()`): a card that leaves the Character or Stage area « est considérée comme une nouvelle
 *   carte dans une nouvelle zone », and « les effets appliqués à la carte dans sa zone d'origine ne sont pas
 *   transférés avec elle » (3.1.6): the effects in progress on it no longer apply to it (`ActiveEffects::leaving()`).
 *   Its identity is kept, so 3.1.6 is written HERE, at the move, never read from the id. Every rule that makes a card
 *   leave one of those two areas moves it through `inGame()`, which also forgets its `[Une fois par tour]` effects
 *   activated this turn (10.2.13.4, `Cost/OncePerTurn`).
 *
 * A card that is not in the zone named THROWS: this class moves, the rule that calls it has judged.
 */
#[Draft]
final class MoveCard
{
    /** The move on the whole state, with 3.1.6 applied when the card leaves the Character or Stage area. */
    public static function inGame(GameState $state, int $seat, string $cardId, ZoneKind $from, ZoneKind $to): GameState
    {
        $state = $state->withSeat(self::to($state->seat($seat), $cardId, $from, $to, $state->turn));
        if (ZoneKind::Character !== $from && ZoneKind::Stage !== $from) {
            return $state;
        }

        $state = Battled::leaving($state, $seat, $cardId); // 3.1.6: a new card has battled nothing (ADR 0306)

        return OncePerTurn::leaving(StateEffects::replaced($state, $state->effects->leaving($cardId)), $cardId);
    }

    /**
     * 3.10.2, 3.10.2.1 — `$cardId`, just landed at the bottom of `$seat`'s Life (`landed()`: last), moved to its TOP
     * (index 0, ADR 0298) when `$top`, and turned face up when `$faceUp`.
     */
    public static function inLife(GameState $state, int $seat, string $cardId, bool $top, bool $faceUp): GameState
    {
        $side = $state->seat($seat);
        $life = $side->zone(ZoneKind::Life)->cards;
        $card = array_pop($life);
        if ($card?->id !== $cardId) {
            throw new \LogicException(sprintf('Card %s is not the last card of seat %d\'s Life.', $cardId, $seat));
        }
        $card = $card->withFaceUp($faceUp);

        $placed = $top ? [$card, ...$life] : [...$life, $card];

        return $state->withSeat($side->withZone(new CardZone(ZoneKind::Life, $placed)));
    }

    /** `$arrives`: the orientation in an oriented zone — active unless an instruction says otherwise (3.7.5, 3.8.4). */
    public static function to(
        SeatState $seat,
        string $cardId,
        ZoneKind $from,
        ZoneKind $to,
        int $turn,
        Orientation $arrives = Orientation::Active,
    ): SeatState {
        $source = $seat->zone($from)->cards;
        $found = array_values(array_filter($source, static fn (CardInstance $card): bool => $card->id === $cardId));
        $card = $found[0] ?? throw new \LogicException(sprintf(
            'Card %s is not in seat %d\'s %s zone.',
            $cardId,
            $seat->seat,
            $from->value,
        ));
        $kept = array_values(array_filter($source, static fn (CardInstance $other): bool => $other->id !== $cardId));

        $after = self::landed($seat->withZone(new CardZone($from, $kept)), $card, $to, $turn, $arrives);

        return DonFollowsCard::leaving($after, $cardId);
    }

    /**
     * `$card`, out of every zone of the seat already — taken from one by `to()`, or held in no zone (10.1.5.3, « sauf
     * indication contraire ») —, lands in `$to`.
     */
    public static function landed(
        SeatState $seat,
        CardInstance $card,
        ZoneKind $to,
        int $turn,
        Orientation $arrives = Orientation::Active,
    ): SeatState {
        $moved = $card->withOrientation($to->isOriented() ? $arrives : null)
            ->withFaceUp(false)
            ->withArrivedOnTurn($turn);
        $target = $seat->zone($to)->cards;
        $landed = ZoneKind::Trash === $to ? [$moved, ...$target] : [...$target, $moved];

        return $seat->withZone(new CardZone($to, $landed));
    }
}
