<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Game\Declared;

use App\Plugin\OnePieceCardGame\Game\Policy\PolicyAnswer;
use App\Plugin\OnePieceCardGame\Game\Policy\PolicyChance;
use App\Plugin\OnePieceCardGame\Game\Policy\PolicyName;
use App\Plugin\OnePieceCardGame\Game\Policy\SeatPolicy;
use App\Plugin\OnePieceCardGame\Game\Request\Offer;

/**
 * One more policy draw before each answer, moved there by hand — on the chance handed when it has a seed, on a seed of
 * its own when it has none (a declared game: its answers do not read it).
 */
final readonly class MovedDraw implements SeatPolicy
{
    public function __construct(private SeatPolicy $policy)
    {
    }

    public function name(): PolicyName
    {
        return $this->policy->name();
    }

    public function choose(Offer $offer, PolicyChance $chance): PolicyAnswer
    {
        if (null === $chance->seed) {
            (new PolicyChance(7, $chance->seat, $chance->picks))->pick(3);

            return $this->policy->choose($offer, $chance);
        }

        return $this->policy->choose($offer, $chance->pick(3)[0]);
    }
}
