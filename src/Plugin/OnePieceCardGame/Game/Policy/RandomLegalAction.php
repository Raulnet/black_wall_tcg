<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Policy;

use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\Request\Offer;

/**
 * `random_legal:action` — one action of the offer drawn uniformly, every action weighing the same (E5-9).
 *
 * No preference, but not no consequence: the weight of a KIND of action is the number of actions the engine offers
 * of it, so the grain of the offer plays — a Main phase offers up to sixty `give_don` beside one end of the phase.
 */
#[Draft]
final readonly class RandomLegalAction implements SeatPolicy
{
    public function name(): PolicyName
    {
        return PolicyName::RandomLegalAction;
    }

    public function choose(Offer $offer, PolicyChance $chance): PolicyAnswer
    {
        [$chance, $index] = $chance->pick(count($offer->actions));

        return new PolicyAnswer($offer->actions[$index]->id, $chance);
    }
}
