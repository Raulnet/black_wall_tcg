<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Cost;

use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\Fact\DonOrigin;
use App\Plugin\OnePieceCardGame\Game\Fact\Payment;
use App\Plugin\OnePieceCardGame\Game\Move\MoveCard;
use App\Plugin\OnePieceCardGame\Game\Resolve\DonReturnedEvents;
use App\Plugin\OnePieceCardGame\Game\Resolve\KnockOut;
use App\Plugin\OnePieceCardGame\Game\Resolve\ZoneEvents;
use App\Plugin\OnePieceCardGame\Game\State\CardInstance;
use App\Plugin\OnePieceCardGame\Game\State\CardZone;
use App\Plugin\OnePieceCardGame\Game\State\DonCard;
use App\Plugin\OnePieceCardGame\Game\State\DonState;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\Orientation;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;

/**
 * 8.3.1 — a cost PAID: the payment a fact carries checked against the cost and the state, then each action applied in
 * printed order (8.3.1.1). It applies without choosing: what the payment leaves open is taken first in identity order.
 *
 * <a id="les-actions"></a>
 * - `rest_don` (8.3.1.5) — the first active DON!! of the cost area, as many as the action asks, rested;
 * - `return_don` (8.3.1.6, 10.2.10.1) — for each origin the payment carries (`DonOrigin`), the first DON!! of that
 *   origin, returned to the DON!! deck. A DON!! given to a card leaves it: the card loses its power at the next read
 *   (6.5.5.2, `Battle/CurrentPower`). Returned together, they open the windows « When a DON!! card on your field is
 *   returned to your DON!! deck » once (`Resolve/DonReturnedEvents`);
 * - `rest_this` — the card, rested;
 * - `trash_this`, `trash_hand` — the card(s) on top of the trash (3.5.2), through `MoveCard::inGame()` (its DON!!
 *   rested in the cost area, 6.5.5.4; a new card, 3.1.6, 10.2.13.4);
 * - `reveal_hand` — nothing in the state: the cards stay in the hand, and a card a cost reveals is « non révélée »
 *   again once the cost is paid (11.2.2). The opponent has SEEN it: the payment names it (`Payment::$cards`), which
 *   is what the projection of a seat (E6) will show, and nothing else of it is kept;
 * - `return_field` — each Character chosen, through `MoveCard::inGame()` (its DON!! rested in the cost area, 6.5.5.4;
 *   a new card, 3.1.6), to its owner's hand, or to the top or the bottom of the deck as the cost prints it;
 * - `trash_deck` — the top cards of the deck, one after the other, on top of the trash;
 * - `turn_life` — each Life card chosen turned to the face the cost names, in its place (3.10.2.1);
 * - `trash_life` — each Life card taken on top of the trash (3.10.2, 3.5.2), no damage;
 * - `rest_field`, `trash_field`, `place_field`, `place_trash`, `give_don`, `give_modifier`, `leave_this` —
 *   `FieldCosts::paid()`;
 * - `return_active_don` — the first active DON!! of the cost area, as many as the action asks, returned to the DON!!
 *   deck (`CostPart#don-redressees`), opening the windows of DON!! returned with those of a `DON!! −X`;
 * - `ko_field` — each Character chosen K.O.'d by the player's own effect, through `Resolve/KnockOut` (10.2.1.2): its
 *   `[On K.O.]` and « When … is K.O.'d » open there (`FieldCosts#mettre-ko`).
 *
 * <a id="apres"></a>
 * **The effect a cost that K.O.s activates waits BEFORE the windows that K.O. opens** (the FAQ, `qa_op14_eb04`: « the
 * effect would activate first, and then that Character's [On K.O.] effect would activate »): an activation queues its
 * effect before paying such a cost (`knocksOut()`, `ActivationApplier`, `Battle/CounterApplier`); a cost settled when
 * the effect resolves is paid while the effect is already resolving, so what the K.O. opens waits after it.
 *
 * A payment that does not pay the cost in full, or names a card the cost cannot take, is refused (`\DomainException`,
 * 8.3.1.3): no part of it is applied.
 */
