<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Game\Decision\Evaluation;

use App\Core\Evaluation\Term;
use App\Core\Evaluation\TermStatus;
use App\Plugin\Riftbound\Game\Clock\ModeClock;
use App\Plugin\Riftbound\Game\Decision\Evaluation\PlanState;
use App\Plugin\Riftbound\Game\Decision\Evaluation\PositionPhaseReader;
use App\Plugin\Riftbound\Game\GameMode;
use App\Plugin\Riftbound\Game\ModeParameters;
use PHPUnit\Framework\TestCase;

/**
 * **`PositionPhaseReader`** (task E3/2.5) — la phase depuis la classe de `N(s)`, le revenu contre les tours clés,
 * l'état des plans et l'horloge ; l'overtime l'emporte ; aucun numéro de tour reçu. Le Duel : Victory 8, deux champs,
 * revenu de base 2 — les termes d'entrée sont des fixtures, les lecteurs amont ont leurs propres tests.
 */
final class PositionPhaseReaderTest extends TestCase
{
    private const SOURCE = __DIR__
        . '/../../../../../../src/Plugin/Riftbound/Game/Decision/Evaluation/PositionPhaseReader.php';

    private const PLAN_STATE_SOURCE = __DIR__
        . '/../../../../../../src/Plugin/Riftbound/Game/Decision/Evaluation/PlanState.php';

    public function testFiveTermsAlwaysReturned(): void
    {
        self::assertSame(
            [
                'position_phase',
                'position_phase:point_tempo_class',
                'position_phase:income_against_key_turns',
                'position_phase:portfolio_state',
                'position_phase:mode_clock',
            ],
            array_keys($this->read(4, 4, 2)),
        );
        self::assertSame('phase', $this->read(4, 4, 2)['position_phase']->scale);
    }

    public function testEarlyWithoutVisibleRamp(): void
    {
        $terms = $this->read(4, 4, 2);

        self::assertSame('early', $terms['position_phase']->value);
        self::assertSame(PositionPhaseReader::BEYOND_ONE_TURN, $terms['position_phase:point_tempo_class']->value);
        self::assertSame(
            PositionPhaseReader::NO_VISIBLE_RAMP,
            $terms['position_phase:income_against_key_turns']->value,
        );
        self::assertSame(PositionPhaseReader::CLOCK_INERT, $terms['position_phase:mode_clock']->value);
    }

    public function testMidWithAVisibleRamp(): void
    {
        $terms = $this->read(3, 2, 3);

        self::assertSame('mid', $terms['position_phase']->value);
        self::assertSame(PositionPhaseReader::VISIBLE_RAMP, $terms['position_phase:income_against_key_turns']->value);
    }

    /** `late` quand la victoire est à un palier pour moi, pour lui, ou atteinte ; deux paliers ne suffisent pas. */
    public function testLateWhenVictoryIsWithinOneTurnForEitherSeat(): void
    {
        foreach ([[1, 4], [4, 1], [0, 3], [1, 1]] as [$mine, $theirs]) {
            $terms = $this->read($mine, $theirs, 2);
            self::assertSame('late', $terms['position_phase']->value, sprintf('N %d / %d', $mine, $theirs));
            $class = $terms['position_phase:point_tempo_class'];
            self::assertSame(PositionPhaseReader::ONE_TURN_OR_LESS, $class->value);
        }
        self::assertSame('early', $this->read(2, 2, 2)['position_phase']->value);
    }

    /** L'overtime l'emporte sur une position `early`, et sur une position `late`. */
    public function testOvertimePrevailsOverAnyPosition(): void
    {
        $mode = ModeParameters::of(GameMode::Duel1v1);
        $overtime = ModeClock::timeReachedAt(5, 0)->afterTurnEnded($mode);
        self::assertTrue($overtime->isOvertime());

        $early = $this->read(4, 4, 2, $overtime);
        $income = $early['position_phase:income_against_key_turns'];
        self::assertSame(PositionPhaseReader::NO_VISIBLE_RAMP, $income->value);
        self::assertSame('overtime', $early['position_phase']->value);
        self::assertSame(PositionPhaseReader::CLOCK_OVERTIME, $early['position_phase:mode_clock']->value);
        self::assertSame('overtime', $this->read(1, 4, 2, $overtime)['position_phase']->value);
    }

