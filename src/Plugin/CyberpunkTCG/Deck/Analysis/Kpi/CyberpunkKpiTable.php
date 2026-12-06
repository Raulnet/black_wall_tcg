<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Deck\Analysis\Kpi;

use App\Plugin\CyberpunkTCG\Deck\Analysis\CyberpunkSeat;
use App\Plugin\CyberpunkTCG\Deck\Analysis\CyberpunkTurn;
use App\Plugin\CyberpunkTCG\Deck\Analysis\CyberpunkTurnModel;

/**
 * The shape every per-seat, per-turn KPI of the Cyberpunk analysis shares — cyberpunk E5/2.3.
 *
 * `by_seat` → `first` / `second` ({@see CyberpunkSeat}, both side by side, ADR 0591) → `by_turn` → turns 1 to 10
 * ({@see CyberpunkTurnModel::HORIZON}, ADR 0589), keyed `1` to `10`. A probability is rounded by {@see self::round()}
 * and nowhere else, so two KPIs never round the same number twice differently.
 */
final readonly class CyberpunkKpiTable
{
    /** The decimals a published probability keeps. */
    public const int DECIMALS = 6;

    public function __construct(private CyberpunkTurnModel $turns = new CyberpunkTurnModel())
    {
    }

    /** The one rounding of a published probability. */
    public static function round(float $probability): float
    {
        return round($probability, self::DECIMALS);
    }

    /**
     * A table keyed by a closed name, `{field}:{value}` (`cost:2`, `power:0`, `steals:1`, `calls:3`), the values
     * ascending, then `{field}:none` for the cards that print no value — present only when there are some.
     *
     * A key and not a row `{cost: 2, copies: 9}`: a row is a position in a list, which the corpus baseline does not
     * open (`docs/DECK_ANALYSE.md#ligne-de-base`, rule 3), whereas a named key situates a deck by the same question
     * in every deck. The `{field}:` prefix keeps the key a string, so a JSON reader never takes the numbers for a
     * list's indexes.
     *
     * @param array<int, int|float> $byValue value => its count
     *
     * @return array<string, int|float>
     */
    public static function keyed(string $field, array $byValue, int $none = 0): array
    {
        ksort($byValue);
        $table = [];
        foreach ($byValue as $value => $count) {
            $table[$field.':'.$value] = $count;
        }
        if ($none > 0) {
            $table[$field.':none'] = $none;
        }

        return $table;
    }

    /**
     * The table of both seats, each turn's value given by `$value` from that turn of the model.
     *
     * @param callable(CyberpunkTurn): (int|float) $value
     *
     * @return array<string, array{by_turn: array<int, int|float>}>
     */
    public function bySeat(callable $value): array
    {
        $seats = [];
        foreach (CyberpunkSeat::cases() as $seat) {
            $byTurn = [];
            foreach ($this->turns->table($seat) as $turn) {
                $byTurn[$turn->turn] = $value($turn);
            }
            $seats[$seat->value] = ['by_turn' => $byTurn];
        }

        return $seats;
    }

    /**
     * The table of both seats from a list already computed per seat, turn 1 first.
     *
     * @param callable(CyberpunkSeat): list<int|float> $values
     *
     * @return array<string, array{by_turn: array<int, int|float>}>
     */
    public function bySeatList(callable $values): array
    {
        $seats = [];
        foreach (CyberpunkSeat::cases() as $seat) {
            $list = $values($seat);
            $seats[$seat->value] = ['by_turn' => array_combine(range(1, \count($list)), $list)];
        }

        return $seats;
    }

    /**
     * The turns of a seat, in order.
     *
     * @return list<CyberpunkTurn>
     */
    public function turns(CyberpunkSeat $seat): array
    {
        return $this->turns->table($seat);
    }
}
