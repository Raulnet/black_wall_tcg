<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Kpi;

use App\Core\Game\Entity\Classification;
use App\Core\Math\Hypergeometric;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundDeckComposition;

/**
 * The six KPI that draw from the **main deck alone**: opening hand, cumulative draw,
 * mulligan gain, redundancy thresholds, flood risk and role density.
 *
 * They are grouped by the population they sample rather than by what they mean, because
 * that is what makes them interchangeable: every one of them is `atLeastOne` or `atLeast`
 * over `mainDeckSize` and `cardsSeen()`, and none of them ever looks at a rune. The KPI
 * that cross the rune deck live in `RiftboundResourceKpi`, and mixing the two families in
 * one class is how the colour-blind screw risk survived as long as it did
 * (`src/Plugin/Riftbound/document/deck-analyse/kpi-resources.md#couleur-et-reductions`).
 */
final class RiftboundDrawKpi
{
    public function __construct(
        private readonly Hypergeometric $hypergeometric,
    ) {
    }

    /**
     * KPI 1 — probability of holding at least one copy in the opening hand (rule 116).
     *
     * @return array<string, array{name: string, copies: int, probability: float}>
     */
    public function openingHand(
        RiftboundDeckComposition $composition,
        RiftboundAnalysisWindow $window,
    ): array {
        $probabilities = [];
        foreach ($window->targetCards($composition) as $originId => $entry) {
            $probabilities[$originId] = [
                'name' => $window->cardName($entry['card'], (string) $originId),
                'copies' => $entry['quantity'],
                'probability' => $window->round($this->hypergeometric->atLeastOne(
                    $window->mainDeckSize,
                    $entry['quantity'],
                    $window->openingHandSize,
                )),
            ];
        }

        return $probabilities;
    }

    /**
     * KPI 2 — the same probability cumulated over the opening hand plus the draws of each
     * analysed turn, read three ways, because "will I see it" is not one question:
     *
     * - `byTurn` — P(at least one copy), the common case;
     * - `atLeastByTurn` — P(at least `k` copies) for `k` from 2 up to the copies actually
     *   run. A combo needing two of the same name is invisible to the `≥1` reading, and the
     *   deck cannot supply more copies than it holds, so the tail stops there rather than at
     *   `maxCopies`. Empty for a singleton: `P(≥2)` of a one-of is zero, and reporting a map
     *   of zeroes would suggest the question had been asked and answered;
     * - `medianTurn` / `thresholdTurn` — the same curve read the other way round, in turns
     *   instead of probabilities. KPI 5 already inverts on *copies* ("how many do I need"),
     *   never on time, and "turn 4" is what a game plan can act on where "0.41" is not.
     *
     * The 0.5 of `medianTurn` is the definition of a median, not a tuning knob — the turn
     * the card is more likely held than not. The configurable cut is `thresholdTurn`, which
     * reuses `consistencyThreshold` rather than inventing a second parameter; both are
     * `null` when the analysed window never gets there, which is information, not a gap.
     *
     * @return array<string, array{
     *     name: string,
     *     copies: int,
     *     byTurn: array<int, float>,
     *     atLeastByTurn: array<int, array<int, float>>,
     *     medianTurn: int|null,
     *     thresholdTurn: int|null
     * }>
     */
    public function cumulativeDraw(
        RiftboundDeckComposition $composition,
        RiftboundAnalysisWindow $window,
    ): array {
        $probabilities = [];
        foreach ($window->targetCards($composition) as $originId => $entry) {
            $byTurn = $this->drawProbabilityByTurn($entry['quantity'], $window);

            $probabilities[$originId] = [
                'name' => $window->cardName($entry['card'], (string) $originId),
                'copies' => $entry['quantity'],
                'byTurn' => $byTurn,
                'atLeastByTurn' => $this->extraCopiesByTurn($entry['quantity'], $window),
                'medianTurn' => $this->firstTurnReaching($byTurn, 0.5),
                'thresholdTurn' => $this->firstTurnReaching(
                    $byTurn,
                    (float) $window->parameters['consistencyThreshold'],
                ),
            ];
        }

        return $probabilities;
    }

