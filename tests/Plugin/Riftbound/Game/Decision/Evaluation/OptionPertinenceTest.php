<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Game\Decision\Evaluation;

use App\Core\Evaluation\Term;
use App\Core\Evaluation\TermStatus;
use App\Plugin\Riftbound\Game\Decision\Evaluation\ChangeDirection;
use App\Plugin\Riftbound\Game\Decision\Evaluation\ImportanceClass;
use App\Plugin\Riftbound\Game\Decision\Evaluation\ImportanceClasses;
use App\Plugin\Riftbound\Game\Decision\Evaluation\OptionPertinence;
use App\Plugin\Riftbound\Game\Decision\Evaluation\PertinenceBand;
use App\Plugin\Riftbound\Game\Decision\Evaluation\PertinenceScale;
use App\Plugin\Riftbound\Game\Decision\Evaluation\TermChange;
use App\Plugin\Riftbound\Game\Decision\Playbook\DeckPlaybookLoader;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * La pertinence d'une option (task E3/2.11) : la classe la plus haute qui change décide, en bandes, et le niveau est
 * la borne basse de la bande. Les classes et les bornes ci-dessous sont des FIXTURES, jamais celles du jeu.
 */
final class OptionPertinenceTest extends TestCase
{
    private const DECKS = __DIR__ . '/../../../../../../src/Plugin/Riftbound/Resources/Decks';

    private const DIR = __DIR__ . '/../../../../../../src/Plugin/Riftbound/Game/Decision/Evaluation/';

    /** Des bornes de fixture : non pertinent 0-2, marginal 3-4, pertinent 5-7, très pertinent 8-10. */
    private const FIXTURE_BOUNDS = ['marginal' => 3, 'relevant' => 5, 'highly_relevant' => 8];

    private const NEW_FILES = [
        'ChangeDirection.php', 'ImportanceClass.php', 'ImportanceClasses.php', 'OptionPertinence.php', 'TermChange.php',
    ];

    public function testAnImprovementOnAHighTermIsHighlyRelevant(): void
    {
        $read = $this->read(['points' => $this->stock('points', 2)], ['points' => $this->stock('points', 1)]);

        self::assertSame(8, $read['pertinence']->value);
        self::assertSame(PertinenceScale::PROVISIONAL, $read['pertinence']->scale);
        self::assertSame(PertinenceBand::HighlyRelevant, $this->scale()->bandOf((int) $read['pertinence']->value));
        self::assertSame('points', $read['pertinence:decisive']->value);
        self::assertSame(0, $read['pertinence:ignored']->value);
    }

    public function testAnImprovementOnAMediumTermAloneIsRelevant(): void
    {
        $read = $this->read(
            ['hand_quality' => $this->classed('hand_quality', 'high', 'hand_quality_class')],
            ['hand_quality' => $this->classed('hand_quality', 'medium', 'hand_quality_class')],
        );

        self::assertSame(5, $read['pertinence']->value);
        self::assertSame('hand_quality', $read['pertinence:decisive']->value);
    }

    public function testAnImprovementOnALowTermAloneStaysMarginal(): void
    {
        $read = $this->read(
            ['rune_income:one_turn' => $this->classed('rune_income:one_turn', 'accelerating', 'flow_class')],
            ['rune_income:one_turn' => $this->classed('rune_income:one_turn', 'stable', 'flow_class')],
        );

        self::assertSame(3, $read['pertinence']->value);
        self::assertSame('rune_income:one_turn', $read['pertinence:decisive']->value);
    }

    public function testADegradationOnAHighTermIsIrrelevant(): void
    {
        $read = $this->read(
            ['battlefield_might:0' => $this->stock('battlefield_might:0', -1)],
            ['battlefield_might:0' => $this->stock('battlefield_might:0', 2)],
        );

        self::assertSame(0, $read['pertinence']->value);
        self::assertSame(PertinenceBand::Irrelevant, $this->scale()->bandOf((int) $read['pertinence']->value));
        self::assertSame('battlefield_might:0', $read['pertinence:decisive']->value);
    }

    public function testNothingChangingIsMarginalAndNamesNoDecisiveTerm(): void
    {
        $same = ['points' => $this->stock('points', 1), 'might' => $this->stock('might', 4)];
        $read = $this->read($same, $same);

        self::assertSame(3, $read['pertinence']->value);
        self::assertSame(TermStatus::Unavailable, $read['pertinence:decisive']->status);
        self::assertSame(OptionPertinence::NO_CHANGE, $read['pertinence:decisive']->reason);
    }

