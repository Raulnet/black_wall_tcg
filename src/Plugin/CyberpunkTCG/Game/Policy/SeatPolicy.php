<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Policy;

use App\Plugin\CyberpunkTCG\Game\Request\Offer;

/**
 * THE contract of a CPU seat policy (ADR 0065): it reads a VIEW — the request open and the list of its legal actions,
 * `Offer` — and returns the identifier of one of them with its own name. It never reads the state: no zone, no hand,
 * no seed. No rule knows it; the rule judges the identifier again (`Offer::judge()`).
 *
 * A policy answers ONE request kind (`PolicyName::answers()`); it is handed only offers of that kind
 * ({@see SeatProfile::answer()}), and refuses any other.
 */
interface SeatPolicy
{
    public function name(): PolicyName;

    /** @throws \LogicException when the offer is not of this policy's request, or lacks the answer it gives */
    public function choose(Offer $offer): PolicyAnswer;
}