    /**
     * KPI 3 — what a mulligan of 0, 1 or 2 cards buys (rule 117): the wanted card is assumed
     * absent from the cards set aside, so the redraw digs `m` cards deeper into the
     * remaining deck. The set-aside cards are recycled to the bottom (117.3), hence out of
     * reach for the redraw itself.
     *
     * @return array<string, array{
     *     name: string,
     *     copies: int,
     *     probability: float,
     *     after: array<int, float>,
     *     gain: array<int, float>
     * }>
     */
    public function mulliganGain(
        RiftboundDeckComposition $composition,
        RiftboundAnalysisWindow $window,
    ): array {
        $deckSize = $window->mainDeckSize;
        $hand = $window->openingHandSize;

        $gains = [];
        foreach ($window->targetCards($composition) as $originId => $entry) {
            $copies = $entry['quantity'];
            $base = $this->hypergeometric->atLeastOne($deckSize, $copies, $hand);

            $after = [];
            $gain = [];
            for ($swapped = 0; $swapped <= $window->parameters['mulliganSize']; ++$swapped) {
                $dug = $this->hypergeometric->atLeastOne($deckSize - $hand, $copies, $swapped);
                $after[$swapped] = $window->round($base + (1 - $base) * $dug);
                $gain[$swapped] = $window->round($after[$swapped] - $base);
            }

            $gains[$originId] = [
                'name' => $window->cardName($entry['card'], (string) $originId),
                'copies' => $copies,
                'probability' => $window->round($base),
                'after' => $after,
                'gain' => $gain,
            ];
        }

        return $gains;
    }

    /**
     * KPI 5 — the inverse calculation: how many copies it takes to cross the consistency
     * threshold on a given turn. The answer only depends on the deck size and the cards
     * seen, so it is computed once per turn and each card is then told how many copies it is
     * missing. `null` means the threshold is unreachable within the 3-copy limit of rule
     * 103.2.b.
     *
     * @return array{
     *     threshold: float,
     *     maxCopies: int,
     *     byTurn: array<int, array{cardsSeen: int, requiredCopies: int|null, probability: float|null}>,
     *     byCard: array<string, array{name: string, copies: int, missingCopies: array<int, int|null>}>
     * }
     */
    public function redundancyThresholds(
        RiftboundDeckComposition $composition,
        RiftboundAnalysisWindow $window,
    ): array {
        $byTurn = [];
        foreach ($window->turns as $turn) {
            $byTurn[$turn] = $this->requiredCopiesForTurn($turn, $window);
        }

        $byCard = [];
        foreach ($window->targetCards($composition) as $originId => $entry) {
            $missing = [];
            foreach ($byTurn as $turn => $turnData) {
                $required = $turnData['requiredCopies'];
                $missing[$turn] = $required === null ? null : max(0, $required - $entry['quantity']);
            }

            $byCard[$originId] = [
                'name' => $window->cardName($entry['card'], (string) $originId),
                'copies' => $entry['quantity'],
                'missingCopies' => $missing,
            ];
        }

        return [
            'threshold' => $window->parameters['consistencyThreshold'],
            'maxCopies' => $window->parameters['maxCopies'],
            'byTurn' => $byTurn,
            'byCard' => $byCard,
        ];
    }

    /**
     * KPI 7 — probability of holding strictly more copies of a card than it can use, the
     * surplus being dead cards. The threshold is per card, defaulting to `floodThreshold`;
     * `floodThresholds` can override it card by card.
     *
     * @return array<string, array{name: string, copies: int, threshold: int, byTurn: array<int, float>}>
     */
    public function floodRisk(
        RiftboundDeckComposition $composition,
        RiftboundAnalysisWindow $window,
    ): array {
        $overrides = $window->parameters['floodThresholds'];

        $risks = [];
        foreach ($window->targetCards($composition) as $originId => $entry) {
            $threshold = (int) ($overrides[$originId] ?? $window->parameters['floodThreshold']);

            $byTurn = [];
            foreach ($window->turns as $turn) {
                $byTurn[$turn] = $window->round($this->hypergeometric->atLeast(
                    $window->mainDeckSize,
                    $entry['quantity'],
                    $window->cardsSeen($turn),
                    $threshold + 1,
                ));
            }

            $risks[$originId] = [
                'name' => $window->cardName($entry['card'], (string) $originId),
                'copies' => $entry['quantity'],
                'threshold' => $threshold,
                'byTurn' => $byTurn,
            ];
        }

        return $risks;
    }

