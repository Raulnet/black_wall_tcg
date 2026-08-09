<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\Simulation;

use App\Core\Deck\Entity\Deck;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\Decision\Mulligan\MulliganCriterion;
use App\Plugin\Riftbound\Game\Decision\Mulligan\MulliganPolicy;
use App\Plugin\Riftbound\Game\Decision\Mulligan\MulliganView;
use App\Plugin\Riftbound\Kpi\RiftboundAnalysisWindow;
use App\Plugin\Riftbound\Kpi\RiftboundResourceKpi;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundDeckAnalyse;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundDeckComposition;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundDeckCompositionBuilder;
use App\Plugin\Riftbound\Service\GameSetup\MulliganViewFactory;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundGameSetup;

/**
 * Runs N matches through the Setup Process and reports what each seat's Mulligan policy did.
 *
 * **It measures the one thing the closed form cannot produce: an endogenous m.** KPI 3 and KPI 11
 * give `after[0]`, `after[1]` and `after[2]` — three answers to a mulligan *imposed* from outside,
 * and they are exact given that. A player decides m by looking at their hand, so the quantity that
 * matters is a single number plus the distribution of m itself, and no hypergeometric produces
 * either.
 *
 * **Every match is a real setup**, not a sampling loop written beside the engine. That is the
 * standing constraint of this step: the mulligan being measured is the mulligan the engine plays,
 * so the gap reported is a gap between a model and the game rather than between two pieces of
 * code that drifted.
 *
 * The criterion is KPI 11's — "the hand holds at least one card playable on turn 1" — realised
 * rather than averaged. It reads the runes **on top of the shuffled Rune Deck** instead of
 * enumerating the splits turn 1 could produce. Peeling them is a projection and not a Channel: no
 * rune moves, no phase begins, nothing is decided. See the step's second prohibition for the line
 * that draws.
 */
final class MulliganMeasurementRunner
{
    /** Rule 315.3.b, and 485.7 for the seat going second — the same two numbers `MulliganView` uses. */
    private const SEATS = [0, 1];

    public function __construct(
        private readonly RiftboundGameSetup $setup,
        private readonly RiftboundDeckCompositionBuilder $compositions,
        private readonly MulliganViewFactory $views,
        private readonly RiftboundResourceKpi $resourceKpi,
        /**
         * The plan a kept hand is scored against. Injected rather than built here since step 10:
         * the deliverable is the cross of policy and criterion, and a criterion this class chose
         * for itself could only ever produce the diagonal.
         */
        private readonly MulliganCriterion $criterion,
    ) {
    }

    /**
     * @param array<int, MulliganPolicy> $policies seat index => how that seat decides rule 117
     * @param array<int, MulliganCriterion> $criteria seat index => the plan that seat's hand is
     *                                     scored against, defaulting to the injected one. **Par
     *                                     siège, et pas un pour la partie** : un critère de
     *                                     chaîne nomme une chaîne d'un deck donné, donc l'imposer
     *                                     aux deux sièges mesurerait un deck contre le plan de
     *                                     l'autre. C'est aussi la forme dont la table croisée a
     *                                     besoin — une politique d'un côté, un critère de l'autre
     *
     * @return list<MulliganMeasurement> one per seat **and per side of the turn order**, so four
     *                                   in a Duel — see `MulliganMeasurement` for why the sides
     *                                   are not averaged together
     */
    public function run(
        Deck $deckOne,
        Deck $deckTwo,
        array $policies,
        int $runs,
        int $baseSeed,
        array $criteria = [],
    ): array {
        $decks = [$deckOne, $deckTwo];
        $compositions = [
            0 => $this->compositions->build($deckOne),
            1 => $this->compositions->build($deckTwo),
        ];

        // [seat][onThePlay ? 1 : 0]
        $held = [0 => [0, 0], 1 => [0, 0]];
        $counted = [0 => [0, 0], 1 => [0, 0]];
        $distribution = [0 => [[], []], 1 => [[], []]];

        for ($i = 0; $i < $runs; $i++) {
            $result = $this->setup->setUp(
                sprintf('measure-%d', $i),
                $baseSeed + $i,
                $deckOne,
                $deckTwo,
                mulliganPolicies: $policies,
            );

            foreach (self::SEATS as $seat) {
                $side = $seat === $result->firstPlayerIndex ? 1 : 0;
                $m = $result->mulliganOutcomes[$seat]->count();

                ++$counted[$seat][$side];
                $distribution[$seat][$side][$m] = ($distribution[$seat][$side][$m] ?? 0) + 1;

                $criterion = $criteria[$seat] ?? $this->criterion;
                if ($this->handSatisfiesCriterion($criterion, $result->game, $seat, $compositions[$seat], $result->firstPlayerIndex)) {
                    ++$held[$seat][$side];
                }
            }
        }

        $measurements = [];
        foreach (self::SEATS as $seat) {
            foreach ([1 => true, 0 => false] as $side => $onThePlay) {
                $closed = $this->closedForm($compositions[$seat], $onThePlay);
                $seen = $counted[$seat][$side];
                ksort($distribution[$seat][$side]);

                $measurements[] = new MulliganMeasurement(
                    seatIndex: $seat,
                    deckName: $decks[$seat]->getName() ?? sprintf('deck %d', $seat),
                    policyName: $policies[$seat]->name(),
                    criterionName: ($criteria[$seat] ?? $this->criterion)->name(),
                    onThePlay: $onThePlay,
                    runs: $seen,
                    baseSeed: $baseSeed,
                    setAsideDistribution: $distribution[$seat][$side],
                    keepableSimulated: $seen > 0 ? $held[$seat][$side] / $seen : 0.0,
                    keepableClosedForm: (float) $closed['keepable'],
                    afterMulliganClosedForm: $closed['afterMulligan'],
                );
            }
        }

        return $measurements;
    }

