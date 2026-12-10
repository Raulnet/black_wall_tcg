<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Request\Effect;

use App\Plugin\CyberpunkTCG\Game\Request\Turn\ActionRules;

/**
 * One effect request read from the state, before it is judged legal — cyberpunk E8/1.8, built by {@see EffectOffer}:
 * its rules (what it offers, in the order served, and why the rest is refused), what it is about, and the seats the
 * text lets choose (10.1.6, 10.2.2, 10.33).
 */
final readonly class EffectChoice
{
    /** @param list<int> $seats */
    public function __construct(public ActionRules $rules, public ?EffectAsk $ask, public array $seats)
    {
    }
}
