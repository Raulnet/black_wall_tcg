<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Game\Decision\Evaluation;

use App\Core\Evaluation\Term;
use App\Core\Evaluation\TermStatus;
use App\Plugin\Riftbound\Ast\Index\Classification\CardClassification;
use App\Plugin\Riftbound\Ast\Index\Classification\ClassificationSection;
use App\Plugin\Riftbound\Ast\Index\Classification\ClassificationVersion;
use App\Plugin\Riftbound\Ast\Index\Classification\ReplaceablePower;
use App\Plugin\Riftbound\Game\Clock\ModeClock;
use App\Plugin\Riftbound\Game\Decision\Belief\Knowledge;
use App\Plugin\Riftbound\Game\Decision\Belief\PublicHistory;
use App\Plugin\Riftbound\Game\Decision\Belief\PublicStep;
use App\Plugin\Riftbound\Game\Decision\Chain\DecisionSpace;
use App\Plugin\Riftbound\Game\Decision\Chain\ResponseAuditResult;
use App\Plugin\Riftbound\Game\Decision\Chain\ResponseClass;
use App\Plugin\Riftbound\Game\Decision\Context\PlayGameContext;
use App\Plugin\Riftbound\Game\Decision\Evaluation\EvaluationInputs;
use App\Plugin\Riftbound\Game\Decision\Evaluation\EvaluationTerm;
use App\Plugin\Riftbound\Game\Decision\Evaluation\EvaluatorVersion;
use App\Plugin\Riftbound\Game\Decision\Evaluation\FlowWindow;
use App\Plugin\Riftbound\Game\Decision\Evaluation\HandQualityReader;
use App\Plugin\Riftbound\Game\Decision\Evaluation\PlanState;
use App\Plugin\Riftbound\Game\Decision\Evaluation\StateEvaluator;
use App\Plugin\Riftbound\Game\Decision\Evaluation\Theta;
use App\Plugin\Riftbound\Game\Decision\Information\InformationBox;
use App\Plugin\Riftbound\Game\Decision\Information\InformationBoxes;
use App\Plugin\Riftbound\Game\Decision\Information\InformationLevel;
use App\Plugin\Riftbound\Game\Decision\Playbook\DeckValues;
use App\Plugin\Riftbound\Game\Decision\Playbook\Index\DeckIndex;
use App\Plugin\Riftbound\Game\Decision\Playbook\Index\DeckIndexVersion;
use App\Plugin\Riftbound\Game\Decision\Projection\Projection;
use App\Plugin\Riftbound\Game\GameMode;
use App\Plugin\Riftbound\Game\ModeParameters;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundDeckComposition;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * **`StateEvaluator`** (task E3/2.10) — sur une fixture complète construite à la main (cinq tours, deux pas par tour,
 * une main servie au siège 0, une classification, un index de deck, `D(S)`, un audit et une fenêtre de tours clés) :
 * chaque cas d'{@see EvaluationTerm} a une clef, aucun terme mesuré n'est sans échelle, les absences disent leur
 * raison, et l'évaluateur s'appelle sans conteneur.
 */
final class StateEvaluatorTest extends TestCase
{
    private const SOURCE = __DIR__ . '/../../../../../../src/Plugin/Riftbound/Game/Decision/Evaluation/StateEvaluator.php';

    private const CARD = 'fixture-vanilla';

    public function testEveryCaseOfTheVocabularyHasAKeyOnACompleteFixture(): void
    {
        $terms = $this->evaluate($this->context(), $this->complete());

        self::assertGreaterThanOrEqual(\count(EvaluationTerm::cases()), \count($terms));
        foreach (EvaluationTerm::cases() as $case) {
            self::assertNotSame([], $this->keysOf($terms, $case), $case->value);
        }
    }

    public function testEveryCaseHasAKeyWithNoInputAtAll(): void
    {
        $context = new PlayGameContext(
            0,
            InformationBoxes::forPlay(),
            $this->decklist(),
            Knowledge::empty(),
            Projection::none(),
        );
        $terms = $this->evaluate($context, EvaluationInputs::none());

        foreach (EvaluationTerm::cases() as $case) {
            self::assertNotSame([], $this->keysOf($terms, $case), $case->value);
        }
    }

