<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Game\Decision\Playbook\Play;

use App\Plugin\Riftbound\Game\Decision\Belief\PublicFacts;
use App\Plugin\Riftbound\Game\Decision\Belief\PublicTurn;
use App\Plugin\Riftbound\Game\Decision\Belief\SeatPublicFacts;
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
 * joueur et sa phase (servis par `PublicTurn`, le type de `PublicFacts::$turn`), les points, les tenants.
 */
final class PreconditionVariableTest extends TestCase
{
    public function test_the_vocabulary_has_thirty_five_cases(): void
    {
        self::assertCount(35, array_unique(array_column(PreconditionVariable::cases(), 'value')));

        $byOrigin = [];
        foreach (PreconditionVariable::cases() as $variable) {
            $byOrigin[$variable->origin()->value] = ($byOrigin[$variable->origin()->value] ?? 0) + 1;
        }
        self::assertSame([VariableOrigin::Public->value => 34, VariableOrigin::Deck->value => 1], $byOrigin);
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
        foreach (PreconditionVariable::cases() as $variable) {
            self::assertTrue(RulebookNumbers::existsInRulebook($variable->rule()), $variable->value);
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
