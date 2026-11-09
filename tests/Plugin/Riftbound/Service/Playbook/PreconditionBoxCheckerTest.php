<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\Playbook;

use App\Plugin\Riftbound\Game\Decision\Information\InformationBox;
use App\Plugin\Riftbound\Game\Decision\Information\InformationBoxes;
use App\Plugin\Riftbound\Game\Decision\Information\InformationLevel;
use App\Plugin\Riftbound\Game\Decision\Playbook\Play\Precondition;
use App\Plugin\Riftbound\Game\Decision\Playbook\Play\PreconditionOperator;
use App\Plugin\Riftbound\Game\Decision\Playbook\Play\PreconditionVariable;
use App\Plugin\Riftbound\Game\Decision\Playbook\Play\VariableOrigin;
use App\Plugin\Riftbound\Game\Decision\Playbook\Play\VariableType;
use App\Plugin\Riftbound\Service\Playbook\BoxCheck;
use App\Plugin\Riftbound\Service\Playbook\BoxRefusal;
use App\Plugin\Riftbound\Service\Playbook\PreconditionBoxChecker;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Une précondition contre des cases d'information (task E2/2.5). Chaque cas du vocabulaire (task 1.6) passe aux
 * niveaux 1 et 2 ; les deux refus se testent sur la case requise ({@see PreconditionBoxChecker::checkBox()}), parce
 * qu'en E2 aucune variable ne requiert de case (`PreconditionVariable.php#cases`) — aucune de niveau 2, aucune
 * d'origine `own_hand`. Qu'aucune ne mène à `full_state` est déjà tenu par `PreconditionVariableTest`, pas ici.
 */
final class PreconditionBoxCheckerTest extends TestCase
{
    /** @return iterable<string, array{PreconditionVariable, InformationLevel}> */
    public static function variablesAtPlayLevels(): iterable
    {
        foreach (PreconditionVariable::cases() as $variable) {
            foreach ([InformationLevel::One, InformationLevel::Two] as $level) {
                yield $variable->value . ' @ ' . $level->value => [$variable, $level];
            }
        }
    }

    #[DataProvider('variablesAtPlayLevels')]
    public function test_every_variable_is_readable_at_levels_one_and_two(
        PreconditionVariable $variable,
        InformationLevel $level,
    ): void {
        $check = (new PreconditionBoxChecker())->check(
            self::precondition($variable),
            InformationBoxes::fromLevel($level, forPlay: true),
        );

        $expected = VariableOrigin::OwnHand === $variable->origin() ? InformationBox::OwnHand : null;
        self::assertTrue($check->isReadable());
        self::assertSame($expected, $check->box());
        self::assertNull($check->reason());
    }

    public function test_a_required_box_left_unchecked_is_hidden_at_level_and_named(): void
    {
        $check = (new PreconditionBoxChecker())->checkBox(
            InformationBox::OwnHand,
            InformationBoxes::forPlay(InformationBox::PublicInformation),
        );

        self::assertFalse($check->isReadable());
        self::assertSame(BoxRefusal::HiddenAtLevel, $check->reason());
        self::assertSame(InformationBox::OwnHand, $check->box());
    }

    public function test_a_level_two_box_is_refused_at_level_one_and_read_at_level_two(): void
    {
        $checker = new PreconditionBoxChecker();
        $one = $checker->checkBox(
            InformationBox::OpponentDecklist,
            InformationBoxes::fromLevel(InformationLevel::One, forPlay: true),
        );
        $two = $checker->checkBox(
            InformationBox::OpponentDecklist,
            InformationBoxes::fromLevel(InformationLevel::Two, forPlay: true),
        );

        self::assertEquals(BoxCheck::refused(BoxRefusal::HiddenAtLevel, InformationBox::OpponentDecklist), $one);
        self::assertEquals(BoxCheck::readable(InformationBox::OpponentDecklist), $two);
    }

    public function test_full_state_is_never_readable_even_when_an_analysis_set_checks_it(): void
    {
        $check = (new PreconditionBoxChecker())->checkBox(
            InformationBox::FullState,
            InformationBoxes::fromLevel(InformationLevel::Three, forPlay: false),
        );

        self::assertFalse($check->isReadable());
        self::assertSame(BoxRefusal::NeverReadable, $check->reason());
        self::assertSame(InformationBox::FullState, $check->box());
    }

    public function test_the_checker_is_pure(): void
    {
        $checker = new PreconditionBoxChecker();
        $precondition = self::precondition(PreconditionVariable::OpponentHandSize);
        $boxes = InformationBoxes::fromLevel(InformationLevel::One, forPlay: true);

        self::assertEquals($checker->check($precondition, $boxes), $checker->check($precondition, $boxes));
        self::assertEquals(
            (new PreconditionBoxChecker())->checkBox(InformationBox::OwnHand, InformationBoxes::forPlay()),
            $checker->checkBox(InformationBox::OwnHand, InformationBoxes::forPlay()),
        );
    }

    private static function precondition(PreconditionVariable $variable): Precondition
    {
        return VariableType::Integer === $variable->type()
            ? new Precondition($variable, PreconditionOperator::AtLeast, 1)
            : new Precondition($variable, PreconditionOperator::Equals, 'x');
    }
}
