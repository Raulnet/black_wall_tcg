<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Play;

use App\Plugin\OnePieceCardGame\Entity\OnePieceCardCategory;
use App\Plugin\OnePieceCardGame\Game\Battle\CounterEvents;
use App\Plugin\OnePieceCardGame\Game\Card\CompiledEffect;
use App\Plugin\OnePieceCardGame\Game\Card\CompiledTexts;
use App\Plugin\OnePieceCardGame\Game\Card\PrintedCards;
use App\Plugin\OnePieceCardGame\Game\Cost\ActivatedEffects;
use App\Plugin\OnePieceCardGame\Game\Cost\CostPart;
use App\Plugin\OnePieceCardGame\Game\Cost\CostPlan;
use App\Plugin\OnePieceCardGame\Game\Cost\CostReading;
use App\Plugin\OnePieceCardGame\Game\Cost\Restrictions;
use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\Resolve\HeadCondition;
use App\Plugin\OnePieceCardGame\Game\State\CardInstance;
use App\Plugin\OnePieceCardGame\Game\State\GameState;

/**
 * ADR 0255, 2.7.3, 8.3.1 — the cost an Event played FROM THE HAND for its `[Principale]` owes beyond its own: the
 * cost its `[Principale]` effect prints before its two points with no « You may » (`DON!! −2:`, 8.3.1.6). Playing the
 * Event IS the action (6.5.3.1): its effect's cost is owed in full with the card's, without a second question.
 *
 * <a id="l-ordre"></a>
 * **The order** read in 2.7.3 then 8.3.1: the Event revealed, its cost rested, the Event placed in the trash « pour
 * l'activer », then the activation cost of the effect activated. So both are ONE payment (ADR 0224: the play with its
 * payment, one fact), planned and paid on the state where the Event is already in the trash
 * (`Battle/CounterEvents::discarded()`, the reading of an Event's `[Contre]`): the card's cost first, then the effect's
 * actions in printed order (8.3.1.1). The payment is the `play_card` fact's (`PlayApplier`).
 *
 * <a id="offert"></a>
 * **Offered only when payable in full** (8.3.1.3): the card's cost in active DON!!, then the effect's cost, on that
 * state; and its conditions (`Cost/Restrictions`) holding then. Played in the Counter step for its `[Contre]`, this
 * cost is not owed: each way engages the cost of the effect played, and that one only (`Battle/CounterEvents`).
 *
 * <a id="si-de-tete"></a>
 * **Not offered when the head « si » of its `[Principale]` is false** (ADR 0263, `refused()`): playing the Event is
 * activating that effect (ADR 0255), and an effect whose « si » is false is not proposed — so neither is the Event,
 * which would be played for nothing; read on the state where it is in the trash, like its conditions. A « si » the
 * engine does not read, or an effect it would skip, is not « false »: the Event stays offered as below. A
 * `[Principale]` that prints a cost of its own before its two points (« You may rest 6 of your DON!! cards: If … ») is
 * offered whatever the condition (ADR 0264): its « si » is read after that cost; the card's cost is not its effect's.
 *
 * <a id="saute"></a>
 * **An effect the engine would skip owes nothing** (`Cost/ActivatedEffects::gap()`, the reading of every activation):
 * a cost is never paid for an effect the engine could not apply. Such an Event is still offered for its own cost and
 * played for nothing — its `[Principale]` skipped with its cause, counted by the measure (fiche 3.6.6, B.4).
 */
#[Draft]
final readonly class EventMainCost
{
    public function __construct(
        private CompiledTexts $texts,
        private PrintedCards $cards,
        private CurrentCost $cost,
        private ActivatedEffects $activated,
        private CostPlan $plan,
        private HeadCondition $head,
    ) {
    }

    /** Whether playing `$card` of `$seat`'s hand owes its `[Principale]`'s cost with its own. */
    public function owes(GameState $state, int $seat, CardInstance $card): bool
    {
        return [] !== $this->owed($state, $seat, $card);
    }

    /**
     * ADR 0263 — whether playing `$card` of `$seat`'s hand for its `[Principale]` is refused by the rule: an Event
     * whose `[Principale]` the engine executes (no gap) and whose head « si » is false (`Resolve/HeadCondition`).
     */
    public function refused(GameState $state, int $seat, CardInstance $card): bool
    {
        $effect = $this->effect($card->cardNumber);
        if (null === $effect) {
            return false;
        }
        $discarded = CounterEvents::discarded($state, $seat, $card->id);

        return null === $this->activated->gap($discarded, $seat, $effect)
            && $this->head->fails($discarded, $seat, $card->id, $effect);
    }

    /**
     * The whole payment of playing the Event `$card` — its cost in DON!! rested, then its `[Principale]`'s —, or null
     * when it cannot be paid in full now, or when its effect's conditions do not hold.
     *
     * @return list<CostPart>|null
     */
    public function parts(GameState $state, int $seat, CardInstance $card): ?array
    {
        if ($this->refused($state, $seat, $card)) {
            return null;
        }
        $owed = $this->owed($state, $seat, $card);
        $effect = $this->effect($card->cardNumber);
        $discarded = CounterEvents::discarded($state, $seat, $card->id);
        if (null !== $effect && [] !== $owed
            && null !== Restrictions::failed($discarded, $seat, $card->id, $effect->node)) {
            return null;
        }
        $cost = $this->cost->of($state, $card);
        $parts = [...(0 < $cost ? [new CostPart(CostPart::REST_DON, $cost)] : []), ...$owed];

        return $this->plan->payable($discarded, $seat, $card->id, $parts) ? $parts : null;
    }

    /** @return list<CostPart> the `[Principale]`'s cost the play owes — none when the effect has none to pay then */
    private function owed(GameState $state, int $seat, CardInstance $card): array
    {
        $effect = $this->effect($card->cardNumber);
        $node = $effect?->node->node('cost');
        if (null === $effect || null === $node || !CostReading::paidByActivation($effect->node)) {
            return [];
        }
        $discarded = CounterEvents::discarded($state, $seat, $card->id);
        $parts = CostReading::parts($node);

        return is_array($parts) && null === $this->activated->gap($discarded, $seat, $effect) ? $parts : [];
    }

    /** 10.2.3.1 — the one `[Principale]` effect of an Event's text, or null (not an Event, none, or several). */
    private function effect(string $number): ?CompiledEffect
    {
        if (OnePieceCardCategory::Event !== $this->cards->card($number)->category) {
            return null;
        }
        $mains = array_values(array_filter(
            $this->texts->effects($number),
            static fn (CompiledEffect $effect): bool => CompiledEffect::TEXT === $effect->section
                && $effect->opensOn(CostReading::MAIN),
        ));

        return 1 === count($mains) ? $mains[0] : null;
    }
}
