<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Kpi;

use App\Core\Math\Hypergeometric;
use App\Plugin\Riftbound\Entity\CardRiftbound;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundDeckComposition;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundRecursionProfiler;

/**
 * The KPI that involve the **rune deck**: colour consistency, screw risk, playability, the
 * keepable opening hand, the derived draw potential, the dominant colours, the speed and the
 * Energy/Power balance.
 *
 * Paying for a card follows rule 164.2, and that rule is the reason they belong
 * together: a basic rune has two abilities — exhaust it to Add 1 Energy (164.2.a, no
 * Domain) or **recycle** it to Add 1 Power of its own Domain (164.2.b).
 *
 * **The two are not exclusive over one payment.** Recycling is not exhausting, so a rune
 * already exhausted for Energy can still be recycled for Power. A card costing `E` Energy
 * and `P` Power therefore needs `max(E, P)` runes on the board — `getConvertedCost()` —
 * of which at least `P` carry one of its Domains, those `P` leaving for the bottom of the
 * Rune Deck (416.1.b). Power does not add to what a turn must supply; it costs runes
 * *permanently*, which is a different currency. Reading it as `E + P` overstated every card
 * carrying Power (`kpi-resources.md#cout-en-runes`).
 *
 * Both halves must hold, and they were computed by two unrelated KPI that never met until
 * `playability()` joined them
 * (`src/Plugin/Riftbound/document/deck-analyse/kpi-resources.md#couleur-et-reductions`).
 *
 * Main deck and rune deck are two separate piles (rule 103.3), so a draw from one is
 * independent of a draw from the other — which is what lets the join be an exact product
 * rather than an approximation.
 */
final class RiftboundResourceKpi
{
    public function __construct(
        private readonly Hypergeometric $hypergeometric,
        private readonly RiftboundRecursionProfiler $recursionProfiler,
    ) {
    }

    /**
     * KPI 4 — colour consistency of the rune deck. Runes are channelled off the top of a
     * separate 12-card pile (rules 103.3.a, 430.1), so this is a hypergeometric draw on that
     * pile, unrelated to the main deck.
     *
     * "Enough" is read off the deck itself: the highest Power requirement any main deck card
     * of that Domain prints (`CardRiftbound::$power`), never fewer than one.
     *
     * @return array<string, array{
     *     runes: int,
     *     maxDemand: int,
     *     byTurn: array<int, array{channelled: int, atLeast: array<int, float>}>
     * }>
     */
    public function runeConsistency(
        RiftboundDeckComposition $composition,
        RiftboundAnalysisWindow $window,
    ): array {
        $consistency = [];
        foreach ($window->runeSplit as $domain => $runes) {
            $maxDemand = $this->maxPowerDemand($composition, (string) $domain);

            $byTurn = [];
            foreach ($window->turns as $turn) {
                $channelled = $window->runesChannelled($turn);

                $atLeast = [];
                for ($wanted = 1; $wanted <= $maxDemand; ++$wanted) {
                    $atLeast[$wanted] = $window->round($this->hypergeometric->atLeast(
                        $window->runeDeckSize,
                        $runes,
                        $channelled,
                        $wanted,
                    ));
                }

                $byTurn[$turn] = ['channelled' => $channelled, 'atLeast' => $atLeast];
            }

            $consistency[$domain] = ['runes' => $runes, 'maxDemand' => $maxDemand, 'byTurn' => $byTurn];
        }

        return $consistency;
    }

    /**
     * KPI 8 — probability of holding nothing the available resources can pay for on a given
     * turn.
     *
     * The hand is not the only source of plays: the Chosen Champion sits in the Champion Zone
     * and is playable straight from there (rules 108.3.d, 419.1.a). Both numbers are reported
     * rather than one — `probability` is the risk the hand alone is stuck,
     * `probabilityWithChampion` folds in that zone play, which is what actually decides
     * whether the turn is blank. The model deliberately keeps that copy available on every
     * analysed turn: whether the player has already spent it is a decision no static analysis
     * can know (it cannot return to the zone, rule 108.3.c).
     *
     * @return array<int, array{
     *     resources: int,
     *     cardsSeen: int,
     *     playableCopies: float,
     *     championProbability: float,
     *     probability: float,
     *     probabilityWithChampion: float
     * }>
     */
    public function screwRisk(
        RiftboundDeckComposition $composition,
        RiftboundAnalysisWindow $window,
    ): array {
        $risks = [];
        foreach ($window->turns as $turn) {
            $risks[$turn] = $this->screwRiskForTurn($composition, $window, $turn);
        }

        return $risks;
    }

