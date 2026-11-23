<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Play;

use App\Plugin\OnePieceCardGame\Entity\OnePieceCardCategory;
use App\Plugin\OnePieceCardGame\Game\Cost\CostApplier;
use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\Fact\Fact;
use App\Plugin\OnePieceCardGame\Game\Fact\FactApplier;
use App\Plugin\OnePieceCardGame\Game\Fact\FactKind;
use App\Plugin\OnePieceCardGame\Game\Move\MoveCard;
use App\Plugin\OnePieceCardGame\Game\Request\RequestKind;
use App\Plugin\OnePieceCardGame\Game\Resolve\PlayerProhibitions;
use App\Plugin\OnePieceCardGame\Game\State\CardInstance;
use App\Plugin\OnePieceCardGame\Game\State\DonCard;
use App\Plugin\OnePieceCardGame\Game\State\DonState;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\PendingRequest;
use App\Plugin\OnePieceCardGame\Game\State\SeatState;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;

/**
 * 6.5.3, 2.7 — a card played from the hand, its payment applied; and 3.7.6.1, the Character discarded for a sixth.
 *
 * <a id="jouer"></a>
 * **`play_card`** (6.5.3.1) answers the `main` request of its seat. The card is in the hand and playable
 * (`PlayableCards`); the payment rests EXACTLY the current cost (`CurrentCost`) and nothing else (2.7.2 → 2.7.4) — the
 * first active DON!! of the cost area, in identity order, since they are interchangeable (3.9.2). Then, by category:
 * - **Character** (2.7.2, 3.7.3, 3.7.5): placed ACTIVE in the Character area, with its turn of arrival (3.7.4); at five
 *   already (3.7.6.1), it stays in the hand, revealed, and the `discard_character` request is posed, about it;
 * - **Stage** (2.7.4, 3.8.4, 3.8.5.1): the Stage in place, if any, goes to the trash, then the new one is placed
 *   active;
 * - **Event** (2.7.3): placed on top of the trash « pour l'activer », then its `[Principale]` effect — a named place.
 *   When that effect prints a cost with no « You may » (ADR 0255, `EventMainCost`), the payment pays the card's cost
 *   AND that cost, in that order (2.7.3, then 8.3.1), on the state where the Event is in the trash.
 *
 * <a id="sixieme"></a>
 * **`discard_character`** (3.7.6.1) answers that request: the Character designated goes to the trash (its DON!!
 * rested in the cost area, 6.5.5.4), then the card the request is about is placed. A rule processing: no effect
 * applies to the discard (3.7.6.1.1), so nothing is called between the two. The order read: reveal, pay (2.7.2 names
 * the payment right after the reveal), discard (3.7.6.1), place — the payment is made BEFORE the choice.
 *
 * The placement, the limit of five and the `[Jouée]` windows are `Placement`'s, which the `play` of an effect shares
 * (`Resolve/PlayByEffect`); an Event's activation stays here. Each placement ends in `PlayEffects::played()`; the
 * state is left in the Main phase with nothing pending, and `MainRequest` poses `main` again. It refuses (`\DomainException`, with the rule) what the state does not allow.
 */
