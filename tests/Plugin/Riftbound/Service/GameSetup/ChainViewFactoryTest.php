<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Core\Evaluation\TermStatus;
use App\Core\Session\Entity\DecisionOutcome;
use App\Core\Session\Entity\GameSession;
use App\Core\Session\Entity\GameSnapshot;
use App\Core\Session\Entity\SessionDecision;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\Cleanup\UnitMight;
use App\Plugin\Riftbound\Game\Combat\CombatProcess;
use App\Plugin\Riftbound\Game\Decision\Belief\BeliefService;
use App\Plugin\Riftbound\Game\Decision\Chain\ChainView;
use App\Plugin\Riftbound\Game\Decision\Chain\Dominance;
use App\Plugin\Riftbound\Game\Decision\Chain\Gate;
use App\Plugin\Riftbound\Game\Decision\Chain\GroupingReport;
use App\Plugin\Riftbound\Game\Decision\Chain\LegalityResult;
use App\Plugin\Riftbound\Game\Decision\Chain\LineCostDimension;
use App\Plugin\Riftbound\Game\Decision\Chain\OptionCandidate;
use App\Plugin\Riftbound\Game\Decision\Chain\OptionGroup;
use App\Plugin\Riftbound\Game\Decision\Chain\ProfileStage;
use App\Plugin\Riftbound\Game\Decision\Chain\ResponseAudit;
use App\Plugin\Riftbound\Game\Decision\Chain\SweepResult;
use App\Plugin\Riftbound\Game\Decision\Declared\DeclaredAnswers;
use App\Plugin\Riftbound\Game\Decision\Evaluation\EvaluationTerm;
use App\Plugin\Riftbound\Game\Decision\Evaluation\EvaluatorVersion;
use App\Plugin\Riftbound\Game\Decision\Evaluation\StateEvaluator;
use App\Plugin\Riftbound\Game\Decision\Information\InformationBoxes;
use App\Plugin\Riftbound\Game\Decision\Information\InformationLevel;
use App\Plugin\Riftbound\Game\Decision\MainPhase\MainPhaseView;
use App\Plugin\Riftbound\Game\Decision\Scoring\ActionFeature;
use App\Plugin\Riftbound\Game\Decision\Scoring\SeatWeights;
use App\Plugin\Riftbound\Game\Decision\Scoring\StateReading;
use App\Plugin\Riftbound\Game\Layers\PrintedCharacteristics;
use App\Plugin\Riftbound\Game\Phase;
use App\Plugin\Riftbound\Game\Play\AdditionalCost;
use App\Plugin\Riftbound\Game\Turn\RiftboundTurnEngine;
use App\Plugin\Riftbound\Scenario\ScenarioDecisionJournal;
use App\Plugin\Riftbound\Scenario\ScenarioLine;
use App\Plugin\Riftbound\Scenario\ScenarioPositionMounter;
use App\Plugin\Riftbound\Scenario\ScenarioReader;
use App\Plugin\Riftbound\Service\DeckImport\RiftboundDeckListParser;
use App\Plugin\Riftbound\Service\GameSetup\ChainArrivals;
use App\Plugin\Riftbound\Service\GameSetup\ChainGates;
use App\Plugin\Riftbound\Service\GameSetup\ChainLineCosts;
use App\Plugin\Riftbound\Service\GameSetup\ChainViewFactory;
use App\Plugin\Riftbound\Service\GameSetup\CopyAttempt;
use App\Plugin\Riftbound\Service\GameSetup\DeclaredInputs;
use App\Plugin\Riftbound\Service\GameSetup\DeclaredPlay;
use App\Plugin\Riftbound\Service\GameSetup\MainPhaseViewFactory;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundAdvanceSession;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundDiscretionaryAction;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundEffectCompiler;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundLookahead;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundPlayableCard;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundSeatOffer;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundSessionProjection;
use App\Plugin\Riftbound\Service\GameSetup\TerminalSweep;
use App\Plugin\Riftbound\Service\Playbook\PlayStore;
use App\Repository\GameSnapshotRepository;
use App\Tests\Plugin\Riftbound\Game\Decision\PolicyViewIsolationTest;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * **`ChainViewFactory`, l'arbitre qui construit la vue de la chaîne** (task E3/3.6) — sur la position du premier
 * scénario (`lux-garen-opening-placement`, la décision de Lux au tour 1), sur un rang de milieu de partie de
 * `PlayedSessionFixture`, et sur la position gelée « porte 1 ouverte » de la 3.5.
 *
 * Les copies jouées sont COMPTÉES ICI, par un {@see CopyAttempt} qui enveloppe `RiftboundLookahead` : la factory n'en
 * compte aucune. `CHAIN_VIEW_DUMP=1` imprime le temps d'un `build()`, ce compte, et la vue résumée (la fiche les
 * publie).
 *
 * E3/2.15.1 — la dominance compare sur ces vues : `flexibility`, `null` des deux côtés à la passe des arrivées
 * (`ChainLineCosts#le-sens`), sort de la comparaison (`Dominance.php#regle`), et sur la position `score-evident` de la
 * 5.1 l'étage 1 retire la passe.
 *
 * E3/3.6.1 — le vecteur de l'étage 4 porte deux familles de clefs : sur `la-sequence-qui-decide-viktor` (5.1), la passe
 * n'a plus de `might` d'action, et chaque option porte la lecture de plateau de sa copie sous `state:*`.
 */
