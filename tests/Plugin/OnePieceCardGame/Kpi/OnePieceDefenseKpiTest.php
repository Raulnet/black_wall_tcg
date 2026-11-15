<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Kpi;

use App\Core\Math\Hypergeometric;
use App\Plugin\OnePieceCardGame\Entity\OnePieceCardCategory;
use App\Plugin\OnePieceCardGame\Kpi\OnePieceDefenseKpi;
use App\Plugin\OnePieceCardGame\Kpi\OnePiecePopulation;
use App\Plugin\OnePieceCardGame\Kpi\OnePieceTurnModel;
use PHPUnit\Framework\TestCase;

/**
 * `OnePieceDefenseKpi` on `Resources/Decks/demonstration-ace-rouge.txt` built in memory by
 * {@see OnePieceDemonstrationDeck} (one-piece E3/2.5, ⚖️ E3-6): every expected probability is a fraction of
 * binomials computed HERE, by {@see self::c()}, and every expected Counter value an integer fraction — never by
 * `Hypergeometric` and never a float copied from the output.
 *
 * The deck's defence, counted by hand on the list: Characters at Counter 1000 → 4 + 4 + 4 + 4 + 4 + 3 + 3 = 26 copies,
 * at Counter 2000 → 4 + 4 + 2 = 10 copies (OP18-014 and OP16-003 print none); 36 copies for a total of 46 000; the
 * `[Contre]` Event OP17-017, 4 copies; one `[Bloqueur]`, OP17-012, 4 copies of cost 2.
 */
final class OnePieceDefenseKpiTest extends TestCase
{
    private const DELTA = 1e-12;

    public function test_counter_density_counts_the_symbols_and_the_events_apart(): void
    {
        $payload = $this->kpi()->counterDensity($this->population());

        self::assertSame(
            ['by_value', 'copies', 'event_copies', 'first', 'opening_hand', 'population', 'second', 'total_value'],
            array_keys($payload),
        );
        self::assertSame([1000 => 26, 2000 => 10], $payload['by_value']);
        self::assertSame([36, 4, 50, 46000], [$payload['copies'], $payload['event_copies'], $payload['population'],
            $payload['total_value']]);
        self::assertSame(range(1, 10), array_keys($payload['first']));
    }

    public function test_counter_density_draws_the_expected_value_and_at_least_k_counters(): void
    {
        $payload = $this->kpi()->counterDensity($this->population());

        foreach (['opening_hand' => $payload['opening_hand'], 'first 1' => $payload['first'][1],
            'first 6' => $payload['first'][6], 'second 10' => $payload['second'][10]] as $label => $entry) {
            $seen = $entry['cards_seen'];
            self::assertSame(['at_least', 'cards_seen', 'expected_value'], array_keys($entry), $label);
            self::assertSame((float) ($seen * 46000) / 50, $entry['expected_value'], $label);
            self::assertSame([1, 2, 3], array_keys($entry['at_least']), $label);
            for ($k = 1; $k <= 3; ++$k) {
                $this->near($this->tail(50, 36, $seen, $k), $entry['at_least'][$k]);
            }
        }
        self::assertSame([5, 5, 10, 15], [$payload['opening_hand']['cards_seen'], $payload['first'][1]['cards_seen'],
            $payload['first'][6]['cards_seen'], $payload['second'][10]['cards_seen']]);
        self::assertSame(4600.0, $payload['opening_hand']['expected_value'], '5 × 46 000 / 50');
        $this->near(1 - $this->c(14, 5) / $this->c(50, 5), $payload['opening_hand']['at_least'][1]);
    }

    public function test_a_deck_without_counter_has_zero_counter(): void
    {
        $population = $this->deck()->ace(['OP18-014' => 4, 'OP16-003' => 2, 'OP17-019' => 2], true);
        $payload = $this->kpi()->counterDensity($population);

        self::assertSame([], $payload['by_value']);
        self::assertSame([0, 0, 0], [$payload['copies'], $payload['event_copies'], $payload['total_value']]);
        self::assertSame(
            ['at_least' => [1 => 0.0, 2 => 0.0, 3 => 0.0], 'cards_seen' => 5, 'expected_value' => 0.0],
            $payload['opening_hand'],
        );
        self::assertSame(0.0, $payload['second'][10]['at_least'][1]);
    }

