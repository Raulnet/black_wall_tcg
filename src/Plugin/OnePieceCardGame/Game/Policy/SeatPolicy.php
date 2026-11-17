<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Policy;

use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\Request\Offer;

/**
 * THE contract of a CPU seat policy (E5-9, ADR 0065): it is handed an offer and returns the identifier of one of its
 * actions. Nothing else: it reads neither the state nor the rules, and no rule knows it.
 *
 * <a id="ce-qu-elle-recoit"></a>
 * **What it receives** is the offer as a CPU sees it ({@see CpuAnswers}): the request and its legal actions minus the
 * gestures of the payment buffer, which a CPU seat never decides (ADR 0224). **Its chance is its own**
 * ({@see PolicyChance}): handed in and handed back, never `Game/Chance`, so that a policy that draws never shifts the
 * game's shuffles. A policy that does not draw returns the chance unchanged.
 *
 * The identifier returned must be one of the offer's: the caller judges it again through the referee, and a refusal
 * there is a defect of the engine, said as such (`Run/DraftGame`).
 */
#[Draft]
interface SeatPolicy
{
    public function name(): PolicyName;

    public function choose(Offer $offer, PolicyChance $chance): PolicyAnswer;
}
