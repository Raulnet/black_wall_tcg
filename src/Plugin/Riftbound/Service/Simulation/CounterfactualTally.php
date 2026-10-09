<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\Simulation;

use App\Core\Deck\Entity\Deck;
use App\Plugin\Riftbound\Game\Decision\Mulligan\MulliganPolicy;

/**
 * The counters the counterfactual fills, kept out of the runner so that neither has to hold both
 * the replay logic and four levels of array.
 *
 * **Keyed by seat *and* side**, never averaged across the two. Rule 487.7 gives the seat going
 * second an extra Rune and the policy reads that number, so one deck faces two different decisions
 * — a single figure over both would describe a match nobody plays. Task 6 learned this the
 * expensive way: a +0.12 gap that looked like a finding about mulligans was the turn order.
 */
final class CounterfactualTally
{
    /** @var array<int, array<int, int>> [seat][side] => runs */
    private array $runs = [];

    /** @var array<int, array<int, array<int, int>>> [seat][side][turn] => times the policy held */
    private array $policy = [];

    /** @var array<int, array<int, array<int, int>>> [seat][side][turn] => times any branch held */
    private array $oracle = [];

    /** @var array<int, array<int, array<int, int>>> [seat][side][turn] => times the policy matched the best */
    private array $best = [];

    /**
     * @param list<int> $seats
     * @param list<int> $turns
     */
    public function __construct(array $seats, array $turns)
    {
        foreach ($seats as $seat) {
            foreach ([0, 1] as $side) {
                $this->runs[$seat][$side] = 0;
                foreach ($turns as $turn) {
                    $this->policy[$seat][$side][$turn] = 0;
                    $this->oracle[$seat][$side][$turn] = 0;
                    $this->best[$seat][$side][$turn] = 0;
                }
            }
        }
    }

    /**
     * @param list<int>        $turns
     * @param array<int, bool> $policyHeld
     * @param array<int, bool> $oracleHeld
     */
    public function record(int $seat, bool $onThePlay, array $turns, array $policyHeld, array $oracleHeld): void
    {
        $side = $onThePlay ? 1 : 0;
        ++$this->runs[$seat][$side];

        foreach ($turns as $turn) {
            $policyHolds = $policyHeld[$turn] ?? false;
            $oracleHolds = $oracleHeld[$turn] ?? false;

            $this->policy[$seat][$side][$turn] += $policyHolds ? 1 : 0;
            $this->oracle[$seat][$side][$turn] += $oracleHolds ? 1 : 0;
            // "As good as the best available" — the only honest thing a ceiling can say about a
            // strategy, since the ceiling itself is not one.
            $this->best[$seat][$side][$turn] += $policyHolds === $oracleHolds ? 1 : 0;
        }
    }

    /**
     * @param array<int, Deck>           $decks
     * @param array<int, MulliganPolicy> $policies
     * @param list<int>                  $turns
     *
     * @return list<MulliganCounterfactual>
     */
    public function measurements(array $decks, array $policies, int $baseSeed, array $turns): array
    {
        $out = [];
        foreach ($this->runs as $seat => $bySide) {
            foreach ([1 => true, 0 => false] as $side => $onThePlay) {
                $seen = $bySide[$side];

                $out[] = new MulliganCounterfactual(
                    seatIndex: $seat,
                    deckName: $decks[$seat]->getName() ?? sprintf('deck %d', $seat),
                    policyName: $policies[$seat]->name(),
                    onThePlay: $onThePlay,
                    runs: $seen,
                    baseSeed: $baseSeed,
                    branchesPerRun: 11,
                    policyHolds: $this->share($this->policy[$seat][$side], $seen, $turns),
                    oracleHolds: $this->share($this->oracle[$seat][$side], $seen, $turns),
                    policyBestAtTurn: $this->share($this->best[$seat][$side], $seen, $turns),
                );
            }
        }

        return $out;
    }

    /**
     * @param array<int, int> $counts
     * @param list<int>       $turns
     *
     * @return array<int, float>
     */
    private function share(array $counts, int $runs, array $turns): array
    {
        $shares = [];
        foreach ($turns as $turn) {
            // Cast, and not decoration: PHP's `/` returns an **int** when the division is exact,
            // so 20 runs out of 20 would put an int into an array this class promises holds floats.
            $shares[$turn] = $runs > 0 ? (float) (($counts[$turn] ?? 0) / $runs) : 0.0;
        }

        return $shares;
    }
}
