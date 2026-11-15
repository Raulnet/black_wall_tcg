<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Kpi;

use App\Core\Math\Hypergeometric;
use App\Plugin\OnePieceCardGame\Entity\OnePieceCardCategory;

/**
 * The two defence KPI of the deck analysis — one-piece E3/2.5, documented in `document/deck-analyse/kpi-defense.md`.
 *
 * A pure service: a population in, two payloads out, no database. The defence a deck holds in hand is a draw: a
 * (Symbol) Counter is activated by DISCARDING from the hand a Character that prints it (2.10.1, 2.10.2, 7.1.3.1.1),
 * a `[Contre]` Event is paid then discarded (7.1.3.1.2, 10.2.4.1), and a `[Bloqueur]` must be on the field to rest
 * during the Block step (10.1.4.1) — so it has to have been drawn AND paid by the DON!! of a turn.
 *
 * **Nothing the card does is read**: a `[Contre]` Event is counted apart, never added to the symbols — what its effect
 * gives is unknown here; a Counter value changed by an effect (2.10.3) is not modelled. « Seen » is drawn by that turn
 * ({@see OnePieceTurnModel::cardsSeen()}): whether the card has already been played or discarded is not known.
 *
 * The population of every draw is `OnePiecePopulation::size()`, never 50 hard-coded; every key is sorted, every
 * number unrounded.
 */
final class OnePieceDefenseKpi
{
    /** The horizon of every per-turn table: turns 1 to 10 of the measured seat (⚖️ E3-5). */
    public const TURNS = 10;

    /** P(at least k Counter cards seen) is published for k = 1 to 3. */
    public const AT_LEAST = 3;

    private const COUNTER = 'counter';
    private const BLOCKER = 'blocker';

    public function __construct(
        private readonly Hypergeometric $hypergeometric,
        private readonly OnePieceTurnModel $turnModel,
    ) {
    }

    /**
     * The two payloads, keyed by KPI identifier, sorted.
     *
     * @return array<string, array<string, mixed>>
     */
    public function payloads(OnePiecePopulation $population): array
    {
        return [
            'blocker_density' => $this->blockerDensity($population),
            'counter_density' => $this->counterDensity($population),
        ];
    }

    /**
     * The Character copies by printed (Symbol) Counter value (2.10.2, 7.1.3.1.1), the `[Contre]` Event copies apart
     * (7.1.3.1.2, 10.2.4.1); per seat and per turn, and for the opening hand, the expected Counter value among the
     * cards seen — by linearity, `seen × total / size` — and P(at least k Counter cards seen), k = 1 to 3.
     *
     * @return array<string, mixed>
     */
    public function counterDensity(OnePiecePopulation $population): array
    {
        $byValue = [];
        $events = 0;
        foreach ($population->cards as $card) {
            if (OnePieceCardCategory::Character === $card->category && null !== $card->counter && $card->counter > 0) {
                $byValue[$card->counter] = ($byValue[$card->counter] ?? 0) + $card->copies;
            }
            if (OnePieceCardCategory::Event === $card->category && \in_array(self::COUNTER, $card->keywords, true)) {
                $events += $card->copies;
            }
        }
        ksort($byValue);
        $copies = array_sum($byValue);
        $total = 0;
        foreach ($byValue as $value => $count) {
            $total += $value * $count;
        }
        $size = $population->size();
        $payload = [
            'by_value' => $byValue,
            'copies' => $copies,
            'event_copies' => $events,
            'opening_hand' => $this->counterSeen($size, $copies, $total, OnePieceTurnModel::OPENING_HAND),
            'population' => $size,
            'total_value' => $total,
        ];
        foreach (OnePieceSeat::cases() as $seat) {
            $byTurn = [];
            for ($turn = 1; $turn <= self::TURNS; ++$turn) {
                $byTurn[$turn] = $this->counterSeen($size, $copies, $total, $this->turnModel->cardsSeen($seat, $turn));
            }
            $payload[$seat->value] = $byTurn;
        }
        ksort($payload, \SORT_STRING);

        return $payload;
    }

    /**
     * The `[Bloqueur]` Character copies by printed cost (10.1.4.1), those printing no cost apart; per seat and per
     * turn, P(at least one `[Bloqueur]` seen whose cost ≤ the DON!! of the turn) — 2.7.2, 6.4.1.
     *
     * @return array<string, mixed>
     */
    public function blockerDensity(OnePiecePopulation $population): array
    {
        $byCost = [];
        $withoutCost = 0;
        $blockers = $this->blockers($population);
        foreach ($blockers as $card) {
            if (null === $card->cost) {
                $withoutCost += $card->copies;
                continue;
            }
            $byCost[$card->cost] = ($byCost[$card->cost] ?? 0) + $card->copies;
        }
        ksort($byCost);
        $size = $population->size();
        $payload = [
            'by_cost' => $byCost,
            'copies' => array_sum($byCost) + $withoutCost,
            'population' => $size,
            'without_cost' => $withoutCost,
        ];
        foreach (OnePieceSeat::cases() as $seat) {
            $byTurn = [];
            for ($turn = 1; $turn <= self::TURNS; ++$turn) {
                $don = $this->turnModel->donAvailable($seat, $turn);
                $seen = $this->turnModel->cardsSeen($seat, $turn);
                $playable = 0;
                foreach ($byCost as $cost => $count) {
                    $playable += $cost <= $don ? $count : 0;
                }
                $byTurn[$turn] = [
                    'cards_seen' => $seen,
                    'copies' => $playable,
                    'don' => $don,
                    'probability' => $this->hypergeometric->atLeastOne($size, $playable, $seen),
                ];
            }
            $payload[$seat->value] = $byTurn;
        }
        ksort($payload, \SORT_STRING);

        return $payload;
    }

    /**
     * The expected Counter value and P(at least k Counter cards) among `$seen` cards of a deck of `$size`.
     *
     * @return array<string, mixed>
     */
    private function counterSeen(int $size, int $copies, int $total, int $seen): array
    {
        $atLeast = [];
        for ($k = 1; $k <= self::AT_LEAST; ++$k) {
            $atLeast[$k] = $this->hypergeometric->atLeast($size, $copies, $seen, $k);
        }

        return [
            'at_least' => $atLeast,
            'cards_seen' => $seen,
            'expected_value' => 0 === $size ? 0.0 : (float) (min($seen, $size) * $total) / $size,
        ];
    }

    /**
     * The Characters printing `[Bloqueur]` (10.1.4).
     *
     * @return list<OnePiecePopulationCard>
     */
    private function blockers(OnePiecePopulation $population): array
    {
        return array_values(array_filter(
            $population->cards,
            static fn (OnePiecePopulationCard $card): bool => OnePieceCardCategory::Character === $card->category
                && \in_array(self::BLOCKER, $card->keywords, true),
        ));
    }
}
