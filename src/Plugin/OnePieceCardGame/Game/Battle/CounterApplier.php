<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Battle;

use App\Plugin\OnePieceCardGame\Game\Cost\CostApplier;
use App\Plugin\OnePieceCardGame\Game\Cost\CostReading;
use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\Fact\Fact;
use App\Plugin\OnePieceCardGame\Game\Fact\FactApplier;
use App\Plugin\OnePieceCardGame\Game\Fact\FactKind;
use App\Plugin\OnePieceCardGame\Game\Move\MoveCard;
use App\Plugin\OnePieceCardGame\Game\Request\RequestKind;
use App\Plugin\OnePieceCardGame\Game\Resolve\EventActivations;
use App\Plugin\OnePieceCardGame\Game\State\ActiveEffect;
use App\Plugin\OnePieceCardGame\Game\State\BattleStep;
use App\Plugin\OnePieceCardGame\Game\State\EffectDuration;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\Modification;
use App\Plugin\OnePieceCardGame\Game\State\ModifiedValue;
use App\Plugin\OnePieceCardGame\Game\State\QueuedEffect;
use App\Plugin\OnePieceCardGame\Game\State\StateEffects;
use App\Plugin\OnePieceCardGame\Game\State\StateResolution;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;

/**
 * 7.1.3 — the `counter` fact: ONE counter action of the attacked seat, or the end of its Counter step. What it
 * designates says which:
 *
 * <a id="symbole"></a>
 * - **a Character of the hand, then the card receiving its Counter** (7.1.3.1.1): the Character goes on top of the
 *   trash (« défausser depuis sa main »), and an effect in progress `power` + its Counter now (`CounterValues`),
 *   of the seat that countered, on the card received, lasting `this_battle` — so it ends at the End of the battle with
 *   the effects of the non-active seat (7.1.5.4). Its source effect is `counter`: the symbol is printed, not a text
 *   effect of the artefact. It carries no payment.
 * - **an Event of the hand** (7.1.3.1.2, 2.7.3): its cost and its `[Contre]` effect's paid as the payment says
 *   (`CostApplier`, on the state where the Event is already on top of the trash, `CounterEvents::discarded()`), then
 *   its
 *   `[Contre]` effect joins the queue, window `counter`, resolved from the trash (`Resolve/ResolveEffects`) — executed
 *   in full or skipped with its cause like any effect.
 * - **nothing** — « Ne pas contrer »: the step ends through `BattleSteps::after()`, which reads the guard of a changed
 *   zone (7.1.3.1.3) and goes to the Damage step or the End.
 *
 * After a counter the step STAYS at Counter, nothing pending: `CounterStep` poses the request again once any effect has
 * resolved (8.6.3), or goes on when nothing is left to counter with. A counter never touches `Battle::$damages`, fixed
 * at the Damage step. It refuses (`\DomainException`, with the rule) a seat that is not asked, a step that is not
 * Counter, a card that cannot counter, a receiver that cannot receive, a payment that does not pay.
 */
#[Draft]
final readonly class CounterApplier implements FactApplier
{
    public const string SYMBOL = 'counter';

    public function __construct(
        private CounterValues $values,
        private CounterEvents $events,
        private CostApplier $costs,
        private ?EventActivations $activations = null,
    ) {
    }

    public function kinds(): array
    {
        return [FactKind::Counter];
    }

    public function apply(GameState $state, Fact $fact): GameState
    {
        $pending = $state->pending;
        $battle = $state->battle;
        if (null === $pending || RequestKind::Counter !== $pending->kind || $pending->seat !== $fact->seat
            || null === $battle || BattleStep::Counter !== $battle->step) {
            throw new \DomainException(sprintf('Seat %d is not asked to counter (7.1.3.1).', $fact->seat));
        }
        $state = $state->withPending(null);
        if ([] === $fact->cards && $fact->payment->isNone()) {
            return BattleSteps::after($state, $battle, BattleStep::Damage);
        }
        $hand = $state->seat($fact->seat)->zone(ZoneKind::Hand);
        $counter = in_array($fact->cards[0] ?? '', $hand->ids(), true)
            ? $state->seat($fact->seat)->cardsById()[$fact->cards[0]]
            : throw new \DomainException(sprintf(
                'A counter designates a card of seat %d\'s hand, not [%s] (7.1.3.1).',
                $fact->seat,
                implode(', ', $fact->cards),
            ));

        return null !== $this->values->value($state, $fact->seat, $counter)
            ? $this->symbol($state, $fact)
            : $this->event($state, $fact);
    }

    /** 7.1.3.1.1 — the Character trashed from the hand, its Counter added to the card received for this battle. */
    private function symbol(GameState $state, Fact $fact): GameState
    {
        [$card, $receiver] = 2 === count($fact->cards) ? $fact->cards : [$fact->cards[0], ''];
        if (!in_array($receiver, CounterValues::receivers($state, $fact->seat), true) || !$fact->payment->isNone()) {
            throw new \DomainException(sprintf(
                'A Counter of %s goes to the Leader or a Character of seat %d, with no payment (7.1.3.1.1).',
                $card,
                $fact->seat,
            ));
        }
        $instance = $state->seat($fact->seat)->cardsById()[$card];
        $value = $this->values->value($state, $fact->seat, $instance)
            ?? throw new \LogicException('Checked: the card has a Counter.');
        $state = MoveCard::inGame($state, $fact->seat, $card, ZoneKind::Hand, ZoneKind::Trash);
        $added = new ActiveEffect(
            $fact->seat,
            new Modification(ModifiedValue::Power, $card, self::SYMBOL, $value),
            [$receiver],
            EffectDuration::ThisBattle,
        );

        return StateEffects::replaced($state, $state->effects->with($added));
    }

    /** 7.1.3.1.2 — the Event paid for, placed on top of the trash, its `[Contre]` effect activated. */
    private function event(GameState $state, Fact $fact): GameState
    {
        $seat = $fact->seat;
        $card = $state->seat($seat)->cardsById()[$fact->cards[0]];
        $parts = 1 === count($fact->cards) ? $this->events->parts($state, $seat, $card) : null;
        $effect = $this->events->effect($card->cardNumber);
        if (null === $parts || null === $effect) {
            throw new \DomainException(sprintf(
                'Seat %d cannot counter with [%s] now (7.1.3.1.2).',
                $seat,
                implode(', ', $fact->cards),
            ));
        }
        $discarded = CounterEvents::discarded($state, $seat, $card->id);
        $queued = new QueuedEffect($seat, $card->id, $card->cardNumber, $effect->id(), CostReading::COUNTER);
        if (CostApplier::knocksOut($parts)) { // Cost/CostApplier#apres: the [Contre] before what the K.O. opens
            $state = StateResolution::replaced($discarded, $discarded->resolution->queued($queued));
            $state = $this->costs->pay($state, $seat, $card->id, $parts, $fact->payment);
        } else {
            $state = $this->costs->pay($discarded, $seat, $card->id, $parts, $fact->payment);
            $state = StateResolution::replaced($state, $state->resolution->queued($queued));
        }

        return $this->activations?->opened($state, $seat) ?? $state; // Resolve/EventActivations: after the [Contre]
    }
}