final class ChainViewFactoryTest extends KernelTestCase
{
    use PlayedSessionFixture;

    private const SCENARIO = 'lux-garen-opening-placement';

    /** E3/5.1 — Viktor (siège 0) au tour 3, sous les Playbooks réels d'Utrecht. */
    private const SCORE_EVIDENT = 'score-evident';

    /** @var array{string, string} */
    private const UTRECHT = ['utrecht_rq_1_azir', 'utrecht_rq_2_viktor'];

    private const GATE_ONE = __DIR__ . '/../../Fixtures/Scenarios/terminal-sweep-gate-one-open.json';

    private const PLACE = 'play:p0:ogn-210-298:2:base';

    /** E3/5.1 — Viktor (siège 0) au tour 3 : la position où la chaîne passait au lieu de déplacer Honest Broker. */
    private const SEQUENCE_VIKTOR = 'la-sequence-qui-decide-viktor';

    /** E3/5.1 — Honest Broker (`sfd-155-221`) vers le premier champ. */
    private const BROKER_MOVE = 'move:p0:sfd-155-221:2:battlefield:0';

    private const MID_GAME_RANK = 40;

    /** `Bellows Breath` — la carte à `[Repeat]` de la liste « Utrecht Rq 2 Viktor ». */
    private const REPEAT_SPELL = 'sfd-080-221';

    private const MIND_RUNE = 'ogn-089-298';

    private const STEPS = 45;

    private const DECISION_CEILING = 500;

    /** @var \ArrayObject<string, int>|null */
    private ?\ArrayObject $copies = null;

    public function testAFullViewOnTheFirstScenarioPosition(): void
    {
        [$session, $snapshot] = $this->scenarioDecision();
        $offer = $this->offer($snapshot, 0);
        self::assertContains(self::PLACE, array_map(static fn ($a): string => $a->id, $offer->actions));

        $view = $this->timed('premier scénario', fn (): ChainView => $this->factory()->build(
            $session,
            $snapshot,
            0,
            $offer,
            SeatWeights::uniform(),
            $snapshot->getSequence(),
        ));

        $this->assertComplete($view);
        // `OptionGrouper#genres` (E3/2.12.1, ADR 0175) : les quatre options `add` de la 3.6 sont écartées — restent la
        // passe et *Daring Poro*, et le compte des gestes de rune est dit
        self::assertSame(
            ['pass', 'unclassified (card=ogn-210-298)'],
            array_map(static fn ($candidate): string => $candidate->option->group->label(), $view->options),
        );
        self::assertSame([GroupingReport::RUNE_GESTURES => 4], $view->space->excluded);
        foreach ([Gate::ForcedWin, Gate::LossToPrevent] as $gate) {
            $result = $view->gates->first($gate)->result;
            self::assertInstanceOf(SweepResult::class, $result);
            self::assertSame(SweepResult::REASON_NOT_ACTIVE, $result->reason);
        }
        self::assertTrue($view->gates->first(Gate::LegalityAndArithmetic)->silent);
        self::assertTrue($view->gates->first(Gate::ResponseAudit)->silent);
        // `#aveux` — sans Playbook, θ est un aveu : D(S) = A(S), dit.
        self::assertFalse($view->space->thetaApplied());
        self::assertSame($view->space->all, $view->space->retained);
        self::assertSame(ChainViewFactory::NO_PLAYBOOK, $view->deck->theta->reason);
        self::assertNull($view->seed, 'a declared scenario has no seed: the recourse is the first option');
        self::assertNull($view->activePlay);
        self::assertSame([], $view->servedPlays);
        self::assertGreaterThanOrEqual(\count($view->options), $this->copiesPlayed());
        // E3/2.15.1 — la passe et *Daring Poro* se comparent (2 runes et une carte contre une unité en base) :
        // aucune ne domine l'autre, et la raison dit que `flexibility` n'a pas été lue
        $this->assertEveryPairCompares($view);
        $this->dumpView('premier scénario', $view);
    }

