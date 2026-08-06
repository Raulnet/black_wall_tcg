<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Mulligan;

/**
 * How one seat decides its Mulligan (rule 117) — the first decision this project can make.
 *
 * `riftbound:game:init` stopped before rule 117 because "there is no decision layer"; this
 * interface is the smallest one the game admits, and that is why the mulligan was chosen to
 * carry it: 0, 1 or 2 cards is the whole space.
 *
 * Three requirements, none of them incidental:
 *
 * - **Pure and deterministic.** The same view gives the same decision, always. A simulation
 *   that cannot be replayed measures nothing, and the seed makes every other part replayable
 *   already — a policy is the one place that could break it.
 * - **It reads a `MulliganView`, never a `Player` or a `Boardgame`.** That is the whole
 *   information rule, and it is enforced by the signature rather than by discipline. See
 *   `MulliganView` for what the distinction protects.
 * - **It is named**, and the name travels with the result inside `MulliganDecision`.
 *
 * A note for whoever writes the next one: no policy here can be "right". The measurement this
 * feeds compares a policy against an *oracle* that chooses with the future known, and the gap
 * between them is the cost of not knowing. A policy that peeked would close that gap to zero
 * and read as perfect — which is why the view withholds the order rather than trusting nobody
 * looks.
 */
interface MulliganPolicy
{
    /**
     * A stable identifier, stored beside every value this policy produces. Changing it makes
     * old measurements incomparable to new ones, which is the correct consequence when the
     * behaviour changed and a lie when it did not.
     */
    public function name(): string;

    public function decide(MulliganView $view): MulliganDecision;
}
