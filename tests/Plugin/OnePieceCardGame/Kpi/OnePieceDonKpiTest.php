<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Kpi;

use App\Core\Math\Hypergeometric;
use App\Plugin\OnePieceCardGame\Entity\OnePieceCardCategory;
use App\Plugin\OnePieceCardGame\Kpi\OnePieceDonKpi;
use App\Plugin\OnePieceCardGame\Kpi\OnePiecePopulation;
use App\Plugin\OnePieceCardGame\Kpi\OnePieceTurnModel;
use PHPUnit\Framework\TestCase;

/**
 * `OnePieceDonKpi` on `Resources/Decks/demonstration-ace-rouge.txt` built in memory by
 * {@see OnePieceDemonstrationDeck} (one-piece E3/2.4, ⚖️ E3-6): every expected probability is a fraction of
 * binomials computed HERE, by {@see self::c()}, never by `Hypergeometric` and never a float copied from the output.
 *
 * The deck by cost, counted by hand on the list: cost 1 → 16 (8 Characters, 6 Events, 2 Stages), 2 → 4, 3 → 8,
 * 4 → 8, 5 → 7, 6 → 3, 7 → 2, 8 → 2; 50 cards, all with a printed cost.
 */
final class OnePieceDonKpiTest extends TestCase
{
    private const DELTA = 1e-12;

    /** The numbers of cost 1 of the list: 4 + 4 + 4 + 2 + 2 = 16 copies. */
    private const COST_ONE = ['OP16-002', 'OP16-010', 'OP17-017', 'OP17-019', 'OP16-021'];

    public function test_don_by_turn_is_the_deterministic_table_of_both_seats(): void
    {
        self::assertSame(
            [
                'don_deck' => 10,
                'first' => [1 => 1, 2 => 3, 3 => 5, 4 => 7, 5 => 9, 6 => 10, 7 => 10, 8 => 10, 9 => 10, 10 => 10],
                'second' => [1 => 2, 2 => 4, 3 => 6, 4 => 8, 5 => 10, 6 => 10, 7 => 10, 8 => 10, 9 => 10, 10 => 10],
            ],
            $this->kpi()->donByTurn(),
        );
    }

    public function test_cost_curve_counts_the_copies_by_cost_and_by_category(): void
    {
        self::assertSame(
            [
                'by_category' => [
                    'evenement' => [1 => 6],
                    'lieu' => [1 => 2],
                    'personnage' => [1 => 8, 2 => 4, 3 => 8, 4 => 8, 5 => 7, 6 => 3, 7 => 2, 8 => 2],
                ],
                'by_cost' => [1 => 16, 2 => 4, 3 => 8, 4 => 8, 5 => 7, 6 => 3, 7 => 2, 8 => 2],
                'population' => 50,
                'without_cost' => 0,
            ],
            $this->kpi()->costCurve($this->population()),
        );
    }

    public function test_a_card_without_cost_is_counted_apart_and_never_playable(): void
    {
        $population = $this->deck()->of([
            'OP16-002' => [4, OnePieceCardCategory::Character, 1, 1000, [], []],
            'XX01-001' => [6, OnePieceCardCategory::Character, null, null, [], []],
        ]);
        $kpi = $this->kpi();

        $curve = $kpi->costCurve($population);
        self::assertSame(6, $curve['without_cost']);
        self::assertSame([1 => 4], $curve['by_cost']);
        self::assertArrayNotHasKey(0, $curve['by_cost'], 'never a cost of 0');
        $playable = $kpi->playability($population)['second'][10]['playable'];
        self::assertSame(4, $playable['copies']);
        $this->near($this->hit(10, 4, 10), $playable['probability']);
        self::assertSame(1.0, $playable['probability'], '15 drawn of 10');
        $this->near($this->c(6, 5) / $this->c(10, 5), $kpi->deadHand($population)['first'][3]['probability']);
    }