    public function test_a_counter_event_never_enters_the_symbols(): void
    {
        $population = $this->deck()->of([
            'OP16-002' => [4, OnePieceCardCategory::Character, 1, 1000, [], []],
            'OP17-017' => [6, OnePieceCardCategory::Event, 1, 2000, [], ['counter']],
        ]);
        $payload = $this->kpi()->counterDensity($population);

        self::assertSame([1000 => 4], $payload['by_value']);
        self::assertSame([4, 6, 4000], [$payload['copies'], $payload['event_copies'], $payload['total_value']]);
        self::assertSame((float) (5 * 4000) / 10, $payload['opening_hand']['expected_value']);
        $this->near(1 - $this->c(6, 5) / $this->c(10, 5), $payload['opening_hand']['at_least'][1]);
    }

    public function test_blocker_density_counts_by_cost_and_draws_a_payable_blocker(): void
    {
        $payload = $this->kpi()->blockerDensity($this->population());

        self::assertSame(['by_cost', 'copies', 'first', 'population', 'second', 'without_cost'], array_keys($payload));
        self::assertSame([2 => 4], $payload['by_cost']);
        self::assertSame([4, 50, 0], [$payload['copies'], $payload['population'], $payload['without_cost']]);
        self::assertSame(['cards_seen' => 5, 'copies' => 0, 'don' => 1, 'probability' => 0.0], $payload['first'][1]);
        $first2 = $payload['first'][2];
        self::assertSame([6, 4, 3], [$first2['cards_seen'], $first2['copies'], $first2['don']]);
        $this->near(1 - $this->c(46, 6) / $this->c(50, 6), $first2['probability']);
        $second1 = $payload['second'][1];
        self::assertSame([6, 4, 2], [$second1['cards_seen'], $second1['copies'], $second1['don']]);
        $this->near(1 - $this->c(46, 6) / $this->c(50, 6), $second1['probability']);
        $this->near(1 - $this->c(46, 15) / $this->c(50, 15), $payload['second'][10]['probability']);
    }

    public function test_a_deck_without_blocker_has_zero_blocker(): void
    {
        $population = $this->deck()->of(array_diff_key(OnePieceDemonstrationDeck::ACE_DECK, ['OP17-012' => true]));
        $payload = $this->kpi()->blockerDensity($population);

        self::assertSame([], $payload['by_cost']);
        self::assertSame([0, 46, 0], [$payload['copies'], $payload['population'], $payload['without_cost']]);
        foreach (['first', 'second'] as $seat) {
            foreach ($payload[$seat] as $turn => $entry) {
                self::assertSame(0, $entry['copies'], $seat . ' turn ' . $turn);
                self::assertSame(0.0, $entry['probability'], $seat . ' turn ' . $turn);
            }
        }
    }

    public function test_the_payloads_are_sorted_and_deterministic(): void
    {
        $kpi = $this->kpi();
        $payloads = $kpi->payloads($this->population());

        self::assertSame(['blocker_density', 'counter_density'], array_keys($payloads));
        self::assertSame(json_encode($payloads), json_encode($kpi->payloads($this->population())));
    }

    private function kpi(): OnePieceDefenseKpi
    {
        return new OnePieceDefenseKpi(new Hypergeometric(), new OnePieceTurnModel());
    }

    private function deck(): OnePieceDemonstrationDeck
    {
        return new OnePieceDemonstrationDeck();
    }

    private function population(): OnePiecePopulation
    {
        return $this->deck()->ace();
    }

    private function near(float $expected, mixed $actual): void
    {
        self::assertEqualsWithDelta($expected, $actual, self::DELTA);
    }

    /**
     * P(at least `k` of `wanted` in `drawn` of `size`) = 1 − Σ_{j<k} C(wanted, j) C(size − wanted, drawn − j) /
     * C(size, drawn), by hand.
     */
    private function tail(int $size, int $wanted, int $drawn, int $k): float
    {
        $below = 0.0;
        for ($j = 0; $j < $k; ++$j) {
            $below += $this->c($wanted, $j) * $this->c($size - $wanted, $drawn - $j);
        }

        return 1 - $below / $this->c($size, $drawn);
    }

    /**
     * C(n, k) in integers — the test's own binomial, never `Hypergeometric::binomial()`.
     */
    private function c(int $n, int $k): float
    {
        if ($k < 0 || $k > $n) {
            return 0.0;
        }
        $result = 1;
        for ($i = 1; $i <= $k; ++$i) {
            $result = intdiv($result * ($n - $k + $i), $i);
        }

        return (float) $result;
    }
}
