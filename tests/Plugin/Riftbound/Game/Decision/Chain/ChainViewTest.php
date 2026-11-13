<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Game\Decision\Chain;

use App\Core\Evaluation\Term;
use App\Plugin\Riftbound\Game\Decision\Chain\ChainView;
use App\Plugin\Riftbound\Game\Decision\Chain\DecisionSpace;
use App\Plugin\Riftbound\Game\Decision\Chain\DecisionVersions;
use App\Plugin\Riftbound\Game\Decision\Chain\Gate;
use App\Plugin\Riftbound\Game\Decision\Chain\GateResult;
use App\Plugin\Riftbound\Game\Decision\Chain\GateResults;
use App\Plugin\Riftbound\Game\Decision\Chain\LineCostDimension;
use App\Plugin\Riftbound\Game\Decision\Chain\LineCostVector;
use App\Plugin\Riftbound\Game\Decision\Chain\Option;
use App\Plugin\Riftbound\Game\Decision\Chain\OptionCandidate;
use App\Plugin\Riftbound\Game\Decision\Chain\OptionGroup;
use App\Plugin\Riftbound\Game\Decision\Chain\SweepGoal;
use App\Plugin\Riftbound\Game\Decision\Chain\SweepResult;
use App\Plugin\Riftbound\Game\Decision\Evaluation\Theta;
use App\Plugin\Riftbound\Game\Decision\MainPhase\MainPhaseView;
use App\Plugin\Riftbound\Game\Decision\Playbook\DeckValues;
use App\Plugin\Riftbound\Game\Decision\Scoring\ActionFeature;
use App\Plugin\Riftbound\Game\Decision\Scoring\SeatWeights;
use App\Plugin\Riftbound\Game\Decision\Scoring\StateReading;
use PHPUnit\Framework\TestCase;

/**
 * Task E3/1.16 — `ChainView` et `OptionCandidate`, ce que la politique de la chaîne lit (guideline §7.5, ADR 0065,
 * ⚖️ E3-5). Une vue porte et refuse ce qui se contredit ; l'isolation (aucun objet du moteur, aucun service) est
 * tenue par `PolicyViewIsolationTest`, la frontière du dossier et l'absence de littéral numérique par `OptionTest`.
 */
final class ChainViewTest extends TestCase
{
    public function testAViewCarriesWhatItIsGiven(): void
    {
        $view = self::view();

        self::assertCount(2, $view->options);
        self::assertSame(['attack'], $view->servedPlays);
        self::assertSame('attack', $view->activePlay);
        self::assertSame(7, $view->seed);
        self::assertSame(3, $view->decisionNumber);
        self::assertSame('best_score:uniform', $view->weights->decidedBy());
    }

    /** Un scénario se joue sans graine (⚖️ E3-7) ; aucun Play servi, aucun Play actif (⚖️ E3-5). */
    public function testANullSeedAndNoServedPlayAreAccepted(): void
    {
        $view = self::view(seed: null, activePlay: null, servedPlays: []);

        self::assertNull($view->seed);
        self::assertNull($view->activePlay);
    }

    public function testTheFirstDecisionIsRankZero(): void
    {
        self::assertSame(0, self::view(decisionNumber: 0)->decisionNumber);
    }

    public function testCandidateReturnsTheOptionOfAGroup(): void
    {
        $attack = OptionGroup::playStep('attack', 'force_combat')->id();

        self::assertSame($attack, self::view()->candidate($attack)->option->group->id());
        self::assertSame(['play:charm:1:a', 'play:charm:2:a'], self::view()->candidate($attack)->option->actionIds);
    }

    public function testCandidateRefusesAnUnknownGroup(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('No option of this view is grouped as');

        self::view()->candidate(OptionGroup::playStep('control', 'clear_battlefield')->id());
    }

    /** Une option de `A(S)` sans candidate : la politique ne pourrait pas la comparer. */
    public function testAnOptionWithoutCandidateIsRefused(): void
    {
        [$pass] = self::options();
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('not offered [], without candidate [["play_step"');

        self::view(candidates: [self::candidate($pass)]);
    }

    /** Une candidate hors de `A(S)` : une option que l'offre ne fait pas. */
    public function testACandidateOutsideTheSpaceIsRefused(): void
    {
        $control = new Option(OptionGroup::playStep('control', 'clear_battlefield'), ['play:charm:1:b']);
        $candidates = array_map(self::candidate(...), [...self::options(), $control]);
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('not offered [["play_step",{"play":"control"');

        self::view(candidates: $candidates);
    }

    public function testARepeatedCandidateIsRefused(): void
    {
        [$pass, $attack] = self::options();
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('An option has one candidate');

        self::view(candidates: array_map(self::candidate(...), [$pass, $attack, $attack]));
    }

    public function testAnActivePlayOutsideTheServedPlaysIsRefused(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('"control" given, "attack" expected');

        self::view(activePlay: 'control', servedPlays: ['attack']);
    }

    /** ⚖️ E3-5 — le Play actif est le premier des Plays servis, pas l'un d'eux. */
    public function testAnActivePlayThatIsNotTheFirstServedIsRefused(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('"control" given, "attack" expected');

        self::view(activePlay: 'control', servedPlays: ['attack', 'control']);
    }

    public function testServedPlaysWithoutActivePlayAreRefused(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('"none" given, "attack" expected');

        self::view(activePlay: null, servedPlays: ['attack']);
    }

    public function testANegativeDecisionNumberIsRefused(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('never negative');

        self::view(decisionNumber: -1);
    }