    public function testEachKeyIsTheNameOfItsTermAndNoMeasuredTermLacksAScale(): void
    {
        foreach ([EvaluationInputs::none(), $this->complete()] as $inputs) {
            foreach ($this->evaluate($this->context(), $inputs) as $name => $term) {
                self::assertSame($name, $term->name);
                if (TermStatus::Measured === $term->status) {
                    self::assertNotNull($term->scale, $name);
                    self::assertNotSame('', trim((string) $term->scale), $name);
                } else {
                    self::assertNotNull($term->reason, $name);
                }
            }
        }
    }

    public function testTheDeferredTermsSayTheStageThatWillFillThem(): void
    {
        $terms = $this->evaluate($this->context(), $this->complete());

        foreach (EvaluationTerm::cases() as $case) {
            if (null === $case->deferredTo()) {
                continue;
            }
            self::assertSame(TermStatus::Unavailable, $terms[$case->value]->status);
            self::assertSame('deferred_to:' . $case->deferredTo(), $terms[$case->value]->reason);
        }
        self::assertSame('deferred_to:E5', $terms['plan_damage']->reason);
        self::assertSame('deferred_to:E4', $terms['realisation_class']->reason);
        self::assertSame('deferred_to:E4', $terms['convertibility']->reason);
    }

    public function testWithoutTheArbiterTheDecisionTermsSayWhatTheyRequire(): void
    {
        $terms = $this->evaluate($this->context(), EvaluationInputs::none());

        self::assertSame('requires:decision_space', $terms['flexibility']->reason);
        self::assertSame('requires:response_audit', $terms['pressure']->reason);
        self::assertSame('requires:decision_space', $terms['alignment']->reason);
        self::assertArrayNotHasKey('rune_income:key_turns', $terms);
    }

    public function testFlexibilityIsTheSizeOfTheDecisionSpaceAndAlignmentStaysWithTheComparison(): void
    {
        $terms = $this->evaluate($this->context(), $this->complete());

        self::assertSame(TermStatus::Measured, $terms['flexibility']->status);
        self::assertSame(0, $terms['flexibility']->value);
        self::assertSame('options', $terms['flexibility']->scale);
        self::assertSame('requires:decision_space', $terms['alignment']->reason);
    }

    /** @return iterable<string, array{ResponseClass, ?string}> */
    public static function audits(): iterable
    {
        yield 'none: strong' => [ResponseClass::None, StateEvaluator::STRONG];
        yield 'limited: medium' => [ResponseClass::Limited, StateEvaluator::MEDIUM];
        yield 'open: weak' => [ResponseClass::Open, StateEvaluator::WEAK];
        yield 'uncertain: not read' => [ResponseClass::Uncertain, null];
    }

    #[DataProvider('audits')]
    public function testPressureReadsTheResponseAudit(ResponseClass $class, ?string $expected): void
    {
        $inputs = new EvaluationInputs(audit: new ResponseAuditResult($class, ['ready_runes']));
        $pressure = $this->evaluate($this->context(), $inputs)['pressure'];

        if (null === $expected) {
            self::assertSame(StateEvaluator::AUDIT_UNCERTAIN, $pressure->reason);

            return;
        }
        self::assertSame($expected, $pressure->value);
        self::assertSame('pressure_class', $pressure->scale);
    }

    public function testTheOpponentFlowsAreSuffixedAndTheKeyTurnsAreReadWhenGiven(): void
    {
        $terms = $this->evaluate($this->context(), $this->complete());

        foreach (['rune_income', 'cards_drawn', 'points_flow', 'might_placed'] as $flow) {
            self::assertArrayHasKey($flow . ':one_turn', $terms);
            self::assertArrayHasKey($flow . ':one_turn:opponent', $terms);
            self::assertArrayHasKey($flow . ':key_turns', $terms);
        }
        self::assertSame(TermStatus::Measured, $terms['cards_drawn:one_turn:opponent']->status);
        self::assertNotSame('not_read', $terms['inevitability:cards_drawn']->reason);
    }