    /**
     * KPI 9 — probability of holding at least one card of each functional role on each turn.
     *
     * The roles are the printed classifications of the corpus (`unit`, `spell`, `gear`,
     * `champion`, `signature`…), not an invented starter/extender vocabulary: those are the
     * only role-like labels the project actually stores. A `roles` parameter mapping a role
     * id to a list of card origin ids overrides them wholesale.
     *
     * @return array<string, array{copies: int, byTurn: array<int, float>}>
     */
    public function roleDensity(
        RiftboundDeckComposition $composition,
        RiftboundAnalysisWindow $window,
    ): array {
        $density = [];
        foreach ($this->resolveRoles($composition, $window) as $role => $copies) {
            $byTurn = [];
            foreach ($window->turns as $turn) {
                $byTurn[$turn] = $window->round($this->hypergeometric->atLeastOne(
                    $window->mainDeckSize,
                    $copies,
                    $window->cardsSeen($turn),
                ));
            }

            $density[$role] = ['copies' => $copies, 'byTurn' => $byTurn];
        }

        return $density;
    }

    /**
     * KPI 12 — how much of the drawable pile is left, turn by turn, and **the turn past which
     * the other KPI stop describing this deck**.
     *
     * Every hypergeometric payload here draws from a population of `mainDeckSize` that is
     * assumed to still exist. A deck that digs hard breaks that assumption: once `cardsSeen`
     * reaches `mainDeckSize` the pile is gone, rule 431.2 recycles the trash into it — a
     * *different*, randomised population — and hands an opponent a point on the way (431.2.c).
     * Past that turn the other KPI are not pessimistic or approximate, they are answering
     * about a pile that no longer exists.
     *
     * Nothing crashes when it happens, which is exactly the problem this KPI exists to fix:
     * `Hypergeometric::clampDrawn()` quietly caps the draw at the population size, so every
     * probability saturates at 1.0 and reads like a very consistent deck. `validThroughTurn`
     * is the honest bound — the last analysed turn the rest of this analysis is true for.
     *
     * It is a *reading of the assumptions*, not a measurement of the deck: it holds no
     * probability at all. `exhaustionTurn` is `null` when the analysed window never gets
     * there, which is the ordinary case — 10 cards seen out of 39 on the default parameters.
     *
     * The turn only moves through `extraDrawsByTurn`, and that is the point: on the corpus it
     * is a caller hypothesis, but a deck built to empty itself makes it a property of the
     * deck (`src/Plugin/Riftbound/document/deck-analyse/limits.md#boucles-de-ressources`).
     *
     * @return array{
     *     mainDeckSize: int,
     *     exhaustionTurn: int|null,
     *     runeHorizonTurn: int|null,
     *     validThroughTurn: int,
     *     byTurn: array<int, array{cardsSeen: int, remaining: int, exhausted: bool}>
     * }
     */
    public function deckExhaustion(RiftboundAnalysisWindow $window): array
    {
        $byTurn = [];
        $exhaustionTurn = null;
        $runeHorizonTurn = null;

        foreach ($window->turns as $turn) {
            $seen = $window->cardsSeen($turn);
            $exhausted = $seen >= $window->mainDeckSize;

            if ($exhausted && $exhaustionTurn === null) {
                $exhaustionTurn = $turn;
            }

            // Le second horizon : le tour où le channelling finit de vider le Rune Deck. Il se
            // lit sur le channelling SEUL — `runesChannelled()` y ajoute les ressources qu'une
            // carte apporte (KPI 27), et celles-là ne viennent pas de la pile de 12.
            if ($runeHorizonTurn === null && $window->channelledFromDeck($turn) >= $window->runeDeckSize) {
                $runeHorizonTurn = $turn;
            }

            $byTurn[$turn] = [
                'cardsSeen' => $seen,
                'remaining' => max(0, $window->mainDeckSize - $seen),
                'exhausted' => $exhausted,
            ];
        }

        return [
            'mainDeckSize' => $window->mainDeckSize,
            'exhaustionTurn' => $exhaustionTurn,
            'runeHorizonTurn' => $runeHorizonTurn,
            'validThroughTurn' => $this->lastValidTurn($window, $exhaustionTurn, $runeHorizonTurn),
            'byTurn' => $byTurn,
        ];
    }

