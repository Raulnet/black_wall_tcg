<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\DeckAnalyse;

use App\Core\Contract\DeckAnalyseInterface;
use App\Core\Deck\Analysis\DeckAnalyseResult;
use App\Core\Deck\Entity\Deck;
use App\Core\Game\Entity\Classification;
use App\Core\Game\Entity\Game;
use App\Core\Math\Hypergeometric;
use App\Plugin\Riftbound\Entity\CardRiftbound;

/**
 * The Riftbound implementation of the deck analysis: ten hypergeometric KPI computed on
 * a deck, each by its own method.
 *
 * Every default below is grounded in `document/RiftboundCoreRules_en_EN.md` rather than
 * chosen: opening hand of 4 (rule 116), mulligan of up to 2 (117.1), main deck of at
 * least 40 (103.2) with at most 3 copies of a name (103.2.b), rune deck of exactly 12
 * (103.3.a), 1 draw per turn (413.2.a), 2 runes channelled per turn (315.3.b), and in
 * Duel the player going second channels one extra rune on their first turn while both
 * players still draw normally (485.7). Only Duel is modelled — the FFA modes skip the
 * first player's first draw (487.7), which would change every `cardsSeen` below.
 *
 * Paying for a card follows rule 164.2: each rune does exactly one of two jobs, exhaust to
 * Add 1 Energy or recycle to Add 1 Power of its own Domain. A card therefore needs
 * `energy + power` runes in total, of which at least `power` carry one of its Domains —
 * both halves are checked, by `calculatePlayability` per card and by `calculateScrewRisk`
 * over the whole hand.
 *
 * Two model assumptions are made where the rules do not decide for us, and both are
 * visible in the stored parameters:
 * - the resources of turn T are the runes channelled by then, with no cost reduction ever
 *   applied (`calculateScrewRisk`, `calculatePlayability`);
 * - a mulligan is assumed to set aside cards that are *not* the wanted one, which is what
 *   makes it a dig at all (`calculateMulliganGain`).
 *
 * The class deliberately exceeds the 10-method guideline of `.agent/conventions.md`: the
 * ten `calculate*` methods are public so each KPI can be evolved and unit-tested on its
 * own, which is the whole point of the split. They all take the parsed composition rather
 * than the `Deck` so the deck is walked once instead of ten times, and any of them can
 * later move to its own class without changing its body. That headroom is now spent — the
 * next KPI should land in `App\Plugin\Riftbound\Kpi\*` rather than here
 * (`docs/DECK_ANALYSE.md` §8.6).
 */
final class RiftboundDeckAnalyse implements DeckAnalyseInterface
{
    /** Plugin key of `.agent/plugin.md`, matched against `Game::getSlug()`. */
    public const GAME_SLUG = 'riftbound';

    /**
     * Rules-grounded defaults; a caller override always wins. `targetCards`, `combos` and
     * `roles` left empty mean "derive them from the deck" rather than "compute nothing".
     */
    public const DEFAULT_PARAMETERS = [
        'openingHandSize' => 4,
        'mulliganSize' => 2,
        'turns' => [1, 2, 3, 4, 5, 6],
        'onThePlay' => true,
        'drawsPerTurn' => 1,
        'extraDrawsByTurn' => [],
        'burnByTurn' => [],
        'runesPerTurn' => 2,
        'extraRuneOnTheDraw' => 1,
        'maxCopies' => 3,
        'consistencyThreshold' => 0.85,
        'floodThreshold' => 2,
        'floodThresholds' => [],
        'targetCards' => [],
        'combos' => [],
        'roles' => [],
    ];

    public function __construct(
        private readonly Hypergeometric $hypergeometric,
        private readonly RiftboundDeckCompositionBuilder $compositionBuilder,
        private readonly RiftboundRecursionProfiler $recursionProfiler,
    ) {
    }

    public function supports(Game $game): bool
    {
        return $game->getSlug() === self::GAME_SLUG;
    }

    public function analyse(Deck $deck, array $parameters = []): DeckAnalyseResult
    {
        $composition = $this->compositionBuilder->build($deck);
        $parameters = $this->resolveParameters($composition, $parameters);

        return new DeckAnalyseResult(
            openingHandProbabilities: $this->calculateOpeningHandProbabilities($composition, $parameters),
            cumulativeDrawProbabilityByTurn: $this->calculateCumulativeDrawProbabilityByTurn($composition, $parameters),
            mulliganGain: $this->calculateMulliganGain($composition, $parameters),
            runeConsistencyByTurn: $this->calculateRuneConsistencyByTurn($composition, $parameters),
            redundancyThresholds: $this->calculateRedundancyThresholds($composition, $parameters),
            comboProbabilities: $this->calculateComboProbabilities($composition, $parameters),
            floodRisk: $this->calculateFloodRisk($composition, $parameters),
            screwRisk: $this->calculateScrewRisk($composition, $parameters),
            roleDensity: $this->calculateRoleDensity($composition, $parameters),
            playability: $this->calculatePlayability($composition, $parameters),
            maxUses: $this->calculateMaxUses($composition, $parameters),
            parameters: $parameters,
        );
    }