    /**
     * KPI 10 — probability of both holding the card and being able to pay for it, turn by
     * turn. It is the join the other KPI leave open: KPI 2 answers "is it in my hand", KPI 4
     * answers "do I have that colour", and until this one existed nothing multiplied them —
     * so a card asking for 2 Fury Power was counted playable by KPI 8 on a board of six Order
     * runes.
     *
     *     P(playable) = P(≥1 copy among the cards seen) × P(≥P runes of its Domain)
     *
     * The number of runes channelled is not random (2 per turn, rule 315.3.b), so
     * affordability is a fact, not a probability: below `max(energy, power)` runes the answer
     * is a flat 0, and `affordable` says which of the two walls the card is behind. `energy`
     * and `power` stay in the payload separately because they are paid in different currencies
     * — the first by exhausting, the second by recycling runes off the board for good — and a
     * single number would hide that (see `getConvertedCost()`).
     *
     * `accessible` is the second half of the answer, and it only differs from `inHand` for a
     * card the trash does not bury. A Flow card is playable straight from there (rule 829.1),
     * so a copy that was **burned** (rule 440) is as reachable as one that was drawn — it
     * left the deck through a different door. `probability` deliberately stays on the printed
     * cost: the Flow play has its **own** cost (829.1.a), which lives in the AST rather than
     * on the card row, so folding it in would compare two different costs under one number.
     *
     * Known limitation, measured on the corpus: a card printing several Domains carries a
     * single `power` count (the source data has no per-Domain breakdown), so its requirement
     * is read as "P runes among *any* of its Domains". Exact for the hybrid cost it usually
     * is, optimistic for the 15 dual-Domain cards asking for 2 or more Power. See
     * `src/Plugin/Riftbound/document/deck-analyse/kpi-resources.md#bi-domaines`.
     *
     * @return array<string, array{
     *     name: string,
     *     copies: int,
     *     energy: int,
     *     power: int,
     *     domains: list<string>,
     *     runesInDomain: int,
     *     flow: bool,
     *     byTurn: array<int, array{
     *         runesChannelled: int,
     *         affordable: bool,
     *         inHand: float,
     *         colour: float,
     *         probability: float,
     *         burned: int,
     *         accessible: float
     *     }>
     * }>
     */
    public function playability(
        RiftboundDeckComposition $composition,
        RiftboundAnalysisWindow $window,
    ): array {
        $playability = [];
        foreach ($window->targetCards($composition) as $originId => $entry) {
            $card = $entry['card'];
            $domains = $window->domainIds($card);
            $flow = $this->recursionProfiler->profile($card)->hasFlow();

            $playability[$originId] = [
                'name' => $window->cardName($card, (string) $originId),
                'copies' => $entry['quantity'],
                'energy' => $card->getEnergy() ?? 0,
                'power' => $card->getPower() ?? 0,
                'domains' => $domains,
                'runesInDomain' => $window->runesInDomains($domains),
                'flow' => $flow,
                'byTurn' => $this->playabilityByTurn($entry, $window, $flow),
            ];
        }

        return $playability;
    }

