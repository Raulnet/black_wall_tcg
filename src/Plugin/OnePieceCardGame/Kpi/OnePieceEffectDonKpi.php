<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Kpi;

/**
 * DON!! acceleration by effect — one-piece E3/2.8, `effect_don_acceleration`, documented in
 * `document/deck-analyse/kpi-effect.md#effect-don-acceleration`.
 *
 * The rows of the index families `don_gain` (an effect adds DON!! from the DON!! deck) and `don_return` (an effect
 * returns DON!! to it), each with the amount its node prints. Then, beside `don_by_turn` and `cost_curve` and without
 * changing them, for every cost of the deck's curve and both seats: the turn at which the DON!! of the turn pay it
 * WITHOUT effect (6.4.1 to 6.4.3), and the turn at which they pay it AT BEST with ONE resolution of one gain.
 *
 * « At best » is a ceiling, never a forecast: the gain resolves on the first turn its card is payable (its printed
 * cost; 0 for the Leader, already on the field), whatever its window; the DON!! it adds stay in the Cost area (3.9.3)
 * and are usable the same turn when added active — the default, 3.9.3 — or from the next turn when added rested; the
 * Cost area never holds more than the 10 DON!! of the DON!! deck (5.1.2). A gain is left out of the ceiling, and
 * named in `not_in_best` with its reason, when it is a `[Déclenchement]` (10.1.5), impossible with this Leader, prints
 * no numeric amount, returns DON!! in the same effect, or sits on a card without a printed cost. The gain nodes of ONE
 * effect are summed (one resolution adds them all); two effects are never added together.
 */
final class OnePieceEffectDonKpi
{
    public const ID = 'effect_don_acceleration';
    public const FAMILIES = ['don_gain', 'don_return'];

    public function __construct(
        private readonly OnePieceEffectRows $rows,
        private readonly OnePieceTurnModel $turnModel,
    ) {
    }

    /** @return array<string, mixed> */
    public function payload(
        OnePieceCompiledDeck $deck,
        OnePiecePopulation $population,
        OnePieceLeaderConditions $leader,
    ): array {
        if (!$deck->isMeasured()) {
            return $deck->notMeasuredPayload();
        }
        $rows = $this->rows->rows($deck, $population, $leader, self::FAMILIES);
        $gains = array_values(array_filter($rows, static fn (OnePieceEffectRow $r): bool => 'don_gain' === $r->family));
        $returns = array_values(array_filter($rows, static fn (OnePieceEffectRow $r): bool => 'don_return'
            === $r->family));
        [$usable, $notInBest] = $this->usable($gains, $returns, $population);
        $describe = static fn (OnePieceEffectRow $row): array => [
            'quantity' => $row->quantity(),
            'state' => \is_string($row->node['state'] ?? null) ? $row->node['state'] : null,
        ];

        return [
            'by_cost' => $this->byCost($population, $usable),
            'cards' => $this->rows->byCard($rows, false, $describe),
            'gain_copies' => $this->rows->copies($gains),
            'leader' => $this->rows->byCard($rows, true, $describe),
            'not_in_best' => $notInBest,
            'population' => $population->size(),
            'return_copies' => $this->rows->copies($returns),
            'status' => 'measured',
            'unread' => $deck->unreadList(),
        ];
    }

    /**
     * The gains the ceiling may use, ONE PER EFFECT — `{card, cost, amount, active}`, the amounts of its gain nodes
     * summed, `active` the part added active —, and the nodes left out with their reason.
     *
     * @param list<OnePieceEffectRow> $gains
     * @param list<OnePieceEffectRow> $returns
     *
     * @return array{list<array{card: string, cost: int, amount: int, active: int}>, list<array<string, string>>}
     */
    private function usable(array $gains, array $returns, OnePiecePopulation $population): array
    {
        $returning = [];
        foreach ($returns as $row) {
            $returning[$row->card . '/' . $row->effectId()] = true;
        }
        $usable = [];
        $notInBest = [];
        foreach ($gains as $row) {
            $cost = $row->leader ? 0 : $population->card($row->card)?->cost;
            $amount = $row->quantity()['value'];
            $reason = match (true) {
                'text' !== $row->section => 'trigger',
                $row->never => 'never_with_leader',
                null === $amount => 'amount_unread',
                isset($returning[$row->card . '/' . $row->effectId()]) => 'also_returns',
                null === $cost => 'no_cost',
                default => null,
            };
            if (null !== $reason) {
                $notInBest[] = ['effect' => $row->effectId(), 'node' => (string) ($row->node['id'] ?? ''),
                    'number' => $row->card, 'reason' => $reason];
                continue;
            }
            $key = $row->card . '/' . $row->effectId();
            $usable[$key] ??= ['card' => $row->card, 'cost' => (int) $cost, 'amount' => 0, 'active' => 0];
            $usable[$key]['amount'] += $amount;
            $usable[$key]['active'] += 'rested' !== ($row->node['state'] ?? null) ? $amount : 0;
        }

        return [array_values($usable), $notInBest];
    }

    /**
     * Per printed cost of the deck and per seat: `without` and `at_best` (a turn of 1 to 10, or null), and `by`, the
     * card whose gain gives `at_best` when it is earlier than `without`.
     *
     * @param list<array{card: string, cost: int, amount: int, active: int}> $usable
     *
     * @return array<int, array<string, array<string, int|string|null>>>
     */
    private function byCost(OnePiecePopulation $population, array $usable): array
    {
        $costs = [];
        foreach ($population->cards as $card) {
            if (null !== $card->cost) {
                $costs[$card->cost] = true;
            }
        }
        ksort($costs);
        $byCost = [];
        foreach (array_keys($costs) as $cost) {
            foreach (OnePieceSeat::cases() as $seat) {
                $without = $this->firstTurn($seat, static fn (int $don): bool => $don >= $cost);
                $best = $without;
                $by = null;
                foreach ($usable as $gain) {
                    $turn = $this->bestTurn($seat, $cost, $gain);
                    if (null !== $turn && (null === $best || $turn < $best)) {
                        [$best, $by] = [$turn, $gain['card']];
                    }
                }
                $byCost[$cost][$seat->value] = ['at_best' => $best, 'by' => $by, 'without' => $without];
            }
        }

        return $byCost;
    }

    /** @param array{card: string, cost: int, amount: int, active: int} $gain */
    private function bestTurn(OnePieceSeat $seat, int $cost, array $gain): ?int
    {
        $resolved = $this->firstTurn($seat, static fn (int $don): bool => $don >= $gain['cost']);
        if (null === $resolved) {
            return null;
        }
        for ($turn = $resolved; $turn <= OnePieceDrawKpi::TURNS; ++$turn) {
            $don = $this->turnModel->donAvailable($seat, $turn);
            $later = $turn > $resolved && min($don + $gain['amount'], OnePieceTurnModel::DON_DECK_SIZE) >= $cost;
            $sameTurn = $turn === $resolved
                && min($don + $gain['active'], OnePieceTurnModel::DON_DECK_SIZE) - $gain['cost'] >= $cost;
            if ($later || $sameTurn || $don >= $cost) {
                return $turn;
            }
        }

        return null;
    }

    /** @param callable(int): bool $test the first turn of 1 to 10 whose DON!! pass `$test`, or null */
    private function firstTurn(OnePieceSeat $seat, callable $test): ?int
    {
        for ($turn = 1; $turn <= OnePieceDrawKpi::TURNS; ++$turn) {
            if ($test($this->turnModel->donAvailable($seat, $turn))) {
                return $turn;
            }
        }

        return null;
    }
}
