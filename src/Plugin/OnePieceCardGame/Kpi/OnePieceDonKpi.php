<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Kpi;

use App\Core\Math\Hypergeometric;

/**
 * The four DON!! and cost KPI of the deck analysis — one-piece E3/2.4, documented in `document/deck-analyse/kpi-don.md`.
 *
 * A pure service: a population in, four payloads out, no database. The resource does not draw: the DON!! of a turn
 * are a deterministic table (6.4.1 to 6.4.3, {@see OnePieceTurnModel::donAvailable()}), so the only draw is the
 * cards, and the question is « does what I have seen cost at most what my DON!! of this turn pay? » (2.7.1 to 2.7.4).
 *
 * **Nothing the card does is read**: an Event counts by its cost whether it prints `[Principale]` or `[Contre]`, and
 * a card without a printed cost (2.7.5) is counted apart in `cost_curve` — never as a cost of 0 — and is never
 * « playable ». The DON!! an effect adds, returns or gives, `[DON!! −X]` and cost reductions are not modelled.
 *
 * The population of every draw is `OnePiecePopulation::size()`, never 50 hard-coded; every key is sorted, every
 * number unrounded.
 */
final class OnePieceDonKpi
{
    /** The horizon of every per-turn table: turns 1 to 10 of the measured seat (⚖️ E3-5). */
    public const TURNS = 10;

    /** `dead_hand` reads the opening hand against the DON!! of turns 1 to 3. */
    public const DEAD_HAND_TURNS = 3;

    public function __construct(
        private readonly Hypergeometric $hypergeometric,
        private readonly OnePieceTurnModel $turnModel,
    ) {
    }

    /**
     * The four payloads, keyed by KPI identifier, sorted.
     *
     * @return array<string, array<string, mixed>>
     */
    public function payloads(OnePiecePopulation $population): array
    {
        return [
            'cost_curve' => $this->costCurve($population),
            'dead_hand' => $this->deadHand($population),
            'don_by_turn' => $this->donByTurn(),
            'playability' => $this->playability($population),
        ];
    }

    /**
     * The DON!! available at turns 1 to 10, both seats (6.4.1 to 6.4.3) — the same for every deck.
     *
     * @return array<string, mixed>
     */
    public function donByTurn(): array
    {
        $payload = ['don_deck' => OnePieceTurnModel::DON_DECK_SIZE];
        foreach (OnePieceSeat::cases() as $seat) {
            $byTurn = [];
            for ($turn = 1; $turn <= self::TURNS; ++$turn) {
                $byTurn[$turn] = $this->turnModel->donAvailable($seat, $turn);
            }
            $payload[$seat->value] = $byTurn;
        }
        ksort($payload, \SORT_STRING);

        return $payload;
    }

    /**
     * The copies of the deck by printed cost, and by cost within each category (2.7, 2.7.5); the copies of the cards
     * printing no cost are counted apart. A card without a category weighs in `by_cost` only.
     *
     * @return array<string, mixed>
     */
    public function costCurve(OnePiecePopulation $population): array
    {
        $byCost = [];
        $byCategory = [];
        $withoutCost = 0;
        foreach ($population->cards as $card) {
            if (null === $card->cost) {
                $withoutCost += $card->copies;
                continue;
            }
            $byCost[$card->cost] = ($byCost[$card->cost] ?? 0) + $card->copies;
            if (null !== $card->category) {
                $category = $card->category->value;
                $byCategory[$category][$card->cost] = ($byCategory[$category][$card->cost] ?? 0) + $card->copies;
            }
        }
        ksort($byCost);
        foreach ($byCategory as &$costs) {
            ksort($costs);
        }
        unset($costs);
        ksort($byCategory, \SORT_STRING);

        return [
            'by_category' => $byCategory,
            'by_cost' => $byCost,
            'population' => $population->size(),
            'without_cost' => $withoutCost,
        ];
    }

    /**
     * Per seat and per turn, among the `cardsSeen()` cards drawn so far: P(at least one card whose cost ≤ the DON!!
     * of the turn) and P(at least one card whose cost is EXACTLY the DON!! of the turn) — 2.7.1 to 2.7.4, 6.4.1.
     * « Seen » is drawn by that turn: whether the card has already been played is not known here.
     *
     * @return array<string, mixed>
     */
    public function playability(OnePiecePopulation $population): array
    {
        $size = $population->size();
        $payload = ['population' => $size];
        foreach (OnePieceSeat::cases() as $seat) {
            $byTurn = [];
            for ($turn = 1; $turn <= self::TURNS; ++$turn) {
                $don = $this->turnModel->donAvailable($seat, $turn);
                $seen = $this->turnModel->cardsSeen($seat, $turn);
                $playable = $this->copies($population, static fn (int $cost): bool => $cost <= $don);
                $exact = $this->copies($population, static fn (int $cost): bool => $cost === $don);
                $byTurn[$turn] = [
                    'cards_seen' => $seen,
                    'don' => $don,
                    'exact' => ['copies' => $exact, 'probability' => $this->atLeastOne($size, $exact, $seen)],
                    'playable' => ['copies' => $playable, 'probability' => $this->atLeastOne($size, $playable, $seen)],
                ];
            }
            $payload[$seat->value] = $byTurn;
        }
        ksort($payload, \SORT_STRING);

        return $payload;
    }

    /**
     * P(no card of the 5-card opening hand costs at most the DON!! of turn 1, 2 or 3), per seat (5.2.1.6, 2.7.2 to
     * 2.7.4): the hand as kept, before any draw.
     *
     * @return array<string, mixed>
     */
    public function deadHand(OnePiecePopulation $population): array
    {
        $size = $population->size();
        $payload = ['drawn' => OnePieceTurnModel::OPENING_HAND, 'population' => $size];
        foreach (OnePieceSeat::cases() as $seat) {
            $byTurn = [];
            for ($turn = 1; $turn <= self::DEAD_HAND_TURNS; ++$turn) {
                $don = $this->turnModel->donAvailable($seat, $turn);
                $playable = $this->copies($population, static fn (int $cost): bool => $cost <= $don);
                $byTurn[$turn] = [
                    'don' => $don,
                    'playable_copies' => $playable,
                    'probability' => $this->hypergeometric->none($size, $playable, OnePieceTurnModel::OPENING_HAND),
                ];
            }
            $payload[$seat->value] = $byTurn;
        }
        ksort($payload, \SORT_STRING);

        return $payload;
    }

    /**
     * The copies of the cards whose printed cost satisfies `$test`; a card without a cost never does.
     *
     * @param callable(int): bool $test
     */
    private function copies(OnePiecePopulation $population, callable $test): int
    {
        $copies = 0;
        foreach ($population->cards as $card) {
            if (null !== $card->cost && $test($card->cost)) {
                $copies += $card->copies;
            }
        }

        return $copies;
    }

    private function atLeastOne(int $size, int $copies, int $drawn): float
    {
        return $this->hypergeometric->atLeastOne($size, $copies, $drawn);
    }
}
