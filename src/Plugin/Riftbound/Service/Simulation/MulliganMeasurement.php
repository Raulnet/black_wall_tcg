<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\Simulation;

/**
 * What one seat's Mulligan policy actually produced over N matches — **a simulated value, on its
 * own axis**.
 *
 * It is not a KPI and must never be written into one. A KPI answers a probability computed in
 * closed form; this answers "what did a named strategy do", which is a different question with a
 * different failure mode — it is noisy, it depends on a policy, and it depends on how many runs
 * were paid for. `maxUses` got the same treatment for the same reason: a number that cannot be
 * averaged with a probability lives beside it, not inside it.
 *
 * **Everything needed to reproduce it travels with it**: the policy name, the run count, and the
 * seed the runs were derived from. A simulated value missing any of the three is not comparable
 * to another one.
 *
 * `keepableClosedForm` is carried **for the gap and not for validation**. The closed form is
 * exact given its own assumption — that m is imposed from outside — and sampling it would only
 * reproduce it with noise. What the two together show is the cost of that assumption, which is
 * the only thing simulating a mulligan can add.
 */
final readonly class MulliganMeasurement
{
    /**
     * @param array<int, int> $setAsideDistribution m => how many runs set aside exactly m cards.
     *                                              This is the quantity no KPI can give, because
     *                                              every KPI imposes m rather than observing it
     * @param array<int, float> $afterMulliganClosedForm KPI 11's `afterMulligan`, m => probability
     * @param int               $onThePlayRuns           how many runs this seat drew the First
     *                                                   Player slot (115). It is here because the
     *                                                   closed form assumes `onThePlay` for
     *                                                   **both** seats, which no match satisfies —
     *                                                   see `onThePlayShare()`
     */
    public function __construct(
        public int $seatIndex,
        public string $deckName,
        public string $policyName,
        public int $runs,
        public int $baseSeed,
        public array $setAsideDistribution,
        public float $keepableSimulated,
        public float $keepableClosedForm,
        public array $afterMulliganClosedForm,
        public int $onThePlayRuns = 0,
    ) {
    }

    /**
     * How often this seat was on the play, and the reason the gap above is not only about the
     * mulligan.
     *
     * **Rule 485.7 gives the seat going second an extra Rune in its first Channel Phase**, so it
     * can pay for more on turn 1. KPI 11 reads `onThePlay` from its parameters and defaults it to
     * `true`, which is a legitimate assumption for *one* deck analysed alone and an impossible one
     * for two decks in the same match: exactly one of them is on the play.
     *
     * Measured on 20 000 setups with the `keep` policy — which sets nothing aside, so the mulligan
     * explains none of it — the gap was +0.1223 and +0.0549. Forcing both seats to two Runes, as
     * the closed form supposes, collapsed it to −0.0009 and −0.0032, i.e. Monte-Carlo noise. The
     * whole difference was 485.7.
     */
    public function onThePlayShare(): float
    {
        return $this->runs === 0 ? 0.0 : $this->onThePlayRuns / $this->runs;
    }

    /** The average number of cards this policy chose to set aside — endogenous, never imposed. */
    public function meanSetAside(): float
    {
        if ($this->runs === 0) {
            return 0.0;
        }

        $total = 0;
        foreach ($this->setAsideDistribution as $m => $count) {
            $total += $m * $count;
        }

        return $total / $this->runs;
    }

    /**
     * The gap this whole measurement exists to show: what a seat holding to a named policy
     * actually kept, minus what the closed form says a seat keeps before any mulligan.
     *
     * Positive means the policy bought something. It is **not** an error term — neither number is
     * wrong, they answer different questions.
     */
    public function gapAgainstClosedForm(): float
    {
        return $this->keepableSimulated - $this->keepableClosedForm;
    }
}
