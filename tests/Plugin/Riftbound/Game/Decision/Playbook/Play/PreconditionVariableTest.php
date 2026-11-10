<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Game\Decision\Playbook\Play;

use App\Plugin\Riftbound\Game\Decision\Belief\PublicFacts;
use App\Plugin\Riftbound\Game\Decision\Belief\PublicTurn;
use App\Plugin\Riftbound\Game\Decision\Belief\SeatPublicFacts;
use App\Plugin\Riftbound\Game\Decision\Evaluation\EvaluationTerm;
use App\Plugin\Riftbound\Game\Decision\Evaluation\TermInput;
use App\Plugin\Riftbound\Game\Decision\Information\InformationBox;
use App\Plugin\Riftbound\Game\Decision\Playbook\DeckPlaybook;
use App\Plugin\Riftbound\Game\Decision\Playbook\Play\PreconditionVariable;
use App\Plugin\Riftbound\Game\Decision\Playbook\Play\VariableOrigin;
use App\Plugin\Riftbound\Game\Decision\Playbook\Play\VariableType;
use App\Tests\Plugin\Riftbound\Ast\Index\Classification\RulebookNumbers;
use PHPUnit\Framework\TestCase;

/**
 * Le vocabulaire fermé des préconditions (task E2/1.6) : un cas par champ servi (`PreconditionVariable.php#releve`),
 * aucun `full_state`, chaque source une propriété réelle, chaque règle une ligne du règlement (le `grep` ancré de
 * `RulebookNumbers`, celui des tests de la classification). La task E2/1.6.2 y a inséré six cas — le tour, son
 * joueur et sa phase (servis par `PublicTurn`, le type de `PublicFacts::$turn`), les points, les tenants. La task
 * E3/1.10 y a inséré les sept dérivées de E3 (`#derivees`, ADR 0171), chacune son terme, son lecteur et sa case.
 */
final class PreconditionVariableTest extends TestCase
{
    /**
     * Les lecteurs de la vague 2 de E3 que `sourceClass()` nomme et qui n'existent pas encore. **Chaque task de
     * lecteur retire le sien de cette liste** : le test échoue si une classe de la liste existe déjà (la retirer), et
     * si une classe nommée hors de la liste n'existe pas.
     */
    private const PENDING_READERS = [
        'App\\Plugin\\Riftbound\\Game\\Decision\\Evaluation\\ExpectedIncomeReader', // 2.3
        'App\\Plugin\\Riftbound\\Game\\Decision\\Evaluation\\PointTempoReader', // 2.4
        'App\\Plugin\\Riftbound\\Game\\Decision\\Evaluation\\PositionPhaseReader', // 2.5
        'App\\Plugin\\Riftbound\\Game\\Decision\\Evaluation\\RebuildDelayReader', // 2.6
        'App\\Plugin\\Riftbound\\Game\\Decision\\Evaluation\\InevitabilityReader', // 2.7
        'App\\Plugin\\Riftbound\\Game\\Decision\\Chain\\DecisionSpaceBuilder', // 2.14
    ];

    /** La table de `PreconditionVariable.php#derivees` : terme, lecteur (nom court), type, case. */
    private const DERIVED = [
        'turns_to_victory' => [EvaluationTerm::TurnsToVictory, 'PointTempoReader', VariableType::Integer, null],
        'point_tempo' => [EvaluationTerm::PointTempo, 'PointTempoReader', VariableType::Integer, null],
        'position_phase' => [EvaluationTerm::PositionPhase, 'PositionPhaseReader', VariableType::NamedClass, null],
        'expected_income' => [EvaluationTerm::ExpectedIncome, 'ExpectedIncomeReader', VariableType::Integer, null],
        'rebuild_delay' => [
            EvaluationTerm::RebuildDelay, 'RebuildDelayReader', VariableType::NamedClass, InformationBox::OwnHand,
        ],
        'flexibility' => [
            EvaluationTerm::Flexibility, 'DecisionSpaceBuilder', VariableType::Integer, InformationBox::OwnHand,
        ],
        'inevitability' => [EvaluationTerm::Inevitability, 'InevitabilityReader', VariableType::NamedClass, null],
    ];

    public function test_the_vocabulary_has_forty_two_cases(): void
    {
        self::assertCount(42, array_unique(array_column(PreconditionVariable::cases(), 'value')));

        $byOrigin = [];
        foreach (PreconditionVariable::cases() as $variable) {
            $byOrigin[$variable->origin()->value] = ($byOrigin[$variable->origin()->value] ?? 0) + 1;
        }
        self::assertSame(
            [VariableOrigin::Public->value => 34, VariableOrigin::Deck->value => 1, VariableOrigin::Derived->value => 7],
            $byOrigin,
        );
    }

    public function test_the_seven_derived_cases_carry_their_term_reader_type_and_box(): void
    {
        $derived = array_filter(
            PreconditionVariable::cases(),
            static fn (PreconditionVariable $v): bool => VariableOrigin::Derived === $v->origin(),
        );
        self::assertSame(
            array_keys(self::DERIVED),
            array_values(array_map(static fn (PreconditionVariable $v): string => $v->value, $derived)),
        );
        foreach (self::DERIVED as $name => [$term, $reader, $type, $box]) {
            $variable = PreconditionVariable::from($name);
            self::assertSame($term, $variable->term(), $name);
            self::assertSame($term->value, $variable->source(), $name);
            self::assertStringEndsWith('\\' . $reader, $variable->sourceClass(), $name);
            self::assertSame($type, $variable->type(), $name);
            self::assertSame($box, $variable->box(), $name);
            self::assertNull($variable->rule(), $name);
            self::assertSame(2, $variable->formatVersion(), $name);
        }
    }