    /** Une dégradation `medium` sous une amélioration `high` ne compte plus, et l'inverse. */
    public function testMixedChangesAreDecidedByTheHighestClassThatChanges(): void
    {
        $handUp = ['hand_quality' => $this->classed('hand_quality', 'high', 'hand_quality_class')];
        $handDown = ['hand_quality' => $this->classed('hand_quality', 'low', 'hand_quality_class')];
        $handThen = ['hand_quality' => $this->classed('hand_quality', 'medium', 'hand_quality_class')];

        $up = $this->read(
            ['points' => $this->stock('points', 3), ...$handDown],
            ['points' => $this->stock('points', 1), ...$handThen],
        );
        $down = $this->read(
            ['points' => $this->stock('points', 0), ...$handUp],
            ['points' => $this->stock('points', 1), ...$handThen],
        );

        self::assertSame(8, $up['pertinence']->value);
        self::assertSame('points', $up['pertinence:decisive']->value);
        self::assertSame(0, $down['pertinence']->value);
        self::assertSame('points', $down['pertinence:decisive']->value);
    }

    public function testAnImprovementAndADegradationOnTheSameClassAreMarginal(): void
    {
        $read = $this->read(
            ['points' => $this->stock('points', 2), 'battlefield_might:0' => $this->stock('battlefield_might:0', 0)],
            ['points' => $this->stock('points', 1), 'battlefield_might:0' => $this->stock('battlefield_might:0', 3)],
        );

        self::assertSame(3, $read['pertinence']->value);
        self::assertSame(OptionPertinence::MIXED_CHANGE, $read['pertinence:decisive']->reason);
    }

    /** Un terme `unavailable` d'un côté ne compte ni en bien ni en mal : il est compté dans `pertinence:ignored`. */
    public function testAnUnavailableTermCountsNeitherWayAndIsCounted(): void
    {
        $read = $this->read(
            [
                'points' => Term::unavailable('points', 'whatever'),
                'hand_quality' => $this->classed('hand_quality', 'high', 'hand_quality_class'),
            ],
            [
                'points' => $this->stock('points', 4),
                'hand_quality' => $this->classed('hand_quality', 'medium', 'hand_quality_class'),
                'battlefield_might' => Term::unavailable('battlefield_might', 'no_battlefield'),
            ],
        );

        self::assertSame(5, $read['pertinence']->value);
        self::assertSame(2, $read['pertinence:ignored']->value);
        self::assertSame(OptionPertinence::IGNORED_SCALE, $read['pertinence:ignored']->scale);
    }

    public function testATermTheDeckDoesNotClassifyDoesNotCount(): void
    {
        $key = 'cards_drawn:one_turn';
        $read = $this->read(
            [$key => $this->classed($key, 'accelerating', 'flow_class')],
            [$key => $this->classed($key, 'slowing', 'flow_class')],
        );

        self::assertSame(OptionPertinence::NO_CHANGE, $read['pertinence:decisive']->reason);
        self::assertSame(0, $read['pertinence:ignored']->value);
    }

    /** Une clef compagnon sur une autre échelle (`:delta`) n'est ni lue ni comptée. */
    public function testACompanionOnAnotherScaleIsNeitherReadNorCounted(): void
    {
        $read = $this->read(
            ['rune_income:one_turn:delta' => Term::measured('rune_income:one_turn:delta', 3, 'delta')],
            ['rune_income:one_turn:delta' => Term::measured('rune_income:one_turn:delta', 1, 'delta')],
        );

        self::assertSame(OptionPertinence::NO_CHANGE, $read['pertinence:decisive']->reason);
        self::assertSame(0, $read['pertinence:ignored']->value);
    }

    public function testTheOpponentSuffixReversesTheDirection(): void
    {
        $key = 'rune_income:one_turn:opponent';
        $read = $this->read(
            [$key => $this->classed($key, 'accelerating', 'flow_class')],
            [$key => $this->classed($key, 'stable', 'flow_class')],
            $this->classes(['rune_income' => ImportanceClass::High]),
        );

        self::assertSame(0, $read['pertinence']->value);
    }

    /** @return iterable<string, array{string, int|string, int|string, string, ChangeDirection}> */
    public static function directions(): iterable
    {
        yield 'stock rises' => ['might', 1, 2, 'difference', ChangeDirection::Improved];
        yield 'fewer turns to victory' => ['turns_to_victory', 3, 2, 'turns', ChangeDirection::Improved];
        yield 'their turns to victory fall' => ['turns_to_victory:opponent', 3, 2, 'turns', ChangeDirection::Degraded];
        yield 'point tempo falls' => ['point_tempo', 1, -1, 'turns_difference', ChangeDirection::Degraded];
        yield 'income rises' => ['expected_income', 2, 3, 'runes', ChangeDirection::Improved];
        yield 'flow slows' => ['might_placed:one_turn', 'stable', 'slowing', 'flow_class', ChangeDirection::Degraded];
        yield 'rebuild longer' => ['rebuild_delay', '1', '2_plus', 'rebuild_class', ChangeDirection::Improved];
        yield 'inevitability turns' => [
            'inevitability', 'neutral', 'favours_opponent', 'inevitability_class', ChangeDirection::Degraded,
        ];
        yield 'pressure rises' => ['pressure', 'weak', 'strong', 'pressure_class', ChangeDirection::Improved];
        yield 'equal' => ['hand', 2, 2, 'difference', ChangeDirection::Unchanged];
    }