    public function testAMidGameViewLeavesTheSessionAndItsSnapshotsUnchanged(): void
    {
        $session = $this->playedSession(self::STEPS);
        $snapshot = $this->snapshotAt($session, self::MID_GAME_RANK);
        $board = self::board($snapshot);
        self::assertSame(Phase::Main, $board->currentPhase());
        self::assertSame(0, $board->turnPlayerIndex());
        $before = $this->sessionPrint($session);

        $view = $this->timed('rang ' . self::MID_GAME_RANK, fn (): ChainView => $this->factory()->build(
            $session,
            $snapshot,
            0,
            $this->offer($snapshot, 0),
            SeatWeights::uniform(),
            self::MID_GAME_RANK,
        ));

        $this->assertComplete($view);
        self::assertSame($before, $this->sessionPrint($session));
        self::assertSame(38, $view->seed);
        self::assertSame(self::MID_GAME_RANK, $view->decisionNumber);
        $this->dumpView('rang ' . self::MID_GAME_RANK, $view);
    }

    /** Lux et Garen n'ont ni Playbook ni index : les versions qui ne sont pas lues sont `null`, les autres remplies. */
    public function testTheVersionsAreFilledFromTheContext(): void
    {
        $session = $this->playedSession(self::STEPS);
        $snapshot = $this->snapshotAt($session, self::MID_GAME_RANK);

        $offer = $this->offer($snapshot, 0);
        $view = $this->factory()->build($session, $snapshot, 0, $offer, SeatWeights::uniform(), 1);
        $versions = $view->versions->toArray();

        self::assertSame(EvaluatorVersion::CURRENT, $versions['evaluator']);
        self::assertSame(BeliefService::VERSION, $versions['belief']);
        self::assertNull($versions['playbook']);
        self::assertSame([], $versions['plays']);
        self::assertIsString($versions['classification']);
        self::assertStringContainsString('sha256:', $versions['classification']);
        self::assertNull($versions['deckIndex']);
        self::assertSame(38, $versions['seed']);
        self::assertSame(InformationBoxes::fromLevel(InformationLevel::One, true)->ids(), $versions['boxes']);
    }

    /** Un deck à Playbook v2 et index : les huit versions remplies, l'index en `{playbook}/{classification}`. */
    public function testADeckWithAPlaybookFillsEveryVersion(): void
    {
        $session = $this->playedSession(self::STEPS, ['utrecht_rq_1_azir', 'utrecht_rq_2_viktor']);
        $snapshot = $this->mainPhaseOf($session, 0);

        $view = $this->factory()->build(
            $session,
            $snapshot,
            0,
            $this->offer($snapshot, 0),
            SeatWeights::uniform(),
            $snapshot->getSequence(),
        );
        $versions = $view->versions->toArray();

        $this->assertComplete($view);
        self::assertSame('utrecht_rq_1_azir', $versions['playbook']['slug'] ?? null);
        self::assertIsString($versions['deckIndex']);
        self::assertStringStartsWith('sha256:', $versions['deckIndex']);
        self::assertStringEndsWith('/' . $versions['classification'], $versions['deckIndex']);
        // Les 34 Playbooks suivis portent θ en `not_derived` (⚖️ E2-7) : D(S) = A(S) aussi, et dit.
        self::assertSame('not_derived', $view->deck->theta->reason);
        self::assertFalse($view->space->thetaApplied());
    }

    /** La position « porte 1 ouverte » de la 3.5 : la porte 1 trouve, la 3 rejoue et accepte, la 4 parle. */
    public function testGateOneOpenIsFoundThenReplayedAsLegal(): void
    {
        [$session, $snapshot] = $this->gateOnePosition();

        $view = $this->timed('porte 1 ouverte', fn (): ChainView => $this->factory()->build(
            $session,
            $snapshot,
            0,
            $this->offer($snapshot, 0),
            SeatWeights::uniform(),
            $snapshot->getSequence(),
        ));

        $win = $view->gates->first(Gate::ForcedWin);
        self::assertTrue($win->found());
        self::assertInstanceOf(SweepResult::class, $win->result);
        self::assertSame(['play:p0:unl-095-219:0', 'move:p0:sfd-148-221:0:battlefield:1'], $win->result->sequence);
        self::assertTrue($view->gates->first(Gate::LossToPrevent)->silent);
        $legality = $view->gates->first(Gate::LegalityAndArithmetic)->result;
        self::assertInstanceOf(LegalityResult::class, $legality);
        self::assertTrue($legality->accepted);
        self::assertFalse($view->gates->first(Gate::ResponseAudit)->silent);
        self::assertSame(Gate::ForcedWin, $view->gates->decided());
        $this->assertComplete($view);
        // E3/2.15.1 — l'étage 1 est silencieux derrière la porte 1 ; ses quatre options se comparent quand même, et
        // chacune gagne sur un stock ce qu'elle perd sur un autre : aucune n'en domine une autre
        $this->assertEveryPairCompares($view);
        $this->dumpView('porte 1 ouverte', $view);
    }

