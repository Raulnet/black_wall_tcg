<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Deck\Analysis\Kpi;

use App\Core\Math\Hypergeometric;
use App\Plugin\CyberpunkTCG\Deck\Analysis\CyberpunkDeckPopulation;
use App\Plugin\CyberpunkTCG\Deck\Analysis\CyberpunkSeat;
use App\Plugin\CyberpunkTCG\Deck\Analysis\CyberpunkTurn;
use App\Plugin\CyberpunkTCG\Deck\Analysis\CyberpunkTurnModel;

/**
 * The Sell family of the Cyberpunk deck analysis — cyberpunk E5/2.4, `document/deck-analyse/game-model.md#eddies`.
 * It reads one printed characteristic, the Sell Tag (3.12.1, `CyberpunkPopulationCard::$sellTag`), on the MAIN deck.
 *
 * - `sell_supply` — P(at least one Sell Tag card among the 6 + T cards seen on turn T) (3.12.1, 7.9.1, 8.6.4), per
 *   seat and turn 1 to 10; `opening` is the same in the 6 of the opening hand;
 * - `eddies_on_curve` — P(a card can be sold on EVERY turn 1 to T) under the one-sale-per-turn assumption (8.11.1,
 *   11.12.1.1, ADR 0580), exact on the sequence of draws ({@see CyberpunkSellCurve}); it is the probability that
 *   goes with the €$ ceiling of {@see CyberpunkTurnModel}.
 *
 * Both seats see 6 + T cards on turn T (ADR 0593), so both carry the same values, side by side (ADR 0591). What a
 * sold card no longer brings, and the sales made by effect (5.8.2.3, 11.12.2.2), are not read.
 */
final readonly class CyberpunkSellKpi
{
    public const string RULE_SELL_TAG = '3.12.1';

    public const string ASSUMPTION_ONE_SALE_PER_TURN = 'adr-0580';
    public const string ASSUMPTION_FIRST_PLAYER_DRAWS = 'adr-0593';

    public function __construct(
        private Hypergeometric $hypergeometric = new Hypergeometric(),
        private CyberpunkSellCurve $curve = new CyberpunkSellCurve(),
        private CyberpunkKpiTable $table = new CyberpunkKpiTable(),
    ) {
    }

    /**
     * @return array<string, array<mixed>> KPI id => its payload
     */
    public function payloads(CyberpunkDeckPopulation $population): array
    {
        return [
            'sell_supply' => $this->sellSupply($population),
            'eddies_on_curve' => $this->eddiesOnCurve($population),
        ];
    }

    /** @return array<string, mixed> */
    public function sellSupply(CyberpunkDeckPopulation $population): array
    {
        $size = $population->mainSize();
        $wanted = self::sellTagCopies($population);

        return [
            'rules' => [self::RULE_SELL_TAG, CyberpunkTurnModel::RULE_OPENING_HAND, CyberpunkTurnModel::RULE_DRAW],
            'assumptions' => [self::ASSUMPTION_FIRST_PLAYER_DRAWS],
            'population' => $size,
            'sell_tag_copies' => $wanted,
            'opening' => CyberpunkKpiTable::round(
                $this->hypergeometric->atLeastOne($size, $wanted, CyberpunkTurnModel::OPENING_HAND),
            ),
            'by_seat' => $this->table->bySeat(
                fn (CyberpunkTurn $turn): float => CyberpunkKpiTable::round(
                    $this->hypergeometric->atLeastOne($size, $wanted, $turn->cardsSeen),
                ),
            ),
        ];
    }

    /** @return array<string, mixed> */
    public function eddiesOnCurve(CyberpunkDeckPopulation $population): array
    {
        $size = $population->mainSize();
        $wanted = self::sellTagCopies($population);

        return [
            'rules' => [self::RULE_SELL_TAG, CyberpunkTurnModel::RULE_SELL_ONCE, CyberpunkTurnModel::RULE_SOLD_READY],
            'assumptions' => [self::ASSUMPTION_ONE_SALE_PER_TURN, self::ASSUMPTION_FIRST_PLAYER_DRAWS],
            'population' => $size,
            'sell_tag_copies' => $wanted,
            'by_seat' => $this->table->bySeatList(
                fn (CyberpunkSeat $seat): array => array_map(
                    CyberpunkKpiTable::round(...),
                    $this->curve->onCurve($size, $wanted, $this->table->turns($seat)),
                ),
            ),
        ];
    }

    /** The main deck's copies that print a Sell Tag (3.12.1). */
    private static function sellTagCopies(CyberpunkDeckPopulation $population): int
    {
        $copies = 0;
        foreach ($population->main as $card) {
            $copies += $card->sellTag ? $card->copies : 0;
        }

        return $copies;
    }
}
