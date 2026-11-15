<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Kpi;

use App\Core\Math\Hypergeometric;

/**
 * The five draw KPI of the deck analysis — one-piece E3/2.3, documented in `document/deck-analyse/kpi-draw.md`.
 *
 * A pure service: a population in, five payloads out, no database. The population of every draw is the deck as it
 * is (`OnePiecePopulation::size()`), never 50 hard-coded, and a draw larger than the deck is capped by
 * `Hypergeometric`. Every key is sorted, every number unrounded.
 *
 * **The shape is chosen for the corpus baseline** (`docs/DECK_ANALYSE.md#ligne-de-base`): the per-card entries are a
 * LIST of `{number, …}`, which `CorpusValueWalker` never distributes (rule 3) — a map keyed by number would be
 * skipped only when the deck plays the base printing, whose origin id is the number (rule 2), and distributed
 * otherwise. The per-group entries are a MAP keyed by `OnePiecePopulationGroups`, which it distributes.
 */
final class OnePieceDrawKpi
{
    /** The horizon of every per-turn table: turns 1 to 10 of the measured seat (⚖️ E3-5). */
    public const TURNS = 10;

    /** A deck holds at most 4 cards of one number (5.1.2.3). */
    public const MAX_COPIES = 4;

    public function __construct(
        private readonly Hypergeometric $hypergeometric,
        private readonly OnePieceTurnModel $turnModel,
        private readonly OnePiecePopulationGroups $groups,
    ) {
    }

    /**
     * The five payloads, keyed by KPI identifier, sorted.
     *
     * @return array<string, array<string, mixed>>
     */
    public function payloads(OnePiecePopulation $population): array
    {
        return [
            'deck_exhaustion' => $this->deckExhaustion($population),
            'mulligan_gain' => $this->mulliganGain($population),
            'opening_hand' => $this->openingHand($population),
            'redundancy' => $this->redundancy($population),
            'seen_by_turn' => $this->seenByTurn($population),
        ];
    }

    /**
     * P(at least one copy) of each card and each group in the 5 cards of the opening hand (5.2.1.6).
     *
     * @return array<string, mixed>
     */
    public function openingHand(OnePiecePopulation $population): array
    {
        $size = $population->size();
        $probability = fn (int $copies): array => [
            'probability' => $this->hypergeometric->atLeastOne($size, $copies, OnePieceTurnModel::OPENING_HAND),
        ];

        return [
            'cards' => $this->perCard($population, $probability),
            'drawn' => OnePieceTurnModel::OPENING_HAND,
            'groups' => $this->perGroup($population, $probability),
            'population' => $size,
        ];
    }

    /**
     * The same probability when the hand may be redrawn once (5.2.1.6.1): the second hand is an independent draw
     * on the reshuffled deck, so having the card in at least one of the two possible hands is 1 − (1 − p)². A
     * probability, never a mulligan policy.
     *
     * @return array<string, mixed>
     */
    public function mulliganGain(OnePiecePopulation $population): array
    {
        $size = $population->size();
        $gain = function (int $copies) use ($size): array {
            $kept = $this->hypergeometric->atLeastOne($size, $copies, OnePieceTurnModel::OPENING_HAND);
            $redrawn = 1.0 - (1.0 - $kept) ** 2;

            return ['gain' => $redrawn - $kept, 'opening_hand' => $kept, 'with_mulligan' => $redrawn];
        };

        return [
            'cards' => $this->perCard($population, $gain),
            'drawn' => OnePieceTurnModel::OPENING_HAND,
            'groups' => $this->perGroup($population, $gain),
            'population' => $size,
        ];
    }

    /**
     * P(having seen at least one copy) of each card and each group at turns 1 to 10, both seats: a draw of
     * `cardsSeen()` cards (5.2.1.6, 6.3.1), Life excluded — the Life cards are other positions of the same shuffle,
     * so the seen cards stay a uniform sample of the deck.
     *
     * @return array<string, mixed>
     */
    public function seenByTurn(OnePiecePopulation $population): array
    {
        $payload = ['population' => $population->size()];
        foreach (OnePieceSeat::cases() as $seat) {
            $byTurn = fn (int $copies): array => ['by_turn' => $this->byTurn($population->size(), $copies, $seat)];
            $payload[$seat->value] = [
                'cards' => $this->perCard($population, $byTurn),
                'cards_seen' => $this->cardsSeen($seat),
                'groups' => $this->perGroup($population, $byTurn),
            ];
        }
        ksort($payload, \SORT_STRING);

        return $payload;
    }

