<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\Simulation;

/**
 * What one seat's Mulligan policy produced **from one side of the turn order** — a simulated
 * value, on its own axis.
 *
 * **Being on the play is part of the problem, not part of the noise**, which is why it keys a
 * measurement rather than being averaged inside one. Rule 485.7 gives the seat going second an
 * extra Rune in its first Channel Phase, so it can pay for more on turn 1 — and
 * `UnplayableFirstTurnPolicy` reads exactly that number to decide what is unplayable. The two
 * sides are therefore two different decision problems on the same deck, and a single average over
 * both would describe a match nobody plays.
 *
 * The first version of this class did average them, and the resulting gap against the closed form
 * (+0.1223 on one corpus deck) looked like a finding about mulligans. It was rule 485.7.
 *
 * It is not a KPI and must never be written into one. A KPI answers a probability computed in
 * closed form; this answers "what did a named strategy do", which is noisy, depends on a policy
 * and depends on how many runs were paid for. `maxUses` got the same treatment for the same
 * reason.
 *
 * **Everything needed to reproduce it travels with it**: the policy name, the **criterion** name,
 * the run count, the seed and the side. A simulated value missing any of them is not comparable to
 * another — and the criterion joined that list last, in step 10, when a second plan became
 * expressible and the field stopped being a constant.
 *
 * `keepableClosedForm` is KPI 11 computed **with the matching `onThePlay`**, carried for the gap
 * and never as something the sampling validates: the closed form is exact given its own
 * assumption, and sampling it would only reproduce it with noise.
 */
final readonly class MulliganMeasurement
{
    /**
     * @param bool $onThePlay whether this measurement covers the runs where the seat drew the
     *                        First Player slot (115). The other side gets its own object
     * @param array<int, int> $setAsideDistribution m => how many runs set aside exactly m cards.
     *                                              The quantity no KPI can give, because every KPI
     *                                              imposes m rather than observing it
     * @param array<int, float> $afterMulliganClosedForm KPI 11's `afterMulligan`, m => probability
     */
    public function __construct(
        public int $seatIndex,
        public string $deckName,
        public string $policyName,
        /**
         * The plan this hand was scored against. Beside the policy name and for the same reason,
         * one step further: two seats can share a policy and be judged on different plans, and
         * two numbers of the same shape in the same field would then answer different questions.
         * Since step 10 the pair (policy, criterion) is what identifies a measurement — the
         * diagonal of that pair is a tautology, so neither name alone is enough to place a value.
         */
        public string $criterionName,
        public bool $onThePlay,
        public int $runs,
        public int $baseSeed,
        public array $setAsideDistribution,
        public float $keepableSimulated,
        public float $keepableClosedForm,
        public array $afterMulliganClosedForm,
    ) {
    }

    /** Rules 315.3.b and 485.7 — the number the policy forecast turn 1 with. */
    public function runesAtTurnOne(): int
    {
        return $this->onThePlay ? 2 : 3;
    }

    public function side(): string
    {
        return $this->onThePlay ? 'on the play' : 'on the draw';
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
     * What a seat holding to this policy actually kept, minus what the closed form says it keeps
     * before any mulligan — **on the same side of the turn order**.
     *
     * Positive means the policy bought something. It is not an error term: neither number is
     * wrong, they answer different questions. With the `keep` policy, which sets nothing aside, it
     * is the one place the two can be expected to agree — and does, to within sampling noise.
     */
    public function gapAgainstClosedForm(): float
    {
        return $this->keepableSimulated - $this->keepableClosedForm;
    }
}