    /**
     * KPI 15 — the deck's dominant colours, read as **demand against supply**.
     *
     * `.agent/ai.md` has promised "couleurs dominantes" in the deck profile since the start.
     * KPI 4 only ever looked at the rune deck — what the deck *supplies*. This one adds what
     * the main deck *asks for*, and the gap between the two is the number worth having.
     *
     * **Two readings of "dominant", and they disagree.** A card prints a Domain, and
     * separately it may demand Power of it:
     *
     * - `printedCopies` — main deck copies carrying the Domain. What a player would call the
     *   deck's colours;
     * - `powerDemanded` — Σ copies × Power, counting only cards that actually require Power.
     *   What the rune deck has to answer for.
     *
     * A card with 0 Power demands **no** colour even though it prints one — `Sai Scout` is a
     * Body card the rune deck never has to support. Measured on the corpus the two readings
     * genuinely rank differently: on `Shen`, `calm` leads on print (21 vs 19) while `order`
     * leads on demand (8 vs 6). Reporting one alone would answer the other question wrongly,
     * so both are kept, exactly as the cost curve keeps its histogram beside its expectation.
     *
     * `gap` is `supplyShare − demandShare`: negative means the Domain is under-served. It is
     * a **diagnostic, not a prescription** — the rune deck holds exactly 12 cards (rule
     * 103.3.a), so shares cannot be matched arbitrarily finely, and a small gap is normal.
     *
     * Distinct from `maxPowerDemand()`, used by KPI 4: that one asks "what is the single
     * heaviest requirement of this colour" (a threshold), this one asks "how much of this
     * colour does the deck need in total" (a mass).
     *
     * Known limitation, shared with `playability()`: a dual-Domain card counts its Power
     * under **each** of its Domains, because the source data carries one Power figure and no
     * per-Domain breakdown. See `kpi-resources.md#bi-domaines`.
     *
     * @return array{
     *     colourlessCopies: int,
     *     byDomain: array<string, array{
     *         printedCopies: int,
     *         powerDemanded: int,
     *         demandShare: float,
     *         runes: int,
     *         supplyShare: float,
     *         gap: float
     *     }>
     * }
     */
    /**
     * KPI 17 — Energy against Power: not *how much* the deck costs, but **in which of the two
     * currencies** it asks to be paid.
     *
     * The two are not interchangeable (rule 164.2, laid out on `getConvertedCost()`). Energy
     * exhausts a rune, which readies again next turn: it is rent. Power **recycles** it to
     * the bottom of the Rune Deck (416.1.b): it is capital, and the board shrinks by exactly
     * that much until the rune is channelled back. Every other KPI reads the two as one
     * number; this one is the only place the distinction is the answer.
     *
     * **The rate is what matters, and the rules fix both sides of it.** Each turn a player
     * draws 1 card (413.2.a) and channels 2 runes (315.3.b). So the board absorbs
     * `runesPerTurn` recycled runes per turn, indefinitely, and the card drawn each turn asks
     * on average for `powerDemanded / mainDeckSize` of them. `attritionPressure` is the ratio
     * of the two:
     *
     * - **above 1** — casting everything drawn recycles runes faster than they come back. The
     *   board shrinks, and the big cards get *harder* to reach the more of them are played.
     * - **near 0** — the deck never recycles. Runes accumulate and stay, and once
     *   `curveClearedTurn` (KPI 16) has passed there is nothing left to spend them on: the
     *   idle end of the same axis.
     *
     * `recoveryTurns` is the other half of the story and is not an average at all: after
     * paying the deck's heaviest Power cost, that is how many turns of channelling it takes
     * to put those runes back on the board — `ceil(heaviestRecycle / runesPerTurn)`. A deck
     * can have a comfortable pressure and still stall on one card that empties a third of its
     * board at once, which is why the tail is reported beside the rate.
     *
     * **Distinct from `domainBalance()` (KPI 15)**, which splits the same Power total by
     * *colour* and matches it against the rune split. That one asks "which runes"; this one
     * asks "how fast do I lose them". Sharing an input does not make them one question.
     *
     * `byPower` is a histogram of printed Power, on the same principle as the cost curve: the
     * printed values, never a banding the rules do not carry.
     *
     * @return array{
     *     energyDemanded: int,
     *     powerDemanded: int,
     *     powerShare: float,
     *     zeroPowerCopies: int,
     *     byPower: array<int, int>,
     *     heaviestRecycle: int,
     *     recoveryTurns: int,
     *     runeDeckTurnover: float,
     *     sustainablePerTurn: int,
     *     attritionPressure: float
     * }
     */
    public function powerBalance(
        RiftboundDeckComposition $composition,
        RiftboundAnalysisWindow $window,
    ): array {
        $energy = 0;
        $power = 0;
        $byPower = [];

        foreach ($window->targetCards($composition) as $entry) {
            $copies = $entry['quantity'];
            $cardPower = $entry['card']->getPower() ?? 0;

            $energy += ($entry['card']->getEnergy() ?? 0) * $copies;
            $power += $cardPower * $copies;
            $byPower[$cardPower] = ($byPower[$cardPower] ?? 0) + $copies;
        }

        ksort($byPower);

        $printed = $energy + $power;
        $perTurn = max(1, (int) $window->parameters['runesPerTurn']);
        $heaviest = $byPower === [] ? 0 : (int) max(array_keys($byPower));
        $drawnPower = $window->mainDeckSize > 0
            ? $power / $window->mainDeckSize * $window->parameters['drawsPerTurn']
            : 0.0;

        return [
            'energyDemanded' => $energy,
            'powerDemanded' => $power,
            'powerShare' => $window->round($printed > 0 ? $power / $printed : 0.0),
            'zeroPowerCopies' => $byPower[0] ?? 0,
            'byPower' => $byPower,
            'heaviestRecycle' => $heaviest,
            'recoveryTurns' => (int) ceil($heaviest / $perTurn),
            'runeDeckTurnover' => $window->round(
                $window->runeDeckSize > 0 ? $power / $window->runeDeckSize : 0.0,
            ),
            'sustainablePerTurn' => $perTurn,
            'attritionPressure' => $window->round($drawnPower / $perTurn),
        ];
    }