    /**
     * La case d'une dérivée n'est pas recopiée : `decision_space` dans les entrées du terme demande `own_hand`, et
     * aucune autre entrée de ces sept termes n'en demande (`#derivees`).
     */
    public function test_a_derived_box_follows_the_inputs_of_its_term(): void
    {
        $boxed = 0;
        foreach (PreconditionVariable::cases() as $variable) {
            $term = $variable->term();
            if (null === $term) {
                continue;
            }
            $readsDecisionSpace = in_array(TermInput::DecisionSpace, $term->inputs(), true);
            self::assertSame($readsDecisionSpace ? InformationBox::OwnHand : null, $variable->box(), $variable->value);
            $boxed += null === $variable->box() ? 0 : 1;
        }
        self::assertGreaterThan(0, $boxed, 'au moins une variable demande une case');
    }

    public function test_every_named_reader_exists_unless_it_is_pending(): void
    {
        $named = [];
        foreach (PreconditionVariable::cases() as $variable) {
            if (VariableOrigin::Derived === $variable->origin()) {
                $named[$variable->sourceClass()] = true;
            }
        }
        foreach (self::PENDING_READERS as $pending) {
            self::assertArrayHasKey($pending, $named, "{$pending} n'est nommé par aucun sourceClass()");
        }
        foreach (array_keys($named) as $class) {
            $pending = in_array($class, self::PENDING_READERS, true);
            self::assertSame(
                !$pending,
                class_exists($class),
                $pending ? "{$class} existe : le retirer de PENDING_READERS" : "{$class} n'existe pas",
            );
        }
    }

    public function test_a_format_one_file_names_only_the_observed_cases(): void
    {
        $one = PreconditionVariable::forFormat(1);
        self::assertCount(35, $one);
        foreach ($one as $variable) {
            self::assertNotSame(VariableOrigin::Derived, $variable->origin(), $variable->value);
            self::assertSame(1, $variable->formatVersion(), $variable->value);
        }
        self::assertSame(PreconditionVariable::cases(), PreconditionVariable::forFormat(2));
    }

    public function test_no_case_reads_the_full_state(): void
    {
        foreach (PreconditionVariable::cases() as $variable) {
            self::assertNotSame(InformationBox::FullState, $variable->box(), $variable->value);
        }
    }

    public function test_every_public_or_own_hand_case_is_served_by_a_public_facts_property(): void
    {
        $served = [PublicFacts::class, SeatPublicFacts::class, PublicTurn::class];
        foreach (PreconditionVariable::cases() as $variable) {
            if (!in_array($variable->origin(), [VariableOrigin::Public, VariableOrigin::OwnHand], true)) {
                continue;
            }
            self::assertContains($variable->sourceClass(), $served, $variable->value);
            self::assertTrue(
                property_exists($variable->sourceClass(), $variable->source()),
                sprintf('%s: %s::$%s', $variable->value, $variable->sourceClass(), $variable->source()),
            );
        }
    }

    public function test_a_turn_case_is_reached_through_public_facts_turn(): void
    {
        $turn = new \ReflectionProperty(PublicFacts::class, 'turn');
        self::assertSame(PublicTurn::class, (string) $turn->getType());

        $turnCases = array_filter(
            PreconditionVariable::cases(),
            static fn (PreconditionVariable $v): bool => PublicTurn::class === $v->sourceClass(),
        );
        self::assertSame(
            ['turn_number', 'turn_player', 'phase'],
            array_values(array_map(static fn (PreconditionVariable $v): string => $v->value, $turnCases)),
        );
    }

    public function test_the_six_inserted_cases_are_public_with_no_box(): void
    {
        $expected = [
            'turn_number' => [VariableType::Integer, '302', 'number'],
            'turn_player' => [VariableType::Integer, '304', 'player'],
            'phase' => [VariableType::Set, '314', 'phase'],
            'own_points' => [VariableType::Integer, '194', 'points'],
            'opponent_points' => [VariableType::Integer, '194', 'points'],
            'battlefield_holders' => [VariableType::Set, '190.2.b', 'battlefieldHolders'],
        ];
        foreach ($expected as $name => [$type, $rule, $source]) {
            $variable = PreconditionVariable::from($name);
            self::assertSame(VariableOrigin::Public, $variable->origin(), $name);
            self::assertNull($variable->box(), $name);
            self::assertSame($type, $variable->type(), $name);
            self::assertSame($rule, $variable->rule(), $name);
            self::assertSame($source, $variable->source(), $name);
        }
    }

    public function test_the_deck_case_is_served_by_the_playbook(): void
    {
        $variable = PreconditionVariable::DeckArchetype;

        self::assertSame(DeckPlaybook::class, $variable->sourceClass());
        self::assertTrue(property_exists(DeckPlaybook::class, $variable->source()));
        self::assertSame(VariableType::Set, $variable->type());
    }

    public function test_every_rule_is_a_rule_of_the_rulebook(): void
    {
        foreach (PreconditionVariable::forFormat(1) as $variable) {
            $rule = $variable->rule();
            self::assertNotNull($rule, $variable->value);
            self::assertTrue(RulebookNumbers::existsInRulebook($rule), $variable->value);
        }
    }

    public function test_a_seat_case_comes_in_pairs(): void
    {
        foreach (PreconditionVariable::cases() as $variable) {
            if (!str_starts_with($variable->value, 'own_')) {
                continue;
            }
            $opponent = PreconditionVariable::from('opponent_' . substr($variable->value, 4));
            self::assertSame($variable->source(), $opponent->source());
            self::assertSame($variable->rule(), $opponent->rule());
            self::assertSame($variable->type(), $opponent->type());
        }
    }
}
