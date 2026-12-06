<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Deck\Analysis\Kpi;

use App\Plugin\CyberpunkTCG\Deck\Analysis\CyberpunkDeckPopulation;
use App\Plugin\CyberpunkTCG\Deck\Analysis\CyberpunkPopulationCard;
use App\Plugin\CyberpunkTCG\Deck\Analysis\CyberpunkSeat;
use App\Plugin\CyberpunkTCG\Deck\Analysis\CyberpunkTurn;
use App\Plugin\CyberpunkTCG\Deck\Analysis\CyberpunkTurnModel;
use App\Plugin\CyberpunkTCG\Deck\CyberpunkDeckSection;

/**
 * The two €$ tables of `budget_by_turn`, side by side — cyberpunk E5/2.5, `game-model.md#budget` and `#de-ramp`.
 *
 * - **Legends kept** ({@see self::kept()}): per seat and turn, the €$ of the Legends (5.7.2, 7.7.4), of the Eddies
 *   under one sale per turn (8.11.1, 11.12.1.1, ADR 0580), and their sum, the ceiling;
 * - **one Legend gone to the field** ({@see self::legendGone()}): a Legend with a numeric cost may be played to the
 *   field (4.5), one with a null cost cannot (4.5.3) — the cost decides, not `{Go Solo}` (ADR 0581). The Legend
 *   retained is the cheapest of those, the first in the deck's order on a tie; it leaves on the first turn D its cost
 *   is at most the kept ceiling, its €$ still counting on D, one Legend fewer paying from D + 1
 *   ({@see CyberpunkTurnModel::table()}, ADR 0582). `null` for a deck without such a Legend; D is `null` for a seat
 *   that can pay it on no turn of the horizon (ADR 0589), and that seat has no table.
 */
final readonly class CyberpunkBudgetTables
{
    public function __construct(private CyberpunkTurnModel $turns = new CyberpunkTurnModel())
    {
    }

    /** @return array<string, array{by_turn: array<int, array{legends: int, eddies: int, ceiling: int}>}> */
    public function kept(): array
    {
        $seats = [];
        foreach (CyberpunkSeat::cases() as $seat) {
            $seats[$seat->value] = ['by_turn' => self::rows($this->turns->table($seat))];
        }

        return $seats;
    }

    /** @return array<string, mixed>|null */
    public function legendGone(CyberpunkDeckPopulation $population): ?array
    {
        $legend = self::retainedLegend($population);
        if (null === $legend || null === $legend->cost) {
            return null;
        }
        $seats = [];
        foreach (CyberpunkSeat::cases() as $seat) {
            $goneOn = $this->goneOn($seat, $legend->cost);
            $seats[$seat->value] = [
                'gone_on' => $goneOn,
                'by_turn' => null === $goneOn ? null : self::rows($this->turns->table($seat, $goneOn)),
            ];
        }

        return [
            'legend' => ['card_id' => $legend->cardId, 'name' => $legend->name, 'cost' => $legend->cost],
            'by_seat' => $seats,
        ];
    }

    /** The cheapest Legend with a numeric cost (4.5, 4.5.3), the first in the deck's order on a tie; or null. */
    public static function retainedLegend(CyberpunkDeckPopulation $population): ?CyberpunkPopulationCard
    {
        $retained = null;
        foreach ($population->legends as $card) {
            if (CyberpunkDeckSection::LEGEND_TYPE !== $card->type || null === $card->cost) {
                continue;
            }
            if (null === $retained || $card->cost < $retained->cost) {
                $retained = $card;
            }
        }

        return $retained;
    }

    /** The first turn whose kept ceiling pays `$cost`, or null when no turn of the horizon does. */
    public function goneOn(CyberpunkSeat $seat, int $cost): ?int
    {
        foreach ($this->turns->table($seat) as $turn) {
            if ($cost <= $turn->ceiling()) {
                return $turn->turn;
            }
        }

        return null;
    }

    /**
     * @param list<CyberpunkTurn> $turns
     *
     * @return array<int, array{legends: int, eddies: int, ceiling: int}>
     */
    private static function rows(array $turns): array
    {
        $rows = [];
        foreach ($turns as $turn) {
            $rows[$turn->turn] = [
                'legends' => $turn->legends,
                'eddies' => $turn->eddies,
                'ceiling' => $turn->ceiling(),
            ];
        }

        return $rows;
    }
}
