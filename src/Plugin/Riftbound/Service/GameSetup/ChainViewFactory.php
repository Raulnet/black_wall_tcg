<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Core\Evaluation\Term;
use App\Core\Session\Entity\GameSession;
use App\Core\Session\Entity\GameSnapshot;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\Decision\Belief\BeliefService;
use App\Plugin\Riftbound\Game\Decision\Belief\PublicHistory;
use App\Plugin\Riftbound\Game\Decision\Chain\ChainView;
use App\Plugin\Riftbound\Game\Decision\Chain\DecisionSpace;
use App\Plugin\Riftbound\Game\Decision\Chain\DecisionSpaceBuilder;
use App\Plugin\Riftbound\Game\Decision\Chain\DecisionVersions;
use App\Plugin\Riftbound\Game\Decision\Chain\GroupingResult;
use App\Plugin\Riftbound\Game\Decision\Chain\OptionCandidate;
use App\Plugin\Riftbound\Game\Decision\Chain\OptionGrouper;
use App\Plugin\Riftbound\Game\Decision\Context\PlayGameContext;
use App\Plugin\Riftbound\Game\Decision\Evaluation\EvaluationInputs;
use App\Plugin\Riftbound\Game\Decision\Evaluation\ImportanceClasses;
use App\Plugin\Riftbound\Game\Decision\Evaluation\OptionPertinence;
use App\Plugin\Riftbound\Game\Decision\Evaluation\PertinenceScale;
use App\Plugin\Riftbound\Game\Decision\Evaluation\ServedPlaysState;
use App\Plugin\Riftbound\Game\Decision\Evaluation\StateEvaluator;
use App\Plugin\Riftbound\Game\Decision\Evaluation\Theta;
use App\Plugin\Riftbound\Game\Decision\Information\InformationBoxes;
use App\Plugin\Riftbound\Game\Decision\Information\InformationLevel;
use App\Plugin\Riftbound\Game\Decision\MainPhase\MainPhaseView;
use App\Plugin\Riftbound\Game\Decision\Playbook\DeckValues;
use App\Plugin\Riftbound\Game\Decision\Playbook\PlayReference;
use App\Plugin\Riftbound\Game\Decision\Scoring\SeatWeights;
use App\Plugin\Riftbound\Service\DeckImport\RiftboundDeckListParser;
use App\Plugin\Riftbound\Service\Playbook\PlayStore;