    public function testAStateTermOutsideTheVocabularyIsRefused(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('"board_value" is not one');

        self::view(state: ['board_value' => Term::measured('board_value', 1, 'difference')]);
    }

    /**
     * E3/3.6.1 — une lecture d'état sous son nom nu se refuse : `points` n'est pas une `ActionFeature`, et une lecture
     * d'arrivée se clefe `state:points` (`OptionCandidate#etage-4`). `might` nu reste accepté, c'est la feature
     * d'action.
     */
    public function testABareStateReadingIsRefused(): void
    {
        [$pass] = self::options();
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage(StateReading::Points->value . ' is neither');

        new OptionCandidate($pass, [], self::cost(), [
            ActionFeature::Might->value => 1.0,
            StateReading::Points->value => 1.0,
        ]);
    }

    /** Le vecteur de l'étage 4 : `ActionFeature` et `StateReading` d'arrivée (`state:*`), et rien d'autre. */
    public function testAFeatureOutsideBothVocabulariesIsRefused(): void
    {
        [$pass] = self::options();
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('board_value is neither');

        new OptionCandidate($pass, [], self::cost(), [ActionFeature::Might->value => 1.0, 'board_value' => 1.0]);
    }

    public function testBothVocabulariesAreAccepted(): void
    {
        [$pass] = self::options();
        $features = [
            ActionFeature::EnergyCost->value => 2.0,
            StateReading::BattlefieldDeployedGear->arrivalKey() => 1.0,
            StateReading::Points->arrivalKey() => 1.0,
            StateReading::Might->arrivalKey() => 1.0,
        ];

        self::assertSame($features, (new OptionCandidate($pass, [], self::cost(), $features))->features);
    }

    /** Les termes d'arrivée sont clefés comme l'évaluateur les rend : un nom du vocabulaire, son lieu en suffixe. */
    public function testArrivalTermsAreKeyedByEvaluationTermWithAQualifier(): void
    {
        [$pass] = self::options();
        $arrival = [
            'battlefield_might:0' => Term::measured('battlefield_might:0', 2, 'difference'),
            'points' => Term::unavailable('points', 'not_read'),
        ];

        self::assertSame($arrival, (new OptionCandidate($pass, $arrival, self::cost(), []))->arrival);
    }

    public function testAnArrivalTermOutsideTheVocabularyIsRefused(): void
    {
        [$pass] = self::options();
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('An arrival term is keyed by an EvaluationTerm');

        new OptionCandidate($pass, ['board:0' => Term::measured('board:0', 1, 'difference')], self::cost(), []);
    }

    public function testAnArrivalValueThatIsNotATermIsRefused(): void
    {
        [$pass] = self::options();
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('The arrival term "points" is not a Term.');

        /** @phpstan-ignore argument.type */
        new OptionCandidate($pass, ['points' => 1], self::cost(), []);
    }

    /** Une vue complète, pour `PolicyViewIsolationTest`, qui la parcourt récursivement. */
    public static function aView(): ChainView
    {
        return self::view();
    }

    /**
     * @param list<OptionCandidate>|null $candidates
     * @param array<string, Term>|null   $state
     * @param list<string>               $servedPlays
     */
    private static function view(
        ?array $candidates = null,
        ?array $state = null,
        ?int $seed = 7,
        int $decisionNumber = 3,
        ?string $activePlay = 'attack',
        array $servedPlays = ['attack'],
    ): ChainView {
        $options = self::options();

        return new ChainView(
            new MainPhaseView(0, []),
            $candidates ?? array_map(self::candidate(...), $options),
            $state ?? ['points' => Term::measured('points', 1, 'difference')],
            self::space($options),
            self::gates(),
            DeckValues::notDerived(),
            SeatWeights::uniform(),
            $seed,
            $decisionNumber,
            new DecisionVersions('1', '1', null, [], null, null, $seed, []),
            $activePlay,
            $servedPlays,
        );
    }

    /** @return list<Option> */
    private static function options(): array
    {
        return [
            new Option(OptionGroup::pass(), ['pass']),
            new Option(OptionGroup::playStep('attack', 'force_combat'), ['play:charm:1:a', 'play:charm:2:a']),
        ];
    }

    private static function candidate(Option $option): OptionCandidate
    {
        return new OptionCandidate(
            $option,
            ['points' => Term::measured('points', 1, 'difference')],
            self::cost(),
            [StateReading::Points->arrivalKey() => 1.0],
        );
    }

    private static function cost(): LineCostVector
    {
        $data = [];
        foreach (LineCostDimension::cases() as $dimension) {
            $data[$dimension->value] = null;
        }

        return LineCostVector::fromArray($data);
    }

    /** @param list<Option> $options */
    private static function space(array $options): DecisionSpace
    {
        $pertinence = [];
        foreach ($options as $option) {
            $pertinence[$option->group->id()] = Term::unavailable('pertinence', 'importance_classes_not_derived');
        }

        return new DecisionSpace($options, $options, Theta::unavailable(DeckValues::NOT_DERIVED), $pertinence);
    }

    private static function gates(): GateResults
    {
        return new GateResults([
            GateResult::spoke(Gate::ForcedWin, SweepResult::notFound(SweepGoal::OwnPoint, SweepResult::REASON_NOT_ACTIVE)),
            GateResult::spoke(
                Gate::LossToPrevent,
                SweepResult::notFound(SweepGoal::OpponentPoint, SweepResult::REASON_NO_GOAL_ACTION),
            ),
            GateResult::silent(Gate::LegalityAndArithmetic),
            GateResult::silent(Gate::ResponseAudit),
        ]);
    }
}