#[Draft]
final readonly class CostApplier
{
    /** `$returned`: what opens the windows of DON!! returned to the DON!! deck (`Resolve/DonReturnedEvents`). */
    public function __construct(
        private CostPlan $plan,
        private ?DonReturnedEvents $returned = null,
        private ?ZoneEvents $zones = null,
        private ?KnockOut $knockOut = null,
    ) {
    }

    /**
     * [Après](#apres) — whether the cost K.O.s a Character (`FieldCosts#mettre-ko`): its effect is queued first.
     *
     * @param list<CostPart> $parts
     */
    public static function knocksOut(array $parts): bool
    {
        foreach ($parts as $part) {
            if (FieldCosts::KO_FIELD === $part->kind) {
                return true;
            }
        }

        return false;
    }

    /** @param list<CostPart> $parts */
    public function pay(GameState $state, int $seat, string $cardId, array $parts, Payment $payment): GameState
    {
        $this->check($state, $seat, $cardId, $parts, $payment);
        $before = $state;
        $returned = $payment->returned;
        $chosen = CostPlan::chosen($parts, $payment->cards);
        foreach ($parts as $part) {
            $state = match ($part->kind) {
                CostPart::REST_DON => self::rest($state, $seat, $part->count),
                CostPart::RETURN_DON => self::returned($state, $seat, array_splice($returned, 0, $part->count)),
                CostPart::REST_THIS => self::restCard($state, $seat, $cardId),
                CostPart::RETURN_ACTIVE_DON => self::returned(
                    $state,
                    $seat,
                    array_fill(0, $part->count, DonOrigin::fromString('cost:active')),
                ),
                CostPart::TRASH_THIS => MoveCard::inGame(
                    $state,
                    $seat,
                    $cardId,
                    CostPlan::zoneOf($state, $seat, $cardId, false) ?? ZoneKind::Character,
                    ZoneKind::Trash,
                ),
                CostPart::TRASH_HAND => self::trashed($state, $seat, $chosen),
                CostPart::PLACE_HAND => self::placed($state, $seat, $chosen, $part->toTop, $cardId),
                CostPart::REVEAL_HAND => $state,
                CostPart::RETURN_FIELD => self::returnedCards($state, $seat, $chosen, $part),
                CostPart::LIFE_TO_HAND => self::lifeToHand($state, $seat, $chosen),
                CostPart::TURN_LIFE => self::turned($state, $seat, $chosen, $part->faceUp),
                CostPart::TRASH_LIFE => self::lifeTrashed($state, $seat, $chosen),
                FieldCosts::LEAVE_THIS => FieldCosts::paid($state, $seat, $part, [$cardId], $cardId),
                FieldCosts::REST_FIELD, FieldCosts::TRASH_FIELD, FieldCosts::PLACE_FIELD, FieldCosts::PLACE_TRASH,
                FieldCosts::GIVE_DON, FieldCosts::GIVE_MODIFIER
                    => FieldCosts::paid($state, $seat, $part, $chosen, $cardId),
                FieldCosts::KO_FIELD => $this->knockedOut($state, $seat, $chosen),
                default => self::milled($state, $seat, $part->count),
            };
        }
        $state = $this->zones?->opened($before, $state, $seat, $cardId) ?? $state; // ZoneEvents#ou-c-est-ouvert
        $count = count($payment->returned) + self::activeReturned($parts); // DonReturnedEvents: at once

        if (null === $this->returned || 0 === $count) {
            return $state;
        }

        return $this->returned->opened($state, $seat, $count, $seat);
    }

    /**
     * `CostPart#don-redressees` — the active DON!! the cost returns outside the payment buffer.
     *
     * @param list<CostPart> $parts
     */
    private static function activeReturned(array $parts): int
    {
        $count = 0;
        foreach ($parts as $part) {
            $count += CostPart::RETURN_ACTIVE_DON === $part->kind ? $part->count : 0;
        }

        return $count;
    }

    /**
     * `FieldCosts#mettre-ko` — the Characters chosen, K.O.'d by the seat's own effect (10.2.1.2).
     *
     * @param list<string> $ids
     */
    private function knockedOut(GameState $state, int $seat, array $ids): GameState
    {
        $knockOut = $this->knockOut ?? throw new \LogicException('A cost that K.O.s is paid with `KnockOut`.');

        return [] === $ids ? $state : $knockOut->of($state, $seat, $ids[0], $seat, array_slice($ids, 1));
    }

    /** @param list<CostPart> $parts */
    private function check(GameState $state, int $seat, string $cardId, array $parts, Payment $payment): void
    {
        [$rest, $return] = CostPlan::dues($parts);
        $pick = $this->plan->pick($state, $seat, $parts, $cardId);
        $chosen = CostPlan::chosen($parts, $payment->cards);
        $cards = CostPlan::cards($parts, $cardId, $chosen);
        $fits = $payment->rested === $rest && count($payment->returned) === $return && $cards === $payment->cards
            && (null === $pick ? [] === $chosen : $pick->allows($chosen))
            && $this->plan->payable($state, $seat, $cardId, $parts) && self::origins($state, $seat, $payment, $rest);
        if (!$fits) {
            throw new \DomainException(sprintf(
                'The payment %s does not pay the cost of %s in full (8.3.1.3).',
                json_encode($payment->toArray(), JSON_THROW_ON_ERROR),
                $cardId,
            ));
        }
    }

    /** Whether each origin returned names a DON!! of the seat, the active ones left enough to rest. */
    private static function origins(GameState $state, int $seat, Payment $payment, int $rest): bool
    {
        $dons = $state->seat($seat)->dons;
        $taken = [];
        foreach ($payment->returned as $origin) {
            $found = array_values(array_filter(
                $dons,
                static fn (DonCard $don): bool => $origin->matches($don) && !in_array($don->id, $taken, true),
            ));
            if ([] === $found) {
                return false;
            }
            $taken[] = $found[0]->id;
        }
        $active = array_map(
            static fn (DonCard $d): string => $d->id,
            array_filter($dons, static fn (DonCard $d): bool => DonState::Active === $d->state),
        );

        return count(array_diff($active, $taken)) >= $rest;
    }

    private static function rest(GameState $state, int $seat, int $count): GameState
    {
        $side = $state->seat($seat);
        $active = array_map(static fn (DonCard $d): string => $d->id, $side->donsIn(DonState::Active));
        $ids = array_slice($active, 0, $count);

        return $state->withSeat($side->withDons(array_map(
            static fn (DonCard $don): DonCard => in_array($don->id, $ids, true)
                ? $don->withState(DonState::Rested)
                : $don,
            $side->dons,
        )));
    }

    /** @param list<DonOrigin> $origins */
    private static function returned(GameState $state, int $seat, array $origins): GameState
    {
        foreach ($origins as $origin) {
            $side = $state->seat($seat);
            $done = false;
            $dons = [];
            foreach ($side->dons as $don) {
                $take = !$done && $origin->matches($don);
                $done = $done || $take;
                $dons[] = $take ? $don->withState(DonState::Deck) : $don;
            }
            $state = $state->withSeat($side->withDons($dons));
        }

        return $state;
    }

    private static function restCard(GameState $state, int $seat, string $cardId): GameState
    {
        $side = $state->seat($seat);
        $zone = CostPlan::zoneOf($state, $seat, $cardId, true) ?? throw new \LogicException('Checked on the field.');
        $cards = array_map(
            static fn (CardInstance $card): CardInstance => $card->id === $cardId
                ? $card->withOrientation(Orientation::Rested)
                : $card,
            $side->zone($zone)->cards,
        );

        return $state->withSeat($side->withZone(new CardZone($zone, $cards)));
    }

    /** @param list<string> $ids */
    private static function trashed(GameState $state, int $seat, array $ids): GameState
    {
        foreach ($ids as $id) {
            $state = MoveCard::inGame($state, $seat, $id, ZoneKind::Hand, ZoneKind::Trash);
        }

        return $state;
    }

    /**
     * `CostReading#placer-de-la-main` — the cards of the hand to the bottom of the deck in the order of their selection
     * (the last the bottom card), or one to its top.
     *
     * @param list<string> $ids
     */
    private static function placed(GameState $state, int $seat, array $ids, bool $toTop, string $cardId): GameState
    {
        foreach ($ids as $id) { // CostPart#avec-cette-carte: the card itself from its area, in the order given
            $from = $id === $cardId ? CostPlan::zoneOf($state, $seat, $id, false) ?? ZoneKind::Hand : ZoneKind::Hand;
            $state = MoveCard::inGame($state, $seat, $id, $from, ZoneKind::Deck);
        }
        if (!$toTop) {
            return $state;
        }
        $side = $state->seat($seat);
        $deck = $side->zone(ZoneKind::Deck)->cards;
        $moved = array_filter($deck, static fn (CardInstance $card): bool => in_array($card->id, $ids, true));
        $kept = array_filter($deck, static fn (CardInstance $card): bool => !in_array($card->id, $ids, true));

        return $state->withSeat($side->withZone(new CardZone(ZoneKind::Deck, [...$moved, ...$kept])));
    }

    /** @param list<string> $ids the Characters chosen, each to its owner's hand or deck (the seat's: « your ») */
    private static function returnedCards(GameState $state, int $seat, array $ids, CostPart $part): GameState
    {
        $to = $part->to ?? throw new \LogicException('A `return_field` cost says where the card goes.');
        foreach ($ids as $id) {
            $state = MoveCard::inGame($state, $seat, $id, ZoneKind::Character, $to);
            if (ZoneKind::Deck === $to && $part->toTop) {
                $side = $state->seat($seat);
                $deck = $side->zone(ZoneKind::Deck)->cards;
                $moved = array_pop($deck) ?? throw new \LogicException('The card returned to the deck is in it.');
                $state = $state->withSeat($side->withZone(new CardZone(ZoneKind::Deck, [$moved, ...$deck])));
            }
        }

        return $state;
    }

    /** @param list<string> $ids the Life card chosen, to the seat's hand — no damage, no `[Déclenchement]` (3.10.2) */
    private static function lifeToHand(GameState $state, int $seat, array $ids): GameState
    {
        foreach ($ids as $id) {
            $side = MoveCard::to($state->seat($seat), $id, ZoneKind::Life, ZoneKind::Hand, $state->turn);
            $state = $state->withSeat($side);
        }

        return $state;
    }

    /** @param list<string> $ids the Life cards chosen, each turned face up or face down where it lies (3.10.2.1) */
    private static function turned(GameState $state, int $seat, array $ids, bool $faceUp): GameState
    {
        $side = $state->seat($seat);
        $cards = array_map(
            static fn (CardInstance $card): CardInstance => in_array($card->id, $ids, true)
                ? $card->withFaceUp($faceUp)
                : $card,
            $side->zone(ZoneKind::Life)->cards,
        );

        return $state->withSeat($side->withZone(new CardZone(ZoneKind::Life, $cards)));
    }

    /** @param list<string> $ids the Life cards taken, each on top of the seat's trash (`CostPart#la-vie-defaussee`) */
    private static function lifeTrashed(GameState $state, int $seat, array $ids): GameState
    {
        foreach ($ids as $id) {
            $state = MoveCard::inGame($state, $seat, $id, ZoneKind::Life, ZoneKind::Trash);
        }

        return $state;
    }

    private static function milled(GameState $state, int $seat, int $count): GameState
    {
        foreach (array_slice($state->seat($seat)->zone(ZoneKind::Deck)->ids(), 0, $count) as $id) {
            $state = MoveCard::inGame($state, $seat, $id, ZoneKind::Deck, ZoneKind::Trash);
        }

        return $state;
    }
}
