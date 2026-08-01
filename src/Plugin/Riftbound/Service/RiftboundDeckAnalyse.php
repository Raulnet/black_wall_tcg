<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service;

use App\Core\Contract\DeckAnalyseInterface;
use App\Core\Deck\Analysis\DeckAnalyseResult;
use App\Core\Deck\Entity\Deck;
use App\Core\Game\Entity\Classification;
use App\Core\Game\Entity\Game;
use App\Core\Math\Hypergeometric;
use App\Plugin\Riftbound\Entity\CardRiftbound;

/**
 * The Riftbound implementation of the deck analysis: nine hypergeometric KPI computed on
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
 * Two model assumptions are made where the rules do not decide for us, and both are
 * visible in the stored parameters:
 * - resources available on turn T are the runes channelled by then, so a card is deemed
 *   playable when `getConvertedCost()` fits in that number (`calculateScrewRisk`);
 * - a mulligan is assumed to set aside cards that are *not* the wanted one, which is what
 *   makes it a dig at all (`calculateMulliganGain`).
 *
 * The class deliberately exceeds the 10-method guideline of `.agent/conventions.md`: the
 * nine `calculate*` methods are public so each KPI can be evolved and unit-tested on its
 * own, which is the whole point of the split. They all take the parsed composition rather
 * than the `Deck` so the deck is walked once instead of nine times, and any of them can
 * later move to its own class without changing its body.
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

        $bounds = [];
        foreach ($this->targetCards($composition, $parameters) as $originId => $entry) {
            $bounds[$originId] = $this->usageBound(
                $entry,
                $profiles[$originId],
                $enablers,
                (string) $originId,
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
     * @param array<string, mixed> $parameters
     *
     * @return array<string, array{name: string, copies: int, byTurn: array<int, float>}>
     */
    public function calculateCumulativeDrawProbabilityByTurn(
        RiftboundDeckComposition $composition,
        array $parameters,
    ): array {
        $deckSize = $parameters['mainDeckSize'];

        $probabilities = [];
        foreach ($this->targetCards($composition, $parameters) as $originId => $entry) {
            $byTurn = [];
            foreach ($parameters['turns'] as $turn) {
                $byTurn[$turn] = $this->round($this->hypergeometric->atLeastOne(
                    $deckSize,
                    $entry['quantity'],
                    $this->cardsSeen($turn, $parameters),
                ));
            }

            $probabilities[$originId] = [
                'name' => $this->cardName($entry['card'], $originId),
                'copies' => $entry['quantity'],
                'byTurn' => $byTurn,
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
        $deckSize = $parameters['mainDeckSize'];
        $championCost = $composition->chosenChampion?->getConvertedCost();

        $risks = [];
        foreach ($parameters['turns'] as $turn) {
            $resources = $this->runesChannelled($turn, $parameters);
            $seen = $this->cardsSeen($turn, $parameters);

            $playable = 0;
            foreach ($composition->mainCards as $entry) {
                if ($entry['card']->getConvertedCost() <= $resources) {
                    $playable += $entry['quantity'];
                }
            }

            $championPlayable = $championCost !== null && $championCost <= $resources;
            $probability = $this->round($this->hypergeometric->none($deckSize, $playable, $seen));

            $risks[$turn] = [
                'resources' => $resources,
                'cardsSeen' => $seen,
                'playableCopies' => $playable,
                'championPlayable' => $championPlayable,
                'probability' => $probability,
                'probabilityWithChampion' => $championPlayable ? 0.0 : $probability,
            ];
        }

        return $risks;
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
            if ($profiles[$originId]->trashRecursions !== []) {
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
            if ($profile->trashRecursions !== []) {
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
    ): array {
        $copies = $entry['quantity'];
        $recursionUses = 0;
        $matched = [];

        foreach ($enablers as $enabler) {
            $returns = 0;
            foreach ($enabler['profile']->trashRecursions as $recursion) {
                if ($this->recursionProfiler->matches($recursion, $target, $enabler['originId'])) {
                    $returns += $recursion->returnsPerPlay;
                }
            }

            if ($returns === 0) {
                continue;
            }

            $recursionUses += $enabler['copies'] * $returns;
            $matched[] = [
                'card' => $enabler['originId'],
                'name' => $enabler['name'],
                'copies' => $enabler['copies'],
                'returns' => $returns,
                'guaranteed' => $enabler['guaranteed'],
            ];
        }

        $flowUses = $target->hasFlow() ? $copies : 0;

        return [
            'name' => $this->cardName($entry['card'], $originId),
            'copies' => $copies,
            'selfReplayable' => $target->hasFlow(),
            'astAvailable' => $target->astAvailable,
            'recursionUses' => $recursionUses,
            'maxUses' => $copies + $recursionUses + $flowUses,
            'enablers' => $matched,
        ];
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