    /**
     * `ChainGates#la-parade` — le siège 1 a 7 points et tient le champ 1 : sa tenue au début de son tour lui donne le
     * dernier. La fermer demande DEUX gestes (Grim Resolve, puis Draven au champ 1 contre le Mega-Mech) ; la parade
     * d'un geste ne la trouve pas, la ligne adverse reste le résultat de la porte 2, et la porte 3 la rejoue.
     */
    public function testWithoutAOneGestureParadeTheOpponentLineStays(): void
    {
        [$session, $snapshot] = $this->gateOnePosition(static function (array &$state): void {
            $state['players'][1]['points'] = 7;
            $state['players'][0]['points'] = 5;
        });

        $view = $this->timed('porte 2 sans parade', fn (): ChainView => $this->factory()->build(
            $session,
            $snapshot,
            0,
            $this->offer($snapshot, 0),
            SeatWeights::uniform(),
            $snapshot->getSequence(),
        ));

        self::assertFalse($view->gates->first(Gate::ForcedWin)->found());
        $loss = $view->gates->first(Gate::LossToPrevent);
        self::assertTrue($loss->found());
        self::assertInstanceOf(SweepResult::class, $loss->result);
        self::assertSame(['pass'], $loss->result->sequence);
        $legality = $view->gates->first(Gate::LegalityAndArithmetic)->result;
        self::assertInstanceOf(LegalityResult::class, $legality);
        self::assertTrue($legality->accepted);
        self::assertSame(Gate::LossToPrevent, $view->gates->decided());
        $this->assertComplete($view);
        $this->dumpView('porte 2 sans parade', $view);
    }

    /**
     * E3/4.1.1 — la carte à `[Repeat]` de la liste de Viktor (`Bellows Breath`) offerte sous ses deux formes, sur la
     * position gelée de la 3.5 retouchée (quatre runes Mind prêtes) : la vue notée d'un profil `best_score:uniform`
     * (`RiftboundDiscretionaryAction::view()` avec le plateau, le chemin de `RiftboundAdvanceSession`) lit le total que
     * le moteur ferait payer, et la vue de la chaîne se construit — les deux levaient la 820.1.c avant la 4.1.1.
     */
    public function testARepeatFormIsScoredAndTheChainViewIsBuilt(): void
    {
        [$session, $snapshot] = $this->gateOnePosition(static function (array &$state): void {
            $hand = &$state['players'][0]['hand']['cards'];
            $hand[] = ['cardId' => self::REPEAT_SPELL, 'instanceId' => 'p0:' . self::REPEAT_SPELL . ':0'] + $hand[0];
            $runes = [];
            $base = $state['players'][0]['base']['cards'][0];
            foreach (range(0, 3) as $index) {
                $id = 'p0:' . self::MIND_RUNE . ':' . $index;
                $runes[] = ['cardId' => self::MIND_RUNE, 'instanceId' => $id] + $base;
            }
            array_push($state['players'][0]['base']['cards'], ...$runes);
        });
        $board = self::board($snapshot);
        $offers = $this->service(RiftboundSeatOffer::class);
        $offer = $offers->of($board, 0);
        $repeat = 'play:p0:' . self::REPEAT_SPELL . ':0:' . AdditionalCost::Repeat->value;

        $scored = $this->service(RiftboundDiscretionaryAction::class)->view(0, $offer, $board);
        $read = [];
        foreach ($scored->actions as $action) {
            $read[$action->id] = $action->features;
        }
        self::assertArrayHasKey($repeat, $read, 'rule 820.1.c.1 : la forme déclarée est offerte');
        $card = array_values(array_filter(
            $offer['plays'],
            static fn (RiftboundPlayableCard $play): bool => $play->cardId === self::REPEAT_SPELL,
        ))[0];
        self::assertSame(
            (float) $card->withDeclared(AdditionalCost::Repeat, AdditionalCost::Repeat->value)->totalCost()->energy,
            $read[$repeat][ActionFeature::EnergyCost->value],
            'le coût que le moteur ferait payer',
        );

        $view = $this->timed('forme [Repeat]', fn (): ChainView => $this->factory()->build(
            $session,
            $snapshot,
            0,
            $this->offer($snapshot, 0),
            SeatWeights::uniform(),
            $snapshot->getSequence(),
        ));
        $this->assertComplete($view);
        $this->dumpView('forme [Repeat]', $view);
    }

    /** `ChainLineCosts#le-sens` — jouer une carte coûte des runes et une carte. */
    /**
     * E3/2.15.1 — la question de `score-evident` (5.1), l'état depuis lequel Viktor décide : cinq options,
     * `flexibility` non lue des deux côtés. La passe vide les ressources flottantes (`runes` 5), autant que le jeu du
     * champion qui gagne plus, et plus que l'activation de la légende : l'étage 1 la retire, et elle seule.
     */
    public function testTheDominanceRemovesThePassOnTheScoreEvidentPosition(): void
    {
        [$session, $snapshot] = $this->scenarioDecision(self::SCORE_EVIDENT, self::UTRECHT);
        $view = $this->factory()->build(
            $session,
            $snapshot,
            0,
            $this->offer($snapshot, 0),
            SeatWeights::uniform(),
            $snapshot->getSequence(),
        );
        $pass = OptionGroup::pass()->id();
        $ids = array_map(static fn ($candidate): string => $candidate->id(), $view->options);
        self::assertContains($pass, $ids);

        $verdict = (new Dominance())->narrow($view->options, $view->state, $view->deck);

        self::assertSame(array_values(array_diff($ids, [$pass])), $verdict->remaining);
        self::assertStringEndsWith(self::unreadFlexibility(), (string) $verdict->reason);
    }