    /**
     * Usage bound — **not a probability**, and deliberately kept out of the nine KPI above.
     *
     * The hypergeometric KPI all answer "will I *see* this card". This one answers a
     * different question: "how many times can this card be *executed*". A spell goes to
     * the trash once resolved (rule 108.2.b); anything that brings it back makes it
     * playable again, and the cycle can repeat. So:
     *
     *     maxUses = copies                       one play per drawn copy
     *             + Σ (enabler copies × returns) every trash-to-hand return that matches
     *             + copies if the card has Flow  the terminal trash play (rule 829.1.b)
     *
     * Adding "virtual copies" to the deck instead would be wrong and would contaminate
     * everything else: `mainDeckSize` is shared by the nine KPI, and a second use of the
     * same physical copy is not a second copy in the deck.
     *
     * The bound is **optimistic**: it assumes every enabler is drawn, paid and resolved,
     * and that each one targets this card. What is actually reached depends on play
     * decisions — a simulation question, not a closed formula.
     *
     * The Chosen Champion counts as an enabler with one copy on top of its main deck
     * copies: it starts in the Champion Zone and is playable from there (rules 108.3.d,
     * 419.1.a), so it is one guaranteed activation the hand does not have to find.
     *
     * @param array<string, mixed> $parameters
     *
     * @return array<string, array{
     *     name: string,
     *     copies: int,
     *     selfReplayable: bool,
     *     astAvailable: bool,
     *     recursionUses: int,
     *     maxUses: int,
     *     enablers: list<array{card: string, name: string, copies: int, returns: int, guaranteed: bool}>
     * }>
     */
    public function calculateMaxUses(RiftboundDeckComposition $composition, array $parameters): array
    {
        $profiles = [];
        foreach ($composition->mainCards as $originId => $entry) {
            $profiles[$originId] = $this->recursionProfiler->profile($entry['card']);
        }

        $enablers = $this->recursionEnablers($composition, $profiles);

        // One blanket permission anywhere in the deck lifts the ceiling off every card, so
        // it is resolved once for the whole deck rather than per target.
        $blanketAccess = false;
        foreach ($profiles as $profile) {
            $blanketAccess = $blanketAccess || $profile->grantsBlanketTrashAccess();
        }

        $bounds = [];
        foreach ($this->targetCards($composition, $parameters) as $originId => $entry) {
            $bounds[$originId] = $this->usageBound(
                $entry,
                $profiles[$originId],
                $enablers,
                (string) $originId,
                $blanketAccess,
            );
        }

        return $bounds;
    }

    /**
     * KPI 1 — probability of holding at least one copy in the opening hand (rule 116).
     *
     * @param array<string, mixed> $parameters
     *
     * @return array<string, array{name: string, copies: int, probability: float}>
     */
    public function calculateOpeningHandProbabilities(
        RiftboundDeckComposition $composition,
        array $parameters,
    ): array {
        $deckSize = $parameters['mainDeckSize'];
        $hand = $parameters['openingHandSize'];

        $probabilities = [];
        foreach ($this->targetCards($composition, $parameters) as $originId => $entry) {
            $probabilities[$originId] = [
                'name' => $this->cardName($entry['card'], $originId),
                'copies' => $entry['quantity'],
                'probability' => $this->round(
                    $this->hypergeometric->atLeastOne($deckSize, $entry['quantity'], $hand),
                ),
            ];
        }

        return $probabilities;
    }

    /**
     * KPI 2 — same probability cumulated over the opening hand plus the draws of each
     * analysed turn.
     *
     * Three readings of the same distribution, because "will I see it" is not one question:
     *
     * - `byTurn` — P(at least one copy), the common case;
     * - `atLeastByTurn` — P(at least `k` copies) for `k` from 2 up to the copies actually
     *   run. A combo needing two of the same name, or a card wanted twice in a turn, is
     *   invisible to the `≥1` reading, and the deck cannot supply more copies than it
     *   holds, so the tail stops there rather than at `maxCopies`. Empty for a singleton:
     *   `P(≥2)` of a one-of is zero, and reporting a map of zeroes would be noise;
     * - `medianTurn` / `thresholdTurn` — the same curve read the other way round, in turns
     *   instead of probabilities. KPI 5 already inverts on *copies* ("how many do I need"),
     *   never on time, and "turn 3" is what a game plan can act on where "0.41" is not.
     *
     * The 0.5 of `medianTurn` is the definition of a median, not a tuning knob — the turn
     * the card is more likely held than not. The configurable cut is `thresholdTurn`, which
     * reuses `consistencyThreshold` rather than inventing a second parameter; both are
     * `null` when the analysed window never gets there, which is information, not a gap
     * (see §8.1 — with the 0.85 default, `thresholdTurn` is null on the whole corpus).
     *
     * @param array<string, mixed> $parameters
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
    public function calculateCumulativeDrawProbabilityByTurn(
        RiftboundDeckComposition $composition,
        array $parameters,
    ): array {
        $probabilities = [];
        foreach ($this->targetCards($composition, $parameters) as $originId => $entry) {
            $byTurn = $this->drawProbabilityByTurn($entry['quantity'], $parameters);

            $probabilities[$originId] = [
                'name' => $this->cardName($entry['card'], $originId),
                'copies' => $entry['quantity'],
                'byTurn' => $byTurn,
                'atLeastByTurn' => $this->extraCopiesByTurn($entry['quantity'], $parameters),
                'medianTurn' => $this->firstTurnReaching($byTurn, 0.5),
                'thresholdTurn' => $this->firstTurnReaching($byTurn, $parameters['consistencyThreshold']),
            ];
        }

        return $probabilities;
    }

    /**
     * KPI 3 — what a mulligan of 0, 1 or 2 cards buys (rule 117): the wanted card is
     * assumed absent from the cards set aside, so the redraw digs `m` cards deeper into
     * the remaining deck. The set-aside cards are recycled to the bottom (117.3), hence
     * out of reach for the redraw itself.
     *
     * @param array<string, mixed> $parameters
     *
     * @return array<string, array{
     *     name: string,
     *     copies: int,
     *     probability: float,
     *     after: array<int, float>,
     *     gain: array<int, float>
     * }>
     */
    public function calculateMulliganGain(RiftboundDeckComposition $composition, array $parameters): array
    {
        $deckSize = $parameters['mainDeckSize'];
        $hand = $parameters['openingHandSize'];

        $gains = [];
        foreach ($this->targetCards($composition, $parameters) as $originId => $entry) {
            $copies = $entry['quantity'];
            $base = $this->hypergeometric->atLeastOne($deckSize, $copies, $hand);

            $after = [];
            $gain = [];
            for ($swapped = 0; $swapped <= $parameters['mulliganSize']; ++$swapped) {
                $dug = $this->hypergeometric->atLeastOne($deckSize - $hand, $copies, $swapped);
                $after[$swapped] = $this->round($base + (1 - $base) * $dug);
                $gain[$swapped] = $this->round($after[$swapped] - $base);
            }

            $gains[$originId] = [
                'name' => $this->cardName($entry['card'], $originId),
                'copies' => $copies,
                'probability' => $this->round($base),
                'after' => $after,
                'gain' => $gain,
            ];
        }

        return $gains;
    }