    /**
     * The criterion, asked on a **realised** Rune board: the top runes of the shuffled Rune Deck,
     * read without being moved.
     *
     * The supply is what this method contributes and the only thing it decides. The question
     * itself belongs to the injected criterion, and the policy asks the same one under its own
     * forecast supply — which is what makes the two numbers comparable. Had the measurement
     * scored a predicate of its own, the gap would have been between two definitions instead of
     * between a forecast and an outcome.
     */
    private function handSatisfiesCriterion(
        MulliganCriterion $criterion,
        Boardgame $game,
        int $seat,
        RiftboundDeckComposition $composition,
        int $firstPlayerIndex,
    ): bool {
        $view = $this->views->build($game, $seat, $composition, $firstPlayerIndex);

        return $criterion->isSatisfied(
            $view->hand,
            $view->runesAtTurnOne,
            $this->topRunes($game, $seat, $composition, $view->runesAtTurnOne),
        );
    }

    /**
     * The Domains the next `$count` runes would supply — **read, never channelled**. Rule 430.1
     * takes them from the top, so the top is what turn 1 would see.
     *
     * @return array<string, int>
     */
    private function topRunes(
        Boardgame $game,
        int $seat,
        RiftboundDeckComposition $composition,
        int $count,
    ): array {
        $cards = $game->player($seat)->runeDeck->cards();
        $top = array_slice($cards, -$count);

        $supply = [];
        foreach ($top as $rune) {
            foreach ($this->domainsOf($rune->cardId, $composition) as $domainId) {
                $supply[$domainId] = ($supply[$domainId] ?? 0) + 1;
            }
        }

        return $supply;
    }

    /**
     * @return list<string>
     */
    private function domainsOf(string $cardId, RiftboundDeckComposition $composition): array
    {
        $card = $composition->runeCards[$cardId]['card'] ?? null;
        if ($card === null) {
            return [];
        }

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
     * KPI 11 computed on the same composition and **on the same side of the turn order**, carried
     * beside the measurement for the gap and never as something the sampling validates.
     *
     * `onThePlay` is the whole reason this takes an argument: KPI 11 defaults it to `true`, which
     * is legitimate for one deck analysed alone and impossible for two decks in one match. Passing
     * the side the runs actually had is what makes the two numbers answer the same question.
     *
     * @return array{keepable: float, afterMulligan: array<int, float>}
     */
    private function closedForm(RiftboundDeckComposition $composition, bool $onThePlay): array
    {
        $parameters = array_replace(RiftboundDeckAnalyse::DEFAULT_PARAMETERS, [
            'mainDeckSize' => $composition->mainDeckSize,
            'runeDeckSize' => $composition->runeDeckSize,
            'runeSplit' => $composition->runeSplit,
            'onThePlay' => $onThePlay,
        ]);

        $keep = $this->resourceKpi->openingHandKeep(
            $composition,
            RiftboundAnalysisWindow::fromParameters($parameters),
        );

        return ['keepable' => (float) $keep['keepable'], 'afterMulligan' => $keep['afterMulligan']];
    }
}