    /**
     * E3/3.6.1 — `ChainArrivals#features`, sur la position de la 5.1 où la chaîne passait au lieu de déplacer Honest
     * Broker (`la-sequence-qui-decide-viktor`, la décision de Viktor qui suit le jeu du champion, rang 42,
     * `5.1#jeton-5-1`) : la passe n'a pas de Might d'action, donc pas de clef `might` ; le Move porte la Might de son
     * unité sous `might`. Chaque option porte les lectures de SA copie sous `state:*` — rejouée ici, jamais l'état de
     * départ —, et la passe et le Move, qui laissent la Might du plateau égale (6), portent la même `state:might`.
     * Sous `uniform`, le profil ne garde plus la passe (6 contre 11 ; 6 contre 5 sous le vecteur mêlé de la 3.6).
     */
    public function testThePassCarriesNoMightOfAnActionAfterTheChampion(): void
    {
        [$session, $snapshot] = $this->decisionAfterTheScenario(
            self::SEQUENCE_VIKTOR,
            self::UTRECHT,
            [self::BROKER_MOVE, RiftboundTurnEngine::PASS],
        );
        $view = $this->factory()->build(
            $session,
            $snapshot,
            0,
            $this->offer($snapshot, 0),
            SeatWeights::uniform(),
            $snapshot->getSequence(),
        );
        $pass = $this->candidateOf($view, RiftboundTurnEngine::PASS);
        $move = $this->candidateOf($view, self::BROKER_MOVE);
        $boardMight = StateReading::Might->arrivalKey();

        self::assertArrayNotHasKey(ActionFeature::Might->value, $pass->features);
        self::assertArrayHasKey($boardMight, $pass->features);
        self::assertGreaterThan(0.0, $move->features[ActionFeature::Might->value] ?? 0.0);
        self::assertSame($pass->features[$boardMight], $move->features[$boardMight]);
        $lookahead = $this->service(RiftboundLookahead::class);
        foreach ([$pass, $move] as $candidate) {
            $after = $lookahead->step($session, self::board($snapshot), 0, $candidate->option->representative());
            self::assertNotNull($after);
            $arrival = StateReading::onArrival($lookahead->readings($after, 0));
            self::assertSame($arrival, array_intersect_key($candidate->features, $arrival), $candidate->id());
        }
        $profile = (new ProfileStage())->narrow($view->options, $view->weights);
        self::assertNotContains($pass->id(), $profile->remaining);
        self::assertContains($move->id(), $profile->remaining);
    }

    public function testTheCostIsLargerWhenTheLineSpendsMore(): void
    {
        [$session, $snapshot] = $this->scenarioDecision();
        $view = $this->factory()->build($session, $snapshot, 0, $this->offer($snapshot, 0), SeatWeights::uniform(), 1);

        $place = null;
        foreach ($view->options as $candidate) {
            if (\in_array(self::PLACE, $candidate->option->actionIds, true)) {
                $place = $candidate;
            }
        }
        self::assertNotNull($place);
        self::assertSame(1, $place->cost->at(LineCostDimension::Cards));
        self::assertGreaterThan(0, $place->cost->at(LineCostDimension::Runes));
        self::assertGreaterThan(0, $place->features[ActionFeature::EnergyCost->value] ?? 0.0);
        self::assertNull($place->cost->at(LineCostDimension::Flexibility));
    }

    /** L'option de la vue dont l'offre porte cette action (la passe : `pass`). */
    private function candidateOf(ChainView $view, string $actionId): OptionCandidate
    {
        foreach ($view->options as $candidate) {
            if (\in_array($actionId, $candidate->option->actionIds, true)) {
                return $candidate;
            }
        }

        self::fail(sprintf('No option of the view offers %s.', $actionId));
    }

    /** Chaque option a ses termes d'arrivée, son coût, ses features ; l'état porte la souplesse ; la vue est isolée. */
    private function assertComplete(ChainView $view): void
    {
        self::assertNotSame([], $view->options);
        foreach ($view->options as $candidate) {
            self::assertArrayHasKey(EvaluationTerm::PointTempo->value, $candidate->arrival, $candidate->id());
            self::assertCount(\count(LineCostDimension::cases()), $candidate->cost->toArray());
            self::assertNull($candidate->cost->at(LineCostDimension::Flexibility), 'flexibility is null at this pass');
            self::assertNotSame([], $candidate->features, $candidate->id());
            self::assertArrayHasKey($candidate->id(), $view->space->pertinence);
        }
        $flexibility = $view->state[EvaluationTerm::Flexibility->value];
        self::assertSame(TermStatus::Measured, $flexibility->status, 'the second pass reads |D(S)|');
        self::assertSame(\count($view->space->retained), $flexibility->value);
        self::assertArrayHasKey(EvaluationTerm::Pressure->value, $view->state);
        self::assertNotSame(StateEvaluator::REQUIRES . ':response_audit', $view->state['pressure']->reason);
        self::assertContains(ChainView::class, PolicyViewIsolationTest::assertViewIsolated($view));
    }