    public function testWithoutAClassificationTheExpectedIncomeAvowsIt(): void
    {
        $terms = $this->evaluate($this->context(classified: false), EvaluationInputs::none());

        foreach (['', ':unverifiable', ':unclassified'] as $companion) {
            foreach (['', ':opponent'] as $suffix) {
                self::assertSame(
                    StateEvaluator::NO_CLASSIFICATION,
                    $terms['expected_income' . $companion . $suffix]->reason,
                );
            }
        }
        self::assertSame('0', $terms['rebuild_delay']->value, 'nothing removed is read without a classification');
    }

    public function testWithAClassificationTheExpectedIncomeAndTheRebuildDelayAreRead(): void
    {
        $inputs = new EvaluationInputs(removedCardIds: [self::CARD]);
        $terms = $this->evaluate($this->context(), $inputs);

        self::assertSame(TermStatus::Measured, $terms['expected_income']->status);
        self::assertSame(TermStatus::Measured, $terms['rebuild_delay']->status);
        self::assertSame(TermStatus::Measured, $terms['rebuild_delay:max']->status);
    }

    public function testTheHandIsReadFromTheSeatsOwnMaskedProjection(): void
    {
        $terms = $this->evaluate($this->context(), EvaluationInputs::none());

        self::assertSame(PlanState::NO_PLAY_SERVED, $terms['hand_quality']->reason);
        self::assertSame(PlanState::NO_PLAY_SERVED, $terms['card_status:' . self::CARD]->reason);
        self::assertSame(PlanState::NO_PLAY_SERVED, $terms['card_status:ogn-other']->reason);
        self::assertArrayNotHasKey('card_status', $terms);
    }

    public function testAnUncheckedHandIsNotRead(): void
    {
        $boxes = InformationBoxes::forPlay(InformationBox::PublicInformation, InformationBox::OwnDecklist);
        $terms = $this->evaluate($this->context(boxes: $boxes), EvaluationInputs::none());

        self::assertSame(HandQualityReader::HAND_NOT_VISIBLE, $terms['hand_quality']->reason);
        self::assertSame(HandQualityReader::HAND_NOT_VISIBLE, $terms['card_status']->reason);
        self::assertArrayNotHasKey('card_status:' . self::CARD, $terms);
    }

    public function testAProjectionWithoutTheHandSaysSo(): void
    {
        $terms = (new StateEvaluator())->evaluate(
            $this->context(),
            $this->history(withHand: false),
            ModeParameters::of(GameMode::Duel1v1),
            ModeClock::inert(),
        );

        self::assertSame(StateEvaluator::HAND_NOT_IN_CONTEXT, $terms['hand_quality']->reason);
        self::assertSame(StateEvaluator::HAND_NOT_IN_CONTEXT, $terms['card_status']->reason);
    }

    public function testItSaysItsVersionAndNeedsNoContainer(): void
    {
        self::assertSame(EvaluatorVersion::CURRENT, (new StateEvaluator())->version());
        self::assertNull((new \ReflectionClass(StateEvaluator::class))->getConstructor());
    }

    public function testItImportsNothingOfGameOutsideTheAllowedNamespaces(): void
    {
        preg_match_all('/^use ([^;]+);/m', (string) file_get_contents(self::SOURCE), $uses);
        $allowed = [
            'App\\Core\\Evaluation\\',
            'App\\Plugin\\Riftbound\\Game\\Decision\\',
            'App\\Plugin\\Riftbound\\Game\\ModeParameters',
            'App\\Plugin\\Riftbound\\Game\\Clock\\ModeClock',
            'App\\Plugin\\Riftbound\\Ast\\Index\\Classification\\',
        ];
        self::assertNotSame([], $uses[1]);
        foreach ($uses[1] as $use) {
            $ok = false;
            foreach ($allowed as $prefix) {
                $ok = $ok || str_starts_with($use, $prefix);
            }
            self::assertTrue($ok, $use);
        }
    }

    public function testNoNumericLiteral(): void
    {
        $source = str_replace('declare(strict_types=1);', '', (string) file_get_contents(self::SOURCE));
        $literals = [];
        foreach (token_get_all($source) as $token) {
            if (\is_array($token) && \in_array($token[0], [\T_LNUMBER, \T_DNUMBER], true)) {
                $literals[] = $token[1];
            }
        }

        self::assertSame([], $literals);
    }

