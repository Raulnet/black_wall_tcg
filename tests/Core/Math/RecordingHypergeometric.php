<?php

declare(strict_types=1);

namespace App\Tests\Core\Math;

use App\Core\Math\Hypergeometric;

/**
 * A `Hypergeometric` that answers exactly like the real one and remembers **which
 * population** each answer was drawn from.
 *
 * It exists because the population is the one input of a hypergeometric that never shows up
 * in its output: 3 copies out of 39 and 3 out of 40 both return a number between 0 and 1,
 * both look reasonable, and only one of them is an answer about a Riftbound deck. Asserting
 * on the probabilities instead would mean recomputing every KPI by hand — which is what the
 * per-KPI tests already do, and what a guard meant to survive a KPI nobody has written yet
 * cannot do.
 *
 * `multivariateOutcomes()` is recorded as the **sum** of its groups: that sum is the
 * population it draws from, and the caller passes it split by colour rather than as a total.
 */
final class RecordingHypergeometric extends Hypergeometric
{
    /** @var list<array{population: int, method: string}> */
    public array $samples = [];

    public function none(int $population, int $wanted, int $drawn): float
    {
        $this->record($population, __FUNCTION__);

        return parent::none($population, $wanted, $drawn);
    }

    public function atLeastOne(int $population, int $wanted, int $drawn): float
    {
        $this->record($population, __FUNCTION__);

        return parent::atLeastOne($population, $wanted, $drawn);
    }

    public function exactly(int $population, int $wanted, int $drawn, int $observed): float
    {
        $this->record($population, __FUNCTION__);

        return parent::exactly($population, $wanted, $drawn, $observed);
    }

    public function atLeast(int $population, int $wanted, int $drawn, int $observed): float
    {
        $this->record($population, __FUNCTION__);

        return parent::atLeast($population, $wanted, $drawn, $observed);
    }

    public function multivariateOutcomes(array $groups, int $drawn): array
    {
        $this->record((int) array_sum($groups), __FUNCTION__);

        return parent::multivariateOutcomes($groups, $drawn);
    }

    /**
     * `binomial()` is deliberately not recorded: it is the coefficient the four laws above
     * are built from, so every call to it already sits under one of them, and its first
     * argument is not always a population — `exactly()` passes it the number of copies.
     *
     * @return list<int> the distinct populations sampled, in first-seen order
     */
    public function populations(): array
    {
        $populations = [];
        foreach ($this->samples as $sample) {
            if (!\in_array($sample['population'], $populations, true)) {
                $populations[] = $sample['population'];
            }
        }

        return $populations;
    }

    private function record(int $population, string $method): void
    {
        $this->samples[] = ['population' => $population, 'method' => $method];
    }
}
