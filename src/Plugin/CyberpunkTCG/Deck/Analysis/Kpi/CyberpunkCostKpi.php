<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Deck\Analysis\Kpi;

use App\Plugin\CyberpunkTCG\Deck\Analysis\CyberpunkDeckPopulation;
use App\Plugin\CyberpunkTCG\Deck\Analysis\CyberpunkSeat;
use App\Plugin\CyberpunkTCG\Deck\Analysis\CyberpunkTurn;

/**
 * The €$ and cost family of the Cyberpunk deck analysis — cyberpunk E5/2.5, `game-model.md#budget`, `#de-ramp`.
 *
 * - `budget_by_turn` — the two €$ tables side by side, Legends kept and one Legend gone to the field
 *   ({@see CyberpunkBudgetTables}, ADR 0580 to 0583);
 * - `cost_curve` — the main deck's copies by printed cost (3.11.1), their mean, the cards without a cost apart;
 * - `playability` — per seat and turn, under the Legends-kept ceiling: `spend_all`, P(some of the 6 + T cards seen
 *   have printed costs summing to exactly the ceiling), and `curve_top`, E(the highest printed cost at most the
 *   ceiling among them) — exact, by {@see CyberpunkCostWalk}.
 *
 * Printed costs only: a cost an effect changes (3.11.1.2, 11.11.3, 11.11.4) is not applied, each payload says so,
 * and the cards that change one are counted by the compiled-text KPIs (2.7). `playability` reads the cards SEEN, not
 * the hand after the earlier turns: a card sold or already played is not withdrawn (`reading: cards_seen`).
 */
final readonly class CyberpunkCostKpi
{
    public const string BUDGET_BY_TURN = 'budget_by_turn';
    public const string COST_CURVE = 'cost_curve';
    public const string PLAYABILITY = 'playability';

    /** The static reading of `playability`: the cards seen, nothing sold or played withdrawn. */
    public const string READING_CARDS_SEEN = 'cards_seen';

    private const array BUDGET_RULES = ['3.11.1', '4.5', '4.5.3', '5.7.2', '7.7.4', '8.6.3', '8.11.1', '11.11.1',
        '11.12.1.1'];
    private const array COST_RULES = ['3.11.1', '3.11.1.2', '3.11.2'];
    private const array PLAYABILITY_RULES = ['3.11.1', '3.11.1.2', '5.7.2', '7.7.4', '7.9.1', '8.6.4', '8.11.1',
        '11.11.1'];

    public function __construct(
        private CyberpunkBudgetTables $budget = new CyberpunkBudgetTables(),
        private CyberpunkCostWalk $walk = new CyberpunkCostWalk(),
        private CyberpunkKpiTable $table = new CyberpunkKpiTable(),
    ) {
    }

    /** @return array<string, array<mixed>> KPI id => its payload */
    public function payloads(CyberpunkDeckPopulation $population): array
    {
        return [
            self::BUDGET_BY_TURN => $this->budgetByTurn($population),
            self::COST_CURVE => $this->costCurve($population),
            self::PLAYABILITY => $this->playability($population),
        ];
    }

    /** @return array<string, mixed> */
    public function budgetByTurn(CyberpunkDeckPopulation $population): array
    {
        return [
            'rules' => self::BUDGET_RULES,
            'assumptions' => ['adr-0580', 'adr-0581', 'adr-0582', 'adr-0583'],
            'legends_kept' => ['by_seat' => $this->budget->kept()],
            'legend_gone' => $this->budget->legendGone($population),
        ];
    }

    /** @return array<string, mixed> */
    public function costCurve(CyberpunkDeckPopulation $population): array
    {
        $copies = [];
        $without = 0;
        foreach ($population->main as $card) {
            if (null === $card->cost) {
                $without += $card->copies;
                continue;
            }
            $copies[$card->cost] = ($copies[$card->cost] ?? 0) + $card->copies;
        }
        ksort($copies);
        $rows = [];
        $total = 0;
        foreach ($copies as $cost => $count) {
            $rows[] = ['cost' => $cost, 'copies' => $count];
            $total += $cost * $count;
        }
        $costed = array_sum($copies);

        return [
            'rules' => self::COST_RULES,
            'assumptions' => ['adr-0592'],
            'modified_costs_applied' => false,
            'main_size' => $population->mainSize(),
            'by_cost' => $rows,
            'without_cost' => $without,
            'average_cost' => 0 === $costed ? null : CyberpunkKpiTable::round($total / $costed),
        ];
    }

    /** @return array<string, mixed> */
    public function playability(CyberpunkDeckPopulation $population): array
    {
        $maxCost = $this->highest(static fn (CyberpunkTurn $turn): int => $turn->ceiling());
        $seen = $this->walk->walk(
            self::copiesByCost($population, $maxCost),
            $population->mainSize(),
            $this->highest(static fn (CyberpunkTurn $turn): int => $turn->cardsSeen),
            $maxCost,
        );

        return [
            'rules' => self::PLAYABILITY_RULES,
            'assumptions' => ['adr-0580', 'adr-0593'],
            'reading' => self::READING_CARDS_SEEN,
            'modified_costs_applied' => false,
            'population' => $population->mainSize(),
            'spend_all' => ['by_seat' => $this->table->bySeat(
                static fn (CyberpunkTurn $turn): float => CyberpunkKpiTable::round(
                    $seen->spendAll($turn->cardsSeen, $turn->ceiling()),
                ),
            )],
            'curve_top' => ['by_seat' => $this->table->bySeat(
                static fn (CyberpunkTurn $turn): float => CyberpunkKpiTable::round(
                    $seen->curveTop($turn->cardsSeen, $turn->ceiling()),
                ),
            )],
        ];
    }

    /**
     * The main deck's copies by printed cost, for the costs from 1 to `$maxCost` only: a card without a cost, of
     * cost 0 or above every ceiling fills no ceiling and falls in the walk's inert class.
     *
     * @return array<int, int>
     */
    private static function copiesByCost(CyberpunkDeckPopulation $population, int $maxCost): array
    {
        $copies = [];
        foreach ($population->main as $card) {
            if (null !== $card->cost && $card->cost >= 1 && $card->cost <= $maxCost) {
                $copies[$card->cost] = ($copies[$card->cost] ?? 0) + $card->copies;
            }
        }
        ksort($copies);

        return $copies;
    }

    /** @param callable(CyberpunkTurn): int $value the highest value over both seats' Legends-kept turns */
    private function highest(callable $value): int
    {
        $highest = 0;
        foreach (CyberpunkSeat::cases() as $seat) {
            foreach ($this->table->turns($seat) as $turn) {
                $highest = max($highest, $value($turn));
            }
        }

        return $highest;
    }
}