    /**
     * KPI 4 — colour consistency of the rune deck. Runes are channelled off the top of a
     * separate 12-card pile (rules 103.3.a, 430.1), so this is a hypergeometric draw on
     * that pile, unrelated to the main deck.
     *
     * "Enough" is read off the deck itself: the highest power requirement any main deck
     * card of that domain prints (`CardRiftbound::$power`), never fewer than one.
     *
     * @param array<string, mixed> $parameters
     *
     * @return array<string, array{
     *     runes: int,
     *     maxDemand: int,
     *     byTurn: array<int, array{channelled: int, atLeast: array<int, float>}>
     * }>
     */
    public function calculateRuneConsistencyByTurn(
        RiftboundDeckComposition $composition,
        array $parameters,
    ): array {
        $runeDeckSize = $parameters['runeDeckSize'];

        $consistency = [];
        foreach ($parameters['runeSplit'] as $domain => $runes) {
            $maxDemand = $this->maxPowerDemand($composition, (string) $domain);

            $byTurn = [];
            foreach ($parameters['turns'] as $turn) {
                $channelled = $this->runesChannelled($turn, $parameters);
                $atLeast = [];
                for ($wanted = 1; $wanted <= $maxDemand; ++$wanted) {
                    $atLeast[$wanted] = $this->round(
                        $this->hypergeometric->atLeast($runeDeckSize, $runes, $channelled, $wanted),
                    );
                }

                $byTurn[$turn] = ['channelled' => $channelled, 'atLeast' => $atLeast];
            }

            $consistency[$domain] = ['runes' => $runes, 'maxDemand' => $maxDemand, 'byTurn' => $byTurn];
        }

        return $consistency;
    }

    /**
     * KPI 5 — the inverse calculation: how many copies it takes to cross the consistency
     * threshold on a given turn. The answer only depends on the deck size and the cards
     * seen, so it is computed once per turn and each card is then told how many copies it
     * is missing. `null` means the threshold is unreachable within the 3-copy limit of
     * rule 103.2.b.
     *
     * @param array<string, mixed> $parameters
     *
     * @return array{
     *     threshold: float,
     *     maxCopies: int,
     *     byTurn: array<int, array{cardsSeen: int, requiredCopies: int|null, probability: float|null}>,
     *     byCard: array<string, array{name: string, copies: int, missingCopies: array<int, int|null>}>
     * }
     */
    public function calculateRedundancyThresholds(
        RiftboundDeckComposition $composition,
        array $parameters,
    ): array {
        $byTurn = [];
        foreach ($parameters['turns'] as $turn) {
            $byTurn[$turn] = $this->requiredCopiesForTurn($turn, $parameters);
        }

        $byCard = [];
        foreach ($this->targetCards($composition, $parameters) as $originId => $entry) {
            $missing = [];
            foreach ($byTurn as $turn => $turnData) {
                $required = $turnData['requiredCopies'];
                $missing[$turn] = $required === null ? null : max(0, $required - $entry['quantity']);
            }

            $byCard[$originId] = [
                'name' => $this->cardName($entry['card'], $originId),
                'copies' => $entry['quantity'],
                'missingCopies' => $missing,
            ];
        }

        return [
            'threshold' => $parameters['consistencyThreshold'],
            'maxCopies' => $parameters['maxCopies'],
            'byTurn' => $byTurn,
            'byCard' => $byCard,
        ];
    }

    /**
     * KPI 6 — probability of holding at least one card of each group of a pair at the
     * same time, by inclusion-exclusion:
     * `P(A∩B) = 1 − P(¬A) − P(¬B) + P(¬A∩¬B)`.
     *
     * A group holding the Chosen Champion is `guaranteed`: that copy sits in the Champion
     * Zone from the start of the game and can be played straight from there (rules
     * 108.3.d, 419.1.a), so it is never drawn for. The pair then reduces to the
     * probability of drawing the other group.
     *
     * With no `combos` parameter the pair is derived from the deck: its champion units
     * against its gear, the association rule 103.2.a describes.
     *
     * @param array<string, mixed> $parameters
     *
     * @return list<array{
     *     name: string,
     *     groupA: array{cards: list<string>, copies: int, guaranteed: bool},
     *     groupB: array{cards: list<string>, copies: int, guaranteed: bool},
     *     byTurn: array<int, float>
     * }>
     */
    public function calculateComboProbabilities(RiftboundDeckComposition $composition, array $parameters): array
    {
        $deckSize = $parameters['mainDeckSize'];

        $combos = [];
        foreach ($this->resolveCombos($composition, $parameters) as $combo) {
            $groupA = $this->group($composition, $combo['groupA']);
            $groupB = $this->group($composition, array_diff($combo['groupB'], $combo['groupA']));
            if ($this->isEmptyGroup($groupA) || $this->isEmptyGroup($groupB)) {
                continue;
            }

            $byTurn = [];
            foreach ($parameters['turns'] as $turn) {
                $byTurn[$turn] = $this->round($this->comboProbability(
                    $deckSize,
                    $groupA,
                    $groupB,
                    $this->cardsSeen($turn, $parameters),
                ));
            }

            $combos[] = [
                'name' => $combo['name'],
                'groupA' => $groupA,
                'groupB' => $groupB,
                'byTurn' => $byTurn,
            ];
        }

        return $combos;
    }

