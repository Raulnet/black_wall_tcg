<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Policy;

use App\Plugin\CyberpunkTCG\Game\Request\Offer;

/**
 * The first action in the ORDER THE ENGINE SERVES (ADR 0698): an effect request keeps the order its rules write
 * (`Offer#l-ordre-servi`, `Effect\EffectOffer#l-offre`), and that order is part of the request's contract. Three
 * policies follow it:
 *
 * - `first_targets` — to `choose_targets` (10.31.2): the first selection served, the largest one, of the first
 *   candidates in their written order — as many targets as asked; `choose_no_target` is served last;
 * - `first_option` — to `choose_option` (10.31): the option printed first, `o0`, or the first card type served;
 * - `first_arrived_effect` — to `order_effects` (10.12): the pending effect that arrived first;
 * - `first_met_replacement` — to `order_replacements` (10.28.1, 10.28.2, E8/2.23.4): the replacement met first, in
 *   the order of the areas the engine reads them in — the same order of arrival, for the replacements.
 *
 * <a id="l-ordre-servi"></a>
 * **Here, and here only, the place in the offer IS the order**: the offer of the setup and of the turn is sorted by
 * identifier, an order that means nothing (`FirstDie`, `SellCallPlayActivateAttackPass`); the offer of an effect is
 * not. An offer that is not served in a written order raises — the policy does not take the first identifier for a
 * choice.
 */
final readonly class FirstServed implements SeatPolicy
{
    public function __construct(private PolicyName $name)
    {
        $served = [PolicyName::FirstTargets, PolicyName::FirstOption, PolicyName::FirstArrivedEffect,
            PolicyName::FirstMetReplacement];
        if (!\in_array($name, $served, true)) {
            throw new \LogicException(sprintf('The policy `%s` does not take the first served.', $name->value));
        }
    }

    public function name(): PolicyName
    {
        return $this->name;
    }

    public function choose(Offer $offer): PolicyAnswer
    {
        OrderedPolicy::check($this->name, $offer);
        if (!$offer->served) {
            throw new \LogicException(sprintf(
                'The policy `%s` takes the first served, and the `%s` offer is not served in a written order.',
                $this->name->value,
                $offer->request->kind->value,
            ));
        }

        return PolicyAnswer::decided($this->name, $offer->actions[0]->id);
    }
}