    public function domainBalance(
        RiftboundDeckComposition $composition,
        RiftboundAnalysisWindow $window,
    ): array {
        $printed = [];
        $demanded = [];
        $colourless = 0;

        foreach ($window->targetCards($composition) as $entry) {
            $card = $entry['card'];
            $power = $card->getPower() ?? 0;
            $domains = $window->domainIds($card);

            if ($domains === [] || $power <= 0) {
                $colourless += $entry['quantity'];
            }

            foreach ($domains as $domain) {
                $printed[$domain] = ($printed[$domain] ?? 0) + $entry['quantity'];
                if ($power > 0) {
                    $demanded[$domain] = ($demanded[$domain] ?? 0) + $entry['quantity'] * $power;
                }
            }
        }

        $totalDemand = array_sum($demanded);
        $totalRunes = array_sum($window->runeSplit);

        $byDomain = [];
        foreach (array_unique([...array_keys($printed), ...array_keys($window->runeSplit)]) as $domain) {
            $runes = (int) ($window->runeSplit[$domain] ?? 0);
            $demandShare = $totalDemand > 0 ? ($demanded[$domain] ?? 0) / $totalDemand : 0.0;
            $supplyShare = $totalRunes > 0 ? $runes / $totalRunes : 0.0;

            $byDomain[$domain] = [
                'printedCopies' => $printed[$domain] ?? 0,
                'powerDemanded' => $demanded[$domain] ?? 0,
                'demandShare' => $window->round($demandShare),
                'runes' => $runes,
                'supplyShare' => $window->round($supplyShare),
                'gap' => $window->round($supplyShare - $demandShare),
            ];
        }

        ksort($byDomain);

        return ['colourlessCopies' => $colourless, 'byDomain' => $byDomain];
    }