    /**
     * KPI 7 — probability of holding strictly more copies of a card than it can use, the
     * surplus being dead cards. The threshold is per card, defaulting to
     * `floodThreshold`; `floodThresholds` can override it card by card.
     *
     * @param array<string, mixed> $parameters
     *
     * @return array<string, array{name: string, copies: int, threshold: int, byTurn: array<int, float>}>
     */
    public function calculateFloodRisk(RiftboundDeckComposition $composition, array $parameters): array
    {
        $deckSize = $parameters['mainDeckSize'];
        $overrides = $parameters['floodThresholds'];

        $risks = [];
        foreach ($this->targetCards($composition, $parameters) as $originId => $entry) {
            $threshold = (int) ($overrides[$originId] ?? $parameters['floodThreshold']);

            $byTurn = [];
            foreach ($parameters['turns'] as $turn) {
                $byTurn[$turn] = $this->round($this->hypergeometric->atLeast(
                    $deckSize,
                    $entry['quantity'],
                    $this->cardsSeen($turn, $parameters),
                    $threshold + 1,
                ));
            }

            $risks[$originId] = [
                'name' => $this->cardName($entry['card'], $originId),
                'copies' => $entry['quantity'],
                'threshold' => $threshold,
                'byTurn' => $byTurn,
            ];
        }

        return $risks;
    }

    /**
     * KPI 8 — probability of holding nothing the available resources can pay for on a
     * given turn. Resources are the runes channelled so far (2 per turn, rule 315.3.b,
     * plus the extra one the player on the draw gets on turn 1, rule 485.7) and a card is
     * playable when its converted cost fits in them.
     *
     * The hand is not the only source of plays: the Chosen Champion sits in the Champion
     * Zone and is playable straight from there (rules 108.3.d, 419.1.a). Both numbers are
     * reported rather than one — `probability` is the risk the hand alone is stuck,
     * `probabilityWithChampion` folds in that zone play, which is what actually decides
     * whether the turn is blank. They only differ from the turn the champion becomes
     * affordable, and the model deliberately keeps that copy available on every analysed
     * turn: whether the player has already spent it is a decision no static analysis can
     * know (it cannot return to the zone, rule 108.3.c).
     *
     * @param array<string, mixed> $parameters
     *
     * @return array<int, array{
     *     resources: int,
     *     cardsSeen: int,
     *     playableCopies: int,
     *     championPlayable: bool,
     *     probability: float,
     *     probabilityWithChampion: float
     * }>
     */
    public function calculateScrewRisk(RiftboundDeckComposition $composition, array $parameters): array
    {
        $risks = [];
        foreach ($parameters['turns'] as $turn) {
            $risks[$turn] = $this->screwRiskForTurn($composition, $parameters, $turn);
        }

        return $risks;
    }

    /**
     * KPI 10 — probability of both holding the card and being able to pay for it, turn by
     * turn. It is the join the other KPI leave open: KPI 2 answers "is it in my hand",
     * KPI 4 answers "do I have that colour", and until this one existed nothing multiplied
     * them — so a card asking for 2 Fury Power was counted playable by KPI 8 on a board of
     * six Order runes.
     *
     * Riftbound pays a card with runes on the board, and rule 164.2 makes each rune do
     * exactly one of two jobs: exhaust it to Add 1 Energy (164.2.a, no Domain) or recycle
     * it to Add 1 Power of its own Domain (164.2.b). So a card costing `E` Energy and `P`
     * Power needs `E + P` runes in total — `getConvertedCost()`, which KPI 8 already
     * checked — of which at least `P` must carry one of the card's Domains, which nothing
     * checked. Both halves must hold:
     *
     *     P(playable) = P(≥1 copy among the cards seen) × P(≥P runes of its Domain)
     *
     * The product is exact rather than an approximation: the main deck and the rune deck
     * are two separate piles (rule 103.3), so the two draws are independent by
     * construction — the very split `RiftboundDeckComposition` is built around.
     *
     * The number of runes channelled is not random (2 per turn, rule 315.3.b), so
     * affordability is a fact, not a probability: below the total cost the answer is a
     * flat 0, and `affordable` says which of the two walls the card is behind.
     *
     * Known limitation, measured on the corpus: a card printing several Domains carries a
     * single `power` count (the source data has no per-Domain breakdown), so its
     * requirement is read as "P runes among *any* of its Domains". That is exact for the
     * hybrid cost it usually is, and optimistic for the 15 dual-Domain cards asking for 2
     * or more Power, where the true cost may be one of each. See `docs/DECK_ANALYSE.md`
     * §8.5.
     *
     * @param array<string, mixed> $parameters
     *
     * `accessible` is the second half of the answer, and it only differs from `inHand` for a
     * card the trash does not bury. A Flow card is playable straight from there (rule 829.1),
     * so a copy that was **burned** (rule 440: the top N cards of the Main Deck go to the
     * trash) is just as reachable as one that was drawn — it left the deck through a
     * different door. `accessible` is therefore P(≥1 copy among the drawn *plus* burned
     * cards) for a Flow card, and plain `inHand` for every other card, which the trash
     * really does bury.
     *
     * `probability` deliberately stays on the printed cost and the hand. The Flow play has
     * its **own** cost (rule 829.1.a), which lives in the AST rather than on the card row,
     * so folding it in would mean comparing two different costs under one number.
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
    public function calculatePlayability(RiftboundDeckComposition $composition, array $parameters): array
    {
        $playability = [];
        foreach ($this->targetCards($composition, $parameters) as $originId => $entry) {
            $card = $entry['card'];
            $domains = $this->domainIds($card);
            $flow = $this->recursionProfiler->profile($card)->hasFlow();

            $playability[$originId] = [
                'name' => $this->cardName($card, (string) $originId),
                'copies' => $entry['quantity'],
                'energy' => $card->getEnergy() ?? 0,
                'power' => $card->getPower() ?? 0,
                'domains' => $domains,
                'runesInDomain' => $this->runesInDomains($domains, $parameters),
                'flow' => $flow,
                'byTurn' => $this->playabilityByTurn($entry, $parameters, $flow),
            ];
        }

        return $playability;
    }

    /**
     * One turn of KPI 8, computed over the joint rune outcomes rather than over a single
     * assumed board.
     *
     * Which cards are payable is not a fixed set: it depends on the Domains actually
     * channelled, and those are drawn without replacement from the same 12-card pile — so
     * the Domains compete for the same slots and cannot be treated one at a time. Every
     * reachable split of the channelled runes is enumerated, the playable copies are
     * counted under that split, and the results are weighted by the split's probability.
     * `playableCopies` is therefore an expectation, not a count.
     *
     * @param array<string, mixed> $parameters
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
        array $parameters,
        int $turn,
    ): array {
        $resources = $this->runesChannelled($turn, $parameters);
        $seen = $this->cardsSeen($turn, $parameters);
        $domains = array_keys($parameters['runeSplit']);

        $blank = 0.0;
        $blankWithChampion = 0.0;
        $championProbability = 0.0;
        $expectedPlayable = 0.0;

        $outcomes = $this->hypergeometric->multivariateOutcomes(
            array_values(array_map('intval', $parameters['runeSplit'])),
            $resources,
        );

        foreach ($outcomes as $outcome) {
            /** @var array<string, int> $board */
            $board = array_combine($domains, $outcome['counts']);
            $weight = $outcome['probability'];

