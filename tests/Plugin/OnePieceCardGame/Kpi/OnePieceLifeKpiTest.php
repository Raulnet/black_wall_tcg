<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Kpi;

use App\Core\Math\Hypergeometric;
use App\Plugin\OnePieceCardGame\Kpi\OnePieceLifeKpi;
use PHPUnit\Framework\TestCase;

/**
 * `OnePieceLifeKpi` on `demonstration-ace-rouge.txt` built by {@see OnePieceDemonstrationDeck} (one-piece E3/2.6,
 * ⚖️ E3-6): every expected probability is a fraction of binomials computed HERE, by {@see self::c()}, never by
 * `Hypergeometric` and never copied from the output. The list carries 2 `[Déclenchement]` copies (OP17-019, an Event)
 * among 50 cards, behind a Leader of Life 5.
 */
final class OnePieceLifeKpiTest extends TestCase
{
    private const DELTA = 1e-12;

    public function test_the_life_draw_of_the_demonstration_deck_is_computed_by_hand(): void
    {
        $payload = $this->kpi()->lifeTriggers((new OnePieceDemonstrationDeck())->ace());

        self::assertSame(
            ['at_least_one', 'by_category', 'drawn', 'exactly', 'expected', 'life', 'population', 'trigger_copies'],
            array_keys($payload),
        );
        self::assertSame([5, 5, 50, 2], [$payload['drawn'], $payload['life'], $payload['population'],
            $payload['trigger_copies']]);
        self::assertSame(['evenement' => 2], $payload['by_category']);
        $all = $this->c(50, 5);
        $this->near(1 - $this->c(48, 5) / $all, $payload['at_least_one']);
        self::assertSame(range(0, 5), array_keys($payload['exactly']));
        $this->near($this->c(48, 5) / $all, $payload['exactly'][0]);
        $this->near($this->c(2, 1) * $this->c(48, 4) / $all, $payload['exactly'][1]);
        $this->near($this->c(2, 2) * $this->c(48, 3) / $all, $payload['exactly'][2]);
        self::assertSame(0.0, $payload['exactly'][3]);
        $this->near(5 * 2 / 50, $payload['expected']);
        $this->near(1.0, array_sum($payload['exactly']));
    }

    public function test_a_deck_without_trigger_publishes_zero(): void
    {
        $payload = $this->kpi()->lifeTriggers((new OnePieceDemonstrationDeck())->ace(['OP17-019' => 0]));

        self::assertSame(48, $payload['population']);
        self::assertSame(0, $payload['trigger_copies']);
        self::assertSame([], $payload['by_category']);
        self::assertSame(0.0, $payload['at_least_one']);
        self::assertSame(0.0, $payload['expected']);
        self::assertSame([0 => 1.0, 1 => 0.0, 2 => 0.0, 3 => 0.0, 4 => 0.0, 5 => 0.0], $payload['exactly']);
    }

    public function test_the_life_read_is_the_leaders(): void
    {
        $four = $this->kpi()->lifeTriggers((new OnePieceDemonstrationDeck())->ace([], false, 4));
        $five = $this->kpi()->lifeTriggers((new OnePieceDemonstrationDeck())->ace());

        self::assertSame(4, $four['drawn']);
        self::assertSame(range(0, 4), array_keys($four['exactly']));
        $this->near(1 - $this->c(48, 4) / $this->c(50, 4), $four['at_least_one']);
        self::assertNotEqualsWithDelta($five['at_least_one'], $four['at_least_one'], 1e-6);
        $this->near(1.0, array_sum($four['exactly']));
    }

    public function test_the_draw_is_capped_by_the_deck(): void
    {
        $payload = $this->kpi()->lifeTriggers((new OnePieceDemonstrationDeck())->ace(['OP17-019' => 3], true));

        self::assertSame([3, 5], [$payload['drawn'], $payload['life']]);
        self::assertSame(1.0, $payload['at_least_one']);
        self::assertSame(1.0, $payload['exactly'][3]);
        self::assertSame(3.0, $payload['expected']);
    }

    public function test_the_payloads_are_sorted_and_deterministic(): void
    {
        $deck = (new OnePieceDemonstrationDeck())->ace();
        $payloads = $this->kpi()->payloads($deck);

        self::assertSame(['life_triggers'], array_keys($payloads));
        self::assertSame(json_encode($payloads), json_encode($this->kpi()->payloads($deck)));
    }

    private function kpi(): OnePieceLifeKpi
    {
        return new OnePieceLifeKpi(new Hypergeometric());
    }

    private function near(float $expected, mixed $actual): void
    {
        self::assertEqualsWithDelta($expected, $actual, self::DELTA);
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