    /**
     * KPI 16 — how far up its own cost curve the deck can reach, turn by turn, and how much
     * of the hand is stranded above it.
     *
     * `.agent/ai.md` has asked the deck profile for a "vitesse" since the project started,
     * beside the mana curve (KPI 14) and the dominant colours (KPI 15) which now exist. This
     * is that axis, and it is deliberately **not** a 0-to-1 score: no rule supplies a scale
     * on which 0.7 would mean anything, and inventing one is the heuristic
     * `docs/PROJECT_GUIDELINES.md` forbids. The unit the rules supply is the turn, so the
     * answer is a turn.
     *
     * **It reads the tail of the curve, not its mean — and that distinction is why the KPI
     * exists at all.** The first shape tried here compared the runes spendable through turn T
     * against the total cost drawn by then. It ranked the corpus perfectly and was worthless:
     * demand is `mean × cardsSeen(T)` and the budget does not depend on the deck, so the
     * whole answer was reproducible from `costCurve.mean` with no deck in hand. A deck is not
     * slow because its average card is dear; it is slow because its *expensive* cards sit
     * dead in hand while the cheap ones are long since played.
     *
     * Two exact readings, no probability and no decision:
     *
     * - `reachableCost` — the highest printed cost the deck runs that turn T can pay for.
     *   A rune channelled at turn `t` stays in play and readies every turn, so turn T offers
     *   all the runes channelled by then (2 per turn, rule 315.3.b, plus one on turn 1 on the
     *   draw, 485.7, capped at the 12 of 103.3.a). A card asks for `max(energy, power)` runes
     *   — `getConvertedCost()`, and **not** their sum: recycling for Power is not exhausting,
     *   so the same runes pay both (rule 164.2, detailed on `getConvertedCost()`). A card of
     *   cost `c` is payable exactly when `c <= runesInPlay`.
     * - `strandedCopies` — the expected number of cards in hand costing strictly more than
     *   that, i.e. `Σ over costs > runesInPlay of copies × seen / N`. The same linear
     *   expectation KPI 14 uses, summed over the upper tail only.
     *
     * `curveClearedTurn` is the first turn no card of the deck is individually out of reach.
     * It depends on the **most expensive card**, so two decks of identical mean cost separate
     * here as soon as one of them runs a top end — which is exactly the information the mean
     * destroys. `null` means the deck never gets there inside the window.
     *
     * `beyondRuneDeck` is the boundary check: the Rune Deck holds exactly 12 cards (103.3.a)
     * and nothing channels a thirteenth, so a card needing more runes than that would be
     * unpayable at any turn of any game rather than merely slow. **It counts 0 on the whole
     * corpus**, the heaviest card in it needing exactly 12 (`Elder Dragon`, 12 Energy and
     * 4 Power, paid with twelve runes of which four are then recycled). It is kept as a guard
     * on that ceiling, not as a finding — an earlier `E + P` reading made it fire on three
     * real cards, which is how the cost model was caught being wrong.
     *
     * **What it is not.** It never claims a card is *played*: choosing which cards to cast
     * under a budget is a decision, and this layer takes none. Stranded means "cannot be paid
     * for on its own this turn", not "would not have been played anyway". Domains are ignored
     * too — a card can be reachable here and still uncastable for want of the right colour,
     * which is `playability()`'s question, and `screwRisk()` answers whether the hand is
     * blocked outright.
     *
     * @return array{
     *     curveClearedTurn: int|null,
     *     maxCost: int,
     *     beyondRuneDeck: int,
     *     byTurn: array<int, array{
     *         runesInPlay: int,
     *         reachableCost: int|null,
     *         strandedCopies: float,
     *         strandedShare: float
     *     }>
     * }
     */
    public function runeEconomy(
        RiftboundDeckComposition $composition,
        RiftboundAnalysisWindow $window,
    ): array {
        $byCost = [];
        foreach ($window->targetCards($composition) as $entry) {
            $cost = $entry['card']->getConvertedCost();
            $byCost[$cost] = ($byCost[$cost] ?? 0) + $entry['quantity'];
        }

        ksort($byCost);
        $costs = array_keys($byCost);
        $maxCost = $costs === [] ? 0 : (int) max($costs);

        $beyondRuneDeck = 0;
        foreach ($byCost as $cost => $copies) {
            if ($cost > $window->runeDeckSize) {
                $beyondRuneDeck += $copies;
            }
        }

        $byTurn = [];
        $curveClearedTurn = null;

        foreach ($window->turns as $turn) {
            $runesInPlay = $window->runesChannelled($turn);
            if ($curveClearedTurn === null && $costs !== [] && $runesInPlay >= $maxCost) {
                $curveClearedTurn = $turn;
            }

            $byTurn[$turn] = $this->strandedHand($byCost, $window, $turn, $runesInPlay);
        }

        return [
            'curveClearedTurn' => $curveClearedTurn,
            'maxCost' => $maxCost,
            'beyondRuneDeck' => $beyondRuneDeck,
            'byTurn' => $byTurn,
        ];
    }

    /**
     * The upper tail of the hand at that turn: what turn T cannot pay for, and what share of
     * the hand that is.
     *
     * `strandedShare` divides by the cards **seen**, capped at the deck size — past exhaustion
     * (KPI 12) there is nothing left to draw and the share stops moving, rather than being
     * diluted by draws that cannot happen.
     *
     * @param array<int, int> $byCost printed cost => copies, ascending
     *
     * @return array{runesInPlay: int, reachableCost: int|null, strandedCopies: float, strandedShare: float}
     */
    private function strandedHand(
        array $byCost,
        RiftboundAnalysisWindow $window,
        int $turn,
        int $runesInPlay,
    ): array {
        $seen = min($window->cardsSeen($turn), $window->mainDeckSize);
        $reachable = null;
        $stranded = 0;

        foreach ($byCost as $cost => $copies) {
            if ($cost <= $runesInPlay) {
                $reachable = $cost;

                continue;
            }

            $stranded += $copies;
        }

        $expected = $window->mainDeckSize > 0 ? $stranded * $seen / $window->mainDeckSize : 0.0;

        return [
            'runesInPlay' => $runesInPlay,
            'reachableCost' => $reachable,
            'strandedCopies' => $window->round($expected),
            'strandedShare' => $window->round($seen > 0 ? $expected / $seen : 0.0),
        ];
    }

