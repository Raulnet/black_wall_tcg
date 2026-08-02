<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Kpi;

use App\Plugin\Riftbound\Entity\CardRiftbound;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundDeckComposition;

/**
 * The KPI that read the **board** rather than the hand: what the deck can put in front of a
 * Battlefield, and which Battlefield it will be.
 *
 * Every other family answers a question about resources — what is drawn, what can be paid
 * for, how fast. None of them touches the thing the game is actually won with. Points are
 * scored by **conquering or holding Battlefields** (rules 468-471), the Victory Score is 8
 * (485.3), and who controls a Battlefield is settled on summed **Might** (465.2.a-b). So
 * `CardRiftbound::$might` — printed on 630 cards of the corpus — was the last numeric field
 * of the entity that no KPI read, exactly the position `getConvertedCost()` was in before
 * the cost curve existed.
 *
 * Its own class rather than a ninth method on `RiftboundResourceKpi`: that one is at the
 * ceiling `.agent/conventions.md` sets, and the split axis of `Kpi/` has always been the
 * population sampled. These two sample neither the hand nor the rune deck alone — one reads
 * the units against what a turn can pay for, the other reads the Battlefield section, which
 * nothing had ever read at all.
 */
final class RiftboundBoardKpi
{
    /**
     * KPI 18 — the Might the deck can field, and what it costs in runes.
     *
     * Three readings, and only the first two discriminate:
     *
     * - **`reachableMight`** — the highest Might among the units turn T can pay for. A
     *   threshold on the joint (cost, Might) distribution, so it turns on the *tail*: a deck
     *   whose big bodies sit behind its rune curve reaches a low ceiling for several turns
     *   whatever its average says. Same shape as `runeEconomy()`'s `reachableCost`, and for
     *   the same reason — the first version of that KPI collapsed into a mean and had to be
     *   redone (`kpi-resources.md#kpi-16`).
     * - **`bestRatio`** — the most Might per rune available that turn. Efficiency rather than
     *   size: a 3-Might unit for 2 runes beats a 5-Might one for 5 when the turn is short.
     * - **`expectedMightInHand`** — descriptive, the linear expectation `Σ might × k × d / N`.
     *   It is `meanMight × cardsSeen` and therefore adds nothing the mean does not already
     *   say; it is kept beside the thresholds for the same reason the cost curve keeps its
     *   histogram beside its expectation, and labelled here so it is not mistaken for a
     *   discriminator.
     *
     * A unit is identified by **printing a Might**, not by a classification lookup: Might is
     * the stat combat resolves on, so a card carrying one can stand at a Battlefield whatever
     * else it is called.
     *
     * `guaranteedMight` is the Chosen Champion's, reported apart because that copy is not
     * drawn for — it sits in the Champion Zone and is playable straight from there (108.3.d,
     * 419.1.a), the same free play `comboProbabilities()` and `screwRisk()` already account
     * for. `guaranteedFromTurn` is the first analysed turn its cost is covered, or `null`
     * when the window never gets there.
     *
     * **What it is not.** Combat sums the Might of *all* units at a Battlefield (465.2.a), so
     * a real board is a subset chosen under a budget — a decision, which this layer never
     * takes. Every number here is about single cards. It also says nothing about whether a
     * Battlefield is worth contesting, which is board state, not deck composition.
     *
     * @return array{
     *     unitCopies: int,
     *     totalMight: int,
     *     meanMight: float,
     *     mightPerRune: float,
     *     byMight: array<int, int>,
     *     guaranteedMight: int|null,
     *     guaranteedFromTurn: int|null,
     *     byTurn: array<int, array{
     *         runesInPlay: int,
     *         reachableMight: int,
     *         bestRatio: float,
     *         expectedMightInHand: float
     *     }>
     * }
     */
    public function boardPressure(
        RiftboundDeckComposition $composition,
        RiftboundAnalysisWindow $window,
    ): array {
        $units = $this->units($composition, $window);

        $copies = 0;
        $might = 0;
        $runes = 0;
        $byMight = [];

        foreach ($units as $unit) {
            $copies += $unit['copies'];
            $might += $unit['might'] * $unit['copies'];
            $runes += $unit['cost'] * $unit['copies'];
            $byMight[$unit['might']] = ($byMight[$unit['might']] ?? 0) + $unit['copies'];
        }

        ksort($byMight);

        $champion = $composition->chosenChampion;

        return [
            'unitCopies' => $copies,
            'totalMight' => $might,
            'meanMight' => $window->round($copies > 0 ? $might / $copies : 0.0),
            'mightPerRune' => $window->round($runes > 0 ? $might / $runes : 0.0),
            'byMight' => $byMight,
            'guaranteedMight' => $champion?->getMight(),
            'guaranteedFromTurn' => $this->firstTurnAffording($champion, $window),
            'byTurn' => $this->pressureByTurn($units, $might, $window),
        ];
    }

