<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Game\Decision\MainPhase;

use App\Core\Evaluation\Term;
use App\Plugin\Riftbound\Game\Decision\Chain\ChainDecision;
use App\Plugin\Riftbound\Game\Decision\Chain\ChainView;
use App\Plugin\Riftbound\Game\Decision\Chain\ComparisonStage;
use App\Plugin\Riftbound\Game\Decision\Chain\DecisionDraw;
use App\Plugin\Riftbound\Game\Decision\Chain\DecisionSpace;
use App\Plugin\Riftbound\Game\Decision\Chain\DecisionVersions;
use App\Plugin\Riftbound\Game\Decision\Chain\Gate;
use App\Plugin\Riftbound\Game\Decision\Chain\GateResult;
use App\Plugin\Riftbound\Game\Decision\Chain\GateResults;
use App\Plugin\Riftbound\Game\Decision\Chain\LegalityResult;
use App\Plugin\Riftbound\Game\Decision\Chain\LineCostDimension;
use App\Plugin\Riftbound\Game\Decision\Chain\LineCostVector;
use App\Plugin\Riftbound\Game\Decision\Chain\Option;
use App\Plugin\Riftbound\Game\Decision\Chain\OptionCandidate;
use App\Plugin\Riftbound\Game\Decision\Chain\OptionGroup;
use App\Plugin\Riftbound\Game\Decision\Chain\ResponseAuditResult;
use App\Plugin\Riftbound\Game\Decision\Chain\ResponseClass;
use App\Plugin\Riftbound\Game\Decision\Chain\SweepGoal;
use App\Plugin\Riftbound\Game\Decision\Chain\SweepResult;
use App\Plugin\Riftbound\Game\Decision\Chain\Tiebreak;
use App\Plugin\Riftbound\Game\Decision\Evaluation\PertinenceScale;
use App\Plugin\Riftbound\Game\Decision\Evaluation\Theta;
use App\Plugin\Riftbound\Game\Decision\MainPhase\ChainMainPhasePolicy;
use App\Plugin\Riftbound\Game\Decision\MainPhase\MainPhaseActionKind;
use App\Plugin\Riftbound\Game\Decision\MainPhase\MainPhasePolicyCatalog;
use App\Plugin\Riftbound\Game\Decision\MainPhase\MainPhaseView;
use App\Plugin\Riftbound\Game\Decision\MainPhase\OfferedAction;
use App\Plugin\Riftbound\Game\Decision\Playbook\DeckValues;
use App\Plugin\Riftbound\Game\Decision\Scoring\ActionFeature;
use App\Plugin\Riftbound\Game\Decision\Scoring\SeatWeights;
use App\Plugin\Riftbound\Game\Random\DeclaredRandomOperations;
use App\Plugin\Riftbound\Game\RefusalCode;
use PHPUnit\Framework\TestCase;

/**
 * E3/2.18 — `ChainMainPhasePolicy.php#regle` : une porte qui tranche court-circuite la comparaison, une porte 3
 * refusée écarte l'option de son premier pas, une vue en aveux rend une décision et une trace complète, `D(S)` vide
 * sans porte est un repli dit ; le nom, `explain()`, la frontière des imports, et l'absence du catalogue (3.7).
 */
final class ChainMainPhasePolicyTest extends TestCase
{
    private const SOURCES = __DIR__ . '/../../../../../../src/Plugin/Riftbound/Game/Decision';

    public function testTheNameIsChainAndTheProfile(): void
    {
        self::assertSame('chain:uniform', self::policy()->name());
        self::assertSame('chain:aggro', (new ChainMainPhasePolicy('aggro', self::spy()))->name());
    }

    public function testAnUnnamedProfileIsRefused(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new ChainMainPhasePolicy(' ', self::spy());
    }

    public function testChooseSaysTheChainIsPlayedByTheArbiter(): void
    {
        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage('ChainViewFactory');

        self::policy()->choose(new MainPhaseView(0, []));
    }