    /**
     * @param array<string, Term> $terms
     *
     * @return list<string>
     */
    private function keysOf(array $terms, EvaluationTerm $case): array
    {
        return array_values(array_filter(
            array_keys($terms),
            static fn (string $name): bool => $name === $case->value
                || str_starts_with($name, $case->value . EvaluationTerm::SUFFIX_SEPARATOR),
        ));
    }

    /** @return array<string, Term> */
    private function evaluate(PlayGameContext $context, EvaluationInputs $inputs): array
    {
        return (new StateEvaluator())->evaluate(
            $context,
            $this->history(),
            ModeParameters::of(GameMode::Duel1v1),
            ModeClock::inert(),
            $inputs,
        );
    }

    private function complete(): EvaluationInputs
    {
        return new EvaluationInputs(
            removedCardIds: [self::CARD],
            space: new DecisionSpace([], [], Theta::unavailable(DeckValues::NOT_DERIVED), []),
            audit: new ResponseAuditResult(ResponseClass::None, ['ready_runes']),
            keyTurnsWindow: FlowWindow::keyTurns('fixture-play', [2, 6]),
        );
    }

    private function context(bool $classified = true, ?InformationBoxes $boxes = null): PlayGameContext
    {
        return new PlayGameContext(
            0,
            $boxes ?? InformationBoxes::fromLevel(InformationLevel::One, true),
            $this->decklist(),
            Knowledge::empty(),
            Projection::none(),
            deckIndex: $this->deckIndex(),
            classification: $classified ? $this->classification() : null,
        );
    }

    private function decklist(): RiftboundDeckComposition
    {
        return new RiftboundDeckComposition([], 39, ['fury' => 12], 12);
    }

    /** Cinq tours de deux pas, le siège 0 joue les tours impairs ; la main du siège 0 servie à chaque pas. */
    private function history(bool $withHand = true): PublicHistory
    {
        $steps = [];
        foreach (range(0, 9) as $rank) {
            $turn = intdiv($rank, 2) + 1;
            $steps[] = new PublicStep($rank, [
                'turn' => ['n' => $turn, 'player' => ($turn + 1) % 2, 'phase' => 'main'],
                'battlefields' => [],
                'seats' => [
                    $this->seat(0, intdiv($rank, 2) + 2, 4, intdiv($rank, 4), $withHand),
                    $this->seat(1, intdiv($rank, 3) + 2, 5, intdiv($rank, 5), false),
                ],
            ]);
        }

        return new PublicHistory(0, $steps);
    }

    /** @return array<string, mixed> */
    private function seat(int $index, int $runes, int $hand, int $points, bool $withHand): array
    {
        $runeCards = [];
        for ($n = 0; $n < $runes; ++$n) {
            $runeCards[] = ['cardId' => 'ogn-rune', 'instanceId' => sprintf('r%d.%d', $index, $n), 'exhausted' => false];
        }

        return [
            'index' => $index,
            'points' => $points,
            'handCount' => $hand,
            'hand' => $withHand ? [
                ['cardId' => self::CARD, 'instanceId' => 'h1'],
                ['cardId' => self::CARD, 'instanceId' => 'h2'],
                ['cardId' => 'ogn-other', 'instanceId' => 'h3'],
            ] : null,
            'runes' => $runeCards,
            'permanents' => [[
                'cardId' => self::CARD,
                'instanceId' => sprintf('u%d', $index),
                'types' => ['unit'],
                'might' => 3,
            ]],
        ];
    }

    private function classification(): ClassificationSection
    {
        $card = new CardClassification(self::CARD, 'FIX-001/001', 2, null, 3, [], [], ReplaceablePower::CheapBody, null);
        $content = ['cards' => [self::CARD => $card->jsonSerialize()], 'unclassified' => [self::CARD]];
        $section = ['version' => (string) ClassificationVersion::fromSection('1.3', $content)] + $content;

        return ClassificationSection::fromArray($section, '1.3');
    }

    private function deckIndex(): DeckIndex
    {
        return new DeckIndex(
            'fixture',
            new DeckIndexVersion(
                'sha256:' . str_repeat('cd', 32),
                new ClassificationVersion('1.3', 'sha256:' . str_repeat('ab', 32)),
            ),
            [self::CARD => []],
            [],
            [],
            [],
        );
    }
}