    /**
     * The last analysed turn strictly before the pile runs out — or the last analysed turn
     * when it never does. A deck exhausted on its very first analysed turn leaves nothing
     * valid behind it, and `validThroughTurn` then sits one turn *below* the window, which is
     * the honest way to say "none of this holds".
     */
    private function lastValidTurn(
        RiftboundAnalysisWindow $window,
        ?int $exhaustionTurn,
        ?int $runeHorizonTurn,
    ): int {
        $turns = $window->turns;
        $valid = $turns === [] ? 0 : (int) end($turns);

        if ($exhaustionTurn !== null) {
            $before = $exhaustionTurn - 1;
            foreach ($turns as $turn) {
                if ($turn < $exhaustionTurn) {
                    $before = $turn;
                }
            }

            $valid = min($valid, $before, $exhaustionTurn - 1);
        }

        // L'horizon des runes borne **au tour même**, pas au tour d'avant : au tour où le
        // channelling finit, les réponses de ressources sont encore exactes. C'est à partir du
        // tour suivant qu'elles cessent de bouger.
        if ($runeHorizonTurn !== null) {
            $valid = min($valid, $runeHorizonTurn);
        }

        return $valid;
    }

    /**
     * KPI 14 — the cost curve, and what it means for the hand you will actually be holding.
     *
     * `.agent/ai.md` and `.agent/roadmap.md` have both promised a "courbe de mana" in the deck
     * profile since the start, and `.agent/plugin.md` says `getConvertedCost(): int` exists
     * precisely so an analyser can draw it without knowing the cost format of the game. The
     * hook was there; the curve was not.
     *
     * Two readings, because the histogram alone is not a probability and this layer's job is:
     *
     * - `byCost` — copies per converted cost, plus `mean`. Descriptive, and the thing the
     *   design docs actually asked for: it is what says "fast deck" or "top-heavy" in one
     *   glance. Measured on the corpus the mean runs from 3.10 to 4.95, so it does separate
     *   decks;
     * - `expectedInHandByTurn` — the hypergeometric reading, and the one that did not exist
     *   anywhere. KPI 8 already answers "is my hand blank" and "how many payable copies does
     *   the deck hold", but nothing said **what kind of hand** you will be holding. For a cost
     *   bucket of `k` copies in `N` cards with `d` cards seen, the expected count in hand is
     *   `k × d / N` — linear, exact, no combinatorics needed, and it sums to `d` across the
     *   buckets, which is the invariant a test pins.
     *
     * The buckets are the printed costs themselves, not an invented cheap/mid/expensive
     * banding: `getConvertedCost()` is an integer and grouping it would be a judgement the
     * rules do not make.
     *
     * @return array{
     *     mean: float,
     *     byCost: array<int, int>,
     *     expectedInHandByTurn: array<int, array<int, float>>
     * }
     */
    public function costCurve(
        RiftboundDeckComposition $composition,
        RiftboundAnalysisWindow $window,
    ): array {
        $byCost = [];
        $total = 0;
        $sum = 0;

        foreach ($window->targetCards($composition) as $entry) {
            $cost = $entry['card']->getConvertedCost();
            $byCost[$cost] = ($byCost[$cost] ?? 0) + $entry['quantity'];
            $total += $entry['quantity'];
            $sum += $cost * $entry['quantity'];
        }

        ksort($byCost);

        $expected = [];
        foreach ($window->turns as $turn) {
            $seen = min($window->cardsSeen($turn), $window->mainDeckSize);

            $perCost = [];
            foreach ($byCost as $cost => $copies) {
                $perCost[$cost] = $window->mainDeckSize > 0
                    ? $window->round($copies * $seen / $window->mainDeckSize)
                    : 0.0;
            }

            $expected[$turn] = $perCost;
        }

        return [
            'mean' => $total > 0 ? $window->round($sum / $total) : 0.0,
            'byCost' => $byCost,
            'expectedInHandByTurn' => $expected,
        ];
    }