            $playable = $this->playableCopies($composition, $resources, $board);
            $none = $this->hypergeometric->none($parameters['mainDeckSize'], $playable, $seen);
            $champion = $this->isPayable($composition->chosenChampion, $resources, $board);

            $expectedPlayable += $weight * $playable;
            $blank += $weight * $none;
            $championProbability += $champion ? $weight : 0.0;
            $blankWithChampion += $champion ? 0.0 : $weight * $none;
        }

        return [
            'resources' => $resources,
            'cardsSeen' => $seen,
            'playableCopies' => $this->round($expectedPlayable),
            'championProbability' => $this->round($championProbability),
            'probability' => $this->round($blank),
            'probabilityWithChampion' => $this->round($blankWithChampion),
        ];
    }

    /**
     * @param array{card: CardRiftbound, quantity: int} $entry
     * @param array<string, mixed>                      $parameters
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
    private function playabilityByTurn(array $entry, array $parameters, bool $flow): array
    {
        $card = $entry['card'];
        $power = $card->getPower() ?? 0;
        $runes = $this->runesInDomains($this->domainIds($card), $parameters);

        $byTurn = [];
        foreach ($parameters['turns'] as $turn) {
            $channelled = $this->runesChannelled($turn, $parameters);
            $affordable = $card->getConvertedCost() <= $channelled;
            $seen = $this->cardsSeen($turn, $parameters);
            $burned = $this->cardsBurned($turn, $parameters);

            $inHand = $this->hypergeometric->atLeastOne(
                $parameters['mainDeckSize'],
                $entry['quantity'],
                $seen,
            );
            $colour = $this->hypergeometric->atLeast(
                $parameters['runeDeckSize'],
                $runes,
                $channelled,
                $power,
            );
            $accessible = $flow
                ? $this->hypergeometric->atLeastOne(
                    $parameters['mainDeckSize'],
                    $entry['quantity'],
                    $seen + $burned,
                )
                : $inHand;

            $byTurn[$turn] = [
                'runesChannelled' => $channelled,
                'affordable' => $affordable,
                'inHand' => $this->round($inHand),
                'colour' => $this->round($colour),
                'probability' => $this->round($affordable ? $inHand * $colour : 0.0),
                'burned' => $burned,
                'accessible' => $this->round($accessible),
            ];
        }

        return $byTurn;
    }

    /**
     * Cards burned off the top of the Main Deck by the end of turn T (rule 440).
     *
     * A caller input, exactly like `extraDrawsByTurn` and for the same reason: most Burn
     * effects of the corpus are conditional or optional ("when I move, you may…", "when you
     * hold here"), so how many fire by turn 3 is a strategic assumption, not something the
     * deck list determines. Deriving a number here would be the invented heuristic
     * `PROJECT_GUIDELINES.md` forbids.
     *
     * @param array<string, mixed> $parameters
     */
    private function cardsBurned(int $turn, array $parameters): int
    {
        return max(0, (int) ($parameters['burnByTurn'][$turn] ?? 0));
    }

    /**
     * Copies of the main deck payable on a board holding exactly `$board` runes per
     * Domain.
     *
     * @param array<string, int> $board
     */
    private function playableCopies(
        RiftboundDeckComposition $composition,
        int $resources,
        array $board,
    ): int {
        $playable = 0;
        foreach ($composition->mainCards as $entry) {
            if ($this->isPayable($entry['card'], $resources, $board)) {
                $playable += $entry['quantity'];
            }
        }

        return $playable;
    }

    /**
     * Enough runes in total for the converted cost (rule 164.2.a pays the Energy half),
     * and enough of them in one of the card's Domains for the Power half (164.2.b). A card
     * with no Power requirement only has to clear the first test.
     *
     * @param array<string, int> $board
     */
    private function isPayable(?CardRiftbound $card, int $resources, array $board): bool
    {
        if ($card === null || $card->getConvertedCost() > $resources) {
            return false;
        }

        $power = $card->getPower() ?? 0;
        if ($power <= 0) {
            return true;
        }

        $available = 0;
        foreach ($this->domainIds($card) as $domain) {
            $available += $board[$domain] ?? 0;
        }

        return $available >= $power;
    }

    /**
     * @param array<string, mixed> $parameters
     *
     * @return array<int, float> P(≥1 copy) by turn
     */
    private function drawProbabilityByTurn(int $copies, array $parameters): array
    {
        $byTurn = [];
        foreach ($parameters['turns'] as $turn) {
            $byTurn[$turn] = $this->round($this->hypergeometric->atLeastOne(
                $parameters['mainDeckSize'],
                $copies,
                $this->cardsSeen($turn, $parameters),
            ));
        }

        return $byTurn;
    }

    /**
     * P(≥k copies) for k from 2 to the copies the deck runs — the `≥1` case already has its
     * own key, and a deck cannot hand out more copies than it holds.
     *
     * @param array<string, mixed> $parameters
     *
     * @return array<int, array<int, float>> keyed by turn, then by k
     */
    private function extraCopiesByTurn(int $copies, array $parameters): array
    {
        if ($copies < 2) {
            return [];
        }

        $byTurn = [];
        foreach ($parameters['turns'] as $turn) {
            $seen = $this->cardsSeen($turn, $parameters);

            $atLeast = [];
            for ($wanted = 2; $wanted <= $copies; ++$wanted) {
                $atLeast[$wanted] = $this->round($this->hypergeometric->atLeast(
                    $parameters['mainDeckSize'],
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
     * window never does. `resolveParameters()` sorts the turns, so the first hit is the
     * earliest one.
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
     * Runes of the rune deck carrying any of those Domains. A card whose Domain the deck
     * does not run gets 0, and every colour probability on it collapses to 0 — which is
     * the honest answer, not a gap.
     *
     * @param list<string>         $domains
     * @param array<string, mixed> $parameters
     */
    private function runesInDomains(array $domains, array $parameters): int
    {
        $runes = 0;
        foreach ($domains as $domain) {
            $runes += (int) ($parameters['runeSplit'][$domain] ?? 0);
        }

        return $runes;
    }

    /**
     * @return list<string>
     */
    private function domainIds(CardRiftbound $card): array
    {
        $domains = [];
        foreach ($card->getDomains() as $domain) {
            $originId = $domain->getOriginId();
            if ($originId !== null) {
                $domains[] = $originId;
            }
        }

        return $domains;
    }

    /**
     * KPI 9 — probability of holding at least one card of each functional role on each
     * turn.
     *
     * The roles are the printed classifications of the corpus (`unit`, `spell`, `gear`,
     * `champion`, `signature`...), not an invented starter/extender vocabulary: those are
     * the only role-like labels the project actually stores. A `roles` parameter mapping
     * a role id to a list of card origin ids overrides them wholesale.
     *
     * @param array<string, mixed> $parameters
     *
     * @return array<string, array{copies: int, byTurn: array<int, float>}>
     */
    public function calculateRoleDensity(RiftboundDeckComposition $composition, array $parameters): array
    {
        $deckSize = $parameters['mainDeckSize'];

        $density = [];
        foreach ($this->resolveRoles($composition, $parameters) as $role => $copies) {
            $byTurn = [];
            foreach ($parameters['turns'] as $turn) {
                $byTurn[$turn] = $this->round($this->hypergeometric->atLeastOne(
                    $deckSize,
                    $copies,
                    $this->cardsSeen($turn, $parameters),
                ));
            }

            $density[$role] = ['copies' => $copies, 'byTurn' => $byTurn];
        }

        return $density;
    }

    /**
     * Caller overrides win over the rules defaults, which in turn win over nothing; the
     * deck sizes and the rune split come from the deck itself unless overridden, so an
     * analysis can be replayed on a hypothetical 45-card build without touching the deck.
     *
     * @param array<string, mixed> $parameters
     *
     * @return array<string, mixed>
     */
    private function resolveParameters(RiftboundDeckComposition $composition, array $parameters): array
    {
        $resolved = array_replace(self::DEFAULT_PARAMETERS, [
            'mainDeckSize' => $composition->mainDeckSize,
            'runeDeckSize' => $composition->runeDeckSize,
            'runeSplit' => $composition->runeSplit,
        ], $parameters);

        $resolved['turns'] = array_values(array_map('intval', $resolved['turns']));
        sort($resolved['turns']);

        return $resolved;
    }

    /**
     * Every distinct main deck card, or only the requested ones when `targetCards` lists
     * origin ids. Cards outside the main deck are never targeted: they start the game out
     * of the drawable pile (rules 103.1, 103.2.a), so a draw probability on them would be
     * meaningless.
     *
     * @param array<string, mixed> $parameters
     *
     * @return array<string, array{card: CardRiftbound, quantity: int}>
     */
    private function targetCards(RiftboundDeckComposition $composition, array $parameters): array
    {
        $wanted = $parameters['targetCards'];
        if ($wanted === []) {
            return $composition->mainCards;
        }

        return array_intersect_key($composition->mainCards, array_flip($wanted));
    }

    /**
     * Cards seen by the end of turn `$turn`: the opening hand plus one draw per turn. In
     * Duel both players draw on their first turn — only the extra rune of rule 485.7
     * separates them — so this does not depend on who plays first.
     *
     * `extraDrawsByTurn` adds the cards a deck draws off its own cards, as a cumulative
     * count per turn (`[3 => 2, 6 => 5]` means two extra cards seen by turn 3, five by
     * turn 6). It is a caller input rather than something derived from the deck: the
     * corpus draw effects are overwhelmingly conditional ("when I win a combat, draw 1"),
     * so how many of them actually resolve is a strategic assumption, and guessing one
     * here would be exactly the invented heuristic `docs/PROJECT_GUIDELINES.md` forbids.
     *
     * Every KPI but the opening hand goes through this method, so a single override moves
     * them all consistently — and nothing before turn 1 can be drawn into, which is why
     * `calculateOpeningHandProbabilities` does not call it.
     *
     * @param array<string, mixed> $parameters
     */
    private function cardsSeen(int $turn, array $parameters): int
    {
        $seen = $parameters['openingHandSize'] + $turn * $parameters['drawsPerTurn'];

        return $seen + (int) ($parameters['extraDrawsByTurn'][$turn] ?? 0);
    }

    /**
     * Runes channelled by the end of turn `$turn`, capped by the size of the rune deck:
     * 2 per turn, plus one on turn 1 for the player on the draw (rule 485.7).
     *
     * @param array<string, mixed> $parameters
     */
    private function runesChannelled(int $turn, array $parameters): int
    {
        $channelled = $turn * $parameters['runesPerTurn'];
        if (!$parameters['onThePlay']) {
            $channelled += $parameters['extraRuneOnTheDraw'];
        }

        return min($channelled, $parameters['runeDeckSize']);
    }

    /**
     * Smallest copy count reaching the consistency threshold on that turn, or null when
     * the 3-copy limit cannot reach it.
     *
     * @param array<string, mixed> $parameters
     *
     * @return array{cardsSeen: int, requiredCopies: int|null, probability: float|null}
     */
    private function requiredCopiesForTurn(int $turn, array $parameters): array
    {
        $seen = $this->cardsSeen($turn, $parameters);

        for ($copies = 1; $copies <= $parameters['maxCopies']; ++$copies) {
            $probability = $this->hypergeometric->atLeastOne($parameters['mainDeckSize'], $copies, $seen);
            if ($probability >= $parameters['consistencyThreshold']) {
                return [
                    'cardsSeen' => $seen,
                    'requiredCopies' => $copies,
                    'probability' => $this->round($probability),
                ];
            }
        }

        return ['cardsSeen' => $seen, 'requiredCopies' => null, 'probability' => null];
    }

    /**
     * Highest power requirement the main deck places on one domain — the number of runes
     * of that colour the deck ever needs at once. Never below 1: a colour present in the
     * rune deck is there to be used.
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

    /**
     * The declared combos, or the champion/gear pair of rule 103.2.a when none is given.
     *
     * @param array<string, mixed> $parameters
     *
     * @return list<array{name: string, groupA: list<string>, groupB: list<string>}>
     */
    private function resolveCombos(RiftboundDeckComposition $composition, array $parameters): array
    {
        if ($parameters['combos'] !== []) {
            return $parameters['combos'];
        }

        $champions = $this->cardsClassifiedAs($composition, Classification::CATEGORY_SUPER_TYPE, 'champion');

        // The Champion Zone copy belongs to the group even when the main deck holds no
        // second copy of it (rule 103.2.a.1).
        $championOriginId = $composition->chosenChampion?->getOriginId();
        if ($championOriginId !== null && !in_array($championOriginId, $champions, true)) {
            $champions[] = $championOriginId;
        }

        $gear = $this->cardsClassifiedAs($composition, Classification::CATEGORY_CARD_TYPE, 'gear');
        if ($champions === [] || $gear === []) {
            return [];
        }

        return [['name' => 'champion_gear', 'groupA' => $champions, 'groupB' => $gear]];
    }

    /**
     * @return list<string> origin ids of the main deck cards carrying that classification
     */
    private function cardsClassifiedAs(
        RiftboundDeckComposition $composition,
        string $category,
        string $originId,
    ): array {
        $matching = [];
        foreach ($composition->mainCards as $cardOriginId => $entry) {
            foreach ($entry['card']->getClassifications() as $classification) {
                if ($classification->getCategory() === $category
                    && $classification->getOriginId() === $originId) {
                    $matching[] = (string) $cardOriginId;
                    break;
                }
            }
        }

        return $matching;
    }

    /**
     * A group is `guaranteed` when it holds the Chosen Champion: that copy starts in the
     * Champion Zone and is playable from there all game (rules 108.3.d, 419.1.a), so it
     * never has to be drawn. Its main deck copies are still counted — a second copy is a
     * normal draw — but the group is available whatever the hand holds.
     *
     * @param list<string> $originIds
     *
     * @return array{cards: list<string>, copies: int, guaranteed: bool}
     */
    private function group(RiftboundDeckComposition $composition, array $originIds): array
    {
        $championOriginId = $composition->chosenChampion?->getOriginId();

        $cards = [];
        $copies = 0;
        $guaranteed = false;
        foreach ($originIds as $originId) {
            if ($originId === $championOriginId) {
                $guaranteed = true;
            }

            if (!isset($composition->mainCards[$originId])) {
                continue;
            }

            $cards[] = $originId;
            $copies += $composition->mainCards[$originId]['quantity'];
        }

        return ['cards' => $cards, 'copies' => $copies, 'guaranteed' => $guaranteed];
    }

    /**
     * @param array{cards: list<string>, copies: int, guaranteed: bool} $group
     */
    private function isEmptyGroup(array $group): bool
    {
        return $group['copies'] === 0 && !$group['guaranteed'];
    }

    /**
     * @param array{cards: list<string>, copies: int, guaranteed: bool} $groupA
     * @param array{cards: list<string>, copies: int, guaranteed: bool} $groupB
     */
    private function comboProbability(int $deckSize, array $groupA, array $groupB, int $seen): float
    {
        if ($groupA['guaranteed'] && $groupB['guaranteed']) {
            return 1.0;
        }

        if ($groupA['guaranteed']) {
            return $this->hypergeometric->atLeastOne($deckSize, $groupB['copies'], $seen);
        }

        if ($groupB['guaranteed']) {
            return $this->hypergeometric->atLeastOne($deckSize, $groupA['copies'], $seen);
        }

        return 1
            - $this->hypergeometric->none($deckSize, $groupA['copies'], $seen)
            - $this->hypergeometric->none($deckSize, $groupB['copies'], $seen)
            + $this->hypergeometric->none($deckSize, $groupA['copies'] + $groupB['copies'], $seen);
    }

    /**
     * Role id => copies in the main deck, from the `roles` parameter when given, from the
     * printed classifications otherwise.
     *
     * @param array<string, mixed> $parameters
     *
     * @return array<string, int>
     */
    private function resolveRoles(RiftboundDeckComposition $composition, array $parameters): array
    {
        $roles = [];

        if ($parameters['roles'] !== []) {
            foreach ($parameters['roles'] as $role => $originIds) {
                $roles[(string) $role] = $this->group($composition, $originIds)['copies'];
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

    /**
     * Every card able to return something from the trash, with how many activations the
     * deck can offer. The Champion Zone copy is listed separately from the main deck
     * copies of the same card — it is one extra, guaranteed activation.
     *
     * @param array<string, RiftboundCardProfile> $profiles
     *
     * @return list<array{originId: string, name: string, copies: int, guaranteed: bool, profile: RiftboundCardProfile}>
     */
    private function recursionEnablers(RiftboundDeckComposition $composition, array $profiles): array
    {
        $enablers = [];
        foreach ($composition->mainCards as $originId => $entry) {
            if ($this->enablesTrashAccess($profiles[$originId])) {
                $enablers[] = [
                    'originId' => (string) $originId,
                    'name' => $this->cardName($entry['card'], (string) $originId),
                    'copies' => $entry['quantity'],
                    'guaranteed' => false,
                    'profile' => $profiles[$originId],
                ];
            }
        }

        $champion = $composition->chosenChampion;
        $championOriginId = $champion?->getOriginId();
        if ($champion !== null && $championOriginId !== null) {
            $profile = $this->recursionProfiler->profile($champion);
            if ($this->enablesTrashAccess($profile)) {
                $enablers[] = [
                    'originId' => $championOriginId,
                    'name' => $this->cardName($champion, $championOriginId),
                    'copies' => 1,
                    'guaranteed' => true,
                    'profile' => $profile,
                ];
            }
        }

        return $enablers;
    }

    /**
     * @param array{card: CardRiftbound, quantity: int}                                                          $entry
     * @param list<array{originId: string, name: string, copies: int, guaranteed: bool, profile: RiftboundCardProfile}> $enablers
     *
     * @return array{
     *     name: string,
     *     copies: int,
     *     selfReplayable: bool,
     *     astAvailable: bool,
     *     recursionUses: int,
     *     maxUses: int,
     *     enablers: list<array{card: string, name: string, copies: int, returns: int, guaranteed: bool}>
     * }
     */
    private function usageBound(
        array $entry,
        RiftboundCardProfile $target,
        array $enablers,
        string $originId,
        bool $blanketAccess,
    ): array {
        $copies = $entry['quantity'];
        $recursionUses = 0;
        $trashPlayUses = 0;
        $matched = [];

        foreach ($enablers as $enabler) {
            $returns = $this->matchedReturns($enabler, $target, RiftboundTrashRecursion::KIND_RETURN);
            $plays = $this->matchedReturns($enabler, $target, RiftboundTrashRecursion::KIND_PLAY);

            if ($returns + $plays === 0) {
                continue;
            }

            $recursionUses += $enabler['copies'] * $returns;
            $trashPlayUses += $enabler['copies'] * $plays;
            $matched[] = [
                'card' => $enabler['originId'],
                'name' => $enabler['name'],
                'copies' => $enabler['copies'],
                'returns' => $returns + $plays,
                'kind' => $returns > 0
                    ? RiftboundTrashRecursion::KIND_RETURN
                    : RiftboundTrashRecursion::KIND_PLAY,
                'guaranteed' => $enabler['guaranteed'],
            ];
        }

        $selfLoop = $target->replaysItselfFromTrash();
        $flowUses = $target->hasFlow() ? $copies : 0;
        $unbounded = $selfLoop || $blanketAccess;

        return [
            'name' => $this->cardName($entry['card'], $originId),
            'copies' => $copies,
            'selfReplayable' => $target->hasFlow(),
            'selfLooping' => $selfLoop,
            'astAvailable' => $target->astAvailable,
            'recursionUses' => $recursionUses,
            'trashPlayUses' => $trashPlayUses,
            'maxUses' => $unbounded ? null : $copies + $recursionUses + $trashPlayUses + $flowUses,
            'enablers' => $matched,
        ];
    }

    /**
     * A card is an enabler when it can hand *another* card a second execution. A card that
     * only brings itself back is not one: it is its own unbounded loop, handled on the
     * target side.
     */
    private function enablesTrashAccess(RiftboundCardProfile $profile): bool
    {
        foreach ([...$profile->trashRecursions, ...$profile->trashPlays] as $effect) {
            if (!$effect->self && !$effect->blanket) {
                return true;
            }
        }

        return false;
    }

    /**
     * Uses one enabler grants this target through effects of that kind. A `self` effect is
     * excluded upstream (it never reaches the enabler list), so anything matching here is a
     * genuine second card doing the work.
     *
     * @param array{originId: string, profile: RiftboundCardProfile, ...} $enabler
     */
    private function matchedReturns(array $enabler, RiftboundCardProfile $target, string $kind): int
    {
        $effects = $kind === RiftboundTrashRecursion::KIND_RETURN
            ? $enabler['profile']->trashRecursions
            : $enabler['profile']->trashPlays;

        $returns = 0;
        foreach ($effects as $effect) {
            if ($effect->blanket || $effect->self) {
                continue;
            }

            if ($this->recursionProfiler->matches($effect, $target, $enabler['originId'])) {
                $returns += $effect->returnsPerPlay;
            }
        }

        return $returns;
    }

    private function cardName(CardRiftbound $card, string $originId): string
    {
        return $card->getName() ?? $originId;
    }

    /** Six decimals keeps the JSON stable across runs without losing anything readable. */
    private function round(float $probability): float
    {
        return round($probability, 6);
    }
}
