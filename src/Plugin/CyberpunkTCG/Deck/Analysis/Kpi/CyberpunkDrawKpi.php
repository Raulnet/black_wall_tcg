<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Deck\Analysis\Kpi;

use App\Core\Math\Hypergeometric;
use App\Plugin\CyberpunkTCG\Deck\Analysis\CyberpunkDeckPopulation;
use App\Plugin\CyberpunkTCG\Deck\Analysis\CyberpunkTurn;
use App\Plugin\CyberpunkTCG\Deck\Analysis\CyberpunkTurnModel;

/**
 * The Draw family of the Cyberpunk deck analysis — cyberpunk E5/2.3, `document/deck-analyse/game-model.md`
 * (`#main-de-depart`, `#pioche`, `#victoire`). Every draw reads the MAIN deck only (7.3), its size as it is.
 *
 * - `opening_hand` — per card type of the main deck, P(at least one in the 6 of the opening hand) (7.9.1);
 * - `mulligan_gain` — the same with the one mulligan (7.9.2): the second hand is a fresh draw of 6 from the whole
 *   reshuffled deck (7.9.3.2, 7.9.3.3), independent of the first, so P(at least one in either) = 1 − (1 − p)²; it
 *   is the gain of mulliganing exactly the hands that miss, and no mulligan policy is assumed beyond that;
 * - `seen_by_turn` — for a card in 1, 2 or 3 copies, P(at least one copy among the 6 + T cards seen on turn T)
 *   (7.9.1, 8.6.4, the first player drawing on his first turn: ADR 0593), per seat and turn 1 to 10;
 * - `redundancy` — the cards of the main deck by their number of copies (7.3.3: three at most; an illegal deck is
 *   read as it is, ADR 0585, so a count above 3 has its own key);
 * - `deck_exhaustion` — the turn whose draw finds the deck empty and loses (1.14, 8.6.4.1): a main deck of N cards
 *   has drawn its last card on turn N − 6 and loses on turn N − 5. Both seats draw on every turn (ADR 0593), so the
 *   turn is the same for both. A main deck under 6 cards cannot even draw its opening hand (1.14.1): turn 0.
 *
 * Every probability is exact, by {@see Hypergeometric}, and rounded once ({@see CyberpunkKpiTable::round()}).
 */