    #[DataProvider('directions')]
    public function testEachWrittenDirection(
        string $key,
        int|string $before,
        int|string $after,
        string $scale,
        ChangeDirection $expected,
    ): void {
        self::assertSame(
            $expected,
            TermChange::between($key, Term::measured($key, $before, $scale), Term::measured($key, $after, $scale)),
        );
    }

    public function testATermWithoutAWrittenDirectionHasNone(): void
    {
        $phase = static fn (string $value): Term => Term::measured('position_phase', $value, 'phase');

        self::assertNull(TermChange::between('position_phase', $phase('early'), $phase('mid')));
        self::assertNull(TermChange::between('luck', $phase('early'), $phase('mid')));
    }

    public function testAClassOutsideTheWrittenOrderIsRefused(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('outside the written order');

        TermChange::between(
            'pressure',
            Term::measured('pressure', 'weak', 'pressure_class'),
            Term::measured('pressure', 'crushing', 'pressure_class'),
        );
    }

    /** ⚖️ E3-2 : des classes qui avouent → les trois termes avouent, avec la raison du deck préfixée. */
    public function testAvowedClassesGiveNoLevel(): void
    {
        $read = $this->read(
            ['points' => $this->stock('points', 2)],
            ['points' => $this->stock('points', 1)],
            ImportanceClasses::unavailable('not_derived'),
        );

        foreach ($read as $term) {
            self::assertSame(TermStatus::Unavailable, $term->status);
            self::assertSame('importance_classes_not_derived', $term->reason);
        }
        self::assertSame(['pertinence', 'pertinence:ignored', 'pertinence:decisive'], array_keys($read));
    }

    /** Les 34 Playbooks réels, lus tels quels : aucune pertinence, jamais un repli. */
    public function testEveryTrackedPlaybookGivesNoLevel(): void
    {
        $loader = new DeckPlaybookLoader(self::DECKS);
        foreach ($loader->declaredSlugs() as $slug) {
            $playbook = $loader->load($slug);
            self::assertNotNull($playbook, $slug);

            $level = (new OptionPertinence())->level(
                ['points' => $this->stock('points', 2)],
                ['points' => $this->stock('points', 1)],
                ImportanceClasses::fromTerm($playbook->values->importanceClasses),
                $this->scale(),
            );

            self::assertSame('importance_classes_not_derived', $level->reason, $slug);
        }
    }

    public function testAScaleWithoutBoundsGivesNoLevel(): void
    {
        $level = (new OptionPertinence())->level(
            ['points' => $this->stock('points', 2)],
            ['points' => $this->stock('points', 1)],
            $this->classes(),
            PertinenceScale::provisional(),
        );

        self::assertSame(TermStatus::Unavailable, $level->status);
        self::assertSame(OptionPertinence::BANDS_NOT_BOUNDED, $level->reason);
    }

    /** Rien hors de `Core\Evaluation\` et `Game\Decision\Evaluation\` : ni le plateau, ni un poids. */
    public function testTheNewFilesImportOnlyTheEvaluationCoreAndTheirOwnNamespace(): void
    {
        foreach (self::NEW_FILES as $file) {
            preg_match_all('/^use ([^;]+);/m', (string) file_get_contents(self::DIR . $file), $uses);
            foreach ($uses[1] as $use) {
                self::assertMatchesRegularExpression(
                    '/^(App\\\\Core\\\\Evaluation\\\\|App\\\\Plugin\\\\Riftbound\\\\Game\\\\Decision\\\\Evaluation\\\\'
                    . '|InvalidArgumentException$|LogicException$|JsonException$)/',
                    $use,
                    $file,
                );
            }
        }
    }

    /** Aucune borne ni classe dans le code : aucun littéral numérique hors `declare(strict_types=1)` (RFT-IA-006). */
    public function testNoNumericLiteral(): void
    {
        foreach (self::NEW_FILES as $file) {
            self::assertSame([], ImportanceClassesTest::numericLiterals(self::DIR . $file), $file);
        }
    }

    /**
     * @param array<string, Term> $arrival
     * @param array<string, Term> $state
     *
     * @return array<string, Term>
     */
    private function read(array $arrival, array $state, ?ImportanceClasses $classes = null): array
    {
        return (new OptionPertinence())->read($arrival, $state, $classes ?? $this->classes(), $this->scale());
    }

    /** @param array<string, ImportanceClass>|null $classes */
    private function classes(?array $classes = null): ImportanceClasses
    {
        return ImportanceClasses::declared($classes ?? [
            'points' => ImportanceClass::High,
            'battlefield_might' => ImportanceClass::High,
            'hand_quality' => ImportanceClass::Medium,
            'rune_income' => ImportanceClass::Low,
            'position_phase' => ImportanceClass::Medium,
        ]);
    }

    private function scale(): PertinenceScale
    {
        return PertinenceScale::provisional()->withBounds(self::FIXTURE_BOUNDS);
    }

    private function stock(string $key, int $value): Term
    {
        return Term::measured($key, $value, 'difference');
    }

    private function classed(string $key, string $value, string $scale): Term
    {
        return Term::measured($key, $value, $scale);
    }
}
