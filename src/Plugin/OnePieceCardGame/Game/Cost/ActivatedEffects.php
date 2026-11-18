<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Cost;

use App\Plugin\OnePieceCardGame\Game\Card\CompiledEffect;
use App\Plugin\OnePieceCardGame\Game\Card\CompiledTexts;
use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\Resolve\EffectCheck;
use App\Plugin\OnePieceCardGame\Game\Resolve\Gap;
use App\Plugin\OnePieceCardGame\Game\Resolve\HeadCondition;
use App\Plugin\OnePieceCardGame\Game\Resolve\Interference;
use App\Plugin\OnePieceCardGame\Game\State\CardInstance;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;
use App\Plugin\OnePieceCardGame\Game\Turn\TurnDurations;

/**
 * 6.5.4.1, 8.1.3.2 — the `[Activation : Principale]` effects a seat may activate now, from its cards on the field:
 * its Leader, its Characters, its Stage.
 *
 * <a id="activable"></a>
 * **An effect is activable** when the engine can execute it IN FULL — `Resolve/EffectCheck` and `Resolve/Interference`
 * find no gap, its cost a form `CostReading` pays — when its conditions hold (`Restrictions`: `[DON!! xX]`,
 * `[Une fois par tour]`…), when its head « si » is not false (ADR 0263, `Resolve/HeadCondition`) and when its cost
 * can be paid in full (8.3.1.3, `CostPlan`). An effect the engine would skip is not offered: an activation is the
 * player's decision, and offering one that does nothing would record a fact that changes nothing, offered again at
 * once. Such an effect is never opened, so never written as skipped.
 *
 * <a id="si-de-tete"></a>
 * **A head « si » that is false** (« [Activate: Main] [Once Per Turn] If the only Characters on your field are … »):
 * the effect is not offered (ADR 0263) — nothing is paid, its `[Une fois par tour]` is not spent, and it is offered
 * again in the same turn once the condition holds. It is read on the state of the offer. **Unless the effect prints a
 * cost before its two points** (« You may rest this Character: If … », « DON!! −1: If … »): then it is offered whatever
 * the condition (ADR 0264) — its cost paid, its `[Une fois par tour]` retained (10.2.13.1), its « si » read after the
 * cost, when its clause arrives (`Resolve/ResolveEffects`).
 */
#[Draft]
final readonly class ActivatedEffects
{
    public function __construct(
        private CompiledTexts $texts,
        private EffectCheck $check,
        private Interference $interference,
        private CostPlan $plan,
        private HeadCondition $head,
    ) {
    }

    /** @return list<array{card: string, effect: CompiledEffect}> in zone order, then text order */
    public function offered(GameState $state, int $seat): array
    {
        $offered = [];
        $side = $state->seat($seat);
        foreach ([ZoneKind::Leader, ZoneKind::Character, ZoneKind::Stage] as $zone) {
            foreach ($side->zone($zone)->cards as $card) {
                foreach ($this->texts->effects($card->cardNumber) as $effect) {
                    if ($this->activable($state, $seat, $card, $effect)) {
                        $offered[] = ['card' => $card->id, 'effect' => $effect];
                    }
                }
            }
        }

        return $offered;
    }

    /** The effect `$effectId` of `$cardId`, when the seat may activate it now; null otherwise. */
    public function find(GameState $state, int $seat, string $cardId, string $effectId): ?CompiledEffect
    {
        foreach ($this->offered($state, $seat) as $offer) {
            if ($offer['card'] === $cardId && $offer['effect']->id() === $effectId) {
                return $offer['effect'];
            }
        }

        return null;
    }

    /** Whether `$effect` is an `[Activation : Principale]` of a card's text — what this class may ever offer. */
    public static function prints(CompiledEffect $effect): bool
    {
        return CompiledEffect::TEXT === $effect->section && 'activated' === $effect->node->string('category')
            && $effect->opensOn(CostReading::ACTIVATE_MAIN);
    }

    /**
     * What keeps the engine from executing the `[Activation : Principale]` `$effect` in full now — its own text
     * (`EffectCheck`), an effect in play (`Interference`) —, or null. A condition that does not hold or a cost that
     * cannot be paid is not a gap: the rule refuses the activation, the engine does not.
     */
    public function gap(GameState $state, int $seat, CompiledEffect $effect): ?Gap
    {
        if (1 !== preg_match('/^t\d+$/', $effect->id())) {
            return Gap::engine(sprintf('identifiant d\'effet `%s`', $effect->id()), $effect->id());
        }

        return $this->check->gap($effect)
            ?? TurnDurations::gap($state, $seat, $effect)
            ?? $this->interference->gap($state, EffectCheck::verbs($effect), $seat, $effect->windows());
    }

    /**
     * 8.4.1.1 — the rule that keeps `$effect` of `$cardId` from being activated now, or null: a condition of the effect
     * (8.3.2, `Restrictions`), then its head « si » when it is false (ADR 0263, `HeadCondition::RULE`). The one reading
     * the activation and the Events (`Battle/CounterEvents`, `Play/EventMainCost`) share.
     */
    public function refused(GameState $state, int $seat, string $cardId, CompiledEffect $effect): ?string
    {
        return Restrictions::failed($state, $seat, $cardId, $effect->node)
            ?? ($this->head->fails($state, $seat, $cardId, $effect) ? HeadCondition::RULE : null);
    }

    private function activable(GameState $state, int $seat, CardInstance $card, CompiledEffect $effect): bool
    {
        $node = $effect->node;
        if (!self::prints($effect) || null !== $this->gap($state, $seat, $effect)
            || null !== $this->refused($state, $seat, $card->id, $effect)
            || null !== $this->interference->negated($state, $seat, $effect->windows())) { // 8.2.1.1: the rule refuses
            return false;
        }
        $cost = $node->node('cost');
        $parts = null === $cost ? [] : CostReading::parts($cost);

        return is_array($parts) && $this->plan->payable($state, $seat, $card->id, $parts);
    }
}