    /**
     * KPI 13 — how much extra draw the deck can supply **on its own**, derived from the AST
     * instead of assumed.
     *
     * Every turn-based KPI runs on `cardsSeen`, and that number leans on `extraDrawsByTurn` —
     * a caller hypothesis. This KPI measures the part of it that is not a hypothesis: a
     * `spell_effect` with no condition draws as soon as the card is played, so `Progress Day`'s
     * "Draw 4" is a property of the deck. Behind a trigger or an activation cost it is not,
     * and `conditionalCards` counts what was deliberately left out (109 of the corpus's 149
     * draw effects) so the ceiling is never read as the whole story.
     *
     * **It is a ceiling, not a schedule**, and it deliberately does not feed
     * `extraDrawsByTurn`. Spreading it over turns would require assuming each draw spell is
     * played the moment it becomes affordable — a play decision, i.e. exactly the invented
     * heuristic `docs/PROJECT_GUIDELINES.md` forbids. `affordableFromTurn` gives the caller
     * the earliest turn each spell *could* be paid for; what they do with it is their
     * hypothesis to state.
     *
     * Affordability alone is reported here, not the colour: whether the Domains follow is
     * `playability()`'s answer for that same card, and duplicating it would let the two drift.
     *
     * @return array{
     *     ceiling: int,
     *     derivedFrom: string,
     *     conditionalCards: int,
     *     byCard: array<string, array{
     *         name: string,
     *         copies: int,
     *         drawPerCopy: int,
     *         total: int,
     *         affordableFromTurn: int|null
     *     }>
     * }
     */
    public function drawPotential(
        RiftboundDeckComposition $composition,
        RiftboundAnalysisWindow $window,
    ): array {
        $ceiling = 0;
        $conditional = 0;
        $byCard = [];

        foreach ($window->targetCards($composition) as $originId => $entry) {
            $profile = $this->recursionProfiler->profile($entry['card']);

            if ($profile->conditionalDraw) {
                ++$conditional;
            }

            if ($profile->unconditionalDraw <= 0) {
                continue;
            }

            $total = $profile->unconditionalDraw * $entry['quantity'];
            $ceiling += $total;

            $byCard[$originId] = [
                'name' => $window->cardName($entry['card'], (string) $originId),
                'copies' => $entry['quantity'],
                'drawPerCopy' => $profile->unconditionalDraw,
                'total' => $total,
                'affordableFromTurn' => $this->affordableFromTurn($entry['card'], $window),
            ];
        }

        return [
            'ceiling' => $ceiling,
            'derivedFrom' => 'unconditional_spell_effects',
            'conditionalCards' => $conditional,
            'byCard' => $byCard,
        ];
    }

    /**
     * Earliest analysed turn whose channelled runes cover the card's total cost, or `null`
     * when the window never does. Deterministic — the number of runes channelled is fixed by
     * the rules (315.3.b), so this is a fact rather than a probability.
     */
    private function affordableFromTurn(CardRiftbound $card, RiftboundAnalysisWindow $window): ?int
    {
        foreach ($window->turns as $turn) {
            if ($card->getConvertedCost() <= $window->runesChannelled($turn)) {
                return $turn;
            }
        }

        return null;
    }