    public function test_playability_draws_the_cards_seen_against_the_don_of_the_turn(): void
    {
        $payload = $this->kpi()->playability($this->population());

        self::assertSame(['first', 'population', 'second'], array_keys($payload));
        self::assertSame(range(1, 10), array_keys($payload['first']));
        $first1 = $payload['first'][1];
        self::assertSame(['cards_seen', 'don', 'exact', 'playable'], array_keys($first1));
        self::assertSame([5, 1, 16, 16], [$first1['cards_seen'], $first1['don'], $first1['exact']['copies'],
            $first1['playable']['copies']]);
        $this->near($this->hit(50, 16, 5), $first1['playable']['probability']);
        $this->near($this->hit(50, 16, 5), $first1['exact']['probability']);

        $first2 = $payload['first'][2];
        self::assertSame([6, 3, 8, 28], [$first2['cards_seen'], $first2['don'], $first2['exact']['copies'],
            $first2['playable']['copies']]);
        $this->near($this->hit(50, 28, 6), $first2['playable']['probability']);
        $this->near($this->hit(50, 8, 6), $first2['exact']['probability']);

        $second4 = $payload['second'][4];
        self::assertSame([9, 8, 2, 50], [$second4['cards_seen'], $second4['don'], $second4['exact']['copies'],
            $second4['playable']['copies']]);
        self::assertSame(1.0, $second4['playable']['probability'], 'every card costs at most 8');
        $this->near($this->hit(50, 2, 9), $second4['exact']['probability']);

        self::assertSame(['copies' => 0, 'probability' => 0.0], $payload['first'][6]['exact'], 'no card of cost 10');
    }

    public function test_dead_hand_is_the_opening_hand_without_a_card_the_don_pay(): void
    {
        $payload = $this->kpi()->deadHand($this->population());

        self::assertSame(['drawn', 'first', 'population', 'second'], array_keys($payload));
        self::assertSame([1, 2, 3], array_keys($payload['first']));
        $all = $this->c(50, 5);
        $this->near($this->c(34, 5) / $all, $payload['first'][1]['probability']);
        $this->near($this->c(22, 5) / $all, $payload['first'][2]['probability']);
        $this->near($this->c(7, 5) / $all, $payload['first'][3]['probability']);
        self::assertSame(['don' => 5, 'playable_copies' => 43], array_slice($payload['first'][3], 0, 2));
        $this->near($this->c(30, 5) / $all, $payload['second'][1]['probability']);
        self::assertSame(['don' => 2, 'playable_copies' => 20], array_slice($payload['second'][1], 0, 2));
    }

    public function test_a_deck_without_a_card_of_cost_one_has_a_dead_hand_on_the_first_turn(): void
    {
        $copies = array_diff_key(
            array_map(static fn (array $row): int => $row[0], OnePieceDemonstrationDeck::ACE_DECK),
            array_flip(self::COST_ONE),
        );
        $population = $this->deck()->ace($copies, true);
        $payload = $this->kpi()->deadHand($population);

        self::assertSame(34, $population->size());
        self::assertSame(1.0, $payload['first'][1]['probability']);
        self::assertSame(0, $payload['first'][1]['playable_copies']);
        $this->near($this->c(30, 5) / $this->c(34, 5), $payload['second'][1]['probability']);
    }

    public function test_a_deck_of_cost_one_only_is_playable_everywhere(): void
    {
        $population = $this->deck()->ace(['OP16-002' => 20, 'OP16-010' => 20, 'OP17-017' => 10], true);
        $kpi = $this->kpi();
        $payload = $kpi->playability($population);

        self::assertSame(50, $population->size());
        foreach (['first', 'second'] as $seat) {
            foreach ($payload[$seat] as $turn => $entry) {
                self::assertSame(1.0, $entry['playable']['probability'], $seat . ' turn ' . $turn);
            }
            foreach ($kpi->deadHand($population)[$seat] as $entry) {
                self::assertSame(0.0, $entry['probability']);
            }
        }
        self::assertSame(1.0, $payload['first'][1]['exact']['probability'], 'cost 1 is the DON!! of turn 1 first');
        self::assertSame(0.0, $payload['second'][1]['exact']['probability'], 'no card of cost 2');
    }

    public function test_the_payloads_are_sorted_and_deterministic(): void
    {
        $kpi = $this->kpi();
        $payloads = $kpi->payloads($this->population());

        self::assertSame(['cost_curve', 'dead_hand', 'don_by_turn', 'playability'], array_keys($payloads));
        self::assertSame(json_encode($payloads), json_encode($kpi->payloads($this->population())));
    }

    private function kpi(): OnePieceDonKpi
    {
        return new OnePieceDonKpi(new Hypergeometric(), new OnePieceTurnModel());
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
     * P(at least one of `wanted` in `drawn` of `size`) = 1 − C(size − wanted, drawn) / C(size, drawn), by hand, the
     * draw capped by the deck.
     */
    private function hit(int $size, int $wanted, int $drawn): float
    {
        $drawn = min($drawn, $size);

        return 1 - $this->c($size - $wanted, $drawn) / $this->c($size, $drawn);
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