#[Draft]
final readonly class PlayApplier implements FactApplier
{
    public function __construct(
        private PlayableCards $playable,
        private CurrentCost $cost,
        private Placement $placement,
        private PlayEffects $effects,
        private EventMainCost $mains,
        private CostApplier $costs,
    ) {
    }

    public function kinds(): array
    {
        return [FactKind::PlayCard, FactKind::DiscardCharacter];
    }

    public function apply(GameState $state, Fact $fact): GameState
    {
        return match ($fact->kind) {
            FactKind::PlayCard => $this->play($state, $fact),
            FactKind::DiscardCharacter => $this->discard($state, $fact),
            default => throw new \LogicException(sprintf('Playing does not apply a %s fact.', $fact->kind->value)),
        };
    }

    private function play(GameState $state, Fact $fact): GameState
    {
        $seat = $fact->seat;
        self::asked($state, $seat, RequestKind::Main);
        $card = self::designated($state->seat($seat), ZoneKind::Hand, $fact, '6.5.3.1');
        if (!$this->playable->isPlayable($card->cardNumber)) {
            throw new \DomainException(sprintf(
                'Card %s is neither a Character, a Stage nor an Event with [Principale] (6.5.3.1).',
                $card->id,
            ));
        }
        if (OnePieceCardCategory::Character === $this->playable->category($card->cardNumber)
            && PlayerProhibitions::forbids($state, $seat, PlayerProhibitions::PLAY_CHARACTER)) {
            throw new \DomainException(sprintf('Seat %d cannot play a Character card this turn (1.3.3).', $seat));
        }
        if ($this->mains->owes($state, $seat, $card)) {
            return $this->paidEvent($state->withPending(null), $fact, $card);
        }
        $rule = $this->playable->payingRule($card->cardNumber);
        $cost = $this->cost->of($state, $card);
        $payment = $fact->payment;
        if ($payment->rested !== $cost || [] !== $payment->returned || [] !== $payment->cards) {
            throw new \DomainException(sprintf(
                'Card %s costs %d active DON!! of the cost area; the payment rests %d (%s).',
                $card->id,
                $cost,
                $payment->rested,
                $rule,
            ));
        }
        $state = $state->withSeat(self::rest($state->seat($seat), $cost, $rule))->withPending(null);

        return match ($this->playable->category($card->cardNumber)) {
            OnePieceCardCategory::Character => $this->character($state, $seat, $card->id),
            OnePieceCardCategory::Stage => $this->stage($state, $seat, $card->id),
            default => $this->activate($state, $seat, $card->id),
        };
    }

    /** 3.7.6, 3.7.6.1 — placed, or, at five Characters already, kept revealed in the hand until one is discarded. */
    private function character(GameState $state, int $seat, string $cardId): GameState
    {
        return $this->placement->character($state, $seat, $cardId, ZoneKind::Hand);
    }

    /**
     * 3.7.6.1 — the Character designated goes to the trash, then the card the request is about is placed. While an
     * effect resolves, the request was posed by its `play` (`Resolve/PlayByEffect`): the discard alone is this fact's,
     * and the executor places the card when it goes on with that instruction.
     */
    private function discard(GameState $state, Fact $fact): GameState
    {
        $seat = $fact->seat;
        $pending = self::asked($state, $seat, RequestKind::DiscardCharacter);
        $discarded = self::designated($state->seat($seat), ZoneKind::Character, $fact, '3.7.6.1');
        $played = $pending->about[0]
            ?? throw new \LogicException('A discard_character request is about the card played.');
        $after = Placement::discarded($state, $seat, $discarded->id)->withPending(null);
        if (null !== $after->resolution->current) {
            return $after;
        }

        return $this->placement->placed($after, $seat, $played, ZoneKind::Hand, ZoneKind::Character);
    }

    private function activate(GameState $state, int $seat, string $cardId): GameState
    {
        $moved = MoveCard::to($state->seat($seat), $cardId, ZoneKind::Hand, ZoneKind::Trash, $state->turn);
        $state = $state->withSeat($moved);

        return $this->effects->eventActivated($state, $seat, $cardId);
    }

    /**
     * ADR 0255, 2.7.3, 8.3.1 — an Event whose `[Principale]` owes its cost: placed in the trash, then its cost and its
     * effect's paid as the payment says (`Cost/CostApplier`, which refuses one that does not pay both in full), then
     * its `[Principale]` activated — that cost paid, it is not asked again when the effect resolves (`CostStage`).
     */
    private function paidEvent(GameState $state, Fact $fact, CardInstance $card): GameState
    {
        $parts = $this->mains->parts($state, $fact->seat, $card) ?? throw new \DomainException(sprintf(
            'Event %s and its [Principale]\'s cost cannot be paid in full now (8.3.1.3).',
            $card->id,
        ));
        $discarded = MoveCard::to($state->seat($fact->seat), $card->id, ZoneKind::Hand, ZoneKind::Trash, $state->turn);
        $state = $this->costs->pay($state->withSeat($discarded), $fact->seat, $card->id, $parts, $fact->payment);

        return $this->effects->eventActivated($state, $fact->seat, $card->id);
    }

    /** 3.8.5.1 — the Stage already in place, if any, goes to the trash, then the new one is played. */
    private function stage(GameState $state, int $seat, string $cardId): GameState
    {
        return $this->placement->stage($state, $seat, $cardId, ZoneKind::Hand);
    }

    /** The first `$count` active DON!! of the cost area, in identity order, are rested (3.9.2: any may pay). */
    private static function rest(SeatState $seat, int $count, string $rule): SeatState
    {
        $ids = array_map(static fn (DonCard $don): string => $don->id, $seat->donsIn(DonState::Active));
        $active = array_slice($ids, 0, $count);
        if (count($active) < $count) {
            throw new \DomainException(sprintf(
                'Seat %d has %d active DON!! in its cost area, %d are owed (%s).',
                $seat->seat,
                count($active),
                $count,
                $rule,
            ));
        }

        return $seat->withDons(array_map(
            static fn (DonCard $don): DonCard => in_array($don->id, $active, true)
                ? $don->withState(DonState::Rested)
                : $don,
            $seat->dons,
        ));
    }

    private static function asked(GameState $state, int $seat, RequestKind $kind): PendingRequest
    {
        $pending = $state->pending;
        if (null === $pending || $kind !== $pending->kind || $seat !== $pending->seat) {
            throw new \DomainException(sprintf(
                'Seat %d is not asked the `%s` request (%s).',
                $seat,
                $kind->value,
                $kind->rule(),
            ));
        }

        return $pending;
    }

    private static function designated(SeatState $seat, ZoneKind $zone, Fact $fact, string $rule): CardInstance
    {
        foreach (1 === count($fact->cards) ? $seat->zone($zone)->cards : [] as $card) {
            if ($card->id === $fact->cards[0]) {
                return $card;
            }
        }

        throw new \DomainException(sprintf(
            'A %s fact designates one card of seat %d\'s %s zone, not [%s] (%s).',
            $fact->kind->value,
            $seat->seat,
            $zone->value,
            implode(', ', $fact->cards),
            $rule,
        ));
    }
}