    /**
     * KPI 11 — the mulligan decision, on the half of it that is measurable.
     *
     * Every other KPI digs for a *named* card. The question actually asked at rule 117 is
     * different and was unanswered: **"this hand — do I keep it?"** It is asked on the four
     * cards of rule 116, before the first draw, which is why no reading of KPI 8 covers it:
     * that one already counts `cardsSeen(1) = 5`, a card the decision does not have yet.
     *
     * `criterion` names what is measured, and it is deliberately narrow: **the hand holds at
     * least one card its turn-1 runes can pay for.** That is fully derivable — the resources
     * of turn 1 are fixed by the rules and payability is modelled (164.2). What a player also
     * weighs — "is there a threat, or four expensive cards and no plan" — needs a notion of
     * functional role that the printed classifications do not carry, so it is not folded in
     * silently. A hand can be `keepable` here and terrible in practice; the field says which
     * question was answered.
     *
     * The mulligan model is KPI 3's, applied to the criterion instead of to a card: the cards
     * set aside are assumed *not* to be the playable ones — otherwise it would not be a
     * mulligan — and they go to the bottom of the deck (117.3), so the redraw digs into the
     * `mainDeckSize − openingHandSize` cards left.
     *
     * Computed inside the joint rune enumeration, like KPI 8: which cards are payable depends
     * on the Domains channelled, so "keepable" is averaged over the splits turn 1 can produce
     * rather than assumed on one board.
     *
     * @return array{
     *     criterion: string,
     *     openingHandSize: int,
     *     mulliganSize: int,
     *     resources: int,
     *     playableCopies: float,
     *     keepable: float,
     *     championProbability: float,
     *     keepableWithChampion: float,
     *     afterMulligan: array<int, float>,
     *     gain: array<int, float>
     * }
     */
    public function openingHandKeep(
        RiftboundDeckComposition $composition,
        RiftboundAnalysisWindow $window,
    ): array {
        $hand = $window->openingHandSize;
        $resources = $window->runesChannelled(1);
        $domains = array_keys($window->runeSplit);
        $mulliganSize = (int) $window->parameters['mulliganSize'];

        $keepable = 0.0;
        $keepableWithChampion = 0.0;
        $championProbability = 0.0;
        $expectedPlayable = 0.0;
        $after = array_fill(0, $mulliganSize + 1, 0.0);

        $outcomes = $this->hypergeometric->multivariateOutcomes(
            array_values(array_map('intval', $window->runeSplit)),
            $resources,
        );

        foreach ($outcomes as $outcome) {
            /** @var array<string, int> $board */
            $board = array_combine($domains, $outcome['counts']);
            $weight = $outcome['probability'];

            $playable = $this->playableCopies($composition, $window, $resources, $board);
            $held = 1 - $this->hypergeometric->none($window->mainDeckSize, $playable, $hand);
            $champion = $this->isPayable($composition->chosenChampion, $window, $resources, $board);

            $expectedPlayable += $weight * $playable;
            $keepable += $weight * $held;
            $championProbability += $champion ? $weight : 0.0;
            $keepableWithChampion += $weight * ($champion ? 1.0 : $held);

            for ($swapped = 0; $swapped <= $mulliganSize; ++$swapped) {
                $dug = 1 - $this->hypergeometric->none(
                    $window->mainDeckSize - $hand,
                    $playable,
                    $swapped,
                );
                $after[$swapped] += $weight * ($held + (1 - $held) * $dug);
            }
        }

        return [
            'criterion' => 'at_least_one_playable_card',
            'openingHandSize' => $hand,
            'mulliganSize' => $mulliganSize,
            'resources' => $resources,
            'playableCopies' => $window->round($expectedPlayable),
            'keepable' => $window->round($keepable),
            'championProbability' => $window->round($championProbability),
            'keepableWithChampion' => $window->round($keepableWithChampion),
            'afterMulligan' => array_map($window->round(...), $after),
            'gain' => array_map(
                static fn (float $value): float => $window->round($value - $keepable),
                $after,
            ),
        ];
    }

    /**
     * One turn of KPI 8, computed over the joint rune outcomes rather than over a single
     * assumed board.
     *
     * Which cards are payable is not a fixed set: it depends on the Domains actually
     * channelled, and those are drawn without replacement from the same 12-card pile — so the
     * Domains compete for the same slots and cannot be treated one at a time. Every reachable
     * split of the channelled runes is enumerated, the playable copies are counted under that
     * split, and the results are weighted by the split's probability. `playableCopies` is
     * therefore an expectation, not a count.
     *
     * @return array{
     *     resources: int,
     *     cardsSeen: int,
     *     playableCopies: float,
     *     championProbability: float,
     *     probability: float,
     *     probabilityWithChampion: float
     * }
     */
    private function screwRiskForTurn(
        RiftboundDeckComposition $composition,
        RiftboundAnalysisWindow $window,
        int $turn,
    ): array {
        $resources = $window->runesChannelled($turn);
        $seen = $window->cardsSeen($turn);
        $domains = array_keys($window->runeSplit);

        $blank = 0.0;
        $blankWithChampion = 0.0;
        $championProbability = 0.0;
        $expectedPlayable = 0.0;

        $outcomes = $this->hypergeometric->multivariateOutcomes(
            array_values(array_map('intval', $window->runeSplit)),
            $resources,
        );

        foreach ($outcomes as $outcome) {
            /** @var array<string, int> $board */
            $board = array_combine($domains, $outcome['counts']);
            $weight = $outcome['probability'];

            $playable = $this->playableCopies($composition, $window, $resources, $board);
            $none = $this->hypergeometric->none($window->mainDeckSize, $playable, $seen);
            $champion = $this->isPayable($composition->chosenChampion, $window, $resources, $board);

            $expectedPlayable += $weight * $playable;
            $blank += $weight * $none;
            $championProbability += $champion ? $weight : 0.0;
            $blankWithChampion += $champion ? 0.0 : $weight * $none;
        }

        return [
            'resources' => $resources,
            'cardsSeen' => $seen,
            'playableCopies' => $window->round($expectedPlayable),
            'championProbability' => $window->round($championProbability),
            'probability' => $window->round($blank),
            'probabilityWithChampion' => $window->round($blankWithChampion),
        ];
    }