/**
 * **L'arbitre construit la vue de la chaîne** (task E3/3.6) — ADR 0065 / 0103 : l'arbitre (`Service/GameSetup/`) joue
 * des copies et construit des vues, la décision lit la vue ; ⚖️ n°7 (ADR 0169) : `ChainViewFactory` côté arbitre.
 * Cadrage E : « *par option : son groupe, les termes de son état d'arrivée (joué sur une copie), son vecteur de coût ;
 * pour l'état : ses termes, `θ`, les valeurs du deck, les poids, la graine ; les portes : leurs résultats* ».
 *
 * <a id="ordre"></a>
 * ## L'ordre de la construction
 *
 * 1. **Le contexte** par `PlayGameContextFactory` (3.2) — `historyFor()` puis `contextOn()` (3.4), l'historique
 *    projeté une seule fois — et les termes de l'état par `StateEvaluator`, première passe (`#deux-passes`) ;
 * 2. **les options** par `OptionGrouper` (2.12), avec {@see OfferCardLookup} — les gestes de rune écartés et comptés
 *    (ADR 0175, `OptionGrouper#genres`) ;
 * 3. **par option**, son représentant joué sur une copie, ses termes d'arrivée, son coût et ses `features`
 *    ({@see ChainArrivals}) ;
 * 4. **la pertinence** par `OptionPertinence` (2.11), `D(S)` par `DecisionSpaceBuilder` (2.14) avec
 *    `Theta::fromTerm(deck.theta)` ;
 * 5. **les portes** ({@see ChainGates}) : balayages 1 et 2, parade, rejeu de la 3, audit de la 4 — sous le
 *    {@see CopyBudget} de la décision (`#budget-de-copies`) ;
 * 6. **les termes de l'état, seconde passe**, avec `EvaluationInputs(space, audit)` (`#deux-passes`) ;
 * 7. **`DecisionVersions`** depuis le contexte (`#versions`), la graine (`#graine`), les cases ; puis **la vue**.
 *
 * <a id="budget-de-copies"></a>
 * ## Un budget de copies par décision (E3/3.5.1, ADR 0174)
 *
 * `build()` crée le {@see CopyBudget} de la décision — la factory est le seul endroit qui connaît toutes ses copies —
 * et le passe aux arrivées (comptées) et aux portes (décomptées). {@see self::counted()} rend la vue AVEC son budget,
 * pour l'arbitre qui le trace (`ChainMainPhaseArbiter#budget-atteint`) ; `build()` rend la vue seule. La valeur vient
 * de la construction de la factory, {@see CopyBudget::PER_DECISION} par défaut : un test la réduit pour atteindre le
 * budget sans jouer des centaines de copies.
 *
 * <a id="deux-passes"></a>
 * ## Deux passes de l'évaluateur sur l'état
 *
 * La souplesse est `|D(S)|`, et `D(S)` demande les pertinences, qui demandent les termes de l'état : la première passe
 * les rend sans `D(S)` ni audit (`flexibility` et `pressure` y sont les aveux `requires:*`), la seconde les relit avec
 * eux, et c'est elle que la vue porte. La dimension `flexibility` du coût d'une option reste `null` à cette passe
 * (`ChainLineCosts#le-sens`) : une seconde passe sur chaque copie paierait `|A(S)|` espaces de plus.
 *
 * <a id="aveux"></a>
 * ## Un deck sans Playbook : tout est un aveu, et il est dit
 *
 * Sans Playbook v2 (Lux et Garen Proving Grounds, la paire de `PlayedSessionFixture` et du premier scénario), les sept
 * valeurs du deck sont `unavailable (no_playbook)` — une raison distincte du `not_derived` des 34 Playbooks suivis :
 * `θ` est un aveu, donc `D(S) = A(S)` (`DecisionSpaceBuilder`, `theta_applied: false`) ; les classes d'importance
 * aussi, donc la pertinence est l'aveu `importance_classes_no_playbook` ; la priorité des coûts aussi (étage 3 muet).
 * **Aucune valeur par défaut** (⚖️ E3-2). `PertinenceScale::provisional()` est l'échelle, sans bornes.
 *
 * <a id="poids"></a>
 * ## Les poids et `θ` : d'où ils viennent, et nulle part ailleurs
 *
 * Les poids sont le `SeatWeights` reçu — le profil résolu — et sont **passés** à la vue sans être lus ni comparés
 * (RFT-IA-005 : le deck filtre, le profil départage, à l'étage 4 de la politique). `θ`, les classes et la priorité des
 * coûts sont les `DeckValues` du Playbook du **contexte**. Ce fichier ne lit aucun poids ni aucun `θ` ailleurs.
 *
 * <a id="session-en-memoire"></a>
 * ## Une session en mémoire : un historique d'un pas
 *
 * Une session jamais persistée (un scénario monté, le simulateur) n'a aucun snapshot en base, et son writer ne garde
 * que le dernier : l'historique du siège est alors **ce seul pas**, projeté pour lui — la stance de
 * `ScenarioRunner#les-deux-niveaux`. Les flux y disent `no_previous_turn`. Une session persistée lit son historique
 * en base, rang par rang, jusqu'au snapshot de la décision.
 *
 * <a id="versions"></a>
 * ## Les versions (§10, ⚖️ E3-10)
 *
 * `evaluator` = `StateEvaluator::version()`, `belief` = `BeliefService::VERSION`, `playbook` = `{slug du deck,
 * version du Playbook}` (`null` sans Playbook ou sans version), `plays` = les Plays que le Playbook épingle,
 * `classification` = la chaîne de la version portée par le contexte, `deckIndex` = **`{playbook}/{classification}`** :
 * la version d'un index n'est pas `Stringable`, et ses deux moitiés sont celles que son fichier écrit sous `versions`
 * (`DeckIndexWriter`), jointes par `/`. `boxes` = les cases du siège.
 *
 * <a id="graine"></a>
 * ## La graine
 *
 * Celle que l'état de la décision porte (`rngSeed`) : la graine de la partie, ou `null` sous une partie déclarée
 * (scénario), où le recours sera « première option » (⚖️ E3-7). La factory ne construit ni `RandomOperations` ni
 * `DecisionDraw` (3.7).
 *
 * **Un état déclaré se relit sous une graine de LECTURE** (`ChainArrivals::READING_SEED`) : un plateau à graine
 * `null` ne se reconstruit pas sans sa source déclarée (`RandomSource` `#une-graine-si-et-seulement-si-seedee`), et la
 * factory n'en reçoit aucune. Le plateau de la décision et ses copies portent donc la graine de lecture — la stance de
 * `ScenarioRunner#une-graine-pour-lire` ; une copie qui mélangerait tirerait sous elle, jamais sous la partie, et la
 * vue garde `seed: null`.
 *
 * <a id="cases"></a>
 * ## Les cases : le niveau 1
 *
 * `InformationBoxes::fromLevel(One, forPlay: true)`, le niveau auquel tout siège CPU joue
 * (`DeckIndexCompiler#niveau-1`) — celui des index suivis.
 */
