<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Mulligan;

/**
 * What a kept hand is being judged **for** — the counterpart of `MulliganPolicy`, and deliberately
 * its mirror image.
 *
 * A policy decides; a criterion scores. Until this interface existed the two were the same object
 * in practice: the measurement asked `TurnOnePlayability` directly, the policy optimised the same
 * predicate, and the payload carried the string `at_least_one_playable_card` written by hand three
 * classes away. Nothing was wrong with the answer — but nothing could ask a different question
 * either, and that is the whole of step 10.
 *
 * **Why they must be separable.** A policy that keeps for plan P, measured against plan P, is
 * right by construction. That is a tautology, not a measurement, and the deliverable of the step
 * is the *cross* table rather than its diagonal: what a generic player costs a combo deck, and
 * what a plan costs when it is the wrong one. Two axes that cannot be named apart cannot be
 * crossed — see `document/deck-analyse/roadmap.md#etape-10-croise`.
 *
 * **Why it is named.** Same reason as a policy's name, and it bites harder here: two hands scored
 * under two different plans produce two numbers of the same shape, in the same field, that answer
 * different questions. Without the name travelling beside the value, comparing them reads as
 * legitimate. `openingHandKeep.criterion` has carried that name since before there was a second
 * criterion to distinguish it from — the socket was fitted, no second bulb was ever screwed in.
 *
 * **What a criterion may not do.** It may not be summed with another one: "holds a combo piece"
 * and "holds a playable card" are not two measurements of one thing, and their average describes
 * no deck. And it may not read the game — only the hand it is handed, and the view's declared
 * supply, exactly as a policy does. A criterion that peeked at the deck order would be an oracle,
 * which the step measures *against*, never *with*.
 */
interface MulliganCriterion
{
    /**
     * A stable identifier, stored beside every value this criterion produces — and already the
     * shape of `openingHandKeep.criterion`, so the two stay one vocabulary rather than two.
     */
    public function name(): string;

    /**
     * Whether this hand satisfies the plan.
     *
     * @param list<MulliganCardView> $hand      the cards actually held after rule 117
     * @param int                    $resources Runes available on turn 1 (315.3.b, 485.7)
     * @param array<string, int>     $supply    Domain origin id => how many Runes of it are
     *                                          available. Whether that means "in the deck" or "on
     *                                          top of it" is the caller's business: the same
     *                                          criterion is asked of a forecast and of an outcome,
     *                                          and the supply is what distinguishes them
     */
    public function isSatisfied(array $hand, int $resources, array $supply): bool;
}