    /** Un temps déclaré dont le tour n'est pas fini n'est pas l'overtime : la position décide. */
    public function testATimeReachedBeforeOvertimeDoesNotDecide(): void
    {
        $terms = $this->read(4, 4, 2, ModeClock::timeReachedAt(5, 0));

        self::assertSame(PositionPhaseReader::CLOCK_TIME_REACHED, $terms['position_phase:mode_clock']->value);
        self::assertSame('early', $terms['position_phase']->value);
    }

    /** Sans `PlanState`, ou vide : `portfolio_state` est `unavailable (no_play_served)`, la phase sort quand même. */
    public function testWithoutPlanStateThePortfolioIsUnavailableAndThePhaseStillComes(): void
    {
        foreach ([null, new DeclaredPlanState()] as $plans) {
            $terms = $this->read(4, 4, 3, null, $plans);
            $portfolio = $terms['position_phase:portfolio_state'];

            self::assertSame(TermStatus::Unavailable, $portfolio->status);
            self::assertSame(PlanState::NO_PLAY_SERVED, $portfolio->reason);
            self::assertSame(TermStatus::Measured, $terms['position_phase']->status);
            self::assertSame('mid', $terms['position_phase']->value);
        }
    }

    /** Un Play servi dont le premier tour clé est atteint change `early` en `mid` ; un plus lointain, l'inverse. */
    public function testTheKeyTurnsOfTheActivePlayChangeTheIncomeReference(): void
    {
        self::assertSame('early', $this->read(4, 4, 2)['position_phase']->value);
        $reached = $this->read(4, 4, 2, null, new DeclaredPlanState(['tempo' => [2, 4], 'late-game' => [7]]));
        self::assertSame('mid', $reached['position_phase']->value);
        self::assertSame(
            PositionPhaseReader::KEY_TURN_REACHED,
            $reached['position_phase:income_against_key_turns']->value,
        );
        self::assertSame(PositionPhaseReader::PLAY_SERVED, $reached['position_phase:portfolio_state']->value);

        self::assertSame('mid', $this->read(4, 4, 3)['position_phase']->value);
        $below = $this->read(4, 4, 3, null, new DeclaredPlanState(['late-game' => [6, 4]]));
        self::assertSame('early', $below['position_phase']->value);
        self::assertSame(PositionPhaseReader::BELOW_KEY_TURN, $below['position_phase:income_against_key_turns']->value);
    }

    /** Un Play actif sans tour clé : la référence retombe sur le revenu de base. */
    public function testAnActivePlayWithoutKeyTurnFallsBackToTheBaseIncome(): void
    {
        $terms = $this->read(4, 4, 3, null, new DeclaredPlanState(['bare' => []]));

        self::assertSame(PositionPhaseReader::VISIBLE_RAMP, $terms['position_phase:income_against_key_turns']->value);
        self::assertSame(PositionPhaseReader::PLAY_SERVED, $terms['position_phase:portfolio_state']->value);
    }

    /** Un terme d'entrée `unavailable` ou absent rend sa condition `unavailable`, la phase se dérive du reste. */
    public function testAnUnavailableInputMakesItsConditionUnavailable(): void
    {
        $mode = ModeParameters::of(GameMode::Duel1v1);
        $terms = [
            'turns_to_victory' => Term::unavailable('turns_to_victory', 'whatever'),
            'turns_to_victory:opponent' => Term::measured('turns_to_victory:opponent', 1, 'turns'),
            'expected_income' => Term::measured('expected_income', 2, 'runes'),
        ];
        $read = (new PositionPhaseReader())->read($terms, ModeClock::inert(), $mode, null);

        self::assertSame(TermStatus::Unavailable, $read['position_phase:point_tempo_class']->status);
        self::assertSame(PositionPhaseReader::INPUT_UNAVAILABLE, $read['position_phase:point_tempo_class']->reason);
        self::assertSame('early', $read['position_phase']->value);

        unset($terms['expected_income']);
        $terms['turns_to_victory'] = Term::measured('turns_to_victory', 3, 'turns');
        $terms['turns_to_victory:opponent'] = Term::measured('turns_to_victory:opponent', 3, 'turns');
        $read = (new PositionPhaseReader())->read($terms, ModeClock::inert(), $mode, null);
        $income = $read['position_phase:income_against_key_turns'];
        self::assertSame(PositionPhaseReader::INPUT_UNAVAILABLE, $income->reason);
        self::assertSame('mid', $read['position_phase']->value);
    }