final readonly class ChainViewFactory implements ChainViews
{
    public const NO_PLAYBOOK = 'no_playbook';

    private const DECK_INDEX_SEPARATOR = '/';

    public function __construct(
        private PlayGameContextFactory $contexts,
        private StateEvaluator $evaluator,
        private ChainArrivals $arrivals,
        private ChainGates $gates,
        private RiftboundSeatOffer $seatOffer,
        private PlayStore $plays,
        private RiftboundDeckListParser $deckNames,
        private int $copies = CopyBudget::PER_DECISION,
    ) {
    }

    public function build(
        GameSession $session,
        GameSnapshot $snapshot,
        int $seat,
        MainPhaseView $offer,
        SeatWeights $weights,
        int $decisionNumber,
    ): ChainView {
        return $this->counted($session, $snapshot, $seat, $offer, $weights, $decisionNumber)->view;
    }

    /** `#budget-de-copies` — la vue, et le budget de copies que sa construction a dépensé. */
    public function counted(
        GameSession $session,
        GameSnapshot $snapshot,
        int $seat,
        MainPhaseView $offer,
        SeatWeights $weights,
        int $decisionNumber,
    ): ChainBuild {
        $budget = new CopyBudget($this->copies);
        $position = $this->position($session, $snapshot, $seat);
        $context = $position->context;
        $deck = $context->hasPlaybook() ? $context->playbook()->values : self::withoutPlaybook();
        $facts = $context->knowledge->publicFacts();
        $plans = ServedPlaysState::fromContext($context, $position->servable, $facts, $position->state);
        $grouping = $this->grouped($position, $offer, $plans->servedPlays());
        $candidates = [];
        foreach ($grouping->options as $option) {
            $candidates[] = $this->arrivals->candidate($position, $option, $offer, $budget);
        }
        $space = $this->space($candidates, $position->state, $deck, $grouping->report->excluded);
        $audit = $this->gates->audit($position);
        $gates = $this->gates->results($position, $grouping->options, $audit, $budget);
        $state = $this->evaluator->evaluate(
            $context,
            $position->history,
            $position->mode,
            $position->clock,
            new EvaluationInputs(space: $space, audit: $audit, servablePlays: $position->servable),
        );
        $seed = self::seedOf($snapshot);

        return new ChainBuild(new ChainView(
            $offer,
            $candidates,
            $state,
            $space,
            $gates,
            $deck,
            $weights,
            $seed,
            $decisionNumber,
            $this->versions($session, $context, $seed),
            $plans->activePlay(),
            $plans->servedPlays(),
        ), $budget);
    }

    /** `#ordre` 1 — le contexte, l'historique projeté une fois, et la première passe sur l'état. */
    private function position(GameSession $session, GameSnapshot $snapshot, int $seat): ChainPosition
    {
        $boxes = InformationBoxes::fromLevel(InformationLevel::One, true);
        $state = $snapshot->getState();
        $state['rngSeed'] ??= ChainArrivals::READING_SEED;
        $board = Boardgame::fromArray($state);
        $history = null === $session->getId()
            ? new PublicHistory($seat, [$this->arrivals->step($session, $board, $snapshot->getSequence(), $seat)])
            : $this->contexts->historyFor($session, $snapshot, $seat);
        $context = $this->contexts->contextOn($session, $history, $boxes);
        $servable = $context->hasPlaybook() ? $this->plays->servableFor($context->playbook())->plays : [];
        $mode = $board->modeParameters();
        $clock = $board->clock();

        return new ChainPosition(
            $session,
            $board,
            $seat,
            $context,
            $history,
            $mode,
            $clock,
            $this->evaluator->evaluate(
                $context,
                $history,
                $mode,
                $clock,
                new EvaluationInputs(servablePlays: $servable),
            ),
            $servable,
        );
    }

    /**
     * `#ordre` 2 — `A(S)` regroupé, avec ce que l'offre brute dit des cartes (`OfferCardLookup`).
     *
     * @param list<string> $servedPlays
     */
    private function grouped(ChainPosition $position, MainPhaseView $offer, array $servedPlays): GroupingResult
    {
        $context = $position->context;
        $raw = $this->seatOffer->legalActions($this->seatOffer->of($position->board, $position->seat));

        return (new OptionGrouper())->group(
            $offer,
            OfferCardLookup::fromOffer($raw),
            $context->hasDeckIndex() ? $context->deckIndex() : null,
            $context->hasClassification() ? $context->classification() : null,
            $servedPlays,
        );
    }

    /**
     * `#ordre` 4 — la pertinence de chaque option, puis `D(S)` sous `θ` du deck.
     *
     * @param list<OptionCandidate> $candidates
     * @param array<string, Term>   $state
     * @param array<string, int>    $excluded   les gestes de rune écartés de `A(S)` (`OptionGrouper#genres`)
     */
    private function space(array $candidates, array $state, DeckValues $deck, array $excluded): DecisionSpace
    {
        $scale = PertinenceScale::provisional();
        $classes = ImportanceClasses::fromTerm($deck->importanceClasses);
        $pertinence = new OptionPertinence();
        $levels = [];
        $options = [];
        foreach ($candidates as $candidate) {
            $options[] = $candidate->option;
            $levels[$candidate->id()] = $pertinence->level($candidate->arrival, $state, $classes, $scale);
        }

        return (new DecisionSpaceBuilder())->build(
            $options,
            $levels,
            Theta::fromTerm($deck->theta, $scale),
            $excluded,
        );
    }

    /** `#versions`. */
    private function versions(GameSession $session, PlayGameContext $context, ?int $seed): DecisionVersions
    {
        $playbook = $context->hasPlaybook() ? $context->playbook() : null;
        $deck = $session->getSeat($context->seatIndex)?->getDeck();
        $index = $context->hasDeckIndex() ? $context->deckIndex()->version : null;
        $slug = null === $deck ? null : $this->deckNames->deckSlugFromName((string) $deck->getName());

        return new DecisionVersions(
            $this->evaluator->version(),
            BeliefService::VERSION,
            null === $playbook?->version || null === $slug ? null : ['slug' => $slug, 'version' => $playbook->version],
            array_map(
                static fn (PlayReference $play): array => ['id' => $play->id, 'version' => $play->version],
                $playbook->plays ?? [],
            ),
            $context->hasClassification() ? (string) $context->classification()->version : null,
            null === $index ? null : $index->playbook . self::DECK_INDEX_SEPARATOR . $index->classification,
            $seed,
            $context->boxes->ids(),
        );
    }

    /** `#graine`. */
    private static function seedOf(GameSnapshot $snapshot): ?int
    {
        $seed = $snapshot->getState()['rngSeed'] ?? null;

        return \is_int($seed) ? $seed : null;
    }

    /** `#aveux` — les sept valeurs d'un deck sans Playbook, chacune un aveu `no_playbook`. */
    private static function withoutPlaybook(): DeckValues
    {
        return new DeckValues(...array_map(
            static fn (string $key): Term => Term::unavailable($key, self::NO_PLAYBOOK),
            DeckValues::KEYS,
        ));
    }
}