final readonly class CyberpunkDrawKpi
{
    /** The copies `seen_by_turn` is computed for: one, two, three — the most 7.3.3 allows. */
    public const array COPIES = [1, 2, 3];

    public const string RULE_EMPTY_DECK = '1.14';
    public const string RULE_DRAW_MORE = '1.14.1';
    public const string RULE_MULLIGAN = '7.9.2';
    public const string RULE_MULLIGAN_STEPS = '7.9.3';
    public const string RULE_NEW_HAND = '7.9.3.3';
    public const string RULE_COPIES = '7.3.3';
    public const string RULE_DRAW_EMPTY = '8.6.4.1';

    public const string ASSUMPTION_FIRST_PLAYER_DRAWS = 'adr-0593';

    public function __construct(
        private Hypergeometric $hypergeometric = new Hypergeometric(),
        private CyberpunkKpiTable $table = new CyberpunkKpiTable(),
    ) {
    }

    /**
     * @return array<string, array<mixed>> KPI id => its payload
     */
    public function payloads(CyberpunkDeckPopulation $population): array
    {
        return [
            'opening_hand' => $this->openingHand($population),
            'mulligan_gain' => $this->mulliganGain($population),
            'seen_by_turn' => $this->seenByTurn($population),
            'redundancy' => $this->redundancy($population),
            'deck_exhaustion' => $this->deckExhaustion($population),
        ];
    }

    /** @return array<string, mixed> */
    public function openingHand(CyberpunkDeckPopulation $population): array
    {
        $byType = [];
        foreach (self::copiesByType($population) as $type => $copies) {
            $byType[$type] = [
                'copies' => $copies,
                'probability' => CyberpunkKpiTable::round($this->opening($population, $copies)),
            ];
        }

        return [
            'rules' => [CyberpunkTurnModel::RULE_OPENING_HAND],
            'population' => $population->mainSize(),
            'drawn' => CyberpunkTurnModel::OPENING_HAND,
            'by_type' => $byType,
        ];
    }

    /** @return array<string, mixed> */
    public function mulliganGain(CyberpunkDeckPopulation $population): array
    {
        $byType = [];
        foreach (self::copiesByType($population) as $type => $copies) {
            $opening = $this->opening($population, $copies);
            $withMulligan = 1.0 - (1.0 - $opening) ** 2;
            $byType[$type] = [
                'copies' => $copies,
                'opening' => CyberpunkKpiTable::round($opening),
                'with_mulligan' => CyberpunkKpiTable::round($withMulligan),
                'gain' => CyberpunkKpiTable::round($withMulligan - $opening),
            ];
        }

        return [
            'rules' => [
                CyberpunkTurnModel::RULE_OPENING_HAND,
                self::RULE_MULLIGAN,
                self::RULE_MULLIGAN_STEPS,
                self::RULE_NEW_HAND,
            ],
            'population' => $population->mainSize(),
            'drawn' => CyberpunkTurnModel::OPENING_HAND,
            'by_type' => $byType,
        ];
    }

    /** @return array<string, mixed> */
    public function seenByTurn(CyberpunkDeckPopulation $population): array
    {
        $size = $population->mainSize();
        $byCopies = [];
        foreach (self::COPIES as $copies) {
            $byCopies[$copies] = ['by_seat' => $this->table->bySeat(
                fn (CyberpunkTurn $turn): float => CyberpunkKpiTable::round(
                    $this->hypergeometric->atLeastOne($size, $copies, $turn->cardsSeen),
                ),
            )];
        }

        return [
            'rules' => [CyberpunkTurnModel::RULE_OPENING_HAND, CyberpunkTurnModel::RULE_DRAW],
            'assumptions' => [self::ASSUMPTION_FIRST_PLAYER_DRAWS],
            'population' => $size,
            'by_copies' => $byCopies,
        ];
    }

    /** @return array<string, mixed> */
    public function redundancy(CyberpunkDeckPopulation $population): array
    {
        $cards = array_fill_keys(self::COPIES, 0);
        foreach ($population->main as $card) {
            $cards[$card->copies] = ($cards[$card->copies] ?? 0) + 1;
        }
        ksort($cards);
        $byCopies = [];
        foreach ($cards as $copies => $count) {
            $byCopies[$copies] = ['cards' => $count, 'copies' => $copies * $count];
        }

        return [
            'rules' => [self::RULE_COPIES],
            'cards' => \count($population->main),
            'copies' => $population->mainSize(),
            'by_copies' => $byCopies,
        ];
    }

    /** @return array<string, mixed> */
    public function deckExhaustion(CyberpunkDeckPopulation $population): array
    {
        $size = $population->mainSize();
        $lastDraw = $size - CyberpunkTurnModel::OPENING_HAND;

        return [
            'rules' => [
                self::RULE_EMPTY_DECK,
                self::RULE_DRAW_MORE,
                CyberpunkTurnModel::RULE_OPENING_HAND,
                CyberpunkTurnModel::RULE_DRAW,
                self::RULE_DRAW_EMPTY,
            ],
            'assumptions' => [self::ASSUMPTION_FIRST_PLAYER_DRAWS],
            'population' => $size,
            'last_draw_turn' => max(0, $lastDraw),
            'losing_turn' => $lastDraw < 0 ? 0 : $lastDraw + CyberpunkTurnModel::DRAW_PER_TURN,
        ];
    }

    private function opening(CyberpunkDeckPopulation $population, int $copies): float
    {
        return $this->hypergeometric->atLeastOne($population->mainSize(), $copies, CyberpunkTurnModel::OPENING_HAND);
    }

    /**
     * The main deck's copies by card type, in the order of the type names.
     *
     * @return array<string, int>
     */
    private static function copiesByType(CyberpunkDeckPopulation $population): array
    {
        $types = [];
        foreach ($population->main as $card) {
            $types[$card->type] = ($types[$card->type] ?? 0) + $card->copies;
        }
        ksort($types, \SORT_STRING);

        return $types;
    }
}