    /**
     * E3/2.15.1 — chaque paire d'options se compare (`Dominance::dominates()` ne rend jamais `null`), aucune n'est
     * retirée, et la raison nomme `flexibility`, la seule dimension qu'aucune option ne porte lue.
     */
    private function assertEveryPairCompares(ChainView $view): void
    {
        $dominance = new Dominance();
        foreach ($view->options as $a) {
            foreach ($view->options as $b) {
                if ($a !== $b) {
                    $compared = $dominance->dominates($a, $b, $view->state, $view->deck);
                    self::assertNotNull($compared, $a->id() . ' / ' . $b->id());
                }
            }
        }
        $verdict = $dominance->narrow($view->options, $view->state, $view->deck);
        $ids = array_map(static fn ($candidate): string => $candidate->id(), $view->options);
        self::assertSame($ids, $verdict->remaining);
        self::assertStringEndsWith(self::unreadFlexibility(), (string) $verdict->reason);
    }

    /**
     * `Dominance.php#narrow` — la part de la raison qui nomme `flexibility`, non lue par aucune option.
     *
     * @return non-empty-string
     */
    private static function unreadFlexibility(): string
    {
        return Dominance::UNREAD . ': [' . LineCostDimension::Flexibility->value . ']';
    }

    /**
     * La décision du siège 0 d'un scénario : la position montée, avancée par la marche du coureur jusqu'à la Main Phase
     * de Lux au tour 1 où l'offre porte la pose de *Daring Poro* (le premier scénario) — ou, pour une position de la
     * 5.1, jusqu'à la ligne de journal qui est la décision du scénario (`ScenarioRunner#la-decision-du-scenario`),
     * rendue avec le snapshot depuis lequel le pas a été joué : l'état DEPUIS LEQUEL le siège décide.
     *
     * @param array{string, string}|null $decks
     *
     * @return array{GameSession, GameSnapshot}
     */
    private function scenarioDecision(string $slug = self::SCENARIO, ?array $decks = null): array
    {
        $first = $this->firstActions($slug);

        return $this->walk($slug, $decks, static fn (SessionDecision $row): bool => self::isTheDecision($row, $first));
    }

    /**
     * E3/3.6.1 — la décision du siège 0 qui SUIT celle du scénario et dont l'offre porte toutes les actions données :
     * sur `score-evident`, après le jeu du champion, la passe et le Move d'Honest Broker (5.1, `#jeton-5-1`).
     *
     * @param array{string, string} $decks
     * @param list<string>          $offered
     *
     * @return array{GameSession, GameSnapshot}
     */
    private function decisionAfterTheScenario(string $slug, array $decks, array $offered): array
    {
        $first = $this->firstActions($slug);
        $passed = false;

        return $this->walk($slug, $decks, static function (SessionDecision $row) use ($first, $offered, &$passed): bool {
            if (!$passed) {
                $passed = self::isTheDecision($row, $first);

                return false;
            }

            return self::isTheDecision($row, $offered);
        });
    }

    /** @return list<string> la première action de chaque ligne du scénario */
    private function firstActions(string $slug): array
    {
        $scenario = (new ScenarioReader())->read($this->scenarioFile($slug));

        return array_map(static fn (ScenarioLine $line): string => $line->actions[0], $scenario->lines);
    }

    private function scenarioFile(string $slug): string
    {
        $projectDir = static::getContainer()->getParameter('kernel.project_dir');
        \assert(\is_string($projectDir));

        return $projectDir . '/src/Plugin/Riftbound/Resources/Scenarios/' . $slug . '.json';
    }