    /**
     * KPI 19 — which Battlefield the deck will actually play with.
     *
     * The last section of a deck list no analysis had ever read. It is not a drawn pile and
     * never enters a hand, which is why it stayed invisible — but rule 485.5 makes it a
     * genuine random draw all the same: **a player brings three Battlefields and one is
     * selected at random during setup**, the other two removed for the game (485.4.a). Two
     * end up in the Battlefield Zone in a Duel (485.4), one from each player.
     *
     * So a Battlefield's ability is not a property of the deck, it is a **one-in-three**
     * property. Several in the corpus are recurring engines — "when you hold here, draw 1",
     * "when you hold here, each player channels 1 rune exhausted" — and reading one of those
     * as always present would overstate the deck by a factor of three. This KPI is what makes
     * the weight explicit rather than assumed.
     *
     * It reports the weights and nothing else: what a Battlefield *does* lives in its rules
     * text, and whether it is held is board state, not composition. That is the same line
     * `extraDrawsByTurn` draws.
     *
     * `certain` is true when the section holds one distinct card whatever its copy count —
     * the deck has removed the variance itself, and its Battlefield ability can be reasoned
     * on as a given.
     *
     * @return array{
     *     provided: int,
     *     selected: int,
     *     inPlay: int,
     *     certain: bool,
     *     byCard: array<string, array{name: string, copies: int, probability: float}>
     * }
     */
    public function battlefieldSelection(
        RiftboundDeckComposition $composition,
        RiftboundAnalysisWindow $window,
    ): array {
        $provided = 0;
        foreach ($composition->battlefields as $entry) {
            $provided += $entry['quantity'];
        }

        $byCard = [];
        foreach ($composition->battlefields as $originId => $entry) {
            $byCard[$originId] = [
                'name' => $window->cardName($entry['card'], (string) $originId),
                'copies' => $entry['quantity'],
                'probability' => $window->round($provided > 0 ? $entry['quantity'] / $provided : 0.0),
            ];
        }

        return [
            'provided' => $provided,
            // Rule 485.5: exactly one of the three reaches the table, whatever the count.
            'selected' => $provided > 0 ? 1 : 0,
            'inPlay' => (int) $window->parameters['battlefieldsInPlay'],
            'certain' => count($byCard) === 1,
            'byCard' => $byCard,
        ];
    }

    /**
     * Main deck cards printing a Might, with the runes each demands.
     *
     * @return list<array{might: int, cost: int, copies: int}>
     */
    private function units(
        RiftboundDeckComposition $composition,
        RiftboundAnalysisWindow $window,
    ): array {
        $units = [];
        foreach ($window->targetCards($composition) as $entry) {
            $might = $entry['card']->getMight();
            if ($might === null) {
                continue;
            }

            $units[] = [
                'might' => $might,
                'cost' => $entry['card']->getConvertedCost(),
                'copies' => $entry['quantity'],
            ];
        }

        return $units;
    }

    /**
     * @param list<array{might: int, cost: int, copies: int}> $units
     *
     * @return array<int, array{
     *     runesInPlay: int,
     *     reachableMight: int,
     *     bestRatio: float,
     *     expectedMightInHand: float
     * }>
     */
    private function pressureByTurn(array $units, int $totalMight, RiftboundAnalysisWindow $window): array
    {
        $byTurn = [];
        foreach ($window->turns as $turn) {
            $runesInPlay = $window->runesChannelled($turn);
            $reachable = 0;
            $ratio = 0.0;

            foreach ($units as $unit) {
                if ($unit['cost'] > $runesInPlay) {
                    continue;
                }

                $reachable = max($reachable, $unit['might']);
                // A 0-cost unit is free Might, so its ratio is its Might rather than a
                // division by zero — the ranking it produces is the honest one.
                $ratio = max($ratio, $unit['cost'] > 0 ? $unit['might'] / $unit['cost'] : (float) $unit['might']);
            }

            $seen = min($window->cardsSeen($turn), $window->mainDeckSize);

            $byTurn[$turn] = [
                'runesInPlay' => $runesInPlay,
                'reachableMight' => $reachable,
                'bestRatio' => $window->round($ratio),
                'expectedMightInHand' => $window->round(
                    $window->mainDeckSize > 0 ? $totalMight * $seen / $window->mainDeckSize : 0.0,
                ),
            ];
        }

        return $byTurn;
    }

    /**
     * First analysed turn whose runes cover that card, or `null` when the window never does.
     */
    private function firstTurnAffording(?CardRiftbound $card, RiftboundAnalysisWindow $window): ?int
    {
        if ($card === null) {
            return null;
        }

        foreach ($window->turns as $turn) {
            if ($card->getConvertedCost() <= $window->runesChannelled($turn)) {
                return $turn;
            }
        }

        return null;
    }
}