    /**
     * What 1, 2, 3 and 4 copies of one number (5.1.2.3) give in the opening hand and at each turn, both seats, for a
     * deck of this size — a generic table, not a per-card one.
     *
     * @return array<string, mixed>
     */
    public function redundancy(OnePiecePopulation $population): array
    {
        $size = $population->size();
        $copies = [];
        for ($count = 1; $count <= self::MAX_COPIES; ++$count) {
            $copies[$count] = [
                'opening_hand' => $this->hypergeometric->atLeastOne($size, $count, OnePieceTurnModel::OPENING_HAND),
                'seen_by_turn' => [
                    OnePieceSeat::First->value => $this->byTurn($size, $count, OnePieceSeat::First),
                    OnePieceSeat::Second->value => $this->byTurn($size, $count, OnePieceSeat::Second),
                ],
            ];
        }

        return ['copies' => $copies, 'population' => $size];
    }

    /**
     * The deck after setup and the turn it is empty, per seat (1.2.1.1.2, 9.2.1.2), without any draw effect: the
     * turn model's values for a deck of 50, shifted by what this deck lacks or carries beyond 50.
     *
     * @return array<string, mixed>
     */
    public function deckExhaustion(OnePiecePopulation $population): array
    {
        $legal = $this->turnModel->deckAfterSetup($population->life);
        $remaining = max(0, $legal + $population->size() - OnePieceTurnModel::DECK_SIZE);
        $turns = [];
        foreach (OnePieceSeat::cases() as $seat) {
            $turns[$seat->value] = $remaining + $this->turnModel->exhaustionTurn($seat, $population->life) - $legal;
        }

        return [
            'deck_after_setup' => $remaining,
            'exhaustion_turn' => $turns,
            'life' => $population->life,
            'population' => $population->size(),
        ];
    }

    /**
     * @param callable(int): array<string, mixed> $measure
     *
     * @return list<array<string, mixed>> one entry per card number, sorted by number
     */
    private function perCard(OnePiecePopulation $population, callable $measure): array
    {
        $entries = [];
        foreach ($population->cards as $card) {
            $entry = ['copies' => $card->copies, 'number' => $card->number] + $measure($card->copies);
            ksort($entry, \SORT_STRING);
            $entries[$card->number] = $entry;
        }
        ksort($entries, \SORT_STRING);

        return array_values($entries);
    }

    /**
     * @param callable(int): array<string, mixed> $measure
     *
     * @return array<string, array<string, mixed>> keyed by group, in the order of `OnePiecePopulationGroups`
     */
    private function perGroup(OnePiecePopulation $population, callable $measure): array
    {
        $entries = [];
        foreach ($this->groups->of($population) as $key => $copies) {
            $entry = ['copies' => $copies] + $measure($copies);
            ksort($entry, \SORT_STRING);
            $entries[$key] = $entry;
        }

        return $entries;
    }

    /**
     * @return array<int, float> turn → P(at least one of `copies` seen), turns 1 to 10
     */
    private function byTurn(int $size, int $copies, OnePieceSeat $seat): array
    {
        $byTurn = [];
        for ($turn = 1; $turn <= self::TURNS; ++$turn) {
            $drawn = $this->turnModel->cardsSeen($seat, $turn);
            $byTurn[$turn] = $this->hypergeometric->atLeastOne($size, $copies, $drawn);
        }

        return $byTurn;
    }

    /**
     * @return array<int, int> turn → cards seen, turns 1 to 10
     */
    private function cardsSeen(OnePieceSeat $seat): array
    {
        $seen = [];
        for ($turn = 1; $turn <= self::TURNS; ++$turn) {
            $seen[$turn] = $this->turnModel->cardsSeen($seat, $turn);
        }

        return $seen;
    }
}