    /**
     * La marche du coureur jusqu'à la première ligne de journal que `$wanted` retient, rendue avec le snapshot depuis
     * lequel le pas a été joué ; le premier scénario s'arrête à la Main Phase de Lux.
     *
     * @param array{string, string}|null       $decks
     * @param \Closure(SessionDecision): bool $wanted
     *
     * @return array{GameSession, GameSnapshot}
     */
    private function walk(string $slug, ?array $decks, \Closure $wanted): array
    {
        $game = $this->riftboundGame();
        null === $decks ? $this->importedDecks($game) : $this->importedDecks($game, $decks);
        $scenario = (new ScenarioReader())->read($this->scenarioFile($slug));
        $mounted = $this->service(ScenarioPositionMounter::class)->mount($scenario);
        $inputs = $this->service(DeclaredInputs::class);
        $play = new DeclaredPlay($mounted->random, [
            1 => $inputs->seatProfile(new DeclaredAnswers($scenario->opponentAnswers), 1),
        ]);
        $advance = self::getContainer()->get('riftbound.scenario.advance_session');
        \assert($advance instanceof RiftboundAdvanceSession);
        $journal = $this->service(ScenarioDecisionJournal::class);
        $read = 0;
        for ($i = 0; $i < self::DECISION_CEILING; ++$i) {
            $snapshot = $mounted->session->getSnapshots()->last();
            self::assertInstanceOf(GameSnapshot::class, $snapshot);
            if (self::SCENARIO === $slug && $this->awaitsMainPhase($snapshot, 0)) {
                return [$mounted->session, $snapshot];
            }
            self::assertNotNull($advance->advance($mounted->session, $play), 'the decision is reached');
            $rows = $journal->decisionsOf($mounted->session);
            foreach (\array_slice($rows, $read) as $row) {
                if ($wanted($row)) {
                    return [$mounted->session, $snapshot];
                }
            }
            $read = \count($rows);
        }

        self::fail(sprintf('The scenario %s never reaches the decision of seat 0.', $slug));
    }

    /**
     * `ScenarioRunner#la-decision-du-scenario` — la première ligne acceptée du siège 0 dont les alternatives offrent la
     * première action de chaque ligne.
     *
     * @param list<string> $first
     */
    private static function isTheDecision(SessionDecision $row, array $first): bool
    {
        $offered = array_map(
            static fn (array $alternative): mixed => $alternative['id'] ?? null,
            $row->getAlternatives(),
        );

        return 0 === $row->getSeatIndex()
            && DecisionOutcome::Accepted === $row->getOutcome()
            && [] === array_diff($first, $offered);
    }

    /**
     * La position gelée de la 3.5, montée sans liste (`from_state`), éventuellement retouchée : les listes Lux / Garen
     * dont elle est tirée sont posées sur ses sièges, ce que le contexte de jeu exige.
     *
     * @param (callable(array<string, mixed>&): void)|null $variant
     *
     * @return array{GameSession, GameSnapshot}
     */
    private function gateOnePosition(?callable $variant = null): array
    {
        [$lux, $garen] = $this->importedDecks($this->riftboundGame());
        $payload = json_decode((string) file_get_contents(self::GATE_ONE), true, 512, \JSON_THROW_ON_ERROR);
        \assert(\is_array($payload));
        if (null !== $variant) {
            $variant($payload['position']['from_state']['state']);
        }
        $path = sys_get_temp_dir() . '/chain-view-' . bin2hex(random_bytes(4));
        mkdir($path);
        $file = $path . '/terminal-sweep-gate-one-open.json';
        file_put_contents($file, json_encode($payload, \JSON_THROW_ON_ERROR));
        try {
            $scenario = (new ScenarioReader())->read($file);
        } finally {
            unlink($file);
            rmdir($path);
        }
        $session = $this->service(ScenarioPositionMounter::class)->mount($scenario)->session;
        $session->getSeat(0)?->setDeck($lux);
        $session->getSeat(1)?->setDeck($garen);
        $snapshot = $session->getSnapshots()->last();
        self::assertInstanceOf(GameSnapshot::class, $snapshot);

        return [$session, $snapshot];
    }

    private function mainPhaseOf(GameSession $session, int $seat): GameSnapshot
    {
        foreach ($session->getSnapshots() as $snapshot) {
            if ($snapshot->getSequence() > 0 && $this->awaitsMainPhase($snapshot, $seat)) {
                return $snapshot;
            }
        }

        self::fail(sprintf('No Main Phase of seat %d in the played session.', $seat));
    }

    private function awaitsMainPhase(GameSnapshot $snapshot, int $seat): bool
    {
        $board = self::board($snapshot);

        return $seat === $this->service(RiftboundTurnEngine::class)->awaitedSeat($board)
            && Phase::Main === $board->currentPhase()
            && $seat === $board->turnPlayerIndex()
            && $board->chainIsEmpty()
            && null === $board->showdown()
            && $board->pendingTriggers()->isEmpty()
            && [] === $board->seatsAwaitingMulligan()
            && !$board->isGameOver();
    }

    /** L'offre du siège traduite en vue, notée sur le plateau (les `ActionFeature`, comme le chemin d'une partie). */
    private function offer(GameSnapshot $snapshot, int $seat): MainPhaseView
    {
        $board = self::board($snapshot);
        $offers = $this->service(RiftboundSeatOffer::class);

        $offer = $offers->of($board, $seat);

        return $this->service(MainPhaseViewFactory::class)
            ->build($seat, $offers->legalActions($offer), $board, $offer['plays']);
    }

