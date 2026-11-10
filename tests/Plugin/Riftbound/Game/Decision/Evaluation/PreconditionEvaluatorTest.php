<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Game\Decision\Evaluation;

use App\Core\Evaluation\Term;
use App\Plugin\Riftbound\Game\Decision\Belief\PublicFacts;
use App\Plugin\Riftbound\Game\Decision\Belief\PublicTurn;
use App\Plugin\Riftbound\Game\Decision\Belief\SeatPublicFacts;
use App\Plugin\Riftbound\Game\Decision\Evaluation\PreconditionEvaluator;
use App\Plugin\Riftbound\Game\Decision\Playbook\Play\Precondition;
use App\Plugin\Riftbound\Game\Decision\Playbook\Play\PreconditionOperator as Op;
use App\Plugin\Riftbound\Game\Decision\Playbook\Play\PreconditionVariable as Variable;
use App\Plugin\Riftbound\Game\Decision\Playbook\Play\VariableOrigin;
use PHPUnit\Framework\TestCase;

/**
 * **`PreconditionEvaluator`** (task E3/2.8) — une précondition contre les faits publics et les termes : `true`,
 * `false`, ou `null` quand la variable n'est pas servie.
 *
 * Les faits de fixture : siège 0 (4 cartes en main, 2 points, mulligan non servi, `u-zero` au Battlefield 0, une carte
 * cachée au Battlefield 1), siège 1 (6 cartes, 5 points, mulligan 1, `u-one` en Base) ; tour 3 de `main`, au siège 0 ;
 * deux Battlefields, `bf-a` tenu par le siège 0, `bf-b` par personne.
 */
final class PreconditionEvaluatorTest extends TestCase
{
    private const SOURCE = __DIR__
        . '/../../../../../../src/Plugin/Riftbound/Game/Decision/Evaluation/PreconditionEvaluator.php';

    public function testAnObservedIntegerTrueAndFalse(): void
    {
        self::assertTrue($this->holds(Variable::OwnHandSize, Op::AtLeast, 4));
        self::assertFalse($this->holds(Variable::OwnHandSize, Op::AtLeast, 5));
        self::assertTrue($this->holds(Variable::OpponentPoints, Op::Equals, 5));
        self::assertFalse($this->holds(Variable::OwnPoints, Op::Equals, 5));
    }

    public function testEveryIntegerOperator(): void
    {
        self::assertTrue($this->holds(Variable::TurnNumber, Op::Equals, 3));
        self::assertFalse($this->holds(Variable::TurnNumber, Op::NotEquals, 3));
        self::assertTrue($this->holds(Variable::TurnNumber, Op::AtLeast, 3));
        self::assertFalse($this->holds(Variable::TurnNumber, Op::AtLeast, 4));
        self::assertTrue($this->holds(Variable::TurnNumber, Op::AtMost, 3));
        self::assertFalse($this->holds(Variable::TurnNumber, Op::AtMost, 2));
    }

    public function testOwnIsTheDecidingSeatAndOpponentTheOther(): void
    {
        self::assertTrue($this->holds(Variable::OwnHandSize, Op::Equals, 6, seat: 1));
        self::assertTrue($this->holds(Variable::OpponentHandSize, Op::Equals, 4, seat: 1));
    }

    /** Le mulligan non servi (`null`) n'est pas un zéro : la précondition est inconnue. */
    public function testAnObservedNotServedIsNull(): void
    {
        self::assertNull($this->holds(Variable::OwnMulliganed, Op::AtMost, 2));
        self::assertTrue($this->holds(Variable::OpponentMulliganed, Op::Equals, 1));
    }

    public function testSetsAreReadByMembership(): void
    {
        self::assertTrue($this->holds(Variable::Battlefields, Op::Contains, 'bf-a'));
        self::assertFalse($this->holds(Variable::Battlefields, Op::NotContains, 'bf-a'));
        self::assertTrue($this->holds(Variable::Chain, Op::Contains, 'spell-x'));
        self::assertTrue($this->holds(Variable::Phase, Op::Contains, 'main'));
        self::assertFalse($this->holds(Variable::Phase, Op::Contains, 'beginning'));
        self::assertTrue($this->holds(Variable::OwnUnits, Op::Contains, 'u-zero'), 'l\'union des Battlefields');
        self::assertFalse($this->holds(Variable::OwnUnits, Op::Contains, 'u-one'));
        self::assertTrue($this->holds(Variable::OpponentBase, Op::Contains, 'u-one'));
        self::assertTrue($this->holds(Variable::OwnHiddenAt, Op::Contains, 1));
        self::assertFalse($this->holds(Variable::OwnHiddenAt, Op::Contains, '1'), 'à l\'identique');
    }

    /** L'égalité d'un ensemble à un élément n'a pas de définition écrite (`#ensembles`). */
    public function testEqualsOnASetIsNull(): void
    {
        self::assertNull($this->holds(Variable::Battlefields, Op::Equals, 'bf-a'));
        self::assertNull($this->holds(Variable::Phase, Op::NotEquals, 'main'));
    }

