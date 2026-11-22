<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Battle;

use App\Plugin\OnePieceCardGame\Entity\OnePieceCardCategory;
use App\Plugin\OnePieceCardGame\Game\Card\CompiledEffect;
use App\Plugin\OnePieceCardGame\Game\Card\CompiledTexts;
use App\Plugin\OnePieceCardGame\Game\Card\PrintedCards;
use App\Plugin\OnePieceCardGame\Game\Cost\ActivatedEffects;
use App\Plugin\OnePieceCardGame\Game\Cost\CostPart;
use App\Plugin\OnePieceCardGame\Game\Cost\CostPlan;
use App\Plugin\OnePieceCardGame\Game\Cost\CostReading;
use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\Move\MoveCard;
use App\Plugin\OnePieceCardGame\Game\Play\CurrentCost;
use App\Plugin\OnePieceCardGame\Game\State\CardInstance;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;

/**
 * 7.1.3.1.2, 10.2.4.1, 2.7.3 — the Events with `[Contre]` the attacked seat may activate at its Counter step: « le
 * joueur attaqué peut s'acquitter du coût d'une carte Événement de sa main ayant [Contre], puis la défausser pour
 * activer l'effet [Contre] ».
 *
 * <a id="activable"></a>
 * **An Event is offered** when its text prints ONE `[Contre]` effect (a `counter` window; no card of the decks prints
 * two), whatever its cost (a « - » is 0, ADR 0253: no DON!! is rested), when the engine can
 * execute that effect in full — the SAME reading as an `[Activation : Principale]` (`Cost/ActivatedEffects::gap()`):
 * an effect the engine would skip is not offered, and `Cost/UnofferedActivations::inHand()` names it —, when its
 * conditions hold (`Cost/ActivatedEffects::refused()`) and when the whole cost can be paid (8.3.1.3, `Cost/CostPlan`).
 * A false head « si » keeps nothing from being offered (ADR 0309): `idle()` says so to the offer.
 *
 * <a id="le-cout"></a>
 * **The cost is one payment** (ADR 0224: the activation with its cost, one fact): the Event's current cost in active
 * DON!! of the cost area, rested (2.7.3), then the `[Contre]` effect's own cost in printed order (8.3.1.1) — the
 * effect is activated by playing the Event, so its cost is paid then (`CostReading::paidByActivation()`). It is
 * planned and paid on the state where the Event is already in the trash (`discarded()`): « puis la défausser » comes
 * before the effect is activated, so a cost that trashes cards from the hand never takes the Event itself.
 */
#[Draft]
final readonly class CounterEvents
{
    public function __construct(
        private CompiledTexts $texts,
        private PrintedCards $cards,
        private CurrentCost $cost,
        private ActivatedEffects $activated,
        private CostPlan $plan,
    ) {
    }

    /** @return list<string> the Events of `$seat`'s hand it may activate now at its Counter step, in hand order */
    public function offered(GameState $state, int $seat): array
    {
        $ids = [];
        foreach ($state->seat($seat)->zone(ZoneKind::Hand)->cards as $card) {
            if (null !== $this->parts($state, $seat, $card)) {
                $ids[] = $card->id;
            }
        }

        return $ids;
    }

    /** 10.2.4.1 — the one `[Contre]` effect an Event prints, or null (not an Event, none, or more than one). */
    public function effect(string $number): ?CompiledEffect
    {
        if (OnePieceCardCategory::Event !== $this->cards->card($number)->category) {
            return null;
        }
        $counters = array_values(array_filter(
            $this->texts->effects($number),
            static fn (CompiledEffect $effect): bool => CompiledEffect::TEXT === $effect->section
                && 'activated' === $effect->node->string('category') && $effect->opensOn(CostReading::COUNTER),
        ));

        return 1 === count($counters) ? $counters[0] : null;
    }

    /**
     * The cost activating the Event `$card` of `$seat`'s hand pays — its own cost in DON!! rested, then its `[Contre]`
     * effect's —, or null when it may not be activated now.
     *
     * @return list<CostPart>|null
     */
    public function parts(GameState $state, int $seat, CardInstance $card): ?array
    {
        $effect = $this->effect($card->cardNumber);
        if (null === $effect || null !== $this->activated->gap($state, $seat, $effect)) {
            return null;
        }
        $cost = $this->cost->of($state, $card);
        $discarded = self::discarded($state, $seat, $card->id);
        if (null !== $this->activated->refused($discarded, $seat, $card->id, $effect)) { // 8.3.2
            return null;
        }
        $node = $effect->node->node('cost');
        $own = null === $node ? [] : CostReading::parts($node);
        if (!is_array($own)) {
            return null;
        }
        $parts = [...(0 < $cost ? [new CostPart(CostPart::REST_DON, $cost)] : []), ...$own];

        return $this->plan->payable($discarded, $seat, $card->id, $parts) ? $parts : null;
    }

    /**
     * ADR 0309 — whether activating the Event `$card` at the Counter step would apply nothing: its `[Contre]`'s head
     * « si » is false on the state where it is in the trash. A view for the offer, never a refusal.
     */
    public function idle(GameState $state, int $seat, CardInstance $card): bool
    {
        $effect = $this->effect($card->cardNumber);

        return null !== $effect
            && $this->activated->idle(self::discarded($state, $seat, $card->id), $seat, $card->id, $effect);
    }

    /** 2.7.3 — the state where the Event `$cardId`, revealed, is placed on top of `$seat`'s trash. */
    public static function discarded(GameState $state, int $seat, string $cardId): GameState
    {
        $side = MoveCard::to($state->seat($seat), $cardId, ZoneKind::Hand, ZoneKind::Trash, $state->turn);

        return $state->withSeat($side);
    }
}