    /** Porte 1 trouvée et acceptée : aucun étage ne parle, le recours n'est jamais appelé ; l'audit ouvert est dit. */
    public function testAForcedWinShortCircuitsTheComparison(): void
    {
        $tiebreak = self::spy();
        $gates = new GateResults([
            GateResult::spoke(Gate::ForcedWin, SweepResult::found(SweepGoal::OwnPoint, ['move:b', 'pass'])),
            GateResult::silent(Gate::LossToPrevent),
            GateResult::spoke(Gate::LegalityAndArithmetic, LegalityResult::accepted()),
            GateResult::spoke(Gate::ResponseAudit, new ResponseAuditResult(ResponseClass::Open, [])),
        ]);
        $decision = (new ChainMainPhasePolicy(SeatWeights::UNIFORM, $tiebreak))->decide(self::view(gates: $gates));

        self::assertSame([], $tiebreak->calls);
        self::assertSame('move:b', $decision->actionId);
        self::assertSame(Gate::ForcedWin->value, $decision->decidedBy());
        self::assertSame(ResponseClass::Open, $decision->responseAudit());
        self::assertSame(array_fill(0, 6, 'silent'), array_column($decision->toArray()['stages'], 'status'));
    }

    /** Porte 2 trouvée : la parade est jouée. */
    public function testALossToPreventPlaysTheParry(): void
    {
        $gates = new GateResults([
            GateResult::spoke(Gate::ForcedWin, SweepResult::notFound(SweepGoal::OwnPoint, SweepResult::REASON_NOT_ACTIVE)),
            GateResult::spoke(Gate::LossToPrevent, SweepResult::found(SweepGoal::OpponentPoint, ['play:a:1'])),
            GateResult::spoke(Gate::LegalityAndArithmetic, LegalityResult::accepted()),
            GateResult::spoke(Gate::ResponseAudit, new ResponseAuditResult(ResponseClass::None, [])),
        ]);
        $decision = self::policy()->decide(self::view(gates: $gates));

        self::assertSame('play:a:1', $decision->actionId);
        self::assertSame(Gate::LossToPrevent->value, $decision->decidedBy());
    }

    /** Porte 3 refusée : l'option du premier pas sort de l'espace, la comparaison se fait sur le reste. */
    public function testARefusedReplayDiscardsTheOptionOfItsFirstStep(): void
    {
        $gates = new GateResults([
            GateResult::spoke(Gate::ForcedWin, SweepResult::found(SweepGoal::OwnPoint, ['play:a:2', 'move:b'])),
            GateResult::silent(Gate::LossToPrevent),
            GateResult::spoke(
                Gate::LegalityAndArithmetic,
                LegalityResult::refused(RefusalCode::ActionNotOffered, '473.1.b'),
            ),
            GateResult::silent(Gate::ResponseAudit),
        ]);
        $decision = self::policy()->decide(self::view(gates: $gates));

        self::assertSame([self::group('a')->id()], $decision->discarded);
        self::assertNotContains(self::group('a')->id(), $decision->toArray()['space']['all']);
        self::assertSame('move:b', $decision->actionId);
        self::assertNull($decision->responseAudit());
    }

    /**
     * Tout en aveu (θ indisponible, valeurs du deck non dérivées), sans graine : la chaîne tranche quand même, la trace
     * a ses six étages, et l'option retenue se joue par son représentant.
     */
    public function testAnAvowedViewDecidesWithACompleteTrace(): void
    {
        $policy = new ChainMainPhasePolicy(
            SeatWeights::UNIFORM,
            new DecisionDraw(new DeclaredRandomOperations([], [], [])),
        );
        $decision = $policy->decide(self::view(seed: null));
        $trace = $decision->toArray();

        self::assertFalse($decision->isFallback());
        self::assertSame('play:a:1', $decision->actionId);
        self::assertSame(
            array_map(static fn (ComparisonStage $stage): string => $stage->value, ComparisonStage::cases()),
            array_column($trace['stages'], 'stage'),
        );
        self::assertSame(ComparisonStage::Draw->value, $decision->decidedBy());
        self::assertSame(DecisionDraw::FIRST_WITHOUT_SEED, $trace['stages'][5]['reason']);
        self::assertSame(self::group('a')->id(), $trace['chosen']);
        self::assertFalse($trace['space']['theta_applied']);
        self::assertNull($trace['draw_operation']);
        self::assertNull($trace['fallback']);
    }