    /** Les deux observées non lues (`#observees`). */
    public function testTheTwoUnreadObservedAreNull(): void
    {
        self::assertNull($this->holds(Variable::BattlefieldHolders, Op::Contains, 0));
        self::assertNull($this->holds(Variable::DeckArchetype, Op::Contains, 'aggro'));
    }

    public function testEveryOtherObservedVariableIsRead(): void
    {
        $evaluator = new PreconditionEvaluator();
        $unread = [Variable::BattlefieldHolders, Variable::DeckArchetype, Variable::OwnMulliganed];
        $observed = array_filter(Variable::cases(), static fn (Variable $v): bool => null === $v->term());

        self::assertCount(35, $observed);
        foreach ($observed as $variable) {
            $value = $evaluator->valueOf($variable, $this->facts(), 0, []);
            if (\in_array($variable, $unread, true)) {
                self::assertNull($value, $variable->value);
                continue;
            }
            self::assertNotNull($value, $variable->value);
            self::assertNotSame(VariableOrigin::Derived, $variable->origin());
        }
    }

    public function testADerivedIntegerTrueFalseAndUnavailable(): void
    {
        $terms = ['turns_to_victory' => Term::measured('turns_to_victory', 2, 'turns')];
        self::assertTrue($this->holds(Variable::TurnsToVictory, Op::AtMost, 2, $terms));
        self::assertFalse($this->holds(Variable::TurnsToVictory, Op::AtMost, 1, $terms));

        $terms = ['turns_to_victory' => Term::unavailable('turns_to_victory', 'no_points_flow')];
        self::assertNull($this->holds(Variable::TurnsToVictory, Op::AtMost, 2, $terms));
        self::assertNull($this->holds(Variable::TurnsToVictory, Op::AtMost, 2), 'terme absent');
    }

    public function testADerivedNamedClass(): void
    {
        $terms = ['position_phase' => Term::measured('position_phase', 'mid', 'position_phase_class')];
        self::assertTrue($this->holds(Variable::PositionPhase, Op::Equals, 'mid', $terms));
        self::assertFalse($this->holds(Variable::PositionPhase, Op::Equals, 'late', $terms));
        self::assertTrue($this->holds(Variable::PositionPhase, Op::NotEquals, 'late', $terms));

        $terms = ['position_phase' => Term::measured('position_phase', 3, 'count')];
        self::assertNull(
            $this->holds(Variable::PositionPhase, Op::Equals, 'mid', $terms),
            'un type que la variable ne lit pas',
        );
    }

    /** `flexibility` n'a pas de lecteur avant la 2.14 : sans son terme, elle est inconnue. */
    public function testFlexibilityWithoutItsTermIsNull(): void
    {
        self::assertNull($this->holds(Variable::Flexibility, Op::AtLeast, 2));
    }

    /** Rien de `Game\` hors `Game\Decision\` ; le Core d'évaluation. Ni constructeur ni dépendance. */
    public function testItImportsOnlyTheDecisionAndTheEvaluationCore(): void
    {
        $source = (string) file_get_contents(self::SOURCE);
        preg_match_all('/^use ([^;]+);/m', $source, $uses);
        self::assertNotEmpty($uses[1]);
        foreach ($uses[1] as $use) {
            self::assertMatchesRegularExpression(
                '/^App\\\\(Plugin\\\\Riftbound\\\\Game\\\\Decision\\\\|Core\\\\Evaluation\\\\)/',
                $use,
            );
        }
        self::assertStringNotContainsString('function __construct', $source);
    }

    public function testNoNumericLiteral(): void
    {
        $source = str_replace('declare(strict_types=1);', '', (string) file_get_contents(self::SOURCE));
        $literals = [];
        foreach (token_get_all($source) as $token) {
            if (\is_array($token) && \in_array($token[0], [T_LNUMBER, T_DNUMBER], true)) {
                $literals[] = $token[1];
            }
        }
        self::assertSame([], $literals);
    }

    /** @param array<string, Term> $terms */
    private function holds(Variable $variable, Op $operator, int|string $value, array $terms = [], int $seat = 0): ?bool
    {
        return (new PreconditionEvaluator())->holds(
            new Precondition($variable, $operator, $value),
            $this->facts(),
            $seat,
            $terms,
        );
    }

    private function facts(): PublicFacts
    {
        return new PublicFacts(
            [
                0 => new SeatPublicFacts(
                    4,
                    30,
                    8,
                    ['t-zero'],
                    ['b-zero'],
                    [],
                    ['r-zero'],
                    ['c-zero'],
                    ['l-zero'],
                    [0 => ['u-zero']],
                    [1],
                    [0 => ['g-zero']],
                    null,
                    2,
                    [],
                    [],
                    [],
                ),
                1 => new SeatPublicFacts(
                    6,
                    28,
                    7,
                    [],
                    [],
                    ['u-one'],
                    ['r-one'],
                    [],
                    ['l-one'],
                    [],
                    [],
                    [],
                    1,
                    5,
                    [],
                    [],
                    [],
                ),
            ],
            ['bf-a', 'bf-b'],
            ['spell-x'],
            new PublicTurn(3, 0, 'main'),
            [0 => 0, 1 => null],
        );
    }
}