    /**
     * @param array{card: CardRiftbound, quantity: int} $entry
     *
     * @return array<int, array{
     *     runesChannelled: int,
     *     affordable: bool,
     *     inHand: float,
     *     colour: float,
     *     probability: float,
     *     burned: int,
     *     accessible: float
     * }>
     */
    private function playabilityByTurn(
        array $entry,
        RiftboundAnalysisWindow $window,
        bool $flow,
    ): array {
        $card = $entry['card'];
        $power = $card->getPower() ?? 0;
        $runes = $window->runesInDomains($window->domainIds($card));

        $byTurn = [];
        foreach ($window->turns as $turn) {
            $channelled = $window->runesChannelled($turn);
            $affordable = $card->getConvertedCost() <= $channelled;
            $seen = $window->cardsSeen($turn);
            $burned = $window->cardsBurned($turn);

            $inHand = $this->hypergeometric->atLeastOne(
                $window->mainDeckSize,
                $entry['quantity'],
                $seen,
            );
            $colour = $this->hypergeometric->atLeast(
                $window->runeDeckSize,
                $runes,
                $channelled,
                $power,
            );
            $accessible = $flow
                ? $this->hypergeometric->atLeastOne(
                    $window->mainDeckSize,
                    $entry['quantity'],
                    $seen + $burned,
                )
                : $inHand;

            $byTurn[$turn] = [
                'runesChannelled' => $channelled,
                'affordable' => $affordable,
                'inHand' => $window->round($inHand),
                'colour' => $window->round($colour),
                'probability' => $window->round($affordable ? $inHand * $colour : 0.0),
                'burned' => $burned,
                'accessible' => $window->round($accessible),
            ];
        }

        return $byTurn;
    }

    /**
     * Copies of the main deck payable on a board holding exactly `$board` runes per Domain.
     *
     * @param array<string, int> $board
     */
    private function playableCopies(
        RiftboundDeckComposition $composition,
        RiftboundAnalysisWindow $window,
        int $resources,
        array $board,
    ): int {
        $playable = 0;
        foreach ($composition->mainCards as $entry) {
            if ($this->isPayable($entry['card'], $window, $resources, $board)) {
                $playable += $entry['quantity'];
            }
        }

        return $playable;
    }

    /**
     * Enough runes in total for the converted cost (rule 164.2.a pays the Energy half), and
     * enough of them in one of the card's Domains for the Power half (164.2.b). A card with
     * no Power requirement only has to clear the first test.
     *
     * @param array<string, int> $board
     */
    private function isPayable(
        ?CardRiftbound $card,
        RiftboundAnalysisWindow $window,
        int $resources,
        array $board,
    ): bool {
        if ($card === null || $card->getConvertedCost() > $resources) {
            return false;
        }

        $power = $card->getPower() ?? 0;
        if ($power <= 0) {
            return true;
        }

        $available = 0;
        foreach ($window->domainIds($card) as $domain) {
            $available += $board[$domain] ?? 0;
        }

        return $available >= $power;
    }

    /**
     * Highest Power requirement the main deck places on one Domain — the number of runes of
     * that colour the deck ever needs at once. Never below 1: a colour present in the rune
     * deck is there to be used.
     */
    private function maxPowerDemand(RiftboundDeckComposition $composition, string $domain): int
    {
        $demand = 1;
        foreach ($composition->mainCards as $entry) {
            foreach ($entry['card']->getDomains() as $cardDomain) {
                if ($cardDomain->getOriginId() === $domain) {
                    $demand = max($demand, $entry['card']->getPower() ?? 0);
                }
            }
        }

        return $demand;
    }
}