    /** Le Pass retenu rend `null` : finir la phase. */
    public function testThePassChosenEndsThePhase(): void
    {
        $decision = self::policy()->decide(self::view(groups: [OptionGroup::pass(), self::group('a')]));

        self::assertNull($decision->actionId);
        self::assertFalse($decision->isFallback());
    }

    /** `D(S)` vide sans porte : le repli, dit — ni exception, ni choix. */
    public function testAnEmptySpaceWithoutGateIsAFallbackSaid(): void
    {
        $tiebreak = self::spy();
        $decision = (new ChainMainPhasePolicy(SeatWeights::UNIFORM, $tiebreak))->decide(self::view(retainNone: true));

        self::assertTrue($decision->isFallback());
        self::assertNull($decision->actionId);
        self::assertNull($decision->trace);
        self::assertSame(ChainDecision::FALLBACK, $decision->decidedBy());
        self::assertSame(ChainDecision::CRITICAL_SPACE, $decision->toArray()['fallback']);
        self::assertSame(0, $decision->toArray()['space']['flexibility']);
        self::assertSame([], $tiebreak->calls);
    }

    public function testTheWeightsOfAnotherProfileAreRefused(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('chain:aggro');

        (new ChainMainPhasePolicy('aggro', self::spy()))->decide(self::view());
    }

    public function testAnActionOutsideTheOfferIsRefused(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('does not carry');

        self::policy()->decide(self::view(offer: []));
    }

    /** `explain()` rend la décision en tableau, les mêmes clefs sous les deux formes. */
    public function testExplainIsAnArrayWithTheSameKeysForBothForms(): void
    {
        $policy = self::policy();
        $decided = $policy->explain($policy->decide(self::view()));
        $fallback = $policy->explain($policy->decide(self::view(retainNone: true)));
        $keys = [
            'action_id', 'chosen', 'decided_by', 'discarded', 'draw_operation', 'excluded', 'fallback', 'gates',
            'response_audit', 'space', 'stages',
        ];

        self::assertSame($keys, array_keys($decided));
        self::assertSame($keys, array_keys($fallback));
        self::assertSame('draw', $decided['decided_by']);
        self::assertSame('fallback', $fallback['decided_by']);
    }

    /** La frontière : rien de `Game\` hors `Game\Decision\`, pour la politique et ce qu'elle rend. */
    public function testThePolicyImportsNothingOfTheGameOutsideDecision(): void
    {
        foreach (['MainPhase/ChainMainPhasePolicy.php', 'Chain/ChainDecision.php'] as $file) {
            $source = (string) file_get_contents(self::SOURCES . '/' . $file);
            preg_match_all('/^use\s+([^;]+);/m', $source, $uses);
            foreach ($uses[1] as $use) {
                if (str_starts_with($use, 'App\\Plugin\\Riftbound\\Game\\')) {
                    self::assertStringStartsWith('App\\Plugin\\Riftbound\\Game\\Decision\\', $use, $file);
                }
            }
        }
    }

    /** Hors du catalogue : `chain:{profil}` se résout par son préfixe dans le résolveur (3.7), pas ici. */
    public function testTheCatalogDoesNotOfferTheChainYet(): void
    {
        $catalog = new MainPhasePolicyCatalog();

        self::assertNull($catalog->fromName('chain:uniform'));
        self::assertSame([], array_filter($catalog->names(), static fn (string $n): bool => str_starts_with($n, 'chain:')));
    }