    /**
     * La factory, montée à la main pour que les copies passent par le compteur ; tout le reste vient du conteneur.
     */
    private function factory(): ChainViewFactory
    {
        $lookahead = $this->service(RiftboundLookahead::class);
        $this->copies ??= new \ArrayObject(['played' => 0]);
        $counted = new class ($lookahead, $this->copies) implements CopyAttempt {
            /** @param \ArrayObject<string, int> $copies */
            public function __construct(private readonly CopyAttempt $inner, private readonly \ArrayObject $copies)
            {
            }

            public function step(GameSession $session, Boardgame $board, int $seat, string $actionId): ?Boardgame
            {
                ++$this->copies['played'];

                return $this->inner->step($session, $board, $seat, $actionId);
            }

            public function attempt(GameSession $session, Boardgame $board, int $seat, string $actionId): Boardgame
            {
                ++$this->copies['played'];

                return $this->inner->attempt($session, $board, $seat, $actionId);
            }
        };
        $printed = $this->service(PrintedCharacteristics::class);
        $might = $this->service(UnitMight::class);
        $offers = $this->service(RiftboundSeatOffer::class);
        $evaluator = new StateEvaluator();

        return new ChainViewFactory(
            $this->contextFactory(),
            $evaluator,
            new ChainArrivals(
                $counted,
                $this->service(RiftboundSessionProjection::class),
                $this->beliefService(),
                $evaluator,
                new ChainLineCosts($might, $printed),
                $lookahead,
            ),
            new ChainGates(
                new TerminalSweep(
                    $counted,
                    $offers,
                    $printed,
                    $might,
                    new ResponseAudit(),
                    $this->service(CombatProcess::class),
                    $this->service(RiftboundEffectCompiler::class),
                ),
                $counted,
            ),
            $offers,
            $this->service(PlayStore::class),
            new RiftboundDeckListParser(),
        );
    }

    /**
     * @param \Closure(): ChainView $build
     */
    private function timed(string $label, \Closure $build): ChainView
    {
        $this->copies = new \ArrayObject(['played' => 0]);
        $started = hrtime(true);
        $view = $build();
        $elapsed = (hrtime(true) - $started) / 1e6;
        if ('1' === getenv('CHAIN_VIEW_DUMP')) {
            fwrite(\STDERR, sprintf(
                "\n[build] %s : %.0f ms, %d copies, %d options\n",
                $label,
                $elapsed,
                $this->copiesPlayed(),
                \count($view->options),
            ));
        }

        return $view;
    }

    private function dumpView(string $label, ChainView $view): void
    {
        if ('1' !== getenv('CHAIN_VIEW_DUMP')) {
            return;
        }
        $space = $view->space;
        $lines = [sprintf("\n[view] %s — |A(S)| %d, |D(S)| %d", $label, \count($space->all), \count($space->retained))];
        foreach ($view->options as $candidate) {
            $pertinence = $view->space->pertinence[$candidate->id()];
            $lines[] = sprintf(
                '  %s | arrivée %d termes | coût %s | features %d | pertinence %s',
                $candidate->id(),
                \count($candidate->arrival),
                json_encode($candidate->cost->toArray(), \JSON_THROW_ON_ERROR),
                \count($candidate->features),
                $pertinence->reason ?? (string) json_encode($pertinence->value),
            );
        }
        $lines[] = '  portes ' . json_encode($view->gates->toArray(), \JSON_THROW_ON_ERROR);
        $lines[] = '  versions ' . json_encode($view->versions->toArray(), \JSON_THROW_ON_ERROR);
        $lines[] = '  theta ' . (string) $view->deck->theta->reason . ' ; flexibility '
            . json_encode($view->state['flexibility']->value) . ' ; pressure '
            . json_encode([$view->state['pressure']->value, $view->state['pressure']->reason]);
        fwrite(\STDERR, implode("\n", $lines) . "\n");
    }

    /**
     * Le plateau de la décision — sous une graine de LECTURE quand la partie est déclarée (graine `null`), la stance
     * de `ChainViewFactory#graine` : un plateau à graine `null` ne se relit pas sans sa source déclarée.
     */
    private static function board(GameSnapshot $snapshot): Boardgame
    {
        $state = $snapshot->getState();
        $state['rngSeed'] ??= 0;

        return Boardgame::fromArray($state);
    }

    private function copiesPlayed(): int
    {
        return $this->copies['played'] ?? 0;
    }

    /** @return array{int, int, string} le compte de snapshots en base, le dernier rang, l'empreinte du dernier état */
    private function sessionPrint(GameSession $session): array
    {
        $repository = $this->service(GameSnapshotRepository::class);
        $rows = $repository->findBy(['session' => $session], ['sequence' => 'ASC']);
        $last = $session->getSnapshots()->last();
        self::assertInstanceOf(GameSnapshot::class, $last);

        return [
            \count($rows) * 1000 + $session->getSnapshots()->count(),
            $last->getSequence(),
            md5((string) json_encode($last->getState(), \JSON_THROW_ON_ERROR)),
        ];
    }

    /**
     * @template T of object
     *
     * @param class-string<T> $class
     *
     * @return T
     */
    private function service(string $class): object
    {
        $service = static::getContainer()->get($class);
        \assert($service instanceof $class);

        return $service;
    }
}