    /**
     * @return array<int, float> P(≥1 copy) by turn
     */
    private function drawProbabilityByTurn(int $copies, RiftboundAnalysisWindow $window): array
    {
        $byTurn = [];
        foreach ($window->turns as $turn) {
            $byTurn[$turn] = $window->round($this->hypergeometric->atLeastOne(
                $window->mainDeckSize,
                $copies,
                $window->cardsSeen($turn),
            ));
        }

        return $byTurn;
    }

    /**
     * P(≥k copies) for k from 2 to the copies the deck runs — the `≥1` case already has its
     * own key, and a deck cannot hand out more copies than it holds.
     *
     * @return array<int, array<int, float>> keyed by turn, then by k
     */
    private function extraCopiesByTurn(int $copies, RiftboundAnalysisWindow $window): array
    {
        if ($copies < 2) {
            return [];
        }

        $byTurn = [];
        foreach ($window->turns as $turn) {
            $seen = $window->cardsSeen($turn);

            $atLeast = [];
            for ($wanted = 2; $wanted <= $copies; ++$wanted) {
                $atLeast[$wanted] = $window->round($this->hypergeometric->atLeast(
                    $window->mainDeckSize,
                    $copies,
                    $seen,
                    $wanted,
                ));
            }

            $byTurn[$turn] = $atLeast;
        }

        return $byTurn;
    }

    /**
     * The first analysed turn whose probability reaches `$threshold`, or `null` when the
     * window never does. The turns are sorted, so the first hit is the earliest one.
     *
     * @param array<int, float> $byTurn
     */
    private function firstTurnReaching(array $byTurn, float $threshold): ?int
    {
        foreach ($byTurn as $turn => $probability) {
            if ($probability >= $threshold) {
                return $turn;
            }
        }

        return null;
    }

    /**
     * Smallest copy count reaching the consistency threshold on that turn, or null when the
     * 3-copy limit cannot reach it.
     *
     * @return array{cardsSeen: int, requiredCopies: int|null, probability: float|null}
     */
    private function requiredCopiesForTurn(int $turn, RiftboundAnalysisWindow $window): array
    {
        $seen = $window->cardsSeen($turn);

        for ($copies = 1; $copies <= $window->parameters['maxCopies']; ++$copies) {
            $probability = $this->hypergeometric->atLeastOne($window->mainDeckSize, $copies, $seen);
            if ($probability >= $window->parameters['consistencyThreshold']) {
                return [
                    'cardsSeen' => $seen,
                    'requiredCopies' => $copies,
                    'probability' => $window->round($probability),
                ];
            }
        }

        return ['cardsSeen' => $seen, 'requiredCopies' => null, 'probability' => null];
    }

    /**
     * Role id => copies in the main deck, from the `roles` parameter when given, from the
     * printed classifications otherwise.
     *
     * @return array<string, int>
     */
    private function resolveRoles(
        RiftboundDeckComposition $composition,
        RiftboundAnalysisWindow $window,
    ): array {
        $roles = [];

        if ($window->parameters['roles'] !== []) {
            foreach ($window->parameters['roles'] as $role => $originIds) {
                $roles[(string) $role] = $window->group($composition, $originIds)['copies'];
            }

            return $roles;
        }

        foreach ($composition->mainCards as $entry) {
            foreach ($entry['card']->getClassifications() as $classification) {
                $role = $classification->getOriginId();
                if ($role !== null && $classification->getCategory() !== Classification::CATEGORY_TAG) {
                    $roles[$role] = ($roles[$role] ?? 0) + $entry['quantity'];
                }
            }
        }

        ksort($roles);

        return $roles;
    }
}