    private static function policy(): ChainMainPhasePolicy
    {
        return new ChainMainPhasePolicy(SeatWeights::UNIFORM, self::spy());
    }

    /** Un recours qui rend la première clef et retient ses appels. */
    private static function spy(): RecordingTiebreak
    {
        return new RecordingTiebreak();
    }

    private static function group(string $letter): OptionGroup
    {
        return OptionGroup::playStep('play_' . $letter, 'step_' . $letter);
    }

    /** Les actions d'une option : deux formes pour `a` (le représentant est la première), une sinon. */
    private static function option(OptionGroup $group): Option
    {
        if ($group->equals(OptionGroup::pass())) {
            return new Option($group, ['pass']);
        }

        return $group->equals(self::group('a'))
            ? new Option($group, ['play:a:1', 'play:a:2'])
            : new Option($group, ['move:b']);
    }

    /**
     * @param list<OptionGroup>|null  $groups
     * @param list<OfferedAction>|null $offer
     */
    private static function view(
        ?GateResults $gates = null,
        ?int $seed = 7,
        ?array $groups = null,
        bool $retainNone = false,
        ?array $offer = null,
    ): ChainView {
        $options = array_map(self::option(...), $groups ?? [self::group('a'), self::group('b')]);
        $pertinence = [];
        foreach ($options as $option) {
            $pertinence[$option->group->id()] = $retainNone
                ? Term::measured('pertinence', 1, PertinenceScale::PROVISIONAL)
                : Term::unavailable('pertinence', 'importance_classes_not_derived');
        }
        $theta = $retainNone
            ? Theta::fromTerm(
                Term::measured('theta', 5, PertinenceScale::PROVISIONAL),
                PertinenceScale::provisional()->withBounds(['marginal' => 3, 'relevant' => 5, 'highly_relevant' => 8]),
            )
            : Theta::unavailable(DeckValues::NOT_DERIVED);

        return new ChainView(
            new MainPhaseView(0, $offer ?? self::offer()),
            array_map(self::candidate(...), $options),
            ['points' => Term::measured('points', 2, 'difference')],
            new DecisionSpace($options, $retainNone ? [] : $options, $theta, $pertinence),
            $gates ?? self::silentGates(),
            DeckValues::notDerived(),
            SeatWeights::uniform(),
            $seed,
            4,
            new DecisionVersions('1', '1', null, [], null, null, $seed, []),
            null,
            [],
        );
    }

    /** @return list<OfferedAction> */
    private static function offer(): array
    {
        return [
            new OfferedAction('pass', MainPhaseActionKind::Pass, '305'),
            new OfferedAction('play:a:1', MainPhaseActionKind::Play, '411.1'),
            new OfferedAction('play:a:2', MainPhaseActionKind::Play, '411.1'),
            new OfferedAction('move:b', MainPhaseActionKind::Move, '411.1'),
        ];
    }

    private static function candidate(Option $option): OptionCandidate
    {
        $cost = [];
        foreach (LineCostDimension::cases() as $dimension) {
            $cost[$dimension->value] = 0;
        }

        return new OptionCandidate(
            $option,
            ['points' => Term::measured('points', 2, 'difference')],
            LineCostVector::fromArray($cost),
            [ActionFeature::Might->value => 1.0],
        );
    }

    private static function silentGates(): GateResults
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

/** Le recours des tests : la première clef, et la liste de ses appels — vide quand une porte a tranché. */
final class RecordingTiebreak implements Tiebreak
{
    /** @var list<list<string>> */
    public array $calls = [];

    public function mode(int $decisionNumber): ?string
    {
        return null;
    }

    public function pick(array $remainingKeys, int $decisionNumber): string
    {
        $this->calls[] = $remainingKeys;

        return (string) reset($remainingKeys);
    }
}
