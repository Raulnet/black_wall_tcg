<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\GiveDon;

use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\Fact\Fact;
use App\Plugin\OnePieceCardGame\Game\Fact\FactApplier;
use App\Plugin\OnePieceCardGame\Game\Fact\FactKind;
use App\Plugin\OnePieceCardGame\Game\Request\RequestKind;
use App\Plugin\OnePieceCardGame\Game\State\DonCard;
use App\Plugin\OnePieceCardGame\Game\State\DonState;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\Phase;
use App\Plugin\OnePieceCardGame\Game\State\SeatState;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;

/**
 * 6.5.5 — the fact `give_don` applied: `count` active DON!! of the seat's cost area are given to the one card it
 * designates, its Leader or one of its Characters (6.5.5.1). Each becomes « given », neither active nor rested
 * (4.4.2), and points to its holder (`DonCard::$holder`). The DON!! are interchangeable (3.9.2) and the fact does not
 * say which: the first `count` active ones in identity order. A recorded fact, never a payment (ADR 0224).
 *
 * The `main` request is answered; `MainRequest` poses it again (6.5.2: as many actions as one wishes). The power the
 * DON!! give during their owner's turn (6.5.5.2) is read, never stored (fiche 3.1).
 *
 * It refuses (`\DomainException`, with the rule): a seat not asked the `main` request or outside its Main phase
 * (6.5.2), a receiver that is not the seat's own Leader or Character — an opposing card among them — (6.5.5.1), a
 * count below one or above its active DON!! (6.5.5.1, 6.5.5.3).
 */
#[Draft]
final readonly class GiveDonApplier implements FactApplier
{
    public function kinds(): array
    {
        return [FactKind::GiveDon];
    }

    public function apply(GameState $state, Fact $fact): GameState
    {
        if (FactKind::GiveDon !== $fact->kind) {
            throw new \LogicException(sprintf('Giving DON!! does not apply a %s fact.', $fact->kind->value));
        }
        $pending = $state->pending;
        if (null === $pending || RequestKind::Main !== $pending->kind || $pending->seat !== $fact->seat
            || Phase::Main !== $state->phase || $state->activeSeat !== $fact->seat) {
            throw new \DomainException(sprintf(
                'Seat %d is not asked the `main` request of its Main phase (6.5.2).',
                $fact->seat,
            ));
        }
        $seat = $state->seat($fact->seat);
        $receiver = self::receiver($seat, $fact);

        return $state->withSeat(self::give($seat, $receiver, $fact->count ?? 0))->withPending(null);
    }

    /** The one card designated, which must be the seat's own Leader or one of its Characters (6.5.5.1). */
    private static function receiver(SeatState $seat, Fact $fact): string
    {
        $own = [...$seat->zone(ZoneKind::Leader)->ids(), ...$seat->zone(ZoneKind::Character)->ids()];
        if (1 !== count($fact->cards) || !in_array($fact->cards[0], $own, true)) {
            throw new \DomainException(sprintf(
                'DON!! are given to one of the seat\'s own Leader or Characters, not "%s" (6.5.5.1).',
                implode(',', $fact->cards),
            ));
        }

        return $fact->cards[0];
    }

    /** The first `$count` active DON!! of the cost area, in identity order, given to `$receiver`. */
    private static function give(SeatState $seat, string $receiver, int $count): SeatState
    {
        $active = array_map(static fn (DonCard $don): string => $don->id, $seat->donsIn(DonState::Active));
        sort($active, SORT_STRING);
        if ($count < 1 || $count > count($active)) {
            throw new \DomainException(sprintf(
                'Seat %d gives %d DON!! with %d active in its cost area (6.5.5.1, 6.5.5.3).',
                $seat->seat,
                $count,
                count($active),
            ));
        }
        $given = array_slice($active, 0, $count);

        return $seat->withDons(array_map(
            static fn (DonCard $don): DonCard => in_array($don->id, $given, true) ? $don->givenTo($receiver) : $don,
            $seat->dons,
        ));
    }
}