    /** Rien de lisible hors l'horloge, et elle ne décide pas : `unavailable (no_readable_condition)`. */
    public function testNoReadableCondition(): void
    {
        $mode = ModeParameters::of(GameMode::Duel1v1);
        foreach ([ModeClock::inert(), ModeClock::timeReachedAt(3, 1)] as $clock) {
            $phase = (new PositionPhaseReader())->read([], $clock, $mode, null)['position_phase'];
            self::assertSame(TermStatus::Unavailable, $phase->status);
            self::assertSame(PositionPhaseReader::NO_READABLE_CONDITION, $phase->reason);
        }

        $overtime = ModeClock::timeReachedAt(3, 1)->afterTurnEnded($mode);
        $phase = (new PositionPhaseReader())->read([], $overtime, $mode, null)['position_phase'];
        self::assertSame('overtime', $phase->value);
    }

    /** La signature ne porte aucun numéro de tour : termes, horloge, mode, plans — rien d'entier. */
    public function testTheSignatureCarriesNoTurnNumber(): void
    {
        $parameters = (new \ReflectionMethod(PositionPhaseReader::class, 'read'))->getParameters();

        self::assertSame(
            ['array', ModeClock::class, ModeParameters::class, '?' . PlanState::class],
            array_map(static fn (\ReflectionParameter $p): string => (string) $p->getType(), $parameters),
        );
        foreach ($parameters as $parameter) {
            self::assertStringNotContainsStringIgnoringCase('turn', $parameter->getName());
        }
    }

    public function testPlanStateNamesE4AsItsExtension(): void
    {
        $doc = (string) (new \ReflectionClass(PlanState::class))->getDocComment();

        self::assertTrue((new \ReflectionClass(PlanState::class))->isInterface());
        self::assertStringContainsString('point d\'extension de E4', $doc);
        self::assertStringContainsString('par insertion', $doc);
    }

    /** Rien de `Game\` hors `Game\Decision\`, `ModeParameters` et `Clock\ModeClock` ; le Core de l'évaluation. */
    public function testItImportsOnlyTheDecisionTheModeTheClockAndTheEvaluationCore(): void
    {
        foreach ([self::SOURCE, self::PLAN_STATE_SOURCE] as $path) {
            $source = (string) file_get_contents($path);
            preg_match_all('/^use ([^;]+);/m', $source, $uses);
            foreach ($uses[1] as $use) {
                self::assertMatchesRegularExpression(
                    '/^App\\\\(Plugin\\\\Riftbound\\\\Game\\\\Decision\\\\'
                    . '|Plugin\\\\Riftbound\\\\Game\\\\ModeParameters$'
                    . '|Plugin\\\\Riftbound\\\\Game\\\\Clock\\\\ModeClock$|Core\\\\Evaluation\\\\)/',
                    $use,
                );
            }
            self::assertStringNotContainsString('function __construct', $source);
        }
    }

    /**
     * Aucun littéral numérique : « un tour ou moins » est la distance d'un siège à un palier du Victory Score
     * (`#un-tour`), « revenu de base + une source » s'écrit « n'excède pas le revenu de base ».
     */
    public function testNoNumericLiteral(): void
    {
        foreach ([self::SOURCE, self::PLAN_STATE_SOURCE] as $path) {
            $source = str_replace('declare(strict_types=1);', '', (string) file_get_contents($path));
            $literals = [];
            foreach (token_get_all($source) as $token) {
                if (\is_array($token) && \in_array($token[0], [T_LNUMBER, T_DNUMBER], true)) {
                    $literals[] = $token[1];
                }
            }
            self::assertSame([], $literals, $path);
        }
    }

    /** @return array<string, Term> */
    private function read(
        int $mine,
        int $theirs,
        int $income,
        ?ModeClock $clock = null,
        ?PlanState $plans = null,
    ): array {
        $terms = [
            'turns_to_victory' => Term::measured('turns_to_victory', $mine, 'turns'),
            'turns_to_victory:opponent' => Term::measured('turns_to_victory:opponent', $theirs, 'turns'),
            'expected_income' => Term::measured('expected_income', $income, 'runes'),
        ];

        return (new PositionPhaseReader())->read(
            $terms,
            $clock ?? ModeClock::inert(),
            ModeParameters::of(GameMode::Duel1v1),
            $plans,
        );
    }
}
