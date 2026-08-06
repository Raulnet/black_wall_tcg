<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\Simulation;

/**
 * What a policy kept, what the best possible choice would have kept, and the distance between —
 * **the cost of not knowing**, for one seat on one side of the turn order.
 *
 * **The oracle is not a policy and must never be read as one.** It picks its mulligan by looking
 * at what the deck holds next, which no player can do; its number is a **ceiling**, the best any
 * strategy could reach with the future revealed. Presenting it as achievable would be the worst
 * kind of wrong — a target that looks reachable and is not.
 *
 * What the pair is good for is the difference. `costOfNotKnowing` is the share of hands where the
 * policy came away without a play **and some other choice on the same hand would have found one**.
 * It answers "can the mulligan rule be improved, and by how much": near zero means the policy is
 * already taking what the hand offers; large means there is room, and it says how much.
 *
 * **Paired on the deck, not on the outcome.** Every branch of one run reads the same shuffled
 * deck, so the difference between them is the decision and nothing else. Comparing two independent
 * samples would drown that in the noise of two different shuffles.
 *
 * The turns are the analysis window's. Turn 1 is the horizon the decision itself reasons about;
 * the later ones are where the **cards sent to the bottom** start costing something, which is the
 * one price the closed form never charges — it treats a mulligan as free extra draws.
 */
final readonly class MulliganCounterfactual
{
    /**
     * @param array<int, float> $policyHolds       turn => share of runs where the policy's own branch
     *                                             had seen a playable card by then
     * @param array<int, float> $oracleHolds       turn => share where the best of the branches had
     * @param array<int, float> $policyBestAtTurn  turn => share of runs where the policy's branch
     *                                             *was* one of the best available. A rate, not a
     *                                             score: it says how often the choice was optimal
     *                                             in hindsight, which is what a ceiling can honestly
     *                                             report about a strategy
     */
    public function __construct(
        public int $seatIndex,
        public string $deckName,
        public string $policyName,
        public bool $onThePlay,
        public int $runs,
        public int $baseSeed,
        public int $branchesPerRun,
        public array $policyHolds,
        public array $oracleHolds,
        public array $policyBestAtTurn,
    ) {
    }

    public function side(): string
    {
        return $this->onThePlay ? 'on the play' : 'on the draw';
    }

    /**
     * The gap, turn by turn. **Never negative by construction**: the oracle considers every branch
     * the policy could have taken, its own included, so a negative value would mean the enumeration
     * missed a branch rather than that the policy beat the ceiling.
     *
     * @return array<int, float>
     */
    public function costOfNotKnowing(): array
    {
        $cost = [];
        foreach ($this->oracleHolds as $turn => $oracle) {
            $cost[$turn] = $oracle - ($this->policyHolds[$turn] ?? 0.0);
        }

        return $cost;
    }
}
