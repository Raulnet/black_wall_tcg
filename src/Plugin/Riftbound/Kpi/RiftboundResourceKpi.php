<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Kpi;

use App\Core\Math\Hypergeometric;
use App\Plugin\Riftbound\Entity\CardRiftbound;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundDeckComposition;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundRecursionProfiler;

/**
 * The three KPI that involve the **rune deck**: colour consistency, screw risk and
 * playability.
 *
 * Paying for a card follows rule 164.2, and that rule is the reason these three belong
 * together: a basic rune does exactly one of two jobs — exhaust it to Add 1 Energy
 * (164.2.a, no Domain) or recycle it to Add 1 Power of its own Domain (164.2.b). A card
 * costing `E` Energy and `P` Power therefore needs `E + P` runes in total, of which at least
 * `P` carry one of its Domains. Both halves must hold, and they were computed by two
 * unrelated KPI that never met until `playability()` joined them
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
     * affordability is a fact, not a probability: below the total cost the answer is a flat
     * 0, and `affordable` says which of the two walls the card is behind.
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
